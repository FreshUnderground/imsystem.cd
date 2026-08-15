<?php
/**
 * Client HTTP vers les APIs ERP (real_db_apis) — même pattern que l'app Flutter :
 * 1) get_app_config.php (config / urls.api_base)
 * 2) appels métier avec X-Licence-Key + X-Database-Name
 *
 * Préférence : api.imsystem.cd — fallback auto si 404/HTML
 * (aujourd’hui les .php y manquent ; investee-group.com reste opérationnel).
 */
require_once __DIR__ . '/env.php';

function erpApiBaseUrl(): string
{
    $bases = erpApiCandidateBases();
    return $bases[0] ?? 'https://api.imsystem.cd/real_db_apis';
}

/**
 * Bases API à essayer dans l’ordre (préférence .env puis fallbacks).
 * @return list<string>
 */
function erpApiCandidateBases(): array
{
    require_once __DIR__ . '/licence_provision.php';
    $cfg = siteTenantDbConfig();
    $list = [];
    $push = static function (string $u) use (&$list): void {
        $u = rtrim(trim($u), '/');
        if ($u !== '' && !in_array($u, $list, true)) {
            $list[] = $u;
        }
    };

    // Base déjà validée dans cette requête (évite de retester un host 404)
    if (!empty($GLOBALS['imsystem_erp_api_live_base'])) {
        $push((string)$GLOBALS['imsystem_erp_api_live_base']);
    }

    $push((string)siteEnv('ERP_API_URL', ''));
    $push((string)($cfg['api_base'] ?? ''));
    $push((string)siteEnv('ERP_API_FALLBACK_URL', 'https://imsystem.investee-group.com/real_db_apis'));
    $push('https://api.imsystem.cd/real_db_apis');
    $push('https://imsystem.investee-group.com/real_db_apis');

    return $list !== [] ? $list : ['https://api.imsystem.cd/real_db_apis'];
}

function erpApiRememberLiveBase(string $base): void
{
    $base = rtrim(trim($base), '/');
    if ($base !== '') {
        $GLOBALS['imsystem_erp_api_live_base'] = $base;
    }
}

function erpApiRememberDeadBase(string $base, string $reason = ''): void
{
    $base = rtrim(trim($base), '/');
    if ($base === '') {
        return;
    }
    if (!isset($GLOBALS['imsystem_erp_api_dead_bases']) || !is_array($GLOBALS['imsystem_erp_api_dead_bases'])) {
        $GLOBALS['imsystem_erp_api_dead_bases'] = [];
    }
    $GLOBALS['imsystem_erp_api_dead_bases'][$base] = $reason !== '' ? $reason : 'dead';
}

function erpApiIsDeadBase(string $base): bool
{
    $base = rtrim(trim($base), '/');
    return isset($GLOBALS['imsystem_erp_api_dead_bases'][$base]);
}

/** Erreur infra (host HS) vs erreur métier licence invalide. */
function erpApiIsInfraFailure(string $err, int $status, string $raw = ''): bool
{
    $e = mb_strtolower($err);
    if ($status === 404 || $status === 502 || $status === 503 || $status === 504 || $status >= 500) {
        return true;
    }
    if ($status === 0) {
        return true;
    }
    foreach (['html', 'timed out', 'timeout', 'could not resolve', 'connection refused', 'failed to connect',
        'connexion à la base', 'connection to', 'base de licence', 'mysql server', 'pdo'] as $needle) {
        if (str_contains($e, $needle)) {
            return true;
        }
    }
    $trim = ltrim($raw);
    return $trim !== '' && ($trim[0] === '<' || stripos($trim, '<html') !== false);
}

/** Licence / auth réellement invalide — ne pas basculer de host. */
function erpApiIsAuthFailure(string $err, int $status): bool
{
    if ($status === 401) {
        return true;
    }
    $e = mb_strtolower($err);
    // 403 + message métier clair, sans panne infra
    if ($status === 403 && !erpApiIsInfraFailure($err, $status)) {
        return true;
    }
    return (str_contains($e, 'clés de licence conflictuelles')
        || str_contains($e, 'licence not found')
        || str_contains($e, 'licence introuvable')
        || str_contains($e, 'licence expir')
        || str_contains($e, 'x-licence-key requis')
        || str_contains($e, 'no database selected'));
}

