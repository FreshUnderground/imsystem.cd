<?php
require_once __DIR__ . '/env.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/site_content.php';

class Database
{
    private static ?PDO $pdo = null;

    public static function connect(): PDO
    {
        if (self::$pdo === null) {
            $cfg = require __DIR__ . '/database.php';
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $cfg['host'],
                $cfg['port'],
                $cfg['dbname'],
                $cfg['charset']
            );
            self::$pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }
}

function siteGetDb(): PDO
{
    return Database::connect();
}

function siteEscape(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/** Liens publics sûrs : http(s), chemin relatif, ancre. */
function siteSafeHref(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (preg_match('~^(https?://|/|#|article(\.php)?|demo(\.php)?|mentions-legales(\.php)?|politique-confidentialite(\.php)?|rapport(\.php)?)[^\s]*$~i', $url)) {
        return $url;
    }
    return '';
}

/** URL d'une page article dédiée. */
function siteArticleUrl(int $id): string
{
    if ($id <= 0) {
        return siteNavHref('nouveautes');
    }
    if (!sitePrettyUrlsEnabled()) {
        return '/article.php?id=' . $id;
    }
    return '/article/' . $id;
}

/** URL absolue d’un article (partage / Open Graph). */
function siteArticleAbsoluteUrl(int $id): string
{
    if ($id <= 0) {
        return rtrim(siteBaseUrl(), '/') . '/#nouveautes';
    }
    if (!sitePrettyUrlsEnabled()) {
        return rtrim(siteBaseUrl(), '/') . '/article.php?id=' . $id;
    }
    return rtrim(siteBaseUrl(), '/') . '/article/' . $id;
}

/**
 * Liens de partage social pour un article.
 * @return array{url:string,text:string,whatsapp:string,facebook:string,twitter:string,linkedin:string}
 */
function siteArticleShareLinks(int $id, string $title, string $summary = ''): array
{
    $url = siteArticleAbsoluteUrl($id);
    $text = trim($title);
    if ($summary !== '') {
        $text .= ' — ' . mb_strimwidth(trim(preg_replace('/\s+/', ' ', $summary) ?? ''), 0, 120, '…');
    }
    $text .= ' | IM-SYSTEM';
    $encUrl = rawurlencode($url);
    $encText = rawurlencode($text);
    return [
        'url' => $url,
        'text' => $text,
        'whatsapp' => 'https://wa.me/?text=' . $encText . '%20' . $encUrl,
        'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $encUrl,
        'twitter' => 'https://twitter.com/intent/tweet?url=' . $encUrl . '&text=' . $encText,
        'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $encUrl,
    ];
}

/** Ancre / section — accueil, pages dédiées ou ancre cross-page. */
function siteNavHref(string $hash): string
{
    $hash = ltrim($hash, '#');
    $routes = [
        'modules' => ['page' => 'produit', 'anchor' => 'modules'],
        'fonctionnalites' => ['page' => 'produit', 'anchor' => 'fonctionnalites'],
        'plateformes' => ['page' => 'produit', 'anchor' => 'plateformes'],
        'apercu' => ['page' => 'produit', 'anchor' => 'apercu'],
        'secteurs' => ['page' => 'tarifs', 'anchor' => 'secteurs'],
        'tarifs' => ['page' => 'tarifs', 'anchor' => 'tarifs'],
        'comparatif' => ['page' => 'tarifs', 'anchor' => 'comparatif'],
        'equipe' => ['page' => 'entreprise', 'anchor' => 'equipe'],
        'temoignages' => ['page' => 'entreprise', 'anchor' => 'temoignages'],
        'ressources' => ['page' => 'entreprise', 'anchor' => 'ressources'],
        'faq' => ['page' => 'entreprise', 'anchor' => 'faq'],
        'nouveautes' => ['page' => 'entreprise', 'anchor' => 'nouveautes'],
        'clients' => ['page' => 'home', 'anchor' => 'clients'],
    ];
    if (isset($routes[$hash])) {
        $r = $routes[$hash];
        $current = (string)($GLOBALS['sitePublicPage'] ?? 'home');
        if ($current === $r['page']) {
            return '#' . $r['anchor'];
        }
        return sitePageHref($r['page'], $r['anchor']);
    }
    if ($hash === 'accueil' || $hash === '') {
        return '/';
    }
    $isHome = !empty($GLOBALS['isHomePage']);
    return $isHome ? ('#' . $hash) : ('/#' . $hash);
}

/** Chemin public d'une page racine (ex. tarifs → /tarifs.php si rewrite indisponible). */
function sitePublicPath(string $page): string
{
    $page = trim($page, '/');
    $page = preg_replace('/\.php$/i', '', $page) ?? $page;
    if ($page === '' || strcasecmp($page, 'index') === 0) {
        return '/';
    }
    static $dedicated = ['produit', 'entreprise', 'tarifs', 'demo', 'mentions-legales', 'politique-confidentialite'];
    if (in_array(strtolower($page), $dedicated, true) && !sitePrettyUrlsEnabled()) {
        return '/' . $page . '.php';
    }
    return '/' . $page;
}

/** URLs propres (/tarifs) si mod_rewrite / nginx le permet ; sinon .php en prod. */
function sitePrettyUrlsEnabled(): bool
{
    static $enabled = null;
    if ($enabled !== null) {
        return $enabled;
    }
    $cfg = require __DIR__ . '/app.php';
    $enabled = !isset($cfg['pretty_urls']) || (bool)$cfg['pretty_urls'];
    return $enabled;
}


function siteDemoAppUrl(): string
{
    $cfg = require __DIR__ . '/app.php';
    if (!empty($cfg['demo_app_url'])) {
        return (string)$cfg['demo_app_url'];
    }
    $base = rtrim((string)($cfg['platform_url'] ?? 'https://app.imsystem.cd'), '/');
    return $base !== '' ? $base : 'https://app.imsystem.cd';
}

/**
 * URL app avec démarrage auto de la démo interactive (?demo=1).
 */
function siteTryAppUrl(): string
{
    $base = rtrim(siteDemoAppUrl(), '/');
    if ($base === '' || $base === '#') {
        return '#';
    }
    $sep = str_contains($base, '?') ? '&' : '?';
    return $base . $sep . 'demo=1';
}

/** @deprecated Alias — essayer l'application (?demo=1). */
function siteDemoLaunchUrl(): string
{
    return siteTryAppUrl();
}

/** Page formulaire démo / rappel conseiller. */
function siteRequestDemoUrl(): string
{
    return sitePublicPath('demo');
}

/** Ancre contact (accueil) ou page démo. */
function siteContactAnchorUrl(): string
{
    $isHome = !empty($GLOBALS['isHomePage']);
    return $isHome ? '#contact' : '/#contact';
}

/** Lien page publique avec ancre optionnelle. */
function sitePageHref(string $page, string $anchor = ''): string
{
    $path = sitePublicPath($page);
    $anchor = ltrim($anchor, '#');
    return $anchor !== '' ? ($path . '#' . $anchor) : $path;
}

/** URL plateforme app — essai direct. */
function siteAppUrl(): string
{
    return siteTryAppUrl();
}

/** Documentation utilisateur (URL absolue ou ancre). */
function siteDocsUrl(): string
{
    $cfg = require __DIR__ . '/app.php';
    $url = trim((string)($cfg['docs_url'] ?? ''));
    return siteSafeHref($url) ?: '';
}

/** Tutoriels vidéo (chaîne / playlist YouTube optionnelle). */
function siteTutorialsUrl(): string
{
    $cfg = require __DIR__ . '/app.php';
    $url = trim((string)($cfg['tutorials_url'] ?? ''));
    return siteSafeHref($url) ?: '';
}

/** Extrait l'ID YouTube depuis une URL ou un ID brut. */
function siteYoutubeId(string $input): string
{
    $input = trim($input);
    if ($input === '') {
        return '';
    }
    if (preg_match('~^[A-Za-z0-9_-]{6,20}$~', $input)) {
        return $input;
    }
    if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{6,20})~i', $input, $m)) {
        return $m[1];
    }
    return '';
}

