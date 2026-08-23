<?php
/** Vues admin — Direction Finance */

function adminFinanceCanDirection(): bool
{
    return adminCan('finance');
}

function adminFinanceCanCaisse(): bool
{
    return adminCan('finance_caisse') || adminCan('finance');
}

function adminFinanceCanPlan(): bool
{
    return adminCan('finance_plan') || adminCan('finance');
}

/** Bouton export PDF rapport Direction */
function adminFinancePdfButton(string $report, array $fields = [], string $label = 'Exporter PDF'): string
{
    $html = '<form method="post" style="display:inline">' . siteCsrfField()
        . '<input type="hidden" name="action" value="fin_report_pdf" />'
        . '<input type="hidden" name="report" value="' . siteEscape($report) . '" />';
    foreach ($fields as $k => $v) {
        $html .= '<input type="hidden" name="' . siteEscape((string)$k) . '" value="' . siteEscape((string)$v) . '" />';
    }
    $html .= '<button type="submit" class="btn btn-primary btn-sm">' . siteEscape($label) . '</button></form>';
    return $html;
}

/** Plage date début/fin pour un mois YYYY-MM (limité à aujourd'hui si mois en cours). */
function adminFinanceMonthRange(string $month): array
{
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        $month = date('Y-m');
    }
    $from = $month . '-01';
    $to = date('Y-m-t', strtotime($from));
    $today = date('Y-m-d');
    if ($to > $today) {
        $to = $today;
    }
    return [$from, $to];
}

/** Lien « Voir plus » vers le détail des opérations d'une activité. */
function adminFinanceActivityOpsLink(string $tab, int $activityId, string $from, string $to, string $label = 'Voir plus'): string
{
    if ($activityId < 1) {
        return '';
    }
    $qs = http_build_query([
        'tab' => $tab,
        'from' => $from,
        'to' => $to,
        'activity_id' => $activityId,
    ]);
    return '<a href="?' . siteEscape($qs) . '" class="btn btn-ghost btn-sm">' . siteEscape($label) . '</a>';
}

function adminFinanceActivitySelectOptions(array $activities, int $selectedId = 0, bool $withEmpty = false, string $emptyLabel = '—'): string
{
    $html = '';
    if ($withEmpty) {
        $html .= '<option value="0">' . siteEscape($emptyLabel) . '</option>';
    }
    $grouped = financeGroupActivities($activities);
    foreach ($grouped as $kind => $list) {
        if (!$list) {
            continue;
        }
        $html .= '<optgroup label="' . siteEscape(financeActivityKindLabel($kind)) . '">';
        foreach ($list as $a) {
            $sel = ((int)$a['id'] === $selectedId) ? ' selected' : '';
            $html .= '<option value="' . (int)$a['id'] . '" data-autre="' . (int)($a['is_autre'] ?? 0)
                . '" data-kind="' . siteEscape($kind) . '"' . $sel . '>'
                . siteEscape((string)$a['name']) . '</option>';
        }
        $html .= '</optgroup>';
    }
    return $html;
}

function adminFinanceKpi(string $label, string $value, string $tone = 'info', string $hint = ''): void
{
    echo '<div class="fin-kpi fin-kpi--' . siteEscape($tone) . '">';
    echo '<span class="fin-kpi-label">' . siteEscape($label) . '</span>';
    echo '<span class="fin-kpi-val">' . siteEscape($value) . '</span>';
    if ($hint !== '') {
        echo '<span class="fin-kpi-hint">' . siteEscape($hint) . '</span>';
    }
    echo '</div>';
}

/** Barre « afficher la saisie » (cartes de formulaire masquées par défaut). */
function adminFinanceSaisieBar(array $buttons, string $hint = ''): void
{
    echo '<div class="fin-caisse-bar fin-saisie-bar">';
    echo '<div class="fin-caisse-bar-left">';
    foreach ($buttons as $b) {
        $id = (string)($b['id'] ?? '');
        $label = (string)($b['label'] ?? 'Saisie');
        $open = !empty($b['open']);
        $cls = (string)($b['class'] ?? 'btn btn-primary btn-sm');
        echo '<button type="button" class="' . siteEscape($cls) . '" data-fin-saisie-toggle="' . siteEscape($id)
            . '" aria-expanded="' . ($open ? 'true' : 'false') . '" aria-controls="' . siteEscape($id) . '">'
            . siteEscape($label) . '</button>';
    }
    echo '</div>';
    if ($hint !== '') {
        echo '<p class="fin-caisse-bar-hint">' . siteEscape($hint) . '</p>';
    }
    echo '</div>';
}

function adminFinanceSaisiePanelStart(string $panelId, bool $open = false): void
{
    echo '<div id="' . siteEscape($panelId) . '" class="fin-panel-collapse"' . ($open ? '' : ' hidden') . '>';
}

function adminFinanceSaisiePanelEnd(): void
{
    echo '</div>';
}

function adminFinanceSaisieHideBtn(string $panelId, string $label = 'Masquer'): string
{
    return '<button type="button" class="btn btn-ghost btn-sm" data-fin-saisie-hide="'
        . siteEscape($panelId) . '">' . siteEscape($label) . '</button>';
}

/** Ligne caisse modifiable / supprimable (journée ouverte + droits). */
function adminFinanceCaisseRowEditable(array $r, array $closedDates, int $uid, bool $isDir): bool
{
    if (($r['statut'] ?? '') !== 'valide') {
        return false;
    }
    $dateOps = (string)($r['date_ops'] ?? '');
    if ($dateOps !== '' && !empty($closedDates[$dateOps])) {
        return false;
    }
    if ($isDir) {
        return true;
    }
    if ((int)($r['created_by'] ?? 0) !== $uid) {
        return false;
    }
    return $dateOps === date('Y-m-d');
}

function adminFinanceCaisseFilterQs(string $from, string $to, int $filterActivityId, string $filterDevise, string $filterSearch): string
{
    return http_build_query(array_filter([
        'tab' => 'finance_caisse',
        'from' => $from,
        'to' => $to,
        'activity_id' => $filterActivityId > 0 ? $filterActivityId : null,
        'devise' => $filterDevise !== '' ? $filterDevise : null,
        'q' => $filterSearch !== '' ? $filterSearch : null,
    ], static fn($v) => $v !== null && $v !== ''));
}

/** Script global : bascule des panneaux de saisie finance. */
function adminFinanceSaisieScript(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    ?>
<script>
(function(){
  function panel(id){ return id ? document.getElementById(id) : null; }
  function setExpanded(id, open){
    document.querySelectorAll('[data-fin-saisie-toggle="'+id+'"]').forEach(function(b){
      b.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }
  function show(id){
    var el = panel(id); if (!el) return;
    el.hidden = false; setExpanded(id, true);
    el.scrollIntoView({ behavior:'smooth', block:'start' });
    var focus = el.querySelector('input:not([type=hidden]),select,textarea');
    if (focus) setTimeout(function(){ try{ focus.focus(); }catch(e){} }, 180);
  }
  function hide(id){
    var el = panel(id); if (!el) return;
    el.hidden = true; setExpanded(id, false);
  }
  document.addEventListener('click', function(e){
    var t = e.target.closest('[data-fin-saisie-toggle]');
    if (t) {
      var id = t.getAttribute('data-fin-saisie-toggle');
      var el = panel(id);
      if (el && el.hidden) show(id); else hide(id);
      return;
    }
    var h = e.target.closest('[data-fin-saisie-hide]');
    if (h) hide(h.getAttribute('data-fin-saisie-hide'));
  });
})();
</script>
    <?php
}

function adminRenderFinanceChargeTable(string $title, array $lines, string $tab, string $from, string $to): void
{
    echo '<div class="fin-charge-panel">';
    echo '<h3>' . siteEscape($title) . '</h3>';
    if (!$lines) {
        echo '<div class="fin-charge-empty">Aucune écriture sur cette période.</div></div>';
        return;
    }
    $totUsd = 0.0;
    foreach ($lines as $line) {
        $usd = (float)($line['USD']['sorties'] ?? 0);
        $totUsd += $usd;
        $aid = (int)($line['activity_id'] ?? 0);
        $qs = http_build_query(['tab' => $tab, 'from' => $from, 'to' => $to, 'activity_id' => $aid]);
        echo '<a class="fin-charge-row" href="?' . siteEscape($qs) . '">';
        echo '<span class="fin-charge-name">' . siteEscape((string)($line['activity_name'] ?? '—')) . '</span>';
        echo '<span class="fin-charge-amt">' . siteEscape(financeMoney($usd)) . '</span>';
        echo '</a>';
    }
    echo '<div class="fin-charge-foot"><span>Total</span><span>' . siteEscape(financeMoney($totUsd)) . '</span></div>';
    echo '</div>';
}

function adminRenderFinanceSituation(array $sit, string $tab, string $from, string $to, bool $showDetails = true): void
{
    $usd = $sit['USD'] ?? [];
    $cdf = $sit['CDF'] ?? [];
    $period = $from === $to ? $from : ($from . ' → ' . $to);
    $resultat = (float)($usd['resultat'] ?? 0);
    $charges = (float)($usd['charges_totales'] ?? 0);
    $b = (float)($usd['charges_bureau'] ?? 0);
    $p = (float)($usd['charges_personnel'] ?? 0);
    $den = $charges > 0 ? $charges : 1.0;
    $pctB = $charges > 0 ? (int)round(100 * $b / $den) : 0;
    $pctP = $charges > 0 ? (int)round(100 * $p / $den) : 0;
    $pctA = $charges > 0 ? max(0, 100 - $pctB - $pctP) : 0;
?>
  <section class="fin-situation">
    <div class="fin-situation-head">
      <div>
        <h2>Situation de l'entreprise</h2>
        <p><?= siteEscape($period) ?></p>
      </div>
      <div class="fin-result-pill <?= $resultat >= 0 ? 'is-ok' : 'is-bad' ?>">
        <?= siteEscape(financeMoney($resultat)) ?>
      </div>
    </div>
    <div class="fin-situation-body">
      <div class="fin-kpis" style="margin-bottom:18px">
        <?php adminFinanceKpi('Recettes', financeMoney((float)($usd['recettes'] ?? 0)), 'in'); ?>
        <?php adminFinanceKpi('Charges bureau', financeMoney($b), 'info'); ?>
        <?php adminFinanceKpi('Charges personnel', financeMoney($p), 'info'); ?>
        <?php adminFinanceKpi('Résultat CDF', financeMoney((float)($cdf['resultat'] ?? 0), 'CDF'), $resultat >= 0 ? 'ok' : 'bad'); ?>
      </div>
      <div class="fin-mix">
        <div class="fin-mix-label"><span>Répartition des charges USD</span><span><?= siteEscape(financeMoney($charges)) ?></span></div>
        <div class="fin-mix-bar" aria-hidden="true">
          <i class="is-bureau" style="width:<?= $pctB ?>%"></i>
          <i class="is-perso" style="width:<?= $pctP ?>%"></i>
          <i class="is-autre" style="width:<?= $pctA ?>%"></i>
        </div>
        <div class="fin-mix-legend">
          <span><b style="background:#1565c0"></b>Bureau <?= $pctB ?>%</span>
          <span><b style="background:#0b1220"></b>Personnel <?= $pctP ?>%</span>
          <span><b style="background:#cbd5e1"></b>Autres <?= $pctA ?>%</span>
        </div>
      </div>
      <?php if ($showDetails): ?>
      <div class="fin-charge-grid">
        <?php adminRenderFinanceChargeTable('Charges du bureau', $sit['detail_bureau'] ?? [], $tab, $from, $to); ?>
        <?php adminRenderFinanceChargeTable('Charges du personnel', $sit['detail_personnel'] ?? [], $tab, $from, $to); ?>
      </div>
      <?php endif; ?>
    </div>
  </section>
<?php
}

/** Détail des opérations caisse pour une activité sur une période. */
function adminRenderFinanceActivityOps(PDO $db, int $activityId, string $from, string $to, string $returnTab, array $returnParams = []): void
{
    $act = financeGetActivity($db, $activityId);
    if (!$act) {
        echo '<div class="admin-alert err">Activité introuvable.</div>';
        return;
    }
    $ops = financeListCaisse($db, $from, $to, null, $activityId);
    $modes = financeModeLabels();
    $entUsd = 0.0;
    $sorUsd = 0.0;
    $entCdf = 0.0;
    $sorCdf = 0.0;
    foreach ($ops as $o) {
        if (($o['statut'] ?? '') !== 'valide') {
            continue;
        }
        $m = (float)$o['montant'];
        if (($o['devise'] ?? '') === 'CDF') {
            if (($o['sens'] ?? '') === 'ENTREE') {
                $entCdf += $m;
            } else {
                $sorCdf += $m;
            }
        } else {
            if (($o['sens'] ?? '') === 'ENTREE') {
                $entUsd += $m;
            } else {
                $sorUsd += $m;
            }
        }
    }
    $closeQs = http_build_query(array_merge(['tab' => $returnTab, 'from' => $from, 'to' => $to], $returnParams));
?>
  <div class="admin-card" id="fin-activity-ops">
    <div class="admin-card-head">
      <div>
        <h2>Opérations — <?= siteEscape((string)$act['name']) ?></h2>
        <p><?= siteEscape($from) ?><?= $from !== $to ? ' → ' . siteEscape($to) : '' ?></p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <a href="?tab=finance_caisse&amp;from=<?= urlencode($from) ?>&amp;to=<?= urlencode($to) ?>&amp;activity_id=<?= (int)$activityId ?>" class="btn btn-ghost btn-sm">Ouvrir en caisse</a>
        <a href="?<?= siteEscape($closeQs) ?>" class="btn btn-ghost btn-sm">Fermer</a>
      </div>
    </div>
    <div class="admin-card-body">
      <div class="admin-stats" style="margin-bottom:12px">
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney($entUsd)) ?></div><div class="stat-lbl">Entrées USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney($sorUsd)) ?></div><div class="stat-lbl">Sorties USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney($entUsd - $sorUsd)) ?></div><div class="stat-lbl">Marge USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney($entCdf - $sorCdf, 'CDF')) ?></div><div class="stat-lbl">Marge CDF</div></div></div>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead><tr><th>Date</th><th>Sens</th><th>Montant</th><th>Tiers</th><th>Libellé</th><th>Mode</th><th>Enregistré par</th><th>Reçu</th></tr></thead>
          <tbody>
          <?php foreach ($ops as $r):
            $annule = ($r['statut'] ?? '') === 'annule';
          ?>
            <tr class="<?= $annule ? 'finance-row-annule' : '' ?>">
              <td><?= siteEscape($r['date_ops']) ?></td>
              <td><span class="adm-badge <?= $r['sens'] === 'ENTREE' ? 'ok' : 'off' ?>"><?= siteEscape($r['sens']) ?></span></td>
              <td><?= siteEscape(financeMoney((float)$r['montant'], (string)$r['devise'])) ?></td>
              <td><?= siteEscape((string)($r['tiers'] ?? '')) ?></td>
              <td><?= siteEscape((string)($r['libelle'] ?? '')) ?></td>
              <td><?= siteEscape($modes[$r['mode_paiement'] ?? ''] ?? (string)($r['mode_paiement'] ?? '')) ?></td>
              <td><?= siteEscape((string)($r['created_by_name'] ?? '—')) ?></td>
              <td>
                <?php if (!$annule): ?>
                <a href="?tab=finance_receipt&amp;id=<?= (int)$r['id'] ?>"><?= siteEscape($r['receipt_no']) ?></a>
                <?php else: ?>
                <s><?= siteEscape($r['receipt_no']) ?></s>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$ops): ?><tr><td colspan="8">Aucune opération pour cette activité sur la période.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <script>document.getElementById('fin-activity-ops')?.scrollIntoView({behavior:'smooth',block:'start'});</script>
<?php
}

function adminFinanceCanSeePlan(?PDO $db = null): bool
{
    if (adminFinanceCanPlan()) {
        return true;
    }
    try {
        $user = adminCurrentUser();
        if (!$user) {
            return false;
        }
        require_once __DIR__ . '/../config/finance.php';
        $db = $db ?? siteGetDb();
        return financeUserHasAssignedTasks($db, (int)$user['id']);
    } catch (Throwable $e) {
        return false;
    }
}

function adminRenderFinanceSubnav(string $tab): void
{
    if (!adminFinanceCanDirection() && !adminFinanceCanCaisse() && !adminFinanceCanSeePlan()) {
        return;
    }
    $items = [];
    if (adminFinanceCanDirection()) {
        $items['finance_dashboard'] = 'Direction';
    }
    if (adminFinanceCanCaisse()) {
        $items['finance_caisse'] = 'Caisse';
        $items['finance_dossiers'] = 'Dossiers';
    }
    if (adminFinanceCanSeePlan()) {
        $items['finance_plan'] = 'Planification';
    }
    if (adminFinanceCanDirection()) {
        $items['finance_treasury'] = 'Trésorerie';
        $items['finance_budget'] = 'Budget';
        $items['finance_costs'] = 'Coûts';
        $items['finance_profitability'] = 'Rentabilité';
        $items['finance_pricing'] = 'Tarifs';
    }
    echo '<div class="admin-subnav finance-subnav">';
    foreach ($items as $k => $label) {
        $cls = $tab === $k ? 'active' : '';
        echo '<a class="' . $cls . '" href="?tab=' . urlencode($k) . '">' . siteEscape($label) . '</a>';
    }
    echo '</div>';
}

