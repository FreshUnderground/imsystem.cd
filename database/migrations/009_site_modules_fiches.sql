-- =============================================================================
-- IM-SYSTEM — Fiches modules site (alignées catalogue licences + ERP réel)
-- Fichier : database/migrations/009_site_modules_fiches.sql
--
-- Source de vérité produit :
--   t_licence_modules_catalog.code  (caisse, stocks, scolaire, hotel, …)
--   Schéma tenant : database/tenant/sync_db_schema.php
--
-- Usage (Laragon / MySQL) :
--   mysql -u root -p nom_de_la_base < database/migrations/009_site_modules_fiches.sql
--   ou exécuter dans HeidiSQL / phpMyAdmin
-- =============================================================================

START TRANSACTION;

-- ---------------------------------------------------------------------------
-- 1) Colonne de liaison vers le code licence produit
-- ---------------------------------------------------------------------------
SET @col_exists := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 't_site_module_items'
    AND COLUMN_NAME = 'code'
);
SET @sql := IF(
  @col_exists = 0,
  'ALTER TABLE t_site_module_items ADD COLUMN code VARCHAR(50) NULL AFTER category, ADD INDEX idx_mod_code (code)',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Colonnes fiche (idempotent si déjà migrées par PHP)
SET @add_col := '
  IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ''t_site_module_items'' AND COLUMN_NAME = ''%s''
  ) THEN
    ALTER TABLE t_site_module_items ADD COLUMN %s TEXT NULL;
  END IF;
';
-- Via PHP migration préférée ; ici on force UPDATE des contenus.

-- ---------------------------------------------------------------------------
-- 2) Mapper code licence ↔ ligne site (par nom, avec ou sans accents)
-- ---------------------------------------------------------------------------
UPDATE t_site_module_items SET code = 'caisse'          WHERE code IS NULL AND name IN ('Caisse');
UPDATE t_site_module_items SET code = 'comptabilite'    WHERE code IS NULL AND name IN ('Comptabilité', 'Comptabilite');
UPDATE t_site_module_items SET code = 'facturation'     WHERE code IS NULL AND name IN ('Facturation');
UPDATE t_site_module_items SET code = 'clientele'       WHERE code IS NULL AND name IN ('Clientèle & crédits', 'Clientele & credits', 'Clientèle & credits');
UPDATE t_site_module_items SET code = 'tontine'         WHERE code IS NULL AND name IN ('Tontine');
UPDATE t_site_module_items SET code = 'stocks'          WHERE code IS NULL AND name IN ('Stocks');
UPDATE t_site_module_items SET code = 'besoins'         WHERE code IS NULL AND name IN ('Expressions des besoins', 'Expressions des Besoins');
UPDATE t_site_module_items SET code = 'exportations'    WHERE code IS NULL AND name IN ('Exportations');
UPDATE t_site_module_items SET code = 'personnel'       WHERE code IS NULL AND name IN ('Personnel & paie');
UPDATE t_site_module_items SET code = 'scolaire'        WHERE code IS NULL AND name IN ('Gestion école', 'Gestion ecole');
UPDATE t_site_module_items SET code = 'hotel'           WHERE code IS NULL AND name IN ('Hôtel', 'Hotel', 'Hôtellerie');
UPDATE t_site_module_items SET code = 'apartments'      WHERE code IS NULL AND name IN ('Appartements', 'Gestion Appartements');
UPDATE t_site_module_items SET code = 'salle_fetes'     WHERE code IS NULL AND name IN ('Salle de fêtes', 'Salle de fetes');
UPDATE t_site_module_items SET code = 'pos_restaurant'  WHERE code IS NULL AND name IN ('POS Restaurant');
UPDATE t_site_module_items SET code = 'vehicules'       WHERE code IS NULL AND name IN ('Véhicules', 'Vehicules');
UPDATE t_site_module_items SET code = 'marketeur'       WHERE code IS NULL AND name IN ('Marketeur');
UPDATE t_site_module_items SET code = 'super_agent'     WHERE code IS NULL AND name IN ('Super Agent');

