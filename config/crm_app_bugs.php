<?php
/** Suivi bugs app + detection bug general (BD principale licences). */
/** Resolve client_id + client_name from CRM client or tlicence.client_name (BD principale). */
function crmResolveLicenceClient(PDO $db, ?int $licenceId, string $licenceKey = ''): array
{
    $clientId = null;
    $clientName = '';
    if ($licenceId) {
        $st = $db->prepare('SELECT id, name FROM t_crm_clients WHERE licence_id=? ORDER BY id DESC LIMIT 1');
        $st->execute([$licenceId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $clientId = (int)$row['id'];
            $clientName = trim((string)($row['name'] ?? ''));
        }
        if ($clientName === '') {
            $st = $db->prepare('SELECT client_name FROM tlicence WHERE id=? LIMIT 1');
            $st->execute([$licenceId]);
            $clientName = trim((string)($st->fetchColumn() ?: ''));
        }
    }
    if ($clientName === '' && $licenceKey !== '') {
        $st = $db->prepare('SELECT id, client_name FROM tlicence WHERE licence_key=? LIMIT 1');
        $st->execute([$licenceKey]);
        $lic = $st->fetch(PDO::FETCH_ASSOC);
        if ($lic) {
            if (!$licenceId) {
                $licenceId = (int)$lic['id'];
            }
            $clientName = trim((string)($lic['client_name'] ?? ''));
        }
    }
    return ['licence_id' => $licenceId, 'client_id' => $clientId, 'client_name' => $clientName !== '' ? $clientName : null];
}

function crmBugFingerprint(string $module, string $message, string $ou = ''): string
{
    $norm = strtolower(trim($module) . '|' . trim($ou) . '|' . preg_replace('/\s+/', ' ', trim($message)));
    return substr(hash('sha256', $norm), 0, 32);
}

/**
 * Si le meme fingerprint touche >= $minLicences licences distinctes => bug GENERAL (penser MAJ version).
 * @return array{is_general:bool,licence_count:int}
 */
function crmMarkGeneralBug(PDO $db, string $fingerprint, int $minLicences = 3): array
{
    if ($fingerprint === '') {
        return ['is_general' => false, 'licence_count' => 0];
    }
    $st = $db->prepare('SELECT COUNT(DISTINCT licence_id) FROM t_crm_app_bugs WHERE fingerprint=? AND licence_id IS NOT NULL');
    $st->execute([$fingerprint]);
    $count = (int)$st->fetchColumn();
    $isGeneral = $count >= $minLicences;
    if ($isGeneral) {
        $db->prepare("UPDATE t_crm_app_bugs SET is_general=1, general_licence_count=?, statut=IF(statut IN ('corrige','ignore'), statut, 'version_requise') WHERE fingerprint=?")
            ->execute([$count, $fingerprint]);
    } else {
        $db->prepare('UPDATE t_crm_app_bugs SET general_licence_count=? WHERE fingerprint=?')->execute([max(1, $count), $fingerprint]);
    }
    return ['is_general' => $isGeneral, 'licence_count' => $count];
}

function crmMarkGeneralSync(PDO $db, string $fingerprint, int $minLicences = 3): array
{
    if ($fingerprint === '') {
        return ['is_general' => false, 'licence_count' => 0];
    }
    $st = $db->prepare("SELECT COUNT(DISTINCT licence_id) FROM t_crm_sync_events WHERE fingerprint=? AND statut='error' AND licence_id IS NOT NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $st->execute([$fingerprint]);
    $count = (int)$st->fetchColumn();
    $isGeneral = $count >= $minLicences;
    if ($isGeneral) {
        $db->prepare("UPDATE t_crm_sync_events SET is_general=1, general_licence_count=? WHERE fingerprint=? AND statut='error'")
            ->execute([$count, $fingerprint]);
    } else {
        $db->prepare('UPDATE t_crm_sync_events SET general_licence_count=? WHERE fingerprint=?')->execute([max(1, $count), $fingerprint]);
    }
    return ['is_general' => $isGeneral, 'licence_count' => $count];
}

/**
 * Enregistre un bug app dans t_crm_app_bugs (table de suivi dediee).
 * @return array{bug_id:int,is_general:bool,licence_count:int,client_name:?string,client_id:?int,fingerprint:string}
 */
function crmInsertAppBug(PDO $db, array $opts): array
{
    crmEnsureTables($db);
    $licenceId = isset($opts['licence_id']) ? (int)$opts['licence_id'] : null;
    $licenceKey = strtoupper(trim((string)($opts['licence_key'] ?? '')));
    $resolved = crmResolveLicenceClient($db, $licenceId, $licenceKey);
    $licenceId = $resolved['licence_id'] ? (int)$resolved['licence_id'] : $licenceId;
    $clientId = $resolved['client_id'];
    $clientName = $resolved['client_name'];

    $message = trim((string)($opts['message'] ?? ''));
    $module = trim((string)($opts['module'] ?? 'general'));
    $ou = trim((string)($opts['ou'] ?? $module));
    $pourquoi = trim((string)($opts['pourquoi'] ?? $message));
    $comment = trim((string)($opts['comment'] ?? ''));
    $fingerprint = crmBugFingerprint($module, $message, $ou);
    $quandRaw = trim((string)($opts['quand'] ?? ''));
    $quand = $quandRaw !== '' ? date('Y-m-d H:i:s', strtotime($quandRaw) ?: time()) : date('Y-m-d H:i:s');

    $db->prepare(
        'INSERT INTO t_crm_app_bugs
        (licence_id, licence_key, client_id, client_name, ou, quand, pourquoi, comment_txt, cicursale, user_login,
         module, severity, message, fingerprint, app_version, platform, statut, context_json, ticket_id)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    )->execute([
        $licenceId,
        $licenceKey !== '' ? $licenceKey : null,
        $clientId,
        $clientName,
        $ou !== '' ? $ou : null,
        $quand,
        $pourquoi !== '' ? $pourquoi : null,
        $comment !== '' ? $comment : null,
        trim((string)($opts['cicursale'] ?? '')) ?: null,
        trim((string)($opts['user_login'] ?? '')) ?: null,
        $module !== '' ? $module : null,
        (string)($opts['severity'] ?? 'error'),
        $message,
        $fingerprint,
        trim((string)($opts['app_version'] ?? '')) ?: null,
        trim((string)($opts['platform'] ?? '')) ?: null,
        'nouveau',
        isset($opts['context_json']) ? (string)$opts['context_json'] : null,
        $opts['ticket_id'] ?? null,
    ]);
    $bugId = (int)$db->lastInsertId();
    $gen = crmMarkGeneralBug($db, $fingerprint, (int)($opts['min_licences_general'] ?? 3));
    return [
        'bug_id' => $bugId,
        'is_general' => $gen['is_general'],
        'licence_count' => $gen['licence_count'],
        'client_name' => $clientName,
        'client_id' => $clientId,
        'fingerprint' => $fingerprint,
    ];
}

/** @return list<array<string,mixed>> */
function crmListAppBugs(PDO $db, int $limit = 200, ?string $statut = null, bool $generalOnly = false): array
{
    crmEnsureTables($db);
    $limit = max(1, min(500, $limit));
    $sql = 'SELECT * FROM t_crm_app_bugs WHERE 1=1';
    $params = [];
    if ($statut) {
        $sql .= ' AND statut=?';
        $params[] = $statut;
    }
    if ($generalOnly) {
        $sql .= ' AND is_general=1';
    }
    $sql .= " ORDER BY is_general DESC, FIELD(statut,'version_requise','nouveau','vu','en_cours','corrige','ignore'), id DESC LIMIT {$limit}";
    $st = $db->prepare($sql);
    $st->execute($params);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

