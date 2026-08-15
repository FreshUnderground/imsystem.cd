<?php
require_once __DIR__ . '/config/env.php';
require_once __DIR__ . '/config/security.php';
siteRequireLocalOrAbort('seed_samples.php');
error_reporting(E_ALL);
ini_set('display_errors', '1');
require_once __DIR__ . '/config/site_helper.php';
$cfg = require __DIR__ . '/config/database.php';
$isCli = PHP_SAPI === 'cli';
function out($msg) { global $isCli; echo $isCli ? $msg . PHP_EOL : '<p>' . htmlspecialchars($msg) . '</p>'; }
try {
    $dsn = sprintf('mysql:host=%s;port=%s;charset=%s', $cfg['host'], $cfg['port'], $cfg['charset']);
    $pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$cfg['dbname']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$cfg['dbname']}`");
    siteSeedData($pdo);
    if (!$isCli) echo '<!DOCTYPE html><html><head><meta charset=UTF-8><title>Seed</title></head><body style="font-family:sans-serif;padding:24px"><h1>Donnees samples OK</h1>';
    out('Base ' . $cfg['dbname'] . ' prete.');
    $tables = ['t_site_trusted_clients','t_site_showcase_clients','t_site_stats','t_site_faq','t_site_team_members','t_site_partner_logos'];
    foreach ($tables as $t) { out($t . ': ' . $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn()); }
    if (!$isCli) echo '<p><a href="/">Voir le site</a></p></body></html>';
} catch (Throwable $e) {
    out('ERREUR: ' . $e->getMessage());
}