function adminRenderFinanceTabs(PDO $db, string $tab): void
{
    require_once __DIR__ . '/../config/finance.php';
    require_once __DIR__ . '/../config/admin_auth.php';

    $financeTabs = [
        'finance_dashboard', 'finance_caisse', 'finance_receipt', 'finance_dossiers', 'finance_treasury',
        'finance_budget', 'finance_costs', 'finance_profitability', 'finance_pricing', 'finance_plan',
    ];
    if (!in_array($tab, $financeTabs, true)) {
        return;
    }

    financeEnsureTables($db);
    echo '<div class="finance-page">';
    adminRenderFinanceSubnav($tab);

    if ($tab === 'finance_receipt') {
        adminRenderFinanceReceipt($db);
    } elseif ($tab === 'finance_caisse') {
        adminRenderFinanceCaisse($db);
    } elseif ($tab === 'finance_dossiers') {
        adminRenderFinanceDossiers($db);
    } elseif ($tab === 'finance_plan') {
        adminRenderFinancePlan($db);
    } elseif ($tab === 'finance_dashboard') {
        adminRenderFinanceDashboard($db);
    } elseif ($tab === 'finance_treasury') {
        adminRenderFinanceTreasury($db);
    } elseif ($tab === 'finance_budget') {
        adminRenderFinanceBudget($db);
    } elseif ($tab === 'finance_costs') {
        adminRenderFinanceCosts($db);
    } elseif ($tab === 'finance_profitability') {
        adminRenderFinanceProfitability($db);
    } elseif ($tab === 'finance_pricing') {
        adminRenderFinancePricing($db);
    }
    adminFinanceSaisieScript();
    echo '</div>';
}

function adminRenderFinanceReceipt(PDO $db): void
{
    if (!adminFinanceCanCaisse()) {
        echo '<div class="admin-alert err">Accès refusé.</div>';
        return;
    }
    $id = (int)($_GET['id'] ?? 0);
    $mvt = financeGetCaisse($db, $id);
    if (!$mvt) {
        echo '<div class="admin-alert err">Reçu introuvable.</div>';
        return;
    }
    $act = financeActivityLabel($mvt, ['name' => (string)$mvt['activity_name'], 'is_autre' => (int)$mvt['is_autre']]);
    $modes = financeModeLabels();
    $sensLabel = ($mvt['sens'] === 'SORTIE') ? 'Décaissement' : 'Encaissement';
?>
  <div class="admin-card finance-receipt-print">
    <div class="admin-card-head">
      <div><h2>Reçu <?= siteEscape($mvt['receipt_no']) ?></h2><p>Aperçu imprimable</p></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button type="button" class="btn btn-ghost btn-sm" onclick="window.print()">Imprimer</button>
        <form method="post" style="display:inline"><?= siteCsrfField() ?>
          <input type="hidden" name="action" value="fin_caisse_receipt_pdf" />
          <input type="hidden" name="id" value="<?= (int)$id ?>" />
          <button class="btn btn-primary btn-sm">PDF</button>
        </form>
        <a href="?tab=finance_caisse" class="btn btn-ghost btn-sm">Retour caisse</a>
      </div>
    </div>
    <div class="admin-card-body finance-receipt-body">
      <p class="finance-receipt-brand"><strong>INVESTEE-GROUP</strong> / IM-SYSTEM</p>
      <p>Reçu de caisse — <?= siteEscape($sensLabel) ?></p>
      <table class="admin-table">
        <tr><th>N°</th><td><?= siteEscape($mvt['receipt_no']) ?></td></tr>
        <tr><th>Date</th><td><?= siteEscape($mvt['date_ops']) ?></td></tr>
        <tr><th>Tiers</th><td><?= siteEscape((string)($mvt['tiers'] ?? '—')) ?></td></tr>
        <tr><th>Activité</th><td><?= siteEscape($act) ?></td></tr>
        <tr><th>Libellé</th><td><?= siteEscape((string)$mvt['libelle']) ?></td></tr>
        <tr><th>Mode</th><td><?= siteEscape($modes[$mvt['mode_paiement']] ?? $mvt['mode_paiement']) ?></td></tr>
        <tr><th>Montant</th><td><strong><?= siteEscape(financeMoney((float)$mvt['montant'], (string)$mvt['devise'])) ?></strong></td></tr>
      </table>
      <p class="finance-receipt-note">Reçu valable comme justificatif interne.</p>
    </div>
  </div>
<?php
}

