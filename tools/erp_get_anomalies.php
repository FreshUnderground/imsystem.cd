<?php
/**
 * À déployer sur real_db_apis/get_anomalies.php
 *
 * Détecte anomalies / fraudes : caisse (écarts, sorties, doublons),
 * stocks (vols, négatifs), ventes (chute CA, réductions), compta.
 */
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-Licence-Key, X-Database-Name, Accept, Origin');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

require_once __DIR__ . '/db_router.php';
require_once __DIR__ . '/config.php';

function anom_table(PDO $pdo, string $t): bool
{
    try {
        $st = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($t));
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function anom_q(PDO $pdo, string $sql, array $p = []): array
{
    try {
        $st = $pdo->prepare($sql);
        $st->execute($p);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

function anom_s(PDO $pdo, string $sql, array $p = [], $def = 0)
{
    try {
        $st = $pdo->prepare($sql);
        $st->execute($p);
        $v = $st->fetchColumn();
        return $v === false || $v === null ? $def : $v;
    } catch (Throwable $e) {
        return $def;
    }
}

function anom_f(string $id, string $domain, string $sev, string $title, string $msg, ?string $advice = null, array $ev = []): array
{
    return [
        'id' => $id,
        'domain' => $domain,
        'severity' => $sev,
        'title' => $title,
        'message' => $msg,
        'advice' => $advice,
        'evidence' => $ev,
    ];
}

try {
    $from = $_GET['start_date'] ?? $_POST['start_date'] ?? date('Y-m-01');
    $to = $_GET['end_date'] ?? $_POST['end_date'] ?? date('Y-m-d');
    $pdo = getTenantConnection();
    $findings = [];

    // ——— CAISSE ———
    if (anom_table($pdo, 'tcloture')) {
        $ecarts = anom_q($pdo,
            "SELECT dateOps, cicursale, devise, montantDu, montantRemis, (montantRemis-montantDu) AS ecart
             FROM tcloture WHERE dateOps BETWEEN ? AND ?
               AND (ABS(montantRemis-montantDu)>5 OR (ABS(montantDu)>0 AND ABS(montantRemis-montantDu)/ABS(montantDu)>0.02))
             ORDER BY ABS(montantRemis-montantDu) DESC LIMIT 20",
            [$from, $to]
        );
        if ($ecarts) {
            $maxE = max(array_map(static fn($r) => abs((float)$r['ecart']), $ecarts));
            $findings[] = anom_f('caisse_ecarts_cloture', 'caisse', $maxE > 100 || count($ecarts) >= 3 ? 'critical' : 'high',
                'Écarts de clôture de caisse',
                count($ecarts) . ' clôture(s) suspectes — max |écart| ' . number_format($maxE, 2),
                'Recouper remis vs attendu et former les caissiers.', $ecarts);
        }
        $nbC = (int)anom_s($pdo, 'SELECT COUNT(*) FROM tcloture WHERE dateOps BETWEEN ? AND ?', [$from, $to], 0);
        $jv = anom_table($pdo, 'tfacure')
            ? (int)anom_s($pdo, 'SELECT COUNT(DISTINCT DATE(COALESCE(dateOps,date_))) FROM tfacure WHERE DATE(COALESCE(dateOps,date_)) BETWEEN ? AND ?', [$from, $to], 0)
            : 0;
        if ($jv >= 5 && $nbC === 0) {
            $findings[] = anom_f('caisse_sans_cloture', 'caisse', 'high', 'Aucune clôture malgré des ventes',
                "$jv jour(s) de vente sans clôture.", 'Imposer clôture quotidienne.');
        }
    }

    if (anom_table($pdo, 'tcaisse')) {
        $ent = (float)anom_s($pdo, "SELECT COALESCE(SUM(montant),0) FROM tcaisse WHERE UPPER(TYPE_OPERATION)='ENTREE' AND DATE(COALESCE(date_operation,dateOps,date_)) BETWEEN ? AND ?", [$from, $to], 0);
        $sor = (float)anom_s($pdo, "SELECT COALESCE(SUM(montant),0) FROM tcaisse WHERE UPPER(TYPE_OPERATION)='SORTIE' AND DATE(COALESCE(date_operation,dateOps,date_)) BETWEEN ? AND ?", [$from, $to], 0);
        if ($ent > 0 && $sor > $ent * 1.3) {
            $findings[] = anom_f('caisse_sorties_excessives', 'caisse', $sor > $ent * 2 ? 'critical' : 'high',
                'Sorties de caisse excessives',
                'Sorties ' . number_format($sor, 2) . ' vs entrées ' . number_format($ent, 2),
                'Valider chaque sortie importante.');
        }
        $sans = anom_q($pdo,
            "SELECT DATE(COALESCE(date_operation,dateOps,date_)) AS jour, COALESCE(montant,0) AS montant
             FROM tcaisse WHERE UPPER(TYPE_OPERATION)='SORTIE'
               AND DATE(COALESCE(date_operation,dateOps,date_)) BETWEEN ? AND ?
               AND TRIM(COALESCE(libelle,motif,description,''))='' AND COALESCE(montant,0)>50
             ORDER BY montant DESC LIMIT 15", [$from, $to]);
        if (count($sans) >= 3) {
            $findings[] = anom_f('caisse_sorties_sans_motif', 'caisse', 'high', 'Sorties sans justification',
                count($sans) . ' sortie(s) sans libellé.', 'Motif obligatoire sur sorties.', $sans);
        }
        $dbl = anom_q($pdo,
            "SELECT DATE(COALESCE(date_operation,dateOps,date_)) AS jour, UPPER(TYPE_OPERATION) AS sens,
                    ROUND(COALESCE(montant,0),2) AS montant, COUNT(*) AS nb
             FROM tcaisse WHERE DATE(COALESCE(date_operation,dateOps,date_)) BETWEEN ? AND ? AND COALESCE(montant,0)>20
             GROUP BY 1,2,3 HAVING COUNT(*)>=4 ORDER BY nb DESC LIMIT 10", [$from, $to]);
        if ($dbl) {
            $findings[] = anom_f('caisse_doublons', 'caisse', 'high', 'Mouvements caisse en doublon',
                count($dbl) . ' groupe(s) ≥ 4 opérations identiques.', 'Contrôler saisies multiples.', $dbl);
        }
        $nuit = anom_q($pdo,
            "SELECT DATE(COALESCE(date_operation,dateOps,date_)) AS jour, TIME(COALESCE(date_operation,dateOps,date_)) AS heure,
                    UPPER(TYPE_OPERATION) AS sens, COALESCE(montant,0) AS montant
             FROM tcaisse WHERE DATE(COALESCE(date_operation,dateOps,date_)) BETWEEN ? AND ?
               AND (HOUR(COALESCE(date_operation,dateOps,date_))>=22 OR HOUR(COALESCE(date_operation,dateOps,date_))<5)
             LIMIT 20", [$from, $to]);
        if (count($nuit) >= 5) {
            $findings[] = anom_f('caisse_ops_nuit', 'caisse', 'medium', 'Opérations hors horaires',
                count($nuit) . ' ops entre 22h et 5h.', 'Restreindre droits hors horaires.', array_slice($nuit, 0, 10));
        }
    }

    // Origines
    $viewOk = static function (PDO $pdo, string $n): bool {
        try {
            $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.VIEWS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
            $st->execute([$n]);
            return (int)$st->fetchColumn() > 0;
        } catch (Throwable $e) {
            return false;
        }
    };
    $sumIn = 0.0;
    $sumOut = 0.0;
    $mapOut = [];
    if ($viewOk($pdo, 'v_entrees_caisse')) {
        foreach (anom_q($pdo, "SELECT COALESCE(NULLIF(TRIM(origine),''),'autre') AS origine, COALESCE(SUM(Montant),0) AS montant
            FROM v_entrees_caisse WHERE DATE(COALESCE(Date_ordre,Date_action)) BETWEEN ? AND ?
            GROUP BY 1", [$from, $to]) as $r) {
            $sumIn += (float)$r['montant'];
        }
    }
    if ($viewOk($pdo, 'v_sorties_caisse')) {
        foreach (anom_q($pdo, "SELECT COALESCE(NULLIF(TRIM(origine),''),'autre') AS origine, COALESCE(SUM(Montant),0) AS montant
            FROM v_sorties_caisse WHERE DATE(COALESCE(Date_ordre,Date_action)) BETWEEN ? AND ?
            GROUP BY 1", [$from, $to]) as $r) {
            $sumOut += (float)$r['montant'];
            $mapOut[strtolower((string)$r['origine'])] = (float)$r['montant'];
        }
    }
    if ($sumIn > 0 && $sumOut > $sumIn * 1.5) {
        $findings[] = anom_f('caisse_origine_desequilibre', 'caisse', 'high', 'Déséquilibre entrées/sorties',
            'Sorties ' . number_format($sumOut, 2) . ' > 150% entrées ' . number_format($sumIn, 2));
    }
    $livre = ($mapOut['livre_caisse'] ?? 0) + ($mapOut['besoins'] ?? 0) + ($mapOut['ordres_approv'] ?? 0);
    if ($sumIn > 0 && $livre > $sumIn * 0.8 && $livre > 500) {
        $findings[] = anom_f('caisse_sorties_manuelles', 'caisse', 'high', 'Sorties manuelles élevées',
            'livre_caisse/besoins = ' . number_format($livre, 2), 'Validation hiérarchique obligatoire.');
    }

    // ——— STOCKS ———
    if (anom_table($pdo, 'tperdu')) {
        $vols = anom_q($pdo,
            "SELECT COALESCE(designation,produit,'') AS produit, COALESCE(qte_,0) AS qte,
                    COALESCE(motif,type_perte,raison,'') AS motif, DATE(COALESCE(dateOps,date_)) AS jour
             FROM tperdu WHERE DATE(COALESCE(dateOps,date_)) BETWEEN ? AND ?
               AND (LOWER(COALESCE(motif,'')) LIKE '%vol%' OR LOWER(COALESCE(type_perte,'')) LIKE '%vol%'
                    OR LOWER(COALESCE(motif,'')) LIKE '%fraude%' OR LOWER(COALESCE(motif,'')) LIKE '%detourn%')
             ORDER BY qte_ DESC LIMIT 20", [$from, $to]);
        if ($vols) {
            $q = array_sum(array_map(static fn($r) => (float)$r['qte'], $vols));
            $findings[] = anom_f('stock_vols', 'stocks', $q >= 20 ? 'critical' : 'high',
                'Vols / détournements signalés',
                count($vols) . ' ligne(s) — ' . number_format($q, 2) . ' unités.',
                'Inventaire surprise + contrôles accès.', $vols);
        }
    }
    if (anom_table($pdo, 'tproduit')) {
        $neg = (int)anom_s($pdo, 'SELECT COUNT(*) FROM tproduit WHERE COALESCE(stock,0)<0', [], 0);
        if ($neg > 0) {
            $findings[] = anom_f('stock_negatif', 'stocks', 'critical', 'Stocks négatifs',
                "$neg produit(s) stock < 0.", 'Corriger mouvements + inventaire.');
        }
    }

    // ——— VENTES ———
    if (anom_table($pdo, 'tfacure')) {
        $days = max(1, (int)((strtotime($to) - strtotime($from)) / 86400) + 1);
        $prevTo = date('Y-m-d', strtotime($from . ' -1 day'));
        $prevFrom = date('Y-m-d', strtotime($prevTo . ' -' . ($days - 1) . ' days'));
        $ca = (float)anom_s($pdo, 'SELECT COALESCE(SUM(qte*pu-COALESCE(reduction,0)),0) FROM tfacure WHERE DATE(COALESCE(dateOps,date_)) BETWEEN ? AND ?', [$from, $to], 0);
        $caP = (float)anom_s($pdo, 'SELECT COALESCE(SUM(qte*pu-COALESCE(reduction,0)),0) FROM tfacure WHERE DATE(COALESCE(dateOps,date_)) BETWEEN ? AND ?', [$prevFrom, $prevTo], 0);
        if ($caP > 0) {
            $g = 100 * ($ca - $caP) / $caP;
            if ($g <= -40) {
                $findings[] = anom_f('ventes_chute_forte', 'ventes', 'critical', 'Chute brutale du CA',
                    'Tendance ' . round($g, 1) . '%.', 'Vérifier annulations / sous-facturation.');
            } elseif ($g <= -20) {
                $findings[] = anom_f('ventes_chute', 'ventes', 'high', 'Baisse significative du CA',
                    'Tendance ' . round($g, 1) . '%.');
            }
        }
        $caB = (float)anom_s($pdo, 'SELECT COALESCE(SUM(qte*pu),0) FROM tfacure WHERE DATE(COALESCE(dateOps,date_)) BETWEEN ? AND ?', [$from, $to], 0);
        $red = (float)anom_s($pdo, 'SELECT COALESCE(SUM(COALESCE(reduction,0)),0) FROM tfacure WHERE DATE(COALESCE(dateOps,date_)) BETWEEN ? AND ?', [$from, $to], 0);
        if ($caB > 0 && $red / $caB > 0.15) {
            $findings[] = anom_f('ventes_reductions', 'ventes', 'high', 'Réductions anormalement élevées',
                'Remises = ' . round(100 * $red / $caB, 1) . '% du CA brut.', 'Limiter droits de remise.');
        }
        $dep = 0.0;
        if (anom_table($pdo, 'tcaisse')) {
            $dep = (float)anom_s($pdo, "SELECT COALESCE(SUM(montant),0) FROM tcaisse WHERE UPPER(TYPE_OPERATION)='SORTIE' AND DATE(COALESCE(date_operation,dateOps,date_)) BETWEEN ? AND ?", [$from, $to], 0);
        }
        if ($ca > 0 && $dep > $ca * 1.2) {
            $findings[] = anom_f('compta_depenses_gt_ca', 'compta', 'critical', 'Dépenses > CA',
                'Dépenses ' . number_format($dep, 2) . ' vs CA ' . number_format($ca, 2));
        } elseif ($ca > 100 && ($ca - $dep) < 0) {
            $findings[] = anom_f('compta_resultat_negatif', 'compta', 'high', 'Résultat opérationnel négatif',
                'CA − sorties = ' . number_format($ca - $dep, 2));
        }
    }

    usort($findings, static function ($a, $b) {
        $r = ['critical' => 0, 'high' => 1, 'medium' => 2, 'low' => 3];
        return ($r[$a['severity']] ?? 9) <=> ($r[$b['severity']] ?? 9);
    });

    $summary = ['total' => count($findings), 'critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'by_domain' => []];
    $alerts = [];
    $advice = [];
    foreach ($findings as $f) {
        $summary[$f['severity']] = ($summary[$f['severity']] ?? 0) + 1;
        $summary['by_domain'][$f['domain']] = ($summary['by_domain'][$f['domain']] ?? 0) + 1;
        $alerts[] = '[' . strtoupper($f['severity']) . ' · ' . ucfirst($f['domain']) . '] ' . $f['title'] . ' — ' . $f['message'];
        if (!empty($f['advice'])) {
            $advice[] = $f['advice'];
        }
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'findings' => $findings,
            'summary' => $summary,
            'alerts' => $alerts,
            'advice' => array_values(array_unique($advice)),
            'period' => ['from' => $from, 'to' => $to],
        ],
        'timestamp' => date('Y-m-d H:i:s'),
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    error_log('get_anomalies: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
