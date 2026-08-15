<?php
require_once dirname(__DIR__) . '/config/site_helper.php';
require_once dirname(__DIR__) . '/config/crm.php';
require_once dirname(__DIR__) . '/config/licence.php';
$db = siteGetDb();
crmEnsureTables($db);
siteEnsureLicenceTables($db);

// 1) Créer fiche CRM pour toute licence sans client
$orphan = $db->query("SELECT l.* FROM tlicence l
LEFT JOIN t_crm_clients c ON c.licence_id = l.id
WHERE c.id IS NULL")->fetchAll(PDO::FETCH_ASSOC);
$created = 0;
foreach ($orphan as $l) {
    $name = trim((string)$l['client_name']) ?: ('Licence ' . $l['licence_key']);
    $status = (($l['status'] ?? '') === 'active') ? 'suivi_actif' : 'licence_creee';
    $db->prepare('INSERT INTO t_crm_clients (name, company, pipeline_status, licence_id, notes) VALUES (?,?,?,?,?)')
        ->execute([
            $name,
            $name,
            $status,
            (int)$l['id'],
            'Client existant (licence déjà active) — import investee',
        ]);
    $created++;
}

// 2) Tous les clients liés à une licence active → suivi_actif
$upd = $db->exec("UPDATE t_crm_clients c
INNER JOIN tlicence l ON l.id = c.licence_id
SET c.pipeline_status = 'suivi_actif',
    c.notes = CASE
      WHEN c.notes IS NULL OR c.notes = '' THEN 'Client existant — licence déjà en production'
      WHEN c.notes NOT LIKE '%Client existant%' THEN CONCAT(c.notes, ' | Client existant — licence déjà en production')
      ELSE c.notes
    END
WHERE l.status = 'active'");

// 3) Licences suspendues/expirées → statut adapté
$db->exec("UPDATE t_crm_clients c
INNER JOIN tlicence l ON l.id = c.licence_id
SET c.pipeline_status = 'suspendu'
WHERE l.status = 'suspended'");

$db->exec("UPDATE t_crm_clients c
INNER JOIN tlicence l ON l.id = c.licence_id
SET c.pipeline_status = 'recouvrement'
WHERE l.status = 'expired'");

echo "Fiches CRM créées: {$created}\n";
echo "Mises à jour suivi_actif (licences actives): {$upd}\n";

$rows = $db->query("SELECT c.name, c.pipeline_status, l.licence_key, l.status
FROM t_crm_clients c
JOIN tlicence l ON l.id = c.licence_id
ORDER BY c.name")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo "{$r['name']} | {$r['pipeline_status']} | {$r['licence_key']} ({$r['status']})\n";
}
