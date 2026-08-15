<?php
/**
 * Provisionnement MySQL tenant IM-SYSTEM.
 * Logique alignée sur investee-group.com/api/sync_universal_step3.php
 * Schéma : database/tenant/sync_db_schema.php (= real_db_apis/sync_db_schema.php)
 */
require_once __DIR__ . '/env.php';
require_once __DIR__ . '/licence.php';

/** @return array{host:string,port:string,user:string,pass:string,app_user:string,app_pass:string,schema_path:string,licence_db:string,api_base:string} */
function siteTenantDbConfig(): array
{
    $schemaDefault = dirname(__DIR__) . '/database/tenant/sync_db_schema.php';
    $schemaPath = trim((string)siteEnv('TENANT_SCHEMA_PATH', ''));
    if ($schemaPath === '') {
        $schemaPath = $schemaDefault;
    }

    // Defaults = même source que real_db_apis/config.php (fichier erp_db.php)
    $erpFile = __DIR__ . '/erp_db.php';
    $erp = is_readable($erpFile) ? (require $erpFile) : [];
    if (!is_array($erp)) {
        $erp = [];
    }

    $host = trim((string)siteEnv('TENANT_DB_HOST', ''));
    if ($host === '') {
        $host = (string)($erp['host'] ?? '127.0.0.1');
    }
    $port = trim((string)siteEnv('TENANT_DB_PORT', ''));
    if ($port === '') {
        $port = (string)($erp['port'] ?? '3306');
    }
    $user = trim((string)siteEnv('TENANT_DB_USER', ''));
    if ($user === '') {
        $user = (string)($erp['user'] ?? siteEnv('DB_USER', 'imsystem'));
    }
    $pass = siteEnv('TENANT_DB_PASS', '');
    if ($pass === '' && isset($erp['pass'])) {
        $pass = (string)$erp['pass'];
    }
    if ($pass === '') {
        $pass = (string)siteEnv('DB_PASS', '');
    }

    return [
        'host' => $host,
        'port' => $port,
        'user' => $user,
        'pass' => $pass,
        'app_user' => trim((string)siteEnv('TENANT_APP_USER', '')),
        'app_pass' => (string)siteEnv('TENANT_APP_PASS', ''),
        'schema_path' => $schemaPath,
        'licence_db' => (string)($erp['licence_db'] ?? 'inves2504808'),
        'api_base' => (string)($erp['api_base'] ?? 'https://api.imsystem.cd/real_db_apis'),
    ];
}

/**
 * Applique un host découvert via get_app_config (IP peut changer).
 */
function siteTenantApplyRuntimeHost(string $host): void
{
    $host = trim($host);
    if ($host === '') {
        return;
    }
    $GLOBALS['imsystem_tenant_runtime_host'] = $host;
}

function siteTenantPdoConnect(string $user, string $pass, ?string $dbName = null): PDO
{
    $cfg = siteTenantDbConfig();
    $host = (string)($GLOBALS['imsystem_tenant_runtime_host'] ?? $cfg['host']);
    if ($host === 'localhost') {
        $host = '127.0.0.1';
    }
    $dsn = $dbName
        ? sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $cfg['port'], $dbName)
        : sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $cfg['port']);

    // Aligné sur ebesoins_manager real_db_apis/config.php → getDbConnection()
    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 10,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
    ]);
}

function siteTenantAdminPdo(): PDO
{
    $cfg = siteTenantDbConfig();
    return siteTenantPdoConnect($cfg['user'], $cfg['pass'], null);
}

function siteTenantServerPdo(): PDO
{
    return siteTenantAdminPdo();
}

function siteTenantDatabasePdo(string $dbName): PDO
{
    $cfg = siteTenantDbConfig();
    $dbName = siteLicenceSanitizeDbName($dbName);
    siteLicenceAssertDbNameAllowed($dbName);
    $pdo = siteTenantPdoConnect($cfg['user'], $cfg['pass'], $dbName);
    $pdo->exec('SET SESSION wait_timeout = 28800');
    $pdo->exec('SET SESSION interactive_timeout = 28800');
    return $pdo;
}

/**
 * Nettoie un nom de BD existante (inves*, ims_*, …) sans forcer le préfixe ims_.
 */
