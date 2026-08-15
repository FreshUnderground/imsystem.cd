<?php
/**
 * Payload dashboard de pilotage consultance (KPIs + séries graphiques + API ERP).
 */
require_once __DIR__ . '/tenant_reports.php';
require_once __DIR__ . '/tenant_anomalies.php';
require_once __DIR__ . '/tenant_ops.php';
require_once __DIR__ . '/erp_api.php';

/** @return list<array{id:string,label:string,hint:string}> */
function tenantDashboardReportTypes(): array
{
    return [
        ['id' => 'overview', 'label' => 'Vue d\'ensemble', 'hint' => 'Pilotage global'],
        ['id' => 'facturation', 'label' => 'Ventes', 'hint' => 'CA & tickets'],
        ['id' => 'synthese', 'label' => 'Synthèses', 'hint' => 'Journalier ventes/stocks'],
        ['id' => 'livre_caisse', 'label' => 'Livre caisse', 'hint' => 'Mouvements détaillés'],
        ['id' => 'clotures', 'label' => 'Clôtures', 'hint' => 'Écarts & rapprochements'],
        ['id' => 'stocks', 'label' => 'Stocks', 'hint' => 'Fiches & mouvements'],
        ['id' => 'fifo', 'label' => 'FIFO / Marges', 'hint' => 'COGS & bénéfices'],
        ['id' => 'reconciliations', 'label' => 'Réconciliations', 'hint' => 'Caisse & stocks'],
        ['id' => 'caisse', 'label' => 'Caisse origines', 'hint' => 'Par module'],
        ['id' => 'comptabilite', 'label' => 'Bénéfices', 'hint' => 'Résultat estimé'],
        ['id' => 'anomalies', 'label' => 'Anomalies', 'hint' => 'Fraudes caisse/stocks'],
        ['id' => 'full', 'label' => 'Rapport complet', 'hint' => 'Toutes sections'],
    ];
}

/**
 * Séries graphiques depuis PDO tenant (fallback / enrichissement local).
 * @return array{sales_trend:list,expense_trend:list,top_products:list,caisse_types:list,stock_kpis:array}
 */
function tenantDashboardLocalCharts(PDO $pdo, string $from, string $to): array
{
    $salesTrend = [];
    if (tenantReportTableExists($pdo, 'tfacure')) {
        $salesTrend = tenantReportSafeQuery($pdo,
            "SELECT DATE(COALESCE(dateOps, date_)) AS date,
                    COUNT(DISTINCT codeOps) AS count,
                    COALESCE(SUM(qte * pu - COALESCE(reduction,0)),0) AS revenue
             FROM tfacure
             WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?
             GROUP BY DATE(COALESCE(dateOps, date_))
             ORDER BY date ASC",
            [$from, $to]
        );
    }

    $expenseTrend = [];
    if (tenantReportTableExists($pdo, 'tcaisse')) {
        $expenseTrend = tenantReportSafeQuery($pdo,
            "SELECT DATE(COALESCE(date_operation, dateOps, date_)) AS date,
                    COALESCE(SUM(montant),0) AS amount
             FROM tcaisse
             WHERE UPPER(TYPE_OPERATION)='SORTIE'
               AND DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?
             GROUP BY DATE(COALESCE(date_operation, dateOps, date_))
             ORDER BY date ASC",
            [$from, $to]
        );
    }

    $topProducts = [];
    if (tenantReportTableExists($pdo, 'tfacure')) {
        $topProducts = tenantReportSafeQuery($pdo,
            "SELECT designation AS name, SUM(qte) AS quantity,
                    SUM(qte * pu - COALESCE(reduction,0)) AS revenue
             FROM tfacure
             WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?
             GROUP BY designation ORDER BY revenue DESC LIMIT 8",
            [$from, $to]
        );
    }

    $caisseTypes = [];
    if (tenantReportTableExists($pdo, 'tcaisse')) {
        $caisseTypes = tenantReportSafeQuery($pdo,
            "SELECT UPPER(TYPE_OPERATION) AS type, COUNT(*) AS count, COALESCE(SUM(montant),0) AS total
             FROM tcaisse
             WHERE DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?
             GROUP BY UPPER(TYPE_OPERATION)",
            [$from, $to]
        );
    }

    $stockKpis = [
        'out_of_stock' => 0,
        'low_stock' => 0,
        'slow_moving' => 0,
        'vols' => 0.0,
    ];
    if (tenantReportTableExists($pdo, 'tproduit')) {
        $stockKpis['out_of_stock'] = (int)tenantReportSafeScalar($pdo, 'SELECT COUNT(*) FROM tproduit WHERE COALESCE(stock,0) <= 0', [], 0);
        $stockKpis['low_stock'] = (int)tenantReportSafeScalar($pdo, 'SELECT COUNT(*) FROM tproduit WHERE COALESCE(stock,0) > 0 AND COALESCE(stock,0) <= 5', [], 0);
    }
    if (tenantReportTableExists($pdo, 'tproduit') && tenantReportTableExists($pdo, 'tfacure')) {
        $stockKpis['slow_moving'] = (int)tenantReportSafeScalar($pdo,
            "SELECT COUNT(*) FROM (
                SELECT p.designation FROM tproduit p
                WHERE COALESCE(p.stock,0) > 0
                  AND NOT EXISTS (
                    SELECT 1 FROM tfacure f
                    WHERE TRIM(f.designation)=TRIM(p.designation)
                      AND DATE(COALESCE(f.dateOps,f.date_)) BETWEEN ? AND ?
                  )
             ) x",
            [$from, $to], 0);
    }
    if (tenantReportTableExists($pdo, 'tperdu')) {
        $stockKpis['vols'] = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(qte_),0) FROM tperdu
             WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?
               AND (LOWER(COALESCE(motif,'')) LIKE '%vol%' OR LOWER(COALESCE(type_perte,'')) LIKE '%vol%')",
            [$from, $to], 0);
    }

    return [
        'sales_trend' => array_map(static fn($r) => [
            'date' => (string)($r['date'] ?? ''),
            'count' => (int)($r['count'] ?? 0),
            'revenue' => (float)($r['revenue'] ?? 0),
        ], $salesTrend),
        'expense_trend' => array_map(static fn($r) => [
            'date' => (string)($r['date'] ?? ''),
            'amount' => (float)($r['amount'] ?? 0),
        ], $expenseTrend),
        'top_products' => array_map(static fn($r) => [
            'name' => (string)($r['name'] ?? ''),
            'quantity' => (float)($r['quantity'] ?? 0),
            'revenue' => (float)($r['revenue'] ?? 0),
        ], $topProducts),
        'caisse_types' => array_map(static fn($r) => [
            'type' => (string)($r['type'] ?? ''),
            'count' => (int)($r['count'] ?? 0),
            'total' => (float)($r['total'] ?? 0),
        ], $caisseTypes),
        'stock_kpis' => $stockKpis,
    ];
}

