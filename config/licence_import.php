<?php
/**
 * Export / import licences entre serveurs IM-SYSTEM (ou ancien investee).
 */
require_once __DIR__ . '/licence.php';
require_once __DIR__ . '/env.php';

function siteLicenceExportToken(): string
{
    return trim((string)siteEnv('LICENCE_EXPORT_TOKEN', ''));
}

function siteLicenceImportSourceUrl(): string
{
    $url = trim((string)siteEnv('LICENCE_IMPORT_SOURCE_URL', ''));
    if ($url !== '') {
        return rtrim($url, '/');
    }
    // Fallback : dériver d'une API licences distante si différente de la locale
    $remote = trim((string)siteEnv('LICENCE_API_URL', ''));
    $local = rtrim((string)siteEnv('APP_BASE_URL', ''), '/') . '/api';
    if ($remote !== '' && rtrim($remote, '/') !== rtrim($local, '/')) {
        return rtrim($remote, '/');
    }
    return '';
}

/** @return array{exported_at:string,source:string,licences:list<array>} */
function siteLicenceBuildExportPayload(PDO $db): array
{
    siteEnsureLicenceTables($db);
    $rows = $db->query('SELECT * FROM tlicence ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $out = [];
    foreach ($rows as $row) {
        $id = (int)$row['id'];
        $modules = [];
        try {
            $st = $db->prepare(
                'SELECT m.code FROM tlicence_modules lm
                 JOIN t_licence_modules_catalog m ON m.id = lm.module_id
                 WHERE lm.licence_id = ? ORDER BY m.sort_order, m.code'
            );
            $st->execute([$id]);
            $modules = array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []);
        } catch (Throwable $e) {
        }
        $pcs = [];
        try {
            $st = $db->prepare('SELECT pc_identifier, pc_name, activated_at FROM tlicence_pc WHERE licence_id = ?');
            $st->execute([$id]);
            $pcs = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
        }
        unset($row['id']);
        $out[] = [
            'licence' => $row,
            'modules' => $modules,
            'pcs' => $pcs,
        ];
    }
    return [
        'exported_at' => date('c'),
        'source' => (string)siteEnv('APP_BASE_URL', 'imsystem'),
        'version' => 1,
        'licences' => $out,
    ];
}

/**
 * Importe un payload export (upsert par licence_key).
 * @return array{imported:int,updated:int,skipped:int,errors:list<string>}
 */
