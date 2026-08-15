<section id="projet">
  <div class="container">
    <div class="about-grid reveal">
      <div>
        <span class="label-tag">Le projet</span>
        <h2 style="font-size:clamp(1.6rem,3vw,2.2rem);font-weight:800;margin-bottom:16px"><?= siteEscape($app['site_name']) ?> par <?= siteEscape($app['company']) ?></h2>
        <p style="color:var(--muted);margin-bottom:16px">IM-SYSTEM est l'ERP modulaire édité par INVESTEE-GROUP pour les entreprises, écoles, hôtels et institutions en RDC. Multi-plateforme (PC, Mac, Linux, iPhone, Android) et pensé pour le terrain : coupures Internet, double devise USD/CDF et normes OHADA.</p>
        <p style="color:var(--muted)">Notre champ d'actions couvre la gestion financière, commerciale, RH, éducative et sectorielle — avec des modules activables selon votre activité et un accompagnement humain dans 7 bureaux à travers le pays.</p>
        <ul class="about-points">
          <li>Accessible sur PC, Mac, Linux, smartphones et tablettes</li>
          <li>Sync quasi instantanée entre appareils ; mode hors ligne inclus</li>
          <li>Caisse, comptabilité, stocks, facturation et crédits</li>
          <li>Modules métier : école, hôtel, immobilier, véhicules, restauration</li>
          <li>Formation, déploiement et support par INVESTEE-GROUP</li>
        </ul>
      </div>
      <div class="about-visual reveal">
        <span class="label-tag" style="color:#ffb74d">Presence nationale</span>
        <h3 style="font-size:1.4rem;margin:12px 0 16px;font-weight:800">7 bureaux pour vous accompagner</h3>
        <p style="opacity:0.9;font-size:0.95rem;margin-bottom:20px">Demo, installation, formation et support technique depuis nos antennes locales.</p>
        <div class="offices-pills">
          <?php foreach ($app['offices'] as $city): ?>
          <span class="office-pill"><?= siteEscape($city) ?></span>
          <?php endforeach; ?>
        </div>
        <div style="margin-top:28px;display:flex;gap:12px;flex-wrap:wrap">
          <a href="<?= siteEscape($app['platform_url']) ?>" class="btn btn-ghost btn-sm" target="_blank" rel="noopener"><?= siteEscape(preg_replace('#^https?://#', '', (string)$app['platform_url'])) ?></a>
          <a href="tel:<?= siteEscape(preg_replace('/\s+/', '', $app['contact_phone'])) ?>" class="btn btn-ghost btn-sm"><?= siteEscape($app['contact_phone']) ?></a>
        </div>
      </div>
    </div>
  </div>
</section>
