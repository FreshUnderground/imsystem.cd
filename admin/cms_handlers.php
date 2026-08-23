<?php
/** Gestion contenu dynamique — inclus par admin/index.php */

function adminLoadContentData(PDO $db): array
{
    require_once __DIR__ . '/../config/licence.php';
    siteSeedContentData($db);
    siteMigrateUpdatesExtras($db);
    siteMigratePricingPackModules($db);
    siteEnsureLicenceTables($db);
    return [
        'stats_hero' => $db->query("SELECT * FROM t_site_stats WHERE stat_zone='hero' ORDER BY sort_order,id")->fetchAll(),
        'stats_trust' => $db->query("SELECT * FROM t_site_stats WHERE stat_zone='trust' ORDER BY sort_order,id")->fetchAll(),
        'faq' => $db->query('SELECT * FROM t_site_faq ORDER BY sort_order,id')->fetchAll(),
        'testimonials' => $db->query('SELECT * FROM t_site_testimonials ORDER BY sort_order,id')->fetchAll(),
        'pricing' => $db->query('SELECT * FROM t_site_pricing_tiers ORDER BY sort_order,id')->fetchAll(),
        'packs' => $db->query('SELECT * FROM t_site_pricing_packs ORDER BY sort_order,id')->fetchAll(),
        'modules' => $db->query('SELECT * FROM t_site_module_items ORDER BY sort_order,id')->fetchAll(),
        'sectors' => $db->query('SELECT * FROM t_site_sectors ORDER BY sort_order,id')->fetchAll(),
        'blocks' => $db->query('SELECT block_key, payload_json FROM t_site_content_blocks ORDER BY block_key')->fetchAll(),
        'team' => $db->query('SELECT * FROM t_site_team_members ORDER BY sort_order,id')->fetchAll(),
        'partner_logos' => $db->query('SELECT * FROM t_site_partner_logos ORDER BY sort_order,id')->fetchAll(),
        'updates' => $db->query('SELECT * FROM t_site_updates ORDER BY published_at DESC, sort_order ASC, id DESC')->fetchAll(),
        'images' => siteGetImages($db),
        'resources' => siteGetResources($db),
        'docs' => siteGetDocs($db, false),
        'tutorials' => siteGetTutorials($db, false),
        'screenshots' => $db->query('SELECT * FROM t_site_screenshots ORDER BY gallery ASC, sort_order ASC, id ASC')->fetchAll(),
        'dashboard_widgets' => siteGetContentBlock($db, 'dashboard_widgets', []),
        'licences' => siteLicenceList($db),
        'licence_modules_catalog' => siteLicenceCatalogModules($db, false),
    ];
}

