<?php
/**
 * POST /api/set_licence_erp_url.php
 * Body JSON: { "licence_key": "...", "erp_api_url": "https://.../real_db_apis" }
 * Publie l'URL ERP pour tous les appareils de la licence (Flutter admin).
 */
require_once __DIR__ . '/../config/site_helper.php';
require_once __DIR__ . '/../config/licence.php';

siteLicenceCorsHeaders();
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$licenceKey = trim((string)($data['licence_key'] ?? $_SERVER['HTTP_X_LICENCE_KEY'] ?? ''));
$erpUrl = siteLicenceNormalizeErpApiUrl($data['erp_api_url'] ?? '');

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
        echo json_encode(['success' => false, 'message' => 'Licence non active'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $value = null;
    if ($erpUrl !== '') {
        $value = siteLicenceResolveErpApiUrl($erpUrl, true);
    }

    $db->prepare('UPDATE tlicence SET erp_api_url = ? WHERE id = ?')
        ->execute([$value, (int)$licence['id']]);

    echo json_encode([
        'success' => true,
        'message' => $value
            ? 'URL API ERP enregistrée pour cette licence'
            : 'URL API ERP réinitialisée',
        'data' => [
            'licence_key' => $licenceKey,
            'erp_api_url' => $value,
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('set_licence_erp_url: ' . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
