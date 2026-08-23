<?php
function admNavClass(string $t, string $tab): string {
    return $t === $tab ? 'active' : '';
}
function admCmsNavClass(string $t, string $tab, array $cmsTabs): string {
    return $t === $tab ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <?php if (str_starts_with((string)($tab ?? ''), 'finance_')): ?>
  <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate" />
  <meta http-equiv="Pragma" content="no-cache" />
  <?php endif; ?>
  <title><?= siteEscape($pageHeading) ?> — Admin IM-SYSTEM</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="css/admin.css?v=17" />
  <?= siteCsrfMeta() ?>
</head>
<body class="<?= adminLoggedIn() ? 'admin-app' : 'admin-login-page' ?>">

<?php if (!adminLoggedIn()): ?>
<div class="admin-login-wrap">
  <div class="admin-login-brand">
    <div class="logo-mark">IM</div>
    <h1>IM-SYSTEM</h1>
    <p>Espace administration du site vitrine</p>
  </div>
  <div class="admin-login-card">
    <h2>Connexion sécurisée</h2>
    <?php if ($loginError): ?><div class="admin-alert err"><?= siteEscape($loginError) ?></div><?php endif; ?>
    <form method="post" class="admin-form">
      <?= siteCsrfField() ?>
      <div class="admin-field">
        <label for="login_email">Email</label>
        <input type="email" id="login_email" name="login_email" autofocus placeholder="admin@imsystem.cd" autocomplete="username" />
      </div>
      <div class="admin-field">
        <label for="login_password">Mot de passe</label>
        <input type="password" id="login_password" name="login_password" required placeholder="Saisissez votre mot de passe" autocomplete="current-password" />
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%">Se connecter</button>
    </form>
    <div class="admin-login-hint">Compte créé depuis <code>ADMIN_PASSWORD_HASH</code> / <code>ADMIN_EMAIL</code> au premier démarrage. Email optionnel en compatibilité legacy.</div>
  </div>
</div>

<?php else: ?>
<div class="admin-overlay" id="admOverlay"></div>
<div class="admin-shell">
  <aside class="admin-sidebar" id="admSidebar">
    <div class="admin-sidebar-brand">
      <div class="mark">IM</div>
      <div><strong>IM-SYSTEM</strong><span>INVESTEE-GROUP</span></div>
    </div>
    <nav class="admin-nav">
      <div class="admin-nav-group">
        <div class="admin-nav-label">Principal</div>
        <a href="?tab=dashboard" class="<?= admNavClass('dashboard', $tab) ?>"><span class="ico">&#9632;</span> Tableau de bord</a>
        <?php if (adminCan('users')): ?>
        <a href="?tab=users" class="<?= admNavClass('users', $tab) ?>"><span class="ico">&#9787;</span> Utilisateurs</a>
        <?php endif; ?>
      </div>
      <div class="admin-nav-group">
        <div class="admin-nav-label">Cycle client</div>
        <?php if (adminCan('crm_clients')): ?>
        <a href="?tab=crm_clients" class="<?= in_array($tab, ['crm_clients','crm_client','crm_client_form'], true) ? 'active' : '' ?>"><span class="ico">&#9783;</span> Clients CRM</a>
        <?php endif; ?>
        <?php if (adminCan('crm_subscriptions')): ?>
        <a href="?tab=crm_subscriptions" class="<?= admNavClass('crm_subscriptions', $tab) ?>"><span class="ico">$</span> Suivi &amp; recouvrement</a>
        <?php endif; ?>
        <?php if (adminCan('crm_tickets')): ?>
        <a href="?tab=crm_tickets" class="<?= in_array($tab, ['crm_tickets','crm_ticket','crm_ticket_form'], true) ? 'active' : '' ?>"><span class="ico">&#9998;</span> Tickets
          <?php
            $ticketBadge = (int)($crmAlerts['tickets_a_valider'] ?? 0);
            if ($ticketBadge < 1) {
                $ticketBadge = (int)($crmAlerts['tickets_open'] ?? 0);
            }
          ?>
          <?php if ($ticketBadge > 0): ?><span class="badge"><?= $ticketBadge ?></span><?php endif; ?>
        </a>
        <?php endif; ?>
        <?php if (adminCan('crm_feedback')): ?>
        <a href="?tab=crm_feedback" class="<?= admNavClass('crm_feedback', $tab) ?>"><span class="ico">!</span> Feedback app
          <?php if (!empty($crmAlerts['feedback_new'])): ?><span class="badge"><?= (int)$crmAlerts['feedback_new'] ?></span><?php endif; ?>
        </a>
        <?php endif; ?>
        <?php if (adminCan('crm_reports')): ?>
        <a href="?tab=crm_reports" class="<?= in_array($tab, ['crm_reports','crm_report'], true) ? 'active' : '' ?>"><span class="ico">&#9783;</span> Pilotage</a>
        <?php endif; ?>
        <?php if (adminCan('crm_contracts')): ?>
        <a href="?tab=crm_contracts" class="<?= admNavClass('crm_contracts', $tab) ?>"><span class="ico">§</span> Contrats</a>
        <?php endif; ?>
        <?php if (adminCan('crm_sync')): ?>
        <a href="?tab=crm_sync" class="<?= admNavClass('crm_sync', $tab) ?>"><span class="ico">&#8644;</span> Sync
          <?php if (!empty($crmAlerts['sync_errors']) || !empty($crmAlerts['sync_stale'])): ?><span class="badge"><?= (int)(($crmAlerts['sync_errors'] ?? 0) + ($crmAlerts['sync_stale'] ?? 0)) ?></span><?php endif; ?>
        </a>
        <?php endif; ?>
      </div>
      <?php if (adminCan('finance') || adminCan('finance_caisse') || adminCan('finance_plan') || adminFinanceCanSeePlan()): ?>
      <div class="admin-nav-group">
        <div class="admin-nav-label">Direction &amp; caisse</div>
        <?php if (adminCan('finance')): ?>
        <a href="?tab=finance_dashboard" class="<?= admNavClass('finance_dashboard', $tab) ?>"><span class="ico">&#9632;</span> Direction</a>
        <?php endif; ?>
        <?php if (adminCan('finance_caisse') || adminCan('finance')): ?>
        <a href="?tab=finance_caisse" class="<?= in_array($tab, ['finance_caisse','finance_receipt'], true) ? 'active' : '' ?>"><span class="ico">$</span> Caisse</a>
        <a href="?tab=finance_dossiers" class="<?= admNavClass('finance_dossiers', $tab) ?>"><span class="ico">&#128193;</span> Dossiers</a>
        <?php endif; ?>
        <?php if (adminCan('finance_plan') || adminCan('finance') || adminFinanceCanSeePlan()): ?>
        <a href="?tab=finance_plan" class="<?= admNavClass('finance_plan', $tab) ?>"><span class="ico">&#9745;</span> Planification
          <?php if (!empty($adminOpenTasks)): ?><span class="badge"><?= (int)$adminOpenTasks ?></span><?php endif; ?>
        </a>
        <?php endif; ?>
        <?php if (adminCan('finance')): ?>
        <a href="?tab=finance_treasury" class="<?= admNavClass('finance_treasury', $tab) ?>"><span class="ico">&#9830;</span> Trésorerie</a>
        <a href="?tab=finance_budget" class="<?= admNavClass('finance_budget', $tab) ?>"><span class="ico">&#9638;</span> Budget</a>
        <a href="?tab=finance_profitability" class="<?= admNavClass('finance_profitability', $tab) ?>"><span class="ico">%</span> Rentabilité</a>
        <?php endif; ?>
      </div>
      <?php endif; ?>
      <div class="admin-nav-group">
        <div class="admin-nav-label">Contenu site</div>
        <a href="?tab=trusted" class="<?= admNavClass('trusted', $tab) ?>"><span class="ico">&#9733;</span> Logos vitrine</a>
        <a href="?tab=trusted_form" class="<?= admNavClass('trusted_form', $tab) ?>"><span class="ico">+</span> <?= $editTrusted ? 'Modifier logo' : 'Nouveau logo' ?></a>
        <a href="?tab=clients" class="<?= admNavClass('clients', $tab) ?>"><span class="ico">&#9783;</span> Secteurs vitrine</a>
        <a href="?tab=form" class="<?= admNavClass('form', $tab) ?>"><span class="ico">+</span> <?= $editClient ? 'Modifier secteur' : 'Nouveau secteur' ?></a>
      </div>
      <div class="admin-nav-group">
        <div class="admin-nav-label">ERP &amp; licences</div>
        <a href="?tab=licences" class="<?= admNavClass('licences', $tab) ?>"><span class="ico">&#128273;</span> Licences ERP</a>
      </div>
      <div class="admin-nav-group">
        <div class="admin-nav-label">Communication</div>
        <a href="?tab=messages" class="<?= admNavClass('messages', $tab) ?>">
          <span class="ico">&#9993;</span> Messages
          <?php if ($unreadCount > 0): ?><span class="badge"><?= (int)$unreadCount ?></span><?php endif; ?>
        </a>
      </div>
      <div class="admin-nav-group">
        <div class="admin-nav-label">Produit &amp; offres</div>
        <a href="?tab=updates" class="<?= admNavClass('updates', $tab) ?>"><span class="ico">&#9733;</span> Articles / Slider</a>
        <a href="?tab=modules" class="<?= admNavClass('modules', $tab) ?>"><span class="ico">&#9638;</span> Modules</a>
        <a href="?tab=sectors" class="<?= admNavClass('sectors', $tab) ?>"><span class="ico">&#9737;</span> Packs métiers</a>
        <a href="?tab=pricing" class="<?= admNavClass('pricing', $tab) ?>"><span class="ico">$</span> Tarifs</a>
      </div>
      <div class="admin-nav-group">
        <div class="admin-nav-label">Interface &amp; médias</div>
        <a href="?tab=captures" class="<?= admNavClass('captures', $tab) ?>"><span class="ico">&#9635;</span> Captures</a>
        <a href="?tab=interface" class="<?= admNavClass('interface', $tab) ?>"><span class="ico">&#9638;</span> Interface (widgets)</a>
        <a href="?tab=images" class="<?= admNavClass('images', $tab) ?>"><span class="ico">&#9728;</span> Images site</a>
        <a href="?tab=stats" class="<?= admNavClass('stats', $tab) ?>"><span class="ico">#</span> Chiffres clés</a>
      </div>
      <div class="admin-nav-group">
        <div class="admin-nav-label">Contenu &amp; ressources</div>
        <a href="?tab=faq" class="<?= admNavClass('faq', $tab) ?>"><span class="ico">?</span> FAQ</a>
        <a href="?tab=resources" class="<?= admNavClass('resources', $tab) ?>"><span class="ico">&#128218;</span> Docs &amp; tutos</a>
        <a href="?tab=testimonials" class="<?= admNavClass('testimonials', $tab) ?>"><span class="ico">&#10077;</span> Témoignages</a>
        <a href="?tab=team" class="<?= admNavClass('team', $tab) ?>"><span class="ico">&#9786;</span> Equipe</a>
        <a href="?tab=partners_logos" class="<?= admNavClass('partners_logos', $tab) ?>"><span class="ico">&#8734;</span> Partenaires</a>
        <a href="?tab=blocks" class="<?= admNavClass('blocks', $tab) ?>"><span class="ico">{ }</span> Blocs avances</a>
      </div>
    </nav>
    <div class="admin-sidebar-foot">
      <?php if ($adminUser): ?>
      <div style="padding:8px 12px;font-size:.8rem;opacity:.85"><?= siteEscape($adminUser['name'] ?? '') ?><br><span style="opacity:.7"><?= siteEscape(adminFormatRoles(adminUserRoles($adminUser))) ?></span></div>
      <?php endif; ?>
      <a href="../" target="_blank"><span class="ico">&#8599;</span> Voir le site</a>
      <form method="post" style="margin:0">
        <?= siteCsrfField() ?>
        <input type="hidden" name="action" value="logout" />
        <button type="submit" class="danger" style="background:none;border:none;color:inherit;cursor:pointer;width:100%;text-align:left;padding:0;font:inherit"><span class="ico">&#10140;</span> Déconnexion</button>
      </form>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <div style="display:flex;align-items:center;gap:12px">
        <button type="button" class="admin-menu-toggle" id="admMenuToggle" aria-label="Menu">&#9776;</button>
        <div>
          <h1><?= siteEscape($pageHeading) ?></h1>
          <?php if ($pageSub): ?><p><?= siteEscape($pageSub) ?></p><?php endif; ?>
        </div>
      </div>
      <div class="admin-topbar-actions">
        <?php if (adminLoggedIn()): ?>
        <div class="admin-bell" id="admBell">
          <button type="button" class="admin-bell-btn" id="admBellBtn" aria-expanded="false" aria-label="Notifications">
            Alertes
            <?php if ($adminNotifUnread > 0): ?><span class="admin-bell-count"><?= (int)$adminNotifUnread ?></span><?php endif; ?>
          </button>
          <div class="admin-bell-panel" id="admBellPanel" hidden>
            <div class="admin-bell-head">
              <strong>Notifications</strong>
              <?php if ($adminNotifUnread > 0): ?>
              <form method="post" style="margin:0"><?= siteCsrfField() ?>
                <input type="hidden" name="action" value="notif_read_all" />
                <input type="hidden" name="tab" value="<?= siteEscape($tab) ?>" />
                <button type="submit" class="btn btn-ghost btn-sm">Tout lu</button>
              </form>
              <?php endif; ?>
            </div>
            <div class="admin-bell-list">
              <?php foreach (array_slice($adminNotifs, 0, 8) as $n): ?>
              <a class="admin-bell-item <?= empty($n['is_read']) ? 'is-unread' : '' ?>" href="<?= siteEscape((string)($n['link'] ?? 'index.php?tab=notifications')) ?><?= str_contains((string)($n['link'] ?? ''), '?') ? '&' : '?' ?>notif=<?= (int)$n['id'] ?>">
                <span class="admin-bell-title"><?= siteEscape((string)$n['title']) ?></span>
                <span class="admin-bell-meta"><?= siteEscape(adminFormatNotificationTime((string)$n['created_at'])) ?></span>
              </a>
              <?php endforeach; ?>
              <?php if (!$adminNotifs): ?>
              <div class="admin-bell-empty">Aucune notification.</div>
              <?php endif; ?>
            </div>
            <a class="admin-bell-foot" href="?tab=notifications">Voir tout</a>
          </div>
        </div>
        <?php endif; ?>
        <a href="../" target="_blank" class="btn btn-ghost btn-sm">Apercu site</a>
        <?php if (in_array($tab, ['trusted', 'clients'], true)): ?>
        <a href="?tab=<?= $tab === 'trusted' ? 'trusted_form' : ($tab === 'clients' ? 'form' : 'messages') ?>" class="btn btn-primary btn-sm">+ Ajouter</a>
        <?php endif; ?>
        <?php if (in_array($tab, ['crm_clients', 'crm_client'], true) && adminCan('crm_clients')): ?>
        <a href="?tab=crm_client_form" class="btn btn-primary btn-sm">+ Nouveau client</a>
        <?php endif; ?>
      </div>
    </header>

    <main class="admin-content">
      <div class="admin-alerts">
        <?php if ($dbError): ?><div class="admin-alert err"><?= siteEscape($dbError) ?> — <a href="../install.php">Installer la base</a></div><?php endif; ?>
        <?php if ($actionError): ?><div class="admin-alert err"><?= siteEscape($actionError) ?></div><?php endif; ?>
        <?php
        $flashShown = false;
        $adminFlash = $_SESSION['admin_flash'] ?? null;
        if (is_array($adminFlash)) {
            unset($_SESSION['admin_flash']);
            $flashType = (($adminFlash['type'] ?? '') === 'err') ? 'err' : 'ok';
            $flashText = (string)($adminFlash['text'] ?? '');
            if ($flashText !== '') {
                echo '<div class="admin-alert ' . $flashType . '">' . siteEscape($flashText) . '</div>';
                $flashShown = true;
            }
        }
        ?>
        <?php if (isset($_GET['msg']) && !$flashShown): ?>
          <div class="admin-alert ok" data-auto>
            <?php if (($_GET['msg'] ?? '') === 'reseeded'): ?>Contenu de démonstration réinitialisé.<?php else: ?>Enregistrement effectué avec succès.<?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

<?php if ($tab === 'dashboard'):
      $licenceCount = count($cms['licences'] ?? []);
      $licenceActive = 0;
      foreach (($cms['licences'] ?? []) as $_lic) {
          if (($_lic['status'] ?? '') === 'active') {
              $licenceActive++;
          }
      }
      $crmTotal = array_sum($crmPipelineCounts ?: []);
?>
      <div class="admin-stats">
        <div class="admin-stat">
          <div class="stat-icon green">&#128273;</div>
          <div><div class="stat-val"><?= (int)$licenceActive ?></div><div class="stat-lbl">Licences ERP actives</div></div>
        </div>
        <div class="admin-stat">
          <div class="stat-icon blue">&#9783;</div>
          <div><div class="stat-val"><?= (int)$crmTotal ?></div><div class="stat-lbl">Clients CRM</div></div>
        </div>
        <div class="admin-stat">
          <div class="stat-icon purple">&#9998;</div>
          <div><div class="stat-val"><?= (int)($crmAlerts['tickets_open'] ?? 0) ?></div><div class="stat-lbl">Tickets ouverts</div></div>
        </div>
        <div class="admin-stat">
          <div class="stat-icon orange">&#9993;</div>
          <div><div class="stat-val"><?= (int)$unreadCount ?></div><div class="stat-lbl">Messages non lus</div></div>
        </div>
      </div>

      <?php if (!empty($crmAlerts) && array_sum($crmAlerts) > 0): ?>
      <div class="admin-card">
        <div class="admin-card-head"><div><h2>Alertes cycle client</h2><p>Échéances, licences et feedback</p></div></div>
        <div class="admin-card-body">
          <div class="admin-quick">
            <?php if (!empty($crmAlerts['collections_late'])): ?>
            <a href="?tab=crm_subscriptions"><span class="q-ico">$</span><strong>Échéances en retard / à relancer</strong><span><?= (int)$crmAlerts['collections_late'] ?></span></a>
            <?php endif; ?>
            <?php if (!empty($crmAlerts['subscriptions_expiring'])): ?>
            <a href="?tab=crm_subscriptions"><span class="q-ico">!</span><strong>Abonnements &lt; 30 j</strong><span><?= (int)$crmAlerts['subscriptions_expiring'] ?></span></a>
            <?php endif; ?>
            <?php if (!empty($crmAlerts['licences_expiring'])): ?>
            <a href="?tab=licences"><span class="q-ico">&#128273;</span><strong>Licences &lt; 30 j</strong><span><?= (int)$crmAlerts['licences_expiring'] ?></span></a>
            <?php endif; ?>
            <?php if (!empty($crmAlerts['bugs_general'])): ?>
            <a href="?tab=crm_feedback&amp;general=1"><span class="q-ico">!</span><strong>Bugs GENERAUX (maj version?)</strong><span><?= (int)$crmAlerts['bugs_general'] ?></span></a>
            <?php endif; ?>
            <?php if (!empty($crmAlerts['bugs_new']) || !empty($crmAlerts['feedback_new'])): ?>
            <a href="?tab=crm_feedback"><span class="q-ico">!</span><strong>Bugs / feedback nouveaux</strong><span><?= (int)(($crmAlerts['bugs_new'] ?? 0) ?: ($crmAlerts['feedback_new'] ?? 0)) ?></span></a>
            <?php endif; ?>
            <?php if (!empty($crmAlerts['sync_general'])): ?>
            <a href="?tab=crm_sync&amp;general=1"><span class="q-ico">&#8644;</span><strong>Sync GENERALES</strong><span><?= (int)$crmAlerts['sync_general'] ?></span></a>
            <?php endif; ?>
            <?php if (!empty($crmAlerts['tickets_a_valider'])): ?>
            <a href="?tab=crm_tickets&amp;validation=a_valider"><span class="q-ico">&#10003;</span><strong>Tickets à valider</strong><span><?= (int)$crmAlerts['tickets_a_valider'] ?></span></a>
            <?php endif; ?>
            <?php if (!empty($crmAlerts['tickets_open'])): ?>
            <a href="?tab=crm_tickets"><span class="q-ico">&#9998;</span><strong>Tickets ouverts</strong><span><?= (int)$crmAlerts['tickets_open'] ?></span></a>
            <?php endif; ?>
            <?php if (!empty($crmAlerts['sync_stale']) || !empty($crmAlerts['sync_errors'])): ?>
            <a href="?tab=crm_sync"><span class="q-ico">&#8644;</span><strong>Sync à surveiller</strong><span><?= (int)(($crmAlerts['sync_stale'] ?? 0) + ($crmAlerts['sync_errors'] ?? 0)) ?></span></a>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <?php if (!empty($crmPipelineCounts)): ?>
      <div class="admin-card">
        <div class="admin-card-head">
          <div><h2>Pipeline clients</h2><p>Prospect → licence → formation → suivi</p></div>
          <a href="?tab=crm_clients" class="btn btn-primary btn-sm">Ouvrir CRM</a>
        </div>
        <div class="admin-card-body">
          <div class="admin-stats">
            <?php foreach (crmPipelineStatuses() as $sk => $sl): ?>
            <a href="?tab=crm_clients&amp;status=<?= urlencode($sk) ?>" class="admin-stat" style="text-decoration:none;color:inherit">
              <div><div class="stat-val"><?= (int)($crmPipelineCounts[$sk] ?? 0) ?></div><div class="stat-lbl"><?= siteEscape($sl) ?></div></div>
            </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <?php if (!empty($adminOpenTasks) || $adminNotifUnread > 0): ?>
      <div class="admin-card">
        <div class="admin-card-head">
          <div><h2>Mes tâches</h2><p>Alertes tant que la tâche n’est pas marquée terminée</p></div>
          <a href="?tab=finance_plan" class="btn btn-primary btn-sm">Ouvrir</a>
        </div>
        <div class="admin-card-body">
          <div class="admin-stats">
            <a href="?tab=finance_plan" class="admin-stat" style="text-decoration:none;color:inherit">
              <div><div class="stat-val"><?= (int)$adminOpenTasks ?></div><div class="stat-lbl">Tâches à faire</div></div>
            </a>
            <a href="?tab=notifications" class="admin-stat" style="text-decoration:none;color:inherit">
              <div><div class="stat-val"><?= (int)$adminNotifUnread ?></div><div class="stat-lbl">Notifications non lues</div></div>
            </a>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <?php if (adminCan('finance') || adminCan('finance_caisse') || adminCan('finance_plan') || adminFinanceCanSeePlan()): ?>
      <div class="admin-card">
        <div class="admin-card-head">
          <div><h2>Direction &amp; caisse</h2><p>Pilotage bureau INVESTEE</p></div>
        </div>
        <div class="admin-card-body">
          <div class="admin-quick">
            <?php if (adminCan('finance')): ?>
            <a href="?tab=finance_dashboard"><span class="q-ico">&#9632;</span><strong>Brief &amp; COMEX</strong><span>Lundi + KPIs mensuels</span></a>
            <a href="?tab=finance_treasury"><span class="q-ico">&#9830;</span><strong>Trésorerie</strong><span>Banque + 30/60/90 j</span></a>
            <a href="?tab=finance_budget"><span class="q-ico">&#9638;</span><strong>Budget</strong><span>Annuel prévu / réalisé</span></a>
            <?php endif; ?>
            <?php if (adminCan('finance_caisse') || adminCan('finance')): ?>
            <a href="?tab=finance_caisse"><span class="q-ico">$</span><strong>Caisse bureau</strong><span>Entrées / sorties + reçus</span></a>
            <a href="?tab=finance_dossiers"><span class="q-ico">&#128193;</span><strong>Dossiers / installations</strong><span>Encaissé, achats, solde chantier</span></a>
            <?php endif; ?>
            <?php if (adminCan('finance_plan') || adminCan('finance') || adminFinanceCanSeePlan()): ?>
            <a href="?tab=finance_plan"><span class="q-ico">&#9745;</span><strong>Planification</strong><span><?= $adminOpenTasks ? ((int)$adminOpenTasks . ' à faire') : 'Semaine &amp; réalisations' ?></span></a>
            <?php endif; ?>
            <?php if (adminCan('crm_subscriptions')): ?>
            <a href="?tab=crm_subscriptions"><span class="q-ico">!</span><strong>Créances</strong><span>Recouvrement &amp; âge</span></a>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <div class="admin-card">
        <div class="admin-card-head">
          <div><h2>Licences ERP</h2><p>Gérez les clés clients, modules et PCs depuis le back-office</p></div>
          <a href="?tab=licences" class="btn btn-primary btn-sm">Ouvrir Licences ERP</a>
        </div>
        <div class="admin-card-body">
          <p style="margin:0;color:var(--adm-muted);font-size:.9rem">
            <?= (int)$licenceCount ?> licence(s) au catalogue — <?= (int)$licenceActive ?> active(s).
            Création, suspension, renouvellement (+12 mois) et modules inclus se font uniquement ici dans l’admin.
          </p>
        </div>
      </div>
      <div class="admin-card">
        <div class="admin-card-head"><div><h2>Actions rapides</h2><p>Gerez le contenu du site en quelques clics</p></div></div>
        <div class="admin-card-body">
          <div class="admin-quick">
            <a href="?tab=crm_clients"><span class="q-ico">&#9783;</span><strong>Clients CRM</strong><span><?= (int)$crmTotal ?> fiches</span></a>
            <a href="?tab=licences"><span class="q-ico">&#128273;</span><strong>Licences ERP</strong><span><?= (int)$licenceCount ?> licences</span></a>
            <a href="?tab=crm_tickets"><span class="q-ico">&#9998;</span><strong>Tickets</strong><span>Suivi &amp; corrections</span></a>
            <a href="?tab=updates"><span class="q-ico">&#9733;</span><strong>Articles / Slider</strong><span><?= count($cms['updates'] ?? []) ?> publications</span></a>
            <a href="?tab=modules"><span class="q-ico">&#9638;</span><strong>Modules</strong><span><?= count($cms['modules'] ?? []) ?> modules</span></a>
            <a href="?tab=sectors"><span class="q-ico">&#9737;</span><strong>Packs métiers</strong><span><?= count($cms['sectors'] ?? []) ?> packs</span></a>
            <a href="?tab=pricing"><span class="q-ico">$</span><strong>Tarifs</strong><span>Formules + tableau packs</span></a>
            <a href="?tab=captures"><span class="q-ico">&#9635;</span><strong>Captures</strong><span>Aperçu &amp; modules en images</span></a>
            <a href="?tab=interface"><span class="q-ico">&#9638;</span><strong>Interface</strong><span>Widgets tableau de bord</span></a>
            <a href="?tab=resources"><span class="q-ico">&#128218;</span><strong>Docs &amp; tutos</strong><span>Guides et vidéos YouTube</span></a>
            <a href="?tab=trusted_form"><span class="q-ico">&#9733;</span><strong>Ajouter un client</strong><span>Logo obligatoire + galerie</span></a>
            <a href="?tab=form"><span class="q-ico">&#9783;</span><strong>Nouveau cas d'usage</strong><span>Secteur + capture ecran</span></a>
            <a href="?tab=messages"><span class="q-ico">&#9993;</span><strong>Lire les messages</strong><span>Formulaire de contact</span></a>
            <a href="?tab=faq"><span class="q-ico">?</span><strong>FAQ</strong><span><?= count($cms['faq'] ?? []) ?> questions</span></a>
            <a href="?tab=testimonials"><span class="q-ico">&#10077;</span><strong>Témoignages</strong><span>Photo obligatoire</span></a>
            <a href="?tab=team"><span class="q-ico">&#9786;</span><strong>Équipe</strong><span>Photo obligatoire</span></a>
            <a href="?tab=images"><span class="q-ico">&#9728;</span><strong>Images site</strong><span>Hero et bannières</span></a>
          </div>

          <h3 style="margin-top:28px;font-size:1rem">Carte du contenu (site ↔ admin)</h3>
          <div class="admin-table-wrap" style="margin-top:8px">
            <table class="admin-table">
              <thead><tr><th>Section du site</th><th>Où gérer</th><th></th></tr></thead>
              <tbody>
              <?php
              $siteMap = [
                ['Clients CRM (cycle de vie)', 'Clients CRM', 'crm_clients'],
                ['Licences ERP (clés / API)', 'Licences ERP', 'licences'],
                ['Slider accueil / actualités', 'Nouveautés (case slider)', 'updates'],
                ['Modules (grille)', 'Modules', 'modules'],
                ['Packs métiers', 'Packs métiers', 'sectors'],
                ['Tarifs + tableau packs', 'Tarifs', 'pricing'],
                ['Captures aperçu interface', 'Captures → Aperçu', 'captures'],
                ['Clients références + galerie', 'Clients références', 'trusted'],
                ['Chiffres clés', 'Chiffres clés', 'stats'],
                ['FAQ', 'FAQ', 'faq'],
                ['Documentation (sur le site)', 'Docs & tutos → guides', 'resources'],
                ['Tutoriels YouTube', 'Docs & tutos → vidéos', 'resources'],
                ['Témoignages + galerie', 'Témoignages', 'testimonials'],
                ['Équipe + galerie', 'Équipe', 'team'],
                ['Partenaires (CTA B2B)', 'Blocs avancés / partenaires', 'blocks'],
                ['Images / bannières', 'Images site', 'images'],
                ['Messages contact / chat', 'Messages', 'messages'],
              ];
              foreach ($siteMap as [$label, $where, $link]):
              ?>
                <tr>
                  <td><?= siteEscape($label) ?></td>
                  <td><?= siteEscape($where) ?></td>
                  <td><a class="btn btn-sm btn-ghost" href="?tab=<?= siteEscape($link) ?>">Ouvrir</a></td>
                </tr>
              <?php endforeach; ?>
                <tr>
                  <td>Téléphone, email, WhatsApp</td>
                  <td>Fichier <code>.env</code> (CONTACT_*, WHATSAPP)</td>
                  <td><span class="adm-badge off">Hors CMS</span></td>
                </tr>
              </tbody>
            </table>
          </div>
          <form method="post" style="margin-top:20px" onsubmit="return confirm('Réinsérer les données de démo manquantes (sans écraser l\'existant) ?');">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="reseed_content" />
            <button type="submit" class="btn btn-ghost btn-sm">Réinitialiser / compléter les seeds</button>
          </form>
          <?php if (!empty($ctaStats)): ?>
          <h3 style="margin-top:28px;font-size:1rem">Suivi CTA</h3>
          <div class="admin-table-wrap" style="margin-top:8px">
            <table class="admin-table">
              <thead><tr><th>Événement</th><th>Clics</th><th>Dernier</th></tr></thead>
              <tbody>
              <?php foreach ($ctaStats as $cta): ?>
                <tr>
                  <td><?= siteEscape($cta['event_key']) ?></td>
                  <td><?= (int)$cta['hits'] ?></td>
                  <td><?= siteEscape($cta['last_hit_at'] ?? '') ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>
      </div>
<?php endif; ?>

<?php if ($tab === 'trusted'): ?>
      <div class="admin-card">
        <div class="admin-card-head">
          <div><h2>Clients references</h2><p>Section « Nos clients » et bandeau hero du site</p></div>
          <a href="?tab=trusted_form" class="btn btn-primary btn-sm">+ Ajouter</a>
        </div>
        <div class="admin-card-body flush">
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead><tr><th>Logo</th><th>Organisation</th><th>Ville</th><th>Secteur</th><th>Depuis</th><th>Statut</th><th></th></tr></thead>
              <tbody>
              <?php foreach ($trustedClients as $c): ?>
                <tr>
                  <td><?php if (!empty($c['logo_url'])): ?><img class="adm-thumb contain" src="<?= siteEscape(siteResolveMediaUrl($c['logo_url'])) ?>" alt="" /><?php else: ?><span class="adm-initials"><?= siteEscape($c['initials']) ?></span><?php endif; ?></td>
                  <td><strong><?= siteEscape($c['name']) ?></strong><br><span style="color:var(--adm-muted);font-size:.8rem"><?= siteEscape($c['initials']) ?></span></td>
                  <td><?= siteEscape($c['city']) ?></td>
                  <td><?= siteEscape($c['sector']) ?></td>
                  <td><?= siteEscape($c['since_year']) ?></td>
                  <td><?php if ($c['is_active']): ?><span class="adm-badge ok">Actif</span><?php else: ?><span class="adm-badge off">Masque</span><?php endif; ?></td>
                  <td class="adm-actions">
                    <a href="?tab=trusted_form&amp;edit_trusted=<?= (int)$c['id'] ?>" class="btn btn-ghost btn-sm">Modifier</a>
                    <form method="post" onsubmit="return confirm('Supprimer ce client ?');">
                      <?= siteCsrfField() ?>
                      <input type="hidden" name="action" value="delete_trusted_client" />
                      <input type="hidden" name="id" value="<?= (int)$c['id'] ?>" />
                      <button type="submit" class="btn btn-danger btn-sm">Suppr.</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($trustedClients)): ?>
                <tr><td colspan="7"><div class="admin-empty"><div class="empty-ico">&#9733;</div><p>Aucun client reference. <a href="?tab=trusted_form">Ajouter le premier</a></p></div></td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
