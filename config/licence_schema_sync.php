<?php
/**
 * Synchronisation universelle du schéma — logique investee step1/2/backup/step3
 * pour toutes les licences actives IM-SYSTEM.
 */
require_once __DIR__ . '/licence_provision.php';

/** @return list<array<string,mixed>> */
function siteLicenceSyncListActiveDatabases(PDO $licenceDb): array
{
    siteEnsureLicenceTables($licenceDb);
    $sql = "SELECT id, database_name, client_name, licence_key, status, subdomain, provision_status
            FROM tlicence
            WHERE status = 'active'
            ORDER BY client_name, id";
    return $licenceDb->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/** Connexion PDO à une BD tenant (même style que step2/step3 investee). */
function siteLicenceSyncTenantPdo(string $dbName): PDO
{
    $cfg = siteTenantDbConfig();
    $host = $cfg['host'] === 'localhost' ? '127.0.0.1' : $cfg['host'];
    $port = $cfg['port'] ?: '3306';
    $dbName = siteLicenceSanitizeDbName($dbName);
    siteLicenceAssertDbNameAllowed($dbName);
    $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 300,
    ]);
    $pdo->exec('SET SESSION wait_timeout = 28800');
    $pdo->exec('SET SESSION interactive_timeout = 28800');
    return $pdo;
}

/**
 * @return array{0:list<string>,1:list<string>,2:string,3:array<string,list<string>>,4:bool}
 */
function siteLicenceSyncLoadReference(): array
{
    $syncPath = siteLicenceLoadSchemaRunner();
    $content = file_get_contents($syncPath) ?: '';

    $tables = function_exists('syncSchemaGetReferenceTableNames')
        ? syncSchemaGetReferenceTableNames()
        : siteLicenceSyncExtractTableNames($content);

    if (function_exists('syncSchemaCollectEmbeddedModuleTableNames')) {
        $tables = array_values(array_unique(array_merge(
            $tables,
            syncSchemaCollectEmbeddedModuleTableNames()
        )));
        sort($tables);
    }

    $columns = function_exists('syncSchemaGetReferenceTableColumns')
        ? syncSchemaGetReferenceTableColumns()
        : [];

    $views = siteLicenceSyncExtractViewNames($content);
    $complete = count($tables) >= 120 && in_array('tdepot_emballage', $tables, true);

    return [$tables, $views, $syncPath, $columns, $complete];
}

/** @return list<string> */
function siteLicenceSyncExtractTableNames(string $content): array
{
    preg_match_all(
        "/'([A-Za-z0-9_]+)'\\s*=>\\s*\\[\\s*'columns'\\s*=>/m",
        $content,
        $tableMatches
    );
    return array_values(array_unique($tableMatches[1] ?? []));
}

/** @return list<string> */
function siteLicenceSyncExtractViewNames(string $content): array
{
    preg_match_all("/'([A-Za-z0-9_]+)'\\s*=>\\s*\"SELECT\\s+/m", $content, $viewMatches);
    return array_values(array_unique($viewMatches[1] ?? []));
}

/** STEP 1 */
function siteLicenceSyncStep1List(PDO $licenceDb): array
{
    $databases = siteLicenceSyncListActiveDatabases($licenceDb);
    return [
        'success' => $databases !== [],
        'total_databases' => count($databases),
        'databases' => $databases,
        'message' => $databases === []
            ? 'Aucune base de données active trouvée'
            : count($databases) . ' bases de données trouvées',
    ];
}