function siteLicenceImportPayload(PDO $db, array $payload, bool $importPcs = true, bool $overwrite = true): array
{
    siteEnsureLicenceTables($db);
    $stats = ['imported' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
    $items = $payload['licences'] ?? null;
    if (!is_array($items)) {
        // Accepte aussi une liste plate de lignes tlicence
        if (isset($payload[0]) && is_array($payload[0])) {
            $items = array_map(static function ($row) {
                if (isset($row['licence'])) {
                    return $row;
                }
                return ['licence' => $row, 'modules' => $row['modules'] ?? [], 'pcs' => $row['pcs'] ?? []];
            }, $payload);
        } else {
            throw new RuntimeException('Format d\'import invalide : clé "licences" manquante.');
        }
    }

    $codeToId = [];
    foreach (siteLicenceCatalogModules($db, false) as $m) {
        $codeToId[(string)$m['code']] = (int)$m['id'];
    }

    foreach ($items as $item) {
        try {
            $lic = $item['licence'] ?? $item;
            if (!is_array($lic)) {
                $stats['skipped']++;
                continue;
            }
            $key = strtoupper(trim((string)($lic['licence_key'] ?? '')));
            if ($key === '') {
                $stats['errors'][] = 'Licence sans clé ignorée.';
                $stats['skipped']++;
                continue;
            }
            $client = trim((string)($lic['client_name'] ?? ''));
            $database = trim((string)($lic['database_name'] ?? ''));
            if ($client === '') {
                $client = 'Client ' . $key;
            }
            if ($database === '') {
                $database = 'ims_' . preg_replace('/[^a-z0-9_]+/', '_', strtolower($client));
            }
            require_once __DIR__ . '/licence_provision.php';
            $database = siteLicenceSanitizeDbName($database);
            $subdomain = trim((string)($lic['subdomain'] ?? ''));
            if ($subdomain === '') {
                $subdomain = preg_replace('/[^a-z0-9]+/', '', strtolower($client)) ?: 'client';
            }
            $activation = trim((string)($lic['date_activation'] ?? date('Y-m-d')));
            $expiration = trim((string)($lic['date_expiration'] ?? date('Y-m-d', strtotime('+1 year'))));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $activation)) {
                $activation = date('Y-m-d');
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiration)) {
                $expiration = date('Y-m-d', strtotime('+1 year'));
            }
            $pcLimit = max(1, (int)($lic['pc_limit'] ?? 1));
            $status = (string)($lic['status'] ?? 'active');
            if (!in_array($status, ['active', 'expired', 'suspended'], true)) {
                $status = 'active';
            }
            $notes = trim((string)($lic['notes'] ?? ''));
            $provStatus = (string)($lic['provision_status'] ?? 'pending');
            if (!in_array($provStatus, ['pending', 'ok', 'error'], true)) {
                $provStatus = 'pending';
            }
            $erpRaw = siteLicenceNormalizeErpApiUrl($lic['erp_api_url'] ?? '');
            $erpApiUrl = null;
            if ($erpRaw !== '') {
                try {
                    $erpApiUrl = siteLicenceResolveErpApiUrl($erpRaw, true);
                } catch (Throwable $e) {
                    $erpApiUrl = null;
                }
            }

            $existing = siteLicenceByKey($db, $key);
            if ($existing) {
                if (!$overwrite) {
                    $stats['skipped']++;
                    continue;
                }
                $db->prepare('UPDATE tlicence SET subdomain=?, database_name=?, client_name=?, date_activation=?, date_expiration=?, pc_limit=?, status=?, notes=?, provision_status=?, erp_api_url=? WHERE id=?')
                    ->execute([
                        $subdomain, $database, $client, $activation, $expiration, $pcLimit, $status,
                        $notes !== '' ? $notes : null, $provStatus, $erpApiUrl, (int)$existing['id'],
                    ]);
                $licenceId = (int)$existing['id'];
                $stats['updated']++;
            } else {
                $db->prepare('INSERT INTO tlicence (licence_key, subdomain, database_name, client_name, date_activation, date_expiration, pc_limit, status, notes, provision_status, erp_api_url) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([
                        $key, $subdomain, $database, $client, $activation, $expiration, $pcLimit, $status,
                        $notes !== '' ? $notes : null, $provStatus, $erpApiUrl,
                    ]);
                $licenceId = (int)$db->lastInsertId();
                $stats['imported']++;
            }

            $moduleCodes = $item['modules'] ?? [];
            if (is_string($moduleCodes)) {
                $moduleCodes = array_filter(array_map('trim', explode(',', $moduleCodes)));
            }
            if (is_array($moduleCodes)) {
                $db->prepare('DELETE FROM tlicence_modules WHERE licence_id=?')->execute([$licenceId]);
                $ins = $db->prepare('INSERT IGNORE INTO tlicence_modules (licence_id, module_id) VALUES (?,?)');
                foreach ($moduleCodes as $code) {
                    $code = (string)$code;
                    if (isset($codeToId[$code])) {
                        $ins->execute([$licenceId, $codeToId[$code]]);
                    }
                }
            }

            if ($importPcs && !empty($item['pcs']) && is_array($item['pcs'])) {
                $insPc = $db->prepare('INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at) VALUES (?,?,?,?)');
                foreach ($item['pcs'] as $pc) {
                    $ident = trim((string)($pc['pc_identifier'] ?? ''));
                    if ($ident === '') {
                        continue;
                    }
                    $insPc->execute([
                        $licenceId,
                        $ident,
                        trim((string)($pc['pc_name'] ?? 'PC')) ?: 'PC',
                        $pc['activated_at'] ?? date('Y-m-d H:i:s'),
                    ]);
                }
            }
        } catch (Throwable $e) {
            $stats['errors'][] = $e->getMessage();
        }
    }
    return $stats;
}

