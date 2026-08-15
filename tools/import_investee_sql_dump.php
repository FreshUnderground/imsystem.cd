<?php
/**
 * Importe licences / modules / PCs depuis un dump phpMyAdmin investee (inves2504808).
 *
 * Usage (Laragon / VPS) :
 *   php tools/import_investee_sql_dump.php "C:\Users\DIEU-MERCI\Downloads\inves2504808 (1).sql"
 *   php tools/import_investee_sql_dump.php /path/dump.sql --remap-ims --create-crm
 *   php tools/import_investee_sql_dump.php /path/dump.sql --dry-run
 *
 * Options :
 *   --remap-ims     Renomme database_name inves* → ims_* (sinon conserve le nom d’origine)
 *   --create-crm    Crée une fiche t_crm_clients liée à chaque licence
 *   --skip-pcs      N’importe pas tlicence_pc
 *   --dry-run       Affiche le résumé sans écrire en base
 *   --sql-out=FILE  Génère aussi un fichier SQL d’upsert
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/config/site_helper.php';
require_once $root . '/config/licence.php';
require_once $root . '/config/licence_provision.php';
require_once $root . '/config/crm.php';

$args = array_slice($argv, 1);
$dumpPath = null;
$remapIms = false;
$createCrm = false;
$skipPcs = false;
$dryRun = false;
$sqlOut = null;

foreach ($args as $a) {
    if ($a === '--remap-ims') {
        $remapIms = true;
    } elseif ($a === '--create-crm') {
        $createCrm = true;
    } elseif ($a === '--skip-pcs') {
        $skipPcs = true;
    } elseif ($a === '--dry-run') {
        $dryRun = true;
    } elseif (str_starts_with($a, '--sql-out=')) {
        $sqlOut = substr($a, 10);
    } elseif (!str_starts_with($a, '--')) {
        $dumpPath = $a;
    }
}

if ($dumpPath === null || $dumpPath === '') {
    $dumpPath = 'C:\\Users\\DIEU-MERCI\\Downloads\\inves2504808 (1).sql';
}
if (!is_readable($dumpPath)) {
    fwrite(STDERR, "Fichier introuvable : {$dumpPath}\n");
    exit(1);
}

/** Codes investee → codes catalogue IM-SYSTEM */
function investeeModuleCodeMap(): array
{
    return [
        'CAISSE' => 'caisse',
        'caisse' => 'caisse',
        'STOCK' => 'stocks',
        'stocks' => 'stocks',
        'FACTURATION' => 'facturation',
        'facturation' => 'facturation',
        'COMPTABILITE' => 'comptabilite',
        'comptabilite' => 'comptabilite',
        'CLIENTELE' => 'clientele',
        'clientele' => 'clientele',
        'scolaire' => 'scolaire',
        'HOTEL' => 'hotel',
        'hotel' => 'hotel',
        'SALLE_FETES' => 'salle_fetes',
        'salle_fetes' => 'salle_fetes',
        'POS_RESTAURANT' => 'pos_restaurant',
        'pos_restaurant' => 'pos_restaurant',
        'PERSONNEL' => 'personnel',
        'personnel' => 'personnel',
        'RAPPORTS' => 'rapports',
        'rapports' => 'rapports',
        'vehicules' => 'vehicules',
        // Modules étendus : codes propres (créés dans le catalogue si absents)
        'APARTMENT' => 'apartments',
        'apartments' => 'apartments',
        'ANNULATIONS' => 'annulations',
        'annulation' => 'annulations',
        'BESOINS' => 'besoins',
        'EXPORTATIONS' => 'exportations',
        'DEPOT_RELAIS' => 'depot_relais',
        'SUPER_AGENT' => 'super_agent',
        'TONTINE' => 'tontine',
        'MARKETEUR' => 'marketeur',
        'BUDGET' => 'budget',
        'PRECOMMANDES' => 'precommandes',
    ];
}