/** STEP 2 — compare chaque BD au schéma de référence */
function siteLicenceSyncStep2Analyze(PDO $licenceDb, ?string $onlyDatabase = null): array
{
    @set_time_limit(0);
    @ini_set('memory_limit', '1024M');

    $databases = siteLicenceSyncListActiveDatabases($licenceDb);
    if ($onlyDatabase !== null && $onlyDatabase !== '') {
        $onlyDatabase = siteLicenceSanitizeDbName($onlyDatabase);
        $databases = array_values(array_filter(
            $databases,
            static fn($d) => siteLicenceSanitizeDbName((string)$d['database_name']) === $onlyDatabase
        ));
    }

    [$referenceSchema, $referenceViews, $referenceSource, $referenceColumns, $referenceComplete] = siteLicenceSyncLoadReference();

    $results = [];
    $totalMissingTables = 0;
    $totalMissingColumns = 0;
    $totalMissingViews = 0;

    foreach ($databases as $db) {
        $dbName = (string)$db['database_name'];
        $dbResult = [
            'database' => $dbName,
            'client' => $db['client_name'],
            'licence_key' => $db['licence_key'],
            'status' => 'pending',
            'missing_tables' => [],
            'missing_columns' => [],
            'missing_views' => [],
            'tables_count' => 0,
            'columns_count' => 0,
            'views_count' => 0,
        ];

        try {
            $pdo = siteLicenceSyncTenantPdo($dbName);
            $safeDb = str_replace('`', '``', $dbName);

            $stmt = $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'");
            $existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
            $dbResult['tables_count'] = count($existingTables);

            $missingTables = array_values(array_diff($referenceSchema, $existingTables));
            $dbResult['missing_tables'] = $missingTables;
            $dbResult['missing_depot_relais_tables'] = array_values(array_filter(
                $missingTables,
                static fn($table) => str_starts_with((string)$table, 'tdepot_')
            ));
            $totalMissingTables += count($missingTables);

            if (!empty($referenceColumns)) {
                foreach ($referenceColumns as $tableName => $expectedCols) {
                    if (!in_array($tableName, $existingTables, true)) {
                        continue;
                    }
                    $colStmt = $pdo->query('SHOW COLUMNS FROM `' . str_replace('`', '``', $tableName) . '`');
                    $existingCols = [];
                    while ($row = $colStmt->fetch(PDO::FETCH_ASSOC)) {
                        $existingCols[] = $row['Field'];
                    }
                    $missingCols = array_values(array_diff($expectedCols, $existingCols));
                    if ($missingCols !== []) {
                        $dbResult['missing_columns'][$tableName] = $missingCols;
                        $totalMissingColumns += count($missingCols);
                    }
                }
            }

            $stmt = $pdo->query("SELECT TABLE_NAME FROM information_schema.VIEWS WHERE TABLE_SCHEMA = DATABASE()");
            $existingViews = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
            $dbResult['views_count'] = count($existingViews);

            $missingViews = array_values(array_diff($referenceViews, $existingViews));
            $dbResult['missing_views'] = $missingViews;
            $totalMissingViews += count($missingViews);

            $dbResult['status'] = 'analyzed';
        } catch (Throwable $e) {
            $dbResult['status'] = 'error';
            $dbResult['error'] = $e->getMessage();
        }

        $results[] = $dbResult;
    }

    return [
        'success' => true,
        'analyzed_count' => count($results),
        'databases' => $results,
        'total_missing_tables' => $totalMissingTables,
        'total_missing_columns' => $totalMissingColumns,
        'total_missing_views' => $totalMissingViews,
        'reference_table_count' => count($referenceSchema),
        'reference_view_count' => count($referenceViews),
        'reference_source' => $referenceSource,
        'reference_complete' => $referenceComplete,
        'depot_relais_in_reference' => in_array('tdepot_emballage', $referenceSchema, true),
        'message' => $referenceComplete
            ? 'Analyse complétée'
            : 'ATTENTION: schéma de référence incomplet — déployez sync_db_schema.php à jour',
    ];
}

/** @return array{0:string,1:string} [parentDir, timestampedDir] */
function siteLicenceSyncResolveBackupDir(): array
{
    $timestamp = date('Y-m-d_H-i-s');
    $root = dirname(__DIR__);
    $candidates = [
        $root . '/backup/bd',
        $root . '/storage/backup/bd',
        sys_get_temp_dir() . '/imsystem_backup_bd',
    ];
    $attempts = [];
    foreach ($candidates as $candidate) {
        $attempts[] = $candidate;
        if (!is_dir($candidate) && !@mkdir($candidate, 0755, true)) {
            continue;
        }
        if (!is_writable($candidate)) {
            continue;
        }
        $backupDir = rtrim($candidate, '/\\') . DIRECTORY_SEPARATOR . $timestamp;
        if (!is_dir($backupDir) && !@mkdir($backupDir, 0755, true)) {
            continue;
        }
        if (!is_writable($backupDir)) {
            continue;
        }
        return [$candidate, $backupDir];
    }
    throw new RuntimeException(
        'Impossible de créer le dossier de backup. Chemins testés: ' . implode(' | ', $attempts)
    );
}

function siteLicenceSyncFormatBytes(int $bytes, int $precision = 2): string
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = (int)floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1024 ** $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

