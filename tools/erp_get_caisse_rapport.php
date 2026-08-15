<?php
/**
 * À déployer : real_db_apis/get_caisse_rapport.php
 * Rapport caisse type app : balance, livre (entrées|sorties), clôtures, cicursales.
 * GET: start_date, end_date, cicursale (optionnel)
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

function cr_table(PDO $pdo, string $t): bool
{
    try {
        $st = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($t));
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function cr_q(PDO $pdo, string $sql, array $p = []): array
{
    try {
        $st = $pdo->prepare($sql);
        $st->execute($p);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

try {
    $from = $_GET['start_date'] ?? $_POST['start_date'] ?? date('Y-m-d', strtotime('-6 days'));
    $to = $_GET['end_date'] ?? $_POST['end_date'] ?? date('Y-m-d');
    $cic = trim((string)($_GET['cicursale'] ?? $_POST['cicursale'] ?? ''));
    $pdo = getTenantConnection();

    $cicFilter = static function (string $col) use ($cic): string {
        return $cic !== '' ? " AND {$col} = :cic" : '';
    };
    $bind = static function (array $base) use ($cic): array {
        if ($cic !== '') {
            $base['cic'] = $cic;
        }
        return $base;
    };

    // Cicursales disponibles
    $cicursales = [];
    if (cr_table($pdo, 'tcicursale')) {
        foreach (cr_q($pdo, "SELECT DISTINCT TRIM(COALESCE(nom, cicursale, designation, '')) AS nom
             FROM tcicursale WHERE TRIM(COALESCE(nom, cicursale, designation, '')) <> '' ORDER BY nom LIMIT 80") as $r) {
            if ($r['nom'] !== '') {
                $cicursales[] = $r['nom'];
            }
        }
    }
    if ($cicursales === [] && cr_table($pdo, 'tfacure')) {
        foreach (cr_q($pdo, "SELECT DISTINCT TRIM(cicursale) AS nom FROM tfacure
             WHERE cicursale IS NOT NULL AND TRIM(cicursale)<>'' ORDER BY nom LIMIT 80") as $r) {
            $cicursales[] = $r['nom'];
        }
    }

    $entrees = 0.0;
    $sorties = 0.0;
    $lignes = [];

    if (cr_table($pdo, 'v_entrees_caisse')) {
        $sql = "SELECT 'ENTREE' AS sens, COALESCE(NULLIF(TRIM(origine),''),'autre') AS origine,
                COALESCE(Montant,0) AS montant, COALESCE(Libelle, Motif, Description,'') AS libelle,
                COALESCE(cicursale, Bureau,'') AS site, DATE(COALESCE(Date_ordre,Date_action)) AS jour,
                COALESCE(Date_ordre,Date_action) AS horodatage
             FROM v_entrees_caisse
             WHERE DATE(COALESCE(Date_ordre,Date_action)) BETWEEN :f AND :t"
            . $cicFilter('COALESCE(cicursale, Bureau)')
            . " ORDER BY COALESCE(Date_ordre,Date_action) DESC LIMIT 120";
        foreach (cr_q($pdo, $sql, $bind(['f' => $from, 't' => $to])) as $r) {
            $entrees += (float)$r['montant'];
            $lignes[] = $r;
        }
    }
    if (cr_table($pdo, 'v_sorties_caisse')) {
        $sql = "SELECT 'SORTIE' AS sens, COALESCE(NULLIF(TRIM(origine),''),'autre') AS origine,
                COALESCE(Montant,0) AS montant, COALESCE(Libelle, Motif, Description,'') AS libelle,
                COALESCE(cicursale, Bureau,'') AS site, DATE(COALESCE(Date_ordre,Date_action)) AS jour,
                COALESCE(Date_ordre,Date_action) AS horodatage
             FROM v_sorties_caisse
             WHERE DATE(COALESCE(Date_ordre,Date_action)) BETWEEN :f AND :t"
            . $cicFilter('COALESCE(cicursale, Bureau)')
            . " ORDER BY COALESCE(Date_ordre,Date_action) DESC LIMIT 120";
        foreach (cr_q($pdo, $sql, $bind(['f' => $from, 't' => $to])) as $r) {
            $sorties += (float)$r['montant'];
            $lignes[] = $r;
        }
    }
    if ($lignes === [] && cr_table($pdo, 'tcaisse')) {
        $sql = "SELECT UPPER(TYPE_OPERATION) AS sens, COALESCE(NULLIF(TRIM(origine),''),'tcaisse') AS origine,
                COALESCE(montant,0) AS montant, COALESCE(libelle,motif,description,'') AS libelle,
                COALESCE(cicursale,'') AS site, DATE(COALESCE(date_operation,dateOps,date_)) AS jour,
                COALESCE(date_operation,dateOps,date_) AS horodatage
             FROM tcaisse
             WHERE DATE(COALESCE(date_operation,dateOps,date_)) BETWEEN :f AND :t"
            . $cicFilter('cicursale')
            . " ORDER BY COALESCE(date_operation,dateOps,date_) DESC LIMIT 250";
        foreach (cr_q($pdo, $sql, $bind(['f' => $from, 't' => $to])) as $r) {
            if (strtoupper((string)$r['sens']) === 'ENTREE') {
                $entrees += (float)$r['montant'];
            } else {
                $sorties += (float)$r['montant'];
            }
            $lignes[] = $r;
        }
    }

    // Par jour Entrées | Sorties (rendu type Livre app)
    $byDay = [];
    foreach ($lignes as $r) {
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
            'montant' => (float)$r['montant'],
            'site' => (string)($r['site'] ?? ''),
        ];
        if (strtoupper((string)$r['sens']) === 'ENTREE') {
            $byDay[$j]['entrees'][] = $item;
            $byDay[$j]['total_entrees'] += (float)$r['montant'];
        } else {
            $byDay[$j]['sorties'][] = $item;
            $byDay[$j]['total_sorties'] += (float)$r['montant'];
        }
    }
    $jours = array_values($byDay);
    usort($jours, static fn($a, $b) => strcmp($b['jour'], $a['jour']));
    $jours = array_slice($jours, 0, 14);

    // Clôtures
    $clotures = [];
    $ecarts = $def = $exc = 0;
    if (cr_table($pdo, 'tcloture')) {
        $sql = "SELECT dateOps, cicursale, devise, COALESCE(montantDu,0) AS montantDu,
                COALESCE(montantRemis,0) AS montantRemis, COALESCE(totEntrees,0) AS totEntrees,
                COALESCE(totsorties,0) AS totsorties
             FROM tcloture WHERE dateOps BETWEEN :f AND :t"
            . $cicFilter('cicursale')
            . " ORDER BY dateOps DESC LIMIT 60";
        foreach (cr_q($pdo, $sql, $bind(['f' => $from, 't' => $to])) as $r) {
            $ecart = (float)$r['montantDu'] - (float)$r['montantRemis'];
            $type = $ecart > 0.01 ? 'deficit' : ($ecart < -0.01 ? 'excedent' : 'equilibre');
            if (abs($ecart) > 5 || ((float)$r['montantDu'] > 0 && abs($ecart) / max(1, abs((float)$r['montantDu'])) > 0.02)) {
                $ecarts++;
            }
            if ($type === 'deficit') {
                $def++;
            } elseif ($type === 'excedent') {
                $exc++;
            }
            $clotures[] = [
                'date' => $r['dateOps'],
                'site' => $r['cicursale'],
                'devise' => $r['devise'],
                'du' => (float)$r['montantDu'],
                'remis' => (float)$r['montantRemis'],
                'entrees' => (float)$r['totEntrees'],
                'sorties' => (float)$r['totsorties'],
                'ecart' => $ecart,
                'type' => $type,
            ];
        }
    }

    // Fiches stock légères (aperçu overview — sans FIFO)
    $fiches = [];
    if (cr_table($pdo, 'tproduit')) {
        $sqlF = "SELECT designation, COALESCE(stock,0) AS stock, COALESCE(cicursale,'') AS site
             FROM tproduit
             WHERE COALESCE(designation,'') <> ''"
            . $cicFilter('cicursale')
            . " ORDER BY ABS(COALESCE(stock,0)) DESC LIMIT 40";
        foreach (cr_q($pdo, $sqlF, $bind([])) as $r) {
            $fiches[] = [
                'designation' => (string)($r['designation'] ?? ''),
                'stock' => (float)($r['stock'] ?? 0),
                'site' => (string)($r['site'] ?? ''),
            ];
        }
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'cicursales' => $cicursales,
            'cicursale' => $cic,
            'balance' => [
                'entrees' => $entrees,
                'sorties' => $sorties,
                'solde' => $entrees - $sorties,
                'nb_lignes' => count($lignes),
            ],
            'jours' => $jours,
            'clotures' => [
                'rows' => $clotures,
                'resume' => ['nb' => count($clotures), 'ecarts' => $ecarts, 'deficit' => $def, 'excedent' => $exc],
            ],
            'fiches' => $fiches,
            'period' => ['from' => $from, 'to' => $to],
        ],
        'timestamp' => date('Y-m-d H:i:s'),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('get_caisse_rapport: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
