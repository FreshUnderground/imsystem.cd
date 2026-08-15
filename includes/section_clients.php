<section id="cas-usage">
  <div class="container">
    <div class="section-head reveal">
      <span class="label-tag">Cas d'usage</span>
      <h2>IM-SYSTEM s'adapte à votre métier</h2>
      <p class="section-lead">Au-delà de nos clients références, la plateforme couvre tous ces secteurs avec des modules activables selon vos besoins.</p>
    </div>
    <div class="showcase-grid reveal" data-gallery="showcase">
      <?php foreach ($clients as $i => $c):
        $img = !empty($c['image_url']) ? siteResolveMediaUrl($c['image_url']) : '';
      ?>
      <article class="showcase-card">
        <div class="img-wrap<?= $img !== '' ? ' img-wrap--gallery' : '' ?>">
          <?php if ($img !== ''): ?>
          <button type="button" class="gallery-trigger showcase-open"
            data-gallery="showcase"
            data-index="<?= (int)$i ?>"
            data-src="<?= siteEscape($img) ?>"
            data-caption="<?= siteEscape($c['name'] . ' — ' . ($c['sector_tag'] ?? '')) ?>"
            aria-label="Voir la capture <?= siteEscape($c['name']) ?>">
            <img src="<?= siteEscape($img) ?>" alt="<?= siteEscape($c['name']) ?>" loading="lazy" />
            <span class="gallery-hint" aria-hidden="true">Agrandir</span>
          </button>
          <?php endif; ?>
        </div>
        <div class="showcase-body">
          <span class="showcase-tag"><?= siteEscape($c['sector_tag']) ?></span>
          <h3><?= siteEscape($c['name']) ?></h3>
          <p class="showcase-hook"><?= siteEscape($c['hook']) ?></p>
          <p><?= siteEscape($c['description']) ?></p>
          <?php if (!empty($c['benefits'])): ?>
          <ul class="showcase-benefits">
            <?php foreach ($c['benefits'] as $b): ?><li><?= siteEscape($b) ?></li><?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