-- ---------------------------------------------------------------------------
-- 3) Normaliser les libellés affichés (accents + cohérence catalogue)
-- ---------------------------------------------------------------------------
UPDATE t_site_module_items SET name = 'Caisse',                  category = 'Finance',     icon = '💵' WHERE code = 'caisse';
UPDATE t_site_module_items SET name = 'Comptabilité',           category = 'Finance',     icon = '📒' WHERE code = 'comptabilite';
UPDATE t_site_module_items SET name = 'Facturation',            category = 'Finance',     icon = '🧾' WHERE code = 'facturation';
UPDATE t_site_module_items SET name = 'Clientèle & crédits',    category = 'Finance',     icon = '🤝' WHERE code = 'clientele';
UPDATE t_site_module_items SET name = 'Tontine',                category = 'Finance',     icon = '🔄' WHERE code = 'tontine';
UPDATE t_site_module_items SET name = 'Stocks',                 category = 'Opérations',  icon = '📦' WHERE code = 'stocks';
UPDATE t_site_module_items SET name = 'Expressions des besoins',category = 'Opérations',  icon = '📝' WHERE code = 'besoins';
UPDATE t_site_module_items SET name = 'Exportations',           category = 'Opérations',  icon = '🚢' WHERE code = 'exportations';
UPDATE t_site_module_items SET name = 'Personnel & paie',       category = 'RH',          icon = '👷' WHERE code = 'personnel';
UPDATE t_site_module_items SET name = 'Gestion école',          category = 'Métier',      icon = '🏫', is_highlight = 1 WHERE code = 'scolaire';
UPDATE t_site_module_items SET name = 'Hôtel',                  category = 'Métier',      icon = '🏨' WHERE code = 'hotel';
UPDATE t_site_module_items SET name = 'Appartements',           category = 'Métier',      icon = '🏢' WHERE code = 'apartments';
UPDATE t_site_module_items SET name = 'Salle de fêtes',         category = 'Métier',      icon = '🎉' WHERE code = 'salle_fetes';
UPDATE t_site_module_items SET name = 'POS Restaurant',         category = 'Métier',      icon = '🍽️' WHERE code = 'pos_restaurant';
UPDATE t_site_module_items SET name = 'Véhicules',              category = 'Métier',      icon = '🚗' WHERE code = 'vehicules';
UPDATE t_site_module_items SET name = 'Marketeur',              category = 'Métier',      icon = '📢' WHERE code = 'marketeur';
UPDATE t_site_module_items SET name = 'Super Agent',            category = 'Métier',      icon = '⭐' WHERE code = 'super_agent';

-- ---------------------------------------------------------------------------
-- 4) Fiches détaillées (contenu tiré des tables ERP / licences)
--     scope_text / details_text = 1 point par ligne
-- ---------------------------------------------------------------------------

-- CAISSE (tcaisse, clôtures, multi-devises, journalisation)
UPDATE t_site_module_items SET
  summary = 'Encaissements USD/CDF, clôtures et reçus — même hors connexion.',
  description = 'Module cœur de trésorerie IM-SYSTEM. Il enregistre encaissements et décaissements au guichet ou en mobilité, gère la double devise USD/CDF et produit les clôtures journalières. Les opérations alimentent automatiquement la comptabilité OHADA dès la synchronisation.',
  how_it_works = 'L’opérateur ouvre une session caisse, saisit les mouvements (espèces, mobile money, virement), applique le taux du jour, imprime les reçus puis clôture. Les écritures partent vers le journal comptable ; les écarts sont visibles avant validation.',
  utility = 'Sécurise la trésorerie terrain, accélère les clôtures multi-guichets et réduit les écarts de caisse.',
  scope_text = 'Sessions caissiers et traçabilité\nEncaissements / décaissements multi-devises\nClôtures journalières et réconciliation\nReçus et historique par site\nJournalisation vers la comptabilité OHADA',
  details_text = 'Tables ERP : tcaisse, clôtures, réconciliations\nOffline-first avec reprise automatique\nCode licence : caisse\nCompatible commerces, écoles, hôtels, institutions'
WHERE code = 'caisse';

