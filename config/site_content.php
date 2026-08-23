<?php
/**
 * Contenu dynamique du site vitrine (MySQL + fallback site_data.php)
 */
require_once __DIR__ . '/module_catalog.php';
require_once __DIR__ . '/docs_catalog.php';

function siteEnsureContentTables(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS t_site_stats (
        id INT AUTO_INCREMENT PRIMARY KEY,
        stat_zone VARCHAR(20) NOT NULL,
        stat_value VARCHAR(40) NOT NULL,
        stat_label VARCHAR(120) NOT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        INDEX idx_zone_sort (stat_zone, is_active, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_faq (
        id INT AUTO_INCREMENT PRIMARY KEY,
        question TEXT NOT NULL,
        answer TEXT NOT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        INDEX idx_faq_sort (is_active, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_testimonials (
        id INT AUTO_INCREMENT PRIMARY KEY,
        quote TEXT NOT NULL,
        author VARCHAR(150) NOT NULL,
        org VARCHAR(200) NOT NULL,
        initials VARCHAR(8) NOT NULL,
        photo_url TEXT NULL,
        since_year VARCHAR(10) NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        INDEX idx_testi_sort (is_active, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    siteMigrateTestimonialPhoto($db);

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_pricing_tiers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(80) NOT NULL,
        badge VARCHAR(80) NOT NULL DEFAULT '',
        license_text VARCHAR(80) NOT NULL,
        monthly_text VARCHAR(80) NOT NULL,
        description VARCHAR(255) NOT NULL,
        features_json TEXT NOT NULL,
        cta VARCHAR(80) NOT NULL,
        is_featured TINYINT(1) NOT NULL DEFAULT 0,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        INDEX idx_pricing_sort (is_active, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_pricing_packs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        pack_name VARCHAR(160) NOT NULL,
        pack_type VARCHAR(40) NOT NULL,
        license_text VARCHAR(40) NOT NULL,
        monthly_text VARCHAR(40) NOT NULL,
        modules_text VARCHAR(500) NOT NULL DEFAULT '',
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        INDEX idx_packs_sort (is_active, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    siteMigratePricingPackModules($db);

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_module_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        icon VARCHAR(16) NOT NULL,
        name VARCHAR(120) NOT NULL,
        category VARCHAR(60) NOT NULL,
        code VARCHAR(50) NULL,
        summary TEXT NULL,
        description TEXT NULL,
        how_it_works TEXT NULL,
        utility TEXT NULL,
        scope_text TEXT NULL,
        details_text TEXT NULL,
        is_highlight TINYINT(1) NOT NULL DEFAULT 0,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        INDEX idx_mod_sort (is_active, sort_order),
        INDEX idx_mod_code (code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    siteMigrateModuleDetails($db);

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_sectors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(120) NOT NULL,
        css_class VARCHAR(40) NOT NULL,
        icon VARCHAR(16) NOT NULL,
        items_json TEXT NOT NULL,
        price VARCHAR(40) NOT NULL,
        monthly VARCHAR(40) NOT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        INDEX idx_sec_sort (is_active, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_team_members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(150) NOT NULL,
        job_title VARCHAR(150) NOT NULL,
        city VARCHAR(80) NOT NULL DEFAULT 'Butembo',
        bio TEXT NULL,
        photo_url TEXT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        INDEX idx_team_sort (is_active, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_partner_logos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        logo_url TEXT NOT NULL,
        link_url TEXT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        INDEX idx_partner_sort (is_active, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_content_blocks (
        block_key VARCHAR(60) NOT NULL PRIMARY KEY,
        payload_json LONGTEXT NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_updates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        summary VARCHAR(400) NOT NULL DEFAULT '',
        body TEXT NOT NULL,
        category VARCHAR(40) NOT NULL DEFAULT 'nouveaute',
        version_label VARCHAR(40) NOT NULL DEFAULT '',
        published_at DATE NOT NULL,
        image_url TEXT NULL,
        is_featured TINYINT(1) NOT NULL DEFAULT 0,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_updates_active (is_active, published_at, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    siteMigrateUpdatesExtras($db);

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_docs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        summary VARCHAR(400) NOT NULL DEFAULT '',
        body TEXT NOT NULL,
        category VARCHAR(80) NOT NULL DEFAULT 'Guide',
        slug VARCHAR(120) NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_docs_active (is_active, sort_order),
        INDEX idx_docs_slug (slug)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    siteMigrateDocsSlug($db);

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_tutorials (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        summary VARCHAR(400) NOT NULL DEFAULT '',
        youtube_url VARCHAR(255) NOT NULL,
        duration_label VARCHAR(40) NOT NULL DEFAULT '',
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_tutos_active (is_active, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS t_site_screenshots (
        id INT AUTO_INCREMENT PRIMARY KEY,
        gallery VARCHAR(40) NOT NULL DEFAULT 'apercu',
        title VARCHAR(160) NOT NULL,
        tag_or_desc VARCHAR(255) NOT NULL DEFAULT '',
        image_url TEXT NOT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        INDEX idx_shots (gallery, is_active, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function siteDefaultContentArray(): array
{
    return require dirname(__DIR__) . '/includes/site_data.php';
}

function siteSeedContentData(PDO $db): void
{
    siteEnsureContentTables($db);
    $d = siteDefaultContentArray();

    if ((int)$db->query("SELECT COUNT(*) FROM t_site_stats")->fetchColumn() === 0) {
        $st = $db->prepare('INSERT INTO t_site_stats (stat_zone, stat_value, stat_label, sort_order, is_active) VALUES (?,?,?,?,1)');
        foreach ($d['stats'] as $i => $row) {
            $st->execute(['hero', $row['value'], $row['label'], ($i + 1) * 10]);
        }
        foreach ($d['trust_stats'] as $i => $row) {
            $st->execute(['trust', $row['value'], $row['label'], ($i + 1) * 10]);
        }
    }

    if ((int)$db->query('SELECT COUNT(*) FROM t_site_faq')->fetchColumn() === 0) {
        $st = $db->prepare('INSERT INTO t_site_faq (question, answer, sort_order, is_active) VALUES (?,?,?,1)');
        foreach ($d['faq'] as $i => $row) {
            $st->execute([$row['q'], $row['a'], ($i + 1) * 10]);
        }
    }

    if ((int)$db->query('SELECT COUNT(*) FROM t_site_testimonials')->fetchColumn() === 0) {
        siteMigrateTestimonialPhoto($db);
        $st = $db->prepare('INSERT INTO t_site_testimonials (quote, author, org, initials, photo_url, since_year, sort_order, is_active) VALUES (?,?,?,?,?,?,?,1)');
        foreach ($d['testimonials'] as $i => $row) {
            $st->execute([
                $row['quote'],
                $row['author'],
                $row['org'],
                $row['initials'],
                $row['photo'] ?? 'assets/images/logo.jpg',
                $row['since'] ?? '',
                ($i + 1) * 10,
            ]);
        }
    }

    if ((int)$db->query('SELECT COUNT(*) FROM t_site_pricing_tiers')->fetchColumn() === 0) {
        $st = $db->prepare('INSERT INTO t_site_pricing_tiers (name, badge, license_text, monthly_text, description, features_json, cta, is_featured, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,1)');
        foreach ($d['pricing'] as $i => $row) {
            $st->execute([
                $row['name'], $row['badge'] ?? '', $row['license'], $row['monthly'], $row['desc'],
                json_encode($row['features'], JSON_UNESCAPED_UNICODE), $row['cta'],
                !empty($row['featured']) ? 1 : 0, ($i + 1) * 10,
            ]);
        }
    }

    if ((int)$db->query('SELECT COUNT(*) FROM t_site_pricing_packs')->fetchColumn() === 0) {
        siteMigratePricingPackModules($db);
        $st = $db->prepare('INSERT INTO t_site_pricing_packs (pack_name, pack_type, license_text, monthly_text, modules_text, sort_order, is_active) VALUES (?,?,?,?,?,?,1)');
        foreach ($d['packs_table'] as $i => $row) {
            $st->execute([
                $row['pack'],
                $row['type'],
                $row['license'],
                $row['monthly'],
                $row['modules'] ?? '',
                ($i + 1) * 10,
            ]);
        }
    }

    if ((int)$db->query('SELECT COUNT(*) FROM t_site_module_items')->fetchColumn() === 0) {
        $st = $db->prepare('INSERT INTO t_site_module_items (icon, name, category, is_highlight, sort_order, is_active) VALUES (?,?,?,?,?,1)');
        foreach ($d['modules'] as $i => $row) {
            $st->execute([$row['icon'], $row['name'], $row['cat'], !empty($row['highlight']) ? 1 : 0, ($i + 1) * 10]);
        }
    }

    if ((int)$db->query('SELECT COUNT(*) FROM t_site_sectors')->fetchColumn() === 0) {
        $st = $db->prepare('INSERT INTO t_site_sectors (title, css_class, icon, items_json, price, monthly, sort_order, is_active) VALUES (?,?,?,?,?,?,?,1)');
        foreach ($d['sectors'] as $i => $row) {
            $st->execute([
                $row['title'], $row['class'], $row['icon'],
                json_encode($row['items'], JSON_UNESCAPED_UNICODE),
                $row['price'], $row['monthly'], ($i + 1) * 10,
            ]);
        }
    }


    if ((int)$db->query('SELECT COUNT(*) FROM t_site_team_members')->fetchColumn() === 0) {
        $team = [
            ['Dieu-Merci Kamina', 'Directeur Technique & Co-fondateur', 'Butembo', 'CEO d’INVESTEE-GROUP. Pilote la vision produit IM-SYSTEM, l’architecture technique et le déploiement terrain en RDC.', 'assets/images/logo.jpg', 10],
            ['Esther (à compléter)', 'Responsable Marketing & Commercial', 'Butembo', 'Développe la présence commerciale d’IM-SYSTEM : prospects, offres, partenariats et suivi des grands comptes.', 'assets/images/logo.jpg', 20],
            ['Emmanuel (à compléter)', 'Responsable Formation', 'Butembo', 'Conçoit et anime les formations clients : prise en main des modules, bonnes pratiques caisse et accompagnement des équipes.', 'assets/images/logo.jpg', 30],
            ['David (à compléter)', 'IT Support & Formateur', 'Butembo', 'Assure le support technique au quotidien, les mises à jour et la formation opérationnelle sur site ou à distance.', 'assets/images/logo.jpg', 40],
            ['Grâce (à compléter)', 'Secrétaire Comptable', 'Butembo', 'Gère l’administration, le suivi comptable et la coordination des dossiers clients au sein d’INVESTEE-GROUP.', 'assets/images/logo.jpg', 50],
        ];
        $st = $db->prepare('INSERT INTO t_site_team_members (full_name, job_title, city, bio, photo_url, sort_order, is_active) VALUES (?,?,?,?,?,?,1)');
        foreach ($team as $t) { $st->execute($t); }
    }

    if ((int)$db->query('SELECT COUNT(*) FROM t_site_partner_logos')->fetchColumn() === 0) {
        $partners = [
            ['INVESTEE-GROUP', 'assets/images/logo.jpg', 'https://www.investee-group.com', 10],
            ['Kawa Kanzururu', 'assets/images/logo.jpg', 'https://kawakanzururu.com', 20],
            ['Reseaux scolaires', 'assets/images/logo.jpg', '#clients', 30],
            ['Commerce & distribution', 'assets/images/logo.jpg', '#clients', 40],
            ['Hotellerie partenaire', 'assets/images/logo.jpg', '#clients', 50],
            ['ONG & projets', 'assets/images/logo.jpg', '#clients', 60],
        ];
        $st = $db->prepare('INSERT INTO t_site_partner_logos (name, logo_url, link_url, sort_order, is_active) VALUES (?,?,?,?,1)');
        foreach ($partners as $p) { $st->execute($p); }
    }

    if ((int)$db->query('SELECT COUNT(*) FROM t_site_updates')->fetchColumn() === 0) {
        siteInstallSampleArticles($db, false);
    }

    if ((int)$db->query('SELECT COUNT(*) FROM t_site_docs')->fetchColumn() === 0) {
        siteInstallFullDocs($db, false);
    }

    if ((int)$db->query('SELECT COUNT(*) FROM t_site_tutorials')->fetchColumn() === 0) {
        // Aucune vidéo par défaut — ajoutez vos tutos YouTube dans l'admin (Docs & tutos).
    }

    if ((int)$db->query('SELECT COUNT(*) FROM t_site_screenshots')->fetchColumn() === 0) {
        $apercu = [
            ['apercu', 'Connexion securisee', 'Authentification', 'assets/images/screenshots/01_login.png', 10],
            ['apercu', 'Dashboard universel', 'Pilotage', 'assets/images/screenshots/02_dashboard.png', 20],
            ['apercu', 'Gestion fournisseurs', 'Commerce', 'assets/images/screenshots/03_menu_caisse.png', 30],
            ['apercu', 'Module caisse', 'Caisse', 'assets/images/screenshots/05_caisse_encaissement.png', 40],
            ['apercu', 'Vue operationnelle', 'Terrain', 'assets/images/screenshots/06_fournisseurs.png', 50],
            ['apercu', 'Menu caisse deploye', 'Encaissement', 'assets/images/screenshots/04_caisse.png', 60],
        ];
        $modShots = [
            ['modules', 'Tableau de bord', 'KPIs ventes, sync et vue d\'ensemble temps reel.', 'assets/images/screenshots/02_dashboard.png', 10],
            ['modules', 'Commerce & fournisseurs', 'Liste fournisseurs, dettes, rapports et points de vente.', 'assets/images/screenshots/03_menu_caisse.png', 20],
            ['modules', 'Caisse multi-devises', 'Encaissements, livre de caisse et reconciliation.', 'assets/images/screenshots/05_caisse_encaissement.png', 30],
            ['modules', 'Acces multi-utilisateurs', 'Roles, licences et connexion offline-first.', 'assets/images/screenshots/01_login.png', 40],
        ];
        $st = $db->prepare('INSERT INTO t_site_screenshots (gallery, title, tag_or_desc, image_url, sort_order, is_active) VALUES (?,?,?,?,?,1)');
        foreach (array_merge($apercu, $modShots) as $row) {
            $st->execute($row);
        }
    }

    $blocks = [
        'scope_actions' => $d['scope_actions'],
        'steps' => $d['steps'],
        'feature_groups' => $d['feature_groups'],
        'compare' => $d['compare'],
        'dashboard_widgets' => [
            ['title' => 'Caisse du jour', 'value' => '2 450 $', 'sub' => 'Encaissements USD/CDF', 'type' => 'bars', 'bars' => [82, 45]],
            ['title' => 'Ventes mensuelles', 'value' => '18 200 $', 'sub' => 'Tendance +12%', 'type' => 'line'],
            ['title' => 'Creances clients', 'value' => '4 800 $', 'sub' => 'A recouvrer', 'type' => 'stack', 'segments' => [35, 25, 40]],
            ['title' => 'Stocks valorises', 'value' => '56 000 $', 'sub' => 'Multi-sites', 'type' => 'donut'],
            ['title' => 'Factures en attente', 'value' => '23', 'sub' => 'Proforma & definitives', 'type' => 'bars', 'bars' => [60, 30, 20]],
            ['title' => 'Comptabilite OHADA', 'value' => 'A jour', 'sub' => 'Journal synchronise', 'type' => 'badge'],
        ],
        'api_pricing' => [
            'basique_license' => '300 $ – 800 $',
            'basique_year' => '2 $/mois (20 $/an)',
            'pro_license' => '500 $ – 2 000 $',
            'pro_year' => '2 $/mois (20 $/an)',
            'from_year' => '2 $/mois',
        ],
        'resources' => siteDefaultResources(),
    ];
    $st = $db->prepare('INSERT IGNORE INTO t_site_content_blocks (block_key, payload_json) VALUES (?,?)');
    foreach ($blocks as $key => $payload) {
        $st->execute([$key, json_encode($payload, JSON_UNESCAPED_UNICODE)]);
    }
    // Met à jour les URLs ressources si le bloc existe déjà mais sans contenu utile
    $hasRes = $db->query("SELECT payload_json FROM t_site_content_blocks WHERE block_key='resources'")->fetchColumn();
    if ($hasRes === false || $hasRes === '' || $hasRes === '[]' || $hasRes === 'null') {
        $db->prepare('INSERT INTO t_site_content_blocks (block_key, payload_json) VALUES (?,?) ON DUPLICATE KEY UPDATE payload_json=VALUES(payload_json)')
            ->execute(['resources', json_encode(siteDefaultResources(), JSON_UNESCAPED_UNICODE)]);
    }
}

/** Détecte un texte UTF-8 double-encodé / mojibake (ex. ComptabilitÃ©, icônes cassées). */
function siteLooksLikeMojibake(string $s): bool
{
    if ($s === '') {
        return false;
    }
    if (str_contains($s, "\u{FFFD}") || str_contains($s, '�')) {
        return true;
    }
    // Marqueurs typiques UTF-8 relu en Windows-1252 puis ré-encodé
    return (bool) preg_match('/Ã.|Â.|â€|ðŸ|Å¸|Ã©|Ã¨|Ã |Ã´|Ã®|Ã§|Ãª|Ã¹|Ã»/u', $s);
}

/** Indique si les modules en base ont des libellés / icônes corrompus. */
function siteModuleItemsNeedEncodingRepair(PDO $db): bool
{
    try {
        if (!$db->query("SHOW TABLES LIKE 't_site_module_items'")->fetch()) {
            return false;
        }
        $rows = $db->query('SELECT icon, name, category, summary, description FROM t_site_module_items LIMIT 40')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            foreach (['icon', 'name', 'category', 'summary', 'description'] as $k) {
                $v = (string)($r[$k] ?? '');
                if (siteLooksLikeMojibake($v) || preg_match('/^\?+$/u', trim($v))) {
                    return true;
                }
            }
        }
    } catch (Throwable $e) {
    }
    return false;
}

/**
 * Réécrit icônes, noms, catégories et fiches modules depuis site_data + catalogue (UTF-8 sain).
 * Corrige les imports SQL passés avec un mauvais charset client.
 */
function siteRepairModuleItemsContent(PDO $db): void
{
    siteEnsureContentTables($db);
    siteMigrateModuleDetails($db);

    $d = siteDefaultContentArray();
    $catalog = siteModuleDetailsCatalog();

    $ficheByCode = [];
    foreach ($catalog as $name => $c) {
        $code = trim((string)($c['code'] ?? ''));
        if ($code !== '') {
            $ficheByCode[$code] = $c + ['name' => $name];
        }
    }

    $metaByCode = [];
    foreach ($d['modules'] as $row) {
        $name = (string)($row['name'] ?? '');
        $code = trim((string)($row['code'] ?? ''));
        if ($code === '' && isset($catalog[$name]['code'])) {
            $code = (string)$catalog[$name]['code'];
        }
        if ($code === '') {
            continue;
        }
        $metaByCode[$code] = [
            'icon' => (string)($row['icon'] ?? ''),
            'name' => $name,
            'cat' => (string)($row['cat'] ?? ''),
            'code' => $code,
            'highlight' => !empty($row['highlight']),
        ];
    }

    // Libellés de secours si absents de site_data
    $fallbackMeta = [
        'caisse' => ['icon' => '💵', 'name' => 'Caisse', 'cat' => 'Finance'],
        'comptabilite' => ['icon' => '📒', 'name' => 'Comptabilité', 'cat' => 'Finance'],
        'facturation' => ['icon' => '🧾', 'name' => 'Facturation', 'cat' => 'Finance'],
        'clientele' => ['icon' => '🤝', 'name' => 'Clientèle & crédits', 'cat' => 'Finance'],
        'tontine' => ['icon' => '🔄', 'name' => 'Tontine', 'cat' => 'Finance'],
        'stocks' => ['icon' => '📦', 'name' => 'Stocks', 'cat' => 'Opérations'],
        'besoins' => ['icon' => '📝', 'name' => 'Expressions des besoins', 'cat' => 'Opérations'],
        'exportations' => ['icon' => '🚢', 'name' => 'Exportations', 'cat' => 'Opérations'],
        'depot_relais' => ['icon' => '🥤', 'name' => 'Dépôt Relais', 'cat' => 'Opérations'],
        'personnel' => ['icon' => '👷', 'name' => 'Personnel & paie', 'cat' => 'RH'],
        'scolaire' => ['icon' => '🏫', 'name' => 'Gestion école', 'cat' => 'Métier'],
        'hotel' => ['icon' => '🏨', 'name' => 'Hôtel', 'cat' => 'Métier'],
        'apartments' => ['icon' => '🏢', 'name' => 'Appartements', 'cat' => 'Métier'],
        'salle_fetes' => ['icon' => '🎉', 'name' => 'Salle de fêtes', 'cat' => 'Métier'],
        'pos_restaurant' => ['icon' => '🍽️', 'name' => 'POS Restaurant', 'cat' => 'Métier'],
        'vehicules' => ['icon' => '🚗', 'name' => 'Véhicules', 'cat' => 'Métier'],
        'marketeur' => ['icon' => '📢', 'name' => 'Marketeur', 'cat' => 'Métier'],
        'super_agent' => ['icon' => '⭐', 'name' => 'Super Agent', 'cat' => 'Métier'],
        'production' => ['icon' => '🏭', 'name' => 'Production industrielle', 'cat' => 'Opérations'],
        'analyse_controle' => ['icon' => '📊', 'name' => 'Analyse & contrôle', 'cat' => 'Pilotage'],
        'projets' => ['icon' => '🌍', 'name' => 'Projets & financements', 'cat' => 'Métier'],
    ];

    $rows = $db->query('SELECT id, icon, name, category, code, summary, description, how_it_works, utility, scope_text, details_text, is_highlight FROM t_site_module_items')->fetchAll(PDO::FETCH_ASSOC);
    $upd = $db->prepare('UPDATE t_site_module_items SET icon=?, name=?, category=?, code=?, summary=?, description=?, how_it_works=?, utility=?, scope_text=?, details_text=?, is_highlight=? WHERE id=?');

    foreach ($rows as $r) {
        $code = trim((string)($r['code'] ?? ''));
        if ($code === '' && isset($ficheByCode) && isset($catalog[(string)$r['name']]['code'])) {
            $code = (string)$catalog[(string)$r['name']]['code'];
        }
        if ($code === '' || (!isset($metaByCode[$code]) && !isset($fallbackMeta[$code]) && !isset($ficheByCode[$code]))) {
            continue;
        }

        $meta = $metaByCode[$code] ?? ($fallbackMeta[$code] ?? null);
        $fiche = $ficheByCode[$code] ?? null;
        if (!$meta && $fiche) {
            $meta = [
                'icon' => $fallbackMeta[$code]['icon'] ?? '•',
                'name' => $fiche['name'],
                'cat' => $fallbackMeta[$code]['cat'] ?? (string)($r['category'] ?? ''),
                'highlight' => false,
            ];
        }
        if (!$meta) {
            continue;
        }

        $summary = $fiche['summary'] ?? (string)($r['summary'] ?? '');
        $description = $fiche['description'] ?? (string)($r['description'] ?? '');
        $how = $fiche['how_it_works'] ?? (string)($r['how_it_works'] ?? '');
        $utility = $fiche['utility'] ?? (string)($r['utility'] ?? '');
        $scope = isset($fiche['scope']) ? implode("\n", $fiche['scope']) : (string)($r['scope_text'] ?? '');
        $details = isset($fiche['details']) ? implode("\n", $fiche['details']) : (string)($r['details_text'] ?? '');
        $highlight = !empty($meta['highlight']) ? 1 : (int)($r['is_highlight'] ?? 0);

        $upd->execute([
            $meta['icon'],
            $meta['name'],
            $meta['cat'],
            $code,
            $summary,
            $description,
            $how,
            $utility,
            $scope,
            $details,
            $highlight,
            (int)$r['id'],
        ]);
    }
}

/** Repare les icones/emojis corrompus (??) dans la base depuis site_data.php */
function siteRepairEmojiContent(PDO $db): void
{
    siteEnsureContentTables($db);
    $d = siteDefaultContentArray();

    // Modules : préférer la réparation complète (noms + catégories + fiches)
    if (function_exists('siteRepairModuleItemsContent')) {
        siteRepairModuleItemsContent($db);
    } else {
        $stMod = $db->prepare('UPDATE t_site_module_items SET icon = ? WHERE name = ?');
        foreach ($d['modules'] as $row) {
            $stMod->execute([$row['icon'], $row['name']]);
        }
    }

    $stSec = $db->prepare('UPDATE t_site_sectors SET icon = ? WHERE title = ?');
    foreach ($d['sectors'] as $row) {
        $stSec->execute([$row['icon'], $row['title']]);
    }

    $blockKeys = ['scope_actions', 'feature_groups', 'steps', 'compare', 'dashboard_widgets'];
    $stBlk = $db->prepare('REPLACE INTO t_site_content_blocks (block_key, payload_json) VALUES (?,?)');
    foreach ($blockKeys as $key) {
        if (!isset($d[$key])) {
            continue;
        }
        $stBlk->execute([$key, json_encode($d[$key], JSON_UNESCAPED_UNICODE)]);
    }
}

function siteGetStats(PDO $db, string $zone, bool $activeOnly = true): array
{
    $sql = 'SELECT stat_value AS value, stat_label AS label FROM t_site_stats WHERE stat_zone = ?';
    if ($activeOnly) $sql .= ' AND is_active = 1';
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $st = $db->prepare($sql);
    $st->execute([$zone]);
    return $st->fetchAll();
}

function siteGetFaq(PDO $db, bool $activeOnly = true): array
{
    $sql = 'SELECT question AS q, answer AS a FROM t_site_faq';
    if ($activeOnly) $sql .= ' WHERE is_active = 1';
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    return $db->query($sql)->fetchAll();
}

function siteMigrateModuleDetails(PDO $db): void
{
    try {
        if (!$db->query("SHOW TABLES LIKE 't_site_module_items'")->fetch()) {
            return;
        }
        $cols = [
            'code' => "VARCHAR(50) NULL AFTER category",
            'summary' => 'TEXT NULL AFTER code',
            'description' => 'TEXT NULL AFTER summary',
            'how_it_works' => 'TEXT NULL AFTER description',
            'utility' => 'TEXT NULL AFTER how_it_works',
            'scope_text' => 'TEXT NULL AFTER utility',
            'details_text' => 'TEXT NULL AFTER scope_text',
        ];
        // Si summary existe déjà juste après category (ancienne migration), ajouter code avant
        foreach ($cols as $col => $ddl) {
            if (!$db->query("SHOW COLUMNS FROM t_site_module_items LIKE " . $db->quote($col))->fetch()) {
                try {
                    $db->exec("ALTER TABLE t_site_module_items ADD COLUMN {$col} {$ddl}");
                } catch (Throwable $e) {
                    // Fallback position si AFTER échoue
                    $db->exec("ALTER TABLE t_site_module_items ADD COLUMN {$col} " . preg_replace('/\s+AFTER\s+\w+/i', '', $ddl));
                }
            }
        }

        // Mapper codes licence à partir du nom
        $nameToCode = [
            'Caisse' => 'caisse',
            'Comptabilité' => 'comptabilite',
            'Comptabilite' => 'comptabilite',
            'Facturation' => 'facturation',
            'Clientèle & crédits' => 'clientele',
            'Clientele & credits' => 'clientele',
            'Tontine' => 'tontine',
            'Stocks' => 'stocks',
            'Expressions des besoins' => 'besoins',
            'Expressions des Besoins' => 'besoins',
            'Exportations' => 'exportations',
            'Personnel & paie' => 'personnel',
            'Gestion école' => 'scolaire',
            'Gestion ecole' => 'scolaire',
            'Hôtel' => 'hotel',
            'Hotel' => 'hotel',
            'Appartements' => 'apartments',
            'Salle de fêtes' => 'salle_fetes',
            'Salle de fetes' => 'salle_fetes',
            'POS Restaurant' => 'pos_restaurant',
            'Véhicules' => 'vehicules',
            'Vehicules' => 'vehicules',
            'Marketeur' => 'marketeur',
            'Super Agent' => 'super_agent',
            'Rapports avancés' => 'rapports',
            'Dépôt Relais Boissons' => 'depot_relais',
            'Dépôt Relais' => 'depot_relais',
            'Depot Relais' => 'depot_relais',
            'Précommandes' => 'precommandes',
            'Suivi Budget' => 'budget',
            'Annulations' => 'annulations',
            'Production industrielle' => 'production',
            'Analyse & contrôle' => 'analyse_controle',
            'Analyse & controle' => 'analyse_controle',
            'Projets & financements' => 'projets',
        ];
        $map = $db->prepare('UPDATE t_site_module_items SET code = ? WHERE id = ? AND (code IS NULL OR code = \'\')');
        foreach ($db->query('SELECT id, name, code FROM t_site_module_items')->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (trim((string)($r['code'] ?? '')) !== '') {
                continue;
            }
            $n = (string)($r['name'] ?? '');
            if (isset($nameToCode[$n])) {
                $map->execute([$nameToCode[$n], (int)$r['id']]);
            }
        }

        // Remplir les fiches vides depuis le catalogue (par code, puis nom)
        $catalog = siteModuleDetailsCatalog();
        $byCode = [];
        foreach ($catalog as $name => $c) {
            $code = $c['code'] ?? ($nameToCode[$name] ?? '');
            if ($code !== '') {
                $byCode[$code] = $c + ['name' => $name];
            }
        }
        $rows = $db->query('SELECT id, name, code, summary, description FROM t_site_module_items')->fetchAll(PDO::FETCH_ASSOC);
        $upd = $db->prepare('UPDATE t_site_module_items SET summary=?, description=?, how_it_works=?, utility=?, scope_text=?, details_text=? WHERE id=?');
        foreach ($rows as $r) {
            if (trim((string)($r['summary'] ?? '')) !== '' && trim((string)($r['description'] ?? '')) !== '') {
                continue;
            }
            $code = trim((string)($r['code'] ?? ''));
            $name = (string)($r['name'] ?? '');
            $c = ($code !== '' && isset($byCode[$code])) ? $byCode[$code] : ($catalog[$name] ?? null);
            if (!$c) {
                continue;
            }
            $upd->execute([
                $c['summary'],
                $c['description'],
                $c['how_it_works'],
                $c['utility'],
                implode("\n", $c['scope']),
                implode("\n", $c['details']),
                (int)$r['id'],
            ]);
        }
    } catch (Throwable $e) {
    }
}

function siteMigrateTestimonialPhoto(PDO $db): void
{
    try {
        if (!$db->query("SHOW TABLES LIKE 't_site_testimonials'")->fetch()) {
            return;
        }
        if (!$db->query("SHOW COLUMNS FROM t_site_testimonials LIKE 'photo_url'")->fetch()) {
            $db->exec('ALTER TABLE t_site_testimonials ADD COLUMN photo_url TEXT NULL AFTER initials');
        }
    } catch (Throwable $e) {
    }
}

function siteGetTestimonials(PDO $db, bool $activeOnly = true): array
{
    siteMigrateTestimonialPhoto($db);
    $sql = 'SELECT quote, author, org, initials, photo_url AS photo, since_year AS since FROM t_site_testimonials';
    if ($activeOnly) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $rows = $db->query($sql)->fetchAll();
    foreach ($rows as &$r) {
        if (!empty($r['photo'])) {
            $r['photo'] = siteResolveMediaUrl((string)$r['photo']);
        }
    }
    unset($r);
    return $rows;
}

function siteDecodeUnicodeEscapes(string $s): string
{
    if ($s === '' || !str_contains($s, '\\u')) {
        return $s;
    }
    $decoded = preg_replace_callback(
        '/\\\\u([0-9a-fA-F]{4})/',
        static function (array $m): string {
            $code = hexdec($m[1]);
            if (function_exists('mb_chr')) {
                return mb_chr($code, 'UTF-8') ?: '';
            }
            return html_entity_decode('&#' . $code . ';', ENT_QUOTES, 'UTF-8');
        },
        $s
    );
    return is_string($decoded) ? $decoded : $s;
}

function siteGetPricingTiers(PDO $db, bool $activeOnly = true): array
{
    $sql = 'SELECT name, badge, license_text AS license, monthly_text AS monthly, description AS tier_description, features_json, cta, is_featured AS featured FROM t_site_pricing_tiers';
    if ($activeOnly) $sql .= ' WHERE is_active = 1';
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $rows = $db->query($sql)->fetchAll();
    foreach ($rows as &$r) {
        $r['license'] = siteDecodeUnicodeEscapes((string)($r['license'] ?? ''));
        $r['monthly'] = siteDecodeUnicodeEscapes((string)($r['monthly'] ?? ''));
        $r['desc'] = siteDecodeUnicodeEscapes((string)($r['tier_description'] ?? ''));
        unset($r['tier_description']);
        $r['badge'] = $r['badge'] ?? '';
        $dec = json_decode($r['features_json'] ?? '[]', true);
        $r['features'] = is_array($dec) ? $dec : [];
        $r['featured'] = (bool)$r['featured'];
        unset($r['features_json']);
    }
    unset($r);
    return $rows;
}

function siteMigratePricingPackModules(PDO $db): void
{
    try {
        if (!$db->query("SHOW TABLES LIKE 't_site_pricing_packs'")->fetch()) {
            return;
        }
        if (!$db->query("SHOW COLUMNS FROM t_site_pricing_packs LIKE 'modules_text'")->fetch()) {
            $db->exec("ALTER TABLE t_site_pricing_packs ADD COLUMN modules_text VARCHAR(500) NOT NULL DEFAULT '' AFTER monthly_text");
        }
    } catch (Throwable $e) {
    }
}

function siteGetPricingPacks(PDO $db, bool $activeOnly = true): array
{
    siteMigratePricingPackModules($db);
    $sql = 'SELECT pack_name AS pack, pack_type AS type, license_text AS license, monthly_text AS monthly, modules_text AS modules FROM t_site_pricing_packs';
    if ($activeOnly) $sql .= ' WHERE is_active = 1';
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $rows = $db->query($sql)->fetchAll();
    foreach ($rows as &$r) {
        $r['license'] = siteDecodeUnicodeEscapes((string)($r['license'] ?? ''));
        $r['monthly'] = siteDecodeUnicodeEscapes((string)($r['monthly'] ?? ''));
        $r['modules'] = siteDecodeUnicodeEscapes((string)($r['modules'] ?? ''));
    }
    unset($r);
    return $rows;
}

function siteGetModuleItems(PDO $db, bool $activeOnly = true): array
{
    siteMigrateModuleDetails($db);
    $sql = 'SELECT icon, name, category AS cat, code, summary, description, how_it_works, utility,
                   scope_text, details_text, is_highlight
            FROM t_site_module_items';
    if ($activeOnly) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $rows = $db->query($sql)->fetchAll();
    foreach ($rows as &$r) {
        if (!empty($r['is_highlight'])) {
            $r['highlight'] = true;
        }
        unset($r['is_highlight']);
        $r = siteEnrichModuleItem($r);
    }
    unset($r);
    return $rows;
}

function siteGetSectors(PDO $db, bool $activeOnly = true): array
{
    $sql = 'SELECT title, css_class AS class, icon, items_json, price, monthly FROM t_site_sectors';
    if ($activeOnly) $sql .= ' WHERE is_active = 1';
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $rows = $db->query($sql)->fetchAll();
    foreach ($rows as &$r) {
        $dec = json_decode($r['items_json'] ?? '[]', true);
        $r['items'] = is_array($dec) ? $dec : [];
        unset($r['items_json']);
    }
    unset($r);
    return $rows;
}



function siteGetTeamMembers(PDO $db, bool $activeOnly = true): array
{
    $sql = 'SELECT full_name AS name, job_title AS role, city, bio, photo_url AS photo FROM t_site_team_members';
    if ($activeOnly) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $rows = $db->query($sql)->fetchAll();
    foreach ($rows as &$r) {
        $raw = trim((string)($r['photo'] ?? ''));
        if ($raw === '') {
            $r['photo'] = '';
            continue;
        }
        $norm = siteNormalizeStoredMediaPath($raw);
        $r['photo'] = siteResolveMediaUrl($norm !== '' ? $norm : $raw);
    }
    unset($r);
    return $rows;
}

function siteDefaultUpdatesSeed(): array
{
    return [
        [
            'title' => 'Offre de démarrage — licence École',
            'summary' => 'Pack École Basique dès 350 $ + suivi & maintenance 2 $/mois (20 $/an). Formation initiale et support INVESTEE-GROUP inclus.',
            'body' => "Offre spéciale établissements scolaires en RDC :\n\n• Licence École Basique à partir de 350 $ (USD)\n• Frais de suivi & maintenance : 2 $/mois\n• Paiement du suivi en annuel (20 $/an) — pour éviter les relances de recouvrement\n• Gestion des frais scolaires, élèves et paiements\n• Formation initiale de votre équipe\n• Support INVESTEE-GROUP (Butembo, Goma, Kinshasa et autres bureaux)\n\nIdéal pour démarrer la digitalisation de votre école avec IM-SYSTEM, même hors ligne.",
            'category' => 'offre',
            'version' => '',
            'date' => date('Y-m-d'),
            'featured' => true,
            'slider' => true,
            'image' => 'assets/images/articles/01_offre_ecole.jpg',
            'cta_label' => 'Lire l\'article',
            'cta_url' => '',
        ],
        [
            'title' => 'Caisse multi-devises renforcée',
            'summary' => 'Clôtures plus rapides, reçus automatiques et suivi USD / CDF simplifié pour le terrain.',
            'body' => "Mise à jour majeure du module Caisse IM-SYSTEM (v2.4) :\n\n• Clôtures journalières accélérées\n• Reçus PDF automatiques\n• Rapprochement USD / CDF simplifié\n• Alertes d'écart de caisse\n• Fonctionne en mode offline-first\n\nDestiné aux commerces, écoles, hôtels et organisations qui encaissent au quotidien en RDC.",
            'category' => 'mise_a_jour',
            'version' => 'v2.4',
            'date' => '2026-06-15',
            'featured' => true,
            'slider' => true,
            'image' => 'assets/images/articles/02_caisse_devises.jpg',
            'cta_label' => 'Lire l\'article',
            'cta_url' => '',
        ],
        [
            'title' => 'Nouveau module Salle de fêtes',
            'summary' => 'Réservations, acomptes et rentabilité pour l\'événementiel — calendrier et prestations inclus.',
            'body' => "Nouveau module métier IM-SYSTEM pour salles et organisateurs d'événements :\n\n• Calendrier des prestations et réservations\n• Acomptes et soldes clients\n• Suivi des fournisseurs liés à chaque événement\n• Rapports de rentabilité par salle\n• Compatible avec caisse et facturation\n\nDisponible dans les packs métier INVESTEE-GROUP. Demandez une démo pour l'activer sur votre licence.",
            'category' => 'nouveaute',
            'version' => 'v2.3',
            'date' => '2026-04-02',
            'featured' => true,
            'slider' => true,
            'image' => 'assets/images/articles/03_salle_fetes.jpg',
            'cta_label' => 'Lire l\'article',
            'cta_url' => '',
        ],
        [
            'title' => 'Sync offline plus stable + support étendu',
            'summary' => 'Reprise après coupure réseau améliorée, et renforcement du support INVESTEE-GROUP en RDC.',
            'body' => "Correctifs et annonce réseau (v2.2.1) :\n\n• File d'attente hors ligne plus robuste\n• Résolution des conflits de synchronisation\n• Indicateur de sync visible dans l'application\n• Logs de diagnostic pour le support\n• Accompagnement renforcé sur 7 villes en RDC (dont Lubumbashi et Isiro)\n\nIM-SYSTEM reste conçu pour le terrain : connexion intermittent, données protégées, reprise automatique.",
            'category' => 'annonce',
            'version' => 'v2.2.1',
            'date' => '2026-02-20',
            'featured' => true,
            'slider' => true,
            'image' => 'assets/images/articles/04_support_sync.jpg',
            'cta_label' => 'Lire l\'article',
            'cta_url' => '',
        ],
    ];
}

/**
 * Installe / met à jour les 4 articles exemples (textes + images) pour le slider.
 * @return int Nombre d'articles traités
 */
function siteInstallSampleArticles(PDO $db, bool $replaceSamples = true): int
{
    siteEnsureContentTables($db);
    siteMigrateUpdatesExtras($db);
    $samples = siteDefaultUpdatesSeed();
    if ($replaceSamples) {
        // Remplace tout le catalogue articles par les 4 exemples (action admin confirmée)
        $db->exec('DELETE FROM t_site_updates');
    }
    $st = $db->prepare('INSERT INTO t_site_updates (title, summary, body, category, version_label, published_at, image_url, cta_label, cta_url, is_featured, show_in_slider, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,1)');
    $n = 0;
    foreach ($samples as $i => $u) {
        $img = (string)($u['image'] ?? '');
        if ($img === '') {
            continue;
        }
        if (!$replaceSamples) {
            $check = $db->prepare('SELECT id FROM t_site_updates WHERE image_url = ? LIMIT 1');
            $check->execute([$img]);
            if ($check->fetchColumn()) {
                continue;
            }
        }
        $st->execute([
            $u['title'],
            $u['summary'] ?? '',
            $u['body'],
            $u['category'] ?? 'nouveaute',
            $u['version'] ?? '',
            $u['date'] ?? date('Y-m-d'),
            $img,
            $u['cta_label'] ?? 'Lire l\'article',
            $u['cta_url'] ?? '',
            !empty($u['featured']) ? 1 : 0,
            !empty($u['slider']) || !empty($u['featured']) ? 1 : 0,
            ($i + 1) * 10,
        ]);
        $n++;
    }
    return $n;
}

function siteMigrateUpdatesExtras(PDO $db): void
{
    try {
        if (!$db->query("SHOW TABLES LIKE 't_site_updates'")->fetch()) {
            return;
        }
        if (!$db->query("SHOW COLUMNS FROM t_site_updates LIKE 'cta_label'")->fetch()) {
            $db->exec("ALTER TABLE t_site_updates ADD COLUMN cta_label VARCHAR(80) NOT NULL DEFAULT '' AFTER image_url");
        }
        if (!$db->query("SHOW COLUMNS FROM t_site_updates LIKE 'cta_url'")->fetch()) {
            $db->exec("ALTER TABLE t_site_updates ADD COLUMN cta_url VARCHAR(255) NOT NULL DEFAULT '' AFTER cta_label");
        }
        if (!$db->query("SHOW COLUMNS FROM t_site_updates LIKE 'show_in_slider'")->fetch()) {
            $db->exec("ALTER TABLE t_site_updates ADD COLUMN show_in_slider TINYINT(1) NOT NULL DEFAULT 0 AFTER is_featured");
            // Les publications « à la une » existantes passent dans le slider
            $db->exec("UPDATE t_site_updates SET show_in_slider = 1 WHERE is_featured = 1");
        }
    } catch (Throwable $e) {
    }
}

function siteUpdateCategoryLabel(string $cat): string
{
    return match ($cat) {
        'mise_a_jour' => 'Mise à jour',
        'correction' => 'Correction',
        'annonce' => 'Information',
        'offre' => 'Offre',
        'info' => 'Information',
        default => 'Nouveauté',
    };
}

function siteGetUpdates(PDO $db, bool $activeOnly = true, int $limit = 0, bool $sliderOnly = false): array
{
    siteEnsureContentTables($db);
    siteMigrateUpdatesExtras($db);
    $sql = 'SELECT id, title, summary, body, category, version_label AS version, published_at AS date,
                   image_url AS image, is_featured AS featured, show_in_slider,
                   cta_label, cta_url
            FROM t_site_updates';
    $where = [];
    if ($activeOnly) {
        $where[] = 'is_active = 1';
    }
    if ($sliderOnly) {
        $where[] = 'show_in_slider = 1';
    }
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY published_at DESC, sort_order ASC, id DESC';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . (int)$limit;
    }
    $rows = $db->query($sql)->fetchAll();
    foreach ($rows as &$r) {
        $r['category_label'] = siteUpdateCategoryLabel((string)($r['category'] ?? 'nouveaute'));
        $r['featured'] = !empty($r['featured']);
        $r['show_in_slider'] = !empty($r['show_in_slider']);
        if (!empty($r['image'])) {
            $r['image'] = siteResolveMediaUrl((string)$r['image']);
        }
        if (!empty($r['date'])) {
            try {
                $dt = new DateTimeImmutable($r['date']);
                $r['date_label'] = $dt->format('d/m/Y');
            } catch (Throwable $e) {
                $r['date_label'] = (string)$r['date'];
            }
        } else {
            $r['date_label'] = '';
        }
        $r['cta_label'] = trim((string)($r['cta_label'] ?? ''));
        $r['cta_url'] = trim((string)($r['cta_url'] ?? ''));
    }
    unset($r);
    return $rows;
}

function siteGetUpdateById(PDO $db, int $id, bool $activeOnly = true): ?array
{
    if ($id <= 0) {
        return null;
    }
    siteEnsureContentTables($db);
    siteMigrateUpdatesExtras($db);
    $sql = 'SELECT id, title, summary, body, category, version_label AS version, published_at AS date,
                   image_url AS image, is_featured AS featured, show_in_slider,
                   cta_label, cta_url
            FROM t_site_updates WHERE id = ?';
    if ($activeOnly) {
        $sql .= ' AND is_active = 1';
    }
    $st = $db->prepare($sql);
    $st->execute([$id]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    if (!$r) {
        return null;
    }
    $r['category_label'] = siteUpdateCategoryLabel((string)($r['category'] ?? 'nouveaute'));
    $r['featured'] = !empty($r['featured']);
    $r['show_in_slider'] = !empty($r['show_in_slider']);
    if (!empty($r['image'])) {
        $r['image'] = siteResolveMediaUrl((string)$r['image']);
    }
    if (!empty($r['date'])) {
        try {
            $dt = new DateTimeImmutable($r['date']);
            $r['date_label'] = $dt->format('d/m/Y');
        } catch (Throwable $e) {
            $r['date_label'] = (string)$r['date'];
        }
    } else {
        $r['date_label'] = '';
    }
    $r['cta_label'] = trim((string)($r['cta_label'] ?? ''));
    $r['cta_url'] = trim((string)($r['cta_url'] ?? ''));
    return $r;
}

function siteBrandHeroSlide(): array
{
    return [
        'title' => 'L\'ERP multi-plateforme offline-first pour la RDC',
        'summary' => 'IM-SYSTEM sur PC, Mac, Linux, iPhone et Android : synchronisation quasi instantanée avec Internet, opérations et données accessibles aussi hors ligne — caisse, OHADA, stocks, écoles et hôtels.',
        'category' => 'annonce',
        'category_label' => 'Produit',
        'date_label' => '',
        'version' => '',
        'image' => 'assets/images/screenshots/02_dashboard.png',
        'cta_label' => 'Demander une démo',
        'cta_url' => siteRequestDemoUrl(),
        'body' => '',
        '_brand' => true,
        'id' => 0,
    ];
}

function siteGetHeroSlides(PDO $db): array
{
    $news = siteGetUpdates($db, true, 8, true);
    if (empty($news)) {
        $all = siteGetUpdates($db, true, 8, false);
        foreach ($all as $u) {
            if (!empty($u['featured'])) {
                $news[] = $u;
            }
        }
        if (empty($news)) {
            $news = array_slice($all, 0, 4);
        }
    }
    // Norme SaaS : slide produit d'abord, actualités ensuite
    $slides = [siteBrandHeroSlide()];
    foreach ($news as $u) {
        $slides[] = $u;
    }
    return $slides;
}

function siteGetContentBlock(PDO $db, string $key, $fallback = null)
{
    $st = $db->prepare('SELECT payload_json FROM t_site_content_blocks WHERE block_key = ?');
    $st->execute([$key]);
    $raw = $st->fetchColumn();
    if ($raw === false) return $fallback;
    $dec = json_decode($raw, true);
    return is_array($dec) || is_object($dec) ? $dec : $fallback;
}

function siteRepairPricingPacksFromDefaults(PDO $db): void
{
    siteMigratePricingPackModules($db);
    $d = siteDefaultContentArray();
    $st = $db->prepare(
        'UPDATE t_site_pricing_packs SET modules_text = ? WHERE pack_name = ? AND (modules_text IS NULL OR TRIM(modules_text) = \'\')'
    );
    foreach ($d['packs_table'] as $row) {
        $mods = trim((string)($row['modules'] ?? ''));
        if ($mods === '') {
            continue;
        }
        $st->execute([$mods, (string)$row['pack']]);
    }
    // Packs affichés sur imsystem.cd (noms admin)
    $aliases = [
        'Ecole Basique' => 'Élèves & inscriptions + Notes / bulletins + Frais scolaires + Caisse',
        'Ecole Standard' => 'Pack École + Présences + Rapports direction',
        'Ecole Pro' => 'École Standard + Multi-campus + Comptabilité OHADA',
        'Hotel Pro' => 'Réservations & chambres + Folio + Caisse / POS + Stocks + Facturation',
        'Pro Groupe' => 'Multi-sites + 8+ modules + consolidation + support prioritaire',
    ];
    foreach ($aliases as $pack => $mods) {
        $st->execute([$mods, $pack]);
    }
}

function siteSectorsCatalogCorrupted(PDO $db): bool
{
    try {
        $rows = $db->query('SELECT title, icon FROM t_site_sectors WHERE is_active = 1')->fetchAll(PDO::FETCH_ASSOC);
        if ($rows === []) {
            return false;
        }
        $titles = array_map(static fn($r) => (string)($r['title'] ?? ''), $rows);
        if (count($titles) !== count(array_unique($titles))) {
            return true;
        }
        $wrongHotelIcon = 0;
        foreach ($rows as $r) {
            $title = mb_strtolower((string)($r['title'] ?? ''));
            $icon = (string)($r['icon'] ?? '');
            if ($icon === '🏨' && !str_contains($title, 'hôtel') && !str_contains($title, 'hotel') && !str_contains($title, 'hôtellerie')) {
                $wrongHotelIcon++;
            }
        }
        return $wrongHotelIcon >= 3;
    } catch (Throwable $e) {
        return false;
    }
}

function siteResetSectorsFromDefaults(PDO $db): void
{
    $d = siteDefaultContentArray();
    $db->exec('DELETE FROM t_site_sectors');
    $st = $db->prepare('INSERT INTO t_site_sectors (title, css_class, icon, items_json, price, monthly, sort_order, is_active) VALUES (?,?,?,?,?,?,?,1)');
    foreach ($d['sectors'] as $i => $row) {
        $st->execute([
            $row['title'], $row['class'], $row['icon'],
            json_encode($row['items'], JSON_UNESCAPED_UNICODE),
            $row['price'], $row['monthly'], ($i + 1) * 10,
        ]);
    }
}

/** Insère les modules manquants (code absent en base) depuis site_data + catalogue. */
function siteEnsureCatalogModules(PDO $db): void
{
    siteEnsureContentTables($db);
    siteMigrateModuleDetails($db);
    $d = siteDefaultContentArray();
    $catalog = siteModuleDetailsCatalog();

    $existing = [];
    foreach ($db->query('SELECT code FROM t_site_module_items WHERE code IS NOT NULL AND TRIM(code) <> \'\'')->fetchAll(PDO::FETCH_COLUMN) as $code) {
        $existing[(string)$code] = true;
    }

    $sortBase = (int)$db->query('SELECT COALESCE(MAX(sort_order), 0) FROM t_site_module_items')->fetchColumn();
    $st = $db->prepare(
        'INSERT INTO t_site_module_items (icon, name, category, code, summary, description, how_it_works, utility, scope_text, details_text, is_highlight, sort_order, is_active)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,1)'
    );

    $added = 0;
    foreach ($d['modules'] as $row) {
        $name = (string)($row['name'] ?? '');
        $code = trim((string)($row['code'] ?? ''));
        if ($code === '' && isset($catalog[$name]['code'])) {
            $code = (string)$catalog[$name]['code'];
        }
        if ($code === '' || isset($existing[$code])) {
            continue;
        }
        $c = $catalog[$name] ?? null;
        $st->execute([
            (string)($row['icon'] ?? '•'),
            $name,
            (string)($row['cat'] ?? ''),
            $code,
            (string)($c['summary'] ?? ''),
            (string)($c['description'] ?? ''),
            (string)($c['how_it_works'] ?? ''),
            (string)($c['utility'] ?? ''),
            isset($c['scope']) ? implode("\n", $c['scope']) : '',
            isset($c['details']) ? implode("\n", $c['details']) : '',
            !empty($row['highlight']) ? 1 : 0,
            $sortBase + (++$added) * 10,
        ]);
        $existing[$code] = true;
    }

    if (function_exists('siteRepairModuleItemsContent')) {
        siteRepairModuleItemsContent($db);
    }
}

function siteRepairLegacyTextUrls(PDO $db): void
{
    $pairs = [
        'imsystem.investee-group.com' => 'app.imsystem.cd',
        'https://imsystem.investee-group.com/real_db_apis' => 'https://api.imsystem.cd/real_db_apis',
    ];
    $tables = [
        't_site_docs' => ['body', 'summary', 'title'],
        't_site_faq' => ['answer', 'question'],
        't_site_updates' => ['body', 'summary', 'title'],
        't_site_testimonials' => ['quote', 'org', 'author'],
    ];
    foreach ($tables as $table => $cols) {
        try {
            if (!$db->query("SHOW TABLES LIKE " . $db->quote($table))->fetch()) {
                continue;
            }
            foreach ($cols as $col) {
                if (!$db->query("SHOW COLUMNS FROM {$table} LIKE " . $db->quote($col))->fetch()) {
                    continue;
                }
                foreach ($pairs as $from => $to) {
                    $db->prepare("UPDATE {$table} SET {$col} = REPLACE({$col}, ?, ?) WHERE {$col} LIKE ?")
                        ->execute([$from, $to, '%' . $from . '%']);
                }
            }
        } catch (Throwable $e) {
        }
    }
}

function siteRepairLegacyPricing(PDO $db): void
{
    try {
        if (!$db->query("SHOW TABLES LIKE 't_site_updates'")->fetch()) {
            return;
        }
        $db->exec(
            "UPDATE t_site_updates SET
                summary = REPLACE(REPLACE(summary, '25 \$/mois', '2 \$/mois (20 \$/an)'), '25$/mois', '2 \$/mois (20 \$/an)'),
                body = REPLACE(REPLACE(body, '25 \$/mois', '2 \$/mois (20 \$/an)'), '25$/mois', '2 \$/mois (20 \$/an)')
             WHERE summary LIKE '%25%' OR body LIKE '%25%'"
        );
    } catch (Throwable $e) {
    }
}

/** Réparations idempotentes après migration imsystem.cd / app / api. */
function siteRepairLegacyContent(PDO $db): void
{
    siteRepairLegacyTextUrls($db);
    siteRepairLegacyPricing($db);
    siteEnsureCatalogModules($db);
    siteEnsureFullDocs($db);
    siteRepairPricingPacksFromDefaults($db);
    siteRepairPricingTiersFromDefaults($db);
    siteRepairFaqFromDefaults($db);
    siteRepairTestimonialsFromDefaults($db);
    siteRepairTrustedClientModules($db);
    siteRepairJunkDocs($db);
    if (siteSectorsCatalogCorrupted($db)) {
        siteResetSectorsFromDefaults($db);
    }
    if (function_exists('siteLicenceMigrateLegacyErpApiUrls')) {
        siteLicenceMigrateLegacyErpApiUrls($db);
    } else {
        require_once __DIR__ . '/licence.php';
        siteLicenceMigrateLegacyErpApiUrls($db);
    }
    try {
        $db->prepare(
            "UPDATE t_site_stats SET stat_value = '21+'
             WHERE stat_zone = 'hero' AND stat_label LIKE '%Modules%' AND stat_value IN ('18+', '16+', '17+')"
        )->execute();
    } catch (Throwable $e) {
    }
}

/** Aligne les 3 cartes tarifs avec les packs métiers (évite 500–1500 vs packs à 2000 $). */
function siteRepairPricingTiersFromDefaults(PDO $db): void
{
    try {
        if (!$db->query("SHOW TABLES LIKE 't_site_pricing_tiers'")->fetch()) {
            return;
        }
        $d = require dirname(__DIR__) . '/includes/site_data.php';
        $tiers = $d['pricing'] ?? [];
        if ($tiers === []) {
            return;
        }
        $upd = $db->prepare(
            'UPDATE t_site_pricing_tiers SET license_text=?, monthly_text=?, description=?, features_json=?, cta=?, badge=?, is_featured=?
             WHERE name = ?'
        );
        foreach ($tiers as $t) {
            $name = (string)($t['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $upd->execute([
                (string)($t['license'] ?? ''),
                (string)($t['monthly'] ?? '2 $'),
                (string)($t['desc'] ?? ''),
                json_encode($t['features'] ?? [], JSON_UNESCAPED_UNICODE),
                (string)($t['cta'] ?? 'Demander un devis'),
                (string)($t['badge'] ?? ''),
                !empty($t['featured']) ? 1 : 0,
                $name,
            ]);
        }
    } catch (Throwable $e) {
    }
}

/** Remplace FAQ plateformes obsolète + accents manquants. */
function siteRepairFaqFromDefaults(PDO $db): void
{
    try {
        if (!$db->query("SHOW TABLES LIKE 't_site_faq'")->fetch()) {
            return;
        }
        $d = require dirname(__DIR__) . '/includes/site_data.php';
        $defaults = $d['faq'] ?? [];
        if ($defaults === []) {
            return;
        }
        $rows = $db->query('SELECT id, question, answer FROM t_site_faq')->fetchAll(PDO::FETCH_ASSOC);
        $upd = $db->prepare('UPDATE t_site_faq SET question=?, answer=? WHERE id=?');
        foreach ($rows as $row) {
            $q = (string)($row['question'] ?? '');
            $a = (string)($row['answer'] ?? '');
            $match = null;
            foreach ($defaults as $def) {
                $dq = (string)($def['q'] ?? '');
                if ($dq === '') {
                    continue;
                }
                // Même question (accents ignorés) ou FAQ plateformes connue
                $norm = static fn(string $s): string => mb_strtolower(preg_replace('/[^a-z0-9]+/i', '', @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s) ?? $s);
                if ($norm($q) === $norm($dq) || (str_contains(mb_strtolower($q), 'plateforme') && str_contains(mb_strtolower($dq), 'plateforme'))) {
                    $match = $def;
                    break;
                }
            }
            if ($match === null) {
                // Réponses sans accents / anciennes plateformes
                if (str_contains($a, 'Windows (bureau), Android, iOS et Web')
                    || str_contains($a, 'concus offline')
                    || str_contains($a, 'beneficient')
                    || str_contains($a, 'ecrivez a')) {
                    foreach ($defaults as $def) {
                        $norm = static fn(string $s): string => mb_strtolower(preg_replace('/[^a-z0-9]+/i', '', @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s) ?? $s);
                        if ($norm($q) === $norm((string)$def['q'])) {
                            $match = $def;
                            break;
                        }
                    }
                }
            }
            if ($match !== null) {
                $upd->execute([(string)$match['q'], (string)$match['a'], (int)$row['id']]);
            }
        }
        // Si FAQ plateformes absente, s'assurer du bon texte via sync complète quand count mismatch
        if (count($rows) < count($defaults)) {
            $have = [];
            foreach ($db->query('SELECT question FROM t_site_faq')->fetchAll(PDO::FETCH_COLUMN) as $qq) {
                $have[mb_strtolower((string)$qq)] = true;
            }
            $ins = $db->prepare('INSERT INTO t_site_faq (question, answer, sort_order, is_active) VALUES (?,?,?,1)');
            foreach ($defaults as $i => $def) {
                $key = mb_strtolower((string)$def['q']);
                if (!isset($have[$key])) {
                    $ins->execute([(string)$def['q'], (string)$def['a'], (int)$i]);
                }
            }
        }
    } catch (Throwable $e) {
    }
}

/** Témoignages génériques / accents cassés → seed site_data. */
function siteRepairTestimonialsFromDefaults(PDO $db): void
{
    try {
        if (!$db->query("SHOW TABLES LIKE 't_site_testimonials'")->fetch()) {
            return;
        }
        $d = require dirname(__DIR__) . '/includes/site_data.php';
        $defaults = $d['testimonials'] ?? [];
        if ($defaults === []) {
            return;
        }
        $count = (int)$db->query('SELECT COUNT(*) FROM t_site_testimonials WHERE is_active=1')->fetchColumn();
        $bad = (int)$db->query(
            "SELECT COUNT(*) FROM t_site_testimonials WHERE author LIKE '%Directeur d%ecole%'
             OR author LIKE '%Gerant commercial%' OR org LIKE '%?%' OR quote LIKE '%transforme la gestion%'
             OR quote LIKE '%sauve lors%' OR quote LIKE '%integree%'"
        )->fetchColumn();
        if ($count === 0 || $bad > 0 || $count < 3) {
            $db->exec('DELETE FROM t_site_testimonials');
            $st = $db->prepare(
                'INSERT INTO t_site_testimonials (quote, author, org, initials, photo_url, since_year, sort_order, is_active)
                 VALUES (?,?,?,?,?,?,?,1)'
            );
            foreach ($defaults as $i => $row) {
                $st->execute([
                    (string)($row['quote'] ?? ''),
                    (string)($row['author'] ?? ''),
                    (string)($row['org'] ?? ''),
                    (string)($row['initials'] ?? ''),
                    (string)($row['photo'] ?? ''),
                    (string)($row['since'] ?? ''),
                    (int)$i,
                ]);
            }
        }
    } catch (Throwable $e) {
    }
}

/** Textes clients « modules » trop courts / placeholders → libellés pro. */
function siteRepairTrustedClientModules(PDO $db): void
{
    try {
        if (!$db->query("SHOW TABLES LIKE 't_site_trusted_clients'")->fetch()) {
            return;
        }
        $map = [
            'REHOBOTI' => 'Caisse, stocks, facturation — boulangerie & points de vente',
            'ETS LA PROTECTION' => 'Caisse multi-devises, stocks et suivi commercial',
            'HOZANNA' => 'Salle de fêtes : réservations, acomptes et prestations',
            'VUKIRA' => 'Gestion opérationnelle multi-activités',
            'KIBONGE' => 'Commerce : caisse, stocks et facturation',
            'VINDUSIVYOLO' => 'Gestion d\'établissement — caisse et stocks',
            'MAISON TECHNO' => 'Retail mobile : caisse, stocks et clients',
            'AGAPE' => 'Commerce et caisse multi-devises',
            'ETS FG' => 'Gestion commerciale et stocks',
            'C.O.A.A.D' => 'ONG / coopérative : stocks, besoins et comptabilité OHADA',
            'NKARA' => 'Imprimerie : facturation, caisse et stocks',
            'MARVEL' => 'Agriculture : stocks, facturation et suivi commercial',
        ];
        $rows = $db->query('SELECT id, name, modules FROM t_site_trusted_clients')->fetchAll(PDO::FETCH_ASSOC);
        $upd = $db->prepare('UPDATE t_site_trusted_clients SET modules = ? WHERE id = ?');
        $junkRe = '/^(bonne gestion|etablissement|établissement|busness|techno mobile|agriculture|village|salle pour festivals|fg établissement|imprimerie)$/iu';
        foreach ($rows as $r) {
            $name = (string)($r['name'] ?? '');
            $mod = trim((string)($r['modules'] ?? ''));
            $needs = ($mod === '' || mb_strlen($mod) < 18 || preg_match($junkRe, $mod));
            if (!$needs) {
                continue;
            }
            $replacement = null;
            foreach ($map as $needle => $text) {
                if (stripos($name, $needle) !== false) {
                    $replacement = $text;
                    break;
                }
            }
            if ($replacement === null) {
                $replacement = 'Client IM-SYSTEM en production — caisse, stocks et pilotage';
            }
            $upd->execute([$replacement, (int)$r['id']]);
        }
    } catch (Throwable $e) {
    }
}

/** Supprime les fiches doc absurdes (ex. « C'est la vente des produits »). */
function siteRepairJunkDocs(PDO $db): void
{
    try {
        if (!$db->query("SHOW TABLES LIKE 't_site_docs'")->fetch()) {
            return;
        }
        $db->exec(
            "DELETE FROM t_site_docs WHERE
              title LIKE '%Action de facturer%'
              OR summary LIKE '%C''est la vente%'
              OR summary LIKE '%C''est la vente des produits%'
              OR (category = 'Facturation' AND CHAR_LENGTH(TRIM(COALESCE(summary,''))) < 40 AND body IS NULL)
              OR (title = 'Facturation' AND summary LIKE '%vente des produits%')"
        );
    } catch (Throwable $e) {
    }
}

function siteMergeDynamicContent(?PDO $db, array $site): array
{
    if ($db === null) return $site;
    try {
        siteSeedContentData($db);
        siteRepairLegacyContent($db);
        $stats = siteGetStats($db, 'hero');
        $trustStats = siteGetStats($db, 'trust');
        $faq = siteGetFaq($db);
        $testimonials = siteGetTestimonials($db);
        $pricing = siteGetPricingTiers($db);
        $packs = siteGetPricingPacks($db);
        $modules = siteGetModuleItems($db);
        $sectors = siteGetSectors($db);
        if ($stats) $site['stats'] = $stats;
        if ($trustStats) $site['trust_stats'] = $trustStats;
        if ($faq) $site['faq'] = $faq;
        if ($testimonials) $site['testimonials'] = $testimonials;
        if ($pricing) $site['pricing'] = $pricing;
        if ($packs) $site['packs_table'] = $packs;
        if ($modules) $site['modules'] = $modules;
        if ($sectors) $site['sectors'] = $sectors;
        $team = siteGetTeamMembers($db);
        $partners = siteGetPartnerLogos($db);
        if ($team) $site['team'] = $team;
        if ($partners) $site['partner_logos'] = $partners;
        $updates = siteGetUpdates($db, true, 12);
        if ($updates) $site['updates'] = $updates;
        else $site['updates'] = $site['updates'] ?? siteDefaultUpdatesSeed();
        $site['hero_slides'] = siteGetHeroSlides($db);
        if (empty($site['hero_slides'])) {
            $site['hero_slides'] = [siteBrandHeroSlide()];
        }
        $site['dashboard_widgets'] = siteGetContentBlock($db, 'dashboard_widgets', $site['dashboard_widgets'] ?? []);
        $site['scope_actions'] = siteGetContentBlock($db, 'scope_actions', $site['scope_actions']);
        $site['steps'] = siteGetContentBlock($db, 'steps', $site['steps']);
        $site['feature_groups'] = siteGetContentBlock($db, 'feature_groups', $site['feature_groups']);
        $site['compare'] = siteGetContentBlock($db, 'compare', $site['compare']);
        $site['resources'] = siteGetResources($db);
        $site['docs'] = siteGetDocs($db, true);
        $site['tutorials'] = siteGetTutorials($db, true);
        $site['youtube_channel'] = siteTutorialsUrl();
        $site['screenshots_apercu'] = siteGetScreenshots($db, 'apercu', true);
        $site['screenshots_modules'] = siteGetScreenshots($db, 'modules', true);
    } catch (Throwable $e) {
        error_log('IM-SYSTEM siteMergeDynamicContent: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    }
    return $site;
}

function siteGetPartnerLogos(PDO $db, bool $activeOnly = true): array
{
    siteEnsureContentTables($db);
    $sql = 'SELECT name, logo_url, link_url FROM t_site_partner_logos';
    if ($activeOnly) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $rows = $db->query($sql)->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $logo = siteNormalizeStoredMediaPath((string)($r['logo_url'] ?? ''));
        if ($logo === '') {
            continue;
        }
        $out[] = [
            'name' => (string)($r['name'] ?? ''),
            'logo_url' => siteResolveMediaUrl($logo),
            'url' => siteSafeHref((string)($r['link_url'] ?? '')) ?: '#',
        ];
    }
    return $out;
}

function siteGetScreenshots(PDO $db, string $gallery = 'apercu', bool $activeOnly = true): array
{
    siteEnsureContentTables($db);
    $sql = 'SELECT id, gallery, title, tag_or_desc, image_url, sort_order, is_active FROM t_site_screenshots WHERE gallery = ?';
    if ($activeOnly) {
        $sql .= ' AND is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $st = $db->prepare($sql);
    $st->execute([$gallery]);
    $rows = $st->fetchAll();
    foreach ($rows as &$r) {
        $r['image'] = siteResolveMediaUrl((string)($r['image_url'] ?? ''));
        $r['tag'] = (string)($r['tag_or_desc'] ?? '');
        $r['desc'] = (string)($r['tag_or_desc'] ?? '');
    }
    unset($r);
    return $rows;
}

function siteGetDocs(PDO $db, bool $activeOnly = true): array
{
    siteEnsureContentTables($db);
    siteMigrateDocsSlug($db);
    $sql = 'SELECT id, title, summary, body, category, slug, sort_order, is_active FROM t_site_docs';
    if ($activeOnly) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    return $db->query($sql)->fetchAll();
}

function siteMigrateDocsSlug(PDO $db): void
{
    try {
        if (!$db->query("SHOW TABLES LIKE 't_site_docs'")->fetch()) {
            return;
        }
        if (!$db->query("SHOW COLUMNS FROM t_site_docs LIKE 'slug'")->fetch()) {
            $db->exec('ALTER TABLE t_site_docs ADD COLUMN slug VARCHAR(120) NULL AFTER category');
            try {
                $db->exec('CREATE INDEX idx_docs_slug ON t_site_docs (slug)');
            } catch (Throwable $e) {
            }
        }
    } catch (Throwable $e) {
    }
}

/**
 * Installe / complète la documentation depuis docs_catalog.php.
 * @param bool $replaceAll si true, remplace tout le catalogue (action admin)
 * @return int nombre de guides traités (insert + update)
 */
function siteInstallFullDocs(PDO $db, bool $replaceAll = false): int
{
    siteEnsureContentTables($db);
    siteMigrateDocsSlug($db);
    $catalog = siteDocsCatalog();
    if ($catalog === []) {
        return 0;
    }

    if ($replaceAll) {
        $db->exec('DELETE FROM t_site_docs');
    }

    $bySlug = [];
    $byTitle = [];
    if (!$replaceAll) {
        foreach ($db->query('SELECT id, title, slug FROM t_site_docs')->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $slug = trim((string)($r['slug'] ?? ''));
            if ($slug !== '') {
                $bySlug[$slug] = (int)$r['id'];
            }
            $byTitle[mb_strtolower(trim((string)$r['title']))] = (int)$r['id'];
        }
    }

    $ins = $db->prepare(
        'INSERT INTO t_site_docs (title, summary, body, category, slug, sort_order, is_active) VALUES (?,?,?,?,?,?,1)'
    );
    $upd = $db->prepare(
        'UPDATE t_site_docs SET title=?, summary=?, body=?, category=?, slug=?, sort_order=?, is_active=1 WHERE id=?'
    );

    // Titres historiques à remplacer par le guide catalogue
    $legacyTitleMap = [
        'premiers pas avec im-system' => 'demarrage-premiers-pas',
        'module caisse multi-devises' => 'module-caisse',
        'comptabilité ohada' => 'module-comptabilite',
        'comptabilite ohada' => 'module-comptabilite',
    ];

    $n = 0;
    foreach ($catalog as $i => $doc) {
        $title = (string)$doc['title'];
        $summary = (string)$doc['summary'];
        $body = (string)$doc['body'];
        $category = (string)$doc['category'];
        $slug = trim((string)($doc['slug'] ?? ''));
        $order = ($i + 1) * 10;

        $id = 0;
        if ($slug !== '' && isset($bySlug[$slug])) {
            $id = $bySlug[$slug];
        } elseif (isset($byTitle[mb_strtolower($title)])) {
            $id = $byTitle[mb_strtolower($title)];
        } elseif ($slug !== '' && isset($legacyTitleMap[mb_strtolower($title)])) {
            // no-op, title already matched above
        } else {
            foreach ($legacyTitleMap as $legacyTitle => $legacySlug) {
                if ($slug === $legacySlug && isset($byTitle[$legacyTitle])) {
                    $id = $byTitle[$legacyTitle];
                    break;
                }
            }
        }

        if ($id > 0) {
            $upd->execute([$title, $summary, $body, $category, $slug !== '' ? $slug : null, $order, $id]);
        } else {
            $ins->execute([$title, $summary, $body, $category, $slug !== '' ? $slug : null, $order]);
            $id = (int)$db->lastInsertId();
            if ($slug !== '') {
                $bySlug[$slug] = $id;
            }
            $byTitle[mb_strtolower($title)] = $id;
        }
        $n++;
    }
    return $n;
}

/** Complète les guides manquants (insert seulement — ne touche pas aux textes déjà en base). */
function siteEnsureFullDocs(PDO $db): void
{
    siteMigrateDocsSlug($db);
    $catalog = siteDocsCatalog();
    if ($catalog === []) {
        return;
    }

    $existingSlugs = [];
    $existingTitles = [];
    foreach ($db->query('SELECT title, slug FROM t_site_docs')->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $slug = trim((string)($r['slug'] ?? ''));
        if ($slug !== '') {
            $existingSlugs[$slug] = true;
        }
        $existingTitles[mb_strtolower(trim((string)$r['title']))] = true;
    }

    $legacyTitleMap = [
        'premiers pas avec im-system' => 'demarrage-premiers-pas',
        'module caisse multi-devises' => 'module-caisse',
        'comptabilité ohada' => 'module-comptabilite',
        'comptabilite ohada' => 'module-comptabilite',
    ];

    $sortBase = (int)$db->query('SELECT COALESCE(MAX(sort_order), 0) FROM t_site_docs')->fetchColumn();
    $ins = $db->prepare(
        'INSERT INTO t_site_docs (title, summary, body, category, slug, sort_order, is_active) VALUES (?,?,?,?,?,?,1)'
    );
    $updSlug = $db->prepare('UPDATE t_site_docs SET slug = ? WHERE id = ? AND (slug IS NULL OR slug = \'\')');

    // Associer slug aux 3 guides historiques s'ils existent encore sans slug
    foreach ($db->query('SELECT id, title, slug FROM t_site_docs')->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if (trim((string)($r['slug'] ?? '')) !== '') {
            continue;
        }
        $t = mb_strtolower(trim((string)$r['title']));
        if (isset($legacyTitleMap[$t])) {
            $updSlug->execute([$legacyTitleMap[$t], (int)$r['id']]);
            $existingSlugs[$legacyTitleMap[$t]] = true;
        }
    }

    $added = 0;
    foreach ($catalog as $i => $doc) {
        $slug = trim((string)($doc['slug'] ?? ''));
        $title = (string)$doc['title'];
        if ($slug !== '' && isset($existingSlugs[$slug])) {
            continue;
        }
        if (isset($existingTitles[mb_strtolower($title)])) {
            continue;
        }
        $ins->execute([
            $title,
            (string)$doc['summary'],
            (string)$doc['body'],
            (string)$doc['category'],
            $slug !== '' ? $slug : null,
            $sortBase + (++$added) * 10,
        ]);
        if ($slug !== '') {
            $existingSlugs[$slug] = true;
        }
        $existingTitles[mb_strtolower($title)] = true;
    }

    // Base presque vide (< 5) : synchroniser aussi le contenu des guides historiques
    $count = (int)$db->query('SELECT COUNT(*) FROM t_site_docs')->fetchColumn();
    if ($count > 0 && $count < 8) {
        siteInstallFullDocs($db, false);
    }
}

function siteGetTutorials(PDO $db, bool $activeOnly = true): array
{
    siteEnsureContentTables($db);
    $sql = 'SELECT id, title, summary, youtube_url, duration_label, sort_order, is_active FROM t_site_tutorials';
    if ($activeOnly) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $rows = $db->query($sql)->fetchAll();
    foreach ($rows as &$r) {
        $id = siteYoutubeId((string)($r['youtube_url'] ?? ''));
        $r['youtube_id'] = $id;
        $r['thumb'] = $id !== '' ? siteYoutubeThumb($id) : '';
        $r['embed'] = $id !== '' ? siteYoutubeEmbedUrl($id, false) : '';
        $r['watch_url'] = $id !== '' ? ('https://www.youtube.com/watch?v=' . $id) : siteSafeHref((string)$r['youtube_url']);
    }
    unset($r);
    return $rows;
}

function siteGetResources(?PDO $db = null): array
{
    $defaults = siteDefaultResources();
    if ($db === null) {
        return $defaults;
    }
    $block = siteGetContentBlock($db, 'resources', $defaults);
    if (!is_array($block) || $block === []) {
        return $defaults;
    }
    $tutosEnv = siteTutorialsUrl();
    $out = [];
    foreach ($block as $row) {
        if (!is_array($row)) {
            continue;
        }
        $key = (string)($row['key'] ?? '');
        $url = siteSafeHref((string)($row['url'] ?? ''));
        if ($key === 'docs') {
            $url = '#documentation';
        }
        if ($key === 'videos') {
            $url = $tutosEnv !== '' ? $tutosEnv : '#tutos';
            $row['cta'] = $tutosEnv !== '' ? 'Voir la chaîne YouTube' : 'Voir les tutoriels';
        }
        if ($url === '') {
            $url = '#ressources';
        }
        $out[] = [
            'key' => $key,
            'title' => (string)($row['title'] ?? ''),
            'desc' => (string)($row['desc'] ?? ''),
            'cta' => (string)($row['cta'] ?? 'Ouvrir'),
            'url' => $url,
            'icon' => (string)($row['icon'] ?? '•'),
        ];
    }
    return $out ?: $defaults;
}

function siteGetApiPricing(PDO $db): array
{
    $fallback = [
        'basique_license' => '300 $ – 800 $',
        'basique_year' => '2 $/mois (20 $/an)',
        'pro_license' => '500 $ – 2 000 $',
        'pro_year' => '2 $/mois (20 $/an)',
        'from_year' => '2 $/mois',
    ];
    $block = siteGetContentBlock($db, 'api_pricing', $fallback);
    return is_array($block) ? array_merge($fallback, $block) : $fallback;
}