/** Assure que les codes modules existent dans t_licence_modules_catalog */
function investeeEnsureCatalogModules(PDO $db, array $codesNeeded): array
{
    siteEnsureLicenceTables($db);
    $labels = [
        'apartments' => ['Gestion Appartements', 'Propriétés, locataires, baux'],
        'annulations' => ['Annulations', 'Annulations de transactions'],
        'besoins' => ['Expressions des Besoins', 'Demandes et besoins'],
        'exportations' => ['Exportations', 'Exportations et lots'],
        'depot_relais' => ['Dépôt Relais Boissons', 'Achats usine, consignes, ristournes'],
        'super_agent' => ['Super Agent', 'Multi-points, SIM, transactions'],
        'tontine' => ['Tontine', 'Groupes épargne'],
        'marketeur' => ['Marketeur', 'Représentants, sessions'],
        'budget' => ['Suivi Budget', 'Prévisions budgétaires'],
        'precommandes' => ['Précommandes', 'Précommandes clients'],
    ];
    $existing = [];
    foreach (siteLicenceCatalogModules($db, false) as $m) {
        $existing[(string)$m['code']] = (int)$m['id'];
    }
    $ins = $db->prepare('INSERT INTO t_licence_modules_catalog (code, name, description, sort_order, is_active) VALUES (?,?,?,?,1)');
    $sort = 200;
    foreach ($codesNeeded as $code) {
        if (isset($existing[$code])) {
            continue;
        }
        $meta = $labels[$code] ?? [ucfirst(str_replace('_', ' ', $code)), null];
        $ins->execute([$code, $meta[0], $meta[1], $sort]);
        $existing[$code] = (int)$db->lastInsertId();
        $sort += 10;
        echo "  + module catalogue créé : {$code}\n";
    }
    return $existing;
}

function parseInsertRows(string $sql, string $table): array
{
    // Capture INSERT INTO `table` (...) VALUES ...;
    $pattern = '/INSERT INTO `' . preg_quote($table, '/') . '`\s*\(([^)]+)\)\s*VALUES\s*(.+?);/is';
    if (!preg_match($pattern, $sql, $m)) {
        return [];
    }
    $cols = array_map(static function ($c) {
        return trim(str_replace('`', '', $c));
    }, explode(',', $m[1]));

    $valuesBlob = $m[2];
    $rows = [];
    $len = strlen($valuesBlob);
    $i = 0;
    while ($i < $len) {
        while ($i < $len && (ctype_space($valuesBlob[$i]) || $valuesBlob[$i] === ',')) {
            $i++;
        }
        if ($i >= $len) {
            break;
        }
        if ($valuesBlob[$i] !== '(') {
            $i++;
            continue;
        }
        $i++; // skip (
        $fields = [];
        $current = '';
        $inStr = false;
        while ($i < $len) {
            $ch = $valuesBlob[$i];
            if ($inStr) {
                if ($ch === "'" && ($i + 1) < $len && $valuesBlob[$i + 1] === "'") {
                    $current .= "'";
                    $i += 2;
                    continue;
                }
                if ($ch === "'") {
                    $inStr = false;
                    $i++;
                    continue;
                }
                $current .= $ch;
                $i++;
                continue;
            }
            if ($ch === "'") {
                $inStr = true;
                $i++;
                continue;
            }
            if ($ch === ',') {
                $fields[] = $current;
                $current = '';
                $i++;
                continue;
            }
            if ($ch === ')') {
                $fields[] = $current;
                $i++;
                break;
            }
            $current .= $ch;
            $i++;
        }
        if (count($fields) !== count($cols)) {
            continue;
        }
        $row = [];
        foreach ($cols as $idx => $col) {
            $raw = trim($fields[$idx]);
            if (strtoupper($raw) === 'NULL') {
                $row[$col] = null;
            } else {
                $row[$col] = $raw;
            }
        }
        $rows[] = $row;
    }
    return $rows;
}

echo "Lecture dump : {$dumpPath}\n";
$sql = file_get_contents($dumpPath);
if ($sql === false) {
    fwrite(STDERR, "Lecture impossible.\n");
    exit(1);
}

$licences = parseInsertRows($sql, 'tlicence');
$modules = parseInsertRows($sql, 't_modules');
$links = parseInsertRows($sql, 'tlicence_modules');
$pcs = parseInsertRows($sql, 'tlicence_pc');

