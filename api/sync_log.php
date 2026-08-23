<?php
/**
 * POST /api/sync_log.php — journal sync app (fire-and-forget, optionnel).
 */
require_once __DIR__ . '/../config/site_helper.php';
require_once __DIR__ . '/../config/crm.php';

siteLicenceCorsHeaders();
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

try {
    if (!siteRateLimit('sync_log', 80, 600)) {
        echo json_encode(['success' => true, 'skipped' => 'rate_limit'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $licenceKey = trim((string)($data['licence_key'] ?? ''));
    if ($licenceKey !== '') {
        $db = siteGetDb();
        crmEnsureTables($db);
        $auth = crmAuthAppRequest($db, $data);
        if ($auth['ok'] && !empty($auth['licence_id'])) {
            $payload = is_array($data['data'] ?? null) ? $data['data'] : [];
            $payload['action'] = (string)($data['action'] ?? '');
            $payload['module'] = (string)($data['module'] ?? 'system');
            crmLogSyncEvent(
                $db,
                (int)$auth['licence_id'],
                null,
                'data',
                'ok',
                'Sync log: ' . ($payload['action'] ?: 'event'),
                $payload,
                null,
                (string)($payload['module'] ?? 'system')
            );
        }
    }

    echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
}
