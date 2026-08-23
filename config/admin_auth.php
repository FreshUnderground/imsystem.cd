<?php
/**
 * Auth admin multi-utilisateurs + permissions (RBAC léger).
 * Un agent peut avoir plusieurs rôles : les modules se cumulent.
 * super_admin (parmi les rôles) = accès total.
 */
require_once __DIR__ . '/site_helper.php';

/** Modules protégés (extensibles pour futurs rôles). */
function adminPermissionModules(): array
{
    return [
        'dashboard',
        'cms',
        'licences',
        'messages',
        'users',
        'crm_clients',
        'crm_trainings',
        'crm_subscriptions',
        'crm_tickets',
        'crm_feedback',
        'crm_reports',
        'crm_contracts',
        'crm_sync',
        'finance',
        'finance_caisse',
        'finance_plan',
    ];
}

/** Matrice rôle → modules. super_admin = tout. */
function adminRolePermissions(): array
{
    $all = adminPermissionModules();
    return [
        'super_admin' => $all,
        'commercial' => ['dashboard', 'messages', 'crm_clients', 'licences', 'finance_plan'],
        'formateur' => ['dashboard', 'crm_clients', 'crm_trainings', 'finance_plan'],
        'consultant' => ['dashboard', 'crm_clients', 'crm_subscriptions', 'crm_tickets', 'crm_reports', 'crm_contracts', 'crm_sync', 'finance_plan'],
        'finance' => ['dashboard', 'crm_clients', 'crm_subscriptions', 'licences', 'crm_contracts', 'finance', 'finance_caisse', 'finance_plan'],
        'caissier' => ['dashboard', 'finance_caisse'],
        'support' => ['dashboard', 'crm_clients', 'crm_tickets', 'crm_feedback', 'crm_sync', 'finance_plan'],
    ];
}

function adminEnsureAuthTables(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS t_admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        email VARCHAR(190) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(40) NOT NULL DEFAULT 'super_admin',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        last_login_at DATETIME NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_admin_email (email),
        INDEX idx_admin_role (role),
        INDEX idx_admin_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_admin_permissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        role VARCHAR(40) NOT NULL,
        module VARCHAR(60) NOT NULL,
        UNIQUE KEY uq_role_module (role, module),
        INDEX idx_perm_role (role)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_admin_user_roles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        role VARCHAR(40) NOT NULL,
        UNIQUE KEY uq_user_role (user_id, role),
        INDEX idx_ur_user (user_id),
        INDEX idx_ur_role (role)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    adminSeedPermissions($db);
    adminMigrateUserRoles($db);
    adminSeedSuperAdminFromEnv($db);
}

/** Copie t_admin_users.role vers la table multi-rôles (une fois par compte). */
function adminMigrateUserRoles(PDO $db): void
{
    $have = [];
    try {
        foreach ($db->query('SELECT DISTINCT user_id FROM t_admin_user_roles') as $row) {
            $have[(int)$row['user_id']] = true;
        }
    } catch (Throwable $e) {
        return;
    }
    $ins = $db->prepare('INSERT IGNORE INTO t_admin_user_roles (user_id, role) VALUES (?, ?)');
    foreach ($db->query('SELECT id, role FROM t_admin_users') as $u) {
        $id = (int)$u['id'];
        if (isset($have[$id])) {
            continue;
        }
        $role = trim((string)$u['role']);
        if ($role === '') {
            continue;
        }
        $ins->execute([$id, $role]);
    }
}

function adminSeedPermissions(PDO $db): void
{
    $ins = $db->prepare('INSERT IGNORE INTO t_admin_permissions (role, module) VALUES (?, ?)');
    foreach (adminRolePermissions() as $role => $modules) {
        foreach ($modules as $module) {
            $ins->execute([$role, $module]);
        }
    }
}

/**
 * Crée le 1er super_admin depuis ADMIN_PASSWORD_HASH si aucun utilisateur.
 */
