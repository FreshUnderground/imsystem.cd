<?php
$heroSlides = $site['hero_slides'] ?? [];
if (empty($heroSlides)) {
    $heroSlides = function_exists('siteBrandHeroSlide')
        ? [siteBrandHeroSlide()]
        : [[
            'title' => 'L\'ERP multi-plateforme offline-first pour la RDC',
            'summary' => ($app['site_name'] ?? 'IM-SYSTEM') . ' sur PC, Mac, Linux, iPhone et Android — sync quasi instantanée avec Internet, opérations et données aussi hors ligne.',
            'category' => 'annonce',
            'category_label' => 'Produit',
            'date_label' => '',
            'version' => '',
            'image' => 'assets/images/screenshots/02_dashboard.png',
            'cta_label' => 'Demander une démo',
            'cta_url' => siteDemoAppUrl(),
            'body' => '',
            '_brand' => true,
        ]];
}
$slideCount = count($heroSlides);
?>
<header class="hero hero--slider" id="accueil" data-hero-slider data-autoplay="7000">
  <div class="hero-slider" aria-roledescription="carousel" aria-label="Actualités et offres IM-SYSTEM">
    <div class="hero-slider-track">
      <?php foreach ($heroSlides as $i => $slide):
        $isBrand = !empty($slide['_brand']);
        $cat = (string)($slide['category'] ?? 'nouveaute');
        $catSafe = preg_replace('/[^a-z0-9_]/', '', $cat) ?: 'nouveaute';
        $catLabel = (string)($slide['category_label'] ?? siteUpdateCategoryLabel($cat));
        $title = (string)($slide['title'] ?? '');
        $summary = (string)($slide['summary'] ?? '');
        if ($summary === '' && !empty($slide['body'])) {
            $summary = mb_strimwidth(strip_tags((string)$slide['body']), 0, 150, '…');
        }
        $img = (string)($slide['image'] ?? '');
        $updateId = (int)($slide['id'] ?? 0);
        $articleHref = $updateId > 0 ? siteArticleUrl($updateId) : siteNavHref('nouveautes');
        $ctaLabel = (string)($slide['cta_label'] ?? '');
        $ctaUrl = siteSafeHref((string)($slide['cta_url'] ?? ''));
        if ($isBrand) {
            if ($ctaLabel === '' || $ctaUrl === '' || $ctaUrl === '/demo') {
                $ctaLabel = 'Demander une démo';
                $ctaUrl = siteDemoAppUrl();
            }
        } else {
            // Articles : « Lire… » ouvre toujours la page dédiée (pas une ancre / URL cassée)
            $wantsRead = $ctaLabel === '' || preg_match('/lire|article|découvrir|suite|plus/iu', $ctaLabel);
            $ctaIsArticlePretty = (bool) preg_match('~^/article(\.php)?(\?|$)~i', $ctaUrl);
            if ($updateId > 0 && ($wantsRead || $ctaUrl === '' || $ctaUrl === '#' || str_starts_with($ctaUrl, '/#') || $ctaIsArticlePretty)) {
                $ctaLabel = $ctaLabel !== '' ? $ctaLabel : 'Lire l\'article';
                $ctaUrl = $articleHref;
            } elseif ($ctaLabel === '' || $ctaUrl === '') {
                $ctaLabel = 'Lire l\'article';
                $ctaUrl = $articleHref;
            }
        }
        $imageHref = $isBrand
            ? siteDemoAppUrl()
            : ($updateId > 0 ? $articleHref : ($ctaUrl !== '' ? $ctaUrl : siteNavHref('nouveautes')));
        $dateLabel = (string)($slide['date_label'] ?? '');
        $version = (string)($slide['version'] ?? '');
      ?>
      <article
        class="hero-slide<?= $i === 0 ? ' is-active' : '' ?>"
        data-slide="<?= $i ?>"
        role="group"
        aria-roledescription="slide"
        aria-label="<?= ($i + 1) . ' / ' . $slideCount ?>"
        <?= $i === 0 ? '' : 'aria-hidden="true"' ?>
      >
        <?php if ($img !== ''): ?>
        <a href="<?= siteEscape($imageHref) ?>" class="hero-slide-bg-link" data-cta="hero_image_<?= (int)$i ?>" aria-label="Ouvrir l&#39;article : <?= siteEscape($title) ?>">
          <div class="hero-slide-bg" style="background-image:url('<?= siteEscape($img) ?>')"></div>
        </a>
        <?php else: ?>
        <div class="hero-slide-bg hero-slide-bg--empty" aria-hidden="true"></div>
        <?php endif; ?>
        <div class="hero-slide-shade" aria-hidden="true"></div>

        <div class="container hero-slide-content">
          <div class="hero-slide-copy">
            <div class="hero-slide-meta">
              <span class="hero-slide-badge hero-slide-badge--<?= siteEscape($catSafe) ?>"><?= siteEscape($catLabel) ?></span>
              <?php if ($dateLabel !== ''): ?>
              <time class="hero-slide-date"><?= siteEscape($dateLabel) ?></time>
              <?php endif; ?>
              <?php if ($version !== ''): ?>
              <span class="hero-slide-version"><?= siteEscape($version) ?></span>
              <?php endif; ?>
            </div>
            <?php if ($isBrand): ?>
            <h1><?= siteEscape($title) ?></h1>
            <?php else: ?>
            <h2 class="hero-slide-title">
              <?php if ($updateId > 0): ?>
              <a href="<?= siteEscape($articleHref) ?>" class="hero-slide-title-link"><?= siteEscape($title) ?></a>
              <?php else: ?>
              <?= siteEscape($title) ?>
              <?php endif; ?>
            </h2>
            <?php endif; ?>
            <?php if ($summary !== ''): ?>
            <p class="hero-lead"><?= siteEscape($summary) ?></p>
            <?php endif; ?>
            <div class="hero-cta">
              <?php if ($isBrand): ?>
              <a href="<?= siteEscape($ctaUrl !== '' ? $ctaUrl : siteDemoAppUrl()) ?>" class="btn btn-primary" target="_blank" rel="noopener" data-cta="hero_slide_<?= (int)$i ?>"><?= siteEscape($ctaLabel) ?></a>
              <a href="<?= siteEscape(siteDemoAppUrl()) ?>" class="btn btn-ghost" target="_blank" rel="noopener" data-cta="demo_hero">Essayer l&#39;application</a>
              <?php else: ?>
              <a href="<?= siteEscape($ctaUrl !== '' ? $ctaUrl : $articleHref) ?>" class="btn btn-primary" data-cta="hero_slide_<?= (int)$i ?>"><?= siteEscape($ctaLabel !== '' ? $ctaLabel : 'Lire l\'article') ?></a>
              <a href="<?= siteEscape(siteDemoAppUrl()) ?>" class="btn btn-ghost" target="_blank" rel="noopener" data-cta="demo_hero_slide">Demander une démo</a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>

    <?php if ($slideCount > 1): ?>
    <div class="hero-slider-ui" aria-label="Navigation du slider">
      <div class="container hero-slider-ui-inner">
        <div class="hero-slider-mid">
          <div class="hero-slider-dots" role="tablist" aria-label="Choisir un article">
            <?php for ($d = 0; $d < $slideCount; $d++): ?>
            <button
              type="button"
              class="hero-slider-dot<?= $d === 0 ? ' is-active' : '' ?>"
              data-hero-dot="<?= $d ?>"
              role="tab"
              aria-selected="<?= $d === 0 ? 'true' : 'false' ?>"
              aria-label="Article <?= $d + 1 ?>"
            ></button>
            <?php endfor; ?>
          </div>
          <div class="hero-slider-progress" aria-hidden="true"><span data-hero-progress></span></div>
        </div>
        <div class="hero-slider-right">
          <span class="hero-slider-counter" data-hero-counter aria-live="polite">
            <strong>01</strong><span>/<?= str_pad((string)$slideCount, 2, '0', STR_PAD_LEFT) ?></span>
          </span>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <?php if (!empty($site['stats'])): ?>
  <div class="container hero-stats-bar">
    <div class="hero-stats">
      <?php foreach ($site['stats'] as $s): ?>
      <div class="hero-stat">
        <strong><?= siteEscape($s['value']) ?></strong>
        <span><?= siteEscape($s['label']) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</header>
