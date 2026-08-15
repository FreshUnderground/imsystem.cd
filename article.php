<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/config/site_helper.php';
require_once __DIR__ . '/config/site_content.php';
siteRepairUtf16Assets();
$app = require __DIR__ . '/config/app.php';
$site = require __DIR__ . '/includes/site_data.php';

$isHomePage = false;
$articleId = max(0, (int)($_GET['id'] ?? 0));
$article = null;
$related = [];
$dbOk = false;

try {
    $db = siteGetDb();
    siteEnsureTables($db);
    siteEnsureContentTables($db);
    $dbOk = true;
    $article = siteGetUpdateById($db, $articleId, true);
    if ($article) {
        $all = siteGetUpdates($db, true, 8, false);
        foreach ($all as $u) {
            if ((int)($u['id'] ?? 0) === $articleId) {
                continue;
            }
            $related[] = $u;
            if (count($related) >= 3) {
                break;
            }
        }
    }
    $site = siteMergeDynamicContent($db, $site);
} catch (Throwable $e) {
    $dbOk = false;
}

if (!$article) {
    http_response_code(404);
    $pageTitle = 'Article introuvable | ' . $app['site_name'];
    $metaDescription = 'Cet article n\'existe pas ou n\'est plus publié.';
    $ogImage = siteImgUrl([], 'og_image', rtrim($app['base_url'], '/') . '/' . ltrim($app['logo_url'], '/'));
} else {
    $pageTitle = $article['title'] . ' | ' . $app['site_name'];
    $metaDescription = ($article['summary'] ?? '') !== ''
        ? (string)$article['summary']
        : mb_strimwidth(strip_tags((string)($article['body'] ?? '')), 0, 160, '…');
    $ogImage = !empty($article['image'])
        ? (preg_match('~^https?://~i', (string)$article['image'])
            ? (string)$article['image']
            : rtrim($app['base_url'], '/') . '/' . ltrim((string)$article['image'], '/'))
        : (rtrim($app['base_url'], '/') . '/' . ltrim($app['logo_url'], '/'));
    $canonicalUrl = siteArticleAbsoluteUrl($articleId);
    $ogType = 'article';
}

require __DIR__ . '/includes/page_top.php';

$catClass = [
    'nouveaute' => 'cat-new',
    'mise_a_jour' => 'cat-update',
    'correction' => 'cat-fix',
    'annonce' => 'cat-news',
    'offre' => 'cat-new',
    'info' => 'cat-news',
];
?>

<main class="article-page">
  <div class="container article-wrap">
    <nav class="article-breadcrumb" aria-label="Fil d'Ariane">
      <a href="<?= siteEscape(siteNavHref('accueil')) ?>">Accueil</a>
      <span aria-hidden="true">/</span>
      <a href="<?= siteEscape(siteNavHref('nouveautes')) ?>">Nouveautés</a>
      <?php if ($article): ?>
      <span aria-hidden="true">/</span>
      <span><?= siteEscape(mb_strimwidth($article['title'], 0, 48, '…')) ?></span>
      <?php endif; ?>
    </nav>

    <?php if (!$article): ?>
    <div class="article-empty">
      <h1>Article introuvable</h1>
      <p>Cette publication n'existe pas ou a été retirée.</p>
      <a href="<?= siteEscape(siteNavHref('nouveautes')) ?>" class="btn btn-primary">Voir les nouveautés</a>
    </div>
    <?php else:
      $cat = $article['category'] ?? 'nouveaute';
      $label = $article['category_label'] ?? siteUpdateCategoryLabel((string)$cat);
      $cls = $catClass[$cat] ?? 'cat-new';
    ?>
    <article class="article-detail">
      <header class="article-header">
        <div class="article-meta">
          <span class="update-cat <?= siteEscape($cls) ?>"><?= siteEscape($label) ?></span>
          <?php if (!empty($article['version'])): ?>
          <span class="update-version"><?= siteEscape($article['version']) ?></span>
          <?php endif; ?>
          <?php if (!empty($article['date_label'])): ?>
          <time class="update-date" datetime="<?= siteEscape($article['date'] ?? '') ?>"><?= siteEscape($article['date_label']) ?></time>
          <?php endif; ?>
        </div>
        <h1><?= siteEscape($article['title']) ?></h1>
        <?php if (!empty($article['summary'])): ?>
        <p class="article-lead"><?= siteEscape($article['summary']) ?></p>
        <?php endif; ?>
      </header>

      <?php if (!empty($article['image'])): ?>
      <figure class="article-cover">
        <img src="<?= siteEscape($article['image']) ?>" alt="<?= siteEscape($article['title']) ?>" />
      </figure>
      <?php endif; ?>

      <div class="article-body">
        <?= nl2br(siteEscape($article['body'] ?? '')) ?>
      </div>

      <?php
        $share = siteArticleShareLinks(
            $articleId,
            (string)$article['title'],
            (string)($article['summary'] ?? '')
        );
      ?>
      <div class="article-share" aria-label="Partager cet article">
        <span class="article-share-label">Partager</span>
        <div class="article-share-btns">
          <a class="article-share-btn wa" href="<?= siteEscape($share['whatsapp']) ?>" target="_blank" rel="noopener noreferrer" data-cta="share_whatsapp">WhatsApp</a>
          <a class="article-share-btn fb" href="<?= siteEscape($share['facebook']) ?>" target="_blank" rel="noopener noreferrer" data-cta="share_facebook">Facebook</a>
          <a class="article-share-btn tw" href="<?= siteEscape($share['twitter']) ?>" target="_blank" rel="noopener noreferrer" data-cta="share_x">X</a>
          <a class="article-share-btn li" href="<?= siteEscape($share['linkedin']) ?>" target="_blank" rel="noopener noreferrer" data-cta="share_linkedin">LinkedIn</a>
          <button type="button" class="article-share-btn copy" id="articleCopyLink" data-copy-url="<?= siteEscape($share['url']) ?>">Copier le lien</button>
        </div>
      </div>

      <footer class="article-actions">
        <a href="<?= siteEscape(siteDemoAppUrl()) ?>" class="btn btn-primary" target="_blank" rel="noopener" data-cta="article_demo">Demander une démo</a>
        <a href="<?= siteEscape(siteDemoAppUrl()) ?>" class="btn btn-outline" target="_blank" rel="noopener" data-cta="article_try">Essayer l'application</a>
        <a href="<?= siteEscape(siteNavHref('nouveautes')) ?>" class="btn btn-ghost-dark">← Toutes les nouveautés</a>
      </footer>
    </article>

    <?php if ($related): ?>
    <aside class="article-related">
      <h2>À lire aussi</h2>
      <div class="article-related-grid">
        <?php foreach ($related as $u):
          $href = siteArticleUrl((int)($u['id'] ?? 0));
          $rLabel = $u['category_label'] ?? siteUpdateCategoryLabel((string)($u['category'] ?? 'nouveaute'));
        ?>
        <a class="article-related-card" href="<?= siteEscape($href) ?>">
          <?php if (!empty($u['image'])): ?>
          <img src="<?= siteEscape($u['image']) ?>" alt="" loading="lazy" />
          <?php endif; ?>
          <div>
            <span class="article-related-cat"><?= siteEscape($rLabel) ?></span>
            <strong><?= siteEscape($u['title']) ?></strong>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </aside>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</main>

<?php require __DIR__ . '/includes/page_footer.php'; ?>
