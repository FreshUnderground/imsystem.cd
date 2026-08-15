<?php
/**
 * API feedback app Flutter → CRM admin
 * POST JSON: licence_key, message, severity?, context?
 * Auth: header X-Feedback-Token = APP_FEEDBACK_TOKEN (.env)
 *   ou licence_key valide (active) si le token n'est pas configuré.
 */
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

require_once __DIR__ . '/../config/site_helper.php';
require_once __DIR__ . '/../config/crm.php';
require_once __DIR__ . '/../config/licence.php';
$app = require __DIR__ . '/../config/app.php';

if (!siteRateLimit('app_feedback', 60, 600)) {
    siteJsonError('Trop de requêtes.', 429);
}

$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$licenceKey = strtoupper(trim((string)($data['licence_key'] ?? '')));
$message = trim((string)($data['message'] ?? ''));
$severity = strtolower(trim((string)($data['severity'] ?? 'error')));
$context = $data['context'] ?? null;

if ($message === '') {
    siteJsonError('message obligatoire.', 400);
}
if (!in_array($severity, ['info', 'warning', 'error', 'critical'], true)) {
    $severity = 'error';
}

$tokenExpected = trim((string)siteEnv('APP_FEEDBACK_TOKEN', ''));
$tokenGot = trim((string)($_SERVER['HTTP_X_FEEDBACK_TOKEN'] ?? $data['token'] ?? ''));

try {
    $db = siteGetDb();
    crmEnsureTables($db);
    siteEnsureLicenceTables($db);

    $licenceId = null;
    $authOk = false;

    if ($tokenExpected !== '' && $tokenGot !== '' && hash_equals($tokenExpected, $tokenGot)) {
        $authOk = true;
    }

    if ($licenceKey !== '') {
        $stmt = $db->prepare('SELECT id, status FROM tlicence WHERE licence_key=? LIMIT 1');
        $stmt->execute([$licenceKey]);
        $lic = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($lic && in_array(($lic['status'] ?? ''), ['active', 'expired'], true)) {
            $licenceId = (int)$lic['id'];
            $authOk = true;
        }
    }

    if (!$authOk) {
        siteJsonError('Non autorisé. Fournissez X-Feedback-Token ou une licence_key valide.', 401);
    }

    $contextJson = null;
    if ($context !== null) {
        $contextJson = is_string($context) ? $context : json_encode($context, JSON_UNESCAPED_UNICODE);
    }

    $db->prepare('INSERT INTO t_crm_feedback (licence_id, licence_key, severity, message, context_json, statut) VALUES (?,?,?,?,?,?)')
        ->execute([$licenceId, $licenceKey !== '' ? $licenceKey : null, $severity, $message, $contextJson, 'nouveau']);

    echo json_encode([
        'success' => true,
        'id' => (int)$db->lastInsertId(),
        'message' => 'Feedback enregistré',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    siteJsonError('Erreur serveur.', 500);
}