echo sprintf(
    "Trouvé : %d licences, %d modules, %d liaisons, %d PCs\n",
    count($licences),
    count($modules),
    count($links),
    count($pcs)
);

$oldIdToCode = [];
foreach ($modules as $m) {
    $oldIdToCode[(int)$m['id']] = (string)$m['code'];
}

$codeMap = investeeModuleCodeMap();
$licenceModules = []; // old_licence_id => [new_codes]
$unmapped = [];
foreach ($links as $link) {
    $lid = (int)$link['licence_id'];
    $mid = (int)$link['module_id'];
    $oldCode = $oldIdToCode[$mid] ?? null;
    if ($oldCode === null) {
        $unmapped["id:{$mid}"] = ($unmapped["id:{$mid}"] ?? 0) + 1;
        continue;
    }
    $newCode = $codeMap[$oldCode] ?? null;
    if ($newCode === null) {
        // try lowercase
        $newCode = $codeMap[strtolower($oldCode)] ?? null;
    }
    if ($newCode === null) {
        $unmapped[$oldCode] = ($unmapped[$oldCode] ?? 0) + 1;
        continue;
    }
    $licenceModules[$lid][$newCode] = true;
}

if ($unmapped) {
    echo "Modules non mappés (ignorés) :\n";
    foreach ($unmapped as $k => $n) {
        echo "  - {$k} ({$n}x)\n";
    }
}

$db = siteGetDb();
siteEnsureLicenceTables($db);
if ($createCrm) {
    crmEnsureTables($db);
}

// Collecter tous les codes modules nécessaires et les créer si absents
$allCodes = [];
foreach ($licenceModules as $codes) {
    foreach (array_keys($codes) as $c) {
        $allCodes[$c] = true;
    }
}
$catalog = investeeEnsureCatalogModules($db, array_keys($allCodes));

$stats = ['imported' => 0, 'updated' => 0, 'pcs' => 0, 'modules' => 0, 'crm' => 0, 'errors' => []];
$sqlLines = [
    '-- Import investee → IM-SYSTEM (licences + modules + devices/PCs)',
    '-- Généré ' . date('c'),
    'START TRANSACTION;',
];

// Seed modules étendus dans le SQL aussi
foreach ($allCodes as $code => $_) {
    if (in_array($code, ['caisse','stocks','facturation','comptabilite','clientele','scolaire','hotel','salle_fetes','personnel','rapports','vehicules','pos_restaurant'], true)) {
        continue;
    }
    $labels = [
        'apartments' => ['Gestion Appartements', 'Propriétés, locataires, baux'],
        'annulations' => ['Annulations', 'Annulations de transactions'],
        'besoins' => ['Expressions des Besoins', 'Demandes et besoins'],
        'exportations' => ['Exportations', 'Exportations et lots'],
        'depot_relais' => ['Dépôt Relais Boissons', 'Achats usine, consignes'],
        'super_agent' => ['Super Agent', 'Multi-points'],
        'tontine' => ['Tontine', 'Groupes épargne'],
        'marketeur' => ['Marketeur', 'Représentants'],
        'budget' => ['Suivi Budget', 'Prévisions'],
        'precommandes' => ['Précommandes', 'Précommandes clients'],
    ];
    $meta = $labels[$code] ?? [ucfirst($code), null];
    $esc = static fn($v) => "'" . str_replace(["\\", "'"], ["\\\\", "''"], (string)$v) . "'";
    $sqlLines[] = "INSERT IGNORE INTO t_licence_modules_catalog (code, name, description, sort_order, is_active) VALUES ({$esc($code)}, {$esc($meta[0])}, " . ($meta[1] ? $esc($meta[1]) : 'NULL') . ", 200, 1);";
}

