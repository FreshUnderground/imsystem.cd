<?php
$modules = $site['modules'] ?? [];
$modules = array_values(array_filter($modules, static function ($m) {
    return !empty($m['name']);
}));
if ($modules === []) {
    return;
}

if (function_exists('siteEnrichModuleItem')) {
    $modules = array_map('siteEnrichModuleItem', $modules);
}

$cats = [];
foreach ($modules as $m) {
    $c = (string)($m['cat'] ?? '');
    if ($c !== '' && !in_array($c, $cats, true)) {
        $cats[] = $c;
    }
}
?>
<section id="modules" class="saas-modules" aria-labelledby="modules-title">
  <div class="container">
    <header class="modules-intro reveal">
      <p class="modules-intro__label">Modularité</p>
      <h2 id="modules-title" class="modules-intro__title"><?= count($modules) ?>+ modules à la carte</h2>
      <p class="modules-intro__text">
        Cliquez sur un module pour découvrir sa description, son fonctionnement, son utilité, son champ d’action et ses détails.
      </p>
    </header>

    <div class="module-toolbar reveal">
      <label class="module-filter-label" for="moduleFilter">Filtrer</label>
      <select id="moduleFilter" aria-label="Filtrer les modules">
        <option value="all">Tous les modules</option>
        <?php foreach ($cats as $cat): ?>
        <option value="<?= siteEscape($cat) ?>"><?= siteEscape($cat) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="modules-grid reveal">
      <?php foreach ($modules as $i => $m): ?>
      <button
        type="button"
        class="module-chip<?= !empty($m['highlight']) ? ' highlight' : '' ?>"
        data-module-cat="<?= siteEscape((string)($m['cat'] ?? '')) ?>"
        data-module-open="<?= (int)$i ?>"
        aria-haspopup="dialog"
        aria-label="<?= siteEscape((string)$m['name']) ?> — ouvrir la fiche"
      >
        <span class="module-chip__icon" aria-hidden="true"><?= siteIcon($m['icon'] ?? '') ?></span>
        <span class="module-chip__body">
          <strong><?= siteEscape((string)$m['name']) ?></strong>
          <small><?= siteEscape((string)($m['cat'] ?? '')) ?></small>
        </span>
      </button>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="module-modal" id="moduleModal" hidden role="dialog" aria-modal="true" aria-labelledby="moduleModalTitle">
    <div class="module-modal__backdrop" data-module-close tabindex="-1"></div>
    <div class="module-modal__panel" role="document">
      <button type="button" class="module-modal__close" data-module-close aria-label="Fermer">&times;</button>
      <header class="module-modal__head">
        <span class="module-modal__icon" id="moduleModalIcon" aria-hidden="true"></span>
        <div>
          <p class="module-modal__cat" id="moduleModalCat"></p>
          <h3 id="moduleModalTitle"></h3>
          <p class="module-modal__summary" id="moduleModalSummary"></p>
        </div>
      </header>
      <div class="module-modal__body">
        <section class="module-modal__block">
          <h4>Description</h4>
          <p id="moduleModalDescription"></p>
        </section>
        <section class="module-modal__block">
          <h4>Fonctionnement</h4>
          <p id="moduleModalHow"></p>
        </section>
        <section class="module-modal__block">
          <h4>Utilité</h4>
          <p id="moduleModalUtility"></p>
        </section>
        <section class="module-modal__block">
          <h4>Champ d’action</h4>
          <ul id="moduleModalScope" class="module-modal__list"></ul>
        </section>
        <section class="module-modal__block">
          <h4>Détails</h4>
          <ul id="moduleModalDetails" class="module-modal__list"></ul>
        </section>
      </div>
      <footer class="module-modal__foot">
        <a href="<?= siteEscape(siteNavHref('contact')) ?>" class="btn btn-primary" data-cta="module_contact">Demander ce module</a>
        <a href="<?= siteEscape(siteRequestDemoUrl()) ?>" class="btn btn-ghost" data-cta="module_demo">Demander une démo</a>
        <a href="<?= siteEscape(siteTryAppUrl()) ?>" class="btn btn-ghost" target="_blank" rel="noopener" data-cta="try_app_module">Essayer l'application</a>
      </footer>
    </div>
  </div>

  <script type="application/json" id="modulesData"><?= json_encode(array_map(static function ($m) {
      return [
          'icon' => (string)($m['icon'] ?? ''),
          'name' => (string)($m['name'] ?? ''),
          'cat' => (string)($m['cat'] ?? ''),
          'summary' => (string)($m['summary'] ?? ''),
          'description' => (string)($m['description'] ?? ''),
          'how_it_works' => (string)($m['how_it_works'] ?? ''),
          'utility' => (string)($m['utility'] ?? ''),
          'scope' => array_values($m['scope'] ?? []),
          'details' => array_values($m['details'] ?? []),
      ];
  }, $modules), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) ?></script>
</section>
