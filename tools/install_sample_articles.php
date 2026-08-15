<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/site_helper.php';
require_once __DIR__ . '/../config/site_content.php';

$db = siteGetDb();
siteEnsureTables($db);
siteEnsureContentTables($db);

$n = siteInstallSampleArticles($db, true);
echo "Installed {$n} sample articles\n";

$rows = $db->query('SELECT id, title, image_url, show_in_slider, is_active FROM t_site_updates ORDER BY sort_order, id')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo sprintf(
        "#%d slider=%s active=%s | %s | %s\n",
        (int)$r['id'],
        (string)$r['show_in_slider'],
        (string)$r['is_active'],
        (string)$r['image_url'],
        (string)$r['title']
    );
}
