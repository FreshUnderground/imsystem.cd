<?php
$pricing = $site['pricing'] ?? [];
$packs = $site['packs_table'] ?? [];
?>
<section id="tarifs" class="saas-pricing" aria-labelledby="tarifs-title">
  <div class="container">
    <header class="saas-section-head reveal">
      <p class="saas-eyebrow">Tarification</p>
      <h2 id="tarifs-title">Simple. Transparent. En USD.</h2>
      <p class="saas-lead">Licence unique en USD + <em>suivi et maintenance</em> à <em>2&nbsp;$/mois</em> (20&nbsp;$/an). Les packs métiers détaillent le prix exact.</p>
    </header>

    <div class="pricing-grid reveal">
      <?php foreach ($pricing as $i => $p):
        $featured = !empty($p['featured']);
        $ctaLabel = (string)($p['cta'] ?? '');
        $ctaIsTry = (bool) preg_match('/essayer|try|application/i', $ctaLabel);
        $ctaIsDemo = (bool) preg_match('/demo/i', $ctaLabel) && !$ctaIsTry;
        if ($ctaIsTry) {
            $ctaHref = siteTryAppUrl();
            $ctaExternal = true;
        } elseif ($ctaIsDemo) {
            $ctaHref = siteRequestDemoUrl();
            $ctaExternal = false;
        } else {
            $ctaHref = siteContactAnchorUrl();
            $ctaExternal = false;
        }
      ?>
      <article class="price-card<?= $featured ? ' is-featured' : '' ?>">
        <?php if (!empty($p['badge'])): ?>
        <p class="price-badge"><?= siteEscape($p['badge']) ?></p>
        <?php endif; ?>
        <h3 class="price-name"><?= siteEscape($p['name']) ?></h3>
        <div class="price-amount" aria-label="Licence"><?= siteEscape($p['license']) ?></div>
        <p class="price-hint">Licence unique · USD</p>
        <p class="price-maint">
          Suivi et Maintenance <strong>2&nbsp;$/mois</strong>
        </p>
        <?php if (!empty($p['desc'])): ?>
        <p class="price-desc"><?= siteEscape($p['desc']) ?></p>
        <?php endif; ?>
        <?php if (!empty($p['features']) && is_array($p['features'])): ?>
        <ul class="price-features">
          <?php foreach ($p['features'] as $f): ?>
          <li><?= siteEscape($f) ?></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <a href="<?= siteEscape($ctaHref) ?>"
           class="btn <?= $featured ? 'btn-primary' : 'btn-secondary' ?> btn-block"
           <?= $ctaExternal ? ' target="_blank" rel="noopener" data-cta="try_app_pricing"' : ($ctaIsDemo ? ' data-cta="demo_pricing"' : ' data-cta="contact_pricing"') ?>>
          <?= siteEscape($p['cta'] ?? 'Demander un devis') ?>
        </a>
      </article>
      <?php endforeach; ?>
    </div>

    <?php if ($packs): ?>
    <div class="packs-panel reveal">
      <div class="packs-panel__head">
        <h3>Tous les packs métiers</h3>
        <p>Modules inclus — même suivi et maintenance pour tous.</p>
      </div>
      <div class="packs-table-wrap">
        <table class="packs-table">
          <thead>
            <tr>
              <th scope="col">Pack</th>
              <th scope="col">Type</th>
              <th scope="col">Modules inclus</th>
              <th scope="col">Licence</th>
              <th scope="col">Suivi et Maintenance</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($packs as $row): ?>
            <tr>
              <td class="packs-table__pack"><?= siteEscape($row['pack']) ?></td>
              <td>
                <span class="pack-type pack-type--<?= ($row['type'] ?? '') === 'Pro' ? 'pro' : 'basic' ?>"><?= siteEscape($row['type'] ?? '') ?></span>
              </td>
              <td class="packs-table__modules"><?= siteEscape($row['modules'] ?? '') ?></td>
              <td class="packs-table__license"><?= siteEscape($row['license']) ?></td>
              <td class="packs-table__month">2&nbsp;$/mois</td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>
