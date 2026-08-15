(function () {
  var panel = document.getElementById('sync-panel');
  if (!panel) return;

  var csrf =
    panel.getAttribute('data-csrf') ||
    (document.querySelector('meta[name="csrf-token"]') || {}).content ||
    '';
  var apiUrl = 'schema_sync_api.php';
  var syncDatabases = [];
  var backupDone = false;

  function el(id) {
    return document.getElementById(id);
  }

  function showLoading(text) {
    var box = el('sync-loading');
    if (box) box.style.display = 'block';
    var t = el('loading-text');
    if (t) t.textContent = text || 'Traitement en cours…';
  }

  function hideLoading() {
    var box = el('sync-loading');
    if (box) box.style.display = 'none';
  }

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  async function parseJsonResponse(response) {
    var raw = await response.text();
    var data = null;
    if (raw && raw.trim()) {
      try {
        data = JSON.parse(raw);
      } catch (e) {
        throw new Error('Réponse invalide (HTTP ' + response.status + '). ' + raw.substring(0, 280));
      }
    }
    return { raw: raw, data: data };
  }

  async function postStep(step) {
    var response = await fetch(apiUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrf,
      },
      body: JSON.stringify({ step: step, csrf_token: csrf }),
    });
    var parsed = await parseJsonResponse(response);
    if (!parsed.data) {
      throw new Error('Réponse vide du serveur');
    }
    if (!response.ok && parsed.data.success !== true) {
      throw new Error(parsed.data.message || 'Erreur HTTP ' + response.status);
    }
    return parsed.data;
  }

  function displayStep1(data) {
    var box = el('step1-results');
    if (!box) return;
    var rows = (data.databases || [])
      .map(function (d) {
        return (
          '<tr><td><code>' +
          esc(d.licence_key) +
          '</code></td><td>' +
          esc(d.client_name) +
          '</td><td><code>' +
          esc(d.database_name) +
          '</code></td><td>' +
          esc(d.subdomain || '') +
          '</td></tr>'
        );
      })
      .join('');
    box.innerHTML =
      '<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Clé</th><th>Client</th><th>Base</th><th>Sous-domaine</th></tr></thead><tbody>' +
      (rows || '<tr><td colspan="4">Aucune BD</td></tr>') +
      '</tbody></table></div><p class="admin-field-hint">' +
      esc(data.total_databases) +
      ' base(s) active(s)</p>';
  }

  function displayAnalyze(data) {
    var box = el('analysis-results');
    if (!box) return;
    var rows = (data.databases || [])
      .map(function (d) {
        var missT = (d.missing_tables || []).length;
        var missC = 0;
        Object.keys(d.missing_columns || {}).forEach(function (t) {
          missC += (d.missing_columns[t] || []).length;
        });
        var missV = (d.missing_views || []).length;
        var st =
          d.status === 'error'
            ? '<span class="adm-badge off">Erreur</span> ' + esc(d.error || '')
            : missT + missC + missV === 0
              ? '<span class="adm-badge ok">À jour</span>'
              : '<span class="adm-badge off">Manques</span>';
        return (
          '<tr><td>' +
          esc(d.client) +
          '</td><td><code>' +
          esc(d.database) +
          '</code></td><td>' +
          (d.tables_count || 0) +
          '</td><td>' +
          missT +
          '</td><td>' +
          missC +
          '</td><td>' +
          missV +
          '</td><td>' +
          st +
          '</td></tr>'
        );
      })
      .join('');
    box.innerHTML =
      '<p class="admin-field-hint">Référence : ' +
      esc(data.reference_table_count) +
      ' tables / ' +
      esc(data.reference_view_count) +
      ' vues — manques totaux : tables=' +
      esc(data.total_missing_tables) +
      ', colonnes=' +
      esc(data.total_missing_columns) +
      ', vues=' +
      esc(data.total_missing_views) +
      '</p><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Client</th><th>Base</th><th>Tables</th><th>Tables manq.</th><th>Cols manq.</th><th>Vues manq.</th><th>État</th></tr></thead><tbody>' +
      rows +
      '</tbody></table></div>';
  }

  function displayBackup(data) {
    var box = el('backup-results');
    if (!box) return;
    var rows = (data.backup_results || [])
      .map(function (r) {
        return (
          '<tr><td>' +
          esc(r.client) +
          '</td><td><code>' +
          esc(r.database) +
          '</code></td><td>' +
          (r.status === 'success'
            ? '<span class="adm-badge ok">OK</span> ' + esc(r.filename) + ' (' + esc(r.size) + ')'
            : '<span class="adm-badge off">Échec</span> ' + esc(r.error || '')) +
          '</td></tr>'
        );
      })
      .join('');
    box.innerHTML =
      '<p class="admin-field-hint">Dossier : <code>' +
      esc(data.backup_directory || '') +
      '</code> — ' +
      esc(data.message || '') +
      '</p><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Client</th><th>Base</th><th>Résultat</th></tr></thead><tbody>' +
      rows +
      '</tbody></table></div>';
  }

  function displayApply(data) {
    var box = el('apply-results');
    if (!box) return;
    var rows = (data.sync_results || [])
      .map(function (r) {
        var sum = r.actions_summary || {};
        return (
          '<tr><td>' +
          esc(r.client) +
          '</td><td><code>' +
          esc(r.database) +
          '</code></td><td>' +
          (r.status === 'success'
            ? '<span class="adm-badge ok">OK</span> créées=' +
              (sum.tables_created || 0) +
              ' cols=' +
              (sum.columns_added || 0) +
              ' vérif=' +
              (sum.tables_verified || 0) +
              ' views=' +
              (sum.views_synced || 0)
            : '<span class="adm-badge off">Échec</span> ' + esc(r.error || '')) +
          '</td></tr>'
        );
      })
      .join('');
    box.innerHTML =
      '<p class="admin-field-hint">' +
      esc(data.message || '') +
      ' (' +
      esc(data.execution_time || '') +
      ')</p><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Client</th><th>Base</th><th>Résultat</th></tr></thead><tbody>' +
      rows +
      '</tbody></table></div>';
  }

  var toggle = el('btnToggleSyncPanel');
  if (toggle) {
    toggle.addEventListener('click', function () {
      panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
    });
  }

  var btn1 = el('btnStep1');
  if (btn1) {
    btn1.addEventListener('click', async function () {
      showLoading('Liste des bases…');
      try {
        var data = await postStep('list');
        if (!data.success) throw new Error(data.message || 'Échec liste');
        syncDatabases = data.databases || [];
        displayStep1(data);
        el('step2-section').style.display = 'block';
        backupDone = false;
        el('btnStep3').disabled = true;
      } catch (e) {
        alert(e.message || String(e));
      } finally {
        hideLoading();
      }
    });
  }

  var btn2 = el('btnStep2');
  if (btn2) {
    btn2.addEventListener('click', async function () {
      showLoading('Analyse des manques (peut prendre 1–2 min)…');
      try {
        var data = await postStep('analyze');
        if (!data.success) throw new Error(data.message || 'Échec analyse');
        displayAnalyze(data);
        el('step3-section').style.display = 'block';
      } catch (e) {
        alert(e.message || String(e));
      } finally {
        hideLoading();
      }
    });
  }

  var btnB = el('btnBackup');
  if (btnB) {
    btnB.addEventListener('click', async function () {
      if (!confirm('Sauvegarder toutes les bases des licences actives ?')) return;
      showLoading('Sauvegarde SQL en cours…');
      try {
        var data = await postStep('backup');
        displayBackup(data);
        backupDone = !!(data.summary && data.summary.success > 0);
        el('btnStep3').disabled = !backupDone;
        if (!backupDone) alert(data.message || 'Aucune sauvegarde réussie');
      } catch (e) {
        alert(e.message || String(e));
      } finally {
        hideLoading();
      }
    });
  }

  var btn3 = el('btnStep3');
  if (btn3) {
    btn3.addEventListener('click', async function () {
      if (!backupDone) {
        alert('Faites d’abord la sauvegarde (étape 3a).');
        return;
      }
      if (!confirm('Appliquer syncSchemaRunAll sur TOUTES les BD actives ?')) return;
      showLoading('Application du schéma (step3)…');
      try {
        var data = await postStep('apply');
        displayApply(data);
        alert(data.message || 'Terminé');
      } catch (e) {
        alert(e.message || String(e));
      } finally {
        hideLoading();
      }
    });
  }
})();
