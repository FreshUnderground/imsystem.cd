<?php
/**
 * À déployer : real_db_apis/get_consultance_ops.php
 *
 * Pack opérationnel consultance :
 * livre caisse, clôtures, mouvements/fiches stock, synthèses journalières,
 * marges FIFO, réconciliations, bénéfices.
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

function cops_table(PDO $pdo, string $t): bool
{
    try {
        $st = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($t));
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function cops_q(PDO $pdo, string $sql, array $p = []): array
{
    try {
        $st = $pdo->prepare($sql);
        $st->execute($p);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

function cops_s(PDO $pdo, string $sql, array $p = [], $def = 0)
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

try {
    $from = $_GET['start_date'] ?? $_POST['start_date'] ?? date('Y-m-01');
    $to = $_GET['end_date'] ?? $_POST['end_date'] ?? date('Y-m-d');
    $pdo = getTenantConnection();

    // ——— Livre caisse ———
    $lignes = [];
    $entrees = 0.0;
    $sorties = 0.0;
    if (cops_table($pdo, 'v_entrees_caisse')) {
        foreach (cops_q($pdo, "SELECT 'ENTREE' AS sens, COALESCE(NULLIF(TRIM(origine),''),'autre') AS origine,
                COALESCE(Montant,0) AS montant, COALESCE(Libelle, Motif, Description,'') AS libelle,
                COALESCE(cicursale, Bureau,'') AS site, DATE(COALESCE(Date_ordre,Date_action)) AS jour,
                COALESCE(Date_ordre,Date_action) AS horodatage
             FROM v_entrees_caisse WHERE DATE(COALESCE(Date_ordre,Date_action)) BETWEEN ? AND ?
             ORDER BY COALESCE(Date_ordre,Date_action) DESC LIMIT 150", [$from, $to]) as $r) {
            $entrees += (float)$r['montant'];
            $lignes[] = $r;
        }
    }
    if (cops_table($pdo, 'v_sorties_caisse')) {
        foreach (cops_q($pdo, "SELECT 'SORTIE' AS sens, COALESCE(NULLIF(TRIM(origine),''),'autre') AS origine,
                COALESCE(Montant,0) AS montant, COALESCE(Libelle, Motif, Description,'') AS libelle,
                COALESCE(cicursale, Bureau,'') AS site, DATE(COALESCE(Date_ordre,Date_action)) AS jour,
                COALESCE(Date_ordre,Date_action) AS horodatage
             FROM v_sorties_caisse WHERE DATE(COALESCE(Date_ordre,Date_action)) BETWEEN ? AND ?
             ORDER BY COALESCE(Date_ordre,Date_action) DESC LIMIT 150", [$from, $to]) as $r) {
            $sorties += (float)$r['montant'];
            $lignes[] = $r;
        }
    }
    if ($lignes === [] && cops_table($pdo, 'tcaisse')) {
        foreach (cops_q($pdo, "SELECT UPPER(TYPE_OPERATION) AS sens, COALESCE(NULLIF(TRIM(origine),''),'tcaisse') AS origine,
                COALESCE(montant,0) AS montant, COALESCE(libelle,motif,description,'') AS libelle,
                COALESCE(cicursale,'') AS site, DATE(COALESCE(date_operation,dateOps,date_)) AS jour,
                COALESCE(date_operation,dateOps,date_) AS horodatage
             FROM tcaisse WHERE DATE(COALESCE(date_operation,dateOps,date_)) BETWEEN ? AND ?
             ORDER BY COALESCE(date_operation,dateOps,date_) DESC LIMIT 300", [$from, $to]) as $r) {
            if (strtoupper((string)$r['sens']) === 'ENTREE') {
                $entrees += (float)$r['montant'];
            } else {
                $sorties += (float)$r['montant'];
            }
            $lignes[] = $r;
        }
    }

    // ——— Clôtures ———
    $clotures = [];
    $clEcarts = $clDef = $clExc = 0;
    if (cops_table($pdo, 'tcloture')) {
        foreach (cops_q($pdo, "SELECT dateOps, cicursale, devise, COALESCE(montantDu,0) AS montantDu,
                COALESCE(montantRemis,0) AS montantRemis, COALESCE(totEntrees,0) AS totEntrees,
                COALESCE(totsorties,0) AS totsorties
             FROM tcloture WHERE dateOps BETWEEN ? AND ? ORDER BY dateOps DESC LIMIT 100", [$from, $to]) as $r) {
            $ecart = (float)$r['montantDu'] - (float)$r['montantRemis'];
            $type = $ecart > 0.01 ? 'deficit' : ($ecart < -0.01 ? 'excedent' : 'equilibre');
            if (abs($ecart) > 5 || ((float)$r['montantDu'] > 0 && abs($ecart) / max(1, abs((float)$r['montantDu'])) > 0.02)) {
                $clEcarts++;
            }
            if ($type === 'deficit') {
                $clDef++;
            } elseif ($type === 'excedent') {
                $clExc++;
            }
            $clotures[] = [
                'date' => $r['dateOps'], 'site' => $r['cicursale'], 'devise' => $r['devise'],
                'du' => (float)$r['montantDu'], 'remis' => (float)$r['montantRemis'],
                'entrees' => (float)$r['totEntrees'], 'sorties' => (float)$r['totsorties'],
                'ecart' => $ecart, 'type' => $type,
            ];
        }
    }

    // ——— Stocks ———
    $parType = [];
    $fiches = [];
    $mvtNb = 0;
    if (cops_table($pdo, 't_mouvements_stock')) {
        $parType = cops_q($pdo, "SELECT UPPER(COALESCE(type_mouvement,'')) AS type, COUNT(*) AS nb,
                COALESCE(SUM(qte),0) AS qte, COALESCE(SUM(montant_total),0) AS montant
             FROM t_mouvements_stock WHERE DATE(date_mouvement) BETWEEN ? AND ?
             GROUP BY 1 ORDER BY nb DESC LIMIT 20", [$from, $to]);
        foreach ($parType as $r) {
            $mvtNb += (int)$r['nb'];
        }
    }
    if (cops_table($pdo, 'tproduit')) {
        $fiches = cops_q($pdo, "SELECT designation, COALESCE(stock,0) AS stock, COALESCE(prixUnDet,0) AS pu,
                COALESCE(cicursale,'') AS site FROM tproduit WHERE COALESCE(stock,0)<>0
             ORDER BY ABS(COALESCE(stock,0)) DESC LIMIT 40");
    }

    // ——— Synthèse jours ———
    $days = [];
    $ens = static function ($d) use (&$days) {
        if (!isset($days[$d])) {
            $days[$d] = ['jour'=>$d,'ca'=>0.0,'tickets'=>0,'entrees_caisse'=>0.0,'sorties_caisse'=>0.0,'stock_entrees'=>0.0,'stock_sorties'=>0.0,'clotures'=>0];
        }
    };
    if (cops_table($pdo, 'tfacure')) {
        foreach (cops_q($pdo, "SELECT DATE(COALESCE(dateOps,date_)) AS jour, COALESCE(SUM(qte*pu-COALESCE(reduction,0)),0) AS ca,
                COUNT(DISTINCT codeOps) AS tickets FROM tfacure
             WHERE DATE(COALESCE(dateOps,date_)) BETWEEN ? AND ? GROUP BY 1", [$from, $to]) as $r) {
            $ens($r['jour']);
            $days[$r['jour']]['ca'] = (float)$r['ca'];
            $days[$r['jour']]['tickets'] = (int)$r['tickets'];
        }
    }
    if (cops_table($pdo, 'tcaisse')) {
        foreach (cops_q($pdo, "SELECT DATE(COALESCE(date_operation,dateOps,date_)) AS jour, UPPER(TYPE_OPERATION) AS sens,
                COALESCE(SUM(montant),0) AS montant FROM tcaisse
             WHERE DATE(COALESCE(date_operation,dateOps,date_)) BETWEEN ? AND ? GROUP BY 1,2", [$from, $to]) as $r) {
            $ens($r['jour']);
            if ($r['sens'] === 'ENTREE') {
                $days[$r['jour']]['entrees_caisse'] = (float)$r['montant'];
            } else {
                $days[$r['jour']]['sorties_caisse'] = (float)$r['montant'];
            }
        }
    }
    if (cops_table($pdo, 't_mouvements_stock')) {
        foreach (cops_q($pdo, "SELECT DATE(date_mouvement) AS jour,
                CASE WHEN UPPER(type_mouvement) LIKE '%ENTREE%' OR UPPER(type_mouvement) LIKE '%RETOUR%' OR UPPER(type_mouvement) LIKE '%PLUS%' THEN 'IN' ELSE 'OUT' END AS sens,
                COALESCE(SUM(ABS(qte)),0) AS qte FROM t_mouvements_stock
             WHERE DATE(date_mouvement) BETWEEN ? AND ? GROUP BY 1,2", [$from, $to]) as $r) {
            $ens($r['jour']);
            if ($r['sens'] === 'IN') {
                $days[$r['jour']]['stock_entrees'] = (float)$r['qte'];
            } else {
                $days[$r['jour']]['stock_sorties'] = (float)$r['qte'];
            }
        }
    }
    if (cops_table($pdo, 'tcloture')) {
        foreach (cops_q($pdo, "SELECT dateOps AS jour, COUNT(*) AS nb FROM tcloture WHERE dateOps BETWEEN ? AND ? GROUP BY 1", [$from, $to]) as $r) {
            $ens($r['jour']);
            $days[$r['jour']]['clotures'] = (int)$r['nb'];
        }
    }
    $synthese = array_values($days);
    usort($synthese, static fn($a, $b) => strcmp($b['jour'], $a['jour']));
    $synthese = array_slice($synthese, 0, 45);

    // ——— FIFO ———
    $sales = cops_table($pdo, 'tfacure') ? cops_q($pdo, "SELECT DATE(COALESCE(dateOps,date_)) AS jour, TRIM(designation) AS designation,
            COALESCE(SUM(qte),0) AS qte, COALESCE(SUM(qte*pu-COALESCE(reduction,0)),0) AS ca
         FROM tfacure WHERE DATE(COALESCE(dateOps,date_)) BETWEEN ? AND ?
           AND LOWER(COALESCE(paiement,'')) NOT IN ('don','dons')
         GROUP BY 1,2 ORDER BY 1 ASC", [$from, $to]) : [];
    $lotsByProd = [];
    if (cops_table($pdo, 'tentree')) {
        foreach (cops_q($pdo, "SELECT TRIM(designation) AS designation, COALESCE(qte,0) AS qte,
                COALESCE(pu, prix_unitaire, 0) AS pu, DATE(COALESCE(dateOps,date_entree,date_)) AS jour
             FROM tentree WHERE DATE(COALESCE(dateOps,date_entree,date_)) <= ? AND COALESCE(qte,0)>0
             ORDER BY DATE(COALESCE(dateOps,date_entree,date_)) ASC LIMIT 8000", [$to]) as $L) {
            $k = mb_strtolower(trim((string)$L['designation']));
            if ($k !== '') {
                $lotsByProd[$k][] = ['rest' => (float)$L['qte'], 'pu' => (float)$L['pu']];
            }
        }
    }
    $byProd = [];
    $totCa = 0.0;
    $totCogs = 0.0;
    foreach ($sales as $s) {
        $des = trim((string)$s['designation']);
        $key = mb_strtolower($des);
        $qteLeft = (float)$s['qte'];
        $ca = (float)$s['ca'];
        $cogs = 0.0;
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
            $cogs += $take * $lot['pu'];
            $lot['rest'] -= $take;
            $qteLeft -= $take;
        }
        unset($lot);
        $totCa += $ca;
        $totCogs += $cogs;
        if (!isset($byProd[$key])) {
            $byProd[$key] = ['produit' => $des, 'qte' => 0.0, 'ca' => 0.0, 'cogs' => 0.0, 'marge' => 0.0];
        }
        $byProd[$key]['qte'] += (float)$s['qte'];
        $byProd[$key]['ca'] += $ca;
        $byProd[$key]['cogs'] += $cogs;
        $byProd[$key]['marge'] += $ca - $cogs;
    }
    $parProd = array_values($byProd);
    usort($parProd, static fn($a, $b) => $b['marge'] <=> $a['marge']);
    $depenses = cops_table($pdo, 'tcaisse')
        ? (float)cops_s($pdo, "SELECT COALESCE(SUM(montant),0) FROM tcaisse WHERE UPPER(TYPE_OPERATION)='SORTIE'
            AND DATE(COALESCE(date_operation,dateOps,date_)) BETWEEN ? AND ?", [$from, $to], 0)
        : 0.0;
    $marge = $totCa - $totCogs;

    // ——— Réconciliations stock ———
    $ecartRows = [];
    $manquants = $excedents = 0;
    if (cops_table($pdo, 'tproduit') && cops_table($pdo, 't_mouvements_stock')) {
        $ecartRows = cops_q($pdo, "SELECT p.designation, p.cicursale, COALESCE(p.stock,0) AS stock_actuel,
                COALESCE(m.calc,0) AS stock_calcule, (COALESCE(m.calc,0)-COALESCE(p.stock,0)) AS ecart
             FROM tproduit p
             LEFT JOIN (
               SELECT TRIM(COALESCE(designation,produit,'')) AS designation, COALESCE(cicursale,'') AS cicursale,
                      SUM(CASE
                        WHEN UPPER(type_mouvement) LIKE '%ENTREE%' OR UPPER(type_mouvement) LIKE '%RETOUR%' OR UPPER(type_mouvement) LIKE '%PLUS%' OR UPPER(type_mouvement) LIKE '%ANNULATION%' THEN COALESCE(qte,0)
                        WHEN UPPER(type_mouvement) LIKE '%SORTIE%' OR UPPER(type_mouvement) LIKE '%PERTE%' OR UPPER(type_mouvement) LIKE '%VENTE%' THEN -COALESCE(qte,0)
                        ELSE 0 END) AS calc
               FROM t_mouvements_stock WHERE DATE(date_mouvement) <= ?
               GROUP BY 1,2
             ) m ON TRIM(p.designation)=m.designation AND COALESCE(p.cicursale,'')=m.cicursale
             WHERE ABS(COALESCE(m.calc,0)-COALESCE(p.stock,0)) > 0.01
             ORDER BY ABS(COALESCE(m.calc,0)-COALESCE(p.stock,0)) DESC LIMIT 40", [$to]);
        foreach ($ecartRows as $r) {
            if ((float)$r['ecart'] < 0) {
                $manquants++;
            } else {
                $excedents++;
            }
        }
    }

    $data = [
        'livre_caisse' => [
            'lignes' => array_slice($lignes, 0, 150),
            'totaux' => ['entrees' => $entrees, 'sorties' => $sorties, 'solde' => $entrees - $sorties, 'nb' => count($lignes)],
        ],
        'clotures' => [
            'rows' => $clotures,
            'resume' => ['nb' => count($clotures), 'ecarts' => $clEcarts, 'deficit' => $clDef, 'excedent' => $clExc],
        ],
        'stock_mouvements' => [
            'par_type' => $parType,
            'fiches' => $fiches,
            'resume' => ['mouvements' => $mvtNb, 'fiches' => count($fiches)],
        ],
        'synthese_jours' => $synthese,
        'fifo' => [
            'resume' => [
                'ca' => $totCa, 'cogs' => $totCogs, 'marge' => $marge,
                'marge_pct' => $totCa > 0 ? round(100 * $marge / $totCa, 1) : 0,
                'produits' => count($parProd), 'methode' => 'FIFO',
            ],
            'par_produit' => array_slice($parProd, 0, 40),
        ],
        'benefices' => [
            'ca' => $totCa, 'cogs_fifo' => $totCogs, 'marge_brute_fifo' => $marge,
            'marge_pct' => $totCa > 0 ? round(100 * $marge / $totCa, 1) : 0,
            'depenses_caisse' => $depenses, 'benefice_net_estime' => $marge - $depenses,
            'methode' => 'FIFO',
        ],
        'reconciliations' => [
            'caisse' => [],
            'stock' => [],
            'stock_ecarts' => [
                'nb' => count($ecartRows), 'manquants' => $manquants, 'excedents' => $excedents, 'rows' => $ecartRows,
            ],
        ],
        'period' => ['from' => $from, 'to' => $to],
    ];

    echo json_encode(['success' => true, 'data' => $data, 'timestamp' => date('Y-m-d H:i:s')], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('get_consultance_ops: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