function adminRenderFinanceCaisse(PDO $db): void
{
    if (!adminFinanceCanCaisse()) {
        echo '<div class="admin-alert err">Accès refusé.</div>';
        return;
    }
    $activities = financeListActivities($db, true);
    $modes = financeModeLabels();
    $user = adminCurrentUser();
    $uid = (int)($user['id'] ?? 0);
    $isDir = adminFinanceCanDirection();
    $today = date('Y-m-d');
    $monthStart = date('Y-m-01');
    $caissierOnly = adminFinanceCanCaisse() && !adminFinanceCanDirection();
    $hasRange = isset($_GET['from']) || isset($_GET['to']);
    if ($hasRange) {
        $from = trim((string)($_GET['from'] ?? $today));
        $to = trim((string)($_GET['to'] ?? $today));
    } elseif ($caissierOnly) {
        $from = $today;
        $to = $today;
    } else {
        $from = $monthStart;
        $to = $today;
    }
    if ($from > $to) {
        [$from, $to] = [$to, $from];
    }
    $filterActivityId = (int)($_GET['activity_id'] ?? 0);
    $filterActivity = $filterActivityId > 0 ? financeGetActivity($db, $filterActivityId) : null;
    $filterDossierId = (int)($_GET['dossier_id'] ?? 0);
    $filterDevise = trim((string)($_GET['devise'] ?? ''));
    if ($filterDevise !== '' && $filterDevise !== 'USD' && $filterDevise !== 'CDF') {
        $filterDevise = '';
    }
    $filterSearch = trim((string)($_GET['q'] ?? ''));
    $dossiersOuverts = financeListDossiersOuverts($db);
    $journalTitle = ($from === $to && $from === $today)
        ? 'Journal du jour'
        : (($from === $monthStart && $to === $today) ? 'Journal du mois' : 'Journal caisse');
    if ($filterActivity) {
        $journalTitle .= ' — ' . (string)$filterActivity['name'];
    }
    if ($filterDevise !== '') {
        $journalTitle .= ' — ' . $filterDevise;
    }
    if ($filterSearch !== '') {
        $journalTitle .= ' — « ' . $filterSearch . ' »';
    }
    $rows = financeListCaisse(
        $db,
        $from,
        $to,
        null,
        $filterActivityId > 0 ? $filterActivityId : null,
        $filterDossierId > 0 ? $filterDossierId : null,
        $filterDevise !== '' ? $filterDevise : null,
        $filterSearch !== '' ? $filterSearch : null
    );
    $totals = financeCaisseTotals($db, $from, $to);
    $report = financeCaisseReport($db, $from);
    $soldeRealUsd = $report['USD'] + $totals['USD']['solde'];
    $soldeRealCdf = $report['CDF'] + $totals['CDF']['solde'];
    $editMvtId = (int)($_GET['edit_id'] ?? 0);
    $editMvt = null;
    $openComposer = false;
    $caisseFilterQs = adminFinanceCaisseFilterQs($from, $to, $filterActivityId, $filterDevise, $filterSearch);
    $situation = financeSituationEntreprise($db, $from, $to);
    $receiptId = (int)($_GET['receipt_id'] ?? 0);
    $closeDate = ($from === $to) ? $from : $today;
    $dayClosed = financeIsDayClosed($db, $closeDate);
    $dayCloture = financeGetCloture($db, $closeDate);
    $clotures = financeListClotures($db, 30);
    $closedDates = [];
    foreach ($clotures as $c) {
        if (($c['statut'] ?? '') === 'cloture') {
            $closedDates[(string)$c['date_ops']] = true;
        }
    }
    // Couvrir aussi les dates du journal hors historique récent
    foreach ($rows as $r) {
        $d = (string)($r['date_ops'] ?? '');
        if ($d !== '' && !isset($closedDates[$d]) && financeIsDayClosed($db, $d)) {
            $closedDates[$d] = true;
        }
    }
    if ($editMvtId > 0) {
        $candidate = financeGetCaisse($db, $editMvtId);
        if ($candidate && adminFinanceCaisseRowEditable($candidate, $closedDates, $uid, $isDir)) {
            $editMvt = $candidate;
            $openComposer = true;
        } else {
            $editMvtId = 0;
        }
    }
    // Toujours recalculer le jour de clôture (pas le filtre mois) pour des soldes immédiats et exacts
    $todayTotals = financeCaisseTotals($db, $closeDate, $closeDate);
    $especesTotals = financeCaisseTotals($db, $closeDate, $closeDate, 'especes');
    $todayNb = 0;
    foreach (financeListCaisse($db, $closeDate, $closeDate) as $op) {
        if (($op['statut'] ?? '') === 'valide') {
            $todayNb++;
        }
    }
    $msg = (string)($_GET['msg'] ?? '');
?>
  <?php if ($receiptId > 0 && !empty($_GET['print'])): ?>
  <script>
  (function(){
    window.open('?tab=finance_receipt&id=<?= $receiptId ?>', '_blank');
    if (window.history && window.history.replaceState) {
      var u = new URL(window.location.href);
      u.searchParams.delete('print');
      window.history.replaceState({}, '', u.toString());
    }
  })();
  </script>
  <?php endif; ?>

  <?php if ($msg === 'day_closed'): ?>
  <div class="admin-alert ok">Journée clôturée — comptage exact (pas de surplus ni manquant).</div>
  <?php elseif ($msg === 'day_closed_ecart'): ?>
  <div class="admin-alert err">Journée clôturée avec écart (surplus ou manquant). Vérifiez le détail ci-dessous.</div>
  <?php elseif ($msg === 'day_reopened'): ?>
  <div class="admin-alert ok">Journée rouverte. Vous pouvez à nouveau enregistrer ou annuler des mouvements.</div>
  <?php elseif ($msg === 'saved'): ?>
  <div class="admin-alert ok" id="finSoldesFlash">Opération enregistrée — soldes recalculés.</div>
  <?php elseif ($msg === 'updated'): ?>
  <div class="admin-alert ok" id="finSoldesFlash">Mouvement modifié — soldes recalculés.</div>
  <?php elseif ($msg === 'cancelled'): ?>
  <div class="admin-alert ok" id="finSoldesFlash">Mouvement annulé — soldes recalculés.</div>
  <?php endif; ?>

  <div class="fin-caisse-bar">
    <div class="fin-caisse-bar-left">
      <button type="button" class="btn btn-primary btn-sm" id="finBtnShowOp" aria-expanded="false" aria-controls="finComposerWrap">Nouvelle opération</button>
      <button type="button" class="btn btn-ghost btn-sm" id="finBtnShowClose" aria-expanded="false" aria-controls="finClosePanel">Clôture</button>
      <?php if ($dayClosed): ?>
      <span class="adm-badge ok">Journée clôturée</span>
      <?php else: ?>
      <span class="adm-badge">Journée ouverte</span>
      <?php endif; ?>
    </div>
    <p class="fin-caisse-bar-hint">Journal et soldes en priorité — saisie et clôture à la demande</p>
  </div>

  <div id="finClosePanel" class="fin-panel-collapse" hidden>
  <div class="admin-card" style="border-left:4px solid <?= $dayClosed ? '#16a34a' : '#2563eb' ?>">
    <div class="admin-card-head">
      <div>
        <h2>Clôture de journée</h2>
        <p>
          <?= siteEscape($closeDate) ?>
          <?php if ($dayClosed): ?>
          <span class="adm-badge ok" style="margin-left:6px">Clôturée</span>
          <?php else: ?>
          <span class="adm-badge" style="margin-left:6px">Ouverte</span>
          <?php endif; ?>
        </p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <button type="button" class="btn btn-ghost btn-sm" data-fin-hide="close">Masquer</button>
        <a href="?tab=finance_caisse&amp;from=<?= urlencode($closeDate) ?>&amp;to=<?= urlencode($closeDate) ?>" class="btn btn-ghost btn-sm">Voir le journal du jour</a>
        <form method="post" style="display:inline"><?= siteCsrfField() ?>
          <input type="hidden" name="action" value="fin_caisse_report_pdf" />
          <input type="hidden" name="from" value="<?= siteEscape($closeDate) ?>" />
          <input type="hidden" name="to" value="<?= siteEscape($closeDate) ?>" />
          <button type="submit" class="btn btn-ghost btn-sm">PDF du jour</button>
        </form>
      </div>
    </div>
    <div class="admin-card-body">
      <div class="fin-kpis" style="margin-bottom:12px">
        <?php adminFinanceKpi('Espèces théor. USD', financeMoney($especesTotals['USD']['solde']), $especesTotals['USD']['solde'] >= 0 ? 'ok' : 'bad'); ?>
        <?php adminFinanceKpi('Espèces théor. CDF', financeMoney($especesTotals['CDF']['solde'], 'CDF'), 'info'); ?>
        <?php adminFinanceKpi('Solde total USD', financeMoney($todayTotals['USD']['solde']), 'in'); ?>
        <?php adminFinanceKpi('Mouvements', (string)$todayNb, 'info'); ?>
      </div>
      <?php if ($dayClosed && $dayCloture):
        $eUsd = (float)($dayCloture['ecart_usd'] ?? 0);
        $eCdf = (float)($dayCloture['ecart_cdf'] ?? 0);
        $labUsd = financeEcartLabel($eUsd);
        $labCdf = financeEcartLabel($eCdf);
      ?>
      <div class="admin-stats" style="margin-bottom:12px">
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)($dayCloture['theorique_usd'] ?? 0))) ?></div><div class="stat-lbl">À avoir USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)($dayCloture['comptage_usd'] ?? 0))) ?></div><div class="stat-lbl">Compté USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(($eUsd > 0 ? '+' : '') . financeMoney($eUsd)) ?></div><div class="stat-lbl"><?= siteEscape($labUsd) ?> USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(($eCdf > 0 ? '+' : '') . financeMoney($eCdf, 'CDF')) ?></div><div class="stat-lbl"><?= siteEscape($labCdf) ?> CDF</div></div></div>
      </div>
      <p style="margin:0 0 10px;color:var(--adm-muted);font-size:.9rem">
        Clôturée le <?= siteEscape((string)($dayCloture['closed_at'] ?? '')) ?>
        par <?= siteEscape((string)($dayCloture['closed_by_name'] ?? '—')) ?>
        — fond de départ <?= siteEscape(financeMoney((float)($dayCloture['fond_usd'] ?? 0))) ?> /
        <?= siteEscape(financeMoney((float)($dayCloture['fond_cdf'] ?? 0), 'CDF')) ?>
        — compté <?= siteEscape(financeMoney((float)($dayCloture['comptage_usd'] ?? 0))) ?> /
        <?= siteEscape(financeMoney((float)($dayCloture['comptage_cdf'] ?? 0), 'CDF')) ?>.
      </p>
      <?php if (abs($eUsd) > 0.009 || abs($eCdf) > 0.009): ?>
      <div class="admin-alert err" style="margin-bottom:10px">
        Écart détecté :
        USD <?= siteEscape($labUsd) ?> <?= siteEscape(($eUsd > 0 ? '+' : '') . financeMoney($eUsd)) ?>
        —
        CDF <?= siteEscape($labCdf) ?> <?= siteEscape(($eCdf > 0 ? '+' : '') . financeMoney($eCdf, 'CDF')) ?>.
      </div>
      <?php else: ?>
      <div class="admin-alert ok" style="margin-bottom:10px">Comptage conforme : aucun surplus ni manquant.</div>
      <?php endif; ?>
      <?php if (!empty($dayCloture['notes'])): ?>
      <p style="margin:0 0 10px"><em><?= siteEscape((string)$dayCloture['notes']) ?></em></p>
      <?php endif; ?>
      <?php if (adminFinanceCanDirection()): ?>
      <form method="post" onsubmit="return confirm('Rouvrir cette journée ? La caissière pourra à nouveau modifier les mouvements.');"><?= siteCsrfField() ?>
        <input type="hidden" name="action" value="fin_caisse_reopen_day" />
        <input type="hidden" name="date_ops" value="<?= siteEscape($closeDate) ?>" />
        <button type="submit" class="btn btn-ghost btn-sm">Rouvrir la journée</button>
      </form>
      <?php endif; ?>
      <?php else: ?>
      <form method="post" class="admin-form" id="finCloseForm" onsubmit="return confirm('Clôturer la journée du <?= siteEscape($closeDate) ?> avec ce comptage ?\nLes écarts (surplus / manquant) seront enregistrés.');">
        <?= siteCsrfField() ?>
        <input type="hidden" name="action" value="fin_caisse_close_day" />
        <input type="hidden" name="date_ops" value="<?= siteEscape($closeDate) ?>" />
        <p style="margin:0 0 12px;font-size:.92rem">
          <strong>À avoir en espèces</strong> (fond + mouvements espèces du jour) :
          <?= siteEscape(financeMoney($especesTotals['USD']['solde'])) ?>
          /
          <?= siteEscape(financeMoney($especesTotals['CDF']['solde'], 'CDF')) ?>
        </p>
        <div class="admin-grid-2">
          <div class="admin-field">
            <label>Fond d'ouverture USD</label>
            <input type="number" step="0.01" min="0" name="fond_usd" id="finFondUsd" value="0" />
          </div>
          <div class="admin-field">
            <label>Fond d'ouverture CDF</label>
            <input type="number" step="0.01" min="0" name="fond_cdf" id="finFondCdf" value="0" />
          </div>
          <div class="admin-field">
            <label>Argent compté USD *</label>
            <input type="number" step="0.01" min="0" name="comptage_usd" id="finComptageUsd" required placeholder="Comptez les billets USD" />
          </div>
          <div class="admin-field">
            <label>Argent compté CDF *</label>
            <input type="number" step="0.01" min="0" name="comptage_cdf" id="finComptageCdf" required placeholder="Comptez les billets CDF" />
          </div>
          <div class="admin-field" style="grid-column:1/-1">
            <label>Note / explication d'écart (si surplus ou manquant)</label>
            <input type="text" name="notes" placeholder="Ex. billet déchiré, erreur de rendu…" maxlength="255" />
          </div>
        </div>
        <div id="finEcartPreview" class="admin-alert" style="display:none;margin:12px 0"></div>
        <button type="submit" class="btn btn-primary">Clôturer la journée</button>
        <p class="admin-field-hint" style="margin-top:8px">
          Comptez physiquement l'argent en caisse. Le système compare au théorique espèces
          (fond + entrées − sorties en espèces). Différence positive = <strong>surplus</strong>, négative = <strong>manquant</strong>.
        </p>
      </form>
      <script>
      (function(){
        var especesUsd = <?= json_encode((float)$especesTotals['USD']['solde']) ?>;
        var especesCdf = <?= json_encode((float)$especesTotals['CDF']['solde']) ?>;
        var fondUsd = document.getElementById('finFondUsd');
        var fondCdf = document.getElementById('finFondCdf');
        var cUsd = document.getElementById('finComptageUsd');
        var cCdf = document.getElementById('finComptageCdf');
        var box = document.getElementById('finEcartPreview');
        function money(n, d){ return (Math.round(n*100)/100).toLocaleString('fr-FR',{minimumFractionDigits:2,maximumFractionDigits:2}) + ' ' + d; }
        function label(e){ return e > 0.009 ? 'Surplus' : (e < -0.009 ? 'Manquant' : 'Exact'); }
        function sync(){
          if (!cUsd || !cCdf || cUsd.value === '' || cCdf.value === '') { box.style.display='none'; return; }
          var thUsd = (parseFloat(fondUsd.value)||0) + especesUsd;
          var thCdf = (parseFloat(fondCdf.value)||0) + especesCdf;
          var eUsd = (parseFloat(cUsd.value)||0) - thUsd;
          var eCdf = (parseFloat(cCdf.value)||0) - thCdf;
          var bad = Math.abs(eUsd) > 0.009 || Math.abs(eCdf) > 0.009;
          box.style.display = '';
          box.className = 'admin-alert ' + (bad ? 'err' : 'ok');
          box.innerHTML = 'Avoir théorique : ' + money(thUsd,'USD') + ' / ' + money(thCdf,'CDF')
            + '<br>Écart USD : <strong>' + label(eUsd) + ' ' + money(eUsd,'USD') + '</strong>'
            + ' — Écart CDF : <strong>' + label(eCdf) + ' ' + money(eCdf,'CDF') + '</strong>';
        }
        [fondUsd, fondCdf, cUsd, cCdf].forEach(function(el){ el && el.addEventListener('input', sync); });
      })();
      </script>
      <?php endif; ?>
    </div>
  </div>
  </div><!-- /#finClosePanel -->

  <div id="finComposerWrap" class="fin-panel-collapse"<?= $openComposer ? '' : ' hidden' ?>>
  <div class="fin-composer is-entree<?= $dayClosed && $closeDate === $today && !$editMvt ? ' is-locked' : '' ?><?= $editMvt && ($editMvt['sens'] ?? '') === 'SORTIE' ? ' is-sortie' : '' ?>" id="finComposer">
    <div class="fin-composer-head">
      <div>
        <h2><?= $editMvt ? 'Modifier l\'opération' : 'Nouvelle opération' ?></h2>
        <p><?= $editMvt ? 'Reçu ' . siteEscape((string)($editMvt['receipt_no'] ?? '')) . ' — enregistrez pour mettre à jour' : 'Encaissement ou décaissement — USD / CDF' ?></p>
      </div>
      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <?php if ($receiptId > 0 && !$editMvt): ?>
        <a class="btn btn-ghost btn-sm" href="?tab=finance_receipt&amp;id=<?= $receiptId ?>">Dernier reçu</a>
        <?php endif; ?>
        <?php if ($editMvt): ?>
        <a href="?<?= siteEscape($caisseFilterQs) ?>" class="btn btn-ghost btn-sm">Annuler modification</a>
        <?php endif; ?>
        <button type="button" class="btn btn-ghost btn-sm" data-fin-hide="op">Masquer</button>
      </div>
    </div>
    <div class="fin-composer-body">
      <?php if ($dayClosed && $closeDate === $today && !$editMvt): ?>
      <div class="admin-alert err">Journée d'aujourd'hui clôturée — saisie bloquée. Demandez à la direction de rouvrir si correction nécessaire.</div>
      <?php else: ?>
      <div class="fin-seg" role="group" aria-label="Sens de l'opération">
        <button type="button" class="finance-btn-entree<?= (!$editMvt || ($editMvt['sens'] ?? '') === 'ENTREE') ? ' is-active' : '' ?>" data-sens="ENTREE">Entrée</button>
        <button type="button" class="finance-btn-sortie<?= $editMvt && ($editMvt['sens'] ?? '') === 'SORTIE' ? ' is-active' : '' ?>" data-sens="SORTIE">Sortie</button>
      </div>

      <form method="post" class="admin-form" id="finCaisseForm">
        <?= siteCsrfField() ?>
        <input type="hidden" name="action" value="<?= $editMvt ? 'fin_caisse_update' : 'fin_caisse_save' ?>" />
        <?php if ($editMvt): ?>
        <input type="hidden" name="id" value="<?= (int)$editMvt['id'] ?>" />
        <?php endif; ?>
        <input type="hidden" name="sens" id="finSens" value="<?= siteEscape((string)($editMvt['sens'] ?? 'ENTREE')) ?>" />
        <input type="hidden" name="filter_from" value="<?= siteEscape($from) ?>" />
        <input type="hidden" name="filter_to" value="<?= siteEscape($to) ?>" />
        <input type="hidden" name="filter_devise" value="<?= siteEscape($filterDevise) ?>" />
        <input type="hidden" name="filter_q" value="<?= siteEscape($filterSearch) ?>" />
        <div class="fin-amount-row">
          <div class="admin-field" style="margin:0">
            <label>Montant *</label>
            <input type="number" step="0.01" min="0.01" name="montant" required placeholder="0,00" inputmode="decimal" value="<?= $editMvt ? siteEscape((string)$editMvt['montant']) : '' ?>" />
          </div>
          <div class="admin-field" style="margin:0">
            <label>Devise</label>
            <select name="devise" required>
              <option value="USD"<?= (!$editMvt || ($editMvt['devise'] ?? '') === 'USD') ? ' selected' : '' ?>>USD</option>
              <option value="CDF"<?= $editMvt && ($editMvt['devise'] ?? '') === 'CDF' ? ' selected' : '' ?>>CDF</option>
            </select>
          </div>
        </div>

        <div class="admin-field fin-act-picker">
          <label>Poste / activité *</label>
          <select name="activity_id" id="finActivity" class="fin-act-select" required>
            <?= adminFinanceActivitySelectOptions($activities, $editMvt ? (int)($editMvt['activity_id'] ?? 0) : 0) ?>
          </select>
          <div class="fin-kind-tabs" id="finKindTabs"></div>
          <div id="finActPanels"></div>
          <p class="admin-field-hint">Choisissez le poste. En sortie : Bureau (loyer, courant…) ou Personnel (salaires, avances…).</p>
        </div>
        <div class="admin-field" id="finAutreWrap" style="display:none">
          <label>Préciser *</label>
          <input type="text" name="activity_autre" id="finAutre" placeholder="Ex. transport, location salle…" value="<?= $editMvt ? siteEscape((string)($editMvt['activity_autre'] ?? '')) : '' ?>" />
        </div>
        <div class="admin-field">
          <label>Dossier / installation</label>
          <select name="dossier_id" id="finDossier">
            <option value="0">— Aucun (opération générale) —</option>
            <?php
              $editDosId = $editMvt ? (int)($editMvt['dossier_id'] ?? 0) : $filterDossierId;
              $dossierIdsShown = [];
              foreach ($dossiersOuverts as $d):
                $dossierIdsShown[(int)$d['id']] = true;
            ?>
            <option value="<?= (int)$d['id'] ?>"<?= $editDosId === (int)$d['id'] ? ' selected' : '' ?>>
              <?= siteEscape($d['code'] . ' — ' . $d['titre'] . ($d['client_name'] !== '' ? ' (' . $d['client_name'] . ')' : '')) ?>
            </option>
            <?php endforeach; ?>
            <?php if ($editMvt && $editDosId > 0 && empty($dossierIdsShown[$editDosId])): ?>
            <option value="<?= $editDosId ?>" selected><?= siteEscape((string)($editMvt['dossier_code'] ?? 'Dossier #' . $editDosId)) ?></option>
            <?php endif; ?>
          </select>
          <p class="admin-field-hint">Rattachez l'encaissement ou l'achat au dossier pour suivre le solde de l'installation. <a href="?tab=finance_dossiers">Gérer les dossiers</a></p>
        </div>

        <div class="fin-composer-extra">
          <div class="admin-field">
            <label>Mode de paiement</label>
            <select name="mode_paiement">
              <?php foreach ($modes as $k => $l): ?>
              <option value="<?= siteEscape($k) ?>"<?= ($editMvt && ($editMvt['mode_paiement'] ?? '') === $k) || (!$editMvt && $k === 'especes') ? ' selected' : '' ?>><?= siteEscape($l) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="admin-field">
            <label>Tiers (qui paie / reçoit)</label>
            <input type="text" name="tiers" placeholder="Nom du client ou fournisseur" value="<?= $editMvt ? siteEscape((string)($editMvt['tiers'] ?? '')) : '' ?>" />
          </div>
          <div class="admin-field">
            <label>Date</label>
            <input type="date" name="date_ops" value="<?= siteEscape((string)($editMvt['date_ops'] ?? date('Y-m-d'))) ?>" />
          </div>
          <div class="admin-field">
            <label>Libellé</label>
            <input type="text" name="libelle" placeholder="Objet du mouvement" value="<?= $editMvt ? siteEscape((string)($editMvt['libelle'] ?? '')) : '' ?>" />
          </div>
        </div>
        <div class="fin-submit-row">
          <button type="submit" class="btn btn-primary" id="finSubmitBtn"><?= $editMvt ? 'Enregistrer les modifications' : 'Enregistrer l\'entrée' ?></button>
          <?php if (!$editMvt): ?>
          <label class="fin-check"><input type="checkbox" name="print_receipt" value="1" checked /> Imprimer le reçu</label>
          <?php endif; ?>
        </div>
      </form>
      <?php endif; ?>
    </div>
  </div>
  </div><!-- /#finComposerWrap -->

  <aside class="fin-side-rail" id="finSideRail" data-mode="auto" aria-label="Actions caisse">
    <button type="button" class="fin-side-rail-tab" id="finRailPeek" title="Actions caisse" aria-label="Actions caisse">⋮</button>
    <div class="fin-side-rail-panel">
      <button type="button" class="fin-side-rail-btn is-op" id="finRailShowOp" title="Nouvelle opération">+</button>
      <button type="button" class="fin-side-rail-btn is-close" id="finRailShowClose" title="Clôture de journée">◎</button>
      <button type="button" class="fin-side-rail-btn is-mode" id="finRailModeBtn" title="Mode affichage du bouton">Mode</button>
    </div>
  </aside>
  <script>
  (function(){
    var KEY = 'finCaisseRailMode';
    var rail = document.getElementById('finSideRail');
    var modeBtn = document.getElementById('finRailModeBtn');
    var opPanel = document.getElementById('finComposerWrap');
    var closePanel = document.getElementById('finClosePanel');
    var btnOp = document.getElementById('finBtnShowOp');
    var btnClose = document.getElementById('finBtnShowClose');
    var railOp = document.getElementById('finRailShowOp');
    var railClose = document.getElementById('finRailShowClose');

    function setMode(mode){
      mode = mode === 'pinned' ? 'pinned' : 'auto';
      if (rail) rail.setAttribute('data-mode', mode);
      try { localStorage.setItem(KEY, mode); } catch (e) {}
      if (modeBtn) {
        modeBtn.textContent = mode === 'pinned' ? 'Épinglé' : 'Auto';
        modeBtn.title = mode === 'pinned'
          ? 'Bouton toujours visible — cliquer pour masquer (survol)'
          : 'Bouton masqué — apparaît au survol — cliquer pour épingler';
      }
    }
    try { setMode(localStorage.getItem(KEY) || 'auto'); } catch (e) { setMode('auto'); }

    function showPanel(which){
      if (which === 'op' && opPanel) {
        opPanel.hidden = false;
        if (btnOp) btnOp.setAttribute('aria-expanded', 'true');
        opPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        var montant = opPanel.querySelector('input[name=montant]');
        if (montant) setTimeout(function(){ montant.focus(); }, 200);
      }
      if (which === 'close' && closePanel) {
        closePanel.hidden = false;
        if (btnClose) btnClose.setAttribute('aria-expanded', 'true');
        closePanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }
    function hidePanel(which){
      if (which === 'op' && opPanel) {
        opPanel.hidden = true;
        if (btnOp) btnOp.setAttribute('aria-expanded', 'false');
      }
      if (which === 'close' && closePanel) {
        closePanel.hidden = true;
        if (btnClose) btnClose.setAttribute('aria-expanded', 'false');
      }
    }
    function togglePanel(which){
      var el = which === 'op' ? opPanel : closePanel;
      if (!el) return;
      if (el.hidden) showPanel(which); else hidePanel(which);
    }

    if (btnOp) btnOp.addEventListener('click', function(){ togglePanel('op'); });
    if (btnClose) btnClose.addEventListener('click', function(){ togglePanel('close'); });
    if (railOp) railOp.addEventListener('click', function(){ showPanel('op'); });
    if (railClose) railClose.addEventListener('click', function(){ showPanel('close'); });
    if (modeBtn) modeBtn.addEventListener('click', function(){
      setMode((rail && rail.getAttribute('data-mode') === 'pinned') ? 'auto' : 'pinned');
    });
    document.querySelectorAll('[data-fin-hide]').forEach(function(b){
      b.addEventListener('click', function(){ hidePanel(b.getAttribute('data-fin-hide')); });
    });

    var msg = <?= json_encode($msg) ?>;
    if (msg === 'day_closed' || msg === 'day_closed_ecart' || msg === 'day_reopened') {
      showPanel('close');
    }
  })();
  </script>

  <?php if ($filterDevise === '' || $filterDevise === 'USD'): ?>
  <div class="fin-kpis" id="finSoldesKpisUsd">
    <?php adminFinanceKpi('Report USD', financeMoney($report['USD']), $report['USD'] >= 0 ? 'info' : 'bad', 'Avant le ' . siteEscape($from)); ?>
    <?php adminFinanceKpi('Entrées USD', financeMoney($totals['USD']['entrees']), 'in'); ?>
    <?php adminFinanceKpi('Sorties USD', financeMoney($totals['USD']['sorties']), 'out'); ?>
    <?php adminFinanceKpi('Solde réel USD', financeMoney($soldeRealUsd), $soldeRealUsd >= 0 ? 'ok' : 'bad', 'Report + période'); ?>
  </div>
  <?php endif; ?>
  <?php if ($filterDevise === '' || $filterDevise === 'CDF'): ?>
  <div class="fin-kpis" id="finSoldesKpisCdf">
    <?php adminFinanceKpi('Report CDF', financeMoney($report['CDF'], 'CDF'), $report['CDF'] >= 0 ? 'info' : 'bad', 'Avant le ' . siteEscape($from)); ?>
    <?php adminFinanceKpi('Entrées CDF', financeMoney($totals['CDF']['entrees'], 'CDF'), 'in'); ?>
    <?php adminFinanceKpi('Sorties CDF', financeMoney($totals['CDF']['sorties'], 'CDF'), 'out'); ?>
    <?php adminFinanceKpi('Solde réel CDF', financeMoney($soldeRealCdf, 'CDF'), $soldeRealCdf >= 0 ? 'ok' : 'bad', 'Report + période'); ?>
  </div>
  <?php endif; ?>
  <?php if ($msg === 'saved' || $msg === 'cancelled' || $msg === 'updated'): ?>
  <script>
  (function(){
    var el = document.getElementById('finSoldesKpisUsd') || document.getElementById('finSoldesKpisCdf') || document.getElementById('finSoldesFlash');
    if (el) { el.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
  })();
  </script>
  <?php endif; ?>

  <?php adminRenderFinanceSituation($situation, 'finance_caisse', $from, $to); ?>

  <?php
    $weekStart = financeWeekStart($today);
    $yearStart = date('Y-01-01');
    $actQs = $filterActivityId > 0 ? '&activity_id=' . $filterActivityId : '';
    $devQs = $filterDevise !== '' ? '&devise=' . urlencode($filterDevise) : '';
    $searchQs = $filterSearch !== '' ? '&q=' . urlencode($filterSearch) : '';
    $extraQs = $actQs . $devQs . $searchQs;
    $qsToday = 'tab=finance_caisse&from=' . urlencode($today) . '&to=' . urlencode($today) . $extraQs;
    $qsWeek = 'tab=finance_caisse&from=' . urlencode($weekStart) . '&to=' . urlencode($today) . $extraQs;
    $qsMonth = 'tab=finance_caisse&from=' . urlencode($monthStart) . '&to=' . urlencode($today) . $extraQs;
    $qsYear = 'tab=finance_caisse&from=' . urlencode($yearStart) . '&to=' . urlencode($today) . $extraQs;
    $pillOn = static function (string $f, string $t) use ($from, $to): string {
        return ($from === $f && $to === $t) ? ' is-on' : '';
    };
  ?>
  <div class="admin-card">
    <div class="admin-card-head">
      <div><h2><?= siteEscape($journalTitle) ?></h2>
        <p><?= siteEscape($from) ?><?= $from !== $to ? ' → ' . siteEscape($to) : '' ?>
          · tri : plus récent en haut
          <?php if ($filterActivity): ?>
          <span class="adm-badge ok" style="margin-left:6px"><?= siteEscape((string)$filterActivity['name']) ?></span>
          <?php endif; ?>
        </p>
      </div>
      <div class="fin-journal-tools">
        <div class="fin-pills">
          <a href="?<?= siteEscape($qsToday) ?>" class="fin-pill<?= $pillOn($today, $today) ?>">Aujourd'hui</a>
          <a href="?<?= siteEscape($qsWeek) ?>" class="fin-pill<?= $pillOn($weekStart, $today) ?>">Semaine</a>
          <a href="?<?= siteEscape($qsMonth) ?>" class="fin-pill<?= $pillOn($monthStart, $today) ?>">Mois</a>
          <a href="?<?= siteEscape($qsYear) ?>" class="fin-pill<?= $pillOn($yearStart, $today) ?>">Année</a>
          <?php if ($filterActivity): ?>
          <a href="?tab=finance_caisse&amp;from=<?= urlencode($from) ?>&amp;to=<?= urlencode($to) ?>" class="fin-pill">Tout voir</a>
          <?php endif; ?>
        </div>
        <form method="post" style="display:inline"><?= siteCsrfField() ?>
          <input type="hidden" name="action" value="fin_caisse_report_pdf" />
          <input type="hidden" name="from" value="<?= siteEscape($from) ?>" />
          <input type="hidden" name="to" value="<?= siteEscape($to) ?>" />
          <button type="submit" class="btn btn-primary btn-sm">PDF</button>
        </form>
        <form method="get" class="fin-range">
          <input type="hidden" name="tab" value="finance_caisse" />
          <?php if ($filterActivityId > 0): ?>
          <input type="hidden" name="activity_id" value="<?= (int)$filterActivityId ?>" />
          <?php endif; ?>
          <input type="date" name="from" value="<?= siteEscape($from) ?>" />
          <input type="date" name="to" value="<?= siteEscape($to) ?>" />
          <select name="devise" style="padding:7px 8px;border:1px solid var(--fin-line);border-radius:8px;font:inherit;font-size:.82rem;background:#fff">
            <option value="">Toutes devises</option>
            <option value="USD"<?= $filterDevise === 'USD' ? ' selected' : '' ?>>USD</option>
            <option value="CDF"<?= $filterDevise === 'CDF' ? ' selected' : '' ?>>CDF</option>
          </select>
          <input type="text" name="q" value="<?= siteEscape($filterSearch) ?>" placeholder="Rechercher (tiers, libellé, reçu…)" style="padding:7px 10px;border:1px solid var(--fin-line);border-radius:8px;font:inherit;font-size:.82rem;background:#fff;min-width:180px" />
          <button class="btn btn-ghost btn-sm">Rechercher</button>
        </form>
        <?php if ($filterDevise !== '' || $filterSearch !== ''): ?>
        <a href="?tab=finance_caisse&amp;from=<?= urlencode($from) ?>&amp;to=<?= urlencode($to) ?><?= $filterActivityId > 0 ? '&amp;activity_id=' . $filterActivityId : '' ?>" class="btn btn-ghost btn-sm" style="color:#b91c1c">✕ Effacer filtres</a>
        <?php endif; ?>
      </div>
    </div>
    <div class="admin-card-body flush">
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead><tr><th>Date ↓</th><th>Sens</th><th>Montant</th><th>Activité</th><th>Dossier</th><th>Tiers</th><th>Par</th><th>Reçu</th><th class="fin-col-actions">Actions</th></tr></thead>
          <tbody>
          <?php
            $showRepUsd = ($filterDevise === '' || $filterDevise === 'USD') && abs($report['USD']) > 0.009;
            $showRepCdf = ($filterDevise === '' || $filterDevise === 'CDF') && abs($report['CDF']) > 0.009;
          ?>
          <?php if ($showRepUsd || $showRepCdf): ?>
            <tr style="background:#f0f9ff;font-weight:600">
              <td colspan="2">Report (avant le <?= siteEscape($from) ?>)</td>
              <td class="<?= ($showRepUsd ? $report['USD'] : $report['CDF']) >= 0 ? 'fin-amt-in' : 'fin-amt-out' ?>">
                <?php if ($showRepUsd): ?><?= siteEscape(financeMoney($report['USD'])) ?> USD<?php endif; ?>
                <?php if ($showRepUsd && $showRepCdf): ?> · <?php endif; ?>
                <?php if ($showRepCdf): ?><?= siteEscape(financeMoney($report['CDF'], 'CDF')) ?><?php endif; ?>
              </td>
              <td colspan="6"></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($rows as $r):
            $act = financeActivityLabel($r, ['name' => (string)($r['activity_name'] ?? ''), 'is_autre' => (int)($r['is_autre'] ?? 0)]);
            $annule = ($r['statut'] ?? '') === 'annule';
            $kind = (string)($r['activity_kind'] ?? '');
            $canEdit = adminFinanceCaisseRowEditable($r, $closedDates, $uid, $isDir);
            $editQs = $caisseFilterQs . '&edit_id=' . (int)$r['id'];
            $isEditing = $editMvtId === (int)$r['id'];
          ?>
            <tr class="<?= $annule ? 'finance-row-annule' : '' ?><?= $isEditing ? ' fin-row-editing' : '' ?>">
              <td><?= siteEscape($r['date_ops']) ?></td>
              <td><span class="adm-badge <?= $r['sens'] === 'ENTREE' ? 'ok' : 'off' ?>"><?= $r['sens'] === 'ENTREE' ? 'Entrée' : 'Sortie' ?></span></td>
              <td class="<?= $r['sens'] === 'ENTREE' ? 'fin-amt-in' : 'fin-amt-out' ?>"><?= $r['sens'] === 'SORTIE' ? '− ' : '+ ' ?><?= siteEscape(financeMoney((float)$r['montant'], (string)$r['devise'])) ?></td>
              <td><?= siteEscape($act) ?><?php if ($kind === 'charge_bureau' || $kind === 'charge_personnel'): ?>
                <span class="fin-kind-tag <?= $kind === 'charge_bureau' ? 'is-bureau' : 'is-perso' ?>"><?= siteEscape(financeActivityKindLabel($kind)) ?></span>
              <?php endif; ?></td>
              <td>
                <?php if (!empty($r['dossier_id'])): ?>
                <a href="?tab=finance_dossiers&amp;id=<?= (int)$r['dossier_id'] ?>"><?= siteEscape((string)($r['dossier_code'] ?? '#' . $r['dossier_id'])) ?></a>
                <?php else: ?>—<?php endif; ?>
              </td>
              <td><?= siteEscape((string)($r['tiers'] ?? '')) ?></td>
              <td><?= siteEscape((string)($r['created_by_name'] ?? '—')) ?></td>
              <td>
                <?php if (!$annule): ?>
                <a href="?tab=finance_receipt&amp;id=<?= (int)$r['id'] ?>"><?= siteEscape($r['receipt_no']) ?></a>
                <?php else: ?>
                <s><?= siteEscape($r['receipt_no']) ?></s>
                <?php endif; ?>
              </td>
              <td class="fin-col-actions">
                <?php if ($canEdit): ?>
                <div class="fin-row-actions">
                  <a href="?<?= siteEscape($editQs) ?>" class="btn btn-ghost btn-sm fin-btn-edit" title="Modifier">Modifier</a>
                  <form method="post" onsubmit="return confirm('Supprimer ce mouvement ?\nIl sera annulé et retiré des soldes.');"><?= siteCsrfField() ?>
                    <input type="hidden" name="action" value="fin_caisse_cancel" />
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>" />
                    <input type="hidden" name="filter_from" value="<?= siteEscape($from) ?>" />
                    <input type="hidden" name="filter_to" value="<?= siteEscape($to) ?>" />
                    <input type="hidden" name="filter_devise" value="<?= siteEscape($filterDevise) ?>" />
                    <input type="hidden" name="filter_q" value="<?= siteEscape($filterSearch) ?>" />
                    <button type="submit" class="btn btn-ghost btn-sm fin-btn-del" title="Supprimer">Supprimer</button>
                  </form>
                </div>
                <?php elseif (!$annule): ?>
                <span class="adm-badge ok" title="Journée clôturée ou droits insuffisants">Verrouillé</span>
                <?php else: ?>
                <span class="adm-badge off">Annulé</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?>
            <tr><td colspan="9"><div class="fin-empty"><strong>Aucun mouvement</strong><span>Changez la période ou enregistrez une entrée / sortie.</span></div></td></tr>
          <?php endif; ?>
          </tbody>
          <tfoot>
            <tr style="background:#f8fafc;font-weight:700;border-top:2px solid var(--fin-line)">
              <td colspan="2">Solde en caisse</td>
              <td>
                <?php if ($filterDevise === '' || $filterDevise === 'USD'): ?>
                <span class="<?= $soldeRealUsd >= 0 ? 'fin-amt-in' : 'fin-amt-out' ?>"><?= siteEscape(financeMoney($soldeRealUsd)) ?> USD</span>
                <?php endif; ?>
                <?php if ($filterDevise === ''): ?> · <?php endif; ?>
                <?php if ($filterDevise === '' || $filterDevise === 'CDF'): ?>
                <span class="<?= $soldeRealCdf >= 0 ? 'fin-amt-in' : 'fin-amt-out' ?>"><?= siteEscape(financeMoney($soldeRealCdf, 'CDF')) ?></span>
                <?php endif; ?>
              </td>
              <td colspan="6"></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>

  <div class="admin-card">
    <div class="admin-card-head">
      <div><h2>Historique des clôtures</h2><p>Chaque journée clôturée avec ses soldes figés</p></div>
    </div>
    <div class="admin-card-body flush">
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>À avoir USD</th>
              <th>Compté USD</th>
              <th>Écart USD</th>
              <th>Écart CDF</th>
              <th>Mvt</th>
              <th>Par</th>
              <th>Statut</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($clotures as $c):
            $cDate = (string)$c['date_ops'];
            $isClosed = ($c['statut'] ?? '') === 'cloture';
            $eUsd = (float)($c['ecart_usd'] ?? 0);
            $eCdf = (float)($c['ecart_cdf'] ?? 0);
            $labUsd = financeEcartLabel($eUsd);
            $labCdf = financeEcartLabel($eCdf);
          ?>
            <tr>
              <td><strong><?= siteEscape($cDate) ?></strong></td>
              <td><?= siteEscape(financeMoney((float)($c['theorique_usd'] ?? $c['solde_usd'] ?? 0))) ?></td>
              <td><?= siteEscape(financeMoney((float)($c['comptage_usd'] ?? 0))) ?></td>
              <td>
                <span class="adm-badge <?= $labUsd === 'Exact' ? 'ok' : 'off' ?>"><?= siteEscape($labUsd) ?></span>
                <?= siteEscape(($eUsd > 0 ? '+' : '') . financeMoney($eUsd)) ?>
              </td>
              <td>
                <span class="adm-badge <?= $labCdf === 'Exact' ? 'ok' : 'off' ?>"><?= siteEscape($labCdf) ?></span>
                <?= siteEscape(($eCdf > 0 ? '+' : '') . financeMoney($eCdf, 'CDF')) ?>
              </td>
              <td><?= (int)$c['nb_mouvements'] ?></td>
              <td><?= siteEscape((string)($c['closed_by_name'] ?? '—')) ?><br><small><?= siteEscape((string)($c['closed_at'] ?? '')) ?></small></td>
              <td><span class="adm-badge <?= $isClosed ? 'ok' : 'off' ?>"><?= $isClosed ? 'Clôturée' : 'Rouverte' ?></span></td>
              <td style="white-space:nowrap">
                <a href="?tab=finance_caisse&amp;from=<?= urlencode($cDate) ?>&amp;to=<?= urlencode($cDate) ?>" class="btn btn-ghost btn-sm">Voir</a>
                <form method="post" style="display:inline"><?= siteCsrfField() ?>
                  <input type="hidden" name="action" value="fin_caisse_report_pdf" />
                  <input type="hidden" name="from" value="<?= siteEscape($cDate) ?>" />
                  <input type="hidden" name="to" value="<?= siteEscape($cDate) ?>" />
                  <button type="submit" class="btn btn-ghost btn-sm">PDF</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$clotures): ?>
            <tr><td colspan="9"><div class="fin-empty"><strong>Aucune clôture</strong><span>En fin de journée, comptez l'argent puis cliquez sur « Clôturer la journée ».</span></div></td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <script>
  (function(){
    var composer = document.getElementById('finComposer');
    var sensInput = document.getElementById('finSens');
    var submitBtn = document.getElementById('finSubmitBtn');
    var act = document.getElementById('finActivity');
    var autreWrap = document.getElementById('finAutreWrap');
    var autre = document.getElementById('finAutre');
    var tabs = document.getElementById('finKindTabs');
    var panels = document.getElementById('finActPanels');
    var labels = {revenu:'Recettes', charge_bureau:'Bureau', charge_personnel:'Personnel', autre:'Autre'};
    var groups = {};
    for (var i = 0; i < act.options.length; i++) {
      var o = act.options[i];
      if (!o.value) continue;
      var k = o.getAttribute('data-kind') || 'revenu';
      if (!groups[k]) groups[k] = [];
      groups[k].push(o);
    }
    function kindsForSens(s){
      return s === 'SORTIE' ? ['charge_bureau','charge_personnel','autre'] : ['revenu','autre'];
    }
    function buildPicker(){
      tabs.innerHTML = '';
      panels.innerHTML = '';
      Object.keys(labels).forEach(function(kind){
        if (!groups[kind] || !groups[kind].length) return;
        var tab = document.createElement('button');
        tab.type = 'button';
        tab.className = 'fin-kind-tab';
        tab.setAttribute('data-kind', kind);
        tab.textContent = labels[kind];
        tabs.appendChild(tab);
        var grid = document.createElement('div');
        grid.className = 'fin-act-grid';
        grid.setAttribute('data-kind-panel', kind);
        groups[kind].forEach(function(opt){
          var chip = document.createElement('button');
          chip.type = 'button';
          chip.className = 'fin-act-chip';
          chip.setAttribute('data-id', opt.value);
          chip.setAttribute('data-kind', kind);
          chip.setAttribute('data-autre', opt.getAttribute('data-autre') || '0');
          chip.textContent = opt.text;
          grid.appendChild(chip);
        });
        panels.appendChild(grid);
      });
    }
    function syncAutre(){
      var opt = act.options[act.selectedIndex];
      var isAutre = opt && opt.getAttribute('data-autre') === '1';
      autreWrap.style.display = isAutre ? '' : 'none';
      autre.required = !!isAutre;
    }
    function showKind(kind){
      tabs.querySelectorAll('.fin-kind-tab').forEach(function(t){
        t.classList.toggle('is-active', t.getAttribute('data-kind') === kind);
      });
      panels.querySelectorAll('.fin-act-grid').forEach(function(g){
        g.hidden = g.getAttribute('data-kind-panel') !== kind;
      });
    }
    function markChip(){
      var id = act.value;
      panels.querySelectorAll('.fin-act-chip').forEach(function(c){
        c.classList.toggle('is-active', c.getAttribute('data-id') === id);
      });
    }
    function applySens(s){
      sensInput.value = s;
      composer.classList.toggle('is-sortie', s === 'SORTIE');
      composer.classList.toggle('is-entree', s === 'ENTREE');
      submitBtn.textContent = s === 'SORTIE' ? 'Enregistrer la sortie' : 'Enregistrer l\'entrée';
      document.querySelectorAll('[data-sens]').forEach(function(b){
        b.classList.toggle('is-active', b.getAttribute('data-sens') === s);
      });
      var allowed = kindsForSens(s);
      tabs.querySelectorAll('.fin-kind-tab').forEach(function(t){
        t.hidden = allowed.indexOf(t.getAttribute('data-kind')) < 0;
      });
      var cur = act.options[act.selectedIndex];
      var curKind = cur ? (cur.getAttribute('data-kind') || 'revenu') : 'revenu';
      if (allowed.indexOf(curKind) < 0) {
        var first = groups[allowed[0]] && groups[allowed[0]][0];
        if (first) act.value = first.value;
        curKind = allowed[0];
      }
      showKind(curKind);
      markChip();
      syncAutre();
    }
    buildPicker();
    tabs.addEventListener('click', function(e){
      var t = e.target.closest('.fin-kind-tab');
      if (!t) return;
      showKind(t.getAttribute('data-kind'));
    });
    panels.addEventListener('click', function(e){
      var c = e.target.closest('.fin-act-chip');
      if (!c) return;
      act.value = c.getAttribute('data-id');
      markChip();
      syncAutre();
    });
    document.querySelectorAll('[data-sens]').forEach(function(btn){
      btn.addEventListener('click', function(){ applySens(btn.getAttribute('data-sens')); });
    });
    applySens(<?= json_encode((string)($editMvt['sens'] ?? 'ENTREE')) ?>);
  })();
  </script>
  <?php if ($openComposer): ?>
  <script>
  (function(){
    var wrap = document.getElementById('finComposerWrap');
    if (wrap) {
      wrap.hidden = false;
      wrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  })();
  </script>
  <?php endif; ?>
<?php
}

function adminRenderFinanceDossiers(PDO $db): void
{
    if (!adminFinanceCanCaisse()) {
        echo '<div class="admin-alert err">Accès refusé.</div>';
        return;
    }
    $types = financeDossierTypeLabels();
    $statuts = financeDossierStatutLabels();
    $activities = financeListActivities($db, true);
    $filterStatut = trim((string)($_GET['statut'] ?? 'ouvert'));
    if ($filterStatut === '') {
        $filterStatut = 'ouvert';
    }
    $filterActivityId = (int)($_GET['activity_id'] ?? 0);
    $filterType = trim((string)($_GET['type'] ?? 'tous'));
    if ($filterType === '') {
        $filterType = 'tous';
    }
    $today = date('Y-m-d');
    $filterFrom = trim((string)($_GET['from'] ?? date('Y-m-01')));
    $filterTo = trim((string)($_GET['to'] ?? $today));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterFrom)) {
        $filterFrom = date('Y-m-01');
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterTo)) {
        $filterTo = $today;
    }
    if ($filterFrom > $filterTo) {
        [$filterFrom, $filterTo] = [$filterTo, $filterFrom];
    }
    $selectedId = (int)($_GET['id'] ?? 0);
    $editId = (int)($_GET['edit'] ?? 0);
    $viewActId = (int)($_GET['view_activity'] ?? 0);
    $dossiers = financeListDossiers(
        $db,
        $filterStatut === 'tous' ? null : $filterStatut,
        150,
        $filterActivityId > 0 ? $filterActivityId : null,
        $filterType === 'tous' ? null : $filterType,
        $filterFrom,
        $filterTo
    );
    $byActivity = financeCostsByActivityFromDossiers(
        $db,
        null,
        $filterActivityId > 0 ? $filterActivityId : null,
        $filterType === 'tous' ? null : $filterType,
        $filterFrom,
        $filterTo
    );
    $selected = $selectedId > 0 ? financeGetDossier($db, $selectedId) : null;
    $edit = $editId > 0 ? financeGetDossier($db, $editId) : null;
    $ops = $selected ? financeListDossierMouvements($db, $selectedId, $filterFrom, $filterTo) : [];
    // KPIs dossier = solde réel cumulé (toutes dates), pas limité au filtre période
    $tot = $selected ? financeDossierTotals($db, $selectedId) : null;
    $msg = (string)($_GET['msg'] ?? '');
    $viewActBlock = null;
    if ($viewActId > 0) {
        foreach ($byActivity as $block) {
            if ((int)($block['activity']['id'] ?? 0) === $viewActId) {
                $viewActBlock = $block;
                break;
            }
        }
    }
    $filterQs = http_build_query(array_filter([
        'tab' => 'finance_dossiers',
        'statut' => $filterStatut,
        'activity_id' => $filterActivityId ?: null,
        'type' => $filterType !== 'tous' ? $filterType : null,
        'from' => $filterFrom,
        'to' => $filterTo,
    ], static fn($v) => $v !== null && $v !== ''));
