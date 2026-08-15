<div class="trust-bar">
  <div class="container trust-inner">
    <span class="trust-label">Déjà adopté par</span>
    <div class="trust-tags">
      <?php foreach (array_slice($trustedClients, 0, 6) as $c): ?>
      <span class="trust-tag trust-tag-client"><?= siteEscape($c['name']) ?></span>
      <?php endforeach; ?>
      <a href="#clients" class="trust-tag trust-tag-more">Voir tous les clients</a>
    </div>
  </div>
</div>
