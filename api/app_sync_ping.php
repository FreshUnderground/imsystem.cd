<?php
/**
 * Heartbeat / resultat de synchronisation app Flutter → journal CRM.
 *
 * ISOLATION SERVEURS / BD:
 * - Ecrit UNIQUEMENT dans la BD site (siteGetDb) : t_crm_sync_events, t_crm_tickets, tlicence.
 * - N'ouvre JAMAIS une BD tenant ERP.
 * - Lien metier = licence_key. En echec: ticket maintenance a valider.
 *
 * POST JSON: licence_key, type, status, message, module, user_login, payload, create_ticket?
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Feedback-Token, Accept');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Methode non autorisee']);
    exit;
}

require_once __DIR__ . '/../config/site_helper.php';
require_once __DIR__ . '/../config/crm.php';
require_once __DIR__ . '/../config/licence.php';

if (!siteRateLimit('app_sync_ping', 120, 600)) {
    siteJsonError('Trop de requetes.', 429);
}

$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$type = strtolower(trim((string)($data['type'] ?? 'app')));
$message = trim((string)($data['message'] ?? 'App sync ping'));
$payload = $data['payload'] ?? [];
if (!is_array($payload)) {
    $payload = ['raw' => $payload];
}
$statusIn = strtolower(trim((string)($data['status'] ?? $data['statut'] ?? ($payload['status'] ?? 'ok'))));
$module = trim((string)($data['module'] ?? $payload['module'] ?? 'synchronisation'));
$userLogin = trim((string)($data['user_login'] ?? $payload['user_login'] ?? $payload['user_name'] ?? $payload['qui'] ?? ''));
$cicursale = trim((string)($data['cicursale'] ?? $payload['cicursale'] ?? ''));

if (!in_array($type, ['app', 'data'], true)) {
    $type = 'app';
}

$statut = 'ok';
if (in_array($statusIn, ['error', 'failed', 'fail'], true)) {
    $statut = 'error';
} elseif (in_array($statusIn, ['partial', 'degraded', 'warning', 'pending'], true)) {
    $statut = 'pending';
}

$createTicket = array_key_exists('create_ticket', $data)
    ? !empty($data['create_ticket'])
    : ($statut === 'error');

try {
    // BD SITE uniquement (pas tenant ERP)
    $db = siteGetDb();
    crmEnsureTables($db);
    $auth = crmAuthAppRequest($db, $data);
    if (!$auth['ok']) {
        siteJsonError('Non autorise.', 401);
    }

    $licenceId = $auth['licence_id'];
    $resolved = crmResolveLicenceClient($db, $licenceId, (string)($auth['licence_key'] ?? ''));
    $clientId = $resolved['client_id'] ?? ($licenceId ? crmClientIdForLicence($db, $licenceId) : null);
    $clientName = $resolved['client_name'] ?? null;
    $appVersion = trim((string)($payload['app_version'] ?? $data['app_version'] ?? ''));
    $fpBase = $statut === 'error' ? ((string)($payload['error_message'] ?? $message) . '|' . $module) : '';
    $fingerprint = $fpBase !== '' ? crmBugFingerprint('sync', $fpBase, $module) : null;

    $payload['status'] = $statusIn;
    $payload['module'] = $module;
    $payload['storage'] = 'crm_site_db_only';
    if ($userLogin !== '') {
        $payload['qui'] = $userLogin;
        $payload['user_login'] = $userLogin;
    }
    if ($cicursale !== '') {
        $payload['cicursale'] = $cicursale;
    }
    if (empty($payload['quand'])) {
        $payload['quand'] = date('Y-m-d H:i:s');
    }

    if ($message === '' || $message === 'App sync ping') {
        if ($statut === 'error') {
            $message = 'Echec synchronisation' . ($module ? " — $module" : '');
            if (!empty($payload['error_message'])) {
                $message .= ' : ' . mb_substr((string)$payload['error_message'], 0, 180);
            }
        } elseif ($statut === 'pending') {
            $message = 'Synchronisation partielle' . ($module ? " — $module" : '');
        } else {
            $message = 'Synchronisation OK' . ($module ? " — $module" : '');
            if ($userLogin !== '') {
                $message .= " par $userLogin";
            }
        }
    }

    $syncId = crmLogSyncEvent(
        $db,
        $licenceId,
        $clientId,
        $type,
        $statut,
        $message,
        $payload,
        $userLogin !== '' ? $userLogin : null,
        $module !== '' ? $module : null,
        $clientName,
        $cicursale !== '' ? $cicursale : null,
        $fingerprint,
        $appVersion !== '' ? $appVersion : null
    );

    $ticket = null;
    $gen = ['is_general' => false, 'licence_count' => 0];
    if ($statut === 'error' && $fingerprint) {
        $gen = crmMarkGeneralSync($db, $fingerprint);
    }

    if ($createTicket && $statut === 'error') {
        $tech = [
            'ou' => 'Synchronisation / ' . $module,
            'quand' => $payload['quand'] ?? date('Y-m-d H:i:s'),
            'pourquoi' => (string)($payload['error_message'] ?? $message),
            'comment' => 'Relancer la sync depuis Diagnostics. Verifier file tsync_queue, reseau, licence. CRM et ERP = serveurs/BD separes.',
            'qui' => $userLogin,
            'cicursale' => $cicursale,
            'app_version' => (string)($payload['app_version'] ?? ''),
            'platform' => (string)($payload['platform'] ?? ''),
            'action' => (string)($payload['action'] ?? 'sync_full'),
            'entity' => (string)($payload['entity'] ?? ''),
        ];
        $desc = $message . "\n\n" . crmFormatTechniqueBlock($tech);
        $desc .= "\n\nSync event #$syncId\nPayload:\n" . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $ticket = crmCreateMaintenanceTicket($db, [
            'licence_id' => $licenceId,
            'client_id' => $clientId,
            'sujet' => (!empty($gen['is_general']) ? '[SYNC GENERAL] ' : '[SYNC] ') . mb_substr($message, 0, 110),
            'description' => $desc,
            'priorite' => 'haute',
            'source' => 'app_sync',
            'module' => $module,
            'sync_event_id' => $syncId,
            'a_valider' => true,
        ]);
    }

    echo json_encode([
        'success' => true,
        'sync_event_id' => $syncId,
        'statut' => $statut,
        'client_id' => $clientId,
        'ticket_id' => $ticket['ticket_id'] ?? null,
        'client_name' => $clientName,
        'is_general' => !empty($gen['is_general']),
        'general_licence_count' => (int)($gen['licence_count'] ?? 0),
        'validation_statut' => $ticket['validation_statut'] ?? null,
        'storage' => 'crm_site_db_only',
        'message' => $ticket
            ? 'Sync en echec journalisee — ticket #' . $ticket['ticket_id'] . ' a valider apres correction'
            : 'Sync enregistree',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    siteJsonError('Erreur serveur: ' . $e->getMessage(), 500);
}