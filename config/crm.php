<?php
/**
 * CRM cycle client IM-SYSTEM : clients, formations, abonnements, tickets, feedback.
 *
 * Tickets / feedback / sync_events : toujours via siteGetDb() = BD principale licences
 * (meme BD que tlicence). Jamais crmTenantConnectForClient pour creer/lire ces tickets.
 * Les connexions tenant ne servent qu'aux rapports metier consultance.
 */
require_once __DIR__ . '/site_helper.php';
require_once __DIR__ . '/crm_app_bugs.php';

function crmPipelineStatuses(): array
{
    return [
        'prospect' => 'Prospect',
        'licence_creee' => 'Licence créée',
        'formation_planifiee' => 'Formation planifiée',
        'formation_cloturee' => 'Formation clôturée',
        'suivi_actif' => 'Suivi actif',
        'recouvrement' => 'Recouvrement',
        'suspendu' => 'Suspendu',
    ];
}

function crmEnsureColumn(PDO $db, string $table, string $column, string $definition): void
{
    try {
        $st = $db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $st->execute([$table, $column]);
        if ((int)$st->fetchColumn() === 0) {
            $db->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    } catch (Throwable $e) {
    }
}

function crmEnsureTables(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS t_crm_clients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(200) NOT NULL,
        contact_name VARCHAR(160) NULL,
        email VARCHAR(190) NULL,
        phone VARCHAR(60) NULL,
        company VARCHAR(200) NULL,
        sector VARCHAR(120) NULL,
        city VARCHAR(120) NULL,
        pipeline_status VARCHAR(40) NOT NULL DEFAULT 'prospect',
        lead_id INT NULL DEFAULT NULL,
        licence_id BIGINT NULL DEFAULT NULL,
        database_name VARCHAR(100) NULL DEFAULT NULL,
        modules_json TEXT NULL,
        notes TEXT NULL,
        created_by INT NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_crm_pipeline (pipeline_status),
        INDEX idx_crm_lead (lead_id),
        INDEX idx_crm_licence (licence_id),
        INDEX idx_crm_database (database_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Migrations soft pour installs déjà en place
    crmEnsureColumn($db, 't_crm_clients', 'database_name', 'VARCHAR(100) NULL DEFAULT NULL AFTER licence_id');
    crmEnsureColumn($db, 't_crm_clients', 'modules_json', 'TEXT NULL AFTER database_name');

    $db->exec("CREATE TABLE IF NOT EXISTS t_crm_trainings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        date_prevue DATE NULL,
        mode ENUM('onsite','remote') NOT NULL DEFAULT 'onsite',
        formateur_user_id INT NULL DEFAULT NULL,
        statut ENUM('planifiee','en_cours','cloturee','annulee') NOT NULL DEFAULT 'planifiee',
        checklist_json TEXT NULL,
        compte_rendu TEXT NULL,
        cloture_at DATETIME NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_train_client (client_id),
        INDEX idx_train_statut (statut),
        CONSTRAINT fk_train_client FOREIGN KEY (client_id) REFERENCES t_crm_clients(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_crm_subscriptions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        date_debut DATE NOT NULL,
        date_fin DATE NOT NULL,
        montant DECIMAL(12,2) NOT NULL DEFAULT 0,
        periodicite ENUM('annuelle','mensuelle') NOT NULL DEFAULT 'annuelle',
        statut ENUM('actif','expire','suspendu') NOT NULL DEFAULT 'actif',
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_sub_client (client_id),
        INDEX idx_sub_statut (statut),
        CONSTRAINT fk_sub_client FOREIGN KEY (client_id) REFERENCES t_crm_clients(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_crm_collections (
        id INT AUTO_INCREMENT PRIMARY KEY,
        subscription_id INT NOT NULL,
        echeance DATE NOT NULL,
        montant DECIMAL(12,2) NOT NULL DEFAULT 0,
        statut ENUM('a_relancer','paye','en_retard','annule') NOT NULL DEFAULT 'a_relancer',
        paye_at DATETIME NULL DEFAULT NULL,
        reference VARCHAR(120) NULL,
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_col_sub (subscription_id),
        INDEX idx_col_statut (statut),
        INDEX idx_col_echeance (echeance),
        CONSTRAINT fk_col_sub FOREIGN KEY (subscription_id) REFERENCES t_crm_subscriptions(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_crm_tickets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NULL DEFAULT NULL,
        type ENUM('suivi','correction','interne') NOT NULL DEFAULT 'suivi',
        sujet VARCHAR(255) NOT NULL,
        description TEXT NULL,
        priorite ENUM('basse','normale','haute','urgente') NOT NULL DEFAULT 'normale',
        statut ENUM('ouvert','en_cours','resolu','ferme') NOT NULL DEFAULT 'ouvert',
        assignee_id INT NULL DEFAULT NULL,
        source VARCHAR(60) NULL DEFAULT 'admin',
        feedback_id INT NULL DEFAULT NULL,
        created_by INT NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_ticket_client (client_id),
        INDEX idx_ticket_statut (statut),
        INDEX idx_ticket_type (type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_crm_ticket_events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ticket_id INT NOT NULL,
        user_id INT NULL DEFAULT NULL,
        event_type VARCHAR(40) NOT NULL DEFAULT 'note',
        message TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_te_ticket (ticket_id),
        CONSTRAINT fk_te_ticket FOREIGN KEY (ticket_id) REFERENCES t_crm_tickets(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_crm_feedback (
        id INT AUTO_INCREMENT PRIMARY KEY,
        licence_id BIGINT NULL DEFAULT NULL,
        licence_key VARCHAR(100) NULL,
        severity ENUM('info','warning','error','critical') NOT NULL DEFAULT 'error',
        message TEXT NOT NULL,
        context_json TEXT NULL,
        statut ENUM('nouveau','vu','corrige','ignore') NOT NULL DEFAULT 'nouveau',
        ticket_id INT NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_fb_statut (statut),
        INDEX idx_fb_licence (licence_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_crm_contracts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        subscription_id INT NULL DEFAULT NULL,
        ref VARCHAR(60) NOT NULL,
        date_debut DATE NOT NULL,
        date_fin DATE NOT NULL,
        montant DECIMAL(12,2) NOT NULL DEFAULT 0,
        clauses_json TEXT NULL,
        statut ENUM('brouillon','actif','expire','resilie') NOT NULL DEFAULT 'brouillon',
        pdf_path VARCHAR(255) NULL,
        created_by INT NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_contract_client (client_id),
        INDEX idx_contract_statut (statut),
        UNIQUE KEY uq_contract_ref (ref)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_crm_sync_events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        licence_id BIGINT NULL DEFAULT NULL,
        client_id INT NULL DEFAULT NULL,
        type ENUM('schema','app','data') NOT NULL DEFAULT 'schema',
        statut ENUM('ok','error','pending') NOT NULL DEFAULT 'ok',
        message TEXT NULL,
        payload_json TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_sync_licence (licence_id),
        INDEX idx_sync_client (client_id),
        INDEX idx_sync_type (type),
        INDEX idx_sync_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Technique bugs / maintenance (où, quand, pourquoi, comment) + validation
    crmEnsureColumn($db, 't_crm_tickets', 'validation_statut', "ENUM('non_requis','a_valider','valide','rejete') NOT NULL DEFAULT 'non_requis' AFTER statut");
    crmEnsureColumn($db, 't_crm_tickets', 'module', 'VARCHAR(80) NULL DEFAULT NULL AFTER source');
    crmEnsureColumn($db, 't_crm_tickets', 'sync_event_id', 'INT NULL DEFAULT NULL AFTER feedback_id');
    crmEnsureColumn($db, 't_crm_tickets', 'validated_by', 'INT NULL DEFAULT NULL AFTER created_by');
    crmEnsureColumn($db, 't_crm_tickets', 'validated_at', 'DATETIME NULL DEFAULT NULL AFTER validated_by');
    crmEnsureColumn($db, 't_crm_feedback', 'module', 'VARCHAR(80) NULL DEFAULT NULL AFTER severity');
    crmEnsureColumn($db, 't_crm_feedback', 'user_login', 'VARCHAR(100) NULL DEFAULT NULL AFTER licence_key');
    crmEnsureColumn($db, 't_crm_feedback', 'cicursale', 'VARCHAR(100) NULL DEFAULT NULL AFTER user_login');
    crmEnsureColumn($db, 't_crm_sync_events', 'user_login', 'VARCHAR(100) NULL DEFAULT NULL AFTER message');
    crmEnsureColumn($db, 't_crm_sync_events', 'module', 'VARCHAR(80) NULL DEFAULT NULL AFTER user_login');
    crmEnsureColumn($db, 't_crm_sync_events', 'ticket_id', 'INT NULL DEFAULT NULL AFTER module');
    crmEnsureColumn($db, 't_crm_sync_events', 'client_name', 'VARCHAR(200) NULL DEFAULT NULL AFTER client_id');
    crmEnsureColumn($db, 't_crm_sync_events', 'cicursale', 'VARCHAR(100) NULL DEFAULT NULL AFTER user_login');
    crmEnsureColumn($db, 't_crm_sync_events', 'fingerprint', 'VARCHAR(64) NULL DEFAULT NULL AFTER module');
    crmEnsureColumn($db, 't_crm_sync_events', 'is_general', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER fingerprint');
    crmEnsureColumn($db, 't_crm_sync_events', 'general_licence_count', 'INT NOT NULL DEFAULT 1 AFTER is_general');
    crmEnsureColumn($db, 't_crm_sync_events', 'app_version', 'VARCHAR(40) NULL DEFAULT NULL AFTER general_licence_count');

    // Suivi bugs app (licence + client, 5W, succursale, user, statut) — BD principale uniquement
    $db->exec("CREATE TABLE IF NOT EXISTS t_crm_app_bugs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        licence_id BIGINT NULL DEFAULT NULL,
        licence_key VARCHAR(100) NULL,
        client_id INT NULL DEFAULT NULL,
        client_name VARCHAR(200) NULL,
        ou VARCHAR(255) NULL,
        quand DATETIME NULL DEFAULT NULL,
        pourquoi TEXT NULL,
        comment_txt TEXT NULL,
        cicursale VARCHAR(100) NULL,
        user_login VARCHAR(100) NULL,
        module VARCHAR(80) NULL,
        severity ENUM('info','warning','error','critical') NOT NULL DEFAULT 'error',
        message TEXT NOT NULL,
        fingerprint VARCHAR(64) NOT NULL,
        app_version VARCHAR(40) NULL,
        platform VARCHAR(40) NULL,
        statut ENUM('nouveau','vu','en_cours','corrige','ignore','version_requise') NOT NULL DEFAULT 'nouveau',
        is_general TINYINT(1) NOT NULL DEFAULT 0,
        general_licence_count INT NOT NULL DEFAULT 1,
        ticket_id INT NULL DEFAULT NULL,
        context_json TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_bug_licence (licence_id),
        INDEX idx_bug_statut (statut),
        INDEX idx_bug_fp (fingerprint),
        INDEX idx_bug_general (is_general),
        INDEX idx_bug_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_crm_report_snapshots (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        period_start DATE NOT NULL,
        period_end DATE NOT NULL,
        modules_json TEXT NULL,
        metrics_json MEDIUMTEXT NULL,
        generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_snap_client (client_id),
        INDEX idx_snap_period (period_start, period_end)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_crm_share_links (
        id INT AUTO_INCREMENT PRIMARY KEY,
        token VARCHAR(64) NOT NULL,
        client_id INT NOT NULL,
        report_type VARCHAR(40) NOT NULL DEFAULT 'full',
        period_start DATE NOT NULL,
        period_end DATE NOT NULL,
        expires_at DATETIME NOT NULL,
        revoked_at DATETIME NULL DEFAULT NULL,
        views_count INT NOT NULL DEFAULT 0,
        created_by INT NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_share_token (token),
        INDEX idx_share_client (client_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function crmSetClientStatus(PDO $db, int $clientId, string $status): void
{
    $allowed = array_keys(crmPipelineStatuses());
    if (!in_array($status, $allowed, true)) {
        return;
    }
    $db->prepare('UPDATE t_crm_clients SET pipeline_status=? WHERE id=?')->execute([$status, $clientId]);
}

function crmListClients(PDO $db, ?string $status = null): array
{
    crmEnsureTables($db);
    $sql = 'SELECT c.*, l.licence_key, l.status AS licence_status, l.date_expiration,
            COALESCE(NULLIF(TRIM(c.database_name), \'\'), l.database_name) AS database_name_resolved
        FROM t_crm_clients c
        LEFT JOIN tlicence l ON l.id = c.licence_id';
    if ($status !== null && $status !== '') {
        $stmt = $db->prepare($sql . ' WHERE c.pipeline_status = ? ORDER BY c.updated_at DESC, c.id DESC');
        $stmt->execute([$status]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    return $db->query($sql . ' ORDER BY c.updated_at DESC, c.id DESC')->fetchAll(PDO::FETCH_ASSOC);
}

function crmGetClient(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT c.*, l.licence_key, l.status AS licence_status, l.date_expiration,
            l.database_name AS licence_database_name, l.provision_status AS licence_provision_status
        FROM t_crm_clients c
        LEFT JOIN tlicence l ON l.id = c.licence_id
        WHERE c.id=?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Nom de BD tenant résolu pour le suivi admin (priorité : fiche client, puis licence).
 */
function crmClientResolvedDatabaseName(array $client): string
{
    $direct = trim((string)($client['database_name'] ?? ''));
    if ($direct !== '') {
        return $direct;
    }
    return trim((string)($client['licence_database_name'] ?? ''));
}

/** Modules de suivi consultance disponibles (codes alignés ERP / rapports). */
function crmFollowModuleCatalog(): array
{
    return [
        'stocks' => 'Stocks & mouvements',
        'facturation' => 'Ventes / Facturation',
        'caisse' => 'Caisse & clôtures',
        'comptabilite' => 'Comptabilité & bénéfices',
        'clientele' => 'Clientèle & crédits',
        'scolaire' => 'Scolaire',
        'hotel' => 'Hôtellerie',
        'salle_fetes' => 'Salle de fêtes',
        'personnel' => 'Personnel & paie',
        'vehicules' => 'Véhicules',
        'pos_restaurant' => 'POS Restaurant',
        'depot_relais' => 'Dépôt Relais',
    ];
}

function crmPipelineCounts(PDO $db): array
{
    crmEnsureTables($db);
    $rows = $db->query('SELECT pipeline_status, COUNT(*) AS cnt FROM t_crm_clients GROUP BY pipeline_status')->fetchAll(PDO::FETCH_ASSOC);
    $out = [];
    foreach (array_keys(crmPipelineStatuses()) as $st) {
        $out[$st] = 0;
    }
    foreach ($rows as $r) {
        $out[(string)$r['pipeline_status']] = (int)$r['cnt'];
    }
    return $out;
}

function crmDashboardAlerts(PDO $db): array
{
    crmEnsureTables($db);
    $alerts = [
        'collections_late' => 0,
        'subscriptions_expiring' => 0,
        'tickets_open' => 0,
        'tickets_a_valider' => 0,
        'feedback_new' => 0,
        'bugs_new' => 0,
        'bugs_general' => 0,
        'licences_expiring' => 0,
        'sync_stale' => 0,
        'sync_errors' => 0,
        'sync_general' => 0,
    ];
    try {
        $alerts['collections_late'] = (int)$db->query("SELECT COUNT(*) FROM t_crm_collections WHERE statut IN ('en_retard','a_relancer') AND echeance < CURDATE()")->fetchColumn();
        $alerts['subscriptions_expiring'] = (int)$db->query("SELECT COUNT(*) FROM t_crm_subscriptions WHERE statut='actif' AND date_fin <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetchColumn();
        $alerts['tickets_open'] = (int)$db->query("SELECT COUNT(*) FROM t_crm_tickets WHERE statut IN ('ouvert','en_cours')")->fetchColumn();
        try {
            $alerts['tickets_a_valider'] = (int)$db->query("SELECT COUNT(*) FROM t_crm_tickets WHERE validation_statut='a_valider'")->fetchColumn();
        } catch (Throwable $e) {
            $alerts['tickets_a_valider'] = 0;
        }
        $alerts['feedback_new'] = (int)$db->query("SELECT COUNT(*) FROM t_crm_feedback WHERE statut='nouveau'")->fetchColumn();
        try {
            $alerts['bugs_new'] = (int)$db->query("SELECT COUNT(*) FROM t_crm_app_bugs WHERE statut='nouveau'")->fetchColumn();
            $alerts['bugs_general'] = (int)$db->query("SELECT COUNT(DISTINCT fingerprint) FROM t_crm_app_bugs WHERE is_general=1 AND statut IN ('nouveau','vu','en_cours','version_requise')")->fetchColumn();
            $alerts['sync_general'] = (int)$db->query("SELECT COUNT(DISTINCT fingerprint) FROM t_crm_sync_events WHERE is_general=1 AND statut='error' AND created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)")->fetchColumn();
        } catch (Throwable $e) {
        }
        $alerts['licences_expiring'] = (int)$db->query("SELECT COUNT(*) FROM tlicence WHERE status='active' AND date_expiration <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetchColumn();
        $alerts['sync_stale'] = crmStaleSyncCount($db, 7);
        $alerts['sync_errors'] = (int)$db->query("SELECT COUNT(*) FROM t_crm_sync_events WHERE statut='error' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
    } catch (Throwable $e) {
        // tables may not exist yet on first hit
    }
    // Marquer en retard
    try {
        $db->exec("UPDATE t_crm_collections SET statut='en_retard' WHERE statut='a_relancer' AND echeance < CURDATE()");
        $db->exec("UPDATE t_crm_subscriptions SET statut='expire' WHERE statut='actif' AND date_fin < CURDATE()");
    } catch (Throwable $e) {
    }
    return $alerts;
}

function crmClientTrainings(PDO $db, int $clientId): array
{
    $stmt = $db->prepare('SELECT * FROM t_crm_trainings WHERE client_id=? ORDER BY date_prevue DESC, id DESC');
    $stmt->execute([$clientId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function crmClientSubscriptions(PDO $db, int $clientId): array
{
    $stmt = $db->prepare('SELECT * FROM t_crm_subscriptions WHERE client_id=? ORDER BY date_debut DESC, id DESC');
    $stmt->execute([$clientId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function crmSubscriptionCollections(PDO $db, int $subscriptionId): array
{
    $stmt = $db->prepare('SELECT * FROM t_crm_collections WHERE subscription_id=? ORDER BY echeance ASC');
    $stmt->execute([$subscriptionId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function crmCreateSubscriptionWithCollection(
    PDO $db,
    int $clientId,
    float $montant,
    string $periodicite = 'annuelle',
    ?string $notes = null,
    ?int $activityId = null
): int {
    $debut = date('Y-m-d');
    $fin = $periodicite === 'mensuelle'
        ? date('Y-m-d', strtotime('+1 month'))
        : date('Y-m-d', strtotime('+1 year'));
    $db->prepare('INSERT INTO t_crm_subscriptions (client_id, date_debut, date_fin, montant, periodicite, statut, notes, activity_id) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$clientId, $debut, $fin, $montant, $periodicite, 'actif', $notes, $activityId]);
    $subId = (int)$db->lastInsertId();
    $db->prepare('INSERT INTO t_crm_collections (subscription_id, echeance, montant, statut) VALUES (?,?,?,?)')
        ->execute([$subId, $fin, $montant, 'a_relancer']);
    crmSetClientStatus($db, $clientId, 'suivi_actif');
    return $subId;
}

function crmAddTicketEvent(PDO $db, int $ticketId, ?int $userId, string $type, string $message): void
{
    $db->prepare('INSERT INTO t_crm_ticket_events (ticket_id, user_id, event_type, message) VALUES (?,?,?,?)')
        ->execute([$ticketId, $userId, $type, $message]);
}

/**
 * PDO vers la BD tenant du client CRM.
 * Même modèle que l'app : host/user/pass partagés (TENANT_DB_*) + dbname = base client.
 * Priorité : database_name fiche client, sinon licence liée.
 *
 * @return array{pdo:?PDO,error:?string,database_name:string,host:string}
 */
function crmTenantConnectForClient(PDO $siteDb, int $clientId): array
{
    require_once __DIR__ . '/licence_provision.php';
    $cfg = siteTenantDbConfig();
    $empty = ['pdo' => null, 'error' => null, 'database_name' => '', 'host' => (string)$cfg['host']];

    $client = crmGetClient($siteDb, $clientId);
    if (!$client) {
        $empty['error'] = 'Client introuvable.';
        return $empty;
    }

    $dbName = crmClientResolvedDatabaseName($client);
    if ($dbName === '' && !empty($client['licence_id'])) {
        $lic = $siteDb->prepare('SELECT database_name FROM tlicence WHERE id=?');
        $lic->execute([(int)$client['licence_id']]);
        $row = $lic->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['database_name'])) {
            $dbName = (string)$row['database_name'];
        }
    }

    $dbName = trim($dbName);
    $empty['database_name'] = $dbName;
    if ($dbName === '') {
        $empty['error'] = 'Aucune BD tenant sur la fiche client. Renseigner « BD tenant » ou lier une licence.';
        return $empty;
    }

    try {
        $pdo = siteTenantDatabasePdoExisting($dbName);
        return ['pdo' => $pdo, 'error' => null, 'database_name' => $dbName, 'host' => (string)$cfg['host']];
    } catch (Throwable $e) {
        error_log('crmTenantConnectForClient [' . $dbName . '@' . $cfg['host'] . ']: ' . $e->getMessage());
        $empty['error'] = 'Connexion MySQL échouée vers « ' . $dbName . ' » @ ' . $cfg['host']
            . ' (user ' . $cfg['user'] . '). ' . $e->getMessage()
            . ' — Alignement attendu avec ebesoins_manager (91.216.107.185 / inves2504808).';
        return $empty;
    }
}

/**
 * PDO vers la BD tenant du client CRM (null si échec).
 */
function crmTenantPdoForClient(PDO $siteDb, int $clientId): ?PDO
{
    $conn = crmTenantConnectForClient($siteDb, $clientId);
    return $conn['pdo'];
}

/** @return list<string> */
function crmClientModuleCodes(PDO $siteDb, int $clientId): array
{
    require_once __DIR__ . '/licence.php';
    $client = crmGetClient($siteDb, $clientId);
    if (!$client) {
        return [];
    }

    // 1) Modules choisis sur la fiche CRM (suivi sans licence)
    $raw = trim((string)($client['modules_json'] ?? ''));
    if ($raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded) && $decoded !== []) {
            $catalog = array_keys(crmFollowModuleCatalog());
            $codes = [];
            foreach ($decoded as $code) {
                $code = trim((string)$code);
                if ($code !== '' && in_array($code, $catalog, true)) {
                    $codes[] = $code;
                }
            }
            if ($codes !== []) {
                return array_values(array_unique($codes));
            }
        }
    }

    // 2) Modules catalogue licence (si liée)
    if (!empty($client['licence_key'])) {
        $fromLic = siteLicenceModuleCodes($siteDb, (string)$client['licence_key']);
        if ($fromLic !== []) {
            return $fromLic;
        }
    }

    // 3) Cœur métier par défaut pour le suivi consultance
    return ['stocks', 'facturation', 'caisse', 'comptabilite', 'clientele'];
}

function crmLogSyncEvent(
    PDO $db,
    ?int $licenceId,
    ?int $clientId,
    string $type,
    string $statut,
    string $message,
    $payload = null,
    ?string $userLogin = null,
    ?string $module = null,
    ?string $clientName = null,
    ?string $cicursale = null,
    ?string $fingerprint = null,
    ?string $appVersion = null
): int {
    crmEnsureTables($db);
    if (!in_array($type, ['schema', 'app', 'data'], true)) {
        $type = 'schema';
    }
    if (!in_array($statut, ['ok', 'error', 'pending'], true)) {
        $statut = 'ok';
    }
    $json = $payload === null ? null : (is_string($payload) ? $payload : json_encode($payload, JSON_UNESCAPED_UNICODE));
    if ($clientName === null && function_exists('crmResolveLicenceClient')) {
        $resolved = crmResolveLicenceClient($db, $licenceId, '');
        $clientName = $resolved['client_name'];
        if (!$clientId && !empty($resolved['client_id'])) {
            $clientId = $resolved['client_id'];
        }
    }
    $db->prepare('INSERT INTO t_crm_sync_events (licence_id, client_id, client_name, type, statut, message, payload_json, user_login, cicursale, module, fingerprint, app_version) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$licenceId, $clientId, $clientName, $type, $statut, $message, $json, $userLogin, $cicursale, $module, $fingerprint, $appVersion]);
    $id = (int)$db->lastInsertId();
    if ($statut === 'error' && $fingerprint && function_exists('crmMarkGeneralSync')) {
        crmMarkGeneralSync($db, $fingerprint);
    }
    return $id;
}

/**
 * Auth commune pour les API app → CRM (feedback / sync / bugs).
 * @return array{ok:bool,licence_id:?int,licence_key:string}
 */
function crmAuthAppRequest(PDO $db, array $data): array
{
    siteEnsureLicenceTables($db);
    $licenceKey = strtoupper(trim((string)($data['licence_key'] ?? '')));
    $tokenExpected = trim((string)siteEnv('APP_FEEDBACK_TOKEN', ''));
    $tokenGot = trim((string)($_SERVER['HTTP_X_FEEDBACK_TOKEN'] ?? $data['token'] ?? ''));

    $licenceId = null;
    $authOk = false;
    if ($tokenExpected !== '' && $tokenGot !== '' && hash_equals($tokenExpected, $tokenGot)) {
        $authOk = true;
    }
    if ($licenceKey !== '') {
        $lic = function_exists('siteLicenceByKey')
            ? siteLicenceByKey($db, $licenceKey)
            : null;
        if (!$lic) {
            $stmt = $db->prepare('SELECT id, status FROM tlicence WHERE licence_key=? LIMIT 1');
            $stmt->execute([$licenceKey]);
            $lic = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        if ($lic && in_array(($lic['status'] ?? ''), ['active', 'expired'], true)) {
            $licenceId = (int)$lic['id'];
            $authOk = true;
        }
    }
    return ['ok' => $authOk, 'licence_id' => $licenceId, 'licence_key' => $licenceKey];
}

/**
 * Crée un ticket maintenance (correction) à valider après exécution.
 * Technique: où / quand / pourquoi / comment.
 * Stockage: BD SITE CRM uniquement (jamais BD tenant ERP).
 */
function crmCreateMaintenanceTicket(
    PDO $db,
    array $opts
): array {
    crmEnsureTables($db);
    $licenceId = isset($opts['licence_id']) ? (int)$opts['licence_id'] : null;
    $clientId = $opts['client_id'] ?? ($licenceId ? crmClientIdForLicence($db, $licenceId) : null);
    $sujet = trim((string)($opts['sujet'] ?? 'Incident app'));
    $description = (string)($opts['description'] ?? '');
    $priorite = (string)($opts['priorite'] ?? 'normale');
    if (!in_array($priorite, ['basse', 'normale', 'haute', 'urgente'], true)) {
        $priorite = 'normale';
    }
    $source = (string)($opts['source'] ?? 'app');
    $module = $opts['module'] ?? null;
    $feedbackId = $opts['feedback_id'] ?? null;
    $syncEventId = $opts['sync_event_id'] ?? null;
    $needsValidation = !empty($opts['a_valider']);

    $db->prepare(
        'INSERT INTO t_crm_tickets
        (client_id, type, sujet, description, priorite, statut, validation_statut, source, module, feedback_id, sync_event_id, created_by)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,NULL)'
    )->execute([
        $clientId,
        'correction',
        mb_substr($sujet, 0, 255),
        $description,
        $priorite,
        'ouvert',
        $needsValidation ? 'a_valider' : 'non_requis',
        $source,
        $module,
        $feedbackId,
        $syncEventId,
    ]);
    $tid = (int)$db->lastInsertId();
    crmAddTicketEvent(
        $db,
        $tid,
        null,
        'create',
        'Ticket auto depuis l\'app — à traiter puis valider après correction.'
        . ($module ? " Module: $module" : '')
    );
    if ($feedbackId) {
        $db->prepare("UPDATE t_crm_feedback SET statut='vu', ticket_id=? WHERE id=?")->execute([$tid, (int)$feedbackId]);
    }
    if ($syncEventId) {
        try {
            $db->prepare('UPDATE t_crm_sync_events SET ticket_id=? WHERE id=?')->execute([$tid, (int)$syncEventId]);
        } catch (Throwable $e) {
        }
    }
    return ['ticket_id' => $tid, 'client_id' => $clientId, 'validation_statut' => $needsValidation ? 'a_valider' : 'non_requis'];
}

function crmFormatTechniqueBlock(array $tech): string
{
    $lines = ["=== TECHNIQUE BUG (où / quand / pourquoi / comment) ==="];
    $map = [
        'ou' => 'OÙ (écran / module / API)',
        'quand' => 'QUAND',
        'pourquoi' => 'POURQUOI (cause probable)',
        'comment' => 'COMMENT (reproduire / stack)',
        'qui' => 'QUI',
        'cicursale' => 'SUCCURSALE',
        'app_version' => 'VERSION APP',
        'platform' => 'PLATEFORME',
        'entity' => 'ENTITÉ',
        'action' => 'ACTION',
    ];
    foreach ($map as $k => $label) {
        $v = trim((string)($tech[$k] ?? ''));
        if ($v !== '') {
            $lines[] = "$label : $v";
        }
    }
    return implode("\n", $lines);
}

function crmClientIdForLicence(PDO $db, int $licenceId): ?int
{
    $st = $db->prepare('SELECT id FROM t_crm_clients WHERE licence_id=? ORDER BY id DESC LIMIT 1');
    $st->execute([$licenceId]);
    $id = $st->fetchColumn();
    return $id ? (int)$id : null;
}

function crmCreateShareLink(
    PDO $db,
    int $clientId,
    string $periodStart,
    string $periodEnd,
    int $daysValid = 30,
    ?int $createdBy = null,
    string $reportType = 'full'
): array {
    crmEnsureTables($db);
    $token = bin2hex(random_bytes(24));
    $expires = date('Y-m-d H:i:s', strtotime('+' . max(1, $daysValid) . ' days'));
    $db->prepare('INSERT INTO t_crm_share_links (token, client_id, report_type, period_start, period_end, expires_at, created_by) VALUES (?,?,?,?,?,?,?)')
        ->execute([$token, $clientId, $reportType, $periodStart, $periodEnd, $expires, $createdBy]);
    $base = rtrim((string)siteEnv('APP_BASE_URL', 'https://imsystem.cd'), '/');
    return [
        'id' => (int)$db->lastInsertId(),
        'token' => $token,
        'expires_at' => $expires,
        'url' => $base . '/rapport?t=' . urlencode($token),
    ];
}

function crmGetShareLink(PDO $db, string $token): ?array
{
    crmEnsureTables($db);
    $st = $db->prepare('SELECT * FROM t_crm_share_links WHERE token=? LIMIT 1');
    $st->execute([$token]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function crmShareLinkIsValid(array $link): bool
{
    if (!empty($link['revoked_at'])) {
        return false;
    }
    return strtotime((string)$link['expires_at']) >= time();
}

function crmBumpShareLinkView(PDO $db, int $id): void
{
    $db->prepare('UPDATE t_crm_share_links SET views_count = views_count + 1 WHERE id=?')->execute([$id]);
}

/** @return list<array<string,mixed>> */
function crmListContracts(PDO $db, ?int $clientId = null): array
{
    crmEnsureTables($db);
    if ($clientId) {
        $st = $db->prepare('SELECT * FROM t_crm_contracts WHERE client_id=? ORDER BY id DESC');
        $st->execute([$clientId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
    return $db->query('SELECT ct.*, c.name AS client_name FROM t_crm_contracts ct JOIN t_crm_clients c ON c.id=ct.client_id ORDER BY ct.id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
}

function crmGetContract(PDO $db, int $id): ?array
{
    $st = $db->prepare('SELECT * FROM t_crm_contracts WHERE id=?');
    $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function crmGenerateContractRef(PDO $db): string
{
    return 'CTR-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
}

/** @return list<array<string,mixed>> */
function crmListSyncEvents(PDO $db, ?int $clientId = null, int $limit = 100): array
{
    crmEnsureTables($db);
    $limit = max(1, min(500, $limit));
    if ($clientId) {
        $st = $db->prepare("SELECT * FROM t_crm_sync_events WHERE client_id=? ORDER BY id DESC LIMIT {$limit}");
        $st->execute([$clientId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
    return $db->query("SELECT s.*, c.name AS client_name, l.licence_key FROM t_crm_sync_events s
        LEFT JOIN t_crm_clients c ON c.id=s.client_id
        LEFT JOIN tlicence l ON l.id=s.licence_id
        ORDER BY s.id DESC LIMIT {$limit}")->fetchAll(PDO::FETCH_ASSOC);
}

function crmStaleSyncCount(PDO $db, int $days = 7): int
{
    crmEnsureTables($db);
    // Clients avec licence ok sans ping app récent
    $sql = "SELECT COUNT(DISTINCT c.id) FROM t_crm_clients c
        JOIN tlicence l ON l.id = c.licence_id AND l.provision_status='ok'
        WHERE NOT EXISTS (
            SELECT 1 FROM t_crm_sync_events e
            WHERE e.client_id = c.id AND e.type='app' AND e.statut='ok'
              AND e.created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
        )";
    try {
        $st = $db->prepare($sql);
        $st->execute([$days]);
        return (int)$st->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}
