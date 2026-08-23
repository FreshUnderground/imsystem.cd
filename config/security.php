<?php
/**
 * Helpers sécurité : CSRF, rate-limit, icônes, install lock, notifications.
 */
require_once __DIR__ . '/env.php';

function siteCsrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['imsystem_csrf'])) {
        $_SESSION['imsystem_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['imsystem_csrf'];
}

function siteCsrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(siteCsrfToken(), ENT_QUOTES, 'UTF-8') . '" />';
}

function siteCsrfMeta(): string
{
    return '<meta name="csrf-token" content="' . htmlspecialchars(siteCsrfToken(), ENT_QUOTES, 'UTF-8') . '" />';
}

function siteVerifyCsrf(?string $token = null): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $token = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $session = $_SESSION['imsystem_csrf'] ?? '';
    return is_string($token) && $session !== '' && hash_equals($session, $token);
}

function siteRequireCsrf(): void
{
    if (siteVerifyCsrf()) {
        return;
    }
    $isApi = str_contains($_SERVER['SCRIPT_NAME'] ?? '', DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR)
        || str_contains(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/api/');
    if ($isApi) {
        siteJsonError('Jeton de sécurité invalide. Rechargez la page.', 403);
    }
    throw new RuntimeException('Jeton CSRF invalide. Rechargez la page et réessayez.');
}

function siteClientIp(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Rate limit fichier simple (IP + clé).
 * @return bool true si autorisé
 */
function siteRateLimit(string $key, int $maxAttempts = 10, int $windowSeconds = 600): bool
{
    $dir = dirname(__DIR__) . '/storage/rate_limit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $safe = preg_replace('/[^a-zA-Z0-9_-]/', '_', $key . '_' . siteClientIp());
    $file = $dir . '/' . $safe . '.json';
    $now = time();
    $data = ['attempts' => [], 'blocked_until' => 0];
    if (is_readable($file)) {
        $raw = json_decode((string)file_get_contents($file), true);
        if (is_array($raw)) {
            $data = array_merge($data, $raw);
        }
    }
    if (!empty($data['blocked_until']) && $now < (int)$data['blocked_until']) {
        return false;
    }
    $attempts = array_values(array_filter(
        (array)($data['attempts'] ?? []),
        static fn($t) => (int)$t > ($now - $windowSeconds)
    ));
    if (count($attempts) >= $maxAttempts) {
        $data['blocked_until'] = $now + $windowSeconds;
        $data['attempts'] = $attempts;
        @file_put_contents($file, json_encode($data), LOCK_EX);
        return false;
    }
    $attempts[] = $now;
    $data['attempts'] = $attempts;
    $data['blocked_until'] = 0;
    @file_put_contents($file, json_encode($data), LOCK_EX);
    return true;
}

function siteHoneypotTriggered(): bool
{
    $hp = trim((string)($_POST['website_url'] ?? $_POST['hp_company'] ?? ''));
    return $hp !== '';
}

/**
 * Affiche une icône de façon sûre (texte/emoji uniquement, pas de HTML).
 */
function siteIcon(string $icon): string
{
    $icon = trim($icon);
    if ($icon === '' || preg_match('/^\?+$/u', $icon)) {
        return '•';
    }
    // Rejeter tout balisage HTML / scripts
    if (preg_match('/[<>"\']/', $icon) || stripos($icon, 'javascript:') !== false) {
        return '•';
    }
    // Limiter longueur (emoji / short text)
    if (mb_strlen($icon) > 16) {
        $icon = mb_substr($icon, 0, 16);
    }
    return htmlspecialchars($icon, ENT_QUOTES, 'UTF-8');
}

/**
 * Valide une classe CSS (lettres, chiffres, tirets, underscores, espaces).
 */
function siteSanitizeCssClass(string $class): string
{
    $parts = preg_split('/\s+/', trim($class)) ?: [];
    $clean = [];
    foreach ($parts as $p) {
        if ($p !== '' && preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/', $p)) {
            $clean[] = $p;
        }
    }
    return implode(' ', $clean);
}

function siteRequireLocalOrAbort(string $scriptLabel = 'outil'): void
{
    if (siteIsLocal()) {
        return;
    }
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Accès refusé : {$scriptLabel} disponible uniquement en environnement local (APP_ENV=local).";
    exit;
}

function siteSendLeadNotification(array $lead): void
{
    $app = require __DIR__ . '/app.php';
    $to = $app['notify_email'] ?? $app['contact_email'] ?? '';
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return;
    }
    $subject = '[IM-SYSTEM] Nouveau lead : ' . ($lead['subject'] ?? 'Contact');
    $body = "Nouveau message depuis le site vitrine IM-SYSTEM\n\n"
        . 'Nom : ' . ($lead['full_name'] ?? '') . "\n"
        . 'Email : ' . ($lead['email'] ?? '') . "\n"
        . 'Téléphone : ' . ($lead['phone'] ?? '') . "\n"
        . 'Organisation : ' . ($lead['company'] ?? '') . "\n"
        . 'Sujet : ' . ($lead['subject'] ?? '') . "\n"
        . 'Statut : ' . ($lead['lead_status'] ?? 'nouveau') . "\n\n"
        . ($lead['message'] ?? '') . "\n\n"
        . '— Admin : ' . rtrim($app['base_url'] ?? '', '/') . "/admin/?tab=messages\n";
    $headers = [
        'From: IM-SYSTEM <noreply@' . (parse_url($app['base_url'] ?? 'http://localhost', PHP_URL_HOST) ?: 'localhost') . '>',
        'Reply-To: ' . ($lead['email'] ?? $to),
        'Content-Type: text/plain; charset=UTF-8',
        'X-Mailer: IM-SYSTEM',
    ];
    @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers));
}