function siteLicenceSyncGenerateDump(PDO $pdo, string $dbName): string
{
    $output = "-- Database: `$dbName`\n";
    $output .= '-- Generation time: ' . date('Y-m-d H:i:s') . "\n";
    $output .= '-- IM-SYSTEM schema sync backup\n\n';
    $output .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
    $output .= "START TRANSACTION;\n";
    $output .= "SET time_zone = \"+00:00\";\n\n";

    $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN) ?: [];
    foreach ($tables as $table) {
        $t = str_replace('`', '``', (string)$table);
        $output .= "--\n-- Table structure for table `$t`\n--\n\n";
        $output .= "DROP TABLE IF EXISTS `$t`;\n";
        $createTable = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_ASSOC);
        $output .= ($createTable['Create Table'] ?? '') . ";\n\n";

        $rows = $pdo->query("SELECT * FROM `$t`")->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) {
            $output .= "--\n-- Dumping data for table `$t`\n--\n\n";
            $output .= "LOCK TABLES `$t` WRITE;\n";
            $chunkSize = 100;
            $chunks = array_chunk($rows, $chunkSize);
            foreach ($chunks as $chunk) {
                $values = [];
                $columns = '';
                foreach ($chunk as $row) {
                    if ($columns === '') {
                        $columns = '`' . implode('`, `', array_map(
                            static fn($k) => str_replace('`', '``', (string)$k),
                            array_keys($row)
                        )) . '`';
                    }
                    $escaped = array_map(static function ($val) use ($pdo) {
                        if ($val === null) {
                            return 'NULL';
                        }
                        if (is_int($val) || is_float($val)) {
                            return (string)$val;
                        }
                        return $pdo->quote((string)$val);
                    }, array_values($row));
                    $values[] = '(' . implode(',', $escaped) . ')';
                }
                $output .= "INSERT INTO `$t` ($columns) VALUES\n  " . implode(",\n  ", $values) . ";\n";
            }
            $output .= "UNLOCK TABLES;\n\n";
        }
    }

    $views = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'")->fetchAll(PDO::FETCH_COLUMN) ?: [];
    foreach ($views as $view) {
        $v = str_replace('`', '``', (string)$view);
        $createView = $pdo->query("SHOW CREATE VIEW `$v`")->fetch(PDO::FETCH_ASSOC);
        $output .= "DROP VIEW IF EXISTS `$v`;\n";
        $output .= ($createView['Create View'] ?? '') . ";\n\n";
    }

    $triggers = $pdo->query('SHOW TRIGGERS')->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($triggers as $trigger) {
        $name = $trigger['Trigger'] ?? '';
        $stmt = $trigger['Statement'] ?? ($trigger['SQL Original Statement'] ?? '');
        if ($name === '' || $stmt === '') {
            continue;
        }
        $output .= "DROP TRIGGER IF EXISTS `" . str_replace('`', '``', $name) . "`;\n";
        // Recreate via original statement if available
        if (!empty($trigger['SQL Original Statement'])) {
            $output .= $trigger['SQL Original Statement'] . ";\n\n";
        }
    }

    $output .= "COMMIT;\n";
    return $output;
}

/** STEP 3a — backup */
function siteLicenceSyncStep3Backup(PDO $licenceDb, ?string $onlyDatabase = null): array
{
    @set_time_limit(0);
    @ini_set('memory_limit', '1024M');
    $startTime = microtime(true);

    $databases = siteLicenceSyncListActiveDatabases($licenceDb);
    if ($onlyDatabase !== null && $onlyDatabase !== '') {
        $onlyDatabase = siteLicenceSanitizeDbName($onlyDatabase);
        $databases = array_values(array_filter(
            $databases,
            static fn($d) => siteLicenceSanitizeDbName((string)$d['database_name']) === $onlyDatabase
        ));
    }

    [$parentDir, $backupDir] = siteLicenceSyncResolveBackupDir();
    $results = [
        'success' => true,
        'total_databases' => count($databases),
        'backup_results' => [],
        'summary' => ['success' => 0, 'failed' => 0],
        'backup_directory' => str_replace('\\', '/', $backupDir),
        'backup_parent' => str_replace('\\', '/', $parentDir),
        'timestamp' => date('Y-m-d H:i:s'),
    ];

    foreach ($databases as $db) {
        $dbName = (string)$db['database_name'];
        $backupResult = [
            'database' => $dbName,
            'client' => $db['client_name'],
            'status' => 'pending',
        ];
        try {
            $filename = $dbName . '_' . date('Y-m-d_H-i-s') . '.sql';
            $backupPath = $backupDir . DIRECTORY_SEPARATOR . $filename;
            $pdo = siteLicenceSyncTenantPdo($dbName);
            $sql = siteLicenceSyncGenerateDump($pdo, $dbName);
            $bytesWritten = file_put_contents($backupPath, $sql);
            if ($bytesWritten === false || $bytesWritten < 1) {
                throw new RuntimeException('Écriture backup impossible');
            }
            $backupResult['status'] = 'success';
            $backupResult['filename'] = $filename;
            $backupResult['size'] = siteLicenceSyncFormatBytes((int)$bytesWritten);
            $results['summary']['success']++;
        } catch (Throwable $e) {
            $backupResult['status'] = 'failed';
            $backupResult['error'] = $e->getMessage();
            $results['summary']['failed']++;
        }
        $results['backup_results'][] = $backupResult;
    }

    $results['execution_time'] = round(microtime(true) - $startTime, 2) . 's';
    $results['success'] = ((int)$results['summary']['failed'] === 0);
    $results['message'] = $results['success']
        ? 'Sauvegarde réussie sur ' . $results['summary']['success'] . ' base(s).'
        : 'Sauvegarde partielle: ' . $results['summary']['failed'] . ' échec(s)';
    return $results;
}

