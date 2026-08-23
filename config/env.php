<?php
/**
 * Charge .env (clé=valeur) et expose siteEnv().
 */
function siteLoadEnv(?string $path = null): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;
    $path = $path ?? dirname(__DIR__) . '/.env';
    if (!is_readable($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (!str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if ($key === '') {
            continue;
        }
        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"'))
            || (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }
        $_ENV[$key] = $value;
        putenv($key . '=' . $value);
    }
}

function siteEnv(string $key, ?string $default = null): ?string
{
    siteLoadEnv();
    $v = $_ENV[$key] ?? getenv($key);
    if ($v === false || $v === null || $v === '') {
        return $default;
    }
    return (string)$v;
}

function siteIsLocal(): bool
{
    $env = strtolower((string)siteEnv('APP_ENV', 'local'));
    return in_array($env, ['local', 'dev', 'development'], true);
}

function siteIsProduction(): bool
{
    return !siteIsLocal();
}

/**
 * URL publique canonique. En prod, ignore un .env encore pointé vers imsystem.test.
 */
function siteResolveBaseUrl(): string
{
    $configured = trim((string)siteEnv('APP_BASE_URL', ''));
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $host = preg_replace('/:\d+$/', '', $host) ?? $host;

    if ($host === 'imsystem.cd' || $host === 'www.imsystem.cd') {
        return 'https://imsystem.cd';
    }
    if ($host !== '' && str_ends_with($host, '.imsystem.cd') && $host !== 'app.imsystem.cd' && $host !== 'api.imsystem.cd') {
        return 'https://imsystem.cd';
    }

    if ($configured !== '') {
        $configured = rtrim($configured, '/');
        // .env local oublié sur le serveur
        if (!siteIsLocal() && preg_match('~imsystem\.test|localhost|127\.0\.0\.1~i', $configured)) {
            return 'https://imsystem.cd';
        }
        return $configured;
    }

    return siteIsLocal() ? 'http://imsystem.test' : 'https://imsystem.cd';
}

siteLoadEnv();