/**
 * Construit le dashboard de pilotage pour un client CRM.
 * Priorité : APIs ERP (comme l'app Flutter) → fallback PDO TENANT_DB_*.
 *
 * @return array<string,mixed>
 */
function tenantDashboardBuildForClient(
    PDO $siteDb,
    int $clientId,
    string $from,
    string $to,
    string $reportType = 'overview',
    ?string $cicursale = null
): array {
    $types = array_column(tenantDashboardReportTypes(), 'id');
    if (!in_array($reportType, $types, true)) {
        $reportType = 'overview';
    }

    $client = crmGetClient($siteDb, $clientId);
    if (!$client) {
        return [
            'ok' => false,
            'error' => 'client',
            'message' => 'Client introuvable',
            'report_types' => tenantDashboardReportTypes(),
        ];
    }

    $dbName = crmClientResolvedDatabaseName($client);
    $licenceKey = trim((string)($client['licence_key'] ?? ''));
    $cicursale = trim((string)($cicursale ?? ''));

    // Si BD connue mais pas de clé : résoudre depuis tlicence (même mapping que l'app)
    if ($licenceKey === '' && $dbName !== '') {
        try {
            $st = $siteDb->prepare(
                "SELECT licence_key FROM tlicence
                 WHERE database_name = ? AND status = 'active'
                 ORDER BY id DESC LIMIT 1"
            );
            $st->execute([$dbName]);
            $lk = $st->fetchColumn();
            if ($lk) {
                $licenceKey = trim((string)$lk);
            }
        } catch (Throwable $e) {
        }
    }

    // 1) Config API (AppConfigService / get_app_config) — même flux que Flutter
    $appCfg = erpApiFetchAppConfig(
        $licenceKey !== '' ? $licenceKey : null,
        $dbName !== '' ? $dbName : null
    );
    $apiBase = $appCfg['api_base'];

    // 2) Dashboard API — overview/caisse d’abord SANS analytical (lenteur ~30s)
    $apiDash = null;
    $apiAdvisor = null;
    $apiError = null;
    $source = 'none';
    $needAnalytical = in_array($reportType, ['facturation', 'full', 'stocks', 'comptabilite', 'anomalies', 'fifo', 'synthese'], true)
        || (isset($_GET['include_analytics']) && $_GET['include_analytics'] === '1');
    if ($licenceKey !== '' && $needAnalytical) {
        $apiRes = erpApiAnalyticalDashboard(
            $licenceKey,
            $from,
            $to,
            $dbName !== '' ? $dbName : null,
            $cicursale === '',
            null,
            $cicursale !== '' ? $cicursale : null
        );
        if ($apiRes['ok'] && is_array($apiRes['data'])) {
            $apiDash = $apiRes['data'];
            $source = 'api';
            $apiBase = (string)($apiRes['base_url'] ?? $apiBase);
        } else {
            $apiError = $apiRes['error'] ?? 'analytical dashboard failed';
        }
        if (in_array($reportType, ['full', 'anomalies'], true) && $apiDash !== null) {
            $advRes = erpApiSmartAdvisor($licenceKey, $from, $to, $dbName !== '' ? $dbName : null, $cicursale === '', $apiBase);
            if ($advRes['ok'] && is_array($advRes['data'])) {
                $apiAdvisor = $advRes['data'];
            }
        }
    }

    // 3) PDO local seulement si API KO ET TENANT_ALLOW_DIRECT_PDO=1
    // (depuis Laragon, MySQL 91.216.x timeout ~20–60s — à éviter)
    $conn = ['pdo' => null, 'error' => null, 'database_name' => $dbName, 'host' => ''];
    try {
        require_once __DIR__ . '/licence_provision.php';
        $conn['host'] = (string)(siteTenantDbConfig()['host'] ?? '');
    } catch (Throwable $e) {
    }
    $pdo = null;
    $pdoError = null;
    $report = [
        'sections' => [],
        'alerts' => [],
        'advice' => [],
        'modules' => [],
        'error' => null,
    ];
    $charts = [
        'sales_trend' => [],
        'expense_trend' => [],
        'top_products' => [],
        'caisse_types' => [],
        'stock_kpis' => ['out_of_stock' => 0, 'low_stock' => 0, 'slow_moving' => 0, 'vols' => 0.0],
    ];

    $allowDirectPdo = in_array(strtolower((string)siteEnv('TENANT_ALLOW_DIRECT_PDO', '0')), ['1', 'true', 'yes'], true);
    if ($apiDash === null) {
        if ($allowDirectPdo) {
            $conn = crmTenantConnectForClient($siteDb, $clientId);
            $pdo = $conn['pdo'];
            $pdoError = $conn['error'];
            if ($pdo) {
                $source = 'local';
                $onlyModules = null;
                if (in_array($reportType, ['facturation', 'stocks', 'caisse', 'comptabilite'], true)) {
                    $onlyModules = [$reportType];
                } elseif ($reportType === 'anomalies' || $reportType === 'overview') {
                    $onlyModules = ['stocks', 'facturation', 'caisse', 'comptabilite', 'clientele'];
                }
                $report = tenantReportBuildForClient($siteDb, $clientId, $from, $to, $onlyModules);
                $charts = tenantDashboardLocalCharts($pdo, $from, $to);
            }
        } else {
            $pdoError = 'PDO distant non tenté (évite timeout depuis Laragon). '
                . 'Données via API ERP uniquement — déployer real_db_apis sur api.imsystem.cd '
                . 'ou laisser le fallback investee-group. TENANT_ALLOW_DIRECT_PDO=1 pour forcer.';
        }
    } else {
        $pdoError = 'PDO non tenté (données API OK — comme ebesoins_manager).';
    }

    // Caisse par origine (vues unifiées) — complété ensuite via caisse_rapport
    $caisseOrigine = ['entrees' => [], 'sorties' => []];
    foreach ($report['sections'] ?? [] as $sec) {
        if (($sec['code'] ?? '') === 'caisse' && !empty($sec['meta']['by_origine'])) {
            $caisseOrigine = $sec['meta']['by_origine'];
            break;
        }
    }
    $charts['caisse_origine'] = $caisseOrigine;

    // Rapport caisse type app (toujours — entrées, sorties, clôtures, cicursales)
    // Priorité get_caisse_rapport ; fallback cloture_caisse + origines si 404
    $caisseRapport = null;
    $caisseError = null;
    if ($licenceKey !== '') {
        $cr = erpApiBuildCaissePack(
            $licenceKey,
            $from,
            $to,
            $dbName !== '' ? $dbName : null,
            $cicursale !== '' ? $cicursale : null
        );
        if ($cr['ok'] && is_array($cr['data'])) {
            $caisseRapport = $cr['data'];
            if ($source === 'none') {
                $source = 'api';
            }
            if (!empty($cr['data']['source']) && $cr['data']['source'] === 'fallback_cloture_origine') {
                // Host live déjà mémorisé par les appels fallback
            }
        } else {
            $caisseError = $cr['error'] ?? 'caisse indisponible';
        }
    }
    if ($caisseRapport === null && $pdo) {
        try {
            require_once __DIR__ . '/tenant_ops.php';
            $opsTmp = [
                'livre_caisse' => tenantOpsLivreCaisse($pdo, $from, $to),
                'clotures' => tenantOpsClotures($pdo, $from, $to),
            ];
            // Filtrer cicursale côté PHP si demandé
            if ($cicursale !== '') {
                $opsTmp['livre_caisse']['lignes'] = array_values(array_filter(
                    $opsTmp['livre_caisse']['lignes'] ?? [],
                    static fn($r) => strcasecmp((string)($r['site'] ?? ''), $cicursale) === 0
                ));
                $opsTmp['clotures']['rows'] = array_values(array_filter(
                    $opsTmp['clotures']['rows'] ?? [],
                    static fn($r) => strcasecmp((string)($r['site'] ?? ''), $cicursale) === 0
                ));
            }
            $byDay = [];
            foreach ($opsTmp['livre_caisse']['lignes'] ?? [] as $r) {
                $j = (string)($r['jour'] ?? '');
                if ($j === '') {
                    continue;
                }
                if (!isset($byDay[$j])) {
                    $byDay[$j] = ['jour' => $j, 'entrees' => [], 'sorties' => [], 'total_entrees' => 0.0, 'total_sorties' => 0.0];
                }
                $item = [
                    'libelle' => (string)($r['libelle'] ?? ''),
                    'origine' => (string)($r['origine'] ?? ''),
                    'montant' => (float)($r['montant'] ?? 0),
                    'site' => (string)($r['site'] ?? ''),
                ];
                if (strtoupper((string)($r['sens'] ?? '')) === 'ENTREE') {
                    $byDay[$j]['entrees'][] = $item;
                    $byDay[$j]['total_entrees'] += (float)$item['montant'];
                } else {
                    $byDay[$j]['sorties'][] = $item;
                    $byDay[$j]['total_sorties'] += (float)$item['montant'];
                }
            }
            $jours = array_values($byDay);
            usort($jours, static fn($a, $b) => strcmp($b['jour'], $a['jour']));
            $tot = $opsTmp['livre_caisse']['totaux'] ?? [];
            $caisseRapport = [
                'cicursales' => [],
                'cicursale' => $cicursale,
                'balance' => [
                    'entrees' => (float)($tot['entrees'] ?? 0),
                    'sorties' => (float)($tot['sorties'] ?? 0),
                    'solde' => (float)($tot['solde'] ?? 0),
                    'nb_lignes' => (int)($tot['nb'] ?? 0),
                ],
                'jours' => array_slice($jours, 0, 14),
                'clotures' => $opsTmp['clotures'],
            ];
        } catch (Throwable $e) {
            error_log('caisse rapport pdo: ' . $e->getMessage());
        }
    }

    // Remplir caisse_types (ENTREE/SORTIE) depuis balance si vide
    if (($charts['caisse_types'] ?? []) === [] && is_array($caisseRapport)) {
        $bal = $caisseRapport['balance'] ?? [];
        $charts['caisse_types'] = [
            ['type' => 'ENTREE', 'count' => 0, 'total' => (float)($bal['entrees'] ?? 0)],
            ['type' => 'SORTIE', 'count' => 0, 'total' => (float)($bal['sorties'] ?? 0)],
        ];
    }
    if (($caisseOrigine['sorties'] ?? []) === [] && is_array($caisseRapport)) {
        // Agrégat origines depuis lignes du jour
        $mapIn = [];
        $mapOut = [];
        foreach ($caisseRapport['jours'] ?? [] as $day) {
            foreach ($day['entrees'] ?? [] as $it) {
                $o = (string)($it['origine'] ?: 'autre');
                $mapIn[$o] = ($mapIn[$o] ?? 0) + (float)$it['montant'];
            }
            foreach ($day['sorties'] ?? [] as $it) {
                $o = (string)($it['origine'] ?: 'autre');
                $mapOut[$o] = ($mapOut[$o] ?? 0) + (float)$it['montant'];
            }
        }
        if ($mapOut !== []) {
            $caisseOrigine['sorties'] = [];
            foreach ($mapOut as $o => $m) {
                $caisseOrigine['sorties'][] = ['origine' => $o, 'nb' => 0, 'montant' => $m];
            }
            usort($caisseOrigine['sorties'], static fn($a, $b) => $b['montant'] <=> $a['montant']);
            $charts['caisse_origine'] = $caisseOrigine;
        }
        if (($caisseOrigine['entrees'] ?? []) === [] && $mapIn !== []) {
            $caisseOrigine['entrees'] = [];
            foreach ($mapIn as $o => $m) {
                $caisseOrigine['entrees'][] = ['origine' => $o, 'nb' => 0, 'montant' => $m];
            }
            $charts['caisse_origine'] = $caisseOrigine;
        }
    }

    // Fusionner tendances API (prioritaires — même source que Boss Dashboard)
    if (is_array($apiDash)) {
        if (!empty($apiDash['sales_trend']) && is_array($apiDash['sales_trend'])) {
            $charts['sales_trend'] = array_map(static fn($r) => [
                'date' => (string)($r['date'] ?? ''),
                'count' => (int)($r['count'] ?? 0),
                'revenue' => (float)($r['revenue'] ?? 0),
            ], $apiDash['sales_trend']);
        }
        if (!empty($apiDash['expense_trend']) && is_array($apiDash['expense_trend'])) {
            $charts['expense_trend'] = array_map(static fn($r) => [
                'date' => (string)($r['date'] ?? ''),
                'amount' => (float)($r['amount'] ?? $r['revenue'] ?? 0),
            ], $apiDash['expense_trend']);
        }
        if (!empty($apiDash['top_products']) && is_array($apiDash['top_products'])) {
            $charts['top_products'] = array_map(static fn($r) => [
                'name' => (string)($r['name'] ?? ''),
                'quantity' => (float)($r['quantity'] ?? 0),
                'revenue' => (float)($r['revenue'] ?? 0),
            ], $apiDash['top_products']);
        }
        if (!empty($apiDash['stock']) && is_array($apiDash['stock'])) {
            $charts['stock_kpis']['out_of_stock'] = (int)($apiDash['stock']['out_of_stock'] ?? $charts['stock_kpis']['out_of_stock']);
            $charts['stock_kpis']['low_stock'] = (int)($apiDash['stock']['low_stock'] ?? $charts['stock_kpis']['low_stock']);
            $charts['stock_kpis']['slow_moving'] = (int)($apiDash['stock']['slow_moving'] ?? $charts['stock_kpis']['slow_moving']);
        }
        // Alertes synthétiques depuis KPI API si pas de sections locales
        if (($report['sections'] ?? []) === []) {
            $report['sections'] = tenantDashboardSectionsFromApi($apiDash, $reportType);
            $report['alerts'] = tenantDashboardAlertsFromApi($apiDash);
        }
        // Injecter section caisse origines si absente
        if (($caisseOrigine['entrees'] ?? []) !== [] || ($caisseOrigine['sorties'] ?? []) !== []) {
            $hasCaisseSec = false;
            foreach ($report['sections'] as $sec) {
                if (($sec['code'] ?? '') === 'caisse') {
                    $hasCaisseSec = true;
                    break;
                }
            }
            if (!$hasCaisseSec && in_array($reportType, ['overview', 'full', 'caisse', 'anomalies'], true)) {
                $report['sections'][] = tenantReportSection(
                    'caisse',
                    'Caisse par origine',
                    [
                        ['label' => 'Origines entrées', 'value' => count($caisseOrigine['entrees'])],
                        ['label' => 'Origines sorties', 'value' => count($caisseOrigine['sorties'])],
                    ],
                    array_merge(
                        array_map(static fn($r) => [
                            'Sens' => 'ENTREE',
                            'Origine' => $r['origine'],
                            'Nb' => (string)$r['nb'],
                            'Montant' => number_format($r['montant'], 2),
                        ], $caisseOrigine['entrees']),
                        array_map(static fn($r) => [
                            'Sens' => 'SORTIE',
                            'Origine' => $r['origine'],
                            'Nb' => (string)$r['nb'],
                            'Montant' => number_format($r['montant'], 2),
                        ], $caisseOrigine['sorties'])
                    ),
                    [],
                    ['Répartition des mouvements selon les modules d\'origine (facturation, livre_caisse, besoins…).'],
                    ['by_origine' => $caisseOrigine]
                );
            }
        }
    }

    // KPIs synthèse
    $ca = 0.0;
    $tickets = 0;
    $expenses = 0.0;
    $profit = 0.0;
    $revenueGrowth = null;
    $profitGrowth = null;

    if (is_array($apiDash)) {
        $sales = $apiDash['sales'] ?? $apiDash['sales_metrics'] ?? [];
        if (is_array($sales)) {
            $ca = (float)($sales['total_revenue'] ?? $sales['revenue'] ?? 0);
            $tickets = (int)($sales['total_sales'] ?? $sales['count'] ?? 0);
        }
        $exp = $apiDash['expenses'] ?? $apiDash['expense_metrics'] ?? $apiDash['finances'] ?? [];
        if (is_array($exp)) {
            $expenses = (float)($exp['total_expenses'] ?? $exp['expenses'] ?? 0);
        }
        if (isset($apiDash['finances']) && is_array($apiDash['finances'])) {
            if ($expenses <= 0) {
                $expenses = (float)($apiDash['finances']['total_expenses'] ?? $apiDash['finances']['expenses'] ?? 0);
            }
            if (isset($apiDash['finances']['profit'])) {
                $profit = (float)$apiDash['finances']['profit'];
            }
        }
        if (isset($apiDash['comparison']) && is_array($apiDash['comparison'])) {
            $revenueGrowth = isset($apiDash['comparison']['revenue_growth']) ? (float)$apiDash['comparison']['revenue_growth'] : null;
            $profitGrowth = isset($apiDash['comparison']['profit_growth']) ? (float)$apiDash['comparison']['profit_growth'] : null;
        }
    }

    if ($ca <= 0 && $charts['sales_trend'] !== []) {
        $ca = array_sum(array_map(static fn($r) => (float)$r['revenue'], $charts['sales_trend']));
        $tickets = array_sum(array_map(static fn($r) => (int)$r['count'], $charts['sales_trend']));
    }
    if ($expenses <= 0 && $charts['expense_trend'] !== []) {
        $expenses = array_sum(array_map(static fn($r) => (float)$r['amount'], $charts['expense_trend']));
    }
    if ($profit == 0.0) {
        $profit = $ca - $expenses;
    }

    $advisorItems = [];
    if (is_array($apiAdvisor)) {
        $recs = $apiAdvisor['recommendations'] ?? $apiAdvisor['items'] ?? $apiAdvisor;
        if (is_array($recs)) {
            foreach ($recs as $rec) {
                if (!is_array($rec)) {
                    continue;
                }
                $advisorItems[] = [
                    'title' => (string)($rec['title'] ?? $rec['message'] ?? 'Conseil'),
                    'message' => (string)($rec['description'] ?? $rec['message'] ?? $rec['title'] ?? ''),
                    'priority' => (string)($rec['priority'] ?? $rec['severity'] ?? 'info'),
                ];
            }
        }
    }
    foreach ($report['advice'] ?? [] as $a) {
        $advisorItems[] = ['title' => 'Conseil suivi', 'message' => (string)$a, 'priority' => 'info'];
    }

    // Pack ops : livre caisse, clôtures, stocks, FIFO, synthèses, réconciliations
    // (pas sur overview pour garder un 1er chargement rapide — onglets dédiés / full)
    $ops = null;
    $opsCodes = ['livre_caisse', 'clotures', 'stock_fiches', 'synthese', 'fifo', 'benefices', 'reconciliations'];
    $needOps = in_array($reportType, array_merge(
        ['full', 'fifo', 'synthese', 'livre_caisse', 'clotures', 'reconciliations', 'stocks', 'comptabilite', 'caisse'],
        $opsCodes
    ), true);
    if ($needOps) {
        if ($pdo) {
            try {
                $ops = tenantOpsBuildAll($pdo, $from, $to);
            } catch (Throwable $e) {
                error_log('dashboard ops pdo: ' . $e->getMessage());
            }
        }
        if ($ops === null && $licenceKey !== '') {
            $opsRes = erpApiConsultanceOps($licenceKey, $from, $to, $dbName !== '' ? $dbName : null);
            if ($opsRes['ok'] && is_array($opsRes['data'])) {
                $ops = $opsRes['data'];
            }
        }
        if (is_array($ops)) {
            $opsSections = tenantOpsToSections($ops);
            $existingCodes = array_map(static fn($s) => $s['code'] ?? '', $report['sections'] ?? []);
            foreach ($opsSections as $os) {
                if (!in_array($os['code'] ?? '', $existingCodes, true)) {
                    $report['sections'][] = $os;
                }
            }
            // Enrichir KPIs avec FIFO si dispo
            $ben = $ops['benefices'] ?? [];
            if (!empty($ben['marge_brute_fifo'])) {
                $profit = (float)$ben['benefice_net_estime'];
            }
            if (!empty($ben['ca']) && $ca <= 0) {
                $ca = (float)$ben['ca'];
            }
            if (!empty($ben['depenses_caisse']) && $expenses <= 0) {
                $expenses = (float)$ben['depenses_caisse'];
            }
            $charts['ops'] = [
                'synthese_jours' => $ops['synthese_jours'] ?? [],
                'fifo_resume' => $ops['fifo']['resume'] ?? [],
                'clotures_resume' => $ops['clotures']['resume'] ?? [],
                'livre_totaux' => $ops['livre_caisse']['totaux'] ?? [],
                'stock_ecarts' => $ops['reconciliations']['stock_ecarts'] ?? [],
            ];
        }
    }

    // Anomalies & fraudes structurées
    $anomalyPack = ['findings' => [], 'summary' => ['total' => 0, 'critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'by_domain' => []], 'alerts' => [], 'advice' => []];
    if (!empty($report['findings']) && is_array($report['findings'])) {
        $anomalyPack['findings'] = $report['findings'];
        foreach ($report['sections'] ?? [] as $sec) {
            if (($sec['code'] ?? '') === 'anomalies' && !empty($sec['meta']['summary'])) {
                $anomalyPack['summary'] = $sec['meta']['summary'];
                break;
            }
        }
        if (($anomalyPack['summary']['total'] ?? 0) === 0) {
            $anomalyPack['summary']['total'] = count($anomalyPack['findings']);
        }
    } elseif ($pdo) {
        try {
            $anomalyPack = tenantAnomaliesDetect($pdo, $from, $to);
            $report['sections'][] = tenantReportBuildAnomalies($pdo, $from, $to);
        } catch (Throwable $e) {
            error_log('dashboard anomalies pdo: ' . $e->getMessage());
        }
    } else {
        // Mode API : endpoint dédié seulement sur onglet anomalies/full (évite timeout overview)
        if ($licenceKey !== '' && in_array($reportType, ['anomalies', 'full'], true)) {
            $anomApi = erpApiAnomalies($licenceKey, $from, $to, $dbName !== '' ? $dbName : null, $apiBase);
            if ($anomApi['ok'] && is_array($anomApi['data'])) {
                $anomalyPack = [
                    'findings' => $anomApi['data']['findings'] ?? [],
                    'summary' => $anomApi['data']['summary'] ?? $anomalyPack['summary'],
                    'alerts' => $anomApi['data']['alerts'] ?? [],
                    'advice' => $anomApi['data']['advice'] ?? [],
                ];
            }
        }
        if (($anomalyPack['findings'] ?? []) === []) {
            $anomalyPack = tenantAnomaliesFromApi($apiDash, $apiAdvisor);
        }
        if (($anomalyPack['findings'] ?? []) !== []) {
            $hasAnomSec = false;
            foreach ($report['sections'] ?? [] as $sec) {
                if (($sec['code'] ?? '') === 'anomalies') {
                    $hasAnomSec = true;
                    break;
                }
            }
            if (!$hasAnomSec) {
                $s = $anomalyPack['summary'];
                $report['sections'][] = tenantReportSection(
                    'anomalies',
                    'Anomalies & fraudes détectées',
                    [
                        ['label' => 'Total', 'value' => $s['total'] ?? count($anomalyPack['findings'])],
                        ['label' => 'Critiques', 'value' => $s['critical'] ?? 0],
                        ['label' => 'Élevées', 'value' => $s['high'] ?? 0],
                    ],
                    array_map(static fn($f) => [
                        'Sévérité' => strtoupper((string)($f['severity'] ?? '')),
                        'Domaine' => (string)($f['domain'] ?? ''),
                        'Titre' => (string)($f['title'] ?? ''),
                        'Détail' => (string)($f['message'] ?? ''),
                    ], $anomalyPack['findings']),
                    $anomalyPack['alerts'] ?? [],
                    $anomalyPack['advice'] ?? [],
                    ['findings' => $anomalyPack['findings'], 'summary' => $s]
                );
            }
        }
    }

    // Alertes affichées : findings structurés en priorité
    $displayAlerts = $report['alerts'] ?? [];
    if (($anomalyPack['findings'] ?? []) !== []) {
        $displayAlerts = array_map(static function ($f) {
            return [
                'severity' => (string)($f['severity'] ?? 'medium'),
                'domain' => (string)($f['domain'] ?? ''),
                'title' => (string)($f['title'] ?? ''),
                'message' => (string)($f['message'] ?? ''),
                'advice' => $f['advice'] ?? null,
                'evidence' => $f['evidence'] ?? [],
            ];
        }, $anomalyPack['findings']);
    } elseif (($anomalyPack['alerts'] ?? []) !== []) {
        $displayAlerts = $anomalyPack['alerts'];
    }

    foreach ($anomalyPack['advice'] ?? [] as $a) {
        $advisorItems[] = ['title' => 'Action anti-fraude', 'message' => (string)$a, 'priority' => 'high'];
    }
    $seen = [];
    $advisorItems = array_values(array_filter($advisorItems, static function ($it) use (&$seen) {
        $k = md5((string)$it['message']);
        if (isset($seen[$k])) {
            return false;
        }
        $seen[$k] = true;
        return trim((string)$it['message']) !== '';
    }));

    $companyName = (string)($appCfg['config']['company']['name'] ?? $client['name'] ?? '');
    $currency = (string)($appCfg['config']['company']['currency'] ?? 'USD');
    $ok = $apiDash !== null || $pdo !== null || is_array($caisseRapport);
    $message = 'ok';
    if (!$ok) {
        $parts = [];
        if ($licenceKey === '') {
            $parts[] = 'Aucune licence liée : lier la licence du client (ex. YTVU-…) pour lire via l’API ERP comme l’app.';
        } elseif ($apiError) {
            $parts[] = 'API ERP : ' . $apiError;
        }
        if ($caisseError) {
            $parts[] = 'Caisse : ' . $caisseError;
        }
        if ($pdoError && $apiDash === null && !is_array($caisseRapport)) {
            $parts[] = 'PDO tenant : ' . $pdoError;
        }
        if ($parts === []) {
            $parts[] = 'Impossible de charger les données client.';
        }
        $message = implode(' ', $parts);
    } elseif ($caisseError) {
        $message = 'Caisse partielle : ' . $caisseError;
    }

    $bal = is_array($caisseRapport) ? ($caisseRapport['balance'] ?? []) : [];
    $entreesCaisse = (float)($bal['entrees'] ?? 0);
    $sortiesCaisse = (float)($bal['sorties'] ?? 0);
    if ($expenses <= 0 && $sortiesCaisse > 0) {
        $expenses = $sortiesCaisse;
    }
    $clotRows = is_array($caisseRapport) ? ($caisseRapport['clotures']['rows'] ?? []) : [];
    $clotResume = is_array($caisseRapport) ? ($caisseRapport['clotures']['resume'] ?? []) : [];
    $cicursalesList = is_array($caisseRapport) ? ($caisseRapport['cicursales'] ?? []) : [];

    $anomCount = (int)($anomalyPack['summary']['total'] ?? count($anomalyPack['findings'] ?? []));
    $criticalCount = (int)($anomalyPack['summary']['critical'] ?? 0) + (int)($anomalyPack['summary']['high'] ?? 0);

    $sectionsOut = $report['sections'] ?? [];
    $opsTypeMap = [
        'livre_caisse' => ['livre_caisse', 'caisse'],
        'clotures' => ['clotures', 'caisse'],
        'synthese' => ['synthese', 'facturation', 'stock_fiches'],
        'fifo' => ['fifo', 'benefices', 'comptabilite'],
        'reconciliations' => ['reconciliations', 'clotures'],
        'stocks' => ['stocks', 'stock_fiches', 'reconciliations'],
        'comptabilite' => ['comptabilite', 'benefices', 'fifo'],
        'caisse' => ['caisse', 'livre_caisse', 'clotures'],
    ];
    if ($reportType === 'anomalies') {
        $sectionsOut = array_values(array_filter(
            $sectionsOut,
            static fn($s) => in_array(($s['code'] ?? ''), ['anomalies', 'caisse', 'stocks', 'clotures', 'reconciliations'], true)
        ));
    } elseif (isset($opsTypeMap[$reportType])) {
        $want = $opsTypeMap[$reportType];
        $sectionsOut = array_values(array_filter(
            $sectionsOut,
            static fn($s) => in_array(($s['code'] ?? ''), $want, true)
        ));
    } elseif (!in_array($reportType, ['full', 'overview'], true)) {
        $sectionsOut = array_values(array_filter(
            $sectionsOut,
            static fn($s) => ($s['code'] ?? '') === $reportType
        ));
    }

    $fifoPct = is_array($ops) ? (float)(($ops['fifo']['resume']['marge_pct'] ?? 0)) : null;
    $clotEcarts = (int)($clotResume['ecarts'] ?? (is_array($ops) ? (int)(($ops['clotures']['resume']['ecarts'] ?? 0)) : 0));
    $stockEcarts = is_array($ops) ? (int)(($ops['reconciliations']['stock_ecarts']['nb'] ?? 0)) : 0;

    return [
        'ok' => $ok,
        'error' => $ok ? null : 'tenant',
        'message' => $message,
        'source' => $source,
        'report_type' => $reportType,
        'report_types' => tenantDashboardReportTypes(),
        'client' => [
            'id' => (int)$client['id'],
            'name' => (string)$client['name'],
            'pipeline_status' => (string)($client['pipeline_status'] ?? ''),
            'database_name' => $dbName,
            'licence_key' => $licenceKey !== '' ? (substr($licenceKey, 0, 4) . '…') : '',
            'has_licence' => $licenceKey !== '',
        ],
        'period' => ['from' => $from, 'to' => $to],
        'cicursale' => $cicursale,
        'cicursales' => $cicursalesList,
        'config' => [
            'api_base' => $apiBase,
            'config_ok' => $appCfg['ok'],
            'company' => $companyName,
            'currency' => $currency,
            'tenant_host' => $conn['host'],
            'pdo_ok' => $pdo !== null,
            'api_ok' => $apiDash !== null,
            'ops_ok' => is_array($ops),
            'caisse_ok' => is_array($caisseRapport),
        ],
        'kpis' => [
            ['id' => 'ca', 'label' => 'Chiffre d\'affaires', 'value' => $ca, 'format' => 'money', 'delta' => $revenueGrowth],
            ['id' => 'entrees', 'label' => 'Entrées caisse', 'value' => $entreesCaisse, 'format' => 'money', 'delta' => null],
            ['id' => 'sorties', 'label' => 'Sorties caisse', 'value' => $sortiesCaisse, 'format' => 'money', 'delta' => null],
            ['id' => 'solde_caisse', 'label' => 'Solde caisse', 'value' => $entreesCaisse - $sortiesCaisse, 'format' => 'money', 'delta' => null],
            ['id' => 'clotures', 'label' => 'Clôtures', 'value' => (int)($clotResume['nb'] ?? count($clotRows)), 'format' => 'int', 'delta' => null],
            ['id' => 'clotures_ecarts', 'label' => 'Écarts clôture', 'value' => $clotEcarts, 'format' => 'int', 'delta' => null],
            ['id' => 'profit', 'label' => 'Bénéfice estimé', 'value' => $profit, 'format' => 'money', 'delta' => $profitGrowth],
            ['id' => 'alerts', 'label' => 'Anomalies', 'value' => $anomCount, 'format' => 'int', 'delta' => null],
        ],
        'charts' => $charts,
        'caisse' => $caisseRapport,
        'ops' => $ops,
        'alerts' => $displayAlerts,
        'findings' => $anomalyPack['findings'] ?? [],
        'anomaly_summary' => $anomalyPack['summary'] ?? null,
        'advice' => array_slice($advisorItems, 0, 12),
        'sections' => $sectionsOut,
        'modules' => $report['modules'] ?? [],
        'generated_at' => date('c'),
    ];
}

/** @return array{entrees:list<array>,sorties:list<array>} */
function tenantDashboardTryCaisseByOrigine(string $dbName, string $from, string $to): array
{
    $empty = ['entrees' => [], 'sorties' => []];
    try {
        require_once __DIR__ . '/licence_provision.php';
        require_once __DIR__ . '/tenant_reports.php';
        @ini_set('default_socket_timeout', '4');
        $pdo = siteTenantDatabasePdoExisting($dbName);
        return tenantReportCaisseByOrigine($pdo, $from, $to);
    } catch (Throwable $e) {
        error_log('tenantDashboardTryCaisseByOrigine: ' . $e->getMessage());
        return $empty;
    }
}

/** @return list<string> */
function tenantDashboardAlertsFromApi(array $apiDash): array
{
    $alerts = [];
    $stock = $apiDash['stock'] ?? [];
    if (is_array($stock)) {
        $out = (int)($stock['out_of_stock'] ?? 0);
        $low = (int)($stock['low_stock'] ?? 0);
        $slow = (int)($stock['slow_moving'] ?? 0);
        if ($out > 0) {
            $alerts[] = $out . ' produit(s) en rupture de stock.';
        }
        if ($low > 0) {
            $alerts[] = $low . ' produit(s) en stock bas.';
        }
        if ($slow > 0) {
            $alerts[] = $slow . ' produit(s) dormants (sans vente sur la période).';
        }
    }
    $cmp = $apiDash['comparison'] ?? [];
    if (is_array($cmp) && isset($cmp['revenue_growth']) && (float)$cmp['revenue_growth'] <= -20) {
        $alerts[] = 'Chute CA de ' . round((float)$cmp['revenue_growth'], 1) . '% vs période précédente.';
    }
    return $alerts;
}

/** @return list<array> */
function tenantDashboardSectionsFromApi(array $apiDash, string $reportType): array
{
    require_once __DIR__ . '/tenant_reports.php';
    $sales = is_array($apiDash['sales'] ?? null) ? $apiDash['sales'] : [];
    $stock = is_array($apiDash['stock'] ?? null) ? $apiDash['stock'] : [];
    $fin = is_array($apiDash['finances'] ?? null) ? $apiDash['finances'] : [];
    $sections = [
        tenantReportSection('facturation', 'Ventes / Facturation', [
            ['label' => 'CA', 'value' => number_format((float)($sales['total_revenue'] ?? 0), 2)],
            ['label' => 'Tickets', 'value' => (int)($sales['total_sales'] ?? 0)],
            ['label' => 'Panier moyen', 'value' => number_format((float)($sales['average_sale'] ?? 0), 2)],
        ]),
        tenantReportSection('stocks', 'Stocks', [
            ['label' => 'Ruptures', 'value' => (int)($stock['out_of_stock'] ?? 0)],
            ['label' => 'Stock bas', 'value' => (int)($stock['low_stock'] ?? 0)],
            ['label' => 'Dormants', 'value' => (int)($stock['slow_moving'] ?? 0)],
        ]),
        tenantReportSection('comptabilite', 'Finances', [
            ['label' => 'Dépenses', 'value' => number_format((float)($fin['total_expenses'] ?? $fin['expenses'] ?? 0), 2)],
            ['label' => 'Bénéfice', 'value' => number_format((float)($fin['profit'] ?? 0), 2)],
        ]),
    ];
    if (in_array($reportType, ['facturation', 'stocks', 'caisse', 'comptabilite'], true)) {
        $map = ['facturation' => 'facturation', 'stocks' => 'stocks', 'comptabilite' => 'comptabilite', 'caisse' => 'comptabilite'];
        $want = $map[$reportType] ?? $reportType;
        return array_values(array_filter($sections, static fn($s) => ($s['code'] ?? '') === $want));
    }
    return $sections;
}
