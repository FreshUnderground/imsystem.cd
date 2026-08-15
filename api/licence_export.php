<?php
/**
 * Export JSON des licences (pour migrer vers un autre serveur).
 * GET/POST /api/licence_export.php?token=…
 * Auth : LICENCE_EXPORT_TOKEN (.env) via query, header X-Export-Token, ou body token.
 */
require_once __DIR__ . '/../config/site_helper.php';
require_once __DIR__ . '/../config/licence_import.php';

siteLicenceCorsHeaders();
header('Content-Type: application/json; charset=utf-8');

if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true)) {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

$expected = siteLicenceExportToken();
if ($expected === '') {
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'message' => 'Export désactivé : définir LICENCE_EXPORT_TOKEN dans .env',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
$body = json_decode((string)$raw, true);
if (!is_array($body)) {
    $body = $_POST;
}
$got = trim((string)(
    $_SERVER['HTTP_X_EXPORT_TOKEN']
    ?? $_GET['token']
    ?? $body['token']
    ?? ''
));

if ($got === '' || !hash_equals($expected, $got)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Token export invalide'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!siteRateLimit('licence_export', 20, 600)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Trop de requêtes'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $db = siteGetDb();
    $payload = siteLicenceBuildExportPayload($db);
    $payload['success'] = true;
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur export'], JSON_UNESCAPED_UNICODE);
}
