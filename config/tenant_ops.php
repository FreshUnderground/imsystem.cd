<?php
/**
 * Données opérationnelles consultance : livre caisse, stocks, synthèses,
 * FIFO/marges, réconciliations, clôtures.
 */
require_once __DIR__ . '/tenant_reports.php';

/**
 * @return array{
 *   livre_caisse:array,clotures:array,stock_mouvements:array,
 *   synthese_jours:list,fifo:array,reconciliations:array,benefices:array
 * }
 */
function tenantOpsBuildAll(PDO $pdo, string $from, string $to): array
{
    return [
        'livre_caisse' => tenantOpsLivreCaisse($pdo, $from, $to),
        'clotures' => tenantOpsClotures($pdo, $from, $to),
        'stock_mouvements' => tenantOpsStockMouvements($pdo, $from, $to),
        'synthese_jours' => tenantOpsSyntheseJournaliere($pdo, $from, $to),
        'fifo' => tenantOpsFifoMarges($pdo, $from, $to),
        'reconciliations' => tenantOpsReconciliations($pdo, $from, $to),
        'benefices' => tenantOpsBenefices($pdo, $from, $to),
    ];
}

/** @return array{lignes:list,totaux:array,par_jour:list} */
function tenantOpsLivreCaisse(PDO $pdo, string $from, string $to): array
{
    $lignes = [];
    $entrees = 0.0;
    $sorties = 0.0;

    if (tenantReportTableExists($pdo, 'v_entrees_caisse')) {
        $rows = tenantReportSafeQuery($pdo,
            "SELECT 'ENTREE' AS sens,
                    COALESCE(NULLIF(TRIM(origine),''),'autre') AS origine,
                    COALESCE(Montant,0) AS montant,
                    COALESCE(Libelle, Motif, Description, '') AS libelle,
                    COALESCE(cicursale, Bureau, '') AS site,
                    DATE(COALESCE(Date_ordre, Date_action)) AS jour,
                    COALESCE(Date_ordre, Date_action) AS horodatage
             FROM v_entrees_caisse
             WHERE DATE(COALESCE(Date_ordre, Date_action)) BETWEEN ? AND ?
               AND (
                 LOWER(COALESCE(origine,'')) LIKE '%livre%'
                 OR LOWER(COALESCE(origine,'')) LIKE '%caisse%'
                 OR LOWER(COALESCE(origine,'')) IN ('livre_caisse','besoins','ordres_approv','ordres_paiement','autre','')
               )
             ORDER BY COALESCE(Date_ordre, Date_action) DESC
             LIMIT 200",
            [$from, $to]
        );
        foreach ($rows as $r) {
            $m = (float)$r['montant'];
            $entrees += $m;
            $lignes[] = $r;
        }
    }
    if (tenantReportTableExists($pdo, 'v_sorties_caisse')) {
        $rows = tenantReportSafeQuery($pdo,
            "SELECT 'SORTIE' AS sens,
                    COALESCE(NULLIF(TRIM(origine),''),'autre') AS origine,
                    COALESCE(Montant,0) AS montant,
                    COALESCE(Libelle, Motif, Description, '') AS libelle,
                    COALESCE(cicursale, Bureau, '') AS site,
                    DATE(COALESCE(Date_ordre, Date_action)) AS jour,
                    COALESCE(Date_ordre, Date_action) AS horodatage
             FROM v_sorties_caisse
             WHERE DATE(COALESCE(Date_ordre, Date_action)) BETWEEN ? AND ?
             ORDER BY COALESCE(Date_ordre, Date_action) DESC
             LIMIT 200",
            [$from, $to]
        );
        foreach ($rows as $r) {
            $m = (float)$r['montant'];
            $sorties += $m;
            $lignes[] = $r;
        }
    }

    // Fallback tcaisse
    if ($lignes === [] && tenantReportTableExists($pdo, 'tcaisse')) {
        $rows = tenantReportSafeQuery($pdo,
            "SELECT UPPER(TYPE_OPERATION) AS sens,
                    COALESCE(NULLIF(TRIM(origine),''),'tcaisse') AS origine,
                    COALESCE(montant,0) AS montant,
                    COALESCE(libelle, motif, description, '') AS libelle,
                    COALESCE(cicursale,'') AS site,
                    DATE(COALESCE(date_operation, dateOps, date_)) AS jour,
                    COALESCE(date_operation, dateOps, date_) AS horodatage
             FROM tcaisse
             WHERE DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?
             ORDER BY COALESCE(date_operation, dateOps, date_) DESC
             LIMIT 300",
            [$from, $to]
        );
        foreach ($rows as $r) {
            $m = (float)$r['montant'];
            if (strtoupper((string)$r['sens']) === 'ENTREE') {
                $entrees += $m;
            } else {
                $sorties += $m;
            }
            $lignes[] = $r;
        }
    }

    usort($lignes, static fn($a, $b) => strcmp((string)($b['horodatage'] ?? ''), (string)($a['horodatage'] ?? '')));

    $parJour = [];
    $map = [];
    foreach ($lignes as $r) {
        $j = (string)($r['jour'] ?? '');
        if ($j === '') {
            continue;
        }
        if (!isset($map[$j])) {
            $map[$j] = ['jour' => $j, 'entrees' => 0.0, 'sorties' => 0.0, 'nb' => 0];
        }
        $map[$j]['nb']++;
        if (strtoupper((string)$r['sens']) === 'ENTREE') {
            $map[$j]['entrees'] += (float)$r['montant'];
        } else {
            $map[$j]['sorties'] += (float)$r['montant'];
        }
    }
    $parJour = array_values($map);
    usort($parJour, static fn($a, $b) => strcmp($b['jour'], $a['jour']));

    return [
        'lignes' => array_slice($lignes, 0, 150),
        'totaux' => [
            'entrees' => $entrees,
            'sorties' => $sorties,
            'solde' => $entrees - $sorties,
            'nb' => count($lignes),
        ],
        'par_jour' => array_slice($parJour, 0, 31),
    ];
}

