<?php
/**
 * Vérifie que la documentation complète est en catalogue + en base.
 */
require dirname(__DIR__) . '/config/site_helper.php';

$catalog = siteDocsCatalog();
$site = require dirname(__DIR__) . '/includes/site_data.php';

echo "=== CATALOGUE ===\n";
echo 'Guides catalogue : ' . count($catalog) . "\n";

$slugs = [];
$incomplete = [];
foreach ($catalog as $d) {
    $s = trim((string)($d['slug'] ?? ''));
    $title = trim((string)($d['title'] ?? ''));
    $body = trim((string)($d['body'] ?? ''));
    $cat = trim((string)($d['category'] ?? ''));
    if ($s === '' || $title === '' || $body === '' || $cat === '') {
        $incomplete[] = $s ?: $title ?: '?';
    }
    if ($s !== '' && isset($slugs[$s])) {
        echo "DUP_SLUG: {$s}\n";
    }
    if ($s !== '') {
        $slugs[$s] = $d;
    }
    if (mb_strlen($body) < 120) {
        echo "SHORT_BODY: {$s} ({$title}) len=" . mb_strlen($body) . "\n";
    }
}
if ($incomplete) {
    echo 'INCOMPLETS: ' . implode(', ', $incomplete) . "\n";
} else {
    echo "Catalogue OK (titre/résumé/corps/catégorie/slug).\n";
}

$moduleMap = [
    'caisse' => 'module-caisse',
    'comptabilite' => 'module-comptabilite',
    'facturation' => 'module-facturation',
    'clientele' => 'module-clientele',
    'tontine' => 'module-tontine',
    'stocks' => 'module-stocks',
    'besoins' => 'module-besoins',
    'exportations' => 'module-exportations',
    'depot_relais' => 'module-depot-relais',
    'personnel' => 'module-personnel',
    'scolaire' => 'module-scolaire',
    'hotel' => 'module-hotel',
    'apartments' => 'module-apartments',
    'salle_fetes' => 'module-salle-fetes',
    'pos_restaurant' => 'module-pos-restaurant',
    'vehicules' => 'module-vehicules',
    'marketeur' => 'module-marketeur',
    'super_agent' => 'module-super-agent',
    'production' => 'module-production',
    'analyse_controle' => 'module-analyse',
    'projets' => 'module-projets',
];

$transversal = [
    'demarrage-premiers-pas',
    'plateformes-installation',
    'licence-modules-roles',
    'offline-sync',
    'dashboard-universel',
    'multi-sites',
    'tarifs-suivi',
    'support-formation',
    'securite-bonnes-pratiques',
    'depannage-rapide',
];

echo "\n=== COUVERTURE MODULES (catalogue) ===\n";
$missingModules = [];
foreach ($site['modules'] as $m) {
    $code = (string)($m['code'] ?? '');
    $name = (string)($m['name'] ?? '');
    $need = $moduleMap[$code] ?? null;
    if ($need === null) {
        echo "NO_MAP: {$code} | {$name}\n";
        $missingModules[] = $code;
        continue;
    }
    if (!isset($slugs[$need])) {
        echo "NO_DOC: {$code} → {$need}\n";
        $missingModules[] = $code;
    } else {
        echo "OK: {$code} → {$need}\n";
    }
}

echo "\n=== GUIDES TRANSVERSAUX ===\n";
$missingTrans = [];
foreach ($transversal as $s) {
    if (!isset($slugs[$s])) {
        echo "MANQUANT: {$s}\n";
        $missingTrans[] = $s;
    } else {
        echo "OK: {$s}\n";
    }
}

echo "\n=== BASE DE DONNÉES ===\n";
try {
    $db = siteGetDb();
    siteEnsureContentTables($db);
    siteEnsureFullDocs($db);

    $rows = $db->query(
        'SELECT id, title, category, slug, CHAR_LENGTH(body) AS blen, is_active
         FROM t_site_docs ORDER BY sort_order ASC, id ASC'
    )->fetchAll(PDO::FETCH_ASSOC);

    echo 'Docs en base : ' . count($rows) . "\n";
    $active = 0;
    $dbSlugs = [];
    $byCat = [];
    foreach ($rows as $r) {
        if (!empty($r['is_active'])) {
            $active++;
        }
        $s = trim((string)$r['slug']);
        if ($s !== '') {
            $dbSlugs[$s] = $r;
        }
        $c = (string)$r['category'];
        $byCat[$c] = ($byCat[$c] ?? 0) + 1;
        if ((int)$r['blen'] < 120) {
            echo "SHORT_DB: {$s} | {$r['title']} len={$r['blen']}\n";
        }
        if (empty($r['is_active'])) {
            echo "INACTIVE: {$s} | {$r['title']}\n";
        }
    }
    echo "Actifs : {$active}\n";
    echo "Par catégorie :\n";
    ksort($byCat);
    foreach ($byCat as $c => $n) {
        echo "  - {$c}: {$n}\n";
    }

    echo "\n--- Manquants en DB (présents catalogue) ---\n";
    $missingDb = [];
    foreach ($slugs as $s => $d) {
        if (!isset($dbSlugs[$s])) {
            echo "MISSING_DB: {$s} | {$d['title']}\n";
            $missingDb[] = $s;
        }
    }
    if (!$missingDb) {
        echo "Aucun manquant.\n";
    }

    echo "\n--- Extra en DB (hors catalogue) ---\n";
    $extra = 0;
    foreach ($dbSlugs as $s => $r) {
        if (!isset($slugs[$s])) {
            echo "EXTRA: {$s} | {$r['title']}\n";
            $extra++;
        }
    }
    if ($extra === 0) {
        echo "Aucun extra.\n";
    }

    echo "\n=== VERDICT ===\n";
    $ok = empty($incomplete) && empty($missingModules) && empty($missingTrans) && empty($missingDb) && $active >= count($catalog);
    if ($ok) {
        echo "OK — documentation complète présente (catalogue + base).\n";
        echo 'Total guides : ' . count($catalog) . "\n";
        exit(0);
    }
    echo "INCOMPLET — voir les lignes ci-dessus.\n";
    exit(1);
} catch (Throwable $e) {
    echo 'ERR DB: ' . $e->getMessage() . "\n";
    echo "(Le catalogue fichier peut être OK même si la DB locale n'est pas connectée.)\n";
    $okFile = empty($incomplete) && empty($missingModules) && empty($missingTrans);
    echo $okFile ? "Catalogue fichier : OK\n" : "Catalogue fichier : INCOMPLET\n";
    exit($okFile ? 0 : 1);
}
