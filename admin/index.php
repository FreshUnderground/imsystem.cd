<?php
session_start();
require_once __DIR__ . '/../config/site_helper.php';
require_once __DIR__ . '/../config/site_content.php';
require_once __DIR__ . '/../config/licence.php';
require_once __DIR__ . '/../config/admin_auth.php';
require_once __DIR__ . '/../config/crm.php';
require_once __DIR__ . '/cms_handlers.php';
require_once __DIR__ . '/cms_views.php';
require_once __DIR__ . '/licence_handlers.php';
require_once __DIR__ . '/licence_views.php';
require_once __DIR__ . '/users_handlers.php';
require_once __DIR__ . '/users_views.php';
require_once __DIR__ . '/crm_handlers.php';
require_once __DIR__ . '/crm_views.php';
require_once __DIR__ . '/finance_handlers.php';
require_once __DIR__ . '/finance_views.php';
require_once __DIR__ . '/../config/notifications.php';
$app = require __DIR__ . '/../config/app.php';

$cmsTabs = ['stats', 'pricing', 'faq', 'updates', 'testimonials', 'modules', 'sectors', 'resources', 'captures', 'interface', 'blocks', 'team', 'partners_logos', 'images'];
$licenceTab = 'licences';

if ((isset($_POST['action']) && $_POST['action'] === 'logout')) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            siteRequireCsrf();
        } catch (Throwable $e) {
            // still allow logout
        }
    }
    adminLogoutSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: index.php');
    exit;
}

$loginError = '';
$actionError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['login_password']) || isset($_POST['login_email']))) {
    try {
        siteRequireCsrf();
        $email = trim((string)($_POST['login_email'] ?? ''));
        $pwd = (string)($_POST['login_password'] ?? '');
        if ($pwd === '') {
            $loginError = 'Mot de passe requis.';
        } elseif (adminAttemptLogin($email, $pwd)) {
            header('Location: index.php');
            exit;
        } else {
            $loginError = 'Identifiants incorrects.';
        }
    } catch (Throwable $e) {
        $loginError = $e->getMessage();
    }
}

