<?php
$docs = $site['docs'] ?? [];
$tutorials = $site['tutorials'] ?? [];
$youtubeChannel = siteSafeHref((string)($site['youtube_channel'] ?? (function_exists('siteTutorialsUrl') ? siteTutorialsUrl() : '')));

$docCategories = [];
foreach ($docs as $d) {
    $c = trim((string)($d['category'] ?? 'Guide'));
    if ($c !== '' && !in_array($c, $docCategories, true)) {
        $docCategories[] = $c;
    }
}
?>
<section id="ressources" class="alt">
  <div class="container">
    <div class="section-head reveal">
      <span class="label-tag">Ressources</span>
      <h2>Documentation &amp; tutoriels vidéo</h2>
      <p class="section-lead">Manuel complet IM-SYSTEM — démarrage, modules métier, sync offline, support. Filtrez par catégorie ou ouvrez un guide.</p>
    </div>

    <div id="documentation" class="ressources-block reveal">
      <div class="ressources-block-head">
        <div>
          <h3>Documentation complète</h3>
          <p><?= count($docs) ?> guides — licence, caisse, stocks, école, hôtel, dépôt relais, ONG et plus.</p>
        </div>
      </div>

      <?php if (!empty($docs)): ?>
      <?php if (count($docCategories) > 1): ?>
      <div class="docs-filters" data-docs-filters role="tablist" aria-label="Filtrer la documentation">
        <button type="button" class="docs-filter is-active" data-docs-cat="all" role="tab" aria-selected="true">Tous</button>
        <?php foreach ($docCategories as $cat): ?>
        <button type="button" class="docs-filter" data-docs-cat="<?= siteEscape($cat) ?>" role="tab" aria-selected="false"><?= siteEscape($cat) ?></button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div class="docs-list" data-docs-list>
        <?php foreach ($docs as $doc):
          $cat = trim((string)($doc['category'] ?? 'Guide'));
          $slug = trim((string)($doc['slug'] ?? ''));
        ?>
        <article
          class="doc-card"
          data-doc-card
          data-doc-cat="<?= siteEscape($cat) ?>"
          <?= $slug !== '' ? 'id="doc-' . siteEscape($slug) . '"' : '' ?>
        >
          <button type="button" class="doc-card-toggle" aria-expanded="false" data-doc-toggle>
            <span class="doc-card-meta">
              <span class="doc-cat"><?= siteEscape($cat) ?></span>
              <strong><?= siteEscape((string)$doc['title']) ?></strong>
              <?php if (!empty($doc['summary'])): ?>
              <span class="doc-summary"><?= siteEscape((string)$doc['summary']) ?></span>
              <?php endif; ?>
            </span>
            <span class="doc-card-chevron" aria-hidden="true">+</span>
          </button>
          <div class="doc-card-body" hidden>
            <div class="doc-body-text"><?= nl2br(siteEscape((string)$doc['body'])) ?></div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <p class="docs-filter-empty" data-docs-empty hidden>Aucun guide dans cette catégorie.</p>
      <?php else: ?>
      <p class="ressources-empty">La documentation sera publiée ici. Contactez INVESTEE-GROUP pour une formation guidée.</p>
      <?php endif; ?>
    </div>

    <?php
    $playable = array_values(array_filter($tutorials, static fn($t) => !empty($t['youtube_id'])));
    ?>
    <?php if (!empty($playable) || $youtubeChannel !== ''): ?>
    <div id="tutos" class="ressources-block reveal">
      <div class="ressources-block-head">
        <h3>Tutoriels vidéo</h3>
        <p>Aperçu YouTube — cliquez pour lire la vidéo sur le site.</p>
        <?php if ($youtubeChannel !== ''): ?>
        <a class="btn btn-ghost btn-sm" href="<?= siteEscape($youtubeChannel) ?>" target="_blank" rel="noopener" data-cta="youtube_channel">Chaîne YouTube</a>
        <?php endif; ?>
      </div>
      <?php if (!empty($playable)): ?>
      <div class="tutos-grid">
        <?php foreach ($playable as $t):
          $ytId = (string)$t['youtube_id'];
          $thumb = (string)($t['thumb'] ?? siteYoutubeThumb($ytId));
        ?>
        <article class="tuto-card">
          <button
            type="button"
            class="tuto-preview"
            data-yt-play
            data-yt-id="<?= siteEscape($ytId) ?>"
            data-yt-title="<?= siteEscape((string)$t['title']) ?>"
            aria-label="Lire : <?= siteEscape((string)$t['title']) ?>"
          >
            <img src="<?= siteEscape($thumb) ?>" alt="" loading="lazy" width="480" height="270" />
            <span class="tuto-play" aria-hidden="true">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
            </span>
            <?php if (!empty($t['duration_label'])): ?>
            <span class="tuto-duration"><?= siteEscape((string)$t['duration_label']) ?></span>
            <?php endif; ?>
          </button>
          <div class="tuto-body">
            <h4><?= siteEscape((string)$t['title']) ?></h4>
            <?php if (!empty($t['summary'])): ?>
            <p><?= siteEscape((string)$t['summary']) ?></p>
            <?php endif; ?>
            <div class="tuto-actions">
              <button type="button" class="btn btn-primary btn-sm" data-yt-play data-yt-id="<?= siteEscape($ytId) ?>" data-yt-title="<?= siteEscape((string)$t['title']) ?>">Lire sur le site</button>
              <a class="btn btn-ghost btn-sm" href="<?= siteEscape((string)($t['watch_url'] ?? '')) ?>" target="_blank" rel="noopener">YouTube</a>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <p class="ressources-empty">
        Formez-vous avec notre équipe terrain —
        <a href="<?= siteEscape(siteRequestDemoUrl()) ?>">demandez une démonstration</a>
        ou consultez la documentation ci-dessus.
      </p>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