function adminSeedSuperAdminFromEnv(PDO $db): void
{
    $count = (int)$db->query('SELECT COUNT(*) FROM t_admin_users')->fetchColumn();
    if ($count > 0) {
        return;
    }
    $app = require __DIR__ . '/app.php';
    $hash = (string)($app['admin_password_hash'] ?? '');
    if ($hash === '') {
        return;
    }
    $email = siteEnv('ADMIN_EMAIL', 'admin@imsystem.cd');
    $name = siteEnv('ADMIN_NAME', 'Super Admin');
    $db->prepare('INSERT INTO t_admin_users (name, email, password_hash, role, is_active) VALUES (?,?,?,?,1)')
        ->execute([$name, $email, $hash, 'super_admin']);
    $id = (int)$db->lastInsertId();
    if ($id > 0) {
        $db->prepare('INSERT IGNORE INTO t_admin_user_roles (user_id, role) VALUES (?, ?)')
            ->execute([$id, 'super_admin']);
    }
}

function adminLoggedIn(): bool
{
    return !empty($_SESSION['imsystem_admin']) && !empty($_SESSION['imsystem_admin_user_id']);
}

function adminCurrentUser(): ?array
{
    if (!adminLoggedIn()) {
        return null;
    }
    static $cached = null;
    static $cachedId = null;
    $id = (int)$_SESSION['imsystem_admin_user_id'];
    if ($cached !== null && $cachedId === $id) {
        return $cached;
    }
    try {
        $db = siteGetDb();
        adminEnsureAuthTables($db);
        $stmt = $db->prepare('SELECT id, name, email, role, is_active, last_login_at FROM t_admin_users WHERE id=? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || !(int)$row['is_active']) {
            adminLogoutSession();
            return null;
        }
        $row = adminHydrateUserRoles($db, $row);
        $cached = $row;
        $cachedId = $id;
        return $cached;
    } catch (Throwable $e) {
        $roles = $_SESSION['imsystem_admin_roles'] ?? [];
        if (!is_array($roles) || !$roles) {
            $legacy = (string)($_SESSION['imsystem_admin_role'] ?? 'super_admin');
            $roles = $legacy !== '' ? [$legacy] : ['super_admin'];
        }
        return [
            'id' => $id,
            'name' => (string)($_SESSION['imsystem_admin_name'] ?? 'Admin'),
            'email' => (string)($_SESSION['imsystem_admin_email'] ?? ''),
            'role' => adminPrimaryRole($roles),
            'roles' => $roles,
            'is_active' => 1,
        ];
    }
}