<?php endif; ?>

<?php if ($tab === 'trusted_form'): ?>
      <div class="admin-card">
        <div class="admin-card-head"><div><h2><?= $editTrusted ? 'Modifier le client' : 'Nouveau client reference' ?></h2></div></div>
        <div class="admin-card-body">
          <form method="post" enctype="multipart/form-data" class="admin-form">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="save_trusted_client" />
            <input type="hidden" name="id" value="<?= $editTrusted ? (int)$editTrusted['id'] : 0 ?>" />
            <div class="admin-form-grid">
              <div class="admin-field"><label>Nom de l'organisation *</label><input name="name" value="<?= siteEscape($editTrusted['name'] ?? '') ?>" required /></div>
              <div class="admin-field"><label>Ville / zone *</label><input name="city" value="<?= siteEscape($editTrusted['city'] ?? '') ?>" required /></div>
              <div class="admin-field"><label>Secteur d'activite *</label><input name="sector" value="<?= siteEscape($editTrusted['sector'] ?? '') ?>" required /></div>
              <div class="admin-field"><label>Client depuis (annee) *</label><input name="since_year" value="<?= siteEscape($editTrusted['since_year'] ?? date('Y')) ?>" required /></div>
            </div>
            <div class="admin-field"><label>Modules / usage *</label><textarea name="modules" rows="2" required><?= siteEscape($editTrusted['modules'] ?? '') ?></textarea></div>
            <div class="admin-form-grid">
              <div class="admin-field"><label>Badge statut</label><input name="status_label" value="<?= siteEscape($editTrusted['status_label'] ?? 'En production') ?>" placeholder="En production, Siege..." /></div>
              <div class="admin-field"><label>Initiales (vide = auto)</label><input name="initials" maxlength="8" value="<?= siteEscape($editTrusted['initials'] ?? '') ?>" /></div>
            </div>
            <div class="admin-field">
              <label>Logo ou photo du client *</label>
              <p class="admin-field-hint">Obligatoire. Cliquez sur une image locale ou téléversez un fichier. Sur le site, un clic ouvre la galerie.</p>
              <?php siteRenderLocalMediaPicker('logo_local', $editTrusted['logo_url'] ?? '', false); ?>
            </div>
            <div class="admin-field">
              <label>Ajouter un logo (televersement)</label>
              <input type="file" name="client_logo_file" accept="image/jpeg,image/png,image/webp,image/gif" />
              <p class="admin-field-hint">Le fichier sera enregistre dans uploads/site_vitrine/ et selectionne automatiquement.</p>
            </div>
            <?php if (!empty($editTrusted['logo_url'])): ?><img class="admin-preview-img contain" src="<?= siteEscape(siteResolveMediaUrl($editTrusted['logo_url'])) ?>" alt="Apercu" /><?php endif; ?>
            <div class="admin-form-grid">
              <div class="admin-field"><label>Ordre d'affichage</label><input type="number" name="sort_order" value="<?= (int)($editTrusted['sort_order'] ?? 0) ?>" /></div>
              <div class="admin-field"><label class="inline"><input type="checkbox" name="is_active" <?= (!$editTrusted || $editTrusted['is_active']) ? 'checked' : '' ?> /> Visible sur le site</label></div>
            </div>
            <div class="admin-form-actions">
              <button type="submit" class="btn btn-primary">Enregistrer</button>
              <a href="?tab=trusted" class="btn btn-ghost">Annuler</a>
            </div>
          </form>
        </div>
      </div>
