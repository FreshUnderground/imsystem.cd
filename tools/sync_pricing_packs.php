<?php
/**
 * Remplace le catalogue packs détaillés (t_site_pricing_packs)
 * par la liste enrichie de includes/site_data.php.
 */
require __DIR__ . '/../config/site_helper.php';

$db = siteGetDb();
siteEnsureContentTables($db);
siteMigratePricingPackModules($db);

$d = siteDefaultContentArray();
$packs = $d['packs_table'] ?? [];
if (!$packs) {
    fwrite(STDERR, "Aucun pack dans site_data.php\n");
    exit(1);
}

$db->exec('DELETE FROM t_site_pricing_packs');
$st = $db->prepare(
    'INSERT INTO t_site_pricing_packs (pack_name, pack_type, license_text, monthly_text, modules_text, sort_order, is_active)
     VALUES (?,?,?,?,?,?,1)'
);

foreach ($packs as $i => $row) {
    $st->execute([
        $row['pack'],
        $row['type'],
        $row['license'],
        $row['monthly'],
        $row['modules'] ?? '',
        ($i + 1) * 10,
    ]);
    echo sprintf(
        "%d. %s [%s] — %s | %s\n   → %s\n",
        $i + 1,
        $row['pack'],
        $row['type'],
        $row['license'],
        $row['monthly'],
        $row['modules'] ?? ''
    );
}

$count = (int)$db->query('SELECT COUNT(*) FROM t_site_pricing_packs')->fetchColumn();
echo "\nOK — {$count} packs synchronisés (Admin → Contenu → Tarifs).\n";
