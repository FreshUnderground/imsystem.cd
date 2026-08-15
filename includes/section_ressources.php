<?php
$docs = $site['docs'] ?? [];
$tutorials = $site['tutorials'] ?? [];
$youtubeChannel = siteSafeHref((string)($site['youtube_channel'] ?? (function_exists('siteTutorialsUrl') ? siteTutorialsUrl() : '')));
?>
<section id="ressources" class="alt">
  <div class="container">
    <div class="section-head reveal">
      <span class="label-tag">Ressources</span>
      <h2>Documentation &amp; tutoriels vidéo</h2>
      <p class="section-lead">Guides intégrés au site et vidéos YouTube avec aperçu et lecture directement ici.</p>
    </div>

    <div id="documentation" class="ressources-block reveal">
      <div class="ressources-block-head">
        <h3>Documentation</h3>
        <p>Articles et guides IM-SYSTEM à consulter sur place.</p>
      </div>
      <?php if (!empty($docs)): ?>
      <div class="docs-list">
        <?php foreach ($docs as $doc): ?>
        <article class="doc-card" data-doc-card>
          <button type="button" class="doc-card-toggle" aria-expanded="false" data-doc-toggle>
            <span class="doc-card-meta">
              <span class="doc-cat"><?= siteEscape((string)($doc['category'] ?? 'Guide')) ?></span>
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
      <?php else: ?>
      <p class="ressources-empty">La documentation sera publiée ici. Contactez INVESTEE-GROUP pour une formation guidée.</p>
      <?php endif; ?>
    </div>

    <div id="tutos" class="ressources-block reveal">
      <div class="ressources-block-head">
        <h3>Tutoriels vidéo</h3>
        <p>Aperçu YouTube — cliquez pour lire la vidéo sur le site.</p>
        <?php if ($youtubeChannel !== ''): ?>
        <a class="btn btn-ghost btn-sm" href="<?= siteEscape($youtubeChannel) ?>" target="_blank" rel="noopener" data-cta="youtube_channel">Chaîne YouTube</a>
        <?php endif; ?>
      </div>
      <?php
      $playable = array_values(array_filter($tutorials, static fn($t) => !empty($t['youtube_id'])));
      ?>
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
      <p class="ressources-empty">Les tutoriels vidéo seront publiés ici. Ajoutez-les dans l’admin (<strong>Docs &amp; tutos</strong>) ou contactez INVESTEE-GROUP.</p>
      <?php endif; ?>
    </div>
  </div>
</section>
