<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false]);
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/site_helper.php';

if (!siteVerifyCsrf()) {
    siteJsonError('CSRF', 403);
}

if (!siteRateLimit('cta', 60, 600)) {
    echo json_encode(['success' => true]);
    exit;
}

$event = preg_replace('/[^a-zA-Z0-9_-]/', '', substr((string)($_POST['event'] ?? ''), 0, 80));
if ($event === '') {
    siteJsonError('Evenement requis', 400);
}

try {
    $db = siteGetDb();
    siteTrackCta($db, $event);
    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    echo json_encode(['success' => true]);
}