-- STOCKS (tproduit, t_mouvements_stock, inventaires, multi-dépôts)
UPDATE t_site_module_items SET
  summary = 'Produits, mouvements, inventaires et valorisation multi-dépôts.',
  description = 'Pilote le stock réel IM-SYSTEM : articles, dépôts, mouvements (entrées, sorties, transferts), inventaires physiques et valorisation. Conçu pour le multi-sites et le lien direct avec ventes / POS / facturation.',
  how_it_works = 'Chaque mouvement met à jour les quantités par dépôt. Les inventaires corrigent les écarts ; les seuils bas génèrent des alertes. Les ventes et réceptions déstockent ou stockent automatiquement selon le flux métier.',
  utility = 'Évite ruptures et surstock, fiabilise la marge et donne une vision stock valorisé par site.',
  scope_text = 'Catalogue articles et dépôts\nEntrées, sorties, transferts inter-sites\nInventaires et ajustements\nAlertes seuils et valorisation\nLien POS, facturation et caisse',
  details_text = 'Tables ERP : tproduit, t_mouvements_stock, inventaires\nCode licence : stocks\nMulti-cicursales / multi-dépôts\nRapports rotation et écarts'
WHERE code = 'stocks';

-- FACTURATION (tfacure, proforma, validations, lien caisse)
UPDATE t_site_module_items SET
  summary = 'Factures, proformas, acomptes et suivi des ventes.',
  description = 'Émission de devis/proformas et factures, suivi des validations et règlements. Chaque document peut alimenter la caisse (paiement cash) et la comptabilité (pièce journal).',
  how_it_works = 'Création du document (lignes, taxes, devise), validation, encaissement partiel ou total, puis historique client. Les factures cash validées remontent dans les entrées de caisse unifiées.',
  utility = 'Accélère le cycle de vente, limite les erreurs et clarifie le statut payé / dû.',
  scope_text = 'Devis / proformas et factures\nAcomptes, soldes et annulations liées\nMulti-devises USD/CDF\nValidation et traçabilité\nLien caisse + journal comptable',
  details_text = 'Tables ERP : tfacure (+ colonnes pj / date_)\nCode licence : facturation\nRapports ventes par période et site\nCompatible packs Commerce et services'
WHERE code = 'facturation';

-- COMPTABILITE (SYSCOHADA, journaux, bilans)
UPDATE t_site_module_items SET
  summary = 'Comptabilité SYSCOHADA : journal, grand livre, bilan et résultat.',
  description = 'Tenue comptable conforme OHADA / SYSCOHADA. Les modules opérationnels (caisse, facturation, scolaire, hôtel…) journalisent vers le plan comptable pour éviter la ressaisie.',
  how_it_works = 'Les écritures arrivent depuis les modules métier ou sont saisies au journal. Vous consultez grand livre, balances, bilans et compte de résultat, avec exports pour expert-comptable ou bailleur.',
  utility = 'Fiabilise la clôture mensuelle et prépare les états financiers sans Excel parallèle.',
  scope_text = 'Plan comptable SYSCOHADA\nJournal et grand livre\nBalances, bilan, compte de résultat\nÉcritures automatiques depuis la caisse\nExports et pièces justificatives',
  details_text = 'Code licence : comptabilite\nMulti-sites selon pack\nTraçabilité complète des écritures\nComplément naturel de caisse + facturation'
WHERE code = 'comptabilite';

-- CLIENTELE (crédits, créances, comptes clients)
UPDATE t_site_module_items SET
  summary = 'Clients, créances, plafonds de crédit et échéances.',
  description = 'Portefeuille clients IM-SYSTEM : fiches, historique d’achats, crédits / créances, plafonds et suivi des soldes. Indispensable pour le commerce à crédit en RDC.',
  how_it_works = 'Chaque client a un compte. Les ventes à crédit augmentent la créance ; les encaissements la réduisent. Les échéances et plafonds pilotent les alertes de relance.',
  utility = 'Réduit les impayés et donne une vision claire « qui doit quoi ».',
  scope_text = 'Fiches clients et historique\nCrédits, plafonds et échéances\nCréances et relances\nSoldes par client / période\nLien facturation et caisse',
  details_text = 'Code licence : clientele\nReporting créances\nContrôle des dépassements\nPacks Commerce Basique / Pro'
