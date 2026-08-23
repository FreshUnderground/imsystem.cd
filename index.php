<?php
require_once __DIR__ . '/includes/public_router.php';

$path = siteRequestPublicPath();
if ($path !== '/' && siteDispatchPublicRoute(__DIR__)) {
    exit;
}
if ($path !== '/' && siteShouldServeNotFound($path)) {
    require __DIR__ . '/404.php';
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/config/site_helper.php';
if (function_exists('siteSendSecurityHeaders')) {
    siteSendSecurityHeaders();
}
siteRepairUtf16Assets();
$app = require __DIR__ . '/config/app.php';
$site = require __DIR__ . '/includes/site_data.php';
$siteDb = null;

$dbOk = false;
$clients = [];
$trustedClients = [];
$images = [];
try {
    $db = siteGetDb();
    siteEnsureTables($db);
    siteMigrateTrustedClientLogo($db);
    if (function_exists('siteEnsureContentTables')) {
        siteEnsureContentTables($db);
    }
    if (function_exists('siteRepairLegacyContent')) {
        siteRepairLegacyContent($db);
    }
    if ((int)$db->query("SELECT COUNT(*) FROM t_site_module_items WHERE icon LIKE '%?%'")->fetchColumn() > 0
        || (function_exists('siteModuleItemsNeedEncodingRepair') && siteModuleItemsNeedEncodingRepair($db))) {
        siteRepairEmojiContent($db);
    }
    $clients = siteGetClients($db, true);
    $trustedClients = siteGetTrustedClients($db, true);
    $images = siteGetImages($db);
    $siteDb = $db;
    $dbOk = true;
} catch (Throwable $e) {}

if ($dbOk && function_exists('siteMergeDynamicContent')) {
    $site = siteMergeDynamicContent($siteDb, $site);
}

if (empty($clients)) {
    $clients = $site['default_clients'];
}

$ogImage = siteImgUrl($images, 'og_image', rtrim($app['base_url'], '/') . '/' . ltrim($app['logo_url'], '/'));
$pageTitle = $app['site_name'] . ' | ERP offline-first — ' . $app['company'];
$metaDescription = 'IM-SYSTEM : ERP modulaire offline-first par INVESTEE-GROUP. Caisse, OHADA, stocks, écoles, hôtels. Demandez une démo. Bureaux en RDC. ' . ($app['contact_phone'] ?? '');
$canonicalUrl = rtrim($app['base_url'], '/') . '/';
$isHomePage = true;
$GLOBALS['sitePublicPage'] = 'home';
require __DIR__ . '/includes/page_top.php';

if (!$dbOk): ?>
<div class="db-banner">Base non connectée — <a href="install.php">Installer</a></div>
<?php endif;

/* Accueil allégé — détail produit/tarifs/entreprise sur pages dédiées */
require __DIR__ . '/includes/section_hero.php';
require __DIR__ . '/includes/section_trust.php';
require __DIR__ . '/includes/section_trusted_clients.php';
require __DIR__ . '/includes/section_projet.php';
require __DIR__ . '/includes/section_home_teaser.php';
require __DIR__ . '/includes/section_steps.php';
require __DIR__ . '/includes/section_testimonials.php';
require __DIR__ . '/includes/section_contact.php';
require __DIR__ . '/includes/section_faq.php';
require __DIR__ . '/includes/page_footer.php';