function adminCan(string $module): bool
{
    $user = adminCurrentUser();
    if (!$user) {
        return false;
    }
    $roles = adminUserRoles($user);
    if (in_array('super_admin', $roles, true)) {
        return true;
    }
    $matrix = adminRolePermissions();
    $allowed = [];
    foreach ($roles as $role) {
        foreach ($matrix[$role] ?? [] as $mod) {
            $allowed[$mod] = true;
        }
    }
    if (isset($allowed[$module])) {
        return true;
    }
    if (!$roles) {
        return false;
    }
    try {
        $db = siteGetDb();
        $in = implode(',', array_fill(0, count($roles), '?'));
        $stmt = $db->prepare("SELECT 1 FROM t_admin_permissions WHERE role IN ($in) AND module=? LIMIT 1");
        $stmt->execute([...$roles, $module]);
        return (bool)$stmt->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function adminRequireCan(string $module): void
{
    if (!adminCan($module)) {
        throw new RuntimeException('Accès refusé pour ce module.');
    }
}

function adminLogoutSession(): void
{
    unset(
        $_SESSION['imsystem_admin'],
        $_SESSION['imsystem_admin_user_id'],
        $_SESSION['imsystem_admin_role'],
        $_SESSION['imsystem_admin_roles'],
        $_SESSION['imsystem_admin_name'],
        $_SESSION['imsystem_admin_email']
    );
}

function adminSetSessionUser(array $user): void
{
    $roles = adminUserRoles($user);
    if (!$roles && !empty($user['role'])) {
        $roles = [(string)$user['role']];
    }
    session_regenerate_id(true);
    $_SESSION['imsystem_admin'] = true;
    $_SESSION['imsystem_admin_user_id'] = (int)$user['id'];
    $_SESSION['imsystem_admin_roles'] = $roles;
    $_SESSION['imsystem_admin_role'] = adminPrimaryRole($roles);
    $_SESSION['imsystem_admin_name'] = (string)$user['name'];
    $_SESSION['imsystem_admin_email'] = (string)$user['email'];
}

/**
 * Connexion email + mot de passe.
 * Compat : si email vide et hash .env valide, connecte le 1er super_admin (ou le crée).
 */
function adminAttemptLogin(string $email, string $password): bool
{
    $db = siteGetDb();
    adminEnsureAuthTables($db);
    $email = strtolower(trim($email));
    $password = (string)$password;

    if ($email !== '') {
        $stmt = $db->prepare('SELECT * FROM t_admin_users WHERE email=? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user || !(int)$user['is_active']) {
            return false;
        }
        if (!password_verify($password, (string)$user['password_hash'])) {
            return false;
        }
        $db->prepare('UPDATE t_admin_users SET last_login_at=NOW() WHERE id=?')->execute([(int)$user['id']]);
        adminSetSessionUser(adminHydrateUserRoles($db, $user));
        return true;
    }

    // Legacy : mot de passe seul — local uniquement
    if (!siteIsLocal()) {
        return false;
    }
    $app = require __DIR__ . '/app.php';
    $hash = (string)($app['admin_password_hash'] ?? '');
    if ($hash === '' || !password_verify($password, $hash)) {
        return false;
    }
    adminSeedSuperAdminFromEnv($db);
    $stmt = $db->query("SELECT * FROM t_admin_users WHERE role='super_admin' AND is_active=1 ORDER BY id ASC LIMIT 1");
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        return false;
    }
    // Si le hash .env a changé, resync le premier super_admin
    if (!password_verify($password, (string)$user['password_hash'])) {
        $db->prepare('UPDATE t_admin_users SET password_hash=? WHERE id=?')->execute([$hash, (int)$user['id']]);
        $user['password_hash'] = $hash;
    }
    $db->prepare('UPDATE t_admin_users SET last_login_at=NOW() WHERE id=?')->execute([(int)$user['id']]);
    adminSetSessionUser(adminHydrateUserRoles($db, $user));
    return true;
}

function adminListUsers(PDO $db): array
{
    adminEnsureAuthTables($db);
    $users = $db->query('SELECT id, name, email, role, is_active, last_login_at, created_at FROM t_admin_users ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
    $map = adminFetchRolesByUserIds($db, array_column($users, 'id'));
    foreach ($users as &$u) {
        $roles = $map[(int)$u['id']] ?? [];
        if (!$roles && !empty($u['role'])) {
            $roles = [(string)$u['role']];
        }
        $u['roles'] = $roles;
        $u['role'] = adminPrimaryRole($roles);
    }
    unset($u);
    return $users;
}

function adminGetUser(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT id, name, email, role, is_active, last_login_at, created_at FROM t_admin_users WHERE id=?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? adminHydrateUserRoles($db, $row) : null;
}

function adminRoleLabels(): array
{
    return [
        'super_admin' => 'Super admin',
        'commercial' => 'Commercial',
        'formateur' => 'Formateur',
        'consultant' => 'Consultant',
        'finance' => 'Finance',
        'caissier' => 'Caissier',
        'support' => 'Support',
    ];
}

function adminRoleHints(): array
{
    return [
        'super_admin' => 'Accès total, y compris la gestion des comptes',
        'commercial' => 'Clients, licences, messages',
        'formateur' => 'Clients et formations',
        'consultant' => 'Abonnements, tickets, rapports, contrats',
        'finance' => 'Direction, caisse, trésorerie, budget',
        'caissier' => 'Caisse bureau uniquement',
        'support' => 'Tickets, feedback, sync',
    ];
}

/** Rôles d’un utilisateur (tableau de clés). */
function adminUserRoles(?array $user = null): array
{
    if ($user === null) {
        $user = adminCurrentUser();
    }
    if (!$user) {
        return [];
    }
    if (!empty($user['roles']) && is_array($user['roles'])) {
        $roles = [];
        foreach ($user['roles'] as $r) {
            $r = trim((string)$r);
            if ($r !== '') {
                $roles[] = $r;
            }
        }
        return array_values(array_unique($roles));
    }
    $legacy = trim((string)($user['role'] ?? ''));
    return $legacy !== '' ? [$legacy] : [];
}

function adminHasRole(string $role, ?array $user = null): bool
{
    return in_array($role, adminUserRoles($user), true);
}

/** Rôle « principal » pour compat (colonne role + session). super_admin en priorité. */
function adminPrimaryRole(array $roles): string
{
    $roles = array_values(array_filter($roles, static fn($r) => $r !== ''));
    if (!$roles) {
        return 'support';
    }
    foreach (array_keys(adminRoleLabels()) as $key) {
        if (in_array($key, $roles, true)) {
            return $key;
        }
    }
    return (string)$roles[0];
}

function adminFormatRoles(array $roles): string
{
    $labels = adminRoleLabels();
    $out = [];
    foreach (array_keys($labels) as $key) {
        if (in_array($key, $roles, true)) {
            $out[] = $labels[$key];
        }
    }
    return $out ? implode(' · ', $out) : '—';
}

function adminFetchRolesByUserIds(PDO $db, array $ids): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) {
        return [];
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT user_id, role FROM t_admin_user_roles WHERE user_id IN ($in) ORDER BY id ASC");
    $stmt->execute($ids);
    $map = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $map[(int)$row['user_id']][] = (string)$row['role'];
    }
    return $map;
}

