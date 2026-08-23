<?php
/**
 * Sitemap XML dynamique (pages + articles publiés)
 */
header('Content-Type: application/xml; charset=UTF-8');
require_once __DIR__ . '/config/site_helper.php';
require_once __DIR__ . '/config/site_content.php';
$app = require __DIR__ . '/config/app.php';
$base = rtrim($app['base_url'] ?? 'https://imsystem.cd', '/');

$urls = [
    ['loc' => $base . '/', 'priority' => '1.0', 'changefreq' => 'weekly'],
    ['loc' => $base . sitePublicPath('produit'), 'priority' => '0.9', 'changefreq' => 'monthly'],
    ['loc' => $base . sitePublicPath('tarifs'), 'priority' => '0.9', 'changefreq' => 'monthly'],
    ['loc' => $base . sitePublicPath('entreprise'), 'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => $base . sitePublicPath('demo'), 'priority' => '0.9', 'changefreq' => 'monthly'],
    ['loc' => $base . sitePublicPath('mentions-legales'), 'priority' => '0.3', 'changefreq' => 'yearly'],
    ['loc' => $base . sitePublicPath('politique-confidentialite'), 'priority' => '0.3', 'changefreq' => 'yearly'],
];

try {
    $db = siteGetDb();
    siteEnsureContentTables($db);
    $rows = siteGetUpdates($db, true, 50, false);
    foreach ($rows as $r) {
        $id = (int)($r['id'] ?? 0);
        if ($id <= 0) {
            continue;
        }
        $urls[] = [
            'loc' => $base . '/article/' . $id,
            'priority' => '0.7',
            'changefreq' => 'monthly',
            'lastmod' => !empty($r['date']) ? substr((string)$r['date'], 0, 10) : null,
        ];
    }
} catch (Throwable $e) {
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1) . "</loc>\n";
    if (!empty($u['lastmod'])) {
        echo '    <lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1) . "</lastmod>\n";
    }
    echo '    <changefreq>' . htmlspecialchars($u['changefreq'], ENT_XML1) . "</changefreq>\n";
    echo '    <priority>' . htmlspecialchars($u['priority'], ENT_XML1) . "</priority>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";