function siteTenantSafeDbName(string $name): string
{
    $name = strtolower(trim($name));
    $name = preg_replace('/[^a-z0-9_]+/', '_', $name) ?? '';
    $name = trim($name, '_');
    if (strlen($name) > 64) {
        $name = substr($name, 0, 64);
        $name = rtrim($name, '_');
    }
    return $name;
}

function siteTenantAssertSafeDbName(string $dbName): void
{
    if ($dbName === '' || !preg_match('/^[a-z][a-z0-9_]{0,63}$/', $dbName)) {
        throw new RuntimeException('Nom de base de données invalide.');
    }
    if (in_array($dbName, siteLicenceReservedDbNames(), true)) {
        throw new RuntimeException('Ce nom de base est réservé et ne peut pas être utilisé.');
    }
}

/**
 * Connexion PDO à une BD tenant déjà existante (suivi consultance admin).
 */
function siteTenantDatabasePdoExisting(string $dbName): PDO
{
    $cfg = siteTenantDbConfig();
    $dbName = siteTenantSafeDbName($dbName);
    siteTenantAssertSafeDbName($dbName);
    $pdo = siteTenantPdoConnect($cfg['user'], $cfg['pass'], $dbName);
    $pdo->exec('SET SESSION wait_timeout = 28800');
    $pdo->exec('SET SESSION interactive_timeout = 28800');
    return $pdo;
}

function siteLicenceSanitizeDbName(string $name): string
{
    $name = strtolower(trim($name));
    $name = preg_replace('/[^a-z0-9_]+/', '_', $name) ?? '';
    $name = trim($name, '_');
    if ($name === '') {
        $name = 'client';
    }
    if (!str_starts_with($name, 'ims_')) {
        $name = 'ims_' . $name;
    }
    if (strlen($name) > 64) {
        $name = substr($name, 0, 64);
        $name = rtrim($name, '_');
    }
    return $name;
}

/** @return list<string> */
function siteLicenceReservedDbNames(): array
{
    return [
        'mysql',
        'information_schema',
        'performance_schema',
        'sys',
        'imsystem',
        'test',
        'phpmyadmin',
    ];
}

function siteLicenceAssertDbNameAllowed(string $dbName): void
{
    $dbName = siteLicenceSanitizeDbName($dbName);
    if ($dbName === '' || !preg_match('/^[a-z][a-z0-9_]{0,63}$/', $dbName)) {
        throw new RuntimeException('Nom de base de données invalide.');
    }
    if (in_array($dbName, siteLicenceReservedDbNames(), true)) {
        throw new RuntimeException('Ce nom de base est réservé et ne peut pas être utilisé.');
    }
}

/**
 * Comme investee resolveSyncSchemaScript().
 * @return array{0:string,1:string}
 */
function siteLicenceResolveSyncSchemaScript(): array
{
    $cfg = siteTenantDbConfig();
    $candidates = [
        (string)$cfg['schema_path'],
        dirname(__DIR__) . '/database/tenant/sync_db_schema.php',
        dirname(__DIR__) . '/api/real_db_apis/sync_db_schema.php',
        dirname(__DIR__) . '/real_db_apis/sync_db_schema.php',
    ];

    $checked = [];
    foreach ($candidates as $candidate) {
        $candidate = trim($candidate);
        if ($candidate === '') {
            continue;
        }
        $checked[] = $candidate;
        if (is_file($candidate) && is_readable($candidate)) {
            $content = file_get_contents($candidate);
            if ($content !== false && trim($content) !== '') {
                if (strpos($content, 'function syncSchemaRunAll') === false) {
                    throw new RuntimeException(
                        'sync_db_schema.php trouvé mais obsolète (syncSchemaRunAll manquant): ' . $candidate
                    );
                }
                return [$candidate, $content];
            }
        }
    }

    throw new RuntimeException(
        'Impossible de charger sync_db_schema.php. Chemins testés: ' . implode(' | ', $checked)
    );
}

function siteLicenceLoadSchemaRunner(): string
{
    [$path] = siteLicenceResolveSyncSchemaScript();
    if (!defined('SYNC_SCHEMA_EMBEDDED_RUN')) {
        define('SYNC_SCHEMA_EMBEDDED_RUN', true);
    }
    require_once $path;
    if (!function_exists('syncSchemaRunAll')) {
        throw new RuntimeException(
            'syncSchemaRunAll() introuvable dans ' . $path .
            ' — uploadez la version récente de sync_db_schema.php sur le serveur.'
        );
    }
    return $path;
}

