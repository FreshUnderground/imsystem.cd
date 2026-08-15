<section id="fonctionnalites">
  <div class="container">
    <div class="section-head reveal">
      <span class="label-tag">Fonctionnalites</span>
      <h2>Tout pour piloter votre organisation</h2>
      <p>Des outils puissants, organises par domaine metier.</p>
    </div>
    <div class="feature-layout reveal">
      <div class="feature-tabs">
        <?php foreach ($site['feature_groups'] as $i => $g): ?>
        <button type="button" class="feature-tab<?= $i === 0 ? ' active' : '' ?>" data-feature-tab="<?= siteEscape($g['id']) ?>">
          <strong><?= siteIcon($g['icon'] ?? '') ?> <?= siteEscape($g['title']) ?></strong>
        </button>
        <?php endforeach; ?>
      </div>
      <div>
        <?php foreach ($site['feature_groups'] as $i => $g): ?>
        <div class="feature-panel<?= $i === 0 ? ' active' : '' ?>" data-feature-panel="<?= siteEscape($g['id']) ?>">
          <div class="feature-list">
            <?php foreach ($g['items'] as $item): ?>
            <div class="feature-item">
              <h4><?= siteEscape($item['title']) ?></h4>
              <p><?= siteEscape($item['desc']) ?></p>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