function siteYoutubeThumb(string $id, string $quality = 'hqdefault'): string
{
    $id = siteYoutubeId($id);
    if ($id === '') {
        return '';
    }
    return 'https://i.ytimg.com/vi/' . rawurlencode($id) . '/' . $quality . '.jpg';
}

function siteYoutubeEmbedUrl(string $id, bool $autoplay = false): string
{
    $id = siteYoutubeId($id);
    if ($id === '') {
        return '';
    }
    $q = 'rel=0&modestbranding=1&playsinline=1';
    if ($autoplay) {
        $q .= '&autoplay=1';
    }
    return 'https://www.youtube.com/embed/' . rawurlencode($id) . '?' . $q;
}

/** Cartes ressources (legacy / liens externes optionnels). */
function siteDefaultResources(): array
{
    $tutos = siteTutorialsUrl();
    return [
        [
            'key' => 'docs',
            'title' => 'Documentation',
            'desc' => 'Guides d’utilisation IM-SYSTEM sur ce site.',
            'cta' => 'Lire la documentation',
            'url' => '#documentation',
            'icon' => '📘',
        ],
        [
            'key' => 'videos',
            'title' => 'Tutoriels vidéo',
            'desc' => 'Vidéos YouTube avec aperçu et lecture sur le site.',
            'cta' => $tutos !== '' ? 'Voir la chaîne YouTube' : 'Voir les tutoriels',
            'url' => $tutos !== '' ? $tutos : '#tutos',
            'icon' => '🎬',
        ],
    ];
}

