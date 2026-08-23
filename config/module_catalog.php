<?php
/**
 * Fiches détaillées des modules IM-SYSTEM (catalogue éditorial).
 * Utilisé pour le seed DB et comme repli si les champs CMS sont vides.
 */

function siteModuleDetailsCatalog(): array
{
    return [
        'Caisse' => [
            'code' => 'caisse',
            'summary' => 'Encaissements multi-devises USD / CDF, même hors connexion.',
            'description' => 'Le module Caisse centralise tous vos encaissements et décaissements au guichet ou en mobilité. Conçu pour le terrain en RDC : coupures réseau, double devise et clôtures quotidiennes fiables.',
            'how_it_works' => "L'opérateur ouvre sa session, enregistre les paiements (espèces, mobile money, virement), applique les taux USD/CDF et clôture la caisse en fin de journée. Les écritures partent automatiquement vers la comptabilité dès la synchro.",
            'utility' => 'Réduit les écarts de caisse, accélère les clôtures et donne une vision temps réel de la trésorerie par site ou guichet.',
            'scope' => [
                'Encaissements et décaissements multi-devises',
                'Clôtures journalières et rapports de caisse',
                'Sessions opérateurs et traçabilité',
                'Journalisation vers la comptabilité OHADA',
            ],
            'details' => [
                'Fonctionne offline-first avec reprise automatique',
                'Compatible commerces, écoles, hôtels et institutions',
                'Contrôle des accès par rôle (caissier, superviseur)',
            ],
        ],
        'Comptabilité' => [
            'code' => 'comptabilite',
            'summary' => 'Comptabilité SYSCOHADA : journal, grand livre, bilan et résultat.',
            'description' => 'Le module Comptabilité assure une tenue conforme au référentiel SYSCOHADA. Il relie la caisse, la facturation et les autres modules pour une comptabilité à jour sans ressaisie.',
            'how_it_works' => 'Les opérations métier génèrent des écritures dans le journal. Vous consultez le grand livre, produisez le bilan et le compte de résultat, et suivez vos comptes auxiliaires clients / fournisseurs.',
            'utility' => 'Fiabilise la clôture mensuelle, prépare les états financiers et facilite le travail avec votre expert-comptable.',
            'scope' => [
                'Plan comptable SYSCOHADA',
                'Journal, grand livre et balances',
                'Bilan et compte de résultat',
                'Écritures automatiques depuis la caisse',
            ],
            'details' => [
                'Exports et états pour audit et bailleurs',
                'Multi-sites avec consolidation selon le pack',
                'Traçabilité complète des écritures',
            ],
        ],
        'Facturation' => [
            'code' => 'facturation',
            'summary' => 'Factures, devis et suivis clients en quelques clics.',
            'description' => 'Émettez devis et factures professionnels, suivez les règlements partiels et reliez chaque document à la caisse et à la comptabilité.',
            'how_it_works' => 'Vous créez un devis ou une facture, ajoutez lignes et taxes, envoyez ou imprimez, puis enregistrez les acomptes et soldes. Les statuts (brouillon, émise, payée, annulée) restent visibles en un coup d’œil.',
            'utility' => 'Accélère le cycle de vente, limite les erreurs de facturation et améliore le suivi des créances.',
            'scope' => [
                'Devis et factures multi-devises',
                'Acomptes, soldes et avoirs',
                'Historique client et documents',
                'Lien caisse + comptabilité',
            ],
            'details' => [
                'Numérotation contrôlée et traçable',
                'Adapté commerce, services et institutions',
                'Impression et partage terrain',
            ],
        ],
        'Clientèle & crédits' => [
            'code' => 'clientele',
            'summary' => 'Portefeuille clients, crédits et échéances sous contrôle.',
            'description' => 'Suivez vos clients, leurs crédits, échéances et relances. Idéal pour les commerces et structures qui vendent à crédit au quotidien.',
            'how_it_works' => 'Chaque client a une fiche avec historique d’achats, plafonds de crédit et échéancier. Les encaissements réduisent le solde ; les retards sont signalés pour relance.',
            'utility' => 'Diminue les impayés, clarifie qui doit quoi et sécurise la trésorerie.',
            'scope' => [
                'Fiches clients et historique',
                'Crédits, plafonds et échéances',
                'Relances et soldes dus',
                'Reporting créances',
            ],
            'details' => [
                'Vision par client ou par période',
                'Intégration caisse et facturation',
                'Alertes sur dépassements',
            ],
        ],
        'Tontine' => [
            'code' => 'tontine',
            'summary' => 'Cycles de cotisations, tours et paiements structurés.',
            'description' => 'Gérez des tontines ou caisses collectives : membres, tours, cotisations et distributions avec une traçabilité claire.',
            'how_it_works' => 'Vous définissez le groupe, le calendrier des tours et les montants. Les cotisations sont enregistrées, les tours attribués et les paiements suivis jusqu’à clôture du cycle.',
            'utility' => 'Professionnalise la gestion collective et réduit les litiges entre membres.',
            'scope' => [
                'Groupes et membres',
                'Cotisations et tours',
                'Calendrier et distributions',
                'Historique et soldes',
            ],
            'details' => [
                'Traçabilité des versements',
                'Rapports de cycle',
                'Compatible associations et mutuelles',
            ],
        ],
        'Stocks' => [
            'code' => 'stocks',
            'summary' => 'Inventaires, mouvements et valorisation multi-dépôts.',
            'description' => 'Pilotez stocks, entrées, sorties, transferts et inventaires sur un ou plusieurs dépôts. La valorisation reste alignée avec vos ventes et achats.',
            'how_it_works' => 'Chaque mouvement (réception, vente, transfert, ajustement) met à jour les quantités. Les inventaires physiques corrigent les écarts ; les alertes signalent les seuils bas.',
            'utility' => 'Évite les ruptures et le surstock, et donne une image fiable du stock valorisé.',
            'scope' => [
                'Articles, dépôts et emplacements',
                'Entrées, sorties et transferts',
                'Inventaires et ajustements',
                'Alertes seuils et valorisation',
            ],
            'details' => [
                'Multi-sites / multi-dépôts',
                'Lien POS, facturation et caisse',
                'Rapports de rotation et écarts',
            ],
        ],
        'Expressions des besoins' => [
            'code' => 'besoins',
            'summary' => 'Demandes internes, validation et suivi des approvisionnements.',
            'description' => 'Formalisez les besoins des services (fournitures, stock, matériel), validez-les et suivez leur traitement jusqu’à livraison.',
            'how_it_works' => 'Un agent crée une expression de besoin, un responsable valide, puis l’achat ou le transfert est suivi. L’historique reste consultable pour audit.',
            'utility' => 'Évite les achats improvisés et structure la chaîne interne de demande.',
            'scope' => [
                'Demandes par service ou site',
                'Circuits de validation',
                'Suivi statut jusqu’à clôture',
                'Lien stocks / achats',
            ],
            'details' => [
                'Traçabilité des validations',
                'Priorités et urgences',
                'Utile écoles, entreprises et institutions',
            ],
        ],
        'Exportations' => [
            'code' => 'exportations',
            'summary' => 'Dossiers export, lots et suivi logistique.',
            'description' => 'Organisez vos opérations d’exportation : lots, documents, statuts et suivi jusqu’à sortie.',
            'how_it_works' => 'Vous créez un dossier export, rattachez stocks / lots, suivez les étapes (préparation, formalités, expédition) et archivez les pièces.',
            'utility' => 'Sécurise la traçabilité des exportations et réduit les pertes d’information.',
            'scope' => [
                'Dossiers et lots export',
                'Statuts logistiques',
                'Documents associés',
                'Lien stocks et facturation',
            ],
            'details' => [
                'Adapté agro, commerce et industrie',
                'Historique par campagne',
                'Support multi-sites',
            ],
        ],
        'Dépôt Relais' => [
            'code' => 'depot_relais',
            'summary' => 'Achats usine, emballages, consignes, précommandes et ristournes.',
            'description' => 'Module métier pour la distribution boissons / dépôt relais : produits et emballages, commandes fournisseurs (usine), réceptions avec contrôle d’écarts, bons gratuits, stock d’emballages, cautions, précommandes clients avec acomptes, ristournes clients et fournisseurs, et bordereaux bancaires.',
            'how_it_works' => 'Vous configurez emballages et produits boissons, passez commande à l’usine, réceptionnez avec contrôle de conformité, gérez les consignes / cautions, enregistrez précommandes et acomptes clients, puis calculez et payez les ristournes selon les paliers définis.',
            'utility' => 'Sécurise tout le flux dépôt relais — de l’usine au client — avec consignes, acomptes et ristournes traçables.',
            'scope' => [
                'Emballages et produits boissons (marques, contenances)',
                'Commandes fournisseurs / usine et lignes',
                'Réceptions, BL usine, écarts et conformité',
                'Bons gratuits et stock d’emballages',
                'Cautions et mouvements d’emballage',
                'Précommandes clients, acomptes et avoirs',
                'Ristournes clients / fournisseurs (paliers, campagnes)',
                'Bordereaux bancaires',
            ],
            'details' => [
                'Tables ERP : tdepot_* (emballage, commande, réception, ristourne…)',
                'Code licence : depot_relais',
                'Lien caisse pour acomptes et versements',
                'Conçu pour dépôts relais et distribution boissons en RDC',
            ],
        ],
        'Personnel & paie' => [
            'code' => 'personnel',
            'summary' => 'Effectifs, contrats, présences et paie simplifiée.',
            'description' => 'Gérez le personnel : fiches agents, contrats, présences et éléments de paie pour un suivi RH opérationnel.',
            'how_it_works' => 'Chaque collaborateur a une fiche. Vous enregistrez présences / absences, calculez les éléments de paie et conservez l’historique pour contrôle.',
            'utility' => 'Clarifie la masse salariale et réduit les erreurs de paie manuelle.',
            'scope' => [
                'Fiches personnel et contrats',
                'Présences et absences',
                'Éléments de paie',
                'Rapports RH',
            ],
            'details' => [
                'Multi-sites et services',
                'Historique consultable',
                'Complément idéal des modules métier',
            ],
        ],
        'Gestion école' => [
            'code' => 'scolaire',
            'summary' => 'Élèves, frais, notes, bulletins et caisse scolaire.',
            'description' => 'Module métier pour établissements scolaires : inscriptions, classes, frais / minerval, notes, bulletins et suivi de caisse de l’école.',
            'how_it_works' => 'Vous inscrivez les élèves, organisez classes et années, encaissez les frais, saisissez les notes et éditez les bulletins. La caisse et les rapports restent liés à l’établissement.',
            'utility' => 'Centralise la vie scolaire administrative et financière dans un seul outil offline-first.',
            'scope' => [
                'Inscriptions et dossiers élèves',
                'Frais scolaires et reçus',
                'Notes, bulletins et présences',
                'Rapports direction / parents',
            ],
            'details' => [
                'Multi-campus selon configuration',
                'Compatible primaire et secondaire',
                'Support formation INVESTEE-GROUP',
            ],
        ],
        'Hôtel' => [
            'code' => 'hotel',
            'summary' => 'Réservations, chambres, folio client et extras.',
            'description' => 'Pilotez l’hébergement : planning des chambres, réservations, folio client, extras et encaissements.',
            'how_it_works' => 'Le réceptionniste gère les réservations, check-in / check-out, ajoute les consommations au folio et encaisse. Les stocks et la facturation restent synchronisés.',
            'utility' => 'Améliore l’occupation, accélère l’accueil et limite les oublis de facturation.',
            'scope' => [
                'Planning chambres et réservations',
                'Folio et extras',
                'Check-in / check-out',
                'Caisse et rapports occupation',
            ],
            'details' => [
                'Lien POS restaurant / bar',
                'Multi-devises',
                'Vision journalière de l’occupation',
            ],
        ],
        'Appartements' => [
            'code' => 'apartments',
            'summary' => 'Biens, baux, loyers et relances locatives.',
            'description' => 'Gérez un parc immobilier : appartements, baux, échéances de loyers, paiements et relances.',
            'how_it_works' => 'Chaque bien a ses contrats et locataires. Les échéances génèrent le suivi des loyers ; les paiements mettent à jour les soldes et l’historique.',
            'utility' => 'Sécurise les encaissements locatifs et simplifie le suivi multi-biens.',
            'scope' => [
                'Parc de biens et baux',
                'Échéances et loyers',
                'Paiements et relances',
                'Rapports d’occupation',
            ],
            'details' => [
                'Alertes sur impayés',
                'Lien caisse / facturation',
                'Adapté agences et propriétaires',
            ],
        ],
        'Salle de fêtes' => [
            'code' => 'salle_fetes',
            'summary' => 'Calendrier, réservations, acomptes et prestations.',
            'description' => 'Organisez réservations de salles, calendrier d’événements, acomptes clients et prestations associées.',
            'how_it_works' => 'Vous bloquez une date sur le calendrier, enregistrez le contrat et les acomptes, suivez le solde et les charges / prestations du jour J.',
            'utility' => 'Évite les doubles réservations et clarifie la rentabilité par événement.',
            'scope' => [
                'Calendrier des salles',
                'Réservations et contrats',
                'Acomptes et soldes',
                'Prestations et charges liées',
            ],
            'details' => [
                'Vision par salle et par période',
                'Lien caisse et facturation',
                'Idéal salles et centres d’événements',
            ],
        ],
        'POS Restaurant' => [
            'code' => 'pos_restaurant',
            'summary' => 'Prise de commande cuisine / bar, tickets et stocks.',
            'description' => 'Point de vente restauration : commandes tables ou comptoir, envoi cuisine / bar, tickets et déstockage automatique.',
            'how_it_works' => 'Le serveur prend la commande, le ticket part en production, l’addition est encaissée et le stock articles / recettes est mis à jour.',
            'utility' => 'Accélère le service, réduit les erreurs de commande et contrôle les marges.',
            'scope' => [
                'Commandes tables / comptoir',
                'Tickets cuisine et bar',
                'Encaissement POS',
                'Déstockage et ventes',
            ],
            'details' => [
                'Compatible hôtel et restaurant standalone',
                'Rapports ventes par article',
                'Fonctionne hors ligne',
            ],
        ],
        'Véhicules' => [
            'code' => 'vehicules',
            'summary' => 'Flotte, missions, carburant et maintenance.',
            'description' => 'Suivez votre flotte : véhicules, missions, consommations carburant, maintenance et dépôts / transferts liés.',
            'how_it_works' => 'Chaque véhicule a son historique. Vous planifiez missions, enregistrez carburant et entretiens, et suivez coûts et disponibilités.',
            'utility' => 'Maîtrise les coûts de flotte et améliore la disponibilité des véhicules.',
            'scope' => [
                'Parc véhicules',
                'Missions et trajets',
                'Carburant et maintenance',
                'Coûts et disponibilités',
            ],
            'details' => [
                'Utile logistique, ONG et entreprises',
                'Historique par véhicule',
                'Lien dépenses / caisse',
            ],
        ],
        'Marketeur' => [
            'code' => 'marketeur',
            'summary' => 'Campagnes, suivis commerciaux et actions terrain.',
            'description' => 'Appuyez vos actions commerciales et marketing : campagnes, suivi de contacts et reporting d’activité terrain.',
            'how_it_works' => 'Vous définissez des actions / campagnes, rattachez les prospects ou clients, suivez les résultats et mesurez l’activité des équipes.',
            'utility' => 'Structure le suivi commercial au-delà du simple carnet d’adresses.',
            'scope' => [
                'Campagnes et actions',
                'Suivi contacts / prospects',
                'Activité équipes terrain',
                'Reporting commercial',
            ],
            'details' => [
                'Complément de la clientèle',
                'Vision par période',
                'Adapté réseaux de vente',
            ],
        ],
        'Super Agent' => [
            'code' => 'super_agent',
            'summary' => 'Pilotage agents, commissions et performance réseau.',
            'description' => 'Module pour réseaux d’agents : suivi des performances, commissions et activité par agent ou zone.',
            'how_it_works' => 'Chaque agent est suivi sur ses opérations. Les commissions et indicateurs se calculent selon les règles définies ; la direction lit la performance du réseau.',
            'utility' => 'Motive le réseau et rend les commissions transparentes et auditables.',
            'scope' => [
                'Fiches agents et zones',
                'Opérations et volumes',
                'Commissions',
                'Tableaux de performance',
            ],
            'details' => [
                'Adapté réseaux commerciaux et distribution',
                'Historique par agent',
                'Lien ventes / caisse',
            ],
        ],
        'Production industrielle' => [
            'code' => 'production',
            'summary' => 'Ordres de fabrication, matières premières et coûts atelier.',
            'description' => 'Pilotez la production : conversions matières premières → produits finis, lots, coûts et sorties vers stocks et facturation.',
            'how_it_works' => 'Vous définissez les recettes / nomenclatures, lancez des ordres de production, suivez consommations MP et sorties PF. Les stocks et marges se mettent à jour automatiquement.',
            'utility' => 'Maîtrise les coûts de production et la traçabilité lot par lot.',
            'scope' => [
                'Ordres et lots de production',
                'Matières premières et produits finis',
                'Coûts atelier et conversions',
                'Lien stocks et ventes',
            ],
            'details' => [
                'Adapté usines, transformation agro et ateliers',
                'Historique par campagne / lot',
                'Fonctionne offline-first',
            ],
        ],
        'Analyse & contrôle' => [
            'code' => 'analyse_controle',
            'summary' => 'Tableaux de bord, marges, logistique et pilotage avancé.',
            'description' => 'Module transversal de pilotage : KPIs ventes, marges, performance vendeurs, logistique import et tableaux de bord analytiques.',
            'how_it_works' => 'Les données caisse, stocks et facturation alimentent des vues consolidées. Vous filtrez par site, période et module pour décider rapidement.',
            'utility' => 'Donne une vision direction sans ressaisie Excel.',
            'scope' => [
                'Dashboard analytique multi-modules',
                'Marges et performance commerciale',
                'Suivi logistique et import',
                'Rapports par site et période',
            ],
            'details' => [
                'Complète le dashboard universel',
                'Exports pour direction et bailleurs',
                'Alertes et tendances',
            ],
        ],
        'Projets & financements' => [
            'code' => 'projets',
            'summary' => 'Projets ONG, budgets, activités et rapports bailleurs.',
            'description' => 'Module pour ONG, ASBL et institutions : suivi de projets, lignes budgétaires, dépenses et rapports d’activité.',
            'how_it_works' => 'Chaque projet regroupe budget, activités et dépenses. Les opérations caisse / besoins / compta se rattachent au projet pour un reporting conforme aux exigences bailleurs.',
            'utility' => 'Structure la gestion de projets financés et facilite les audits.',
            'scope' => [
                'Fiches projets et financements',
                'Suivi budgétaire prévu / réalisé',
                'Activités et indicateurs',
                'Rapports ONG / bailleurs',
            ],
            'details' => [
                'Adapté ONG, ASBL et programmes',
                'Lien expressions de besoins et compta OHADA',
                'Multi-sites et consolidation',
            ],
        ],
    ];
}