/** @return array{rows:list,resume:array} */
function tenantOpsClotures(PDO $pdo, string $from, string $to): array
{
    if (!tenantReportTableExists($pdo, 'tcloture')) {
        return ['rows' => [], 'resume' => ['nb' => 0, 'ecarts' => 0, 'deficit' => 0, 'excedent' => 0]];
    }
    $rows = tenantReportSafeQuery($pdo,
        "SELECT dateOps, cicursale, devise,
                COALESCE(montantDu,0) AS montantDu,
                COALESCE(montantRemis,0) AS montantRemis,
                COALESCE(totEntrees,0) AS totEntrees,
                COALESCE(totsorties,0) AS totsorties,
                (COALESCE(montantRemis,0) - COALESCE(montantDu,0)) AS ecart
         FROM tcloture
         WHERE dateOps BETWEEN ? AND ?
         ORDER BY dateOps DESC, cicursale ASC
         LIMIT 100",
        [$from, $to]
    );
    $ecarts = 0;
    $def = 0;
    $exc = 0;
    $out = [];
    foreach ($rows as $r) {
        $ecart = (float)$r['ecart'];
        $type = $ecart < -0.01 ? 'deficit' : ($ecart > 0.01 ? 'excedent' : 'equilibre');
        // Métier app: ecart = du - remis ; on expose les deux
        $ecartMetier = (float)$r['montantDu'] - (float)$r['montantRemis'];
        if (abs($ecartMetier) > 5 || ((float)$r['montantDu'] > 0 && abs($ecartMetier) / max(1, abs((float)$r['montantDu'])) > 0.02)) {
            $ecarts++;
        }
        if ($ecartMetier > 0.01) {
            $def++;
        } elseif ($ecartMetier < -0.01) {
            $exc++;
        }
        $out[] = [
            'date' => $r['dateOps'],
            'site' => $r['cicursale'],
            'devise' => $r['devise'],
            'du' => (float)$r['montantDu'],
            'remis' => (float)$r['montantRemis'],
            'entrees' => (float)$r['totEntrees'],
            'sorties' => (float)$r['totsorties'],
            'ecart' => $ecartMetier,
            'type' => $ecartMetier > 0.01 ? 'deficit' : ($ecartMetier < -0.01 ? 'excedent' : 'equilibre'),
        ];
    }
    return [
        'rows' => $out,
        'resume' => ['nb' => count($out), 'ecarts' => $ecarts, 'deficit' => $def, 'excedent' => $exc],
    ];
}

