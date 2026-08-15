<?php
/**
 * Requetes vue caisse unifiee (entrees / sorties).
 * Source SQL: database/install_caisse_unified_views.sql
 */

/**
 * Filtre SQL cicursale pour admin (Bureau vs designation / caisse tcicursale).
 * Chaque placeholder PDO est unique (HY093 si reutilise avec emulate prepares off).
 */
function appendCicursaleFilterSql(
    string $bureauColumn,
    string $cicursale,
    array &$params,
    string $paramPrefix = 'a0'
): string {
    $cic = trim($cicursale);
    if ($cic === '') {
        return '';
    }

    $pfx = preg_replace('/[^a-z0-9_]/i', '_', $paramPrefix) ?: 'a0';

    $bindExact = static function (string $suffix) use (&$params, $cic, $pfx): string {
        $key = ':cic_' . $pfx . '_e_' . $suffix;
        $params[$key] = $cic;
        return $key;
    };
    $bindLike = static function (string $suffix) use (&$params, $cic, $pfx): string {
        $key = ':cic_' . $pfx . '_l_' . $suffix;
        $params[$key] = '%' . strtoupper($cic) . '%';
        return $key;
    };

    $e1 = $bindExact('bur_eq');
    $e2 = $bindExact('bur_like_len');
    $l1 = $bindLike('bur');
    $e3 = $bindExact('bur_rev_len');
    $e4 = $bindExact('desig_eq');
    $e5 = $bindExact('desig_like_len');
    $l2 = $bindLike('desig');
    $e6 = $bindExact('desig_rev_len');
    $e7 = $bindExact('desig_rev');
    $e8 = $bindExact('caisse_desig_eq');
    $e9 = $bindExact('caisse_code_eq');
    $e10 = $bindExact('caisse_desig_like_len');
    $l3 = $bindLike('caisse_desig');
    $e11 = $bindExact('caisse_code_like_len');
    $l4 = $bindLike('caisse_code');

    return " AND (
        UPPER(TRIM($bureauColumn)) = UPPER(TRIM($e1))
        OR (
            CHAR_LENGTH(TRIM($e2)) >= 3
            AND UPPER(TRIM($bureauColumn)) LIKE $l1
        )
        OR (
            CHAR_LENGTH(TRIM($bureauColumn)) >= 3
            AND UPPER(TRIM($e3)) LIKE CONCAT('%', UPPER(TRIM($bureauColumn)), '%')
        )
        OR TRIM($bureauColumn) IN (
            SELECT TRIM(designation) FROM tcicursale
            WHERE UPPER(TRIM(designation)) = UPPER(TRIM($e4))
               OR (
                    CHAR_LENGTH(TRIM($e5)) >= 3
                    AND UPPER(TRIM(designation)) LIKE $l2
               )
               OR (
                    CHAR_LENGTH(TRIM($e6)) >= 3
                    AND UPPER(TRIM($e7)) LIKE CONCAT('%', UPPER(TRIM(designation)), '%')
               )
            UNION
            SELECT TRIM(caisse) FROM tcicursale
            WHERE UPPER(TRIM(designation)) = UPPER(TRIM($e8))
               OR UPPER(TRIM(caisse)) = UPPER(TRIM($e9))
               OR (
                    CHAR_LENGTH(TRIM($e10)) >= 3
                    AND UPPER(TRIM(designation)) LIKE $l3
               )
               OR (
                    CHAR_LENGTH(TRIM($e11)) >= 3
                    AND UPPER(TRIM(caisse)) LIKE $l4
               )
        )
    )";
}

function caisseUnifiedInstallSqlPath(): string
{
    static $resolved = null;
    if ($resolved !== null) {
        return $resolved;
    }

    $candidates = [
        __DIR__ . '/install_caisse_unified_views.sql',
        dirname(__DIR__, 2) . '/database/install_caisse_unified_views.sql',
    ];

    foreach ($candidates as $path) {
        if (is_file($path)) {
            $resolved = $path;
            return $resolved;
        }
    }

    throw new RuntimeException(
        'Fichier install_caisse_unified_views.sql introuvable. '
        . 'Deployer database/install_caisse_unified_views.sql ou Paiement/install_caisse_unified_views.sql'
    );
}