?>
  <?php if ($msg === 'saved'): ?>
  <div class="admin-alert ok" id="finSoldesFlash">Dossier enregistré.</div>
  <?php elseif ($msg === 'encaissement'): ?>
  <div class="admin-alert ok" id="finSoldesFlash">Encaissement enregistré — soldes caisse et dossier mis à jour.</div>
  <?php elseif ($msg === 'achat'): ?>
  <div class="admin-alert ok" id="finSoldesFlash">Achat enregistré — soldes caisse et dossier mis à jour.</div>
  <?php endif; ?>

  <div class="admin-card">
    <div class="admin-card-head">
      <div>
        <h2>Rapports &amp; filtres</h2>
        <p>Période, activité, type, statut — export PDF</p>
      </div>
      <form method="post" style="display:inline"><?= siteCsrfField() ?>
        <input type="hidden" name="action" value="fin_dossier_report_pdf" />
        <input type="hidden" name="kind" value="synthese" />
        <input type="hidden" name="from" value="<?= siteEscape($filterFrom) ?>" />
        <input type="hidden" name="to" value="<?= siteEscape($filterTo) ?>" />
        <input type="hidden" name="statut" value="<?= siteEscape($filterStatut) ?>" />
        <input type="hidden" name="activity_id" value="<?= (int)$filterActivityId ?>" />
        <input type="hidden" name="type" value="<?= siteEscape($filterType) ?>" />
        <button type="submit" class="btn btn-primary btn-sm">Exporter PDF (synthèse)</button>
      </form>
    </div>
    <div class="admin-card-body">
      <form method="get" class="admin-form">
        <input type="hidden" name="tab" value="finance_dossiers" />
        <div class="admin-grid-2">
          <div class="admin-field">
            <label>Du</label>
            <input type="date" name="from" value="<?= siteEscape($filterFrom) ?>" />
          </div>
          <div class="admin-field">
            <label>Au</label>
            <input type="date" name="to" value="<?= siteEscape($filterTo) ?>" />
          </div>
          <div class="admin-field">
            <label>Activité</label>
            <select name="activity_id">
              <option value="0">Toutes</option>
              <?php foreach ($activities as $a): ?>
              <option value="<?= (int)$a['id'] ?>"<?= $filterActivityId === (int)$a['id'] ? ' selected' : '' ?>><?= siteEscape($a['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="admin-field">
            <label>Type de dossier</label>
            <select name="type">
              <option value="tous"<?= $filterType === 'tous' ? ' selected' : '' ?>>Tous</option>
              <?php foreach ($types as $k => $l): ?>
              <option value="<?= siteEscape($k) ?>"<?= $filterType === $k ? ' selected' : '' ?>><?= siteEscape($l) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="admin-field">
            <label>Statut</label>
            <select name="statut">
              <option value="ouvert"<?= $filterStatut === 'ouvert' ? ' selected' : '' ?>>Ouverts</option>
              <option value="termine"<?= $filterStatut === 'termine' ? ' selected' : '' ?>>Terminés</option>
              <option value="tous"<?= $filterStatut === 'tous' ? ' selected' : '' ?>>Tous</option>
              <option value="annule"<?= $filterStatut === 'annule' ? ' selected' : '' ?>>Annulés</option>
            </select>
          </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
          <button type="submit" class="btn btn-primary btn-sm">Appliquer les filtres</button>
          <a href="?tab=finance_dossiers&amp;from=<?= urlencode($today) ?>&amp;to=<?= urlencode($today) ?>&amp;statut=tous" class="btn btn-ghost btn-sm">Aujourd'hui</a>
          <a href="?tab=finance_dossiers&amp;from=<?= urlencode(date('Y-m-01')) ?>&amp;to=<?= urlencode($today) ?>&amp;statut=tous" class="btn btn-ghost btn-sm">Ce mois</a>
          <a href="?tab=finance_dossiers&amp;from=<?= urlencode(date('Y-01-01')) ?>&amp;to=<?= urlencode($today) ?>&amp;statut=tous" class="btn btn-ghost btn-sm">Cette année</a>
        </div>
      </form>
      <p class="admin-field-hint" style="margin-top:10px">
        Période active : <strong><?= siteEscape($filterFrom) ?></strong> → <strong><?= siteEscape($filterTo) ?></strong>
        — les totaux encaissé / coûts portent sur les mouvements de cette période.
      </p>
    </div>
  </div>

  <div class="admin-card">
    <div class="admin-card-head">
      <div>
        <h2>Coûts par activité</h2>
        <p>Chaque dossier est rattaché à une activité — coût réel et charge à anticiper</p>
      </div>
    </div>
    <div class="admin-card-body flush">
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Activité</th>
              <th>Dossiers</th>
              <th>Ouverts</th>
              <th>Encaissé USD</th>
              <th>Coût (achats) USD</th>
              <th>Solde USD</th>
              <th>Coût moyen / dossier</th>
              <th>Charge ouverte estimée</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($byActivity as $block):
            $aid = (int)($block['activity']['id'] ?? 0);
          ?>
            <tr<?= $viewActId === $aid && $aid > 0 ? ' style="background:#eff6ff"' : '' ?>>
              <td><strong><?= siteEscape((string)$block['activity']['name']) ?></strong></td>
              <td><?= (int)$block['nb_dossiers'] ?></td>
              <td><?= (int)$block['nb_ouverts'] ?></td>
              <td><?= siteEscape(financeMoney((float)$block['encaissed_usd'])) ?></td>
              <td class="fin-amt-out"><?= siteEscape(financeMoney((float)$block['achats_usd'])) ?></td>
              <td class="<?= (float)$block['solde_usd'] >= 0 ? 'fin-amt-in' : 'fin-amt-out' ?>"><strong><?= siteEscape(financeMoney((float)$block['solde_usd'])) ?></strong></td>
              <td><?= siteEscape(financeMoney((float)$block['cout_moyen_usd'])) ?></td>
              <td>
                <?php if ((int)$block['nb_ouverts'] > 0): ?>
                <span class="adm-badge off"><?= siteEscape(financeMoney((float)$block['charge_ouverte_estimee_usd'])) ?></span>
                <?php else: ?>—<?php endif; ?>
              </td>
              <td>
                <?php if ($aid > 0): ?>
                <a href="?tab=finance_dossiers&amp;view_activity=<?= $aid ?>&amp;activity_id=<?= $aid ?>&amp;statut=tous&amp;from=<?= urlencode($filterFrom) ?>&amp;to=<?= urlencode($filterTo) ?>&amp;type=<?= urlencode($filterType) ?>" class="btn btn-ghost btn-sm">Détail</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$byActivity): ?>
            <tr><td colspan="9"><div class="fin-empty"><strong>Pas encore de dossier</strong><span>Créez un dossier rattaché à une activité (caméras, IM-SYSTEM…).</span></div></td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
      <p style="padding:10px 14px;margin:0;color:var(--adm-muted);font-size:.85rem">
        <strong>Charge ouverte estimée</strong> = nombre de dossiers ouverts × coût moyen historique des dossiers de cette activité.
        Utile pour anticiper les achats encore à venir.
      </p>
    </div>
  </div>

  <?php if ($viewActBlock): ?>
  <div class="admin-card">
    <div class="admin-card-head">
      <div>
        <h2>Dossiers — <?= siteEscape((string)$viewActBlock['activity']['name']) ?></h2>
        <p>Coût total achats <?= siteEscape(financeMoney((float)$viewActBlock['achats_usd'])) ?> · moyenne <?= siteEscape(financeMoney((float)$viewActBlock['cout_moyen_usd'])) ?> / dossier</p>
      </div>
      <a href="?tab=finance_dossiers&amp;statut=<?= urlencode($filterStatut) ?>" class="btn btn-ghost btn-sm">Fermer détail</a>
    </div>
    <div class="admin-card-body flush">
      <table class="admin-table">
        <thead><tr><th>Code</th><th>Dossier</th><th>Encaissé</th><th>Achats (coût)</th><th>Solde</th><th>Statut</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($viewActBlock['dossiers'] as $d): ?>
          <tr>
            <td><?= siteEscape($d['code']) ?></td>
            <td><?= siteEscape($d['titre']) ?><?php if ($d['client_name'] !== ''): ?><br><small><?= siteEscape($d['client_name']) ?></small><?php endif; ?></td>
            <td><?= siteEscape(financeMoney((float)$d['encaissed_usd'])) ?></td>
            <td class="fin-amt-out"><?= siteEscape(financeMoney((float)$d['achats_usd'])) ?></td>
            <td><strong><?= siteEscape(financeMoney((float)$d['solde_usd'])) ?></strong></td>
            <td><span class="adm-badge <?= ($d['statut'] ?? '') === 'ouvert' ? 'ok' : 'off' ?>"><?= siteEscape($statuts[$d['statut']] ?? $d['statut']) ?></span></td>
            <td><a href="?tab=finance_dossiers&amp;id=<?= (int)$d['id'] ?>" class="btn btn-ghost btn-sm">Voir</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <?php
    $openDossierForm = (bool)$edit;
    adminFinanceSaisieBar([
        ['id' => 'finSaisieDossier', 'label' => $edit ? 'Modifier le dossier' : 'Nouveau dossier', 'open' => $openDossierForm],
    ], 'Liste et soldes en priorité — saisie à la demande');
    adminFinanceSaisiePanelStart('finSaisieDossier', $openDossierForm);
  ?>
  <div class="admin-card">
    <div class="admin-card-head">
      <div>
        <h2><?= $edit ? 'Modifier le dossier' : 'Nouveau dossier / installation' ?></h2>
        <p>Obligatoire : rattacher à une activité pour suivre les coûts</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <?= adminFinanceSaisieHideBtn('finSaisieDossier') ?>
        <?php if ($edit): ?>
        <a href="?tab=finance_dossiers" class="btn btn-ghost btn-sm">Annuler</a>
        <?php endif; ?>
      </div>
    </div>
    <div class="admin-card-body">
      <form method="post" class="admin-form">
        <?= siteCsrfField() ?>
        <input type="hidden" name="action" value="fin_dossier_save" />
        <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>" />
        <div class="admin-grid-2">
          <div class="admin-field">
            <label>Activité *</label>
            <select name="activity_id" required>
              <option value="">— Choisir l'activité —</option>
              <?php foreach ($activities as $a): ?>
              <option value="<?= (int)$a['id'] ?>"<?= (int)($edit['activity_id'] ?? $filterActivityId) === (int)$a['id'] ? ' selected' : '' ?>><?= siteEscape($a['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="admin-field">
            <label>Type</label>
            <select name="type_dossier">
              <?php foreach ($types as $k => $l): ?>
              <option value="<?= siteEscape($k) ?>"<?= (($edit['type_dossier'] ?? '') === $k) ? ' selected' : '' ?>><?= siteEscape($l) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="admin-field">
            <label>Titre *</label>
            <input name="titre" required maxlength="190" value="<?= siteEscape((string)($edit['titre'] ?? '')) ?>" placeholder="Ex. Installation caméras — Hôtel Karibu" />
          </div>
          <div class="admin-field">
            <label>Client</label>
            <input name="client_name" maxlength="190" value="<?= siteEscape((string)($edit['client_name'] ?? '')) ?>" placeholder="Nom du client" />
          </div>
          <div class="admin-field">
            <label>Devise devis</label>
            <select name="devise">
              <option value="USD"<?= (($edit['devise'] ?? 'USD') === 'USD') ? ' selected' : '' ?>>USD</option>
              <option value="CDF"<?= (($edit['devise'] ?? '') === 'CDF') ? ' selected' : '' ?>>CDF</option>
            </select>
          </div>
          <div class="admin-field">
            <label>Montant devis (optionnel)</label>
            <input type="number" step="0.01" min="0" name="montant_devis" value="<?= siteEscape((string)($edit['montant_devis'] ?? '')) ?>" placeholder="0,00" />
          </div>
          <?php if ($edit): ?>
          <div class="admin-field">
            <label>Statut</label>
            <select name="statut">
              <?php foreach ($statuts as $k => $l): ?>
              <option value="<?= siteEscape($k) ?>"<?= (($edit['statut'] ?? '') === $k) ? ' selected' : '' ?>><?= siteEscape($l) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php else: ?>
          <input type="hidden" name="statut" value="ouvert" />
          <?php endif; ?>
          <div class="admin-field" style="grid-column:1/-1">
            <label>Notes</label>
            <input name="notes" maxlength="500" value="<?= siteEscape((string)($edit['notes'] ?? '')) ?>" placeholder="Référence devis, adresse chantier…" />
          </div>
        </div>
        <button type="submit" class="btn btn-primary"><?= $edit ? 'Enregistrer' : 'Créer le dossier' ?></button>
      </form>
    </div>
  </div>
  <?php adminFinanceSaisiePanelEnd(); ?>

  <div class="admin-card">
    <div class="admin-card-head">
      <div><h2>Liste des dossiers</h2><p>Solde = encaissé − achats (coût du dossier)</p></div>
      <form method="post" style="display:inline"><?= siteCsrfField() ?>
        <input type="hidden" name="action" value="fin_dossier_report_pdf" />
        <input type="hidden" name="kind" value="synthese" />
        <input type="hidden" name="from" value="<?= siteEscape($filterFrom) ?>" />
        <input type="hidden" name="to" value="<?= siteEscape($filterTo) ?>" />
        <input type="hidden" name="statut" value="<?= siteEscape($filterStatut) ?>" />
        <input type="hidden" name="activity_id" value="<?= (int)$filterActivityId ?>" />
        <input type="hidden" name="type" value="<?= siteEscape($filterType) ?>" />
        <button type="submit" class="btn btn-ghost btn-sm">PDF liste</button>
      </form>
    </div>
    <div class="admin-card-body flush">
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Code</th>
              <th>Dossier</th>
              <th>Activité</th>
              <th>Type</th>
              <th>Encaissé USD</th>
              <th>Coût (achats)</th>
              <th>Solde USD</th>
              <th>Statut</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($dossiers as $d):
            $sid = (int)$d['id'];
            $solde = (float)$d['solde_usd'];
          ?>
            <tr<?= $selectedId === $sid ? ' style="background:#eff6ff"' : '' ?>>
              <td><strong><?= siteEscape($d['code']) ?></strong></td>
              <td>
                <?= siteEscape($d['titre']) ?>
                <?php if ($d['client_name'] !== ''): ?><br><small><?= siteEscape($d['client_name']) ?></small><?php endif; ?>
              </td>
              <td><?= siteEscape((string)($d['activity_name'] ?? '—')) ?></td>
              <td><?= siteEscape($types[$d['type_dossier']] ?? $d['type_dossier']) ?></td>
              <td><?= siteEscape(financeMoney((float)$d['encaissed_usd'])) ?></td>
              <td class="fin-amt-out"><?= siteEscape(financeMoney((float)$d['achats_usd'])) ?></td>
              <td><strong class="<?= $solde >= 0 ? 'fin-amt-in' : 'fin-amt-out' ?>"><?= siteEscape(financeMoney($solde)) ?></strong></td>
              <td><span class="adm-badge <?= ($d['statut'] ?? '') === 'ouvert' ? 'ok' : 'off' ?>"><?= siteEscape($statuts[$d['statut']] ?? $d['statut']) ?></span></td>
              <td style="white-space:nowrap">
                <a href="?<?= siteEscape($filterQs) ?>&amp;id=<?= $sid ?>" class="btn btn-ghost btn-sm">Voir</a>
                <a href="?tab=finance_dossiers&amp;edit=<?= $sid ?>" class="btn btn-ghost btn-sm">Édit.</a>
                <form method="post" style="display:inline"><?= siteCsrfField() ?>
                  <input type="hidden" name="action" value="fin_dossier_report_pdf" />
                  <input type="hidden" name="kind" value="detail" />
                  <input type="hidden" name="dossier_id" value="<?= $sid ?>" />
                  <input type="hidden" name="from" value="<?= siteEscape($filterFrom) ?>" />
                  <input type="hidden" name="to" value="<?= siteEscape($filterTo) ?>" />
                  <button type="submit" class="btn btn-ghost btn-sm">PDF</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$dossiers): ?>
            <tr><td colspan="9"><div class="fin-empty"><strong>Aucun dossier</strong><span>Modifiez les filtres ou créez une installation rattachée à une activité.</span></div></td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <?php if ($selected && $tot):
    $typeLabel = $types[$selected['type_dossier']] ?? $selected['type_dossier'];
    $modes = financeModeLabels();
    $dossierOpen = ($selected['statut'] ?? '') === 'ouvert';
    $defaultAct = (int)($selected['activity_id'] ?? 0);
  ?>
  <div class="admin-card" id="fin-dossier-detail">
    <div class="admin-card-head">
      <div>
        <h2><?= siteEscape($selected['code']) ?> — <?= siteEscape($selected['titre']) ?></h2>
        <p>
          Activité : <strong><?= siteEscape((string)($selected['activity_name'] ?? '—')) ?></strong>
          · <?= siteEscape($typeLabel) ?>
          <?= $selected['client_name'] !== '' ? ' · ' . siteEscape($selected['client_name']) : '' ?>
        </p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <form method="post" style="display:inline"><?= siteCsrfField() ?>
          <input type="hidden" name="action" value="fin_dossier_report_pdf" />
          <input type="hidden" name="kind" value="detail" />
          <input type="hidden" name="dossier_id" value="<?= (int)$selected['id'] ?>" />
          <input type="hidden" name="from" value="<?= siteEscape($filterFrom) ?>" />
          <input type="hidden" name="to" value="<?= siteEscape($filterTo) ?>" />
          <button type="submit" class="btn btn-primary btn-sm">PDF du dossier</button>
        </form>
        <?php if ($dossierOpen): ?>
        <form method="post" style="display:inline" onsubmit="return confirm('Marquer ce dossier comme terminé ?');"><?= siteCsrfField() ?>
          <input type="hidden" name="action" value="fin_dossier_status" />
          <input type="hidden" name="id" value="<?= (int)$selected['id'] ?>" />
          <input type="hidden" name="statut" value="termine" />
          <button class="btn btn-ghost btn-sm">Terminer</button>
        </form>
        <?php else: ?>
        <form method="post" style="display:inline"><?= siteCsrfField() ?>
          <input type="hidden" name="action" value="fin_dossier_status" />
          <input type="hidden" name="id" value="<?= (int)$selected['id'] ?>" />
          <input type="hidden" name="statut" value="ouvert" />
          <button class="btn btn-ghost btn-sm">Rouvrir</button>
        </form>
        <?php endif; ?>
        <a href="?<?= siteEscape($filterQs) ?>" class="btn btn-ghost btn-sm">Fermer</a>
      </div>
    </div>
    <div class="admin-card-body">
      <div class="fin-kpis" style="margin-bottom:14px">
        <?php adminFinanceKpi('Encaissé USD', financeMoney($tot['USD']['entrees']), 'in'); ?>
        <?php adminFinanceKpi('Achats USD', financeMoney($tot['USD']['sorties']), 'out'); ?>
        <?php adminFinanceKpi('Solde USD', financeMoney($tot['USD']['solde']), $tot['USD']['solde'] >= 0 ? 'ok' : 'bad'); ?>
        <?php adminFinanceKpi('Solde CDF', financeMoney($tot['CDF']['solde'], 'CDF'), 'info'); ?>
      </div>
      <?php if (!empty($selected['montant_devis'])): ?>
      <p style="margin:0 0 12px;color:var(--adm-muted);font-size:.9rem">
        Devis : <?= siteEscape(financeMoney((float)$selected['montant_devis'], (string)$selected['devise'])) ?>
        — Encaissé : <?= siteEscape(financeMoney($tot[(string)$selected['devise']]['entrees'] ?? $tot['USD']['entrees'], (string)$selected['devise'])) ?>
        — Reste client : <?= siteEscape(financeMoney(max(0, (float)$selected['montant_devis'] - ($tot[(string)$selected['devise']]['entrees'] ?? 0)), (string)$selected['devise'])) ?>
      </p>
      <?php endif; ?>

      <?php if ($dossierOpen): ?>
      <?php
        $openEnc = ($msg === 'encaissement');
        $openAchat = ($msg === 'achat');
        adminFinanceSaisieBar([
            ['id' => 'finSaisieEnc', 'label' => 'Encaissement client', 'open' => $openEnc, 'class' => 'btn btn-primary btn-sm'],
            ['id' => 'finSaisieAchat', 'label' => 'Achat / dépense', 'open' => $openAchat, 'class' => 'btn btn-ghost btn-sm'],
        ], 'Mouvements du dossier — saisie à la demande');
      ?>
      <div class="admin-grid-2" style="gap:16px;margin-bottom:20px;align-items:start">
        <?php adminFinanceSaisiePanelStart('finSaisieEnc', $openEnc); ?>
        <div class="admin-card" style="margin:0;border:1px solid #bbf7d0;background:#f0fdf4">
          <div class="admin-card-head" style="padding:12px 14px">
            <div><h2 style="font-size:1rem;margin:0">Encaissement client</h2><p style="margin:4px 0 0">Crée une <strong>entrée</strong> en caisse automatiquement</p></div>
            <?= adminFinanceSaisieHideBtn('finSaisieEnc') ?>
          </div>
          <div class="admin-card-body" style="padding:14px">
            <form method="post" class="admin-form">
              <?= siteCsrfField() ?>
              <input type="hidden" name="action" value="fin_dossier_encaissement" />
              <input type="hidden" name="dossier_id" value="<?= (int)$selected['id'] ?>" />
              <input type="hidden" name="filter_from" value="<?= siteEscape($filterFrom) ?>" />
              <input type="hidden" name="filter_to" value="<?= siteEscape($filterTo) ?>" />
              <div class="admin-field">
                <label>Montant *</label>
                <input type="number" step="0.01" min="0.01" name="montant" required placeholder="0,00" />
              </div>
              <div class="admin-grid-2">
                <div class="admin-field">
                  <label>Devise</label>
                  <select name="devise">
                    <option value="USD"<?= ($selected['devise'] ?? '') === 'USD' ? ' selected' : '' ?>>USD</option>
                    <option value="CDF"<?= ($selected['devise'] ?? '') === 'CDF' ? ' selected' : '' ?>>CDF</option>
                  </select>
                </div>
                <div class="admin-field">
                  <label>Date</label>
                  <input type="date" name="date_ops" value="<?= siteEscape(date('Y-m-d')) ?>" />
                </div>
                <div class="admin-field">
                  <label>Mode</label>
                  <select name="mode_paiement">
                    <?php foreach ($modes as $k => $l): ?>
                    <option value="<?= siteEscape($k) ?>"><?= siteEscape($l) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="admin-field">
                  <label>Qui paie</label>
                  <input name="tiers" value="<?= siteEscape((string)($selected['client_name'] ?? '')) ?>" placeholder="Client" />
                </div>
              </div>
              <div class="admin-field">
                <label>Libellé</label>
                <input name="libelle" placeholder="Ex. Acompte 50 %, solde final…" />
              </div>
              <div class="admin-field">
                <label>Activité</label>
                <select name="activity_id">
                  <?php foreach ($activities as $a): ?>
                  <option value="<?= (int)$a['id'] ?>"<?= $defaultAct === (int)$a['id'] ? ' selected' : '' ?>><?= siteEscape($a['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <button type="submit" class="btn btn-primary">Enregistrer l'encaissement</button>
            </form>
          </div>
        </div>
        <?php adminFinanceSaisiePanelEnd(); ?>

        <?php adminFinanceSaisiePanelStart('finSaisieAchat', $openAchat); ?>
        <div class="admin-card" style="margin:0;border:1px solid #fecaca;background:#fff1f2">
          <div class="admin-card-head" style="padding:12px 14px">
            <div><h2 style="font-size:1rem;margin:0">Achat / dépense</h2><p style="margin:4px 0 0">Crée une <strong>sortie</strong> en caisse — quoi, combien, qui, pourquoi</p></div>
            <?= adminFinanceSaisieHideBtn('finSaisieAchat') ?>
          </div>
          <div class="admin-card-body" style="padding:14px">
            <form method="post" class="admin-form">
              <?= siteCsrfField() ?>
              <input type="hidden" name="action" value="fin_dossier_achat" />
              <input type="hidden" name="dossier_id" value="<?= (int)$selected['id'] ?>" />
              <input type="hidden" name="filter_from" value="<?= siteEscape($filterFrom) ?>" />
              <input type="hidden" name="filter_to" value="<?= siteEscape($filterTo) ?>" />
              <div class="admin-field">
                <label>Quoi * (article / matériel)</label>
                <input name="quoi" required maxlength="255" placeholder="Ex. 4 caméras Dahua 4MP + NVR" />
              </div>
              <div class="admin-grid-2">
                <div class="admin-field">
                  <label>Combien * (montant)</label>
                  <input type="number" step="0.01" min="0.01" name="montant" required placeholder="0,00" />
                </div>
                <div class="admin-field">
                  <label>Devise</label>
                  <select name="devise">
                    <option value="USD">USD</option>
                    <option value="CDF">CDF</option>
                  </select>
                </div>
                <div class="admin-field">
                  <label>Qui * (fournisseur)</label>
                  <input name="qui" required maxlength="190" placeholder="Nom du fournisseur" />
                </div>
                <div class="admin-field">
                  <label>Date</label>
                  <input type="date" name="date_ops" value="<?= siteEscape(date('Y-m-d')) ?>" />
                </div>
              </div>
              <div class="admin-field">
                <label>Pourquoi * (motif)</label>
                <input name="pourquoi" required maxlength="500" placeholder="Ex. matériel pour pose bâtiment A" />
              </div>
              <div class="admin-field">
                <label>Mode de paiement</label>
                <select name="mode_paiement">
                  <?php foreach ($modes as $k => $l): ?>
                  <option value="<?= siteEscape($k) ?>"><?= siteEscape($l) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="admin-field">
                <label>Activité / poste</label>
                <select name="activity_id">
                  <?php foreach ($activities as $a): ?>
                  <option value="<?= (int)$a['id'] ?>"<?= $defaultAct === (int)$a['id'] ? ' selected' : '' ?>><?= siteEscape($a['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <button type="submit" class="btn btn-danger">Enregistrer l'achat</button>
            </form>
          </div>
        </div>
        <?php adminFinanceSaisiePanelEnd(); ?>
      </div>
      <?php else: ?>
      <div class="admin-alert" style="margin-bottom:14px">Dossier terminé ou annulé — rouvez-le pour saisir un encaissement ou un achat.</div>
      <?php endif; ?>

      <h3 style="font-size:1rem;margin:0 0 10px">Mouvements du dossier</h3>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Type</th>
              <th>Combien</th>
              <th>Quoi</th>
              <th>Qui</th>
              <th>Pourquoi</th>
              <th>Reçu</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($ops as $r):
            $annule = ($r['statut'] ?? '') === 'annule';
            $isEntree = ($r['sens'] ?? '') === 'ENTREE';
          ?>
            <tr class="<?= $annule ? 'finance-row-annule' : '' ?>">
              <td><?= siteEscape($r['date_ops']) ?></td>
              <td><span class="adm-badge <?= $isEntree ? 'ok' : 'off' ?>"><?= $isEntree ? 'Encaissement' : 'Achat' ?></span></td>
              <td class="<?= $isEntree ? 'fin-amt-in' : 'fin-amt-out' ?>"><?= siteEscape(financeMoney((float)$r['montant'], (string)$r['devise'])) ?></td>
              <td><?= siteEscape((string)($r['libelle'] ?? '')) ?></td>
              <td><?= siteEscape((string)($r['tiers'] ?? '—')) ?></td>
              <td><?= siteEscape((string)($r['notes'] ?? ($isEntree ? '—' : ''))) ?></td>
              <td>
                <?php if (!$annule): ?>
                <a href="?tab=finance_receipt&amp;id=<?= (int)$r['id'] ?>"><?= siteEscape($r['receipt_no']) ?></a>
                <?php else: ?>
                <s><?= siteEscape($r['receipt_no']) ?></s>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$ops): ?>
            <tr><td colspan="7"><div class="fin-empty"><strong>Aucun mouvement</strong><span>Utilisez les formulaires ci-dessus : encaissement client ou achat matériel.</span></div></td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <script>document.getElementById('fin-dossier-detail')?.scrollIntoView({behavior:'smooth',block:'start'});</script>
  <?php endif; ?>
<?php
}

function adminRenderFinancePlan(PDO $db): void
{
    if (!adminFinanceCanSeePlan($db)) {
        echo '<div class="admin-alert err">Accès refusé.</div>';
        return;
    }
    $user = adminCurrentUser();
    $uid = (int)($user['id'] ?? 0);
    $isDir = adminFinanceCanDirection();
    $week = financeWeekStart(trim((string)($_GET['week'] ?? financeWeekStart())));
    $plan = financeGetOrCreatePlanWeek($db, $week, $uid);
    $assigneeFilter = $isDir ? null : $uid;
    $tasks = financeListPlanTasks($db, (int)$plan['id'], $assigneeFilter);
    $stats = financePlanStats($db, (int)$plan['id']);
    $agents = adminListUsers($db);
    $activities = financeListActivities($db, true);
    $closed = ($plan['statut'] ?? '') === 'cloture';
    $prev = date('Y-m-d', strtotime($week . ' -7 days'));
    $next = date('Y-m-d', strtotime($week . ' +7 days'));
?>
  <div class="admin-card">
    <div class="admin-card-head">
      <div>
        <h2>Planification hebdomadaire</h2>
        <p><?= siteEscape($week) ?> → <?= siteEscape(financeWeekEnd($week)) ?> — <?= siteEscape($plan['statut'] ?? '') ?></p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <?php if ($isDir): ?><?= adminFinancePdfButton('plan', ['week' => $week]) ?><?php endif; ?>
        <a class="btn btn-ghost btn-sm" href="?tab=finance_plan&amp;week=<?= urlencode($prev) ?>">← Semaine préc.</a>
        <a class="btn btn-ghost btn-sm" href="?tab=finance_plan&amp;week=<?= urlencode(financeWeekStart()) ?>">Cette semaine</a>
        <a class="btn btn-ghost btn-sm" href="?tab=finance_plan&amp;week=<?= urlencode($next) ?>">Semaine suiv. →</a>
      </div>
    </div>
    <div class="admin-card-body">
      <div class="admin-stats">
        <div class="admin-stat"><div><div class="stat-val"><?= (int)$stats['fait'] ?></div><div class="stat-lbl">Fait</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= (int)$stats['non_fait'] ?></div><div class="stat-lbl">Non fait</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= (int)$stats['a_faire'] ?></div><div class="stat-lbl">À faire</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= (int)$stats['total'] ?></div><div class="stat-lbl">Total</div></div></div>
      </div>
    </div>
  </div>

  <?php if ($isDir && !$closed): ?>
  <?php
    adminFinanceSaisieBar([
        ['id' => 'finSaisiePlan', 'label' => 'Ajouter une tâche'],
    ], 'Liste des tâches en priorité — saisie à la demande');
    adminFinanceSaisiePanelStart('finSaisiePlan', false);
  ?>
  <div class="admin-card">
    <div class="admin-card-head"><div><h2>Ajouter une tâche</h2><p>Un ou plusieurs agents — notification à la création, rappel chaque jour tant qu’elle n’est pas terminée</p></div>
      <?= adminFinanceSaisieHideBtn('finSaisiePlan') ?>
    </div>
    <div class="admin-card-body">
      <form method="post" class="admin-form admin-form-wide">
        <?= siteCsrfField() ?>
        <input type="hidden" name="action" value="fin_plan_task_save" />
        <input type="hidden" name="week_start" value="<?= siteEscape($week) ?>" />
        <div class="admin-grid-2">
          <div class="admin-field"><label>Tâche *</label><input name="libelle" required placeholder="Ex. Relancer client X" /></div>
          <div class="admin-field">
            <label>Activité</label>
            <select name="activity_id">
              <?= adminFinanceActivitySelectOptions($activities, 0, true) ?>
            </select>
          </div>
          <div class="admin-field"><label>Jour prévu</label><input type="date" name="jour_prevu" min="<?= siteEscape($week) ?>" max="<?= siteEscape(financeWeekEnd($week)) ?>" /></div>
          <div class="admin-field">
            <label>Priorité</label>
            <select name="priorite"><option value="normale">Normale</option><option value="haute">Haute</option><option value="basse">Basse</option></select>
          </div>
        </div>
        <div class="admin-field" style="margin-top:8px">
          <label>Agents concernés *</label>
          <p class="admin-field-hint">Cochez un ou plusieurs agents. Tous reçoivent la notification et les rappels quotidiens.</p>
          <div class="admin-roles">
            <?php foreach ($agents as $ag): if (empty($ag['is_active'])) continue; ?>
            <label class="admin-role-card">
              <input type="checkbox" name="assignee_ids[]" value="<?= (int)$ag['id'] ?>" />
              <span>
                <strong><?= siteEscape($ag['name']) ?></strong>
                <small><?= siteEscape(adminFormatRoles(adminUserRoles($ag))) ?></small>
              </span>
            </label>
            <?php endforeach; ?>
          </div>
        </div>
        <button class="btn btn-primary" style="margin-top:12px">Ajouter</button>
      </form>
    </div>
  </div>
  <?php adminFinanceSaisiePanelEnd(); ?>
  <?php endif; ?>

  <div class="admin-card">
    <div class="admin-card-head"><div><h2><?= $isDir ? 'Tâches de la semaine' : 'Mes tâches' ?></h2></div>
      <?php if ($isDir && !$closed): ?>
      <form method="post" style="display:inline"><?= siteCsrfField() ?>
        <input type="hidden" name="action" value="fin_plan_week_close" />
        <input type="hidden" name="week_start" value="<?= siteEscape($week) ?>" />
        <button class="btn btn-ghost btn-sm" onclick="return confirm('Clôturer cette semaine ?')">Clôturer la semaine</button>
      </form>
      <?php endif; ?>
    </div>
    <div class="admin-card-body flush">
      <table class="admin-table">
        <thead><tr><th>Tâche</th><?php if ($isDir): ?><th>Agents</th><?php endif; ?><th>Jour</th><th>Statut</th><th>Réalisation</th></tr></thead>
        <tbody>
        <?php foreach ($tasks as $t): ?>
          <?php $canAct = !$closed && ($isDir || in_array($uid, $t['assignee_ids'] ?? [(int)($t['assignee_id'] ?? 0)], true)); ?>
          <tr>
            <td>
              <strong><?= siteEscape($t['libelle']) ?></strong>
              <?php if (!empty($t['activity_name'])): ?><br><small><?= siteEscape($t['activity_name']) ?></small><?php endif; ?>
              <?php if (($t['statut'] ?? '') === 'non_fait' && !empty($t['motif_non_fait'])): ?>
              <br><small style="color:var(--adm-danger,#b91c1c)">Motif : <?= siteEscape($t['motif_non_fait']) ?></small>
              <?php endif; ?>
            </td>
            <?php if ($isDir): ?><td><?= siteEscape($t['assignee_names'] ?? $t['assignee_name'] ?? '') ?></td><?php endif; ?>
            <td><?= siteEscape((string)($t['jour_prevu'] ?? '—')) ?></td>
            <td><?= adminCrmStatusBadge((string)$t['statut'], ['a_faire'=>'À faire','fait'=>'Fait','non_fait'=>'Non fait']) ?></td>
            <td>
              <?php if ($canAct): ?>
              <form method="post" class="finance-task-form"><?= siteCsrfField() ?>
                <input type="hidden" name="action" value="fin_plan_task_status" />
                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>" />
                <input type="hidden" name="week_start" value="<?= siteEscape($week) ?>" />
                <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center">
                  <button name="statut" value="fait" class="btn btn-primary btn-sm">Fait</button>
                  <button name="statut" value="a_faire" class="btn btn-ghost btn-sm">À faire</button>
                </div>
                <div style="margin-top:6px;display:flex;gap:6px;flex-wrap:wrap">
                  <input type="text" name="motif_non_fait" placeholder="Pourquoi non fait ?" style="min-width:160px" />
                  <button name="statut" value="non_fait" class="btn btn-danger btn-sm">Non fait</button>
                </div>
              </form>
              <?php if ($isDir): ?>
              <form method="post" style="margin-top:4px" onsubmit="return confirm('Supprimer ?');"><?= siteCsrfField() ?>
                <input type="hidden" name="action" value="fin_plan_task_delete" />
                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>" />
                <input type="hidden" name="week_start" value="<?= siteEscape($week) ?>" />
                <button class="btn btn-ghost btn-sm">Suppr.</button>
              </form>
              <?php endif; ?>
              <?php else: ?>
              —
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$tasks): ?><tr><td colspan="<?= $isDir ? 5 : 4 ?>">Aucune tâche.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php
}

function adminRenderFinanceDashboard(PDO $db): void
{
    if (!adminFinanceCanDirection()) {
        echo '<div class="admin-alert err">Accès refusé.</div>';
        return;
    }
    $brief = financeMondayBrief($db);
    $month = trim((string)($_GET['month'] ?? date('Y-m')));
    $comex = financeComexMonthly($db, $month);
    [$monthFrom, $monthTo] = adminFinanceMonthRange($month);
    $tot = $brief['encaissements'];
?>
  <div class="admin-card">
    <div class="admin-card-head">
      <div><h2>Brief lundi</h2><p>Semaine <?= siteEscape($brief['week_start']) ?> → <?= siteEscape($brief['week_end']) ?></p></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <?= adminFinancePdfButton('dashboard', ['month' => $month], 'Exporter PDF') ?>
        <a href="?tab=finance_treasury&amp;week=<?= urlencode($brief['week_start']) ?>" class="btn btn-ghost btn-sm">Trésorerie</a>
      </div>
    </div>
    <div class="admin-card-body">
      <div class="admin-stats">
        <div class="admin-stat"><div><div class="stat-val"><?= $brief['solde_bancaire'] === null ? 'N/D' : siteEscape(financeMoney((float)$brief['solde_bancaire'], (string)$brief['solde_devise'])) ?></div><div class="stat-lbl">Solde bancaire</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney($tot['USD']['entrees'])) ?></div><div class="stat-lbl">Encaissements sem. USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney($tot['USD']['sorties'])) ?></div><div class="stat-lbl">Décaissements sem. USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)($brief['situation']['USD']['charges_bureau'] ?? 0))) ?></div><div class="stat-lbl">Charges bureau sem.</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)($brief['situation']['USD']['charges_personnel'] ?? 0))) ?></div><div class="stat-lbl">Charges personnel sem.</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)($brief['situation']['USD']['resultat'] ?? 0))) ?></div><div class="stat-lbl">Résultat sem. USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= (int)$brief['factures_attente']['count'] ?></div><div class="stat-lbl">Factures en attente (<?= siteEscape(financeMoney((float)$brief['factures_attente']['montant'])) ?>)</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$brief['salaires_a_payer'])) ?></div><div class="stat-lbl">Salaires à payer</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$brief['fournisseurs_a_regler'])) ?></div><div class="stat-lbl">Fournisseurs à régler</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= count($brief['echeances_fiscales']) ?></div><div class="stat-lbl">Échéances fiscales sem.</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= (int)$brief['plan_stats']['fait'] ?>/<?= (int)$brief['plan_stats']['total'] ?></div><div class="stat-lbl">Plan semaine (faits)</div></div></div>
      </div>
      <h3 style="margin-top:20px;font-size:1rem">Trésorerie prévisionnelle</h3>
      <div class="admin-stats">
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$brief['forecast'][30])) ?></div><div class="stat-lbl">À 30 jours</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$brief['forecast'][60])) ?></div><div class="stat-lbl">À 60 jours</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$brief['forecast'][90])) ?></div><div class="stat-lbl">À 90 jours</div></div></div>
      </div>
      <p style="color:var(--adm-muted);font-size:.85rem;margin-top:8px"><?= siteEscape($brief['forecast']['assumptions']) ?></p>
      <?php if ($brief['echeances_fiscales']): ?>
      <h3 style="margin-top:16px;font-size:1rem">Fiscal cette semaine</h3>
      <ul><?php foreach ($brief['echeances_fiscales'] as $t): ?>
        <li><?= siteEscape($t['libelle']) ?> — <?= siteEscape($t['date_echeance']) ?> — <?= siteEscape(financeMoney((float)$t['montant'], (string)$t['devise'])) ?></li>
      <?php endforeach; ?></ul>
      <?php endif; ?>
    </div>
  </div>

  <?php adminRenderFinanceSituation($comex['situation'] ?? financeSituationEntreprise($db, $monthFrom, $monthTo), 'finance_dashboard', $monthFrom, $monthTo); ?>

  <div class="admin-card">
    <div class="admin-card-head">
      <div><h2>KPIs mensuels COMEX</h2><p>Mois <?= siteEscape($month) ?></p></div>
      <form method="get" style="display:flex;gap:8px">
        <input type="hidden" name="tab" value="finance_dashboard" />
        <input type="month" name="month" value="<?= siteEscape($month) ?>" />
        <button class="btn btn-ghost btn-sm">OK</button>
      </form>
    </div>
    <div class="admin-card-body">
      <div class="admin-stats">
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$comex['ca_usd'])) ?></div><div class="stat-lbl">CA USD (caisse)</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)($comex['charges_bureau_usd'] ?? 0))) ?></div><div class="stat-lbl">Charges bureau</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)($comex['charges_personnel_usd'] ?? 0))) ?></div><div class="stat-lbl">Charges personnel</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$comex['resultat_net_usd'])) ?></div><div class="stat-lbl">Résultat net USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= $comex['tresorerie'] === null ? 'N/D' : siteEscape(financeMoney((float)$comex['tresorerie'])) ?></div><div class="stat-lbl">Trésorerie dispo.</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= (int)$comex['factures_echues']['count'] ?></div><div class="stat-lbl">Factures échues</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= $comex['taux_recouvrement'] === null ? 'N/D' : siteEscape((string)$comex['taux_recouvrement']) . '%' ?></div><div class="stat-lbl">Taux recouvrement</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$comex['mrr'])) ?></div><div class="stat-lbl">Revenus récurrents (MRR)</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= (int)$comex['nouveaux_abonnements'] ?></div><div class="stat-lbl">Nouveaux abo.</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= (int)$comex['resiliations'] ?></div><div class="stat-lbl">Résiliations</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= $comex['cac'] === null ? 'N/D' : siteEscape(financeMoney((float)$comex['cac'])) ?></div><div class="stat-lbl">CAC</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= $comex['valeur_moyenne_client'] === null ? 'N/D' : siteEscape(financeMoney((float)$comex['valeur_moyenne_client'])) ?></div><div class="stat-lbl">Valeur moy. client</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= $comex['taux_renouvellement'] === null ? 'N/D' : siteEscape((string)$comex['taux_renouvellement']) . '%' ?></div><div class="stat-lbl">Taux renouvellement</div></div></div>
      </div>
      <h3 style="margin-top:20px;font-size:1rem">CA / charges par activité (USD)</h3>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead><tr><th>Catégorie</th><th>Activité</th><th>Entrées</th><th>Sorties</th><th>Résultat</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($comex['ca_par_activite'] as $p):
            $aid = (int)($p['activity']['id'] ?? 0);
            $kind = (string)($p['kind'] ?? ($p['activity']['kind'] ?? 'revenu'));
          ?>
            <tr>
              <td><?= siteEscape(financeActivityKindLabel($kind)) ?></td>
              <td><?= siteEscape($p['activity']['name']) ?></td>
              <td><?= siteEscape(financeMoney($p['usd_entrees'])) ?></td>
              <td><?= siteEscape(financeMoney($p['usd_sorties'])) ?></td>
              <td><?= siteEscape(financeMoney($p['usd_marge'])) ?></td>
              <td><?= adminFinanceActivityOpsLink('finance_profitability', $aid, $monthFrom, $monthTo) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php
    $dashActivityId = (int)($_GET['activity_id'] ?? 0);
    if ($dashActivityId > 0) {
        adminRenderFinanceActivityOps($db, $dashActivityId, $monthFrom, $monthTo, 'finance_dashboard', ['month' => $month]);
    }
  ?>