if (adminLoggedIn() && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        siteRequireCsrf();
        $db = siteGetDb();
        siteEnsureTables($db);
        adminEnsureAuthTables($db);
        crmEnsureTables($db);
        $action = $_POST['action'];

        if ($action === 'notif_read') {
            $me = adminCurrentUser();
            adminMarkNotificationRead($db, (int)($_POST['id'] ?? 0), (int)($me['id'] ?? 0));
            $to = trim((string)($_POST['redirect'] ?? 'index.php?tab=notifications'));
            if ($to === '' || !str_starts_with($to, 'index.php')) {
                $to = 'index.php?tab=notifications';
            }
            header('Location: ' . $to);
            exit;
        }
        if ($action === 'notif_read_all') {
            $me = adminCurrentUser();
            adminMarkAllNotificationsRead($db, (int)($me['id'] ?? 0));
            header('Location: index.php?tab=' . urlencode((string)($_POST['tab'] ?? 'dashboard')));
            exit;
        }

        if ($action === 'reseed_content') {
            siteSeedData($db);
            header('Location: index.php?tab=dashboard&msg=reseeded');
            exit;
        }

        if ($action === 'save_client') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $sector = trim($_POST['sector_tag'] ?? '');
            $hook = trim($_POST['hook'] ?? '');
            $desc = trim($_POST['description'] ?? '');
            $benefitsRaw = trim($_POST['benefits'] ?? '');
            $sort = (int)($_POST['sort_order'] ?? 0);
            $active = isset($_POST['is_active']) ? 1 : 0;
            $url = '';
            if ($id > 0) {
                $cur = $db->prepare('SELECT image_url FROM t_site_showcase_clients WHERE id=?');
                $cur->execute([$id]);
                $url = siteNormalizeStoredMediaPath((string)($cur->fetchColumn() ?: ''));
            }
            $url = siteResolvePostedLocalMedia('image_local', 'client_image_file', $url, true);
            if ($name === '' || $sector === '' || $hook === '' || $desc === '') {
                throw new RuntimeException('Champs obligatoires manquants.');
            }
            $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $benefitsRaw)));
            $benefitsJson = json_encode(array_values($lines), JSON_UNESCAPED_UNICODE);
            if ($id > 0) {
                if ($url === '') {
                    $cur = $db->prepare('SELECT image_url FROM t_site_showcase_clients WHERE id=?');
                    $cur->execute([$id]);
                    $url = siteNormalizeStoredMediaPath((string)($cur->fetchColumn() ?: ''));
                }
                $stmt = $db->prepare('UPDATE t_site_showcase_clients SET name=?, sector_tag=?, hook=?, description=?, benefits_json=?, image_url=?, sort_order=?, is_active=? WHERE id=?');
                $stmt->execute([$name, $sector, $hook, $desc, $benefitsJson, $url, $sort, $active, $id]);
            } else {
                if ($url === '') {
                    throw new RuntimeException('Image requise.');
                }
                $stmt = $db->prepare('INSERT INTO t_site_showcase_clients (name, sector_tag, hook, description, benefits_json, image_url, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?)');
                $stmt->execute([$name, $sector, $hook, $desc, $benefitsJson, $url, $sort, $active]);
            }
            header('Location: index.php?tab=clients&msg=saved');
            exit;
        }

        if ($action === 'delete_client') {
            $stmt = $db->prepare('DELETE FROM t_site_showcase_clients WHERE id=?');
            $stmt->execute([(int)$_POST['id']]);
            header('Location: index.php?tab=clients&msg=deleted');
            exit;
        }

        if ($action === 'save_trusted_client') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $city = trim($_POST['city'] ?? '');
            $sector = trim($_POST['sector'] ?? '');
            $since = trim($_POST['since_year'] ?? '');
            $modules = trim($_POST['modules'] ?? '');
            $status = trim($_POST['status_label'] ?? 'En production');
            $initials = strtoupper(trim($_POST['initials'] ?? ''));
            $sort = (int)($_POST['sort_order'] ?? 0);
            $active = isset($_POST['is_active']) ? 1 : 0;
            if ($name === '' || $city === '' || $sector === '' || $since === '' || $modules === '') {
                throw new RuntimeException('Champs obligatoires manquants.');
            }
            if ($initials === '') {
                $initials = siteTrustedInitials($name);
            }
            $logoUrl = '';
            if ($id > 0) {
                $cur = $db->prepare('SELECT logo_url FROM t_site_trusted_clients WHERE id=?');
                $cur->execute([$id]);
                $logoUrl = siteNormalizeStoredMediaPath((string)($cur->fetchColumn() ?: ''));
            }
            siteMigrateTrustedClientLogo($db);
            $logoUrl = siteResolvePostedLocalMedia('logo_local', 'client_logo_file', $logoUrl, false);
            if ($logoUrl === '') {
                throw new RuntimeException('Logo ou photo du client requis.');
            }
            if ($id > 0) {
                $stmt = $db->prepare('UPDATE t_site_trusted_clients SET name=?, city=?, sector=?, since_year=?, modules=?, status_label=?, initials=?, logo_url=?, sort_order=?, is_active=? WHERE id=?');
                $stmt->execute([$name, $city, $sector, $since, $modules, $status, $initials, $logoUrl, $sort, $active, $id]);
            } else {
                $stmt = $db->prepare('INSERT INTO t_site_trusted_clients (name, city, sector, since_year, modules, status_label, initials, logo_url, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?)');
                $stmt->execute([$name, $city, $sector, $since, $modules, $status, $initials, $logoUrl, $sort, $active]);
            }
            header('Location: index.php?tab=trusted&msg=saved');
            exit;
        }

        if ($action === 'delete_trusted_client') {
            $stmt = $db->prepare('DELETE FROM t_site_trusted_clients WHERE id=?');
            $stmt->execute([(int)$_POST['id']]);
            header('Location: index.php?tab=trusted&msg=deleted');
            exit;
        }

        if ($action === 'mark_read' && isset($_POST['id'])) {
            $stmt = $db->prepare('UPDATE t_site_contact_messages SET is_read=1 WHERE id=?');
            $stmt->execute([(int)$_POST['id']]);
            header('Location: index.php?tab=messages&' . http_build_query(array_filter([
                'q' => $_GET['q'] ?? '',
                'status' => $_GET['status'] ?? '',
                'page' => $_GET['page'] ?? '',
            ])));
            exit;
        }

        if ($action === 'update_lead_status' && isset($_POST['id'])) {
            $status = $_POST['lead_status'] ?? 'nouveau';
            $allowed = ['nouveau', 'contacte', 'gagne', 'perdu'];
            if (!in_array($status, $allowed, true)) {
                $status = 'nouveau';
            }
            $stmt = $db->prepare('UPDATE t_site_contact_messages SET lead_status=?, is_read=1 WHERE id=?');
            $stmt->execute([$status, (int)$_POST['id']]);
            header('Location: index.php?tab=messages&msg=saved');
            exit;
        }

        $userTab = adminHandleUserAction($db, $action);
        if ($userTab !== null) {
            header('Location: index.php?tab=' . urlencode($userTab) . '&msg=saved');
            exit;
        }

        $crmResult = adminHandleCrmAction($db, $action);
        $crmQs = adminCrmRedirectTarget($crmResult);
        if ($crmQs !== null) {
            header('Location: index.php?' . http_build_query($crmQs));
            exit;
        }

        $finResult = adminHandleFinanceAction($db, $action);
        if ($finResult !== null) {
            $qs = array_merge(['tab' => $finResult['tab']], $finResult['qs'] ?? []);
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Location: index.php?' . http_build_query($qs));
            exit;
        }

        $cmsTab = adminHandleLicenceAction($db, $action);
        if ($cmsTab !== null) {
            header('Location: index.php?tab=' . urlencode($cmsTab) . '&msg=saved');
            exit;
        }

        $cmsTab = adminHandleContentAction($db, $action);
        if ($cmsTab !== null) {
            header('Location: index.php?tab=' . urlencode($cmsTab) . '&msg=saved');
            exit;
        }
    } catch (Throwable $e) {
        $actionError = $e->getMessage();
    }
}