function caisseUnifiedLoadInstallSql(): string
{
    static $content = null;
    if ($content === null) {
        $path = caisseUnifiedInstallSqlPath();
        if (!is_file($path)) {
            throw new RuntimeException('Fichier SQL introuvable: ' . $path);
        }
        $content = file_get_contents($path);
        if ($content === false || trim($content) === '') {
            throw new RuntimeException('Fichier SQL vide ou illisible: ' . $path);
        }
    }
    return $content;
}

function caisseUnifiedLooksUtf16Le(string $raw): bool
{
    $len = strlen($raw);
    if ($len < 4) {
        return false;
    }

    $nullEveryOther = 0;
    $checks = min(40, intdiv($len, 2));
    for ($i = 0; $i < $checks; $i++) {
        if (($raw[$i * 2 + 1] ?? '') === "\x00") {
            $nullEveryOther++;
        }
    }

    return $nullEveryOther >= max(3, (int) ($checks * 0.75));
}

function caisseUnifiedConvertUtf16Le(string $raw): string
{
    if (function_exists('mb_convert_encoding')) {
        $converted = mb_convert_encoding($raw, 'UTF-8', 'UTF-16LE');
        if (is_string($converted) && $converted !== '') {
            return $converted;
        }
    }
    if (function_exists('iconv')) {
        $converted = iconv('UTF-16LE', 'UTF-8//IGNORE', $raw);
        if (is_string($converted) && $converted !== '') {
            return $converted;
        }
    }

    throw new RuntimeException(
        'Fichier SQL en UTF-16 : re-enregistrer install_caisse_unified_views.sql en UTF-8.'
    );
}

function caisseUnifiedDecodeSqlBytes(string $raw): string
{
    if ($raw === '') {
        return $raw;
    }

    if (strncmp($raw, "\xFF\xFE", 2) === 0) {
        return caisseUnifiedConvertUtf16Le(substr($raw, 2));
    }

    if (strncmp($raw, "\xFE\xFF", 2) === 0) {
        if (function_exists('mb_convert_encoding')) {
            $converted = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE');
            if (is_string($converted) && $converted !== '') {
                return $converted;
            }
        }
    }

    if (caisseUnifiedLooksUtf16Le($raw)) {
        return caisseUnifiedConvertUtf16Le($raw);
    }

    return $raw;
}

function caisseUnifiedNormalizeInstallSql(string $installSql): string
{
    $installSql = caisseUnifiedDecodeSqlBytes($installSql);
    $installSql = preg_replace('/^\xEF\xBB\xBF/', '', $installSql) ?? $installSql;
    $installSql = str_replace("\r\n", "\n", $installSql);
    $installSql = str_replace("\r", "\n", $installSql);

    return $installSql;
}

function caisseUnifiedFindViewStart(string $installSql, string $viewName): int
{
    $patterns = [
        'CREATE OR REPLACE VIEW ' . $viewName . ' AS',
        'CREATE OR REPLACE VIEW `' . $viewName . '` AS',
        "CREATE OR REPLACE VIEW '" . $viewName . "' AS",
    ];

    $foundAt = false;
    foreach ($patterns as $pattern) {
        $pos = stripos($installSql, $pattern);
        if ($pos !== false) {
            $foundAt = $foundAt === false ? $pos : min($foundAt, $pos);
        }
    }

    return $foundAt === false ? -1 : (int) $foundAt;
}

