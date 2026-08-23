<section id="faq">
  <div class="container">
    <div class="section-head reveal">
      <span class="label-tag">FAQ</span>
      <h2>Questions fréquentes</h2>
    </div>
    <div class="faq-list reveal">
      <?php foreach ($site['faq'] as $item): ?>
      <div class="faq-item">
        <button type="button" class="faq-q" aria-expanded="false"><?= siteEscape($item['q']) ?></button>
        <div class="faq-a"><p><?= siteEscape($item['a']) ?></p></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