$tab = $_GET['tab'] ?? 'dashboard';
if (str_starts_with((string)$tab, 'finance_')) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}
$clients = [];
$trustedClients = [];
$messages = [];
$messagesTotal = 0;
$messagesPage = max(1, (int)($_GET['page'] ?? 1));
$messagesPerPage = 20;
$msgQuery = trim((string)($_GET['q'] ?? ''));
$msgStatus = trim((string)($_GET['status'] ?? ''));
$cms = [];
$dbError = '';
$ctaStats = [];
$crmPipelineCounts = [];
$crmAlerts = [];
$adminUser = null;
$adminNotifs = [];
$adminNotifUnread = 0;
$adminOpenTasks = 0;

if (adminLoggedIn()) {
    try {
        $db = siteGetDb();
        siteEnsureTables($db);
        adminEnsureAuthTables($db);
        crmEnsureTables($db);
        require_once __DIR__ . '/../config/finance.php';
        financeEnsureTables($db);
        adminEnsureNotificationTables($db);
        adminGenerateDailyTaskReminders($db);
        // Ne plus reseeder à chaque hit — uniquement tables + migrations
        $clients = siteGetClients($db, false);
        $trustedClients = siteGetTrustedClients($db, false);

        $where = ['1=1'];
        $params = [];
        if ($msgQuery !== '') {
            $where[] = '(full_name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ? OR company LIKE ?)';
            $like = '%' . $msgQuery . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if ($msgStatus !== '' && in_array($msgStatus, ['nouveau', 'contacte', 'gagne', 'perdu'], true)) {
            $where[] = 'lead_status = ?';
            $params[] = $msgStatus;
        }
        $whereSql = implode(' AND ', $where);
        $countStmt = $db->prepare("SELECT COUNT(*) FROM t_site_contact_messages WHERE {$whereSql}");
        $countStmt->execute($params);
        $messagesTotal = (int)$countStmt->fetchColumn();
        $offset = ($messagesPage - 1) * $messagesPerPage;
        $listStmt = $db->prepare("SELECT * FROM t_site_contact_messages WHERE {$whereSql} ORDER BY created_at DESC LIMIT {$messagesPerPage} OFFSET {$offset}");
        $listStmt->execute($params);
        $messages = $listStmt->fetchAll();

        $cms = adminLoadContentData($db);
        siteEnsureCtaTable($db);
        $ctaStats = $db->query('SELECT event_key, hits, last_hit_at FROM t_site_cta_events ORDER BY hits DESC')->fetchAll();
        $crmPipelineCounts = crmPipelineCounts($db);
        $crmAlerts = crmDashboardAlerts($db);
        $adminUser = adminCurrentUser();
        if ($adminUser) {
            $uidN = (int)$adminUser['id'];
            if (isset($_GET['notif'])) {
                adminMarkNotificationRead($db, (int)$_GET['notif'], $uidN);
            }
            $adminNotifs = adminListNotifications($db, $uidN, $tab === 'notifications' ? 80 : 20);
            $adminNotifUnread = adminCountUnreadNotifications($db, $uidN);
            $adminOpenTasks = financeCountOpenTasksForUser($db, $uidN);
        }
    } catch (Throwable $e) {
        $dbError = $e->getMessage();
    }
}

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editClient = null;
foreach ($clients as $c) {
    if ((int)$c['id'] === $editId) {
        $editClient = $c;
        break;
    }
}

$editTrustedId = isset($_GET['edit_trusted']) ? (int)$_GET['edit_trusted'] : 0;
$editTrusted = null;
foreach ($trustedClients as $c) {
    if ((int)$c['id'] === $editTrustedId) {
        $editTrusted = $c;
        break;
    }
}

$unreadCount = 0;
$activeTrusted = 0;
$activeShowcase = 0;
try {
    if (adminLoggedIn() && empty($dbError)) {
        $db = siteGetDb();
        $unreadCount = (int)$db->query('SELECT COUNT(*) FROM t_site_contact_messages WHERE is_read=0')->fetchColumn();
    }
} catch (Throwable $e) {
}
foreach ($trustedClients as $c) {
    if (!empty($c['is_active'])) {
        $activeTrusted++;
    }
}
foreach ($clients as $c) {
    if (!empty($c['is_active'])) {
        $activeShowcase++;
    }
}
$pageTitles = [
    'dashboard' => ['Tableau de bord', 'Vue d\'ensemble du site vitrine IM-SYSTEM'],
    'trusted' => ['Clients références', 'Logos et fiches affichés sur la page d\'accueil'],
    'trusted_form' => [$editTrusted ? 'Modifier le client' : 'Nouveau client référence', 'Section Nos clients'],
    'clients' => ['Cas d\'usage', 'Secteurs métier avec captures d\'écran'],
    'form' => [$editClient ? 'Modifier le cas d\'usage' : 'Nouveau cas d\'usage', 'Section adapté à votre métier'],
    'messages' => ['Messages contact', 'Demandes reçues via le formulaire'],
    'stats' => ['Chiffres clés', 'Statistiques hero et section confiance'],
    'faq' => ['FAQ', 'Questions fréquentes du site'],
    'updates' => ['Articles & slider', 'Articles (texte + image) pour la section Actualités et le slider d\'accueil'],
    'testimonials' => ['Témoignages', 'Avis clients (photo obligatoire)'],
    'modules' => ['Modules', 'Grille des modules sur la page d\'accueil'],
    'sectors' => ['Packs métiers', 'Packs par secteur d\'activité'],
    'pricing' => ['Tarifs', 'Formules tarifaires et tableau des packs détaillés'],
    'resources' => ['Docs & tutos', 'Documentation sur le site + vidéos YouTube (aperçu & lecture)'],
    'captures' => ['Captures', 'Aperçu interface (#apercu) et modules en images'],
    'interface' => ['Interface (widgets)', 'Cartes du tableau de bord sur la page d\'accueil'],
    'blocks' => ['Blocs avancés', 'Champ d\'actions, étapes, comparatif…'],
    'team' => ['Équipe', 'Membres INVESTEE-GROUP (photo obligatoire)'],
    'partners_logos' => ['Logos partenaires', 'Carrousel de la page d\'accueil'],
    'images' => ['Images du site', 'Hero, bannières et visuels principaux'],
    'licences' => ['Licences ERP', 'Clés, PCs, modules et renouvellement — API imsystem.cd'],
    'users' => ['Utilisateurs', 'Comptes admin multi-rôles'],
    'users_form' => ['Utilisateur', 'Créer ou modifier un compte admin'],
    'crm_clients' => ['Clients CRM', 'Pipeline lead → licence → formation → suivi'],
    'crm_client' => ['Fiche client', 'Cycle de vie client IM-SYSTEM'],
    'crm_client_form' => ['Client CRM', 'Créer ou modifier une fiche'],
    'crm_subscriptions' => ['Suivi & recouvrement', 'Abonnements consultance et échéances'],
    'crm_tickets' => ['Tickets', 'Suivi, corrections et tickets internes'],
    'crm_ticket' => ['Ticket', 'Détail et historique'],
    'crm_ticket_form' => ['Nouveau ticket', 'Suivi ou correction'],
    'crm_feedback' => ['Bugs app', 'Suivi bugs (licence, client, 5W) + détection bug général'],
    'crm_reports' => ['Rapports clients', 'Analyses multi-modules depuis les BD tenant'],
    'crm_report' => ['Rapport client', 'Prévisualisation, PDF et lien partagé'],
    'crm_contracts' => ['Contrats de suivi', 'Contrats de consultance PDF'],
    'crm_sync' => ['Synchronisations', 'Schéma licence et heartbeat app'],
    'finance_dashboard' => ['Direction Finance', 'Brief lundi et KPIs COMEX'],
    'finance_caisse' => ['Caisse bureau', 'Entrées, sorties et reçus'],
    'finance_dossiers' => ['Dossiers / installations', 'Encaissé, achats et solde par chantier'],
    'finance_receipt' => ['Reçu de caisse', 'Aperçu et impression'],
    'finance_treasury' => ['Trésorerie', 'Fiche hebdo et prévisions 30/60/90'],
    'finance_budget' => ['Budget annuel', 'Prévu vs réalisé'],
    'finance_costs' => ['Coûts fixes / variables', 'Catalogue pour prévisions'],
    'finance_profitability' => ['Bénéfice par activité', 'CA vs bénéfice vs trésorerie bancaire'],
    'finance_pricing' => ['Revue tarifaire', 'CAC, LTV et tarifs'],
    'finance_plan' => ['Planification', 'Plan hebdo, groupe d’agents et rappels'],
    'notifications' => ['Notifications', 'Tâches assignées et rappels quotidiens'],
];
$pageHeading = $pageTitles[$tab][0] ?? 'Administration';
$pageSub = $pageTitles[$tab][1] ?? '';

// Raccourci caissier : ouvrir la caisse par défaut (uniquement si c’est son seul rôle)
if (adminLoggedIn() && $tab === 'dashboard') {
    $rolesDash = adminUserRoles($adminUser);
    if (count($rolesDash) === 1 && ($rolesDash[0] ?? '') === 'caissier') {
        header('Location: index.php?tab=finance_caisse');
        exit;
    }
}

require __DIR__ . '/ui.php';
