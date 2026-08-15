<?php
/** Vues admin — CRM cycle client */

function adminCrmStatusBadge(string $status, array $labels): string
{
    $label = $labels[$status] ?? $status;
    $ok = in_array($status, ['suivi_actif', 'licence_creee', 'formation_cloturee', 'cloturee', 'actif', 'paye', 'resolu', 'corrige'], true);
    $warn = in_array($status, ['formation_planifiee', 'en_cours', 'a_relancer', 'ouvert', 'nouveau', 'vu'], true);
    $bad = in_array($status, ['suspendu', 'en_retard', 'expire', 'annulee', 'critical', 'urgente'], true);
    $cls = $ok ? 'ok' : ($bad ? 'off' : ($warn ? '' : 'off'));
    return '<span class="adm-badge ' . $cls . '">' . siteEscape($label) . '</span>';
}

function adminRenderCrmTabs(PDO $db, string $tab): void
{
    require_once __DIR__ . '/../config/crm.php';
    require_once __DIR__ . '/../config/admin_auth.php';
    require_once __DIR__ . '/../config/licence.php';
    crmEnsureTables($db);

    $crmTabs = [
        'crm_clients', 'crm_client', 'crm_client_form', 'crm_subscriptions',
        'crm_tickets', 'crm_ticket', 'crm_ticket_form', 'crm_feedback',
        'crm_reports', 'crm_report', 'crm_contracts', 'crm_sync',
    ];
    if (!in_array($tab, $crmTabs, true)) {
        return;
    }

    $pipeline = crmPipelineStatuses();
    $adminUsers = [];
    try {
        $adminUsers = adminListUsers($db);
    } catch (Throwable $e) {
    }

    if ($tab === 'crm_clients') {
        if (!adminCan('crm_clients')) {
            echo '<div class="admin-alert err">Accès refusé.</div>';
            return;
        }
        $filter = trim((string)($_GET['status'] ?? ''));
        $clients = crmListClients($db, $filter !== '' ? $filter : null);
        $counts = crmPipelineCounts($db);
?>
      <div class="admin-stats" style="margin-bottom:16px">
        <?php foreach ($pipeline as $sk => $sl): ?>
        <a href="?tab=crm_clients&amp;status=<?= urlencode($sk) ?>" class="admin-stat" style="text-decoration:none;color:inherit">
          <div><div class="stat-val"><?= (int)($counts[$sk] ?? 0) ?></div><div class="stat-lbl"><?= siteEscape($sl) ?></div></div>
        </a>
        <?php endforeach; ?>
      </div>
      <div class="admin-card">
        <div class="admin-card-head">
          <div>
            <h2>Clients CRM</h2>
            <p>Créer, modifier, consulter ou supprimer les fiches clients (titulaires de licence inclus)</p>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a href="?tab=crm_clients" class="btn btn-ghost btn-sm">Tous</a>
            <a href="?tab=crm_client_form" class="btn btn-primary btn-sm">+ Nouveau client</a>
          </div>
        </div>
        <div class="admin-card-body" style="padding-bottom:0">
          <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;align-items:end">
            <input type="hidden" name="tab" value="crm_clients" />
            <div class="admin-field" style="margin:0;flex:1;min-width:180px">
              <label>Recherche</label>
              <input type="search" name="q" value="<?= siteEscape(trim((string)($_GET['q'] ?? ''))) ?>" placeholder="Nom, email, licence…" />
            </div>
            <div class="admin-field" style="margin:0;min-width:160px">
              <label>Statut</label>
              <select name="status">
                <option value="">Tous</option>
                <?php foreach ($pipeline as $sk => $sl): ?>
                <option value="<?= siteEscape($sk) ?>" <?= $filter === $sk ? 'selected' : '' ?>><?= siteEscape($sl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <button type="submit" class="btn btn-ghost btn-sm">Filtrer</button>
          </form>
        </div>
        <div class="admin-card-body flush">
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead><tr><th>Client</th><th>Contact</th><th>Pipeline</th><th>Licence</th><th style="min-width:220px">Actions</th></tr></thead>
              <tbody>
              <?php
              $qSearch = trim((string)($_GET['q'] ?? ''));
              if ($qSearch !== '') {
                  $ql = mb_strtolower($qSearch);
                  $clients = array_values(array_filter($clients, static function ($c) use ($ql) {
                      $hay = mb_strtolower(
                          ($c['name'] ?? '') . ' ' . ($c['contact_name'] ?? '') . ' ' .
                          ($c['email'] ?? '') . ' ' . ($c['company'] ?? '') . ' ' . ($c['licence_key'] ?? '')
                      );
                      return str_contains($hay, $ql);
                  }));
              }
              foreach ($clients as $c):
              ?>
                <tr>
                  <td>
                    <strong><?= siteEscape($c['name']) ?></strong>
                    <?php if (!empty($c['company']) && ($c['company'] ?? '') !== ($c['name'] ?? '')): ?>
                    <br><span style="color:var(--adm-muted);font-size:.8rem"><?= siteEscape($c['company']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($c['city'])): ?><br><span style="color:var(--adm-muted);font-size:.8rem"><?= siteEscape($c['city']) ?></span><?php endif; ?>
                  </td>
                  <td>
                    <?= siteEscape($c['contact_name'] ?? '—') ?>
                    <?php if (!empty($c['email'])): ?><br><span style="color:var(--adm-muted);font-size:.8rem"><?= siteEscape($c['email']) ?></span><?php endif; ?>
                    <?php if (!empty($c['phone'])): ?><br><span style="color:var(--adm-muted);font-size:.8rem"><?= siteEscape($c['phone']) ?></span><?php endif; ?>
                  </td>
                  <td><?= adminCrmStatusBadge((string)$c['pipeline_status'], $pipeline) ?></td>
                  <td><?php if (!empty($c['licence_key'])): ?><code><?= siteEscape($c['licence_key']) ?></code><?php else: ?>—<?php endif; ?></td>
                  <td class="adm-actions">
                    <a href="?tab=crm_client&amp;id=<?= (int)$c['id'] ?>" class="btn btn-ghost btn-sm">Voir</a>
                    <a href="?tab=crm_client_form&amp;id=<?= (int)$c['id'] ?>" class="btn btn-primary btn-sm">Modifier</a>
                    <form method="post" style="display:inline" onsubmit="return confirm('Supprimer le client <?= siteEscape(addslashes($c['name'])) ?> ? Les formations / tickets liés seront aussi supprimés.');">
                      <?= siteCsrfField() ?>
                      <input type="hidden" name="action" value="delete_crm_client" />
                      <input type="hidden" name="id" value="<?= (int)$c['id'] ?>" />
                      <button type="submit" class="btn btn-ghost btn-sm" style="color:#b91c1c">Suppr.</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$clients): ?>
                <tr>
                  <td colspan="5">
                    Aucun client trouvé.
                    <a href="?tab=crm_client_form">Créer un client</a>
                    ou importer depuis les licences.
                  </td>
                </tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
<?php
        return;
    }

    if ($tab === 'crm_client_form') {
        if (!adminCan('crm_clients')) {
            echo '<div class="admin-alert err">Accès refusé.</div>';
            return;
        }
        $editId = (int)($_GET['id'] ?? 0);
        $c = $editId > 0 ? crmGetClient($db, $editId) : null;
        if (!$c) {
            $c = ['id' => 0, 'name' => '', 'contact_name' => '', 'email' => '', 'phone' => '', 'company' => '', 'sector' => '', 'city' => '', 'pipeline_status' => 'prospect', 'licence_id' => '', 'database_name' => '', 'modules_json' => '', 'notes' => ''];
        }
        $selectedModules = [];
        if (!empty($c['modules_json'])) {
            $decoded = json_decode((string)$c['modules_json'], true);
            if (is_array($decoded)) {
                $selectedModules = $decoded;
            }
        }
        if ($selectedModules === []) {
            $selectedModules = ['stocks', 'facturation', 'caisse', 'comptabilite', 'clientele'];
        }
        siteEnsureLicenceTables($db);
        $licences = $db->query('SELECT id, client_name, licence_key, database_name FROM tlicence ORDER BY id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
        $moduleCatalog = crmFollowModuleCatalog();
?>
      <div class="admin-card">
        <div class="admin-card-head">
          <div><h2><?= $editId ? 'Modifier le client' : 'Nouveau client CRM' ?></h2>
            <p>Pour le suivi consultance : renseigner la <strong>BD tenant</strong> (sans licence API) et les modules à analyser.</p>
          </div>
          <a href="?tab=crm_clients" class="btn btn-ghost btn-sm">Retour</a>
        </div>
        <div class="admin-card-body">
          <form method="post" class="admin-form">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="save_crm_client" />
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>" />
            <div class="admin-grid-2">
              <div class="admin-field"><label>Nom / organisation</label><input name="name" required value="<?= siteEscape($c['name'] ?? '') ?>" /></div>
              <div class="admin-field"><label>Contact</label><input name="contact_name" value="<?= siteEscape($c['contact_name'] ?? '') ?>" /></div>
              <div class="admin-field"><label>Email</label><input type="email" name="email" value="<?= siteEscape($c['email'] ?? '') ?>" /></div>
              <div class="admin-field"><label>Téléphone</label><input name="phone" value="<?= siteEscape($c['phone'] ?? '') ?>" /></div>
              <div class="admin-field"><label>Société</label><input name="company" value="<?= siteEscape($c['company'] ?? '') ?>" /></div>
              <div class="admin-field"><label>Secteur</label><input name="sector" value="<?= siteEscape($c['sector'] ?? '') ?>" /></div>
              <div class="admin-field"><label>Ville</label><input name="city" value="<?= siteEscape($c['city'] ?? '') ?>" /></div>
              <div class="admin-field">
                <label>Statut pipeline</label>
                <select name="pipeline_status">
                  <?php foreach ($pipeline as $sk => $sl): ?>
                  <option value="<?= siteEscape($sk) ?>" <?= (($c['pipeline_status'] ?? '') === $sk) ? 'selected' : '' ?>><?= siteEscape($sl) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="admin-field">
                <label>BD tenant (suivi sans licence)</label>
                <input name="database_name" value="<?= siteEscape($c['database_name'] ?? '') ?>" placeholder="ex. ims_kibonge ou inves…" list="crm-db-suggestions" />
                <small style="color:var(--adm-muted)">Connexion via TENANT_DB_* — pas besoin de clé licence pour les rapports.</small>
                <datalist id="crm-db-suggestions">
                  <?php foreach ($licences as $l): if (!empty($l['database_name'])): ?>
                  <option value="<?= siteEscape($l['database_name']) ?>"><?= siteEscape(($l['client_name'] ?? '') . ' — ' . $l['database_name']) ?></option>
                  <?php endif; endforeach; ?>
                </datalist>
              </div>
              <div class="admin-field">
                <label>Licence liée (optionnel)</label>
                <select name="licence_id">
                  <option value="0">— Aucune —</option>
                  <?php foreach ($licences as $l): ?>
                  <option value="<?= (int)$l['id'] ?>" <?= ((int)($c['licence_id'] ?? 0) === (int)$l['id']) ? 'selected' : '' ?>><?= siteEscape($l['client_name'] . ' — ' . $l['licence_key']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="admin-field">
              <label>Modules de suivi (rapports)</label>
              <div style="display:flex;flex-wrap:wrap;gap:10px 16px;margin-top:6px">
                <?php foreach ($moduleCatalog as $code => $label): ?>
                <label style="display:flex;align-items:center;gap:6px;font-weight:400">
                  <input type="checkbox" name="modules[]" value="<?= siteEscape($code) ?>" <?= in_array($code, $selectedModules, true) ? 'checked' : '' ?> />
                  <?= siteEscape($label) ?>
                </label>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="admin-field"><label>Notes</label><textarea name="notes" rows="3"><?= siteEscape($c['notes'] ?? '') ?></textarea></div>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
          </form>
        </div>
      </div>
<?php
        return;
    }

    if ($tab === 'crm_client') {
        if (!adminCan('crm_clients')) {
            echo '<div class="admin-alert err">Accès refusé.</div>';
            return;
        }
        $id = (int)($_GET['id'] ?? 0);
        $c = crmGetClient($db, $id);
        if (!$c) {
            echo '<div class="admin-alert err">Client introuvable.</div>';
            return;
        }
        $trainings = crmClientTrainings($db, $id);
        $subs = crmClientSubscriptions($db, $id);
        siteEnsureLicenceTables($db);
        $licences = $db->query('SELECT id, client_name, licence_key FROM tlicence ORDER BY id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
        $tickets = $db->prepare('SELECT * FROM t_crm_tickets WHERE client_id=? ORDER BY id DESC LIMIT 20');
        $tickets->execute([$id]);
        $tickets = $tickets->fetchAll(PDO::FETCH_ASSOC);
?>
      <div class="admin-card">
        <div class="admin-card-head">
          <div>
            <h2><?= siteEscape($c['name']) ?></h2>
            <p><?= adminCrmStatusBadge((string)$c['pipeline_status'], $pipeline) ?>
              <?php if (!empty($c['licence_key'])): ?> · Licence <code><?= siteEscape($c['licence_key']) ?></code><?php endif; ?>
            </p>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a href="?tab=crm_client_form&amp;id=<?= $id ?>" class="btn btn-primary btn-sm">Modifier</a>
            <a href="?tab=crm_clients" class="btn btn-ghost btn-sm">Liste</a>
            <a href="?tab=crm_ticket_form&amp;client_id=<?= $id ?>" class="btn btn-ghost btn-sm">+ Ticket</a>
            <form method="post" style="display:inline;margin:0" onsubmit="return confirm('Supprimer ce client ?');">
              <?= siteCsrfField() ?>
              <input type="hidden" name="action" value="delete_crm_client" />
              <input type="hidden" name="id" value="<?= $id ?>" />
              <button type="submit" class="btn btn-ghost btn-sm" style="color:#b91c1c">Supprimer</button>
            </form>
          </div>
        </div>
        <div class="admin-card-body">
          <div class="admin-grid-2" style="margin-bottom:20px">
            <div><strong>Contact</strong><br><?= siteEscape($c['contact_name'] ?? '—') ?><br><?= siteEscape($c['email'] ?? '') ?> · <?= siteEscape($c['phone'] ?? '') ?></div>
            <div><strong>Localisation</strong><br><?= siteEscape($c['city'] ?? '—') ?> · <?= siteEscape($c['sector'] ?? '') ?></div>
          </div>
          <?php if (!empty($c['notes'])): ?><p style="color:var(--adm-muted)"><?= nl2br(siteEscape($c['notes'])) ?></p><?php endif; ?>

          <?php if (empty($c['licence_id'])): ?>
          <h3 style="font-size:1rem;margin-top:24px">Lier une licence</h3>
          <form method="post" class="admin-form" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="link_crm_licence" />
            <input type="hidden" name="client_id" value="<?= $id ?>" />
            <div class="admin-field" style="min-width:260px;margin:0">
              <label>Licence</label>
              <select name="licence_id" required>
                <option value="">— Choisir —</option>
                <?php foreach ($licences as $l): ?>
                <option value="<?= (int)$l['id'] ?>"><?= siteEscape($l['client_name'] . ' — ' . $l['licence_key']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Lier</button>
            <a href="?tab=licences" class="btn btn-ghost btn-sm">Créer une licence</a>
          </form>
          <?php endif; ?>
        </div>
      </div>

      <?php if (adminCan('crm_trainings')): ?>
      <div class="admin-card">
        <div class="admin-card-head"><div><h2>Formations</h2><p>Planifier et clôturer</p></div></div>
        <div class="admin-card-body">
          <form method="post" class="admin-form" style="margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid var(--adm-border,#e5e7eb)">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="save_crm_training" />
            <input type="hidden" name="client_id" value="<?= $id ?>" />
            <div class="admin-grid-2">
              <div class="admin-field"><label>Date prévue</label><input type="date" name="date_prevue" value="<?= siteEscape(date('Y-m-d')) ?>" /></div>
              <div class="admin-field">
                <label>Mode</label>
                <select name="mode"><option value="onsite">Sur site</option><option value="remote">À distance</option></select>
              </div>
              <div class="admin-field">
                <label>Formateur</label>
                <select name="formateur_user_id">
                  <option value="0">—</option>
                  <?php foreach ($adminUsers as $u): ?>
                  <option value="<?= (int)$u['id'] ?>"><?= siteEscape($u['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="admin-field">
                <label>Statut</label>
                <select name="statut">
                  <option value="planifiee">Planifiée</option>
                  <option value="en_cours">En cours</option>
                </select>
              </div>
            </div>
            <div class="admin-field"><label>Checklist (une ligne = une tâche)</label><textarea name="checklist" rows="3" placeholder="Installation&#10;Formation caisse&#10;Migration données"></textarea></div>
            <button type="submit" class="btn btn-primary btn-sm">Planifier la formation</button>
          </form>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead><tr><th>Date</th><th>Mode</th><th>Statut</th><th>Actions</th></tr></thead>
              <tbody>
              <?php foreach ($trainings as $t): ?>
                <tr>
                  <td><?= siteEscape($t['date_prevue'] ?? '—') ?></td>
                  <td><?= ($t['mode'] ?? '') === 'remote' ? 'À distance' : 'Sur site' ?></td>
                  <td><?= adminCrmStatusBadge((string)$t['statut'], ['planifiee'=>'Planifiée','en_cours'=>'En cours','cloturee'=>'Clôturée','annulee'=>'Annulée']) ?></td>
                  <td>
                    <?php if (($t['statut'] ?? '') !== 'cloturee' && ($t['statut'] ?? '') !== 'annulee'): ?>
                    <details>
                      <summary class="btn btn-ghost btn-sm" style="cursor:pointer;display:inline-block">Clôturer</summary>
                      <form method="post" class="admin-form" style="margin-top:8px;max-width:420px">
                        <?= siteCsrfField() ?>
                        <input type="hidden" name="action" value="close_crm_training" />
                        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>" />
                        <input type="hidden" name="client_id" value="<?= $id ?>" />
                        <div class="admin-field"><label>Compte rendu</label><textarea name="compte_rendu" rows="2"></textarea></div>
                        <label class="admin-check"><input type="checkbox" name="create_subscription" value="1" checked /> Créer abonnement suivi + 1ère échéance</label>
                        <div class="admin-grid-2">
                          <div class="admin-field"><label>Montant</label><input name="montant" value="0" /></div>
                          <div class="admin-field">
                            <label>Périodicité</label>
                            <select name="periodicite"><option value="annuelle">Annuelle</option><option value="mensuelle">Mensuelle</option></select>
                          </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Confirmer clôture</button>
                      </form>
                    </details>
                    <?php else: ?>
                    <?= siteEscape(mb_substr((string)($t['compte_rendu'] ?? ''), 0, 80)) ?>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$trainings): ?><tr><td colspan="4">Aucune formation.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <?php if (adminCan('crm_subscriptions')): ?>
      <div class="admin-card">
        <div class="admin-card-head"><div><h2>Abonnement suivi &amp; recouvrement</h2></div></div>
        <div class="admin-card-body">
          <form method="post" class="admin-form" style="margin-bottom:16px;display:flex;gap:8px;flex-wrap:wrap;align-items:end">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="save_crm_subscription" />
            <input type="hidden" name="client_id" value="<?= $id ?>" />
            <div class="admin-field" style="margin:0"><label>Montant</label><input name="montant" value="0" style="width:120px" /></div>
            <div class="admin-field" style="margin:0">
              <label>Périodicité</label>
              <select name="periodicite"><option value="annuelle">Annuelle</option><option value="mensuelle">Mensuelle</option></select>
            </div>
            <?php
              require_once __DIR__ . '/../config/finance.php';
              financeEnsureTables($db);
              $finActs = financeListActivities($db, true);
            ?>
            <div class="admin-field" style="margin:0">
              <label>Activité</label>
              <select name="activity_id">
                <?php foreach ($finActs as $fa): ?>
                <option value="<?= (int)$fa['id'] ?>" <?= ($fa['code'] ?? '') === 'im_system' ? 'selected' : '' ?>><?= siteEscape($fa['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="admin-field" style="margin:0;flex:1"><label>Notes</label><input name="notes" /></div>
            <button type="submit" class="btn btn-primary btn-sm">Nouvel abonnement</button>
          </form>
          <?php foreach ($subs as $s):
              $cols = crmSubscriptionCollections($db, (int)$s['id']);
          ?>
          <div style="margin-bottom:16px;padding:12px;border:1px solid var(--adm-border,#e5e7eb);border-radius:8px">
            <strong>#<?= (int)$s['id'] ?></strong> — <?= siteEscape($s['periodicite']) ?> · <?= siteEscape((string)$s['montant']) ?>
            · <?= adminCrmStatusBadge((string)$s['statut'], ['actif'=>'Actif','expire'=>'Expiré','suspendu'=>'Suspendu']) ?>
            · <?= siteEscape($s['date_debut']) ?> → <?= siteEscape($s['date_fin']) ?>
            <table class="admin-table" style="margin-top:8px">
              <thead><tr><th>Échéance</th><th>Montant</th><th>Statut</th><th></th></tr></thead>
              <tbody>
              <?php foreach ($cols as $col): ?>
                <tr>
                  <td><?= siteEscape($col['echeance']) ?></td>
                  <td><?= siteEscape((string)$col['montant']) ?></td>
                  <td><?= adminCrmStatusBadge((string)$col['statut'], ['a_relancer'=>'À relancer','paye'=>'Payé','en_retard'=>'En retard','annule'=>'Annulé']) ?></td>
                  <td>
                    <?php if (($col['statut'] ?? '') !== 'paye' && ($col['statut'] ?? '') !== 'annule'): ?>
                    <form method="post" style="display:flex;flex-wrap:wrap;gap:4px;align-items:center">
                      <?= siteCsrfField() ?>
                      <input type="hidden" name="action" value="mark_collection_paid" />
                      <input type="hidden" name="id" value="<?= (int)$col['id'] ?>" />
                      <input type="hidden" name="client_id" value="<?= $id ?>" />
                      <input name="reference" placeholder="Réf. paiement" style="width:110px" />
                      <select name="devise" style="width:70px"><option value="USD">USD</option><option value="CDF">CDF</option></select>
                      <label class="admin-check" style="margin:0;font-size:.8rem"><input type="checkbox" name="to_caisse" value="1" checked /> Caisse + reçu</label>
                      <label class="admin-check" style="margin:0;font-size:.8rem"><input type="checkbox" name="renew_licence" value="1" checked /> Renew licence</label>
                      <button type="submit" class="btn btn-primary btn-sm">Encaisser</button>
                    </form>
                    <form method="post" style="display:inline;margin-top:4px"><?= siteCsrfField() ?>
                      <input type="hidden" name="action" value="crm_collection_relance" />
                      <input type="hidden" name="id" value="<?= (int)$col['id'] ?>" />
                      <input type="hidden" name="client_id" value="<?= $id ?>" />
                      <button type="submit" class="btn btn-ghost btn-sm">Marquer relancé<?= !empty($col['derniere_relance_at']) ? ' (' . siteEscape(substr((string)$col['derniere_relance_at'], 0, 16)) . ')' : '' ?></button>
                    </form>
                    <?php else: ?>
                    <?= siteEscape($col['paye_at'] ?? '') ?> <?= siteEscape($col['reference'] ?? '') ?>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endforeach; ?>
          <?php if (!$subs): ?><p style="color:var(--adm-muted)">Aucun abonnement.</p><?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php if (adminCan('crm_reports')): ?>
      <div class="admin-card">
        <div class="admin-card-head">
          <div><h2>Rapports &amp; partage</h2><p>Analyse multi-modules depuis la BD tenant</p></div>
          <a href="?tab=crm_report&amp;client_id=<?= $id ?>" class="btn btn-primary btn-sm">Ouvrir le dashboard</a>
        </div>
      </div>
      <?php endif; ?>

      <?php if (adminCan('crm_contracts')):
          $contracts = crmListContracts($db, $id);
          $modCodes = crmClientModuleCodes($db, $id);
      ?>
      <div class="admin-card">
        <div class="admin-card-head"><div><h2>Contrats de suivi</h2></div></div>
        <div class="admin-card-body">
          <form method="post" class="admin-form" style="margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid var(--adm-border,#e5e7eb)">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="save_crm_contract" />
            <input type="hidden" name="client_id" value="<?= $id ?>" />
            <div class="admin-grid-2">
              <div class="admin-field"><label>Début</label><input type="date" name="date_debut" value="<?= siteEscape(date('Y-m-d')) ?>" /></div>
              <div class="admin-field"><label>Fin</label><input type="date" name="date_fin" value="<?= siteEscape(date('Y-m-d', strtotime('+1 year'))) ?>" /></div>
              <div class="admin-field"><label>Montant</label><input name="montant" value="0" /></div>
              <div class="admin-field">
                <label>Statut</label>
                <select name="statut"><option value="brouillon">Brouillon</option><option value="actif" selected>Actif</option></select>
              </div>
              <div class="admin-field">
                <label>Abonnement lié</label>
                <select name="subscription_id">
                  <option value="0">—</option>
                  <?php foreach ($subs as $s): ?>
                  <option value="<?= (int)$s['id'] ?>">#<?= (int)$s['id'] ?> — <?= siteEscape($s['date_debut']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="admin-field"><label>Objet</label><input name="objet" value="Accompagnement et suivi consultance IM-SYSTEM." /></div>
            <div class="admin-field"><label>SLA</label><input name="sla" value="Tickets sous 72h ouvrables. Corrections prioritaires sous 48h." /></div>
            <div class="admin-field">
              <label>Modules suivis</label>
              <div style="display:flex;flex-wrap:wrap;gap:8px">
                <?php foreach (($modCodes ?: ['stocks','facturation','caisse','comptabilite']) as $mc): ?>
                <label class="admin-check" style="margin:0"><input type="checkbox" name="modules[]" value="<?= siteEscape($mc) ?>" checked /> <?= siteEscape($mc) ?></label>
                <?php endforeach; ?>
              </div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Créer le contrat</button>
          </form>
          <table class="admin-table">
            <thead><tr><th>Réf.</th><th>Période</th><th>Montant</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($contracts as $ct): ?>
              <tr>
                <td><code><?= siteEscape($ct['ref']) ?></code></td>
                <td><?= siteEscape($ct['date_debut']) ?> → <?= siteEscape($ct['date_fin']) ?></td>
                <td><?= siteEscape((string)$ct['montant']) ?></td>
                <td><?= adminCrmStatusBadge((string)$ct['statut'], ['brouillon'=>'Brouillon','actif'=>'Actif','expire'=>'Expiré','resilie'=>'Résilié']) ?></td>
                <td class="adm-actions">
                  <form method="post" style="display:inline">
                    <?= siteCsrfField() ?>
                    <input type="hidden" name="action" value="export_contract_pdf" />
                    <input type="hidden" name="id" value="<?= (int)$ct['id'] ?>" />
                    <button type="submit" class="btn btn-ghost btn-sm">PDF</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$contracts): ?><tr><td colspan="5">Aucun contrat.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>

      <?php if (adminCan('crm_tickets') && $tickets): ?>
      <div class="admin-card">
        <div class="admin-card-head"><div><h2>Tickets récents</h2></div><a href="?tab=crm_tickets&amp;client_id=<?= $id ?>" class="btn btn-ghost btn-sm">Tous</a></div>
        <div class="admin-card-body flush">
          <table class="admin-table">
            <thead><tr><th>Sujet</th><th>Type</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($tickets as $tk): ?>
              <tr>
                <td><?= siteEscape($tk['sujet']) ?></td>
                <td><?= siteEscape($tk['type']) ?></td>
                <td><?= adminCrmStatusBadge((string)$tk['statut'], ['ouvert'=>'Ouvert','en_cours'=>'En cours','resolu'=>'Résolu','ferme'=>'Fermé']) ?></td>
                <td><a href="?tab=crm_ticket&amp;id=<?= (int)$tk['id'] ?>" class="btn btn-ghost btn-sm">Ouvrir</a></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>
<?php
        return;
    }

    if ($tab === 'crm_subscriptions') {
        if (!adminCan('crm_subscriptions')) {
            echo '<div class="admin-alert err">Accès refusé.</div>';
            return;
        }
        require_once __DIR__ . '/../config/finance.php';
        financeEnsureTables($db);
        $rows = $db->query('SELECT s.*, c.name AS client_name FROM t_crm_subscriptions s JOIN t_crm_clients c ON c.id=s.client_id ORDER BY s.date_fin ASC')->fetchAll(PDO::FETCH_ASSOC);
        $late = $db->query("SELECT col.*, c.name AS client_name, s.client_id FROM t_crm_collections col JOIN t_crm_subscriptions s ON s.id=col.subscription_id JOIN t_crm_clients c ON c.id=s.client_id WHERE col.statut IN ('en_retard','a_relancer') ORDER BY col.echeance ASC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
        $aging = financeCollectionAging($db);
        $payeM = (float)$db->query("SELECT COALESCE(SUM(montant),0) FROM t_crm_collections WHERE statut='paye' AND DATE(COALESCE(paye_at, echeance)) >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetchColumn();
        $ouvert = (float)$db->query("SELECT COALESCE(SUM(montant),0) FROM t_crm_collections WHERE statut IN ('a_relancer','en_retard')")->fetchColumn();
        $tauxRec = ($payeM + $ouvert) > 0 ? round(100 * $payeM / ($payeM + $ouvert), 1) : null;
?>
      <div class="admin-stats" style="margin-bottom:16px">
        <div class="admin-stat"><div><div class="stat-val"><?= $tauxRec === null ? 'N/D' : siteEscape((string)$tauxRec) . '%' ?></div><div class="stat-lbl">Taux recouvrement (mois)</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(number_format($aging['buckets']['0_30'], 2, ',', ' ')) ?></div><div class="stat-lbl">Créances 0–30 j</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(number_format($aging['buckets']['31_60'], 2, ',', ' ')) ?></div><div class="stat-lbl">Créances 31–60 j</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(number_format($aging['buckets']['60_plus'], 2, ',', ' ')) ?></div><div class="stat-lbl">Créances 60+ j</div></div></div>
      </div>
      <div class="admin-card">
        <div class="admin-card-head"><div><h2>Échéances à suivre</h2><p>Recouvrements annuels / mensuels — âge et relances</p></div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <?php
              // PDF créances via handler finance
              echo '<form method="post" style="display:inline">' . siteCsrfField()
                . '<input type="hidden" name="action" value="fin_report_pdf" />'
                . '<input type="hidden" name="report" value="creances" />'
                . '<button type="submit" class="btn btn-primary btn-sm">Exporter PDF</button></form>';
            ?>
            <?php if (adminCan('finance') || adminCan('finance_caisse')): ?>
            <a href="?tab=finance_caisse" class="btn btn-ghost btn-sm">Ouvrir caisse</a>
            <?php endif; ?>
          </div>
        </div>
        <div class="admin-card-body flush">
          <table class="admin-table">
            <thead><tr><th>Client</th><th>Échéance</th><th>Âge</th><th>Montant</th><th>Statut</th><th>Relance</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($aging['rows'] as $col): ?>
              <tr>
                <td><?= siteEscape($col['client_name']) ?></td>
                <td><?= siteEscape($col['echeance']) ?></td>
                <td><?= (int)$col['age_jours'] ?> j</td>
                <td><?= siteEscape((string)$col['montant']) ?></td>
                <td><?= adminCrmStatusBadge((string)$col['statut'], ['a_relancer'=>'À relancer','paye'=>'Payé','en_retard'=>'En retard','annule'=>'Annulé']) ?></td>
                <td>
                  <?= !empty($col['derniere_relance_at']) ? siteEscape(substr((string)$col['derniere_relance_at'], 0, 16)) : '—' ?>
                  <form method="post" style="display:inline"><?= siteCsrfField() ?>
                    <input type="hidden" name="action" value="crm_collection_relance" />
                    <input type="hidden" name="id" value="<?= (int)$col['id'] ?>" />
                    <button class="btn btn-ghost btn-sm">Relancer</button>
                  </form>
                </td>
                <td><a href="?tab=crm_client&amp;id=<?= (int)$col['client_id'] ?>" class="btn btn-ghost btn-sm">Fiche</a></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$aging['rows']): ?><tr><td colspan="7">Aucune échéance en attente.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="admin-card">
        <div class="admin-card-head"><div><h2>Tous les abonnements</h2></div></div>
        <div class="admin-card-body flush">
          <table class="admin-table">
            <thead><tr><th>Client</th><th>Période</th><th>Montant</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $s): ?>
              <tr>
                <td><?= siteEscape($s['client_name']) ?></td>
                <td><?= siteEscape($s['date_debut']) ?> → <?= siteEscape($s['date_fin']) ?></td>
                <td><?= siteEscape((string)$s['montant']) ?> (<?= siteEscape($s['periodicite']) ?>)</td>
                <td><?= adminCrmStatusBadge((string)$s['statut'], ['actif'=>'Actif','expire'=>'Expiré','suspendu'=>'Suspendu']) ?></td>
                <td><a href="?tab=crm_client&amp;id=<?= (int)$s['client_id'] ?>" class="btn btn-ghost btn-sm">Fiche</a></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
<?php
        return;
    }

    if ($tab === 'crm_tickets' || $tab === 'crm_ticket_form' || $tab === 'crm_ticket') {
        if (!adminCan('crm_tickets')) {
            echo '<div class="admin-alert err">Accès refusé.</div>';
            return;
        }
    }

    if ($tab === 'crm_ticket_form') {
        $clients = crmListClients($db);
        $preClient = (int)($_GET['client_id'] ?? 0);
?>
      <div class="admin-card">
        <div class="admin-card-head"><div><h2>Nouveau ticket</h2></div><a href="?tab=crm_tickets" class="btn btn-ghost btn-sm">Liste</a></div>
        <div class="admin-card-body">
          <form method="post" class="admin-form">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="save_crm_ticket" />
            <div class="admin-grid-2">
              <div class="admin-field">
                <label>Client</label>
                <select name="client_id">
                  <option value="0">— Interne / sans client —</option>
                  <?php foreach ($clients as $c): ?>
                  <option value="<?= (int)$c['id'] ?>" <?= $preClient === (int)$c['id'] ? 'selected' : '' ?>><?= siteEscape($c['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="admin-field">
                <label>Type</label>
                <select name="type">
                  <option value="suivi">Suivi</option>
                  <option value="correction">Correction</option>
                  <option value="interne">Interne</option>
                </select>
              </div>
              <div class="admin-field"><label>Sujet</label><input name="sujet" required /></div>
              <div class="admin-field">
                <label>Priorité</label>
                <select name="priorite">
                  <option value="basse">Basse</option>
                  <option value="normale" selected>Normale</option>
                  <option value="haute">Haute</option>
                  <option value="urgente">Urgente</option>
                </select>
              </div>
              <div class="admin-field">
                <label>Assigné à</label>
                <select name="assignee_id">
                  <option value="0">—</option>
                  <?php foreach ($adminUsers as $u): ?>
                  <option value="<?= (int)$u['id'] ?>"><?= siteEscape($u['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="admin-field"><label>Description</label><textarea name="description" rows="4"></textarea></div>
            <button type="submit" class="btn btn-primary">Créer</button>
          </form>
        </div>
      </div>
<?php
        return;
    }

    if ($tab === 'crm_ticket') {
        $tid = (int)($_GET['id'] ?? 0);
        $stmt = $db->prepare('SELECT t.*, c.name AS client_name FROM t_crm_tickets t LEFT JOIN t_crm_clients c ON c.id=t.client_id WHERE t.id=?');
        $stmt->execute([$tid]);
        $tk = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$tk) {
            echo '<div class="admin-alert err">Ticket introuvable.</div>';
            return;
        }
        $ev = $db->prepare('SELECT * FROM t_crm_ticket_events WHERE ticket_id=? ORDER BY id ASC');
        $ev->execute([$tid]);
        $events = $ev->fetchAll(PDO::FETCH_ASSOC);
?>
      <div class="admin-card">
        <div class="admin-card-head">
          <div>
            <h2>#<?= $tid ?> — <?= siteEscape($tk['sujet']) ?></h2>
            <p><?= siteEscape($tk['type']) ?> · <?= adminCrmStatusBadge((string)$tk['statut'], ['ouvert'=>'Ouvert','en_cours'=>'En cours','resolu'=>'Résolu','ferme'=>'Fermé']) ?>
              <?php if (!empty($tk['client_name'])): ?> · <a href="?tab=crm_client&amp;id=<?= (int)$tk['client_id'] ?>"><?= siteEscape($tk['client_name']) ?></a><?php endif; ?>
            </p>
          </div>
          <a href="?tab=crm_tickets" class="btn btn-ghost btn-sm">Liste</a>
        </div>
        <div class="admin-card-body">
          <?php
            $vStat = (string)($tk['validation_statut'] ?? 'non_requis');
            $mod = (string)($tk['module'] ?? '');
            $src = (string)($tk['source'] ?? '');
          ?>
          <p style="margin-bottom:12px">
            <?php if ($mod !== ''): ?><span class="admin-badge">Module: <?= siteEscape($mod) ?></span> <?php endif; ?>
            <?php if ($src !== ''): ?><span class="admin-badge">Source: <?= siteEscape($src) ?></span> <?php endif; ?>
            <?= adminCrmStatusBadge($vStat, ['non_requis'=>'Validation N/A','a_valider'=>'À VALIDER','valide'=>'Validé','rejete'=>'Rejeté']) ?>
          </p>
          <?php if (!empty($tk['description'])): ?><pre style="white-space:pre-wrap;background:var(--adm-bg,#f7f7f8);padding:12px;border-radius:10px;font-size:13px"><?= siteEscape($tk['description']) ?></pre><?php endif; ?>

          <?php if ($vStat === 'a_valider'): ?>
          <div class="admin-alert" style="margin:16px 0">
            <strong>Validation requise après exécution</strong>
            <p style="margin:6px 0 12px;font-size:13px">Après avoir corrigé le bug, validez pour confirmer qu’il ne revient plus. Si le problème persiste, rejetez pour rouvrir le ticket.</p>
            <form method="post" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
              <?= siteCsrfField() ?>
              <input type="hidden" name="action" value="validate_ticket_fix" />
              <input type="hidden" name="id" value="<?= $tid ?>" />
              <div class="admin-field" style="flex:1;min-width:200px;margin:0">
                <label>Note de validation</label>
                <input name="note" placeholder="Ex: corrigé dans sync_queue_dao + redéployé" />
              </div>
              <button type="submit" name="decision" value="valide" class="btn btn-primary btn-sm">Valider la correction</button>
              <button type="submit" name="decision" value="rejete" class="btn btn-ghost btn-sm">Rejeter (bug toujours là)</button>
            </form>
          </div>
          <?php endif; ?>

          <form method="post" style="display:flex;gap:8px;margin:16px 0;flex-wrap:wrap">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="update_ticket_status" />
            <input type="hidden" name="id" value="<?= $tid ?>" />
            <select name="statut">
              <?php foreach (['ouvert'=>'Ouvert','en_cours'=>'En cours','resolu'=>'Résolu','ferme'=>'Fermé'] as $sk=>$sl): ?>
              <option value="<?= $sk ?>" <?= ($tk['statut'] ?? '') === $sk ? 'selected' : '' ?>><?= $sl ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Changer statut</button>
          </form>
          <h3 style="font-size:1rem">Historique</h3>
          <ul style="list-style:none;padding:0">
            <?php foreach ($events as $e): ?>
            <li style="padding:8px 0;border-bottom:1px solid var(--adm-border,#eee)">
              <small style="color:var(--adm-muted)"><?= siteEscape($e['created_at']) ?> · <?= siteEscape($e['event_type']) ?></small><br>
              <?= nl2br(siteEscape((string)$e['message'])) ?>
            </li>
            <?php endforeach; ?>
          </ul>
          <form method="post" class="admin-form" style="margin-top:16px">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="add_ticket_note" />
            <input type="hidden" name="ticket_id" value="<?= $tid ?>" />
            <div class="admin-field"><label>Ajouter une note</label><textarea name="message" rows="2" required></textarea></div>
            <button type="submit" class="btn btn-primary btn-sm">Publier</button>
          </form>
        </div>
      </div>
<?php
        return;
    }

    if ($tab === 'crm_tickets') {
        $clientFilter = (int)($_GET['client_id'] ?? 0);
        $statusFilter = trim((string)($_GET['status'] ?? ''));
        $validationFilter = trim((string)($_GET['validation'] ?? ''));
        $sql = 'SELECT t.*, c.name AS client_name FROM t_crm_tickets t LEFT JOIN t_crm_clients c ON c.id=t.client_id WHERE 1=1';
        $params = [];
        if ($clientFilter > 0) {
            $sql .= ' AND t.client_id=?';
            $params[] = $clientFilter;
        }
        if ($statusFilter !== '' && in_array($statusFilter, ['ouvert','en_cours','resolu','ferme'], true)) {
            $sql .= ' AND t.statut=?';
            $params[] = $statusFilter;
        }
        if ($validationFilter === 'a_valider') {
            $sql .= " AND t.validation_statut='a_valider'";
        }
        $sql .= ' ORDER BY FIELD(t.validation_statut,\'a_valider\',\'rejete\',\'non_requis\',\'valide\'), FIELD(t.statut,\'ouvert\',\'en_cours\',\'resolu\',\'ferme\'), t.id DESC LIMIT 200';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $list = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
      <div class="admin-card">
        <div class="admin-card-head">
          <div>
            <h2>Tickets suivi &amp; corrections</h2>
            <p>Bugs sync / app : filtre <a href="?tab=crm_tickets&amp;validation=a_valider">À valider</a></p>
          </div>
          <a href="?tab=crm_ticket_form" class="btn btn-primary btn-sm">+ Ticket</a>
        </div>
        <div class="admin-card-body" style="padding-bottom:0">
          <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">
            <input type="hidden" name="tab" value="crm_tickets" />
            <select name="status">
              <option value="">Tous statuts</option>
              <?php foreach (['ouvert','en_cours','resolu','ferme'] as $s): ?>
              <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= $s ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-ghost btn-sm">Filtrer</button>
          </form>
        </div>
        <div class="admin-card-body flush">
          <table class="admin-table">
            <thead><tr><th>#</th><th>Sujet</th><th>Client</th><th>Module</th><th>Priorité</th><th>Statut</th><th>Validation</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($list as $tk): ?>
              <tr>
                <td><?= (int)$tk['id'] ?></td>
                <td><?= siteEscape($tk['sujet']) ?></td>
                <td><?= siteEscape($tk['client_name'] ?? '—') ?></td>
                <td><?= siteEscape($tk['module'] ?? $tk['type'] ?? '—') ?></td>
                <td><?= siteEscape($tk['priorite']) ?></td>
                <td><?= adminCrmStatusBadge((string)$tk['statut'], ['ouvert'=>'Ouvert','en_cours'=>'En cours','resolu'=>'Résolu','ferme'=>'Fermé']) ?></td>
                <td><?= adminCrmStatusBadge((string)($tk['validation_statut'] ?? 'non_requis'), ['non_requis'=>'—','a_valider'=>'À valider','valide'=>'Validé','rejete'=>'Rejeté']) ?></td>
                <td><a href="?tab=crm_ticket&amp;id=<?= (int)$tk['id'] ?>" class="btn btn-ghost btn-sm">Ouvrir</a></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$list): ?><tr><td colspan="8">Aucun ticket.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
<?php
        return;
    }

    if ($tab === 'crm_feedback') {
        if (!adminCan('crm_feedback')) {
            echo '<div class="admin-alert err">Accès refusé.</div>';
            return;
        }
        $generalOnly = !empty($_GET['general']);
        $statutFilter = trim((string)($_GET['statut'] ?? ''));
        $bugs = function_exists('crmListAppBugs')
            ? crmListAppBugs($db, 200, $statutFilter !== '' ? $statutFilter : null, $generalOnly)
            : [];
        $generalCount = 0;
        try {
            $generalCount = (int)$db->query("SELECT COUNT(DISTINCT fingerprint) FROM t_crm_app_bugs WHERE is_general=1 AND statut IN ('nouveau','vu','en_cours','version_requise')")->fetchColumn();
        } catch (Throwable $e) {
        }
?>
      <?php if ($generalCount > 0): ?>
      <div class="admin-alert" style="background:#fff7ed;border-color:#fdba74">
        <strong><?= (int)$generalCount ?> bug(s) GENERAL(AUX)</strong>
        — même erreur sur plusieurs licences. Envisager une <strong>mise à jour de version</strong> de l’app.
        <a href="?tab=crm_feedback&amp;general=1">Voir les bugs généraux</a>
      </div>
      <?php endif; ?>
      <div class="admin-card">
        <div class="admin-card-head">
          <div>
            <h2>Bugs app (BD principale)</h2>
            <p>Licence + client · où / quand / pourquoi / comment · succursale · utilisateur · statut — via siteGetDb()</p>
          </div>
          <div>
            <a class="btn btn-ghost btn-sm" href="?tab=crm_feedback">Tous</a>
            <a class="btn btn-ghost btn-sm" href="?tab=crm_feedback&amp;general=1">Généraux</a>
            <a class="btn btn-ghost btn-sm" href="?tab=crm_feedback&amp;statut=nouveau">Nouveaux</a>
          </div>
        </div>
        <div class="admin-card-body flush">
          <table class="admin-table">
            <thead>
              <tr>
                <th>#</th><th>Client / Licence</th><th>Quand</th><th>Où</th><th>Qui / Succ.</th>
                <th>Pourquoi</th><th>Statut</th><th></th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($bugs as $bg): ?>
              <tr<?= !empty($bg['is_general']) ? ' style="background:#fff7ed"' : '' ?>>
                <td>
                  <?= (int)$bg['id'] ?>
                  <?php if (!empty($bg['is_general'])): ?><br><span class="pilot-chip" style="background:#c2410c;color:#fff">GENERAL ×<?= (int)($bg['general_licence_count'] ?? 0) ?></span><?php endif; ?>
                </td>
                <td>
                  <strong><?= siteEscape($bg['client_name'] ?? '—') ?></strong><br>
                  <code><?= siteEscape($bg['licence_key'] ?? (string)($bg['licence_id'] ?? '—')) ?></code>
                </td>
                <td style="white-space:nowrap;font-size:.8rem"><?= siteEscape((string)($bg['quand'] ?? $bg['created_at'] ?? '')) ?></td>
                <td style="max-width:140px;font-size:.85rem"><?= siteEscape(mb_substr((string)($bg['ou'] ?? $bg['module'] ?? ''), 0, 80)) ?></td>
                <td style="font-size:.85rem">
                  <?= siteEscape($bg['user_login'] ?? '—') ?><br>
                  <code><?= siteEscape($bg['cicursale'] ?? '—') ?></code>
                </td>
                <td style="max-width:260px;font-size:.85rem">
                  <?= siteEscape(mb_substr((string)($bg['pourquoi'] ?? $bg['message'] ?? ''), 0, 140)) ?>
                  <?php if (!empty($bg['comment_txt'])): ?><br><em><?= siteEscape(mb_substr((string)$bg['comment_txt'], 0, 80)) ?></em><?php endif; ?>
                </td>
                <td><?= adminCrmStatusBadge((string)($bg['statut'] ?? 'nouveau'), [
                    'nouveau'=>'Nouveau','vu'=>'Vu','en_cours'=>'En cours','corrige'=>'Corrigé','ignore'=>'Ignoré','version_requise'=>'Maj version'
                ]) ?></td>
                <td class="adm-actions">
                  <form method="post" style="display:inline"><?= siteCsrfField() ?>
                    <input type="hidden" name="action" value="update_app_bug_status" />
                    <input type="hidden" name="id" value="<?= (int)$bg['id'] ?>" />
                    <input type="hidden" name="statut" value="vu" />
                    <button type="submit" class="btn btn-ghost btn-sm">Vu</button>
                  </form>
                  <form method="post" style="display:inline"><?= siteCsrfField() ?>
                    <input type="hidden" name="action" value="update_app_bug_status" />
                    <input type="hidden" name="id" value="<?= (int)$bg['id'] ?>" />
                    <input type="hidden" name="statut" value="corrige" />
                    <button type="submit" class="btn btn-ghost btn-sm">Corrigé</button>
                  </form>
                  <?php if (empty($bg['ticket_id'])): ?>
                  <form method="post" style="display:inline"><?= siteCsrfField() ?>
                    <input type="hidden" name="action" value="app_bug_to_ticket" />
                    <input type="hidden" name="id" value="<?= (int)$bg['id'] ?>" />
                    <button type="submit" class="btn btn-primary btn-sm">→ Ticket</button>
                  </form>
                  <?php else: ?>
                  <a href="?tab=crm_ticket&amp;id=<?= (int)$bg['ticket_id'] ?>" class="btn btn-ghost btn-sm">Ticket #<?= (int)$bg['ticket_id'] ?></a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$bugs): ?><tr><td colspan="8">Aucun bug. L’app envoie vers <code>app_bug_report.php</code> (BD licences).</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
<?php
        return;
    }

    if ($tab === 'crm_reports') {
        if (!adminCan('crm_reports')) {
            echo '<div class="admin-alert err">Accès refusé.</div>';
            return;
        }
        $clients = crmListClients($db);
?>
      <link rel="stylesheet" href="css/pilot.css?v=1" />
      <div class="pilot">
        <div class="pilot-hero">
          <div>
            <h2>Pilotage clients — suivi consultance</h2>
            <p>Choisissez un client à suivre : dashboard, graphiques, anomalies et rapports par module.</p>
            <div class="meta">
              <span class="pilot-chip ok">BD tenant directe</span>
              <span class="pilot-chip">API get_app_config + analytical</span>
            </div>
          </div>
        </div>
        <div class="pilot-clients">
          <?php foreach ($clients as $c):
              $dbName = trim((string)($c['database_name_resolved'] ?? $c['database_name'] ?? ''));
          ?>
          <a class="pilot-client-card" href="?tab=crm_report&amp;client_id=<?= (int)$c['id'] ?>">
            <h3><?= siteEscape($c['name']) ?></h3>
            <p><?= siteEscape($c['company'] ?? $c['city'] ?? '—') ?></p>
            <div class="row">
              <span><?= $dbName !== '' ? '<code>' . siteEscape($dbName) . '</code>' : '<span style="color:#b45309">BD à configurer</span>' ?></span>
              <?= adminCrmStatusBadge((string)$c['pipeline_status'], $pipeline) ?>
            </div>
          </a>
          <?php endforeach; ?>
        </div>
        <?php if (!$clients): ?>
        <div class="pilot-empty">Aucun client CRM. <a href="?tab=crm_client_form">Créer un client</a> et renseigner sa BD tenant.</div>
        <?php endif; ?>
      </div>
<?php
        return;
    }

    if ($tab === 'crm_report') {
        if (!adminCan('crm_reports')) {
            echo '<div class="admin-alert err">Accès refusé.</div>';
            return;
        }
        require_once __DIR__ . '/../config/tenant_dashboard.php';
        $clientId = (int)($_GET['client_id'] ?? 0);
        $defaultFrom = date('Y-m-d', strtotime('-6 days'));
        $from = trim((string)($_GET['from'] ?? $defaultFrom));
        $to = trim((string)($_GET['to'] ?? date('Y-m-d')));
        $reportType = trim((string)($_GET['report_type'] ?? 'overview'));
        $cicursale = trim((string)($_GET['cicursale'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $from = $defaultFrom;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $to = date('Y-m-d');
        }
        // Défaut pilotage = 7 j : une ancienne URL mois (from=Y-m-01) ne doit pas rester sticky
        $spanDays = (int)floor((strtotime($to) - strtotime($from)) / 86400);
        if ($spanDays > 6) {
            $from = $defaultFrom;
            $to = date('Y-m-d');
        }
        $validTypes = array_column(tenantDashboardReportTypes(), 'id');
        if (!in_array($reportType, $validTypes, true)) {
            $reportType = 'overview';
        }
        $client = $clientId ? crmGetClient($db, $clientId) : null;
        if (!$client) {
            echo '<div class="admin-alert err">Client requis. <a href="?tab=crm_reports">Choisir un client</a></div>';
            return;
        }
        $shares = $db->prepare('SELECT * FROM t_crm_share_links WHERE client_id=? ORDER BY id DESC LIMIT 20');
        $shares->execute([$clientId]);
        $shares = $shares->fetchAll(PDO::FETCH_ASSOC);
        $app = require __DIR__ . '/../config/app.php';
        $base = rtrim((string)$app['base_url'], '/');
        $resolvedDb = crmClientResolvedDatabaseName($client);
        $reportTypes = tenantDashboardReportTypes();
?>
      <link rel="stylesheet" href="css/pilot.css?v=4" />
      <div class="pilot" id="pilotDash"
           data-client-id="<?= $clientId ?>"
           data-report-type="<?= siteEscape($reportType) ?>"
           data-cicursale="<?= siteEscape($cicursale) ?>"
           data-api="crm_report_api.php">

        <div class="pilot-hero">
          <div>
            <h2><?= siteEscape($client['name']) ?></h2>
            <p>Dashboard de pilotage · prévisualisation par type de rapport · export PDF &amp; lien client</p>
            <div class="meta">
              <?php if ($resolvedDb !== ''): ?>
              <span class="pilot-chip ok">BD <?= siteEscape($resolvedDb) ?></span>
              <?php else: ?>
              <span class="pilot-chip warn">BD non configurée — <a href="?tab=crm_client_form&amp;id=<?= $clientId ?>" style="color:#fff">Configurer</a></span>
              <?php endif; ?>
              <?php if (!empty($client['licence_key'])): ?>
              <span class="pilot-chip">Licence <?= siteEscape(substr((string)$client['licence_key'], 0, 4)) ?>…</span>
              <?php else: ?>
              <span class="pilot-chip">Sans licence API (PDO tenant)</span>
              <?php endif; ?>
            </div>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a href="?tab=crm_reports" class="btn btn-ghost btn-sm" style="background:rgba(255,255,255,.12);color:#fff;border:0">← Clients</a>
            <a href="?tab=crm_client&amp;id=<?= $clientId ?>" class="btn btn-ghost btn-sm" style="background:rgba(255,255,255,.12);color:#fff;border:0">Fiche</a>
          </div>
        </div>

        <div id="pilotMessage" class="admin-alert err" style="display:none"></div>
        <div class="pilot-status" id="pilotStatus"></div>

        <div class="pilot-controls">
          <button type="button" class="pilot-toggle" id="pilotToggleFilters" aria-expanded="false">
            Filtres période <span class="chev">▾</span>
          </button>
          <button type="button" class="pilot-toggle" id="pilotToggleTypes" aria-expanded="false">
            Type de rapport <span class="chev">▾</span>
          </button>
          <button type="button" class="btn btn-primary btn-sm" id="pilotRefresh">Actualiser</button>
          <form method="post" style="display:inline;margin:0">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="export_client_report_pdf" />
            <input type="hidden" name="client_id" value="<?= $clientId ?>" />
            <input type="hidden" name="from" data-sync-from value="<?= siteEscape($from) ?>" />
            <input type="hidden" name="to" data-sync-to value="<?= siteEscape($to) ?>" />
            <button type="submit" class="btn btn-ghost btn-sm">PDF</button>
          </form>
          <form method="post" style="display:inline-flex;gap:6px;align-items:end;margin:0">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="create_share_link" />
            <input type="hidden" name="client_id" value="<?= $clientId ?>" />
            <input type="hidden" name="period_start" data-sync-from value="<?= siteEscape($from) ?>" />
            <input type="hidden" name="period_end" data-sync-to value="<?= siteEscape($to) ?>" />
            <select name="days"><option value="7">7 j</option><option value="30" selected>30 j</option><option value="90">90 j</option></select>
            <button type="submit" class="btn btn-ghost btn-sm">Lien client</button>
          </form>
        </div>

        <div class="pilot-toolbar is-collapsed" id="pilotFiltersPanel" hidden>
          <div class="admin-field">
            <label>Du</label>
            <input type="date" id="pilotFrom" value="<?= siteEscape($from) ?>" />
          </div>
          <div class="admin-field">
            <label>Au</label>
            <input type="date" id="pilotTo" value="<?= siteEscape($to) ?>" />
          </div>
          <div class="admin-field">
            <label>Succursale (Cicursale)</label>
            <select id="pilotCicursale">
              <option value="">Toutes</option>
            </select>
          </div>
          <div class="pilot-presets">
            <button type="button" data-preset="today">Aujourd'hui</button>
            <button type="button" data-preset="7" class="is-on">7 j</button>
            <button type="button" data-preset="week">Semaine</button>
            <button type="button" data-preset="month">Mois</button>
          </div>
          <button type="button" class="btn btn-primary btn-sm" id="pilotApplyFilters">Appliquer</button>
        </div>

        <div class="pilot-types is-collapsed" id="pilotTypesPanel" hidden>
          <?php foreach ($reportTypes as $rt): ?>
          <button type="button" class="pilot-type <?= $reportType === $rt['id'] ? 'is-on' : '' ?>" data-type="<?= siteEscape($rt['id']) ?>">
            <strong><?= siteEscape($rt['label']) ?></strong>
            <span><?= siteEscape($rt['hint']) ?></span>
          </button>
          <?php endforeach; ?>
        </div>

        <div class="pilot-kpis" id="pilotKpis"></div>

        <div class="pilot-balance" id="pilotBalance"></div>
        <div class="pilot-livre" id="pilotLivre"></div>
        <div class="pilot-clotures" id="pilotClotures"></div>
        <div class="pilot-stocks" id="pilotStocks"></div>

        <div class="pilot-grid">
          <div class="pilot-panel">
            <h3>Évolution du CA</h3>
            <div style="height:240px"><canvas id="chartSales"></canvas></div>
          </div>
          <div class="pilot-panel">
            <h3>Dépenses (sorties caisse)</h3>
            <div style="height:240px"><canvas id="chartExpense"></canvas></div>
          </div>
        </div>

        <div class="pilot-split">
          <div class="pilot-panel">
            <h3>Top produits</h3>
            <div style="height:240px"><canvas id="chartProducts"></canvas></div>
          </div>
          <div class="pilot-panel">
            <h3>Mouvements caisse (type)</h3>
            <div style="height:240px"><canvas id="chartCaisse"></canvas></div>
          </div>
        </div>

        <div class="pilot-split">
          <div class="pilot-panel">
            <h3>Caisse — entrées par origine</h3>
            <div style="height:240px"><canvas id="chartCaisseOrigineIn"></canvas></div>
          </div>
          <div class="pilot-panel">
            <h3>Caisse — sorties par origine</h3>
            <div style="height:240px"><canvas id="chartCaisseOrigineOut"></canvas></div>
          </div>
        </div>

        <div class="pilot-split">
          <div class="pilot-panel">
            <h3>Anomalies &amp; fraudes détectées</h3>
            <p class="pilot-hint" style="margin:-6px 0 10px;font-size:.78rem;color:#5b6b7c">Caisse (écarts, sorties, doublons), stocks (vols), ventes &amp; dépenses</p>
            <div id="pilotAlerts"><div class="pilot-empty">Chargement…</div></div>
          </div>
          <div class="pilot-panel">
            <h3>Conseils d'évolution</h3>
            <div id="pilotAdvice"><div class="pilot-empty">Chargement…</div></div>
          </div>
        </div>

        <div class="pilot-sections" id="pilotSections"></div>

        <?php if ($shares): ?>
        <div class="pilot-panel" style="margin-top:14px">
          <h3>Liens partagés</h3>
          <table class="admin-table">
            <thead><tr><th>Lien</th><th>Période</th><th>Expire</th><th>Vues</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($shares as $sh): ?>
              <tr>
                <td><a href="<?= siteEscape($base . '/rapport?t=' . $sh['token']) ?>" target="_blank"><?= siteEscape(substr($sh['token'], 0, 12)) ?>…</a>
                  <?php if (!empty($sh['revoked_at'])): ?><span class="adm-badge off">Révoqué</span><?php elseif (!crmShareLinkIsValid($sh)): ?><span class="adm-badge off">Expiré</span><?php else: ?><span class="adm-badge ok">Actif</span><?php endif; ?>
                </td>
                <td><?= siteEscape($sh['period_start']) ?> → <?= siteEscape($sh['period_end']) ?></td>
                <td><?= siteEscape($sh['expires_at']) ?></td>
                <td><?= (int)$sh['views_count'] ?></td>
                <td>
                  <?php if (empty($sh['revoked_at'])): ?>
                  <form method="post" style="display:inline">
                    <?= siteCsrfField() ?>
                    <input type="hidden" name="action" value="revoke_share_link" />
                    <input type="hidden" name="id" value="<?= (int)$sh['id'] ?>" />
                    <input type="hidden" name="client_id" value="<?= $clientId ?>" />
                    <button type="submit" class="btn btn-ghost btn-sm">Révoquer</button>
                  </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
      <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
      <script src="js/pilot_dashboard.js?v=8"></script>
<?php
        return;
    }

    if ($tab === 'crm_contracts') {
        if (!adminCan('crm_contracts')) {
            echo '<div class="admin-alert err">Accès refusé.</div>';
            return;
        }
        $list = crmListContracts($db);
?>
      <div class="admin-card">
        <div class="admin-card-head"><div><h2>Contrats de consultance</h2></div></div>
        <div class="admin-card-body flush">
          <table class="admin-table">
            <thead><tr><th>Réf.</th><th>Client</th><th>Période</th><th>Montant</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($list as $ct): ?>
              <tr>
                <td><code><?= siteEscape($ct['ref']) ?></code></td>
                <td><?= siteEscape($ct['client_name'] ?? '') ?></td>
                <td><?= siteEscape($ct['date_debut']) ?> → <?= siteEscape($ct['date_fin']) ?></td>
                <td><?= siteEscape((string)$ct['montant']) ?></td>
                <td><?= adminCrmStatusBadge((string)$ct['statut'], ['brouillon'=>'Brouillon','actif'=>'Actif','expire'=>'Expiré','resilie'=>'Résilié']) ?></td>
                <td class="adm-actions">
                  <a href="?tab=crm_client&amp;id=<?= (int)$ct['client_id'] ?>" class="btn btn-ghost btn-sm">Fiche</a>
                  <form method="post" style="display:inline">
                    <?= siteCsrfField() ?>
                    <input type="hidden" name="action" value="export_contract_pdf" />
                    <input type="hidden" name="id" value="<?= (int)$ct['id'] ?>" />
                    <button type="submit" class="btn btn-primary btn-sm">PDF</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$list): ?><tr><td colspan="6">Aucun contrat. Créer depuis la fiche client.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
<?php
        return;
    }

    if ($tab === 'crm_sync') {
        if (!adminCan('crm_sync')) {
            echo '<div class="admin-alert err">Accès refusé.</div>';
            return;
        }
        $generalSync = !empty($_GET['general']);
        $events = crmListSyncEvents($db, null, 150);
        if ($generalSync) {
            $events = array_values(array_filter($events, static fn($e) => !empty($e['is_general'])));
        }
        $stale = crmStaleSyncCount($db, 7);
        $syncErr = 0;
        try {
            $syncErr = (int)$db->query("SELECT COUNT(*) FROM t_crm_sync_events WHERE statut='error' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
        } catch (Throwable $e) {
        }
?>
      <div class="admin-stats" style="margin-bottom:16px">
        <div class="admin-stat"><div><div class="stat-val"><?= (int)$stale ?></div><div class="stat-lbl">Clients sans ping app (7 j)</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= (int)$syncErr ?></div><div class="stat-lbl">Erreurs sync (7 j)</div></div></div>
      </div>
      <div class="admin-card">
        <div class="admin-card-head"><div><h2>Suivi des synchronisations</h2><p>Schéma licence + heartbeat app Flutter</p></div></div>
        <div class="admin-card-body flush">
          <table class="admin-table">
            <thead><tr><th>Date</th><th>Type</th><th>Statut</th><th>Qui / Module</th><th>Client / Licence</th><th>Message</th><th>Général</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($events as $ev): ?>
              <tr>
                <td style="white-space:nowrap;font-size:.8rem"><?= siteEscape($ev['created_at']) ?></td>
                <td><?= siteEscape($ev['type']) ?></td>
                <td><?= adminCrmStatusBadge((string)$ev['statut'], ['ok'=>'OK','error'=>'Erreur','pending'=>'Partiel']) ?></td>
                <td style="font-size:.85rem">
                  <?= siteEscape($ev['user_login'] ?? '—') ?><br>
                  <code><?= siteEscape($ev['module'] ?? '—') ?></code>
                </td>
                <td>
                  <?= siteEscape($ev['client_name'] ?? '—') ?>
                  <?php if (!empty($ev['licence_key'])): ?><br><code><?= siteEscape($ev['licence_key']) ?></code><?php endif; ?>
                  <?php if (!empty($ev['client_id'])): ?><br><a href="?tab=crm_client&amp;id=<?= (int)$ev['client_id'] ?>">Fiche</a><?php endif; ?>
                </td>
                <td style="max-width:280px"><?= siteEscape(mb_substr((string)($ev['message'] ?? ''), 0, 160)) ?></td>
                <td><?= !empty($ev['is_general']) ? ('Oui ×' . (int)($ev['general_licence_count'] ?? 0)) : '—' ?></td>
                <td>
                  <?php if (!empty($ev['ticket_id'])): ?>
                  <a href="?tab=crm_ticket&amp;id=<?= (int)$ev['ticket_id'] ?>" class="btn btn-ghost btn-sm">Ticket</a>
                  <?php else: ?>—<?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$events): ?><tr><td colspan="8">Aucun événement. Lancez un Sync schéma ou branchez <code>/api/app_sync_ping.php</code>.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
<?php
        return;
    }
}