function siteIsDemoCta(string $label): bool
{
    return (bool) preg_match('/demo|essayer|try/i', $label);
}

/**
 * JSON-LD pour SEO (Organization, SoftwareApplication, FAQPage).
 * @return list<array<string,mixed>>
 */
function siteJsonLdGraph(array $app, array $site = []): array
{
    $base = rtrim(siteBaseUrl(), '/');
    $graph = [];

    $graph[] = [
        '@type' => 'Organization',
        '@id' => $base . '/#organization',
        'name' => (string)($app['company'] ?? 'INVESTEE-GROUP'),
        'url' => $base . '/',
        'logo' => $base . '/' . ltrim((string)($app['logo_url'] ?? 'assets/images/logo.jpg'), '/'),
        'email' => (string)($app['contact_email'] ?? ''),
        'telephone' => (string)($app['contact_phone'] ?? ''),
        'areaServed' => 'CD',
    ];

    $graph[] = [
        '@type' => 'SoftwareApplication',
        '@id' => $base . '/#software',
        'name' => (string)($app['site_name'] ?? 'IM-SYSTEM'),
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Windows, macOS, Linux, Android, iOS, Web',
        'offers' => [
            '@type' => 'Offer',
            'priceCurrency' => 'USD',
            'description' => 'Licence pack + suivi 2 USD/mois',
        ],
        'publisher' => ['@id' => $base . '/#organization'],
        'url' => (string)($app['platform_url'] ?? $base),
    ];

    $faq = $site['faq'] ?? [];
    if (is_array($faq) && $faq !== []) {
        $items = [];
        foreach ($faq as $row) {
            $q = trim((string)($row['q'] ?? ''));
            $a = trim((string)($row['a'] ?? ''));
            if ($q === '' || $a === '') {
                continue;
            }
            $items[] = [
                '@type' => 'Question',
                'name' => $q,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
            ];
        }
        if ($items !== []) {
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => $base . '/#faq',
                'mainEntity' => $items,
            ];
        }
    }

    return $graph;
}