<?php
}

function adminRenderFinanceTreasury(PDO $db): void
{
    if (!adminFinanceCanDirection()) {
        echo '<div class="admin-alert err">Accès refusé.</div>';
        return;
    }
    $week = financeWeekStart(trim((string)($_GET['week'] ?? financeWeekStart())));
    $we = financeWeekEnd($week);
    $tres = financeGetTreasuryWeek($db, $week) ?: [
        'solde_bancaire' => 0, 'devise' => 'USD', 'salaires_a_payer' => 0, 'fournisseurs_a_regler' => 0, 'notes' => '',
    ];
    $totals = financeCaisseTotals($db, $week, $we);
    $forecast = financeCashForecast($db);
    $situation = financeSituationEntreprise($db, $week, $we);
    $taxes = $db->query('SELECT * FROM t_fin_tax_deadlines ORDER BY date_echeance DESC LIMIT 40')->fetchAll(PDO::FETCH_ASSOC);
?>
  <?php
    adminFinanceSaisieBar([
        ['id' => 'finSaisieTreasury', 'label' => 'Saisir la trésorerie'],
        ['id' => 'finSaisieTax', 'label' => 'Ajouter une échéance fiscale', 'class' => 'btn btn-ghost btn-sm'],
    ], 'Indicateurs et situation en priorité — saisie à la demande');
    adminFinanceSaisiePanelStart('finSaisieTreasury', false);
  ?>
  <div class="admin-card">
    <div class="admin-card-head"><div><h2>Fiche trésorerie hebdo</h2><p><?= siteEscape($week) ?> → <?= siteEscape($we) ?></p></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <?= adminFinanceSaisieHideBtn('finSaisieTreasury') ?>
        <?= adminFinancePdfButton('treasury', ['week' => $week]) ?>
      </div>
    </div>
    <div class="admin-card-body">
      <form method="post" class="admin-form">
        <?= siteCsrfField() ?>
        <input type="hidden" name="action" value="fin_treasury_save" />
        <input type="hidden" name="week_start" value="<?= siteEscape($week) ?>" />
        <div class="admin-grid-2">
          <div class="admin-field"><label>Solde bancaire</label><input type="number" step="0.01" name="solde_bancaire" value="<?= siteEscape((string)$tres['solde_bancaire']) ?>" /></div>
          <div class="admin-field"><label>Devise</label><select name="devise"><option value="USD" <?= ($tres['devise'] ?? '') === 'USD' ? 'selected' : '' ?>>USD</option><option value="CDF" <?= ($tres['devise'] ?? '') === 'CDF' ? 'selected' : '' ?>>CDF</option></select></div>
          <div class="admin-field"><label>Salaires à payer</label><input type="number" step="0.01" name="salaires_a_payer" value="<?= siteEscape((string)$tres['salaires_a_payer']) ?>" /></div>
          <div class="admin-field"><label>Fournisseurs à régler</label><input type="number" step="0.01" name="fournisseurs_a_regler" value="<?= siteEscape((string)$tres['fournisseurs_a_regler']) ?>" /></div>
          <div class="admin-field" style="grid-column:1/-1"><label>Notes</label><textarea name="notes" rows="2"><?= siteEscape((string)($tres['notes'] ?? '')) ?></textarea></div>
        </div>
        <button class="btn btn-primary">Enregistrer</button>
      </form>
    </div>
  </div>
  <?php adminFinanceSaisiePanelEnd(); ?>

  <div class="admin-card">
    <div class="admin-card-head">
      <div><h2>Synthèse semaine</h2><p><?= siteEscape($week) ?> → <?= siteEscape($we) ?></p></div>
      <?= adminFinancePdfButton('treasury', ['week' => $week]) ?>
    </div>
    <div class="admin-card-body">
      <div class="admin-stats">
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney($totals['USD']['entrees'])) ?></div><div class="stat-lbl">Encaissements caisse USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney($totals['USD']['sorties'])) ?></div><div class="stat-lbl">Décaissements caisse USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$forecast[30])) ?></div><div class="stat-lbl">Prévision 30 j</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$forecast[60])) ?></div><div class="stat-lbl">Prévision 60 j</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$forecast[90])) ?></div><div class="stat-lbl">Prévision 90 j</div></div></div>
      </div>
    </div>
  </div>
  <?php adminRenderFinanceSituation($situation, 'finance_treasury', $week, $we); ?>
  <div class="admin-card">
    <div class="admin-card-head"><div><h2>Échéances fiscales</h2></div></div>
    <div class="admin-card-body">
      <?php adminFinanceSaisiePanelStart('finSaisieTax', false); ?>
      <div style="display:flex;justify-content:flex-end;margin-bottom:8px"><?= adminFinanceSaisieHideBtn('finSaisieTax') ?></div>
      <form method="post" class="admin-form" style="margin-bottom:16px">
        <?= siteCsrfField() ?><input type="hidden" name="action" value="fin_tax_save" />
        <div class="admin-grid-2">
          <div class="admin-field"><label>Libellé</label><input name="libelle" required /></div>
          <div class="admin-field"><label>Date</label><input type="date" name="date_echeance" required /></div>
          <div class="admin-field"><label>Montant</label><input type="number" step="0.01" name="montant" value="0" /></div>
          <div class="admin-field"><label>Devise</label><select name="devise"><option value="USD">USD</option><option value="CDF">CDF</option></select></div>
        </div>
        <button class="btn btn-primary btn-sm">Ajouter</button>
      </form>
      <?php adminFinanceSaisiePanelEnd(); ?>
      <table class="admin-table">
        <thead><tr><th>Libellé</th><th>Date</th><th>Montant</th><th>Statut</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($taxes as $t): ?>
          <tr>
            <td><?= siteEscape($t['libelle']) ?></td>
            <td><?= siteEscape($t['date_echeance']) ?></td>
            <td><?= siteEscape(financeMoney((float)$t['montant'], (string)$t['devise'])) ?></td>
            <td><?= siteEscape($t['statut']) ?></td>
            <td>
              <form method="post" style="display:inline"><?= siteCsrfField() ?>
                <input type="hidden" name="action" value="fin_tax_delete" /><input type="hidden" name="id" value="<?= (int)$t['id'] ?>" />
                <button class="btn btn-ghost btn-sm">X</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php
    $tresActId = (int)($_GET['activity_id'] ?? 0);
    if ($tresActId > 0) {
        adminRenderFinanceActivityOps($db, $tresActId, $week, $we, 'finance_treasury', ['week' => $week]);
    }
  ?>
