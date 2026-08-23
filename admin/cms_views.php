<?php
function adminRenderContentTabs(string $tab): void { ?>
  <div class="admin-cms-tabs">
    <a href="?tab=updates" class="<?= $tab === 'updates' ? 'active' : '' ?>">Nouveautés</a>
    <a href="?tab=modules" class="<?= $tab === 'modules' ? 'active' : '' ?>">Modules</a>
    <a href="?tab=sectors" class="<?= $tab === 'sectors' ? 'active' : '' ?>">Packs métiers</a>
    <a href="?tab=pricing" class="<?= $tab === 'pricing' ? 'active' : '' ?>">Tarifs</a>
    <a href="?tab=captures" class="<?= $tab === 'captures' ? 'active' : '' ?>">Captures</a>
    <a href="?tab=interface" class="<?= $tab === 'interface' ? 'active' : '' ?>">Interface</a>
    <a href="?tab=stats" class="<?= $tab === 'stats' ? 'active' : '' ?>">Chiffres</a>
    <a href="?tab=faq" class="<?= $tab === 'faq' ? 'active' : '' ?>">FAQ</a>
    <a href="?tab=resources" class="<?= $tab === 'resources' ? 'active' : '' ?>">Docs &amp; tutos</a>
    <a href="?tab=testimonials" class="<?= $tab === 'testimonials' ? 'active' : '' ?>">Temoignages</a>
    <a href="?tab=team" class="<?= $tab === 'team' ? 'active' : '' ?>">Equipe</a>
    <a href="?tab=partners_logos" class="<?= $tab === 'partners_logos' ? 'active' : '' ?>">Partenaires</a>
    <a href="?tab=images" class="<?= $tab === 'images' ? 'active' : '' ?>">Images</a>
    <a href="?tab=blocks" class="<?= $tab === 'blocks' ? 'active' : '' ?>">Blocs JSON</a>
  </div>
<?php }