function caisseUnifiedExtractViewCreateSql(string $installSql, string $viewName): string
{
    $installSql = caisseUnifiedNormalizeInstallSql($installSql);
    $start = caisseUnifiedFindViewStart($installSql, $viewName);
    if ($start < 0) {
        throw new RuntimeException("Definition introuvable pour la vue {$viewName}");
    }

    $tail = substr($installSql, $start);
    $end = strlen($tail);

    $nextView = stripos($tail, 'CREATE OR REPLACE VIEW', 20);
    if ($nextView !== false && $nextView < $end) {
        $end = $nextView;
    }

    $verification = stripos($tail, '-- Verification');
    if ($verification !== false && $verification < $end) {
        $end = $verification;
    }

    $chunk = rtrim(substr($tail, 0, $end));
    if ($chunk === '') {
        throw new RuntimeException("Definition vide pour la vue {$viewName}");
    }

    if (!str_ends_with($chunk, ';')) {
        $chunk .= ';';
    }

    return $chunk;
}

function caisseUnifiedViewSelectBody(string $createViewSql): string
{
    if (preg_match('/CREATE\s+OR\s+REPLACE\s+VIEW\s+[`\w]+\s+AS\s+(.*)/is', trim($createViewSql), $matches)) {
        return rtrim(trim($matches[1]), ';');
    }

    return rtrim(trim($createViewSql), ';');
}

function caisseUnifiedTableExists(PDO $pdo, string $table): bool
{
    static $cache = [];
    $key = $table;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $stmt->execute([$table]);
    $cache[$key] = (int) $stmt->fetchColumn() > 0;

    return $cache[$key];
}

/**
 * @return list<string>
 */
function caisseUnifiedExtractTablesFromBranch(string $branch): array
{
    if (!preg_match_all('/\b(?:FROM|JOIN)\s+`?([a-zA-Z0-9_]+)`?/i', $branch, $matches)) {
        return [];
    }

    return array_values(array_unique($matches[1]));
}

/**
 * @return list<string>
 */
function caisseUnifiedSplitUnionBranches(string $body): array
{
    $parts = preg_split('/\bUNION\s+ALL\b/i', $body) ?: [];
    $branches = [];
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part !== '') {
            $branches[] = $part;
        }
    }

    return $branches;
}

/**
 * Retire les branches UNION dont une table source est absente (modules optionnels).
 *
 * @return array{sql: string, kept_branches: int, skipped_branches: list<array{missing_tables: list<string>}>}
 */
function caisseUnifiedAdaptCreateViewSqlForDatabase(PDO $pdo, string $createViewSql): array
{
    $trimmed = trim($createViewSql);
    if (!preg_match(
        '/^CREATE\s+OR\s+REPLACE\s+VIEW\s+(`?[a-zA-Z0-9_]+`?)\s+AS\s+(.*)$/is',
        $trimmed,
        $matches
    )) {
        throw new RuntimeException('SQL CREATE VIEW invalide');
    }

    $viewName = trim($matches[1], '`');
    $body = rtrim(trim($matches[2]), ';');
    $branches = caisseUnifiedSplitUnionBranches($body);
    $kept = [];
    $skipped = [];

    foreach ($branches as $branch) {
        $missing = [];
        foreach (caisseUnifiedExtractTablesFromBranch($branch) as $table) {
            if (!caisseUnifiedTableExists($pdo, $table)) {
                $missing[] = $table;
            }
        }

        if (!empty($missing)) {
            $skipped[] = ['missing_tables' => array_values(array_unique($missing))];
            continue;
        }

        $kept[] = $branch;
    }

    if ($kept === []) {
        throw new RuntimeException(
            "Impossible de creer {$viewName} : toutes les branches referencent des tables absentes"
        );
    }

    $newBody = implode("\n\nUNION ALL\n\n", $kept);

    return [
        'sql' => 'CREATE OR REPLACE VIEW ' . $viewName . ' AS ' . $newBody . ';',
        'kept_branches' => count($kept),
        'skipped_branches' => $skipped,
    ];
}

/**
 * @return array{sql: string, kept_branches: int, skipped_branches: list<array{missing_tables: list<string>}>}
 */
function caisseUnifiedAdaptViewBodyForDatabase(PDO $pdo, string $viewName, string $viewBody): array
{
    return caisseUnifiedAdaptCreateViewSqlForDatabase(
        $pdo,
        'CREATE OR REPLACE VIEW ' . $viewName . ' AS ' . rtrim(trim($viewBody), ';') . ';'
    );
}

