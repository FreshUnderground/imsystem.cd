<section id="clients" class="alt clients-early saas-clients" aria-labelledby="clients-title">
  <div class="container">
    <header class="clients-intro reveal">
      <p class="clients-intro__label">Confiance terrain</p>
      <h2 id="clients-title" class="clients-intro__title">Déjà le choix des organisations en RDC</h2>
      <p class="clients-intro__text">
        Commerces, écoles, hôtels et institutions digitalisent leur gestion au quotidien avec <strong>IM-SYSTEM</strong> — déployé et accompagné sur le terrain par <strong>INVESTEE-GROUP</strong>.
      </p>
    </header>

    <?php
    $clientsWithLogo = array_values(array_filter($trustedClients, static function ($c) {
        return !empty($c['logo_url']);
    }));
    ?>
    <?php if ($clientsWithLogo): ?>
    <div class="clients-scroll-wrap reveal">
      <div class="clients-scroll" data-clients-scroll data-gallery="clients" tabindex="0" role="region" aria-label="Clients — défilement horizontal">
        <?php foreach ($clientsWithLogo as $i => $c):
          $logo = siteResolveMediaUrl($c['logo_url']);
          $since = (string)($c['since'] ?? $c['since_year'] ?? '');
          $sector = trim((string)($c['sector'] ?? ''));
          $city = trim((string)($c['city'] ?? ''));
          $status = trim((string)($c['status'] ?? 'Actif'));
        ?>
        <article class="client-card" style="--i:<?= (int)$i ?>">
          <div class="client-card__logo-wrap">
            <button type="button" class="client-card__logo gallery-trigger"
              data-gallery="clients"
              data-index="<?= (int)$i ?>"
              data-src="<?= siteEscape($logo) ?>"
              data-caption="<?= siteEscape($c['name'] . ' — ' . $city . ($sector !== '' ? ' · ' . $sector : '')) ?>"
              aria-label="Logo de <?= siteEscape($c['name']) ?>">
              <img src="<?= siteEscape($logo) ?>" alt="<?= siteEscape($c['name']) ?>" loading="lazy" />
            </button>
            <span class="client-card__status">
              <span class="client-card__status-dot" aria-hidden="true"></span>
              <?= siteEscape($status) ?>
            </span>
          </div>
          <div class="client-card__body">
            <h3 class="client-card__name"><?= siteEscape($c['name']) ?></h3>
            <?php if ($city !== '' || $sector !== ''): ?>
            <p class="client-card__meta">
              <?php if ($city !== ''): ?><span><?= siteEscape($city) ?></span><?php endif; ?>
              <?php if ($city !== '' && $sector !== ''): ?><span class="client-card__sep" aria-hidden="true">·</span><?php endif; ?>
              <?php if ($sector !== ''): ?><span class="client-card__sector"><?= siteEscape($sector) ?></span><?php endif; ?>
            </p>
            <?php endif; ?>
            <?php if (!empty($c['modules'])): ?>
            <p class="client-card__modules"><?= siteEscape($c['modules']) ?></p>
            <?php endif; ?>
            <?php if ($since !== ''): ?>
            <p class="client-card__since">Depuis <?= siteEscape($since) ?></p>
            <?php endif; ?>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="clients-dots" data-clients-dots role="tablist" aria-label="Position dans les clients"></div>
    <?php endif; ?>

    <div class="stability-box reveal">
      <div>
        <h3>Une plateforme suivie, pas abandonnée</h3>
        <p>Mises à jour régulières, synchronisation multi-appareils (PC, Mac, Linux, mobile), support local dans 7 bureaux et accompagnement à l'installation. Vous n'êtes jamais seul après l'achat de la licence.</p>
        <ul class="stability-list">
          <li>Équipe INVESTEE-GROUP basée à Butembo, Beni, Goma, Kinshasa, Lubumbashi, Bunia et Isiro</li>
          <li>Formation sur site et assistance technique en français</li>
          <li>Évolutions continues selon les retours des utilisateurs terrain</li>
        </ul>
      </div>
      <div class="stability-shot">
        <button type="button" class="gallery-trigger shot-open"
          data-gallery="stability"
          data-index="0"
          data-src="assets/images/screenshots/02_dashboard.png"
          data-caption="Interface réelle — Dashboard Universel"
          aria-label="Agrandir le tableau de bord">
          <img src="assets/images/screenshots/02_dashboard.png" alt="Tableau de bord IM-SYSTEM en utilisation" loading="lazy" />
          <span class="gallery-hint" aria-hidden="true">Agrandir</span>
        </button>
        <span class="shot-caption">Interface réelle — Dashboard Universel</span>
      </div>
    </div>
  </div>
</section>
