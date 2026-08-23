<?php
/**
 * Documentation complète IM-SYSTEM (catalogue éditorial).
 * Seed / sync vers t_site_docs — lecture sur le site (#documentation).
 *
 * @return list<array{title:string,summary:string,body:string,category:string,slug:string}>
 */
function siteDocsCatalog(): array
{
    return [
        [
            'slug' => 'demarrage-premiers-pas',
            'title' => 'Premiers pas avec IM-SYSTEM',
            'summary' => 'Licence, connexion, modules et démarrage en production.',
            'category' => 'Démarrage',
            'body' => <<<'TXT'
Bienvenue sur IM-SYSTEM, l’ERP offline-first d’INVESTEE-GROUP pour la RDC.

1. Ouvrez l’application sur app.imsystem.cd (ou l’installateur Windows / Android / iOS).
2. Saisissez votre clé de licence fournie par INVESTEE-GROUP.
3. Associez l’appareil (PC, tablette ou téléphone) — la limite dépend de votre pack.
4. Choisissez les modules activés sur votre licence (caisse, stocks, école…).
5. Paramétrez la devise (USD / CDF), le (ou les) site(s) et les utilisateurs.
6. Formez l’équipe caisse / direction avec le support INVESTEE-GROUP.

URLS officielles
• Site vitrine : https://imsystem.cd
• Application : https://app.imsystem.cd
• API ERP : https://api.imsystem.cd

Besoin d’aide ? Contactez nos bureaux (Butembo, Beni, Goma, Kinshasa, Lubumbashi, Bunia, Isiro) ou le +243 975 955 375.
TXT
        ],
        [
            'slug' => 'plateformes-installation',
            'title' => 'Plateformes et installation',
            'summary' => 'PC, Mac, Linux, Android, iPhone et web — une même licence.',
            'category' => 'Démarrage',
            'body' => <<<'TXT'
IM-SYSTEM est multi-plateforme.

POSTES SUPPORTÉS
• Windows (PC bureau / POS)
• macOS
• Linux
• Android (téléphone et tablette)
• iPhone / iPad
• Web : app.imsystem.cd

INSTALLATION TYPE
1. Recevez le lien ou le fichier d’installation depuis INVESTEE-GROUP.
2. Installez l’application (ou ouvrez le navigateur sur app.imsystem.cd).
3. Activez la licence et synchronisez une première fois avec Internet.
4. Après la première sync, vous pouvez travailler hors ligne.

CONSEILS TERRAIN
• Sur POS / caisse : préférez un PC fixe ou une tablette dédiée.
• Sur mobilité : Android ou iPhone avec sync régulière.
• Direction : dashboard sur PC ou Mac pour le pilotage multi-sites.
TXT
        ],
        [
            'slug' => 'licence-modules-roles',
            'title' => 'Licence, modules et rôles',
            'summary' => 'Activation modulaire, utilisateurs et droits d’accès.',
            'category' => 'Démarrage',
            'body' => <<<'TXT'
IM-SYSTEM est modulaire : vous activez uniquement ce dont vous avez besoin.

LICENCE
• Une clé de licence = une organisation (client).
• Les modules autorisés sont définis par INVESTEE-GROUP selon le pack acheté.
• Le nombre de postes (PC / mobiles) dépend de la limite PC de la licence.
• Le suivi & maintenance est facturé 2 $/mois (20 $/an).

MODULES
• Finance : Caisse, Comptabilité, Facturation, Clientèle & crédits, Tontine
• Opérations : Stocks, Besoins, Exportations, Dépôt Relais, Production
• RH : Personnel & paie
• Métier : École, Hôtel, Appartements, Salle de fêtes, POS Restaurant, Véhicules, Marketeur, Super Agent, Projets
• Pilotage : Analyse & contrôle, Dashboard universel

RÔLES COURANTS
• Administrateur : configuration, utilisateurs, tous modules
• Caissier : encaissements / décaissements, clôtures
• Comptable : journaux, bilans, exports OHADA
• Direction : tableaux de bord, rapports, validations
• Agent métier : école, hôtel, stock, etc. selon droits

Ajoutez un utilisateur depuis l’administration, attribuez un rôle et les modules visibles.
TXT
        ],
        [
            'slug' => 'offline-sync',
            'title' => 'Mode hors ligne et synchronisation',
            'summary' => 'Continuer à travailler sans Internet, reprise auto de la sync.',
            'category' => 'Démarrage',
            'body' => <<<'TXT'
IM-SYSTEM est conçu pour le terrain congolais : coupures réseau, zones instables, multi-appareils.

AVEC INTERNET
• La synchronisation entre PC, Mac, Linux, smartphones et tablettes est quasi instantanée.
• Les données montent vers le cloud (api.imsystem.cd) et redescendent sur les autres postes.

SANS INTERNET
• Vous continuez à encaisser, facturer, saisir stocks, notes scolaires, etc.
• Les opérations sont mises en file d’attente locale.
• Dès le retour du réseau, la sync reprend automatiquement.

BONNES PRATIQUES
1. Faites une sync complète avant une journée sans réseau.
2. Un seul utilisateur par session caisse pour éviter les conflits.
3. Surveillez l’indicateur de sync dans l’application.
4. En cas de conflit rare, contactez le support INVESTEE-GROUP avec les logs.

Ne désinstallez pas l’app ni ne changez de licence sans accompagnement : les données locales sont liées à la licence.
TXT
        ],
        [
            'slug' => 'dashboard-universel',
            'title' => 'Dashboard universel',
            'summary' => 'Vue d’ensemble KPIs, widgets et pilotage multi-modules.',
            'category' => 'Pilotage',
            'body' => <<<'TXT'
Le Dashboard universel regroupe les indicateurs clés selon les modules de votre licence.

CE QUE VOUS Y VOYEZ
• Caisse du jour (USD / CDF)
• Ventes et facturation
• Créances clients
• Stocks valorisés
• Widgets métier (école, hôtel, etc.) selon activation

UTILISATION
1. Ouvrez le menu principal → Dashboard.
2. Filtrez par période et par site / succursale si multi-sites.
3. Cliquez un widget pour ouvrir le module détaillé.
4. Exportez les rapports PDF lorsque disponibles.

Astuce direction : commencez toujours la journée par le dashboard avant d’ouvrir les modules métier.
TXT
        ],
        [
            'slug' => 'module-caisse',
            'title' => 'Module Caisse multi-devises',
            'summary' => 'Encaissements USD/CDF, sessions, clôtures et reçus.',
            'category' => 'Finance',
            'body' => <<<'TXT'
Le module Caisse centralise encaissements et décaissements au guichet ou en mobilité.

OUVERTURE DE SESSION
1. Connectez-vous avec un compte caissier / superviseur.
2. Ouvrez une session caisse pour le site et la devise concernée.
3. Vérifiez le fond de caisse de départ.

ENCAISSEMENTS / DÉCAISSEMENTS
• Espèces, mobile money, banque, chèque selon paramétrage.
• Multi-devises USD et CDF avec taux du jour.
• Lien automatique vers facturation, école, hôtel, crédits, etc.

CLÔTURE
1. En fin de journée, lancez la clôture de caisse.
2. Comparez montant dû / montant remis.
3. Traitez les écarts (déficit / excédent) avec un superviseur.
4. Conservez le rapport / reçu pour audit.

RAPPORTS
• Livre de caisse
• Journal des opérations
• Clôtures par période et par site

Offline-first : les opérations restent en file locale jusqu’à la sync.
TXT
        ],
        [
            'slug' => 'module-comptabilite',
            'title' => 'Module Comptabilité SYSCOHADA',
            'summary' => 'Journal, grand livre, bilan et écritures automatiques.',
            'category' => 'Finance',
            'body' => <<<'TXT'
La comptabilité IM-SYSTEM suit le référentiel SYSCOHADA / OHADA.

FONCTIONNALITÉS
• Plan comptable SYSCOHADA
• Journal des écritures
• Grand livre et balances
• Bilan et compte de résultat
• Journalisation depuis la caisse et la facturation

PARAMÉTRAGE
1. Vérifiez le plan comptable avec votre expert-comptable.
2. Reliez les origines de caisse / ventes aux comptes.
3. Définissez les périodes et clôtures mensuelles.

USAGE QUOTIDIEN
• Les opérations métier génèrent des écritures (selon config).
• Consultez le journal, filtrez par date / compte / site.
• Exportez pour audit, bailleur ou cabinet externe.

Pour un plan personnalisé ou une reprise d’historique, demandez un accompagnement INVESTEE-GROUP.
TXT
        ],
        [
            'slug' => 'module-facturation',
            'title' => 'Module Facturation',
            'summary' => 'Devis, factures, acomptes, avoirs et suivi des règlements.',
            'category' => 'Finance',
            'body' => <<<'TXT'
Émettez devis et factures professionnels reliés à la caisse et à la comptabilité.

CYCLE TYPE
1. Créez un devis ou une facture (client, lignes, taxes, devise).
2. Enregistrez en brouillon puis validez / émettez.
3. Imprimez ou partagez le document.
4. Enregistrez acomptes et soldes (lien caisse).
5. Suivez les statuts : brouillon, émise, partiellement payée, payée, annulée.

POINTS CLÉS
• Numérotation contrôlée et traçable
• Multi-devises USD / CDF
• Historique client
• Marges et rapports de vente

Astuce : liez toujours le règlement à la facture pour garder créances et caisse alignées.
TXT
        ],
        [
            'slug' => 'module-clientele',
            'title' => 'Module Clientèle & crédits',
            'summary' => 'Fiches clients, plafonds de crédit, échéances et relances.',
            'category' => 'Finance',
            'body' => <<<'TXT'
Suivez portefeuille clients, crédits et recouvrement.

FICHE CLIENT
• Identité, contacts, historique d’achats
• Plafond de crédit et solde dû
• Échéancier et retards

CRÉDITS
1. Créez ou validez une vente à crédit.
2. Suivez les échéances.
3. Enregistrez les paiements partiels via la caisse.
4. Relancez les impayés (rapports d’impayés).

RAPPORTS
• Créances par client / période
• Dépassements de plafond
• Performance recouvrement

Idéal pour commerces et réseaux de distribution qui vendent à crédit au quotidien.
TXT
        ],
        [
            'slug' => 'module-tontine',
            'title' => 'Module Tontine',
            'summary' => 'Groupes, cotisations, tours et distributions.',
            'category' => 'Finance',
            'body' => <<<'TXT'
Gérez tontines et caisses collectives avec traçabilité.

MISE EN PLACE
1. Créez un groupe / cycle.
2. Ajoutez les membres.
3. Définissez montants, calendrier des tours et règles.

QUOTIDIEN
• Enregistrez les cotisations.
• Attribuez les tours.
• Suivez distributions et soldes jusqu’à clôture du cycle.

RAPPORTS
• Historique des versements
• État du cycle
• Soldes membres

Adapté aux associations, mutuelles et coopératives.
TXT
        ],
        [
            'slug' => 'module-stocks',
            'title' => 'Module Stocks',
            'summary' => 'Articles, dépôts, mouvements, inventaires et valorisation.',
            'category' => 'Opérations',
            'body' => <<<'TXT'
Pilotez stocks multi-dépôts avec valorisation alignée sur ventes et achats.

PARAMÉTRAGE
• Articles / produits (unités, prix, seuils)
• Dépôts et emplacements
• Fournisseurs

MOUVEMENTS
• Entrées (réceptions, achats)
• Sorties (ventes, consommations)
• Transferts inter-sites
• Ajustements d’inventaire

INVENTAIRE
1. Lancez un inventaire physique.
2. Saisissez les quantités comptées.
3. Validez les écarts.
4. Consultez valorisation et rotation.

Alertes de rupture et rapports par site aident à éviter surstock et ruptures.
TXT
        ],
        [
            'slug' => 'module-besoins',
            'title' => 'Module Expressions des besoins',
            'summary' => 'Demandes internes, validation hiérarchique et suivi.',
            'category' => 'Opérations',
            'body' => <<<'TXT'
Formalisez les besoins des services jusqu’à livraison.

CIRCUIT TYPE
1. Un agent crée une expression de besoin (articles, urgence, service).
2. Un responsable valide ou rejette.
3. L’achat / transfert / traitement est suivi jusqu’à clôture.
4. L’historique reste disponible pour audit.

UTILITÉ
• Moins d’achats improvisés
• Traçabilité des validations
• Lien avec stocks et caisse

Utile écoles, entreprises, ONG et institutions.
TXT
        ],
        [
            'slug' => 'module-exportations',
            'title' => 'Module Exportations',
            'summary' => 'Dossiers export, lots, documents et suivi logistique.',
            'category' => 'Opérations',
            'body' => <<<'TXT'
Organisez vos opérations d’exportation.

DOSSIER EXPORT
1. Créez un dossier (campagne, client, destination).
2. Rattachez stocks / lots.
3. Suivez les étapes : préparation, formalités, expédition.
4. Archivez les documents associés.

RAPPORTS
• Suivi de lot
• Historique par campagne
• Lien stocks et facturation

Adapté agro, commerce et industrie exportatrice.
TXT
        ],
        [
            'slug' => 'module-depot-relais',
            'title' => 'Module Dépôt Relais (boissons)',
            'summary' => 'Usine, emballages, consignes, précommandes et ristournes.',
            'category' => 'Opérations',
            'body' => <<<'TXT'
Module métier pour la distribution boissons / dépôt relais.

PÉRIMÈTRE
• Emballages et produits (marques, contenances)
• Commandes fournisseurs / usine
• Réceptions avec contrôle d’écarts et BL
• Bons gratuits et stock d’emballages
• Cautions / consignes
• Précommandes clients + acomptes
• Ristournes clients / fournisseurs (paliers, campagnes)
• Bordereaux bancaires

PARCOURS TYPE
1. Paramétrez emballages et produits.
2. Passez commande à l’usine.
3. Réceptionnez et contrôlez la conformité.
4. Gérez consignes et stock emballages.
5. Enregistrez précommandes et acomptes (lien caisse).
6. Calculez et payez les ristournes selon les règles.

Conçu pour dépôts relais et distribution boissons en RDC.
TXT
        ],
        [
            'slug' => 'module-production',
            'title' => 'Module Production industrielle',
            'summary' => 'Ordres de fabrication, MP, PF et coûts atelier.',
            'category' => 'Opérations',
            'body' => <<<'TXT'
Pilotez la transformation matières premières → produits finis.

FONCTIONNALITÉS
• Ordres et lots de production
• Nomenclatures / conversions
• Consommation MP et sortie PF
• Coûts atelier
• Lien stocks et ventes

USAGE
1. Définissez recettes / nomenclatures.
2. Lancez un ordre de production.
3. Suivez consommations et sorties.
4. Analysez coûts et marges par lot.

Adapté usines, transformation agro et ateliers.
TXT
        ],
        [
            'slug' => 'module-personnel',
            'title' => 'Module Personnel & paie',
            'summary' => 'Fiches agents, contrats, présences et éléments de paie.',
            'category' => 'RH',
            'body' => <<<'TXT'
Gérez l’effectif et la paie opérationnelle.

FICHES
• Identité, contrat, site / service
• Historique RH

PRÉSENCES
• Présences et absences
• Suivi par période

PAIE
• Éléments de paie (salaires, retenues selon config)
• Bulletins / rapports RH
• Vision masse salariale

Multi-sites et services selon configuration de la licence.
TXT
        ],
        [
            'slug' => 'module-scolaire',
            'title' => 'Module Gestion école',
            'summary' => 'Élèves, classes, frais, notes, bulletins et caisse scolaire.',
            'category' => 'Métier',
            'body' => <<<'TXT'
Module métier pour établissements scolaires (primaire / secondaire).

PÉRIMÈTRE
• Inscriptions et dossiers élèves
• Classes et années scolaires
• Frais / minerval et reçus
• Notes, bulletins et présences
• Caisse établissement
• Rapports direction / parents
• Multi-campus (selon pack)

PARCOURS TYPE
1. Paramétrez année, classes et frais.
2. Inscrivez les élèves.
3. Encaissez les frais (lien caisse).
4. Saisissez notes et éditez bulletins.
5. Consultez tableaux de bord direction.

Formation initiale INVESTEE-GROUP recommandée avant la rentrée.
TXT
        ],
        [
            'slug' => 'module-hotel',
            'title' => 'Module Hôtel',
            'summary' => 'Réservations, chambres, folio, extras et check-in / out.',
            'category' => 'Métier',
            'body' => <<<'TXT'
Pilotez l’hébergement et l’accueil.

FONCTIONNALITÉS
• Planning des chambres
• Réservations
• Check-in / check-out
• Folio client et extras
• Lien POS restaurant / bar
• Caisse et occupation

PARCOURS RÉCEPTION
1. Créez ou confirmez une réservation.
2. Check-in : attribuez la chambre.
3. Ajoutez consommations / extras au folio.
4. Check-out : soldez et encaissez.
5. Housekeeping : libérez / marquez les chambres.

Rapports d’occupation et clôtures caisse pour la direction.
TXT
        ],
        [
            'slug' => 'module-apartments',
            'title' => 'Module Appartements (loyers)',
            'summary' => 'Biens, baux, échéances, paiements et relances.',
            'category' => 'Métier',
            'body' => <<<'TXT'
Gérez un parc locatif.

PÉRIMÈTRE
• Biens / appartements
• Baux et locataires
• Échéances de loyers
• Paiements et relances
• Rapports d’occupation / impayés

USAGE
1. Créez le bien et le bail.
2. Générez / suivez les échéances.
3. Encaissez via la caisse.
4. Relancez les retards.

Alertes d’impayés et lien facturation disponibles selon configuration.
TXT
        ],
        [
            'slug' => 'module-salle-fetes',
            'title' => 'Module Salle de fêtes',
            'summary' => 'Calendrier, réservations, acomptes et prestations.',
            'category' => 'Métier',
            'body' => <<<'TXT'
Organisez réservations de salles et événements.

FONCTIONNALITÉS
• Calendrier des salles
• Réservations et contrats
• Acomptes et soldes
• Prestations / services / menus
• Fournisseurs liés à l’événement
• Rapports de rentabilité

PARCOURS
1. Vérifiez la disponibilité sur le calendrier.
2. Créez la réservation (client, date, salle).
3. Enregistrez acomptes (lien caisse).
4. Ajoutez prestations et charges.
5. Soldez le jour J et clôturez.

Évite les doubles réservations et clarifie la marge par événement.
TXT
        ],
        [
            'slug' => 'module-pos-restaurant',
            'title' => 'Module POS Restaurant',
            'summary' => 'Commandes tables / comptoir, tickets cuisine et déstockage.',
            'category' => 'Métier',
            'body' => <<<'TXT'
Point de vente restauration / bar.

FONCTIONNALITÉS
• Prise de commande (tables ou comptoir)
• Tickets cuisine / bar
• Encaissement POS
• Déstockage automatique
• Rapports ventes par article

PARCOURS SERVICE
1. Ouvrez une table ou une commande comptoir.
2. Ajoutez les articles / menus.
3. Envoyez le ticket en production.
4. Encaissez l’addition.
5. Consultez les ventes de la journée.

Compatible hôtel (lien folio) ou restaurant standalone. Fonctionne hors ligne.
TXT
        ],
        [
            'slug' => 'module-vehicules',
            'title' => 'Module Véhicules & logistique',
            'summary' => 'Flotte, missions, carburant, maintenance et coûts.',
            'category' => 'Métier',
            'body' => <<<'TXT'
Suivez votre parc automobile et la logistique.

PÉRIMÈTRE
• Fiches véhicules
• Missions / trajets
• Carburant
• Maintenance
• Coûts et disponibilités
• Commandes clients / fournisseurs liées (selon config)

USAGE
1. Enregistrez le véhicule.
2. Planifiez missions.
3. Saisissez carburant et entretiens.
4. Analysez coûts par véhicule / période.

Utile entreprises, ONG, dépôts et logistique.
TXT
        ],
        [
            'slug' => 'module-marketeur',
            'title' => 'Module Marketeur',
            'summary' => 'Campagnes, agents terrain et reporting commercial.',
            'category' => 'Métier',
            'body' => <<<'TXT'
Structurez actions commerciales et marketing terrain.

FONCTIONNALITÉS
• Campagnes et actions
• Suivi contacts / prospects
• Activité des équipes terrain
• Dépenses de campagne
• Reporting par agent / zone / période

USAGE
1. Créez une campagne.
2. Assignez agents et objectifs.
3. Suivez résultats et dépenses.
4. Consolidez les rapports direction.

Complément naturel de la clientèle et du réseau de vente.
TXT
        ],
        [
            'slug' => 'module-super-agent',
            'title' => 'Module Super Agent',
            'summary' => 'Réseau d’agents, commissions et performance.',
            'category' => 'Métier',
            'body' => <<<'TXT'
Pilotez un réseau d’agents commerciaux.

PÉRIMÈTRE
• Fiches agents et zones
• Opérations et volumes
• Commissions
• Tableaux de performance

USAGE
1. Créez les agents et zones.
2. Suivez les opérations rattachées.
3. Calculez / validez les commissions.
4. Analysez la performance du réseau.

Rend les commissions transparentes et auditables.
TXT
        ],
        [
            'slug' => 'module-projets',
            'title' => 'Module Projets & financements (ONG)',
            'summary' => 'Projets, budgets, activités et rapports bailleurs.',
            'category' => 'Métier',
            'body' => <<<'TXT'
Module pour ONG, ASBL et institutions projet.

PÉRIMÈTRE
• Fiches projets et financements
• Budget prévu / réalisé
• Activités et indicateurs
• Lien besoins, caisse et compta OHADA
• Rapports bailleurs / audit

USAGE
1. Créez le projet et les lignes budgétaires.
2. Rattachez dépenses et besoins.
3. Suivez l’exécution budgétaire.
4. Exportez rapports pour bailleurs.

Facilite audits et conformité des projets financés.
TXT
        ],
        [
            'slug' => 'module-analyse',
            'title' => 'Module Analyse & contrôle',
            'summary' => 'KPIs, marges, logistique et pilotage avancé.',
            'category' => 'Pilotage',
            'body' => <<<'TXT'
Pilotage transversal au-delà du dashboard de base.

FONCTIONNALITÉS
• Dashboard analytique multi-modules
• Marges et performance commerciale
• Performance vendeurs
• Suivi logistique / import
• Rapports par site et période

USAGE
1. Choisissez la période et le site.
2. Consultez KPIs ventes, stocks, caisse.
3. Drillez vers les modules sources.
4. Exportez pour direction ou bailleurs.

Complète le dashboard universel pour la décision.
TXT
        ],
        [
            'slug' => 'multi-sites',
            'title' => 'Multi-sites et consolidation',
            'summary' => 'Succursales, guichets, campus et vision consolidée.',
            'category' => 'Administration',
            'body' => <<<'TXT'
IM-SYSTEM gère plusieurs sites sous une même licence (selon pack).

EXEMPLES
• Guichets de caisse
• Dépôts / succursales commerciales
• Campus scolaires
• Antennes ONG

BONNES PRATIQUES
1. Nommez clairement chaque site (cicursale).
2. Attribuez utilisateurs et rôles par site.
3. Filtrez caisse / stocks / rapports par site.
4. Direction : utilisez la vue consolidée pour le pilotage groupe.

Les packs Pro et Sur mesure sont recommandés pour le multi-sites.
TXT
        ],
        [
            'slug' => 'tarifs-suivi',
            'title' => 'Tarifs, packs et suivi & maintenance',
            'summary' => 'Licence USD, packs métiers et 2 $/mois de suivi.',
            'category' => 'Administration',
            'body' => <<<'TXT'
MODÈLE TARIFAIRE
• Licence (pack) en dollars US — paiement unique selon pack.
• Suivi & maintenance : 2 $/mois, facturé annuellement (20 $/an).
• Le paiement annuel évite les relances mensuelles de recouvrement.

PACKS EXEMPLES
• École Basique / Standard / Pro
• Commerce Basique / Pro
• Hôtel / Resta-Bar
• Immobilier, Véhicules, Salle de fêtes, Dépôt Relais
• Sur mesure (grands comptes, API, SLA)

Demandez un devis via le formulaire contact sur imsystem.cd en précisant secteur, nombre de sites et modules.
TXT
        ],
        [
            'slug' => 'support-formation',
            'title' => 'Support, formation et déploiement',
            'summary' => 'Accompagnement INVESTEE-GROUP dans 7 bureaux RDC.',
            'category' => 'Administration',
            'body' => <<<'TXT'
INVESTEE-GROUP assure le cycle complet.

DÉPLOIEMENT
1. Audit des processus
2. Installation et configuration des modules
3. Migration / reprise de données si besoin
4. Formation initiale
5. Mise en production

SUPPORT
• Butembo, Beni, Goma, Kinshasa, Lubumbashi, Bunia, Isiro
• Téléphone / WhatsApp : +243 975 955 375
• Email : investeegroupsarl@gmail.com
• Packs Pro : support prioritaire

FORMATION
• Sur site ou à distance
• Focus caisse, modules métier et bonnes pratiques sync

En cas d’incident : précisez licence, site, module, date/heure et captures d’écran.
TXT
        ],
        [
            'slug' => 'securite-bonnes-pratiques',
            'title' => 'Sécurité et bonnes pratiques',
            'summary' => 'Comptes, mots de passe, sauvegardes et discipline terrain.',
            'category' => 'Administration',
            'body' => <<<'TXT'
SÉCURITÉ COMPTES
• Un compte par personne (pas de compte partagé caissier).
• Mots de passe forts, changés périodiquement.
• Révoquez immédiatement les accès des agents partis.

DONNÉES
• Ne réinstallez pas l’app sans sync préalable.
• Ne changez pas de licence sur un poste déjà en production sans support.
• Faites des sync régulières (fin de journée minimum).

CAISSE
• Clôturez chaque jour.
• Contrôlez les écarts avec un superviseur.
• Conservez reçus et rapports pour audit.

Support INVESTEE-GROUP disponible pour audit sécurité et formation.
TXT
        ],
        [
            'slug' => 'depannage-rapide',
            'title' => 'Dépannage rapide',
            'summary' => 'Sync bloquée, caisse, licence et problèmes fréquents.',
            'category' => 'Administration',
            'body' => <<<'TXT'
SYNC QUI NE PART PAS
1. Vérifiez Internet (navigateur ou autre app).
2. Relancez la sync depuis l’écran prévu.
3. Attendez la fin (ne forcez pas la fermeture).
4. Si échec persistant : contactez le support avec l’heure et le message d’erreur.

LICENCE REFUSÉE
• Vérifiez la clé (espaces, majuscules).
• Vérifiez la date d’expiration et le statut auprès d’INVESTEE-GROUP.
• Limite de postes atteinte ? Libérez un ancien appareil ou augmentez la limite.

CAISSE
• Session déjà ouverte ailleurs : clôturez ou contactez le superviseur.
• Écart de clôture : ne validez pas sans contrôle.

APPLICATION LENTE
• Fermez les modules inutilisés.
• Sync puis redémarrez l’application.
• Sur mobile : libérez de l’espace disque.

WhatsApp support : +243 975 955 375
TXT
        ],
    ];
}

/** Clé stable pour détecter un guide déjà présent (slug ou titre). */
function siteDocIdentity(array $doc): string
{
    $slug = trim((string)($doc['slug'] ?? ''));
    if ($slug !== '') {
        return 'slug:' . $slug;
    }
    return 'title:' . mb_strtolower(trim((string)($doc['title'] ?? '')));
}
