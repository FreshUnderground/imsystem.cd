<?php
$sectors = $site['sectors'] ?? [];
if (empty($sectors)) {
    return;
}
$count = count($sectors);
?>
<section id="secteurs" class="saas-sectors" aria-labelledby="secteurs-title">
  <div class="container">
    <div class="sectors-head reveal">
      <div class="sectors-head__copy">
        <p class="saas-eyebrow">Secteurs</p>
        <h2 id="secteurs-title">Des packs adaptés à chaque métier</h2>
        <p class="saas-lead sectors-lead">Choisissez le pack qui correspond à votre activité — défilez pour tout voir.</p>
      </div>
    </div>
  </div>

  <div class="sectors-scroll-wrap reveal">
    <div class="sectors-scroll" data-sectors-scroll tabindex="0" role="region" aria-label="Packs métiers — défilement horizontal">
      <?php foreach ($sectors as $i => $sec): ?>
      <article class="sector-card" style="--i: <?= (int)$i ?>">
        <div class="sector-card-head <?= siteEscape(siteSanitizeCssClass($sec['class'] ?? '')) ?>">
          <span class="icon"><?= siteIcon($sec['icon'] ?? '') ?></span>
          <span class="sector-card-title"><?= siteEscape($sec['title']) ?></span>
        </div>
        <div class="sector-card-body">
          <ul>
            <?php foreach (($sec['items'] ?? []) as $item): ?>
            <li><?= siteEscape($item) ?></li>
            <?php endforeach; ?>
          </ul>
          <a href="<?= siteEscape(siteNavHref('tarifs')) ?>" class="sector-price-link">Voir les tarifs →</a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if ($count > 1): ?>
  <div class="container">
    <div class="sectors-dots" data-sectors-dots role="tablist" aria-label="Position dans les packs"></div>
  </div>
  <?php endif; ?>
</section>