function caisseUnifiedEntreesViewSql(): string
{
    static $sql = null;
    if ($sql === null) {
        $sql = caisseUnifiedExtractViewCreateSql(
            caisseUnifiedLoadInstallSql(),
            'v_entrees_caisse'
        );
    }
    return $sql;
}

function caisseUnifiedSortiesViewSql(): string
{
    static $sql = null;
    if ($sql === null) {
        $sql = caisseUnifiedExtractViewCreateSql(
            caisseUnifiedLoadInstallSql(),
            'v_sorties_caisse'
        );
    }
    return $sql;
}

function caisseUnifiedEntreesSource(): string
{
    return (defined('USE_UNIFIED_CAISSE_VIEW') && USE_UNIFIED_CAISSE_VIEW)
        ? 'v_entrees_caisse'
        : 'ordres_approv';
}

function caisseUnifiedSortiesSource(): string
{
    return (defined('USE_UNIFIED_CAISSE_VIEW') && USE_UNIFIED_CAISSE_VIEW)
        ? 'v_sorties_caisse'
        : 'ordres_paiement';
}

/**
 * Teste si une vue est lisible (existe et SELECT OK).
 */
function caisseUnifiedProbeViewReadable(PDO $pdo, string $viewName): bool
{
    if (!caisseUnifiedViewExists($pdo, $viewName)) {
        return false;
    }

    try {
        $pdo->query('SELECT 1 FROM `' . str_replace('`', '``', $viewName) . '` LIMIT 1');
        return true;
    } catch (Throwable $e) {
        error_log("⚠️ Vue {$viewName} illisible: " . $e->getMessage());
        return false;
    }
}

/**
 * Crée/met à jour v_entrees_caisse et v_sorties_caisse (branches optionnelles skippées).
 */
function caisseUnifiedEnsureViewsInstalled(PDO $pdo, bool $force = false): bool
{
    static $attempted = false;

    if (!defined('USE_UNIFIED_CAISSE_VIEW') || !USE_UNIFIED_CAISSE_VIEW) {
        return false;
    }

    if (!$force
        && $attempted
        && caisseUnifiedProbeViewReadable($pdo, 'v_entrees_caisse')
        && caisseUnifiedProbeViewReadable($pdo, 'v_sorties_caisse')
    ) {
        return true;
    }

    if (!$force
        && caisseUnifiedProbeViewReadable($pdo, 'v_entrees_caisse')
        && caisseUnifiedProbeViewReadable($pdo, 'v_sorties_caisse')
    ) {
        $attempted = true;
        return true;
    }

    try {
        $installSql = caisseUnifiedLoadInstallSql();
        $entreesSql = caisseUnifiedExtractViewCreateSql($installSql, 'v_entrees_caisse');
        $sortiesSql = caisseUnifiedExtractViewCreateSql($installSql, 'v_sorties_caisse');
        $entreesAdapted = caisseUnifiedAdaptCreateViewSqlForDatabase($pdo, $entreesSql);
        $sortiesAdapted = caisseUnifiedAdaptCreateViewSqlForDatabase($pdo, $sortiesSql);
        $pdo->exec($entreesAdapted['sql']);
        $pdo->exec($sortiesAdapted['sql']);
        error_log(
            '✅ Vues caisse auto-installées — entrées: '
            . $entreesAdapted['kept_branches'] . ' branche(s), sorties: '
            . $sortiesAdapted['kept_branches'] . ' branche(s)'
        );
        $attempted = true;
        return caisseUnifiedProbeViewReadable($pdo, 'v_entrees_caisse')
            && caisseUnifiedProbeViewReadable($pdo, 'v_sorties_caisse');
    } catch (Throwable $e) {
        error_log('❌ Auto-install vues caisse échoué: ' . $e->getMessage());
        $attempted = true;
        return false;
    }
}

/**
 * @return array{from: string, has_origine: bool, extra_where: string, mode: string}
 */
