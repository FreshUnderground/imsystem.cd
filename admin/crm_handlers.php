<?php
/** Handlers admin — CRM cycle client */

function adminHandleCrmAction(PDO $db, string $action): ?string
{
    require_once __DIR__ . '/../config/crm.php';
    require_once __DIR__ . '/../config/admin_auth.php';
    require_once __DIR__ . '/../config/licence.php';
    require_once __DIR__ . '/../config/licence_provision.php';
    crmEnsureTables($db);

    $crmActions = [
        'save_crm_client', 'delete_crm_client', 'convert_lead_to_client',
        'link_crm_licence', 'save_crm_training', 'close_crm_training',
        'save_crm_subscription', 'mark_collection_paid', 'save_crm_ticket',
        'add_ticket_note', 'update_ticket_status', 'validate_ticket_fix', 'update_feedback_status', 'update_app_bug_status', 'app_bug_to_ticket',
        'feedback_to_ticket',
        'save_crm_contract', 'delete_crm_contract', 'export_contract_pdf',
        'create_share_link', 'revoke_share_link',
        'export_client_report_pdf',
        'crm_collection_relance',
    ];
    if (!in_array($action, $crmActions, true)) {
        return null;
    }

    $user = adminCurrentUser();
    $uid = $user ? (int)$user['id'] : null;

    require_once __DIR__ . '/../config/tenant_reports.php';
    require_once __DIR__ . '/../config/pdf_export.php';

    if ($action === 'save_crm_client') {
        adminRequireCan('crm_clients');
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $contact = trim((string)($_POST['contact_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $company = trim((string)($_POST['company'] ?? ''));
        $sector = trim((string)($_POST['sector'] ?? ''));
        $city = trim((string)($_POST['city'] ?? ''));
        $status = trim((string)($_POST['pipeline_status'] ?? 'prospect'));
        $notes = trim((string)($_POST['notes'] ?? ''));
        $licenceId = (int)($_POST['licence_id'] ?? 0);
        $databaseName = siteTenantSafeDbName((string)($_POST['database_name'] ?? ''));
        if ($databaseName !== '') {
            try {
                siteTenantAssertSafeDbName($databaseName);
            } catch (Throwable $e) {
                throw new RuntimeException('Nom de BD tenant invalide : ' . $e->getMessage());
            }
        }
        $modulesPost = $_POST['modules'] ?? [];
        if (!is_array($modulesPost)) {
            $modulesPost = [];
        }
        $catalog = array_keys(crmFollowModuleCatalog());
        $modules = [];
        foreach ($modulesPost as $m) {
            $m = trim((string)$m);
            if (in_array($m, $catalog, true)) {
                $modules[] = $m;
            }
        }
        $modulesJson = $modules !== [] ? json_encode(array_values(array_unique($modules)), JSON_UNESCAPED_UNICODE) : null;
        if ($name === '') {
            throw new RuntimeException('Nom du client obligatoire.');
        }
        if (!isset(crmPipelineStatuses()[$status])) {
            $status = 'prospect';
        }
        $licVal = $licenceId > 0 ? $licenceId : null;
        $dbVal = $databaseName !== '' ? $databaseName : null;
        if ($id > 0) {
            $db->prepare('UPDATE t_crm_clients SET name=?, contact_name=?, email=?, phone=?, company=?, sector=?, city=?, pipeline_status=?, licence_id=?, database_name=?, modules_json=?, notes=? WHERE id=?')
                ->execute([$name, $contact ?: null, $email ?: null, $phone ?: null, $company ?: null, $sector ?: null, $city ?: null, $status, $licVal, $dbVal, $modulesJson, $notes ?: null, $id]);
            return 'crm_client&id=' . $id;
        }
        $db->prepare('INSERT INTO t_crm_clients (name, contact_name, email, phone, company, sector, city, pipeline_status, licence_id, database_name, modules_json, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$name, $contact ?: null, $email ?: null, $phone ?: null, $company ?: null, $sector ?: null, $city ?: null, $status, $licVal, $dbVal, $modulesJson, $notes ?: null, $uid]);
        $newId = (int)$db->lastInsertId();
        if ($licVal) {
            crmSetClientStatus($db, $newId, 'licence_creee');
        } elseif ($dbVal) {
            crmSetClientStatus($db, $newId, 'suivi_actif');
        }
        return 'crm_client&id=' . $newId;
    }

    if ($action === 'delete_crm_client') {
        adminRequireCan('crm_clients');
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare('DELETE FROM t_crm_clients WHERE id=?')->execute([$id]);
        return 'crm_clients';
    }

    if ($action === 'convert_lead_to_client') {
        adminRequireCan('crm_clients');
        $leadId = (int)($_POST['lead_id'] ?? 0);
        $stmt = $db->prepare('SELECT * FROM t_site_contact_messages WHERE id=?');
        $stmt->execute([$leadId]);
        $lead = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$lead) {
            throw new RuntimeException('Lead introuvable.');
        }
        $name = trim((string)($lead['company'] ?: $lead['full_name']));
        if ($name === '') {
            $name = 'Client #' . $leadId;
        }
        // Créer client
        $db->prepare('INSERT INTO t_crm_clients (name, contact_name, email, phone, company, pipeline_status, lead_id, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([
                $name,
                $lead['full_name'] ?: null,
                $lead['email'] ?: null,
                $lead['phone'] ?: null,
                $lead['company'] ?: null,
                'prospect',
                $leadId,
                'Converti depuis lead #' . $leadId . ' — ' . ($lead['subject'] ?? ''),
                $uid,
            ]);
        $clientId = (int)$db->lastInsertId();
        $db->prepare("UPDATE t_site_contact_messages SET lead_status='gagne', is_read=1 WHERE id=?")->execute([$leadId]);

        $createLicence = isset($_POST['create_licence']) && (string)$_POST['create_licence'] === '1';
        if ($createLicence) {
            siteEnsureLicenceTables($db);
            $key = siteLicenceGenerateKey();
            $database = siteLicenceSanitizeDbName((string)($_POST['database_name'] ?? $name));
            siteLicenceAssertDbNameAllowed($database);
            $subdomain = preg_replace('/[^a-z0-9]+/', '', strtolower($name)) ?: 'client';
            $activation = date('Y-m-d');
            $expiration = date('Y-m-d', strtotime('+1 year'));
            $pcLimit = max(1, (int)($_POST['pc_limit'] ?? 1));
            $erpApiUrl = siteLicenceResolveErpApiUrl(
                (string)($_POST['erp_api_url'] ?? siteLicenceDefaultErpApiUrl()),
                true
            );
            $db->prepare('INSERT INTO tlicence (licence_key, subdomain, database_name, client_name, date_activation, date_expiration, pc_limit, status, notes, provision_status, erp_api_url) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$key, $subdomain, $database, $name, $activation, $expiration, $pcLimit, 'active', 'Depuis lead #' . $leadId, 'pending', $erpApiUrl]);
            $licenceId = (int)$db->lastInsertId();
            $moduleIds = array_map('intval', (array)($_POST['modules'] ?? []));
            if ($moduleIds) {
                $ins = $db->prepare('INSERT IGNORE INTO tlicence_modules (licence_id, module_id) VALUES (?,?)');
                foreach ($moduleIds as $mid) {
                    if ($mid > 0) {
                        $ins->execute([$licenceId, $mid]);
                    }
                }
            }
            $db->prepare('UPDATE t_crm_clients SET licence_id=?, pipeline_status=? WHERE id=?')
                ->execute([$licenceId, 'licence_creee', $clientId]);
            if (isset($_POST['provision_db']) && (string)$_POST['provision_db'] === '1') {
                $row = siteLicenceById($db, $licenceId);
                if ($row) {
                    siteLicenceProvisionTenant($db, $row);
                }
            }
        }
        return 'crm_client&id=' . $clientId;
    }

    if ($action === 'link_crm_licence') {
        adminRequireCan('crm_clients');
        $clientId = (int)($_POST['client_id'] ?? 0);
        $licenceId = (int)($_POST['licence_id'] ?? 0);
        if ($clientId < 1 || $licenceId < 1) {
            throw new RuntimeException('Client et licence obligatoires.');
        }
        $db->prepare('UPDATE t_crm_clients SET licence_id=?, pipeline_status=? WHERE id=?')
            ->execute([$licenceId, 'licence_creee', $clientId]);
        return 'crm_client&id=' . $clientId;
    }

    if ($action === 'save_crm_training') {
        adminRequireCan('crm_trainings');
        $id = (int)($_POST['id'] ?? 0);
        $clientId = (int)($_POST['client_id'] ?? 0);
        $datePrevue = trim((string)($_POST['date_prevue'] ?? ''));
        $mode = (string)($_POST['mode'] ?? 'onsite');
        $statut = (string)($_POST['statut'] ?? 'planifiee');
        $formateur = (int)($_POST['formateur_user_id'] ?? 0);
        $checklist = trim((string)($_POST['checklist'] ?? ''));
        $cr = trim((string)($_POST['compte_rendu'] ?? ''));
        if ($clientId < 1) {
            throw new RuntimeException('Client obligatoire.');
        }
        if (!in_array($mode, ['onsite', 'remote'], true)) {
            $mode = 'onsite';
        }
        if (!in_array($statut, ['planifiee', 'en_cours', 'cloturee', 'annulee'], true)) {
            $statut = 'planifiee';
        }
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $checklist) ?: [])));
        $checklistJson = json_encode($lines, JSON_UNESCAPED_UNICODE);
        $formateurVal = $formateur > 0 ? $formateur : null;
        $dateVal = preg_match('/^\d{4}-\d{2}-\d{2}$/', $datePrevue) ? $datePrevue : null;

        if ($id > 0) {
            $db->prepare('UPDATE t_crm_trainings SET date_prevue=?, mode=?, formateur_user_id=?, statut=?, checklist_json=?, compte_rendu=? WHERE id=? AND client_id=?')
                ->execute([$dateVal, $mode, $formateurVal, $statut, $checklistJson, $cr ?: null, $id, $clientId]);
        } else {
            $db->prepare('INSERT INTO t_crm_trainings (client_id, date_prevue, mode, formateur_user_id, statut, checklist_json, compte_rendu) VALUES (?,?,?,?,?,?,?)')
                ->execute([$clientId, $dateVal, $mode, $formateurVal, $statut, $checklistJson, $cr ?: null]);
        }
        if (in_array($statut, ['planifiee', 'en_cours'], true)) {
            crmSetClientStatus($db, $clientId, 'formation_planifiee');
        }
        return 'crm_client&id=' . $clientId;
    }

    if ($action === 'close_crm_training') {
        adminRequireCan('crm_trainings');
        $id = (int)($_POST['id'] ?? 0);
        $clientId = (int)($_POST['client_id'] ?? 0);
        $cr = trim((string)($_POST['compte_rendu'] ?? ''));
        $createSub = isset($_POST['create_subscription']) && (string)$_POST['create_subscription'] === '1';
        $montant = (float)str_replace(',', '.', (string)($_POST['montant'] ?? '0'));
        $periodicite = (string)($_POST['periodicite'] ?? 'annuelle');
        if (!in_array($periodicite, ['annuelle', 'mensuelle'], true)) {
            $periodicite = 'annuelle';
        }
        $db->prepare("UPDATE t_crm_trainings SET statut='cloturee', compte_rendu=?, cloture_at=NOW() WHERE id=?")
            ->execute([$cr ?: null, $id]);
        crmSetClientStatus($db, $clientId, 'formation_cloturee');
        if ($createSub) {
            adminRequireCan('crm_subscriptions');
            require_once __DIR__ . '/../config/finance.php';
            financeEnsureTables($db);
            crmCreateSubscriptionWithCollection($db, $clientId, max(0, $montant), $periodicite, 'Créé à la clôture formation #' . $id, financeDefaultLicenceActivityId($db));
        }
        return 'crm_client&id=' . $clientId;
    }

    if ($action === 'save_crm_subscription') {
        adminRequireCan('crm_subscriptions');
        require_once __DIR__ . '/../config/finance.php';
        financeEnsureTables($db);
        $clientId = (int)($_POST['client_id'] ?? 0);
        $montant = (float)str_replace(',', '.', (string)($_POST['montant'] ?? '0'));
        $periodicite = (string)($_POST['periodicite'] ?? 'annuelle');
        $notes = trim((string)($_POST['notes'] ?? ''));
        $activityId = (int)($_POST['activity_id'] ?? 0);
        if ($clientId < 1) {
            throw new RuntimeException('Client obligatoire.');
        }
        if (!in_array($periodicite, ['annuelle', 'mensuelle'], true)) {
            $periodicite = 'annuelle';
        }
        if ($activityId < 1) {
            $activityId = financeDefaultLicenceActivityId($db);
        }
        crmCreateSubscriptionWithCollection($db, $clientId, max(0, $montant), $periodicite, $notes ?: null, $activityId);
        return 'crm_client&id=' . $clientId;
    }

    if ($action === 'mark_collection_paid') {
        adminRequireCan('crm_subscriptions');
        require_once __DIR__ . '/../config/finance.php';
        financeEnsureTables($db);
        $id = (int)($_POST['id'] ?? 0);
        $ref = trim((string)($_POST['reference'] ?? ''));
        $clientId = (int)($_POST['client_id'] ?? 0);
        $renewLicence = isset($_POST['renew_licence']) && (string)$_POST['renew_licence'] === '1';
        $toCaisse = !isset($_POST['to_caisse']) || (string)$_POST['to_caisse'] === '1';
        $devise = (string)($_POST['devise'] ?? 'USD');
        if (!in_array($devise, ['USD', 'CDF'], true)) {
            $devise = 'USD';
        }
        $db->prepare("UPDATE t_crm_collections SET statut='paye', paye_at=NOW(), reference=? WHERE id=?")
            ->execute([$ref ?: null, $id]);
        // Prochaine échéance + éventuel renouvellement licence
        $col = $db->prepare('SELECT c.*, s.client_id, s.periodicite, s.montant, s.id AS sub_id FROM t_crm_collections c JOIN t_crm_subscriptions s ON s.id=c.subscription_id WHERE c.id=?');
        $col->execute([$id]);
        $row = $col->fetch(PDO::FETCH_ASSOC);
        $caisseId = 0;
        if ($row) {
            $clientId = (int)$row['client_id'];
            $interval = ($row['periodicite'] ?? '') === 'mensuelle' ? '+1 month' : '+1 year';
            $next = date('Y-m-d', strtotime($interval, strtotime((string)$row['echeance'])));
            $db->prepare('UPDATE t_crm_subscriptions SET date_fin=?, statut=? WHERE id=?')
                ->execute([$next, 'actif', (int)$row['sub_id']]);
            $db->prepare('INSERT INTO t_crm_collections (subscription_id, echeance, montant, statut) VALUES (?,?,?,?)')
                ->execute([(int)$row['sub_id'], $next, (float)$row['montant'], 'a_relancer']);
            crmSetClientStatus($db, $clientId, 'suivi_actif');
            if ($renewLicence) {
                $cli = crmGetClient($db, $clientId);
                if ($cli && !empty($cli['licence_id'])) {
                    $months = ($row['periodicite'] ?? '') === 'mensuelle' ? 1 : 12;
                    $db->prepare('UPDATE tlicence SET date_expiration = DATE_ADD(GREATEST(date_expiration, CURDATE()), INTERVAL ? MONTH), status=? WHERE id=?')
                        ->execute([$months, 'active', (int)$cli['licence_id']]);
                }
            }
            if ($toCaisse) {
                try {
                    $created = financeEncaisserCollection($db, $id, $uid, $devise, 'especes');
                    $caisseId = (int)$created['id'];
                } catch (Throwable $e) {
                    // déjà encaissé ou erreur — ne bloque pas le paiement CRM
                }
            }
        }
        if ($caisseId > 0) {
            return 'finance_receipt&id=' . $caisseId;
        }
        return $clientId > 0 ? ('crm_client&id=' . $clientId) : 'crm_subscriptions';
    }

    if ($action === 'crm_collection_relance') {
        adminRequireCan('crm_subscriptions');
        require_once __DIR__ . '/../config/finance.php';
        financeEnsureTables($db);
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare('UPDATE t_crm_collections SET derniere_relance_at=NOW() WHERE id=?')->execute([$id]);
        $clientId = (int)($_POST['client_id'] ?? 0);
        return $clientId > 0 ? ('crm_client&id=' . $clientId) : 'crm_subscriptions';
    }

    if ($action === 'save_crm_ticket') {
        adminRequireCan('crm_tickets');
        $id = (int)($_POST['id'] ?? 0);
        $clientId = (int)($_POST['client_id'] ?? 0);
        $type = (string)($_POST['type'] ?? 'suivi');
        $sujet = trim((string)($_POST['sujet'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $priorite = (string)($_POST['priorite'] ?? 'normale');
        $statut = (string)($_POST['statut'] ?? 'ouvert');
        $assignee = (int)($_POST['assignee_id'] ?? 0);
        if ($sujet === '') {
            throw new RuntimeException('Sujet obligatoire.');
        }
        if (!in_array($type, ['suivi', 'correction', 'interne'], true)) {
            $type = 'suivi';
        }
        if (!in_array($priorite, ['basse', 'normale', 'haute', 'urgente'], true)) {
            $priorite = 'normale';
        }
        if (!in_array($statut, ['ouvert', 'en_cours', 'resolu', 'ferme'], true)) {
            $statut = 'ouvert';
        }
        $clientVal = $clientId > 0 ? $clientId : null;
        $assigneeVal = $assignee > 0 ? $assignee : null;
        if ($id > 0) {
            $db->prepare('UPDATE t_crm_tickets SET client_id=?, type=?, sujet=?, description=?, priorite=?, statut=?, assignee_id=? WHERE id=?')
                ->execute([$clientVal, $type, $sujet, $desc ?: null, $priorite, $statut, $assigneeVal, $id]);
            crmAddTicketEvent($db, $id, $uid, 'update', 'Ticket mis à jour — statut ' . $statut);
            return 'crm_ticket&id=' . $id;
        }
        $db->prepare('INSERT INTO t_crm_tickets (client_id, type, sujet, description, priorite, statut, assignee_id, source, created_by) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([$clientVal, $type, $sujet, $desc ?: null, $priorite, $statut, $assigneeVal, 'admin', $uid]);
        $tid = (int)$db->lastInsertId();
        crmAddTicketEvent($db, $tid, $uid, 'create', 'Ticket créé');
        return 'crm_ticket&id=' . $tid;
    }

    if ($action === 'add_ticket_note') {
        adminRequireCan('crm_tickets');
        $id = (int)($_POST['ticket_id'] ?? 0);
        $msg = trim((string)($_POST['message'] ?? ''));
        if ($id < 1 || $msg === '') {
            throw new RuntimeException('Note vide.');
        }
        crmAddTicketEvent($db, $id, $uid, 'note', $msg);
        return 'crm_ticket&id=' . $id;
    }

    if ($action === 'update_ticket_status') {
        adminRequireCan('crm_tickets');
        $id = (int)($_POST['id'] ?? 0);
        $statut = (string)($_POST['statut'] ?? 'ouvert');
        if (!in_array($statut, ['ouvert', 'en_cours', 'resolu', 'ferme'], true)) {
            $statut = 'ouvert';
        }
        $db->prepare('UPDATE t_crm_tickets SET statut=? WHERE id=?')->execute([$statut, $id]);
        crmAddTicketEvent($db, $id, $uid, 'status', 'Statut → ' . $statut);
        // Correction exécutée → reste à valider (éviter régression)
        if ($statut === 'resolu') {
            $row = $db->prepare('SELECT source, validation_statut FROM t_crm_tickets WHERE id=?');
            $row->execute([$id]);
            $tk = $row->fetch(PDO::FETCH_ASSOC);
            $src = (string)($tk['source'] ?? '');
            if (str_starts_with($src, 'app_') || ($tk['validation_statut'] ?? '') === 'a_valider') {
                $db->prepare("UPDATE t_crm_tickets SET validation_statut='a_valider' WHERE id=?")->execute([$id]);
                crmAddTicketEvent($db, $id, $uid, 'validation', 'Correction marquée résolue — en attente de VOTRE validation.');
            }
        }
        return 'crm_ticket&id=' . $id;
    }

    if ($action === 'validate_ticket_fix') {
        adminRequireCan('crm_tickets');
        $id = (int)($_POST['id'] ?? 0);
        $decision = (string)($_POST['decision'] ?? 'valide');
        $note = trim((string)($_POST['note'] ?? ''));
        if (!in_array($decision, ['valide', 'rejete'], true)) {
            $decision = 'valide';
        }
        if ($id < 1) {
            throw new RuntimeException('Ticket invalide.');
        }
        if ($decision === 'valide') {
            $db->prepare("UPDATE t_crm_tickets SET validation_statut='valide', statut='ferme', validated_by=?, validated_at=NOW() WHERE id=?")
                ->execute([$uid, $id]);
            crmAddTicketEvent($db, $id, $uid, 'validation', 'VALIDÉ après exécution. Bug considéré corrigé.' . ($note !== '' ? "\n$note" : ''));
            // Marquer feedback + bug app liés corrigés
            $db->prepare("UPDATE t_crm_feedback SET statut='corrige' WHERE ticket_id=?")->execute([$id]);
            try {
                $db->prepare("UPDATE t_crm_app_bugs SET statut='corrige' WHERE ticket_id=?")->execute([$id]);
            } catch (Throwable $e) {
            }
        } else {
            $db->prepare("UPDATE t_crm_tickets SET validation_statut='rejete', statut='ouvert', validated_by=?, validated_at=NOW() WHERE id=?")
                ->execute([$uid, $id]);
            crmAddTicketEvent($db, $id, $uid, 'validation', 'REJETÉ — le bug revient / correction insuffisante. Ticket rouvert.' . ($note !== '' ? "\n$note" : ''));
            try {
                $db->prepare("UPDATE t_crm_app_bugs SET statut='nouveau' WHERE ticket_id=?")->execute([$id]);
            } catch (Throwable $e) {
            }
        }
        return 'crm_ticket&id=' . $id;
    }


    if ($action === 'update_app_bug_status') {
        adminRequireCan('crm_feedback');
        $id = (int)($_POST['id'] ?? 0);
        $statut = (string)($_POST['statut'] ?? 'vu');
        if (!in_array($statut, ['nouveau', 'vu', 'en_cours', 'corrige', 'ignore', 'version_requise'], true)) {
            $statut = 'vu';
        }
        $db->prepare('UPDATE t_crm_app_bugs SET statut=? WHERE id=?')->execute([$statut, $id]);
        return 'crm_feedback' . (!empty($_POST['general']) ? '&general=1' : '');
    }

    if ($action === 'app_bug_to_ticket') {
        adminRequireCan('crm_feedback');
        adminRequireCan('crm_tickets');
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $db->prepare('SELECT * FROM t_crm_app_bugs WHERE id=?');
        $stmt->execute([$id]);
        $bug = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$bug) {
            throw new RuntimeException('Bug introuvable.');
        }
        if (!empty($bug['ticket_id'])) {
            return 'crm_ticket&id=' . (int)$bug['ticket_id'];
        }
        $desc = (string)$bug['message'] . "\n\n"
            . "Client: " . ($bug['client_name'] ?? '-') . "\n"
            . "Licence: " . ($bug['licence_key'] ?? '-') . "\n"
            . "OU: " . ($bug['ou'] ?? '-') . "\n"
            . "QUAND: " . ($bug['quand'] ?? '-') . "\n"
            . "POURQUOI: " . ($bug['pourquoi'] ?? '-') . "\n"
            . "COMMENT: " . ($bug['comment_txt'] ?? '-') . "\n"
            . "QUI: " . ($bug['user_login'] ?? '-') . "\n"
            . "SUCCURSALE: " . ($bug['cicursale'] ?? '-') . "\n"
            . "Version app: " . ($bug['app_version'] ?? '-');
        if (!empty($bug['is_general'])) {
            $desc .= "\n\n*** BUG GENERAL *** sur " . (int)$bug['general_licence_count'] . " licences — envisager mise a jour de version.";
        }
        $ticket = crmCreateMaintenanceTicket($db, [
            'licence_id' => $bug['licence_id'] ? (int)$bug['licence_id'] : null,
            'client_id' => $bug['client_id'] ? (int)$bug['client_id'] : null,
            'sujet' => (!empty($bug['is_general']) ? '[GENERAL] ' : '[BUG] ') . mb_substr((string)$bug['message'], 0, 100),
            'description' => $desc,
            'priorite' => !empty($bug['is_general']) ? 'urgente' : 'haute',
            'source' => 'app_bug',
            'module' => $bug['module'] ?? null,
            'a_valider' => true,
        ]);
        $tid = (int)($ticket['ticket_id'] ?? 0);
        if ($tid) {
            $db->prepare('UPDATE t_crm_app_bugs SET ticket_id=?, statut=? WHERE id=?')->execute([$tid, 'en_cours', $id]);
        }
        return $tid ? ('crm_ticket&id=' . $tid) : 'crm_feedback';
    }

    if ($action === 'update_feedback_status') {
        adminRequireCan('crm_feedback');
        $id = (int)($_POST['id'] ?? 0);
        $statut = (string)($_POST['statut'] ?? 'vu');
        if (!in_array($statut, ['nouveau', 'vu', 'corrige', 'ignore'], true)) {
            $statut = 'vu';
        }
        $db->prepare('UPDATE t_crm_feedback SET statut=? WHERE id=?')->execute([$statut, $id]);
        return 'crm_feedback';
    }

    if ($action === 'feedback_to_ticket') {
        adminRequireCan('crm_feedback');
        adminRequireCan('crm_tickets');
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $db->prepare('SELECT * FROM t_crm_feedback WHERE id=?');
        $stmt->execute([$id]);
        $fb = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$fb) {
            throw new RuntimeException('Feedback introuvable.');
        }
        $clientId = null;
        if (!empty($fb['licence_id'])) {
            $c = $db->prepare('SELECT id FROM t_crm_clients WHERE licence_id=? LIMIT 1');
            $c->execute([(int)$fb['licence_id']]);
            $cid = $c->fetchColumn();
            if ($cid) {
                $clientId = (int)$cid;
            }
        }
        $sujet = 'Feedback app #' . $id . ' — ' . mb_substr((string)$fb['message'], 0, 80);
        $db->prepare('INSERT INTO t_crm_tickets (client_id, type, sujet, description, priorite, statut, validation_statut, source, module, feedback_id, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([
                $clientId,
                'correction',
                $sujet,
                (string)$fb['message'] . "\n\n" . (string)($fb['context_json'] ?? ''),
                ($fb['severity'] ?? '') === 'critical' ? 'urgente' : 'haute',
                'ouvert',
                'a_valider',
                'app_feedback',
                $fb['module'] ?? null,
                $id,
                $uid,
            ]);
        $tid = (int)$db->lastInsertId();
        crmAddTicketEvent($db, $tid, $uid, 'create', 'Créé depuis feedback #' . $id);
        $db->prepare("UPDATE t_crm_feedback SET statut='vu', ticket_id=? WHERE id=?")->execute([$tid, $id]);
        return 'crm_ticket&id=' . $tid;
    }

    if ($action === 'save_crm_contract') {
        adminRequireCan('crm_contracts');
        $id = (int)($_POST['id'] ?? 0);
        $clientId = (int)($_POST['client_id'] ?? 0);
        $subId = (int)($_POST['subscription_id'] ?? 0);
        $debut = trim((string)($_POST['date_debut'] ?? date('Y-m-d')));
        $fin = trim((string)($_POST['date_fin'] ?? date('Y-m-d', strtotime('+1 year'))));
        $montant = (float)str_replace(',', '.', (string)($_POST['montant'] ?? '0'));
        $statut = (string)($_POST['statut'] ?? 'brouillon');
        if (!in_array($statut, ['brouillon', 'actif', 'expire', 'resilie'], true)) {
            $statut = 'brouillon';
        }
        if ($clientId < 1) {
            throw new RuntimeException('Client obligatoire.');
        }
        $modules = array_filter(array_map('trim', (array)($_POST['modules'] ?? [])));
        $clauses = [
            'objet' => trim((string)($_POST['objet'] ?? 'Accompagnement et suivi consultance IM-SYSTEM.')),
            'sla' => trim((string)($_POST['sla'] ?? 'Tickets sous 72h ouvrables. Corrections prioritaires sous 48h.')),
            'engagements' => trim((string)($_POST['engagements'] ?? '')),
            'modules' => array_values($modules),
            'devise' => trim((string)($_POST['devise'] ?? 'USD')) ?: 'USD',
        ];
        $clausesJson = json_encode($clauses, JSON_UNESCAPED_UNICODE);
        $subVal = $subId > 0 ? $subId : null;
        if ($id > 0) {
            $db->prepare('UPDATE t_crm_contracts SET subscription_id=?, date_debut=?, date_fin=?, montant=?, clauses_json=?, statut=? WHERE id=? AND client_id=?')
                ->execute([$subVal, $debut, $fin, $montant, $clausesJson, $statut, $id, $clientId]);
            $cid = $id;
        } else {
            $ref = crmGenerateContractRef($db);
            $db->prepare('INSERT INTO t_crm_contracts (client_id, subscription_id, ref, date_debut, date_fin, montant, clauses_json, statut, created_by) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$clientId, $subVal, $ref, $debut, $fin, $montant, $clausesJson, $statut, $uid]);
            $cid = (int)$db->lastInsertId();
        }
        $contract = crmGetContract($db, $cid);
        $client = crmGetClient($db, $clientId);
        if ($contract && $client) {
            try {
                $rel = pdfSaveContractFile($contract, $client);
                $db->prepare('UPDATE t_crm_contracts SET pdf_path=? WHERE id=?')->execute([$rel, $cid]);
            } catch (Throwable $e) {
                // PDF optionnel à la sauvegarde
            }
        }
        return 'crm_client&id=' . $clientId;
    }

    if ($action === 'delete_crm_contract') {
        adminRequireCan('crm_contracts');
        $id = (int)($_POST['id'] ?? 0);
        $clientId = (int)($_POST['client_id'] ?? 0);
        $db->prepare('DELETE FROM t_crm_contracts WHERE id=?')->execute([$id]);
        return $clientId > 0 ? ('crm_client&id=' . $clientId) : 'crm_contracts';
    }

    if ($action === 'export_contract_pdf') {
        adminRequireCan('crm_contracts');
        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        $contract = crmGetContract($db, $id);
        if (!$contract) {
            throw new RuntimeException('Contrat introuvable.');
        }
        $client = crmGetClient($db, (int)$contract['client_id']);
        pdfExportContract($contract, $client ?: ['name' => 'Client'], 'contrat-' . ($contract['ref'] ?? $id) . '.pdf');
    }

    if ($action === 'create_share_link') {
        adminRequireCan('crm_reports');
        $clientId = (int)($_POST['client_id'] ?? 0);
        $from = trim((string)($_POST['period_start'] ?? date('Y-m-01')));
        $to = trim((string)($_POST['period_end'] ?? date('Y-m-d')));
        $days = (int)($_POST['days'] ?? 30);
        if (!in_array($days, [7, 30, 90], true)) {
            $days = 30;
        }
        if ($clientId < 1) {
            throw new RuntimeException('Client obligatoire.');
        }
        $link = crmCreateShareLink($db, $clientId, $from, $to, $days, $uid);
        $_SESSION['admin_flash'] = [
            'type' => 'ok',
            'text' => 'Lien créé : ' . $link['url'] . ' (expire ' . $link['expires_at'] . ')',
        ];
        return 'crm_report&client_id=' . $clientId . '&from=' . urlencode($from) . '&to=' . urlencode($to);
    }

    if ($action === 'revoke_share_link') {
        adminRequireCan('crm_reports');
        $id = (int)($_POST['id'] ?? 0);
        $clientId = (int)($_POST['client_id'] ?? 0);
        $db->prepare('UPDATE t_crm_share_links SET revoked_at=NOW() WHERE id=?')->execute([$id]);
        return $clientId > 0 ? ('crm_report&client_id=' . $clientId) : 'crm_reports';
    }

    if ($action === 'export_client_report_pdf') {
        adminRequireCan('crm_reports');
        $clientId = (int)($_POST['client_id'] ?? $_GET['client_id'] ?? 0);
        $from = trim((string)($_POST['from'] ?? $_GET['from'] ?? date('Y-m-01')));
        $to = trim((string)($_POST['to'] ?? $_GET['to'] ?? date('Y-m-d')));
        $report = tenantReportBuildForClient($db, $clientId, $from, $to);
        $safe = preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string)($report['client']['name'] ?? 'client'));
        pdfExportReport($report, 'rapport-' . $safe . '-' . $from . '.pdf');
    }

    return null;
}

/**
 * Redirection CRM : certaines actions renvoient tab&query (crm_client&id=1).
 */
function adminCrmRedirectTarget(?string $result): ?array
{
    if ($result === null) {
        return null;
    }
    $qs = ['msg' => 'saved'];
    foreach (explode('&', $result) as $i => $part) {
        if ($i === 0 && !str_contains($part, '=')) {
            $qs['tab'] = $part;
            continue;
        }
        [$k, $v] = array_pad(explode('=', $part, 2), 2, '');
        if ($k !== '') {
            $qs[$k] = $v;
        }
    }
    if (empty($qs['tab'])) {
        $qs['tab'] = $result;
    }
    return $qs;
}
