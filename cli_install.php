<?php
require_once __DIR__ . '/config/env.php';
require_once __DIR__ . '/config/security.php';
siteRequireLocalOrAbort('cli_install.php');
require_once __DIR__ . '/config/site_helper.php';
$cfg = require __DIR__ . '/config/database.php';
$dsn = sprintf('mysql:host=%s;port=%s;charset=%s', $cfg['host'], $cfg['port'], $cfg['charset']);
$pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$cfg['dbname']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$cfg['dbname']}`");
siteSeedData($pdo);
echo "OK: database {$cfg['dbname']} ready\n";
