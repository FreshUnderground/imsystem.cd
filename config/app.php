<?php
/**
 * Configuration generale du site IM-SYSTEM
 */
require_once __DIR__ . '/env.php';

$hash = siteEnv('ADMIN_PASSWORD_HASH', '');
if ($hash === '' && siteIsLocal()) {
    // Fallback dev local uniquement — obligatoire en production via .env
    $hash = '$2y$10$6uv5ojHbmYZF/GDvyTTmlO/yPzQNBXyyhWY6eJkNaav4py9MbosZW';
}

$baseUrl = siteResolveBaseUrl();

return [
    'site_name'     => 'IM-SYSTEM',
    'company'       => 'INVESTEE-GROUP',
    'tagline'       => 'Plateforme de gestion intégrée',
    'base_url'      => $baseUrl,
    'app_env'       => siteEnv('APP_ENV', 'local'),
    'contact_email' => siteEnv('CONTACT_EMAIL', 'investeegroupsarl@gmail.com'),
    'contact_phone' => siteEnv('CONTACT_PHONE', '+243 975 955 375'),
    'whatsapp'      => siteEnv('WHATSAPP', '243975955375'),
    'notify_email'  => siteEnv('NOTIFY_EMAIL', '') ?: siteEnv('CONTACT_EMAIL', 'investeegroupsarl@gmail.com'),
    'platform_url'  => siteEnv('PLATFORM_URL', 'https://app.imsystem.cd'),
    'demo_app_url'  => siteEnv('DEMO_APP_URL', 'https://app.imsystem.cd'),
    'company_url'   => siteEnv('COMPANY_URL', 'https://www.investee-group.com'),
    // APIs ERP Flutter (sous-domaine dédié)
    'erp_api_url'   => siteEnv('ERP_API_URL', 'https://api.imsystem.cd/real_db_apis'),
    // Ressources — à personnaliser dans .env
    'docs_url'      => siteEnv('DOCS_URL', '') ?: $baseUrl,
    'tutorials_url' => siteEnv('TUTORIALS_URL', ''),
    // Licences (catalogue) restent sur le site imsystem.cd
    'licence_api_url' => siteEnv('LICENCE_API_URL', '') ?: ($baseUrl . '/api'),
    'logo_url'      => 'assets/images/logo.jpg',
    'offices'       => ['Butembo', 'Beni', 'Goma', 'Kinshasa', 'Lubumbashi', 'Bunia', 'Isiro'],
    'admin_password_hash' => $hash,
    // true = /tarifs ; false = /tarifs.php (secours si rewrite nginx absent)
    // En production on garde les URLs propres : le routeur index.php + dossiers /*/index.php les servent.
    'pretty_urls' => filter_var(
        siteEnv('PRETTY_URLS', '1'),
        FILTER_VALIDATE_BOOLEAN
    ),
];