function siteLicenceUpdateProvisionMeta(PDO $siteDb, int $licenceId, string $status, string $log): void
{
    siteEnsureLicenceTables($siteDb);
    $status = in_array($status, ['pending', 'ok', 'error'], true) ? $status : 'error';
    $log = mb_substr($log, 0, 65000);
    if ($status === 'ok') {
        $siteDb->prepare('UPDATE tlicence SET provision_status=?, provisioned_at=NOW(), provision_log=? WHERE id=?')
            ->execute([$status, $log, $licenceId]);
        return;
    }
    $siteDb->prepare('UPDATE tlicence SET provision_status=?, provision_log=? WHERE id=?')
        ->execute([$status, $log, $licenceId]);
}

function siteLicenceSqlQuoteIdent(string $name): string
{
    return '`' . str_replace('`', '``', $name) . '`';
}

function siteLicenceSqlQuoteLiteral(string $value): string
{
    return str_replace(["\\", "'"], ["\\\\", "''"], $value);
}

function siteLicenceGrantOnTenantDatabase(PDO $server, string $dbName, array $cfg): void
{
    $quotedDb = siteLicenceSqlQuoteIdent($dbName);
    $hosts = ['localhost', '127.0.0.1', '%'];
    $users = [];

    $provisionUser = trim((string)($cfg['user'] ?? ''));
    if ($provisionUser !== '') {
        $users[$provisionUser] = (string)($cfg['pass'] ?? '');
    }
    $appUser = trim((string)($cfg['app_user'] ?? ''));
    if ($appUser !== '') {
        $users[$appUser] = (string)($cfg['app_pass'] ?? '');
    }

    foreach ($users as $user => $pass) {
        $u = siteLicenceSqlQuoteLiteral($user);
        $p = siteLicenceSqlQuoteLiteral($pass);
        foreach ($hosts as $host) {
            $h = siteLicenceSqlQuoteLiteral($host);
            try {
                if ($pass !== '') {
                    $server->exec("CREATE USER IF NOT EXISTS '{$u}'@'{$h}' IDENTIFIED BY '{$p}'");
                } else {
                    $server->exec("CREATE USER IF NOT EXISTS '{$u}'@'{$h}'");
                }
            } catch (Throwable $e) {
            }
            try {
                $server->exec("GRANT ALL PRIVILEGES ON {$quotedDb}.* TO '{$u}'@'{$h}'");
            } catch (Throwable $e) {
            }
        }
    }

    try {
        $server->exec('FLUSH PRIVILEGES');
    } catch (Throwable $e) {
    }
}

/** Identique à investee summarizeActions() */
function siteLicenceSummarizeSyncActions(array $actions): array
{
    $summary = [
        'tables_created' => 0,
        'columns_added' => 0,
        'indexes_added' => 0,
        'tables_verified' => 0,
        'views_synced' => 0,
        'triggers_synced' => 0,
        'errors' => 0,
    ];

    foreach ($actions as $action) {
        $action = (string)$action;
        if (strpos($action, 'Table created:') !== false) {
            $summary['tables_created']++;
        } elseif (strpos($action, 'Column added:') !== false) {
            $summary['columns_added']++;
        } elseif (strpos($action, 'Index added:') !== false) {
            $summary['indexes_added']++;
        } elseif (strpos($action, 'Table verified:') !== false) {
            $summary['tables_verified']++;
        } elseif (strpos($action, 'View synced:') !== false) {
            $summary['views_synced']++;
        } elseif (strpos($action, 'Trigger synced:') !== false) {
            $summary['triggers_synced']++;
        } elseif (strpos($action, 'Error on ') !== false) {
            $summary['errors']++;
        }
    }

    return $summary;
}

/**
 * Même logique que investee-group.com/api/sync_universal_step3.php
 * (+ CREATE DATABASE / GRANT — étape manuelle côté investee).
 *
 * @param array<string,mixed> $licence
 * @return array{ok:bool,message:string,actions_count:int,database_name:string,summary?:array}
 */