function erpApiFormatHttpError(int $status, string $raw, string $curlErr = ''): string
{
    if ($curlErr !== '') {
        return $curlErr;
    }
    $trim = ltrim($raw);
    if ($trim !== '' && ($trim[0] === '<' || stripos($trim, '<html') !== false)) {
        $hint = $status === 404
            ? ' — .php non déployés sur ce host (api.imsystem.cd)'
            : '';
        return 'HTTP ' . $status . ' (réponse HTML, pas JSON)' . $hint;
    }
    if ($status > 0 && ($status < 200 || $status >= 300)) {
        return 'HTTP ' . $status;
    }
    return 'Invalid JSON';
}

/**
 * @return array{ok:bool,status:int,data:mixed,raw:string,error?:string,base_url?:string}
 */
function erpApiRequestOnce(
    string $method,
    string $path,
    string $base,
    ?string $licenceKey = null,
    ?string $databaseName = null,
    array $query = [],
    $body = null,
    int $timeout = 45
): array {
    $base = rtrim($base, '/');
    $q = $query;
    if ($licenceKey !== null && $licenceKey !== '' && !isset($q['licence_key'])) {
        $q['licence_key'] = $licenceKey;
    }
    $url = $base . '/' . ltrim($path, '/');
    if ($q !== []) {
        $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($q);
    }

    $headers = [
        'Accept: application/json',
        'User-Agent: IM-SYSTEM/1.0 (ebesoins_manager; admin-consultance)',
        'Content-Type: application/json',
    ];
    if ($licenceKey !== null && $licenceKey !== '') {
        $headers[] = 'X-Licence-Key: ' . $licenceKey;
    }
    if ($databaseName !== null && $databaseName !== '') {
        $headers[] = 'X-Database-Name: ' . $databaseName;
    }

    if (!function_exists('curl_init')) {
        return ['ok' => false, 'status' => 0, 'data' => null, 'raw' => '', 'error' => 'ext-curl manquant', 'base_url' => $base];
    }

    $ch = curl_init($url);
    if ($ch === false) {
        return ['ok' => false, 'status' => 0, 'data' => null, 'raw' => '', 'error' => 'curl_init failed', 'base_url' => $base];
    }

    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => true,
    ];
    if ($body !== null) {
        $opts[CURLOPT_POSTFIELDS] = is_string($body) ? $body : json_encode($body, JSON_UNESCAPED_UNICODE);
    }
    curl_setopt_array($ch, $opts);
    $raw = (string)curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === '' && $err !== '') {
        return ['ok' => false, 'status' => $status, 'data' => null, 'raw' => '', 'error' => $err, 'base_url' => $base];
    }

    $decoded = json_decode($raw, true);
    $ok = $status >= 200 && $status < 300 && is_array($decoded) && !empty($decoded['success']);
    return [
        'ok' => $ok,
        'status' => $status,
        'data' => is_array($decoded) ? ($decoded['data'] ?? $decoded) : null,
        'raw' => $raw,
        'error' => $ok ? null : (is_array($decoded)
            ? (string)($decoded['message'] ?? 'API error')
            : erpApiFormatHttpError($status, $raw, $err)),
        'base_url' => $base,
    ];
}

/**
 * @return array{ok:bool,status:int,data:mixed,raw:string,error?:string,base_url?:string}
 */
function erpApiRequest(
    string $method,
    string $path,
    ?string $licenceKey = null,
    ?string $databaseName = null,
    array $query = [],
    $body = null,
    int $timeout = 45,
    ?string $baseUrlOverride = null
): array {
    $bases = $baseUrlOverride
        ? [rtrim($baseUrlOverride, '/')]
        : erpApiCandidateBases();

    $last = ['ok' => false, 'status' => 0, 'data' => null, 'raw' => '', 'error' => 'no base', 'base_url' => ''];
    foreach ($bases as $base) {
        if (erpApiIsDeadBase($base)) {
            continue;
        }
        $last = erpApiRequestOnce($method, $path, $base, $licenceKey, $databaseName, $query, $body, $timeout);
        if ($last['ok']) {
            erpApiRememberLiveBase($base);
            return $last;
        }
        $err = (string)($last['error'] ?? '');
        $raw = (string)($last['raw'] ?? '');
        $status = (int)($last['status'] ?? 0);
        if (erpApiIsInfraFailure($err, $status, $raw)) {
            // 404 = endpoint manquant sur CE host — ne pas blacklister tout le host
            // (ex. get_consultance_ops.php pas encore déployé sur investee-group)
            if ($status !== 404) {
                erpApiRememberDeadBase($base, $err);
            }
            continue; // essayer le host suivant (fallback)
        }
        if (erpApiIsAuthFailure($err, $status)) {
            return $last;
        }
        // Autre erreur : passer au host suivant sans tuer le host pour les prochains appels
        continue;
    }
    return $last;
}

