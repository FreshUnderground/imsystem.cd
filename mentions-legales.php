<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/config/site_helper.php';
siteRepairUtf16Assets();
$app = require __DIR__ . '/config/app.php';
$site = require __DIR__ . '/includes/site_data.php';
$isHomePage = false;
$pageTitle = 'Mentions légales | ' . $app['site_name'];
$metaDescription = 'Mentions légales du site IM-SYSTEM — INVESTEE-GROUP, Butembo, République Démocratique du Congo.';
$canonicalUrl = rtrim($app['base_url'], '/') . '/mentions-legales';
$ogImage = rtrim($app['base_url'], '/') . '/' . ltrim($app['logo_url'], '/');
require __DIR__ . '/includes/page_top.php';
?>
<main class="legal-page">
  <div class="container legal-wrap">
    <nav class="article-breadcrumb" aria-label="Fil d'Ariane">
      <a href="<?= siteEscape(siteNavHref('accueil')) ?>">Accueil</a>
      <span aria-hidden="true">/</span>
      <span>Mentions légales</span>
    </nav>
    <h1>Mentions légales</h1>
    <p class="legal-updated">Dernière mise à jour : <?= date('d/m/Y') ?></p>

    <section>
      <h2>1. Éditeur du site</h2>
      <p>Le site <strong>IM-SYSTEM</strong> est édité par <strong>INVESTEE-GROUP</strong>, société de services informatiques et d’édition logicielle.</p>
      <ul>
        <li>Siège / bureau principal : Butembo, Nord-Kivu, République Démocratique du Congo</li>
        <li>Bureaux : <?= siteEscape(implode(', ', $app['offices'] ?? [])) ?></li>
        <li>E-mail : <a href="mailto:<?= siteEscape($app['contact_email']) ?>"><?= siteEscape($app['contact_email']) ?></a></li>
        <li>Téléphone : <a href="tel:<?= siteEscape(preg_replace('/\s+/', '', $app['contact_phone'])) ?>"><?= siteEscape($app['contact_phone']) ?></a></li>
        <li>Site produit : <a href="<?= siteEscape($app['platform_url']) ?>" target="_blank" rel="noopener"><?= siteEscape($app['platform_url']) ?></a></li>
        <li>Site société : <a href="<?= siteEscape($app['company_url']) ?>" target="_blank" rel="noopener"><?= siteEscape($app['company_url']) ?></a></li>
      </ul>
    </section>

    <section>
      <h2>2. Hébergement</h2>
      <p>Selon l’environnement de déploiement, le site peut être hébergé sur l’infrastructure d’INVESTEE-GROUP ou chez un prestataire d’hébergement web. Pour toute question technique relative à l’hébergement, contactez <?= siteEscape($app['contact_email']) ?>.</p>
    </section>

    <section>
      <h2>3. Propriété intellectuelle</h2>
      <p>L’ensemble des contenus du site (textes, visuels, logos, captures d’écran, documentation, marques IM-SYSTEM et INVESTEE-GROUP) est protégé. Toute reproduction non autorisée est interdite, sauf usage privé et non commercial.</p>
    </section>

    <section>
      <h2>4. Responsabilité</h2>
      <p>Les informations présentées (fonctionnalités, tarifs indicatifs, offres) sont fournies à titre informatif et peuvent évoluer. INVESTEE-GROUP s’efforce d’assurer l’exactitude des contenus, sans garantie d’exhaustivité. L’utilisation de l’application IM-SYSTEM est régie par les conditions contractuelles de licence et de support.</p>
    </section>

    <section>
      <h2>5. Données personnelles</h2>
      <p>Le traitement des données collectées via les formulaires est décrit dans la <a href="/politique-confidentialite">politique de confidentialité</a>.</p>
    </section>

    <section>
      <h2>6. Contact</h2>
      <p>Pour toute demande légale ou commerciale : <a href="<?= siteEscape(siteNavHref('contact')) ?>">formulaire de contact</a> ou <?= siteEscape($app['contact_email']) ?>.</p>
    </section>
  </div>
</main>
<?php require __DIR__ . '/includes/page_footer.php'; ?>
