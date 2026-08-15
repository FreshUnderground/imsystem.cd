<?php
$team = $site['team'] ?? [];
$team = array_values(array_filter($team, static function ($m) {
    return !empty($m['name']);
}));
if (empty($team)) {
    return;
}

$initialsOf = static function (string $name): string {
    $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if ($parts === []) {
        return '?';
    }
    $a = mb_strtoupper(mb_substr($parts[0], 0, 1));
    $b = count($parts) > 1 ? mb_strtoupper(mb_substr($parts[count($parts) - 1], 0, 1)) : '';
    return $a . $b;
};
?>
<section id="equipe" class="team-section" aria-labelledby="equipe-title">
  <div class="team-section__bg" aria-hidden="true"></div>
  <div class="container">
    <div class="team-head reveal">
      <div class="team-head__copy">
        <p class="saas-eyebrow">Notre équipe</p>
        <h2 id="equipe-title">Des experts à votre service</h2>
        <p class="section-lead team-lead">
          Déploiement, formation et support IM-SYSTEM — depuis <strong>Butembo</strong>, avec une présence dans <strong>7&nbsp;villes</strong> de la RDC.
        </p>
      </div>
    </div>
  </div>

  <div class="team-scroll-wrap reveal">
    <div class="team-scroll" data-team-scroll data-gallery="team" tabindex="0" role="region" aria-label="Équipe — défilement horizontal">
      <?php foreach ($team as $i => $m):
        $photo = trim((string)($m['photo'] ?? ''));
        $name = (string)($m['name'] ?? '');
        $role = (string)($m['role'] ?? '');
        $city = (string)($m['city'] ?? '');
        $bio = (string)($m['bio'] ?? '');
        $initials = $initialsOf($name);
      ?>
      <article class="team-card" style="--i:<?= (int)$i ?>">
        <div class="team-card__media">
          <?php if ($photo !== ''): ?>
          <button type="button" class="team-avatar gallery-trigger"
            data-gallery="team"
            data-index="<?= (int)$i ?>"
            data-src="<?= siteEscape($photo) ?>"
            data-caption="<?= siteEscape($name . ($role !== '' ? ' — ' . $role : '')) ?>"
            aria-label="Photo de <?= siteEscape($name) ?>">
            <img src="<?= siteEscape($photo) ?>" alt="<?= siteEscape($name) ?>" loading="lazy"
                 onerror="this.remove();this.parentNode.classList.add('is-fallback');this.parentNode.setAttribute('data-initials','<?= siteEscape($initials) ?>');" />
            <span class="gallery-hint" aria-hidden="true">Agrandir</span>
          </button>
          <?php else: ?>
          <div class="team-avatar team-avatar--initials" aria-hidden="true"><span><?= siteEscape($initials) ?></span></div>
          <?php endif; ?>
        </div>
        <div class="team-card__body">
          <?php if ($role !== ''): ?><p class="team-role"><?= siteEscape($role) ?></p><?php endif; ?>
          <h3 class="team-name"><?= siteEscape($name) ?></h3>
          <?php if ($city !== ''): ?>
          <p class="team-city">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-6-5.3-6-10a6 6 0 1 1 12 0c0 4.7-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/></svg>
            <?= siteEscape($city) ?>
          </p>
          <?php endif; ?>
          <?php if ($bio !== ''): ?><p class="team-bio"><?= siteEscape($bio) ?></p><?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="team-dots" data-team-dots role="tablist" aria-label="Position dans l’équipe"></div>
</section>