function caisseUnifiedResolveEntreesFrom(PDO $pdo): array
{
    if (!defined('USE_UNIFIED_CAISSE_VIEW') || !USE_UNIFIED_CAISSE_VIEW) {
        return [
            'from' => 'ordres_approv o',
            'has_origine' => false,
            'extra_where' => '',
            'mode' => 'legacy',
        ];
    }

    caisseUnifiedEnsureViewsInstalled($pdo);

    if (caisseUnifiedProbeViewReadable($pdo, 'v_entrees_caisse')) {
        return [
            'from' => 'v_entrees_caisse o',
            'has_origine' => true,
            'extra_where' => '',
            'mode' => 'unified',
        ];
    }

    caisseUnifiedEnsureViewsInstalled($pdo, true);
    if (caisseUnifiedProbeViewReadable($pdo, 'v_entrees_caisse')) {
        return [
            'from' => 'v_entrees_caisse o',
            'has_origine' => true,
            'extra_where' => '',
            'mode' => 'unified',
        ];
    }

    error_log('⚠️ v_entrees_caisse indisponible — fallback ordres_approv (ENT-/local_)');
    return [
        'from' => 'ordres_approv o',
        'has_origine' => false,
        'extra_where' => " AND (o.codeOps LIKE 'ENT-%' OR o.codeOps LIKE 'local\\_%')",
        'mode' => 'fallback_manual',
    ];
}

/**
 * @return array{from: string, has_origine: bool, extra_where: string, mode: string}
 */
function caisseUnifiedResolveSortiesFrom(PDO $pdo): array
{
    if (!defined('USE_UNIFIED_CAISSE_VIEW') || !USE_UNIFIED_CAISSE_VIEW) {
        return [
            'from' => 'ordres_paiement',
            'has_origine' => false,
            'extra_where' => '',
            'mode' => 'legacy',
        ];
    }

    caisseUnifiedEnsureViewsInstalled($pdo);

    if (caisseUnifiedProbeViewReadable($pdo, 'v_sorties_caisse')) {
        return [
            'from' => 'v_sorties_caisse',
            'has_origine' => true,
            'extra_where' => '',
            'mode' => 'unified',
        ];
    }

    caisseUnifiedEnsureViewsInstalled($pdo, true);
    if (caisseUnifiedProbeViewReadable($pdo, 'v_sorties_caisse')) {
        return [
            'from' => 'v_sorties_caisse',
            'has_origine' => true,
            'extra_where' => '',
            'mode' => 'unified',
        ];
    }

    error_log('⚠️ v_sorties_caisse indisponible — fallback ordres_paiement');
    return [
        'from' => 'ordres_paiement',
        'has_origine' => false,
        'extra_where' => '',
        'mode' => 'fallback_legacy',
    ];
}

/**
 * Colonne presente sur une table MySQL.
 */
function caisseUnifiedTableHasColumn(PDO $pdo, string $table, string $column): bool
{
    static $cache = [];
    $key = strtolower($table . '.' . $column);
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = :table
               AND COLUMN_NAME = :column"
        );
        $stmt->execute([':table' => $table, ':column' => $column]);
        $cache[$key] = ((int)$stmt->fetch(PDO::FETCH_ASSOC)['cnt']) > 0;
    } catch (Throwable $e) {
        $cache[$key] = false;
    }

    return $cache[$key];
}

/**
 * Journalisation auto alignee sur les vues caisse unifiees (pas de double traitement legacy).
 */
function caisseUnifiedJournalisationAligned(PDO $pdo): bool
{
    if (!function_exists('caisseUnifiedSkipRedundantWrites')
        || !caisseUnifiedSkipRedundantWrites()) {
        return false;
    }

    return caisseUnifiedViewExists($pdo, 'v_entrees_caisse')
        || caisseUnifiedViewExists($pdo, 'v_sorties_caisse');
}

/**
 * Modules legacy couverts par unified_caisse_pending (v_entrees / v_sorties_caisse).
 *
 * @return list<string>
 */
function caisseUnifiedPreconfigModulesSuperseded(): array
{
    return [
        'facture',
        'apartment',
        'hotel',
        'ordres_approv',
        'ordres_paiement',
    ];
}

