<?php
/**
 * Aligne tarifs / packs DB : suivi & maintenance = 2 $/mois, payé 20 $/an.
 */
require __DIR__ . '/../config/site_helper.php';

$db = siteGetDb();
siteEnsureContentTables($db);
siteMigratePricingPackModules($db);

$monthly = '2 $';
$monthlySector = '2 $/mois';
$n1 = $db->exec('UPDATE t_site_pricing_packs SET monthly_text = ' . $db->quote($monthly));
$n2 = $db->exec('UPDATE t_site_pricing_tiers SET monthly_text = ' . $db->quote($monthly));
$n3 = $db->exec('UPDATE t_site_sectors SET monthly = ' . $db->quote($monthlySector));

$rows = $db->query('SELECT id, features_json, description FROM t_site_pricing_tiers')->fetchAll(PDO::FETCH_ASSOC);
$upd = $db->prepare('UPDATE t_site_pricing_tiers SET features_json=?, description=? WHERE id=?');
foreach ($rows as $r) {
    $feats = json_decode((string)$r['features_json'], true);
    if (!is_array($feats)) {
        $feats = [];
    }
    $feats = array_values(array_filter($feats, static function ($f) {
        $f = mb_strtolower((string)$f);
        return !str_contains($f, '$/mois')
            && !str_contains($f, 'abonnement')
            && !str_contains($f, 'suivi')
            && !str_contains($f, 'paiement annuel')
            && !str_contains($f, '$/an');
    }));
    $feats[] = 'Suivi & maintenance : 2 $/mois';
    $feats[] = 'Paiement annuel (20 $/an)';
    $desc = (string)$r['description'];
    if (!str_contains(mb_strtolower($desc), 'usd')) {
        $desc = trim($desc . (str_ends_with(trim($desc), '.') ? '' : '.') . ' Licence en USD.');
    }
    $upd->execute([json_encode($feats, JSON_UNESCAPED_UNICODE), $desc, (int)$r['id']]);
}

$payload = json_encode([
    'basique_license' => '300 $ – 800 $',
    'basique_year' => '2 $/mois (20 $/an)',
    'pro_license' => '500 $ – 2 000 $',
    'pro_year' => '2 $/mois (20 $/an)',
    'from_year' => '2 $/mois',
], JSON_UNESCAPED_UNICODE);
$db->prepare('INSERT INTO t_site_content_blocks (block_key, payload_json) VALUES (?,?) ON DUPLICATE KEY UPDATE payload_json=VALUES(payload_json)')
    ->execute(['api_pricing', $payload]);

$db->exec("UPDATE t_site_faq SET answer = REPLACE(answer, '3 $/mois', '2 $/mois')");
$db->exec("UPDATE t_site_faq SET answer = REPLACE(answer, '36 $/an', '20 $/an')");
$db->exec("UPDATE t_site_updates SET summary = REPLACE(summary, '3 $/mois', '2 $/mois')");
$db->exec("UPDATE t_site_updates SET body = REPLACE(body, '3 $/mois', '2 $/mois')");
$db->exec("UPDATE t_site_updates SET summary = REPLACE(summary, '36 $/an', '20 $/an')");
$db->exec("UPDATE t_site_updates SET body = REPLACE(body, '36 $/an', '20 $/an')");
$db->exec("UPDATE t_site_updates SET summary = REPLACE(summary, 'payé annuellement', '20 $/an')");

echo "Packs monthly updated: {$n1}\n";
echo "Tiers monthly updated: {$n2}\n";
echo "Sectors monthly updated: {$n3}\n";
echo "OK — suivi & maintenance = 2 $/mois (20 $/an).\n";