WHERE code = 'clientele';

-- SCOLAIRE (t_scolaire_* : élèves, frais, notes, bulletins ~37 tables)
UPDATE t_site_module_items SET
  summary = 'Élèves, frais/minerval, notes, bulletins et caisse scolaire.',
  description = 'Module métier complet pour établissements : années scolaires, niveaux, classes, inscriptions, tuteurs, frais et tarifs, échéances, paiements, notes, bulletins, présences et primes enseignants. Tout est conçu offline-first et journalisable en caisse / compta.',
  how_it_works = 'Configuration de l’établissement et de l’année, inscriptions par classe, génération des frais, encaissement (reçus + billettage), saisie des évaluations/notes, édition des bulletins et suivi des présences.',
  utility = 'Centralise administration et finance scolaire dans un seul outil, avec traçabilité pour la direction et les parents.',
  scope_text = 'Établissement, années, niveaux, classes\nÉlèves, tuteurs, inscriptions\nTypes de frais, tarifs, bourses, échéances\nPaiements, reçus, billettage, trésorerie scolaire\nMatières, évaluations, notes, moyennes, bulletins\nPrésences, emploi du temps, enseignants / primes',
  details_text = 'Tables ERP : famille t_scolaire_* (élèves, frais, notes, bulletins…)\nCode licence : scolaire\nCycles : maternelle, primaire, tronc commun, humanités\nMulti-campus selon configuration\nPack École Basique / Pro'
WHERE code = 'scolaire';

-- HOTEL (t_hotel_folio, réservations, housekeeping)
UPDATE t_site_module_items SET
  summary = 'Chambres, réservations, folio client et extras.',
  description = 'Gestion hôtelière IM-SYSTEM : planning chambres, réservations, check-in / check-out, folio client (hébergement + extras) et encaissements. Les mouvements folio alimentent caisse et comptabilité.',
  how_it_works = 'Le réceptionniste gère le planning, crée la réservation, ouvre le folio à l’arrivée, ajoute extras / consommations, encaisse et clôture au départ.',
  utility = 'Améliore l’occupation, accélère l’accueil et limite les oublis de facturation.',
  scope_text = 'Planning chambres et réservations\nCheck-in / check-out\nFolio client et extras\nHousekeeping / états chambres\nCaisse et rapports d’occupation',
  details_text = 'Tables ERP : t_hotel_folio (+ réservations)\nCode licence : hotel\nLien possible POS restaurant\nPack Hôtel'
WHERE code = 'hotel';

-- SALLE DE FETES (t_salle_fetes_*, acomptes, charges)
UPDATE t_site_module_items SET
  summary = 'Calendrier, réservations, acomptes et charges d’événement.',
  description = 'Organisation des salles : calendrier, contrats de réservation, acomptes / soldes / amendes, remboursements et suivi des charges liées à l’événement.',
  how_it_works = 'Blocage de date sur le calendrier, contrat client, encaissement des acomptes, suivi du solde et enregistrement des charges / prestations du jour J.',
  utility = 'Évite les doubles réservations et clarifie la rentabilité par événement.',
  scope_text = 'Calendrier des salles\nRéservations et contrats\nAcomptes, soldes, amendes, remboursements\nSuivi des charges / prestations\nLien caisse et facturation',
  details_text = 'Tables ERP : t_salle_fetes_paiements, t_salle_fetes_suivi_charges\nCode licence : salle_fetes\nPack Salle de Fêtes'
WHERE code = 'salle_fetes';

-- PERSONNEL (tpersonnel, paie, avances, congés)
UPDATE t_site_module_items SET
  summary = 'Employés, avances, congés et éléments de paie.',
  description = 'RH opérationnelle : fiches agents, affectations par cicursale, avances, congés et éléments de paie pour un suivi clair de la masse salariale.',
  how_it_works = 'Création des fiches personnel, suivi des absences / congés, enregistrement des avances et préparation des éléments de paie avec historique consultable.',
  utility = 'Réduit les erreurs de paie manuelle et clarifie les droits / avances par agent.',
  scope_text = 'Fiches employés et contrats\nAffectations multi-sites\nAvances et congés\nÉléments de paie\nRapports RH',
  details_text = 'Tables ERP : tpersonnel (+ paie / présence)\nCode licence : personnel\nComplément des modules métier'