/**
 * Operation caisse pas encore presente dans t_journal_comptable.
 */
function caisseUnifiedNotYetJournalisedSql(string $codeOpsExpr): string
{
    return "NOT EXISTS (
        SELECT 1 FROM t_journal_comptable j
        WHERE j.reference_externe = $codeOpsExpr
           OR j.numero_piece = $codeOpsExpr
    )";
}

/**
 * Filtre SQL: entrees caisse unifiees encore a journaliser (PJ / journalise source).
 */
function caisseUnifiedPendingEntreesExtraWhere(PDO $pdo): string
{
    $notJnl = caisseUnifiedNotYetJournalisedSql('o.codeOps');
    $parts = [];

    $parts[] = "(o.origine IN ('livre_caisse','caisse')
        AND COALESCE(o.pj,'') = '')";

    $parts[] = "(o.origine = 'facturation'
        AND (COALESCE(o.pj,'') = '' OR $notJnl))";

    $parts[] = "(o.origine IN ('credit_client','hotel','apartment','marketeur','personnel')
        AND $notJnl)";

    if (caisseUnifiedTableExists($pdo, 't_salle_fetes_paiements')
        && caisseUnifiedTableHasColumn($pdo, 't_salle_fetes_paiements', 'journalise')) {
        $parts[] = "(o.origine = 'salle_fetes'
            AND EXISTS (
                SELECT 1 FROM t_salle_fetes_paiements sp
                WHERE sp.code_paiement = o.codeOps
                  AND COALESCE(sp.journalise, 0) = 0
            ))";
    } else {
        $parts[] = "(o.origine = 'salle_fetes' AND $notJnl)";
    }

    if (caisseUnifiedTableExists($pdo, 't_scolaire_paiement')) {
        if (caisseUnifiedTableHasColumn($pdo, 't_scolaire_paiement', 'journalise')) {
            $parts[] = "(o.origine = 'scolaire'
                AND EXISTS (
                    SELECT 1 FROM t_scolaire_paiement sp
                    WHERE sp.code_paiement = o.codeOps
                      AND COALESCE(sp.journalise, 0) = 0
                ))";
        } else {
            $parts[] = "(o.origine = 'scolaire' AND $notJnl)";
        }
    }

    if (caisseUnifiedTableExists($pdo, 'tdepot_precommande_acompte')) {
        $parts[] = "(o.origine = 'depot_precommandes_cash' AND $notJnl)";
        $parts[] = "(o.origine = 'depot_precommandes_banque' AND $notJnl)";
    }

    return ' AND (' . implode(' OR ', $parts) . ')';
}

/**
 * Filtre SQL: sorties caisse unifiees encore a journaliser.
 */
function caisseUnifiedPendingSortiesExtraWhere(PDO $pdo): string
{
    $parts = [];

    $parts[] = "(o.origine IN ('livre_caisse','caisse','besoins')
        AND COALESCE(o.pj,'') = '')";

    $notJnl = caisseUnifiedNotYetJournalisedSql('o.codeOps');

    $parts[] = "(o.origine IN ('credit_fournisseur','hotel','apartment')
        AND $notJnl)";

    if (caisseUnifiedTableExists($pdo, 't_salle_fetes_paiements')
        && caisseUnifiedTableHasColumn($pdo, 't_salle_fetes_paiements', 'journalise')) {
        $parts[] = "(o.origine = 'salle_fetes'
            AND (
                o.codeOps LIKE 'refund_salle_%'
                AND EXISTS (
                    SELECT 1 FROM t_salle_fetes_paiements sp
                    WHERE sp.code_paiement = SUBSTRING(o.codeOps, 14)
                      AND COALESCE(sp.journalise, 0) = 0
                )
                OR (
                    o.codeOps LIKE 'charge_salle_%'
                    AND $notJnl
                )
            ))";
    } else {
        $parts[] = "(o.origine = 'salle_fetes' AND $notJnl)";
    }

    return ' AND (' . implode(' OR ', $parts) . ')';
}