function siteLicenceProvisionTenant(PDO $siteDb, array $licence): array
{
    @ignore_user_abort(true);
    @set_time_limit(0);
    @ini_set('max_execution_time', '0');
    @ini_set('memory_limit', '1024M');

    $licenceId = (int)($licence['id'] ?? 0);
    if ($licenceId < 1) {
        throw new RuntimeException('Licence invalide pour le provisionnement.');
    }

    $dbName = siteLicenceSanitizeDbName((string)($licence['database_name'] ?? ''));
    siteLicenceAssertDbNameAllowed($dbName);
    $clientName = (string)($licence['client_name'] ?? '');

    if ($dbName !== (string)($licence['database_name'] ?? '')) {
        $siteDb->prepare('UPDATE tlicence SET database_name=? WHERE id=?')->execute([$dbName, $licenceId]);
        $licence['database_name'] = $dbName;
    }

    siteLicenceUpdateProvisionMeta($siteDb, $licenceId, 'pending', 'Sync schéma (investee step3) en cours…');

    try {
        $cfg = siteTenantDbConfig();

        // CREATE DATABASE + GRANT (investee faisait ça hors app)
        $server = siteTenantServerPdo();
        $quoted = siteLicenceSqlQuoteIdent($dbName);
        $server->exec("CREATE DATABASE IF NOT EXISTS {$quoted} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        siteLicenceGrantOnTenantDatabase($server, $dbName, $cfg);

        // SYNC_SCHEMA_EMBEDDED_RUN + require sync_db_schema.php
        $syncScriptPath = siteLicenceLoadSchemaRunner();

        // Connexion tenant — même DSN / options que step3
        $host = $cfg['host'] === 'localhost' ? '127.0.0.1' : $cfg['host'];
        $port = $cfg['port'] ?: '3306';
        $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 300,
        ]);
        $pdo->exec('SET SESSION wait_timeout = 28800');
        $pdo->exec('SET SESSION interactive_timeout = 28800');

        $syncResult = syncSchemaRunAll($pdo);

        if ($syncResult && isset($syncResult['status']) && $syncResult['status'] === 'success') {
            $actions = $syncResult['actions'] ?? [];
            $actionsCount = count($actions);
            $summary = siteLicenceSummarizeSyncActions($actions);
            $preview = array_slice($actions, 0, 12);

            $log = "OK — sync_universal_step3 logic\n"
                . "client={$clientName}\n"
                . "database={$dbName}\n"
                . "sync_script={$syncScriptPath}\n"
                . 'summary=' . json_encode($summary, JSON_UNESCAPED_UNICODE) . "\n"
                . "actions_count={$actionsCount}\n"
                . "preview:\n" . implode("\n", array_map('strval', $preview));

            siteLicenceUpdateProvisionMeta($siteDb, $licenceId, 'ok', $log);

            return [
                'ok' => true,
                'message' => 'Synchronisation réussie (step3) sur « ' . $dbName . ' » — '
                    . 'créées=' . $summary['tables_created']
                    . ' cols+=' . $summary['columns_added']
                    . ' idx+=' . $summary['indexes_added']
                    . ' vérifiées=' . $summary['tables_verified']
                    . ' views=' . $summary['views_synced']
                    . ' triggers=' . $summary['triggers_synced']
                    . ' errors=' . $summary['errors'] . '.',
                'actions_count' => $actionsCount,
                'database_name' => $dbName,
                'summary' => $summary,
            ];
        }

        $err = (string)($syncResult['message'] ?? 'Échec de la synchronisation');
        siteLicenceUpdateProvisionMeta($siteDb, $licenceId, 'error', $err);
        return [
            'ok' => false,
            'message' => $err,
            'actions_count' => 0,
            'database_name' => $dbName,
        ];
    } catch (Throwable $e) {
        $safe = preg_replace('/password[=:]\s*\S+/i', 'password=***', $e->getMessage()) ?? $e->getMessage();
        if (str_contains($safe, '1044') || str_contains($safe, 'Access denied')) {
            $safe .= ' — Donnez à « imsystem » le droit CREATE/ALL via database/tenant/grant_imsystem_privileges.sql';
        }
        siteLicenceUpdateProvisionMeta($siteDb, $licenceId, 'error', $safe);
        return [
            'ok' => false,
            'message' => 'Provisionnement échoué : ' . $safe,
            'actions_count' => 0,
            'database_name' => $dbName,
        ];
    }
}