/**
 * Télécharge un export JSON depuis une URL (…/licence_export.php).
 */
function siteLicenceFetchRemoteExport(string $url, string $token = ''): array
{
    $url = trim($url);
    if ($url === '') {
        throw new RuntimeException('URL source vide.');
    }
    if (!preg_match('#^https?://#i', $url)) {
        throw new RuntimeException('URL source invalide (http/https requis).');
    }
    // Si on pointe vers /api, ajouter licence_export.php
    if (preg_match('#/api/?$#i', $url)) {
        $url = rtrim($url, '/') . '/licence_export.php';
    } elseif (!str_contains($url, 'licence_export')) {
        $url = rtrim($url, '/') . '/licence_export.php';
    }
    if ($token !== '') {
        $url .= (str_contains($url, '?') ? '&' : '?') . 'token=' . urlencode($token);
    }

    $ctx = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 60,
            'header' => "Accept: application/json\r\n"
                . ($token !== '' ? 'X-Export-Token: ' . $token . "\r\n" : ''),
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
        ],
    ]);
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false || $raw === '') {
        throw new RuntimeException('Impossible de télécharger l\'export depuis : ' . $url);
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        throw new RuntimeException('Réponse JSON invalide depuis la source.');
    }
    if (isset($data['success']) && $data['success'] === false) {
        throw new RuntimeException((string)($data['message'] ?? 'Export distant refusé.'));
    }
    return $data;
}

/**
 * Import direct depuis MySQL distant (même schéma tlicence).
 * @return array{imported:int,updated:int,skipped:int,errors:list<string>}
 */
function siteLicenceImportFromRemoteDb(PDO $localDb): array
{
    $host = trim((string)siteEnv('LICENCE_SOURCE_DB_HOST', ''));
    $name = trim((string)siteEnv('LICENCE_SOURCE_DB_NAME', ''));
    $user = trim((string)siteEnv('LICENCE_SOURCE_DB_USER', ''));
    $pass = (string)siteEnv('LICENCE_SOURCE_DB_PASS', '');
    $port = trim((string)siteEnv('LICENCE_SOURCE_DB_PORT', '3306')) ?: '3306';
    if ($host === '' || $name === '' || $user === '') {
        throw new RuntimeException('Configurer LICENCE_SOURCE_DB_HOST, _NAME et _USER dans .env');
    }
    if ($host === 'localhost') {
        $host = '127.0.0.1';
    }
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);
    $remote = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 30,
    ]);

    $payload = ['licences' => [], 'source' => $host . '/' . $name, 'exported_at' => date('c'), 'version' => 1];
    $rows = $remote->query('SELECT * FROM tlicence ORDER BY id ASC')->fetchAll() ?: [];
    foreach ($rows as $row) {
        $id = (int)$row['id'];
        $modules = [];
        try {
            $st = $remote->prepare(
                'SELECT m.code FROM tlicence_modules lm
                 JOIN t_licence_modules_catalog m ON m.id = lm.module_id
                 WHERE lm.licence_id = ?'
            );
            $st->execute([$id]);
            $modules = array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []);
        } catch (Throwable $e) {
            // Ancien schéma sans catalogue : ignorer modules
        }
        $pcs = [];
        try {
            $st = $remote->prepare('SELECT pc_identifier, pc_name, activated_at FROM tlicence_pc WHERE licence_id = ?');
            $st->execute([$id]);
            $pcs = $st->fetchAll() ?: [];
        } catch (Throwable $e) {
        }
        unset($row['id']);
        $payload['licences'][] = ['licence' => $row, 'modules' => $modules, 'pcs' => $pcs];
    }
    return siteLicenceImportPayload($localDb, $payload, true, true);
}