<?php endif; ?>

<?php if ($tab === 'clients'): ?>
      <div class="admin-card">
        <div class="admin-card-head">
          <div><h2>Cas d'usage par secteur</h2><p>Section « IM-SYSTEM s'adapte a votre metier »</p></div>
          <a href="?tab=form" class="btn btn-primary btn-sm">+ Ajouter</a>
        </div>
        <div class="admin-card-body flush">
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead><tr><th>Capture</th><th>Nom</th><th>Secteur</th><th>Statut</th><th></th></tr></thead>
              <tbody>
              <?php foreach ($clients as $c): ?>
                <tr>
                  <td><?php if (!empty($c['image_url'])): ?><img class="adm-thumb" src="<?= siteEscape(siteResolveMediaUrl($c['image_url'])) ?>" alt="" /><?php else: ?>—<?php endif; ?></td>
                  <td><strong><?= siteEscape($c['name']) ?></strong></td>
                  <td><?= siteEscape($c['sector_tag']) ?></td>
                  <td><?php if ($c['is_active']): ?><span class="adm-badge ok">Actif</span><?php else: ?><span class="adm-badge off">Masque</span><?php endif; ?></td>
                  <td class="adm-actions">
                    <a href="?tab=form&amp;edit=<?= (int)$c['id'] ?>" class="btn btn-ghost btn-sm">Modifier</a>
                    <form method="post" onsubmit="return confirm('Supprimer ?');">
                      <?= siteCsrfField() ?>
                      <input type="hidden" name="action" value="delete_client" />
                      <input type="hidden" name="id" value="<?= (int)$c['id'] ?>" />
                      <button type="submit" class="btn btn-danger btn-sm">Suppr.</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
