<?php
$updates = $site['updates'] ?? [];
if (empty($updates) && function_exists('siteDefaultUpdatesSeed')) {
    $updates = siteDefaultUpdatesSeed();
}
$catClass = [
    'nouveaute' => 'cat-new',
    'mise_a_jour' => 'cat-update',
    'correction' => 'cat-fix',
    'annonce' => 'cat-news',
    'offre' => 'cat-new',
    'info' => 'cat-news',
];
?>
<section id="nouveautes" class="updates-section alt">
  <div class="container">
    <div class="updates-head reveal">
      <div class="updates-head__copy">
        <span class="label-tag">Actualités produit</span>
        <h2>Nouveautés &amp; mises à jour</h2>
        <p class="section-lead updates-lead">Suivez l'évolution d'IM-SYSTEM : nouvelles fonctions, correctifs, versions et annonces INVESTEE-GROUP.</p>
      </div>
    </div>
  </div>

  <?php if (empty($updates)): ?>
  <div class="container">
    <p class="ressources-empty reveal">Aucune actualité publiée pour le moment.</p>
  </div>
  <?php else: ?>
  <div class="updates-scroll-wrap reveal">
    <div class="updates-scroll" data-updates-scroll tabindex="0" role="region" aria-label="Nouveautés — défilement horizontal">
      <?php foreach ($updates as $i => $u):
        $cat = $u['category'] ?? 'nouveaute';
        $label = $u['category_label'] ?? (function_exists('siteUpdateCategoryLabel') ? siteUpdateCategoryLabel($cat) : $cat);
        $cls = $catClass[$cat] ?? 'cat-new';
        $dateLabel = $u['date_label'] ?? ($u['date'] ?? '');
        $bodyPreview = ($u['summary'] ?? '') !== ''
          ? $u['summary']
          : mb_strimwidth(preg_replace('/\s+/', ' ', (string)($u['body'] ?? '')), 0, 160, '…');
        $uid = (int)($u['id'] ?? 0);
        $articleHref = $uid > 0 ? siteArticleUrl($uid) : siteNavHref('nouveautes');
      ?>
      <article class="update-card<?= !empty($u['featured']) ? ' featured' : '' ?>" id="update-<?= $uid ?>" style="--i:<?= (int)$i ?>">
        <div class="update-meta">
          <span class="update-cat <?= siteEscape($cls) ?>"><?= siteEscape($label) ?></span>
          <?php if (!empty($u['version'])): ?>
          <span class="update-version"><?= siteEscape($u['version']) ?></span>
          <?php endif; ?>
          <?php if ($dateLabel !== ''): ?>
          <time class="update-date" datetime="<?= siteEscape($u['date'] ?? '') ?>"><?= siteEscape($dateLabel) ?></time>
          <?php endif; ?>
        </div>
        <?php if (!empty($u['image'])): ?>
        <a href="<?= siteEscape($articleHref) ?>" class="update-thumb" aria-label="Lire : <?= siteEscape($u['title']) ?>">
          <img src="<?= siteEscape($u['image']) ?>" alt="<?= siteEscape($u['title']) ?>" loading="lazy" />
        </a>
        <?php endif; ?>
        <h3><a href="<?= siteEscape($articleHref) ?>" class="update-title-link"><?= siteEscape($u['title']) ?></a></h3>
        <p class="update-summary"><?= siteEscape($bodyPreview) ?></p>
        <a href="<?= siteEscape($articleHref) ?>" class="update-read-link">Lire l&#39;article →</a>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="updates-dots" data-updates-dots role="tablist" aria-label="Position dans les nouveautés"></div>
  <div class="container">
    <div class="updates-cta reveal">
      <p>Vous êtes client ? Contactez le support pour activer les dernières versions sur votre licence.</p>
      <a href="/demo" class="btn btn-primary">Demander une mise à jour</a>
    </div>
  </div>
  <?php endif; ?>
</section>
