<?php
error_reporting(E_ALL);
ini_set("display_errors", "1");
$_SERVER["HTTP_HOST"] = "imsystem.test";
require "c:/laragon/www/imsystem/config/database.php";
require "c:/laragon/www/imsystem/config/admin_auth.php";
require "c:/laragon/www/imsystem/config/tenant_dashboard.php";
$db = siteGetDb();
crmEnsureTables($db);
$clients = $db->query("SELECT id, name, database_name, licence_id FROM t_crm_clients ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
echo "CLIENTS:\n";
print_r($clients);
$id = (int)($clients[0]["id"] ?? 0);
if ($id < 1) { echo "NO CLIENT\n"; exit(1); }
echo "Building dashboard for id=$id ...\n";
$payload = tenantDashboardBuildForClient($db, $id, date("Y-m-01"), date("Y-m-d"), "overview");
echo "ok=" . var_export($payload["ok"], true) . "\n";
echo "error=" . var_export($payload["error"] ?? null, true) . "\n";
echo "message=" . var_export($payload["message"] ?? null, true) . "\n";
echo "source=" . ($payload["source"] ?? "") . "\n";
echo "db=" . ($payload["client"]["database_name"] ?? "") . "\n";
echo "kpis=" . count($payload["kpis"] ?? []) . "\n";
$json = json_encode($payload, JSON_UNESCAPED_UNICODE);
echo "json_len=" . strlen((string)$json) . " json_err=" . json_last_error_msg() . "\n";
if ($json === false) { echo "JSON FAIL\n"; }
else { echo substr($json, 0, 400) . "\n"; }
