<?php
/**
 * Remplace l'équipe vitrine par les 5 profils INVESTEE-GROUP.
 * Usage : php tools/seed_team_profiles.php
 */
require __DIR__ . '/../config/site_helper.php';

$db = siteGetDb();
siteEnsureContentTables($db);

$photo = 'assets/images/logo.jpg';
if (!is_file(dirname(__DIR__) . '/' . $photo)) {
    fwrite(STDERR, "Photo par défaut introuvable: {$photo}\n");
    exit(1);
}

// Noms temporaires (sauf Dieu-Merci) — à remplacer dans Admin → Équipe
$team = [
    [
        'Dieu-Merci Kamina',
        'Directeur Technique & Co-fondateur',
        'Butembo',
        'CEO d’INVESTEE-GROUP. Pilote la vision produit IM-SYSTEM, l’architecture technique et le déploiement terrain en RDC.',
        $photo,
        10,
    ],
    [
        'Esther (à compléter)',
        'Responsable Marketing & Commercial',
        'Butembo',
        'Développe la présence commerciale d’IM-SYSTEM : prospects, offres, partenariats et suivi des grands comptes.',
        $photo,
        20,
    ],
    [
        'Emmanuel (à compléter)',
        'Responsable Formation',
        'Butembo',
        'Conçoit et anime les formations clients : prise en main des modules, bonnes pratiques caisse et accompagnement des équipes.',
        $photo,
        30,
    ],
    [
        'David (à compléter)',
        'IT Support & Formateur',
        'Butembo',
        'Assure le support technique au quotidien, les mises à jour et la formation opérationnelle sur site ou à distance.',
        $photo,
        40,
    ],
    [
        'Grâce (à compléter)',
        'Secrétaire Comptable',
        'Butembo',
        'Gère l’administration, le suivi comptable et la coordination des dossiers clients au sein d’INVESTEE-GROUP.',
        $photo,
        50,
    ],
];

$db->exec('DELETE FROM t_site_team_members');
$st = $db->prepare(
    'INSERT INTO t_site_team_members (full_name, job_title, city, bio, photo_url, sort_order, is_active)
     VALUES (?,?,?,?,?,?,1)'
);
foreach ($team as $row) {
    $st->execute($row);
    echo "OK — {$row[0]} ({$row[1]})\n";
}

echo "\n5 profils enregistrés. Remplacez les noms/photos dans Admin → Équipe.\n";
