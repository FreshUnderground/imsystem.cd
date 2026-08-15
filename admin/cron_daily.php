<?php
/**
 * Rappels quotidiens des tâches ouvertes.
 * HTTP : /admin/cron_daily.php?token=CRON_TOKEN
 * CLI  : php admin/cron_daily.php
 */
require_once __DIR__ . '/../config/site_helper.php';
require_once __DIR__ . '/../config/admin_auth.php';
require_once __DIR__ . '/../config/finance.php';
require_once __DIR__ . '/../config/notifications.php';

$isCli = PHP_SAPI === 'cli';
if (!$isCli) {
    $token = (string)siteEnv('CRON_TOKEN', '');
    $given = (string)($_GET['token'] ?? '');
    if ($token === '' || !hash_equals($token, $given)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Forbidden';
        exit;
    }
}

try {
    $db = siteGetDb();
    adminEnsureAuthTables($db);
    financeEnsureTables($db);
    adminEnsureNotificationTables($db);
    $n = adminGenerateDailyTaskReminders($db);
    $msg = 'OK — ' . $n . ' rappel(s) créé(s) le ' . date('Y-m-d H:i');
    if ($isCli) {
        echo $msg . PHP_EOL;
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo $msg;
    }
} catch (Throwable $e) {
    if ($isCli) {
        fwrite(STDERR, $e->getMessage() . PHP_EOL);
        exit(1);
    }
    http_response_code(500);
    echo 'Erreur';
}