<?php endif; ?>

<?php if ($tab === 'messages'): ?>
      <div class="admin-card">
        <div class="admin-card-head"><div><h2>Messages de contact</h2><p>Demandes reçues via le formulaire et le chat</p></div></div>
        <div class="admin-card-body">
          <form method="get" class="admin-form" style="margin-bottom:16px;display:flex;flex-wrap:wrap;gap:12px;align-items:end">
            <input type="hidden" name="tab" value="messages" />
            <div class="admin-field" style="margin:0;flex:1;min-width:180px">
              <label>Recherche</label>
              <input type="search" name="q" value="<?= siteEscape($msgQuery) ?>" placeholder="Nom, email, sujet…" />
            </div>
            <div class="admin-field" style="margin:0;min-width:140px">
              <label>Statut</label>
              <select name="status">
                <option value="">Tous</option>
                <?php foreach (['nouveau' => 'Nouveau', 'contacte' => 'Contacté', 'gagne' => 'Gagné', 'perdu' => 'Perdu'] as $sk => $sl): ?>
                <option value="<?= $sk ?>" <?= $msgStatus === $sk ? 'selected' : '' ?>><?= $sl ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
          </form>
        </div>
        <div class="admin-card-body flush">
        <?php if (empty($messages)): ?>
          <div class="admin-empty"><div class="empty-ico">&#9993;</div><p>Aucun message pour le moment.</p></div>
        <?php else: ?>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead><tr><th>Date</th><th>Contact</th><th>Sujet</th><th>Statut</th><th>Message</th><th></th></tr></thead>
              <tbody>
              <?php
              $waBase = 'https://wa.me/' . preg_replace('/\D+/', '', $app['whatsapp'] ?? '');
              foreach ($messages as $m):
                $waText = rawurlencode('Bonjour ' . ($m['full_name'] ?? '') . ', concernant votre demande IM-SYSTEM (« ' . ($m['subject'] ?? '') . ' »)…');
                $statusLabels = ['nouveau' => 'Nouveau', 'contacte' => 'Contacté', 'gagne' => 'Gagné', 'perdu' => 'Perdu'];
                $st = $m['lead_status'] ?? 'nouveau';
              ?>
                <tr class="<?= empty($m['is_read']) ? 'unread' : '' ?>">
                  <td style="white-space:nowrap;font-size:.8rem"><?= siteEscape($m['created_at']) ?></td>
                  <td>
                    <strong><?= siteEscape($m['full_name']) ?></strong><br>
                    <a href="mailto:<?= siteEscape($m['email']) ?>"><?= siteEscape($m['email']) ?></a>
                    <?php if (!empty($m['phone'])): ?><br><span style="font-size:.8rem"><?= siteEscape($m['phone']) ?></span><?php endif; ?>
                    <?php if (!empty($m['company'])): ?><br><span style="font-size:.8rem;color:var(--adm-muted)"><?= siteEscape($m['company']) ?></span><?php endif; ?>
                  </td>
                  <td><?= siteEscape($m['subject']) ?></td>
                  <td>
                    <form method="post" style="display:flex;flex-direction:column;gap:4px">
                      <?= siteCsrfField() ?>
                      <input type="hidden" name="action" value="update_lead_status" />
                      <input type="hidden" name="id" value="<?= (int)$m['id'] ?>" />
                      <select name="lead_status" onchange="this.form.submit()">
                        <?php foreach ($statusLabels as $sk => $sl): ?>
                        <option value="<?= $sk ?>" <?= $st === $sk ? 'selected' : '' ?>><?= $sl ?></option>
                        <?php endforeach; ?>
                      </select>
                    </form>
                  </td>
                  <td style="max-width:280px"><?= nl2br(siteEscape($m['message'])) ?></td>
                  <td class="adm-actions">
                    <a class="btn btn-ghost btn-sm" href="<?= siteEscape($waBase) ?>?text=<?= $waText ?>" target="_blank" rel="noopener">WhatsApp</a>
                    <?php if (adminCan('crm_clients')): ?>
                    <details>
                      <summary class="btn btn-primary btn-sm" style="cursor:pointer;display:inline-block">→ CRM</summary>
                      <form method="post" class="admin-form" style="margin-top:8px;min-width:220px">
                        <?= siteCsrfField() ?>
                        <input type="hidden" name="action" value="convert_lead_to_client" />
                        <input type="hidden" name="lead_id" value="<?= (int)$m['id'] ?>" />
                        <label class="admin-check"><input type="checkbox" name="create_licence" value="1" checked /> Créer licence ERP</label>
                        <label class="admin-check"><input type="checkbox" name="provision_db" value="1" /> Provisionner BD</label>
                        <div class="admin-field" style="margin:6px 0"><label>Nom BD</label><input name="database_name" placeholder="auto" /></div>
                        <div class="admin-field" style="margin:6px 0">
                          <label>Serveur API</label>
                          <?php
                            require_once __DIR__ . '/../config/licence.php';
                            $erpPresetsLead = siteLicenceErpApiUrlPresets();
                            $erpDefaultLead = siteLicenceDefaultErpApiUrl();
                            foreach ($erpPresetsLead as $erpUrl => $erpLabel):
                          ?>
                          <label class="admin-check">
                            <input type="radio" name="erp_api_url" value="<?= siteEscape($erpUrl) ?>"
                              <?= $erpDefaultLead === $erpUrl ? 'checked' : '' ?> />
                            <?= siteEscape($erpLabel) ?>
                          </label>
                          <?php endforeach; ?>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Convertir</button>
                      </form>
                    </details>
                    <?php endif; ?>
                    <?php if (empty($m['is_read'])): ?>
                    <form method="post">
                      <?= siteCsrfField() ?>
                      <input type="hidden" name="action" value="mark_read" />
                      <input type="hidden" name="id" value="<?= (int)$m['id'] ?>" />
                      <button class="btn btn-primary btn-sm">Lu</button>
                    </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php
          $totalPages = max(1, (int)ceil($messagesTotal / $messagesPerPage));
          if ($totalPages > 1):
          ?>
          <div style="padding:12px 16px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <span style="font-size:.85rem;color:var(--adm-muted)"><?= (int)$messagesTotal ?> message(s) — page <?= (int)$messagesPage ?>/<?= $totalPages ?></span>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <a class="btn btn-sm <?= $p === $messagesPage ? 'btn-primary' : 'btn-ghost' ?>" href="?tab=messages&amp;page=<?= $p ?>&amp;q=<?= urlencode($msgQuery) ?>&amp;status=<?= urlencode($msgStatus) ?>"><?= $p ?></a>
            <?php endfor; ?>
          </div>
          <?php endif; ?>
        <?php endif; ?>
        </div>
      </div>