WHERE code = 'personnel';

-- VEHICULES (t_vehicules_*)
UPDATE t_site_module_items SET
  summary = 'Parc, missions, commandes / livraisons et suivi flotte.',
  description = 'Suivi du parc véhicules : fiches engins, commandes / livraisons (vente ou import), missions et coûts associés pour la logistique et le commerce automobile.',
  how_it_works = 'Chaque véhicule a un historique. Vous enregistrez commandes, livraisons, missions et dépenses pour suivre disponibilité et rentabilité.',
  utility = 'Maîtrise les coûts de flotte et sécurise le suivi commercial des véhicules.',
  scope_text = 'Parc véhicules\nCommandes et livraisons\nMissions / trajets\nCoûts et disponibilités\nHistorique par engin',
  details_text = 'Tables ERP : famille t_vehicules_*\nCode licence : vehicules\nPack Véhicule\nUtile logistique, import et distribution'
WHERE code = 'vehicules';

-- POS RESTAURANT (tables, cuisine, commandes)
UPDATE t_site_module_items SET
  summary = 'Tables, commandes cuisine/bar, tickets et déstockage.',
  description = 'Point de vente restauration : prises de commande (tables / comptoir), envoi cuisine ou bar, tickets, encaissement et déstockage automatique des articles / recettes.',
  how_it_works = 'Le serveur saisit la commande, le ticket part en production, l’addition est encaissée en caisse/POS et le stock est mis à jour.',
  utility = 'Accélère le service, réduit les erreurs et contrôle les marges restaurant / bar.',
  scope_text = 'Commandes tables et comptoir\nTickets cuisine / bar\nEncaissement POS\nDéstockage et ventes articles\nRapports ventes par produit',
  details_text = 'Code licence : pos_restaurant\nLien stocks + caisse\nPack Resta-Bar / Hôtel'
WHERE code = 'pos_restaurant';

-- APPARTEMENTS (t_apartment_*, baux, folio)
UPDATE t_site_module_items SET
  summary = 'Biens, baux, loyers, folio locatif et relances.',
  description = 'Gestion immobilière : parc d’appartements / biens, baux, échéances de loyers, paiements et folio locataire. Les encaissements remontent en caisse.',
  how_it_works = 'Chaque bien a ses contrats et locataires. Les échéances génèrent le suivi des loyers ; les paiements mettent à jour soldes et historique folio.',
  utility = 'Sécurise les encaissements locatifs et simplifie le multi-biens.',
  scope_text = 'Parc de biens et baux\nÉchéances et loyers\nFolio locataire\nPaiements et relances\nRapports d’occupation',
  details_text = 'Tables ERP : t_apartment_folio (+ baux)\nCode licence : apartments\nPack Immobilier'
WHERE code = 'apartments';

-- MARKETEUR (tmarketeur_*, sessions vente, versements)
UPDATE t_site_module_items SET
  summary = 'Représentants, sessions de vente terrain et versements.',
  description = 'Suivi des marketeurs / représentants : sessions de vente, quantités, modes de paiement et versements vers la caisse centrale.',
  how_it_works = 'L’agent ouvre une session, enregistre ses ventes clients / produits, puis reverse les fonds. Les versements sont traçables jusqu’à la caisse.',
  utility = 'Structure le réseau commercial terrain et sécurise les fonds collectés.',
  scope_text = 'Fiches marketeurs\nSessions de vente terrain\nVentes par produit / client\nVersements et réconciliation\nReporting activité réseau',
  details_text = 'Tables ERP : tmarketeur_session_vente, tmarketeur_versement\nCode licence : marketeur\nLien stocks + caisse'
WHERE code = 'marketeur';

