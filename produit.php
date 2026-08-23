<?php
require_once __DIR__ . '/includes/bootstrap_public.php';
extract(siteBootstrapPublicPage());

$isHomePage = false;
$GLOBALS['sitePublicPage'] = 'produit';
$pageTitle = 'Produit & modules | ' . $app['site_name'];
$metaDescription = 'Modules IM-SYSTEM à la carte : caisse, stocks, OHADA, écoles, hôtels. ERP offline-first multi-plateforme par INVESTEE-GROUP.';
$canonicalUrl = rtrim($app['base_url'], '/') . sitePublicPath('produit');
$ogImage = siteImgUrl($images, 'og_image', rtrim($app['base_url'], '/') . '/' . ltrim($app['logo_url'], '/'));
require __DIR__ . '/includes/page_top.php';

$pageHeroEyebrow = 'Produit';
$pageHeroTitle = 'Modules & fonctionnalités IM-SYSTEM';
$pageHeroLead = 'Caisse, OHADA, stocks, écoles, hôtels — ERP modulaire offline-first, activable à la carte selon votre métier.';
require __DIR__ . '/includes/section_page_hero.php';

require __DIR__ . '/includes/section_modules.php';
require __DIR__ . '/includes/section_platforms.php';
require __DIR__ . '/includes/section_features.php';
require __DIR__ . '/includes/section_apercu.php';
require __DIR__ . '/includes/section_contact.php';
require __DIR__ . '/includes/page_footer.php';
