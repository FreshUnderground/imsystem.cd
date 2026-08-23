<?php
/** Handlers admin — Direction Finance */

function adminHandleFinanceAction(PDO $db, string $action): ?array
{
    require_once __DIR__ . '/../config/finance.php';
    require_once __DIR__ . '/../config/admin_auth.php';
    require_once __DIR__ . '/../config/pdf_export.php';
    financeEnsureTables($db);

    $financeActions = [
        'fin_caisse_save', 'fin_caisse_update', 'fin_caisse_cancel', 'fin_caisse_receipt_pdf', 'fin_caisse_report_pdf',
        'fin_caisse_close_day', 'fin_caisse_reopen_day',
        'fin_dossier_save', 'fin_dossier_status', 'fin_dossier_encaissement', 'fin_dossier_achat',
        'fin_dossier_report_pdf',
        'fin_report_pdf',
        'fin_budget_save', 'fin_budget_delete',
        'fin_cost_save', 'fin_cost_delete',
        'fin_treasury_save', 'fin_tax_save', 'fin_tax_delete',
        'fin_acq_save', 'fin_pricing_review_save',
        'fin_plan_week_save', 'fin_plan_task_save', 'fin_plan_task_delete',
        'fin_plan_task_status', 'fin_plan_week_close',
        'fin_activity_save',
        'fin_collection_relance',
    ];
    if (!in_array($action, $financeActions, true)) {
        return null;
    }

    $user = adminCurrentUser();
    $uid = $user ? (int)$user['id'] : 0;

    if ($action === 'fin_caisse_save') {
        if (!adminCan('finance_caisse') && !adminCan('finance')) {
            throw new RuntimeException('Accès refusé.');
        }
        $dateOps = (string)($_POST['date_ops'] ?? date('Y-m-d'));
        $filterFrom = trim((string)($_POST['filter_from'] ?? ''));
        $filterTo = trim((string)($_POST['filter_to'] ?? ''));
        $filterDevise = trim((string)($_POST['filter_devise'] ?? ''));
        $filterSearch = trim((string)($_POST['filter_q'] ?? ''));
        $created = financeCreateCaisseMovement($db, [
            'sens' => (string)($_POST['sens'] ?? 'ENTREE'),
            'date_ops' => $dateOps,
            'montant' => (float)str_replace(',', '.', (string)($_POST['montant'] ?? '0')),
            'devise' => (string)($_POST['devise'] ?? 'USD'),
            'taux_change' => $_POST['taux_change'] ?? null,
            'activity_id' => (int)($_POST['activity_id'] ?? 0),
            'activity_autre' => (string)($_POST['activity_autre'] ?? ''),
            'mode_paiement' => (string)($_POST['mode_paiement'] ?? 'especes'),
            'tiers' => (string)($_POST['tiers'] ?? ''),
            'libelle' => (string)($_POST['libelle'] ?? ''),
            'notes' => (string)($_POST['notes'] ?? ''),
            'dossier_id' => (int)($_POST['dossier_id'] ?? 0),
            'created_by' => $uid,
        ]);
        $print = !empty($_POST['print_receipt']);
        $qs = [
            'msg' => 'saved',
            'receipt_id' => $created['id'],
            'from' => $filterFrom !== '' ? $filterFrom : $dateOps,
            'to' => $filterTo !== '' ? $filterTo : $dateOps,
        ];
        if ($print) {
            $qs['print'] = 1;
        }
        $dosId = (int)($_POST['dossier_id'] ?? 0);
        if ($dosId > 0) {
            $qs['dossier_id'] = $dosId;
        }
        if ($filterDevise !== '') {
            $qs['devise'] = $filterDevise;
        }
        if ($filterSearch !== '') {
            $qs['q'] = $filterSearch;
        }
        return [
            'tab' => 'finance_caisse',
            'qs' => financeRedirectQs($qs, $dateOps),
        ];
    }

    if ($action === 'fin_caisse_update') {
        if (!adminCan('finance_caisse') && !adminCan('finance')) {
            throw new RuntimeException('Accès refusé.');
        }
        $id = (int)($_POST['id'] ?? 0);
        $dateOps = (string)($_POST['date_ops'] ?? date('Y-m-d'));
        $filterFrom = trim((string)($_POST['filter_from'] ?? ''));
        $filterTo = trim((string)($_POST['filter_to'] ?? ''));
        $filterDevise = trim((string)($_POST['filter_devise'] ?? ''));
        $filterSearch = trim((string)($_POST['filter_q'] ?? ''));
        $ownOnly = !adminCan('finance') && adminHasRole('caissier');
        $updated = financeUpdateCaisseMovement($db, $id, [
            'sens' => (string)($_POST['sens'] ?? 'ENTREE'),
            'date_ops' => $dateOps,
            'montant' => (float)str_replace(',', '.', (string)($_POST['montant'] ?? '0')),
            'devise' => (string)($_POST['devise'] ?? 'USD'),
            'taux_change' => $_POST['taux_change'] ?? null,
            'activity_id' => (int)($_POST['activity_id'] ?? 0),
            'activity_autre' => (string)($_POST['activity_autre'] ?? ''),
            'mode_paiement' => (string)($_POST['mode_paiement'] ?? 'especes'),
            'tiers' => (string)($_POST['tiers'] ?? ''),
            'libelle' => (string)($_POST['libelle'] ?? ''),
            'notes' => (string)($_POST['notes'] ?? ''),
            'dossier_id' => (int)($_POST['dossier_id'] ?? 0),
        ], $uid, $ownOnly);
        $qs = [
            'msg' => 'updated',
            'receipt_id' => $updated['id'],
            'from' => $filterFrom !== '' ? $filterFrom : $dateOps,
            'to' => $filterTo !== '' ? $filterTo : $dateOps,
        ];
        if ($filterDevise !== '') {
            $qs['devise'] = $filterDevise;
        }
        if ($filterSearch !== '') {
            $qs['q'] = $filterSearch;
        }
        return [
            'tab' => 'finance_caisse',
            'qs' => financeRedirectQs($qs, $dateOps),
        ];
    }

    if ($action === 'fin_caisse_cancel') {
        if (!adminCan('finance_caisse') && !adminCan('finance')) {
            throw new RuntimeException('Accès refusé.');
        }
        $id = (int)($_POST['id'] ?? 0);
        $ownOnly = !adminCan('finance') && adminHasRole('caissier');
        $mvt = financeGetCaisse($db, $id);
        financeCancelCaisse($db, $id, $uid, $ownOnly);
        $dateOps = (string)($mvt['date_ops'] ?? date('Y-m-d'));
        $filterDevise = trim((string)($_POST['filter_devise'] ?? ''));
        $filterSearch = trim((string)($_POST['filter_q'] ?? ''));
        return [
            'tab' => 'finance_caisse',
            'qs' => financeRedirectQs(array_filter([
                'msg' => 'cancelled',
                'from' => trim((string)($_POST['filter_from'] ?? $dateOps)),
                'to' => trim((string)($_POST['filter_to'] ?? $dateOps)),
                'devise' => $filterDevise !== '' ? $filterDevise : null,
                'q' => $filterSearch !== '' ? $filterSearch : null,
            ], static fn($v) => $v !== null && $v !== ''), $dateOps),
        ];
    }

    if ($action === 'fin_caisse_receipt_pdf') {
        if (!adminCan('finance_caisse') && !adminCan('finance')) {
            throw new RuntimeException('Accès refusé.');
        }
        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        $mvt = financeGetCaisse($db, $id);
        if (!$mvt) {
            throw new RuntimeException('Reçu introuvable.');
        }
        if (!empty($mvt['created_by'])) {
            $u = $db->prepare('SELECT name FROM t_admin_users WHERE id=?');
            $u->execute([(int)$mvt['created_by']]);
            $mvt['created_by_name'] = (string)$u->fetchColumn();
        }
        pdfExportCaisseReceipt($mvt);
        exit;
    }

    if ($action === 'fin_caisse_report_pdf') {
        if (!adminCan('finance_caisse') && !adminCan('finance')) {
            throw new RuntimeException('Accès refusé.');
        }
        $from = trim((string)($_POST['from'] ?? $_GET['from'] ?? date('Y-m-d')));
        $to = trim((string)($_POST['to'] ?? $_GET['to'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $from = date('Y-m-d');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $to = date('Y-m-d');
        }
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $rows = financeListCaisse($db, $from, $to);
        $totals = financeCaisseTotals($db, $from, $to);
        $report = financeCaisseReport($db, $from);
        $situation = financeSituationEntreprise($db, $from, $to);
        $opName = (string)($user['name'] ?? '');
        pdfExportCaisseReport($from, $to, $rows, $totals, $opName, $situation, $report);
        exit;
    }

    if ($action === 'fin_caisse_close_day') {
        if (!adminCan('finance_caisse') && !adminCan('finance')) {
            throw new RuntimeException('Accès refusé.');
        }
        $dateOps = trim((string)($_POST['date_ops'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateOps)) {
            $dateOps = date('Y-m-d');
        }
        $parseAmt = static function ($key): float {
            return (float)str_replace(',', '.', (string)($_POST[$key] ?? '0'));
        };
        if (!isset($_POST['comptage_usd']) || !isset($_POST['comptage_cdf']) || trim((string)$_POST['comptage_usd']) === '' || trim((string)$_POST['comptage_cdf']) === '') {
            throw new RuntimeException('Comptez et saisissez l\'argent réel en caisse (USD et CDF) avant de clôturer.');
        }
        financeCloseDay($db, $dateOps, $uid, [
            'fond_usd' => $parseAmt('fond_usd'),
            'fond_cdf' => $parseAmt('fond_cdf'),
            'comptage_usd' => $parseAmt('comptage_usd'),
            'comptage_cdf' => $parseAmt('comptage_cdf'),
            'notes' => trim((string)($_POST['notes'] ?? '')),
        ]);
        $ecartUsd = 0.0;
        $ecartCdf = 0.0;
        $closed = financeGetCloture($db, $dateOps);
        if ($closed) {
            $ecartUsd = (float)($closed['ecart_usd'] ?? 0);
            $ecartCdf = (float)($closed['ecart_cdf'] ?? 0);
        }
        $msg = 'day_closed';
        if (abs($ecartUsd) > 0.009 || abs($ecartCdf) > 0.009) {
            $msg = 'day_closed_ecart';
        }
        return [
            'tab' => 'finance_caisse',
            'qs' => financeRedirectQs(['msg' => $msg, 'from' => $dateOps, 'to' => $dateOps], $dateOps),
        ];
    }

    if ($action === 'fin_caisse_reopen_day') {
        if (!adminCan('finance')) {
            throw new RuntimeException('Seul la direction peut rouvrir une journée clôturée.');
        }
        $dateOps = trim((string)($_POST['date_ops'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateOps)) {
            throw new RuntimeException('Date invalide.');
        }
        financeReopenDay($db, $dateOps, $uid);
        return [
            'tab' => 'finance_caisse',
            'qs' => financeRedirectQs(['msg' => 'day_reopened', 'from' => $dateOps, 'to' => $dateOps], $dateOps),
        ];
    }

    if ($action === 'fin_dossier_save') {
        if (!adminCan('finance_caisse') && !adminCan('finance')) {
            throw new RuntimeException('Accès refusé.');
        }
        $saved = financeSaveDossier($db, [
            'id' => (int)($_POST['id'] ?? 0),
            'titre' => (string)($_POST['titre'] ?? ''),
            'client_name' => (string)($_POST['client_name'] ?? ''),
            'type_dossier' => (string)($_POST['type_dossier'] ?? 'autre'),
            'activity_id' => (int)($_POST['activity_id'] ?? 0),
            'devise' => (string)($_POST['devise'] ?? 'USD'),
            'montant_devis' => $_POST['montant_devis'] ?? null,
            'statut' => (string)($_POST['statut'] ?? 'ouvert'),
            'notes' => (string)($_POST['notes'] ?? ''),
        ], $uid);
        return [
            'tab' => 'finance_dossiers',
            'qs' => financeRedirectQs(['msg' => 'saved', 'id' => $saved['id']]),
        ];
    }

    if ($action === 'fin_dossier_status') {
        if (!adminCan('finance_caisse') && !adminCan('finance')) {
            throw new RuntimeException('Accès refusé.');
        }
        $id = (int)($_POST['id'] ?? 0);
        $statut = (string)($_POST['statut'] ?? 'ouvert');
        $dos = financeGetDossier($db, $id);
        if (!$dos) {
            throw new RuntimeException('Dossier introuvable.');
        }
        if (!isset(financeDossierStatutLabels()[$statut])) {
            throw new RuntimeException('Statut invalide.');
        }
        financeSaveDossier($db, array_merge($dos, ['statut' => $statut]), $uid);
        return [
            'tab' => 'finance_dossiers',
            'qs' => financeRedirectQs(['msg' => 'saved', 'id' => $id]),
        ];
    }

    if ($action === 'fin_dossier_encaissement') {
        if (!adminCan('finance_caisse') && !adminCan('finance')) {
            throw new RuntimeException('Accès refusé.');
        }
        $dossierId = (int)($_POST['dossier_id'] ?? 0);
        $dateOps = (string)($_POST['date_ops'] ?? date('Y-m-d'));
        $created = financeDossierEncaissement($db, $dossierId, [
            'montant' => (float)str_replace(',', '.', (string)($_POST['montant'] ?? '0')),
            'devise' => (string)($_POST['devise'] ?? 'USD'),
            'date_ops' => $dateOps,
            'mode_paiement' => (string)($_POST['mode_paiement'] ?? 'especes'),
            'activity_id' => (int)($_POST['activity_id'] ?? 0),
            'tiers' => (string)($_POST['tiers'] ?? ''),
            'libelle' => (string)($_POST['libelle'] ?? ''),
            'notes' => (string)($_POST['notes'] ?? ''),
        ], $uid);
        return [
            'tab' => 'finance_dossiers',
            'qs' => financeRedirectQs([
                'msg' => 'encaissement',
                'id' => $dossierId,
                'receipt_id' => $created['id'],
                'statut' => 'tous',
                'from' => trim((string)($_POST['filter_from'] ?? date('Y-m-01'))),
                'to' => trim((string)($_POST['filter_to'] ?? date('Y-m-d'))),
            ], $dateOps),
        ];
    }

    if ($action === 'fin_dossier_achat') {
        if (!adminCan('finance_caisse') && !adminCan('finance')) {
            throw new RuntimeException('Accès refusé.');
        }
        $dossierId = (int)($_POST['dossier_id'] ?? 0);
        $dateOps = (string)($_POST['date_ops'] ?? date('Y-m-d'));
        $created = financeDossierAchat($db, $dossierId, [
            'quoi' => (string)($_POST['quoi'] ?? ''),
            'qui' => (string)($_POST['qui'] ?? ''),
            'pourquoi' => (string)($_POST['pourquoi'] ?? ''),
            'montant' => (float)str_replace(',', '.', (string)($_POST['montant'] ?? '0')),
            'devise' => (string)($_POST['devise'] ?? 'USD'),
            'date_ops' => $dateOps,
            'mode_paiement' => (string)($_POST['mode_paiement'] ?? 'especes'),
            'activity_id' => (int)($_POST['activity_id'] ?? 0),
        ], $uid);
        return [
            'tab' => 'finance_dossiers',
            'qs' => financeRedirectQs([
                'msg' => 'achat',
                'id' => $dossierId,
                'receipt_id' => $created['id'],
                'statut' => 'tous',
                'from' => trim((string)($_POST['filter_from'] ?? date('Y-m-01'))),
                'to' => trim((string)($_POST['filter_to'] ?? date('Y-m-d'))),
            ], $dateOps),
        ];
    }

    if ($action === 'fin_dossier_report_pdf') {
        if (!adminCan('finance_caisse') && !adminCan('finance')) {
            throw new RuntimeException('Accès refusé.');
        }
        $kind = (string)($_POST['kind'] ?? $_GET['kind'] ?? 'synthese');
        $from = trim((string)($_POST['from'] ?? $_GET['from'] ?? date('Y-m-01')));
        $to = trim((string)($_POST['to'] ?? $_GET['to'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $from = date('Y-m-01');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $to = date('Y-m-d');
        }
        if ($kind === 'detail') {
            $dossierId = (int)($_POST['dossier_id'] ?? $_GET['dossier_id'] ?? 0);
            pdfExportFinanceDossierDetail($db, $dossierId, $from, $to);
            exit;
        }
        pdfExportFinanceDossiersReport($db, [
            'statut' => (string)($_POST['statut'] ?? $_GET['statut'] ?? 'tous'),
            'activity_id' => (int)($_POST['activity_id'] ?? $_GET['activity_id'] ?? 0),
            'type' => (string)($_POST['type'] ?? $_GET['type'] ?? 'tous'),
            'from' => $from,
            'to' => $to,
        ]);
        exit;
    }

    if ($action === 'fin_report_pdf') {
        $report = (string)($_POST['report'] ?? $_GET['report'] ?? '');
        if ($report === 'creances') {
            adminRequireCan('crm_subscriptions');
        } elseif ($report === 'plan') {
            if (!adminCan('finance') && !adminCan('finance_plan')) {
                throw new RuntimeException('Accès refusé.');
            }
        } else {
            adminRequireCan('finance');
        }
        switch ($report) {
            case 'dashboard':
                pdfExportFinanceDashboard($db, (string)($_POST['month'] ?? date('Y-m')));
                break;
            case 'treasury':
                pdfExportFinanceTreasury($db, (string)($_POST['week'] ?? financeWeekStart()));
                break;
            case 'budget':
                pdfExportFinanceBudget($db, (int)($_POST['year'] ?? date('Y')));
                break;
            case 'costs':
                pdfExportFinanceCosts($db);
                break;
            case 'profitability':
                pdfExportFinanceProfitability(
                    $db,
                    (string)($_POST['from'] ?? date('Y-m-01')),
                    (string)($_POST['to'] ?? date('Y-m-d'))
                );
                break;
            case 'plan':
                pdfExportFinancePlan($db, (string)($_POST['week'] ?? financeWeekStart()));
                break;
            case 'pricing':
                pdfExportFinancePricing($db);
                break;
            case 'creances':
                pdfExportFinanceCreances($db);
                break;
            default:
                throw new RuntimeException('Type de rapport PDF inconnu.');
        }
        exit;
    }

    if ($action === 'fin_budget_save') {
        adminRequireCan('finance');
        $id = (int)($_POST['id'] ?? 0);
        $annee = (int)($_POST['annee'] ?? date('Y'));
        $activityId = (int)($_POST['activity_id'] ?? 0);
        $nature = (string)($_POST['nature'] ?? 'charge');
        $costType = (string)($_POST['cost_type'] ?? 'na');
        $montant = (float)str_replace(',', '.', (string)($_POST['montant'] ?? '0'));
        $notes = trim((string)($_POST['notes'] ?? ''));
        if ($activityId < 1) {
            throw new RuntimeException('Activité obligatoire.');
        }
        if (!in_array($nature, ['revenu', 'charge'], true)) {
            $nature = 'charge';
        }
        if (!in_array($costType, ['fixe', 'variable', 'na'], true)) {
            $costType = 'na';
        }
        if ($id > 0) {
            $db->prepare('UPDATE t_fin_budget_lines SET annee=?, activity_id=?, nature=?, cost_type=?, montant=?, notes=? WHERE id=?')
                ->execute([$annee, $activityId, $nature, $costType, $montant, $notes ?: null, $id]);
        } else {
            $db->prepare('INSERT INTO t_fin_budget_lines (annee, activity_id, nature, cost_type, montant, notes) VALUES (?,?,?,?,?,?)')
                ->execute([$annee, $activityId, $nature, $costType, $montant, $notes ?: null]);
        }
        return ['tab' => 'finance_budget', 'qs' => ['msg' => 'saved', 'year' => $annee]];
    }

    if ($action === 'fin_budget_delete') {
        adminRequireCan('finance');
        $db->prepare('DELETE FROM t_fin_budget_lines WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
        return ['tab' => 'finance_budget', 'qs' => ['msg' => 'deleted', 'year' => (int)($_POST['annee'] ?? date('Y'))]];
    }

    if ($action === 'fin_cost_save') {
        adminRequireCan('finance');
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $activityId = (int)($_POST['activity_id'] ?? 0);
        $costType = (string)($_POST['cost_type'] ?? 'fixe');
        $montant = (float)str_replace(',', '.', (string)($_POST['montant_mensuel'] ?? '0'));
        $devise = (string)($_POST['devise'] ?? 'USD');
        $active = isset($_POST['is_active']) ? 1 : 0;
        $notes = trim((string)($_POST['notes'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Nom du poste obligatoire.');
        }
        if (!in_array($costType, ['fixe', 'variable'], true)) {
            $costType = 'fixe';
        }
        if (!in_array($devise, ['USD', 'CDF'], true)) {
            $devise = 'USD';
        }
        $actVal = $activityId > 0 ? $activityId : null;
        if ($id > 0) {
            $db->prepare('UPDATE t_fin_cost_catalog SET name=?, activity_id=?, cost_type=?, montant_mensuel=?, devise=?, is_active=?, notes=? WHERE id=?')
                ->execute([$name, $actVal, $costType, $montant, $devise, $active, $notes ?: null, $id]);
        } else {
            $db->prepare('INSERT INTO t_fin_cost_catalog (name, activity_id, cost_type, montant_mensuel, devise, is_active, notes) VALUES (?,?,?,?,?,?,?)')
                ->execute([$name, $actVal, $costType, $montant, $devise, $active ?: 1, $notes ?: null]);
        }
        return ['tab' => 'finance_costs', 'qs' => ['msg' => 'saved']];
    }

    if ($action === 'fin_cost_delete') {
        adminRequireCan('finance');
        $db->prepare('DELETE FROM t_fin_cost_catalog WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
        return ['tab' => 'finance_costs', 'qs' => ['msg' => 'deleted']];
    }

    if ($action === 'fin_treasury_save') {
        adminRequireCan('finance');
        financeUpsertTreasuryWeek($db, [
            'week_start' => (string)($_POST['week_start'] ?? financeWeekStart()),
            'solde_bancaire' => (float)str_replace(',', '.', (string)($_POST['solde_bancaire'] ?? '0')),
            'devise' => (string)($_POST['devise'] ?? 'USD'),
            'salaires_a_payer' => (float)str_replace(',', '.', (string)($_POST['salaires_a_payer'] ?? '0')),
            'fournisseurs_a_regler' => (float)str_replace(',', '.', (string)($_POST['fournisseurs_a_regler'] ?? '0')),
            'notes' => (string)($_POST['notes'] ?? ''),
        ], $uid);
        return ['tab' => 'finance_treasury', 'qs' => ['msg' => 'saved', 'week' => (string)($_POST['week_start'] ?? financeWeekStart())]];
    }

    if ($action === 'fin_tax_save') {
        adminRequireCan('finance');
        $id = (int)($_POST['id'] ?? 0);
        $libelle = trim((string)($_POST['libelle'] ?? ''));
        $date = (string)($_POST['date_echeance'] ?? '');
        $montant = (float)str_replace(',', '.', (string)($_POST['montant'] ?? '0'));
        $devise = (string)($_POST['devise'] ?? 'USD');
        $statut = (string)($_POST['statut'] ?? 'a_venir');
        if ($libelle === '' || $date === '') {
            throw new RuntimeException('Libellé et date obligatoires.');
        }
        if (!in_array($statut, ['a_venir', 'paye', 'reporte'], true)) {
            $statut = 'a_venir';
        }
        if ($id > 0) {
            $db->prepare('UPDATE t_fin_tax_deadlines SET libelle=?, date_echeance=?, montant=?, devise=?, statut=? WHERE id=?')
                ->execute([$libelle, $date, $montant, $devise === 'CDF' ? 'CDF' : 'USD', $statut, $id]);
        } else {
            $db->prepare('INSERT INTO t_fin_tax_deadlines (libelle, date_echeance, montant, devise, statut) VALUES (?,?,?,?,?)')
                ->execute([$libelle, $date, $montant, $devise === 'CDF' ? 'CDF' : 'USD', $statut]);
        }
        return ['tab' => 'finance_treasury', 'qs' => ['msg' => 'saved']];
    }

    if ($action === 'fin_tax_delete') {
        adminRequireCan('finance');
        $db->prepare('DELETE FROM t_fin_tax_deadlines WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
        return ['tab' => 'finance_treasury', 'qs' => ['msg' => 'deleted']];
    }

    if ($action === 'fin_acq_save') {
        adminRequireCan('finance');
        $mois = (string)($_POST['periode_mois'] ?? date('Y-m'));
        $montant = (float)str_replace(',', '.', (string)($_POST['montant'] ?? '0'));
        $devise = (string)($_POST['devise'] ?? 'USD');
        $libelle = trim((string)($_POST['libelle'] ?? ''));
        $db->prepare('INSERT INTO t_fin_acquisition_spend (periode_mois, montant, devise, libelle) VALUES (?,?,?,?)')
            ->execute([$mois, $montant, $devise === 'CDF' ? 'CDF' : 'USD', $libelle ?: null]);
        return ['tab' => 'finance_pricing', 'qs' => ['msg' => 'saved']];
    }

    if ($action === 'fin_pricing_review_save') {
        adminRequireCan('finance');
        $notes = trim((string)($_POST['notes'] ?? ''));
        if ($notes === '') {
            throw new RuntimeException('Notes de revue obligatoires.');
        }
        $db->prepare('INSERT INTO t_fin_pricing_reviews (reviewed_at, notes, created_by) VALUES (?,?,?)')
            ->execute([date('Y-m-d'), $notes, $uid]);
        return ['tab' => 'finance_pricing', 'qs' => ['msg' => 'saved']];
    }

    if ($action === 'fin_plan_week_save') {
        adminRequireCan('finance');
        $ws = (string)($_POST['week_start'] ?? financeWeekStart());
        $ws = financeWeekStart($ws);
        $titre = trim((string)($_POST['titre'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        $statut = (string)($_POST['statut'] ?? 'actif');
        if (!in_array($statut, ['brouillon', 'actif', 'cloture'], true)) {
            $statut = 'actif';
        }
        $exists = $db->prepare('SELECT id FROM t_fin_plan_weeks WHERE week_start=?');
        $exists->execute([$ws]);
        $id = (int)$exists->fetchColumn();
        if ($id > 0) {
            $db->prepare('UPDATE t_fin_plan_weeks SET titre=?, notes=?, statut=? WHERE id=?')
                ->execute([$titre ?: null, $notes ?: null, $statut, $id]);
        } else {
            $db->prepare('INSERT INTO t_fin_plan_weeks (week_start, titre, notes, statut, created_by) VALUES (?,?,?,?,?)')
                ->execute([$ws, $titre ?: ('Semaine du ' . $ws), $notes ?: null, $statut, $uid]);
        }
        return ['tab' => 'finance_plan', 'qs' => ['msg' => 'saved', 'week' => $ws]];
    }

    if ($action === 'fin_plan_task_save') {
        adminRequireCan('finance');
        $weekStart = financeWeekStart((string)($_POST['week_start'] ?? financeWeekStart()));
        $plan = financeGetOrCreatePlanWeek($db, $weekStart, $uid);
        if (($plan['statut'] ?? '') === 'cloture') {
            throw new RuntimeException('Semaine clôturée.');
        }
        $libelle = trim((string)($_POST['libelle'] ?? ''));
        $posted = $_POST['assignee_ids'] ?? $_POST['assignee_id'] ?? [];
        if (!is_array($posted)) {
            $posted = [(int)$posted];
        }
        $assignees = array_values(array_unique(array_filter(array_map('intval', $posted))));
        $activityId = (int)($_POST['activity_id'] ?? 0);
        $priorite = (string)($_POST['priorite'] ?? 'normale');
        $jour = trim((string)($_POST['jour_prevu'] ?? ''));
        $taskId = financeCreatePlanTask($db, [
            'plan_week_id' => (int)$plan['id'],
            'libelle' => $libelle,
            'assignee_ids' => $assignees,
            'activity_id' => $activityId,
            'priorite' => $priorite,
            'jour_prevu' => $jour,
            'created_by' => $uid,
        ]);
        require_once __DIR__ . '/../config/notifications.php';
        adminNotifyTaskCreated($db, $taskId, [
            'libelle' => $libelle,
            'jour_prevu' => $jour,
            'priorite' => $priorite,
            'plan_week_id' => (int)$plan['id'],
            'week_start' => $weekStart,
        ], $assignees, (string)($user['name'] ?? ''));
        return ['tab' => 'finance_plan', 'qs' => ['msg' => 'saved', 'week' => $weekStart]];
    }

    if ($action === 'fin_plan_task_delete') {
        adminRequireCan('finance');
        $id = (int)($_POST['id'] ?? 0);
        require_once __DIR__ . '/../config/notifications.php';
        adminDeleteNotificationsForTask($db, $id);
        $db->prepare('DELETE FROM t_fin_plan_task_assignees WHERE task_id=?')->execute([$id]);
        $db->prepare('DELETE FROM t_fin_plan_tasks WHERE id=?')->execute([$id]);
        return ['tab' => 'finance_plan', 'qs' => ['msg' => 'deleted', 'week' => (string)($_POST['week_start'] ?? financeWeekStart())]];
    }

    if ($action === 'fin_plan_task_status') {
        if (!adminLoggedIn()) {
            throw new RuntimeException('Accès refusé.');
        }
        $assigneeOnly = !adminCan('finance');
        financeUpdateTaskStatus(
            $db,
            (int)($_POST['id'] ?? 0),
            (string)($_POST['statut'] ?? 'a_faire'),
            (string)($_POST['motif_non_fait'] ?? ''),
            $uid,
            $assigneeOnly
        );
        return ['tab' => 'finance_plan', 'qs' => ['msg' => 'saved', 'week' => (string)($_POST['week_start'] ?? financeWeekStart())]];
    }

    if ($action === 'fin_plan_week_close') {
        adminRequireCan('finance');
        $ws = financeWeekStart((string)($_POST['week_start'] ?? financeWeekStart()));
        $db->prepare("UPDATE t_fin_plan_weeks SET statut='cloture' WHERE week_start=?")->execute([$ws]);
        return ['tab' => 'finance_plan', 'qs' => ['msg' => 'saved', 'week' => $ws]];
    }

    if ($action === 'fin_activity_save') {
        adminRequireCan('finance');
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $code = trim((string)($_POST['code'] ?? ''));
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($name === '') {
            throw new RuntimeException('Nom obligatoire.');
        }
        if ($id > 0) {
            $kind = financeNormalizeKind((string)($_POST['kind'] ?? 'revenu'));
            $db->prepare('UPDATE t_fin_activities SET name=?, is_active=?, kind=? WHERE id=? AND is_autre=0')
                ->execute([$name, $active, $kind, $id]);
        } else {
            if ($code === '') {
                $code = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $name));
            }
            $kind = financeNormalizeKind((string)($_POST['kind'] ?? 'revenu'));
            $db->prepare('INSERT INTO t_fin_activities (code, name, is_autre, is_active, sort_order, kind) VALUES (?,?,0,?,50,?)')
                ->execute([$code, $name, $active ?: 1, $kind]);
        }
        return ['tab' => 'finance_caisse', 'qs' => ['msg' => 'saved']];
    }

    if ($action === 'fin_collection_relance') {
        adminRequireCan('crm_subscriptions');
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare('UPDATE t_crm_collections SET derniere_relance_at=NOW() WHERE id=?')->execute([$id]);
        $clientId = (int)($_POST['client_id'] ?? 0);
        return [
            'tab' => $clientId > 0 ? 'crm_client' : 'crm_subscriptions',
            'qs' => $clientId > 0 ? ['id' => $clientId, 'msg' => 'saved'] : ['msg' => 'saved'],
        ];
    }

    return null;
}
