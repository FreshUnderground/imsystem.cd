<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= siteEscape($pageTitle) ?></title>
  <meta name="description" content="<?= siteEscape($metaDescription ?? 'IM-SYSTEM : ERP modulaire offline-first par INVESTEE-GROUP. Caisse, OHADA, stocks, écoles, hôtels. Bureaux à Butembo, Goma, Kinshasa et plus. +243 975 955 375') ?>" />
  <?php
    if (function_exists('siteSendSecurityHeaders')) {
        siteSendSecurityHeaders();
    }
    $canonicalUrl = $canonicalUrl ?? (rtrim($app['base_url'] ?? '', '/') . ($_SERVER['REQUEST_URI'] ?? '/'));
    // Ne jamais exposer index.php dans le canonical
    $canonicalUrl = preg_replace('~/index\.php(\?|$)~i', '/$1', $canonicalUrl) ?? $canonicalUrl;
    // Jamais imsystem.test en canonical (mauvais .env prod)
    $publicBase = rtrim((string)($app['base_url'] ?? 'https://imsystem.cd'), '/');
    $canonicalUrl = preg_replace('~https?://imsystem\.test~i', $publicBase, $canonicalUrl) ?? $canonicalUrl;
    // Conserver article.php si pretty URLs off ; sinon retirer .php
    if (!preg_match('~/article\.php(\?|$)~i', $canonicalUrl)) {
        if (!empty($app['pretty_urls'])) {
            $canonicalUrl = preg_replace('~\.php(\?|$)~i', '$1', $canonicalUrl) ?? $canonicalUrl;
        }
    }
    $ogType = $ogType ?? 'website';
  ?>
  <link rel="canonical" href="<?= siteEscape($canonicalUrl) ?>" />
  <meta property="og:type" content="<?= siteEscape($ogType) ?>" />
  <meta property="og:locale" content="fr_FR" />
  <meta property="og:site_name" content="<?= siteEscape($app['site_name']) ?>" />
  <meta property="og:title" content="<?= siteEscape($pageTitle) ?>" />
  <meta property="og:description" content="<?= siteEscape($metaDescription ?? '') ?>" />
  <meta property="og:url" content="<?= siteEscape($canonicalUrl) ?>" />
  <meta property="og:image" content="<?= siteEscape($ogImage) ?>" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="<?= siteEscape($pageTitle) ?>" />
  <meta name="twitter:description" content="<?= siteEscape($metaDescription ?? '') ?>" />
  <meta name="twitter:image" content="<?= siteEscape($ogImage) ?>" />
  <?= siteCsrfMeta() ?>
  <link rel="icon" href="<?= siteEscape($app['logo_url']) ?>" type="image/jpeg" />
  <meta name="theme-color" content="#0a1628" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&family=Sora:wght@500;600;700&display=swap" rel="stylesheet" />
  <link rel="preload" href="<?= siteEscape($app['logo_url']) ?>" as="image" />
  <link rel="stylesheet" href="css/style.css?v=52" />
  <link rel="stylesheet" href="css/saas-sections.css?v=34" />
  <?php if (!empty($isHomePage) && !empty($site) && is_array($site)): ?>
  <?= siteRenderJsonLd($app, $site) ?>
  <?php endif; ?>
  <noscript><style>.reveal{opacity:1!important;transform:none!important}</style></noscript>
</head>
<body class="<?= !empty($isHomePage) ? 'is-home' : 'is-inner' ?>">
<?php $GLOBALS['isHomePage'] = !empty($isHomePage); ?>
<div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>

<nav class="nav" id="nav">
  <div class="container nav-inner">
    <a href="<?= siteEscape(siteNavHref('accueil')) ?>" class="brand">
      <span class="brand-logo"><img src="<?= siteEscape($app['logo_url']) ?>" alt="<?= siteEscape($app['site_name']) ?>" width="44" height="44" /></span>
      <span class="brand-text">
        <strong><?= siteEscape($app['site_name']) ?></strong>
        <span><?= siteEscape($app['company']) ?></span>
      </span>
    </a>
    <button class="nav-toggle" id="navToggle" aria-label="Ouvrir le menu" aria-expanded="false" type="button">
      <span class="nav-toggle-bar" aria-hidden="true"></span>
      <span class="nav-toggle-bar" aria-hidden="true"></span>
      <span class="nav-toggle-bar" aria-hidden="true"></span>
    </button>
    <div class="nav-links" id="navLinks">
      <div class="nav-menu">
        <a href="<?= siteEscape(siteNavHref('clients')) ?>" class="nav-link" data-nav>Clients</a>

        <div class="nav-item has-dropdown">
          <button type="button" class="nav-link nav-drop-toggle" aria-expanded="false">Produit <span class="nav-caret" aria-hidden="true">&#9662;</span></button>
          <div class="nav-dropdown" role="menu">
            <a href="<?= siteEscape(siteNavHref('fonctionnalites')) ?>" role="menuitem" data-nav>Fonctionnalités</a>
            <a href="<?= siteEscape(siteNavHref('plateformes')) ?>" role="menuitem" data-nav>Multi-plateforme</a>
            <a href="<?= siteEscape(siteNavHref('modules')) ?>" role="menuitem" data-nav>Modules</a>
            <a href="<?= siteEscape(siteNavHref('apercu')) ?>" role="menuitem" data-nav>Aperçu</a>
            <a href="<?= siteEscape(siteNavHref('nouveautes')) ?>" role="menuitem" data-nav>Nouveautés</a>
          </div>
        </div>

        <div class="nav-item has-dropdown">
          <button type="button" class="nav-link nav-drop-toggle" aria-expanded="false">Offre <span class="nav-caret" aria-hidden="true">&#9662;</span></button>
          <div class="nav-dropdown" role="menu">
            <a href="<?= siteEscape(siteNavHref('secteurs')) ?>" role="menuitem" data-nav>Packs métier</a>
            <a href="<?= siteEscape(siteNavHref('tarifs')) ?>" role="menuitem" data-nav>Tarifs</a>
            <a href="<?= siteEscape(siteNavHref('comparatif')) ?>" role="menuitem" data-nav>Comparatif</a>
          </div>
        </div>

        <a href="<?= siteEscape(siteNavHref('contact')) ?>" class="nav-link" data-nav>Contact</a>

        <div class="nav-item has-dropdown">
          <button type="button" class="nav-link nav-drop-toggle" aria-expanded="false">Entreprise <span class="nav-caret" aria-hidden="true">&#9662;</span></button>
          <div class="nav-dropdown" role="menu">
            <a href="<?= siteEscape(siteNavHref('equipe')) ?>" role="menuitem" data-nav>Notre équipe</a>
            <a href="<?= siteEscape(siteNavHref('temoignages')) ?>" role="menuitem" data-nav>Témoignages</a>
            <a href="<?= siteEscape(siteNavHref('ressources')) ?>" role="menuitem" data-nav>Docs &amp; tutos</a>
            <a href="<?= siteEscape(siteNavHref('faq')) ?>" role="menuitem" data-nav>FAQ</a>
          </div>
        </div>
      </div>
      <a href="<?= siteEscape(siteRequestDemoUrl()) ?>" class="btn btn-primary btn-sm nav-cta" data-cta="demo_nav">Demander une démo</a>
      <a href="<?= siteEscape(siteTryAppUrl()) ?>" class="btn btn-ghost btn-sm nav-cta-secondary" target="_blank" rel="noopener" data-cta="try_app_nav">Essayer l'app</a>
    </div>
  </div>
  <div class="nav-backdrop" id="navBackdrop" hidden></div>
</nav>
