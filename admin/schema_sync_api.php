<?php
/**
 * API admin JSON — sync schéma universel (step1/2/backup/apply)
 * POST JSON: { "step": "list"|"analyze"|"backup"|"apply", "database_name": optional }
 */
session_start();
require_once __DIR__ . '/../config/site_helper.php';
require_once __DIR__ . '/../config/licence_schema_sync.php';

header('Content-Type: application/json; charset=utf-8');

function schemaSyncJson(array $payload, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

if (empty($_SESSION['imsystem_admin'])) {
    schemaSyncJson(['success' => false, 'message' => 'Non authentifié'], 401);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    schemaSyncJson(['success' => false, 'message' => 'Use POST'], 405);
}

try {
    siteRequireCsrf();
} catch (Throwable $e) {
    schemaSyncJson(['success' => false, 'message' => $e->getMessage()], 403);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$step = strtolower(trim((string)($data['step'] ?? '')));
$onlyDb = trim((string)($data['database_name'] ?? ''));
$onlyDb = $onlyDb !== '' ? $onlyDb : null;

try {
    $db = siteGetDb();
    siteEnsureLicenceTables($db);

    if ($step === 'list' || $step === 'step1') {
        $out = siteLicenceSyncStep1List($db);
        schemaSyncJson($out, !empty($out['success']) ? 200 : 404);
    }

    if ($step === 'analyze' || $step === 'step2') {
        schemaSyncJson(siteLicenceSyncStep2Analyze($db, $onlyDb));
    }

    if ($step === 'backup' || $step === 'step3a') {
        schemaSyncJson(siteLicenceSyncStep3Backup($db, $onlyDb));
    }

    if ($step === 'apply' || $step === 'step3b') {
        schemaSyncJson(siteLicenceSyncStep3Apply($db, $onlyDb));
    }

    schemaSyncJson(['success' => false, 'message' => 'step invalide (list|analyze|backup|apply)'], 400);
} catch (Throwable $e) {
    schemaSyncJson(['success' => false, 'message' => $e->getMessage()], 500);
}
