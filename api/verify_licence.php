<?php
/**
 * POST /api/verify_licence.php
 * Compatible ERP Flutter IM-SYSTEM — domaine imsystem.cd
 */
require_once __DIR__ . '/../config/site_helper.php';
require_once __DIR__ . '/../config/licence.php';

siteLicenceCorsHeaders();
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Use POST.',
        'timestamp' => date('Y-m-d H:i:s'),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$licenceKey = (string)($data['licence_key'] ?? '');
$pcIdentifier = (string)($data['pc_identifier'] ?? '');
$pcName = (string)($data['pc_name'] ?? 'PC Inconnu');

try {
    if (!siteRateLimit('verify_licence', 60, 60)) {
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => 'Trop de tentatives. Réessayez dans une minute.',
            'timestamp' => date('Y-m-d H:i:s'),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $db = siteGetDb();
    siteEnsureLicenceTables($db);
    $result = siteLicenceVerify($db, $licenceKey, $pcIdentifier, $pcName);
    http_response_code((int)$result['http']);
    echo json_encode($result['payload'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    error_log('verify_licence: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur interne de vérification licence.',
        'timestamp' => date('Y-m-d H:i:s'),
    ], JSON_UNESCAPED_UNICODE);
}
