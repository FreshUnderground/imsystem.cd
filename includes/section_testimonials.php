<?php
$testimonials = array_values(array_filter($site['testimonials'] ?? [], static function ($t) {
    return !empty($t['quote']) && !empty($t['author']);
}));
if (empty($testimonials)) {
    return;
}

$initialsOf = static function (array $t): string {
    $ini = trim((string)($t['initials'] ?? ''));
    if ($ini !== '') {
        return mb_strtoupper(mb_substr($ini, 0, 3));
    }
    $name = trim((string)($t['author'] ?? ''));
    $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if ($parts === []) {
        return '?';
    }
    $a = mb_strtoupper(mb_substr($parts[0], 0, 1));
    $b = count($parts) > 1 ? mb_strtoupper(mb_substr($parts[count($parts) - 1], 0, 1)) : '';
    return $a . $b;
};

$renderStars = static function (): void {
    echo '<div class="t-stars" aria-label="5 étoiles sur 5">';
    for ($s = 0; $s < 5; $s++) {
        echo '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.5l2.9 6.2 6.8.7-5.1 4.6 1.4 6.7L12 17.8 5.9 20.7l1.4-6.7L2.2 9.4l6.8-.7L12 2.5z"/></svg>';
    }
    echo '</div>';
};

$renderAvatar = static function (array $t, int $gIndex, string $gallery = 'testimonials') use ($initialsOf): void {
    $photo = trim((string)($t['photo'] ?? ''));
    $author = (string)$t['author'];
    $org = (string)($t['org'] ?? '');
    $initials = $initialsOf($t);
    if ($photo !== '') {
        echo '<button type="button" class="t-avatar gallery-trigger"'
            . ' data-gallery="' . siteEscape($gallery) . '"'
            . ' data-index="' . (int)$gIndex . '"'
            . ' data-src="' . siteEscape($photo) . '"'
            . ' data-caption="' . siteEscape($author . ($org !== '' ? ' — ' . $org : '')) . '"'
            . ' aria-label="Photo de ' . siteEscape($author) . '">';
        echo '<img src="' . siteEscape($photo) . '" alt="' . siteEscape($author) . '" loading="lazy"'
            . ' onerror="this.remove();this.parentNode.classList.add(\'is-fallback\');this.parentNode.setAttribute(\'data-initials\',\'' . siteEscape($initials) . '\');" />';
        echo '</button>';
    } else {
        echo '<div class="t-avatar is-fallback" aria-hidden="true" data-initials="' . siteEscape($initials) . '"></div>';
    }
};

$featured = array_shift($testimonials);
$rest = $testimonials;
$count = 1 + count($rest);
?>
<section id="temoignages" class="saas-testimonials" aria-labelledby="temoignages-title">
  <div class="t-ambient" aria-hidden="true"></div>
  <div class="container">
    <header class="t-intro reveal">
      <p class="t-intro__label">Témoignages</p>
      <h2 id="temoignages-title" class="t-intro__title">Ils pilotent avec IM-SYSTEM</h2>
      <p class="t-intro__text">
        Des retours terrain d’écoles, commerces et cabinets qui nous font confiance au quotidien.
      </p>
    </header>

    <div class="t-stories reveal" data-gallery="testimonials">
      <?php
        $author = (string)$featured['author'];
        $org = (string)($featured['org'] ?? '');
      ?>
      <figure class="t-featured">
        <div class="t-featured__glow" aria-hidden="true"></div>
        <div class="t-featured__mark" aria-hidden="true">
          <svg width="48" height="36" viewBox="0 0 48 36" fill="none">
            <path d="M0 36V21.6C0 9.6 6.4 2.1 19.2 0L21.6 6.6C14.4 8.4 10.8 12.3 10.8 18.6H19.2V36H0Zm26.4 0V21.6C26.4 9.6 32.8 2.1 45.6 0L48 6.6C40.8 8.4 37.2 12.3 37.2 18.6H45.6V36H26.4Z" fill="currentColor"/>
          </svg>
        </div>
        <?php $renderStars(); ?>
        <blockquote>
          <p><?= siteEscape($featured['quote']) ?></p>
        </blockquote>
        <figcaption class="t-author t-author--featured">
          <?php $renderAvatar($featured, 0); ?>
          <div class="t-author__meta">
            <strong><?= siteEscape($author) ?></strong>
            <?php if ($org !== ''): ?><span><?= siteEscape($org) ?></span><?php endif; ?>
            <?php if (!empty($featured['since'])): ?>
            <span class="t-since">Client depuis <?= siteEscape($featured['since']) ?></span>
            <?php endif; ?>
          </div>
        </figcaption>
      </figure>

      <?php if ($rest): ?>
      <div class="t-grid">
        <?php foreach ($rest as $i => $t):
          $author = (string)$t['author'];
          $org = (string)($t['org'] ?? '');
          $gIndex = $i + 1;
        ?>
        <figure class="t-card">
          <div class="t-card__mark" aria-hidden="true">
            <svg width="28" height="22" viewBox="0 0 48 36" fill="none">
              <path d="M0 36V21.6C0 9.6 6.4 2.1 19.2 0L21.6 6.6C14.4 8.4 10.8 12.3 10.8 18.6H19.2V36H0Zm26.4 0V21.6C26.4 9.6 32.8 2.1 45.6 0L48 6.6C40.8 8.4 37.2 12.3 37.2 18.6H45.6V36H26.4Z" fill="currentColor"/>
            </svg>
          </div>
          <?php $renderStars(); ?>
          <blockquote>
            <p><?= siteEscape($t['quote']) ?></p>
          </blockquote>
          <figcaption class="t-author">
            <?php $renderAvatar($t, $gIndex); ?>
            <div class="t-author__meta">
              <strong><?= siteEscape($author) ?></strong>
              <?php if ($org !== ''): ?><span><?= siteEscape($org) ?></span><?php endif; ?>
              <?php if (!empty($t['since'])): ?>
              <span class="t-since">Client depuis <?= siteEscape($t['since']) ?></span>
              <?php endif; ?>
            </div>
          </figcaption>
        </figure>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <?php if ($count >= 2): ?>
    <p class="t-footnote reveal">
      <span class="t-footnote__dot" aria-hidden="true"></span>
      <?= (int)$count ?> avis vérifiés · clients IM-SYSTEM en RDC
    </p>
    <?php endif; ?>
  </div>
</section>
