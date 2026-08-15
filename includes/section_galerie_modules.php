<section id="galerie-modules">
  <div class="container">
    <div class="section-head reveal">
      <span class="label-tag">Modules en images</span>
      <h2>Un ERP modulaire, visuellement concret</h2>
      <p class="section-lead">Chaque module dispose de son propre espace de travail dans l'application desktop et mobile.</p>
    </div>
    <?php
    $moduleShots = $site['screenshots_modules'] ?? [];
    if (empty($moduleShots)) {
        $moduleShots = [
            ['image' => 'assets/images/screenshots/02_dashboard.png', 'title' => 'Tableau de bord', 'desc' => 'KPIs ventes, sync et vue d\'ensemble temps réel.'],
            ['image' => 'assets/images/screenshots/05_caisse_encaissement.png', 'title' => 'Caisse multi-devises', 'desc' => 'Encaissements, livre de caisse et réconciliation.'],
        ];
    }
    ?>
    <div class="module-gallery reveal" data-gallery="module-shots">
      <?php foreach ($moduleShots as $i => $m):
        $src = (string)($m['image'] ?? $m['image_url'] ?? '');
        if ($src === '') {
            continue;
        }
      ?>
      <article class="module-shot">
        <div class="module-shot-img">
          <button type="button" class="gallery-trigger shot-open"
            data-gallery="module-shots"
            data-index="<?= (int)$i ?>"
            data-src="<?= siteEscape($src) ?>"
            data-caption="<?= siteEscape((string)($m['title'] ?? '')) ?>"
            aria-label="Agrandir : <?= siteEscape((string)($m['title'] ?? 'Module')) ?>">
            <img src="<?= siteEscape($src) ?>" alt="<?= siteEscape((string)($m['title'] ?? '')) ?>" loading="lazy" />
            <span class="gallery-hint" aria-hidden="true">Agrandir</span>
          </button>
        </div>
        <div class="module-shot-body">
          <h3><?= siteEscape((string)($m['title'] ?? '')) ?></h3>
          <p><?= siteEscape((string)($m['desc'] ?? $m['tag_or_desc'] ?? '')) ?></p>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