function siteRenderJsonLd(array $app, array $site = []): string
{
    $graph = siteJsonLdGraph($app, $site);
    if ($graph === []) {
        return '';
    }
    $payload = [
        '@context' => 'https://schema.org',
        '@graph' => $graph,
    ];
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return '';
    }
    return '<script type="application/ld+json">' . $json . '</script>';
}
function siteBaseUrl(): string
{
    $cfg = require __DIR__ . '/app.php';
    if (!empty($cfg['base_url'])) {
        return rtrim($cfg['base_url'], '/');
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host;
}

function siteUploadDir(): string
{
    return dirname(__DIR__) . '/uploads/site_vitrine';
}

function siteUploadBaseUrl(): string
{
    return siteBaseUrl() . '/uploads/site_vitrine/';
}

function siteEnsureTables(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS t_site_page_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        slot_key VARCHAR(80) NOT NULL UNIQUE,
        label VARCHAR(120) NOT NULL,
        image_url TEXT NOT NULL,
        alt_text VARCHAR(255) NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_showcase_clients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        sector_tag VARCHAR(80) NOT NULL,
        hook VARCHAR(255) NOT NULL,
        description TEXT NOT NULL,
        benefits_json TEXT NOT NULL,
        image_url TEXT NOT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_active_sort (is_active, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(150) NOT NULL,
        email VARCHAR(180) NOT NULL,
        phone VARCHAR(50) NULL,
        company VARCHAR(150) NULL,
        subject VARCHAR(200) NOT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        lead_status VARCHAR(32) NOT NULL DEFAULT 'nouveau',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_created (created_at),
        INDEX idx_is_read (is_read),
        INDEX idx_lead_status (lead_status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    siteEnsureLeadColumns($db);
    siteEnsureCtaTable($db);

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_trusted_clients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        city VARCHAR(120) NOT NULL,
        sector VARCHAR(120) NOT NULL,
        since_year VARCHAR(10) NOT NULL,
        modules TEXT NOT NULL,
        status_label VARCHAR(80) NOT NULL DEFAULT 'En production',
        initials VARCHAR(8) NOT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_trusted_active_sort (is_active, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function siteEnsureChatTables(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS t_site_chat_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        session_id VARCHAR(64) NOT NULL,
        role ENUM('user','bot') NOT NULL DEFAULT 'user',
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_chat_session (session_id),
        INDEX idx_chat_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function siteChatLog(PDO $db, string $sessionId, string $role, string $message): void
{
    if ($sessionId === '' || $message === '') {
        return;
    }
    $role = $role === 'bot' ? 'bot' : 'user';
    try {
        siteEnsureChatTables($db);
        $stmt = $db->prepare('INSERT INTO t_site_chat_log (session_id, role, message) VALUES (?, ?, ?)');
        $stmt->execute([$sessionId, $role, mb_substr($message, 0, 4000)]);
    } catch (Throwable $e) {
    }
}



/** Corrige CSS/JS passes en UTF-16 (sinon le navigateur ignore la mise en forme). */
function siteRepairUtf16File(string $path): bool
{
    if (!is_file($path)) {
        return false;
    }
    $raw = file_get_contents($path);
    if ($raw === false || $raw === '') {
        return false;
    }
    $isUtf16 = str_starts_with($raw, "\xFF\xFE") || str_starts_with($raw, "\xFE\xFF")
        || (isset($raw[1]) && $raw[1] === "\0" && ord($raw[0]) < 128);
    if (!$isUtf16) {
        return false;
    }
    if (str_starts_with($raw, "\xFF\xFE")) {
        $text = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
    } elseif (str_starts_with($raw, "\xFE\xFF")) {
        $text = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE');
    } else {
        $text = mb_convert_encoding($raw, 'UTF-8', 'UTF-16LE');
    }
    file_put_contents($path, $text, LOCK_EX);
    return true;
}

function siteRepairUtf16Assets(): void
{
    $root = dirname(__DIR__);
    foreach (['css/style.css', 'js/main.js'] as $rel) {
        siteRepairUtf16File($root . '/' . $rel);
    }
}
function siteResolveMediaUrl(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    // Toujours ramener les médias locaux en chemin relatif (évite imsystem.test hardcodé en prod)
    $normalized = siteNormalizeStoredMediaPath($url);
    if ($normalized !== '' && !preg_match('#^https?://#i', $normalized) && !str_starts_with($normalized, '//')) {
        $basePath = parse_url(siteBaseUrl(), PHP_URL_PATH);
        $basePath = is_string($basePath) ? rtrim($basePath, '/') : '';
        return ($basePath !== '' ? $basePath : '') . '/' . ltrim(str_replace('\\', '/', $normalized), '/');
    }
    if (preg_match('#^https?://#i', $url) || str_starts_with($url, '//')) {
        return $url;
    }
    return '/' . ltrim(str_replace('\\', '/', $url), '/');
}

function siteNormalizeStoredMediaPath(string $url): string
{
    $url = trim(str_replace('\\', '/', $url));
    if ($url === '') {
        return '';
    }
    if (!preg_match('#^https?://#i', $url)) {
        return ltrim($url, '/');
    }
    $base = rtrim(siteBaseUrl(), '/');
    if (str_starts_with($url, $base . '/')) {
        return ltrim(substr($url, strlen($base) + 1), '/');
    }
    // Si l'URL pointe vers un chemin média connu (autre host / ancien APP_BASE_URL),
    // conserver uniquement le chemin relatif.
    $path = parse_url($url, PHP_URL_PATH);
    if (is_string($path) && $path !== '') {
        $path = ltrim($path, '/');
        // Strip éventuel sous-dossier d’install (ex. imsystem/uploads/...)
        if (preg_match('#^(?:[^/]+/)?((?:assets/images|uploads/site_vitrine)/.+)$#i', $path, $m)) {
            return $m[1];
        }
        if (
            str_starts_with($path, 'assets/images/')
            || str_starts_with($path, 'uploads/site_vitrine/')
        ) {
            return $path;
        }
    }
    return $url;
}

function siteIsAllowedLocalMediaPath(string $path, bool $allowScreenshots = true): bool
{
    $path = siteNormalizeStoredMediaPath($path);
    if ($path === '' || str_contains($path, '..') || preg_match('#^https?://#i', $path)) {
        return false;
    }
    if (!$allowScreenshots && str_starts_with($path, 'assets/images/screenshots/')) {
        return false;
    }
    $allowed = ['assets/images/', 'uploads/site_vitrine/'];
    foreach ($allowed as $prefix) {
        if (str_starts_with($path, $prefix)) {
            return is_file(dirname(__DIR__) . '/' . $path);
        }
    }
    return false;
}

/** @return array<string, list<string>> */
function siteListLocalMedia(bool $includeScreenshots = false): array
{
    $root = dirname(__DIR__);
    $extOk = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
    $groups = [];

    $assets = $root . '/assets/images';
    if (is_dir($assets)) {
        $top = [];
        foreach (scandir($assets) ?: [] as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            $full = $assets . '/' . $f;
            if (is_dir($full)) {
                continue;
            }
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            if (!in_array($ext, $extOk, true)) {
                continue;
            }
            $top[] = 'assets/images/' . $f;
        }
        sort($top);
        if ($top !== []) {
            $groups['Images du site'] = $top;
        }

        $articlesDir = $assets . '/articles';
        $articles = [];
        if (is_dir($articlesDir)) {
            foreach (scandir($articlesDir) ?: [] as $f) {
                if ($f === '.' || $f === '..') {
                    continue;
                }
                $full = $articlesDir . '/' . $f;
                if (!is_file($full)) {
                    continue;
                }
                $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                if (!in_array($ext, $extOk, true)) {
                    continue;
                }
                $articles[] = 'assets/images/articles/' . $f;
            }
            sort($articles);
        }
        if ($articles !== []) {
            $groups['Articles / Slider'] = $articles;
        }

        if ($includeScreenshots) {
            $shotDir = $assets . '/screenshots';
            $shots = [];
            if (is_dir($shotDir)) {
                foreach (scandir($shotDir) ?: [] as $f) {
                    if ($f === '.' || $f === '..') {
                        continue;
                    }
                    $full = $shotDir . '/' . $f;
                    if (!is_file($full)) {
                        continue;
                    }
                    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                    if (!in_array($ext, $extOk, true)) {
                        continue;
                    }
                    $shots[] = 'assets/images/screenshots/' . $f;
                }
                sort($shots);
            }
            if ($shots !== []) {
                $groups['Captures IM-SYSTEM'] = $shots;
            }
        }
    }

    $uploadDir = $root . '/uploads/site_vitrine';
    if (is_dir($uploadDir)) {
        $uploaded = [];
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($uploadDir, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $ext = strtolower($file->getExtension());
            if (!in_array($ext, $extOk, true)) {
                continue;
            }
            $rel = 'uploads/site_vitrine/' . str_replace('\\', '/', $it->getSubPathname());
            $uploaded[] = $rel;
        }
        sort($uploaded);
        if ($uploaded !== []) {
            $groups['Fichiers televerses'] = $uploaded;
        }
    }

    return $groups;
}

function siteRenderLocalMediaPicker(string $fieldName, string $selected, bool $includeScreenshots = false): void
{
    $selected = siteNormalizeStoredMediaPath($selected);
    $groups = siteListLocalMedia($includeScreenshots);
    $id = 'media_' . preg_replace('/[^a-z0-9_]/i', '_', $fieldName);
    echo '<div class="adm-media-picker" data-target="' . siteEscape($id) . '">';
    echo '<input type="hidden" name="' . siteEscape($fieldName) . '" id="' . siteEscape($id) . '" value="' . siteEscape($selected) . '" />';
    if ($groups === []) {
        echo '<p class="admin-field-hint">Aucune image locale. Televersez un fichier ci-dessous.</p>';
    }
    foreach ($groups as $label => $paths) {
        echo '<div class="adm-media-group"><div class="adm-media-group-label">' . siteEscape($label) . '</div><div class="adm-media-grid">';
        foreach ($paths as $path) {
            $sel = $path === $selected ? ' is-selected' : '';
            echo '<button type="button" class="adm-media-item' . $sel . '" data-path="' . siteEscape($path) . '" title="' . siteEscape($path) . '">';
            echo '<img src="' . siteEscape(siteResolveMediaUrl($path)) . '" alt="" loading="lazy" />';
            echo '<span>' . siteEscape(basename($path)) . '</span></button>';
        }
        echo '</div></div>';
    }
    echo '</div>';
}

function siteResolvePostedLocalMedia(string $selectField, string $uploadField, ?string $current, bool $includeScreenshots = false): string
{
    $uploaded = siteHandleUpload($uploadField);
    if ($uploaded !== null) {
        return siteNormalizeStoredMediaPath($uploaded);
    }
    $picked = trim($_POST[$selectField] ?? '');
    if ($picked !== '') {
        $picked = siteNormalizeStoredMediaPath($picked);
        if (!siteIsAllowedLocalMediaPath($picked, $includeScreenshots)) {
            throw new RuntimeException('Fichier image local invalide ou non autorise.');
        }
        return $picked;
    }
    return $current !== null ? siteNormalizeStoredMediaPath($current) : '';
}

function siteMigrateTrustedClientLogo(PDO $db): void
{
    try {
        if (!$db->query("SHOW TABLES LIKE 't_site_trusted_clients'")->fetch()) {
            return;
        }
        if (!$db->query("SHOW COLUMNS FROM t_site_trusted_clients LIKE 'logo_url'")->fetch()) {
            $db->exec('ALTER TABLE t_site_trusted_clients ADD COLUMN logo_url TEXT NULL AFTER initials');
        }
    } catch (Throwable $e) {
    }
}
function siteTrustedInitials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($parts) === 0) {
        return 'CL';
    }
    if (count($parts) === 1) {
        return strtoupper(mb_substr($parts[0], 0, 2));
    }
    return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
}

function siteGetImages(PDO $db): array
{
    $rows = $db->query('SELECT slot_key, label, image_url, alt_text FROM t_site_page_images')->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $out[$r['slot_key']] = $r;
    }
    return $out;
}

function siteGetClients(PDO $db, bool $activeOnly = true): array
{
    $sql = 'SELECT id, name, sector_tag, hook, description, benefits_json, image_url, sort_order, is_active
            FROM t_site_showcase_clients';
    if ($activeOnly) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $rows = $db->query($sql)->fetchAll();
    foreach ($rows as &$r) {
        $decoded = json_decode($r['benefits_json'] ?? '[]', true);
        $r['benefits'] = is_array($decoded) ? $decoded : [];
    }
    unset($r);
    return $rows;
}

function siteGetTrustedClients(PDO $db, bool $activeOnly = true): array
{
    $sql = 'SELECT id, name, city, sector, since_year, modules, status_label, initials, logo_url, sort_order, is_active
            FROM t_site_trusted_clients';
    if ($activeOnly) {
        $sql .= " WHERE is_active = 1 AND logo_url IS NOT NULL AND TRIM(logo_url) <> ''";
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $rows = $db->query($sql)->fetchAll();
    foreach ($rows as &$r) {
        $r['since'] = $r['since_year'];
        $r['status'] = $r['status_label'];
        if (!empty($r['logo_url'])) {
            $r['logo_url'] = siteNormalizeStoredMediaPath((string)$r['logo_url']);
        }
    }
    unset($r);
    return $rows;
}

function siteDefaultTrustedClientsSeed(): array
{
    return [
        ['name' => 'INVESTEE-GROUP', 'city' => 'Butembo', 'sector' => 'Editeur & services NTIC', 'since_year' => '2018', 'modules' => 'Suite complete IM-SYSTEM, deploiement et support', 'status_label' => 'Siege', 'initials' => 'IG', 'sort_order' => 10],
        ['name' => 'Kawa Kanzururu', 'city' => 'Nord-Kivu', 'sector' => 'Cooperative cafe & cacao', 'since_year' => '2023', 'modules' => 'Stocks, facturation, suivi commercial', 'status_label' => 'En production', 'initials' => 'KK', 'sort_order' => 20],
        ['name' => 'Reseau scolaire prive', 'city' => 'Butembo & Beni', 'sector' => 'Education', 'since_year' => '2022', 'modules' => 'Frais scolaires, bulletins, caisse etablissement', 'status_label' => 'Multi-campus', 'initials' => 'ED', 'sort_order' => 30],
        ['name' => 'Commerce & distribution', 'city' => 'Butembo', 'sector' => 'Commerce de gros', 'since_year' => '2021', 'modules' => 'Caisse USD/CDF, stocks, credits clients', 'status_label' => 'En production', 'initials' => 'CM', 'sort_order' => 40],
        ['name' => 'Hotel partenaire', 'city' => 'Goma', 'sector' => 'Hotellerie & restauration', 'since_year' => '2023', 'modules' => 'Reservations, POS restaurant, folio', 'status_label' => 'En production', 'initials' => 'HT', 'sort_order' => 50],
        ['name' => 'Salle de fetes', 'city' => 'Beni', 'sector' => 'Evenementiel', 'since_year' => '2024', 'modules' => 'Reservations, acomptes, prestations', 'status_label' => 'En production', 'initials' => 'SF', 'sort_order' => 60],
        ['name' => 'Gestion locative', 'city' => 'Kinshasa', 'sector' => 'Immobilier', 'since_year' => '2023', 'modules' => 'Baux, loyers, relances automatiques', 'status_label' => 'En production', 'initials' => 'IM', 'sort_order' => 70],
        ['name' => 'ONG & projets', 'city' => 'Bunia', 'sector' => 'Organisation', 'since_year' => '2022', 'modules' => 'Comptabilite OHADA, achats, rapports', 'status_label' => 'En production', 'initials' => 'ON', 'sort_order' => 80],
        ['name' => 'Depot & logistique', 'city' => 'Lubumbashi', 'sector' => 'Logistique', 'since_year' => '2024', 'modules' => 'Stocks multi-sites, inventaires, transferts', 'status_label' => 'En production', 'initials' => 'LG', 'sort_order' => 90],
    ];
}

function siteImgUrl(array $images, string $key, string $fallback): string
{
    return !empty($images[$key]['image_url']) ? $images[$key]['image_url'] : $fallback;
}

function siteDefaultShowcaseScreenshot(string $name): string
{
    static $map = [
        'entreprises commerciales' => 'assets/images/screenshots/05_facturation.png',
        'ecoles (primaire & secondaire)' => 'assets/images/screenshots/11_scolaire_frais.png',
        'ecoles' => 'assets/images/screenshots/11_scolaire_frais.png',
        'hotels' => 'assets/images/screenshots/09_hotel.png',
        'salles des fetes' => 'assets/images/screenshots/10_salle_fetes.png',
        'appartements' => 'assets/images/screenshots/04_module.png',
        'marketing' => 'assets/images/screenshots/02_dashboard.png',
        'usines de transformation' => 'assets/images/screenshots/06_stocks.png',
        'super marche' => 'assets/images/screenshots/05_caisse_encaissement.png',
        'depots' => 'assets/images/screenshots/06_stocks.png',
    ];
    $key = mb_strtolower(trim($name));
    $key = str_replace(
        ['é', 'è', 'ê', 'ë', 'à', 'â', 'ù', 'û', 'ô', 'î', 'ï', 'ç'],
        ['e', 'e', 'e', 'e', 'a', 'a', 'u', 'u', 'o', 'i', 'i', 'c'],
        $key
    );
    return $map[$key] ?? 'assets/images/screenshots/02_dashboard.png';
}

function siteRepairShowcaseClientImages(PDO $db): void
{
    try {
        $rows = $db->query('SELECT id, name, image_url FROM t_site_showcase_clients')->fetchAll();
        $upd = $db->prepare('UPDATE t_site_showcase_clients SET image_url = ? WHERE id = ?');
        foreach ($rows as $r) {
            $url = (string)($r['image_url'] ?? '');
            $needs = $url === ''
                || stripos($url, 'unsplash.com') !== false
                || stripos($url, 'placehold') !== false;
            if ($needs) {
                $upd->execute([siteDefaultShowcaseScreenshot($r['name']), $r['id']]);
            }
        }
    } catch (Throwable $e) {
    }
}

function siteDefaultClientsSeed(): array
{
    $rows = [
        ['name' => 'Entreprises Commerciales', 'sector_tag' => 'Commerce', 'hook' => 'Vendez plus, pilotez votre marge en temps réel.', 'description' => 'Retail, grossiste et distribution : facturation, stocks et caisse synchronisés entre vos points de vente.', 'benefits' => ['Factures et encaissements multi-devises', 'Suivi stocks et inventaires par site', 'Tableaux de bord ventes & créances'], 'sort_order' => 10],
        ['name' => 'Écoles (primaire & secondaire)', 'sector_tag' => 'Éducation', 'hook' => 'Scolarité, notes et trésorerie sous contrôle.', 'description' => 'Inscriptions, frais scolaires, bulletins et personnel — le pack école INVESTEE-GROUP prêt à déployer.', 'benefits' => ['Gestion élèves et classes', 'Caisse établissement et rapports', 'Multi-campus avec consolidation'], 'sort_order' => 20],
        ['name' => 'Hôtels', 'sector_tag' => 'Hôtellerie', 'hook' => 'Chambres, réservations et POS unifiés.', 'description' => 'Hébergement, restauration et facturation client : occupation et chiffre d\'affaires en un coup d\'œil.', 'benefits' => ['Réservations et planning chambres', 'POS restaurant et extras', 'Clôtures caisse multi-devises'], 'sort_order' => 30],
        ['name' => 'Salles des Fêtes', 'sector_tag' => 'Événementiel', 'hook' => 'Réservations rentables, acomptes suivis.', 'description' => 'Calendrier des prestations, paiements partiels et suivi fournisseurs pour ne plus perdre une date.', 'benefits' => ['Contrats et acomptes clients', 'Prestations et charges liées', 'Rapports par salle et période'], 'sort_order' => 40],
        ['name' => 'Appartements', 'sector_tag' => 'Immobilier', 'hook' => 'Loyers, folios et impayés visibles.', 'description' => 'Gestion locative intégrée : biens, locataires, échéanciers et journalisation comptable.', 'benefits' => ['Fiches biens et contrats', 'Échéancier loyers et relances', 'Journalisation automatique'], 'sort_order' => 50],
        ['name' => 'Marketing', 'sector_tag' => 'Marketing', 'hook' => 'Marketeurs, terrain et sessions alignés.', 'description' => 'Campagnes, agents terrain et dépenses commerciales avec rapports par session.', 'benefits' => ['Suivi agents et objectifs', 'Dépenses campagne tracées', 'Rapports par agent et zone'], 'sort_order' => 60],
        ['name' => 'Usines de transformation', 'sector_tag' => 'Industrie', 'hook' => 'MP vers produits finis maîtrisés.', 'description' => 'Production, stocks matières premières et produits finis pour une marge industrielle lisible.', 'benefits' => ['Stocks MP et produits finis', 'Suivi production et coûts', 'Achats et approvisionnements'], 'sort_order' => 70],
        ['name' => 'Super Marché', 'sector_tag' => 'Retail', 'hook' => 'Caisse rapide, stocks à jour.', 'description' => 'Grande surface et superette : POS, inventaires et marge par rayon en temps réel.', 'benefits' => ['POS multi-caisses rapide', 'Inventaires et ruptures', 'Marge et rotation par rayon'], 'sort_order' => 80],
        ['name' => 'Dépôts', 'sector_tag' => 'Logistique', 'hook' => 'Entrées, sorties et valorisation stock.', 'description' => 'Entrepôts et hubs logistiques : mouvements, transferts inter-sites et rapports de rotation.', 'benefits' => ['Entrées / sorties tracées', 'Transferts inter-dépôts', 'Valorisation et rotation stock'], 'sort_order' => 90],
    ];
    foreach ($rows as &$row) {
        $row['image_url'] = siteDefaultShowcaseScreenshot($row['name']);
    }
    unset($row);
    return $rows;
}

function siteSeedData(PDO $db): void
{
    siteEnsureTables($db);
    siteMigrateTrustedClientLogo($db);
    siteSeedContentData($db);

    if ((int)$db->query('SELECT COUNT(*) FROM t_site_showcase_clients')->fetchColumn() === 0) {
        $stmt = $db->prepare('INSERT INTO t_site_showcase_clients (name, sector_tag, hook, description, benefits_json, image_url, sort_order, is_active) VALUES (?,?,?,?,?,?,?,1)');
        foreach (siteDefaultClientsSeed() as $row) {
            $stmt->execute([
                $row['name'], $row['sector_tag'], $row['hook'], $row['description'],
                json_encode($row['benefits'], JSON_UNESCAPED_UNICODE),
                $row['image_url'], $row['sort_order'],
            ]);
        }
    }

    $st = $db->prepare('INSERT IGNORE INTO t_site_page_images (slot_key, label, image_url, alt_text) VALUES (?,?,?,?)');
    $st->execute(['marketing_banner', 'Bannière marketing', 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=1200&h=500&fit=crop', 'Pilotage entreprise IM-SYSTEM']);
    $st->execute(['hero_desktop', 'Hero capture bureau', 'assets/images/screenshots/02_dashboard.png', 'Dashboard IM-SYSTEM']);
    $st->execute(['hero_mobile', 'Hero capture mobile', 'assets/images/screenshots/05_caisse_encaissement.png', 'IM-SYSTEM mobile']);
    $st->execute(['og_image', 'Image Open Graph', 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=1200&h=630&fit=crop', 'IM-SYSTEM INVESTEE-GROUP']);

    siteRepairShowcaseClientImages($db);

    if ((int)$db->query('SELECT COUNT(*) FROM t_site_trusted_clients')->fetchColumn() === 0) {
        siteMigrateTrustedClientLogo($db);
        $stmt = $db->prepare('INSERT INTO t_site_trusted_clients (name, city, sector, since_year, modules, status_label, initials, logo_url, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,1)');
        foreach (siteDefaultTrustedClientsSeed() as $row) {
            $stmt->execute([
                $row['name'], $row['city'], $row['sector'], $row['since_year'],
                $row['modules'], $row['status_label'], $row['initials'],
                $row['logo_url'] ?? 'assets/images/logo.jpg',
                $row['sort_order'],
            ]);
        }
    }
}

function siteHandleUpload(string $field): ?string
{
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
        return null;
    }
    $err = (int)($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($err !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'Fichier trop volumineux (limite serveur PHP).',
            UPLOAD_ERR_FORM_SIZE => 'Fichier trop volumineux.',
            UPLOAD_ERR_PARTIAL => 'Téléversement incomplet — réessayez.',
            UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire PHP manquant.',
            UPLOAD_ERR_CANT_WRITE => 'Impossible d\'écrire le fichier sur le disque.',
            UPLOAD_ERR_EXTENSION => 'Une extension PHP a bloqué le téléversement.',
        ];
        throw new RuntimeException($messages[$err] ?? ('Échec téléversement (code ' . $err . ').'));
    }
    if (empty($_FILES[$field]['tmp_name']) || !is_uploaded_file($_FILES[$field]['tmp_name'])) {
        throw new RuntimeException('Fichier téléversé invalide.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES[$field]['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Format image non supporté (JPG, PNG, WEBP, GIF).');
    }
    $dir = siteUploadDir();
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Impossible de créer le dossier uploads.');
    }
    if (!is_writable($dir)) {
        throw new RuntimeException('Le dossier uploads/site_vitrine n\'est pas accessible en écriture.');
    }
    $name = 'sv_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $dir . DIRECTORY_SEPARATOR . $name)) {
        throw new RuntimeException('Échec upload fichier.');
    }
    return 'uploads/site_vitrine/' . $name;
}
