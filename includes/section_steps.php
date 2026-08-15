<section class="alt" id="demarrage">
  <div class="container">
    <div class="section-head reveal">
      <span class="label-tag">Mise en route</span>
      <h2>Opérationnel en 3 étapes</h2>
    </div>
    <div class="steps reveal">
      <?php foreach ($site['steps'] as $step): ?>
      <article class="step-card">
        <div class="step-num"><?= siteEscape($step['num']) ?></div>
        <h3><?= siteEscape($step['title']) ?></h3>
        <p><?= siteEscape($step['desc']) ?></p>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
