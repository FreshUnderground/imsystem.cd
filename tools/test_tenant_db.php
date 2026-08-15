<?php
require_once __DIR__ . "/../config/env.php";
require_once __DIR__ . "/../config/licence_provision.php";
$cfg = siteTenantDbConfig();
echo "user={$cfg["user"]} host={$cfg["host"]}\n";
try {
  $pdo = siteTenantAdminPdo();
  echo "CONNECT=OK\n";
  $q = siteLicenceSqlQuoteIdent("ims_provision_probe");
  $pdo->exec("CREATE DATABASE IF NOT EXISTS {$q} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
  siteLicenceGrantOnTenantDatabase($pdo, "ims_provision_probe", $cfg);
  $pdo->exec("USE {$q}");
  echo "USE=OK\n";
  $pdo->exec("DROP DATABASE IF EXISTS {$q}");
  echo "RESULT=SUCCESS (imsystem only)\n";
} catch (Throwable $e) {
  echo "FAIL: ".$e->getMessage()."\n";
  exit(1);
}