function siteTrackCta(PDO $db, string $eventKey): void
{
    siteEnsureCtaTable($db);
    $stmt = $db->prepare(
        'INSERT INTO t_site_cta_events (event_key, hits) VALUES (?, 1)
         ON DUPLICATE KEY UPDATE hits = hits + 1, last_hit_at = CURRENT_TIMESTAMP'
    );
    $stmt->execute([$eventKey]);
}

function siteEnsureCtaTable(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS t_site_cta_events (
        event_key VARCHAR(80) NOT NULL PRIMARY KEY,
        hits INT NOT NULL DEFAULT 0,
        last_hit_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function siteEnsureLeadColumns(PDO $db): void
{
    try {
        $cols = $db->query("SHOW COLUMNS FROM t_site_contact_messages LIKE 'lead_status'")->fetch();
        if (!$cols) {
            $db->exec("ALTER TABLE t_site_contact_messages ADD COLUMN lead_status VARCHAR(32) NOT NULL DEFAULT 'nouveau' AFTER is_read");
        }
    } catch (Throwable $e) {
        // table may not exist yet
    }
    try {
        $idx = $db->query("SHOW INDEX FROM t_site_contact_messages WHERE Key_name = 'idx_is_read'")->fetch();
        if (!$idx) {
            $db->exec('ALTER TABLE t_site_contact_messages ADD INDEX idx_is_read (is_read)');
        }
    } catch (Throwable $e) {
    }
}

function sitePublicErrorMessage(string $fallback = 'Erreur serveur.'): string
{
    if (siteIsLocal()) {
        return $fallback;
    }
    return $fallback;
}

function siteJsonError(string $message, int $code = 500): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

/** Headers de sécurité (nginx/Cloudflare n'appliquent pas toujours .htaccess). */
function siteSendSecurityHeaders(): void
{
    static $sent = false;
    if ($sent || headers_sent()) {
        return;
    }
    $sent = true;
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header(
        "Content-Security-Policy: default-src 'self'; img-src 'self' data: https: blob:; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com data:; "
        . "script-src 'self' 'unsafe-inline' https://www.youtube.com https://www.youtube-nocookie.com; "
        . "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com; "
        . "connect-src 'self'; frame-ancestors 'self'"
    );
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443)
        || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
    if ($https) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}
