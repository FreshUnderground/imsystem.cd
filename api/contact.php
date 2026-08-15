<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/site_helper.php';
$app = require __DIR__ . '/../config/app.php';

if (siteHoneypotTriggered()) {
    echo json_encode(['success' => true, 'message' => 'Merci ! Votre message a été enregistré.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    siteRequireCsrf();
} catch (Throwable $e) {
    siteJsonError('Jeton de sécurité invalide. Rechargez la page.', 403);
}

if (!siteRateLimit('contact', 8, 600)) {
    siteJsonError('Trop de demandes. Réessayez dans quelques minutes.', 429);
}

$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$company = trim($_POST['company'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($fullName === '' || $email === '' || $subject === '' || $message === '') {
    siteJsonError('Veuillez remplir tous les champs obligatoires.', 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    siteJsonError('Adresse email invalide.', 400);
}

try {
    $db = siteGetDb();
    siteEnsureTables($db);
    $stmt = $db->prepare(
        'INSERT INTO t_site_contact_messages (full_name, email, phone, company, subject, message, lead_status) VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$fullName, $email, $phone ?: null, $company ?: null, $subject, $message, 'nouveau']);
    siteSendLeadNotification([
        'full_name' => $fullName,
        'email' => $email,
        'phone' => $phone,
        'company' => $company,
        'subject' => $subject,
        'message' => $message,
        'lead_status' => 'nouveau',
    ]);
    echo json_encode(
        ['success' => true, 'message' => 'Merci ! Votre message a été enregistré. Notre équipe vous contactera sous peu au ' . $app['contact_phone'] . '.'],
        JSON_UNESCAPED_UNICODE
    );
} catch (Throwable $e) {
    siteJsonError('Erreur serveur. Contactez-nous : ' . $app['contact_email'] . ' ou ' . $app['contact_phone'], 500);
}
