<?php
/**
 * Bootstrap commun pages publiques (hors accueil).
 * @return array{app:array,site:array,dbOk:bool,images:array}
 */
function siteBootstrapPublicPage(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    require_once __DIR__ . '/../config/site_helper.php';
    if (function_exists('siteSendSecurityHeaders')) {
        siteSendSecurityHeaders();
    }
    siteRepairUtf16Assets();
    $app = require __DIR__ . '/../config/app.php';
    $site = require __DIR__ . '/site_data.php';
    $dbOk = false;
    $images = [];
    try {
        $db = siteGetDb();
        siteEnsureTables($db);
        siteMigrateTrustedClientLogo($db);
        if (function_exists('siteEnsureContentTables')) {
            siteEnsureContentTables($db);
        }
        if (function_exists('siteRepairLegacyContent')) {
            siteRepairLegacyContent($db);
        }
        $images = siteGetImages($db);
        if (function_exists('siteMergeDynamicContent')) {
            $site = siteMergeDynamicContent($db, $site);
        }
        $dbOk = true;
    } catch (Throwable $e) {
    }
    return compact('app', 'site', 'dbOk', 'images');
}
