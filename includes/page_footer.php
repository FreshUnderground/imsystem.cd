<footer>
  <div class="container">
    <div class="footer-top">
      <div class="footer-brand">
        <a href="<?= siteEscape(siteNavHref('accueil')) ?>" class="brand footer-brand-link">
          <span class="brand-logo brand-logo-footer" data-admin-gate data-admin-href="admin/" role="button" title="IM-SYSTEM" tabindex="0">
            <img src="<?= siteEscape($app['logo_url']) ?>" alt="<?= siteEscape($app['site_name']) ?>" width="48" height="48" draggable="false" />
          </span>
          <span class="brand-text"><strong>IM-SYSTEM</strong><span>INVESTEE-GROUP</span></span>
        </a>
        <p>ERP multi-plateforme offline-first : PC, Mac, Linux, iPhone et Android. Caisse, OHADA, stocks, écoles et hôtels. 7 bureaux en RDC.</p>
        <p class="footer-offices"><?= siteEscape(implode(' · ', $app['offices'])) ?></p>
      </div>
      <div>
        <h4>Produit</h4>
        <a href="<?= siteEscape(siteNavHref('fonctionnalites')) ?>">Fonctionnalités</a>
        <a href="<?= siteEscape(siteNavHref('plateformes')) ?>">Multi-plateforme</a>
        <a href="<?= siteEscape(siteNavHref('modules')) ?>">Modules</a>
        <a href="<?= siteEscape(siteNavHref('apercu')) ?>">Aperçu</a>
        <a href="<?= siteEscape(siteNavHref('tarifs')) ?>">Tarifs</a>
        <a href="<?= siteEscape(siteNavHref('nouveautes')) ?>">Nouveautés</a>
      </div>
      <div>
        <h4>Entreprise</h4>
        <a href="<?= siteEscape(siteNavHref('clients')) ?>">Clients</a>
        <a href="<?= siteEscape(siteNavHref('equipe')) ?>">Équipe</a>
        <a href="<?= siteEscape(siteNavHref('temoignages')) ?>">Témoignages</a>
        <a href="<?= siteEscape(siteNavHref('faq')) ?>">FAQ</a>
        <a href="<?= siteEscape(siteNavHref('contact')) ?>">Contact</a>
      </div>
      <div>
        <h4>Contact</h4>
        <a href="tel:<?= siteEscape(preg_replace('/\s+/', '', $app['contact_phone'])) ?>"><?= siteEscape($app['contact_phone']) ?></a>
        <a href="mailto:<?= siteEscape($app['contact_email']) ?>"><?= siteEscape($app['contact_email']) ?></a>
        <a href="<?= siteEscape(siteRequestDemoUrl()) ?>">Demander une démo</a>
        <a href="<?= siteEscape(siteTryAppUrl()) ?>" target="_blank" rel="noopener">Essayer l'application</a>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= siteEscape($app['company']) ?> &mdash; IM-SYSTEM</span>
      <span class="footer-legal">
        <a href="<?= siteEscape(sitePageHref('mentions-legales')) ?>">Mentions légales</a>
        <a href="<?= siteEscape(sitePageHref('politique-confidentialite')) ?>">Confidentialité</a>
        <a href="<?= siteEscape(siteRequestDemoUrl()) ?>">Réserver une démo</a>
      </span>
    </div>
  </div>
</footer>

<?php require __DIR__ . '/chat_widget.php'; ?>

<button type="button" class="btt" id="backToTop" title="Retour en haut" aria-label="Haut de page">&#8593;</button>
<div class="toast" id="toast">Lien copie !</div>

<div class="im-gallery" id="imGallery" hidden role="dialog" aria-modal="true" aria-label="Galerie">
  <button type="button" class="im-gallery-close" id="imGalleryClose" aria-label="Fermer">&times;</button>
  <button type="button" class="im-gallery-nav im-gallery-prev" id="imGalleryPrev" aria-label="Précédent">&#10094;</button>
  <figure class="im-gallery-stage">
    <img id="imGalleryImg" alt="" />
    <figcaption>
      <span id="imGalleryCaption"></span>
      <span id="imGalleryCounter" class="im-gallery-counter"></span>
    </figcaption>
  </figure>
  <button type="button" class="im-gallery-nav im-gallery-next" id="imGalleryNext" aria-label="Suivant">&#10095;</button>
</div>

<div class="yt-player" id="ytPlayer" hidden role="dialog" aria-modal="true" aria-label="Lecteur vidéo">
  <div class="yt-player-dialog">
    <div class="yt-player-bar">
      <strong id="ytPlayerTitle">Tutoriel</strong>
      <button type="button" class="yt-player-close" id="ytPlayerClose" aria-label="Fermer">&times;</button>
    </div>
    <div class="yt-player-frame-wrap">
      <iframe id="ytPlayerFrame" title="Tutoriel YouTube" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
    </div>
  </div>
</div>

<script src="js/main.js?v=36"></script>
<script src="js/chat.js?v=3"></script>
<script src="js/gallery.js?v=2"></script>
<script src="js/resources.js?v=1"></script>
</body>
</html>
