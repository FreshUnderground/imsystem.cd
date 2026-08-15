<?php
/** Handlers admin — licences IM-SYSTEM */

function adminHandleLicenceAction(PDO $db, string $action): ?string
{
    require_once __DIR__ . '/../config/licence.php';
    require_once __DIR__ . '/../config/licence_provision.php';
    siteEnsureLicenceTables($db);

    if ($action === 'save_licence') {
        $id = (int)($_POST['id'] ?? 0);
        $key = strtoupper(trim((string)($_POST['licence_key'] ?? '')));
        $client = trim((string)($_POST['client_name'] ?? ''));
        $subdomain = strtolower(trim((string)($_POST['subdomain'] ?? '')));
        $database = siteLicenceSanitizeDbName((string)($_POST['database_name'] ?? ''));
        $activation = trim((string)($_POST['date_activation'] ?? date('Y-m-d')));
        $expiration = trim((string)($_POST['date_expiration'] ?? date('Y-m-d', strtotime('+1 year'))));
        $pcLimit = max(1, (int)($_POST['pc_limit'] ?? 1));
        $status = (string)($_POST['status'] ?? 'active');
        $notes = trim((string)($_POST['notes'] ?? ''));
        $moduleIds = array_map('intval', (array)($_POST['modules'] ?? []));
        $doProvision = isset($_POST['provision_db']) && (string)$_POST['provision_db'] === '1';
        $erpApiUrl = siteLicenceResolveErpApiUrl(
            (string)($_POST['erp_api_url'] ?? siteLicenceDefaultErpApiUrl()),
            true
        );

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $activation)) {
            $activation = date('Y-m-d');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiration)) {
            $expiration = date('Y-m-d', strtotime('+1 year'));
        }
        if (!in_array($status, ['active', 'expired', 'suspended'], true)) {
            $status = 'active';
        }
        if ($key === '') {
            $key = siteLicenceGenerateKey();
        }
        if ($client === '' || $database === '') {
            throw new RuntimeException('Client et nom de base de données obligatoires.');
        }
        siteLicenceAssertDbNameAllowed($database);
        if ($subdomain === '') {
            $subdomain = preg_replace('/[^a-z0-9]+/', '', strtolower($client)) ?: 'client';
        }

        $isCreate = $id < 1;

        if ($id > 0) {
            $chk = $db->prepare('SELECT id FROM tlicence WHERE licence_key = ? AND id <> ?');
            $chk->execute([$key, $id]);
            if ($chk->fetchColumn()) {
                throw new RuntimeException('Cette clé de licence existe déjà.');
            }
            $db->prepare('UPDATE tlicence SET licence_key=?, subdomain=?, database_name=?, client_name=?, date_activation=?, date_expiration=?, pc_limit=?, status=?, notes=?, erp_api_url=? WHERE id=?')
                ->execute([$key, $subdomain, $database, $client, $activation, $expiration, $pcLimit, $status, $notes !== '' ? $notes : null, $erpApiUrl, $id]);
            $licenceId = $id;
        } else {
            $chk = $db->prepare('SELECT id FROM tlicence WHERE licence_key = ?');
            $chk->execute([$key]);
            if ($chk->fetchColumn()) {
                throw new RuntimeException('Cette clé de licence existe déjà.');
            }
            $db->prepare('INSERT INTO tlicence (licence_key, subdomain, database_name, client_name, date_activation, date_expiration, pc_limit, status, notes, provision_status, erp_api_url) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$key, $subdomain, $database, $client, $activation, $expiration, $pcLimit, $status, $notes !== '' ? $notes : null, 'pending', $erpApiUrl]);
            $licenceId = (int)$db->lastInsertId();
        }

        $db->prepare('DELETE FROM tlicence_modules WHERE licence_id = ?')->execute([$licenceId]);
        if ($moduleIds) {
            $ins = $db->prepare('INSERT IGNORE INTO tlicence_modules (licence_id, module_id) VALUES (?,?)');
            foreach ($moduleIds as $mid) {
                if ($mid > 0) {
                    $ins->execute([$licenceId, $mid]);
                }
            }
        }

        // Provision BD uniquement à la création (case cochée) — pas au simple enregistrement d'édition
        if ($isCreate && $doProvision) {
            $row = siteLicenceById($db, $licenceId);
            if ($row) {
                $result = siteLicenceProvisionTenant($db, $row);
                require_once __DIR__ . '/../config/crm.php';
                crmLogSyncEvent(
                    $db,
                    $licenceId,
                    crmClientIdForLicence($db, $licenceId),
                    'schema',
                    !empty($result['ok']) ? 'ok' : 'error',
                    (string)($result['message'] ?? ''),
                    ['source' => 'save_licence']
                );
                $_SESSION['admin_flash'] = [
                    'type' => $result['ok'] ? 'ok' : 'err',
                    'text' => $result['message'],
                ];
            }
        }

        return 'licences';
    }

    if ($action === 'provision_licence') {
        $id = (int)($_POST['id'] ?? 0);
        $cur = siteLicenceById($db, $id);
        if (!$cur) {
            throw new RuntimeException('Licence introuvable.');
        }
        $result = siteLicenceProvisionTenant($db, $cur);
        require_once __DIR__ . '/../config/crm.php';
        $clientId = crmClientIdForLicence($db, $id);
        crmLogSyncEvent(
            $db,
            $id,
            $clientId,
            'schema',
            !empty($result['ok']) ? 'ok' : 'error',
            (string)($result['message'] ?? ''),
            ['actions' => $result['actions'] ?? []]
        );
        $_SESSION['admin_flash'] = [
            'type' => $result['ok'] ? 'ok' : 'err',
            'text' => $result['message'],
        ];
        return 'licences';
    }

    if ($action === 'toggle_licence') {
        $id = (int)($_POST['id'] ?? 0);
        $cur = siteLicenceById($db, $id);
        if (!$cur) {
            throw new RuntimeException('Licence introuvable.');
        }
        $next = ($cur['status'] === 'active') ? 'suspended' : 'active';
        if ($next === 'active' && strtotime((string)$cur['date_expiration']) < time()) {
            $exp = date('Y-m-d', strtotime('+1 year'));
            $db->prepare("UPDATE tlicence SET status='active', date_expiration=? WHERE id=?")->execute([$exp, $id]);
        } else {
            $db->prepare('UPDATE tlicence SET status=? WHERE id=?')->execute([$next, $id]);
        }
        return 'licences';
    }

    if ($action === 'renew_licence') {
        $id = (int)($_POST['id'] ?? 0);
        $months = max(1, min(60, (int)($_POST['months'] ?? 12)));
        $cur = siteLicenceById($db, $id);
        if (!$cur) {
            throw new RuntimeException('Licence introuvable.');
        }
        $base = max(time(), strtotime((string)$cur['date_expiration']));
        $exp = date('Y-m-d', strtotime('+' . $months . ' months', $base));
        $db->prepare("UPDATE tlicence SET date_expiration=?, status='active' WHERE id=?")->execute([$exp, $id]);
        return 'licences';
    }

    if ($action === 'delete_licence') {
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare('DELETE FROM tlicence WHERE id=?')->execute([$id]);
        return 'licences';
    }

    if ($action === 'delete_licence_pc') {
        $pcId = (int)($_POST['pc_id'] ?? 0);
        $licenceId = (int)($_POST['licence_id'] ?? 0);
        $db->prepare('DELETE FROM tlicence_pc WHERE id=? AND licence_id=?')->execute([$pcId, $licenceId]);
        return 'licences';
    }

    if ($action === 'generate_licence_key') {
        return 'licences';
    }

    if ($action === 'import_licences_url' || $action === 'import_licences_json' || $action === 'import_licences_remote_db') {
        require_once __DIR__ . '/../config/licence_import.php';
        $importPcs = isset($_POST['import_pcs']) && (string)$_POST['import_pcs'] === '1';
        $overwrite = !isset($_POST['overwrite']) || (string)$_POST['overwrite'] === '1';

        if ($action === 'import_licences_remote_db') {
            $stats = siteLicenceImportFromRemoteDb($db);
        } elseif ($action === 'import_licences_json') {
            $json = trim((string)($_POST['import_json'] ?? ''));
            if ($json === '' && !empty($_FILES['import_file']['tmp_name'])) {
                $json = (string)file_get_contents($_FILES['import_file']['tmp_name']);
            }
            $payload = json_decode($json, true);
            if (!is_array($payload)) {
                throw new RuntimeException('JSON invalide.');
            }
            $stats = siteLicenceImportPayload($db, $payload, $importPcs, $overwrite);
        } else {
            $url = trim((string)($_POST['source_url'] ?? ''));
            if ($url === '') {
                $url = siteLicenceImportSourceUrl();
            }
            $token = trim((string)($_POST['export_token'] ?? ''));
            if ($token === '') {
                $token = trim((string)(siteEnv('LICENCE_IMPORT_SOURCE_TOKEN', '') ?: siteEnv('LICENCE_EXPORT_TOKEN', '')));
            }
            $payload = siteLicenceFetchRemoteExport($url, $token);
            $stats = siteLicenceImportPayload($db, $payload, $importPcs, $overwrite);
        }

        $msg = sprintf(
            'Import terminé : %d créée(s), %d mise(s) à jour, %d ignorée(s).',
            (int)$stats['imported'],
            (int)$stats['updated'],
            (int)$stats['skipped']
        );
        if (!empty($stats['errors'])) {
            $msg .= ' Erreurs : ' . implode(' | ', array_slice($stats['errors'], 0, 5));
        }
        $_SESSION['admin_flash'] = [
            'type' => empty($stats['errors']) ? 'ok' : 'err',
            'text' => $msg,
        ];
        return 'licences';
    }

    if ($action === 'export_licences_download') {
        require_once __DIR__ . '/../config/licence_import.php';
        $payload = siteLicenceBuildExportPayload($db);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="licences-export-' . date('Ymd-His') . '.json"');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    return null;
}
