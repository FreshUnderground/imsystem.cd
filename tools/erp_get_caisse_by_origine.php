<?php
/**
 * À déployer sur real_db_apis/get_caisse_by_origine.php
 * (même dossier que get_analytical_dashboard.php)
 *
 * Retourne les mouvements caisse groupés par origine
 * via v_entrees_caisse / v_sorties_caisse (caisse unifiée).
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

try {
    $start = $_GET['start_date'] ?? $_POST['start_date'] ?? date('Y-m-01');
    $end = $_GET['end_date'] ?? $_POST['end_date'] ?? date('Y-m-d');
    $pdo = getTenantConnection();

    $entrees = [];
    $sorties = [];

    $viewExists = static function (PDO $pdo, string $name): bool {
        try {
            $st = $pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.VIEWS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
            );
            $st->execute([$name]);
            return (int)$st->fetchColumn() > 0;
        } catch (Throwable $e) {
            return false;
        }
    };

    if ($viewExists($pdo, 'v_entrees_caisse')) {
        $st = $pdo->prepare(
            "SELECT COALESCE(NULLIF(TRIM(origine),''), 'autre') AS origine,
                    COUNT(*) AS nb,
                    COALESCE(SUM(Montant),0) AS montant
             FROM v_entrees_caisse
             WHERE DATE(COALESCE(Date_ordre, Date_action)) BETWEEN :s AND :e
             GROUP BY COALESCE(NULLIF(TRIM(origine),''), 'autre')
             ORDER BY montant DESC"
        );
        $st->execute([':s' => $start, ':e' => $end]);
        $entrees = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    if ($viewExists($pdo, 'v_sorties_caisse')) {
        $st = $pdo->prepare(
            "SELECT COALESCE(NULLIF(TRIM(origine),''), 'autre') AS origine,
                    COUNT(*) AS nb,
                    COALESCE(SUM(Montant),0) AS montant
             FROM v_sorties_caisse
             WHERE DATE(COALESCE(Date_ordre, Date_action)) BETWEEN :s AND :e
             GROUP BY COALESCE(NULLIF(TRIM(origine),''), 'autre')
             ORDER BY montant DESC"
        );
        $st->execute([':s' => $start, ':e' => $end]);
        $sorties = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    $norm = static function (array $rows): array {
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'origine' => (string)($r['origine'] ?? 'autre'),
                'nb' => (int)($r['nb'] ?? 0),
                'montant' => (float)($r['montant'] ?? 0),
            ];
        }
        return $out;
    };

    jsonResponse(true, [
        'start_date' => $start,
        'end_date' => $end,
        'entrees' => $norm($entrees),
        'sorties' => $norm($sorties),
        'views' => [
            'v_entrees_caisse' => $viewExists($pdo, 'v_entrees_caisse'),
            'v_sorties_caisse' => $viewExists($pdo, 'v_sorties_caisse'),
        ],
    ], 'Caisse par origine récupérée.');
} catch (Throwable $e) {
    error_log('get_caisse_by_origine: ' . $e->getMessage());
    jsonResponse(false, null, $e->getMessage(), 500);
}