/** @return array{par_type:list,top:list,resume:array} */
function tenantOpsStockMouvements(PDO $pdo, string $from, string $to): array
{
    $parType = [];
    $top = [];
    $nb = 0;
    $qte = 0.0;
    if (tenantReportTableExists($pdo, 't_mouvements_stock')) {
        $parType = tenantReportSafeQuery($pdo,
            "SELECT UPPER(COALESCE(type_mouvement,'')) AS type_mouvement,
                    COUNT(*) AS nb,
                    COALESCE(SUM(qte),0) AS qte,
                    COALESCE(SUM(montant_total),0) AS montant
             FROM t_mouvements_stock
             WHERE DATE(date_mouvement) BETWEEN ? AND ?
             GROUP BY UPPER(COALESCE(type_mouvement,''))
             ORDER BY nb DESC
             LIMIT 20",
            [$from, $to]
        );
        $top = tenantReportSafeQuery($pdo,
            "SELECT COALESCE(designation, produit, '') AS produit,
                    UPPER(COALESCE(type_mouvement,'')) AS type_mouvement,
                    COALESCE(SUM(qte),0) AS qte,
                    COALESCE(cicursale,'') AS site
             FROM t_mouvements_stock
             WHERE DATE(date_mouvement) BETWEEN ? AND ?
             GROUP BY COALESCE(designation, produit, ''), UPPER(COALESCE(type_mouvement,'')), COALESCE(cicursale,'')
             ORDER BY ABS(SUM(qte)) DESC
             LIMIT 25",
            [$from, $to]
        );
        foreach ($parType as $r) {
            $nb += (int)$r['nb'];
            $qte += abs((float)$r['qte']);
        }
    }
    // Fiche stock courante (aperçu)
    $fiches = [];
    if (tenantReportTableExists($pdo, 'tproduit')) {
        $fiches = tenantReportSafeQuery($pdo,
            "SELECT designation, COALESCE(stock,0) AS stock, COALESCE(prixUnDet,0) AS pu,
                    COALESCE(cicursale,'') AS site
             FROM tproduit
             WHERE COALESCE(stock,0) <> 0
             ORDER BY ABS(COALESCE(stock,0)) DESC
             LIMIT 40"
        );
    }
    return [
        'par_type' => array_map(static fn($r) => [
            'type' => (string)$r['type_mouvement'],
            'nb' => (int)$r['nb'],
            'qte' => (float)$r['qte'],
            'montant' => (float)($r['montant'] ?? 0),
        ], $parType),
        'top' => $top,
        'fiches' => $fiches,
        'resume' => ['mouvements' => $nb, 'qte_abs' => $qte, 'fiches' => count($fiches)],
    ];
}