foreach ($licences as $lic) {
    $oldId = (int)$lic['id'];
    $key = strtoupper(trim((string)$lic['licence_key']));
    $client = trim((string)$lic['client_name']);
    $subdomain = trim((string)$lic['subdomain']);
    $oldDb = trim((string)$lic['database_name']);
    $database = $oldDb;
    if ($remapIms) {
        $base = $subdomain !== '' ? $subdomain : preg_replace('/[^a-z0-9]+/', '_', strtolower($client));
        $database = siteLicenceSanitizeDbName((string)$base);
    }
    $activation = (string)$lic['date_activation'];
    $expiration = (string)$lic['date_expiration'];
    $pcLimit = max(1, (int)$lic['pc_limit']);
    $status = (string)($lic['status'] ?? 'active');
    if (!in_array($status, ['active', 'expired', 'suspended'], true)) {
        $status = 'active';
    }
    $notes = 'Importé depuis investee dump inves2504808 (old_id=' . $oldId . ', old_db=' . $oldDb . ')';
    $modCodes = array_keys($licenceModules[$oldId] ?? []);

    echo "- {$key} | {$client} | db={$database} | modules=" . implode(',', $modCodes) . "\n";

    if ($dryRun) {
        continue;
    }

    try {
        $existing = siteLicenceByKey($db, $key);
        if ($existing) {
            $db->prepare('UPDATE tlicence SET subdomain=?, database_name=?, client_name=?, date_activation=?, date_expiration=?, pc_limit=?, status=?, notes=?, provision_status=? WHERE id=?')
                ->execute([$subdomain, $database, $client, $activation, $expiration, $pcLimit, $status, $notes, 'pending', (int)$existing['id']]);
            $newId = (int)$existing['id'];
            $stats['updated']++;
        } else {
            $db->prepare('INSERT INTO tlicence (licence_key, subdomain, database_name, client_name, date_activation, date_expiration, pc_limit, status, notes, provision_status) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$key, $subdomain, $database, $client, $activation, $expiration, $pcLimit, $status, $notes, 'pending']);
            $newId = (int)$db->lastInsertId();
            $stats['imported']++;
        }

        $db->prepare('DELETE FROM tlicence_modules WHERE licence_id=?')->execute([$newId]);
        $insM = $db->prepare('INSERT IGNORE INTO tlicence_modules (licence_id, module_id) VALUES (?,?)');
        foreach ($modCodes as $code) {
            if (isset($catalog[$code])) {
                $insM->execute([$newId, $catalog[$code]]);
                $stats['modules']++;
            }
        }

        if (!$skipPcs) {
            $insPc = $db->prepare('INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at) VALUES (?,?,?,?)');
            foreach ($pcs as $pc) {
                if ((int)$pc['licence_id'] !== $oldId) {
                    continue;
                }
                $ident = trim((string)$pc['pc_identifier']);
                if ($ident === '') {
                    continue;
                }
                $insPc->execute([
                    $newId,
                    $ident,
                    trim((string)($pc['pc_name'] ?? 'PC')) ?: 'PC',
                    $pc['activated_at'] ?? date('Y-m-d H:i:s'),
                ]);
                $stats['pcs']++;
            }
        }

        if ($createCrm) {
            $chk = $db->prepare('SELECT id FROM t_crm_clients WHERE licence_id=? LIMIT 1');
            $chk->execute([$newId]);
            $crmId = $chk->fetchColumn();
            // Licence = client déjà existant (pas un prospect)
            $crmStatus = ($status === 'active') ? 'suivi_actif' : (($status === 'suspended') ? 'suspendu' : 'licence_creee');
            $crmNote = 'Client existant — licence déjà en production (import investee)';
            if ($crmId) {
                $db->prepare('UPDATE t_crm_clients SET name=?, company=?, pipeline_status=?, notes=? WHERE id=?')
                    ->execute([$client, $client, $crmStatus, $crmNote, (int)$crmId]);
            } else {
                $db->prepare('INSERT INTO t_crm_clients (name, company, pipeline_status, licence_id, notes) VALUES (?,?,?,?,?)')
                    ->execute([$client, $client, $crmStatus, $newId, $crmNote]);
                $stats['crm']++;
            }
        }

        // SQL out : licence + modules (par code) + PCs (devices)
        $esc = static fn($v) => "'" . str_replace(["\\", "'"], ["\\\\", "''"], (string)$v) . "'";
        $sqlLines[] = "";
        $sqlLines[] = "-- ========== {$client} ({$key}) ==========";
        $sqlLines[] = "INSERT INTO tlicence (licence_key, subdomain, database_name, client_name, date_activation, date_expiration, pc_limit, status, notes, provision_status)
VALUES ({$esc($key)}, {$esc($subdomain)}, {$esc($database)}, {$esc($client)}, {$esc($activation)}, {$esc($expiration)}, {$pcLimit}, {$esc($status)}, {$esc($notes)}, 'pending')
ON DUPLICATE KEY UPDATE subdomain=VALUES(subdomain), database_name=VALUES(database_name), client_name=VALUES(client_name),
 date_activation=VALUES(date_activation), date_expiration=VALUES(date_expiration), pc_limit=VALUES(pc_limit), status=VALUES(status), notes=VALUES(notes);";

        $sqlLines[] = "DELETE lm FROM tlicence_modules lm INNER JOIN tlicence l ON l.id = lm.licence_id WHERE l.licence_key = {$esc($key)};";
        foreach ($modCodes as $code) {
            if (!isset($catalog[$code])) {
                continue;
            }
            $sqlLines[] = "INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = {$esc($key)} AND m.code = {$esc($code)};";
        }

        if (!$skipPcs) {
            $sqlLines[] = "DELETE p FROM tlicence_pc p INNER JOIN tlicence l ON l.id = p.licence_id WHERE l.licence_key = {$esc($key)};";
            foreach ($pcs as $pc) {
                if ((int)$pc['licence_id'] !== $oldId) {
                    continue;
                }
                $ident = trim((string)$pc['pc_identifier']);
                if ($ident === '') {
                    continue;
                }
                $pcName = trim((string)($pc['pc_name'] ?? 'PC')) ?: 'PC';
                $actAt = (string)($pc['activated_at'] ?? date('Y-m-d H:i:s'));
                $sqlLines[] = "INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, {$esc($ident)}, {$esc($pcName)}, {$esc($actAt)} FROM tlicence l WHERE l.licence_key = {$esc($key)};";
            }
        }
    } catch (Throwable $e) {
        $stats['errors'][] = $key . ': ' . $e->getMessage();
        echo "  ERREUR: " . $e->getMessage() . "\n";
    }
}

$sqlLines[] = '';
$sqlLines[] = '-- ========== Clients CRM (titulaires de licence = clients déjà existants) ==========';
$sqlLines[] = "INSERT INTO t_crm_clients (name, company, pipeline_status, licence_id, notes)
SELECT l.client_name, l.client_name, 'suivi_actif', l.id, 'Client existant — licence déjà en production (import investee)'
FROM tlicence l
WHERE NOT EXISTS (SELECT 1 FROM t_crm_clients c WHERE c.licence_id = l.id);";
$sqlLines[] = "UPDATE t_crm_clients c
INNER JOIN tlicence l ON l.id = c.licence_id
SET c.pipeline_status = 'suivi_actif',
    c.name = COALESCE(NULLIF(TRIM(c.name), ''), l.client_name),
    c.company = COALESCE(NULLIF(TRIM(c.company), ''), l.client_name)
WHERE l.status = 'active';";
$sqlLines[] = 'COMMIT;';

if ($sqlOut) {
    file_put_contents($sqlOut, implode("\n", $sqlLines) . "\n");
    echo "SQL écrit : {$sqlOut}\n";
} elseif (!$dryRun) {
    $defaultOut = $root . '/database/migrations/007_import_investee_licences.sql';
    file_put_contents($defaultOut, implode("\n", $sqlLines) . "\n");
    echo "SQL écrit : {$defaultOut}\n";
}

echo "\nRésumé :\n";
echo "  créées   : {$stats['imported']}\n";
echo "  maj      : {$stats['updated']}\n";
echo "  modules  : {$stats['modules']}\n";
echo "  PCs      : {$stats['pcs']}\n";
echo "  CRM      : {$stats['crm']}\n";
if ($stats['errors']) {
    echo "  erreurs  : " . count($stats['errors']) . "\n";
}
if ($dryRun) {
    echo "(dry-run : aucune écriture)\n";
}
echo "OK.\n";
