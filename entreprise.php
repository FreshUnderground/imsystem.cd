<?php
require_once __DIR__ . '/includes/bootstrap_public.php';
extract(siteBootstrapPublicPage());

$isHomePage = false;
$GLOBALS['sitePublicPage'] = 'entreprise';
$pageTitle = 'Entreprise & ressources | ' . $app['site_name'];
$metaDescription = 'Équipe INVESTEE-GROUP, actualités IM-SYSTEM, documentation et tutoriels. Présence à Butembo, Goma, Kinshasa et plus.';
$canonicalUrl = rtrim($app['base_url'], '/') . sitePublicPath('entreprise');
$ogImage = siteImgUrl($images, 'og_image', rtrim($app['base_url'], '/') . '/' . ltrim($app['logo_url'], '/'));
require __DIR__ . '/includes/page_top.php';

$pageHeroEyebrow = 'Entreprise';
$pageHeroTitle = 'INVESTEE-GROUP & ressources IM-SYSTEM';
$pageHeroLead = 'Équipe terrain en RDC, actualités produit, documentation, tutoriels et support local dans 7 bureaux.';
require __DIR__ . '/includes/section_page_hero.php';

require __DIR__ . '/includes/section_equipe.php';
require __DIR__ . '/includes/section_testimonials.php';
require __DIR__ . '/includes/section_updates.php';
require __DIR__ . '/includes/section_ressources.php';
require __DIR__ . '/includes/section_faq.php';
require __DIR__ . '/includes/section_partners.php';
require __DIR__ . '/includes/section_contact.php';
require __DIR__ . '/includes/page_footer.php';
