/**
 * Dashboard de pilotage consultance — charge crm_report_api.php + Chart.js
 */
(function () {
  var root = document.getElementById('pilotDash');
  if (!root) return;

  var clientId = root.getAttribute('data-client-id');
  var apiUrl = root.getAttribute('data-api');
  var currency = 'USD';
  var charts = { sales: null, expense: null, products: null, caisse: null, origineIn: null, origineOut: null };

  function $(sel, el) { return (el || root).querySelector(sel); }
  function $all(sel, el) { return Array.prototype.slice.call((el || root).querySelectorAll(sel)); }

  function fmtMoney(n) {
    var v = Number(n) || 0;
    try {
      return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(v) + ' ' + currency;
    } catch (e) {
      return v.toFixed(0) + ' ' + currency;
    }
  }
  function fmtInt(n) {
    return new Intl.NumberFormat('fr-FR').format(Number(n) || 0);
  }
  function fmtDelta(d) {
    if (d === null || d === undefined || d === '') return '';
    var n = Number(d);
    var cls = n >= 0 ? 'up' : 'down';
    var sign = n >= 0 ? '+' : '';
    return '<div class="delta ' + cls + '">' + sign + n.toFixed(1) + '% vs préc.</div>';
  }

  function destroyCharts() {
    Object.keys(charts).forEach(function (k) {
      if (charts[k]) { charts[k].destroy(); charts[k] = null; }
    });
  }

  function renderKpis(kpis) {
    var box = $('#pilotKpis');
    if (!box) return;
    box.innerHTML = (kpis || []).map(function (k) {
      var val = k.format === 'money' ? fmtMoney(k.value) : fmtInt(k.value);
      var tone = '';
      if ((k.id === 'alerts' || k.id === 'critical' || k.id === 'clotures_ecarts' || k.id === 'stock_ecarts') && k.value > 0) tone = 'danger';
      if (k.id === 'sorties' && k.value > 0) tone = 'warn';
      if (k.id === 'entrees') tone = '';
      if (k.id === 'ruptures' && k.value > 0) tone = 'warn';
      if ((k.id === 'profit' || k.id === 'solde_caisse') && k.value < 0) tone = 'danger';
      return '<div class="pilot-kpi ' + tone + '"><div class="lbl">' + escapeHtml(k.label) + '</div><div class="val">' + escapeHtml(val) + '</div>' + fmtDelta(k.delta) + '</div>';
    }).join('');
  }

  function escapeHtml(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function renderLists(alerts, advice) {
    var aBox = $('#pilotAlerts');
    var dBox = $('#pilotAdvice');
    if (aBox) {
      if (!alerts || !alerts.length) {
        aBox.innerHTML = '<div class="pilot-empty">Aucune anomalie majeure sur la période.</div>';
      } else {
        aBox.innerHTML = '<ul class="pilot-list">' + alerts.map(function (a) {
          if (typeof a === 'string') {
            return '<li class="alert">' + escapeHtml(a) + '</li>';
          }
          var sev = (a.severity || 'medium').toLowerCase();
          var dom = a.domain || '';
          var title = a.title || 'Anomalie';
          var msg = a.message || '';
          return '<li class="alert sev-' + escapeHtml(sev) + '">' +
            '<div class="anom-meta"><span class="sev">' + escapeHtml(sev) + '</span>' +
            (dom ? '<span class="dom">' + escapeHtml(dom) + '</span>' : '') + '</div>' +
            '<strong>' + escapeHtml(title) + '</strong>' +
            (msg ? '<div class="anom-msg">' + escapeHtml(msg) + '</div>' : '') +
            (a.advice ? '<div class="anom-advice">' + escapeHtml(a.advice) + '</div>' : '') +
            '</li>';
        }).join('') + '</ul>';
      }
    }
    if (dBox) {
      if (!advice || !advice.length) {
        dBox.innerHTML = '<div class="pilot-empty">Pas encore de conseil — générer une période avec activité.</div>';
      } else {
        dBox.innerHTML = '<ul class="pilot-list">' + advice.map(function (a) {
          var msg = typeof a === 'string' ? a : (a.message || a.title || '');
          var prio = typeof a === 'object' ? (a.priority || 'info') : 'info';
          return '<li class="advice"><div class="prio">' + escapeHtml(prio) + '</div>' + escapeHtml(msg) + '</li>';
        }).join('') + '</ul>';
      }
    }
  }

  function renderSections(sections) {
    var box = $('#pilotSections');
    if (!box) return;
    if (!sections || !sections.length) {
      box.innerHTML = '';
      return;
    }
    box.innerHTML = sections.map(function (sec) {
      var kpis = (sec.kpis || []).map(function (k) {
        return '<span><strong>' + escapeHtml(String(k.value)) + '</strong>' + escapeHtml(k.label) + '</span>';
      }).join('');
      var alerts = (sec.alerts || []).map(function (a) {
        return '<li class="alert">' + escapeHtml(a) + '</li>';
      }).join('');
      var table = '';
      var rows = sec.rows || [];
      if (rows.length) {
        var cols = Object.keys(rows[0]);
        table = '<div class="pilot-table-wrap"><table class="pilot-table"><thead><tr>' +
          cols.map(function (c) { return '<th>' + escapeHtml(c) + '</th>'; }).join('') +
          '</tr></thead><tbody>' +
          rows.slice(0, 40).map(function (row) {
            return '<tr>' + cols.map(function (c) {
              return '<td>' + escapeHtml(String(row[c] == null ? '' : row[c])) + '</td>';
            }).join('') + '</tr>';
          }).join('') +
          '</tbody></table></div>';
      }
      return '<div class="pilot-sec" data-code="' + escapeHtml(sec.code || '') + '"><h4>' + escapeHtml(sec.title || sec.code) + '</h4>' +
        (kpis ? '<div class="mini-kpis">' + kpis + '</div>' : '') +
        (alerts ? '<ul class="pilot-list">' + alerts + '</ul>' : '') +
        table +
        '</div>';
    }).join('');
  }

  function chartDefaults() {
    Chart.defaults.font.family = '"Plus Jakarta Sans", system-ui, sans-serif';
    Chart.defaults.color = '#5b6b7c';
  }

  function renderCharts(data) {
    destroyCharts();
    if (typeof Chart === 'undefined') return;
    chartDefaults();
    var ch = data.charts || {};
    var sales = ch.sales_trend || [];
    var expenses = ch.expense_trend || [];
    var products = ch.top_products || [];
    var caisse = ch.caisse_types || [];

    var salesCtx = $('#chartSales');
    if (salesCtx) {
      charts.sales = new Chart(salesCtx, {
        type: 'line',
        data: {
          labels: sales.map(function (r) { return r.date; }),
          datasets: [{
            label: 'CA',
            data: sales.map(function (r) { return r.revenue; }),
            borderColor: '#0e7c66',
            backgroundColor: 'rgba(14,124,102,.12)',
            fill: true,
            tension: .35,
            pointRadius: 2,
            borderWidth: 2
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: { y: { beginAtZero: true, grid: { color: '#eef2f6' } }, x: { grid: { display: false } } }
        }
      });
    }

    var expCtx = $('#chartExpense');
    if (expCtx) {
      charts.expense = new Chart(expCtx, {
        type: 'bar',
        data: {
          labels: expenses.map(function (r) { return r.date; }),
          datasets: [{
            label: 'Dépenses',
            data: expenses.map(function (r) { return r.amount; }),
            backgroundColor: 'rgba(180,83,9,.75)',
            borderRadius: 6
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: { y: { beginAtZero: true, grid: { color: '#eef2f6' } }, x: { grid: { display: false } } }
        }
      });
    }

    var prodCtx = $('#chartProducts');
    if (prodCtx) {
      charts.products = new Chart(prodCtx, {
        type: 'doughnut',
        data: {
          labels: products.map(function (r) { return r.name; }),
          datasets: [{
            data: products.map(function (r) { return r.revenue; }),
            backgroundColor: ['#0e7c66', '#1d4ed8', '#0ea5e9', '#f59e0b', '#ef4444', '#8b5cf6', '#14b8a6', '#64748b'],
            borderWidth: 0
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }
        }
      });
    }

    var caisseCtx = $('#chartCaisse');
    if (caisseCtx) {
      charts.caisse = new Chart(caisseCtx, {
        type: 'bar',
        data: {
          labels: caisse.map(function (r) { return r.type; }),
          datasets: [{
            label: 'Montant',
            data: caisse.map(function (r) { return r.total; }),
            backgroundColor: caisse.map(function (r) {
              return String(r.type).indexOf('SORTIE') >= 0 ? 'rgba(185,28,28,.75)' : 'rgba(14,124,102,.75)';
            }),
            borderRadius: 6
          }]
        },
        options: {
          indexAxis: 'y',
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: { x: { beginAtZero: true, grid: { color: '#eef2f6' } }, y: { grid: { display: false } } }
        }
      });
    }

    var origine = ch.caisse_origine || {};
    var origIn = origine.entrees || [];
    var origOut = origine.sorties || [];
    var origInCtx = $('#chartCaisseOrigineIn');
    if (origInCtx) {
      charts.origineIn = new Chart(origInCtx, {
        type: 'doughnut',
        data: {
          labels: origIn.length ? origIn.map(function (r) { return r.origine; }) : ['Aucune donnée'],
          datasets: [{
            data: origIn.length ? origIn.map(function (r) { return r.montant; }) : [1],
            backgroundColor: ['#0e7c66', '#1d4ed8', '#0ea5e9', '#14b8a6', '#64748b', '#8b5cf6', '#22c55e', '#f59e0b'],
            borderWidth: 0
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }
        }
      });
    }
    var origOutCtx = $('#chartCaisseOrigineOut');
    if (origOutCtx) {
      charts.origineOut = new Chart(origOutCtx, {
        type: 'doughnut',
        data: {
          labels: origOut.length ? origOut.map(function (r) { return r.origine; }) : ['Aucune donnée'],
          datasets: [{
            data: origOut.length ? origOut.map(function (r) { return r.montant; }) : [1],
            backgroundColor: ['#b91c1c', '#ea580c', '#f59e0b', '#be123c', '#7c2d12', '#9f1239', '#c2410c', '#64748b'],
            borderWidth: 0
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }
        }
      });
    }
  }

  function updateStatus(data) {
    var el = $('#pilotStatus');
    if (!el) return;
    var caisseOk = !!(data.config && data.config.caisse_ok);
    var apiOk = !!(data.config && data.config.api_ok);
    var src = caisseOk
      ? 'API caisse (rapport / clôtures)'
      : (apiOk ? 'API ERP analytical' : (data.source === 'local' ? 'Lecture BD tenant' : 'Aucune source'));
    var cfg = data.config && data.config.config_ok ? 'config OK' : 'config locale';
    el.innerHTML =
      '<span class="pilot-chip ' + (data.ok ? 'ok' : 'warn') + '">' + (data.ok ? 'Connecté' : 'Attention') + '</span>' +
      '<span class="pilot-chip ' + (caisseOk || apiOk ? 'ok' : 'warn') + '">' + escapeHtml(src) + '</span>' +
      '<span class="pilot-chip ' + (caisseOk ? 'ok' : 'warn') + '">' + (caisseOk ? 'caisse OK' : 'caisse KO') + '</span>' +
      '<span class="pilot-chip">' + escapeHtml(cfg) + '</span>' +
      (data.client && data.client.database_name ? '<span class="pilot-chip">BD ' + escapeHtml(data.client.database_name) + '</span>' : '') +
      (data.client && data.client.has_licence ? '<span class="pilot-chip ok">Licence OK</span>' : '<span class="pilot-chip warn">Sans licence</span>');
  }

  function setLoading(on) {
    root.classList.toggle('pilot-loading', !!on);
    var msg = $('#pilotMessage');
    if (on && msg) {
      msg.style.display = 'block';
      msg.className = 'admin-alert';
      msg.textContent = 'Chargement des données ERP…';
    }
  }

  function fmtMoney2(n) {
    var v = Number(n) || 0;
    try {
      return new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(v) + ' ' + currency;
    } catch (e) {
      return v.toFixed(2) + ' ' + currency;
    }
  }

  function renderStocks(caisse) {
    var box = $('#pilotStocks');
    if (!box) return;
    var fiches = (caisse && caisse.fiches) || [];
    if (!fiches.length) {
      box.innerHTML = '';
      return;
    }
    box.innerHTML = '<div class="pilot-panel"><h3>Fiches stock <span class="pilot-chip">' + escapeHtml(String(fiches.length)) + '</span></h3>' +
      '<table class="stock-table"><thead><tr><th>Désignation</th><th>Site</th><th>Stock</th></tr></thead><tbody>' +
      fiches.slice(0, 40).map(function (f) {
        var st = Number(f.stock) || 0;
        var rowCls = st <= 0 ? 'out' : (st <= 5 ? 'low' : '');
        return '<tr class="' + rowCls + '"><td>' + escapeHtml(f.designation || '—') + '</td><td>' +
          escapeHtml(f.site || '—') + '</td><td class="num">' + escapeHtml(fmtInt(st)) + '</td></tr>';
      }).join('') + '</tbody></table></div>';
  }

  function renderCaisseApp(data) {
    var caisse = data.caisse || null;
    var balBox = $('#pilotBalance');
    var livreBox = $('#pilotLivre');
    var clotBox = $('#pilotClotures');
    if (!caisse) {
      if (balBox) {
        var hint = (data.config && data.config.caisse_ok === false)
          ? 'Livre / sorties indisponibles — déployer get_caisse_rapport.php sur l’API ERP (investee-group/real_db_apis).'
          : 'Livre / sorties indisponibles — déployer get_caisse_rapport.php sur l’API ERP.';
        balBox.innerHTML = '<div class="pilot-empty">' + hint + '</div>';
      }
      if (livreBox) livreBox.innerHTML = '';
      if (clotBox) clotBox.innerHTML = '';
      renderStocks(null);
      return;
    }
    var bal = caisse.balance || {};
    if (balBox) {
      balBox.innerHTML =
        '<div class="pilot-balance-strip">' +
        '<div class="bal-card in"><div class="lbl">Entrées (+)</div><div class="val">' + escapeHtml(fmtMoney2(bal.entrees)) + '</div></div>' +
        '<div class="bal-card out"><div class="lbl">Sorties (−)</div><div class="val">' + escapeHtml(fmtMoney2(bal.sorties)) + '</div></div>' +
        '<div class="bal-card solde"><div class="lbl">Solde</div><div class="val">' + escapeHtml(fmtMoney2(bal.solde)) + '</div></div>' +
        '<div class="bal-card meta"><div class="lbl">Lignes</div><div class="val">' + escapeHtml(fmtInt(bal.nb_lignes)) + '</div></div>' +
        '</div>';
    }
    var jours = caisse.jours || [];
    if (livreBox) {
      if (!jours.length) {
        livreBox.innerHTML = '<div class="pilot-panel"><h3>Livre de caisse</h3><div class="pilot-empty">Aucune opération sur la période.</div></div>';
      } else {
        livreBox.innerHTML = '<div class="pilot-panel"><h3>Livre de caisse — Entrées | Sorties</h3>' +
          jours.map(function (d) {
            var ents = (d.entrees || []).slice(0, 12).map(function (it) {
              return '<div class="livre-line in"><span class="dot"></span><div><strong>' + escapeHtml(it.libelle || it.origine || 'Entrée') + '</strong><small>' + escapeHtml(it.origine || '') + '</small></div><em>' + escapeHtml(fmtMoney2(it.montant)) + '</em></div>';
            }).join('') || '<div class="pilot-empty soft">—</div>';
            var outs = (d.sorties || []).slice(0, 12).map(function (it) {
              return '<div class="livre-line out"><span class="dot"></span><div><strong>' + escapeHtml(it.libelle || it.origine || 'Sortie') + '</strong><small>' + escapeHtml(it.origine || '') + '</small></div><em>' + escapeHtml(fmtMoney2(it.montant)) + '</em></div>';
            }).join('') || '<div class="pilot-empty soft">—</div>';
            return '<div class="livre-day"><div class="livre-day-head">' + escapeHtml(d.jour) +
              '<span>Entrées ' + escapeHtml(fmtMoney2(d.total_entrees)) + ' · Sorties ' + escapeHtml(fmtMoney2(d.total_sorties)) + '</span></div>' +
              '<div class="livre-cols"><div><h5>Entrées</h5>' + ents + '</div><div><h5>Sorties</h5>' + outs + '</div></div></div>';
          }).join('') + '</div>';
      }
    }
    var clot = (caisse.clotures && caisse.clotures.rows) || [];
    var resume = (caisse.clotures && caisse.clotures.resume) || {};
    if (clotBox) {
      if (!clot.length) {
        clotBox.innerHTML = '<div class="pilot-panel"><h3>Clôtures de caisse</h3><div class="pilot-empty">Aucune clôture sur la période' + (data.cicursale ? ' pour cette cicursale' : '') + '.</div></div>';
      } else {
        clotBox.innerHTML = '<div class="pilot-panel"><h3>Clôtures de caisse <span class="pilot-chip">' + escapeHtml(String(resume.nb || clot.length)) + ' · écarts ' + escapeHtml(String(resume.ecarts || 0)) + '</span></h3>' +
          '<div class="clot-grid">' + clot.map(function (c) {
            var tone = c.type === 'equilibre' ? 'ok' : (c.type === 'deficit' ? 'danger' : 'warn');
            return '<div class="clot-card ' + tone + '"><div class="top"><strong>' + escapeHtml(c.date || '') + '</strong><span>' + escapeHtml(c.site || '') + ' · ' + escapeHtml(c.devise || '') + '</span></div>' +
              '<div class="row"><span>Du</span><em>' + escapeHtml(fmtMoney2(c.du)) + '</em></div>' +
              '<div class="row"><span>Remis</span><em>' + escapeHtml(fmtMoney2(c.remis)) + '</em></div>' +
              '<div class="row"><span>Entrées / Sorties</span><em>' + escapeHtml(fmtMoney2(c.entrees)) + ' / ' + escapeHtml(fmtMoney2(c.sorties)) + '</em></div>' +
              '<div class="row ecart"><span>Écart (' + escapeHtml(c.type || '') + ')</span><em>' + escapeHtml(fmtMoney2(c.ecart)) + '</em></div></div>';
          }).join('') + '</div></div>';
      }
    }
    renderStocks(caisse);
  }

  function collectCicursales(data) {
    var set = {};
    (data.cicursales || []).forEach(function (n) { if (n) set[n] = true; });
    var caisse = data.caisse || {};
    (caisse.cicursales || []).forEach(function (n) { if (n) set[n] = true; });
    ((caisse.clotures && caisse.clotures.rows) || []).forEach(function (r) {
      if (r && r.site) set[r.site] = true;
    });
    (caisse.jours || []).forEach(function (d) {
      (d.entrees || []).concat(d.sorties || []).forEach(function (it) {
        if (it && it.site) set[it.site] = true;
      });
    });
    return Object.keys(set).sort(function (a, b) {
      return a.localeCompare(b, 'fr');
    });
  }

  function fillCicursales(list, selected) {
    var sel = $('#pilotCicursale');
    if (!sel) return;
    var cur = selected || sel.value || root.getAttribute('data-cicursale') || '';
    var opts = ['<option value="">Toutes</option>'];
    (list || []).forEach(function (name) {
      if (!name) return;
      opts.push('<option value="' + escapeHtml(name) + '"' + (name === cur ? ' selected' : '') + '>' + escapeHtml(name) + '</option>');
    });
    sel.innerHTML = opts.join('');
    if (cur) sel.value = cur;
    root.setAttribute('data-cicursale', sel.value || '');
  }

  function isoDate(d) {
    var m = d.getMonth() + 1;
    var day = d.getDate();
    return d.getFullYear() + '-' + String(m).padStart(2, '0') + '-' + String(day).padStart(2, '0');
  }

  /** Force défaut 7 jours si période URL > 7 j (sticky mois). */
  function ensureDefault7Days() {
    var fromEl = $('#pilotFrom');
    var toEl = $('#pilotTo');
    if (!fromEl || !toEl || !fromEl.value || !toEl.value) return;
    var from = new Date(fromEl.value + 'T00:00:00');
    var to = new Date(toEl.value + 'T00:00:00');
    if (isNaN(from.getTime()) || isNaN(to.getTime())) return;
    var span = Math.floor((to - from) / 86400000);
    if (span <= 6) {
      $all('[data-preset]').forEach(function (b) {
        b.classList.toggle('is-on', b.getAttribute('data-preset') === '7');
      });
      return;
    }
    var today = new Date();
    var start = new Date(today);
    start.setDate(today.getDate() - 6);
    fromEl.value = isoDate(start);
    toEl.value = isoDate(today);
    $all('[data-preset]').forEach(function (b) {
      b.classList.toggle('is-on', b.getAttribute('data-preset') === '7');
    });
  }

  function currentParams() {
    var cic = (($('#pilotCicursale') || {}).value) || root.getAttribute('data-cicursale') || '';
    return {
      client_id: clientId,
      from: ($('#pilotFrom') || {}).value,
      to: ($('#pilotTo') || {}).value,
      report_type: root.getAttribute('data-report-type') || 'overview',
      cicursale: cic
    };
  }

  function syncUrl(params) {
    var u = new URL(window.location.href);
    u.searchParams.set('tab', 'crm_report');
    u.searchParams.set('client_id', params.client_id);
    u.searchParams.set('from', params.from);
    u.searchParams.set('to', params.to);
    u.searchParams.set('report_type', params.report_type);
    if (params.cicursale) u.searchParams.set('cicursale', params.cicursale);
    else u.searchParams.delete('cicursale');
    history.replaceState({}, '', u.toString());
  }

  function load() {
    var params = currentParams();
    if (!params.from || !params.to) return;
    setLoading(true);
    syncUrl(params);
    var q = new URLSearchParams(params).toString();
    fetch(apiUrl + '?' + q, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        setLoading(false);
        if (!data) return;
        currency = (data.config && data.config.currency) || 'USD';
        updateStatus(data);
        fillCicursales(collectCicursales(data), data.cicursale || '');
        renderKpis(data.kpis || []);
        renderCaisseApp(data);
        renderLists(data.alerts || data.findings || [], data.advice || []);
        renderCharts(data);
        var showSections = params.report_type === 'full' || params.report_type === 'anomalies' || params.report_type === 'overview' ||
          ['facturation', 'stocks', 'caisse', 'comptabilite', 'livre_caisse', 'clotures', 'synthese', 'fifo', 'reconciliations'].indexOf(params.report_type) >= 0;
        renderSections(showSections ? (data.sections || []) : []);
        var msg = $('#pilotMessage');
        if (msg) {
          if (!data.ok) {
            msg.style.display = 'block';
            msg.className = 'admin-alert err';
            msg.textContent = data.message || 'Impossible de charger le dashboard.';
          } else {
            msg.style.display = 'none';
          }
        }
        // export forms dates
        $all('[data-sync-from]').forEach(function (el) { el.value = params.from; });
        $all('[data-sync-to]').forEach(function (el) { el.value = params.to; });
      })
      .catch(function (err) {
        setLoading(false);
        var msg = $('#pilotMessage');
        if (msg) {
          msg.style.display = 'block';
          msg.className = 'admin-alert err';
          msg.textContent = 'Erreur réseau: ' + err;
        }
      });
  }

  // Type buttons
  $all('.pilot-type').forEach(function (btn) {
    btn.addEventListener('click', function () {
      $all('.pilot-type').forEach(function (b) { b.classList.remove('is-on'); });
      btn.classList.add('is-on');
      root.setAttribute('data-report-type', btn.getAttribute('data-type') || 'overview');
      load();
    });
  });

  // Presets
  $all('[data-preset]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var p = btn.getAttribute('data-preset');
      var to = new Date();
      var from = new Date();
      if (p === 'today') { /* same day */ }
      else if (p === '7') { from.setDate(to.getDate() - 6); }
      else if (p === 'week') { from.setDate(to.getDate() - (to.getDay() || 7) + 1); }
      else if (p === 'month') { from = new Date(to.getFullYear(), to.getMonth(), 1); }
      else if (p === '30') { from.setDate(to.getDate() - 29); }
      $('#pilotFrom').value = isoDate(from);
      $('#pilotTo').value = isoDate(to);
      $all('[data-preset]').forEach(function (b) { b.classList.remove('is-on'); });
      btn.classList.add('is-on');
      load();
    });
  });

  var refreshBtn = $('#pilotRefresh');
  if (refreshBtn) refreshBtn.addEventListener('click', function (e) { e.preventDefault(); load(); });
  var applyBtn = $('#pilotApplyFilters');
  if (applyBtn) applyBtn.addEventListener('click', function (e) { e.preventDefault(); load(); });
  var cicSel = $('#pilotCicursale');
  if (cicSel) {
    cicSel.addEventListener('change', function () {
      root.setAttribute('data-cicursale', cicSel.value || '');
      load();
    });
  }

  function bindPanelToggle(btnId, panelId) {
    var btn = $('#' + btnId);
    var panel = $('#' + panelId);
    if (!btn || !panel) return;
    btn.addEventListener('click', function () {
      var open = btn.getAttribute('aria-expanded') === 'true';
      btn.setAttribute('aria-expanded', open ? 'false' : 'true');
      if (open) {
        panel.setAttribute('hidden', '');
        panel.classList.add('is-collapsed');
      } else {
        panel.removeAttribute('hidden');
        panel.classList.remove('is-collapsed');
      }
    });
  }
  bindPanelToggle('pilotToggleFilters', 'pilotFiltersPanel');
  bindPanelToggle('pilotToggleTypes', 'pilotTypesPanel');

  // Initial : recalage 7 j puis charge (cicursale déjà en data-attr / URL)
  ensureDefault7Days();
  load();
})();