<?php endif; ?>

<?php if ($tab === 'form'): ?>
      <div class="admin-card">
        <div class="admin-card-head"><div><h2><?= $editClient ? 'Modifier le cas d\'usage' : 'Nouveau cas d\'usage' ?></h2></div></div>
        <div class="admin-card-body">
          <form method="post" enctype="multipart/form-data" class="admin-form">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="save_client" />
            <input type="hidden" name="id" value="<?= $editClient ? (int)$editClient['id'] : 0 ?>" />
            <div class="admin-form-grid">
              <div class="admin-field"><label>Nom *</label><input name="name" value="<?= siteEscape($editClient['name'] ?? '') ?>" required /></div>
              <div class="admin-field"><label>Secteur *</label><input name="sector_tag" value="<?= siteEscape($editClient['sector_tag'] ?? '') ?>" required /></div>
            </div>
            <div class="admin-field"><label>Accroche *</label><input name="hook" value="<?= siteEscape($editClient['hook'] ?? '') ?>" required /></div>
            <div class="admin-field"><label>Description *</label><textarea name="description" rows="3" required><?= siteEscape($editClient['description'] ?? '') ?></textarea></div>
            <div class="admin-field"><label>Avantages (un par ligne)</label><textarea name="benefits" rows="4"><?= siteEscape(isset($editClient['benefits']) ? implode("\n", $editClient['benefits']) : '') ?></textarea></div>
            <div class="admin-field">
              <label>Image du secteur</label>
              <p class="admin-field-hint">Selectionnez une capture ou une image locale.</p>
              <?php siteRenderLocalMediaPicker('image_local', $editClient['image_url'] ?? '', true); ?>
            </div>
            <div class="admin-field">
              <label>Ajouter une image (televersement)</label>
              <input type="file" name="client_image_file" accept="image/jpeg,image/png,image/webp,image/gif" />
            </div>
            <?php if (!empty($editClient['image_url'])): ?><img class="admin-preview-img" src="<?= siteEscape(siteResolveMediaUrl($editClient['image_url'])) ?>" alt="Apercu" /><?php endif; ?>
            <div class="admin-form-grid">
              <div class="admin-field"><label>Ordre</label><input type="number" name="sort_order" value="<?= (int)($editClient['sort_order'] ?? 0) ?>" /></div>
              <div class="admin-field"><label class="inline"><input type="checkbox" name="is_active" <?= (!$editClient || $editClient['is_active']) ? 'checked' : '' ?> /> Actif sur le site</label></div>
            </div>
            <div class="admin-form-actions">
              <button type="submit" class="btn btn-primary">Enregistrer</button>
              <a href="?tab=clients" class="btn btn-ghost">Annuler</a>
            </div>
          </form>
        </div>
      </div>
