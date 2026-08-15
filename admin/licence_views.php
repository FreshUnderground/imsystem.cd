<?php
/** Vues admin — licences IM-SYSTEM (UI moderne) */

function adminRenderLicences(array $cms, int $editId = 0): void
{
    require_once __DIR__ . '/../config/licence.php';
    $licences = $cms['licences'] ?? [];
    $catalog = $cms['licence_modules_catalog'] ?? [];
    $edit = null;
    $editModules = [];
    $editPcs = [];
    foreach ($licences as $l) {
        if ((int)$l['id'] === $editId) {
            $edit = $l;
            break;
        }
    }
    if ($edit) {
        $db = siteGetDb();
        $editModules = siteLicenceModuleIds($db, $editId);
        $editPcs = siteLicencePcs($db, $editId);
    }

    $active = 0;
    $suspended = 0;
    $expired = 0;
    $provOk = 0;
    foreach ($licences as $l) {
        if ($l['status'] === 'active') {
            $active++;
        } elseif ($l['status'] === 'suspended') {
            $suspended++;
        } else {
            $expired++;
        }
        if (($l['provision_status'] ?? '') === 'ok') {
            $provOk++;
        }
    }
    $apiBase = siteLicenceApiBaseUrl();
    $genKey = siteLicenceGenerateKey();
    $keyVal = $edit['licence_key'] ?? $genKey;
    $erpPresets = siteLicenceErpApiUrlPresets();
    $erpSelected = siteLicenceNormalizeErpApiUrl($edit['erp_api_url'] ?? '') ?: siteLicenceDefaultErpApiUrl();

    require_once __DIR__ . '/../config/licence_import.php';
    $importSrc = siteLicenceImportSourceUrl();
    $exportTokConfigured = siteLicenceExportToken() !== '';
    ?>
      <section class="lic-hero">
        <div class="lic-hero-copy">
          <p class="lic-kicker">Catalogue multi-tenant</p>
          <h2 class="lic-title">Licences ERP</h2>
          <p class="lic-lead">Créez, provisionnez et synchronisez les bases clients. Vérification Flutter : <code><?= siteEscape($apiBase) ?>/verify_licence.php</code></p>
        </div>
        <div class="lic-hero-actions">
          <a class="btn btn-primary" href="#licence-form"><?= $edit ? 'Modifier la licence' : 'Nouvelle licence' ?></a>
          <a class="btn btn-ghost" href="#licence-list">Voir la liste</a>
        </div>
      </section>

      <div class="lic-kpis">
        <article class="lic-kpi lic-kpi--ok">
          <span class="lic-kpi-label">Actives</span>
          <strong class="lic-kpi-val"><?= (int)$active ?></strong>
        </article>
        <article class="lic-kpi lic-kpi--info">
          <span class="lic-kpi-label">BD OK</span>
          <strong class="lic-kpi-val"><?= (int)$provOk ?></strong>
        </article>
        <article class="lic-kpi lic-kpi--warn">
          <span class="lic-kpi-label">Suspendues</span>
          <strong class="lic-kpi-val"><?= (int)$suspended ?></strong>
        </article>
        <article class="lic-kpi">
          <span class="lic-kpi-label">Total</span>
          <strong class="lic-kpi-val"><?= count($licences) ?></strong>
        </article>
      </div>

      <div class="lic-tools" id="licence-tools">
        <div class="lic-tabs" role="tablist">
          <button type="button" class="lic-tab is-active" data-lic-tab="sync" role="tab" aria-selected="true">Sync schéma</button>
          <button type="button" class="lic-tab" data-lic-tab="import" role="tab" aria-selected="false">Import / Export</button>
        </div>

        <div class="lic-panel is-active" data-lic-panel="sync" id="schema-sync-section">
          <div class="lic-panel-head">
            <div>
              <h3>Synchronisation universelle</h3>
              <p>Lister → analyser → sauvegarder → appliquer (logique investee step1–3)</p>
            </div>
            <button type="button" class="btn btn-ghost btn-sm" id="btnToggleSyncPanel">Ouvrir le flux</button>
          </div>
          <div class="lic-panel-body" id="sync-panel" style="display:none" data-csrf="<?= siteEscape(siteCsrfToken()) ?>">
            <ol class="lic-steps">
              <li class="lic-step">
                <div class="lic-step-num">1</div>
                <div class="lic-step-body">
                  <h4>Lister les bases actives</h4>
                  <button type="button" class="btn btn-primary btn-sm" id="btnStep1">Lister</button>
                  <div id="step1-results" class="lic-step-out"></div>
                </div>
              </li>
              <li class="lic-step" id="step2-section" style="display:none">
                <div class="lic-step-num">2</div>
                <div class="lic-step-body">
                  <h4>Analyser les manques</h4>
                  <p>Compare tables, colonnes et vues au schéma de référence.</p>
                  <button type="button" class="btn btn-primary btn-sm" id="btnStep2">Analyser</button>
                  <div id="analysis-results" class="lic-step-out"></div>
                </div>
              </li>
              <li class="lic-step" id="step3-section" style="display:none">
                <div class="lic-step-num">3</div>
                <div class="lic-step-body">
                  <h4>Sauvegarder puis appliquer</h4>
                  <p>Backup SQL dans <code>backup/bd/</code>, puis <code>syncSchemaRunAll</code>.</p>
                  <div class="lic-inline-actions">
                    <button type="button" class="btn btn-ghost btn-sm" id="btnBackup">3a — Sauvegarder</button>
                    <button type="button" class="btn btn-primary btn-sm" id="btnStep3" disabled>3b — Appliquer</button>
                  </div>
                  <div id="backup-results" class="lic-step-out"></div>
                  <div id="apply-results" class="lic-step-out"></div>
                </div>
              </li>
            </ol>
            <div id="sync-loading" class="lic-loading" style="display:none">
              <div class="lic-spinner"></div>
              <p id="loading-text">Traitement en cours…</p>
            </div>
          </div>
        </div>

        <div class="lic-panel" data-lic-panel="import" id="licence-import-section">
          <div class="lic-panel-head">
            <div>
              <h3>Importer / exporter</h3>
              <p>Migrer les licences depuis un ancien serveur ou un export JSON</p>
            </div>
          </div>
          <div class="lic-panel-body">
            <div class="lic-callout">
              Sur l’ancien serveur : <code>LICENCE_EXPORT_TOKEN</code> + <code>/api/licence_export.php?token=…</code>.
              Ici : <code>LICENCE_IMPORT_SOURCE_URL</code> et le même token.
            </div>
            <div class="lic-import-grid">
              <form method="post" class="lic-tile">
                <?= siteCsrfField() ?>
                <input type="hidden" name="action" value="import_licences_url" />
                <h4>Depuis une URL</h4>
                <div class="admin-field">
                  <label>URL source API</label>
                  <input type="url" name="source_url" value="<?= siteEscape($importSrc) ?>" placeholder="https://ancien-domaine.com/api" />
                </div>
                <div class="admin-field">
                  <label>Token distant</label>
                  <input type="password" name="export_token" value="" placeholder="Token export" autocomplete="off" />
                </div>
                <label class="admin-check"><input type="checkbox" name="import_pcs" value="1" checked /> Inclure les PCs</label>
                <label class="admin-check"><input type="checkbox" name="overwrite" value="1" checked /> Écraser si clé existante</label>
                <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Importer depuis cette URL ?');">Importer</button>
              </form>

              <form method="post" class="lic-tile" enctype="multipart/form-data">
                <?= siteCsrfField() ?>
                <input type="hidden" name="action" value="import_licences_json" />
                <h4>Fichier / JSON</h4>
                <div class="admin-field">
                  <label>Fichier JSON</label>
                  <input type="file" name="import_file" accept="application/json,.json" />
                </div>
                <div class="admin-field">
                  <label>Ou coller le JSON</label>
                  <textarea name="import_json" rows="4" placeholder='{"licences":[…]}'></textarea>
                </div>
                <label class="admin-check"><input type="checkbox" name="import_pcs" value="1" checked /> Inclure les PCs</label>
                <label class="admin-check"><input type="checkbox" name="overwrite" value="1" checked /> Écraser si clé existante</label>
                <button type="submit" class="btn btn-primary btn-sm">Importer</button>
              </form>

              <form method="post" class="lic-tile">
                <?= siteCsrfField() ?>
                <input type="hidden" name="action" value="import_licences_remote_db" />
                <input type="hidden" name="import_pcs" value="1" />
                <input type="hidden" name="overwrite" value="1" />
                <h4>MySQL distant</h4>
                <p>Via <code>LICENCE_SOURCE_DB_*</code> dans <code>.env</code>.</p>
                <button type="submit" class="btn btn-ghost btn-sm" onclick="return confirm('Importer depuis MySQL distant ?');">Importer MySQL</button>
              </form>

              <form method="post" class="lic-tile">
                <?= siteCsrfField() ?>
                <input type="hidden" name="action" value="export_licences_download" />
                <h4>Exporter ce serveur</h4>
                <p>Télécharger un JSON<?= $exportTokConfigured ? '' : ' (activez aussi LICENCE_EXPORT_TOKEN pour l’API)' ?>.</p>
                <button type="submit" class="btn btn-primary btn-sm">Télécharger JSON</button>
                <?php if ($exportTokConfigured): ?>
                <p class="lic-mini">API : <code><?= siteEscape(siteLicenceApiBaseUrl()) ?>/licence_export.php</code></p>
                <?php endif; ?>
              </form>
            </div>
          </div>
        </div>
      </div>

      <div class="admin-card lic-list-card" id="licence-list">
        <div class="admin-card-head">
          <div>
            <h2>Licences clients</h2>
            <p><?= count($licences) ?> enregistrement(s) — actions rapides par ligne</p>
          </div>
          <?php if ($edit): ?>
            <a href="?tab=licences" class="btn btn-ghost btn-sm">+ Nouvelle</a>
          <?php else: ?>
            <a href="#licence-form" class="btn btn-primary btn-sm">Créer</a>
          <?php endif; ?>
        </div>
        <div class="admin-card-body flush">
          <?php if (!$licences): ?>
            <div class="lic-empty">
              <strong>Aucune licence</strong>
              <p>Créez la première clé pour démarrer un client ERP.</p>
              <a class="btn btn-primary btn-sm" href="#licence-form">Nouvelle licence</a>
            </div>
          <?php else: ?>
          <div class="admin-table-wrap">
            <table class="admin-table lic-table">
              <thead>
                <tr>
                  <th>Client</th>
                  <th>Clé</th>
                  <th>Serveur API</th>
                  <th>Base</th>
                  <th>Expiration</th>
                  <th>PC</th>
                  <th>Statuts</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($licences as $l):
                    $st = (string)$l['status'];
                    $stLabel = $st === 'active' ? 'Active' : ($st === 'suspended' ? 'Suspendue' : 'Expirée');
                    $stClass = $st === 'active' ? 'ok' : ($st === 'suspended' ? 'warn' : 'off');
                    $ps = (string)($l['provision_status'] ?? 'pending');
                    $psLabel = $ps === 'ok' ? 'BD OK' : ($ps === 'error' ? 'BD erreur' : 'BD attente');
                    $psClass = $ps === 'ok' ? 'ok' : ($ps === 'error' ? 'err' : 'off');
                    $daysLeft = max(0, (int)floor((strtotime((string)$l['date_expiration']) - time()) / 86400));
                    $erpRaw = siteLicenceNormalizeErpApiUrl($l['erp_api_url'] ?? '');
                    $erpHost = $erpRaw !== '' ? (parse_url($erpRaw, PHP_URL_HOST) ?: $erpRaw) : '—';
                ?>
                <tr class="<?= $edit && (int)$edit['id'] === (int)$l['id'] ? 'is-editing' : '' ?>">
                  <td>
                    <div class="lic-client">
                      <span class="lic-avatar"><?= siteEscape(mb_strtoupper(mb_substr((string)$l['client_name'], 0, 1))) ?></span>
                      <div>
                        <strong><?= siteEscape($l['client_name']) ?></strong>
                        <small><?= siteEscape($l['subdomain']) ?></small>
                      </div>
                    </div>
                  </td>
                  <td><code class="lic-key"><?= siteEscape($l['licence_key']) ?></code></td>
                  <td>
                    <span class="adm-badge info" title="<?= siteEscape($erpRaw) ?>"><?= siteEscape((string)$erpHost) ?></span>
                  </td>
                  <td><code><?= siteEscape($l['database_name']) ?></code></td>
                  <td>
                    <div class="lic-exp">
                      <strong><?= siteEscape($l['date_expiration']) ?></strong>
                      <small><?= $st === 'expired' ? 'Expirée' : ($daysLeft . ' j restants') ?></small>
                    </div>
                  </td>
                  <td>
                    <div class="lic-pc">
                      <span><?= (int)($l['pc_used'] ?? 0) ?>/<?= (int)$l['pc_limit'] ?></span>
                      <?php
                        $pcPct = max(0, min(100, (int)$l['pc_limit'] > 0 ? ((int)($l['pc_used'] ?? 0) / (int)$l['pc_limit']) * 100 : 0));
                      ?>
                      <span class="lic-pc-bar"><i style="width:<?= (int)$pcPct ?>%"></i></span>
                    </div>
                  </td>
                  <td>
                    <div class="lic-badges">
                      <span class="adm-badge <?= $stClass ?>"><?= siteEscape($stLabel) ?></span>
                      <span class="adm-badge <?= $psClass ?>" title="<?= siteEscape((string)($l['provision_log'] ?? '')) ?>"><?= siteEscape($psLabel) ?></span>
                    </div>
                  </td>
                  <td>
                    <details class="lic-menu">
                      <summary class="btn btn-ghost btn-sm">Actions</summary>
                      <div class="lic-menu-panel">
                        <a href="?tab=licences&amp;edit_id=<?= (int)$l['id'] ?>#licence-form">Modifier</a>
                        <form method="post" onsubmit="return confirm('Sync schéma pour cette licence ?')"><?= siteCsrfField() ?>
                          <input type="hidden" name="action" value="provision_licence"/>
                          <input type="hidden" name="id" value="<?= (int)$l['id'] ?>"/>
                          <button type="submit">Sync schéma</button>
                        </form>
                        <form method="post"><?= siteCsrfField() ?>
                          <input type="hidden" name="action" value="toggle_licence"/>
                          <input type="hidden" name="id" value="<?= (int)$l['id'] ?>"/>
                          <button type="submit"><?= $st === 'active' ? 'Suspendre' : 'Activer' ?></button>
                        </form>
                        <form method="post" onsubmit="return confirm('Prolonger de 12 mois ?')"><?= siteCsrfField() ?>
                          <input type="hidden" name="action" value="renew_licence"/>
                          <input type="hidden" name="id" value="<?= (int)$l['id'] ?>"/>
                          <input type="hidden" name="months" value="12"/>
                          <button type="submit">+12 mois</button>
                        </form>
                        <form method="post" onsubmit="return confirm('Supprimer la licence (pas la BD MySQL) ?')"><?= siteCsrfField() ?>
                          <input type="hidden" name="action" value="delete_licence"/>
                          <input type="hidden" name="id" value="<?= (int)$l['id'] ?>"/>
                          <button type="submit" class="is-danger">Supprimer</button>
                        </form>
                      </div>
                    </details>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="admin-card lic-form-card" id="licence-form">
        <div class="admin-card-head">
          <div>
            <h2><?= $edit ? 'Modifier — ' . siteEscape($edit['client_name']) : 'Nouvelle licence' ?></h2>
            <p><?= $edit ? 'Métadonnées + modules. Utilisez Sync schéma pour (re)créer les tables.' : 'La base MySQL et le schéma ERP peuvent être créés à l’enregistrement.' ?></p>
          </div>
        </div>
        <div class="admin-card-body">
          <form method="post" class="lic-form">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="save_licence"/>
            <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>"/>

            <div class="lic-form-section">
              <h3>Identité</h3>
              <div class="admin-form-grid">
                <div class="admin-field">
                  <label>Clé de licence *</label>
                  <input name="licence_key" value="<?= siteEscape($keyVal) ?>" required pattern="[A-Za-z0-9]{4}-[A-Za-z0-9]{4}-[A-Za-z0-9]{4}" />
                  <p class="admin-field-hint">Format XXXX-XXXX-XXXX</p>
                </div>
                <div class="admin-field">
                  <label>Client / entreprise *</label>
                  <input name="client_name" value="<?= siteEscape($edit['client_name'] ?? '') ?>" required maxlength="200"/>
                </div>
                <div class="admin-field">
                  <label>Sous-domaine</label>
                  <input name="subdomain" value="<?= siteEscape($edit['subdomain'] ?? '') ?>" placeholder="ecole-butembo" maxlength="100"/>
                </div>
                <div class="admin-field">
                  <label>Base de données *</label>
                  <input name="database_name" value="<?= siteEscape($edit['database_name'] ?? '') ?>" required placeholder="ecole_butembo → ims_…" maxlength="64"/>
                  <p class="admin-field-hint">Préfixe <code>ims_</code> ajouté si absent</p>
                </div>
                <div class="admin-field" style="grid-column: 1 / -1">
                  <label>Serveur API (ERP) *</label>
                  <div class="lic-api-presets">
                    <?php foreach ($erpPresets as $url => $label): ?>
                      <label class="admin-check lic-api-option">
                        <input type="radio" name="erp_api_url" value="<?= siteEscape($url) ?>"
                          <?= $erpSelected === $url ? 'checked' : '' ?> required />
                        <span>
                          <strong><?= siteEscape($label) ?></strong>
                          <small class="admin-field-hint" style="display:block"><?= siteEscape($url) ?></small>
                        </span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                  <p class="admin-field-hint">Tous les appareils Flutter de cette licence utiliseront ce serveur.</p>
                </div>
              </div>
            </div>

            <div class="lic-form-section">
              <h3>Validité &amp; accès</h3>
              <div class="admin-form-grid">
                <div class="admin-field">
                  <label>Activation</label>
                  <input type="date" name="date_activation" value="<?= siteEscape($edit['date_activation'] ?? date('Y-m-d')) ?>"/>
                </div>
                <div class="admin-field">
                  <label>Expiration</label>
                  <input type="date" name="date_expiration" value="<?= siteEscape($edit['date_expiration'] ?? date('Y-m-d', strtotime('+1 year'))) ?>"/>
                </div>
                <div class="admin-field">
                  <label>Limite PC</label>
                  <input type="number" name="pc_limit" min="1" max="500" value="<?= (int)($edit['pc_limit'] ?? 1) ?>"/>
                </div>
                <div class="admin-field">
                  <label>Statut</label>
                  <select name="status">
                    <?php foreach (['active' => 'Active', 'suspended' => 'Suspendue', 'expired' => 'Expirée'] as $k => $lbl): ?>
                      <option value="<?= $k ?>" <?= (($edit['status'] ?? 'active') === $k) ? 'selected' : '' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
              <div class="admin-field">
                <label>Notes internes</label>
                <textarea name="notes" rows="2"><?= siteEscape($edit['notes'] ?? '') ?></textarea>
              </div>
              <?php if (!$edit): ?>
              <label class="lic-switch">
                <input type="checkbox" name="provision_db" value="1" checked />
                <span>Créer la base MySQL et les tables ERP maintenant</span>
              </label>
              <?php elseif (!empty($edit['provision_log'])): ?>
              <details class="lic-log">
                <summary>Journal de provisionnement</summary>
                <pre><?= siteEscape((string)$edit['provision_log']) ?></pre>
              </details>
              <?php endif; ?>
            </div>

            <div class="lic-form-section">
              <h3>Modules inclus</h3>
              <div class="lic-modules">
                <?php foreach ($catalog as $m):
                    $checked = in_array((int)$m['id'], $editModules, true)
                        || (!$edit && in_array($m['code'], ['caisse', 'stocks', 'facturation', 'comptabilite'], true));
                ?>
                  <label class="lic-mod <?= $checked ? 'is-on' : '' ?>">
                    <input type="checkbox" name="modules[]" value="<?= (int)$m['id'] ?>" <?= $checked ? 'checked' : '' ?>/>
                    <span class="lic-mod-name"><?= siteEscape($m['name']) ?></span>
                    <span class="lic-mod-code"><?= siteEscape($m['code']) ?></span>
                  </label>
                <?php endforeach; ?>
                <?php if (!$catalog): ?>
                  <p class="admin-field-hint">Le catalogue modules se crée au premier chargement.</p>
                <?php endif; ?>
              </div>
            </div>

            <div class="admin-form-actions">
              <button type="submit" class="btn btn-primary"><?= $edit ? 'Enregistrer' : 'Créer la licence' ?></button>
              <?php if ($edit): ?>
                <a class="btn btn-ghost" href="?tab=licences">Annuler</a>
              <?php endif; ?>
            </div>
          </form>
          <?php if ($edit): ?>
          <form method="post" class="lic-secondary-action" onsubmit="return confirm('Créer/mettre à jour la base et le schéma ERP ?')">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="provision_licence"/>
            <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"/>
            <button type="submit" class="btn btn-ghost">Sync schéma / (re)créer tables</button>
          </form>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($edit): ?>
      <div class="admin-card">
        <div class="admin-card-head">
          <div>
            <h2>PCs enregistrés</h2>
            <p>Machines liées — limite <?= (int)$edit['pc_limit'] ?></p>
          </div>
        </div>
        <div class="admin-card-body flush">
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead><tr><th>Nom</th><th>Identifiant</th><th>Activé le</th><th></th></tr></thead>
              <tbody>
              <?php if (!$editPcs): ?>
                <tr><td colspan="4">Aucun PC enregistré.</td></tr>
              <?php else: ?>
                <?php foreach ($editPcs as $pc): ?>
                <tr>
                  <td><?= siteEscape($pc['pc_name'] ?? '') ?></td>
                  <td><code><?= siteEscape($pc['pc_identifier']) ?></code></td>
                  <td><?= siteEscape($pc['activated_at'] ?? '') ?></td>
                  <td>
                    <form method="post" onsubmit="return confirm('Révoquer ce PC ?')">
                      <?= siteCsrfField() ?>
                      <input type="hidden" name="action" value="delete_licence_pc"/>
                      <input type="hidden" name="pc_id" value="<?= (int)$pc['id'] ?>"/>
                      <input type="hidden" name="licence_id" value="<?= $editId ?>"/>
                      <button type="submit" class="btn btn-danger btn-sm">Révoquer</button>
                    </form>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <?php endif; ?>
      <script>
      (function(){
        document.querySelectorAll('[data-lic-tab]').forEach(function(btn){
          btn.addEventListener('click', function(){
            var id = btn.getAttribute('data-lic-tab');
            document.querySelectorAll('[data-lic-tab]').forEach(function(b){
              b.classList.toggle('is-active', b===btn);
              b.setAttribute('aria-selected', b===btn ? 'true' : 'false');
            });
            document.querySelectorAll('[data-lic-panel]').forEach(function(p){
              p.classList.toggle('is-active', p.getAttribute('data-lic-panel')===id);
            });
          });
        });
        document.querySelectorAll('.lic-mod input').forEach(function(inp){
          inp.addEventListener('change', function(){
            inp.closest('.lic-mod').classList.toggle('is-on', inp.checked);
          });
        });
        document.addEventListener('click', function(e){
          document.querySelectorAll('.lic-menu[open]').forEach(function(d){
            if (!d.contains(e.target)) d.removeAttribute('open');
          });
        });
      })();
      </script>
    <?php
}
