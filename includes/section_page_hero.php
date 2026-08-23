<?php
if (empty($pageHeroTitle)) {
    return;
}
?>
<section class="page-hero" aria-labelledby="page-hero-title">
  <div class="container">
    <?php if (!empty($pageHeroEyebrow)): ?>
    <p class="page-hero-eyebrow"><?= siteEscape($pageHeroEyebrow) ?></p>
    <?php endif; ?>
    <h1 id="page-hero-title"><?= siteEscape($pageHeroTitle) ?></h1>
    <?php if (!empty($pageHeroLead)): ?>
    <p class="page-hero-lead"><?= siteEscape($pageHeroLead) ?></p>
    <?php endif; ?>
  </div>
</section>