<?php
}

function adminRenderFinanceBudget(PDO $db): void
{
    if (!adminFinanceCanDirection()) {
        echo '<div class="admin-alert err">Accès refusé.</div>';
        return;
    }
    $year = (int)($_GET['year'] ?? date('Y'));
    $rows = financeBudgetVsActual($db, $year);
    $activities = financeListActivities($db, true);
?>
  <div class="admin-card">
    <div class="admin-card-head">
      <div><h2>Budget annuel <?= (int)$year ?></h2><p>Prévu vs réalisé (caisse USD)</p></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <?= adminFinancePdfButton('budget', ['year' => (string)$year]) ?>
        <form method="get"><input type="hidden" name="tab" value="finance_budget" /><input type="number" name="year" value="<?= $year ?>" style="width:90px" /><button class="btn btn-ghost btn-sm">OK</button></form>
      </div>
    </div>
    <div class="admin-card-body">
      <?php
        adminFinanceSaisieBar([['id' => 'finSaisieBudget', 'label' => 'Ajouter une ligne']], 'Tableau budgétaire en priorité');
        adminFinanceSaisiePanelStart('finSaisieBudget', false);
      ?>
      <div style="display:flex;justify-content:flex-end;margin-bottom:8px"><?= adminFinanceSaisieHideBtn('finSaisieBudget') ?></div>
      <form method="post" class="admin-form" style="margin-bottom:16px">
        <?= siteCsrfField() ?><input type="hidden" name="action" value="fin_budget_save" />
        <input type="hidden" name="annee" value="<?= $year ?>" />
        <div class="admin-grid-2">
          <div class="admin-field"><label>Activité</label><select name="activity_id"><?= adminFinanceActivitySelectOptions($activities) ?></select></div>
          <div class="admin-field"><label>Nature</label><select name="nature"><option value="revenu">Revenu</option><option value="charge">Charge</option></select></div>
          <div class="admin-field"><label>Type coût</label><select name="cost_type"><option value="na">N/A</option><option value="fixe">Fixe</option><option value="variable">Variable</option></select></div>
          <div class="admin-field"><label>Montant prévu</label><input type="number" step="0.01" name="montant" required /></div>
        </div>
        <button class="btn btn-primary btn-sm">Ajouter ligne</button>
      </form>
      <?php adminFinanceSaisiePanelEnd(); ?>
      <table class="admin-table">
        <thead><tr><th>Activité</th><th>Nature</th><th>Type</th><th>Prévu</th><th>Réalisé</th><th>Écart</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): $b = $r['budget']; ?>
          <tr>
            <td><?= siteEscape($b['activity_name']) ?></td>
            <td><?= siteEscape($b['nature']) ?></td>
            <td><?= siteEscape($b['cost_type']) ?></td>
            <td><?= siteEscape(financeMoney($r['prevu'])) ?></td>
            <td><?= siteEscape(financeMoney($r['realise'])) ?></td>
            <td><?= siteEscape(financeMoney($r['ecart'])) ?></td>
            <td>
              <form method="post"><?= siteCsrfField() ?>
                <input type="hidden" name="action" value="fin_budget_delete" />
                <input type="hidden" name="id" value="<?= (int)$b['id'] ?>" />
                <input type="hidden" name="annee" value="<?= $year ?>" />
                <button class="btn btn-ghost btn-sm">X</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="7">Aucune ligne budgétaire.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php
}

