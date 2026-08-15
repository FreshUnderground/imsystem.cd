<?php
$widgets = $site['dashboard_widgets'] ?? [
    ['title' => 'Caisse du jour', 'value' => '2 450 $', 'sub' => 'Encaissements USD/CDF', 'type' => 'bars', 'bars' => [82, 45]],
    ['title' => 'Ventes mensuelles', 'value' => '18 200 $', 'sub' => 'Tendance +12%', 'type' => 'line'],
    ['title' => 'Creances clients', 'value' => '4 800 $', 'sub' => 'A recouvrer', 'type' => 'stack', 'segments' => [35, 25, 40]],
    ['title' => 'Stocks valorises', 'value' => '56 000 $', 'sub' => 'Multi-sites', 'type' => 'donut'],
    ['title' => 'Factures en attente', 'value' => '23', 'sub' => 'Proforma & definitives', 'type' => 'bars', 'bars' => [60, 30, 20]],
    ['title' => 'Comptabilite OHADA', 'value' => 'A jour', 'sub' => 'Journal synchronise', 'type' => 'badge'],
];
?>
<section class="dashboard-widgets-section" id="tableau-de-bord">
  <div class="container">
    <div class="section-head reveal" style="margin-bottom:40px">
      <span class="label-tag">Pilotage temps reel</span>
      <h2>Un tableau de bord comme les grands ERP</h2>
      <p class="section-lead">Caisse, ventes, stocks et creances reunis — meme hors connexion, comme sur la maquette professionnelle des leaders mondiaux.</p>
    </div>
    <div class="qb-widgets-grid reveal">
      <?php foreach ($widgets as $w): ?>
      <article class="qb-widget-card">
        <header class="qb-widget-head">
          <h3><?= siteEscape($w['title']) ?></h3>
          <span class="qb-widget-menu" aria-hidden="true">&#8942;</span>
        </header>
        <p class="qb-widget-value"><?= siteEscape($w['value']) ?></p>
        <p class="qb-widget-sub"><?= siteEscape($w['sub']) ?></p>
        <?php if (($w['type'] ?? '') === 'bars' && !empty($w['bars'])): ?>
        <div class="qb-bars">
          <?php foreach ($w['bars'] as $h): ?><span style="--h:<?= (int)$h ?>%"></span><?php endforeach; ?>
        </div>
        <?php elseif (($w['type'] ?? '') === 'line'): ?>
        <div class="qb-sparkline" aria-hidden="true"><svg viewBox="0 0 120 40" preserveAspectRatio="none"><polyline points="0,32 20,28 40,22 60,18 80,12 100,8 120,4"/></svg></div>
        <?php elseif (($w['type'] ?? '') === 'donut'): ?>
        <div class="qb-donut" aria-hidden="true"></div>
        <?php elseif (($w['type'] ?? '') === 'stack'): ?>
        <div class="qb-stack"><?php foreach (($w['segments'] ?? [33,33,34]) as $s): ?><span style="flex:<?= (int)$s ?>"></span><?php endforeach; ?></div>
        <?php elseif (($w['type'] ?? '') === 'badge'): ?>
        <span class="qb-badge-ok">Synchronise</span>
        <?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
