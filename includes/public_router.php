<?php
declare(strict_types=1);

/**
 * Route les pages publiques quand le serveur renvoie tout vers index.php
 * (nginx try_files → index.php, hébergeur mutualisé, etc.).
 */
function siteDispatchPublicRoute(string $root): bool
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($uri, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
        $path = '/';
    }
    $path = rawurldecode($path);
    // Normaliser (sans slash final sauf racine)
    if ($path !== '/' && str_ends_with($path, '/')) {
        $path = rtrim($path, '/') ?: '/';
    }

    // Articles : /article/12
    if (preg_match('#^/article/([0-9]+)$#', $path, $m)) {
        $_GET['id'] = $m[1];
        $file = $root . DIRECTORY_SEPARATOR . 'article.php';
        if (is_file($file)) {
            require $file;
            return true;
        }
        return false;
    }

    static $routes = [
        '/produit' => 'produit.php',
        '/entreprise' => 'entreprise.php',
        '/tarifs' => 'tarifs.php',
        '/demo' => 'demo.php',
        '/mentions-legales' => 'mentions-legales.php',
        '/politique-confidentialite' => 'politique-confidentialite.php',
        '/sitemap' => 'sitemap.php',
        '/robots.txt' => null, // fichier statique
    ];

    if (!isset($routes[$path])) {
        return false;
    }

    $script = $routes[$path];
    if ($script === null) {
        return false;
    }

    $file = $root . DIRECTORY_SEPARATOR . $script;
    if (!is_file($file)) {
        return false;
    }

    require $file;
    return true;
}

/**
 * Chemin demandé hors fichiers statiques / zones réservées.
 * Utilisé pour servir une vraie 404 quand nginx tombe sur index.php.
 */
function siteRequestPublicPath(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($uri, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
        return '/';
    }
    $path = rawurldecode($path);
    if ($path !== '/' && str_ends_with($path, '/')) {
        $path = rtrim($path, '/') ?: '/';
    }
    return $path;
}

function siteShouldServeNotFound(string $path): bool
{
    if ($path === '/' || $path === '') {
        return false;
    }
    // Zones gérées ailleurs
    if (preg_match('#^/(admin|api|vendor|storage|backup|database|tools|config|assets|css|js|uploads)(/|$)#i', $path)) {
        return false;
    }
    // Fichiers avec extension connue → laisser le serveur / 404 native
    if (preg_match('#\.(php|css|js|map|png|jpe?g|gif|webp|svg|ico|txt|xml|json|woff2?|ttf|eot|pdf)$#i', $path)) {
        return false;
    }
    return true;
}
