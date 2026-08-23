<?php
require_once __DIR__ . '/includes/bootstrap_public.php';
extract(siteBootstrapPublicPage());

$isHomePage = false;
$GLOBALS['sitePublicPage'] = 'tarifs';
$pageTitle = 'Tarifs & packs | ' . $app['site_name'];
$metaDescription = 'Tarifs IM-SYSTEM en USD : licences pack, suivi 2 $/mois, packs métiers commerce, école, hôtel. INVESTEE-GROUP — RDC.';
$canonicalUrl = rtrim($app['base_url'], '/') . sitePublicPath('tarifs');
$ogImage = siteImgUrl($images, 'og_image', rtrim($app['base_url'], '/') . '/' . ltrim($app['logo_url'], '/'));
require __DIR__ . '/includes/page_top.php';

$pageHeroEyebrow = 'Offre';
$pageHeroTitle = 'Tarifs & packs métiers';
$pageHeroLead = 'Licences en USD, suivi à 2 $/mois, packs commerce, école, hôtel — transparents et adaptés au terrain en RDC.';
require __DIR__ . '/includes/section_page_hero.php';

require __DIR__ . '/includes/section_sectors.php';
require __DIR__ . '/includes/section_pricing.php';
require __DIR__ . '/includes/section_compare.php';
require __DIR__ . '/includes/section_contact.php';
require __DIR__ . '/includes/page_footer.php';
