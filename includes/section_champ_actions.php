<section id="champ-actions" class="alt">
  <div class="container">
    <div class="section-head reveal">
      <span class="label-tag">Champ d'actions</span>
      <h2>Ce que IM-SYSTEM gere pour votre organisation</h2>
      <p class="section-lead">En une visite, vous savez exactement ou IM-SYSTEM intervient : de la tresorerie quotidienne au pilotage strategique, avec des modules adaptes a votre metier en RDC.</p>
    </div>
    <div class="scope-grid reveal">
      <?php foreach ($site['scope_actions'] as $a): ?>
      <article class="scope-card">
        <div class="scope-icon"><?= siteIcon($a['icon'] ?? '') ?></div>
        <h3><?= siteEscape($a['title']) ?></h3>
        <p class="scope-summary"><?= siteEscape($a['summary']) ?></p>
        <ul class="scope-list">
          <?php foreach ($a['actions'] as $act): ?>
          <li><?= siteEscape($act) ?></li>
          <?php endforeach; ?>
        </ul>
      </article>
      <?php endforeach; ?>
    </div>
    <div class="scope-cta reveal">
      <p><strong>IM-SYSTEM = un seul outil</strong> pour encaisser, comptabiliser, stocker, facturer, former vos equipes et piloter plusieurs sites — meme hors connexion.</p>
      <a href="#contact" class="btn btn-primary">Parler a un conseiller</a>
    </div>
  </div>
</section>