function adminRenderFinanceCosts(PDO $db): void
{
    if (!adminFinanceCanDirection()) {
        echo '<div class="admin-alert err">Accès refusé.</div>';
        return;
    }
    $costs = financeListCostCatalog($db, false);
    $activities = financeListActivities($db, true);
?>
  <div class="admin-card">
    <div class="admin-card-head"><div><h2>Catalogue coûts fixes / variables</h2><p>Pour budget et prévisions (les sorties réelles passent par la caisse)</p></div>
      <?= adminFinancePdfButton('costs') ?>
    </div>
    <div class="admin-card-body">
      <?php
        adminFinanceSaisieBar([['id' => 'finSaisieCost', 'label' => 'Ajouter un poste']], 'Catalogue en priorité — saisie à la demande');
        adminFinanceSaisiePanelStart('finSaisieCost', false);
      ?>
      <div style="display:flex;justify-content:flex-end;margin-bottom:8px"><?= adminFinanceSaisieHideBtn('finSaisieCost') ?></div>
      <form method="post" class="admin-form" style="margin-bottom:16px">
        <?= siteCsrfField() ?><input type="hidden" name="action" value="fin_cost_save" />
        <div class="admin-grid-2">
          <div class="admin-field"><label>Poste</label><input name="name" required placeholder="Ex. Loyer bureau" /></div>
          <div class="admin-field"><label>Type</label><select name="cost_type"><option value="fixe">Fixe</option><option value="variable">Variable</option></select></div>
          <div class="admin-field"><label>Montant mensuel</label><input type="number" step="0.01" name="montant_mensuel" value="0" /></div>
          <div class="admin-field"><label>Devise</label><select name="devise"><option value="USD">USD</option><option value="CDF">CDF</option></select></div>
          <div class="admin-field"><label>Activité</label><select name="activity_id"><?= adminFinanceActivitySelectOptions($activities, 0, true) ?></select></div>
          <div class="admin-field"><label><input type="checkbox" name="is_active" checked /> Actif</label></div>
        </div>
        <button class="btn btn-primary btn-sm">Ajouter</button>
      </form>
      <?php adminFinanceSaisiePanelEnd(); ?>
      <table class="admin-table">
        <thead><tr><th>Poste</th><th>Type</th><th>Mensuel</th><th>Activité</th><th>Actif</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($costs as $c): ?>
          <tr>
            <td><?= siteEscape($c['name']) ?></td>
            <td><?= siteEscape($c['cost_type']) ?></td>
            <td><?= siteEscape(financeMoney((float)$c['montant_mensuel'], (string)$c['devise'])) ?></td>
            <td><?= siteEscape((string)($c['activity_name'] ?? '—')) ?></td>
            <td><?= !empty($c['is_active']) ? 'Oui' : 'Non' ?></td>
            <td>
              <form method="post"><?= siteCsrfField() ?>
                <input type="hidden" name="action" value="fin_cost_delete" /><input type="hidden" name="id" value="<?= (int)$c['id'] ?>" />
                <button class="btn btn-ghost btn-sm">X</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php
}

