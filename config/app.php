<?php
/**
 * Configuration generale du site IM-SYSTEM
 */
require_once __DIR__ . '/env.php';

$hash = siteEnv('ADMIN_PASSWORD_HASH', '');
if ($hash === '') {
    // Fallback local uniquement — changer via .env en production
    $hash = '$2y$10$6uv5ojHbmYZF/GDvyTTmlO/yPzQNBXyyhWY6eJkNaav4py9MbosZW';
}

return [
    'site_name'     => 'IM-SYSTEM',
    'company'       => 'INVESTEE-GROUP',
    'tagline'       => 'Plateforme de gestion intégrée',
    'base_url'      => siteEnv('APP_BASE_URL', 'http://imsystem.test'),
    'app_env'       => siteEnv('APP_ENV', 'local'),
    'contact_email' => siteEnv('CONTACT_EMAIL', 'investeegroupsarl@gmail.com'),
    'contact_phone' => siteEnv('CONTACT_PHONE', '+243 975 955 375'),
    'whatsapp'      => siteEnv('WHATSAPP', '243975955375'),
    'notify_email'  => siteEnv('NOTIFY_EMAIL', '') ?: siteEnv('CONTACT_EMAIL', 'investeegroupsarl@gmail.com'),
    'platform_url'  => siteEnv('PLATFORM_URL', 'https://app.imsystem.cd'),
    'demo_app_url'  => siteEnv('DEMO_APP_URL', 'https://app.imsystem.cd/#/licence?demo=1'),
    'company_url'   => siteEnv('COMPANY_URL', 'https://www.investee-group.com'),
    // APIs ERP Flutter (sous-domaine dédié)
    'erp_api_url'   => siteEnv('ERP_API_URL', 'https://api.imsystem.cd/real_db_apis'),
    // Ressources — à personnaliser dans .env
    'docs_url'      => siteEnv('DOCS_URL', 'https://imsystem.cd'),
    'tutorials_url' => siteEnv('TUTORIALS_URL', ''),
    // Licences (catalogue) restent sur le site imsystem.cd
    'licence_api_url' => siteEnv('LICENCE_API_URL', '') ?: (rtrim(siteEnv('APP_BASE_URL', 'https://imsystem.cd'), '/') . '/api'),
    'logo_url'      => 'assets/images/logo.jpg',
    'offices'       => ['Butembo', 'Beni', 'Goma', 'Kinshasa', 'Lubumbashi', 'Bunia', 'Isiro'],
    'admin_password_hash' => $hash,
];