/** @return list<array> */
function tenantOpsSyntheseJournaliere(PDO $pdo, string $from, string $to): array
{
    $days = [];
    $ensure = static function (string $d) use (&$days): void {
        if (!isset($days[$d])) {
            $days[$d] = [
                'jour' => $d,
                'ca' => 0.0,
                'tickets' => 0,
                'entrees_caisse' => 0.0,
                'sorties_caisse' => 0.0,
                'stock_entrees' => 0.0,
                'stock_sorties' => 0.0,
                'clotures' => 0,
            ];
        }
    };

    if (tenantReportTableExists($pdo, 'tfacure')) {
        foreach (tenantReportSafeQuery($pdo,
            "SELECT DATE(COALESCE(dateOps, date_)) AS jour,
                    COALESCE(SUM(qte * pu - COALESCE(reduction,0)),0) AS ca,
                    COUNT(DISTINCT codeOps) AS tickets
             FROM tfacure
             WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?
             GROUP BY DATE(COALESCE(dateOps, date_))",
            [$from, $to]
        ) as $r) {
            $j = (string)$r['jour'];
            $ensure($j);
            $days[$j]['ca'] = (float)$r['ca'];
            $days[$j]['tickets'] = (int)$r['tickets'];
        }
    }
    if (tenantReportTableExists($pdo, 'tcaisse')) {
        foreach (tenantReportSafeQuery($pdo,
            "SELECT DATE(COALESCE(date_operation, dateOps, date_)) AS jour,
                    UPPER(TYPE_OPERATION) AS sens,
                    COALESCE(SUM(montant),0) AS montant
             FROM tcaisse
             WHERE DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?
             GROUP BY DATE(COALESCE(date_operation, dateOps, date_)), UPPER(TYPE_OPERATION)",
            [$from, $to]
        ) as $r) {
            $j = (string)$r['jour'];
            $ensure($j);
            if ($r['sens'] === 'ENTREE') {
                $days[$j]['entrees_caisse'] = (float)$r['montant'];
            } else {
                $days[$j]['sorties_caisse'] = (float)$r['montant'];
            }
        }
    }
    if (tenantReportTableExists($pdo, 't_mouvements_stock')) {
        foreach (tenantReportSafeQuery($pdo,
            "SELECT DATE(date_mouvement) AS jour,
                    CASE WHEN UPPER(type_mouvement) LIKE '%ENTREE%' OR UPPER(type_mouvement) LIKE '%RETOUR%' OR UPPER(type_mouvement) LIKE '%PLUS%'
                         THEN 'IN' ELSE 'OUT' END AS sens,
                    COALESCE(SUM(ABS(qte)),0) AS qte
             FROM t_mouvements_stock
             WHERE DATE(date_mouvement) BETWEEN ? AND ?
             GROUP BY DATE(date_mouvement), sens",
            [$from, $to]
        ) as $r) {
            $j = (string)$r['jour'];
            $ensure($j);
            if ($r['sens'] === 'IN') {
                $days[$j]['stock_entrees'] = (float)$r['qte'];
            } else {
                $days[$j]['stock_sorties'] = (float)$r['qte'];
            }
        }
    }
    if (tenantReportTableExists($pdo, 'tcloture')) {
        foreach (tenantReportSafeQuery($pdo,
            "SELECT dateOps AS jour, COUNT(*) AS nb FROM tcloture
             WHERE dateOps BETWEEN ? AND ? GROUP BY dateOps",
            [$from, $to]
        ) as $r) {
            $j = (string)$r['jour'];
            $ensure($j);
            $days[$j]['clotures'] = (int)$r['nb'];
        }
    }

    $list = array_values($days);
    usort($list, static fn($a, $b) => strcmp($b['jour'], $a['jour']));
    return array_slice($list, 0, 45);
}

/**
 * Marges FIFO simplifiées (lots tentree → ventes tfacure).
 * @return array{resume:array,par_produit:list,par_jour:list}
 */