-- SUPER AGENT (multi-points, SIM, transactions)
UPDATE t_site_module_items SET
  summary = 'Réseau multi-points, SIM et performance agents.',
  description = 'Pilotage d’un réseau Super Agent : points de service, transactions, SIM et indicateurs de performance / commissions selon la configuration métier.',
  how_it_works = 'Chaque agent / point est suivi sur ses opérations. Les volumes et commissions se consolident pour la direction du réseau.',
  utility = 'Rend le réseau transparent, auditable et pilotable.',
  scope_text = 'Agents et points de service\nTransactions et volumes\nSIM / multi-points\nCommissions et performance\nHistorique par agent',
  details_text = 'Code licence : super_agent\nAdapté distribution et réseaux d’agents\nLien ventes / caisse'
WHERE code = 'super_agent';

-- TONTINE (groupes épargne)
UPDATE t_site_module_items SET
  summary = 'Groupes d’épargne, cotisations, tours et distributions.',
  description = 'Gestion de tontines / caisses collectives : membres, calendrier des tours, cotisations et distributions avec traçabilité des versements.',
  how_it_works = 'Création du groupe et du cycle, enregistrement des cotisations, attribution des tours et clôture du cycle avec historique.',
  utility = 'Professionnalise l’épargne collective et réduit les litiges.',
  scope_text = 'Groupes et membres\nCotisations et tours\nCalendrier et distributions\nSoldes et historique de cycle',
  details_text = 'Code licence : tontine\nUtile associations, mutuelles, groupes informels'
WHERE code = 'tontine';

-- EXPRESSIONS DES BESOINS
UPDATE t_site_module_items SET
  summary = 'Demandes internes, validation et suivi d’approvisionnement.',
  description = 'Formalise les besoins des services (stock, matériel, fournitures), avec circuit de validation et suivi jusqu’à traitement / livraison.',
  how_it_works = 'Un agent crée la demande, un responsable valide, puis l’achat ou le transfert est suivi jusqu’à clôture.',
  utility = 'Évite les achats improvisés et structure la chaîne interne.',
  scope_text = 'Demandes par service ou site\nCircuits de validation\nStatuts jusqu’à clôture\nLien stocks / achats',
  details_text = 'Code licence : besoins\nTraçabilité des validations\nUtile écoles, entreprises, institutions'
WHERE code = 'besoins';

-- EXPORTATIONS (lots / café / commerce extérieur)
UPDATE t_site_module_items SET
  summary = 'Dossiers export, lots et suivi logistique.',
  description = 'Organisation des exportations : dossiers, lots, statuts logistiques et documents, avec lien stocks et facturation.',
  how_it_works = 'Création du dossier export, rattachement des lots / stocks, suivi des étapes (préparation, formalités, expédition) et archivage.',
  utility = 'Sécurise la traçabilité export et réduit les pertes d’information.',
  scope_text = 'Dossiers et lots export\nStatuts logistiques\nDocuments associés\nLien stocks et facturation',
  details_text = 'Code licence : exportations\nAdapté agro, café, commerce et industrie'
WHERE code = 'exportations';

-- DÉPÔT RELAIS (tdepot_* : usine, emballages, consignes, ristournes)
INSERT INTO t_site_module_items
  (icon, name, category, code, summary, description, how_it_works, utility, scope_text, details_text, is_highlight, sort_order, is_active)
SELECT '🥤','Dépôt Relais','Opérations','depot_relais',
  'Achats usine, emballages, consignes, précommandes et ristournes.',
  'Module métier pour la distribution boissons / dépôt relais : produits et emballages, commandes fournisseurs (usine), réceptions avec contrôle d’écarts, bons gratuits, stock d’emballages, cautions, précommandes clients avec acomptes, ristournes clients et fournisseurs, et bordereaux bancaires.',
  'Vous configurez emballages et produits boissons, passez commande à l’usine, réceptionnez avec contrôle de conformité, gérez les consignes / cautions, enregistrez précommandes et acomptes clients, puis calculez et payez les ristournes selon les paliers définis.',
  'Sécurise tout le flux dépôt relais — de l’usine au client — avec consignes, acomptes et ristournes traçables.',
  'Emballages et produits boissons (marques, contenances)\nCommandes fournisseurs / usine et lignes\nRéceptions, BL usine, écarts et conformité\nBons gratuits et stock d’emballages\nCautions et mouvements d’emballage\nPrécommandes clients, acomptes et avoirs\nRistournes clients / fournisseurs (paliers, campagnes)\nBordereaux bancaires',
  'Tables ERP : tdepot_* (emballage, commande, réception, ristourne…)\nCode licence : depot_relais\nLien caisse pour acomptes et versements\nConçu pour dépôts relais et distribution boissons en RDC',
  0, 85, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM t_site_module_items WHERE code = 'depot_relais');