/** STEP 3b — apply syncSchemaRunAll on each active licence DB */
function siteLicenceSyncStep3Apply(PDO $licenceDb, ?string $onlyDatabase = null): array
{
    @ignore_user_abort(true);
    @set_time_limit(0);
    @ini_set('memory_limit', '1024M');
    $startTime = microtime(true);

    $databases = siteLicenceSyncListActiveDatabases($licenceDb);
    if ($onlyDatabase !== null && $onlyDatabase !== '') {
        $onlyDatabase = siteLicenceSanitizeDbName($onlyDatabase);
        $databases = array_values(array_filter(
            $databases,
            static fn($d) => siteLicenceSanitizeDbName((string)$d['database_name']) === $onlyDatabase
        ));
    }

    $syncScriptPath = siteLicenceLoadSchemaRunner();
    $globalResults = [
        'success' => true,
        'total_databases' => count($databases),
        'sync_results' => [],
        'summary' => ['success' => 0, 'failed' => 0],
        'timestamp' => date('Y-m-d H:i:s'),
        'sync_script' => $syncScriptPath,
    ];

    foreach ($databases as $db) {
        $dbName = (string)$db['database_name'];
        $clientName = (string)$db['client_name'];
        $licenceId = (int)($db['id'] ?? 0);
        $dbResult = [
            'database' => $dbName,
            'client' => $clientName,
            'status' => 'pending',
        ];

        try {
            // Ensure DB exists + grants
            $server = siteTenantServerPdo();
            $quoted = siteLicenceSqlQuoteIdent(siteLicenceSanitizeDbName($dbName));
            $server->exec("CREATE DATABASE IF NOT EXISTS {$quoted} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            siteLicenceGrantOnTenantDatabase($server, siteLicenceSanitizeDbName($dbName), siteTenantDbConfig());

            $pdo = siteLicenceSyncTenantPdo($dbName);
            $syncResult = syncSchemaRunAll($pdo);

            if ($syncResult && isset($syncResult['status']) && $syncResult['status'] === 'success') {
                $actions = $syncResult['actions'] ?? [];
                $summary = siteLicenceSummarizeSyncActions($actions);
                $dbResult['status'] = 'success';
                $dbResult['actions_count'] = count($actions);
                $dbResult['actions_summary'] = $summary;
                $dbResult['actions_preview'] = array_slice($actions, 0, 12);
                $globalResults['summary']['success']++;

                if ($licenceId > 0) {
                    $log = "OK — sync universel step3b\n"
                        . 'summary=' . json_encode($summary, JSON_UNESCAPED_UNICODE);
                    siteLicenceUpdateProvisionMeta($licenceDb, $licenceId, 'ok', $log);
                }
            } else {
                throw new RuntimeException($syncResult['message'] ?? 'Échec de la synchronisation');
            }
        } catch (Throwable $e) {
            $dbResult['status'] = 'failed';
            $dbResult['error'] = $e->getMessage();
            $globalResults['summary']['failed']++;
            if ($licenceId > 0) {
                siteLicenceUpdateProvisionMeta($licenceDb, $licenceId, 'error', $e->getMessage());
            }
        }

        $globalResults['sync_results'][] = $dbResult;
    }

    $globalResults['execution_time'] = round(microtime(true) - $startTime, 2) . 's';
    $failedCount = (int)$globalResults['summary']['failed'];
    $successCount = (int)$globalResults['summary']['success'];
    $globalResults['success'] = $failedCount === 0;
    $globalResults['message'] = $globalResults['success']
        ? 'Synchronisation réussie sur ' . $successCount . ' base(s).'
        : 'Synchronisation partielle: ' . $failedCount . ' échec(s), ' . $successCount . ' succès';

    return $globalResults;
}