function tenantOpsFifoMarges(PDO $pdo, string $from, string $to): array
{
    $empty = [
        'resume' => ['ca' => 0.0, 'cogs' => 0.0, 'marge' => 0.0, 'marge_pct' => 0.0, 'produits' => 0],
        'par_produit' => [],
        'par_jour' => [],
    ];
    if (!tenantReportTableExists($pdo, 'tfacure')) {
        return $empty;
    }

    $sales = tenantReportSafeQuery($pdo,
        "SELECT DATE(COALESCE(dateOps, date_)) AS jour,
                TRIM(designation) AS designation,
                COALESCE(SUM(qte),0) AS qte,
                COALESCE(SUM(qte * pu - COALESCE(reduction,0)),0) AS ca
         FROM tfacure
         WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?
           AND LOWER(COALESCE(paiement,'')) NOT IN ('don','dons')
         GROUP BY DATE(COALESCE(dateOps, date_)), TRIM(designation)
         ORDER BY jour ASC, designation ASC",
        [$from, $to]
    );
    if ($sales === []) {
        return $empty;
    }

    // Lots d'achat (FIFO) : tentree ou t_mouvements_stock ENTREE
    $lotsByProd = [];
    if (tenantReportTableExists($pdo, 'tentree')) {
        $lots = tenantReportSafeQuery($pdo,
            "SELECT TRIM(designation) AS designation,
                    COALESCE(qte,0) AS qte,
                    COALESCE(pu, prix_unitaire, 0) AS pu,
                    DATE(COALESCE(dateOps, date_entree, date_)) AS jour
             FROM tentree
             WHERE DATE(COALESCE(dateOps, date_entree, date_)) <= ?
               AND COALESCE(qte,0) > 0
             ORDER BY DATE(COALESCE(dateOps, date_entree, date_)) ASC, id ASC
             LIMIT 8000",
            [$to]
        );
        foreach ($lots as $L) {
            $k = mb_strtolower(trim((string)$L['designation']));
            if ($k === '') {
                continue;
            }
            $lotsByProd[$k][] = [
                'rest' => (float)$L['qte'],
                'pu' => (float)$L['pu'],
                'jour' => (string)$L['jour'],
            ];
        }
    } elseif (tenantReportTableExists($pdo, 't_mouvements_stock')) {
        $lots = tenantReportSafeQuery($pdo,
            "SELECT TRIM(COALESCE(designation, produit, '')) AS designation,
                    COALESCE(qte,0) AS qte,
                    COALESCE(pu, prix_unitaire, 0) AS pu,
                    DATE(date_mouvement) AS jour
             FROM t_mouvements_stock
             WHERE DATE(date_mouvement) <= ?
               AND UPPER(type_mouvement) LIKE '%ENTREE%'
               AND COALESCE(qte,0) > 0
             ORDER BY date_mouvement ASC
             LIMIT 8000",
            [$to]
        );
        foreach ($lots as $L) {
            $k = mb_strtolower(trim((string)$L['designation']));
            if ($k === '') {
                continue;
            }
            $lotsByProd[$k][] = [
                'rest' => (float)$L['qte'],
                'pu' => (float)$L['pu'],
                'jour' => (string)$L['jour'],
            ];
        }
    }

    $byProd = [];
    $byDay = [];
    $totCa = 0.0;
    $totCogs = 0.0;

    foreach ($sales as $s) {
        $des = trim((string)$s['designation']);
        $key = mb_strtolower($des);
        $qteNeed = (float)$s['qte'];
        $ca = (float)$s['ca'];
        $jour = (string)$s['jour'];
        $cogs = 0.0;
        $qteLeft = $qteNeed;

        if (!isset($lotsByProd[$key])) {
            $lotsByProd[$key] = [];
        }
        foreach ($lotsByProd[$key] as &$lot) {
            if ($qteLeft <= 0) {
                break;
            }
            if ($lot['rest'] <= 0) {
                continue;
            }
            $take = min($lot['rest'], $qteLeft);
            $cogs += $take * (float)$lot['pu'];
            $lot['rest'] -= $take;
            $qteLeft -= $take;
        }
        unset($lot);

        // Si lots insuffisants : coût 0 restant (signalé via marge haute)
        $totCa += $ca;
        $totCogs += $cogs;
        $marge = $ca - $cogs;

        if (!isset($byProd[$key])) {
            $byProd[$key] = [
                'produit' => $des,
                'qte' => 0.0,
                'ca' => 0.0,
                'cogs' => 0.0,
                'marge' => 0.0,
            ];
        }
        $byProd[$key]['qte'] += $qteNeed;
        $byProd[$key]['ca'] += $ca;
        $byProd[$key]['cogs'] += $cogs;
        $byProd[$key]['marge'] += $marge;

        if (!isset($byDay[$jour])) {
            $byDay[$jour] = ['jour' => $jour, 'ca' => 0.0, 'cogs' => 0.0, 'marge' => 0.0];
        }
        $byDay[$jour]['ca'] += $ca;
        $byDay[$jour]['cogs'] += $cogs;
        $byDay[$jour]['marge'] += $marge;
    }

    $parProd = array_values($byProd);
    usort($parProd, static fn($a, $b) => $b['marge'] <=> $a['marge']);
    $parJour = array_values($byDay);
    usort($parJour, static fn($a, $b) => strcmp($b['jour'], $a['jour']));

    return [
        'resume' => [
            'ca' => $totCa,
            'cogs' => $totCogs,
            'marge' => $totCa - $totCogs,
            'marge_pct' => $totCa > 0 ? round(100 * ($totCa - $totCogs) / $totCa, 1) : 0.0,
            'produits' => count($parProd),
            'methode' => 'FIFO',
        ],
        'par_produit' => array_slice($parProd, 0, 40),
        'par_jour' => array_slice($parJour, 0, 31),
    ];
}