function adminRenderFinanceProfitability(PDO $db): void
{
    if (!adminFinanceCanDirection()) {
        echo '<div class="admin-alert err">Accès refusé.</div>';
        return;
    }
    $from = trim((string)($_GET['from'] ?? date('Y-m-01')));
    $to = trim((string)($_GET['to'] ?? date('Y-m-d')));
    $selectedActivityId = (int)($_GET['activity_id'] ?? 0);
    $rows = financeProfitabilityByActivity($db, $from, $to);
    $situation = financeSituationEntreprise($db, $from, $to);
    $totals = financeCaisseTotals($db, $from, $to);
    $ws = financeWeekStart();
    $tres = financeGetTreasuryWeek($db, $ws);
    $soldeBanque = $tres ? (float)$tres['solde_bancaire'] : null;
    $beneficePapier = (float)$totals['USD']['solde'];
    $core = array_values(array_filter($rows, static fn($r) => ($r['kind'] ?? '') === 'revenu'));
    $bureau = array_values(array_filter($rows, static fn($r) => ($r['kind'] ?? '') === 'charge_bureau'));
    $personnel = array_values(array_filter($rows, static fn($r) => ($r['kind'] ?? '') === 'charge_personnel'));
    $autres = array_values(array_filter($rows, static fn($r) => ($r['kind'] ?? '') === 'autre'));
    $weekStart = financeWeekStart(date('Y-m-d'));
    $yearStart = date('Y-01-01');
    $today = date('Y-m-d');
?>
  <div class="admin-card">
    <div class="admin-card-head">
      <div>
        <h2>Bénéfice par activité</h2>
        <p>CA n’est pas le bénéfice — et le bénéfice n’est pas l’argent en banque</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <?= adminFinancePdfButton('profitability', ['from' => $from, 'to' => $to]) ?>
        <a class="btn btn-ghost btn-sm" href="?tab=finance_profitability&amp;from=<?= urlencode($weekStart) ?>&amp;to=<?= urlencode($today) ?>">Cette semaine</a>
        <a class="btn btn-ghost btn-sm" href="?tab=finance_profitability&amp;from=<?= urlencode(date('Y-m-01')) ?>&amp;to=<?= urlencode($today) ?>">Ce mois</a>
        <a class="btn btn-ghost btn-sm" href="?tab=finance_profitability&amp;from=<?= urlencode($yearStart) ?>&amp;to=<?= urlencode($today) ?>">Cette année</a>
        <form method="get" style="display:flex;gap:6px">
          <input type="hidden" name="tab" value="finance_profitability" />
          <input type="date" name="from" value="<?= siteEscape($from) ?>" />
          <input type="date" name="to" value="<?= siteEscape($to) ?>" />
          <button class="btn btn-ghost btn-sm">Filtrer</button>
        </form>
      </div>
    </div>
    <div class="admin-card-body">
      <div class="admin-alert" style="background:#fff7ed;border-color:#fdba74;color:#9a3412">
        Une entreprise peut être <strong>rentable sur le papier</strong> et <strong>manquer d’argent en banque</strong>.
        Suivez le bénéfice par service <em>et</em> le solde bancaire (Trésorerie).
      </div>
      <div class="admin-stats" style="margin-top:12px">
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$situation['USD']['recettes'])) ?></div><div class="stat-lbl">Recettes USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$situation['USD']['charges_bureau'])) ?></div><div class="stat-lbl">Charges bureau USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$situation['USD']['charges_personnel'])) ?></div><div class="stat-lbl">Charges personnel USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney($beneficePapier)) ?></div><div class="stat-lbl">Résultat « papier » USD</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= $soldeBanque === null ? 'N/D' : siteEscape(financeMoney($soldeBanque, (string)($tres['devise'] ?? 'USD'))) ?></div><div class="stat-lbl">Solde bancaire (saisi)</div></div></div>
      </div>
      <?php if ($soldeBanque !== null && $beneficePapier > 0 && $soldeBanque < $beneficePapier * 0.3): ?>
      <p style="margin-top:10px;color:#b91c1c;font-size:.9rem">Alerte : bénéfice caisse positif, mais trésorerie bancaire faible par rapport au résultat — surveillez créances et décaissements.</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="admin-card">
    <div class="admin-card-head"><div><h2>Services principaux INVESTEE</h2><p>IM-SYSTEM · Développement · Vidéosurveillance · Support · Formations · Communication</p></div></div>
    <div class="admin-card-body flush">
      <table class="admin-table">
        <thead><tr><th>Activité</th><th>CA (entrées)</th><th>Charges (sorties)</th><th>Bénéfice</th><th>Marge %</th><th>Verdict</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($core as $p):
          $marge = $p['usd_marge'];
          $verdict = $p['usd_entrees'] <= 0 && $p['usd_sorties'] <= 0 ? 'Sans flux' : ($marge > 0 ? 'Rentable' : ($marge < 0 ? 'Déficitaire' : 'Équilibré'));
          $badge = $verdict === 'Rentable' ? 'ok' : ($verdict === 'Déficitaire' ? 'off' : '');
          $aid = (int)($p['activity']['id'] ?? 0);
          $isSelected = $selectedActivityId > 0 && $selectedActivityId === $aid;
        ?>
          <tr<?= $isSelected ? ' style="background:#eff6ff"' : '' ?>>
            <td><strong><?= siteEscape($p['activity']['name']) ?></strong></td>
            <td><?= siteEscape(financeMoney($p['usd_entrees'])) ?></td>
            <td><?= siteEscape(financeMoney($p['usd_sorties'])) ?></td>
            <td><strong><?= siteEscape(financeMoney($marge)) ?></strong></td>
            <td><?= $p['taux_marge'] === null ? '—' : siteEscape((string)$p['taux_marge']) . '%' ?></td>
            <td><span class="adm-badge <?= $badge ?>"><?= siteEscape($verdict) ?></span></td>
            <td><?= adminFinanceActivityOpsLink('finance_profitability', $aid, $from, $to, $isSelected ? 'Affiché' : 'Voir plus') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($bureau): ?>
  <div class="admin-card">
    <div class="admin-card-head"><div><h2>Charges du bureau</h2><p>Courant, restauration, eau, loyer, internet…</p></div></div>
    <div class="admin-card-body flush">
      <table class="admin-table">
        <thead><tr><th>Poste</th><th>Sorties USD</th><th>Sorties CDF</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($bureau as $p):
          $aid = (int)($p['activity']['id'] ?? 0);
          $isSelected = $selectedActivityId > 0 && $selectedActivityId === $aid;
        ?>
          <tr<?= $isSelected ? ' style="background:#eff6ff"' : '' ?>>
            <td><?= siteEscape($p['activity']['name']) ?></td>
            <td><?= siteEscape(financeMoney($p['usd_sorties'])) ?></td>
            <td><?= siteEscape(financeMoney($p['cdf_sorties'], 'CDF')) ?></td>
            <td><?= adminFinanceActivityOpsLink('finance_profitability', $aid, $from, $to, $isSelected ? 'Affiché' : 'Voir plus') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($personnel): ?>
  <div class="admin-card">
    <div class="admin-card-head"><div><h2>Charges du personnel</h2><p>Salaires, primes, avances, crédit, frais technique</p></div></div>
    <div class="admin-card-body flush">
      <table class="admin-table">
        <thead><tr><th>Poste</th><th>Sorties USD</th><th>Sorties CDF</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($personnel as $p):
          $aid = (int)($p['activity']['id'] ?? 0);
          $isSelected = $selectedActivityId > 0 && $selectedActivityId === $aid;
        ?>
          <tr<?= $isSelected ? ' style="background:#eff6ff"' : '' ?>>
            <td><?= siteEscape($p['activity']['name']) ?></td>
            <td><?= siteEscape(financeMoney($p['usd_sorties'])) ?></td>
            <td><?= siteEscape(financeMoney($p['cdf_sorties'], 'CDF')) ?></td>
            <td><?= adminFinanceActivityOpsLink('finance_profitability', $aid, $from, $to, $isSelected ? 'Affiché' : 'Voir plus') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($autres): ?>
  <div class="admin-card">
    <div class="admin-card-head"><div><h2>Autres postes</h2><p>Mouvements classés en « Autre »</p></div></div>
    <div class="admin-card-body flush">
      <table class="admin-table">
        <thead><tr><th>Activité</th><th>Entrées USD</th><th>Sorties USD</th><th>Résultat</th><th>CDF</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($autres as $p):
          $aid = (int)($p['activity']['id'] ?? 0);
          $isSelected = $selectedActivityId > 0 && $selectedActivityId === $aid;
        ?>
          <tr<?= $isSelected ? ' style="background:#eff6ff"' : '' ?>>
            <td><?= siteEscape($p['activity']['name']) ?></td>
            <td><?= siteEscape(financeMoney($p['usd_entrees'])) ?></td>
            <td><?= siteEscape(financeMoney($p['usd_sorties'])) ?></td>
            <td><?= siteEscape(financeMoney($p['usd_marge'])) ?></td>
            <td><?= siteEscape(financeMoney($p['cdf_marge'], 'CDF')) ?></td>
            <td><?= adminFinanceActivityOpsLink('finance_profitability', $aid, $from, $to, $isSelected ? 'Affiché' : 'Voir plus') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
  <?php if ($selectedActivityId > 0): ?>
  <?php adminRenderFinanceActivityOps($db, $selectedActivityId, $from, $to, 'finance_profitability'); ?>
  <?php endif; ?>
  <p style="color:var(--adm-muted);font-size:.85rem">Astuce : en caisse, rattachez chaque entrée/sortie à l’activité concernée. Sans ça, le CA global masque les services déficitaires.</p>
<?php
}

function adminRenderFinancePricing(PDO $db): void
{
    if (!adminFinanceCanDirection()) {
        echo '<div class="admin-alert err">Accès refusé.</div>';
        return;
    }
    $comex = financeComexMonthly($db, date('Y-m'));
    $tiers = [];
    try {
        $tiers = $db->query('SELECT * FROM t_site_pricing_tiers WHERE is_active=1 ORDER BY sort_order, id')->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
    }
    $reviews = $db->query('SELECT r.*, u.name AS author FROM t_fin_pricing_reviews r LEFT JOIN t_admin_users u ON u.id=r.created_by ORDER BY r.id DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC);
?>
  <div class="admin-card">
    <div class="admin-card-head">
      <div><h2>Revue politique tarifaire</h2><p>Croisement tarifs site × CAC / LTV</p></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <?= adminFinancePdfButton('pricing') ?>
        <a href="?tab=pricing" class="btn btn-primary btn-sm">Éditer tarifs publics</a>
      </div>
    </div>
    <div class="admin-card-body">
      <div class="admin-stats">
        <div class="admin-stat"><div><div class="stat-val"><?= $comex['cac'] === null ? 'N/D' : siteEscape(financeMoney((float)$comex['cac'])) ?></div><div class="stat-lbl">CAC du mois</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= $comex['valeur_moyenne_client'] === null ? 'N/D' : siteEscape(financeMoney((float)$comex['valeur_moyenne_client'])) ?></div><div class="stat-lbl">Valeur moy. client</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$comex['mrr'])) ?></div><div class="stat-lbl">MRR</div></div></div>
        <div class="admin-stat"><div><div class="stat-val"><?= siteEscape(financeMoney((float)$comex['acquisition_spend'])) ?></div><div class="stat-lbl">Dépenses acquisition mois</div></div></div>
      </div>
      <h3 style="margin-top:16px;font-size:1rem">Formules actuelles</h3>
      <table class="admin-table">
        <thead><tr><th>Nom</th><th>Licence</th><th>Mensuel</th></tr></thead>
        <tbody>
        <?php foreach ($tiers as $t): ?>
          <tr><td><?= siteEscape($t['name']) ?></td><td><?= siteEscape((string)($t['license_text'] ?? '')) ?></td><td><?= siteEscape((string)($t['monthly_text'] ?? '')) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$tiers): ?><tr><td colspan="3">Aucun tarif actif.</td></tr><?php endif; ?>
        </tbody>
      </table>
      <hr style="margin:20px 0" />
      <?php
        adminFinanceSaisieBar([
            ['id' => 'finSaisieAcq', 'label' => 'Dépense d\'acquisition'],
            ['id' => 'finSaisieReview', 'label' => 'Notes de revue', 'class' => 'btn btn-ghost btn-sm'],
        ], 'Indicateurs et tarifs en priorité');
        adminFinanceSaisiePanelStart('finSaisieAcq', false);
      ?>
      <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px">
        <h3 style="font-size:1rem;margin:0">Saisir dépense d'acquisition</h3>
        <?= adminFinanceSaisieHideBtn('finSaisieAcq') ?>
      </div>
      <form method="post" class="admin-form" style="margin-bottom:16px">
        <?= siteCsrfField() ?><input type="hidden" name="action" value="fin_acq_save" />
        <div class="admin-grid-2">
          <div class="admin-field"><label>Mois</label><input type="month" name="periode_mois" value="<?= siteEscape(date('Y-m')) ?>" /></div>
          <div class="admin-field"><label>Montant USD</label><input type="number" step="0.01" name="montant" required /></div>
          <div class="admin-field"><label>Libellé</label><input name="libelle" placeholder="Pub Facebook, agent…" /></div>
        </div>
        <button class="btn btn-ghost btn-sm">Ajouter</button>
      </form>
      <?php adminFinanceSaisiePanelEnd(); ?>
      <?php adminFinanceSaisiePanelStart('finSaisieReview', false); ?>
      <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px">
        <h3 style="font-size:1rem;margin:0">Notes de revue</h3>
        <?= adminFinanceSaisieHideBtn('finSaisieReview') ?>
      </div>
      <form method="post" class="admin-form">
        <?= siteCsrfField() ?><input type="hidden" name="action" value="fin_pricing_review_save" />
        <div class="admin-field"><textarea name="notes" rows="3" required placeholder="Décisions tarifaires…"></textarea></div>
        <button class="btn btn-primary btn-sm">Enregistrer la revue</button>
      </form>
      <?php adminFinanceSaisiePanelEnd(); ?>
      <ul style="margin-top:12px">
        <?php foreach ($reviews as $r): ?>
        <li><strong><?= siteEscape($r['reviewed_at']) ?></strong> (<?= siteEscape((string)($r['author'] ?? '')) ?>) — <?= siteEscape($r['notes']) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
<?php
}
