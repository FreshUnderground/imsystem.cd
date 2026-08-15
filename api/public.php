<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/site_helper.php';

try {
    $db = siteGetDb();
    siteEnsureTables($db);

    echo json_encode([
        'success' => true,
        'pricing' => siteGetApiPricing($db),
        'images'  => siteGetImages($db),
        'clients' => siteGetClients($db, true),
        'trusted_clients' => siteGetTrustedClients($db, true),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => siteIsLocal() ? $e->getMessage() : 'Erreur serveur',
    ], JSON_UNESCAPED_UNICODE);
}
