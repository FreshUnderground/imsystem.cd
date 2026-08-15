<?php $logos = $site['partner_logos'] ?? []; if (empty($logos)) return; ?>
<section class="partners-carousel-section" id="logos-partenaires" aria-label="Logos partenaires">
  <div class="container">
    <p class="carousel-label">Ils nous font confiance &mdash; partenaires & clients</p>
  </div>
  <div class="logo-carousel-wrap">
    <div class="logo-carousel-track">
      <?php for ($dup = 0; $dup < 2; $dup++): foreach ($logos as $logo): ?>
      <a class="logo-carousel-item" href="<?= siteEscape($logo['url'] ?: '#') ?>" <?= !empty($logo['url']) && $logo['url'] !== '#' ? 'target="_blank" rel="noopener"' : '' ?> title="<?= siteEscape($logo['name']) ?>">
        <img src="<?= siteEscape($logo['logo_url']) ?>" alt="<?= siteEscape($logo['name']) ?>" loading="lazy" />
      </a>
      <?php endforeach; endfor; ?>
    </div>
  </div>
</section>