/** Enrichit un module avec le catalogue si des champs sont vides ou corrompus. */
function siteEnrichModuleItem(array $m): array
{
    $catalog = siteModuleDetailsCatalog();
    $name = (string)($m['name'] ?? '');
    $code = trim((string)($m['code'] ?? ''));

    $iconDefaults = [
        'caisse' => '💵', 'comptabilite' => '📒', 'facturation' => '🧾', 'clientele' => '🤝',
        'tontine' => '🔄', 'stocks' => '📦', 'besoins' => '📝', 'exportations' => '🚢',
        'depot_relais' => '🥤', 'personnel' => '👷', 'scolaire' => '🏫', 'hotel' => '🏨',
        'apartments' => '🏢', 'salle_fetes' => '🎉', 'pos_restaurant' => '🍽️', 'vehicules' => '🚗',
        'marketeur' => '📢', 'super_agent' => '⭐', 'production' => '🏭', 'analyse_controle' => '📊', 'projets' => '🌍',
    ];
    $nameDefaults = [
        'caisse' => 'Caisse', 'comptabilite' => 'Comptabilité', 'facturation' => 'Facturation',
        'clientele' => 'Clientèle & crédits', 'tontine' => 'Tontine', 'stocks' => 'Stocks',
        'besoins' => 'Expressions des besoins', 'exportations' => 'Exportations',
        'depot_relais' => 'Dépôt Relais', 'personnel' => 'Personnel & paie', 'scolaire' => 'Gestion école',
        'hotel' => 'Hôtel', 'apartments' => 'Appartements', 'salle_fetes' => 'Salle de fêtes',
        'pos_restaurant' => 'POS Restaurant', 'vehicules' => 'Véhicules', 'marketeur' => 'Marketeur',
        'super_agent' => 'Super Agent', 'production' => 'Production industrielle',
        'analyse_controle' => 'Analyse & contrôle', 'projets' => 'Projets & financements',
    ];
    $catDefaults = [
        'caisse' => 'Finance', 'comptabilite' => 'Finance', 'facturation' => 'Finance', 'clientele' => 'Finance',
        'tontine' => 'Finance', 'stocks' => 'Opérations', 'besoins' => 'Opérations', 'exportations' => 'Opérations',
        'depot_relais' => 'Opérations', 'personnel' => 'RH', 'scolaire' => 'Métier', 'hotel' => 'Métier',
        'apartments' => 'Métier', 'salle_fetes' => 'Métier', 'pos_restaurant' => 'Métier', 'vehicules' => 'Métier',
        'marketeur' => 'Métier', 'super_agent' => 'Métier', 'production' => 'Opérations', 'analyse_controle' => 'Pilotage', 'projets' => 'Métier',
    ];

    $seed = null;
    if ($code !== '') {
        foreach ($catalog as $row) {
            if (($row['code'] ?? '') === $code) {
                $seed = $row;
                break;
            }
        }
    }
    if ($seed === null) {
        $seed = $catalog[$name] ?? null;
    }

    $m['code'] = $code !== '' ? $code : (string)($seed['code'] ?? '');
    $code = $m['code'];

    $looksBad = static function (string $s): bool {
        return $s === '' || (function_exists('siteLooksLikeMojibake') && siteLooksLikeMojibake($s)) || preg_match('/^\?+$/u', trim($s));
    };

    if ($code !== '' && isset($nameDefaults[$code]) && $looksBad($name)) {
        $m['name'] = $nameDefaults[$code];
        $name = $m['name'];
    }
    $cat = (string)($m['cat'] ?? '');
    if ($code !== '' && isset($catDefaults[$code]) && $looksBad($cat)) {
        $m['cat'] = $catDefaults[$code];
    }

    $icon = trim((string)($m['icon'] ?? ''));
    if ($code !== '' && isset($iconDefaults[$code]) && $looksBad($icon)) {
        $m['icon'] = $iconDefaults[$code];
    }

    $m['summary'] = trim((string)($m['summary'] ?? ''));
    $m['description'] = trim((string)($m['description'] ?? ''));
    $m['how_it_works'] = trim((string)($m['how_it_works'] ?? ''));
    $m['utility'] = trim((string)($m['utility'] ?? ''));

    if (!isset($m['scope']) || !is_array($m['scope'])) {
        $scopeText = trim((string)($m['scope_text'] ?? ''));
        $m['scope'] = $scopeText !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $scopeText) ?: [])))
            : [];
    }
    if (!isset($m['details']) || !is_array($m['details'])) {
        $detailsText = trim((string)($m['details_text'] ?? ''));
        $m['details'] = $detailsText !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $detailsText) ?: [])))
            : [];
    }

    unset($m['scope_text'], $m['details_text']);

    if ($seed) {
        if ($looksBad($m['summary'])) {
            $m['summary'] = $seed['summary'];
        }
        if ($looksBad($m['description'])) {
            $m['description'] = $seed['description'];
        }
        if ($looksBad($m['how_it_works'])) {
            $m['how_it_works'] = $seed['how_it_works'];
        }
        if ($looksBad($m['utility'])) {
            $m['utility'] = $seed['utility'];
        }
        if ($m['scope'] === [] || (isset($m['scope'][0]) && $looksBad((string)$m['scope'][0]))) {
            $m['scope'] = $seed['scope'];
        }
        if ($m['details'] === [] || (isset($m['details'][0]) && $looksBad((string)$m['details'][0]))) {
            $m['details'] = $seed['details'];
        }
    }

    return $m;
}