/**
 * @return array{ok:bool,config:array,error?:string,api_base:string}
 */
function erpApiFetchAppConfig(?string $licenceKey = null, ?string $databaseName = null): array
{
    $preferred = erpApiBaseUrl();
    $res = erpApiRequest('GET', 'get_app_config.php', $licenceKey, $databaseName, [], null, 20);
    $usedBase = (string)($res['base_url'] ?? $preferred);
    if (!$res['ok'] || !is_array($res['data'])) {
        return [
            'ok' => false,
            'config' => [
                'urls' => ['api_base' => $preferred],
                'app' => ['name' => 'IM-SYSTEM'],
            ],
            'error' => $res['error'] ?? 'get_app_config failed',
            'api_base' => $preferred,
        ];
    }
    $cfg = $res['data'];
    // Utiliser la base qui a réellement répondu (évite de rester collé à un host 404)
    $apiBase = $usedBase !== '' ? $usedBase : $preferred;
    $runtimeHost = trim((string)($cfg['database']['host'] ?? ''));
    if ($runtimeHost !== '') {
        require_once __DIR__ . '/licence_provision.php';
        siteTenantApplyRuntimeHost($runtimeHost);
    }
    return ['ok' => true, 'config' => $cfg, 'api_base' => $apiBase];
}

function erpApiAnalyticalDashboard(
    string $licenceKey,
    string $from,
    string $to,
    ?string $databaseName = null,
    bool $allBranches = true,
    ?string $apiBase = null,
    ?string $cicursale = null
): array {
    $query = [
        'start_date' => $from,
        'end_date' => $to,
        'compare_previous' => '1',
    ];
    $cic = trim((string)$cicursale);
    if ($cic !== '') {
        $query['cicursale'] = $cic;
        $allBranches = false;
    }
    if ($allBranches) {
        $query['all_branches'] = '1';
    }
    $override = $apiBase;
    if ($override && erpApiIsDeadBase($override)) {
        $override = null;
    }
    if (!$override && !empty($GLOBALS['imsystem_erp_api_live_base'])) {
        $override = (string)$GLOBALS['imsystem_erp_api_live_base'];
    }
    return erpApiRequest('GET', 'get_analytical_dashboard.php', $licenceKey, $databaseName, $query, null, 30, $override);
}

function erpApiSmartAdvisor(
    string $licenceKey,
    string $from,
    string $to,
    ?string $databaseName = null,
    bool $allBranches = true,
    ?string $apiBase = null
): array {
    $query = [
        'start_date' => $from,
        'end_date' => $to,
        'period' => 'custom',
    ];
    if ($allBranches) {
        $query['all_branches'] = '1';
    }
    $override = $apiBase;
    if ($override && erpApiIsDeadBase($override)) {
        $override = null;
    }
    // Préférer le host live déjà prouvé
    if (!$override && !empty($GLOBALS['imsystem_erp_api_live_base'])) {
        $override = (string)$GLOBALS['imsystem_erp_api_live_base'];
    }
    return erpApiRequest('GET', 'get_smart_advisor.php', $licenceKey, $databaseName, $query, null, 30, $override);
}

/**
 * Caisse groupée par origine (vues v_entrees_caisse / v_sorties_caisse).
 * Endpoint à déployer sur real_db_apis (voir tools/erp_get_caisse_by_origine.php).
 */
function erpApiCaisseByOrigine(
    string $licenceKey,
    string $from,
    string $to,
    ?string $databaseName = null,
    ?string $apiBase = null
): array {
    $live = $apiBase;
    if ($live && erpApiIsDeadBase($live)) {
        $live = null;
    }
    if (!$live && !empty($GLOBALS['imsystem_erp_api_live_base'])) {
        $live = (string)$GLOBALS['imsystem_erp_api_live_base'];
    }
    return erpApiRequest('GET', 'get_caisse_by_origine.php', $licenceKey, $databaseName, [
        'start_date' => $from,
        'end_date' => $to,
    ], null, 15, $live);
}

