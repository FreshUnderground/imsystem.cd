<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/config/site_helper.php';
siteRepairUtf16Assets();
$app = require __DIR__ . '/config/app.php';
$site = require __DIR__ . '/includes/site_data.php';
$isHomePage = false;
$pageTitle = 'Politique de confidentialité | ' . $app['site_name'];
$metaDescription = 'Politique de confidentialité IM-SYSTEM — traitement des données de contact et de démo par INVESTEE-GROUP.';
$canonicalUrl = rtrim($app['base_url'], '/') . '/politique-confidentialite';
$ogImage = rtrim($app['base_url'], '/') . '/' . ltrim($app['logo_url'], '/');
require __DIR__ . '/includes/page_top.php';
?>
<main class="legal-page">
  <div class="container legal-wrap">
    <nav class="article-breadcrumb" aria-label="Fil d'Ariane">
      <a href="<?= siteEscape(siteNavHref('accueil')) ?>">Accueil</a>
      <span aria-hidden="true">/</span>
      <span>Confidentialité</span>
    </nav>
    <h1>Politique de confidentialité</h1>
    <p class="legal-updated">Dernière mise à jour : <?= date('d/m/Y') ?></p>

    <section>
      <h2>1. Responsable du traitement</h2>
      <p><strong>INVESTEE-GROUP</strong> (produit IM-SYSTEM), joignable à <a href="mailto:<?= siteEscape($app['contact_email']) ?>"><?= siteEscape($app['contact_email']) ?></a> / <?= siteEscape($app['contact_phone']) ?>.</p>
    </section>

    <section>
      <h2>2. Données collectées</h2>
      <p>Nous pouvons collecter, lorsque vous les fournissez :</p>
      <ul>
        <li>Identité et coordonnées (nom, e-mail, téléphone, organisation)</li>
        <li>Message de demande de démo, devis ou support</li>
        <li>Données techniques de base (adresse IP, journal de sécurité anti-spam) lors de l’envoi de formulaires</li>
        <li>Statistiques d’usage anonymisées ou agrégées (si outils d’analyse activés)</li>
      </ul>
    </section>

    <section>
      <h2>3. Finalités</h2>
      <ul>
        <li>Répondre à vos demandes (démo, devis, support)</li>
        <li>Assurer le suivi commercial et relation client</li>
        <li>Sécuriser le site (anti-spam, prévention des abus)</li>
        <li>Améliorer le produit et le site marketing</li>
      </ul>
    </section>

    <section>
      <h2>4. Base et durée</h2>
      <p>Le traitement repose sur votre demande (prise de contact / intérêt légitime commercial B2B). Les messages de contact sont conservés le temps nécessaire au suivi, puis archivés ou supprimés selon la politique interne (en pratique, jusqu’à 24 mois sauf obligation légale contraire).</p>
    </section>

    <section>
      <h2>5. Destinataires</h2>
      <p>Les données sont accessibles aux équipes INVESTEE-GROUP habilitées (commercial, support, technique). Elles ne sont pas vendues. Des prestataires techniques (hébergement, e-mail) peuvent les traiter pour notre compte.</p>
    </section>

    <section>
      <h2>6. Cookies</h2>
      <p>Le site utilise des cookies techniques nécessaires au fonctionnement (session, sécurité CSRF). Des cookies de mesure d’audience peuvent être ajoutés ultérieurement ; le cas échéant, une information dédiée sera affichée.</p>
    </section>

    <section>
      <h2>7. Vos droits</h2>
      <p>Vous pouvez demander l’accès, la rectification ou la suppression de vos données de contact en écrivant à <a href="mailto:<?= siteEscape($app['contact_email']) ?>"><?= siteEscape($app['contact_email']) ?></a>. Nous répondrons dans un délai raisonnable.</p>
    </section>

    <section>
      <h2>8. Sécurité</h2>
      <p>Des mesures techniques et organisationnelles sont appliquées (HTTPS recommandé en production, protection CSRF, limitation de débit sur les API publiques). Aucun système n’étant infaillible, signalez tout incident à <?= siteEscape($app['contact_email']) ?>.</p>
    </section>
  </div>
</main>
<?php require __DIR__ . '/includes/page_footer.php'; ?>
