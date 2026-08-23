<?php
/**
 * GET /api/app_version.php?platform=windows|android|ios|web
 * Vérification de version app Flutter (non bloquant).
 */
require_once __DIR__ . '/../config/site_helper.php';

siteLicenceCorsHeaders();
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

$platform = strtolower(trim((string)($_GET['platform'] ?? 'other')));
$allowed = ['windows', 'android', 'ios', 'web', 'other'];
if (!in_array($platform, $allowed, true)) {
    $platform = 'other';
}

$app = require __DIR__ . '/../config/app.php';
$platformUrl = rtrim((string)($app['platform_url'] ?? 'https://app.imsystem.cd'), '/');

$latest = siteEnv('APP_LATEST_VERSION', '1.0.0');
$force = siteEnv('APP_FORCE_UPDATE', '') === '1';

echo json_encode([
    'success' => true,
    'platform' => $platform,
    'version' => $latest,
    'latest_version' => $latest,
    'download_url' => $platformUrl,
    'release_notes' => siteEnv('APP_RELEASE_NOTES', 'Consultez imsystem.cd pour les nouveautés.'),
    'force_update' => $force,
], JSON_UNESCAPED_UNICODE);
