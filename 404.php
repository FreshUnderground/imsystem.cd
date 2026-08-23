<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
http_response_code(404);
require_once __DIR__ . '/config/site_helper.php';
if (function_exists('siteSendSecurityHeaders')) {
    siteSendSecurityHeaders();
}
$app = require __DIR__ . '/config/app.php';

$isHomePage = false;
$pageTitle = 'Page introuvable | ' . $app['site_name'];
$metaDescription = 'La page demandée n\'existe pas ou a été déplacée.';
$canonicalUrl = rtrim($app['base_url'], '/') . '/404';
$ogImage = rtrim($app['base_url'], '/') . '/' . ltrim($app['logo_url'], '/');
require __DIR__ . '/includes/page_top.php';
?>
<main class="article-page">
  <div class="container article-wrap" style="text-align:center;padding:80px 0 100px">
    <p class="label-tag">Erreur 404</p>
    <h1 style="font-size:clamp(2rem,5vw,3rem);margin:12px 0 16px">Page introuvable</h1>
    <p style="color:var(--muted);max-width:520px;margin:0 auto 28px">
      Le lien est peut-être expiré ou la page a été déplacée. Retournez à l'accueil ou contactez INVESTEE-GROUP.
    </p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
      <a href="/" class="btn btn-primary">Accueil</a>
      <a href="<?= siteEscape(siteRequestDemoUrl()) ?>" class="btn btn-secondary">Demander une démo</a>
      <a href="<?= siteEscape(siteTryAppUrl()) ?>" class="btn btn-ghost" target="_blank" rel="noopener">Essayer l'application</a>
    </div>
  </div>
</main>
<?php require __DIR__ . '/includes/page_footer.php'; ?>
