<?php
/**
 * Bug app Flutter -> t_crm_app_bugs (+ ticket) via siteGetDb() = BD principale licences.
 * N'ouvre JAMAIS de BD tenant ERP.
 * Champs: licence, client, ou/quand/pourquoi/comment, cicursale, user, statut.
 * Detection bug general (meme empreinte sur plusieurs licences) => version_requise.
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Feedback-Token, Accept');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Methode non autorisee']);
    exit;
}

require_once __DIR__ . '/../config/site_helper.php';
require_once __DIR__ . '/../config/crm.php';
require_once __DIR__ . '/../config/licence.php';

$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
if (!is_array($data)) { $data = $_POST; }

$message = trim((string)($data['message'] ?? ''));
$severity = strtolower(trim((string)($data['severity'] ?? 'error')));
$module = trim((string)($data['module'] ?? 'general'));
$technique = $data['technique'] ?? [];
if (!is_array($technique)) { $technique = []; }
$context = $data['context'] ?? [];
if (!is_array($context)) { $context = is_string($context) ? ['raw' => $context] : []; }

if ($message === '') { siteJsonError('message obligatoire.', 400); }
if (!in_array($severity, ['info', 'warning', 'error', 'critical'], true)) { $severity = 'error'; }

$createTicket = array_key_exists('create_ticket', $data)
    ? !empty($data['create_ticket'])
    : in_array($severity, ['error', 'critical'], true);

try {
    if (!siteRateLimit('app_bug_report', 40, 60)) { siteJsonError('Trop de requetes.', 429); }
    $db = siteGetDb();
    crmEnsureTables($db);
    $auth = crmAuthAppRequest($db, $data);
    if (!$auth['ok']) {
        siteJsonError('Non autorise. Fournissez X-Feedback-Token ou une licence_key valide.', 401);
    }

    $licenceId = $auth['licence_id'];
    $licenceKey = $auth['licence_key'];
    $userLogin = trim((string)($technique['qui'] ?? $data['user_login'] ?? $context['user_login'] ?? ''));
    $cicursale = trim((string)($technique['cicursale'] ?? $data['cicursale'] ?? $context['cicursale'] ?? ''));
    $ou = trim((string)($technique['ou'] ?? $module));
    $pourquoi = trim((string)($technique['pourquoi'] ?? $message));
    $comment = trim((string)($technique['comment'] ?? ''));
    $quand = trim((string)($technique['quand'] ?? date('Y-m-d H:i:s')));
    $appVersion = trim((string)($technique['app_version'] ?? $context['app_version'] ?? ''));
    $platform = trim((string)($technique['platform'] ?? $context['platform'] ?? ''));

    $fullContext = array_merge($context, [
        'technique' => array_merge($technique, [
            'ou' => $ou, 'quand' => $quand, 'pourquoi' => $pourquoi, 'comment' => $comment,
            'qui' => $userLogin, 'cicursale' => $cicursale,
        ]),
        'module' => $module,
        'reported_at' => date('c'),
        'storage' => 'crm_site_db_only',
    ]);
    $contextJson = json_encode($fullContext, JSON_UNESCAPED_UNICODE);

    // Legacy feedback (compat admin ancien)
    $db->prepare(
        'INSERT INTO t_crm_feedback (licence_id, licence_key, user_login, cicursale, severity, module, message, context_json, statut)
         VALUES (?,?,?,?,?,?,?,?,?)'
    )->execute([
        $licenceId,
        $licenceKey !== '' ? $licenceKey : null,
        $userLogin !== '' ? $userLogin : null,
        $cicursale !== '' ? $cicursale : null,
        $severity,
        $module !== '' ? $module : null,
        $message,
        $contextJson,
        'nouveau',
    ]);
    $feedbackId = (int)$db->lastInsertId();

    $bug = crmInsertAppBug($db, [
        'licence_id' => $licenceId,
        'licence_key' => $licenceKey,
        'message' => $message,
        'module' => $module,
        'severity' => $severity,
        'ou' => $ou,
        'quand' => $quand,
        'pourquoi' => $pourquoi,
        'comment' => $comment,
        'cicursale' => $cicursale,
        'user_login' => $userLogin,
        'app_version' => $appVersion,
        'platform' => $platform,
        'context_json' => $contextJson,
    ]);

    $ticket = null;
    if ($createTicket) {
        $desc = $message . "\n\n" . crmFormatTechniqueBlock([
            'ou' => $ou, 'quand' => $quand, 'pourquoi' => $pourquoi, 'comment' => $comment,
            'qui' => $userLogin, 'cicursale' => $cicursale, 'app_version' => $appVersion, 'platform' => $platform,
        ]);
        $desc .= "\n\nClient: " . ($bug['client_name'] ?? '-') . "\nLicence: " . $licenceKey;
        if (!empty($bug['is_general'])) {
            $desc .= "\n\n*** BUG GENERAL *** vu sur " . (int)$bug['licence_count'] . " licences — envisager une mise a jour de version app.";
        }
        $priorite = $severity === 'critical' ? 'urgente' : ($severity === 'error' ? 'haute' : 'normale');
        if (!empty($bug['is_general'])) { $priorite = 'urgente'; }
        $sujet = (!empty($bug['is_general']) ? '[GENERAL] ' : '[BUG] ') . strtoupper($module ?: 'APP') . ' ' . mb_substr($message, 0, 90);
        $ticket = crmCreateMaintenanceTicket($db, [
            'licence_id' => $licenceId,
            'client_id' => $bug['client_id'] ?? null,
            'sujet' => $sujet,
            'description' => $desc,
            'priorite' => $priorite,
            'source' => 'app_bug',
            'module' => $module,
            'feedback_id' => $feedbackId,
            'a_valider' => true,
        ]);
        if (!empty($ticket['ticket_id'])) {
            $db->prepare('UPDATE t_crm_app_bugs SET ticket_id=? WHERE id=?')->execute([(int)$ticket['ticket_id'], (int)$bug['bug_id']]);
        }
    }

    echo json_encode([
        'success' => true,
        'bug_id' => $bug['bug_id'],
        'feedback_id' => $feedbackId,
        'ticket_id' => $ticket['ticket_id'] ?? null,
        'validation_statut' => $ticket['validation_statut'] ?? null,
        'client_name' => $bug['client_name'] ?? null,
        'is_general' => !empty($bug['is_general']),
        'general_licence_count' => (int)($bug['licence_count'] ?? 1),
        'storage' => 'crm_site_db_only',
        'message' => !empty($bug['is_general'])
            ? 'Bug GENERAL (plusieurs licences) — ticket a traiter + envisager maj version'
            : ($ticket ? 'Bug enregistre — ticket #' . $ticket['ticket_id'] : 'Bug enregistre'),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('app_bug_report: ' . $e->getMessage());
    siteJsonError(siteIsLocal() ? ('Erreur serveur: ' . $e->getMessage()) : 'Erreur serveur.', 500);
}