function adminHydrateUserRoles(PDO $db, array $user): array
{
    $id = (int)($user['id'] ?? 0);
    $roles = $id > 0 ? (adminFetchRolesByUserIds($db, [$id])[$id] ?? []) : [];
    if (!$roles && !empty($user['role'])) {
        $roles = [(string)$user['role']];
    }
    $user['roles'] = $roles;
    $user['role'] = adminPrimaryRole($roles);
    return $user;
}

function adminReplaceUserRoles(PDO $db, int $userId, array $roles): void
{
    $valid = array_keys(adminRoleLabels());
    $clean = [];
    foreach ($roles as $r) {
        $r = trim((string)$r);
        if (in_array($r, $valid, true)) {
            $clean[] = $r;
        }
    }
    $clean = array_values(array_unique($clean));
    if (!$clean) {
        throw new RuntimeException('Sélectionnez au moins un rôle.');
    }
    $db->prepare('DELETE FROM t_admin_user_roles WHERE user_id=?')->execute([$userId]);
    $ins = $db->prepare('INSERT INTO t_admin_user_roles (user_id, role) VALUES (?, ?)');
    foreach ($clean as $r) {
        $ins->execute([$userId, $r]);
    }
    $db->prepare('UPDATE t_admin_users SET role=? WHERE id=?')->execute([adminPrimaryRole($clean), $userId]);
}

function adminNormalizePostedRoles($posted): array
{
    if (!is_array($posted)) {
        $posted = $posted !== null && $posted !== '' ? [(string)$posted] : [];
    }
    $valid = array_keys(adminRoleLabels());
    $roles = [];
    foreach ($posted as $r) {
        $r = trim((string)$r);
        if (in_array($r, $valid, true)) {
            $roles[] = $r;
        }
    }
    return array_values(array_unique($roles));
}
