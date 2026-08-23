<?php
/**
 * Module Direction Finance — bureau INVESTEE-GROUP / IM-SYSTEM.
 * Livre de caisse, budget, trésorerie, planification, KPIs.
 */
require_once __DIR__ . '/site_helper.php';

function financeEnsureTables(PDO $db): void
{
    static $done = false;
    if ($done) {
        return;
    }

    $db->exec("CREATE TABLE IF NOT EXISTS t_fin_activities (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(40) NOT NULL,
        name VARCHAR(120) NOT NULL,
        is_autre TINYINT(1) NOT NULL DEFAULT 0,
        kind VARCHAR(32) NOT NULL DEFAULT 'revenu',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        sort_order INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_fin_act_code (code),
        INDEX idx_fin_act_kind (kind)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    try {
        $kindCol = $db->query("SHOW COLUMNS FROM t_fin_activities LIKE 'kind'")->fetchAll();
        if (!$kindCol) {
            $db->exec("ALTER TABLE t_fin_activities ADD COLUMN kind VARCHAR(32) NOT NULL DEFAULT 'revenu' AFTER is_autre");
            $db->exec("ALTER TABLE t_fin_activities ADD INDEX idx_fin_act_kind (kind)");
        }
    } catch (Throwable $e) {
    }

    $db->exec("CREATE TABLE IF NOT EXISTS t_fin_caisse (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sens ENUM('ENTREE','SORTIE') NOT NULL,
        date_ops DATE NOT NULL,
        montant DECIMAL(14,2) NOT NULL DEFAULT 0,
        devise ENUM('USD','CDF') NOT NULL DEFAULT 'USD',
        taux_change DECIMAL(14,6) NULL DEFAULT NULL,
        activity_id INT NOT NULL,
        activity_autre VARCHAR(190) NULL DEFAULT NULL,
        mode_paiement ENUM('especes','mobile_money','virement','cheque','autre') NOT NULL DEFAULT 'especes',
        tiers VARCHAR(190) NULL DEFAULT NULL,
        libelle VARCHAR(255) NOT NULL DEFAULT '',
        collection_id INT NULL DEFAULT NULL,
        receipt_no VARCHAR(30) NOT NULL,
        statut ENUM('valide','annule') NOT NULL DEFAULT 'valide',
        created_by INT NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_fin_receipt (receipt_no),
        INDEX idx_fin_caisse_date (date_ops),
        INDEX idx_fin_caisse_sens (sens),
        INDEX idx_fin_caisse_act (activity_id),
        INDEX idx_fin_caisse_statut (statut)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_fin_budget_lines (
        id INT AUTO_INCREMENT PRIMARY KEY,
        annee SMALLINT NOT NULL,
        activity_id INT NOT NULL,
        nature ENUM('revenu','charge') NOT NULL,
        cost_type ENUM('fixe','variable','na') NOT NULL DEFAULT 'na',
        montant DECIMAL(14,2) NOT NULL DEFAULT 0,
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_fin_bud_annee (annee)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_fin_cost_catalog (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(160) NOT NULL,
        activity_id INT NULL DEFAULT NULL,
        cost_type ENUM('fixe','variable') NOT NULL DEFAULT 'fixe',
        montant_mensuel DECIMAL(14,2) NOT NULL DEFAULT 0,
        devise ENUM('USD','CDF') NOT NULL DEFAULT 'USD',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_fin_cost_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_fin_treasury_weeks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        week_start DATE NOT NULL,
        solde_bancaire DECIMAL(14,2) NOT NULL DEFAULT 0,
        devise ENUM('USD','CDF') NOT NULL DEFAULT 'USD',
        salaires_a_payer DECIMAL(14,2) NOT NULL DEFAULT 0,
        fournisseurs_a_regler DECIMAL(14,2) NOT NULL DEFAULT 0,
        notes TEXT NULL,
        created_by INT NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_fin_tres_week (week_start)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_fin_tax_deadlines (
        id INT AUTO_INCREMENT PRIMARY KEY,
        libelle VARCHAR(190) NOT NULL,
        date_echeance DATE NOT NULL,
        montant DECIMAL(14,2) NOT NULL DEFAULT 0,
        devise ENUM('USD','CDF') NOT NULL DEFAULT 'USD',
        statut ENUM('a_venir','paye','reporte') NOT NULL DEFAULT 'a_venir',
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_fin_tax_date (date_echeance)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_fin_acquisition_spend (
        id INT AUTO_INCREMENT PRIMARY KEY,
        periode_mois CHAR(7) NOT NULL,
        montant DECIMAL(14,2) NOT NULL DEFAULT 0,
        devise ENUM('USD','CDF') NOT NULL DEFAULT 'USD',
        libelle VARCHAR(190) NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_fin_acq_mois (periode_mois)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_fin_pricing_reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        reviewed_at DATE NOT NULL,
        notes TEXT NOT NULL,
        created_by INT NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_fin_plan_weeks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        week_start DATE NOT NULL,
        titre VARCHAR(190) NULL DEFAULT NULL,
        notes TEXT NULL,
        statut ENUM('brouillon','actif','cloture') NOT NULL DEFAULT 'actif',
        created_by INT NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_fin_plan_week (week_start)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_fin_plan_tasks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        plan_week_id INT NOT NULL,
        libelle VARCHAR(255) NOT NULL,
        activity_id INT NULL DEFAULT NULL,
        assignee_id INT NOT NULL,
        priorite ENUM('basse','normale','haute') NOT NULL DEFAULT 'normale',
        jour_prevu DATE NULL DEFAULT NULL,
        statut ENUM('a_faire','fait','non_fait') NOT NULL DEFAULT 'a_faire',
        motif_non_fait TEXT NULL,
        done_at DATETIME NULL DEFAULT NULL,
        done_by INT NULL DEFAULT NULL,
        created_by INT NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_fin_task_week (plan_week_id),
        INDEX idx_fin_task_assignee (assignee_id),
        INDEX idx_fin_task_statut (statut)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_fin_plan_task_assignees (
        task_id INT NOT NULL,
        user_id INT NOT NULL,
        PRIMARY KEY (task_id, user_id),
        INDEX idx_fin_ta_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_fin_caisse_clotures (
        id INT AUTO_INCREMENT PRIMARY KEY,
        date_ops DATE NOT NULL,
        entrees_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
        sorties_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
        solde_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
        entrees_cdf DECIMAL(14,2) NOT NULL DEFAULT 0,
        sorties_cdf DECIMAL(14,2) NOT NULL DEFAULT 0,
        solde_cdf DECIMAL(14,2) NOT NULL DEFAULT 0,
        nb_mouvements INT NOT NULL DEFAULT 0,
        fond_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
        fond_cdf DECIMAL(14,2) NOT NULL DEFAULT 0,
        theorique_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
        theorique_cdf DECIMAL(14,2) NOT NULL DEFAULT 0,
        comptage_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
        comptage_cdf DECIMAL(14,2) NOT NULL DEFAULT 0,
        ecart_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
        ecart_cdf DECIMAL(14,2) NOT NULL DEFAULT 0,
        notes TEXT NULL,
        closed_by INT NULL DEFAULT NULL,
        closed_at DATETIME NOT NULL,
        reopened_by INT NULL DEFAULT NULL,
        reopened_at DATETIME NULL DEFAULT NULL,
        statut ENUM('cloture','rouvert') NOT NULL DEFAULT 'cloture',
        UNIQUE KEY uq_fin_cloture_date (date_ops),
        INDEX idx_fin_cloture_statut (statut),
        INDEX idx_fin_cloture_closed (closed_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    financeMigrateCaisseClotures($db);
    financeMigrateCaisseDossier($db);
    financeMigrateTaskAssignees($db);
    financeSeedActivities($db);
    financeEnsureCrmColumns($db);
    $done = true;
}

function financeMigrateCaisseDossier(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS t_fin_dossiers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(40) NOT NULL,
        titre VARCHAR(190) NOT NULL,
        client_name VARCHAR(190) NOT NULL DEFAULT '',
        type_dossier VARCHAR(40) NOT NULL DEFAULT 'autre',
        activity_id INT NULL DEFAULT NULL,
        devise ENUM('USD','CDF') NOT NULL DEFAULT 'USD',
        montant_devis DECIMAL(14,2) NULL DEFAULT NULL,
        statut ENUM('ouvert','termine','annule') NOT NULL DEFAULT 'ouvert',
        notes TEXT NULL,
        created_by INT NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_fin_dossier_code (code),
        INDEX idx_fin_dossier_statut (statut),
        INDEX idx_fin_dossier_type (type_dossier),
        INDEX idx_fin_dossier_client (client_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    try {
        $col = $db->query("SHOW COLUMNS FROM t_fin_caisse LIKE 'dossier_id'")->fetch();
        if (!$col) {
            $db->exec('ALTER TABLE t_fin_caisse ADD COLUMN dossier_id INT NULL DEFAULT NULL AFTER collection_id');
            $db->exec('ALTER TABLE t_fin_caisse ADD INDEX idx_fin_caisse_dossier (dossier_id)');
        }
    } catch (Throwable $e) {
        // ignore
    }
    try {
        $notesCol = $db->query("SHOW COLUMNS FROM t_fin_caisse LIKE 'notes'")->fetch();
        if (!$notesCol) {
            $db->exec('ALTER TABLE t_fin_caisse ADD COLUMN notes VARCHAR(500) NULL DEFAULT NULL AFTER libelle');
        }
    } catch (Throwable $e) {
        // ignore
    }
}

function financeMigrateCaisseClotures(PDO $db): void
{
    $cols = [
        'fond_usd' => "DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER nb_mouvements",
        'fond_cdf' => "DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER fond_usd",
        'theorique_usd' => "DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER fond_cdf",
        'theorique_cdf' => "DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER theorique_usd",
        'comptage_usd' => "DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER theorique_cdf",
        'comptage_cdf' => "DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER comptage_usd",
        'ecart_usd' => "DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER comptage_cdf",
        'ecart_cdf' => "DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER ecart_usd",
    ];
    foreach ($cols as $name => $def) {
        try {
            $exists = $db->query("SHOW COLUMNS FROM t_fin_caisse_clotures LIKE " . $db->quote($name))->fetch();
            if (!$exists) {
                $db->exec("ALTER TABLE t_fin_caisse_clotures ADD COLUMN {$name} {$def}");
            }
        } catch (Throwable $e) {
            // ignore
        }
    }
}

function financeMigrateTaskAssignees(PDO $db): void
{
    try {
        $db->exec("INSERT IGNORE INTO t_fin_plan_task_assignees (task_id, user_id)
            SELECT t.id, t.assignee_id
            FROM t_fin_plan_tasks t
            LEFT JOIN t_fin_plan_task_assignees a ON a.task_id = t.id
            WHERE t.assignee_id > 0 AND a.task_id IS NULL");
    } catch (Throwable $e) {
        // table may not exist yet on first boot
    }
}

function financeEnsureCrmColumns(PDO $db): void
{
    try {
        $cols = $db->query("SHOW COLUMNS FROM t_crm_subscriptions LIKE 'activity_id'")->fetchAll();
        if (!$cols) {
            $db->exec('ALTER TABLE t_crm_subscriptions ADD COLUMN activity_id INT NULL DEFAULT NULL AFTER notes');
        }
    } catch (Throwable $e) {
        // table may not exist yet
    }
    try {
        $cols = $db->query("SHOW COLUMNS FROM t_crm_collections LIKE 'derniere_relance_at'")->fetchAll();
        if (!$cols) {
            $db->exec('ALTER TABLE t_crm_collections ADD COLUMN derniere_relance_at DATETIME NULL DEFAULT NULL AFTER notes');
        }
    } catch (Throwable $e) {
    }
}

function financeActivityKindLabels(): array
{
    return [
        'revenu' => 'Recettes / activités',
        'charge_bureau' => 'Charges du bureau',
        'charge_personnel' => 'Charges du personnel',
        'autre' => 'Autre',
    ];
}

function financeNormalizeKind(string $kind): string
{
    $kind = trim($kind);
    return isset(financeActivityKindLabels()[$kind]) ? $kind : 'revenu';
}

function financeActivityKindLabel(string $kind): string
{
    $labels = financeActivityKindLabels();
    $kind = financeNormalizeKind($kind);
    return $labels[$kind] ?? $kind;
}

function financeSeedActivities(PDO $db): void
{
    $seed = [
        ['im_system', 'IM-SYSTEM', 0, 10, 'revenu'],
        ['developpement', 'Développement logiciel', 0, 20, 'revenu'],
        ['videosurveillance', 'Vidéosurveillance', 0, 30, 'revenu'],
        ['support_informatique', 'Support informatique', 0, 40, 'revenu'],
        ['formations', 'Formations', 0, 50, 'revenu'],
        ['communication_digitale', 'Communication digitale', 0, 60, 'revenu'],
        ['courant', 'Courant (électricité)', 0, 210, 'charge_bureau'],
        ['restauration', 'Restauration', 0, 220, 'charge_bureau'],
        ['eau', 'Eau', 0, 230, 'charge_bureau'],
        ['loyer', 'Loyer', 0, 240, 'charge_bureau'],
        ['internet_telecom', 'Internet / télécom', 0, 250, 'charge_bureau'],
        ['frais_generaux', 'Autres charges bureau', 0, 260, 'charge_bureau'],
        ['salaires', 'Salaires', 0, 310, 'charge_personnel'],
        ['primes', 'Primes', 0, 320, 'charge_personnel'],
        ['avances', 'Avances', 0, 330, 'charge_personnel'],
        ['credit_personnel', 'Crédit personnel', 0, 340, 'charge_personnel'],
        ['frais_technique', 'Frais technique', 0, 350, 'charge_personnel'],
        ['autre', 'Autre', 1, 900, 'autre'],
    ];
    $ins = $db->prepare(
        'INSERT INTO t_fin_activities (code, name, is_autre, is_active, sort_order, kind) VALUES (?,?,?,1,?,?)
         ON DUPLICATE KEY UPDATE name=VALUES(name), is_autre=VALUES(is_autre), is_active=1, sort_order=VALUES(sort_order), kind=VALUES(kind)'
    );
    foreach ($seed as $row) {
        $ins->execute($row);
    }
    // Alias historique → catalogue actuel
    $aliases = [
        'licence_imsystem' => ['im_system', 'IM-SYSTEM'],
        'formation' => ['formations', 'Formations'],
        'consultance' => null, // désactiver (remplacé par développement / support)
        'fournitures' => null,
    ];
    foreach ($aliases as $oldCode => $map) {
        if ($map === null) {
            $db->prepare('UPDATE t_fin_activities SET is_active=0 WHERE code=?')->execute([$oldCode]);
            continue;
        }
        // Si l'ancien code existe encore sans le nouveau, le renommer
        $old = $db->prepare('SELECT id FROM t_fin_activities WHERE code=?');
        $old->execute([$oldCode]);
        $oldId = (int)$old->fetchColumn();
        $new = $db->prepare('SELECT id FROM t_fin_activities WHERE code=?');
        $new->execute([$map[0]]);
        $newId = (int)$new->fetchColumn();
        if ($oldId > 0 && $newId > 0 && $oldId !== $newId) {
            $db->prepare('UPDATE t_fin_activities SET is_active=0, name=? WHERE id=?')
                ->execute([$map[1] . ' (ancien)', $oldId]);
        } elseif ($oldId > 0 && $newId < 1) {
            $db->prepare('UPDATE t_fin_activities SET code=?, name=?, is_active=1 WHERE id=?')
                ->execute([$map[0], $map[1], $oldId]);
        }
    }
}

function financeDefaultLicenceActivityId(PDO $db): int
{
    foreach (['im_system', 'licence_imsystem'] as $code) {
        $stmt = $db->prepare('SELECT id FROM t_fin_activities WHERE code=? AND is_active=1 LIMIT 1');
        $stmt->execute([$code]);
        $id = (int)$stmt->fetchColumn();
        if ($id > 0) {
            return $id;
        }
    }
    $id = (int)$db->query('SELECT id FROM t_fin_activities WHERE is_active=1 ORDER BY sort_order, id ASC LIMIT 1')->fetchColumn();
    return $id;
}

function financeWeekStart(?string $date = null): string
{
    $ts = $date ? strtotime($date) : time();
    $dow = (int)date('N', $ts); // 1=Mon
    return date('Y-m-d', strtotime('-' . ($dow - 1) . ' days', $ts));
}

function financeWeekEnd(string $weekStart): string
{
    return date('Y-m-d', strtotime($weekStart . ' +6 days'));
}

function financeMoney(float $n, string $devise = 'USD'): string
{
    return number_format($n, 2, ',', ' ') . ' ' . $devise;
}

function financeModeLabels(): array
{
    return [
        'especes' => 'Espèces',
        'mobile_money' => 'Mobile money',
        'virement' => 'Virement',
        'cheque' => 'Chèque',
        'autre' => 'Autre',
    ];
}

/** Paramètres de redirection post-opération (anti-cache navigateur + période à jour). */
function financeRedirectQs(array $qs, ?string $dateOps = null): array
{
    $qs['_'] = (string)time();
    if ($dateOps === null || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateOps)) {
        return $qs;
    }
    $from = (string)($qs['from'] ?? '');
    $to = (string)($qs['to'] ?? '');
    if ($from === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $from = $dateOps;
    }
    if ($to === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $to = $dateOps;
    }
    if ($dateOps < $from) {
        $from = $dateOps;
    }
    if ($dateOps > $to) {
        $to = $dateOps;
    }
    $qs['from'] = $from;
    $qs['to'] = $to;
    return $qs;
}

/** Types de dossiers / installations / équipements. */
function financeDossierTypeLabels(): array
{
    return [
        'installation_cameras' => 'Installation caméras',
        'equipements_imsystem' => 'Équipements IM-SYSTEM',
        'reseau' => 'Réseau / câblage',
        'logiciel' => 'Logiciel / licence',
        'autre' => 'Autre projet',
    ];
}

function financeDossierStatutLabels(): array
{
    return [
        'ouvert' => 'Ouvert',
        'termine' => 'Terminé',
        'annule' => 'Annulé',
    ];
}

function financeNextDossierCode(PDO $db): string
{
    $year = date('Y');
    $prefix = 'DOS-' . $year . '-';
    $stmt = $db->prepare("SELECT code FROM t_fin_dossiers WHERE code LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    $n = 1;
    if ($last && preg_match('/DOS-\d{4}-(\d+)$/', (string)$last, $m)) {
        $n = (int)$m[1] + 1;
    }
    return $prefix . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
}

/**
 * @return array{id:int,code:string}
 */
function financeSaveDossier(PDO $db, array $data, ?int $userId = null): array
{
    financeEnsureTables($db);
    $id = (int)($data['id'] ?? 0);
    $titre = trim((string)($data['titre'] ?? ''));
    if ($titre === '') {
        throw new RuntimeException('Titre du dossier obligatoire.');
    }
    $client = trim((string)($data['client_name'] ?? ''));
    $type = (string)($data['type_dossier'] ?? 'autre');
    if (!isset(financeDossierTypeLabels()[$type])) {
        $type = 'autre';
    }
    $activityId = (int)($data['activity_id'] ?? 0);
    if ($activityId < 1) {
        throw new RuntimeException('Chaque dossier doit être rattaché à une activité.');
    }
    $act = financeGetActivity($db, $activityId);
    if (!$act || empty($act['is_active'])) {
        throw new RuntimeException('Activité invalide ou inactive.');
    }
    $devise = (string)($data['devise'] ?? 'USD');
    if (!in_array($devise, ['USD', 'CDF'], true)) {
        $devise = 'USD';
    }
    $devis = isset($data['montant_devis']) && $data['montant_devis'] !== '' && $data['montant_devis'] !== null
        ? (float)$data['montant_devis'] : null;
    $statut = (string)($data['statut'] ?? 'ouvert');
    if (!isset(financeDossierStatutLabels()[$statut])) {
        $statut = 'ouvert';
    }
    $notes = trim((string)($data['notes'] ?? ''));

    if ($id > 0) {
        $db->prepare('UPDATE t_fin_dossiers SET titre=?, client_name=?, type_dossier=?, activity_id=?, devise=?, montant_devis=?, statut=?, notes=? WHERE id=?')
            ->execute([
                $titre, $client, $type, $activityId,
                $devise, $devis, $statut,
                $notes !== '' ? $notes : null,
                $id,
            ]);
        $row = financeGetDossier($db, $id);
        return ['id' => $id, 'code' => (string)($row['code'] ?? '')];
    }

    $code = financeNextDossierCode($db);
    $db->prepare('INSERT INTO t_fin_dossiers (code, titre, client_name, type_dossier, activity_id, devise, montant_devis, statut, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $code, $titre, $client, $type, $activityId,
            $devise, $devis, $statut,
            $notes !== '' ? $notes : null,
            $userId,
        ]);
    return ['id' => (int)$db->lastInsertId(), 'code' => $code];
}

function financeGetDossier(PDO $db, int $id): ?array
{
    financeEnsureTables($db);
    $stmt = $db->prepare('SELECT d.*, a.name AS activity_name, u.name AS created_by_name
        FROM t_fin_dossiers d
        LEFT JOIN t_fin_activities a ON a.id=d.activity_id
        LEFT JOIN t_admin_users u ON u.id=d.created_by
        WHERE d.id=?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * @return list<array>
 */
function financeListDossiers(PDO $db, ?string $statut = null, int $limit = 100, ?int $activityId = null, ?string $typeDossier = null, ?string $from = null, ?string $to = null): array
{
    financeEnsureTables($db);
    $limit = max(1, min(300, $limit));
    $sql = 'SELECT d.*, a.name AS activity_name, a.code AS activity_code
        FROM t_fin_dossiers d
        LEFT JOIN t_fin_activities a ON a.id=d.activity_id
        WHERE 1=1';
    $params = [];
    if ($statut !== null && $statut !== '' && $statut !== 'tous') {
        $sql .= ' AND d.statut=?';
        $params[] = $statut;
    }
    if ($activityId && $activityId > 0) {
        $sql .= ' AND d.activity_id=?';
        $params[] = $activityId;
    }
    if ($typeDossier !== null && $typeDossier !== '' && $typeDossier !== 'tous') {
        $sql .= ' AND d.type_dossier=?';
        $params[] = $typeDossier;
    }
    // Période : dossiers créés dans la plage OU ayant un mouvement caisse dans la plage
    if ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && $to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $sql .= ' AND (
            DATE(d.created_at) BETWEEN ? AND ?
            OR EXISTS (
                SELECT 1 FROM t_fin_caisse c
                WHERE c.dossier_id=d.id AND c.statut=\'valide\' AND c.date_ops BETWEEN ? AND ?
            )
        )';
        $params[] = $from;
        $params[] = $to;
        $params[] = $from;
        $params[] = $to;
    }
    $sql .= ' ORDER BY FIELD(d.statut,\'ouvert\',\'termine\',\'annule\'), d.id DESC LIMIT ' . (int)$limit;
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($rows === []) {
        return [];
    }

    // Soldes dossier = cumul toutes dates (la période filtre seulement la liste, pas le solde)
    $ids = array_map(static fn($r) => (int)$r['id'], $rows);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sumSql = "SELECT dossier_id, devise, sens, COALESCE(SUM(montant),0) AS s
        FROM t_fin_caisse
        WHERE statut='valide' AND dossier_id IN ($placeholders)
        GROUP BY dossier_id, devise, sens";
    $sumParams = $ids;
    $sumStmt = $db->prepare($sumSql);
    $sumStmt->execute($sumParams);
    $map = [];
    foreach ($sumStmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
        $did = (int)$s['dossier_id'];
        if (!isset($map[$did])) {
            $map[$did] = [
                'USD' => ['entrees' => 0.0, 'sorties' => 0.0],
                'CDF' => ['entrees' => 0.0, 'sorties' => 0.0],
            ];
        }
        $dev = ($s['devise'] ?? 'USD') === 'CDF' ? 'CDF' : 'USD';
        if (($s['sens'] ?? '') === 'ENTREE') {
            $map[$did][$dev]['entrees'] = (float)$s['s'];
        } else {
            $map[$did][$dev]['sorties'] = (float)$s['s'];
        }
    }

    foreach ($rows as &$r) {
        $did = (int)$r['id'];
        $usd = $map[$did]['USD'] ?? ['entrees' => 0.0, 'sorties' => 0.0];
        $cdf = $map[$did]['CDF'] ?? ['entrees' => 0.0, 'sorties' => 0.0];
        $r['encaissed_usd'] = $usd['entrees'];
        $r['achats_usd'] = $usd['sorties'];
        $r['solde_usd'] = $usd['entrees'] - $usd['sorties'];
        $r['encaissed_cdf'] = $cdf['entrees'];
        $r['achats_cdf'] = $cdf['sorties'];
        $r['solde_cdf'] = $cdf['entrees'] - $cdf['sorties'];
        $r['period_from'] = $from;
        $r['period_to'] = $to;
    }
    unset($r);
    return $rows;
}

/**
 * Coûts agrégés par activité à partir des dossiers (pour anticiper les charges).
 *
 * @return list<array>
 */
function financeCostsByActivityFromDossiers(PDO $db, ?string $statut = null, ?int $activityId = null, ?string $typeDossier = null, ?string $from = null, ?string $to = null): array
{
    financeEnsureTables($db);
    $dossiers = financeListDossiers($db, $statut, 300, $activityId, $typeDossier, $from, $to);
    $byAct = [];
    foreach ($dossiers as $d) {
        $aid = (int)($d['activity_id'] ?? 0);
        if ($aid < 1) {
            $aid = 0;
        }
        if (!isset($byAct[$aid])) {
            $byAct[$aid] = [
                'activity' => [
                    'id' => $aid,
                    'name' => $aid > 0 ? (string)($d['activity_name'] ?? 'Activité #' . $aid) : 'Sans activité',
                    'code' => (string)($d['activity_code'] ?? ''),
                ],
                'nb_dossiers' => 0,
                'nb_ouverts' => 0,
                'encaissed_usd' => 0.0,
                'achats_usd' => 0.0,
                'solde_usd' => 0.0,
                'cout_moyen_usd' => 0.0,
                'charge_ouverte_estimee_usd' => 0.0,
                'dossiers' => [],
            ];
        }
        $byAct[$aid]['nb_dossiers']++;
        if (($d['statut'] ?? '') === 'ouvert') {
            $byAct[$aid]['nb_ouverts']++;
        }
        $byAct[$aid]['encaissed_usd'] += (float)$d['encaissed_usd'];
        $byAct[$aid]['achats_usd'] += (float)$d['achats_usd'];
        $byAct[$aid]['solde_usd'] += (float)$d['solde_usd'];
        $byAct[$aid]['dossiers'][] = $d;
    }

    $out = [];
    foreach ($byAct as $row) {
        $n = max(1, (int)$row['nb_dossiers']);
        $row['cout_moyen_usd'] = round($row['achats_usd'] / $n, 2);
        $row['charge_ouverte_estimee_usd'] = round((int)$row['nb_ouverts'] * $row['cout_moyen_usd'], 2);
        $out[] = $row;
    }
    usort($out, static function ($a, $b) {
        return $b['achats_usd'] <=> $a['achats_usd'];
    });
    return $out;
}

/**
 * Totaux d'un dossier : encaissé (ENTREE), achats (SORTIE), solde.
 * Période optionnelle sur date_ops.
 *
 * @return array{USD:array{entrees:float,sorties:float,solde:float},CDF:array{entrees:float,sorties:float,solde:float}}
 */
function financeDossierTotals(PDO $db, int $dossierId, ?string $from = null, ?string $to = null): array
{
    $out = [
        'USD' => ['entrees' => 0.0, 'sorties' => 0.0, 'solde' => 0.0],
        'CDF' => ['entrees' => 0.0, 'sorties' => 0.0, 'solde' => 0.0],
    ];
    if ($dossierId < 1) {
        return $out;
    }
    $sql = "SELECT devise, sens, COALESCE(SUM(montant),0) AS s FROM t_fin_caisse
        WHERE statut='valide' AND dossier_id=?";
    $params = [$dossierId];
    if ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && $to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $sql .= ' AND date_ops BETWEEN ? AND ?';
        $params[] = $from;
        $params[] = $to;
    }
    $sql .= ' GROUP BY devise, sens';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $d = $r['devise'] ?? 'USD';
        if (!isset($out[$d])) {
            continue;
        }
        if (($r['sens'] ?? '') === 'ENTREE') {
            $out[$d]['entrees'] = (float)$r['s'];
        } else {
            $out[$d]['sorties'] = (float)$r['s'];
        }
    }
    foreach ($out as $d => $v) {
        $out[$d]['solde'] = $v['entrees'] - $v['sorties'];
    }
    return $out;
}

/**
 * @return list<array>
 */
function financeListDossierMouvements(PDO $db, int $dossierId, ?string $from = null, ?string $to = null): array
{
    if ($dossierId < 1) {
        return [];
    }
    $sql = "SELECT c.*, a.name AS activity_name, a.is_autre, a.kind AS activity_kind, u.name AS created_by_name
        FROM t_fin_caisse c
        LEFT JOIN t_fin_activities a ON a.id=c.activity_id
        LEFT JOIN t_admin_users u ON u.id=c.created_by
        WHERE c.dossier_id=?";
    $params = [$dossierId];
    if ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && $to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $sql .= ' AND c.date_ops BETWEEN ? AND ?';
        $params[] = $from;
        $params[] = $to;
    }
    $sql .= ' ORDER BY c.date_ops DESC, c.id DESC';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** @return list<array> dossiers ouverts pour sélecteur caisse */
function financeListDossiersOuverts(PDO $db): array
{
    return financeListDossiers($db, 'ouvert', 80);
}

/** @return list<array> */
function financeListActivities(PDO $db, bool $activeOnly = true): array
{
    financeEnsureTables($db);
    $sql = 'SELECT * FROM t_fin_activities';
    if ($activeOnly) {
        $sql .= ' WHERE is_active=1';
    }
    $sql .= ' ORDER BY FIELD(kind, \'revenu\', \'charge_bureau\', \'charge_personnel\', \'autre\'), sort_order, id';
    return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * @param list<array> $activities
 * @return array<string, list<array>>
 */
function financeGroupActivities(array $activities): array
{
    $grouped = [];
    foreach (array_keys(financeActivityKindLabels()) as $kind) {
        $grouped[$kind] = [];
    }
    foreach ($activities as $a) {
        $kind = financeNormalizeKind((string)($a['kind'] ?? 'revenu'));
        if (!empty($a['is_autre'])) {
            $kind = 'autre';
        }
        $grouped[$kind][] = $a;
    }
    return $grouped;
}

function financeGetActivity(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT * FROM t_fin_activities WHERE id=?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function financeActivityLabel(array $row, ?array $activity = null): string
{
    $name = $activity['name'] ?? '';
    if (!empty($activity['is_autre']) && trim((string)($row['activity_autre'] ?? '')) !== '') {
        return 'Autre — ' . trim((string)$row['activity_autre']);
    }
    if ($name !== '') {
        return $name;
    }
    return (string)($row['activity_autre'] ?? '—');
}

function financeNextReceiptNo(PDO $db): string
{
    $year = date('Y');
    $prefix = 'RC-' . $year . '-';
    $stmt = $db->prepare("SELECT receipt_no FROM t_fin_caisse WHERE receipt_no LIKE ? ORDER BY id DESC LIMIT 1 FOR UPDATE");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    $n = 1;
    if ($last && preg_match('/RC-\d{4}-(\d+)$/', (string)$last, $m)) {
        $n = (int)$m[1] + 1;
    }
    return $prefix . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
}

/**
 * @return array{id:int,receipt_no:string}
 */
function financeCreateCaisseMovement(PDO $db, array $data): array
{
    financeEnsureTables($db);
    $sens = strtoupper((string)($data['sens'] ?? ''));
    if (!in_array($sens, ['ENTREE', 'SORTIE'], true)) {
        throw new RuntimeException('Sens invalide (ENTREE ou SORTIE).');
    }
    $montant = (float)($data['montant'] ?? 0);
    if ($montant <= 0) {
        throw new RuntimeException('Montant doit être > 0.');
    }
    $devise = (string)($data['devise'] ?? 'USD');
    if (!in_array($devise, ['USD', 'CDF'], true)) {
        $devise = 'USD';
    }
    $activityId = (int)($data['activity_id'] ?? 0);
    $act = financeGetActivity($db, $activityId);
    if (!$act || empty($act['is_active'])) {
        throw new RuntimeException('Activité obligatoire.');
    }
    $autre = trim((string)($data['activity_autre'] ?? ''));
    if (!empty($act['is_autre']) && $autre === '') {
        throw new RuntimeException('Précisez l\'activité (Autre).');
    }
    if (empty($act['is_autre'])) {
        $autre = '';
    }
    $mode = (string)($data['mode_paiement'] ?? 'especes');
    if (!isset(financeModeLabels()[$mode])) {
        $mode = 'especes';
    }
    $dateOps = (string)($data['date_ops'] ?? date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateOps)) {
        $dateOps = date('Y-m-d');
    }
    if (financeIsDayClosed($db, $dateOps)) {
        throw new RuntimeException('Cette journée est clôturée. Impossible d\'ajouter un mouvement.');
    }
    $libelle = trim((string)($data['libelle'] ?? ''));
    if ($libelle === '') {
        $libelle = (string)($act['name'] ?? '');
    }
    $tiers = trim((string)($data['tiers'] ?? ''));
    $taux = isset($data['taux_change']) && $data['taux_change'] !== '' && $data['taux_change'] !== null
        ? (float)$data['taux_change'] : null;
    $collectionId = !empty($data['collection_id']) ? (int)$data['collection_id'] : null;
    $dossierId = !empty($data['dossier_id']) ? (int)$data['dossier_id'] : null;
    if ($dossierId) {
        $dos = financeGetDossier($db, $dossierId);
        if (!$dos) {
            throw new RuntimeException('Dossier / installation introuvable.');
        }
        if (($dos['statut'] ?? '') !== 'ouvert') {
            throw new RuntimeException('Ce dossier est fermé. Rouvrez-le pour y rattacher des mouvements.');
        }
        if ($tiers === '' && trim((string)($dos['client_name'] ?? '')) !== '') {
            $tiers = trim((string)$dos['client_name']);
        }
        if ($libelle === (string)($act['name'] ?? '') || $libelle === '') {
            $libelle = (string)$dos['titre'];
        }
    }
    $createdBy = !empty($data['created_by']) ? (int)$data['created_by'] : null;
    $notes = trim((string)($data['notes'] ?? ''));

    $db->beginTransaction();
    try {
        $receipt = financeNextReceiptNo($db);
        $db->prepare('INSERT INTO t_fin_caisse (sens, date_ops, montant, devise, taux_change, activity_id, activity_autre, mode_paiement, tiers, libelle, notes, collection_id, dossier_id, receipt_no, statut, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,\'valide\',?)')
            ->execute([
                $sens, $dateOps, $montant, $devise, $taux, $activityId,
                $autre !== '' ? $autre : null, $mode,
                $tiers !== '' ? $tiers : null, $libelle,
                $notes !== '' ? $notes : null,
                $collectionId, $dossierId, $receipt, $createdBy,
            ]);
        $id = (int)$db->lastInsertId();
        $db->commit();
        return ['id' => $id, 'receipt_no' => $receipt];
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

/**
 * Encaissement client sur un dossier → entrée caisse automatique.
 *
 * @return array{id:int,receipt_no:string}
 */
function financeDossierEncaissement(PDO $db, int $dossierId, array $data, ?int $userId = null): array
{
    $dos = financeGetDossier($db, $dossierId);
    if (!$dos) {
        throw new RuntimeException('Dossier introuvable.');
    }
    if (($dos['statut'] ?? '') !== 'ouvert') {
        throw new RuntimeException('Dossier fermé : rouvez-le pour encaisser.');
    }
    $activityId = (int)($data['activity_id'] ?? 0);
    if ($activityId < 1) {
        $activityId = (int)($dos['activity_id'] ?? 0);
    }
    if ($activityId < 1) {
        $activityId = financeDefaultLicenceActivityId($db);
    }
    $tiers = trim((string)($data['tiers'] ?? ''));
    if ($tiers === '') {
        $tiers = trim((string)($dos['client_name'] ?? ''));
    }
    $libelle = trim((string)($data['libelle'] ?? ''));
    if ($libelle === '') {
        $libelle = 'Encaissement — ' . (string)$dos['titre'];
    }
    return financeCreateCaisseMovement($db, [
        'sens' => 'ENTREE',
        'date_ops' => (string)($data['date_ops'] ?? date('Y-m-d')),
        'montant' => (float)($data['montant'] ?? 0),
        'devise' => (string)($data['devise'] ?? ($dos['devise'] ?? 'USD')),
        'activity_id' => $activityId,
        'mode_paiement' => (string)($data['mode_paiement'] ?? 'especes'),
        'tiers' => $tiers,
        'libelle' => $libelle,
        'notes' => (string)($data['notes'] ?? ''),
        'dossier_id' => $dossierId,
        'created_by' => $userId,
    ]);
}

/**
 * Achat lié à un dossier → sortie caisse automatique.
 * Quoi = libelle, Qui = tiers (fournisseur), Pourquoi = notes.
 *
 * @return array{id:int,receipt_no:string}
 */
function financeDossierAchat(PDO $db, int $dossierId, array $data, ?int $userId = null): array
{
    $dos = financeGetDossier($db, $dossierId);
    if (!$dos) {
        throw new RuntimeException('Dossier introuvable.');
    }
    if (($dos['statut'] ?? '') !== 'ouvert') {
        throw new RuntimeException('Dossier fermé : rouvez-le pour saisir un achat.');
    }
    $quoi = trim((string)($data['quoi'] ?? $data['libelle'] ?? ''));
    $qui = trim((string)($data['qui'] ?? $data['tiers'] ?? ''));
    $pourquoi = trim((string)($data['pourquoi'] ?? $data['notes'] ?? ''));
    if ($quoi === '') {
        throw new RuntimeException('Indiquez quoi a été acheté.');
    }
    if ($qui === '') {
        throw new RuntimeException('Indiquez le fournisseur / qui a fourni.');
    }
    if ($pourquoi === '') {
        throw new RuntimeException('Indiquez pourquoi (motif de l\'achat).');
    }
    $activityId = (int)($data['activity_id'] ?? 0);
    if ($activityId < 1) {
        $activityId = (int)($dos['activity_id'] ?? 0);
    }
    if ($activityId < 1) {
        // Préférer une charge bureau / activité liée aux achats matériels
        foreach (financeListActivities($db, true) as $a) {
            $kind = (string)($a['kind'] ?? '');
            $code = (string)($a['code'] ?? '');
            if ($kind === 'charge_bureau' || in_array($code, ['videosurveillance', 'im_system', 'support_informatique'], true)) {
                $activityId = (int)$a['id'];
                break;
            }
        }
    }
    if ($activityId < 1) {
        $activityId = financeDefaultLicenceActivityId($db);
    }
    return financeCreateCaisseMovement($db, [
        'sens' => 'SORTIE',
        'date_ops' => (string)($data['date_ops'] ?? date('Y-m-d')),
        'montant' => (float)($data['montant'] ?? 0),
        'devise' => (string)($data['devise'] ?? ($dos['devise'] ?? 'USD')),
        'activity_id' => $activityId,
        'activity_autre' => (string)($data['activity_autre'] ?? ''),
        'mode_paiement' => (string)($data['mode_paiement'] ?? 'especes'),
        'tiers' => $qui,
        'libelle' => $quoi,
        'notes' => $pourquoi,
        'dossier_id' => $dossierId,
        'created_by' => $userId,
    ]);
}

function financeUpdateCaisseMovement(PDO $db, int $id, array $data, ?int $userId = null, bool $ownDayOnly = false): array
{
    financeEnsureTables($db);
    $row = financeGetCaisse($db, $id);
    if (!$row) {
        throw new RuntimeException('Mouvement introuvable.');
    }
    if (($row['statut'] ?? '') !== 'valide') {
        throw new RuntimeException('Ce mouvement ne peut plus être modifié.');
    }
    $oldDate = (string)($row['date_ops'] ?? '');
    if ($oldDate !== '' && financeIsDayClosed($db, $oldDate)) {
        throw new RuntimeException('Cette journée est clôturée. Impossible de modifier un mouvement.');
    }
    if ($ownDayOnly) {
        if ((int)($row['created_by'] ?? 0) !== (int)$userId) {
            throw new RuntimeException('Vous ne pouvez modifier que vos propres lignes.');
        }
        if ($oldDate !== date('Y-m-d')) {
            throw new RuntimeException('Modification limitée aux mouvements du jour.');
        }
    }

    $sens = strtoupper((string)($data['sens'] ?? $row['sens'] ?? ''));
    if (!in_array($sens, ['ENTREE', 'SORTIE'], true)) {
        throw new RuntimeException('Sens invalide (ENTREE ou SORTIE).');
    }
    $montant = (float)($data['montant'] ?? 0);
    if ($montant <= 0) {
        throw new RuntimeException('Montant doit être > 0.');
    }
    $devise = (string)($data['devise'] ?? 'USD');
    if (!in_array($devise, ['USD', 'CDF'], true)) {
        $devise = 'USD';
    }
    $activityId = (int)($data['activity_id'] ?? 0);
    $act = financeGetActivity($db, $activityId);
    if (!$act || empty($act['is_active'])) {
        throw new RuntimeException('Activité obligatoire.');
    }
    $autre = trim((string)($data['activity_autre'] ?? ''));
    if (!empty($act['is_autre']) && $autre === '') {
        throw new RuntimeException('Précisez l\'activité (Autre).');
    }
    if (empty($act['is_autre'])) {
        $autre = '';
    }
    $mode = (string)($data['mode_paiement'] ?? 'especes');
    if (!isset(financeModeLabels()[$mode])) {
        $mode = 'especes';
    }
    $dateOps = (string)($data['date_ops'] ?? $oldDate);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateOps)) {
        $dateOps = $oldDate !== '' ? $oldDate : date('Y-m-d');
    }
    if ($dateOps !== $oldDate && financeIsDayClosed($db, $dateOps)) {
        throw new RuntimeException('La date choisie correspond à une journée clôturée.');
    }
    if ($ownDayOnly && $dateOps !== date('Y-m-d')) {
        throw new RuntimeException('Modification limitée aux mouvements du jour.');
    }
    $libelle = trim((string)($data['libelle'] ?? ''));
    if ($libelle === '') {
        $libelle = (string)($act['name'] ?? '');
    }
    $tiers = trim((string)($data['tiers'] ?? ''));
    $taux = isset($data['taux_change']) && $data['taux_change'] !== '' && $data['taux_change'] !== null
        ? (float)$data['taux_change'] : null;
    $dossierId = !empty($data['dossier_id']) ? (int)$data['dossier_id'] : null;
    if ($dossierId) {
        $dos = financeGetDossier($db, $dossierId);
        if (!$dos) {
            throw new RuntimeException('Dossier / installation introuvable.');
        }
        if (($dos['statut'] ?? '') !== 'ouvert') {
            throw new RuntimeException('Ce dossier est fermé. Rouvrez-le pour y rattacher des mouvements.');
        }
    }
    $notes = trim((string)($data['notes'] ?? ''));

    $db->prepare('UPDATE t_fin_caisse SET sens=?, date_ops=?, montant=?, devise=?, taux_change=?, activity_id=?, activity_autre=?, mode_paiement=?, tiers=?, libelle=?, notes=?, dossier_id=? WHERE id=? AND statut=\'valide\'')
        ->execute([
            $sens, $dateOps, $montant, $devise, $taux, $activityId,
            $autre !== '' ? $autre : null, $mode,
            $tiers !== '' ? $tiers : null, $libelle,
            $notes !== '' ? $notes : null,
            $dossierId, $id,
        ]);

    return ['id' => $id, 'receipt_no' => (string)($row['receipt_no'] ?? '')];
}

function financeCancelCaisse(PDO $db, int $id, ?int $userId = null, bool $ownDayOnly = false): void
{
    $stmt = $db->prepare('SELECT * FROM t_fin_caisse WHERE id=?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new RuntimeException('Mouvement introuvable.');
    }
    if (($row['statut'] ?? '') === 'annule') {
        return;
    }
    $dateOps = (string)($row['date_ops'] ?? '');
    if ($dateOps !== '' && financeIsDayClosed($db, $dateOps)) {
        throw new RuntimeException('Cette journée est clôturée. Impossible d\'annuler un mouvement.');
    }
    if ($ownDayOnly) {
        if ((int)($row['created_by'] ?? 0) !== (int)$userId) {
            throw new RuntimeException('Vous ne pouvez annuler que vos propres lignes.');
        }
        if ($dateOps !== date('Y-m-d')) {
            throw new RuntimeException('Annulation limitée aux mouvements du jour.');
        }
    }
    $db->prepare("UPDATE t_fin_caisse SET statut='annule' WHERE id=?")->execute([$id]);
}

function financeGetCaisse(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT c.*, a.name AS activity_name, a.is_autre, a.code AS activity_code, a.kind AS activity_kind,
            d.code AS dossier_code, d.titre AS dossier_titre
        FROM t_fin_caisse c
        LEFT JOIN t_fin_activities a ON a.id=c.activity_id
        LEFT JOIN t_fin_dossiers d ON d.id=c.dossier_id
        WHERE c.id=?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * @return list<array>
 */
function financeListCaisse(PDO $db, string $from, string $to, ?string $sens = null, ?int $activityId = null, ?int $dossierId = null, ?string $devise = null, ?string $search = null): array
{
    $sql = 'SELECT c.*, a.name AS activity_name, a.is_autre, a.kind AS activity_kind, a.code AS activity_code,
            u.name AS created_by_name, d.code AS dossier_code, d.titre AS dossier_titre
        FROM t_fin_caisse c
        LEFT JOIN t_fin_activities a ON a.id=c.activity_id
        LEFT JOIN t_admin_users u ON u.id=c.created_by
        LEFT JOIN t_fin_dossiers d ON d.id=c.dossier_id
        WHERE c.date_ops BETWEEN ? AND ?';
    $params = [$from, $to];
    if ($sens !== null && $sens !== '') {
        $sql .= ' AND c.sens=?';
        $params[] = $sens;
    }
    if ($activityId) {
        $sql .= ' AND c.activity_id=?';
        $params[] = $activityId;
    }
    if ($dossierId) {
        $sql .= ' AND c.dossier_id=?';
        $params[] = $dossierId;
    }
    if ($devise !== null && $devise !== '' && $devise !== 'all') {
        $sql .= ' AND c.devise=?';
        $params[] = $devise;
    }
    if ($search !== null && $search !== '') {
        $sql .= ' AND (c.tiers LIKE ? OR c.libelle LIKE ? OR c.notes LIKE ? OR c.receipt_no LIKE ? OR u.name LIKE ?)';
        $like = '%' . $search . '%';
        $params = array_merge($params, [$like, $like, $like, $like, $like]);
    }
    $sql .= ' ORDER BY c.date_ops DESC, c.id DESC, c.created_at DESC';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Totaux caisse, optionnellement filtrés par mode de paiement.
 *
 * @return array{USD:array{entrees:float,sorties:float,solde:float},CDF:array{entrees:float,sorties:float,solde:float}}
 */
function financeCaisseTotals(PDO $db, string $from, string $to, ?string $modePaiement = null): array
{
    $out = [
        'USD' => ['entrees' => 0.0, 'sorties' => 0.0, 'solde' => 0.0],
        'CDF' => ['entrees' => 0.0, 'sorties' => 0.0, 'solde' => 0.0],
    ];
    $sql = "SELECT devise, sens, COALESCE(SUM(montant),0) AS s FROM t_fin_caisse
        WHERE statut='valide' AND date_ops BETWEEN ? AND ?";
    $params = [$from, $to];
    if ($modePaiement !== null && $modePaiement !== '') {
        $sql .= ' AND mode_paiement=?';
        $params[] = $modePaiement;
    }
    $sql .= ' GROUP BY devise, sens';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $d = $r['devise'] ?? 'USD';
        if (!isset($out[$d])) {
            continue;
        }
        if (($r['sens'] ?? '') === 'ENTREE') {
            $out[$d]['entrees'] = (float)$r['s'];
        } else {
            $out[$d]['sorties'] = (float)$r['s'];
        }
    }
    foreach ($out as $d => $v) {
        $out[$d]['solde'] = $v['entrees'] - $v['sorties'];
    }
    return $out;
}

/**
 * Solde reporté : cumul de toutes les opérations AVANT $from (report de la veille).
 * @return array{USD:float,CDF:float}
 */
function financeCaisseReport(PDO $db, string $from): array
{
    $out = ['USD' => 0.0, 'CDF' => 0.0];
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        return $out;
    }
    $stmt = $db->prepare("SELECT devise, sens, COALESCE(SUM(montant),0) AS s
        FROM t_fin_caisse WHERE statut='valide' AND date_ops < ?
        GROUP BY devise, sens");
    $stmt->execute([$from]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $d = ($r['devise'] ?? 'USD') === 'CDF' ? 'CDF' : 'USD';
        $amt = (float)$r['s'];
        if (($r['sens'] ?? '') === 'ENTREE') {
            $out[$d] += $amt;
        } else {
            $out[$d] -= $amt;
        }
    }
    return $out;
}

/** Libellé écart clôture : Surplus / Manquant / Exact. */
function financeEcartLabel(float $ecart): string
{
    if ($ecart > 0.009) {
        return 'Surplus';
    }
    if ($ecart < -0.009) {
        return 'Manquant';
    }
    return 'Exact';
}

function financeIsDayClosed(PDO $db, string $dateOps): bool
{
    financeEnsureTables($db);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateOps)) {
        return false;
    }
    $stmt = $db->prepare("SELECT id FROM t_fin_caisse_clotures WHERE date_ops=? AND statut='cloture' LIMIT 1");
    $stmt->execute([$dateOps]);
    return (bool)$stmt->fetchColumn();
}

function financeGetCloture(PDO $db, string $dateOps): ?array
{
    financeEnsureTables($db);
    $stmt = $db->prepare('SELECT c.*, u.name AS closed_by_name, ur.name AS reopened_by_name
        FROM t_fin_caisse_clotures c
        LEFT JOIN t_admin_users u ON u.id=c.closed_by
        LEFT JOIN t_admin_users ur ON ur.id=c.reopened_by
        WHERE c.date_ops=? LIMIT 1');
    $stmt->execute([$dateOps]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * @return list<array>
 */
function financeListClotures(PDO $db, int $limit = 40): array
{
    financeEnsureTables($db);
    $limit = max(1, min(200, $limit));
    $stmt = $db->query('SELECT c.*, u.name AS closed_by_name
        FROM t_fin_caisse_clotures c
        LEFT JOIN t_admin_users u ON u.id=c.closed_by
        ORDER BY c.date_ops DESC
        LIMIT ' . (int)$limit);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Clôture une journée de caisse (snapshot + comptage physique + écarts).
 *
 * @param array{fond_usd?:float,fond_cdf?:float,comptage_usd?:float,comptage_cdf?:float,notes?:string} $opts
 * @return array cloture row
 */
function financeCloseDay(PDO $db, string $dateOps, ?int $userId = null, array $opts = []): array
{
    financeEnsureTables($db);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateOps)) {
        throw new RuntimeException('Date invalide.');
    }
    if (financeIsDayClosed($db, $dateOps)) {
        throw new RuntimeException('Cette journée est déjà clôturée.');
    }

    $fondUsd = max(0.0, (float)($opts['fond_usd'] ?? 0));
    $fondCdf = max(0.0, (float)($opts['fond_cdf'] ?? 0));
    if (!array_key_exists('comptage_usd', $opts) || !array_key_exists('comptage_cdf', $opts)) {
        throw new RuntimeException('Saisissez l\'argent compté en caisse (USD et CDF).');
    }
    $comptageUsd = (float)$opts['comptage_usd'];
    $comptageCdf = (float)$opts['comptage_cdf'];
    if ($comptageUsd < 0 || $comptageCdf < 0) {
        throw new RuntimeException('Le comptage ne peut pas être négatif.');
    }

    $totals = financeCaisseTotals($db, $dateOps, $dateOps);
    $especes = financeCaisseTotals($db, $dateOps, $dateOps, 'especes');
    $theoriqueUsd = $fondUsd + $especes['USD']['solde'];
    $theoriqueCdf = $fondCdf + $especes['CDF']['solde'];
    $ecartUsd = $comptageUsd - $theoriqueUsd;
    $ecartCdf = $comptageCdf - $theoriqueCdf;

    $stmt = $db->prepare("SELECT COUNT(*) FROM t_fin_caisse WHERE date_ops=? AND statut='valide'");
    $stmt->execute([$dateOps]);
    $nb = (int)$stmt->fetchColumn();
    $notes = trim((string)($opts['notes'] ?? ''));

    $existing = financeGetCloture($db, $dateOps);
    $params = [
        $totals['USD']['entrees'], $totals['USD']['sorties'], $totals['USD']['solde'],
        $totals['CDF']['entrees'], $totals['CDF']['sorties'], $totals['CDF']['solde'],
        $nb,
        $fondUsd, $fondCdf,
        $theoriqueUsd, $theoriqueCdf,
        $comptageUsd, $comptageCdf,
        $ecartUsd, $ecartCdf,
        $notes !== '' ? $notes : null,
        $userId,
    ];
    if ($existing) {
        $db->prepare("UPDATE t_fin_caisse_clotures SET
            entrees_usd=?, sorties_usd=?, solde_usd=?,
            entrees_cdf=?, sorties_cdf=?, solde_cdf=?,
            nb_mouvements=?,
            fond_usd=?, fond_cdf=?,
            theorique_usd=?, theorique_cdf=?,
            comptage_usd=?, comptage_cdf=?,
            ecart_usd=?, ecart_cdf=?,
            notes=?, closed_by=?, closed_at=NOW(),
            reopened_by=NULL, reopened_at=NULL, statut='cloture'
            WHERE date_ops=?")
            ->execute([...$params, $dateOps]);
    } else {
        $db->prepare("INSERT INTO t_fin_caisse_clotures
            (date_ops, entrees_usd, sorties_usd, solde_usd, entrees_cdf, sorties_cdf, solde_cdf,
             nb_mouvements, fond_usd, fond_cdf, theorique_usd, theorique_cdf,
             comptage_usd, comptage_cdf, ecart_usd, ecart_cdf,
             notes, closed_by, closed_at, statut)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),'cloture')")
            ->execute([$dateOps, ...$params]);
    }
    $row = financeGetCloture($db, $dateOps);
    if (!$row) {
        throw new RuntimeException('Clôture non enregistrée.');
    }
    return $row;
}

function financeReopenDay(PDO $db, string $dateOps, ?int $userId = null): void
{
    financeEnsureTables($db);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateOps)) {
        throw new RuntimeException('Date invalide.');
    }
    if (!financeIsDayClosed($db, $dateOps)) {
        throw new RuntimeException('Cette journée n\'est pas clôturée.');
    }
    $db->prepare("UPDATE t_fin_caisse_clotures SET statut='rouvert', reopened_by=?, reopened_at=NOW() WHERE date_ops=? AND statut='cloture'")
        ->execute([$userId, $dateOps]);
}

/**
 * Situation exacte de l'entreprise sur une période : recettes, charges bureau, charges personnel.
 */
function financeSituationEntreprise(PDO $db, string $from, string $to): array
{
    financeEnsureTables($db);
    $kinds = array_keys(financeActivityKindLabels());
    $byKind = [];
    foreach ($kinds as $k) {
        $byKind[$k] = [
            'USD' => ['entrees' => 0.0, 'sorties' => 0.0],
            'CDF' => ['entrees' => 0.0, 'sorties' => 0.0],
        ];
    }

    $stmt = $db->prepare("SELECT COALESCE(a.kind, 'revenu') AS kind, a.id AS activity_id, a.name AS activity_name,
            c.devise, c.sens, COALESCE(SUM(c.montant),0) AS s
        FROM t_fin_caisse c
        LEFT JOIN t_fin_activities a ON a.id=c.activity_id
        WHERE c.statut='valide' AND c.date_ops BETWEEN ? AND ?
        GROUP BY a.kind, a.id, a.name, c.devise, c.sens");
    $stmt->execute([$from, $to]);
    $lines = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $kind = financeNormalizeKind((string)($r['kind'] ?? 'revenu'));
        $dev = (($r['devise'] ?? 'USD') === 'CDF') ? 'CDF' : 'USD';
        $sens = (string)($r['sens'] ?? '');
        $amt = (float)$r['s'];
        if (!isset($byKind[$kind])) {
            $byKind[$kind] = [
                'USD' => ['entrees' => 0.0, 'sorties' => 0.0],
                'CDF' => ['entrees' => 0.0, 'sorties' => 0.0],
            ];
        }
        if ($sens === 'ENTREE') {
            $byKind[$kind][$dev]['entrees'] += $amt;
        } else {
            $byKind[$kind][$dev]['sorties'] += $amt;
        }
        $aid = (int)($r['activity_id'] ?? 0);
        $key = $kind . ':' . $aid;
        if (!isset($lines[$key])) {
            $lines[$key] = [
                'kind' => $kind,
                'activity_id' => $aid,
                'activity_name' => (string)($r['activity_name'] ?? '—'),
                'USD' => ['entrees' => 0.0, 'sorties' => 0.0],
                'CDF' => ['entrees' => 0.0, 'sorties' => 0.0],
            ];
        }
        if ($sens === 'ENTREE') {
            $lines[$key][$dev]['entrees'] += $amt;
        } else {
            $lines[$key][$dev]['sorties'] += $amt;
        }
    }

    $totals = financeCaisseTotals($db, $from, $to);
    $deviseBlock = static function (array $byKind, array $tot, string $dev): array {
        $recettes = (float)($byKind['revenu'][$dev]['entrees'] ?? 0) + (float)($byKind['autre'][$dev]['entrees'] ?? 0);
        $chargesBureau = (float)($byKind['charge_bureau'][$dev]['sorties'] ?? 0);
        $chargesPersonnel = (float)($byKind['charge_personnel'][$dev]['sorties'] ?? 0);
        $autresCharges = (float)($byKind['revenu'][$dev]['sorties'] ?? 0) + (float)($byKind['autre'][$dev]['sorties'] ?? 0);
        return [
            'recettes' => $recettes,
            'charges_bureau' => $chargesBureau,
            'charges_personnel' => $chargesPersonnel,
            'autres_charges' => $autresCharges,
            'charges_totales' => $chargesBureau + $chargesPersonnel + $autresCharges,
            'resultat' => (float)($tot[$dev]['solde'] ?? 0),
            'entrees' => (float)($tot[$dev]['entrees'] ?? 0),
            'sorties' => (float)($tot[$dev]['sorties'] ?? 0),
        ];
    };

    $detailOf = static function (array $lines, string $kind): array {
        $out = [];
        foreach ($lines as $line) {
            if (($line['kind'] ?? '') !== $kind) {
                continue;
            }
            $out[] = $line;
        }
        usort($out, static function ($a, $b) {
            return strcmp((string)$a['activity_name'], (string)$b['activity_name']);
        });
        return $out;
    };

    return [
        'from' => $from,
        'to' => $to,
        'USD' => $deviseBlock($byKind, $totals, 'USD'),
        'CDF' => $deviseBlock($byKind, $totals, 'CDF'),
        'by_kind' => $byKind,
        'detail_revenu' => $detailOf($lines, 'revenu'),
        'detail_bureau' => $detailOf($lines, 'charge_bureau'),
        'detail_personnel' => $detailOf($lines, 'charge_personnel'),
        'detail_autre' => $detailOf($lines, 'autre'),
    ];
}

/** Créer une entrée caisse liée à une collection CRM payée. */
function financeEncaisserCollection(PDO $db, int $collectionId, ?int $userId, string $devise = 'USD', string $mode = 'especes'): array
{
    financeEnsureTables($db);
    $stmt = $db->prepare('SELECT col.*, s.activity_id AS sub_activity_id, s.montant AS sub_montant, c.name AS client_name
        FROM t_crm_collections col
        JOIN t_crm_subscriptions s ON s.id=col.subscription_id
        JOIN t_crm_clients c ON c.id=s.client_id
        WHERE col.id=?');
    $stmt->execute([$collectionId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new RuntimeException('Échéance introuvable.');
    }
    $exists = $db->prepare("SELECT id FROM t_fin_caisse WHERE collection_id=? AND statut='valide' LIMIT 1");
    $exists->execute([$collectionId]);
    if ($exists->fetchColumn()) {
        throw new RuntimeException('Cette échéance a déjà une entrée caisse.');
    }
    $actId = (int)($row['sub_activity_id'] ?? 0);
    if ($actId < 1) {
        $actId = financeDefaultLicenceActivityId($db);
    }
    return financeCreateCaisseMovement($db, [
        'sens' => 'ENTREE',
        'date_ops' => date('Y-m-d'),
        'montant' => (float)$row['montant'],
        'devise' => $devise,
        'activity_id' => $actId,
        'mode_paiement' => $mode,
        'tiers' => (string)$row['client_name'],
        'libelle' => 'Encaissement CRM #' . $collectionId . ' — échéance ' . ($row['echeance'] ?? ''),
        'collection_id' => $collectionId,
        'created_by' => $userId,
    ]);
}

/* ---------- Budget ---------- */

function financeListBudget(PDO $db, int $year): array
{
    $stmt = $db->prepare('SELECT b.*, a.name AS activity_name FROM t_fin_budget_lines b
        JOIN t_fin_activities a ON a.id=b.activity_id WHERE b.annee=? ORDER BY a.sort_order, b.nature');
    $stmt->execute([$year]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function financeBudgetVsActual(PDO $db, int $year): array
{
    $from = $year . '-01-01';
    $to = $year . '-12-31';
    $budget = financeListBudget($db, $year);
    $stmt = $db->prepare("SELECT activity_id, sens, COALESCE(SUM(montant),0) AS s FROM t_fin_caisse
        WHERE statut='valide' AND devise='USD' AND date_ops BETWEEN ? AND ? GROUP BY activity_id, sens");
    $stmt->execute([$from, $to]);
    $actual = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $aid = (int)$r['activity_id'];
        if (!isset($actual[$aid])) {
            $actual[$aid] = ['revenu' => 0.0, 'charge' => 0.0];
        }
        if ($r['sens'] === 'ENTREE') {
            $actual[$aid]['revenu'] += (float)$r['s'];
        } else {
            $actual[$aid]['charge'] += (float)$r['s'];
        }
    }
    $rows = [];
    foreach ($budget as $b) {
        $aid = (int)$b['activity_id'];
        $nature = $b['nature'];
        $prevu = (float)$b['montant'];
        $real = (float)($actual[$aid][$nature] ?? 0);
        $rows[] = [
            'budget' => $b,
            'prevu' => $prevu,
            'realise' => $real,
            'ecart' => $real - $prevu,
        ];
    }
    return $rows;
}

/* ---------- Cost catalog ---------- */

function financeListCostCatalog(PDO $db, bool $activeOnly = true): array
{
    $sql = 'SELECT c.*, a.name AS activity_name FROM t_fin_cost_catalog c
        LEFT JOIN t_fin_activities a ON a.id=c.activity_id';
    if ($activeOnly) {
        $sql .= ' WHERE c.is_active=1';
    }
    $sql .= ' ORDER BY c.cost_type, c.name';
    return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function financeMonthlyFixedCostsUsd(PDO $db): float
{
    $sum = 0.0;
    foreach (financeListCostCatalog($db, true) as $c) {
        if (($c['cost_type'] ?? '') !== 'fixe') {
            continue;
        }
        $m = (float)$c['montant_mensuel'];
        if (($c['devise'] ?? 'USD') === 'USD') {
            $sum += $m;
        }
    }
    return $sum;
}

/* ---------- Treasury ---------- */

function financeGetTreasuryWeek(PDO $db, string $weekStart): ?array
{
    $stmt = $db->prepare('SELECT * FROM t_fin_treasury_weeks WHERE week_start=?');
    $stmt->execute([$weekStart]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function financeUpsertTreasuryWeek(PDO $db, array $data, ?int $userId): void
{
    $ws = (string)$data['week_start'];
    $exists = financeGetTreasuryWeek($db, $ws);
    $fields = [
        (float)($data['solde_bancaire'] ?? 0),
        (string)(($data['devise'] ?? 'USD') === 'CDF' ? 'CDF' : 'USD'),
        (float)($data['salaires_a_payer'] ?? 0),
        (float)($data['fournisseurs_a_regler'] ?? 0),
        trim((string)($data['notes'] ?? '')) ?: null,
        $userId,
        $ws,
    ];
    if ($exists) {
        $db->prepare('UPDATE t_fin_treasury_weeks SET solde_bancaire=?, devise=?, salaires_a_payer=?, fournisseurs_a_regler=?, notes=?, created_by=? WHERE week_start=?')
            ->execute($fields);
    } else {
        $db->prepare('INSERT INTO t_fin_treasury_weeks (solde_bancaire, devise, salaires_a_payer, fournisseurs_a_regler, notes, created_by, week_start) VALUES (?,?,?,?,?,?,?)')
            ->execute($fields);
    }
}

/**
 * Prévision trésorerie approximative 30/60/90 j (USD).
 * @return array{30:float,60:float,90:float,assumptions:string}
 */
function financeCashForecast(PDO $db): array
{
    $ws = financeWeekStart();
    $tres = financeGetTreasuryWeek($db, $ws);
    $solde = $tres ? (float)$tres['solde_bancaire'] : 0.0;
    $salaires = $tres ? (float)$tres['salaires_a_payer'] : 0.0;
    $fourn = $tres ? (float)$tres['fournisseurs_a_regler'] : 0.0;
    $fixedMonth = financeMonthlyFixedCostsUsd($db);

    $creances = function (int $days) use ($db): float {
        $to = date('Y-m-d', strtotime('+' . $days . ' days'));
        try {
            $stmt = $db->prepare("SELECT COALESCE(SUM(montant),0) FROM t_crm_collections
                WHERE statut IN ('a_relancer','en_retard') AND echeance BETWEEN CURDATE() AND ?");
            $stmt->execute([$to]);
            return (float)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0.0;
        }
    };
    $tax = function (int $days) use ($db): float {
        $to = date('Y-m-d', strtotime('+' . $days . ' days'));
        $stmt = $db->prepare("SELECT COALESCE(SUM(montant),0) FROM t_fin_tax_deadlines
            WHERE statut='a_venir' AND devise='USD' AND date_echeance BETWEEN CURDATE() AND ?");
        $stmt->execute([$to]);
        return (float)$stmt->fetchColumn();
    };

    $out = [];
    foreach ([30, 60, 90] as $d) {
        $months = $d / 30;
        $out[$d] = $solde
            + $creances($d)
            - ($fixedMonth * $months)
            - $tax($d)
            - ($d <= 30 ? ($salaires + $fourn) : 0);
    }
    return [
        30 => $out[30],
        60 => $out[60],
        90 => $out[90],
        'assumptions' => 'Solde bancaire saisi + créances CRM à échéance − coûts fixes mensuels proratisés − fiscal planifié − salaires/fournisseurs (30 j). Pas de nouveau CA hors échéances connues.',
    ];
}

/* ---------- Profitability ---------- */

function financeProfitabilityByActivity(PDO $db, string $from, string $to): array
{
    $acts = financeListActivities($db, true);
    $stmt = $db->prepare("SELECT activity_id, sens, devise, COALESCE(SUM(montant),0) AS s FROM t_fin_caisse
        WHERE statut='valide' AND date_ops BETWEEN ? AND ? GROUP BY activity_id, sens, devise");
    $stmt->execute([$from, $to]);
    $map = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $aid = (int)$r['activity_id'];
        $dev = $r['devise'];
        if (!isset($map[$aid])) {
            $map[$aid] = [];
        }
        if (!isset($map[$aid][$dev])) {
            $map[$aid][$dev] = ['entrees' => 0.0, 'sorties' => 0.0];
        }
        if ($r['sens'] === 'ENTREE') {
            $map[$aid][$dev]['entrees'] += (float)$r['s'];
        } else {
            $map[$aid][$dev]['sorties'] += (float)$r['s'];
        }
    }
    $coreCodes = ['im_system', 'developpement', 'videosurveillance', 'support_informatique', 'formations', 'communication_digitale'];
    $rows = [];
    foreach ($acts as $a) {
        $aid = (int)$a['id'];
        $kind = financeNormalizeKind((string)($a['kind'] ?? 'revenu'));
        if (!empty($a['is_autre'])) {
            $kind = 'autre';
        }
        $usd = $map[$aid]['USD'] ?? ['entrees' => 0.0, 'sorties' => 0.0];
        $cdf = $map[$aid]['CDF'] ?? ['entrees' => 0.0, 'sorties' => 0.0];
        $ca = $usd['entrees'];
        $charges = $usd['sorties'];
        $marge = $ca - $charges;
        $taux = $ca > 0 ? round(100 * $marge / $ca, 1) : null;
        $rows[] = [
            'activity' => $a,
            'kind' => $kind,
            'is_core' => $kind === 'revenu' && in_array((string)($a['code'] ?? ''), $coreCodes, true),
            'usd_entrees' => $ca,
            'usd_sorties' => $charges,
            'usd_marge' => $marge,
            'taux_marge' => $taux,
            'cdf_entrees' => $cdf['entrees'],
            'cdf_sorties' => $cdf['sorties'],
            'cdf_marge' => $cdf['entrees'] - $cdf['sorties'],
        ];
    }
    return $rows;
}

/* ---------- Planification ---------- */

function financeGetOrCreatePlanWeek(PDO $db, string $weekStart, ?int $userId = null): array
{
    $stmt = $db->prepare('SELECT * FROM t_fin_plan_weeks WHERE week_start=?');
    $stmt->execute([$weekStart]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        return $row;
    }
    $db->prepare('INSERT INTO t_fin_plan_weeks (week_start, titre, statut, created_by) VALUES (?,?,\'actif\',?)')
        ->execute([$weekStart, 'Semaine du ' . $weekStart, $userId]);
    $stmt->execute([$weekStart]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

function financeListPlanTasks(PDO $db, int $planWeekId, ?int $assigneeId = null): array
{
    $sql = 'SELECT t.*, a.name AS activity_name
        FROM t_fin_plan_tasks t
        LEFT JOIN t_fin_activities a ON a.id=t.activity_id
        WHERE t.plan_week_id=?';
    $params = [$planWeekId];
    if ($assigneeId !== null) {
        $sql .= ' AND (t.assignee_id=? OR EXISTS (
            SELECT 1 FROM t_fin_plan_task_assignees x WHERE x.task_id=t.id AND x.user_id=?
        ))';
        $params[] = $assigneeId;
        $params[] = $assigneeId;
    }
    $sql .= ' ORDER BY t.jour_prevu IS NULL, t.jour_prevu, t.id';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return financeAttachTaskAssignees($db, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

function financeAttachTaskAssignees(PDO $db, array $tasks): array
{
    if (!$tasks) {
        return $tasks;
    }
    $ids = array_map('intval', array_column($tasks, 'id'));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare(
        "SELECT ta.task_id, ta.user_id, u.name
         FROM t_fin_plan_task_assignees ta
         LEFT JOIN t_admin_users u ON u.id=ta.user_id
         WHERE ta.task_id IN ($in)
         ORDER BY u.name"
    );
    $stmt->execute($ids);
    $map = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $tid = (int)$row['task_id'];
        $map[$tid]['ids'][] = (int)$row['user_id'];
        $map[$tid]['names'][] = (string)($row['name'] ?? '');
    }
    foreach ($tasks as &$t) {
        $tid = (int)$t['id'];
        $idsList = $map[$tid]['ids'] ?? [];
        $names = array_values(array_filter($map[$tid]['names'] ?? []));
        if (!$idsList && !empty($t['assignee_id'])) {
            $idsList = [(int)$t['assignee_id']];
        }
        $t['assignee_ids'] = $idsList;
        $t['assignee_names'] = $names ? implode(' · ', $names) : (string)($t['assignee_name'] ?? '');
        $t['assignee_name'] = $t['assignee_names'];
    }
    unset($t);
    return $tasks;
}

function financeReplaceTaskAssignees(PDO $db, int $taskId, array $userIds): void
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn($id) => $id > 0)));
    if (!$ids) {
        throw new RuntimeException('Sélectionnez au moins un agent.');
    }
    $db->prepare('DELETE FROM t_fin_plan_task_assignees WHERE task_id=?')->execute([$taskId]);
    $ins = $db->prepare('INSERT INTO t_fin_plan_task_assignees (task_id, user_id) VALUES (?, ?)');
    foreach ($ids as $uid) {
        $ins->execute([$taskId, $uid]);
    }
    $db->prepare('UPDATE t_fin_plan_tasks SET assignee_id=? WHERE id=?')->execute([$ids[0], $taskId]);
}

function financeTaskAssigneeIds(PDO $db, int $taskId): array
{
    $stmt = $db->prepare('SELECT user_id FROM t_fin_plan_task_assignees WHERE task_id=?');
    $stmt->execute([$taskId]);
    $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    if ($ids) {
        return $ids;
    }
    $fallback = $db->prepare('SELECT assignee_id FROM t_fin_plan_tasks WHERE id=?');
    $fallback->execute([$taskId]);
    $one = (int)$fallback->fetchColumn();
    return $one > 0 ? [$one] : [];
}

function financeUserIsTaskAssignee(PDO $db, int $taskId, int $userId): bool
{
    return in_array($userId, financeTaskAssigneeIds($db, $taskId), true);
}

function financeUserHasAssignedTasks(PDO $db, int $userId): bool
{
    if ($userId < 1) {
        return false;
    }
    $stmt = $db->prepare(
        'SELECT 1 FROM t_fin_plan_task_assignees ta
         INNER JOIN t_fin_plan_tasks t ON t.id=ta.task_id
         WHERE ta.user_id=? LIMIT 1'
    );
    $stmt->execute([$userId]);
    if ($stmt->fetchColumn()) {
        return true;
    }
    $stmt = $db->prepare('SELECT 1 FROM t_fin_plan_tasks WHERE assignee_id=? LIMIT 1');
    $stmt->execute([$userId]);
    return (bool)$stmt->fetchColumn();
}

function financeCountOpenTasksForUser(PDO $db, int $userId): int
{
    if ($userId < 1) {
        return 0;
    }
    $stmt = $db->prepare(
        "SELECT COUNT(DISTINCT t.id)
         FROM t_fin_plan_tasks t
         INNER JOIN t_fin_plan_weeks w ON w.id=t.plan_week_id
         LEFT JOIN t_fin_plan_task_assignees ta ON ta.task_id=t.id
         WHERE t.statut='a_faire' AND w.statut<>'cloture'
           AND (ta.user_id=? OR t.assignee_id=?)"
    );
    $stmt->execute([$userId, $userId]);
    return (int)$stmt->fetchColumn();
}

function financeCreatePlanTask(PDO $db, array $data): int
{
    $libelle = trim((string)($data['libelle'] ?? ''));
    $assignees = array_values(array_unique(array_filter(array_map('intval', $data['assignee_ids'] ?? []))));
    if ($libelle === '' || !$assignees) {
        throw new RuntimeException('Libellé et au moins un agent obligatoires.');
    }
    $priorite = (string)($data['priorite'] ?? 'normale');
    if (!in_array($priorite, ['basse', 'normale', 'haute'], true)) {
        $priorite = 'normale';
    }
    $activityId = (int)($data['activity_id'] ?? 0);
    $jour = trim((string)($data['jour_prevu'] ?? ''));
    $db->prepare('INSERT INTO t_fin_plan_tasks (plan_week_id, libelle, activity_id, assignee_id, priorite, jour_prevu, created_by) VALUES (?,?,?,?,?,?,?)')
        ->execute([
            (int)$data['plan_week_id'],
            $libelle,
            $activityId > 0 ? $activityId : null,
            $assignees[0],
            $priorite,
            $jour !== '' ? $jour : null,
            !empty($data['created_by']) ? (int)$data['created_by'] : null,
        ]);
    $id = (int)$db->lastInsertId();
    financeReplaceTaskAssignees($db, $id, $assignees);
    return $id;
}

function financeListOpenAssignedTasks(PDO $db): array
{
    $sql = "SELECT t.*, w.week_start, w.statut AS week_statut, a.name AS activity_name
        FROM t_fin_plan_tasks t
        INNER JOIN t_fin_plan_weeks w ON w.id=t.plan_week_id
        LEFT JOIN t_fin_activities a ON a.id=t.activity_id
        WHERE t.statut='a_faire' AND w.statut<>'cloture'
        ORDER BY t.jour_prevu IS NULL, t.jour_prevu, t.id";
    $tasks = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    return financeAttachTaskAssignees($db, $tasks);
}

function financePlanStats(PDO $db, int $planWeekId): array
{
    $stmt = $db->prepare('SELECT statut, COUNT(*) AS n FROM t_fin_plan_tasks WHERE plan_week_id=? GROUP BY statut');
    $stmt->execute([$planWeekId]);
    $stats = ['a_faire' => 0, 'fait' => 0, 'non_fait' => 0, 'total' => 0];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $stats[$r['statut']] = (int)$r['n'];
        $stats['total'] += (int)$r['n'];
    }
    return $stats;
}

function financeUpdateTaskStatus(PDO $db, int $taskId, string $statut, ?string $motif, int $userId, bool $assigneeOnly = false): void
{
    if (!in_array($statut, ['a_faire', 'fait', 'non_fait'], true)) {
        throw new RuntimeException('Statut invalide.');
    }
    $stmt = $db->prepare('SELECT * FROM t_fin_plan_tasks WHERE id=?');
    $stmt->execute([$taskId]);
    $task = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$task) {
        throw new RuntimeException('Tâche introuvable.');
    }
    if ($assigneeOnly && !financeUserIsTaskAssignee($db, $taskId, $userId)) {
        throw new RuntimeException('Cette tâche ne vous est pas assignée.');
    }
    $week = $db->prepare('SELECT statut FROM t_fin_plan_weeks WHERE id=?');
    $week->execute([(int)$task['plan_week_id']]);
    $ws = (string)$week->fetchColumn();
    if ($ws === 'cloture' && $assigneeOnly) {
        throw new RuntimeException('Semaine clôturée.');
    }
    if ($statut === 'non_fait' && trim((string)$motif) === '') {
        throw new RuntimeException('Motif obligatoire pour une tâche non faite.');
    }
    $doneAt = $statut === 'fait' ? date('Y-m-d H:i:s') : null;
    $doneBy = in_array($statut, ['fait', 'non_fait'], true) ? $userId : null;
    $motifVal = $statut === 'non_fait' ? trim((string)$motif) : null;
    $db->prepare('UPDATE t_fin_plan_tasks SET statut=?, motif_non_fait=?, done_at=?, done_by=? WHERE id=?')
        ->execute([$statut, $motifVal, $doneAt, $doneBy, $taskId]);
    if (in_array($statut, ['fait', 'non_fait'], true)) {
        try {
            $db->prepare("UPDATE t_admin_notifications SET is_read=1
                WHERE related_type='plan_task' AND related_id=? AND type='task_reminder' AND is_read=0")
                ->execute([$taskId]);
        } catch (Throwable $e) {
        }
    }
}

/* ---------- KPIs / dashboard ---------- */

function financeMondayBrief(PDO $db): array
{
    financeEnsureTables($db);
    $ws = financeWeekStart();
    $we = financeWeekEnd($ws);
    $totals = financeCaisseTotals($db, $ws, $we);
    $tres = financeGetTreasuryWeek($db, $ws);
    $forecast = financeCashForecast($db);

    $pending = 0.0;
    $pendingCount = 0;
    try {
        $pending = (float)$db->query("SELECT COALESCE(SUM(montant),0) FROM t_crm_collections WHERE statut IN ('a_relancer','en_retard')")->fetchColumn();
        $pendingCount = (int)$db->query("SELECT COUNT(*) FROM t_crm_collections WHERE statut IN ('a_relancer','en_retard')")->fetchColumn();
    } catch (Throwable $e) {
    }

    $taxWeek = $db->prepare("SELECT * FROM t_fin_tax_deadlines WHERE statut='a_venir' AND date_echeance BETWEEN ? AND ? ORDER BY date_echeance");
    $taxWeek->execute([$ws, $we]);
    $taxes = $taxWeek->fetchAll(PDO::FETCH_ASSOC);

    $plan = financeGetOrCreatePlanWeek($db, $ws);
    $planStats = financePlanStats($db, (int)$plan['id']);
    $situation = financeSituationEntreprise($db, $ws, $we);

    return [
        'week_start' => $ws,
        'week_end' => $we,
        'situation' => $situation,
        'solde_bancaire' => $tres ? (float)$tres['solde_bancaire'] : null,
        'solde_devise' => $tres['devise'] ?? 'USD',
        'encaissements' => $totals,
        'factures_attente' => ['montant' => $pending, 'count' => $pendingCount],
        'salaires_a_payer' => $tres ? (float)$tres['salaires_a_payer'] : 0.0,
        'fournisseurs_a_regler' => $tres ? (float)$tres['fournisseurs_a_regler'] : 0.0,
        'echeances_fiscales' => $taxes,
        'forecast' => $forecast,
        'plan_stats' => $planStats,
    ];
}

function financeComexMonthly(PDO $db, ?string $month = null): array
{
    financeEnsureTables($db);
    $month = $month ?: date('Y-m');
    $from = $month . '-01';
    $to = date('Y-m-t', strtotime($from));

    $profit = financeProfitabilityByActivity($db, $from, $to);
    $situation = financeSituationEntreprise($db, $from, $to);
    $caUsd = (float)$situation['USD']['recettes'];
    $chargeUsd = (float)$situation['USD']['charges_totales'];

    $recouvrement = ['paye' => 0.0, 'ouvert' => 0.0, 'taux' => null];
    try {
        $st = $db->prepare("SELECT COALESCE(SUM(montant),0) FROM t_crm_collections WHERE statut='paye' AND DATE(COALESCE(paye_at, echeance)) BETWEEN ? AND ?");
        $st->execute([$from, $to]);
        $recouvrement['paye'] = (float)$st->fetchColumn();
        $st2 = $db->prepare("SELECT COALESCE(SUM(montant),0) FROM t_crm_collections WHERE statut IN ('a_relancer','en_retard')");
        $st2->execute();
        $recouvrement['ouvert'] = (float)$st2->fetchColumn();
        $den = $recouvrement['paye'] + $recouvrement['ouvert'];
        $recouvrement['taux'] = $den > 0 ? round(100 * $recouvrement['paye'] / $den, 1) : null;
    } catch (Throwable $e) {
    }

    $echues = 0;
    $echuesMontant = 0.0;
    try {
        $echues = (int)$db->query("SELECT COUNT(*) FROM t_crm_collections WHERE statut IN ('en_retard','a_relancer') AND echeance < CURDATE()")->fetchColumn();
        $echuesMontant = (float)$db->query("SELECT COALESCE(SUM(montant),0) FROM t_crm_collections WHERE statut IN ('en_retard','a_relancer') AND echeance < CURDATE()")->fetchColumn();
    } catch (Throwable $e) {
    }

    $mrr = 0.0;
    try {
        $subs = $db->query("SELECT montant, periodicite FROM t_crm_subscriptions WHERE statut='actif'")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($subs as $s) {
            $m = (float)$s['montant'];
            $mrr += ($s['periodicite'] ?? '') === 'mensuelle' ? $m : ($m / 12);
        }
    } catch (Throwable $e) {
    }

    $nouveaux = 0;
    $resilies = 0;
    try {
        $st = $db->prepare("SELECT COUNT(*) FROM t_crm_subscriptions WHERE date_debut BETWEEN ? AND ?");
        $st->execute([$from, $to]);
        $nouveaux = (int)$st->fetchColumn();
        $st = $db->prepare("SELECT COUNT(*) FROM t_crm_contracts WHERE statut='resilie' AND DATE(updated_at) BETWEEN ? AND ?");
        $st->execute([$from, $to]);
        $resilies = (int)$st->fetchColumn();
        $st = $db->prepare("SELECT COUNT(*) FROM t_crm_subscriptions WHERE statut IN ('suspendu','expire') AND DATE(updated_at) BETWEEN ? AND ?");
        $st->execute([$from, $to]);
        $resilies += (int)$st->fetchColumn();
    } catch (Throwable $e) {
    }

    $acq = 0.0;
    $st = $db->prepare('SELECT COALESCE(SUM(montant),0) FROM t_fin_acquisition_spend WHERE periode_mois=? AND devise=\'USD\'');
    $st->execute([$month]);
    $acq = (float)$st->fetchColumn();
    $cac = $nouveaux > 0 ? round($acq / $nouveaux, 2) : null;

    $clientsPayants = 0;
    $totalEncaisse = 0.0;
    try {
        $totalEncaisse = (float)$db->query("SELECT COALESCE(SUM(montant),0) FROM t_crm_collections WHERE statut='paye'")->fetchColumn();
        $clientsPayants = (int)$db->query("SELECT COUNT(DISTINCT s.client_id) FROM t_crm_collections col JOIN t_crm_subscriptions s ON s.id=col.subscription_id WHERE col.statut='paye'")->fetchColumn();
    } catch (Throwable $e) {
    }
    $valeurMoyenne = $clientsPayants > 0 ? round($totalEncaisse / $clientsPayants, 2) : null;

    // Renouvellement simplifié : abonnements dont date_fin dans le mois et statut actif (prolongés) / total échéances mois
    $tauxRenouv = null;
    try {
        $st = $db->prepare("SELECT COUNT(*) FROM t_crm_subscriptions WHERE date_fin BETWEEN ? AND ?");
        $st->execute([$from, $to]);
        $echeances = (int)$st->fetchColumn();
        $st = $db->prepare("SELECT COUNT(DISTINCT subscription_id) FROM t_crm_collections WHERE statut='paye' AND echeance BETWEEN ? AND ?");
        $st->execute([$from, $to]);
        $renouv = (int)$st->fetchColumn();
        if ($echeances > 0) {
            $tauxRenouv = round(100 * $renouv / $echeances, 1);
        }
    } catch (Throwable $e) {
    }

    $ws = financeWeekStart();
    $tres = financeGetTreasuryWeek($db, $ws);

    return [
        'month' => $month,
        'from' => $from,
        'to' => $to,
        'ca_par_activite' => $profit,
        'situation' => $situation,
        'ca_usd' => $caUsd,
        'charges_bureau_usd' => (float)$situation['USD']['charges_bureau'],
        'charges_personnel_usd' => (float)$situation['USD']['charges_personnel'],
        'marge_brute_usd' => $caUsd - $chargeUsd,
        'resultat_net_usd' => (float)$situation['USD']['resultat'],
        'tresorerie' => $tres ? (float)$tres['solde_bancaire'] : null,
        'factures_echues' => ['count' => $echues, 'montant' => $echuesMontant],
        'taux_recouvrement' => $recouvrement['taux'],
        'mrr' => round($mrr, 2),
        'nouveaux_abonnements' => $nouveaux,
        'resiliations' => $resilies,
        'cac' => $cac,
        'valeur_moyenne_client' => $valeurMoyenne,
        'taux_renouvellement' => $tauxRenouv,
        'acquisition_spend' => $acq,
    ];
}

function financeCollectionAging(PDO $db): array
{
    $rows = $db->query("SELECT col.*, c.name AS client_name, s.client_id,
        DATEDIFF(CURDATE(), col.echeance) AS age_jours
        FROM t_crm_collections col
        JOIN t_crm_subscriptions s ON s.id=col.subscription_id
        JOIN t_crm_clients c ON c.id=s.client_id
        WHERE col.statut IN ('en_retard','a_relancer')
        ORDER BY col.echeance ASC")->fetchAll(PDO::FETCH_ASSOC);
    $buckets = ['0_30' => 0.0, '31_60' => 0.0, '60_plus' => 0.0];
    foreach ($rows as &$r) {
        $age = max(0, (int)$r['age_jours']);
        $r['age_jours'] = $age;
        if ($age <= 30) {
            $buckets['0_30'] += (float)$r['montant'];
        } elseif ($age <= 60) {
            $buckets['31_60'] += (float)$r['montant'];
        } else {
            $buckets['60_plus'] += (float)$r['montant'];
        }
    }
    unset($r);
    return ['rows' => $rows, 'buckets' => $buckets];
}
