<?php
require dirname(__DIR__) . '/config/site_helper.php';
try {
    $db = siteGetDb();
    siteEnsureContentTables($db);
    $n = siteInstallFullDocs($db, false);
    $c = (int)$db->query('SELECT COUNT(*) FROM t_site_docs WHERE is_active=1')->fetchColumn();
    echo "Synced={$n} ActiveDocs={$c}\n";
    foreach ($db->query('SELECT category, COUNT(*) c FROM t_site_docs GROUP BY category ORDER BY category')->fetchAll(PDO::FETCH_ASSOC) as $r) {
        echo $r['category'] . ': ' . $r['c'] . "\n";
    }
} catch (Throwable $e) {
    echo 'ERR: ' . $e->getMessage() . "\n";
}