UPDATE t_site_module_items SET
  name = 'Dépôt Relais', category = 'Opérations', icon = '🥤',
  summary = 'Achats usine, emballages, consignes, précommandes et ristournes.',
  description = 'Module métier pour la distribution boissons / dépôt relais : produits et emballages, commandes fournisseurs (usine), réceptions avec contrôle d’écarts, bons gratuits, stock d’emballages, cautions, précommandes clients avec acomptes, ristournes clients et fournisseurs, et bordereaux bancaires.',
  how_it_works = 'Vous configurez emballages et produits boissons, passez commande à l’usine, réceptionnez avec contrôle de conformité, gérez les consignes / cautions, enregistrez précommandes et acomptes clients, puis calculez et payez les ristournes selon les paliers définis.',
  utility = 'Sécurise tout le flux dépôt relais — de l’usine au client — avec consignes, acomptes et ristournes traçables.',
  scope_text = 'Emballages et produits boissons (marques, contenances)\nCommandes fournisseurs / usine et lignes\nRéceptions, BL usine, écarts et conformité\nBons gratuits et stock d’emballages\nCautions et mouvements d’emballage\nPrécommandes clients, acomptes et avoirs\nRistournes clients / fournisseurs (paliers, campagnes)\nBordereaux bancaires',
  details_text = 'Tables ERP : tdepot_* (emballage, commande, réception, ristourne…)\nCode licence : depot_relais\nLien caisse pour acomptes et versements\nConçu pour dépôts relais et distribution boissons en RDC',
  is_active = 1, sort_order = 85
WHERE code = 'depot_relais';

-- ---------------------------------------------------------------------------
-- 5) Modules licence absents de la vitrine (INSERT optionnels)
--     Décommentez si vous voulez les afficher aussi sur le site
-- ---------------------------------------------------------------------------

INSERT INTO t_site_module_items
  (icon, name, category, code, summary, description, how_it_works, utility, scope_text, details_text, is_highlight, sort_order, is_active)
SELECT '📊','Rapports avancés','Finance','rapports',
  'Tableaux de bord, exports et pilotage multi-modules.',
  'Consolide KPI et exports depuis caisse, stocks, facturation, scolaire, hôtel, etc.',
  'Les indicateurs se calculent à partir des tables métier ; vous filtrez par période et site puis exportez.',
  'Donne une vision direction sans ouvrir chaque module.',
  'Dashboards opérationnels\nExports période / site\nIndicateurs multi-modules',
  'Code licence : rapports\nUtilisé aussi dans le CRM de suivi',
  0, 105, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM t_site_module_items WHERE code = 'rapports');

INSERT INTO t_site_module_items
  (icon, name, category, code, summary, description, how_it_works, utility, scope_text, details_text, is_highlight, sort_order, is_active)
SELECT '🛒','Précommandes','Opérations','precommandes',
  'Précommandes clients avant livraison / facturation.',
  'Capture des précommandes clients pour anticiper stock et production.',
  'Saisie de la précommande, suivi du statut, transformation en livraison / facture.',
  'Améliore la planification stock et la satisfaction client.',
  'Saisie précommandes\nStatuts et suivi\nLien stocks / facturation',
  'Code licence : precommandes',
  0, 86, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM t_site_module_items WHERE code = 'precommandes');

INSERT INTO t_site_module_items
  (icon, name, category, code, summary, description, how_it_works, utility, scope_text, details_text, is_highlight, sort_order, is_active)
SELECT '📐','Suivi Budget','Finance','budget',
  'Prévisions budgétaires et suivi des écarts.',
  'Définition des prévisions et comparaison avec les réalisations pour le pilotage financier.',
  'Saisie du budget par poste / période, comparaison aux réalisations issues des modules.',
  'Anticipe les dérives et soutient les décisions de direction.',
  'Prévisions budgétaires\nSuivi des écarts\nReporting période',
  'Code licence : budget',
  0, 106, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM t_site_module_items WHERE code = 'budget');

