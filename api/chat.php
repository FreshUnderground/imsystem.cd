<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Methode non autorisee']);
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/site_helper.php';
require_once __DIR__ . '/../config/chat_kb.php';
$app = require __DIR__ . '/../config/app.php';

if (siteHoneypotTriggered()) {
    echo json_encode(['success' => true, 'session_id' => 'ok', 'text' => 'Merci !', 'suggestions' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!siteVerifyCsrf()) {
    siteJsonError('Jeton de securite invalide. Rechargez la page.', 403);
}

if (!siteRateLimit('chat', 40, 600)) {
    siteJsonError('Trop de messages. Reessayez dans quelques minutes.', 429);
}

$action = $_POST['action'] ?? 'message';
$sessionId = preg_replace('/[^a-zA-Z0-9_-]/', '', substr((string)($_POST['session_id'] ?? ''), 0, 64));
if ($sessionId === '') {
    $sessionId = 's_' . bin2hex(random_bytes(8));
}

try {
    $db = siteGetDb();
    siteEnsureTables($db);
    siteEnsureChatTables($db);

    if ($action === 'lead') {
        if (!siteRateLimit('chat_lead', 5, 600)) {
            siteJsonError('Trop de demandes. Reessayez plus tard.', 429);
        }
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $message = trim($_POST['message'] ?? 'Demande via chat en ligne');
        if ($fullName === '' || $email === '') {
            siteJsonError('Nom et email requis.', 400);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            siteJsonError('Email invalide.', 400);
        }
        $stmt = $db->prepare(
            'INSERT INTO t_site_contact_messages (full_name, email, phone, company, subject, message, lead_status) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$fullName, $email, $phone ?: null, null, 'Chat en ligne', $message, 'nouveau']);
        siteSendLeadNotification([
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'company' => '',
            'subject' => 'Chat en ligne',
            'message' => $message,
            'lead_status' => 'nouveau',
        ]);
        siteChatLog($db, $sessionId, 'user', '[Lead] ' . $fullName . ' — ' . $message);
        siteChatLog($db, $sessionId, 'bot', 'Merci ! Un conseiller INVESTEE-GROUP vous contactera rapidement.');
        echo json_encode([
            'success' => true,
            'session_id' => $sessionId,
            'text' => 'Merci ' . $fullName . ' ! Votre demande est enregistree. Nous vous recontactons sous peu au ' . $app['contact_phone'] . '.',
            'suggestions' => ['WhatsApp', 'Tarifs'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $text = trim($_POST['message'] ?? '');
    if ($text === '') {
        siteJsonError('Message vide.', 400);
    }

    siteChatLog($db, $sessionId, 'user', $text);
    $reply = siteChatReply($text, $app, $db);
    siteChatLog($db, $sessionId, 'bot', $reply['text']);

    echo json_encode(array_merge(['success' => true, 'session_id' => $sessionId], $reply), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'text' => 'Service temporairement indisponible. Contactez-nous : ' . $app['contact_email'],
        'suggestions' => ['WhatsApp'],
    ], JSON_UNESCAPED_UNICODE);
}