/** @return array{caisse:list,stock:list,stock_ecarts:array} */
function tenantOpsReconciliations(PDO $pdo, string $from, string $to): array
{
    $caisse = [];
    $stock = [];
    if (tenantReportTableExists($pdo, 't_reconciliations_caisse')) {
        $caisse = tenantReportSafeQuery($pdo,
            "SELECT * FROM t_reconciliations_caisse
             WHERE DATE(COALESCE(date_reconciliation, created_at, dateOps)) BETWEEN ? AND ?
             ORDER BY COALESCE(date_reconciliation, created_at, dateOps) DESC
             LIMIT 50",
            [$from, $to]
        );
    }
    if (tenantReportTableExists($pdo, 't_reconciliations_stock')) {
        $stock = tenantReportSafeQuery($pdo,
            "SELECT * FROM t_reconciliations_stock
             WHERE DATE(COALESCE(date_reconciliation, created_at, dateOps)) BETWEEN ? AND ?
             ORDER BY COALESCE(date_reconciliation, created_at, dateOps) DESC
             LIMIT 50",
            [$from, $to]
        );
    }

    // Écarts stock théorique vs fiche (agrégé global, top écarts)
    $ecarts = ['nb' => 0, 'manquants' => 0, 'excedents' => 0, 'rows' => []];
    if (tenantReportTableExists($pdo, 'tproduit') && tenantReportTableExists($pdo, 't_mouvements_stock')) {
        $rows = tenantReportSafeQuery($pdo,
            "SELECT p.designation, p.cicursale,
                    COALESCE(p.stock,0) AS stock_actuel,
                    COALESCE(m.calc,0) AS stock_calcule,
                    (COALESCE(m.calc,0) - COALESCE(p.stock,0)) AS ecart
             FROM tproduit p
             LEFT JOIN (
               SELECT TRIM(COALESCE(designation, produit, '')) AS designation,
                      COALESCE(cicursale,'') AS cicursale,
                      SUM(CASE
                        WHEN UPPER(type_mouvement) LIKE '%ENTREE%' OR UPPER(type_mouvement) LIKE '%RETOUR%' OR UPPER(type_mouvement) LIKE '%PLUS%' OR UPPER(type_mouvement) LIKE '%ANNULATION%'
                          THEN COALESCE(qte,0)
                        WHEN UPPER(type_mouvement) LIKE '%SORTIE%' OR UPPER(type_mouvement) LIKE '%PERTE%' OR UPPER(type_mouvement) LIKE '%VENTE%'
                          THEN -COALESCE(qte,0)
                        ELSE 0 END) AS calc
               FROM t_mouvements_stock
               WHERE DATE(date_mouvement) <= ?
               GROUP BY TRIM(COALESCE(designation, produit, '')), COALESCE(cicursale,'')
             ) m ON TRIM(p.designation) = m.designation AND COALESCE(p.cicursale,'') = m.cicursale
             WHERE ABS(COALESCE(m.calc,0) - COALESCE(p.stock,0)) > 0.01
             ORDER BY ABS(COALESCE(m.calc,0) - COALESCE(p.stock,0)) DESC
             LIMIT 40",
            [$to]
        );
        foreach ($rows as $r) {
            $e = (float)$r['ecart'];
            $ecarts['nb']++;
            if ($e < 0) {
                $ecarts['manquants']++;
            } else {
                $ecarts['excedents']++;
            }
        }
        $ecarts['rows'] = $rows;
    }

    return [
        'caisse' => $caisse,
        'stock' => $stock,
        'stock_ecarts' => $ecarts,
    ];
}

/** @return array */
function tenantOpsBenefices(PDO $pdo, string $from, string $to): array
{
    $fifo = tenantOpsFifoMarges($pdo, $from, $to);
    $ca = (float)($fifo['resume']['ca'] ?? 0);
    $cogs = (float)($fifo['resume']['cogs'] ?? 0);
    $margeFifo = (float)($fifo['resume']['marge'] ?? 0);
    $depenses = 0.0;
    if (tenantReportTableExists($pdo, 'tcaisse')) {
        $depenses = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(montant),0) FROM tcaisse
             WHERE UPPER(TYPE_OPERATION)='SORTIE'
               AND DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?",
            [$from, $to], 0);
    }
    $beneficeNet = $margeFifo - $depenses;
    return [
        'ca' => $ca,
        'cogs_fifo' => $cogs,
        'marge_brute_fifo' => $margeFifo,
        'marge_pct' => (float)($fifo['resume']['marge_pct'] ?? 0),
        'depenses_caisse' => $depenses,
        'benefice_net_estime' => $beneficeNet,
        'methode' => 'FIFO (tentree/mouvements → ventes)',
    ];
}