function adminHandleContentAction(PDO $db, string $action): ?string
{
    if ($action === 'install_sample_articles') {
        $n = siteInstallSampleArticles($db, true);
        if ($n < 1) {
            throw new RuntimeException('Impossible d\'installer les articles exemples (images manquantes ?).');
        }
        return 'updates';
    }
    if ($action === 'save_stat') {
        $id = (int)($_POST['id'] ?? 0);
        $zone = $_POST['stat_zone'] === 'trust' ? 'trust' : 'hero';
        $val = trim($_POST['stat_value'] ?? '');
        $label = trim($_POST['stat_label'] ?? '');
        $sort = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($val === '' || $label === '') throw new RuntimeException('Stat obligatoire.');
        if ($id > 0) {
            $db->prepare('UPDATE t_site_stats SET stat_zone=?, stat_value=?, stat_label=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$zone, $val, $label, $sort, $active, $id]);
        } else {
            $db->prepare('INSERT INTO t_site_stats (stat_zone, stat_value, stat_label, sort_order, is_active) VALUES (?,?,?,?,?)')
                ->execute([$zone, $val, $label, $sort, $active]);
        }
        return 'stats';
    }
    if ($action === 'delete_stat') {
        $db->prepare('DELETE FROM t_site_stats WHERE id=?')->execute([(int)$_POST['id']]);
        return 'stats';
    }
    if ($action === 'save_faq') {
        $id = (int)($_POST['id'] ?? 0);
        $q = trim($_POST['question'] ?? '');
        $a = trim($_POST['answer'] ?? '');
        $sort = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($q === '' || $a === '') throw new RuntimeException('FAQ incomplete.');
        if ($id > 0) {
            $db->prepare('UPDATE t_site_faq SET question=?, answer=?, sort_order=?, is_active=? WHERE id=?')->execute([$q, $a, $sort, $active, $id]);
        } else {
            $db->prepare('INSERT INTO t_site_faq (question, answer, sort_order, is_active) VALUES (?,?,?,?)')->execute([$q, $a, $sort, $active]);
        }
        return 'faq';
    }
    if ($action === 'delete_faq') {
        $db->prepare('DELETE FROM t_site_faq WHERE id=?')->execute([(int)$_POST['id']]);
        return 'faq';
    }
    if ($action === 'save_testimonial') {
        siteMigrateTestimonialPhoto($db);
        $id = (int)($_POST['id'] ?? 0);
        $quote = trim($_POST['quote'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $org = trim($_POST['org'] ?? '');
        $initials = strtoupper(trim($_POST['initials'] ?? ''));
        $since = trim($_POST['since_year'] ?? '');
        $sort = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($quote === '' || $author === '') {
            throw new RuntimeException('Témoignage incomplet.');
        }
        if ($initials === '') {
            $initials = siteTrustedInitials($author);
        }
        $photo = '';
        if ($id > 0) {
            $cur = $db->prepare('SELECT photo_url FROM t_site_testimonials WHERE id=?');
            $cur->execute([$id]);
            $photo = siteNormalizeStoredMediaPath((string)($cur->fetchColumn() ?: ''));
        }
        $photo = siteResolvePostedLocalMedia('photo_local', 'photo_file', $photo, true);
        if ($photo === '') {
            throw new RuntimeException('Photo de l\'auteur requise (logo ou portrait).');
        }
        if ($id > 0) {
            $db->prepare('UPDATE t_site_testimonials SET quote=?, author=?, org=?, initials=?, photo_url=?, since_year=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$quote, $author, $org, $initials, $photo, $since, $sort, $active, $id]);
        } else {
            $db->prepare('INSERT INTO t_site_testimonials (quote, author, org, initials, photo_url, since_year, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$quote, $author, $org, $initials, $photo, $since, $sort, $active]);
        }
        return 'testimonials';
    }
    if ($action === 'delete_testimonial') {
        $db->prepare('DELETE FROM t_site_testimonials WHERE id=?')->execute([(int)$_POST['id']]);
        return 'testimonials';
    }
    if ($action === 'save_pricing') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $badge = trim($_POST['badge'] ?? '');
        $license = trim($_POST['license_text'] ?? '');
        $monthly = trim($_POST['monthly_text'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $cta = trim($_POST['cta'] ?? '');
        $featuresRaw = trim($_POST['features'] ?? '');
        $sort = (int)($_POST['sort_order'] ?? 0);
        $featured = isset($_POST['is_featured']) ? 1 : 0;
        $active = isset($_POST['is_active']) ? 1 : 0;
        $features = json_encode(array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $featuresRaw)))), JSON_UNESCAPED_UNICODE);
        if ($name === '' || $license === '') throw new RuntimeException('Tarif incomplet.');
        if ($id > 0) {
            $db->prepare('UPDATE t_site_pricing_tiers SET name=?, badge=?, license_text=?, monthly_text=?, description=?, features_json=?, cta=?, is_featured=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$name, $badge, $license, $monthly, $desc, $features, $cta, $featured, $sort, $active, $id]);
        } else {
            $db->prepare('INSERT INTO t_site_pricing_tiers (name, badge, license_text, monthly_text, description, features_json, cta, is_featured, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$name, $badge, $license, $monthly, $desc, $features, $cta, $featured, $sort, $active]);
        }
        return 'pricing';
    }
    if ($action === 'delete_pricing') {
        $db->prepare('DELETE FROM t_site_pricing_tiers WHERE id=?')->execute([(int)$_POST['id']]);
        return 'pricing';
    }
    if ($action === 'save_pack') {
        siteMigratePricingPackModules($db);
        $id = (int)($_POST['id'] ?? 0);
        $pack = trim($_POST['pack_name'] ?? '');
        $type = trim($_POST['pack_type'] ?? '');
        $license = trim($_POST['license_text'] ?? '');
        $monthly = trim($_POST['monthly_text'] ?? '');
        $modules = trim($_POST['modules_text'] ?? '');
        $sort = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($pack === '') throw new RuntimeException('Pack incomplet.');
        if ($id > 0) {
            $db->prepare('UPDATE t_site_pricing_packs SET pack_name=?, pack_type=?, license_text=?, monthly_text=?, modules_text=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$pack, $type, $license, $monthly, $modules, $sort, $active, $id]);
        } else {
            $db->prepare('INSERT INTO t_site_pricing_packs (pack_name, pack_type, license_text, monthly_text, modules_text, sort_order, is_active) VALUES (?,?,?,?,?,?,?)')
                ->execute([$pack, $type, $license, $monthly, $modules, $sort, $active]);
        }
        return 'pricing';
    }
    if ($action === 'delete_pack') {
        $db->prepare('DELETE FROM t_site_pricing_packs WHERE id=?')->execute([(int)$_POST['id']]);
        return 'pricing';
    }
    if ($action === 'save_module_item') {
        siteMigrateModuleDetails($db);
        $id = (int)($_POST['id'] ?? 0);
        $icon = trim($_POST['icon'] ?? '');
        if (preg_match('/[<>"\']/', $icon) || mb_strlen($icon) > 16) {
            throw new RuntimeException('Icône invalide (emoji ou texte court, sans HTML).');
        }
        $name = trim($_POST['name'] ?? '');
        $cat = trim($_POST['category'] ?? '');
        $code = strtolower(trim((string)($_POST['code'] ?? '')));
        $code = preg_replace('/[^a-z0-9_]/', '', $code) ?? '';
        $summary = trim($_POST['summary'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $how = trim($_POST['how_it_works'] ?? '');
        $utility = trim($_POST['utility'] ?? '');
        $scope = trim($_POST['scope_text'] ?? '');
        $details = trim($_POST['details_text'] ?? '');
        $highlight = isset($_POST['is_highlight']) ? 1 : 0;
        $sort = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($name === '' || $cat === '') {
            throw new RuntimeException('Module incomplet.');
        }
        if ($id > 0) {
            $db->prepare('UPDATE t_site_module_items SET icon=?, name=?, category=?, code=?, summary=?, description=?, how_it_works=?, utility=?, scope_text=?, details_text=?, is_highlight=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$icon, $name, $cat, $code !== '' ? $code : null, $summary, $description, $how, $utility, $scope, $details, $highlight, $sort, $active, $id]);
        } else {
            $db->prepare('INSERT INTO t_site_module_items (icon, name, category, code, summary, description, how_it_works, utility, scope_text, details_text, is_highlight, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$icon, $name, $cat, $code !== '' ? $code : null, $summary, $description, $how, $utility, $scope, $details, $highlight, $sort, $active]);
        }
        return 'modules';
    }
    if ($action === 'delete_module_item') {
        $db->prepare('DELETE FROM t_site_module_items WHERE id=?')->execute([(int)$_POST['id']]);
        return 'modules';
    }
    if ($action === 'save_sector') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $class = siteSanitizeCssClass(trim($_POST['css_class'] ?? ''));
        $icon = trim($_POST['icon'] ?? '');
        if (preg_match('/[<>"\']/', $icon) || mb_strlen($icon) > 16) {
            throw new RuntimeException('Icône invalide (emoji ou texte court, sans HTML).');
        }
        $itemsRaw = trim($_POST['items'] ?? '');
        $price = trim($_POST['price'] ?? '');
        $monthly = trim($_POST['monthly'] ?? '');
        $sort = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        $items = json_encode(array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $itemsRaw)))), JSON_UNESCAPED_UNICODE);
        if ($title === '') throw new RuntimeException('Secteur incomplet.');
        if ($id > 0) {
            $db->prepare('UPDATE t_site_sectors SET title=?, css_class=?, icon=?, items_json=?, price=?, monthly=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$title, $class, $icon, $items, $price, $monthly, $sort, $active, $id]);
        } else {
            $db->prepare('INSERT INTO t_site_sectors (title, css_class, icon, items_json, price, monthly, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$title, $class, $icon, $items, $price, $monthly, $sort, $active]);
        }
        return 'sectors';
    }
    if ($action === 'delete_sector') {
        $db->prepare('DELETE FROM t_site_sectors WHERE id=?')->execute([(int)$_POST['id']]);
        return 'sectors';
    }
    if ($action === 'save_block') {
        $key = trim($_POST['block_key'] ?? '');
        if ($key === '') throw new RuntimeException('Bloc requis.');

        // Éditeur structuré : champ d'actions
        if ($key === 'scope_actions' && isset($_POST['sa_title']) && is_array($_POST['sa_title'])) {
            $rows = [];
            foreach ($_POST['sa_title'] as $i => $title) {
                $title = trim((string)$title);
                if ($title === '') continue;
                $icon = trim((string)($_POST['sa_icon'][$i] ?? ''));
                if (preg_match('/[<>"\']/', $icon)) $icon = '•';
                $summary = trim((string)($_POST['sa_summary'][$i] ?? ''));
                $actionsRaw = (string)($_POST['sa_actions'][$i] ?? '');
                $actions = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $actionsRaw))));
                $rows[] = ['icon' => $icon, 'title' => $title, 'summary' => $summary, 'actions' => $actions];
            }
            $dec = $rows;
        } elseif ($key === 'feature_groups' && isset($_POST['fg_title']) && is_array($_POST['fg_title'])) {
            $rows = [];
            foreach ($_POST['fg_title'] as $i => $title) {
                $title = trim((string)$title);
                if ($title === '') continue;
                $id = trim((string)($_POST['fg_id'][$i] ?? ''));
                if ($id === '') $id = preg_replace('/[^a-z0-9]+/', '-', strtolower($title)) ?: 'group';
                $icon = trim((string)($_POST['fg_icon'][$i] ?? ''));
                if (preg_match('/[<>"\']/', $icon)) $icon = '•';
                $itemsRaw = (string)($_POST['fg_items'][$i] ?? '');
                $items = [];
                foreach (preg_split('/\r\n|\r|\n/', $itemsRaw) as $line) {
                    $line = trim($line);
                    if ($line === '') continue;
                    if (str_contains($line, '|')) {
                        [$t, $d] = array_map('trim', explode('|', $line, 2));
                        $items[] = ['title' => $t, 'desc' => $d];
                    } else {
                        $items[] = ['title' => $line, 'desc' => ''];
                    }
                }
                $rows[] = ['id' => $id, 'icon' => $icon, 'title' => $title, 'items' => $items];
            }
            $dec = $rows;
        } elseif ($key === 'steps' && isset($_POST['st_title']) && is_array($_POST['st_title'])) {
            $rows = [];
            foreach ($_POST['st_title'] as $i => $title) {
                $title = trim((string)$title);
                if ($title === '') continue;
                $num = trim((string)($_POST['st_num'][$i] ?? sprintf('%02d', $i + 1)));
                $desc = trim((string)($_POST['st_desc'][$i] ?? ''));
                $rows[] = ['num' => $num, 'title' => $title, 'desc' => $desc];
            }
            $dec = $rows;
        } elseif ($key === 'resources' && isset($_POST['res_title']) && is_array($_POST['res_title'])) {
            $rows = [];
            foreach ($_POST['res_title'] as $i => $title) {
                $title = trim((string)$title);
                if ($title === '') {
                    continue;
                }
                $resKey = trim((string)($_POST['res_key'][$i] ?? ''));
                if ($resKey === '') {
                    $resKey = preg_replace('/[^a-z0-9]+/', '-', strtolower($title)) ?: 'item';
                }
                $icon = trim((string)($_POST['res_icon'][$i] ?? ''));
                if (preg_match('/[<>"\']/', $icon)) {
                    $icon = '•';
                }
                $url = siteSafeHref(trim((string)($_POST['res_url'][$i] ?? '')));
                $rows[] = [
                    'key' => $resKey,
                    'icon' => $icon,
                    'title' => $title,
                    'desc' => trim((string)($_POST['res_desc'][$i] ?? '')),
                    'cta' => trim((string)($_POST['res_cta'][$i] ?? 'Ouvrir')) ?: 'Ouvrir',
                    'url' => $url,
                ];
            }
            $dec = $rows;
        } else {
            $json = trim($_POST['payload_json'] ?? '');
            if ($json === '') throw new RuntimeException('JSON requis.');
            $dec = json_decode($json, true);
            if (!is_array($dec)) throw new RuntimeException('JSON invalide.');
        }

        $db->prepare('INSERT INTO t_site_content_blocks (block_key, payload_json) VALUES (?,?) ON DUPLICATE KEY UPDATE payload_json=VALUES(payload_json)')
            ->execute([$key, json_encode($dec, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)]);
        if ($key === 'resources') {
            return 'resources';
        }
        return 'blocks';
    }
    if ($action === 'save_image_slot') {
        $key = trim($_POST['slot_key'] ?? '');
        $label = trim($_POST['label'] ?? '');
        $alt = trim($_POST['alt_text'] ?? '');
        $url = '';
        $cur = $db->prepare('SELECT image_url FROM t_site_page_images WHERE slot_key=?');
        $cur->execute([$key]);
        $row = $cur->fetch();
        if ($row) {
            $url = siteNormalizeStoredMediaPath((string)($row['image_url'] ?? ''));
        }
        $url = siteResolvePostedLocalMedia('image_local', 'image_file', $url, true);
        if ($key === '' || $url === '') {
            throw new RuntimeException('Image requise.');
        }
        $db->prepare('INSERT INTO t_site_page_images (slot_key, label, image_url, alt_text) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE label=VALUES(label), image_url=VALUES(image_url), alt_text=VALUES(alt_text)')
            ->execute([$key, $label, $url, $alt]);
        return 'images';
    }

    if ($action === 'save_team_member') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['full_name'] ?? '');
        $role = trim($_POST['job_title'] ?? '');
        $city = trim($_POST['city'] ?? 'Butembo');
        $bio = trim($_POST['bio'] ?? '');
        $photo = '';
        if ($id > 0) {
            $cur = $db->prepare('SELECT photo_url FROM t_site_team_members WHERE id=?');
            $cur->execute([$id]);
            $photo = siteNormalizeStoredMediaPath((string)($cur->fetchColumn() ?: ''));
        }
        $photo = siteResolvePostedLocalMedia('photo_local', 'photo_file', $photo, true);
        $sort = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($name === '' || $role === '') throw new RuntimeException('Nom et poste requis.');
        if ($photo === '') throw new RuntimeException('Photo du membre requise.');
        $photo = siteNormalizeStoredMediaPath($photo);
        if (!preg_match('#^https?://#i', $photo)) {
            $disk = dirname(__DIR__) . '/' . ltrim($photo, '/');
            if (!is_file($disk)) {
                throw new RuntimeException(
                    'Fichier photo introuvable sur le serveur (' . $photo . '). '
                    . 'Retéléversez l’image ou choisissez un fichier dans la bibliothèque.'
                );
            }
        }
        if ($id > 0) {
            $db->prepare('UPDATE t_site_team_members SET full_name=?, job_title=?, city=?, bio=?, photo_url=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$name, $role, $city, $bio, $photo, $sort, $active, $id]);
        } else {
            $db->prepare('INSERT INTO t_site_team_members (full_name, job_title, city, bio, photo_url, sort_order, is_active) VALUES (?,?,?,?,?,?,?)')
                ->execute([$name, $role, $city, $bio, $photo, $sort, $active]);
        }
        return 'team';
    }
    if ($action === 'delete_team_member') {
        $db->prepare('DELETE FROM t_site_team_members WHERE id=?')->execute([(int)$_POST['id']]);
        return 'team';
    }
    if ($action === 'save_partner_logo') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $url = '';
        if ($id > 0) {
            $cur = $db->prepare('SELECT logo_url FROM t_site_partner_logos WHERE id=?');
            $cur->execute([$id]);
            $url = siteNormalizeStoredMediaPath((string)($cur->fetchColumn() ?: ''));
        }
        $url = siteResolvePostedLocalMedia('logo_local', 'logo_file', $url, false);
        $link = trim($_POST['link_url'] ?? '');
        $sort = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($name === '' || $url === '') throw new RuntimeException('Nom et logo requis.');
        if ($id > 0) {
            $db->prepare('UPDATE t_site_partner_logos SET name=?, logo_url=?, link_url=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$name, $url, $link, $sort, $active, $id]);
        } else {
            $db->prepare('INSERT INTO t_site_partner_logos (name, logo_url, link_url, sort_order, is_active) VALUES (?,?,?,?,?)')
                ->execute([$name, $url, $link, $sort, $active]);
        }
        return 'partners_logos';
    }
    if ($action === 'delete_partner_logo') {
        $db->prepare('DELETE FROM t_site_partner_logos WHERE id=?')->execute([(int)$_POST['id']]);
        return 'partners_logos';
    }

    if ($action === 'save_update') {
        siteEnsureContentTables($db);
        siteMigrateUpdatesExtras($db);
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $summary = trim($_POST['summary'] ?? '');
        $body = trim($_POST['body'] ?? '');
        $category = trim($_POST['category'] ?? 'nouveaute');
        $allowedCat = ['nouveaute', 'mise_a_jour', 'correction', 'annonce', 'offre', 'info'];
        if (!in_array($category, $allowedCat, true)) {
            $category = 'nouveaute';
        }
        $version = trim($_POST['version_label'] ?? '');
        $published = trim($_POST['published_at'] ?? date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $published)) {
            $published = date('Y-m-d');
        }
        $ctaLabel = trim($_POST['cta_label'] ?? '');
        $ctaUrl = trim($_POST['cta_url'] ?? '');
        if ($ctaUrl !== '' && !preg_match('~^(https?://|/|#)~i', $ctaUrl)) {
            $ctaUrl = '';
        }
        $sort = (int)($_POST['sort_order'] ?? 0);
        $featured = isset($_POST['is_featured']) ? 1 : 0;
        $slider = isset($_POST['show_in_slider']) ? 1 : 0;
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($title === '' || $body === '') {
            throw new RuntimeException('Titre et contenu obligatoires.');
        }
        $image = '';
        if ($id > 0) {
            $cur = $db->prepare('SELECT image_url FROM t_site_updates WHERE id=?');
            $cur->execute([$id]);
            $image = siteNormalizeStoredMediaPath((string)($cur->fetchColumn() ?: ''));
        }
        $image = siteResolvePostedLocalMedia('image_local', 'image_file', $image, true);
        if ($slider && $image === '') {
            throw new RuntimeException('Une image est obligatoire pour un article affiché dans le slider.');
        }
        if ($id > 0) {
            $db->prepare('UPDATE t_site_updates SET title=?, summary=?, body=?, category=?, version_label=?, published_at=?, image_url=?, cta_label=?, cta_url=?, is_featured=?, show_in_slider=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$title, $summary, $body, $category, $version, $published, $image ?: null, $ctaLabel, $ctaUrl, $featured, $slider, $sort, $active, $id]);
        } else {
            $db->prepare('INSERT INTO t_site_updates (title, summary, body, category, version_label, published_at, image_url, cta_label, cta_url, is_featured, show_in_slider, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$title, $summary, $body, $category, $version, $published, $image ?: null, $ctaLabel, $ctaUrl, $featured, $slider, $sort, $active]);
        }
        return 'updates';
    }
    if ($action === 'delete_update') {
        $db->prepare('DELETE FROM t_site_updates WHERE id=?')->execute([(int)$_POST['id']]);
        return 'updates';
    }

    if ($action === 'save_doc') {
        siteEnsureContentTables($db);
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $summary = trim($_POST['summary'] ?? '');
        $body = trim($_POST['body'] ?? '');
        $category = trim($_POST['category'] ?? 'Guide') ?: 'Guide';
        $sort = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($title === '' || $body === '') {
            throw new RuntimeException('Titre et contenu de la documentation obligatoires.');
        }
        if ($id > 0) {
            $db->prepare('UPDATE t_site_docs SET title=?, summary=?, body=?, category=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$title, $summary, $body, $category, $sort, $active, $id]);
        } else {
            $db->prepare('INSERT INTO t_site_docs (title, summary, body, category, sort_order, is_active) VALUES (?,?,?,?,?,?)')
                ->execute([$title, $summary, $body, $category, $sort, $active]);
        }
        return 'resources';
    }
    if ($action === 'delete_doc') {
        $db->prepare('DELETE FROM t_site_docs WHERE id=?')->execute([(int)$_POST['id']]);
        return 'resources';
    }
    if ($action === 'install_full_docs') {
        siteEnsureContentTables($db);
        $replace = !empty($_POST['replace_all']);
        $n = siteInstallFullDocs($db, $replace);
        $_SESSION['admin_flash'] = [
            'type' => 'ok',
            'text' => $replace
                ? "Documentation réinstallée : {$n} guides (catalogue remplacé)."
                : "Documentation synchronisée : {$n} guides (manquants ajoutés / mis à jour).",
        ];
        return 'resources';
    }

    if ($action === 'save_tutorial') {
        siteEnsureContentTables($db);
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $summary = trim($_POST['summary'] ?? '');
        $yt = trim($_POST['youtube_url'] ?? '');
        $ytId = siteYoutubeId($yt);
        $duration = trim($_POST['duration_label'] ?? '');
        $sort = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($title === '') {
            throw new RuntimeException('Titre du tutoriel obligatoire.');
        }
        if ($ytId === '') {
            throw new RuntimeException('URL YouTube invalide (ex. https://www.youtube.com/watch?v=… ou ID vidéo).');
        }
        $storeUrl = 'https://www.youtube.com/watch?v=' . $ytId;
        if ($id > 0) {
            $db->prepare('UPDATE t_site_tutorials SET title=?, summary=?, youtube_url=?, duration_label=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$title, $summary, $storeUrl, $duration, $sort, $active, $id]);
        } else {
            $db->prepare('INSERT INTO t_site_tutorials (title, summary, youtube_url, duration_label, sort_order, is_active) VALUES (?,?,?,?,?,?)')
                ->execute([$title, $summary, $storeUrl, $duration, $sort, $active]);
        }
        return 'resources';
    }
    if ($action === 'delete_tutorial') {
        $db->prepare('DELETE FROM t_site_tutorials WHERE id=?')->execute([(int)$_POST['id']]);
        return 'resources';
    }

    if ($action === 'save_screenshot') {
        siteEnsureContentTables($db);
        $id = (int)($_POST['id'] ?? 0);
        $gallery = ($_POST['gallery'] ?? '') === 'modules' ? 'modules' : 'apercu';
        $title = trim($_POST['title'] ?? '');
        $tag = trim($_POST['tag_or_desc'] ?? '');
        $sort = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($title === '') {
            throw new RuntimeException('Titre de la capture obligatoire.');
        }
        $image = '';
        if ($id > 0) {
            $cur = $db->prepare('SELECT image_url FROM t_site_screenshots WHERE id=?');
            $cur->execute([$id]);
            $image = siteNormalizeStoredMediaPath((string)($cur->fetchColumn() ?: ''));
        }
        $image = siteResolvePostedLocalMedia('image_local', 'image_file', $image, true);
        if ($image === '') {
            throw new RuntimeException('Image de capture requise.');
        }
        if ($id > 0) {
            $db->prepare('UPDATE t_site_screenshots SET gallery=?, title=?, tag_or_desc=?, image_url=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$gallery, $title, $tag, $image, $sort, $active, $id]);
        } else {
            $db->prepare('INSERT INTO t_site_screenshots (gallery, title, tag_or_desc, image_url, sort_order, is_active) VALUES (?,?,?,?,?,?)')
                ->execute([$gallery, $title, $tag, $image, $sort, $active]);
        }
        return 'captures';
    }
    if ($action === 'delete_screenshot') {
        $db->prepare('DELETE FROM t_site_screenshots WHERE id=?')->execute([(int)$_POST['id']]);
        return 'captures';
    }

    if ($action === 'save_widgets') {
        siteEnsureContentTables($db);
        $titles = $_POST['w_title'] ?? [];
        if (!is_array($titles)) {
            throw new RuntimeException('Widgets invalides.');
        }
        $rows = [];
        foreach ($titles as $i => $title) {
            $title = trim((string)$title);
            if ($title === '') {
                continue;
            }
            $type = trim((string)($_POST['w_type'][$i] ?? 'bars'));
            if (!in_array($type, ['bars', 'line', 'donut', 'stack', 'badge'], true)) {
                $type = 'bars';
            }
            $barsRaw = trim((string)($_POST['w_bars'][$i] ?? ''));
            $bars = array_values(array_filter(array_map('intval', preg_split('/[,\s]+/', $barsRaw))));
            $segRaw = trim((string)($_POST['w_segments'][$i] ?? ''));
            $segments = array_values(array_filter(array_map('intval', preg_split('/[,\s]+/', $segRaw))));
            $row = [
                'title' => $title,
                'value' => trim((string)($_POST['w_value'][$i] ?? '')),
                'sub' => trim((string)($_POST['w_sub'][$i] ?? '')),
                'type' => $type,
            ];
            if ($type === 'bars' && $bars) {
                $row['bars'] = $bars;
            }
            if ($type === 'stack' && $segments) {
                $row['segments'] = $segments;
            }
            $rows[] = $row;
        }
        $db->prepare('INSERT INTO t_site_content_blocks (block_key, payload_json) VALUES (?,?) ON DUPLICATE KEY UPDATE payload_json=VALUES(payload_json)')
            ->execute(['dashboard_widgets', json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)]);
        return 'interface';
    }

    return null;
}