function adminRenderContentTab(string $tab, array $cms, array $get): void
{
    $edit = isset($get['edit_id']) ? (int)$get['edit_id'] : 0;
    if ($tab === 'stats') {
        echo '<div class="card"><h2>Chiffres cles (hero + section clients)</h2>';
        foreach (['hero' => 'Hero (accueil)', 'trust' => 'Section clients'] as $zone => $label) {
            $rows = $zone === 'hero' ? $cms['stats_hero'] : $cms['stats_trust'];
            echo '<h3>'.siteEscape($label).'</h3><table><thead><tr><th>Valeur</th><th>Label</th><th>Ordre</th><th>Actif</th><th></th></tr></thead><tbody>';
            foreach ($rows as $r) {
                echo '<tr><td>'.siteEscape($r['stat_value']).'</td><td>'.siteEscape($r['stat_label']).'</td><td>'.(int)$r['sort_order'].'</td><td>'.($r['is_active']?'Oui':'Non').'</td>';
                echo '<td><a class="btn btn-sm" href="?tab=stats&edit_id='.(int)$r['id'].'&zone='.$zone.'">Mod.</a> ';
                echo '<form method="post" style="display:inline" onsubmit="return confirm(\'Supprimer?\')">'.siteCsrfField().'<input type="hidden" name="action" value="delete_stat"/><input type="hidden" name="id" value="'.(int)$r['id'].'"/><button class="btn btn-sm btn-danger">X</button></form></td></tr>';
            }
            echo '</tbody></table><br/>';
        }
        $zone = ($get['zone'] ?? 'hero') === 'trust' ? 'trust' : 'hero';
        $cur = null;
        foreach (($zone==='hero'?$cms['stats_hero']:$cms['stats_trust']) as $r) { if ((int)$r['id']===$edit) $cur=$r; }
        echo '<h3>'.($cur?'Modifier':'Ajouter').' stat</h3><form method="post">'.siteCsrfField().'';
        echo '<input type="hidden" name="action" value="save_stat"/><input type="hidden" name="id" value="'.(int)($cur['id']??0).'"/>';
        echo '<label>Zone</label><select name="stat_zone"><option value="hero"'.($zone==='hero'?' selected':'').'>Hero</option><option value="trust"'.($zone==='trust'?' selected':'').'>Clients</option></select>';
        echo '<label>Valeur</label><input name="stat_value" value="'.siteEscape($cur['stat_value']??'').'"/>';
        echo '<label>Label</label><input name="stat_label" value="'.siteEscape($cur['stat_label']??'').'"/>';
        echo '<label>Ordre</label><input type="number" name="sort_order" value="'.(int)($cur['sort_order']??0).'"/>';
        echo '<label><input type="checkbox" name="is_active" '.(!$cur||$cur['is_active']?'checked':'').'/> Actif</label><br/><button class="btn">Enregistrer</button></form></div>';
        return;
    }
    if ($tab === 'faq') {
        echo '<div class="card"><h2>FAQ</h2><table><thead><tr><th>Question</th><th>Actif</th><th></th></tr></thead><tbody>';
        foreach ($cms['faq'] as $r) {
            echo '<tr><td>'.siteEscape(mb_strimwidth($r['question'],0,80,'...')).'</td><td>'.($r['is_active']?'Oui':'Non').'</td>';
            echo '<td><a class="btn btn-sm" href="?tab=faq&edit_id='.(int)$r['id'].'">Mod.</a> <form method="post" style="display:inline">'.siteCsrfField().'<input type="hidden" name="action" value="delete_faq"/><input type="hidden" name="id" value="'.(int)$r['id'].'"/><button class="btn btn-sm btn-danger">X</button></form></td></tr>';
        }
        echo '</tbody></table>';
        $cur=null; foreach($cms['faq'] as $r){if((int)$r['id']===$edit)$cur=$r;}
        echo '<h3>Formulaire</h3><form method="post">'.siteCsrfField().'<input type="hidden" name="action" value="save_faq"/><input type="hidden" name="id" value="'.(int)($cur['id']??0).'"/>';
        echo '<label>Question</label><textarea name="question" rows="2">'.siteEscape($cur['question']??'').'</textarea>';
        echo '<label>Reponse</label><textarea name="answer" rows="4">'.siteEscape($cur['answer']??'').'</textarea>';
        echo '<label>Ordre</label><input type="number" name="sort_order" value="'.(int)($cur['sort_order']??0).'"/>';
        echo '<label><input type="checkbox" name="is_active" '.(!$cur||$cur['is_active']?'checked':'').'/> Actif</label><br/><button class="btn">Enregistrer</button></form></div>';
        return;
    }
    if ($tab === 'updates') {
        $cats = [
            'nouveaute' => 'Nouveauté',
            'mise_a_jour' => 'Mise à jour',
            'correction' => 'Correction',
            'annonce' => 'Information',
            'info' => 'Information',
            'offre' => 'Offre',
        ];
        echo '<div class="card"><h2>Articles — Nouveautés & slider</h2>';
        echo '<p>Chaque publication est un <strong>article</strong> (titre, texte, image). Cochez <strong>Afficher dans le slider</strong> pour le faire défiler en page d\'accueil. L\'image du slider est liée à l\'article.</p>';
        echo '<form method="post" class="admin-inline-actions" onsubmit="return confirm(\'Remplacer TOUS les articles actuels par les 4 exemples (textes + images) ?\')">'.siteCsrfField();
        echo '<input type="hidden" name="action" value="install_sample_articles"/>';
        echo '<button type="submit" class="btn btn-sm">Installer / rafraîchir les 4 articles exemples</button></form>';
        echo '<table><thead><tr><th>Image</th><th>Date</th><th>Type</th><th>Titre</th><th>Slider</th><th>Version</th><th></th></tr></thead><tbody>';
        foreach ($cms['updates'] ?? [] as $r) {
            $cat = $cats[$r['category'] ?? ''] ?? ($r['category'] ?? '');
            $inSlider = !empty($r['show_in_slider']) || !empty($r['is_featured']);
            $thumb = '';
            if (!empty($r['image_url'])) {
                $src = siteEscape(siteResolveMediaUrl((string)$r['image_url']));
                $thumb = '<img class="adm-thumb" src="'.$src.'" alt=""/>';
            } else {
                $thumb = '<span class="adm-initials">—</span>';
            }
            echo '<tr><td>'.$thumb.'</td><td>'.siteEscape($r['published_at']??'').'</td><td>'.siteEscape($cat).'</td><td>'.siteEscape($r['title']).(!empty($r['is_featured'])?' <strong>*</strong>':'').'</td>';
            echo '<td>'.($inSlider?'Oui':'—').'</td><td>'.siteEscape($r['version_label']??'').'</td>';
            echo '<td><a class="btn btn-sm" href="?tab=updates&edit_id='.(int)$r['id'].'">Mod.</a> <form method="post" style="display:inline" onsubmit="return confirm(\'Supprimer ?\')">'.siteCsrfField().'<input type="hidden" name="action" value="delete_update"/><input type="hidden" name="id" value="'.(int)$r['id'].'"/><button class="btn btn-sm btn-danger">X</button></form></td></tr>';
        }
        echo '</tbody></table>';
        $cur = null;
        foreach (($cms['updates'] ?? []) as $r) {
            if ((int)$r['id'] === $edit) $cur = $r;
        }
        echo '<h3>'.($cur ? 'Modifier' : 'Publier').' un article</h3>';
        echo '<form method="post" enctype="multipart/form-data" class="admin-form">'.siteCsrfField();
        echo '<input type="hidden" name="action" value="save_update"/><input type="hidden" name="id" value="'.(int)($cur['id']??0).'"/>';
        echo '<label>Titre *</label><input name="title" value="'.siteEscape($cur['title']??'').'" required/>';
        echo '<label>Résumé (texte court du slider)</label><input name="summary" value="'.siteEscape($cur['summary']??'').'" maxlength="400"/>';
        echo '<label>Contenu de l\'article *</label><textarea name="body" rows="8" required>'.siteEscape($cur['body']??'').'</textarea>';
        echo '<label>Type</label><select name="category">';
        $selCat = $cur['category'] ?? 'nouveaute';
        foreach ($cats as $k => $lbl) {
            echo '<option value="'.siteEscape($k).'"'.($selCat===$k?' selected':'').'>'.siteEscape($lbl).'</option>';
        }
        echo '</select>';
        echo '<label>Version (ex. v2.4)</label><input name="version_label" value="'.siteEscape($cur['version_label']??'').'"/>';
        echo '<label>Date de publication</label><input type="date" name="published_at" value="'.siteEscape($cur['published_at']??date('Y-m-d')).'"/>';
        echo '<label>Image de l\'article (affichée dans le slider) *</label><div class="admin-field">';
        if (!empty($cur['image_url'])) {
            echo '<img class="admin-preview-img" src="'.siteEscape(siteResolveMediaUrl($cur['image_url'])).'" alt="Aperçu"/>';
        }
        ob_start();
        siteRenderLocalMediaPicker('image_local', $cur['image_url'] ?? '', true);
        echo ob_get_clean();
        echo '</div><label>Ou téléverser une nouvelle image</label><input type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif"/>';
        echo '<label>Bouton CTA (slider)</label><input name="cta_label" value="'.siteEscape($cur['cta_label']??'').'" maxlength="80" placeholder="Ex. Lire l\'article"/>';
        echo '<p class="admin-field-hint">Avec le libellé « Lire l\'article » / « Lire plus », le bouton ouvre la page dédiée `article.php?id=…` (le champ URL ci-dessous est ignoré).</p>';
        echo '<label>URL CTA (optionnel)</label><input name="cta_url" value="'.siteEscape($cur['cta_url']??'').'" maxlength="255" placeholder="Laisser vide = page article"/>';
        echo '<label>Ordre</label><input type="number" name="sort_order" value="'.(int)($cur['sort_order']??0).'"/>';
        echo '<label><input type="checkbox" name="show_in_slider" '.(!$cur||!empty($cur['show_in_slider'])?'checked':'').'/> Afficher dans le slider d\'accueil</label> ';
        echo '<label><input type="checkbox" name="is_featured" '.(!empty($cur['is_featured'])?'checked':'').'/> À la une</label> ';
        echo '<label><input type="checkbox" name="is_active" '.(!$cur||!isset($cur['is_active'])||!empty($cur['is_active'])?'checked':'').'/> Visible</label><br/>';
        echo '<button class="btn">Enregistrer l\'article</button></form></div>';
        return;
    }
    if ($tab === 'testimonials') {
        echo '<div class="card"><h2>Témoignages</h2><table><thead><tr><th>Photo</th><th>Auteur</th><th>Org</th><th></th></tr></thead><tbody>';
        foreach ($cms['testimonials'] as $r) {
            $ph = !empty($r['photo_url']) ? '<img class="adm-thumb" src="'.siteEscape(siteResolveMediaUrl($r['photo_url'])).'" alt=""/>' : '<span class="adm-initials">'.siteEscape($r['initials']??'').'</span>';
            echo '<tr><td>'.$ph.'</td><td>'.siteEscape($r['author']).'</td><td>'.siteEscape($r['org']).'</td><td><a class="btn btn-sm" href="?tab=testimonials&edit_id='.(int)$r['id'].'">Mod.</a> <form method="post" style="display:inline">'.siteCsrfField().'<input type="hidden" name="action" value="delete_testimonial"/><input type="hidden" name="id" value="'.(int)$r['id'].'"/><button class="btn btn-sm btn-danger">X</button></form></td></tr>';
        }
        echo '</tbody></table>';
        $cur=null; foreach($cms['testimonials'] as $r){if((int)$r['id']===$edit)$cur=$r;}
        echo '<form method="post" enctype="multipart/form-data" class="admin-form">'.siteCsrfField().'<input type="hidden" name="action" value="save_testimonial"/><input type="hidden" name="id" value="'.(int)($cur['id']??0).'"/>';
        echo '<label>Citation</label><textarea name="quote" rows="3">'.siteEscape($cur['quote']??'').'</textarea>';
        echo '<label>Auteur</label><input name="author" value="'.siteEscape($cur['author']??'').'"/>';
        echo '<label>Organisation</label><input name="org" value="'.siteEscape($cur['org']??'').'"/>';
        echo '<label>Initiales (vide = auto)</label><input name="initials" value="'.siteEscape($cur['initials']??'').'"/>';
        echo '<label>Photo de l\'auteur *</label><p class="admin-field-hint">Obligatoire. Sur le site, un clic ouvre la photo en galerie.</p><div class="admin-field">';
        ob_start();
        siteRenderLocalMediaPicker('photo_local', $cur['photo_url'] ?? '', true);
        echo ob_get_clean();
        echo '</div><label>Téléverser une photo</label><input type="file" name="photo_file" accept="image/jpeg,image/png,image/webp,image/gif"/>';
        if (!empty($cur['photo_url'])) {
            echo '<img class="admin-preview-img" src="'.siteEscape(siteResolveMediaUrl($cur['photo_url'])).'" alt="Aperçu"/>';
        }
        echo '<label>Depuis</label><input name="since_year" value="'.siteEscape($cur['since_year']??'').'"/>';
        echo '<label>Ordre</label><input type="number" name="sort_order" value="'.(int)($cur['sort_order']??0).'"/>';
        echo '<label><input type="checkbox" name="is_active" '.(!$cur||$cur['is_active']?'checked':'').'/> Actif</label><br/><button class="btn">Enregistrer</button></form></div>';
        return;
    }
    if ($tab === 'pricing') {
        echo '<div class="card"><h2>Tarifs — formules</h2><p>Cartes affichées dans la section <code>#tarifs</code>.</p>';
        echo '<table><thead><tr><th>Nom</th><th>Licence</th><th></th></tr></thead><tbody>';
        foreach ($cms['pricing'] as $r) {
            echo '<tr><td>'.siteEscape($r['name']).'</td><td>'.siteEscape($r['license_text']).'</td><td><a class="btn btn-sm" href="?tab=pricing&edit_id='.(int)$r['id'].'">Mod.</a> <form method="post" style="display:inline">'.siteCsrfField().'<input type="hidden" name="action" value="delete_pricing"/><input type="hidden" name="id" value="'.(int)$r['id'].'"/><button class="btn btn-sm btn-danger">X</button></form></td></tr>';
        }
        echo '</tbody></table>';
        $cur=null; foreach($cms['pricing'] as $r){if((int)$r['id']===$edit)$cur=$r;}
        $feat = isset($cur['features_json']) ? implode("\n", json_decode($cur['features_json'],true)?:[]) : '';
        echo '<form method="post">'.siteCsrfField().'<input type="hidden" name="action" value="save_pricing"/><input type="hidden" name="id" value="'.(int)($cur['id']??0).'"/>';
        echo '<label>Nom</label><input name="name" value="'.siteEscape($cur['name']??'').'"/>';
        echo '<label>Badge</label><input name="badge" value="'.siteEscape($cur['badge']??'').'"/>';
        echo '<label>Licence</label><input name="license_text" value="'.siteEscape($cur['license_text']??'').'"/>';
        echo '<label>Mensuel</label><input name="monthly_text" value="'.siteEscape($cur['monthly_text']??'').'"/>';
        echo '<label>Description</label><input name="description" value="'.siteEscape($cur['description']??'').'"/>';
        echo '<label>Avantages (1/ligne)</label><textarea name="features" rows="4">'.siteEscape($feat).'</textarea>';
        echo '<label>CTA</label><input name="cta" value="'.siteEscape($cur['cta']??'').'"/>';
        echo '<label>Ordre</label><input type="number" name="sort_order" value="'.(int)($cur['sort_order']??0).'"/>';
        echo '<label><input type="checkbox" name="is_featured" '.(!empty($cur['is_featured'])?'checked':'').'/> Populaire</label> ';
        echo '<label><input type="checkbox" name="is_active" '.(!$cur||$cur['is_active']?'checked':'').'/> Actif</label><br/><button class="btn">Enregistrer formule</button></form>';
        echo '<hr/><h3>Packs détaillés (tableau)</h3><p>Lignes du tableau comparatif sous les cartes tarifaires (section <code>#tarifs</code>). Éditez ici : nom, modules inclus, type, licence USD, suivi.</p><table><thead><tr><th>Pack</th><th>Modules</th><th>Type</th><th>Licence</th><th></th></tr></thead><tbody>';
        foreach ($cms['packs'] as $r) {
            $modShort = trim((string)($r['modules_text'] ?? ''));
            if (mb_strlen($modShort) > 72) $modShort = mb_substr($modShort, 0, 69) . '…';
            echo '<tr><td>'.siteEscape($r['pack_name']).'</td><td style="font-size:0.85em;color:#555">'.siteEscape($modShort).'</td><td>'.siteEscape($r['pack_type']).'</td><td>'.siteEscape($r['license_text']??'').'</td><td><a class="btn btn-sm" href="?tab=pricing&edit_pack='.(int)$r['id'].'">Mod.</a> <form method="post" style="display:inline">'.siteCsrfField().'<input type="hidden" name="action" value="delete_pack"/><input type="hidden" name="id" value="'.(int)$r['id'].'"/><button class="btn btn-sm btn-danger">X</button></form></td></tr>';
        }
        echo '</tbody></table>';
        $ep = isset($get['edit_pack']) ? (int)$get['edit_pack'] : 0; $pc=null; foreach($cms['packs'] as $r){if((int)$r['id']===$ep)$pc=$r;}
        echo '<form method="post">'.siteCsrfField().'<input type="hidden" name="action" value="save_pack"/><input type="hidden" name="id" value="'.(int)($pc['id']??0).'"/>';
        echo '<label>Pack</label><input name="pack_name" value="'.siteEscape($pc['pack_name']??'').'" placeholder="ex. Commerce Basique"/>';
        echo '<label>Modules inclus</label><textarea name="modules_text" rows="2" placeholder="Stock + Caisse + Facturation…">'.siteEscape($pc['modules_text']??'').'</textarea>';
        echo '<label>Type</label><input name="pack_type" value="'.siteEscape($pc['pack_type']??'').'" placeholder="Basique ou Pro"/>';
        echo '<label>Licence (USD)</label><input name="license_text" value="'.siteEscape($pc['license_text']??'').'"/>';
        echo '<label>Suivi / mois</label><input name="monthly_text" value="'.siteEscape($pc['monthly_text']??'2 $').'"/>';
        echo '<label>Ordre</label><input type="number" name="sort_order" value="'.(int)($pc['sort_order']??0).'"/>';
        echo '<label><input type="checkbox" name="is_active" '.(!$pc||$pc['is_active']?'checked':'').'/> Actif</label><br/><button class="btn">Enregistrer pack</button></form></div>';
        return;
    }
    if ($tab === 'modules') {
        echo '<div class="card"><h2>Modules</h2><p>Grille <code>#modules</code> — fiches alignées sur <code>t_licence_modules_catalog.code</code> (caisse, scolaire, hotel…). SQL prêt : <code>database/migrations/009_site_modules_fiches.sql</code>.</p><table><thead><tr><th>Icone</th><th>Code</th><th>Nom</th><th>Categorie</th><th></th></tr></thead><tbody>';
        foreach ($cms['modules'] as $r) {
            echo '<tr><td>'.siteIcon($r['icon']).'</td><td><code>'.siteEscape($r['code']??'').'</code></td><td>'.siteEscape($r['name']).'</td><td>'.siteEscape($r['category']).'</td><td><a class="btn btn-sm" href="?tab=modules&edit_id='.(int)$r['id'].'">Mod.</a> <form method="post" style="display:inline">'.siteCsrfField().'<input type="hidden" name="action" value="delete_module_item"/><input type="hidden" name="id" value="'.(int)$r['id'].'"/><button class="btn btn-sm btn-danger">X</button></form></td></tr>';
        }
        echo '</tbody></table>';
        $cur=null; foreach($cms['modules'] as $r){if((int)$r['id']===$edit)$cur=$r;}
        echo '<form method="post" class="admin-form">'.siteCsrfField().'<input type="hidden" name="action" value="save_module_item"/><input type="hidden" name="id" value="'.(int)($cur['id']??0).'"/>';
        echo '<label>Emoji icone</label><input name="icon" value="'.siteEscape($cur['icon']??'').'"/>';
        echo '<label>Nom</label><input name="name" value="'.siteEscape($cur['name']??'').'" required/>';
        echo '<label>Code licence (ex. caisse, scolaire)</label><input name="code" value="'.siteEscape($cur['code']??'').'" maxlength="50" placeholder="Aligné t_licence_modules_catalog.code"/>';
        echo '<label>Categorie</label><input name="category" value="'.siteEscape($cur['category']??'').'" required placeholder="Finance, Opérations, RH, Métier…"/>';
        echo '<label>Résumé (1 ligne)</label><input name="summary" value="'.siteEscape($cur['summary']??'').'" maxlength="255"/>';
        echo '<label>Description</label><textarea name="description" rows="3">'.siteEscape($cur['description']??'').'</textarea>';
        echo '<label>Fonctionnement</label><textarea name="how_it_works" rows="3">'.siteEscape($cur['how_it_works']??'').'</textarea>';
        echo '<label>Utilité</label><textarea name="utility" rows="2">'.siteEscape($cur['utility']??'').'</textarea>';
        echo '<label>Champ d’action (1 ligne = 1 point)</label><textarea name="scope_text" rows="4">'.siteEscape($cur['scope_text']??'').'</textarea>';
        echo '<label>Détails (1 ligne = 1 point)</label><textarea name="details_text" rows="3">'.siteEscape($cur['details_text']??'').'</textarea>';
        echo '<label>Ordre</label><input type="number" name="sort_order" value="'.(int)($cur['sort_order']??0).'"/>';
        echo '<label><input type="checkbox" name="is_highlight" '.(!empty($cur['is_highlight'])?'checked':'').'/> Surligner</label> ';
        echo '<label><input type="checkbox" name="is_active" '.(!$cur||!empty($cur['is_active'])?'checked':'').'/> Actif</label><br/><button class="btn">Enregistrer</button></form></div>';
        return;
    }
    if ($tab === 'sectors') {
        echo '<div class="card"><h2>Packs métiers</h2><p>Cartes de la section <code>#secteurs</code>.</p><table><thead><tr><th>Titre</th><th>Prix</th><th></th></tr></thead><tbody>';
        foreach ($cms['sectors'] as $r) {
            echo '<tr><td>'.siteIcon($r['icon']).' '.siteEscape($r['title']).'</td><td>'.siteEscape($r['price']).'</td><td><a class="btn btn-sm" href="?tab=sectors&edit_id='.(int)$r['id'].'">Mod.</a> <form method="post" style="display:inline">'.siteCsrfField().'<input type="hidden" name="action" value="delete_sector"/><input type="hidden" name="id" value="'.(int)$r['id'].'"/><button class="btn btn-sm btn-danger">X</button></form></td></tr>';
        }
        echo '</tbody></table>';
        $cur=null; foreach($cms['sectors'] as $r){if((int)$r['id']===$edit)$cur=$r;}
        $items = isset($cur['items_json']) ? implode("\n", json_decode($cur['items_json'],true)?:[]) : '';
        echo '<form method="post">'.siteCsrfField().'<input type="hidden" name="action" value="save_sector"/><input type="hidden" name="id" value="'.(int)($cur['id']??0).'"/>';
        echo '<label>Titre</label><input name="title" value="'.siteEscape($cur['title']??'').'"/>';
        echo '<label>Classe CSS</label><input name="css_class" value="'.siteEscape($cur['css_class']??'').'"/>';
        echo '<label>Icone</label><input name="icon" value="'.siteEscape($cur['icon']??'').'"/>';
        echo '<label>Elements (1/ligne)</label><textarea name="items" rows="4">'.siteEscape($items).'</textarea>';
        echo '<label>Prix licence</label><input name="price" value="'.siteEscape($cur['price']??'').'"/>';
        echo '<label>Mensuel</label><input name="monthly" value="'.siteEscape($cur['monthly']??'').'"/>';
        echo '<label>Ordre</label><input type="number" name="sort_order" value="'.(int)($cur['sort_order']??0).'"/>';
        echo '<label><input type="checkbox" name="is_active" '.(!$cur||$cur['is_active']?'checked':'').'/> Actif</label><br/><button class="btn">Enregistrer</button></form></div>';
        return;
    }
    if ($tab === 'captures') {
        $shots = $cms['screenshots'] ?? [];
        $editShot = isset($get['edit_shot']) ? (int)$get['edit_shot'] : 0;
        $cur = null;
        foreach ($shots as $r) {
            if ((int)$r['id'] === $editShot) {
                $cur = $r;
            }
        }
        $labels = ['apercu' => 'Aperçu interface (#apercu)', 'modules' => 'Modules en images (#galerie-modules)'];
        foreach (['apercu', 'modules'] as $gal) {
            echo '<div class="card"'.($gal==='modules'?' style="margin-top:20px"':'').'><h2>'.siteEscape($labels[$gal]).'</h2>';
            echo '<table><thead><tr><th>Image</th><th>Titre</th><th>Tag / description</th><th></th></tr></thead><tbody>';
            $any = false;
            foreach ($shots as $r) {
                if (($r['gallery'] ?? '') !== $gal) {
                    continue;
                }
                $any = true;
                $img = siteResolveMediaUrl((string)($r['image_url'] ?? ''));
                echo '<tr><td><img class="adm-thumb" src="'.siteEscape($img).'" alt=""/></td><td>'.siteEscape($r['title']).'</td><td>'.siteEscape($r['tag_or_desc']??'').'</td>';
                echo '<td><a class="btn btn-sm" href="?tab=captures&edit_shot='.(int)$r['id'].'">Mod.</a> ';
                echo '<form method="post" style="display:inline" onsubmit="return confirm(\'Supprimer ?\')">'.siteCsrfField().'<input type="hidden" name="action" value="delete_screenshot"/><input type="hidden" name="id" value="'.(int)$r['id'].'"/><button class="btn btn-sm btn-danger">X</button></form></td></tr>';
            }
            if (!$any) {
                echo '<tr><td colspan="4">Aucune capture.</td></tr>';
            }
            echo '</tbody></table></div>';
        }
        echo '<div class="card" style="margin-top:20px"><h3>'.($cur ? 'Modifier' : 'Ajouter').' une capture</h3>';
        echo '<form method="post" enctype="multipart/form-data" class="admin-form">'.siteCsrfField().'<input type="hidden" name="action" value="save_screenshot"/><input type="hidden" name="id" value="'.(int)($cur['id']??0).'"/>';
        $selGal = $cur['gallery'] ?? 'apercu';
        echo '<label>Galerie</label><select name="gallery"><option value="apercu"'.($selGal==='apercu'?' selected':'').'>Aperçu interface</option><option value="modules"'.($selGal==='modules'?' selected':'').'>Modules en images</option></select>';
        echo '<label>Titre *</label><input name="title" value="'.siteEscape($cur['title']??'').'" required/>';
        echo '<label>Tag (apercu) ou description (modules)</label><input name="tag_or_desc" value="'.siteEscape($cur['tag_or_desc']??'').'"/>';
        echo '<label>Image *</label><div class="admin-field">';
        ob_start();
        siteRenderLocalMediaPicker('image_local', $cur['image_url'] ?? '', true);
        echo ob_get_clean();
        echo '</div><label>Téléverser</label><input type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif"/>';
        if (!empty($cur['image_url'])) {
            echo '<img class="admin-preview-img" src="'.siteEscape(siteResolveMediaUrl($cur['image_url'])).'" alt=""/>';
        }
        echo '<label>Ordre</label><input type="number" name="sort_order" value="'.(int)($cur['sort_order']??0).'"/>';
        echo '<label><input type="checkbox" name="is_active" '.(!$cur||!empty($cur['is_active'])?'checked':'').'/> Visible</label><br/>';
        echo '<button class="btn">Enregistrer la capture</button>';
        if ($cur) {
            echo ' <a class="btn btn-ghost" href="?tab=captures">Annuler</a>';
        }
        echo '</form></div>';
        return;
    }
    if ($tab === 'interface') {
        $widgets = $cms['dashboard_widgets'] ?? [];
        if (!is_array($widgets) || !$widgets) {
            $widgets = [
                ['title' => 'Caisse du jour', 'value' => '2 450 $', 'sub' => 'Encaissements USD/CDF', 'type' => 'bars', 'bars' => [82, 45]],
                ['title' => 'Ventes mensuelles', 'value' => '18 200 $', 'sub' => 'Tendance +12%', 'type' => 'line'],
            ];
        }
        echo '<div class="card"><h2>Interface — widgets tableau de bord</h2>';
        echo '<p>Cartes de la section <code>#tableau-de-bord</code> (pilotage temps réel).</p>';
        echo '<form method="post" class="admin-form">'.siteCsrfField().'<input type="hidden" name="action" value="save_widgets"/>';
        foreach ($widgets as $i => $w) {
            $bars = isset($w['bars']) && is_array($w['bars']) ? implode(', ', $w['bars']) : '';
            $segs = isset($w['segments']) && is_array($w['segments']) ? implode(', ', $w['segments']) : '';
            $type = $w['type'] ?? 'bars';
            echo '<fieldset style="border:1px solid #e2e8f0;padding:12px;margin:12px 0;border-radius:8px"><legend>Widget #'.($i+1).'</legend>';
            echo '<label>Titre</label><input name="w_title[]" value="'.siteEscape($w['title']??'').'"/>';
            echo '<label>Valeur</label><input name="w_value[]" value="'.siteEscape($w['value']??'').'"/>';
            echo '<label>Sous-titre</label><input name="w_sub[]" value="'.siteEscape($w['sub']??'').'"/>';
            echo '<label>Type</label><select name="w_type[]">';
            foreach (['bars'=>'Barres','line'=>'Ligne','donut'=>'Donut','stack'=>'Stack','badge'=>'Badge'] as $tk=>$tl) {
                echo '<option value="'.$tk.'"'.($type===$tk?' selected':'').'>'.$tl.'</option>';
            }
            echo '</select>';
            echo '<label>Barres % (ex. 82, 45) — si type barres</label><input name="w_bars[]" value="'.siteEscape($bars).'"/>';
            echo '<label>Segments (ex. 35, 25, 40) — si type stack</label><input name="w_segments[]" value="'.siteEscape($segs).'"/>';
            echo '</fieldset>';
        }
        echo '<fieldset style="border:1px dashed #cbd5e1;padding:12px;margin:12px 0"><legend>Nouveau widget</legend>';
        echo '<label>Titre</label><input name="w_title[]"/><label>Valeur</label><input name="w_value[]"/><label>Sous-titre</label><input name="w_sub[]"/>';
        echo '<label>Type</label><select name="w_type[]"><option value="bars">Barres</option><option value="line">Ligne</option><option value="donut">Donut</option><option value="stack">Stack</option><option value="badge">Badge</option></select>';
        echo '<label>Barres</label><input name="w_bars[]"/><label>Segments</label><input name="w_segments[]"/></fieldset>';
        echo '<p class="admin-field-hint">Laissez le titre vide pour ignorer une ligne.</p>';
        echo '<button class="btn">Enregistrer les widgets</button></form></div>';
        return;
    }
    if ($tab === 'resources') {
        $docs = $cms['docs'] ?? [];
        $tutos = $cms['tutorials'] ?? [];
        $editDoc = isset($get['edit_doc']) ? (int)$get['edit_doc'] : 0;
        $editTuto = isset($get['edit_tuto']) ? (int)$get['edit_tuto'] : 0;
        $curDoc = null;
        foreach ($docs as $r) {
            if ((int)$r['id'] === $editDoc) {
                $curDoc = $r;
            }
        }
        $curTuto = null;
        foreach ($tutos as $r) {
            if ((int)$r['id'] === $editTuto) {
                $curTuto = $r;
            }
        }
        $channel = siteTutorialsUrl();

        echo '<div class="card"><h2>Documentation (sur le site)</h2>';
        echo '<p>Articles affichés dans la section <code>#documentation</code> — lecture directement sur le site.</p>';
        $catalogCount = function_exists('siteDocsCatalog') ? count(siteDocsCatalog()) : 0;
        echo '<div class="admin-inline-actions" style="display:flex;flex-wrap:wrap;gap:10px;margin:12px 0 18px">';
        echo '<form method="post" onsubmit="return confirm(\'Synchroniser la documentation complète ? Les guides manquants seront ajoutés ; les guides catalogue existants seront mis à jour.\')">'.siteCsrfField();
        echo '<input type="hidden" name="action" value="install_full_docs"/><button class="btn btn-primary">Installer / sync doc complète ('.$catalogCount.' guides)</button></form>';
        echo '<form method="post" onsubmit="return confirm(\'ATTENTION : cela efface TOUS les guides actuels et réinstalle le catalogue officiel. Continuer ?\')">'.siteCsrfField();
        echo '<input type="hidden" name="action" value="install_full_docs"/><input type="hidden" name="replace_all" value="1"/><button class="btn btn-danger">Réinstaller (écraser tout)</button></form>';
        echo '</div>';
        echo '<table><thead><tr><th>Catégorie</th><th>Titre</th><th>Actif</th><th></th></tr></thead><tbody>';
        foreach ($docs as $r) {
            echo '<tr><td>'.siteEscape($r['category']??'').'</td><td>'.siteEscape($r['title']).'</td><td>'.(!empty($r['is_active'])?'Oui':'Non').'</td>';
            echo '<td><a class="btn btn-sm" href="?tab=resources&edit_doc='.(int)$r['id'].'">Mod.</a> ';
            echo '<form method="post" style="display:inline" onsubmit="return confirm(\'Supprimer ce guide ?\')">'.siteCsrfField().'<input type="hidden" name="action" value="delete_doc"/><input type="hidden" name="id" value="'.(int)$r['id'].'"/><button class="btn btn-sm btn-danger">X</button></form></td></tr>';
        }
        if (!$docs) {
            echo '<tr><td colspan="4">Aucun guide pour le moment.</td></tr>';
        }
        echo '</tbody></table>';
        echo '<h3>'.($curDoc ? 'Modifier' : 'Ajouter').' un guide</h3>';
        echo '<form method="post" class="admin-form">'.siteCsrfField().'<input type="hidden" name="action" value="save_doc"/><input type="hidden" name="id" value="'.(int)($curDoc['id']??0).'"/>';
        echo '<label>Titre *</label><input name="title" value="'.siteEscape($curDoc['title']??'').'" required/>';
        echo '<label>Résumé</label><input name="summary" value="'.siteEscape($curDoc['summary']??'').'" maxlength="400"/>';
        echo '<label>Catégorie</label><input name="category" value="'.siteEscape($curDoc['category']??'Guide').'" placeholder="Caisse, OHADA, École…"/>';
        echo '<label>Contenu *</label><textarea name="body" rows="8" required>'.siteEscape($curDoc['body']??'').'</textarea>';
        echo '<label>Ordre</label><input type="number" name="sort_order" value="'.(int)($curDoc['sort_order']??0).'"/>';
        echo '<label><input type="checkbox" name="is_active" '.(!$curDoc||!empty($curDoc['is_active'])?'checked':'').'/> Visible</label><br/>';
        echo '<button class="btn">Enregistrer le guide</button>';
        if ($curDoc) {
            echo ' <a class="btn btn-ghost" href="?tab=resources">Annuler</a>';
        }
        echo '</form></div>';

        echo '<div class="card" style="margin-top:20px"><h2>Tutoriels YouTube (aperçu + lecture sur le site)</h2>';
        echo '<p>Collez l’URL YouTube. Le site affiche la vignette et lit la vidéo dans une fenêtre intégrée.</p>';
        if ($channel !== '') {
            echo '<p class="admin-field-hint">Chaîne / playlist configurée dans <code>.env</code> (TUTORIALS_URL) : <a href="'.siteEscape($channel).'" target="_blank" rel="noopener">'.siteEscape($channel).'</a></p>';
        } else {
            echo '<p class="admin-field-hint">Optionnel : définissez <code>TUTORIALS_URL</code> dans <code>.env</code> pour le bouton « Chaîne YouTube ».</p>';
        }
        echo '<table><thead><tr><th>Aperçu</th><th>Titre</th><th>Durée</th><th></th></tr></thead><tbody>';
        foreach ($tutos as $r) {
            $thumb = $r['thumb'] ?? '';
            echo '<tr><td>';
            if ($thumb !== '') {
                echo '<img class="adm-thumb" src="'.siteEscape($thumb).'" alt=""/>';
            } else {
                echo '—';
            }
            echo '</td><td>'.siteEscape($r['title']).'<br><span style="color:#64748b;font-size:.8rem">'.siteEscape($r['youtube_url']??'').'</span></td>';
            echo '<td>'.siteEscape($r['duration_label']??'').'</td>';
            echo '<td><a class="btn btn-sm" href="?tab=resources&edit_tuto='.(int)$r['id'].'">Mod.</a> ';
            echo '<form method="post" style="display:inline" onsubmit="return confirm(\'Supprimer ce tuto ?\')">'.siteCsrfField().'<input type="hidden" name="action" value="delete_tutorial"/><input type="hidden" name="id" value="'.(int)$r['id'].'"/><button class="btn btn-sm btn-danger">X</button></form></td></tr>';
        }
        if (!$tutos) {
            echo '<tr><td colspan="4">Aucune vidéo. Ajoutez votre premier tuto YouTube ci-dessous.</td></tr>';
        }
        echo '</tbody></table>';
        echo '<h3>'.($curTuto ? 'Modifier' : 'Ajouter').' un tutoriel</h3>';
        echo '<form method="post" class="admin-form">'.siteCsrfField().'<input type="hidden" name="action" value="save_tutorial"/><input type="hidden" name="id" value="'.(int)($curTuto['id']??0).'"/>';
        echo '<label>Titre *</label><input name="title" value="'.siteEscape($curTuto['title']??'').'" required/>';
        echo '<label>Résumé</label><input name="summary" value="'.siteEscape($curTuto['summary']??'').'" maxlength="400"/>';
        echo '<label>URL YouTube *</label><input name="youtube_url" value="'.siteEscape($curTuto['youtube_url']??'').'" placeholder="https://www.youtube.com/watch?v=…" required/>';
        echo '<label>Durée (ex. 4:30)</label><input name="duration_label" value="'.siteEscape($curTuto['duration_label']??'').'"/>';
        echo '<label>Ordre</label><input type="number" name="sort_order" value="'.(int)($curTuto['sort_order']??0).'"/>';
        echo '<label><input type="checkbox" name="is_active" '.(!$curTuto||!empty($curTuto['is_active'])?'checked':'').'/> Visible</label><br/>';
        echo '<button class="btn">Enregistrer le tutoriel</button>';
        if ($curTuto) {
            echo ' <a class="btn btn-ghost" href="?tab=resources">Annuler</a>';
        }
        echo '</form></div>';
        return;
    }
    if ($tab === 'blocks') {
        echo '<div class="card"><h2>Blocs avancés</h2><p>Éditeurs structurés pour les blocs principaux ; JSON brut pour le reste.</p>';
        $keys = ['scope_actions'=>'Champ d\'actions','steps'=>'Étapes','feature_groups'=>'Fonctionnalités','compare'=>'Comparatif','resources'=>'Docs & tutos','api_pricing'=>'Tarifs API app'];
        foreach ($cms['blocks'] as $b) {
            $keys[$b['block_key']] = $keys[$b['block_key']] ?? $b['block_key'];
        }
        $sel = $get['block'] ?? 'scope_actions';
        $payload = '';
        $decoded = [];
        foreach ($cms['blocks'] as $b) {
            if ($b['block_key'] === $sel) {
                $payload = $b['payload_json'];
                $decoded = json_decode($payload, true) ?: [];
            }
        }
        echo '<form method="get"><input type="hidden" name="tab" value="blocks"/><label>Bloc</label><select name="block" onchange="this.form.submit()">';
        foreach ($keys as $k=>$lbl) echo '<option value="'.siteEscape($k).'"'.($sel===$k?' selected':'').'>'.siteEscape($lbl).'</option>';
        echo '</select></form>';

        if ($sel === 'scope_actions') {
            if (empty($decoded)) $decoded = [['icon'=>'','title'=>'','summary'=>'','actions'=>[]]];
            echo '<form method="post">'.siteCsrfField().'<input type="hidden" name="action" value="save_block"/><input type="hidden" name="block_key" value="scope_actions"/>';
            foreach ($decoded as $i => $row) {
                $actions = isset($row['actions']) && is_array($row['actions']) ? implode("\n", $row['actions']) : '';
                echo '<fieldset style="border:1px solid #e2e8f0;padding:12px;margin:12px 0;border-radius:8px"><legend>Action #'.($i+1).'</legend>';
                echo '<label>Icône (emoji)</label><input name="sa_icon[]" value="'.siteEscape($row['icon']??'').'"/>';
                echo '<label>Titre</label><input name="sa_title[]" value="'.siteEscape($row['title']??'').'"/>';
                echo '<label>Résumé</label><input name="sa_summary[]" value="'.siteEscape($row['summary']??'').'"/>';
                echo '<label>Actions (1/ligne)</label><textarea name="sa_actions[]" rows="4">'.siteEscape($actions).'</textarea></fieldset>';
            }
            echo '<p class="admin-field-hint">Laissez un titre vide pour ignorer une ligne. Ajoutez une ligne vide en bas pour en créer une.</p>';
            echo '<fieldset style="border:1px dashed #cbd5e1;padding:12px;margin:12px 0"><legend>Nouvelle ligne</legend>';
            echo '<label>Icône</label><input name="sa_icon[]" value=""/><label>Titre</label><input name="sa_title[]" value=""/><label>Résumé</label><input name="sa_summary[]" value=""/><label>Actions</label><textarea name="sa_actions[]" rows="3"></textarea></fieldset>';
            echo '<button class="btn">Enregistrer</button></form></div>';
            return;
        }
        if ($sel === 'feature_groups') {
            if (empty($decoded)) $decoded = [['id'=>'','icon'=>'','title'=>'','items'=>[]]];
            echo '<form method="post">'.siteCsrfField().'<input type="hidden" name="action" value="save_block"/><input type="hidden" name="block_key" value="feature_groups"/>';
            foreach ($decoded as $i => $row) {
                $itemsLines = [];
                foreach (($row['items'] ?? []) as $it) {
                    $itemsLines[] = ($it['title'] ?? '') . ' | ' . ($it['desc'] ?? '');
                }
                echo '<fieldset style="border:1px solid #e2e8f0;padding:12px;margin:12px 0;border-radius:8px"><legend>Groupe #'.($i+1).'</legend>';
                echo '<label>ID</label><input name="fg_id[]" value="'.siteEscape($row['id']??'').'"/>';
                echo '<label>Icône</label><input name="fg_icon[]" value="'.siteEscape($row['icon']??'').'"/>';
                echo '<label>Titre</label><input name="fg_title[]" value="'.siteEscape($row['title']??'').'"/>';
                echo '<label>Items (Titre | Description, 1/ligne)</label><textarea name="fg_items[]" rows="5">'.siteEscape(implode("\n", $itemsLines)).'</textarea></fieldset>';
            }
            echo '<fieldset style="border:1px dashed #cbd5e1;padding:12px;margin:12px 0"><legend>Nouveau groupe</legend>';
            echo '<label>ID</label><input name="fg_id[]"/><label>Icône</label><input name="fg_icon[]"/><label>Titre</label><input name="fg_title[]"/><label>Items</label><textarea name="fg_items[]" rows="3"></textarea></fieldset>';
            echo '<button class="btn">Enregistrer</button></form></div>';
            return;
        }
        if ($sel === 'steps') {
            if (empty($decoded)) $decoded = [['num'=>'01','title'=>'','desc'=>'']];
            echo '<form method="post">'.siteCsrfField().'<input type="hidden" name="action" value="save_block"/><input type="hidden" name="block_key" value="steps"/>';
            foreach ($decoded as $i => $row) {
                echo '<fieldset style="border:1px solid #e2e8f0;padding:12px;margin:12px 0;border-radius:8px"><legend>Étape #'.($i+1).'</legend>';
                echo '<label>Numéro</label><input name="st_num[]" value="'.siteEscape($row['num']??'').'"/>';
                echo '<label>Titre</label><input name="st_title[]" value="'.siteEscape($row['title']??'').'"/>';
                echo '<label>Description</label><textarea name="st_desc[]" rows="3">'.siteEscape($row['desc']??'').'</textarea></fieldset>';
            }
            echo '<fieldset style="border:1px dashed #cbd5e1;padding:12px;margin:12px 0"><legend>Nouvelle étape</legend>';
            echo '<label>Numéro</label><input name="st_num[]"/><label>Titre</label><input name="st_title[]"/><label>Description</label><textarea name="st_desc[]" rows="2"></textarea></fieldset>';
            echo '<button class="btn">Enregistrer</button></form></div>';
            return;
        }
        if ($sel === 'resources') {
            if (empty($decoded)) {
                $decoded = siteDefaultResources();
            }
            echo '<p class="admin-field-hint">Liens publics vers la documentation et les tutoriels vidéo. Les variables <code>DOCS_URL</code> / <code>TUTORIALS_URL</code> du fichier <code>.env</code> ont priorité si définies.</p>';
            echo '<form method="post">'.siteCsrfField().'<input type="hidden" name="action" value="save_block"/><input type="hidden" name="block_key" value="resources"/>';
            foreach ($decoded as $i => $row) {
                echo '<fieldset style="border:1px solid #e2e8f0;padding:12px;margin:12px 0;border-radius:8px"><legend>Ressource #'.($i+1).'</legend>';
                echo '<label>Clé (docs / videos)</label><input name="res_key[]" value="'.siteEscape($row['key']??'').'"/>';
                echo '<label>Icône</label><input name="res_icon[]" value="'.siteEscape($row['icon']??'').'"/>';
                echo '<label>Titre</label><input name="res_title[]" value="'.siteEscape($row['title']??'').'"/>';
                echo '<label>Description</label><textarea name="res_desc[]" rows="2">'.siteEscape($row['desc']??'').'</textarea>';
                echo '<label>Texte du bouton</label><input name="res_cta[]" value="'.siteEscape($row['cta']??'').'"/>';
                echo '<label>URL (https://… ou #contact)</label><input name="res_url[]" value="'.siteEscape($row['url']??'').'" placeholder="https://youtube.com/... ou lien docs"/></fieldset>';
            }
            echo '<fieldset style="border:1px dashed #cbd5e1;padding:12px;margin:12px 0"><legend>Nouvelle ressource</legend>';
            echo '<label>Clé</label><input name="res_key[]"/><label>Icône</label><input name="res_icon[]"/><label>Titre</label><input name="res_title[]"/><label>Description</label><textarea name="res_desc[]" rows="2"></textarea><label>Bouton</label><input name="res_cta[]"/><label>URL</label><input name="res_url[]"/></fieldset>';
            echo '<button class="btn">Enregistrer</button></form></div>';
            return;
        }

        echo '<form method="post">'.siteCsrfField().'<input type="hidden" name="action" value="save_block"/>';
        echo '<input type="hidden" name="block_key" value="'.siteEscape($sel).'"/>';
        echo '<label>JSON</label><textarea name="payload_json" rows="18" style="font-family:monospace;font-size:12px">'.siteEscape($payload).'</textarea>';
        echo '<button class="btn">Enregistrer JSON</button></form></div>';
        return;
    }

    if ($tab === 'team') {
        echo '<div class="card"><h2>Équipe INVESTEE-GROUP</h2><table><thead><tr><th>Photo</th><th>Nom</th><th>Poste</th><th>Ville</th><th></th></tr></thead><tbody>';
        foreach ($cms['team'] as $r) {
            $ph = !empty($r['photo_url']) ? '<img class="adm-thumb" src="'.siteEscape(siteResolveMediaUrl($r['photo_url'])).'" alt=""/>' : '<span class="adm-initials">?</span>';
            echo '<tr><td>'.$ph.'</td><td>'.siteEscape($r['full_name']).'</td><td>'.siteEscape($r['job_title']).'</td><td>'.siteEscape($r['city']).'</td>';
            echo '<td><a class="btn btn-sm" href="?tab=team&edit_id='.(int)$r['id'].'">Mod.</a> <form method="post" style="display:inline">'.siteCsrfField().'<input type="hidden" name="action" value="delete_team_member"/><input type="hidden" name="id" value="'.(int)$r['id'].'"/><button class="btn btn-sm btn-danger">X</button></form></td></tr>';
        }
        echo '</tbody></table>';
        $cur=null; foreach($cms['team'] as $r){if((int)$r['id']===$edit)$cur=$r;}
        echo '<form method="post" enctype="multipart/form-data" class="admin-form">'.siteCsrfField().'<input type="hidden" name="action" value="save_team_member"/><input type="hidden" name="id" value="'.(int)($cur['id']??0).'"/>';
        echo '<label>Nom</label><input name="full_name" value="'.siteEscape($cur['full_name']??'').'"/>';
        echo '<label>Poste</label><input name="job_title" value="'.siteEscape($cur['job_title']??'').'"/>';
        echo '<label>Ville</label><input name="city" value="'.siteEscape($cur['city']??'Butembo').'"/>';
        echo '<label>Bio</label><textarea name="bio" rows="3">'.siteEscape($cur['bio']??'').'</textarea>';
        echo '<label>Photo *</label><p class="admin-field-hint">Portrait obligatoire. Un clic sur le site ouvre la galerie.</p><div class="admin-field">';
        ob_start();
        siteRenderLocalMediaPicker('photo_local', $cur['photo_url'] ?? '', true);
        echo ob_get_clean();
        echo '</div><label>Téléverser une photo</label><input type="file" name="photo_file" accept="image/jpeg,image/png,image/webp,image/gif"/>';
        if (!empty($cur['photo_url'])) {
            echo '<img class="admin-preview-img" src="'.siteEscape(siteResolveMediaUrl($cur['photo_url'])).'" alt="Aperçu"/>';
        }
        echo '<label>Ordre</label><input type="number" name="sort_order" value="'.(int)($cur['sort_order']??0).'"/>';
        echo '<label><input type="checkbox" name="is_active" '.(!$cur||$cur['is_active']?'checked':'').'/> Visible</label><br/><button class="btn">Enregistrer</button></form></div>';
        return;
    }
    if ($tab === 'partners_logos') {
        echo '<div class="card"><h2>Carrousel logos partenaires</h2><p>Defilement automatique sur la page d accueil.</p><table><thead><tr><th>Logo</th><th>Nom</th><th></th></tr></thead><tbody>';
        foreach ($cms['partner_logos'] as $r) {
            echo '<tr><td><img src="'.siteEscape(siteResolveMediaUrl($r['logo_url'])).'" style="height:36px"/></td><td>'.siteEscape($r['name']).'</td>';
            echo '<td><a class="btn btn-sm" href="?tab=partners_logos&edit_id='.(int)$r['id'].'">Mod.</a> <form method="post" style="display:inline">'.siteCsrfField().'<input type="hidden" name="action" value="delete_partner_logo"/><input type="hidden" name="id" value="'.(int)$r['id'].'"/><button class="btn btn-sm btn-danger">X</button></form></td></tr>';
        }
        echo '</tbody></table>';
        $cur=null; foreach($cms['partner_logos'] as $r){if((int)$r['id']===$edit)$cur=$r;}
        echo '<form method="post" enctype="multipart/form-data">'.siteCsrfField().'<input type="hidden" name="action" value="save_partner_logo"/><input type="hidden" name="id" value="'.(int)($cur['id']??0).'"/>';
        echo '<label>Nom partenaire</label><input name="name" value="'.siteEscape($cur['name']??'').'"/>';
        echo '<label>Logo local</label><div class="admin-field">';
        ob_start();
        siteRenderLocalMediaPicker('logo_local', $cur['logo_url'] ?? '', false);
        echo ob_get_clean();
        echo '</div><label>Televerser un logo</label><input type="file" name="logo_file" accept="image/*"/>';
        echo '<label>Lien (optionnel)</label><input name="link_url" value="'.siteEscape($cur['link_url']??'').'"/>';
        echo '<label>Ordre</label><input type="number" name="sort_order" value="'.(int)($cur['sort_order']??0).'"/>';
        echo '<label><input type="checkbox" name="is_active" '.(!$cur||$cur['is_active']?'checked':'').'/> Visible</label><br/><button class="btn">Enregistrer</button></form></div>';
        return;
    }

    if ($tab === 'images') {
        echo '<div class="card"><h2>Images du site</h2><p>Hero, Open Graph, banniere marketing et captures d ecran.</p>';
        foreach ($cms['images'] as $slot => $img) {
            echo '<h3>'.siteEscape($img['label']).' ('.siteEscape($slot).')</h3>';
            echo '<img src="'.siteEscape(siteResolveMediaUrl($img['image_url'])).'" style="max-width:240px;display:block;margin-bottom:8px"/>';
            echo '<form method="post" enctype="multipart/form-data" class="admin-form">'.siteCsrfField().'<input type="hidden" name="action" value="save_image_slot"/>';
            echo '<input type="hidden" name="slot_key" value="'.siteEscape($slot).'"/>';
            echo '<label>Label</label><input name="label" value="'.siteEscape($img['label']).'"/>';
            echo '<label>Image locale</label><div class="admin-field">';
            ob_start();
            siteRenderLocalMediaPicker('image_local', $img['image_url'] ?? '', true);
            echo ob_get_clean();
            echo '</div><label>Televerser</label><input type="file" name="image_file" accept="image/*"/>';
            echo '<label>Alt</label><input name="alt_text" value="'.siteEscape($img['alt_text']??'').'"/>';
            echo '<button class="btn">Mettre a jour</button></form><hr/>';
        }
        echo '</div>';
    }
}
