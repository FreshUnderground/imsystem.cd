<?php
/**
 * GET /api/get_licence_erp_url.php?licence_key=XXX
 * Retourne l'URL ERP partagée pour une licence (Flutter sync).
 */
require_once __DIR__ . '/../config/site_helper.php';
require_once __DIR__ . '/../config/licence.php';

siteLicenceCorsHeaders();
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use GET.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$licenceKey = trim((string)($_GET['licence_key'] ?? $_SERVER['HTTP_X_LICENCE_KEY'] ?? ''));
if ($licenceKey === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'licence_key requis'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $db = siteGetDb();
    siteEnsureLicenceTables($db);
    $licence = siteLicenceByKey($db, $licenceKey);
    if (!$licence) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Licence introuvable'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (($licence['status'] ?? '') !== 'active') {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Licence non active',
            'status' => $licence['status'] ?? '',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $erpUrl = siteLicenceNormalizeErpApiUrl($licence['erp_api_url'] ?? '');
    echo json_encode([
        'success' => true,
        'data' => [
            'licence_key' => $licenceKey,
            'client_name' => $licence['client_name'] ?? '',
            'database_name' => $licence['database_name'] ?? '',
            'erp_api_url' => $erpUrl !== '' ? $erpUrl : null,
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('get_licence_erp_url: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur'], JSON_UNESCAPED_UNICODE);
}
