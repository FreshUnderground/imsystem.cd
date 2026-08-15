<?php
/**
 * Page dédiée demande de démo — norme SaaS conversion
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/config/site_helper.php';
siteRepairUtf16Assets();
$app = require __DIR__ . '/config/app.php';
$site = require __DIR__ . '/includes/site_data.php';

$isHomePage = false;
$pageTitle = 'Demander une démo | ' . $app['site_name'];
$metaDescription = 'Planifiez une démo IM-SYSTEM avec INVESTEE-GROUP : caisse, OHADA, stocks, écoles et hôtels. Réponse sous 24–48 h ouvrées.';
$canonicalUrl = rtrim($app['base_url'], '/') . '/demo';
$ogImage = rtrim($app['base_url'], '/') . '/' . ltrim($app['logo_url'], '/');

try {
    $db = siteGetDb();
    siteEnsureTables($db);
    if (function_exists('siteEnsureContentTables')) {
        siteEnsureContentTables($db);
    }
    if (function_exists('siteMergeDynamicContent')) {
        $site = siteMergeDynamicContent($db, $site);
    }
} catch (Throwable $e) {
}

require __DIR__ . '/includes/page_top.php';
?>
<main class="demo-page">
  <div class="container demo-layout">
    <div class="demo-copy">
      <span class="label-tag">Essai guidé</span>
      <h1>Demandez une démo IM-SYSTEM</h1>
      <p class="demo-lead">En 30 minutes, un conseiller INVESTEE-GROUP vous montre la caisse, la sync offline, vos modules métier et un scénario adapté à votre activité.</p>
      <ul class="demo-bullets">
        <li>Démo personnalisée (commerce, école, hôtel, ONG…)</li>
        <li>Tarifs et packs clarifiés</li>
        <li>Accès essai application possible</li>
        <li>Support local en RDC (<?= siteEscape(implode(', ', array_slice($app['offices'] ?? [], 0, 4))) ?>…)</li>
      </ul>
      <p class="demo-alt">Déjà prêt ? <a href="<?= siteEscape(siteDemoAppUrl()) ?>" target="_blank" rel="noopener" data-cta="demo_page_try">Essayer l’application maintenant</a></p>
    </div>
    <div class="demo-form-wrap" id="contact">
      <?php
      // Réutilise le formulaire contact existant dans un contexte page démo
      $demoPageMode = true;
      require __DIR__ . '/includes/section_contact.php';
      ?>
    </div>
  </div>
</main>
<?php require __DIR__ . '/includes/page_footer.php'; ?>