/**
 * Transforme le pack ops en sections rapport.
 * @return list<array>
 */
function tenantOpsToSections(array $ops): array
{
    $sections = [];

    $lc = $ops['livre_caisse'] ?? [];
    $tot = $lc['totaux'] ?? [];
    $sections[] = tenantReportSection(
        'livre_caisse',
        'Livre de caisse',
        [
            ['label' => 'Entrées', 'value' => number_format((float)($tot['entrees'] ?? 0), 2)],
            ['label' => 'Sorties', 'value' => number_format((float)($tot['sorties'] ?? 0), 2)],
            ['label' => 'Solde', 'value' => number_format((float)($tot['solde'] ?? 0), 2)],
            ['label' => 'Lignes', 'value' => (int)($tot['nb'] ?? 0)],
        ],
        array_map(static fn($r) => [
            'Jour' => $r['jour'] ?? '',
            'Sens' => $r['sens'] ?? '',
            'Origine' => $r['origine'] ?? '',
            'Libellé' => mb_substr((string)($r['libelle'] ?? ''), 0, 60),
            'Montant' => number_format((float)($r['montant'] ?? 0), 2),
            'Site' => $r['site'] ?? '',
        ], array_slice($lc['lignes'] ?? [], 0, 40)),
        [],
        ['Journal des mouvements caisse (vues unifiées / tcaisse).'],
        ['par_jour' => $lc['par_jour'] ?? [], 'totaux' => $tot]
    );

    $cl = $ops['clotures'] ?? [];
    $sections[] = tenantReportSection(
        'clotures',
        'Clôtures de caisse',
        [
            ['label' => 'Clôtures', 'value' => (int)($cl['resume']['nb'] ?? 0)],
            ['label' => 'Écarts', 'value' => (int)($cl['resume']['ecarts'] ?? 0)],
            ['label' => 'Déficits', 'value' => (int)($cl['resume']['deficit'] ?? 0)],
            ['label' => 'Excédents', 'value' => (int)($cl['resume']['excedent'] ?? 0)],
        ],
        array_map(static fn($r) => [
            'Date' => $r['date'] ?? '',
            'Site' => $r['site'] ?? '',
            'Devise' => $r['devise'] ?? '',
            'Du' => number_format((float)($r['du'] ?? 0), 2),
            'Remis' => number_format((float)($r['remis'] ?? 0), 2),
            'Écart' => number_format((float)($r['ecart'] ?? 0), 2),
            'Type' => $r['type'] ?? '',
        ], $cl['rows'] ?? []),
        ((int)($cl['resume']['ecarts'] ?? 0) > 0)
            ? [$cl['resume']['ecarts'] . ' clôture(s) avec écart significatif.']
            : [],
        ['Rapprocher chaque écart avec le caissier concerné.'],
        ['resume' => $cl['resume'] ?? []]
    );

    $sm = $ops['stock_mouvements'] ?? [];
    $sections[] = tenantReportSection(
        'stock_fiches',
        'Fiches & mouvements de stock',
        [
            ['label' => 'Mouvements', 'value' => (int)($sm['resume']['mouvements'] ?? 0)],
            ['label' => 'Fiches (aperçu)', 'value' => (int)($sm['resume']['fiches'] ?? 0)],
        ],
        array_merge(
            array_map(static fn($r) => [
                'Type' => $r['type'] ?? '',
                'Nb' => $r['nb'] ?? 0,
                'Qté' => number_format((float)($r['qte'] ?? 0), 2),
                'Montant' => number_format((float)($r['montant'] ?? 0), 2),
            ], $sm['par_type'] ?? []),
            array_map(static fn($r) => [
                'Produit' => $r['designation'] ?? '',
                'Stock' => $r['stock'] ?? 0,
                'PU' => number_format((float)($r['pu'] ?? 0), 2),
                'Site' => $r['site'] ?? '',
            ], array_slice($sm['fiches'] ?? [], 0, 20))
        ),
        [],
        ['Croiser sorties stock avec ventes pour détecter fuites.'],
        ['top' => $sm['top'] ?? []]
    );

    $sy = $ops['synthese_jours'] ?? [];
    $sections[] = tenantReportSection(
        'synthese',
        'Synthèses journalières',
        [
            ['label' => 'Jours', 'value' => count($sy)],
            ['label' => 'CA période', 'value' => number_format(array_sum(array_map(static fn($r) => (float)$r['ca'], $sy)), 2)],
        ],
        array_map(static fn($r) => [
            'Jour' => $r['jour'],
            'CA' => number_format((float)$r['ca'], 2),
            'Tickets' => $r['tickets'],
            'Entrées caisse' => number_format((float)$r['entrees_caisse'], 2),
            'Sorties caisse' => number_format((float)$r['sorties_caisse'], 2),
            'Stock IN' => number_format((float)$r['stock_entrees'], 2),
            'Stock OUT' => number_format((float)$r['stock_sorties'], 2),
            'Clôtures' => $r['clotures'],
        ], array_slice($sy, 0, 31)),
        [],
        ['Vue croisée ventes / caisse / stock / clôtures par jour.']
    );

    $fifo = $ops['fifo'] ?? [];
    $fr = $fifo['resume'] ?? [];
    $sections[] = tenantReportSection(
        'fifo',
        'Bénéfices & marges FIFO',
        [
            ['label' => 'CA', 'value' => number_format((float)($fr['ca'] ?? 0), 2)],
            ['label' => 'COGS FIFO', 'value' => number_format((float)($fr['cogs'] ?? 0), 2)],
            ['label' => 'Marge brute', 'value' => number_format((float)($fr['marge'] ?? 0), 2)],
            ['label' => 'Marge %', 'value' => ($fr['marge_pct'] ?? 0) . '%'],
        ],
        array_map(static fn($r) => [
            'Produit' => $r['produit'] ?? '',
            'Qté' => number_format((float)($r['qte'] ?? 0), 2),
            'CA' => number_format((float)($r['ca'] ?? 0), 2),
            'Coût' => number_format((float)($r['cogs'] ?? 0), 2),
            'Marge' => number_format((float)($r['marge'] ?? 0), 2),
        ], array_slice($fifo['par_produit'] ?? [], 0, 30)),
        [],
        ['Coût des ventes calculé en FIFO (plus anciens lots d\'abord).'],
        ['par_jour' => $fifo['par_jour'] ?? [], 'resume' => $fr]
    );

    $ben = $ops['benefices'] ?? [];
    $sections[] = tenantReportSection(
        'benefices',
        'Bénéfice net estimé',
        [
            ['label' => 'Marge brute FIFO', 'value' => number_format((float)($ben['marge_brute_fifo'] ?? 0), 2)],
            ['label' => 'Dépenses caisse', 'value' => number_format((float)($ben['depenses_caisse'] ?? 0), 2)],
            ['label' => 'Bénéfice net', 'value' => number_format((float)($ben['benefice_net_estime'] ?? 0), 2)],
        ],
        [],
        [],
        ['Bénéfice net ≈ marge FIFO − sorties de caisse.']
    );

    $rec = $ops['reconciliations'] ?? [];
    $se = $rec['stock_ecarts'] ?? [];
    $sections[] = tenantReportSection(
        'reconciliations',
        'Réconciliations caisse & stocks',
        [
            ['label' => 'Réconcil. caisse', 'value' => count($rec['caisse'] ?? [])],
            ['label' => 'Réconcil. stock', 'value' => count($rec['stock'] ?? [])],
            ['label' => 'Écarts stock', 'value' => (int)($se['nb'] ?? 0)],
            ['label' => 'Manquants', 'value' => (int)($se['manquants'] ?? 0)],
            ['label' => 'Excédents', 'value' => (int)($se['excedents'] ?? 0)],
        ],
        array_map(static fn($r) => [
            'Produit' => $r['designation'] ?? '',
            'Site' => $r['cicursale'] ?? '',
            'Fiche' => number_format((float)($r['stock_actuel'] ?? 0), 2),
            'Théorique' => number_format((float)($r['stock_calcule'] ?? 0), 2),
            'Écart' => number_format((float)($r['ecart'] ?? 0), 2),
        ], array_slice($se['rows'] ?? [], 0, 30)),
        ((int)($se['nb'] ?? 0) > 0)
            ? [(int)$se['nb'] . ' produit(s) avec écart fiche vs mouvements.']
            : [],
        ['Inventaire physique recommandé sur les plus gros écarts.']
    );

    return $sections;
}
