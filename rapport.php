<?php
/**
 * Prévisualisation publique d'un rapport client (lien tokenisé).
 * URL: /rapport.php?t=TOKEN[&format=pdf]
 */
require_once __DIR__ . '/config/site_helper.php';
require_once __DIR__ . '/config/crm.php';
require_once __DIR__ . '/config/tenant_reports.php';
require_once __DIR__ . '/config/pdf_export.php';
$app = require __DIR__ . '/config/app.php';

$token = trim((string)($_GET['t'] ?? ''));
$format = strtolower(trim((string)($_GET['format'] ?? 'html')));

if ($token === '') {
    http_response_code(400);
    echo 'Lien invalide.';
    exit;
}

try {
    $db = siteGetDb();
    crmEnsureTables($db);
    $link = crmGetShareLink($db, $token);
    if (!$link || !crmShareLinkIsValid($link)) {
        http_response_code(403);
        echo 'Lien expiré ou révoqué.';
        exit;
    }
    crmBumpShareLinkView($db, (int)$link['id']);
    $report = tenantReportBuildForClient(
        $db,
        (int)$link['client_id'],
        (string)$link['period_start'],
        (string)$link['period_end']
    );
    if ($format === 'pdf') {
        $safe = preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string)($report['client']['name'] ?? 'client'));
        pdfExportReport($report, 'rapport-' . $safe . '.pdf');
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Erreur de génération du rapport.';
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Rapport IM-SYSTEM — <?= siteEscape((string)($report['client']['name'] ?? '')) ?></title>
  <style>
    body{margin:0;background:#f6f8f7;color:#1a1a1a}
    .rpt-top{background:#0d4f3c;color:#fff;padding:14px 20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
    .rpt-top a{color:#fff;text-decoration:none;border:1px solid rgba(255,255,255,.4);padding:6px 12px;border-radius:6px;font-size:.9rem}
    <?= tenantReportCss() ?>
  </style>
</head>
<body>
  <div class="rpt-top">
    <strong>IM-SYSTEM · Rapport partagé</strong>
    <a href="?t=<?= urlencode($token) ?>&amp;format=pdf">Télécharger PDF</a>
  </div>
  <?= tenantReportRenderHtml($report, true) ?>
</body>
</html>