INSERT INTO t_site_module_items
  (icon, name, category, code, summary, description, how_it_works, utility, scope_text, details_text, is_highlight, sort_order, is_active)
SELECT '↩️','Annulations','Finance','annulations',
  'Annulations de transactions avec traçabilité.',
  'Contrôle et historisation des annulations (caisse, factures, opérations sensibles).',
  'Demande / validation d’annulation, motif, impact sur soldes et journal.',
  'Sécurise les opérations sensibles et l’audit.',
  'Annulations contrôlées\nMotifs et historique\nImpact caisse / facturation',
  'Code licence : annulations',
  0, 107, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM t_site_module_items WHERE code = 'annulations');


-- ---------------------------------------------------------------------------
-- 6) Enrichir aussi le catalogue licences (descriptions courtes produit)
-- ---------------------------------------------------------------------------
UPDATE t_licence_modules_catalog SET description = 'Encaissements USD/CDF, sessions, clôtures, reçus, journalisation' WHERE code = 'caisse';
UPDATE t_licence_modules_catalog SET description = 'Articles, dépôts, mouvements, inventaires, multi-sites' WHERE code = 'stocks';
UPDATE t_licence_modules_catalog SET description = 'Factures, proformas, validations, lien caisse / compta' WHERE code = 'facturation';
UPDATE t_licence_modules_catalog SET description = 'SYSCOHADA : journal, grand livre, bilans, exports' WHERE code = 'comptabilite';
UPDATE t_licence_modules_catalog SET description = 'Clients, crédits, créances, échéances' WHERE code = 'clientele';
UPDATE t_licence_modules_catalog SET description = 'Élèves, frais, notes, bulletins, caisse scolaire' WHERE code = 'scolaire';
UPDATE t_licence_modules_catalog SET description = 'Chambres, réservations, folio, housekeeping' WHERE code = 'hotel';
UPDATE t_licence_modules_catalog SET description = 'Calendrier, acomptes, charges, événements' WHERE code = 'salle_fetes';
UPDATE t_licence_modules_catalog SET description = 'Employés, avances, congés, éléments de paie' WHERE code = 'personnel';
UPDATE t_licence_modules_catalog SET description = 'Dashboards et exports multi-modules' WHERE code = 'rapports';
UPDATE t_licence_modules_catalog SET description = 'Parc, commandes, livraisons, missions' WHERE code = 'vehicules';
UPDATE t_licence_modules_catalog SET description = 'Tables, cuisine/bar, tickets, déstockage' WHERE code = 'pos_restaurant';
UPDATE t_licence_modules_catalog SET description = 'Biens, baux, loyers, folio locatif' WHERE code = 'apartments';
UPDATE t_licence_modules_catalog SET description = 'Représentants, sessions vente, versements' WHERE code = 'marketeur';
UPDATE t_licence_modules_catalog SET description = 'Multi-points, SIM, transactions, commissions' WHERE code = 'super_agent';
UPDATE t_licence_modules_catalog SET description = 'Groupes épargne, cotisations, tours' WHERE code = 'tontine';
UPDATE t_licence_modules_catalog SET description = 'Demandes internes et validation' WHERE code = 'besoins';
UPDATE t_licence_modules_catalog SET description = 'Dossiers export et lots' WHERE code = 'exportations';
UPDATE t_licence_modules_catalog SET description = 'Achats usine, consignes, ristournes' WHERE code = 'depot_relais';
UPDATE t_licence_modules_catalog SET description = 'Précommandes clients' WHERE code = 'precommandes';
UPDATE t_licence_modules_catalog SET description = 'Prévisions budgétaires et écarts' WHERE code = 'budget';
UPDATE t_licence_modules_catalog SET description = 'Annulations de transactions auditées' WHERE code = 'annulations';

COMMIT;

-- Vérification rapide :
-- SELECT code, name, category, LEFT(summary, 60) AS summary FROM t_site_module_items ORDER BY sort_order;
-- SELECT code, name, description FROM t_licence_modules_catalog ORDER BY sort_order, id;
