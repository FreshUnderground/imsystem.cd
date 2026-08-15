<section id="apercu" class="alt">
  <div class="container">
    <div class="section-head reveal">
      <span class="label-tag">Aperçu du système</span>
      <h2>L'interface réelle IM-SYSTEM</h2>
      <p class="section-lead">Captures d'écran prises sur l'application Windows en production — pas de maquette fictive.</p>
    </div>
    <?php
    $shots = $site['screenshots_apercu'] ?? [];
    if (empty($shots)) {
        $shots = [
            ['image' => 'assets/images/screenshots/01_login.png', 'title' => 'Connexion sécurisée', 'tag' => 'Authentification'],
            ['image' => 'assets/images/screenshots/02_dashboard.png', 'title' => 'Dashboard universel', 'tag' => 'Pilotage'],
        ];
    }
    ?>
    <div class="screenshot-gallery reveal" data-gallery="apercu">
      <?php foreach ($shots as $i => $s):
        $src = (string)($s['image'] ?? $s['image_url'] ?? '');
        if ($src === '') {
            continue;
        }
      ?>
      <figure class="shot-card">
        <div class="shot-img-wrap">
          <button type="button" class="gallery-trigger shot-open"
            data-gallery="apercu"
            data-index="<?= (int)$i ?>"
            data-src="<?= siteEscape($src) ?>"
            data-caption="<?= siteEscape(($s['title'] ?? '') . (!empty($s['tag']) ? ' — ' . $s['tag'] : '')) ?>"
            aria-label="Agrandir : <?= siteEscape((string)($s['title'] ?? 'Capture')) ?>">
            <img src="<?= siteEscape($src) ?>" alt="<?= siteEscape((string)($s['title'] ?? '')) ?>" loading="lazy" />
            <span class="gallery-hint" aria-hidden="true">Agrandir</span>
          </button>
        </div>
        <figcaption>
          <?php if (!empty($s['tag'])): ?><span class="shot-tag"><?= siteEscape((string)$s['tag']) ?></span><?php endif; ?>
          <strong><?= siteEscape((string)($s['title'] ?? '')) ?></strong>
        </figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
