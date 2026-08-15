<?php
/**
 * GET /api/licence_modules.php?licence_key=XXXX-XXXX-XXXX
 */
require_once __DIR__ . '/../config/site_helper.php';
require_once __DIR__ . '/../config/licence.php';

siteLicenceCorsHeaders();
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed. Use GET.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$key = trim((string)($_GET['licence_key'] ?? ''));
if ($key === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'licence_key parameter required'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $db = siteGetDb();
    $modules = siteLicenceModuleCodes($db, $key);
    echo json_encode([
        'success' => true,
        'licence_key' => $key,
        'modules' => $modules,
        'count' => count($modules),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('licence_modules: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error'], JSON_UNESCAPED_UNICODE);
}