/**
 * Anomalies & fraudes (caisse, stocks, ventes).
 * Endpoint à déployer : tools/erp_get_anomalies.php → real_db_apis/get_anomalies.php
 */
function erpApiAnomalies(
    string $licenceKey,
    string $from,
    string $to,
    ?string $databaseName = null,
    ?string $apiBase = null
): array {
    $live = !empty($GLOBALS['imsystem_erp_api_live_base'])
        ? (string)$GLOBALS['imsystem_erp_api_live_base']
        : $apiBase;
    return erpApiRequest('GET', 'get_anomalies.php', $licenceKey, $databaseName, [
        'start_date' => $from,
        'end_date' => $to,
    ], null, 12, $live);
}

/**
 * Pack ops consultance (livre caisse, clôtures, stocks, FIFO, synthèses, réconciliations).
 * Déployer tools/erp_get_consultance_ops.php → real_db_apis/get_consultance_ops.php
 */
function erpApiConsultanceOps(
    string $licenceKey,
    string $from,
    string $to,
    ?string $databaseName = null
): array {
    // Uniquement le host déjà validé (évite 60–90s de retries sur api.imsystem.cd HS)
    $live = !empty($GLOBALS['imsystem_erp_api_live_base'])
        ? (string)$GLOBALS['imsystem_erp_api_live_base']
        : null;
    return erpApiRequest('GET', 'get_consultance_ops.php', $licenceKey, $databaseName, [
        'start_date' => $from,
        'end_date' => $to,
    ], null, 15, $live);
}

/**
 * Rapport caisse type app (balance, livre jour, clôtures, cicursales).
 * Déployer tools/erp_get_caisse_rapport.php → get_caisse_rapport.php
 */
function erpApiCaisseRapport(
    string $licenceKey,
    string $from,
    string $to,
    ?string $databaseName = null,
    ?string $cicursale = null
): array {
    $live = !empty($GLOBALS['imsystem_erp_api_live_base'])
        ? (string)$GLOBALS['imsystem_erp_api_live_base']
        : null;
    $q = ['start_date' => $from, 'end_date' => $to];
    if ($cicursale !== null && trim($cicursale) !== '') {
        $q['cicursale'] = trim($cicursale);
    }
    return erpApiRequest('GET', 'get_caisse_rapport.php', $licenceKey, $databaseName, $q, null, 20, $live);
}

/**
 * Liste clôtures via API app existante (Paiement/cloture_caisse.php).
 */
function erpApiCloturesList(
    string $licenceKey,
    string $from,
    string $to,
    ?string $databaseName = null,
    ?string $cicursale = null
): array {
    $live = !empty($GLOBALS['imsystem_erp_api_live_base'])
        ? (string)$GLOBALS['imsystem_erp_api_live_base']
        : null;
    $q = [
        'dateDebut' => $from,
        'dateFin' => $to,
        'agregat_cicursale' => '1',
        'role' => 'Administrateur',
        'limit' => 100,
        'skip_count' => '1',
    ];
    if ($cicursale !== null && trim($cicursale) !== '') {
        $q['cicursale'] = trim($cicursale);
    }
    return erpApiRequest('GET', 'Paiement/cloture_caisse.php', $licenceKey, $databaseName, $q, null, 20, $live);
}

/**
 * Construit un pack caisse normalisé pour l’UI pilotage.
 * Priorité : get_caisse_rapport → fallback clotures + origines.
 *
 * @return array{ok:bool,data:?array,error:?string}
 */
