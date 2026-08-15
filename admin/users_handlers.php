<?php
/** Handlers admin — utilisateurs */

function adminHandleUserAction(PDO $db, string $action): ?string
{
    require_once __DIR__ . '/../config/admin_auth.php';
    adminEnsureAuthTables($db);

    if (!in_array($action, ['save_admin_user', 'delete_admin_user', 'toggle_admin_user'], true)) {
        return null;
    }
    adminRequireCan('users');

    if ($action === 'save_admin_user') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $roles = adminNormalizePostedRoles($_POST['roles'] ?? []);
        $password = (string)($_POST['password'] ?? '');
        $active = isset($_POST['is_active']) ? 1 : 0;
        if (!$roles) {
            throw new RuntimeException('Sélectionnez au moins un rôle.');
        }
        $primary = adminPrimaryRole($roles);
        if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Nom et email valides obligatoires.');
        }
        if ($id > 0) {
            $chk = $db->prepare('SELECT id FROM t_admin_users WHERE email=? AND id<>?');
            $chk->execute([$email, $id]);
            if ($chk->fetchColumn()) {
                throw new RuntimeException('Cet email est déjà utilisé.');
            }
            if ($password !== '') {
                if (strlen($password) < 8) {
                    throw new RuntimeException('Mot de passe : 8 caractères minimum.');
                }
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $db->prepare('UPDATE t_admin_users SET name=?, email=?, role=?, is_active=?, password_hash=? WHERE id=?')
                    ->execute([$name, $email, $primary, $active, $hash, $id]);
            } else {
                $db->prepare('UPDATE t_admin_users SET name=?, email=?, role=?, is_active=? WHERE id=?')
                    ->execute([$name, $email, $primary, $active, $id]);
            }
            adminReplaceUserRoles($db, $id, $roles);
        } else {
            if (strlen($password) < 8) {
                throw new RuntimeException('Mot de passe : 8 caractères minimum.');
            }
            $chk = $db->prepare('SELECT id FROM t_admin_users WHERE email=?');
            $chk->execute([$email]);
            if ($chk->fetchColumn()) {
                throw new RuntimeException('Cet email est déjà utilisé.');
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $db->prepare('INSERT INTO t_admin_users (name, email, password_hash, role, is_active) VALUES (?,?,?,?,?)')
                ->execute([$name, $email, $hash, $primary, $active]);
            $newId = (int)$db->lastInsertId();
            adminReplaceUserRoles($db, $newId, $roles);
        }
        return 'users';
    }

    if ($action === 'toggle_admin_user') {
        $id = (int)($_POST['id'] ?? 0);
        $me = adminCurrentUser();
        if ($me && (int)$me['id'] === $id) {
            throw new RuntimeException('Vous ne pouvez pas désactiver votre propre compte.');
        }
        $db->prepare('UPDATE t_admin_users SET is_active = IF(is_active=1,0,1) WHERE id=?')->execute([$id]);
        return 'users';
    }

    if ($action === 'delete_admin_user') {
        $id = (int)($_POST['id'] ?? 0);
        $me = adminCurrentUser();
        if ($me && (int)$me['id'] === $id) {
            throw new RuntimeException('Vous ne pouvez pas supprimer votre propre compte.');
        }
        $count = (int)$db->query('SELECT COUNT(*) FROM t_admin_users')->fetchColumn();
        if ($count <= 1) {
            throw new RuntimeException('Impossible de supprimer le dernier utilisateur.');
        }
        $db->prepare('DELETE FROM t_admin_user_roles WHERE user_id=?')->execute([$id]);
        $db->prepare('DELETE FROM t_admin_users WHERE id=?')->execute([$id]);
        return 'users';
    }

    return null;
}