<?php endif; ?>

<?php if ($tab === 'notifications' && adminLoggedIn()): ?>
      <div class="admin-card">
        <div class="admin-card-head">
          <div><h2>Notifications</h2><p>Création de tâche et rappels quotidiens jusqu’à clôture</p></div>
          <?php if ($adminNotifUnread > 0): ?>
          <form method="post"><?= siteCsrfField() ?>
            <input type="hidden" name="action" value="notif_read_all" />
            <input type="hidden" name="tab" value="notifications" />
            <button class="btn btn-ghost btn-sm">Tout marquer lu</button>
          </form>
          <?php endif; ?>
        </div>
        <div class="admin-card-body flush">
          <table class="admin-table">
            <thead><tr><th>Message</th><th>Quand</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($adminNotifs as $n): ?>
              <tr class="<?= empty($n['is_read']) ? 'is-unread-row' : '' ?>">
                <td>
                  <strong><?= siteEscape((string)$n['title']) ?></strong>
                  <?php if (!empty($n['body'])): ?><br><small><?= nl2br(siteEscape((string)$n['body'])) ?></small><?php endif; ?>
                </td>
                <td><?= siteEscape(adminFormatNotificationTime((string)$n['created_at'])) ?></td>
                <td>
                  <a class="btn btn-primary btn-sm" href="<?= siteEscape((string)($n['link'] ?? '?tab=finance_plan')) ?><?= str_contains((string)($n['link'] ?? ''), '?') ? '&' : '?' ?>notif=<?= (int)$n['id'] ?>">Ouvrir</a>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$adminNotifs): ?>
              <tr><td colspan="3">Aucune notification.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
<?php endif; ?>

<?php if ($tab === 'licences'): ?>
      <?php adminRenderLicences($cms, (int)($_GET['edit_id'] ?? 0)); ?>
<?php endif; ?>

<?php if (in_array($tab, $cmsTabs, true)): ?>
      <?php adminRenderContentTabs($tab); ?>
      <?php adminRenderContentTab($tab, $cms, $_GET); ?>
<?php endif; ?>

<?php
if (adminLoggedIn() && empty($dbError)) {
    try {
        $dbRender = siteGetDb();
        if (in_array($tab, ['users', 'users_form'], true)) {
            adminRenderUsersTab($dbRender, $tab);
        }
        adminRenderCrmTabs($dbRender, $tab);
        adminRenderFinanceTabs($dbRender, $tab);
    } catch (Throwable $e) {
        echo '<div class="admin-alert err">' . siteEscape($e->getMessage()) . '</div>';
    }
}
?>

    </main>
  </div>
</div>
<script src="js/admin.js?v=6"></script>
<?php if (($tab ?? '') === 'licences'): ?>
<script src="js/schema_sync.js?v=1"></script>
<?php endif; ?>
<?php endif; ?>
</body>
</html>
