<?php
/**
 * Gestion des licences IM-SYSTEM (catalogue multi-tenant)
 * Compatible ERP Flutter : POST /api/verify_licence.php
 * Domaine cible : imsystem.cd
 */

function siteEnsureLicenceTables(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS tlicence (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        licence_key VARCHAR(100) NOT NULL UNIQUE,
        subdomain VARCHAR(100) NOT NULL DEFAULT '',
        database_name VARCHAR(100) NOT NULL,
        client_name VARCHAR(200) NOT NULL,
        date_activation DATE NOT NULL,
        date_expiration DATE NOT NULL,
        pc_limit INT NOT NULL DEFAULT 1,
        status ENUM('active','expired','suspended') NOT NULL DEFAULT 'active',
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_licence_status (status),
        INDEX idx_licence_db (database_name),
        INDEX idx_licence_sub (subdomain)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS tlicence_pc (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        licence_id BIGINT NOT NULL,
        pc_identifier VARCHAR(255) NOT NULL,
        pc_name VARCHAR(100) NULL,
        activated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_tlicence_pc_licence FOREIGN KEY (licence_id) REFERENCES tlicence(id) ON DELETE CASCADE,
        UNIQUE KEY unique_pc_per_licence (licence_id, pc_identifier)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_licence_modules_catalog (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(50) NOT NULL UNIQUE,
        name VARCHAR(100) NOT NULL,
        description TEXT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        sort_order INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS tlicence_modules (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        licence_id BIGINT NOT NULL,
        module_id INT NOT NULL,
        assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_tlm_licence FOREIGN KEY (licence_id) REFERENCES tlicence(id) ON DELETE CASCADE,
        CONSTRAINT fk_tlm_module FOREIGN KEY (module_id) REFERENCES t_licence_modules_catalog(id) ON DELETE CASCADE,
        UNIQUE KEY unique_licence_module (licence_id, module_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Colonnes provisionnement BD tenant (idempotent)
    $provCols = [
        'provision_status' => "ENUM('pending','ok','error') NOT NULL DEFAULT 'pending'",
        'provisioned_at' => 'DATETIME NULL DEFAULT NULL',
        'provision_log' => 'TEXT NULL',
        'erp_api_url' => 'VARCHAR(512) NULL DEFAULT NULL',
    ];
    foreach ($provCols as $col => $def) {
        $chk = $db->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tlicence' AND COLUMN_NAME = ?");
        $chk->execute([$col]);
        if ((int)$chk->fetchColumn() === 0) {
            $db->exec("ALTER TABLE tlicence ADD COLUMN `{$col}` {$def}");
        }
    }

    // Seed + compléter le catalogue depuis module_catalog.php
    siteLicenceSyncCatalogModules($db);
}

/** Ajoute les modules manquants au catalogue licences (idempotent). */
function siteLicenceSyncCatalogModules(PDO $db): void
{
    if (!function_exists('siteModuleDetailsCatalog')) {
        require_once __DIR__ . '/module_catalog.php';
    }
    $catalog = siteModuleDetailsCatalog();
    $sort = 10;
    $st = $db->prepare(
        'INSERT IGNORE INTO t_licence_modules_catalog (code, name, description, sort_order, is_active) VALUES (?,?,?,?,1)'
    );
    foreach ($catalog as $name => $row) {
        if (!is_array($row)) {
            continue;
        }
        $code = trim((string)($row['code'] ?? ''));
        if ($code === '') {
            continue;
        }
        $label = is_string($name) ? $name : $code;
        $desc = trim((string)($row['summary'] ?? ''));
        $st->execute([$code, $label, $desc, $sort]);
        $sort += 10;
    }
}

function siteLicenceGenerateKey(): string
{
    $chunk = static function (): string {
        return strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    };
    return $chunk() . '-' . $chunk() . '-' . $chunk();
}

/** @return list<array<string,mixed>> */
function siteLicenceList(PDO $db): array
{
    siteEnsureLicenceTables($db);
    $sql = "SELECT l.*,
                   (SELECT COUNT(*) FROM tlicence_pc lp WHERE lp.licence_id = l.id) AS pc_used
            FROM tlicence l
            ORDER BY l.id DESC";
    return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function siteLicenceById(PDO $db, int $id): ?array
{
    siteEnsureLicenceTables($db);
    $st = $db->prepare('SELECT * FROM tlicence WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function siteLicenceByKey(PDO $db, string $key): ?array
{
    siteEnsureLicenceTables($db);
    $st = $db->prepare('SELECT * FROM tlicence WHERE licence_key = ?');
    $st->execute([trim($key)]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/** @return list<array<string,mixed>> */
function siteLicenceCatalogModules(PDO $db, bool $activeOnly = true): array
{
    siteEnsureLicenceTables($db);
    $sql = 'SELECT * FROM t_licence_modules_catalog';
    if ($activeOnly) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, name ASC';
    return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/** @return list<int> */
function siteLicenceModuleIds(PDO $db, int $licenceId): array
{
    $st = $db->prepare('SELECT module_id FROM tlicence_modules WHERE licence_id = ?');
    $st->execute([$licenceId]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []);
}

/** @return list<string> */
function siteLicenceModuleCodes(PDO $db, string $licenceKey): array
{
    siteEnsureLicenceTables($db);
    $sql = 'SELECT m.code
            FROM tlicence_modules lm
            JOIN t_licence_modules_catalog m ON m.id = lm.module_id
            JOIN tlicence l ON l.id = lm.licence_id
            WHERE l.licence_key = ? AND l.status = \'active\' AND m.is_active = 1
            ORDER BY m.sort_order, m.code';
    $st = $db->prepare($sql);
    $st->execute([trim($licenceKey)]);
    return array_values(array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []));
}

/** @return list<array<string,mixed>> */
function siteLicencePcs(PDO $db, int $licenceId): array
{
    $st = $db->prepare('SELECT * FROM tlicence_pc WHERE licence_id = ? ORDER BY activated_at DESC');
    $st->execute([$licenceId]);
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/**
 * Vérifie / active une licence pour un PC (compat Flutter).
 * @return array{ok:bool,http:int,payload:array}
 */
function siteLicenceVerify(PDO $db, string $licenceKey, string $pcIdentifier, string $pcName = 'PC Inconnu'): array
{
    siteEnsureLicenceTables($db);
    $licenceKey = trim($licenceKey);
    $pcIdentifier = trim($pcIdentifier);
    $pcName = trim($pcName) !== '' ? trim($pcName) : 'PC Inconnu';

    if ($licenceKey === '' || $pcIdentifier === '') {
        return [
            'ok' => false,
            'http' => 400,
            'payload' => [
                'success' => false,
                'message' => 'Paramètres licence_key et pc_identifier requis.',
                'timestamp' => date('Y-m-d H:i:s'),
            ],
        ];
    }

    $licence = siteLicenceByKey($db, $licenceKey);
    if (!$licence) {
        return [
            'ok' => false,
            'http' => 403,
            'payload' => [
                'success' => false,
                'message' => 'Licence invalide ou inexistante.',
                'timestamp' => date('Y-m-d H:i:s'),
            ],
        ];
    }

    $status = (string)$licence['status'];
    if ($status === 'active' && strtotime((string)$licence['date_expiration']) < time()) {
        $db->prepare("UPDATE tlicence SET status = 'expired' WHERE id = ?")->execute([(int)$licence['id']]);
        $status = 'expired';
        $licence['status'] = 'expired';
    }

    if ($status !== 'active') {
        return [
            'ok' => false,
            'http' => 403,
            'payload' => [
                'success' => false,
                'message' => 'Cette licence est ' . $status . '.',
                'timestamp' => date('Y-m-d H:i:s'),
            ],
        ];
    }

    $st = $db->prepare('SELECT id FROM tlicence_pc WHERE licence_id = ? AND pc_identifier = ?');
    $st->execute([(int)$licence['id'], $pcIdentifier]);
    $existing = $st->fetchColumn();

    if (!$existing) {
        $countSt = $db->prepare('SELECT COUNT(*) FROM tlicence_pc WHERE licence_id = ?');
        $countSt->execute([(int)$licence['id']]);
        $count = (int)$countSt->fetchColumn();
        $limit = (int)$licence['pc_limit'];
        if ($count >= $limit) {
            return [
                'ok' => false,
                'http' => 403,
                'payload' => [
                    'success' => false,
                    'message' => 'Limite de PC atteinte pour cette licence (Max: ' . $limit . ').',
                    'timestamp' => date('Y-m-d H:i:s'),
                ],
            ];
        }
        $ins = $db->prepare('INSERT INTO tlicence_pc (licence_id, pc_identifier, pc_name) VALUES (?,?,?)');
        $ins->execute([(int)$licence['id'], $pcIdentifier, $pcName]);
    }

    $modules = siteLicenceModuleCodes($db, $licenceKey);

    return [
        'ok' => true,
        'http' => 200,
        'payload' => [
            'success' => true,
            'message' => 'Licence validée avec succès pour ' . $licence['client_name'] . '.',
            'data' => [
                'licence_key' => $licenceKey,
                'client_name' => $licence['client_name'],
                'database_name' => $licence['database_name'],
                'subdomain' => $licence['subdomain'],
                'expires_at' => $licence['date_expiration'],
                'pc_limit' => (int)$licence['pc_limit'],
                'status' => 'active',
                'modules' => $modules,
                'platform_url' => siteLicencePlatformUrl(),
                'erp_api_url' => siteLicenceNormalizeErpApiUrl($licence['erp_api_url'] ?? null) ?: null,
            ],
            'timestamp' => date('Y-m-d H:i:s'),
        ],
    ];
}

function siteLicencePlatformUrl(): string
{
    $app = require __DIR__ . '/app.php';
    return rtrim((string)($app['platform_url'] ?? 'https://app.imsystem.cd'), '/');
}

/**
 * Serveurs API ERP officiels (création / admin Flutter).
 *
 * @return array<string, string> url => label
 */
function siteLicenceErpApiUrlPresets(): array
{
    return [
        'https://api.imsystem.cd/real_db_apis' => 'api.imsystem.cd',
    ];
}

/** Bascule les anciennes URLs ERP vers api.imsystem.cd. */
function siteLicenceMigrateLegacyErpApiUrls(PDO $db): void
{
    $new = 'https://api.imsystem.cd/real_db_apis';
    try {
        if (!$db->query("SHOW TABLES LIKE 'tlicence'")->fetch()) {
            return;
        }
        if (!$db->query("SHOW COLUMNS FROM tlicence LIKE 'erp_api_url'")->fetch()) {
            return;
        }
        $db->prepare(
            "UPDATE tlicence SET erp_api_url = ?
             WHERE erp_api_url IS NULL OR erp_api_url = ''
                OR erp_api_url LIKE '%imsystem.investee-group.com%'"
        )->execute([$new]);
    } catch (Throwable $e) {
    }
}

function siteLicenceNormalizeErpApiUrl(?string $url): string
{
    return rtrim(trim((string) $url), '/');
}

function siteLicenceDefaultErpApiUrl(): string
{
    $app = require __DIR__ . '/app.php';
    $fromEnv = siteLicenceNormalizeErpApiUrl($app['erp_api_url'] ?? '');
    $presets = siteLicenceErpApiUrlPresets();
    if ($fromEnv !== '' && isset($presets[$fromEnv])) {
        return $fromEnv;
    }
    return 'https://api.imsystem.cd/real_db_apis';
}

/** Valide et retourne une URL preset, ou lance RuntimeException. */
function siteLicenceResolveErpApiUrl(?string $url, bool $required = true): string
{
    $cleaned = siteLicenceNormalizeErpApiUrl($url);
    $presets = siteLicenceErpApiUrlPresets();
    if ($cleaned === '') {
        if ($required) {
            throw new RuntimeException('Sélectionnez un serveur API (api.imsystem.cd).');
        }
        return '';
    }
    if (!isset($presets[$cleaned])) {
        throw new RuntimeException('Serveur API invalide. Choisissez api.imsystem.cd.');
    }
    return $cleaned;
}

function siteLicenceApiBaseUrl(): string
{
    $app = require __DIR__ . '/app.php';
    if (!empty($app['licence_api_url'])) {
        return rtrim((string)$app['licence_api_url'], '/');
    }
    return rtrim((string)($app['base_url'] ?? 'https://imsystem.cd'), '/') . '/api';
}

function siteLicenceCorsHeaders(): void
{
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-Licence-Key, X-Database-Name, Accept, Origin');
    header('Access-Control-Expose-Headers: X-Licence-Key, X-Database-Name');
    header('Access-Control-Max-Age: 86400');
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}
