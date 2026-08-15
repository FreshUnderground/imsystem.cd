<?php
/**
 * API JSON — dashboard de pilotage consultance (admin).
 * GET: client_id, from, to, report_type, cicursale
 */
require_once __DIR__ . '/../config/site_helper.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/admin_auth.php';
require_once __DIR__ . '/../config/tenant_dashboard.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

@set_time_limit(120);
@ini_set('max_execution_time', '120');

if (!adminLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Non authentifié'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!adminCan('crm_reports')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Accès refusé'], JSON_UNESCAPED_UNICODE);
    exit;
}

$clientId = (int)($_GET['client_id'] ?? 0);
$defaultFrom = date('Y-m-d', strtotime('-6 days'));
$from = trim((string)($_GET['from'] ?? $defaultFrom));
$to = trim((string)($_GET['to'] ?? date('Y-m-d')));
$reportType = trim((string)($_GET['report_type'] ?? 'overview'));
$cicursale = trim((string)($_GET['cicursale'] ?? ''));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $from = $defaultFrom;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $to = date('Y-m-d');
}
if ($clientId < 1) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'client_id requis'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $db = siteGetDb();
    crmEnsureTables($db);
    $payload = tenantDashboardBuildForClient($db, $clientId, $from, $to, $reportType, $cicursale !== '' ? $cicursale : null);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