function erpApiBuildCaissePack(
    string $licenceKey,
    string $from,
    string $to,
    ?string $databaseName = null,
    ?string $cicursale = null
): array {
    $cr = erpApiCaisseRapport($licenceKey, $from, $to, $databaseName, $cicursale);
    if ($cr['ok'] && is_array($cr['data'])) {
        return ['ok' => true, 'data' => $cr['data'], 'error' => null];
    }

    $clot = erpApiCloturesList($licenceKey, $from, $to, $databaseName, $cicursale);
    $orig = erpApiCaisseByOrigine($licenceKey, $from, $to, $databaseName, null);

    $clotRows = [];
    $ecarts = $def = $exc = 0;
    $cicursales = [];
    $rawClot = [];
    if ($clot['ok'] && is_array($clot['data'])) {
        $rawClot = $clot['data']['data'] ?? $clot['data']['clotures'] ?? $clot['data'];
        if (!is_array($rawClot)) {
            $rawClot = [];
        }
        // Si liste paginée { items: [] }
        if (isset($rawClot['items']) && is_array($rawClot['items'])) {
            $rawClot = $rawClot['items'];
        }
    }
    foreach ($rawClot as $r) {
        if (!is_array($r)) {
            continue;
        }
        $du = (float)($r['montantDu'] ?? 0);
        $remis = (float)($r['montantRemis'] ?? 0);
        $ecart = $du - $remis;
        $type = $ecart > 0.01 ? 'deficit' : ($ecart < -0.01 ? 'excedent' : 'equilibre');
        if (abs($ecart) > 5 || ($du > 0 && abs($ecart) / max(1, abs($du)) > 0.02)) {
            $ecarts++;
        }
        if ($type === 'deficit') {
            $def++;
        } elseif ($type === 'excedent') {
            $exc++;
        }
        $site = (string)($r['cicursale'] ?? '');
        if ($site !== '' && !in_array($site, $cicursales, true)) {
            $cicursales[] = $site;
        }
        $clotRows[] = [
            'date' => $r['dateOps'] ?? $r['date'] ?? '',
            'site' => $site,
            'devise' => $r['devise'] ?? '',
            'du' => $du,
            'remis' => $remis,
            'entrees' => (float)($r['totEntrees'] ?? 0),
            'sorties' => (float)($r['totsorties'] ?? $r['totSorties'] ?? 0),
            'ecart' => $ecart,
            'type' => $type,
        ];
    }

    $entrees = 0.0;
    $sorties = 0.0;
    $joursMap = [];
    if ($orig['ok'] && is_array($orig['data'])) {
        foreach ($orig['data']['entrees'] ?? [] as $r) {
            $entrees += (float)($r['montant'] ?? 0);
        }
        foreach ($orig['data']['sorties'] ?? [] as $r) {
            $sorties += (float)($r['montant'] ?? 0);
        }
    }
    // Agrégats depuis clôtures si origines vides
    if ($entrees <= 0 && $sorties <= 0 && $clotRows !== []) {
        foreach ($clotRows as $c) {
            $entrees += (float)$c['entrees'];
            $sorties += (float)$c['sorties'];
            $j = (string)$c['date'];
            if ($j === '') {
                continue;
            }
            if (!isset($joursMap[$j])) {
                $joursMap[$j] = [
                    'jour' => $j,
                    'entrees' => [],
                    'sorties' => [],
                    'total_entrees' => 0.0,
                    'total_sorties' => 0.0,
                ];
            }
            if ((float)$c['entrees'] > 0) {
                $joursMap[$j]['entrees'][] = [
                    'libelle' => 'Clôture entrées',
                    'origine' => 'cloture',
                    'montant' => (float)$c['entrees'],
                    'site' => $c['site'],
                ];
                $joursMap[$j]['total_entrees'] += (float)$c['entrees'];
            }
            if ((float)$c['sorties'] > 0) {
                $joursMap[$j]['sorties'][] = [
                    'libelle' => 'Clôture sorties',
                    'origine' => 'cloture',
                    'montant' => (float)$c['sorties'],
                    'site' => $c['site'],
                ];
                $joursMap[$j]['total_sorties'] += (float)$c['sorties'];
            }
        }
    }

    $jours = array_values($joursMap);
    usort($jours, static fn($a, $b) => strcmp($b['jour'], $a['jour']));

    if ($clotRows === [] && $entrees <= 0 && $sorties <= 0) {
        $err = (string)($cr['error'] ?? 'get_caisse_rapport indisponible');
        return [
            'ok' => false,
            'data' => null,
            'error' => $err . ' — déployer get_caisse_rapport.php sur real_db_apis',
        ];
    }

    return [
        'ok' => true,
        'data' => [
            'cicursales' => $cicursales,
            'cicursale' => (string)($cicursale ?? ''),
            'balance' => [
                'entrees' => $entrees,
                'sorties' => $sorties,
                'solde' => $entrees - $sorties,
                'nb_lignes' => count($clotRows),
            ],
            'jours' => array_slice($jours, 0, 14),
            'clotures' => [
                'rows' => $clotRows,
                'resume' => [
                    'nb' => count($clotRows),
                    'ecarts' => $ecarts,
                    'deficit' => $def,
                    'excedent' => $exc,
                ],
            ],
            'fiches' => [],
            'period' => ['from' => $from, 'to' => $to],
            'source' => 'fallback_cloture_origine',
        ],
        'error' => null,
    ];
}
