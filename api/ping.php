<?php
/**
 * GET /api/ping.php — test connectivité (sans MySQL).
 */
require_once __DIR__ . '/../config/site_helper.php';

siteLicenceCorsHeaders();
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'success' => true,
    'status' => 'ok',
    'service' => 'imsystem-licence-api',
    'timestamp' => date('c'),
], JSON_UNESCAPED_UNICODE);
