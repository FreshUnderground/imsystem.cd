<?php
/**
 * Installation IM-SYSTEM — bloqué hors APP_ENV=local
 */
require_once __DIR__ . '/config/env.php';
require_once __DIR__ . '/config/security.php';
siteRequireLocalOrAbort('install.php');

$cfg = require __DIR__ . '/config/database.php';
$app = require __DIR__ . '/config/app.php';
$message = '';
$success = false;
$error = '';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        siteRequireCsrf();
        $dsn = sprintf('mysql:host=%s;port=%s;charset=%s', $cfg['host'], $cfg['port'], $cfg['charset']);
        $pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$cfg['dbname']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$cfg['dbname']}`");
        require_once __DIR__ . '/config/site_helper.php';
        siteSeedData($pdo);
        $success = true;
        $message = 'Installation reussie ! La base « ' . $cfg['dbname'] . ' » est prete.';
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Installation — IM-SYSTEM</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet" />
  <style>
    body { font-family: "Plus Jakarta Sans", sans-serif; background: #f8fafc; margin: 0; padding: 40px 20px; }
    .box { max-width: 520px; margin: 0 auto; background: #fff; border-radius: 14px; padding: 32px; box-shadow: 0 4px 24px rgba(13,71,161,0.1); }
    h1 { color: #0d47a1; font-size: 1.5rem; margin-bottom: 8px; }
    p { color: #5c6b7a; line-height: 1.6; }
    .alert { padding: 14px; border-radius: 8px; margin: 16px 0; }
    .alert.ok { background: #e8f5e9; color: #1b5e20; }
    .alert.err { background: #ffebee; color: #b71c1c; }
    .btn { display: inline-block; background: #0d47a1; color: #fff; padding: 12px 24px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; text-decoration: none; margin-top: 16px; }
    code { background: #e3f2fd; padding: 2px 6px; border-radius: 4px; font-size: 0.9em; }
    ul { color: #5c6b7a; padding-left: 20px; }
  </style>
</head>
<body>
  <div class="box">
    <h1>Installation IM-SYSTEM</h1>
    <p>Environnement local uniquement (<code>APP_ENV=local</code>).</p>
    <ul>
      <li>Hote : <code><?= htmlspecialchars($cfg['host']) ?></code></li>
      <li>Base : <code><?= htmlspecialchars($cfg['dbname']) ?></code></li>
      <li>Utilisateur : <code><?= htmlspecialchars($cfg['username']) ?></code></li>
    </ul>
    <?php if ($success): ?>
      <div class="alert ok"><?= htmlspecialchars($message) ?></div>
      <a href="/" class="btn">Voir le site</a>
      <a href="admin/" class="btn" style="background:#ff6f00;margin-left:8px">Administration</a>
    <?php elseif ($error): ?>
      <div class="alert err"><?= htmlspecialchars($error) ?></div>
      <form method="post"><?= siteCsrfField() ?><button type="submit" class="btn">Reessayer</button></form>
    <?php else: ?>
      <form method="post"><?= siteCsrfField() ?><button type="submit" class="btn">Installer maintenant</button></form>
    <?php endif; ?>
  </div>
</body>
</html>
