<?php
if (!defined('SYNC_SCHEMA_EMBEDDED_RUN')) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS, PATCH');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-Licence-Key, X-Database-Name, Accept, Origin, Cache-Control, Pragma');
    header('Access-Control-Expose-Headers: X-Licence-Key, X-Database-Name');
    header('Access-Control-Max-Age: 86400');
    header('Content-Type: application/json; charset=utf-8');
    require_once 'config.php';
}

/**
 * DATABASE SCHEMA SYNCHRONIZATION SCRIPT - FINAL COMPLETE VERSION
 * 
 * This script ensures EVERY SINGLE table, view, and trigger from the production dump is present.
 * It is idempotent and covers the entire eBesoins system.
 * Mode embarque (investee step3): SYNC_SCHEMA_EMBEDDED_RUN + $pdo injecte avant eval.
 */

/** @sync-schema-embedded-start */
function syncSchemaEmbeddedInstallCaisseUnifiedViewsSql(): string
{
    return <<<'SYNC_SCHEMA_CAISSE_SQL'
-- ================================================================
-- Installation vues caisse unifiee Cookkanz
-- Collations harmonisees : utf8mb4_general_ci (fix erreur #1271)
-- Base cible : inves2504808_3mulll
-- ================================================================

-- ----------------------------------------------------------------
-- Migration folios : colonnes requises par les vues caisse (legacy)
-- Schéma minimal sync_db_schema : pas de date_operation ni last_modified_*
-- ----------------------------------------------------------------
ALTER TABLE `t_hotel_folio`
  ADD COLUMN IF NOT EXISTS `date_operation` DATETIME NULL DEFAULT NULL COMMENT 'Date opération folio',
  ADD COLUMN IF NOT EXISTS `montant_paiement_cdf` DECIMAL(10,2) DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS `cicursale` VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS `user` VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS `last_modified_by` VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS `last_modified_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

UPDATE `t_hotel_folio`
SET `date_operation` = NOW()
WHERE `date_operation` IS NULL;

ALTER TABLE `t_apartment_folio`
  ADD COLUMN IF NOT EXISTS `date_operation` DATETIME NULL DEFAULT NULL COMMENT 'Date opération folio',
  ADD COLUMN IF NOT EXISTS `montant_charge_usd` DECIMAL(10,2) DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS `montant_paiement_usd` DECIMAL(10,2) DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS `montant_paiement_cdf` DECIMAL(15,2) DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS `cicursale` VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS `user` VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS `last_modified_by` VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS `last_modified_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

UPDATE `t_apartment_folio`
SET `date_operation` = NOW()
WHERE `date_operation` IS NULL;

-- Colonnes tfacure requises par la branche facturation (pj = journal comptable)
ALTER TABLE `tfacure`
  ADD COLUMN IF NOT EXISTS `pj` VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `devise` VARCHAR(10) NULL DEFAULT 'USD',
  ADD COLUMN IF NOT EXISTS `date_` DATETIME NULL DEFAULT CURRENT_TIMESTAMP;

-- ----------------------------------------------------------------
-- VUE 1 : v_entrees_caisse
-- ----------------------------------------------------------------
CREATE OR REPLACE VIEW v_entrees_caisse AS

SELECT
    o.ID_ordre,
    CONVERT(o.codeOps USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(o.pj USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    o.Date_ordre,
    CONVERT(o.Libelle USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT(o.Compte_source USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT(o.Compte_destination USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    o.Montant,
    CONVERT(o.devise USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT(o.Statut USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(o.Bureau USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    o.Date_action,
    CONVERT(o.User_action USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT(o.projet USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(o.last_modified_by USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    o.last_modified_at,
    CONVERT('livre_caisse' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM ordres_approv o
WHERE o.codeOps LIKE 'ENT-%'
   OR o.codeOps LIKE 'local_%'

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(CAST(f.codeOps AS CHAR(200)) USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(COALESCE(MAX(f.pj), '') USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    COALESCE(
      MAX(CASE WHEN f.last_modified_at >= '1980-01-01' THEN f.last_modified_at END),
      MAX(f.date_),
      TIMESTAMP(MIN(COALESCE(f.dateOps, CURDATE())), '00:00:00')
    ) AS Date_ordre,
    CONVERT(CONCAT('Facture N° ', f.codeOps) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CLIENT' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT(MAX(COALESCE(f.comptetresor, 'CAISSE')) USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    SUM((f.qte * f.pu)
        * (1 - COALESCE(f.reduction, 0) / 100)
        * (1 + COALESCE(f.tva, 0) / 100)
        * (1 - COALESCE(f.ristourne, 0) / 100)) AS Montant,
    CONVERT(
      CASE
        WHEN UPPER(TRIM(COALESCE(MAX(f.devise), ''))) = 'CDF'
             AND UPPER(TRIM(COALESCE(MAX(cic.devise), 'USD'))) <> 'CDF'
        THEN UPPER(TRIM(COALESCE(MAX(cic.devise), 'USD')))
        WHEN NULLIF(TRIM(MAX(f.devise)), '') IS NOT NULL
        THEN UPPER(TRIM(MAX(f.devise)))
        ELSE UPPER(TRIM(COALESCE(MAX(cic.devise), 'USD')))
      END
    USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(f.cicursale USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    COALESCE(
      MAX(CASE WHEN f.last_modified_at >= '1980-01-01' THEN f.last_modified_at END),
      MAX(f.date_),
      TIMESTAMP(MIN(COALESCE(f.dateOps, CURDATE())), '00:00:00')
    ) AS Date_action,
    CONVERT(MAX(f.user) USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT(f.cicursale USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(MAX(COALESCE(f.last_modified_by, f.user)) USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(
      MAX(CASE WHEN f.last_modified_at >= '1980-01-01' THEN f.last_modified_at END),
      MAX(f.date_),
      NOW()
    ) AS last_modified_at,
    CONVERT('facturation' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM tfacure f
LEFT JOIN tcicursale cic
  ON UPPER(TRIM(cic.designation)) = UPPER(TRIM(f.cicursale))
WHERE LOWER(TRIM(f.paiemet)) IN ('cash', 'caisse', 'espèces', 'especes', 'espèce')
  AND LOWER(TRIM(COALESCE(f.validation, ''))) IN ('valider', 'validee', 'oui', 'valide')
GROUP BY f.codeOps, f.cicursale

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(p.code_paiement USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(p.numero_recu USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    p.date_paiement AS Date_ordre,
    CONVERT(COALESCE(NULLIF(TRIM(p.notes), ''), CONCAT('Paiement salle ', p.code_paiement)) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CLIENT' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    CASE
        WHEN UPPER(COALESCE(p.devise, 'USD')) = 'CDF' THEN COALESCE(p.montant_cdf, 0)
        ELSE COALESCE(p.montant_usd, 0)
    END AS Montant,
    CONVERT(UPPER(COALESCE(p.devise, 'USD')) USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(p.cicursale USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    p.date_paiement AS Date_action,
    CONVERT(p.user USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('SALLE DE FETES' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(COALESCE(p.last_modified_by, p.user) USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(p.last_modified_at, p.date_paiement) AS last_modified_at,
    CONVERT('salle_fetes' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM t_salle_fetes_paiements p
WHERE p.type_paiement IN ('avance', 'acompte', 'solde', 'amende')
  AND LOWER(COALESCE(p.mode_paiement, 'cash')) NOT IN ('credit', 'crédit')

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(pc.codeOps USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(pc.reference USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    pc.date_paiement AS Date_ordre,
    CONVERT(CONCAT('Paiement crédit ', pc.nom_beneficiaire) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CLIENT' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    pc.montant_paye AS Montant,
    CONVERT(UPPER(COALESCE(pc.devise, 'USD')) USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(pc.cicursale USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    pc.date_paiement AS Date_action,
    CONVERT(pc.user USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT(pc.cicursale USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(pc.last_modified_by USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    pc.last_modified_at,
    CONVERT('credit_client' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM tpaiement_credit pc
WHERE pc.type_credit = 'client'
  AND COALESCE(pc.annule, 0) = 0
  AND LOWER(COALESCE(pc.mode_paiement, 'cash')) = 'cash'

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(CONCAT('hotel_', hf.code_folio) USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(hf.code_folio USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    COALESCE(hf.date_operation, NOW()) AS Date_ordre,
    CONVERT(COALESCE(hf.designation, CONCAT('Paiement hôtel ', hf.code_folio)) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CLIENT' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    hf.montant_paiement_usd AS Montant,
    CONVERT('USD' USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(COALESCE(hf.cicursale, '') USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    COALESCE(hf.date_operation, NOW()) AS Date_action,
    CONVERT(COALESCE(hf.user, 'admin') USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('HOTEL' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(COALESCE(hf.last_modified_by, hf.user) USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(hf.last_modified_at, NOW()) AS last_modified_at,
    CONVERT('hotel' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM t_hotel_folio hf
WHERE hf.type_operation = 'paiement'
  AND COALESCE(hf.montant_paiement_usd, 0) > 0

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(CONCAT('hotel_cdf_', hf.code_folio) USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(hf.code_folio USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    COALESCE(hf.date_operation, NOW()) AS Date_ordre,
    CONVERT(COALESCE(hf.designation, CONCAT('Paiement hôtel CDF ', hf.code_folio)) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CLIENT' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    hf.montant_paiement_cdf AS Montant,
    CONVERT('CDF' USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(COALESCE(hf.cicursale, '') USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    COALESCE(hf.date_operation, NOW()) AS Date_action,
    CONVERT(COALESCE(hf.user, 'admin') USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('HOTEL' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(COALESCE(hf.last_modified_by, hf.user) USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(hf.last_modified_at, NOW()) AS last_modified_at,
    CONVERT('hotel' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM t_hotel_folio hf
WHERE hf.type_operation = 'paiement'
  AND COALESCE(hf.montant_paiement_cdf, 0) > 0

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(CONCAT('appart_', af.code_folio) USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(af.code_folio USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    COALESCE(af.date_operation, NOW()) AS Date_ordre,
    CONVERT(CONCAT('Paiement appartement ', af.code_folio) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CLIENT' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    af.montant_paiement_usd AS Montant,
    CONVERT('USD' USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(COALESCE(af.cicursale, '') USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    COALESCE(af.date_operation, NOW()) AS Date_action,
    CONVERT(COALESCE(af.user, 'admin') USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('APPARTEMENT' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(COALESCE(af.last_modified_by, af.user) USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(af.last_modified_at, NOW()) AS last_modified_at,
    CONVERT('apartment' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM t_apartment_folio af
WHERE af.type_operation = 'paiement'
  AND COALESCE(af.montant_paiement_usd, 0) > 0

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(CONCAT('appart_cdf_', af.code_folio) USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(af.code_folio USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    COALESCE(af.date_operation, NOW()) AS Date_ordre,
    CONVERT(CONCAT('Paiement appartement CDF ', af.code_folio) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CLIENT' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    af.montant_paiement_cdf AS Montant,
    CONVERT('CDF' USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(COALESCE(af.cicursale, '') USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    COALESCE(af.date_operation, NOW()) AS Date_action,
    CONVERT(COALESCE(af.user, 'admin') USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('APPARTEMENT' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(COALESCE(af.last_modified_by, af.user) USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(af.last_modified_at, NOW()) AS last_modified_at,
    CONVERT('apartment' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM t_apartment_folio af
WHERE af.type_operation = 'paiement'
  AND COALESCE(af.montant_paiement_cdf, 0) > 0

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(CONCAT('mkt_', mv.uuid) USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(mv.uuid USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    mv.date_versement AS Date_ordre,
    CONVERT(COALESCE(NULLIF(TRIM(mv.observations), ''), CONCAT('Versement marketeur ', mv.code_marketeur)) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT(CONCAT('MARKETEUR:', mv.code_marketeur) USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    mv.montant AS Montant,
    CONVERT(UPPER(COALESCE(mv.devise, 'USD')) USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(mv.cicursale USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    mv.date_versement AS Date_action,
    CONVERT(mv.created_by USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('MARKETEUR' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(mv.created_by USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(mv.last_modified_at, mv.date_versement) AS last_modified_at,
    CONVERT('marketeur' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM tmarketeur_versement mv
WHERE COALESCE(mv.montant, 0) > 0
  AND LOWER(COALESCE(mv.mode_paiement, 'cash')) = 'cash'

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(r.code_ops USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(r.parent_code_ops USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    r.date_remboursement AS Date_ordre,
    CONVERT(CONCAT('Remboursement ', r.type, ' ', COALESCE(CONCAT(p.nom, ' ', IFNULL(p.prenom, '')), r.code_agent)) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT(CONCAT('PERSONNEL:', r.code_agent) USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    r.montant AS Montant,
    CONVERT(UPPER(COALESCE(r.devise, 'USD')) USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(r.cicursale USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    r.date_remboursement AS Date_action,
    CONVERT(COALESCE(r.user, 'admin') USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('PERSONNEL' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(COALESCE(r.last_modified_by, r.user) USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(r.last_modified_at, r.date_remboursement) AS last_modified_at,
    CONVERT('personnel' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM t_personnel_remboursement r
LEFT JOIN t_personnel p ON r.code_agent = p.code
WHERE r.mode = 'cash'
  AND COALESCE(r.statut, 'actif') <> 'annule'
  AND r.type IN ('avance', 'emprunt')

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(a.code_acompte USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(COALESCE(a.numero_bordereau, a.reference_externe, '') USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    a.date_versement AS Date_ordre,
    CONVERT(
      CONCAT(
        'Acompte précommande ', a.code_precommande,
        IF(
          COALESCE(NULLIF(TRIM(p.nom_client), ''), NULLIF(TRIM(a.code_client), '')) IS NOT NULL,
          CONCAT(
            ' — ',
            COALESCE(NULLIF(TRIM(p.nom_client), ''), NULLIF(TRIM(a.code_client), ''))
          ),
          ''
        ),
        IF(p.observations IS NOT NULL AND TRIM(p.observations) <> '', CONCAT(' — ', p.observations), '')
      ) USING utf8mb4
    ) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CLIENT' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT(COALESCE(NULLIF(TRIM(cic.caisse), ''), '571000') USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    a.montant AS Montant,
    CONVERT('USD' USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(a.cicursale USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    a.date_versement AS Date_action,
    CONVERT(a.user USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('DEPOT RELAIS' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(COALESCE(a.last_modified_by, a.user) USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(a.last_modified_at, a.date_versement) AS last_modified_at,
    CONVERT('depot_precommandes_cash' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM tdepot_precommande_acompte a
LEFT JOIN tdepot_precommande_client p ON p.code_precommande = a.code_precommande
LEFT JOIN tcicursale cic ON UPPER(TRIM(cic.designation)) = UPPER(TRIM(a.cicursale))
WHERE COALESCE(a.montant, 0) > 0
  AND COALESCE(a.statut, 'valide') <> 'annule'
  AND LOWER(COALESCE(a.mode_paiement, 'cash')) NOT IN ('virement', 'banque');

-- ----------------------------------------------------------------
-- VUE 1b : v_entrees_banque (virements — hors livre de caisse physique)
-- ----------------------------------------------------------------
CREATE OR REPLACE VIEW v_entrees_banque AS

SELECT
    NULL AS ID_ordre,
    CONVERT(a.code_acompte USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(COALESCE(a.numero_bordereau, a.reference_externe, '') USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    a.date_versement AS Date_ordre,
    CONVERT(
      CONCAT(
        'Acompte précommande ', a.code_precommande,
        ' (virement ', COALESCE(a.numero_bordereau, ''), ' — ', COALESCE(a.banque, ''), ')',
        IF(
          COALESCE(NULLIF(TRIM(p.nom_client), ''), NULLIF(TRIM(a.code_client), '')) IS NOT NULL,
          CONCAT(
            ' — ',
            COALESCE(NULLIF(TRIM(p.nom_client), ''), NULLIF(TRIM(a.code_client), ''))
          ),
          ''
        ),
        IF(p.observations IS NOT NULL AND TRIM(p.observations) <> '', CONCAT(' — ', p.observations), '')
      ) USING utf8mb4
    ) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CLIENT' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT(COALESCE(NULLIF(TRIM(a.code_compte_banque), ''), '521000') USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    a.montant AS Montant,
    CONVERT('USD' USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(a.cicursale USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    a.date_versement AS Date_action,
    CONVERT(a.user USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('DEPOT RELAIS' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(COALESCE(a.last_modified_by, a.user) USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(a.last_modified_at, a.date_versement) AS last_modified_at,
    CONVERT('depot_precommandes_banque' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM tdepot_precommande_acompte a
LEFT JOIN tdepot_precommande_client p ON p.code_precommande = a.code_precommande
WHERE COALESCE(a.montant, 0) > 0
  AND COALESCE(a.statut, 'valide') <> 'annule'
  AND LOWER(COALESCE(a.mode_paiement, '')) IN ('virement', 'banque');

-- ----------------------------------------------------------------
-- VUE 2 : v_sorties_caisse
-- ----------------------------------------------------------------
CREATE OR REPLACE VIEW v_sorties_caisse AS

SELECT
    o.ID_ordre,
    CONVERT(o.codeOps USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(o.pj USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    o.Date_ordre,
    CONVERT(o.Libelle USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT(o.Compte_source USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT(o.Compte_destination USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    o.Montant,
    CONVERT(o.devise USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT(o.Statut USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(o.Bureau USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    o.Date_action,
    CONVERT(o.User_action USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT(o.projet USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(o.last_modified_by USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    o.last_modified_at,
    CONVERT('livre_caisse' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM ordres_paiement o
WHERE o.codeOps LIKE 'SOR-%'
   OR o.codeOps LIKE 'local_%'

UNION ALL

SELECT
    o.ID_ordre,
    CONVERT(o.codeOps USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(o.pj USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    o.Date_ordre,
    CONVERT(o.Libelle USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT(o.Compte_source USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT(o.Compte_destination USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    o.Montant,
    CONVERT(o.devise USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT(o.Statut USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(o.Bureau USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    o.Date_action,
    CONVERT(o.User_action USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT(o.projet USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(o.last_modified_by USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    o.last_modified_at,
    CONVERT('besoins' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM ordres_paiement o
WHERE o.codeOps NOT LIKE 'SOR-%'
  AND o.codeOps NOT LIKE 'local_%'
  AND o.codeOps NOT LIKE 'refund_%'
  AND o.codeOps NOT LIKE 'charge_%'
  AND o.codeOps NOT LIKE 'hotel_refund_%'

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(CONCAT('refund_salle_', p.code_paiement) USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(p.numero_recu USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    p.date_paiement AS Date_ordre,
    CONVERT(COALESCE(p.notes, CONCAT('Remboursement salle ', p.code_paiement)) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT('CLIENT' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    CASE
        WHEN UPPER(COALESCE(p.devise, 'USD')) = 'CDF' THEN COALESCE(p.montant_cdf, 0)
        ELSE COALESCE(p.montant_usd, 0)
    END AS Montant,
    CONVERT(UPPER(COALESCE(p.devise, 'USD')) USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(p.cicursale USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    p.date_paiement AS Date_action,
    CONVERT(p.user USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('SALLE DE FETES' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(COALESCE(p.last_modified_by, p.user) USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(p.last_modified_at, p.date_paiement) AS last_modified_at,
    CONVERT('salle_fetes' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM t_salle_fetes_paiements p
WHERE p.type_paiement = 'remboursement'

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(CONCAT('charge_salle_', c.code_charge) USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(c.code_charge USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    COALESCE(c.date_charge, NOW()) AS Date_ordre,
    CONVERT(COALESCE(c.designation, CONCAT('Charge salle ', c.code_charge)) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT('601' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    COALESCE(c.montant_usd, 0) AS Montant,
    CONVERT('USD' USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(c.cicursale USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    COALESCE(c.date_charge, NOW()) AS Date_action,
    CONVERT(COALESCE(c.user, 'admin') USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('SALLE DE FETES' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(COALESCE(c.last_modified_by, c.user) USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(c.last_modified_at, NOW()) AS last_modified_at,
    CONVERT('salle_fetes' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM t_salle_fetes_suivi_charges c
WHERE COALESCE(c.montant_usd, 0) > 0

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(pc.codeOps USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(pc.reference USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    pc.date_paiement AS Date_ordre,
    CONVERT(CONCAT('Paiement fournisseur ', pc.nom_beneficiaire) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT('401' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    pc.montant_paye AS Montant,
    CONVERT(UPPER(COALESCE(pc.devise, 'USD')) USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(pc.cicursale USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    pc.date_paiement AS Date_action,
    CONVERT(pc.user USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT(pc.cicursale USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(pc.last_modified_by USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    pc.last_modified_at,
    CONVERT('credit_fournisseur' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM tpaiement_credit pc
WHERE pc.type_credit = 'fournisseur'
  AND COALESCE(pc.annule, 0) = 0

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(CONCAT('hotel_refund_', hf.code_folio) USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(hf.code_folio USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    COALESCE(hf.date_operation, NOW()) AS Date_ordre,
    CONVERT(COALESCE(hf.designation, 'Remboursement hôtel') USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT('CLIENT' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    ABS(hf.montant_paiement_usd) AS Montant,
    CONVERT('USD' USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(COALESCE(hf.cicursale, '') USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    COALESCE(hf.date_operation, NOW()) AS Date_action,
    CONVERT(COALESCE(hf.user, 'admin') USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('HOTEL' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(COALESCE(hf.last_modified_by, hf.user) USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(hf.last_modified_at, NOW()) AS last_modified_at,
    CONVERT('hotel' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM t_hotel_folio hf
WHERE hf.type_operation IN ('remboursement', 'ajustement')
  AND COALESCE(hf.montant_paiement_usd, 0) <> 0

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(CONCAT('refund_appart_', af.code_folio) USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(af.code_folio USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    COALESCE(af.date_operation, NOW()) AS Date_ordre,
    CONVERT(CONCAT('Remboursement appartement ', af.code_folio) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT('CLIENT' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    ABS(af.montant_charge_usd) AS Montant,
    CONVERT('USD' USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(COALESCE(af.cicursale, '') USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    COALESCE(af.date_operation, NOW()) AS Date_action,
    CONVERT(COALESCE(af.user, 'admin') USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('APPARTEMENT' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(COALESCE(af.last_modified_by, af.user) USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(af.last_modified_at, NOW()) AS last_modified_at,
    CONVERT('apartment' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM t_apartment_folio af
WHERE af.type_operation = 'remboursement_garantie'
  AND COALESCE(af.montant_charge_usd, 0) <> 0

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(CONCAT('personnel_avance_', a.codeOps) USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(a.codeOps USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    COALESCE(a.date_avance, NOW()) AS Date_ordre,
    CONVERT(CONCAT('Avance salaire ', COALESCE(CONCAT(p.nom, ' ', IFNULL(p.prenom, '')), a.code_agent)) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT(CONCAT('PERSONNEL:', a.code_agent) USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    a.montant AS Montant,
    CONVERT(UPPER(COALESCE(a.devise, 'USD')) USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(COALESCE(a.cicursale, '') USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    COALESCE(a.date_avance, NOW()) AS Date_action,
    CONVERT(COALESCE(a.user, 'admin') USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('PERSONNEL' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(COALESCE(a.user, 'admin') USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(a.last_modified_at, a.date_avance, NOW()) AS last_modified_at,
    CONVERT('personnel' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM t_avance a
LEFT JOIN t_personnel p ON a.code_agent = p.code
WHERE a.statut <> 'annulee'

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(CONCAT('personnel_emprunt_', e.code_ops) USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(e.code_ops USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    COALESCE(e.date_emprunt, NOW()) AS Date_ordre,
    CONVERT(CONCAT('Emprunt personnel ', COALESCE(CONCAT(p.nom, ' ', IFNULL(p.prenom, '')), e.code_agent)) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT(CONCAT('PERSONNEL:', e.code_agent) USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    e.montant_principal AS Montant,
    CONVERT(UPPER(COALESCE(e.devise, 'USD')) USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(COALESCE(e.cicursale, '') USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    COALESCE(e.date_emprunt, NOW()) AS Date_action,
    CONVERT(COALESCE(e.user, 'admin') USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('PERSONNEL' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(COALESCE(e.user, 'admin') USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(e.last_modified_at, e.date_emprunt, NOW()) AS last_modified_at,
    CONVERT('personnel' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM t_emprunt e
LEFT JOIN t_personnel p ON e.code_agent = p.code
WHERE e.statut NOT IN ('annule', 'annulee')

UNION ALL

SELECT
    NULL AS ID_ordre,
    CONVERT(CONCAT('personnel_credit_', f.codeOps) USING utf8mb4) COLLATE utf8mb4_general_ci AS codeOps,
    CONVERT(f.codeOps USING utf8mb4) COLLATE utf8mb4_general_ci AS pj,
    COALESCE(f.dateOps, NOW()) AS Date_ordre,
    CONVERT(CONCAT('Crédit salaire ', COALESCE(NULLIF(TRIM(f.nom_beneficiaire), ''), f.code_beneficiaire)) USING utf8mb4) COLLATE utf8mb4_general_ci AS Libelle,
    CONVERT('CAISSE' USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_source,
    CONVERT(CONCAT('PERSONNEL:', f.code_beneficiaire) USING utf8mb4) COLLATE utf8mb4_general_ci AS Compte_destination,
    f.montant_facture AS Montant,
    CONVERT(UPPER(COALESCE(f.devise, 'USD')) USING utf8mb4) COLLATE utf8mb4_general_ci AS devise,
    CONVERT('Traitee' USING utf8mb4) COLLATE utf8mb4_general_ci AS Statut,
    CONVERT(f.cicursale USING utf8mb4) COLLATE utf8mb4_general_ci AS Bureau,
    COALESCE(f.dateOps, NOW()) AS Date_action,
    CONVERT(COALESCE(f.user, 'admin') USING utf8mb4) COLLATE utf8mb4_general_ci AS User_action,
    CONVERT('PERSONNEL' USING utf8mb4) COLLATE utf8mb4_general_ci AS projet,
    CONVERT(COALESCE(f.last_modified_by, f.user, 'admin') USING utf8mb4) COLLATE utf8mb4_general_ci AS last_modified_by,
    COALESCE(f.last_modified_at, f.dateOps, NOW()) AS last_modified_at,
    CONVERT('personnel' USING utf8mb4) COLLATE utf8mb4_general_ci AS origine
FROM tfacture_credit f
WHERE f.type_credit = 'agent'
  AND COALESCE(f.annule, 0) = 0
  AND COALESCE(f.montant_facture, 0) > 0;

-- Verification
SELECT 'v_entrees_caisse' AS vue, COUNT(*) AS nb_lignes FROM v_entrees_caisse;
SELECT 'v_sorties_caisse' AS vue, COUNT(*) AS nb_lignes FROM v_sorties_caisse;
SYNC_SCHEMA_CAISSE_SQL;
}

function syncSchemaEmbeddedCleanupCaisseDoublonsDeletes(): array
{
    return [        "DELETE o FROM ordres_approv o\nWHERE o.codeOps NOT LIKE 'ENT-%'\n  AND o.codeOps NOT LIKE 'local_%'\n  AND EXISTS (\n    SELECT 1 FROM tfacure f\n    WHERE CONVERT(f.codeOps USING utf8mb4) COLLATE utf8mb4_general_ci\n        = CONVERT(o.codeOps USING utf8mb4) COLLATE utf8mb4_general_ci\n      AND LOWER(TRIM(f.paiemet)) IN ('cash', 'caisse', 'espèces', 'especes', 'espèce')\n      AND LOWER(TRIM(COALESCE(f.validation, ''))) IN ('valider', 'validee', 'oui', 'valide')\n  )",
        "DELETE o FROM ordres_approv o\nWHERE EXISTS (\n    SELECT 1 FROM t_salle_fetes_paiements p\n    WHERE CONVERT(p.code_paiement USING utf8mb4) COLLATE utf8mb4_general_ci\n        = CONVERT(o.codeOps USING utf8mb4) COLLATE utf8mb4_general_ci\n      AND p.type_paiement IN ('acompte', 'solde', 'amende')\n  )",
        "DELETE o FROM ordres_approv o\nWHERE EXISTS (\n    SELECT 1 FROM tpaiement_credit pc\n    WHERE CONVERT(pc.codeOps USING utf8mb4) COLLATE utf8mb4_general_ci\n        = CONVERT(o.codeOps USING utf8mb4) COLLATE utf8mb4_general_ci\n      AND pc.type_credit = 'client'\n      AND COALESCE(pc.annule, 0) = 0\n  )",
        "DELETE FROM ordres_approv WHERE codeOps LIKE 'hotel_%' OR codeOps LIKE 'hotel_cdf_%'",
        "DELETE FROM ordres_approv WHERE codeOps LIKE 'appart_%' OR codeOps LIKE 'appart_cdf_%'",
        "DELETE FROM ordres_approv WHERE codeOps LIKE 'mkt_%'",
        "DELETE o FROM ordres_paiement o\nWHERE EXISTS (\n    SELECT 1 FROM t_salle_fetes_paiements p\n    WHERE CONCAT('refund_salle_', p.code_paiement) = o.codeOps\n      AND p.type_paiement = 'remboursement'\n  )",
        "DELETE o FROM ordres_paiement o\nWHERE EXISTS (\n    SELECT 1 FROM t_salle_fetes_suivi_charges c\n    WHERE CONCAT('charge_salle_', c.code_charge) = o.codeOps\n  )",
        "DELETE o FROM ordres_paiement o\nWHERE EXISTS (\n    SELECT 1 FROM tpaiement_credit pc\n    WHERE CONVERT(pc.codeOps USING utf8mb4) COLLATE utf8mb4_general_ci\n        = CONVERT(o.codeOps USING utf8mb4) COLLATE utf8mb4_general_ci\n      AND pc.type_credit = 'fournisseur'\n      AND COALESCE(pc.annule, 0) = 0\n  )",
        "DELETE FROM ordres_paiement WHERE codeOps LIKE 'hotel_refund_%'",
        "DELETE FROM ordres_paiement WHERE codeOps LIKE 'refund_appart_%' OR codeOps LIKE 'refund_appart_cdf_%'",    ];
}
function syncSchemaGetScolaireModuleTables(): array
{
    $syncMeta = [
    'uuid' => 'VARCHAR(36) UNIQUE',
    'synchro' => 'TINYINT(1) DEFAULT 0',
    'last_modified_by' => "VARCHAR(255) DEFAULT ''",
    'last_modified_at' => "DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    'cicursale' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'user' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'exercice' => "VARCHAR(50) NOT NULL DEFAULT ''",
    'date_' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
];
$base = fn(array $cols) => array_merge(['id' => 'INT AUTO_INCREMENT PRIMARY KEY'], $cols, $syncMeta);
return [
    'School Management' => [
        't_scolaire_etablissement' => ['columns' => $base(['code_cicursale' => 'VARCHAR(100) NOT NULL UNIQUE', 'nom_officiel' => 'VARCHAR(300) NOT NULL', 'sigle' => 'VARCHAR(50)', 'code_sernie' => 'VARCHAR(23)', 'cycles_actifs' => "VARCHAR(200) DEFAULT 'maternelle,primaire,tronc_commun,humanites'", 'mode_encaissement' => "VARCHAR(30) DEFAULT 'les_deux'", 'systeme_notation' => "VARCHAR(30) DEFAULT 'sur_20'", 'seuil_reussite' => 'DECIMAL(5,2) DEFAULT 10.00', 'periodicite_frais' => "VARCHAR(30) DEFAULT 'trimestriel'", 'annee_courante_uuid' => 'VARCHAR(36)', 'header_ligne1' => 'VARCHAR(300)', 'header_ligne2' => 'VARCHAR(300)', 'adresse' => 'TEXT', 'telephone' => 'VARCHAR(100)', 'email' => 'VARCHAR(150)', 'logo_path' => 'TEXT'])],
        't_scolaire_annee' => ['columns' => $base(['code_annee' => 'VARCHAR(30) NOT NULL UNIQUE', 'libelle' => 'VARCHAR(100) NOT NULL', 'date_debut' => 'DATE', 'date_fin' => 'DATE', 'statut' => "VARCHAR(20) DEFAULT 'ouverte'", 'est_active' => 'TINYINT(1) DEFAULT 0'])],
        't_scolaire_niveau' => ['columns' => $base(['code_niveau' => 'VARCHAR(50) NOT NULL UNIQUE', 'libelle' => 'VARCHAR(100) NOT NULL', 'cycle' => "VARCHAR(20) DEFAULT 'primaire'", 'ordre' => 'INT DEFAULT 0', 'examen' => 'VARCHAR(30)', 'actif' => 'TINYINT(1) DEFAULT 1'])],
        't_scolaire_classe' => ['columns' => $base(['code_classe' => 'VARCHAR(50) NOT NULL UNIQUE', 'libelle' => 'VARCHAR(100) NOT NULL', 'code_niveau' => 'VARCHAR(50) NOT NULL', 'annee_uuid' => 'VARCHAR(36)', 'section' => 'VARCHAR(100)', 'effectif_max' => 'INT DEFAULT 40', 'code_salle_defaut' => 'VARCHAR(50)', 'titulaire_uuid' => 'VARCHAR(36)', 'actif' => 'TINYINT(1) DEFAULT 1'])],
        't_scolaire_section' => ['columns' => $base(['code_section' => 'VARCHAR(50) NOT NULL UNIQUE', 'libelle' => 'VARCHAR(100) NOT NULL', 'cycle' => "VARCHAR(20) DEFAULT 'humanites'", 'ordre' => 'INT DEFAULT 0', 'actif' => 'TINYINT(1) DEFAULT 1'])],
        't_scolaire_sous_classe' => ['columns' => $base(['code_sous_classe' => 'VARCHAR(50) NOT NULL UNIQUE', 'libelle' => 'VARCHAR(100) NOT NULL', 'description' => 'TEXT', 'coefficient_frais' => 'DECIMAL(5,2) DEFAULT 1.00', 'mode_prorata' => "VARCHAR(30) DEFAULT 'aucun'", 'couleur' => 'BIGINT DEFAULT 4283215696', 'ordre' => 'INT DEFAULT 0', 'actif' => 'TINYINT(1) DEFAULT 1'])],
        't_scolaire_salle' => ['columns' => $base(['code_salle' => 'VARCHAR(50) NOT NULL UNIQUE', 'designation' => 'VARCHAR(200) NOT NULL', 'capacite' => 'INT DEFAULT 30', 'actif' => 'TINYINT(1) DEFAULT 1'])],
        't_scolaire_matiere' => ['columns' => $base(['code_matiere' => 'VARCHAR(50) NOT NULL UNIQUE', 'designation' => 'VARCHAR(200) NOT NULL', 'cycle' => 'VARCHAR(20)', 'actif' => 'TINYINT(1) DEFAULT 1'])],
        't_scolaire_matiere_niveau' => ['columns' => $base(['code_matiere' => 'VARCHAR(50) NOT NULL', 'code_niveau' => 'VARCHAR(50) NOT NULL', 'coefficient' => 'DECIMAL(5,2) DEFAULT 1.00'])],
        't_scolaire_periode' => ['columns' => $base(['code_periode' => 'VARCHAR(50) NOT NULL UNIQUE', 'libelle' => 'VARCHAR(100) NOT NULL', 'type_periode' => "VARCHAR(30) DEFAULT 'trimestre'", 'annee_uuid' => 'VARCHAR(36)', 'ordre' => 'INT DEFAULT 1', 'date_debut' => 'DATE', 'date_fin' => 'DATE'])],
        't_scolaire_eleve' => ['columns' => $base(['matricule' => 'VARCHAR(50) NOT NULL UNIQUE', 'nom' => 'VARCHAR(100) NOT NULL', 'postnom' => 'VARCHAR(100)', 'prenom' => 'VARCHAR(100) NOT NULL', 'sexe' => 'VARCHAR(10)', 'date_naissance' => 'DATE', 'lieu_naissance' => 'VARCHAR(150)', 'adresse' => 'TEXT', 'photo_path' => 'TEXT', 'qr_code' => 'VARCHAR(100)', 'statut' => "VARCHAR(20) DEFAULT 'actif'"])],
        't_scolaire_tuteur' => ['columns' => $base(['code_tuteur' => 'VARCHAR(50) NOT NULL UNIQUE', 'nom_complet' => 'VARCHAR(200) NOT NULL', 'telephone' => 'VARCHAR(50)', 'email' => 'VARCHAR(150)', 'adresse' => 'TEXT', 'lien_parente' => 'VARCHAR(50)'])],
        't_scolaire_eleve_tuteur' => ['columns' => $base(['eleve_uuid' => 'VARCHAR(36) NOT NULL', 'tuteur_uuid' => 'VARCHAR(36) NOT NULL', 'est_principal' => 'TINYINT(1) DEFAULT 0'])],
        't_scolaire_inscription' => ['columns' => $base(['code_inscription' => 'VARCHAR(50) NOT NULL UNIQUE', 'eleve_uuid' => 'VARCHAR(36) NOT NULL', 'annee_uuid' => 'VARCHAR(36) NOT NULL', 'classe_uuid' => 'VARCHAR(36)', 'sous_classe_uuid' => 'VARCHAR(36)', 'type_inscription' => "VARCHAR(30) DEFAULT 'inscription'", 'statut' => "VARCHAR(30) DEFAULT 'confirmee'", 'date_inscription' => 'DATETIME NOT NULL', 'date_confirmation' => 'DATETIME', 'frais_generes' => 'TINYINT(1) DEFAULT 0', 'observations' => 'TEXT'])],
        't_scolaire_inscription_historique' => ['columns' => $base(['inscription_uuid' => 'VARCHAR(36) NOT NULL', 'ancienne_classe_uuid' => 'VARCHAR(36)', 'nouvelle_classe_uuid' => 'VARCHAR(36)', 'date_changement' => 'DATETIME NOT NULL'])],
        't_scolaire_frais_type' => ['columns' => $base(['code_type' => 'VARCHAR(50) NOT NULL UNIQUE', 'designation' => 'VARCHAR(200) NOT NULL', 'categorie' => "VARCHAR(30) DEFAULT 'scolarite'", 'periodicite' => "VARCHAR(30) DEFAULT 'trimestriel'", 'actif' => 'TINYINT(1) DEFAULT 1'])],
        't_scolaire_frais_tarif' => ['columns' => $base(['code_tarif' => 'VARCHAR(50) NOT NULL UNIQUE', 'code_type' => 'VARCHAR(50) NOT NULL', 'code_niveau' => 'VARCHAR(50)', 'code_cycle' => 'VARCHAR(30)', 'code_classe' => 'VARCHAR(50)', 'annee_uuid' => 'VARCHAR(36)', 'code_sous_classe' => 'VARCHAR(50)', 'montant' => 'DECIMAL(15,2) DEFAULT 0.00', 'devise' => "VARCHAR(10) DEFAULT 'USD'", 'actif' => 'TINYINT(1) DEFAULT 1'])],
        't_scolaire_bourse' => ['columns' => $base(['code_bourse' => 'VARCHAR(50) NOT NULL UNIQUE', 'eleve_uuid' => 'VARCHAR(36) NOT NULL', 'type_reduction' => "VARCHAR(20) DEFAULT 'pourcentage'", 'valeur' => 'DECIMAL(15,2) DEFAULT 0.00', 'actif' => 'TINYINT(1) DEFAULT 1'])],
        't_scolaire_compte_eleve' => ['columns' => $base(['eleve_uuid' => 'VARCHAR(36) NOT NULL', 'annee_uuid' => 'VARCHAR(36) NOT NULL', 'solde_du' => 'DECIMAL(15,2) DEFAULT 0.00', 'solde_paye' => 'DECIMAL(15,2) DEFAULT 0.00'])],
        't_scolaire_echeance' => ['columns' => $base(['code_echeance' => 'VARCHAR(50) NOT NULL UNIQUE', 'eleve_uuid' => 'VARCHAR(36) NOT NULL', 'inscription_uuid' => 'VARCHAR(36)', 'code_type_frais' => 'VARCHAR(50) NOT NULL', 'libelle' => 'VARCHAR(200) NOT NULL', 'montant_du' => 'DECIMAL(15,2) DEFAULT 0.00', 'montant_paye' => 'DECIMAL(15,2) DEFAULT 0.00', 'date_echeance' => 'DATETIME', 'periode_uuid' => 'VARCHAR(36)', 'statut' => "VARCHAR(20) DEFAULT 'impaye'"])],
        't_scolaire_paiement' => ['columns' => $base(['code_paiement' => 'VARCHAR(50) NOT NULL UNIQUE', 'eleve_uuid' => 'VARCHAR(36) NOT NULL', 'montant' => 'DECIMAL(15,2) DEFAULT 0.00', 'devise' => "VARCHAR(10) DEFAULT 'USD'", 'mode_paiement' => "VARCHAR(30) DEFAULT 'especes'", 'reference_recu' => 'VARCHAR(80)', 'date_paiement' => 'DATETIME NOT NULL', 'echeances_json' => 'TEXT', 'caisse_uuid' => 'VARCHAR(36)', 'tresorerie_uuid' => 'VARCHAR(36)', 'journalise' => 'TINYINT(1) DEFAULT 0', 'observations' => 'TEXT', 'statut' => "VARCHAR(20) DEFAULT 'valide'"])],
        't_scolaire_tresorerie_mouvement' => ['columns' => $base(['code_mouvement' => 'VARCHAR(50) NOT NULL UNIQUE', 'type_mouvement' => "VARCHAR(20) DEFAULT 'entree'", 'montant' => 'DECIMAL(15,2) DEFAULT 0.00', 'devise' => "VARCHAR(10) DEFAULT 'USD'", 'libelle' => 'VARCHAR(300) NOT NULL', 'source_module' => "VARCHAR(30) DEFAULT 'scolaire'", 'reference_paiement_uuid' => 'VARCHAR(36)'])],
        't_scolaire_billettage' => ['columns' => $base(['code_billettage' => 'VARCHAR(80) NOT NULL UNIQUE', 'date_jour' => 'DATE NOT NULL', 'nb_recus' => 'INT DEFAULT 0', 'total_montant' => 'DECIMAL(15,2) DEFAULT 0.00', 'devise' => "VARCHAR(10) DEFAULT 'USD'", 'detail_json' => 'TEXT', 'statut' => "VARCHAR(20) DEFAULT 'cloture'", 'date_cloture' => 'DATETIME NOT NULL'])],
        't_scolaire_enseignant' => ['columns' => $base(['code_enseignant' => 'VARCHAR(50) NOT NULL UNIQUE', 'nom_complet' => 'VARCHAR(200) NOT NULL', 'telephone' => 'VARCHAR(50)', 'email' => 'VARCHAR(150)', 'specialite' => 'VARCHAR(100)', 'id_personnel' => 'VARCHAR(50)', 'actif' => 'TINYINT(1) DEFAULT 1'])],
        't_scolaire_affectation' => ['columns' => $base(['enseignant_uuid' => 'VARCHAR(36) NOT NULL', 'classe_uuid' => 'VARCHAR(36) NOT NULL', 'matiere_uuid' => 'VARCHAR(36) NOT NULL', 'annee_uuid' => 'VARCHAR(36)'])],
        't_scolaire_responsabilite' => ['columns' => $base(['enseignant_uuid' => 'VARCHAR(36) NOT NULL', 'type_responsabilite' => "VARCHAR(50) DEFAULT 'titulaire'", 'classe_uuid' => 'VARCHAR(36)', 'annee_uuid' => 'VARCHAR(36)'])],
        't_scolaire_emploi_temps' => ['columns' => $base(['classe_uuid' => 'VARCHAR(36) NOT NULL', 'matiere_uuid' => 'VARCHAR(36) NOT NULL', 'enseignant_uuid' => 'VARCHAR(36)', 'salle_uuid' => 'VARCHAR(36)', 'jour_semaine' => 'INT DEFAULT 1', 'heure_debut' => 'TIME NOT NULL', 'heure_fin' => 'TIME NOT NULL', 'annee_uuid' => 'VARCHAR(36)', 'statut' => "VARCHAR(20) DEFAULT 'actif'"])],
        't_scolaire_prime_type' => ['columns' => $base(['code_type' => 'VARCHAR(50) NOT NULL UNIQUE', 'designation' => 'VARCHAR(200) NOT NULL', 'periodicite' => "VARCHAR(30) DEFAULT 'mensuel'", 'actif' => 'TINYINT(1) DEFAULT 1'])],
        't_scolaire_prime_bareme' => ['columns' => $base(['code_type' => 'VARCHAR(50) NOT NULL', 'montant' => 'DECIMAL(15,2) DEFAULT 0.00', 'devise' => "VARCHAR(10) DEFAULT 'USD'"])],
        't_scolaire_prime_paiement' => ['columns' => $base(['code_paiement' => 'VARCHAR(50) NOT NULL UNIQUE', 'enseignant_uuid' => 'VARCHAR(36) NOT NULL', 'code_type_prime' => 'VARCHAR(50) NOT NULL', 'montant' => 'DECIMAL(15,2) DEFAULT 0.00', 'devise' => "VARCHAR(10) DEFAULT 'USD'", 'periode_debut' => 'DATE', 'periode_fin' => 'DATE', 'date_paiement' => 'DATE', 'statut' => "VARCHAR(20) DEFAULT 'brouillon'"])],
        't_scolaire_evaluation' => ['columns' => $base(['code_evaluation' => 'VARCHAR(50) NOT NULL UNIQUE', 'classe_uuid' => 'VARCHAR(36) NOT NULL', 'matiere_uuid' => 'VARCHAR(36) NOT NULL', 'periode_uuid' => 'VARCHAR(36) NOT NULL', 'type_eval' => "VARCHAR(30) DEFAULT 'devoir'", 'note_max' => 'DECIMAL(5,2) DEFAULT 20.00'])],
        't_scolaire_note' => ['columns' => $base(['evaluation_uuid' => 'VARCHAR(36) NOT NULL', 'eleve_uuid' => 'VARCHAR(36) NOT NULL', 'note' => 'DECIMAL(5,2)', 'absent' => 'TINYINT(1) DEFAULT 0'])],
        't_scolaire_moyenne' => ['columns' => $base(['eleve_uuid' => 'VARCHAR(36) NOT NULL', 'classe_uuid' => 'VARCHAR(36) NOT NULL', 'periode_uuid' => 'VARCHAR(36) NOT NULL', 'moyenne' => 'DECIMAL(5,2) DEFAULT 0.00', 'rang' => 'INT'])],
        't_scolaire_conseil_classe' => ['columns' => $base(['eleve_uuid' => 'VARCHAR(36) NOT NULL', 'classe_uuid' => 'VARCHAR(36) NOT NULL', 'periode_uuid' => 'VARCHAR(36) NOT NULL', 'moyenne_generale' => 'DECIMAL(5,2) DEFAULT 0.00', 'decision' => "VARCHAR(30) DEFAULT 'admis'"])],
        't_scolaire_bulletin' => ['columns' => $base(['eleve_uuid' => 'VARCHAR(36) NOT NULL', 'classe_uuid' => 'VARCHAR(36) NOT NULL', 'periode_uuid' => 'VARCHAR(36) NOT NULL', 'cycle' => "VARCHAR(20) DEFAULT 'primaire'", 'donnees_json' => 'LONGTEXT', 'date_generation' => 'DATETIME NOT NULL'])],
        't_scolaire_presence' => ['columns' => $base(['eleve_uuid' => 'VARCHAR(36) NOT NULL', 'classe_uuid' => 'VARCHAR(36) NOT NULL', 'date_jour' => 'DATE NOT NULL', 'statut' => "VARCHAR(20) DEFAULT 'present'"])],
        't_scolaire_promotion' => ['columns' => $base(['annee_source_uuid' => 'VARCHAR(36) NOT NULL', 'annee_cible_uuid' => 'VARCHAR(36) NOT NULL', 'eleve_uuid' => 'VARCHAR(36) NOT NULL', 'statut' => "VARCHAR(20) DEFAULT 'en_attente'"])],
    ],
];
}

function syncSchemaGetVehiculesModuleTables(): array
{
    $syncMeta = [
        'uuid' => 'VARCHAR(36) UNIQUE',
        'synchro' => 'TINYINT(1) DEFAULT 0',
        'last_modified_by' => "VARCHAR(255) DEFAULT ''",
        'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        'cicursale' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'user' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'exercice' => "VARCHAR(50) NOT NULL DEFAULT ''",
        'date_' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
    ];
    $base = fn(array $cols) => array_merge(['id' => 'INT AUTO_INCREMENT PRIMARY KEY'], $cols, $syncMeta);
    return [
        'Vehicle Import Sales' => [
            't_vehicules' => ['columns' => $base([
                'code_vehicule' => 'VARCHAR(50) NOT NULL UNIQUE',
                'marque' => "VARCHAR(100) NOT NULL DEFAULT ''",
                'modele' => "VARCHAR(100) NOT NULL DEFAULT ''",
                'vin' => 'VARCHAR(50) UNIQUE',
                'couleur' => 'VARCHAR(50)',
                'kilometrage' => 'INT',
                'transmission' => 'VARCHAR(30)',
                'sieges' => 'INT',
                'carburant' => 'VARCHAR(30)',
                'boite_vitesse' => 'VARCHAR(30)',
                'volant' => 'VARCHAR(20)',
                'statut_logistique' => "VARCHAR(30) DEFAULT 'prevision'",
                'statut_commercial' => "VARCHAR(30) DEFAULT 'disponible'",
                'code_commande_cf' => 'VARCHAR(50)',
                'code_commande_client' => 'VARCHAR(50)',
                'prix_achat_usd' => 'DECIMAL(15,2) DEFAULT 0.00',
                'prix_vente_usd' => 'DECIMAL(15,2) DEFAULT 0.00',
                'notes' => 'TEXT',
                'photo_url' => 'TEXT',
                'photo_path' => 'TEXT',
                'photos_json' => 'TEXT',
            ])],
            't_vehicules_commandes_fournisseur' => ['columns' => $base([
                'code_commande_cf' => 'VARCHAR(50) NOT NULL UNIQUE',
                'code_fournisseur' => 'VARCHAR(50)',
                'libelle_fournisseur' => "VARCHAR(200) NOT NULL DEFAULT ''",
                'date_commande' => 'DATETIME NOT NULL',
                'statut' => "VARCHAR(30) DEFAULT 'en_cours'",
                'montant_total_usd' => 'DECIMAL(15,2) DEFAULT 0.00',
                'notes' => 'TEXT',
            ])],
            't_vehicules_lignes_cf' => ['columns' => $base([
                'code_ligne_cf' => 'VARCHAR(50) NOT NULL UNIQUE',
                'code_commande_cf' => 'VARCHAR(50) NOT NULL',
                'code_vehicule' => 'VARCHAR(50) NOT NULL',
                'prix_unitaire_usd' => 'DECIMAL(15,2) DEFAULT 0.00',
            ])],
            't_vehicules_commandes_client' => ['columns' => $base([
                'code_commande_client' => 'VARCHAR(50) NOT NULL UNIQUE',
                'code_client' => "VARCHAR(50) NOT NULL DEFAULT ''",
                'nom_client' => "VARCHAR(200) NOT NULL DEFAULT ''",
                'telephone' => 'VARCHAR(50)',
                'date_commande' => 'DATETIME NOT NULL',
                'montant_total_usd' => 'DECIMAL(15,2) DEFAULT 0.00',
                'montant_paye_usd' => 'DECIMAL(15,2) DEFAULT 0.00',
                'solde_restant_usd' => 'DECIMAL(15,2) DEFAULT 0.00',
                'statut' => "VARCHAR(30) DEFAULT 'reserve'",
                'notes' => 'TEXT',
            ])],
            't_vehicules_lignes_cc' => ['columns' => $base([
                'code_ligne_cc' => 'VARCHAR(50) NOT NULL UNIQUE',
                'code_commande_client' => 'VARCHAR(50) NOT NULL',
                'code_vehicule' => 'VARCHAR(50) NOT NULL',
                'prix_unitaire_usd' => 'DECIMAL(15,2) DEFAULT 0.00',
            ])],
            't_vehicules_paiements_client' => ['columns' => $base([
                'code_paiement' => 'VARCHAR(50) NOT NULL UNIQUE',
                'code_commande_client' => 'VARCHAR(50) NOT NULL',
                'montant_usd' => 'DECIMAL(15,2) DEFAULT 0.00',
                'devise' => "VARCHAR(10) DEFAULT 'USD'",
                'mode_paiement' => "VARCHAR(30) DEFAULT 'especes'",
                'date_paiement' => 'DATETIME NOT NULL',
                'notes' => 'TEXT',
            ])],
            't_vehicules_historique_statut' => ['columns' => $base([
                'code_historique' => 'VARCHAR(50) NOT NULL UNIQUE',
                'code_vehicule' => 'VARCHAR(50) NOT NULL',
                'type_statut' => "VARCHAR(20) DEFAULT 'logistique'",
                'ancien_statut' => 'VARCHAR(30)',
                'nouveau_statut' => 'VARCHAR(30) NOT NULL',
                'date_changement' => 'DATETIME NOT NULL',
                'agent' => 'VARCHAR(100)',
                'commentaire' => 'TEXT',
            ])],
            't_vehicules_livraisons' => ['columns' => $base([
                'code_livraison' => 'VARCHAR(50) NOT NULL UNIQUE',
                'code_vehicule' => 'VARCHAR(50) NOT NULL',
                'code_commande_client' => 'VARCHAR(50) NOT NULL',
                'date_livraison' => 'DATETIME NOT NULL',
                'agent_responsable' => "VARCHAR(100) NOT NULL DEFAULT ''",
                'lieu_remise' => "VARCHAR(200) NOT NULL DEFAULT ''",
                'observation' => 'TEXT NOT NULL',
                'commentaire_client' => 'TEXT',
            ])],
        ],
    ];
}

function syncSchemaGetDepotRelaisModuleTables(): array
{
    $syncMeta = [
        'uuid' => 'VARCHAR(36) UNIQUE',
        'synchro' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'last_modified_by' => "VARCHAR(255) DEFAULT ''",
        'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        'cicursale' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'user' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'exercice' => "VARCHAR(50) NOT NULL DEFAULT ''",
    ];
    $base = fn(array $cols) => array_merge(['id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY'], $cols, $syncMeta);
    $lineUuid = fn(array $cols) => array_merge(['id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY'], $cols, ['uuid' => 'VARCHAR(36) UNIQUE']);
    return [
        'Depot Relais' => [
            'tdepot_emballage' => ['columns' => $base(['code' => 'VARCHAR(50) NOT NULL UNIQUE', 'designation' => 'VARCHAR(255) NOT NULL', 'type' => "VARCHAR(30) NOT NULL DEFAULT 'bouteille'", 'valeur_caution' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'statut' => "VARCHAR(20) NOT NULL DEFAULT 'actif'"])],
            'tdepot_produit_boisson' => ['columns' => $base(['produit_id' => 'BIGINT DEFAULT NULL', 'code_produit' => 'VARCHAR(50) DEFAULT NULL', 'designation' => 'VARCHAR(255) NOT NULL', 'marque' => 'VARCHAR(100) DEFAULT NULL', 'parfum' => 'VARCHAR(100) DEFAULT NULL', 'contenance' => 'VARCHAR(50) DEFAULT NULL', 'categorie_boisson' => "VARCHAR(30) NOT NULL DEFAULT 'bieres'", 'pu_achat' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'pu_vente' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'emballage_id' => 'BIGINT DEFAULT NULL', 'code_emballage' => 'VARCHAR(50) DEFAULT NULL', 'ratio_emballage' => 'DECIMAL(10,4) NOT NULL DEFAULT 1.0000', 'code_brasimba' => 'VARCHAR(50) DEFAULT NULL', 'statut' => "VARCHAR(20) NOT NULL DEFAULT 'actif'"])],
            'tdepot_commande_fournisseur' => ['columns' => $base(['code_commande' => 'VARCHAR(50) NOT NULL UNIQUE', 'code_ops' => 'VARCHAR(50) NOT NULL', 'fournisseur_id' => 'BIGINT DEFAULT NULL', 'fournisseur_nom' => 'VARCHAR(255) DEFAULT NULL', 'date_commande' => 'DATETIME NOT NULL', 'date_emission' => 'DATETIME DEFAULT NULL', 'statut' => "VARCHAR(30) NOT NULL DEFAULT 'brouillon'", 'montant_total' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'imprime_le' => 'DATETIME DEFAULT NULL', 'imprime_par' => 'VARCHAR(100) DEFAULT NULL', 'observations' => 'TEXT DEFAULT NULL', 'sortie_emballage' => 'TINYINT NOT NULL DEFAULT 1'])],
            'tdepot_commande_ligne' => ['columns' => $lineUuid(['code_commande' => 'VARCHAR(50) NOT NULL', 'produit_id' => 'BIGINT DEFAULT NULL', 'code_produit' => 'VARCHAR(50) DEFAULT NULL', 'designation' => 'VARCHAR(255) NOT NULL', 'qte_commandee' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'qte_recue_cumul' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'pu' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'montant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00'])],
            'tdepot_reception' => ['columns' => $base(['code_reception' => 'VARCHAR(50) NOT NULL UNIQUE', 'code_commande' => 'VARCHAR(50) NOT NULL', 'code_ops' => 'VARCHAR(50) NOT NULL', 'fournisseur_id' => 'BIGINT DEFAULT NULL', 'date_reception' => 'DATETIME NOT NULL', 'date_arrivee_camion' => 'DATETIME DEFAULT NULL', 'ref_bl_usine' => 'VARCHAR(100) DEFAULT NULL', 'statut_conformite' => "VARCHAR(30) NOT NULL DEFAULT 'en_attente'", 'statut' => "VARCHAR(30) NOT NULL DEFAULT 'brouillon'", 'justification_ecarts' => 'TEXT DEFAULT NULL', 'imprime_le' => 'DATETIME DEFAULT NULL', 'imprime_par' => 'VARCHAR(100) DEFAULT NULL', 'observations' => 'TEXT DEFAULT NULL', 'sortie_emballage' => 'TINYINT NOT NULL DEFAULT 1'])],
            'tdepot_reception_ligne' => ['columns' => $lineUuid(['code_reception' => 'VARCHAR(50) NOT NULL', 'commande_ligne_id' => 'BIGINT DEFAULT NULL', 'code_produit' => 'VARCHAR(50) DEFAULT NULL', 'designation' => 'VARCHAR(255) NOT NULL', 'qte_commandee' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'qte_restante_avant' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'qte_recue' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'qte_manquante' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'qte_excedentaire' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'pu' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'observations' => 'TEXT DEFAULT NULL'])],
            'tdepot_bon_gratuit' => ['columns' => $base(['code_bon_gratuit' => 'VARCHAR(50) NOT NULL UNIQUE', 'code_ops' => 'VARCHAR(50) NOT NULL', 'fournisseur_id' => 'BIGINT DEFAULT NULL', 'date_bon' => 'DATETIME NOT NULL', 'ref_document_usine' => 'VARCHAR(100) DEFAULT NULL', 'motif' => 'TEXT DEFAULT NULL', 'montant_reference_total' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'statut' => "VARCHAR(30) NOT NULL DEFAULT 'valide'", 'imprime_le' => 'DATETIME DEFAULT NULL', 'imprime_par' => 'VARCHAR(100) DEFAULT NULL'])],
            'tdepot_bon_gratuit_ligne' => ['columns' => $lineUuid(['code_bon_gratuit' => 'VARCHAR(50) NOT NULL', 'produit_id' => 'BIGINT DEFAULT NULL', 'code_produit' => 'VARCHAR(50) DEFAULT NULL', 'designation' => 'VARCHAR(255) NOT NULL', 'qte' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'pu_reference' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'montant_reference' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00'])],
            'tdepot_stock_emballage' => ['columns' => $base(['emballage_id' => 'BIGINT NOT NULL', 'emplacement' => "VARCHAR(30) NOT NULL DEFAULT 'depot'", 'ref_beneficiaire' => 'VARCHAR(100) DEFAULT NULL', 'qte' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000'])],
            'tdepot_mouvement_emballage' => ['columns' => $base(['code_ops' => 'VARCHAR(50) NOT NULL', 'emballage_id' => 'BIGINT NOT NULL', 'type_mouvement' => 'VARCHAR(30) NOT NULL', 'emplacement_source' => 'VARCHAR(30) DEFAULT NULL', 'emplacement_dest' => 'VARCHAR(30) DEFAULT NULL', 'ref_beneficiaire' => 'VARCHAR(100) DEFAULT NULL', 'qte' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'date_mouvement' => 'DATETIME NOT NULL', 'observations' => 'TEXT DEFAULT NULL'])],
            'tdepot_avance_client' => ['columns' => $base(['code_client' => 'VARCHAR(50) NOT NULL', 'code_ops' => "VARCHAR(50) NOT NULL DEFAULT ''", 'montant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'solde_restant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'commande_ref' => 'VARCHAR(50) DEFAULT NULL', 'code_commande' => 'VARCHAR(50) DEFAULT NULL', 'type_avance' => "VARCHAR(30) NOT NULL DEFAULT 'precommande'", 'reference_doc' => 'VARCHAR(100) DEFAULT NULL', 'date_avance' => 'DATETIME NOT NULL', 'statut' => "VARCHAR(20) NOT NULL DEFAULT 'actif'"])],
            'tdepot_precommande_client' => ['columns' => $base(['code_precommande' => 'VARCHAR(50) NOT NULL UNIQUE', 'code_client' => 'VARCHAR(50) NOT NULL', 'nom_client' => 'VARCHAR(255) DEFAULT NULL', 'date_precommande' => 'DATETIME NOT NULL', 'date_livraison_prevue' => 'DATETIME DEFAULT NULL', 'montant_total' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'montant_acomptes' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'montant_restant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'statut' => "VARCHAR(30) NOT NULL DEFAULT 'validee'", 'prix_policy' => "VARCHAR(30) NOT NULL DEFAULT 'prix_bloque'", 'plafond_acompte_ratio' => 'DECIMAL(10,4) NOT NULL DEFAULT 1.0000', 'observations' => 'TEXT DEFAULT NULL', 'facture_code' => 'VARCHAR(50) DEFAULT NULL', 'facture_emise_le' => 'DATETIME DEFAULT NULL'])],
            'tdepot_precommande_ligne' => ['columns' => $lineUuid(['code_precommande' => 'VARCHAR(50) NOT NULL', 'produit_id' => 'BIGINT DEFAULT NULL', 'code_produit' => 'VARCHAR(50) DEFAULT NULL', 'designation' => 'VARCHAR(255) NOT NULL', 'qte' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'pu_precommande' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'montant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'qte_livree' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'statut' => "VARCHAR(30) NOT NULL DEFAULT 'en_attente'"])],
            'tdepot_precommande_acompte' => ['columns' => $base(['code_precommande' => 'VARCHAR(50) NOT NULL', 'code_acompte' => 'VARCHAR(50) NOT NULL UNIQUE', 'code_client' => 'VARCHAR(50) NOT NULL', 'montant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'mode_paiement' => "VARCHAR(30) NOT NULL DEFAULT 'cash'", 'statut' => "VARCHAR(30) NOT NULL DEFAULT 'valide'", 'motif_annulation' => 'TEXT DEFAULT NULL', 'reference_externe' => 'VARCHAR(100) DEFAULT NULL', 'code_caisse' => 'VARCHAR(50) DEFAULT NULL', 'code_compte_banque' => 'VARCHAR(20) DEFAULT NULL', 'date_versement' => 'DATETIME NOT NULL', 'banque' => 'VARCHAR(100) DEFAULT NULL', 'numero_bordereau' => 'VARCHAR(100) DEFAULT NULL', 'code_bordereau' => 'VARCHAR(50) DEFAULT NULL'])],
            'tdepot_banque_compte' => ['columns' => $base(['libelle_banque' => 'VARCHAR(100) NOT NULL UNIQUE', 'code_compte' => 'VARCHAR(20) NOT NULL', 'actif' => 'TINYINT(1) NOT NULL DEFAULT 1'])],
            'tdepot_avoir_client' => ['columns' => $base(['code_avoir' => 'VARCHAR(50) NOT NULL UNIQUE', 'code_client' => 'VARCHAR(50) NOT NULL', 'code_precommande' => 'VARCHAR(50) DEFAULT NULL', 'montant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'solde_restant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'statut' => "VARCHAR(30) NOT NULL DEFAULT 'actif'", 'motif' => 'TEXT DEFAULT NULL', 'date_avoir' => 'DATETIME NOT NULL'])],
            'tdepot_caution_mouvement' => ['columns' => $base(['code_ops' => 'VARCHAR(50) NOT NULL', 'type_beneficiaire' => 'VARCHAR(30) NOT NULL', 'ref_beneficiaire' => 'VARCHAR(100) NOT NULL', 'emballage_id' => 'BIGINT NOT NULL', 'qte' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'montant_caution' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'sens' => "VARCHAR(10) NOT NULL DEFAULT 'sortie'", 'date_mouvement' => 'DATETIME NOT NULL'])],
            'tdepot_ristourne_regle' => ['columns' => $base(['libelle' => 'VARCHAR(255) NOT NULL', 'type_ristourne' => "VARCHAR(20) NOT NULL DEFAULT 'client'", 'scope' => "VARCHAR(30) NOT NULL DEFAULT 'produit'", 'ref_id' => 'VARCHAR(100) DEFAULT NULL', 'type_calcul' => "VARCHAR(20) NOT NULL DEFAULT 'qte'", 'paliers_json' => 'TEXT DEFAULT NULL', 'periode_debut' => 'DATE DEFAULT NULL', 'periode_fin' => 'DATE DEFAULT NULL', 'campagne' => 'VARCHAR(100) DEFAULT NULL', 'actif' => 'TINYINT(1) NOT NULL DEFAULT 1'])],
            'tdepot_ristourne_client' => ['columns' => $base(['code_ristourne' => 'VARCHAR(50) NOT NULL UNIQUE', 'code_client' => 'VARCHAR(50) NOT NULL', 'nom_complet' => 'VARCHAR(255) DEFAULT NULL', 'mois' => 'VARCHAR(7) NOT NULL', 'nbre_casier' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'montant_calcule' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'montant_paye' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'statut' => "VARCHAR(30) NOT NULL DEFAULT 'en_attente'", 'hash_anti_doublon' => 'VARCHAR(64) UNIQUE', 'regle_id' => 'BIGINT DEFAULT NULL'])],
            'tdepot_ristourne_client_ligne' => ['columns' => $lineUuid(['code_ristourne' => 'VARCHAR(50) NOT NULL', 'produit_id' => 'BIGINT DEFAULT NULL', 'code_produit' => 'VARCHAR(50) DEFAULT NULL', 'designation' => 'VARCHAR(255) DEFAULT NULL', 'qte_eligible' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'nbre_casier' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'montant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00'])],
            'tdepot_ristourne_compensation' => ['columns' => $lineUuid(['code_ristourne' => 'VARCHAR(50) NOT NULL', 'type_dette' => 'VARCHAR(30) NOT NULL', 'montant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'ref_dette' => 'VARCHAR(100) DEFAULT NULL', 'date_compensation' => 'DATETIME NOT NULL'])],
            'tdepot_ristourne_fournisseur' => ['columns' => $base(['code_ristourne' => 'VARCHAR(50) NOT NULL UNIQUE', 'fournisseur_id' => 'BIGINT DEFAULT NULL', 'montant_a_recevoir' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'montant_recu' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'statut' => "VARCHAR(30) NOT NULL DEFAULT 'a_recevoir'", 'mois' => 'VARCHAR(7) DEFAULT NULL', 'regle_id' => 'BIGINT DEFAULT NULL', 'qte_eligible' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'nbre_casier' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'code_produit' => 'VARCHAR(50) DEFAULT NULL', 'libelle_produit' => 'VARCHAR(255) DEFAULT NULL'])],
            'tdepot_bordereau_bancaire' => ['columns' => $base(['code_bordereau' => 'VARCHAR(50) NOT NULL UNIQUE', 'date_bordereau' => 'DATETIME NOT NULL', 'banque' => 'VARCHAR(100) NOT NULL', 'montant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'reference' => 'VARCHAR(100) DEFAULT NULL', 'statut' => "VARCHAR(30) NOT NULL DEFAULT 'en_attente'"])],
            'tdepot_bordereau_ligne' => ['columns' => $lineUuid(['code_bordereau' => 'VARCHAR(50) NOT NULL', 'libelle' => 'VARCHAR(255) DEFAULT NULL', 'montant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'reference' => 'VARCHAR(100) DEFAULT NULL'])],
            'tdepot_rapprochement' => ['columns' => $lineUuid(['code_bordereau' => 'VARCHAR(50) NOT NULL', 'type_operation' => 'VARCHAR(50) NOT NULL', 'ref_operation' => 'VARCHAR(100) NOT NULL', 'montant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'statut' => "VARCHAR(30) NOT NULL DEFAULT 'rapproche'", 'date_rapprochement' => 'DATETIME NOT NULL'])],
            'tdepot_ref_paiement' => ['columns' => $base(['reference' => 'VARCHAR(100) NOT NULL UNIQUE', 'type_operation' => 'VARCHAR(50) NOT NULL', 'entity_id' => 'VARCHAR(100) NOT NULL', 'montant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'statut' => "VARCHAR(30) NOT NULL DEFAULT 'utilise'", 'date_utilisation' => 'DATETIME NOT NULL'])],
            'tdepot_suivi_config' => ['columns' => $base(['type_ligne' => 'VARCHAR(30) NOT NULL', 'code_affichage' => 'VARCHAR(50) DEFAULT NULL', 'libelle' => 'VARCHAR(255) NOT NULL', 'categorie' => "VARCHAR(30) NOT NULL DEFAULT 'bieres'", 'ordre_affichage' => 'INT NOT NULL DEFAULT 0', 'produit_id' => 'BIGINT DEFAULT NULL', 'emballage_id' => 'BIGINT DEFAULT NULL', 'actif' => 'TINYINT(1) NOT NULL DEFAULT 1'])],
            'tdepot_suivi_journalier' => ['columns' => $base(['date_jour' => 'DATE NOT NULL', 'type_ligne' => 'VARCHAR(30) NOT NULL', 'code' => 'VARCHAR(50) DEFAULT NULL', 'libelle' => 'VARCHAR(255) NOT NULL', 'stock_init' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'entree' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'ventes' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'prix' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'valeur' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'ristournes' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'expedition' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'casses' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'stock_theorique' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'report_emballage' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'retour_clients' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'consignation' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'retour_action' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'ajustement_inventaire' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000'])],
            'tdepot_inventaire' => ['columns' => $base(['code_inventaire' => 'VARCHAR(50) NOT NULL UNIQUE', 'type_inventaire' => 'VARCHAR(30) NOT NULL', 'statut' => "VARCHAR(30) NOT NULL DEFAULT 'en_cours'", 'date_inventaire' => 'DATETIME NOT NULL', 'validateur' => 'VARCHAR(100) DEFAULT NULL'])],
            'tdepot_inventaire_ligne' => ['columns' => $lineUuid(['code_inventaire' => 'VARCHAR(50) NOT NULL', 'ref_id' => 'VARCHAR(100) NOT NULL', 'libelle' => 'VARCHAR(255) DEFAULT NULL', 'qte_theorique' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'qte_physique' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'ecart' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'justification' => 'TEXT DEFAULT NULL'])],
            'tdepot_vente' => ['columns' => $base(['code_vente' => 'VARCHAR(50) NOT NULL UNIQUE', 'code_client' => 'VARCHAR(50) DEFAULT NULL', 'nom_client' => 'VARCHAR(255) DEFAULT NULL', 'date_vente' => 'DATETIME NOT NULL', 'montant_brut' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'montant_ristourne' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'montant_caution' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'montant_net' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'statut' => "VARCHAR(30) NOT NULL DEFAULT 'validee'", 'observations' => 'TEXT DEFAULT NULL', 'mode_paiement' => "VARCHAR(30) NOT NULL DEFAULT 'cash'", 'code_precommande' => 'VARCHAR(50) DEFAULT NULL', 'acompte_deduit' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'type_facture' => "VARCHAR(30) NOT NULL DEFAULT 'vente_directe'", 'banque' => 'VARCHAR(100) DEFAULT NULL', 'numero_bordereau' => 'VARCHAR(100) DEFAULT NULL', 'code_bordereau' => 'VARCHAR(50) DEFAULT NULL', 'montant_avoir' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00'])],
            'tdepot_vente_ligne' => ['columns' => $lineUuid(['code_vente' => 'VARCHAR(50) NOT NULL', 'produit_id' => 'BIGINT DEFAULT NULL', 'code_produit' => 'VARCHAR(50) DEFAULT NULL', 'designation' => 'VARCHAR(255) NOT NULL', 'qte' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'prix' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'ristourne' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'consigne_qte' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'consigne_montant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'montant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00'])],
            'tdepot_consignation_emballage' => ['columns' => $base(['code_consignation' => 'VARCHAR(50) NOT NULL UNIQUE', 'sens' => 'VARCHAR(30) NOT NULL', 'statut' => "VARCHAR(30) NOT NULL DEFAULT 'disponible'", 'code_commande' => 'VARCHAR(50) DEFAULT NULL', 'code_reception' => 'VARCHAR(50) DEFAULT NULL', 'sortie_emballage' => 'TINYINT NOT NULL DEFAULT 1', 'date_creation' => 'DATETIME NOT NULL', 'observations' => 'TEXT DEFAULT NULL'])],
            'tdepot_consignation_emballage_ligne' => ['columns' => $lineUuid(['code_consignation' => 'VARCHAR(50) NOT NULL', 'emballage_id' => 'BIGINT DEFAULT NULL', 'code_emballage' => 'VARCHAR(50) DEFAULT NULL', 'designation' => 'VARCHAR(255) DEFAULT NULL', 'type_consignation' => "VARCHAR(20) NOT NULL DEFAULT 'casier'", 'qte' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'est_vide' => 'TINYINT NOT NULL DEFAULT 1', 'code_produit_ref' => 'VARCHAR(50) DEFAULT NULL', 'valeur_unitaire' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'valeur_totale' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00'])],
            'tdepot_param_historique' => ['columns' => ['id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY', 'entity_type' => 'VARCHAR(50) NOT NULL', 'entity_id' => 'VARCHAR(100) NOT NULL', 'action' => 'VARCHAR(50) NOT NULL', 'old_value' => 'TEXT DEFAULT NULL', 'new_value' => 'TEXT DEFAULT NULL', 'user' => 'VARCHAR(100) DEFAULT NULL', 'date_action' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP']],
            'tmarketeur_session_vente' => ['columns' => $lineUuid(['code_session' => 'VARCHAR(50) NOT NULL', 'code_client' => 'VARCHAR(50) DEFAULT NULL', 'code_produit' => 'VARCHAR(50) NOT NULL', 'designation' => 'VARCHAR(255) DEFAULT NULL', 'qte_vendue' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'qte_emballages_vides_client' => 'DECIMAL(15,3) NOT NULL DEFAULT 0.000', 'montant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'mode_paiement' => "VARCHAR(30) NOT NULL DEFAULT 'cash'"])],
        ],
    ];
}

function syncSchemaCollectEmbeddedModuleTableNames(): array
{
    return syncSchemaGetReferenceTableNames();
}

/** @sync-schema-embedded-end */

function syncSchemaStripSqlComments(string $sql): string
{
    $sql = preg_replace('/--[^\n]*/m', '', $sql) ?? $sql;
    $sql = preg_replace('/\/\*.*?\*\//s', '', $sql) ?? $sql;
    return $sql;
}

function syncSchemaSplitSqlStatements(string $sql): array
{
    $sql = syncSchemaStripSqlComments($sql);
    $parts = explode(';', $sql);
    $out = [];
    foreach ($parts as $part) {
        $trim = trim($part);
        if ($trim !== '') {
            $out[] = $trim;
        }
    }
    return $out;
}

function syncSchemaExecuteSqlStatements(
    PDO $pdo,
    array $statements,
    array &$results,
    string $label,
    bool $allowSelect = false
): int {
    $executed = 0;
    foreach ($statements as $stmt) {
        $trim = trim($stmt);
        if ($trim === '') {
            continue;
        }
        if (!$allowSelect && stripos(ltrim($trim), 'SELECT') === 0) {
            continue;
        }
        try {
            $pdo->exec($trim);
            $executed++;
        } catch (Throwable $e) {
            $short = substr(preg_replace('/\s+/', ' ', $trim) ?? $trim, 0, 72);
            $results['actions'][] = "[$label] Error: " . $e->getMessage() . " | $short";
        }
    }
    return $executed;
}

function syncSchemaViewExists(PDO $pdo, string $viewName): bool
{
    if (function_exists('caisseUnifiedViewExists')) {
        return caisseUnifiedViewExists($pdo, $viewName);
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.VIEWS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $stmt->execute([$viewName]);
        return (int) $stmt->fetchColumn() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function syncSchemaRequireCaisseUnifiedQueries(): bool
{
    static $loaded = false;
    if ($loaded) {
        return function_exists('caisseUnifiedExtractViewCreateSql')
            && function_exists('caisseUnifiedAdaptCreateViewSqlForDatabase');
    }

    $candidates = [
        __DIR__ . '/Paiement/caisse_unified_queries.php',
        dirname(__DIR__) . '/Paiement/caisse_unified_queries.php',
    ];
    foreach ($candidates as $path) {
        if (is_file($path)) {
            require_once $path;
            $loaded = true;
            break;
        }
    }

    return function_exists('caisseUnifiedExtractViewCreateSql')
        && function_exists('caisseUnifiedAdaptCreateViewSqlForDatabase');
}

function syncSchemaGetCaisseUnifiedViewDdl(PDO $pdo, string $viewName): string
{
    if (!syncSchemaViewExists($pdo, $viewName)) {
        return '';
    }

    try {
        $row = $pdo->query('SHOW CREATE VIEW `' . str_replace('`', '``', $viewName) . '`')
            ->fetch(PDO::FETCH_ASSOC);
        return strtolower((string) ($row['Create View'] ?? ''));
    } catch (Throwable $e) {
        return '';
    }
}

function syncSchemaCaisseUnifiedSortiesNeedsUpdate(PDO $pdo): bool
{
    if (!syncSchemaViewExists($pdo, 'v_sorties_caisse')) {
        return true;
    }

    $ddl = syncSchemaGetCaisseUnifiedViewDdl($pdo, 'v_sorties_caisse');
    if ($ddl === '') {
        return true;
    }

    return !str_contains($ddl, 'personnel_credit_');
}

function syncSchemaDetectCaisseUnifiedViews(PDO $pdo, array &$results): void
{
    foreach (['v_entrees_caisse', 'v_sorties_caisse'] as $viewName) {
        if (!syncSchemaViewExists($pdo, $viewName)) {
            $results['actions'][] = "[caisse_unified] detection: $viewName ABSENTE";
            continue;
        }

        try {
            $pdo->query('SELECT 1 FROM `' . str_replace('`', '``', $viewName) . '` LIMIT 1');
            $results['actions'][] = "[caisse_unified] detection: $viewName presente et lisible";
        } catch (Throwable $e) {
            $results['actions'][] =
                "[caisse_unified] detection: $viewName presente mais illisible — " . $e->getMessage();
        }
    }

    if (syncSchemaCaisseUnifiedSortiesNeedsUpdate($pdo)) {
        $results['actions'][] =
            '[caisse_unified] detection: v_sorties_caisse obsolete ou absente (branche personnel_credit manquante)';
    }
}

function syncSchemaRunCaisseUnifiedMigrations(PDO $pdo, array &$results): void
{
    $hotelCols = [
        'date_operation' => 'DATETIME NULL DEFAULT NULL',
        'montant_paiement_cdf' => 'DECIMAL(10,2) DEFAULT 0.00',
        'cicursale' => 'VARCHAR(100) NULL',
        'user' => 'VARCHAR(100) NULL',
        'last_modified_by' => 'VARCHAR(100) NULL',
        'last_modified_at' => 'DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
    ];
    $apartmentCols = [
        'date_operation' => 'DATETIME NULL DEFAULT NULL',
        'montant_charge_usd' => 'DECIMAL(10,2) DEFAULT 0.00',
        'montant_paiement_usd' => 'DECIMAL(10,2) DEFAULT 0.00',
        'montant_paiement_cdf' => 'DECIMAL(15,2) DEFAULT 0.00',
        'cicursale' => 'VARCHAR(100) NULL',
        'user' => 'VARCHAR(100) NULL',
        'last_modified_by' => 'VARCHAR(100) NULL',
        'last_modified_at' => 'DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
    ];
    $tfacureCols = [
        'pj' => 'VARCHAR(255) NULL DEFAULT NULL',
        'devise' => "VARCHAR(10) NULL DEFAULT 'USD'",
        'date_' => 'DATETIME NULL DEFAULT CURRENT_TIMESTAMP',
    ];

    $plans = [
        't_hotel_folio' => $hotelCols,
        't_apartment_folio' => $apartmentCols,
        'tfacure' => $tfacureCols,
    ];

    foreach ($plans as $table => $columns) {
        try {
            if (!$pdo->query("SHOW TABLES LIKE " . $pdo->quote($table))->fetch()) {
                continue;
            }
            foreach ($columns as $column => $definition) {
                if (syncSchemaTableHasColumn($pdo, $table, $column)) {
                    continue;
                }
                $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
                $results['actions'][] = "[caisse_unified_migrations] $table.$column ajoutee";
            }
            if ($table === 't_hotel_folio' || $table === 't_apartment_folio') {
                $pdo->exec(
                    "UPDATE `$table` SET `date_operation` = NOW() WHERE `date_operation` IS NULL"
                );
            }
        } catch (Throwable $e) {
            $results['actions'][] = "[caisse_unified_migrations] $table: " . $e->getMessage();
        }
    }
}

function syncSchemaRunInstallCaisseUnifiedViews(PDO $pdo, array &$results): void
{
    syncSchemaRunCaisseUnifiedMigrations($pdo, $results);

    if (!syncSchemaRequireCaisseUnifiedQueries()) {
        $results['actions'][] =
            '[caisse_unified_views] caisse_unified_queries.php introuvable — repli SQL embarque brut';
        $statements = syncSchemaSplitSqlStatements(syncSchemaEmbeddedInstallCaisseUnifiedViewsSql());
        $n = syncSchemaExecuteSqlStatements($pdo, $statements, $results, 'caisse_unified_views');
        $results['actions'][] = "[caisse_unified_views] $n instruction(s) executee(s) (repli)";
        return;
    }

    $installSql = syncSchemaEmbeddedInstallCaisseUnifiedViewsSql();
    $forceReinstall = syncSchemaCaisseUnifiedSortiesNeedsUpdate($pdo);

    foreach (['v_entrees_caisse', 'v_sorties_caisse'] as $viewName) {
        try {
            if ($forceReinstall && $viewName === 'v_sorties_caisse') {
                $results['actions'][] =
                    "[caisse_unified_views] $viewName: reinstallation (branche personnel_credit)";
            }

            $createSql = caisseUnifiedExtractViewCreateSql($installSql, $viewName);
            $adapted = caisseUnifiedAdaptCreateViewSqlForDatabase($pdo, $createSql);
            $pdo->exec($adapted['sql']);

            $skipped = count($adapted['skipped_branches']);
            $results['actions'][] =
                "[caisse_unified_views] $viewName: {$adapted['kept_branches']} branche(s) installee(s)"
                . ($skipped > 0 ? ", $skipped ignoree(s)" : '');
            if ($skipped > 0) {
                foreach ($adapted['skipped_branches'] as $branch) {
                    $missing = implode(', ', $branch['missing_tables'] ?? []);
                    if ($missing !== '') {
                        $results['actions'][] =
                            "[caisse_unified_views] $viewName: branche ignoree (tables absentes: $missing)";
                    }
                }
            }
        } catch (Throwable $e) {
            $results['actions'][] = "[caisse_unified_views] $viewName Error: " . $e->getMessage();
        }
    }
}

/** Ancien filtre facturation dans v_entrees_caisse (statut / comptetresor / cicursale_stock). */
function syncSchemaFacturationCaisseFilterUsesLegacyDefinition(string $createViewSql): bool
{
    $ddl = strtolower($createViewSql);
    if ($ddl === '') {
        return false;
    }
    if (str_contains($ddl, 'cicursale_stock')) {
        return true;
    }
    if (str_contains($ddl, 'comptetresor') && str_contains($ddl, 'banque')) {
        return true;
    }
    return str_contains($ddl, 'f.statut') && str_contains($ddl, 'sortie');
}

/**
 * Migration v_entrees_caisse (branche facturation / tfacure) :
 * - paiemet IN (cash, caisse, espèces, especes, espèce)
 * - validation IN (valider, validee, oui, valide)
 * Sans filtre statut, comptetresor ni cicursale_stock.
 */
function syncSchemaMigrateFacturationEntreesCaisseFilter(PDO $pdo, array &$results): void
{
    try {
        if (!$pdo->query("SHOW TABLES LIKE 'tfacure'")->fetch()) {
            return;
        }

        $eligible = (int) $pdo->query(
            "SELECT COUNT(DISTINCT CONCAT(f.codeOps, '|', f.cicursale))
             FROM tfacure f
             WHERE LOWER(TRIM(f.paiemet)) IN ('cash', 'caisse', 'espèces', 'especes', 'espèce')
               AND LOWER(TRIM(COALESCE(f.validation, ''))) IN ('valider', 'validee', 'oui', 'valide')"
        )->fetchColumn();
        $results['actions'][] =
            "[caisse_unified] tfacure eligibles (cash + valide): $eligible groupe(s) codeOps/cicursale";

        $viewRow = $pdo->query('SHOW CREATE VIEW v_entrees_caisse')->fetch(PDO::FETCH_ASSOC);
        if (!$viewRow) {
            $results['actions'][] =
                '[caisse_unified] v_entrees_caisse absente — installation requise';
            return;
        }

        $ddl = (string) ($viewRow['Create View'] ?? '');
        if (syncSchemaFacturationCaisseFilterUsesLegacyDefinition($ddl)) {
            $results['actions'][] =
                '[caisse_unified] migration: ancien filtre facturation detecte — reinstallation vue';
        } else {
            $results['actions'][] =
                '[caisse_unified] filtre facturation simplifie actif (cash + validation)';
        }
    } catch (Throwable $e) {
        $results['actions'][] =
            '[caisse_unified] migration filtre facturation: ' . $e->getMessage();
    }
}

function syncSchemaTableHasColumn(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
    );
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Repare tfacure pour v_entrees_caisse (facturation) :
 * - colonne date_ si absente
 * - last_modified_at epoch (1970) -> date_ / dateOps
 * - defaut last_modified_at aligne sur CURRENT_TIMESTAMP
 */
function syncSchemaRepairTfacureCaisseDates(PDO $pdo, array &$results): void
{
    try {
        if (!$pdo->query("SHOW TABLES LIKE 'tfacure'")->fetch()) {
            return;
        }

        if (!syncSchemaTableHasColumn($pdo, 'tfacure', 'date_')) {
            $pdo->exec(
                "ALTER TABLE `tfacure` ADD COLUMN `date_` DATETIME NULL DEFAULT CURRENT_TIMESTAMP"
            );
            $results['actions'][] = 'Schema repair: tfacure.date_ column added';
        }

        if (!syncSchemaTableHasColumn($pdo, 'tfacure', 'pj')) {
            $pdo->exec(
                "ALTER TABLE `tfacure` ADD COLUMN `pj` VARCHAR(255) NULL DEFAULT NULL"
            );
            $results['actions'][] =
                'Schema repair: tfacure.pj column added (journalisation comptable)';
        }

        if (!syncSchemaTableHasColumn($pdo, 'tfacure', 'devise')) {
            $pdo->exec(
                "ALTER TABLE `tfacure` ADD COLUMN `devise` VARCHAR(10) NULL DEFAULT 'USD'"
            );
            $results['actions'][] = 'Schema repair: tfacure.devise column added';
        }

        $colStmt = $pdo->query("SHOW COLUMNS FROM `tfacure` LIKE 'last_modified_at'");
        $col = $colStmt->fetch(PDO::FETCH_ASSOC);
        if ($col) {
            $default = (string) ($col['Default'] ?? '');
            if (stripos($default, '1970') !== false || $default === '0000-00-00 00:00:00') {
                $pdo->exec(
                    "ALTER TABLE `tfacure` MODIFY COLUMN `last_modified_at`
                     DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
                );
                $results['actions'][] =
                    'Schema repair: tfacure.last_modified_at default -> CURRENT_TIMESTAMP';
            }
        }

        $repaired = $pdo->exec(
            "UPDATE `tfacure`
             SET `last_modified_at` = COALESCE(
                 NULLIF(`date_`, '0000-00-00 00:00:00'),
                 TIMESTAMP(`dateOps`),
                 NOW()
             )
             WHERE `last_modified_at` IS NULL
                OR `last_modified_at` < '1980-01-01'"
        );
        if ($repaired !== false && $repaired > 0) {
            $results['actions'][] =
                "Schema repair: tfacure $repaired row(s) last_modified_at epoch corrige(s)";
        }

        $backfilled = $pdo->exec(
            "UPDATE `tfacure`
             SET `date_` = COALESCE(
                 NULLIF(`date_`, '0000-00-00 00:00:00'),
                 TIMESTAMP(`dateOps`),
                 NOW()
             )
             WHERE `date_` IS NULL OR `date_` < '1980-01-01'"
        );
        if ($backfilled !== false && $backfilled > 0) {
            $results['actions'][] =
                "Schema repair: tfacure $backfilled row(s) date_ complete(s) depuis dateOps";
        }
    } catch (Throwable $e) {
        $results['actions'][] = 'Schema repair tfacure caisse dates: ' . $e->getMessage();
    }
}

function syncSchemaRepairPersonnelAvanceCicursale(PDO $pdo, array &$results): void
{
    try {
        require_once __DIR__ . '/personnel/personnel_cicursale_helper.php';
        $repaired = personnelRepairAvanceCicursale($pdo);
        if ($repaired > 0) {
            $results['actions'][] =
                "Schema repair: t_avance $repaired ligne(s) cicursale corrigee(s) depuis tuser.cicursale";
        }
    } catch (Throwable $e) {
        $results['actions'][] =
            'Schema repair t_avance cicursale: ' . $e->getMessage();
    }
}

function syncSchemaRepairPersonnelAvanceMoisAnnee(PDO $pdo, array &$results): void
{
    try {
        if (!syncSchemaTableExists($pdo, 't_avance')) {
            return;
        }
        $check = $pdo->query(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 't_avance'
               AND COLUMN_NAME = 'mois'"
        );
        if (!$check || (int) $check->fetchColumn() === 0) {
            return;
        }
        $repaired = $pdo->exec(
            "UPDATE t_avance
             SET mois = MONTH(date_avance), annee = YEAR(date_avance)
             WHERE (mois IS NULL OR annee IS NULL)
               AND date_avance IS NOT NULL"
        );
        if ($repaired !== false && $repaired > 0) {
            $results['actions'][] =
                "Schema repair: t_avance $repaired ligne(s) mois/annee complete(s) depuis date_avance";
        }
    } catch (Throwable $e) {
        $results['actions'][] =
            'Schema repair t_avance mois/annee: ' . $e->getMessage();
    }
}

function syncSchemaVerifyCaisseUnifiedViews(PDO $pdo, array &$results): void
{
    $allOk = true;

    foreach (['v_entrees_caisse', 'v_sorties_caisse'] as $viewName) {
        if (!syncSchemaViewExists($pdo, $viewName)) {
            $allOk = false;
            $results['actions'][] = "[caisse_unified] verification: $viewName ABSENTE";
            continue;
        }

        try {
            $count = (int) $pdo->query("SELECT COUNT(*) FROM `$viewName`")->fetchColumn();
            $pdo->query("SELECT 1 FROM `$viewName` LIMIT 1");
            $results['actions'][] = "[caisse_unified] verification: $viewName OK ($count ligne(s))";
        } catch (Throwable $e) {
            $allOk = false;
            $results['actions'][] =
                "[caisse_unified] verification: $viewName illisible — " . $e->getMessage();
        }
    }

    if (!syncSchemaViewExists($pdo, 'v_entrees_caisse')
        || !syncSchemaViewExists($pdo, 'v_sorties_caisse')) {
        $results['actions'][] =
            '[caisse_unified] verification: vues caisse incompletes — relancer sync_db_schema.php';
        return;
    }

    try {
        $facturation = (int) $pdo->query(
            "SELECT COUNT(*) FROM v_entrees_caisse WHERE origine = 'facturation'"
        )->fetchColumn();
        $results['actions'][] =
            "[caisse_unified] v_entrees_caisse origine=facturation: $facturation ligne(s)";

        $personnelCredit = (int) $pdo->query(
            "SELECT COUNT(*) FROM v_sorties_caisse WHERE codeOps LIKE 'personnel_credit_%'"
        )->fetchColumn();
        $results['actions'][] =
            "[caisse_unified] v_sorties_caisse personnel_credit: $personnelCredit ligne(s)";

        $ddl = syncSchemaGetCaisseUnifiedViewDdl($pdo, 'v_sorties_caisse');
        if ($ddl !== '' && !str_contains($ddl, 'personnel_credit_')) {
            $allOk = false;
            $results['actions'][] =
                '[caisse_unified] verification: branche personnel_credit MANQUANTE dans v_sorties_caisse';
        } elseif ($ddl !== '') {
            $results['actions'][] =
                '[caisse_unified] verification: branche personnel_credit active';
        }
    } catch (Throwable $e) {
        $allOk = false;
        $results['actions'][] = '[caisse_unified] verification stats: ' . $e->getMessage();
    }

    if ($allOk) {
        $results['actions'][] = '[caisse_unified] verification: vues caisse detectees et operationnelles';
    }
}

function syncSchemaRunCleanupCaisseDoublons(PDO $pdo, array &$results): void
{
    $deletes = syncSchemaEmbeddedCleanupCaisseDoublonsDeletes();
    $n = syncSchemaExecuteSqlStatements($pdo, $deletes, $results, 'cleanup_caisse_doublons');
    $results['actions'][] = "[cleanup_caisse_doublons] $n DELETE execute(s) (SQL embarque)";
}

function syncSchemaEmitJson(array $payload): void
{
    $flags = JSON_PRETTY_PRINT;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    $json = json_encode($payload, $flags);
    if ($json === false && isset($payload['actions']) && is_array($payload['actions'])) {
        $payload['actions'] = array_slice($payload['actions'], -80);
        $payload['json_warning'] = 'actions tronquees: ' . json_last_error_msg();
        $json = json_encode($payload, $flags);
    }
    if (ob_get_length() && !defined('SYNC_SCHEMA_EMBEDDED_RUN')) {
        ob_clean();
    }
    echo $json !== false
        ? $json
        : json_encode(['status' => 'error', 'message' => 'json_encode: ' . json_last_error_msg()]);
}

function syncSchemaGetAllModuleDefinitions(): array
{
    /**
     * MODULE-BASED TABLE DEFINITIONS
     */
    $modules = [
        'Core & Admin' => [
            'tuser' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'date_' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'userID' => 'VARCHAR(100) NOT NULL',
                    'userame' => 'VARCHAR(100) NOT NULL',
                    'uuid' => 'VARCHAR(36)',
                    'password' => 'VARCHAR(200) NOT NULL',
                    'userrole' => 'VARCHAR(100) NOT NULL',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'phone' => 'VARCHAR(200) NOT NULL',
                    'access' => "VARCHAR(10) DEFAULT 'yes'",
                    'synchro' => 'TINYINT(1) DEFAULT 0',
                    'otp' => "VARCHAR(200) DEFAULT '1234'",
                    'last_modified_by' => 'VARCHAR(255) DEFAULT \'\'',
                    'last_modified_at' => "DATETIME DEFAULT '1970-01-01 00:00:00'"
                ]
            ],
            'tuserrole' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'uuid' => 'VARCHAR(36)',
                    'date' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'user' => 'VARCHAR(50) NOT NULL',
                    'role' => 'VARCHAR(50) NOT NULL',
                    'Suser' => 'VARCHAR(50) NOT NULL',
                    'synchro' => 'TINYINT(1) DEFAULT 0',
                    'last_modifiedby' => 'VARCHAR(255) DEFAULT \'\'',
                    'last_modified_at' => "DATETIME DEFAULT '1970-01-01 00:00:00'"
                ]
            ],
            'tcicursale' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'uuid' => 'VARCHAR(36)',
                    'date' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'designation' => 'VARCHAR(200) NOT NULL',
                    'entreprise' => "VARCHAR(200) NULL DEFAULT NULL COMMENT 'Nom affiché sur les factures'",
                    'adresse' => 'VARCHAR(200) NOT NULL',
                    'localisaton' => 'VARCHAR(100) NOT NULL',
                    'caisse' => 'VARCHAR(100) NOT NULL',
                    'devise' => "VARCHAR(10) DEFAULT 'USD'",
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(255) DEFAULT \'\'',
                    'last_modified_at' => "DATETIME DEFAULT '1970-01-01 00:00:00'"
                ]
            ],
            'tentreprise' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'date_' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'RaisonSocial' => 'VARCHAR(200) NOT NULL',
                    'RCCM' => 'VARCHAR(100)',
                    'IdNat' => 'VARCHAR(100)',
                    'impot' => 'VARCHAR(100)',
                    'Adresse' => 'VARCHAR(100)',
                    'Phone' => 'VARCHAR(100)',
                    'devise' => "VARCHAR(10) DEFAULT ''",
                    'msgF' => "VARCHAR(500) DEFAULT 'Les marchandises vendues ne sont ni rémises ni échangées'",
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(255) DEFAULT \'\'',
                    'last_modified_at' => "DATETIME DEFAULT '1970-01-01 00:00:00'"
                ]
            ],
            'tlicence' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'licence_key' => 'VARCHAR(100) NOT NULL UNIQUE',
                    'subdomain' => 'VARCHAR(100) NOT NULL',
                    'database_name' => 'VARCHAR(100) NOT NULL',
                    'client_name' => 'VARCHAR(200) NOT NULL',
                    'date_activation' => 'DATE NOT NULL',
                    'date_expiration' => 'DATE NOT NULL',
                    'pc_limit' => 'INT NOT NULL DEFAULT 1',
                    'status' => "ENUM('active', 'expired', 'suspended') DEFAULT 'active'",
                    'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'INDEX (subdomain)',
                    'INDEX (status)',
                    'INDEX (database_name)'
                ]
            ],
            'settings' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'date_' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                    'question' => 'VARCHAR(20) NOT NULL',
                    'reponse' => 'VARCHAR(10) NOT NULL',
                    'stock' => "VARCHAR(200) DEFAULT 'non'",
                    'cicursale' => 'VARCHAR(20) NOT NULL',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => "VARCHAR(255) DEFAULT ''",
                    'last_modified_at' => "DATETIME DEFAULT '1970-01-01 00:00:00'",
                    'afficher_tva' => "VARCHAR(10) DEFAULT 'non'",
                    'taux_tva' => 'DECIMAL(5,2) DEFAULT 16.00',
                    'autoriser_modification_prix' => "VARCHAR(10) DEFAULT 'non'",
                    'bloquer_operations_sans_cloture' => "VARCHAR(10) DEFAULT 'non'"
                ]
            ],
            't_audit_log' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'table_name' => 'VARCHAR(100) NOT NULL',
                    'operation' => "ENUM('INSERT','UPDATE','DELETE') NOT NULL",
                    'record_id' => 'VARCHAR(100) NOT NULL',
                    'before_values' => 'LONGTEXT',
                    'after_values' => 'LONGTEXT',
                    'user' => 'VARCHAR(100) NOT NULL',
                    'ip_address' => 'VARCHAR(45)',
                    'cicursale' => 'VARCHAR(100)',
                    'created_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP'
                ]
            ]
        ],
        'Finance & Accounting' => [
            'plan_comptableasbl' => [
                'columns' => [
                    'ID_compte' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'ref' => 'VARCHAR(10)',
                    'Code_compte' => 'VARCHAR(100) NOT NULL',
                    'Libelle_compte' => 'VARCHAR(255) NOT NULL',
                    'Type_compte' => "ENUM('Actif','Passif','Produit','Charge','Trésorerie','Capitaux','Immobilisation','Stock','Client','Fournisseur','Banque','Caisse','Amortis./Provision','Résultat-Bilan','Titre','Salarié','Aucune','Autre')",
                    'Sous_type_compte' => 'VARCHAR(255)',
                    'Parent_compte' => 'VARCHAR(20)',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => "VARCHAR(255) DEFAULT ''",
                    'last_modified_at' => "DATETIME DEFAULT '1970-01-01 00:00:00'"
                ]
            ],
            'sous_comptes' => [
                'columns' => [
                    'ID_sous_compte' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'ID_compte_principal' => 'INT',
                    'Code_sous_compte' => 'VARCHAR(200) NOT NULL',
                    'Libelle_sous_compte' => 'VARCHAR(200) NOT NULL',
                    'Type_sous_compte' => "ENUM('Actif','Passif','Charges','Produits')",
                    'typeC' => 'VARCHAR(200)',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => "VARCHAR(255) DEFAULT ''",
                    'last_modified_at' => "DATETIME DEFAULT '1970-01-01 00:00:00'"
                ]
            ],
            't_journal_comptable' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'numero_piece' => "VARCHAR(50) DEFAULT ''",
                    'date_piece' => 'DATE NOT NULL',
                    'libelle_piece' => "VARCHAR(500) DEFAULT ''",
                    'type_ecriture' => "VARCHAR(10) DEFAULT 'debit'",
                    'code_compte' => "VARCHAR(20) DEFAULT ''",
                    'montant' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'devise' => "VARCHAR(10) DEFAULT 'USD'",
                    'taux_change' => 'DECIMAL(10,4) DEFAULT 1.0000',
                    'reference_externe' => 'VARCHAR(100) DEFAULT NULL',
                    'groupe_operation' => 'VARCHAR(100) DEFAULT NULL',
                    'piece_jointe' => 'VARCHAR(200) DEFAULT NULL',
                    'cicursale' => "VARCHAR(50) DEFAULT ''",
                    'exercice' => "VARCHAR(50) DEFAULT ''",
                    'user' => "VARCHAR(50) DEFAULT ''",
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => "VARCHAR(255) DEFAULT ''",
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'created_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                ],
                'indexes' => [
                    'idx_code_compte' => '(`code_compte`)',
                    'idx_date_piece' => '(`date_piece`)',
                    'idx_numero_piece' => '(`numero_piece`)',
                    'idx_cicursale' => '(`cicursale`)',
                    'idx_reference_externe' => '(`reference_externe`)',
                    'idx_groupe_operation' => '(`groupe_operation`)',
                    'idx_reference_groupe' => '(`reference_externe`, `groupe_operation`)',
                ],
            ],
            't_soldes_comptables' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'code_compte' => 'VARCHAR(20) NOT NULL',
                    'libelle_compte' => 'VARCHAR(200) NOT NULL',
                    'type_compte' => "ENUM('actif','passif','produit','charge','capital') NOT NULL",
                    'categorie' => "ENUM('bilan','resultat') NOT NULL",
                    'solde_debit' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'solde_credit' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'solde_net' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'cicursale' => 'VARCHAR(50) NOT NULL',
                    'exercice' => 'VARCHAR(50) NOT NULL',
                    'periode' => "VARCHAR(20) NOT NULL COMMENT 'jour, mois, annee, cumule'",
                    'date_fin_periode' => 'DATE NOT NULL',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => "VARCHAR(255) DEFAULT ''",
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'created_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'unique_solde_compte_periode' => '(`code_compte`, `cicursale`, `exercice`, `periode`, `date_fin_periode`)',
                    'idx_code_compte' => '(`code_compte`)',
                    'idx_categorie' => '(`categorie`)',
                    'idx_type_compte' => '(`type_compte`)',
                    'idx_cicursale_exercice' => '(`cicursale`, `exercice`)',
                    'idx_date_fin_periode' => '(`date_fin_periode`)'
                ]
            ],
            'etats_de_besoins' => [
                'columns' => [
                    'ID' => 'BIGINT PRIMARY KEY AUTO_INCREMENT',
                    'codeOps' => 'VARCHAR(200) NOT NULL',
                    'demandeur' => 'VARCHAR(100)',
                    'projet' => 'VARCHAR(200) NOT NULL',
                    'libelle' => 'VARCHAR(200) NOT NULL',
                    'date_demande' => 'DATE',
                    'status' => "ENUM('en attente','approuvé_finance','approuvé_admin','servi') DEFAULT 'en attente'",
                    'qte' => 'DOUBLE NOT NULL',
                    'desigation' => 'VARCHAR(200) NOT NULL',
                    'montant' => 'DOUBLE NOT NULL',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP'
                ]
            ]
        ],
        'Stocks & Inventory' => [
            'tproduit' => [
                'columns' => [
                    'id_' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'id' => 'VARCHAR(100)',
                    'uuid' => 'VARCHAR(36)',
                    'designation' => 'VARCHAR(200) NOT NULL',
                    'stock' => 'DOUBLE DEFAULT 0',
                    'montant' => 'DOUBLE NOT NULL',
                    'prixUnDet' => 'DOUBLE NOT NULL',
                    'unite' => 'VARCHAR(30) NOT NULL',
                    'Scompte' => 'VARCHAR(200) NOT NULL',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'last_modified_by' => 'VARCHAR(255) DEFAULT \'\'',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'synchro' => 'TINYINT(1) DEFAULT 0'
                ],
                'indexes' => [
                    'idx_uuid' => '(uuid)',
                    'idx_cicursale' => '(cicursale)',
                    'idx_designation' => '(designation)'
                ]
            ],
            'biens_stock' => [
                'columns' => [
                    'id' => 'VARCHAR(50) NOT NULL PRIMARY KEY',
                    'nom' => 'VARCHAR(200) NOT NULL',
                    'categorie_id' => 'VARCHAR(50) NOT NULL',
                    'quantite_stock' => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
                    'quantite_min' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'prix_unitaire' => 'DECIMAL(10,2)',
                    'statut' => "ENUM('disponible','reserve','endommage','perdu','retire') DEFAULT 'disponible'"
                ]
            ],
            'tsortie' => [
                'columns' => [
                    'id_' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'codeOps' => 'VARCHAR(250) NOT NULL',
                    'designation' => 'VARCHAR(200)',
                    'qte' => 'DOUBLE',
                    'cicursale' => 'VARCHAR(100)',
                    'dateOps' => 'DATE',
                    'destinataire' => 'VARCHAR(200)',
                    'motif' => 'VARCHAR(500)',
                    'user' => 'VARCHAR(100)'
                ]
            ]
        ],
        'Credits & Modules' => [
            'tfacture_credit' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'codeOps' => 'VARCHAR(250) NOT NULL',
                    'dateOps' => 'DATE NOT NULL',
                    'type_credit' => "ENUM('client','agent','fournisseur') NOT NULL",
                    'code_beneficiaire' => 'VARCHAR(200) NOT NULL',
                    'nom_beneficiaire' => 'VARCHAR(200) NOT NULL',
                    'montant_facture' => 'DECIMAL(15,2) NOT NULL',
                    'cicursale' => 'VARCHAR(50) NOT NULL',
                    'devise' => "VARCHAR(10) DEFAULT 'USD'",
                    'exercice' => 'VARCHAR(50) DEFAULT NULL',
                    'user' => 'VARCHAR(100) DEFAULT NULL',
                    'observation' => 'TEXT DEFAULT NULL',
                    'date_echeance' => 'DATE DEFAULT NULL',
                    'annule' => 'TINYINT(1) DEFAULT 0',
                    'date_' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(100) DEFAULT NULL',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'uuid' => 'VARCHAR(36) DEFAULT NULL'
                ],
                'indexes' => [
                    'idx_echeance' => '(date_echeance)',
                    'idx_dateOps' => '(dateOps)',
                    'idx_cicursale' => '(cicursale)',
                    'idx_annule' => '(annule)'
                ]
            ],
            'tpaiement_credit' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'codeOps' => 'VARCHAR(20) NOT NULL',
                    'type_credit' => "ENUM('client','agent','fournisseur') NOT NULL",
                    'code_beneficiaire' => 'VARCHAR(200) NOT NULL',
                    'nom_beneficiaire' => 'VARCHAR(200) NOT NULL',
                    'montant_paye' => 'DECIMAL(15,2) NOT NULL',
                    'date_paiement' => 'DATE NOT NULL',
                    'mode_paiement' => "ENUM('cash','mobile','cheque','virement','compensation') NOT NULL DEFAULT 'cash'",
                    'reference' => 'VARCHAR(100) DEFAULT NULL',
                    'encaisse' => 'TINYINT(1) DEFAULT 0',
                    'ordre_approv_id' => 'VARCHAR(50) DEFAULT NULL',
                    'paiement_tpaiement_id' => 'BIGINT DEFAULT NULL',
                    'observations' => 'TEXT DEFAULT NULL',
                    'cicursale' => 'VARCHAR(50) NOT NULL',
                    'devise' => "VARCHAR(10) DEFAULT 'USD'",
                    'exercice' => 'VARCHAR(50) NOT NULL',
                    'annule' => 'TINYINT(1) DEFAULT 0',
                    'user' => 'VARCHAR(50) NOT NULL',
                    'uuid' => 'VARCHAR(100) DEFAULT NULL UNIQUE',
                    'synchro' => 'INT NOT NULL DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(255) NOT NULL DEFAULT \'\'',
                    'last_modified_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'created_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'unique_codeops' => 'UNIQUE (codeOps)',
                    'uuid' => 'UNIQUE (uuid)',
                    'idx_beneficiaire' => '(type_credit, code_beneficiaire)',
                    'idx_date' => '(date_paiement)',
                    'idx_cicursale' => '(cicursale)'
                ]
            ],
            'tcompte_credit' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'type_credit' => "ENUM('client','agent','fournisseur') NOT NULL",
                    'code_beneficiaire' => 'VARCHAR(200) NOT NULL',
                    'nom_beneficiaire' => 'VARCHAR(200) NOT NULL',
                    'phone_beneficiaire' => 'VARCHAR(20) DEFAULT NULL',
                    'dette_totale' => 'DECIMAL(15,2) DEFAULT 0',
                    'montant_paye' => 'DECIMAL(15,2) DEFAULT 0',
                    'solde_restant' => 'DECIMAL(15,2) DEFAULT 0',
                    'plafond_credit' => 'DECIMAL(15,2) DEFAULT NULL',
                    'cicursale' => 'VARCHAR(50) NOT NULL',
                    'devise' => "VARCHAR(10) DEFAULT 'USD'",
                    'actif' => 'TINYINT(1) DEFAULT 1',
                    'observations' => 'TEXT DEFAULT NULL',
                    'date_' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(100) DEFAULT NULL',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'uuid' => 'VARCHAR(36) DEFAULT NULL'
                ],
                'indexes' => [
                    'unique_credit' => '(type_credit, code_beneficiaire, cicursale) UNIQUE',
                    'idx_solde_restant' => '(solde_restant)',
                    'idx_plafond' => '(plafond_credit)',
                    'idx_type_credit' => '(type_credit)',
                    'idx_actif' => '(actif)'
                ]
            ],
            'tclient' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'nomclient' => 'VARCHAR(200) NOT NULL',
                    'phoneclient' => 'VARCHAR(100)',
                    'Scompte' => 'VARCHAR(100) NOT NULL',
                    'synchro' => 'TINYINT(1) DEFAULT 0'
                ]
            ]
        ],
        'Marketing & Social' => [
            'tmarketeur' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_marketeur' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'nom' => 'VARCHAR(100) NOT NULL',
                    'prenom' => 'VARCHAR(100)',
                    'telephone' => 'VARCHAR(50)',
                    'adresse' => 'VARCHAR(255)',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'devise_principale' => "VARCHAR(10) DEFAULT 'USD'",
                    'actif' => 'TINYINT(1) DEFAULT 1',
                    'commission_taux' => 'DECIMAL(5,2) DEFAULT 0.00',
                    'observations' => 'TEXT',
                    'synchro' => 'TINYINT(1) DEFAULT 0'
                ]
            ],
            'tmarketeur_session' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_session' => 'VARCHAR(100) NOT NULL UNIQUE',
                    'code_marketeur' => 'VARCHAR(50) NOT NULL',
                    'date_session' => 'DATE NOT NULL',
                    'heure_depart' => 'TIME',
                    'heure_retour' => 'TIME',
                    'total_sorti' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'total_vendu_cash' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'total_vendu_credit' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'total_retourne' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'montant_verse' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'devise' => "VARCHAR(10) DEFAULT 'USD'",
                    'ecart' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'cicursale' => 'VARCHAR(100)',
                    'exercice' => 'VARCHAR(50)',
                    'user' => 'VARCHAR(100)',
                    'observations' => 'TEXT',
                    'statut' => "ENUM('en_cours','cloturee','annulee') DEFAULT 'en_cours'"
                ]
            ],
            'tmarketeur_session_produit' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_session' => 'VARCHAR(100) NOT NULL',
                    'produit_id' => 'VARCHAR(100) NOT NULL',
                    'qte_sortie' => 'DECIMAL(10,2) NOT NULL',
                    'qte_vendue' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'qte_retournee' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'prix_vente' => 'DECIMAL(10,2) NOT NULL'
                ]
            ],
            'tmarketeur_versement' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'uuid' => 'VARCHAR(36) NOT NULL UNIQUE',
                    'code_marketeur' => 'VARCHAR(50) NOT NULL',
                    'code_session' => 'VARCHAR(100) DEFAULT NULL',
                    'montant' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'devise' => "VARCHAR(10) DEFAULT 'USD'",
                    'date_versement' => 'DATETIME NOT NULL',
                    'mode_paiement' => "VARCHAR(20) DEFAULT 'cash'",
                    'observations' => 'TEXT',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'exercice' => 'VARCHAR(50) NOT NULL DEFAULT \'\'',
                    'created_by' => 'VARCHAR(100) NOT NULL',
                    'created_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'synchro' => 'TINYINT(1) DEFAULT 0'
                ],
                'indexes' => [
                    'idx_code_marketeur' => '(code_marketeur)',
                    'idx_date_versement' => '(date_versement)',
                    'idx_cicursale' => '(cicursale)'
                ]
            ],
            'chattable' => [
                'columns' => [
                    'username' => 'VARCHAR(20) NOT NULL',
                    'message' => 'VARCHAR(200) NOT NULL',
                    'time' => 'VARCHAR(100) NOT NULL'
                ]
            ],
            'reviewtable' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'target_id' => 'VARCHAR(100)',
                    'comment' => 'TEXT',
                    'user' => 'VARCHAR(100)'
                ]
            ]
        ],
        'HR & Personnel' => [
            't_personnel' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'code' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'nom' => 'VARCHAR(100) NOT NULL',
                    'postnom' => 'VARCHAR(100)',
                    'prenom' => 'VARCHAR(100)',
                    'sexe' => "ENUM('M','F') DEFAULT 'M'",
                    'date_naissance' => 'DATE',
                    'telephone' => 'VARCHAR(20)',
                    'email' => 'VARCHAR(100)',
                    'adresse' => 'TEXT',
                    'fonction' => 'VARCHAR(100)',
                    'service' => 'VARCHAR(100)',
                    'bureau' => 'VARCHAR(100)',
                    'date_embauche' => 'DATE',
                    'salaire_base' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'devise' => "VARCHAR(10) DEFAULT 'USD'",
                    'statut' => "ENUM('actif','suspendu','licencie','quitte') DEFAULT 'actif'",
                    // 🎯 NOUVEAU: Colonnes pour traçabilité RH
                    'etat_civil' => "ENUM('celibataire','marie','divorce','veuf') DEFAULT 'celibataire'",
                    'nombre_enfants' => 'INT DEFAULT 0',
                    'numero_matricule' => 'VARCHAR(50) UNIQUE',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(100)',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ]
            ],
            't_paie' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'codeOps' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'code_agent' => 'VARCHAR(50) NOT NULL',
                    'mois' => 'INT NOT NULL',
                    'annee' => 'INT NOT NULL',
                    'salaire_base' => 'DECIMAL(15,2) NOT NULL',
                    'primes' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'allocations_familiales' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'logement_transport' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'iprh' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'cnss_ouvriere' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'cnss_patronale' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'inpp' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'onem' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'avances' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'emprunts' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'net_a_payer' => 'DECIMAL(15,2) NOT NULL',
                    'devise' => 'VARCHAR(10) NOT NULL',
                    'statut' => "ENUM('brouillon','valide','paye') DEFAULT 'brouillon'",
                    'date_paiement' => 'DATETIME',
                    'codeOps_paiement' => 'VARCHAR(50)',
                    'user' => 'VARCHAR(100)',
                    'cicursale' => 'VARCHAR(100)',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => "VARCHAR(100) DEFAULT ''",
                    'last_modified_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'idx_paie_modified' => 'KEY (`last_modified_at`)',
                    'idx_code_agent' => 'KEY (`code_agent`)',
                    'idx_mois_annee' => 'KEY (`mois`, `annee`)',
                    'idx_cicursale' => 'KEY (`cicursale`)',
                    'idx_statut' => 'KEY (`statut`)'
                ]
            ],
            't_emprunt' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'code_ops' => 'VARCHAR(50) UNIQUE',
                    'code_agent' => 'VARCHAR(50) NOT NULL',
                    'montant_principal' => 'DECIMAL(15,2) NOT NULL',
                    'montant_rembourse' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'nb_echeances' => 'INT DEFAULT 0',
                    'montant_mensuel' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'reste_a_payer' => 'DECIMAL(15,2) NOT NULL',
                    'devise' => 'VARCHAR(10) NOT NULL',
                    'date_emprunt' => 'DATE',
                    'date_debut' => 'DATE',
                    'motif' => 'TEXT',
                    'statut' => "ENUM('en_cours','solde','annule') DEFAULT 'en_cours'",
                    'cicursale' => 'VARCHAR(100)',
                    'user' => 'VARCHAR(100)',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => "VARCHAR(100) DEFAULT ''",
                    'last_modified_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'idx_emprunt_modified' => 'KEY (`last_modified_at`)',
                    'idx_cicursale' => 'KEY (`cicursale`)',
                    'idx_code_agent' => 'KEY (`code_agent`)',
                    'idx_statut' => 'KEY (`statut`)'
                ]
            ],
            't_echeancier' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'id_emprunt' => 'BIGINT NOT NULL',
                    'mois' => 'INT NOT NULL',
                    'annee' => 'INT NOT NULL',
                    'montant' => 'DECIMAL(15,2) NOT NULL',
                    'paye' => 'TINYINT(1) DEFAULT 0',
                    'date_paye' => 'DATE',
                    'paie_id' => 'BIGINT',
                    'last_modified_by' => "VARCHAR(100) DEFAULT ''",
                    'last_modified_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'idx_echeancier_modified' => 'KEY (`last_modified_at`)',
                    'idx_id_emprunt' => 'KEY (`id_emprunt`)',
                    'idx_mois_annee' => 'KEY (`mois`, `annee`)',
                    'idx_paye' => 'KEY (`paye`)'
                ]
            ],
            't_avance' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'codeOps' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'code_agent' => 'VARCHAR(50) NOT NULL',
                    'montant' => 'DECIMAL(15,2) NOT NULL',
                    'montant_rembourse' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'devise' => 'VARCHAR(10) NOT NULL',
                    'date_avance' => 'DATE',
                    'motif' => 'TEXT',
                    'statut' => "ENUM('en_cours','remboursee','annulee') DEFAULT 'en_cours'",
                    'mois' => 'INT DEFAULT NULL',
                    'annee' => 'INT DEFAULT NULL',
                    'cicursale' => 'VARCHAR(100)',
                    'user' => 'VARCHAR(100)',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'idx_mois_annee' => 'KEY (`mois`, `annee`)',
                ]
            ],
            't_personnel_remboursement' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'code_ops' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'parent_code_ops' => 'VARCHAR(50) NOT NULL',
                    'type' => "ENUM('avance','emprunt') NOT NULL",
                    'mode' => "ENUM('cash','paie') NOT NULL DEFAULT 'cash'",
                    'montant' => 'DECIMAL(15,2) NOT NULL',
                    'date_remboursement' => 'DATETIME NOT NULL',
                    'code_agent' => 'VARCHAR(50) NOT NULL',
                    'devise' => 'VARCHAR(10) NOT NULL DEFAULT \'USD\'',
                    'cicursale' => 'VARCHAR(100)',
                    'user' => 'VARCHAR(100)',
                    'statut' => "ENUM('actif','annule') DEFAULT 'actif'",
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => "VARCHAR(100) DEFAULT ''",
                    'last_modified_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'idx_remb_parent' => 'KEY (`parent_code_ops`)',
                    'idx_remb_agent' => 'KEY (`code_agent`)',
                    'idx_remb_mode' => 'KEY (`mode`)',
                    'idx_remb_date' => 'KEY (`date_remboursement`)'
                ]
            ],
            't_prime' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'code_agent' => 'VARCHAR(50) NOT NULL',
                    'type' => 'VARCHAR(100) NOT NULL',
                    'description' => 'TEXT',
                    'montant' => 'DECIMAL(15,2) NOT NULL',
                    'devise' => 'VARCHAR(10) NOT NULL',
                    'est_pourcentage' => 'TINYINT(1) DEFAULT 0',
                    'date_debut' => 'DATE',
                    'date_fin' => 'DATE',
                    'actif' => 'TINYINT(1) DEFAULT 1',
                    'cicursale' => 'VARCHAR(100)',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ]
            ],
            't_retenue' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'code_agent' => 'VARCHAR(50) NOT NULL',
                    'type' => 'VARCHAR(100) NOT NULL',
                    'description' => 'TEXT',
                    'montant' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'pourcentage' => 'DECIMAL(5,2) DEFAULT 0.00',
                    'est_pourcentage' => 'TINYINT(1) DEFAULT 1',
                    'devise' => 'VARCHAR(10) NOT NULL',
                    'mois' => 'INT',
                    'annee' => 'INT',
                    'actif' => 'TINYINT(1) DEFAULT 1',
                    'cicursale' => 'VARCHAR(100)',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ]
            ],
            // 🎯 NOUVEAU: Tables de traçabilité de paie
            't_payroll_journal' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'mois' => 'INT NOT NULL',
                    'annee' => 'INT NOT NULL',
                    'date_generation' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'agent_code' => 'VARCHAR(100) NOT NULL',
                    'agent_nom' => 'VARCHAR(200) NOT NULL',
                    'agent_fonction' => 'VARCHAR(100)',
                    'agent_service' => 'VARCHAR(100)',
                    'salaire_base' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'total_primes' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'allocations_familiales' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'brut' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'cnss_ouvriere' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'iprh' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'total_avances_retenues' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'avances_details' => 'JSON',
                    'total_credits_retenus' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'credits_details' => 'JSON',
                    'autres_retenues' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'autres_retenues_details' => 'JSON',
                    'net_a_payer' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'caisse_sortie_code' => 'VARCHAR(100)',
                    'caisse_montant' => 'DECIMAL(15,2)',
                    'caisse_date' => 'DATE',
                    'caisse_user' => 'VARCHAR(100)',
                    'comptable_journalise' => 'TINYINT(1) DEFAULT 0',
                    'comptable_user' => 'VARCHAR(100)',
                    'comptable_date' => 'DATETIME',
                    'piece_comptable' => 'VARCHAR(100)',
                    'statut' => "ENUM('calcule','valide','paye','journalise') DEFAULT 'calcule'",
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'devise' => "VARCHAR(10) DEFAULT 'USD'",
                    'exercice' => 'VARCHAR(10)',
                    'user_generation' => 'VARCHAR(100)',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => "VARCHAR(255) DEFAULT ''",
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'uuid' => 'VARCHAR(36)'
                ],
                'indexes' => [
                    'idx_period' => '(mois, annee)',
                    'idx_agent' => '(agent_code)',
                    'idx_caisse' => '(caisse_sortie_code)',
                    'idx_statut' => '(statut)'
                ]
            ],
            't_payroll_audit' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'payroll_journal_id' => 'BIGINT NOT NULL',
                    'action' => "ENUM('create','update','delete','validate','pay','journalize') NOT NULL",
                    'field_changed' => 'VARCHAR(100)',
                    'old_value' => 'TEXT',
                    'new_value' => 'TEXT',
                    'user_action' => 'VARCHAR(100)',
                    'date_action' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'ip_address' => 'VARCHAR(50)'
                ],
                'indexes' => [
                    'idx_payroll' => '(payroll_journal_id)',
                    'idx_action' => '(action)',
                    'idx_date' => '(date_action)'
                ]
            ],
            't_payroll_reconciliation' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'mois' => 'INT NOT NULL',
                    'annee' => 'INT NOT NULL',
                    'total_brut_calcule' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'total_cnss_calcule' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'total_iprh_calcule' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'total_avances_calcule' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'total_credits_calcule' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'total_net_calcule' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'total_net_caisse' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'caisse_operations' => 'JSON',
                    'ecart' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'ecart_explique' => 'TEXT',
                    'ecart_resolu' => 'TINYINT(1) DEFAULT 0',
                    'valide_par' => 'VARCHAR(100)',
                    'date_validation' => 'DATETIME',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'devise' => "VARCHAR(10) DEFAULT 'USD'",
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => "VARCHAR(255) DEFAULT ''",
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'uuid' => 'VARCHAR(36)'
                ],
                'indexes' => [
                    'idx_period' => '(mois, annee)',
                    'idx_ecart' => '(ecart)',
                    'idx_unique_period' => '(mois, annee, cicursale) UNIQUE'
                ]
            ]
        ],
        'Apartment Management' => [
            't_apartment_properties' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_property' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'designation' => 'VARCHAR(200) NOT NULL',
                    'adresse' => 'TEXT',
                    'nombre_unites' => 'INT DEFAULT 0',
                    'cicursale' => 'VARCHAR(100) NOT NULL'
                ]
            ],
            't_apartment_units' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_unit' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'code_property' => 'VARCHAR(50) NOT NULL',
                    'numero' => 'VARCHAR(20) NOT NULL',
                    'type_unit' => "ENUM('studio','1ch','2ch','3ch','commerce') DEFAULT 'studio'",
                    'statut' => "ENUM('disponible','occupee','maintenance','reservee','hors_service') DEFAULT 'disponible'",
                    'loyer_usd' => 'DECIMAL(10,2) DEFAULT 0.00'
                ]
            ],
            't_apartment_tenants' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_tenant' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'nom_complet' => 'VARCHAR(200) NOT NULL',
                    'telephone' => 'VARCHAR(50)',
                    'email' => 'VARCHAR(100)'
                ]
            ],
            't_apartment_leases' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_lease' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'code_tenant' => 'VARCHAR(50) NOT NULL',
                    'code_unit' => 'VARCHAR(50) NOT NULL',
                    'date_debut' => 'DATETIME NOT NULL',
                    'loyer_montant_usd' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'statut' => "ENUM('actif','termine','resilie') DEFAULT 'actif'"
                ]
            ],
            't_apartment_folio' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_folio' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'code_lease' => 'VARCHAR(50) NOT NULL',
                    'type_operation' => "ENUM('charge','paiement','ajustement','garantie','deduction_garantie','remboursement_garantie')",
                    'montant_usd' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'montant_cdf' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'solde_cumule_usd' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'solde_cumule_cdf' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'periode_concernee' => 'VARCHAR(20)',
                    'date_paiement' => 'DATETIME',
                    'periode_cloturee' => 'TINYINT(1) DEFAULT 0',
                    'date_cloture_periode' => 'DATETIME',
                    'cicursale' => 'VARCHAR(100)',
                    'user' => 'VARCHAR(100)',
                    'exercice' => 'VARCHAR(50)',
                    'synchro' => 'TINYINT DEFAULT 0',
                    'uuid' => 'VARCHAR(36) UNIQUE',
                    'last_modified_by' => 'VARCHAR(100)',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ]
            ],
            't_apartment_period_cloture' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_cloture' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'periode' => 'VARCHAR(20) NOT NULL',
                    'mois' => 'INT NOT NULL',
                    'annee' => 'INT NOT NULL',
                    'type_period' => "ENUM('mensuel','trimestriel','annuel','personnalise') DEFAULT 'mensuel'",
                    'date_debut_periode' => 'DATETIME NOT NULL',
                    'date_fin_periode' => 'DATETIME NOT NULL',
                    'date_cloture' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                    'user_cloture' => 'VARCHAR(100) NOT NULL',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'exercice' => 'VARCHAR(50) NOT NULL',
                    'total_loyers_attendus_usd' => 'DECIMAL(15,2) DEFAULT 0',
                    'total_loyers_attendus_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'total_paiements_recus_usd' => 'DECIMAL(15,2) DEFAULT 0',
                    'total_paiements_recus_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'total_recouvre_usd' => 'DECIMAL(15,2) DEFAULT 0',
                    'total_recouvre_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'taux_recouvrement' => 'DECIMAL(5,2) DEFAULT 0',
                    'nombre_baux_actifs' => 'INT DEFAULT 0',
                    'nombre_locataires_recouvres' => 'INT DEFAULT 0',
                    'statut' => "ENUM('ouvert','en_cours_cloture','cloture','annule') DEFAULT 'ouvert'",
                    'notes' => 'TEXT',
                    'synchro' => 'TINYINT DEFAULT 0',
                    'uuid' => 'VARCHAR(36) UNIQUE',
                    'last_modified_by' => 'VARCHAR(100)',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'idx_periode' => '(periode)',
                    'idx_mois_annee' => '(mois, annee)',
                    'idx_statut' => '(statut)',
                    'idx_cicursale' => '(cicursale)',
                    'unique_period_cicursale' => '(periode, cicursale) UNIQUE'
                ]
            ]
        ],
        'Super Agent (SA)' => [
            'tsim_mere' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'numero' => 'VARCHAR(20) NOT NULL UNIQUE',
                    'nom' => 'VARCHAR(100) NOT NULL',
                    'solde_unitees' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'target_mensuel' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'statut' => "ENUM('active','inactive','suspendue') DEFAULT 'active'"
                ]
            ],
            'tsim_agent' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'numero_sim' => 'VARCHAR(20) NOT NULL UNIQUE',
                    'nom_agent' => 'VARCHAR(100) NOT NULL',
                    'sim_mere_id' => 'INT NOT NULL',
                    'statut' => "ENUM('active','inactive') DEFAULT 'active'"
                ]
            ],
            'tsa_transaction' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'reference_unique' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'sim_agent_id' => 'INT NOT NULL',
                    'sim_mere_id' => 'INT NOT NULL',
                    'montant_remis' => 'DECIMAL(15,2) NOT NULL',
                    'devise' => "ENUM('USD','CDF') NOT NULL",
                    'nombre_unitees' => 'DECIMAL(15,2) NOT NULL',
                    'etat' => "ENUM('en_attente','en_cours','termine','annule') DEFAULT 'en_attente'"
                ]
            ],
            'tsa_tranche' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'transaction_id' => 'INT NOT NULL',
                    'numero_tranche' => 'INT NOT NULL',
                    'unitees_envoyees' => 'DECIMAL(15,2) NOT NULL',
                    'statut' => "ENUM('en_cours','reussi','echoue') DEFAULT 'en_cours'"
                ]
            ],
            'tsa_target_mensuel' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'sim_mere_id' => 'INT NOT NULL',
                    'annee' => 'INT NOT NULL',
                    'mois' => 'INT NOT NULL',
                    'target_unitees' => 'DECIMAL(15,2) NOT NULL',
                    'unitees_vendues' => 'DECIMAL(15,2) DEFAULT 0.00'
                ]
            ],
            'tsa_alerte' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'type_alerte' => "ENUM('solde_insuffisant','target_non_atteinte','tranche_non_executee','autre') NOT NULL",
                    'priorite' => "ENUM('basse','moyenne','haute','critique') DEFAULT 'moyenne'",
                    'titre' => 'VARCHAR(200) NOT NULL',
                    'message' => 'TEXT NOT NULL',
                    'statut' => "ENUM('nouvelle','vue','traitee','ignoree') DEFAULT 'nouvelle'"
                ]
            ]
        ],
        'Tontine & Social' => [
            't_tontine_dossier' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'uuid' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'scompte_client' => 'VARCHAR(50) NOT NULL',
                    'objectif_montant' => 'DECIMAL(15,2) NOT NULL',
                    'montant_atteint' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'devise' => 'VARCHAR(10) NOT NULL',
                    'statut' => "VARCHAR(20) DEFAULT 'actif'"
                ]
            ],
            't_tontine_versement' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'uuid' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'dossier_uuid' => 'VARCHAR(50) NOT NULL',
                    'montant' => 'DECIMAL(15,2) NOT NULL',
                    'date_versement' => 'DATETIME DEFAULT CURRENT_TIMESTAMP'
                ]
            ],
            't_tontine_retrait' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'uuid' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'dossier_uuid' => 'VARCHAR(50) NOT NULL',
                    'montant' => 'DECIMAL(15,2) NOT NULL',
                    'type_retrait' => "VARCHAR(20) NOT NULL"
                ]
            ],
            't_tontine_amende' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'uuid' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'dossier_uuid' => 'VARCHAR(50) NOT NULL',
                    'montant' => 'DECIMAL(15,2) NOT NULL',
                    'motif' => 'TEXT NOT NULL'
                ]
            ]
        ],
        'Utility & Legacy' => [
            'counter' => ['columns' => ['visit' => 'INT NOT NULL', 'id' => 'INT PRIMARY KEY']],
            'contacttable' => ['columns' => ['fullname' => 'VARCHAR(20)', 'email' => 'VARCHAR(100)', 'message' => 'TEXT', 'time' => 'VARCHAR(100)']],
            'ratingtable' => ['columns' => ['fname' => 'VARCHAR(20)', 'ui' => 'INT', 'performance' => 'INT', 'design' => 'INT', 'usablity' => 'INT']],
            'projects' => ['columns' => ['id' => 'INT AUTO_INCREMENT PRIMARY KEY', 'title' => 'VARCHAR(255)', 'description' => 'TEXT']],
            'project_images' => ['columns' => ['id' => 'INT AUTO_INCREMENT PRIMARY KEY', 'project_id' => 'INT', 'image_name' => 'VARCHAR(255)']],
            'previsualiser' => ['columns' => ['id' => 'BIGINT PRIMARY KEY', 'dates' => 'DATETIME DEFAULT CURRENT_TIMESTAMP', 'cicursale' => 'VARCHAR(200)']],
            'tcommentaires' => ['columns' => ['id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY', 'date_' => 'DATETIME DEFAULT CURRENT_TIMESTAMP', 'commentaire' => 'VARCHAR(200)', 'idPub' => 'BIGINT']],
            'tpartenaires' => ['columns' => ['id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY', 'type' => 'VARCHAR(100)', 'filepath' => 'VARCHAR(100)']],
            'tposts' => ['columns' => ['id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY', 'title' => 'VARCHAR(200)', 'description' => 'MEDIUMTEXT', 'filepath' => 'VARCHAR(100)']]
        ],
        'Audit & Reconciliations' => [
            't_reconciliations_caisse' => [
                'columns' => [
                    'id' => 'VARCHAR(50) PRIMARY KEY',
                    'date_reconciliation' => 'DATE NOT NULL',
                    'devise' => "VARCHAR(10) DEFAULT 'USD'",
                    'solde_final' => 'DECIMAL(15,2) NOT NULL',
                    'ecart' => 'DECIMAL(15,2)'
                ]
            ],
            't_reconciliations_stock' => [
                'columns' => [
                    'id' => 'VARCHAR(50) PRIMARY KEY',
                    'date_reconciliation' => 'DATE NOT NULL',
                    'data_json' => 'LONGTEXT NOT NULL',
                    'nb_produits' => 'INT DEFAULT 0'
                ]
            ],
            't_taux_change' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'date_taux' => 'DATE NOT NULL',
                    'taux' => 'DECIMAL(15,4) NOT NULL'
                ]
            ]
        ],
        'Hotel Management' => [
            't_hotel_room_types' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_type' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'designation' => 'VARCHAR(100) NOT NULL',
                    'description' => 'TEXT',
                    'prix_base_usd' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'prix_base_cdf' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'actif' => 'TINYINT(1) DEFAULT 1'
                ]
            ],
            't_hotel_rooms' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'numero_chambre' => 'VARCHAR(20) NOT NULL UNIQUE',
                    'code_type' => 'VARCHAR(50) NOT NULL',
                    'etage' => 'INT DEFAULT 1',
                    'statut' => "VARCHAR(30) DEFAULT 'disponible'",
                    'prix_nuitee_usd' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'prix_nuitee_cdf' => 'DECIMAL(10,2) DEFAULT 0.00'
                ]
            ],
            't_hotel_guests' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_guest' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'nom_complet' => 'VARCHAR(200) NOT NULL',
                    'telephone' => 'VARCHAR(50)',
                    'email' => 'VARCHAR(100)',
                    'nationalite' => 'VARCHAR(100)',
                    'numero_piece' => 'VARCHAR(100)'
                ]
            ],
            't_hotel_reservations' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_reservation' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'code_guest' => 'VARCHAR(50) NOT NULL',
                    'date_arrivee' => 'DATETIME NOT NULL',
                    'date_depart' => 'DATETIME NOT NULL',
                    'statut' => "VARCHAR(30) DEFAULT 'en_attente'",
                    'montant_total_usd' => 'DECIMAL(10,2) DEFAULT 0.00'
                ]
            ],
            't_hotel_checkins' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_checkin' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'code_reservation' => 'VARCHAR(50)',
                    'code_guest' => 'VARCHAR(50) NOT NULL',
                    'numero_chambre' => 'VARCHAR(20) NOT NULL',
                    'date_arrivee_reelle' => 'DATETIME NOT NULL',
                    'date_depart_prevue' => 'DATETIME NOT NULL',
                    'statut' => "VARCHAR(30) DEFAULT 'actif'"
                ]
            ],
            't_hotel_folio' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_folio' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'code_checkin' => 'VARCHAR(50) NOT NULL',
                    'type_operation' => "VARCHAR(30) DEFAULT 'charge'",
                    'designation' => 'VARCHAR(300) NOT NULL',
                    'montant_charge_usd' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'montant_paiement_usd' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'solde_cumule_usd' => 'DECIMAL(10,2) DEFAULT 0.00'
                ]
            ],
            't_hotel_housekeeping' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_task' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'numero_chambre' => 'VARCHAR(20) NOT NULL',
                    'type_task' => "VARCHAR(30) DEFAULT 'nettoyage'",
                    'statut' => "VARCHAR(20) DEFAULT 'en_attente'"
                ]
            ],
            't_hotel_fiches_dgm' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_fiche' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'code_checkin' => 'VARCHAR(50) NOT NULL',
                    'nom' => 'VARCHAR(100) NOT NULL',
                    'prenom' => 'VARCHAR(100) NOT NULL'
                ]
            ],
            't_hotel_services' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_service' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'designation' => 'VARCHAR(200) NOT NULL',
                    'prix_usd' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'categorie' => 'VARCHAR(100)'
                ]
            ]
        ],
        'Banquet Hall' => [
            't_salle_fetes' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_salle' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'designation' => 'VARCHAR(200) NOT NULL',
                    'capacite_min' => 'INT DEFAULT 10',
                    'capacite_max' => 'INT DEFAULT 500',
                    'prix_base_usd' => 'DECIMAL(10,2) NOT NULL',
                    'prix_base_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'statut' => "ENUM('disponible','maintenance','hors_service') DEFAULT 'disponible'",
                    'equipements' => 'TEXT',
                    'description' => 'TEXT',
                    'photo' => 'VARCHAR(255)',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'user' => 'VARCHAR(100) NOT NULL',
                    'exercice' => 'VARCHAR(50) NOT NULL',
                    'date_' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                    'synchro' => 'TINYINT DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(100)',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'uuid' => 'VARCHAR(36) UNIQUE'
                ],
                'indexes' => [
                    'idx_code_salle' => '(code_salle)',
                    'idx_statut' => '(statut)',
                    'idx_cicursale' => '(cicursale)'
                ]
            ],
            't_salle_fetes_menus' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_menu' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'designation' => 'VARCHAR(200) NOT NULL',
                    'prix_par_personne_usd' => 'DECIMAL(10,2) NOT NULL',
                    'prix_par_personne_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'description' => 'TEXT',
                    'disponible' => 'TINYINT DEFAULT 1',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'user' => 'VARCHAR(100) NOT NULL',
                    'exercice' => 'VARCHAR(50) NOT NULL',
                    'date_' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                    'synchro' => 'TINYINT DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(100)',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'uuid' => 'VARCHAR(36) UNIQUE'
                ],
                'indexes' => [
                    'idx_code_menu' => '(code_menu)',
                    'idx_disponible' => '(disponible)',
                    'idx_cicursale' => '(cicursale)'
                ]
            ],
            't_salle_fetes_menu_items' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_menu' => 'VARCHAR(50) NOT NULL',
                    'designation' => 'VARCHAR(200) NOT NULL',
                    'categorie' => 'VARCHAR(50)',
                    'ordre' => 'INT DEFAULT 0',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'user' => 'VARCHAR(100) NOT NULL',
                    'uuid' => 'VARCHAR(36) UNIQUE'
                ],
                'indexes' => [
                    'idx_code_menu' => '(code_menu)',
                    'idx_categorie' => '(categorie)'
                ]
            ],
            't_salle_fetes_services' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_service' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'designation' => 'VARCHAR(200) NOT NULL',
                    'categorie' => 'VARCHAR(100)',
                    'prix_usd' => 'DECIMAL(10,2) NOT NULL',
                    'prix_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'description' => 'TEXT',
                    'disponible' => 'TINYINT DEFAULT 1',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'user' => 'VARCHAR(100) NOT NULL',
                    'exercice' => 'VARCHAR(50) NOT NULL',
                    'date_' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                    'synchro' => 'TINYINT DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(100)',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'uuid' => 'VARCHAR(36) UNIQUE'
                ],
                'indexes' => [
                    'idx_code_service' => '(code_service)',
                    'idx_categorie' => '(categorie)',
                    'idx_disponible' => '(disponible)',
                    'idx_cicursale' => '(cicursale)'
                ]
            ],
            't_salle_fetes_clients' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_client' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'nom_complet' => 'VARCHAR(200) NOT NULL',
                    'telephone' => 'VARCHAR(50)',
                    'email' => 'VARCHAR(200)',
                    'adresse' => 'TEXT',
                    'type_piece' => 'VARCHAR(50)',
                    'numero_piece' => 'VARCHAR(100)',
                    'notes' => 'TEXT',
                    'nombre_reservations' => 'INT DEFAULT 0',
                    'total_depenses_usd' => 'DECIMAL(15,2) DEFAULT 0',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'user' => 'VARCHAR(100) NOT NULL',
                    'exercice' => 'VARCHAR(50) NOT NULL',
                    'date_' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                    'synchro' => 'TINYINT DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(100)',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'uuid' => 'VARCHAR(36) UNIQUE'
                ],
                'indexes' => [
                    'idx_code_client' => '(code_client)',
                    'idx_nom_complet' => '(nom_complet)',
                    'idx_telephone' => '(telephone)',
                    'idx_cicursale' => '(cicursale)'
                ]
            ],
            't_salle_fetes_reservations' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_reservation' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'code_client' => 'VARCHAR(50) NOT NULL',
                    'code_salle' => 'VARCHAR(50) NOT NULL',
                    'code_menu' => 'VARCHAR(50)',
                    'date_evenement' => 'DATE NOT NULL',
                    'heure_debut' => 'TIME',
                    'heure_fin' => 'TIME',
                    'nombre_personnes' => 'INT NOT NULL DEFAULT 1',
                    'nombre_personnes_offertes' => 'INT NOT NULL DEFAULT 0',
                    'type_evenement' => 'VARCHAR(100)',
                    'montant_salle_usd' => 'DECIMAL(10,2) DEFAULT 0',
                    'montant_menu_usd' => 'DECIMAL(10,2) DEFAULT 0',
                    'montant_services_usd' => 'DECIMAL(10,2) DEFAULT 0',
                    'montant_total_usd' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
                    'montant_total_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'montant_paye_usd' => 'DECIMAL(15,2) DEFAULT 0',
                    'montant_paye_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'solde_restant_usd' => 'DECIMAL(15,2) DEFAULT 0',
                    'solde_restant_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'devise' => "VARCHAR(3) DEFAULT 'USD'",
                    'pourcentage_retenue' => 'DECIMAL(5,2) DEFAULT 30.00',
                    'amende_changement_date_usd' => 'DECIMAL(10,2) DEFAULT 0',
                    'montant_rembourse_usd' => 'DECIMAL(15,2) DEFAULT 0',
                    'statut' => "ENUM('en_attente','confirmee','en_cours','terminee','annulee') DEFAULT 'en_attente'",
                    'motif_annulation' => 'TEXT',
                    'date_annulation' => 'DATETIME',
                    'notes' => 'TEXT',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'user' => 'VARCHAR(100) NOT NULL',
                    'exercice' => 'VARCHAR(50) NOT NULL',
                    'date_' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                    'synchro' => 'TINYINT DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(100)',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'uuid' => 'VARCHAR(36) UNIQUE'
                ],
                'indexes' => [
                    'idx_code_reservation' => '(code_reservation)',
                    'idx_code_client' => '(code_client)',
                    'idx_code_salle' => '(code_salle)',
                    'idx_date_evenement' => '(date_evenement)',
                    'idx_statut' => '(statut)',
                    'idx_cicursale' => '(cicursale)'
                ]
            ],
            't_salle_fetes_reservation_menus' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_reservation' => 'VARCHAR(50) NOT NULL',
                    'code_menu' => 'VARCHAR(50) NOT NULL',
                    'quantite' => 'INT NOT NULL DEFAULT 1',
                    'nombre_personnes_offertes' => 'INT NOT NULL DEFAULT 0',
                    'prix_unitaire_usd' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
                    'prix_unitaire_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'montant_total_usd' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
                    'montant_total_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'user' => 'VARCHAR(100) NOT NULL',
                    'uuid' => 'VARCHAR(36) UNIQUE'
                ],
                'indexes' => [
                    'idx_code_reservation' => '(code_reservation)',
                    'idx_code_menu' => '(code_menu)'
                ]
            ],
            't_salle_fetes_reservation_services' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_reservation' => 'VARCHAR(50) NOT NULL',
                    'code_service' => 'VARCHAR(50) NOT NULL',
                    'quantite' => 'INT DEFAULT 1',
                    'prix_unitaire_usd' => 'DECIMAL(10,2) NOT NULL',
                    'prix_unitaire_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'montant_total_usd' => 'DECIMAL(10,2) NOT NULL',
                    'montant_total_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'user' => 'VARCHAR(100) NOT NULL',
                    'uuid' => 'VARCHAR(36) UNIQUE'
                ],
                'indexes' => [
                    'idx_code_reservation' => '(code_reservation)',
                    'idx_code_service' => '(code_service)'
                ]
            ],
            't_salle_fetes_fournisseurs' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_fournisseur' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'nom' => 'VARCHAR(200) NOT NULL',
                    'telephone' => 'VARCHAR(50)',
                    'email' => 'VARCHAR(200)',
                    'adresse' => 'TEXT',
                    'specialite' => 'VARCHAR(200)',
                    'notes' => 'TEXT',
                    'actif' => 'TINYINT DEFAULT 1',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'user' => 'VARCHAR(100) NOT NULL',
                    'exercice' => 'VARCHAR(50) NOT NULL',
                    'date_' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                    'synchro' => 'TINYINT DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(100)',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'uuid' => 'VARCHAR(36) UNIQUE'
                ],
                'indexes' => [
                    'idx_code_fournisseur' => '(code_fournisseur)',
                    'idx_nom' => '(nom)',
                    'idx_actif' => '(actif)',
                    'idx_cicursale' => '(cicursale)'
                ]
            ],
            't_salle_fetes_fournisseur_prestations' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_prestation' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'code_fournisseur' => 'VARCHAR(50) NOT NULL',
                    'code_reservation' => 'VARCHAR(50) NOT NULL',
                    'designation' => 'VARCHAR(200) NOT NULL',
                    'montant_usd' => 'DECIMAL(10,2) NOT NULL',
                    'montant_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'statut' => "ENUM('en_attente','en_cours','termine','paye') DEFAULT 'en_attente'",
                    'date_prestation' => 'DATE',
                    'notes' => 'TEXT',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'user' => 'VARCHAR(100) NOT NULL',
                    'exercice' => 'VARCHAR(50) NOT NULL',
                    'date_' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                    'synchro' => 'TINYINT DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(100)',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'uuid' => 'VARCHAR(36) UNIQUE'
                ],
                'indexes' => [
                    'idx_code_prestation' => '(code_prestation)',
                    'idx_code_fournisseur' => '(code_fournisseur)',
                    'idx_code_reservation' => '(code_reservation)',
                    'idx_statut' => '(statut)',
                    'idx_date_prestation' => '(date_prestation)',
                    'idx_cicursale' => '(cicursale)'
                ]
            ],
            't_salle_fetes_paiements' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_paiement' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'code_reservation' => 'VARCHAR(50) NOT NULL',
                    'numero_recu' => 'VARCHAR(50) NOT NULL',
                    'montant_usd' => 'DECIMAL(10,2) NOT NULL',
                    'montant_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'devise' => "VARCHAR(3) DEFAULT 'USD'",
                    'mode_paiement' => "VARCHAR(50) DEFAULT 'cash'",
                    'type_paiement' => "ENUM('acompte','solde','remboursement','amende') DEFAULT 'acompte'",
                    'reference_caisse' => 'VARCHAR(100)',
                    'date_paiement' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                    'notes' => 'TEXT',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'user' => 'VARCHAR(100) NOT NULL',
                    'exercice' => 'VARCHAR(50) NOT NULL',
                    'date_' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                    'periode_cloturee' => 'TINYINT(1) DEFAULT 0',
                    'date_cloture_periode' => 'DATETIME',
                    'synchro' => 'TINYINT DEFAULT 0',
                    'uuid' => 'VARCHAR(36) UNIQUE',
                    'last_modified_by' => 'VARCHAR(100)',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'idx_code_paiement' => '(code_paiement)',
                    'idx_code_reservation' => '(code_reservation)',
                    'idx_type_paiement' => '(type_paiement)',
                    'idx_date_paiement' => '(date_paiement)',
                    'idx_cicursale' => '(cicursale)',
                    'idx_periode_cloturee' => '(periode_cloturee)',
                    'idx_date_cloture_periode' => '(date_cloture_periode)'
                ]
            ],
            't_salle_fetes_period_cloture' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_cloture' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'periode' => 'VARCHAR(20) NOT NULL',
                    'date_debut_periode' => 'DATETIME NOT NULL',
                    'date_fin_periode' => 'DATETIME NOT NULL',
                    'date_cloture' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                    'user_cloture' => 'VARCHAR(100) NOT NULL',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'exercice' => 'VARCHAR(50) NOT NULL',
                    'total_reservations' => 'INT DEFAULT 0',
                    'total_montant_facture_usd' => 'DECIMAL(15,2) DEFAULT 0',
                    'total_montant_facture_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'total_paiements_recus_usd' => 'DECIMAL(15,2) DEFAULT 0',
                    'total_paiements_recus_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'total_recouvre_usd' => 'DECIMAL(15,2) DEFAULT 0',
                    'total_recouvre_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'taux_recouvrement' => 'DECIMAL(5,2) DEFAULT 0',
                    'statut' => "ENUM('ouvert','en_cours_cloture','cloture','annule') DEFAULT 'ouvert'",
                    'notes' => 'TEXT',
                    'synchro' => 'TINYINT DEFAULT 0',
                    'uuid' => 'VARCHAR(36) UNIQUE',
                    'last_modified_by' => 'VARCHAR(100)',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'idx_periode' => '(periode)',
                    'idx_statut' => '(statut)',
                    'idx_cicursale' => '(cicursale)',
                    'unique_period_cicursale' => '(periode, cicursale) UNIQUE'
                ]
            ],
            't_salle_fetes_suivi_charges' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_charge' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'code_reservation' => 'VARCHAR(50) NOT NULL',
                    'designation' => 'VARCHAR(200) NOT NULL',
                    'montant_usd' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
                    'montant_cdf' => 'DECIMAL(15,2) DEFAULT 0',
                    'description' => 'TEXT',
                    'date_charge' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'user' => 'VARCHAR(100) NOT NULL',
                    'exercice' => 'VARCHAR(50) NOT NULL',
                    'synchro' => 'TINYINT DEFAULT 0',
                    'uuid' => 'VARCHAR(36) UNIQUE',
                    'last_modified_by' => 'VARCHAR(100)',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'idx_code_charge' => '(code_charge)',
                    'idx_code_reservation' => '(code_reservation)',
                    'idx_date_charge' => '(date_charge)',
                    'idx_cicursale' => '(cicursale)'
                ]
            ]
        ],
        'Coffee Export' => [
            'exportations' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_lot' => 'VARCHAR(50) NOT NULL UNIQUE',
                    'exportateur' => 'VARCHAR(100) NOT NULL',
                    'cooperative' => 'VARCHAR(100) NOT NULL',
                    'destination' => 'VARCHAR(100) NOT NULL',
                    'quantite' => 'DECIMAL(10,2) NOT NULL',
                    'type_cafe' => "ENUM('arabica','robusta','melange') DEFAULT 'arabica'",
                    'statut' => "ENUM('en_attente','en_cours','terminee','suspendue','annulee') DEFAULT 'en_attente'",
                    'progression_pourcentage' => 'DECIMAL(5,2) DEFAULT 0.00',
                    'date_creation' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'date_modification' => 'DATETIME DEFAULT NULL',
                    'date_exportation' => 'DATETIME DEFAULT NULL',
                    'commentaire' => 'TEXT DEFAULT NULL',
                    'cree_par' => 'VARCHAR(100) NOT NULL',
                    'modifie_par' => 'VARCHAR(100) DEFAULT NULL',
                    'last_modified_by' => "VARCHAR(100) DEFAULT ''",
                    'last_modified_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'idx_exportations_modified' => 'KEY (`last_modified_at`)',
                    'idx_code_lot' => 'KEY (`code_lot`)',
                    'idx_statut' => 'KEY (`statut`)',
                    'idx_destination' => 'KEY (`destination`)'
                ]
            ],
            'etapes_exportation' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'uuid' => 'VARCHAR(36) DEFAULT NULL',
                    'exportation_id' => 'INT NOT NULL',
                    'nom' => 'VARCHAR(200) NOT NULL',
                    'description' => 'TEXT DEFAULT NULL',
                    'ordre' => 'INT NOT NULL',
                    'statut' => "ENUM('en_attente','en_cours','terminee','bloquee','annulee') DEFAULT 'en_attente'",
                    'service_responsable' => "ENUM('onapac','occ','agripel','seguce','douanes','exportateur','autre') NOT NULL",
                    'date_debut' => 'DATETIME DEFAULT NULL',
                    'date_fin' => 'DATETIME DEFAULT NULL',
                    'date_echeance' => 'DATETIME DEFAULT NULL',
                    'responsable' => 'VARCHAR(100) DEFAULT NULL',
                    'commentaire' => 'TEXT DEFAULT NULL',
                    'documents_joints' => 'LONGTEXT DEFAULT NULL',
                    'est_obligatoire' => 'TINYINT(1) DEFAULT 1',
                    'duree_estimee' => 'INT DEFAULT 1',
                    'last_modified_by' => "VARCHAR(100) DEFAULT ''",
                    'last_modified_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'idx_etapes_export_modified' => 'KEY (`last_modified_at`)',
                    'idx_exportation_id' => 'KEY (`exportation_id`)',
                    'idx_statut' => 'KEY (`statut`)',
                    'idx_ordre' => 'KEY (`ordre`)'
                ]
            ],
            'etapes_templates' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'nom' => 'VARCHAR(200) NOT NULL',
                    'ordre' => 'INT NOT NULL',
                    'service_responsable' => "ENUM('onapac','occ','agripel','seguce','douanes','exportateur','autre') NOT NULL",
                    'est_obligatoire' => 'TINYINT(1) DEFAULT 1'
                ]
            ],
            'historique_exportations' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'exportation_id' => 'INT NOT NULL',
                    'action' => 'VARCHAR(100) NOT NULL',
                    'utilisateur' => 'VARCHAR(100) NOT NULL',
                    'date_action' => 'DATETIME DEFAULT CURRENT_TIMESTAMP'
                ]
            ]
        ],
        'Treasury & Advanced Stock' => [
            'ordres_approv' => [
                'columns' => [
                    'ID_ordre' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'codeOps' => 'VARCHAR(200) NOT NULL UNIQUE',
                    'Date_ordre' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'Libelle' => 'VARCHAR(255) NOT NULL',
                    'Montant' => 'DECIMAL(15,2) NOT NULL',
                    'devise' => 'VARCHAR(20) NOT NULL',
                    'Statut' => "ENUM('waiting','En attente','Traitée','Annulée') DEFAULT 'waiting'"
                ]
            ],
            'ordres_paiement' => [
                'columns' => [
                    'ID_ordre' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'codeOps' => 'VARCHAR(200) NOT NULL UNIQUE',
                    'Date_ordre' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'Libelle' => 'VARCHAR(255) NOT NULL',
                    'Montant' => 'DECIMAL(15,2) NOT NULL',
                    'devise' => 'VARCHAR(20) NOT NULL',
                    'Statut' => "ENUM('En attente','Traitée','Annulée','waiting') DEFAULT 'En attente'"
                ]
            ],
            'previsionbudget' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'codeBudget' => 'VARCHAR(50) NOT NULL',
                    'annee' => 'INT NOT NULL',
                    'budget' => 'DOUBLE NOT NULL'
                ]
            ],
            'mouvements_stock' => [
                'columns' => [
                    'id' => 'VARCHAR(50) PRIMARY KEY',
                    'bien_id' => 'VARCHAR(50) NOT NULL',
                    'type' => "ENUM('entree','sortie','transfert','ajustement','perte','retour') NOT NULL",
                    'quantite' => 'DECIMAL(10,2) NOT NULL',
                    'motif' => 'VARCHAR(500)',
                    'date_mouvement' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
                ]
            ],
            't_config_journalisation' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'table_name' => 'VARCHAR(100) NOT NULL',
                    'est_active' => 'TINYINT(1) DEFAULT 1'
                ]
            ]
        ],
        'Property Management' => [
            't_apartment_properties' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'designation' => 'VARCHAR(200) NOT NULL',
                    'adresse' => 'VARCHAR(255)'
                ]
            ],
            't_apartment_units' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'property_id' => 'INT NOT NULL',
                    'numero_unite' => 'VARCHAR(50) NOT NULL',
                    'type_unite' => 'VARCHAR(50)',
                    'prix_loyer_usd' => 'DECIMAL(10,2) DEFAULT 0.00'
                ]
            ],
            't_apartment_tenants' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'nom_complet' => 'VARCHAR(200) NOT NULL',
                    'telephone' => 'VARCHAR(50)'
                ]
            ],
            't_apartment_leases' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'unit_id' => 'INT NOT NULL',
                    'tenant_id' => 'INT NOT NULL',
                    'date_debut' => 'DATE NOT NULL',
                    'date_fin' => 'DATE'
                ]
            ],
            't_apartment_folio' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'lease_id' => 'INT NOT NULL',
                    'montant_du_usd' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'montant_paye_usd' => 'DECIMAL(10,2) DEFAULT 0.00'
                ]
            ]
        ],
        'Sales & POS' => [
            'tfacure' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'date_' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'codeOps' => 'BIGINT NOT NULL',
                    'uuid' => 'VARCHAR(36)',
                    'designation' => 'VARCHAR(200)',
                    'qte' => 'DOUBLE',
                    'unite' => 'VARCHAR(30)',
                    'pu' => 'DOUBLE',
                    'reduction' => 'DOUBLE DEFAULT 0',
                    'tva' => 'DOUBLE DEFAULT 0',
                    'paiemet' => 'VARCHAR(20) NOT NULL',
                    'comptetresor' => 'VARCHAR(100)',
                    'user' => 'VARCHAR(200)',
                    'exercice' => 'VARCHAR(50)',
                    'cicursale' => 'VARCHAR(100)',
                    'statut' => "VARCHAR(50) DEFAULT 'Non-sortie' COMMENT 'sortie, Non-sortie, attente retrait, ...'",
                    'typevente' => 'VARCHAR(50)',
                    'validation' => "VARCHAR(50) DEFAULT 'En attente' COMMENT 'valider, En attente, attente depot, non'",
                    'devise' => "VARCHAR(10) DEFAULT 'USD'",
                    'dateOps' => 'DATE',
                    'guichet' => 'INT NOT NULL',
                    'client' => "VARCHAR(100) DEFAULT 'CLIENT'",
                    'codebarre' => 'VARCHAR(200)',
                    'ristourne' => 'DOUBLE DEFAULT 0',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(100)',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'cicursale_stock' => 'VARCHAR(100)',
                    'pj' => 'VARCHAR(255) NULL DEFAULT NULL'
                ]
            ],
            'tvente' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'codeOps' => 'VARCHAR(100) NOT NULL',
                    'produit_id' => 'VARCHAR(100) NOT NULL',
                    'qte' => 'DOUBLE NOT NULL',
                    'pu' => 'DOUBLE NOT NULL'
                ]
            ],
            'tapprov' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'codeOps' => 'VARCHAR(100) NOT NULL UNIQUE',
                    'fournisseur' => 'VARCHAR(200)'
                ]
            ],
            'tfournisseurs' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'supprimer' => 'TINYINT(1) DEFAULT 0',
                    'Scompte' => 'VARCHAR(100)',
                    'date_' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'nomF' => 'VARCHAR(200) NOT NULL',
                    'telF' => 'VARCHAR(100)',
                    'adrF' => 'TEXT',
                    'montantF' => 'DECIMAL(15,2) DEFAULT 0.00 COMMENT \'Current debt (same as detteActuelle)\'',
                    'detteTotale' => 'DECIMAL(15,2) DEFAULT 0.00 COMMENT \'Total accumulated debt\'',
                    'montantPaye' => 'DECIMAL(15,2) DEFAULT 0.00 COMMENT \'Total payments made\'',
                    'compteP' => 'VARCHAR(100)',
                    'compteC' => 'VARCHAR(100)',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'synchro' => 'INT DEFAULT 0',
                    'nom' => 'VARCHAR(200)',
                    'telephone' => 'VARCHAR(100)',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'idx_scompte' => '(Scompte)',
                    'idx_nomf' => '(nomF)',
                    'idx_cicursale' => '(cicursale)'
                ]
            ],
            't_dettes_fourn' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'codeOps' => 'VARCHAR(50) NOT NULL',
                    'date_' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'designation' => 'VARCHAR(255) NOT NULL',
                    'qte' => 'DECIMAL(15,2) DEFAULT 0',
                    'pu' => 'DECIMAL(15,2) DEFAULT 0',
                    'fournisseur' => 'VARCHAR(255)',
                    'dateOps' => 'DATE',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'synchro' => 'TINYINT(1) DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(100)',
                    'last_modified_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'regle' => 'TINYINT(1) DEFAULT 0',
                    'dateReglement' => 'DATE'
                ],
                'indexes' => [
                    'idx_code_ops' => '(codeOps)',
                    'idx_fournisseur' => '(fournisseur)',
                    'idx_cicursale' => '(cicursale)',
                    'idx_date_ops' => '(dateOps)',
                    'idx_regle' => '(regle)'
                ]
            ]
        ],
        'Secondary & Utility' => [
            'categories_biens' => [
                'columns' => [
                    'id' => 'VARCHAR(50) PRIMARY KEY',
                    'nom' => 'VARCHAR(100) NOT NULL',
                    'couleur' => 'VARCHAR(20)'
                ]
            ],
            'exptable' => [
                'columns' => [
                    'fname' => 'VARCHAR(20) NOT NULL',
                    'password' => 'VARCHAR(10) NOT NULL',
                    'email' => 'VARCHAR(100) NOT NULL'
                ]
            ],
            'paymenttable' => [
                'columns' => [
                    'fname' => 'VARCHAR(10) NOT NULL',
                    'password' => 'VARCHAR(10) NOT NULL',
                    'cred' => 'VARCHAR(30) NOT NULL'
                ]
            ],
            'ratingtable' => [
                'columns' => [
                    'fname' => 'VARCHAR(20) NOT NULL',
                    'ui' => 'INT',
                    'performance' => 'INT'
                ]
            ]
        ],
        'Licensing' => [
            'tlicence' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'licence_key' => 'VARCHAR(100) NOT NULL UNIQUE',
                    'subdomain' => 'VARCHAR(100) NOT NULL',
                    'client_name' => 'VARCHAR(200) NOT NULL',
                    'date_activation' => 'DATE NOT NULL',
                    'date_expiration' => 'DATE NOT NULL',
                    'pc_limit' => 'INT DEFAULT 1',
                    'status' => "ENUM('active','expired','suspended') DEFAULT 'active'",
                    'created_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP'
                ]
            ],
            'tlicence_pc' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'licence_id' => 'BIGINT NOT NULL',
                    'pc_identifier' => 'VARCHAR(255) NOT NULL',
                    'pc_name' => 'VARCHAR(100)',
                    'date_registered' => 'DATETIME DEFAULT CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'unique_pc' => '(licence_id, pc_identifier) UNIQUE'
                ]
            ]
        ],
        'Stock & Inventory Extended' => [
            't_mouvements_stock' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'date_mouvement' => 'DATETIME NOT NULL',
                    'codeOps' => 'VARCHAR(100) DEFAULT NULL',
                    'designation' => 'VARCHAR(200) NOT NULL',
                    'qte' => 'DOUBLE',
                    'qte_avant' => 'DOUBLE DEFAULT NULL',
                    'qte_apres' => 'DOUBLE DEFAULT NULL',
                    'type_mouvement' => 'VARCHAR(50) NOT NULL',
                    'cicursale' => 'VARCHAR(100) NOT NULL',
                    'cicursale_dest' => 'VARCHAR(100) DEFAULT NULL',
                    'user' => 'VARCHAR(100) DEFAULT NULL',
                    'motif' => 'VARCHAR(500) DEFAULT NULL',
                    'fournisseur' => 'VARCHAR(200) DEFAULT NULL',
                    'client' => 'VARCHAR(200) DEFAULT NULL',
                    'prix_unitaire' => 'DOUBLE DEFAULT NULL',
                    'montant_total' => 'DOUBLE DEFAULT NULL',
                    'exercice' => 'VARCHAR(50) DEFAULT NULL',
                    'uuid' => 'VARCHAR(36) DEFAULT NULL',
                    'synchro' => 'TINYINT(1) DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(255) DEFAULT \'\'',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ],
                'indexes' => [
                    'idx_uuid' => '(uuid)',
                    'idx_cicursale' => '(cicursale)',
                    'idx_date' => '(date_mouvement)',
                    'idx_type' => '(type_mouvement)',
                    'idx_designation' => '(designation)'
                ]
            ],
            'tentree' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'date_' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
                    'codeOps' => 'VARCHAR(30) DEFAULT NULL',
                    'uuid' => 'VARCHAR(36) DEFAULT NULL',
                    'designation' => 'VARCHAR(200) DEFAULT NULL',
                    'qte' => 'DOUBLE DEFAULT NULL',
                    'tva' => 'DOUBLE DEFAULT NULL',
                    'observation' => 'VARCHAR(100) DEFAULT NULL',
                    'pu' => 'DOUBLE DEFAULT NULL',
                    'autresFrais' => "DOUBLE NOT NULL DEFAULT 0",
                    'manutation' => "DOUBLE NOT NULL DEFAULT 0",
                    'paiement' => 'VARCHAR(20) DEFAULT NULL',
                    'codetresor' => 'VARCHAR(100) DEFAULT NULL',
                    'scompte' => "VARCHAR(200) NOT NULL",
                    'exercice' => "VARCHAR(20) NOT NULL",
                    'user' => "VARCHAR(100) NOT NULL",
                    'cicursale' => "VARCHAR(200) NOT NULL",
                    'dateOps' => 'DATE DEFAULT NULL',
                    'fournisseur' => 'VARCHAR(200) DEFAULT NULL',
                    'date_expiration' => 'DATE DEFAULT NULL',
                    'lot_numero' => 'VARCHAR(100) DEFAULT NULL',
                    'synchro' => 'INT DEFAULT 0',
                    'last_modified_by' => "VARCHAR(255) NOT NULL DEFAULT ''",
                    'last_modified_at' => "DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00'"
                ],
                'indexes' => [
                    'idx_date_expiration' => '(date_expiration)'
                ]
            ],
            'tlivraison' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'date_' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
                    'codeOps' => "VARCHAR(30) NOT NULL",
                    'uuid' => 'VARCHAR(36) DEFAULT NULL',
                    'provenance' => "VARCHAR(100) NOT NULL",
                    'destination' => "VARCHAR(100) NOT NULL",
                    'qte' => "DOUBLE NOT NULL",
                    'designation' => "VARCHAR(200) NOT NULL",
                    'exercice' => "VARCHAR(20) NOT NULL",
                    'cicursale' => "VARCHAR(50) NOT NULL",
                    'observation' => "VARCHAR(200) NOT NULL",
                    'user' => "VARCHAR(50) NOT NULL",
                    'cmd' => "VARCHAR(100) NOT NULL",
                    'dateOps' => 'DATE DEFAULT NULL',
                    'date_expiration' => 'DATETIME DEFAULT NULL',
                    'statut_expiration' => "ENUM('actif','expire','annule') DEFAULT 'actif'",
                    'type' => "VARCHAR(100) NOT NULL DEFAULT 'multi'",
                    'pv' => "DOUBLE NOT NULL DEFAULT 0",
                    'synchro' => "INT NOT NULL DEFAULT 0",
                    'last_modified_by' => "VARCHAR(255) NOT NULL DEFAULT ''",
                    'last_modified_at' => "DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00'"
                ]
            ],
            'tperdu' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'codeOPs' => "VARCHAR(100) NOT NULL",
                    'uuid' => 'VARCHAR(36) DEFAULT NULL',
                    'date_' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
                    'designation' => "VARCHAR(200) NOT NULL",
                    'qte_' => "DOUBLE NOT NULL",
                    'observation' => "VARCHAR(300) NOT NULL",
                    'user' => "VARCHAR(100) NOT NULL",
                    'exercice' => "VARCHAR(100) NOT NULL",
                    'cicursale' => "VARCHAR(100) NOT NULL",
                    'dateOps' => 'DATE DEFAULT NULL',
                    'synchro' => "INT NOT NULL DEFAULT 0",
                    'last_modified_by' => "VARCHAR(255) NOT NULL DEFAULT ''",
                    'last_modified_at' => "DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00'"
                ]
            ],
            'tproduit_mapping' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'designation_source' => "VARCHAR(255) NOT NULL",
                    'cicursale_source' => "VARCHAR(100) NOT NULL",
                    'designation_dest' => "VARCHAR(255) NOT NULL",
                    'cicursale_dest' => "VARCHAR(100) NOT NULL",
                    'code_produit_universel' => 'VARCHAR(100) DEFAULT NULL',
                    'mapping_type' => "ENUM('exact','barcode','manual','similar') DEFAULT 'manual'",
                    'created_by' => 'VARCHAR(100) DEFAULT NULL',
                    'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                    'last_modified_by' => 'VARCHAR(100) DEFAULT NULL',
                    'last_modified_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ]
            ],
            't_mouvements_stock' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'uuid' => 'VARCHAR(36) DEFAULT NULL',
                    'date_mouvement' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
                    'codeOps' => 'VARCHAR(100) DEFAULT NULL',
                    'designation' => "VARCHAR(255) NOT NULL",
                    'qte' => "DECIMAL(15,2) NOT NULL",
                    'qte_avant' => 'DECIMAL(15,2) DEFAULT NULL',
                    'qte_apres' => 'DECIMAL(15,2) DEFAULT NULL',
                    'type_mouvement' => "ENUM('ENTREE_APPRO','SORTIE_VENTE','SORTIE_PERTE','SORTIE_TRANSFERT','ENTREE_TRANSFERT','AJUSTEMENT_PLUS','AJUSTEMENT_MOINS','SORTIE_MARKETEUR','RETOUR_MARKETEUR','ANNULATION_VENTE','ANNULATION_APPRO','ANNULATION_PERTE','ANNULATION_TRANSFERT','RETOUR_FOURNISSEUR') NOT NULL",
                    'cicursale' => "VARCHAR(100) NOT NULL",
                    'cicursale_dest' => 'VARCHAR(100) DEFAULT NULL',
                    'user' => 'VARCHAR(100) DEFAULT NULL',
                    'motif' => 'TEXT DEFAULT NULL',
                    'fournisseur' => 'VARCHAR(255) DEFAULT NULL',
                    'client' => 'VARCHAR(255) DEFAULT NULL',
                    'prix_unitaire' => 'DECIMAL(15,2) DEFAULT NULL',
                    'montant_total' => 'DECIMAL(15,2) DEFAULT NULL',
                    'exercice' => 'VARCHAR(4) DEFAULT NULL',
                    'synchro' => 'TINYINT(1) DEFAULT 0',
                    'journalisation_statut' => "ENUM('NON_JOURNALISE','EN_ATTENTE','JOURNALISE','ERREUR') DEFAULT 'NON_JOURNALISE'",
                    'last_modified_by' => 'VARCHAR(100) DEFAULT NULL',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ]
            ],
            'stock_snapshots' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'date_snapshot' => "DATE NOT NULL",
                    'produit_id' => 'INT DEFAULT NULL',
                    'cicursale' => 'VARCHAR(100) DEFAULT NULL',
                    'solde_cumul' => "DECIMAL(15,2) NOT NULL DEFAULT 0.00",
                    'total_entrees' => "DECIMAL(15,2) NOT NULL DEFAULT 0.00",
                    'total_sorties' => "DECIMAL(15,2) NOT NULL DEFAULT 0.00",
                    'total_pertes' => "DECIMAL(15,2) NOT NULL DEFAULT 0.00",
                    'total_transferts' => "DECIMAL(15,2) NOT NULL DEFAULT 0.00",
                    'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                    'updated_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ]
            ],
            'sync_stocks' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'table_name' => "VARCHAR(50) NOT NULL",
                    'record_id' => "VARCHAR(50) NOT NULL",
                    'action' => "ENUM('create','update','delete') NOT NULL",
                    'data' => 'LONGTEXT DEFAULT NULL',
                    'user_id' => 'VARCHAR(100) DEFAULT NULL',
                    'date_sync' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                    'synced' => 'TINYINT(1) DEFAULT 0',
                    'sync_attempts' => 'INT DEFAULT 0',
                    'last_sync_attempt' => 'TIMESTAMP DEFAULT NULL',
                    'error_message' => 'TEXT DEFAULT NULL'
                ]
            ]
        ],
        'Finance & Payments Extended' => [
            'tpaiement' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'codeOps' => "VARCHAR(20) NOT NULL",
                    'date_' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
                    'dateOps' => "DATE NOT NULL",
                    'client' => "VARCHAR(200) NOT NULL",
                    'montant' => "DOUBLE NOT NULL",
                    'deposant' => "VARCHAR(200) NOT NULL",
                    'user' => "VARCHAR(50) NOT NULL",
                    'cicursale' => "VARCHAR(50) NOT NULL",
                    'exercice' => "VARCHAR(50) NOT NULL",
                    'synchro' => "INT NOT NULL DEFAULT 0",
                    'last_modified_by' => "VARCHAR(255) NOT NULL DEFAULT ''",
                    'last_modified_at' => "DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00'"
                ]
            ],
            'taux' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'taux' => "DOUBLE NOT NULL",
                    'cicursale' => "VARCHAR(200) NOT NULL",
                    'synchro' => "INT NOT NULL DEFAULT 0",
                    'last_modified_by' => "VARCHAR(255) NOT NULL DEFAULT ''",
                    'last_modified_at' => "DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00'"
                ]
            ],
            't_grand_livre' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'numero_piece' => "VARCHAR(50) NOT NULL",
                    'date_piece' => "DATE NOT NULL",
                    'libelle_piece' => "TEXT NOT NULL",
                    'code_compte' => "VARCHAR(20) NOT NULL",
                    'libelle_compte' => "VARCHAR(200) NOT NULL",
                    'type_ecriture' => "ENUM('debit','credit') NOT NULL",
                    'montant' => "DECIMAL(15,2) NOT NULL",
                    'reference_externe' => 'VARCHAR(100) DEFAULT NULL',
                    'cicursale' => "VARCHAR(50) NOT NULL DEFAULT ''",
                    'exercice' => "VARCHAR(50) NOT NULL DEFAULT ''",
                    'user' => "VARCHAR(50) NOT NULL DEFAULT ''",
                    'synchro' => "INT NOT NULL DEFAULT 0",
                    'last_modified_by' => "VARCHAR(255) NOT NULL DEFAULT ''",
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'created_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP'
                ]
            ],
            'tcredit_daily_snapshots' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'type_credit' => "ENUM('client','agent') NOT NULL",
                    'code_beneficiaire' => "VARCHAR(200) NOT NULL",
                    'nom_beneficiaire' => "VARCHAR(200) NOT NULL",
                    'date_snapshot' => "DATE NOT NULL",
                    'dette_totale' => "DOUBLE NOT NULL DEFAULT 0",
                    'montant_paye' => "DOUBLE NOT NULL DEFAULT 0",
                    'solde_restant' => "DOUBLE NOT NULL DEFAULT 0",
                    'cicursale' => "VARCHAR(50) NOT NULL",
                    'user_cloture' => "VARCHAR(50) NOT NULL",
                    'synchro' => "INT NOT NULL DEFAULT 0",
                    'last_modified_by' => "VARCHAR(255) NOT NULL DEFAULT ''",
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'created_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP'
                ]
            ],
            'tcloture' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'date_' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
                    'codeOps' => "VARCHAR(100) NOT NULL",
                    'montantDu' => "DOUBLE NOT NULL",
                    'montantRemis' => "DOUBLE NOT NULL",
                    'dernierSolde' => "DOUBLE NOT NULL",
                    'totEntrees' => "DOUBLE NOT NULL",
                    'totsorties' => "DOUBLE NOT NULL",
                    'observation' => "VARCHAR(200) NOT NULL",
                    'exercice' => "VARCHAR(200) NOT NULL",
                    'user' => "VARCHAR(200) NOT NULL",
                    'dateOps' => "DATE NOT NULL",
                    'cicursale' => "VARCHAR(200) NOT NULL",
                    'devise' => "VARCHAR(10) DEFAULT 'USD'",
                    'synchro' => "INT NOT NULL DEFAULT 0",
                    'last_modified_by' => "VARCHAR(255) NOT NULL DEFAULT ''",
                    'last_modified_at' => "DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00'"
                ],
                'indexes' => [
                    'idx_tcloture_dateops' => '(dateOps)',
                    'unique_tcloture_cicursale_date_devise' => '(cicursale, dateOps, devise) UNIQUE'
                ]
            ]
        ],
        'Configuration & System Extended' => [
            't_guichet' => [
                'columns' => [
                    'id_guichet' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'uuid' => 'VARCHAR(36) DEFAULT NULL',
                    'date' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
                    'type_guichet' => "VARCHAR(100) NOT NULL",
                    'statut_guichet' => "VARCHAR(100) NOT NULL DEFAULT 'OFFLINE'",
                    'id_user' => "VARCHAR(100) NOT NULL",
                    'cicursale' => "VARCHAR(200) NOT NULL",
                    'synchro' => "TINYINT(1) NOT NULL DEFAULT 0",
                    'last_modified_by' => "VARCHAR(255) DEFAULT ''",
                    'last_modified_at' => "DATETIME DEFAULT '1970-01-01 00:00:00'"
                ]
            ],
            'tcateg' => [
                'columns' => [
                    'id' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                    'designation' => "VARCHAR(200) NOT NULL",
                    'synchro' => "INT NOT NULL DEFAULT 0"
                ]
            ],
            'images' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'title' => 'TEXT NOT NULL',
                    'description' => 'TEXT NOT NULL',
                    'filepath' => 'TEXT NOT NULL',
                    'uploaded_date' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP"
                ]
            ]
        ],
        'Suppliers & Reception' => [
            'tecart_receptions' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'rapportId' => "INT NOT NULL",
                    'codeOpsTransfert' => "VARCHAR(50) NOT NULL",
                    'designation' => "VARCHAR(255) NOT NULL",
                    'quantiteEnvoyee' => "DECIMAL(15,2) NOT NULL",
                    'quantiteRecue' => "DECIMAL(15,2) NOT NULL",
                    'ecart' => "DECIMAL(15,2) NOT NULL",
                    'provenance' => "VARCHAR(255) NOT NULL",
                    'destination' => "VARCHAR(255) NOT NULL",
                    'userValidation' => "VARCHAR(255) NOT NULL",
                    'dateValidation' => "DATETIME NOT NULL",
                    'dateTransfert' => "DATETIME NOT NULL",
                    'observation' => 'TEXT DEFAULT NULL',
                    'motifEcart' => 'VARCHAR(255) DEFAULT NULL',
                    'createdAt' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
                ]
            ],
            'trapport_receptions' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'codeOpsTransfert' => "VARCHAR(50) NOT NULL",
                    'provenance' => "VARCHAR(255) NOT NULL",
                    'destination' => "VARCHAR(255) NOT NULL",
                    'dateTransfert' => "DATETIME NOT NULL",
                    'dateValidation' => "DATETIME NOT NULL",
                    'userValidation' => "VARCHAR(255) NOT NULL",
                    'observationGlobale' => 'TEXT DEFAULT NULL',
                    'nombreProduits' => 'INT DEFAULT 0',
                    'nombreProduitsAvecEcart' => 'INT DEFAULT 0',
                    'quantiteTotaleEnvoyee' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'quantiteTotaleRecue' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'ecartTotal' => 'DECIMAL(15,2) DEFAULT 0.00',
                    'tauxConformiteGlobal' => 'DECIMAL(5,2) DEFAULT 100.00',
                    'createdAt' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                    'updatedAt' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                ]
            ]
        ],
        'Cancellations & Audit Extended' => [
            't_approbation_annulation' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'type_operation' => "VARCHAR(50) NOT NULL",
                    'code_ops' => "VARCHAR(100) NOT NULL",
                    'montant' => "DECIMAL(15,2) NOT NULL",
                    'devise' => "VARCHAR(10) DEFAULT 'USD'",
                    'motif' => 'TEXT DEFAULT NULL',
                    'demandeur' => "VARCHAR(100) NOT NULL",
                    'approbateur' => 'VARCHAR(100) DEFAULT NULL',
                    'statut' => "ENUM('en_attente','approuve','refuse') DEFAULT 'en_attente'",
                    'date_demande' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
                    'date_decision' => 'DATETIME DEFAULT NULL',
                    'commentaire_decision' => 'TEXT DEFAULT NULL',
                    'cicursale' => 'VARCHAR(100) DEFAULT NULL',
                    'exercice' => 'VARCHAR(10) DEFAULT NULL',
                    'created_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP'
                ]
            ],
            'tlog_annulations' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'id_operation' => "VARCHAR(100) NOT NULL",
                    'type_operation' => "VARCHAR(50) NOT NULL",
                    'code_ops' => "VARCHAR(100) NOT NULL",
                    'motif' => "TEXT NOT NULL",
                    'user_annulation' => "VARCHAR(100) NOT NULL",
                    'date_annulation' => "DATETIME NOT NULL",
                    'created_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP'
                ]
            ]
        ],
        'Hotel Module Extended' => [
            't_hotel_payments' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_paiement' => "VARCHAR(50) NOT NULL",
                    'code_checkin' => "VARCHAR(50) NOT NULL DEFAULT ''",
                    'code_folio' => 'VARCHAR(50) DEFAULT NULL',
                    'code_guest' => "VARCHAR(50) NOT NULL DEFAULT ''",
                    'montant_usd' => "DECIMAL(10,2) NOT NULL DEFAULT 0.00",
                    'montant_cdf' => "DECIMAL(10,2) NOT NULL DEFAULT 0.00",
                    'mode_paiement' => "VARCHAR(50) NOT NULL DEFAULT 'cash'",
                    'reference_paiement' => 'VARCHAR(100) DEFAULT NULL',
                    'type_paiement' => "VARCHAR(20) NOT NULL DEFAULT 'partiel'",
                    'date_paiement' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
                    'recu_numero' => 'VARCHAR(50) DEFAULT NULL',
                    'caisse_operation_id' => 'VARCHAR(50) DEFAULT NULL',
                    'observations' => 'TEXT DEFAULT NULL',
                    'cicursale' => "VARCHAR(100) NOT NULL DEFAULT ''",
                    'user' => "VARCHAR(100) NOT NULL DEFAULT ''",
                    'exercice' => "VARCHAR(50) NOT NULL DEFAULT ''",
                    'date_' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
                    'synchro' => "TINYINT(4) NOT NULL DEFAULT 0",
                    'last_modified_by' => 'VARCHAR(100) DEFAULT NULL',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'uuid' => 'VARCHAR(36) DEFAULT NULL'
                ]
            ],
            't_hotel_reservation_items' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_reservation' => "VARCHAR(50) NOT NULL DEFAULT ''",
                    'code_service' => "VARCHAR(50) NOT NULL DEFAULT ''",
                    'designation' => "VARCHAR(200) NOT NULL DEFAULT ''",
                    'quantite' => "DECIMAL(10,2) NOT NULL DEFAULT 1.00",
                    'prix_unitaire_usd' => "DECIMAL(10,2) NOT NULL DEFAULT 0.00",
                    'prix_unitaire_cdf' => "DECIMAL(10,2) NOT NULL DEFAULT 0.00",
                    'montant_total_usd' => "DECIMAL(10,2) NOT NULL DEFAULT 0.00",
                    'montant_total_cdf' => "DECIMAL(10,2) NOT NULL DEFAULT 0.00",
                    'date_prestation' => 'DATETIME DEFAULT NULL',
                    'facture' => "TINYINT(4) NOT NULL DEFAULT 0",
                    'cicursale' => "VARCHAR(100) NOT NULL DEFAULT ''",
                    'user' => "VARCHAR(100) NOT NULL DEFAULT ''",
                    'exercice' => "VARCHAR(50) NOT NULL DEFAULT ''",
                    'date_' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
                    'synchro' => "TINYINT(4) NOT NULL DEFAULT 0",
                    'last_modified_by' => 'VARCHAR(100) DEFAULT NULL',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'uuid' => 'VARCHAR(36) DEFAULT NULL'
                ]
            ],
            't_apartment_maintenance' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'code_maintenance' => "VARCHAR(50) NOT NULL",
                    'code_unit' => "VARCHAR(50) NOT NULL",
                    'code_lease' => 'VARCHAR(50) DEFAULT NULL',
                    'type_maintenance' => "ENUM('reparation','entretien_preventif','urgence','renovation') NOT NULL",
                    'description' => 'TEXT DEFAULT NULL',
                    'priorite' => "ENUM('basse','moyenne','haute','urgente') DEFAULT 'moyenne'",
                    'cout_estime_usd' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'cout_reel_usd' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'cout_estime_cdf' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'cout_reel_cdf' => 'DECIMAL(10,2) DEFAULT 0.00',
                    'statut' => "ENUM('en_attente','en_cours','termine','annule') DEFAULT 'en_attente'",
                    'date_signalement' => 'DATETIME DEFAULT NULL',
                    'date_debut_travaux' => 'DATETIME DEFAULT NULL',
                    'date_fin_travaux' => 'DATETIME DEFAULT NULL',
                    'responsable' => 'VARCHAR(200) DEFAULT NULL',
                    'notes' => 'TEXT DEFAULT NULL',
                    'cicursale' => "VARCHAR(100) NOT NULL",
                    'user' => "VARCHAR(100) NOT NULL",
                    'exercice' => "VARCHAR(50) NOT NULL",
                    'date_' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
                    'synchro' => 'TINYINT(4) DEFAULT 0',
                    'last_modified_by' => 'VARCHAR(100) DEFAULT NULL',
                    'last_modified_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'uuid' => 'VARCHAR(36) DEFAULT NULL'
                ]
            ]
        ],
        'Super Agent Extended' => [
            'tsim_mere_historique' => [
                'columns' => [
                    'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                    'sim_mere_id' => "INT NOT NULL",
                    'operation_type' => "ENUM('transaction','tranche','ajustement','approvisionnement') NOT NULL",
                    'reference_id' => 'INT DEFAULT NULL',
                    'solde_avant' => "DECIMAL(15,2) NOT NULL",
                    'solde_apres' => "DECIMAL(15,2) NOT NULL",
                    'variation' => "DECIMAL(15,2) NOT NULL",
                    'date_operation' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
                    'effectue_par' => "VARCHAR(50) NOT NULL",
                    'description' => 'TEXT DEFAULT NULL'
                ]
            ]
        ]
    ];

    // Modules embarques (autonomes — sans db_schema_fragment.php externe)
    $modules = array_merge($modules, syncSchemaGetScolaireModuleTables());
    $modules = array_merge($modules, syncSchemaGetVehiculesModuleTables());
    $modules = array_merge($modules, syncSchemaGetDepotRelaisModuleTables());

    return $modules;
}

function syncSchemaGetReferenceTableNames(): array
{
    $names = [];
    foreach (syncSchemaGetAllModuleDefinitions() as $moduleTables) {
        $names = array_merge($names, array_keys($moduleTables));
    }
    sort($names);

    return array_values(array_unique($names));
}

function syncSchemaGetReferenceTableColumns(): array
{
    $columns = [];
    foreach (syncSchemaGetAllModuleDefinitions() as $moduleTables) {
        foreach ($moduleTables as $tableName => $definition) {
            if (!isset($definition['columns']) || !is_array($definition['columns'])) {
                continue;
            }
            $columns[$tableName] = syncSchemaExtractColumnNames($definition['columns']);
        }
    }

    return $columns;
}

function syncSchemaExtractColumnNames(array $columnsDef): array
{
    $names = [];
    foreach ($columnsDef as $colName => $colType) {
        if ($colName === 'indexes' || is_array($colType)) {
            continue;
        }
        $names[] = $colName;
    }

    return $names;
}

function syncSchemaRunAll(PDO $pdo): array
{
    $results = [
        'status' => 'success',
        'timestamp' => date('Y-m-d H:i:s'),
        'actions' => []
    ];

    $modules = syncSchemaGetAllModuleDefinitions();

    /**
     * SYNC TABLES
     */
    foreach ($modules as $moduleName => $moduleTables) {
        foreach ($moduleTables as $tableName => $definition) {
            try {
                $stmt = $pdo->query("SHOW TABLES LIKE '$tableName'");
                $tableExists = $stmt->fetch();

                if (!$tableExists) {
                    $colDefs = [];
                    foreach ($definition['columns'] as $colName => $colType) {
                        if ($colName === 'indexes' || is_array($colType)) {
                            continue;
                        }
                        $colDefs[] = "`$colName` $colType";
                    }
                    $sql = "CREATE TABLE `$tableName` (" . implode(', ', $colDefs) . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
                    $pdo->exec($sql);
                    $results['actions'][] = "[$moduleName] Table created: $tableName";
                } else {
                    // Force collation alignment to avoid "Illegal mix of collations"
                    $pdo->exec("ALTER TABLE `$tableName` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    
                    $stmt = $pdo->query("SHOW COLUMNS FROM `$tableName` ");
                    $existingCols = [];
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $existingCols[] = $row['Field'];
                    }

                    $addedAny = false;
                    foreach ($definition['columns'] as $colName => $colType) {
                        if ($colName === 'indexes' || is_array($colType)) {
                            continue;
                        }
                        if (!in_array($colName, $existingCols)) {
                            $pdo->exec("ALTER TABLE `$tableName` ADD COLUMN `$colName` $colType");
                            $results['actions'][] = "[$moduleName] Column added: $tableName.$colName";
                            $addedAny = true;
                        }
                    }
                    
                    // Sync indexes if defined
                    if (isset($definition['indexes'])) {
                        foreach ($definition['indexes'] as $indexName => $indexDef) {
                            try {
                                $checkIndex = $pdo->query("SHOW INDEX FROM `$tableName` WHERE Key_name = '$indexName'")->fetch();
                                if (!$checkIndex) {
                                    $isUniqueIndex = strpos($indexName, 'unique_') === 0;
                                    $indexTypeSql = $isUniqueIndex ? 'ADD UNIQUE INDEX' : 'ADD INDEX';
                                    $pdo->exec("ALTER TABLE `$tableName` $indexTypeSql `$indexName` $indexDef");
                                    $results['actions'][] = "[$moduleName] Index added: $tableName.$indexName";
                                }
                            } catch (Exception $idxError) {
                                // Index might already exist or error is non-critical
                            }
                        }
                    }
                    
                    if (!$addedAny) {
                        $results['actions'][] = "[$moduleName] Table verified: $tableName";
                    }
                }
            } catch (Exception $e) {
                $results['actions'][] = "Error on table $tableName: " . $e->getMessage();
            }
        }
    }

    /**
     * SCHEMA REPAIRS - tcloture: plusieurs cicursales peuvent cloturer le meme dateOps
     * (voir database/fix_tcloture_dateops_unique_index.sql)
     */
    try {
        $tclotureExists = $pdo->query("SHOW TABLES LIKE 'tcloture'")->fetch();
        if ($tclotureExists) {
            $indexRows = $pdo->query("
                SELECT INDEX_NAME, NON_UNIQUE,
                       GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS cols
                FROM INFORMATION_SCHEMA.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'tcloture'
                GROUP BY INDEX_NAME, NON_UNIQUE
            ")->fetchAll(PDO::FETCH_ASSOC);

            $badDateOpsUniqueIndexes = [];
            $hasCompositeUk = false;
            $hasDateIdx = false;

            foreach ($indexRows as $indexRow) {
                $cols = $indexRow['cols'];
                $indexName = $indexRow['INDEX_NAME'];
                $isUnique = (int)$indexRow['NON_UNIQUE'] === 0;

                if ($isUnique && $cols === 'dateOps' && $indexName !== 'PRIMARY') {
                    $badDateOpsUniqueIndexes[] = $indexName;
                }
                if ($isUnique && $cols === 'cicursale,dateOps,devise') {
                    $hasCompositeUk = true;
                }
                if (!$isUnique && $cols === 'dateOps') {
                    $hasDateIdx = true;
                }
            }

            foreach ($badDateOpsUniqueIndexes as $badIndexName) {
                $pdo->exec("ALTER TABLE `tcloture` DROP INDEX `$badIndexName`");
                $results['actions'][] = "Schema repair: dropped obsolete UNIQUE index tcloture.$badIndexName (dateOps seul)";
            }

            if (!$hasDateIdx) {
                $pdo->exec("ALTER TABLE `tcloture` ADD INDEX `idx_tcloture_dateops` (`dateOps`)");
                $results['actions'][] = "Schema repair: added index tcloture.idx_tcloture_dateops";
            }

            if (!$hasCompositeUk) {
                $pdo->exec(
                    "ALTER TABLE `tcloture` ADD UNIQUE INDEX `unique_tcloture_cicursale_date_devise` (`cicursale`, `dateOps`, `devise`)"
                );
                $results['actions'][] = "Schema repair: added UNIQUE index tcloture.unique_tcloture_cicursale_date_devise";
            }
        }
    } catch (Exception $repairError) {
        $results['actions'][] = "Schema repair tcloture indexes: " . $repairError->getMessage();
    }

    /**
     * Migration tfacure : anciens ENUM statut/validation -> VARCHAR (aligné create_facture.php)
     */
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'tfacure'");
        if ($stmt->fetch()) {
            foreach (['statut', 'validation'] as $colName) {
                $colStmt = $pdo->query("SHOW COLUMNS FROM `tfacure` LIKE '$colName'");
                $col = $colStmt->fetch(PDO::FETCH_ASSOC);
                if ($col && stripos($col['Type'], 'enum') !== false) {
                    if ($colName === 'statut') {
                        $pdo->exec("ALTER TABLE `tfacure` MODIFY COLUMN `statut` VARCHAR(50) DEFAULT 'Non-sortie'");
                    } else {
                        $pdo->exec("ALTER TABLE `tfacure` MODIFY COLUMN `validation` VARCHAR(50) DEFAULT 'En attente'");
                    }
                    $results['actions'][] = "Schema repair: tfacure.$colName migrated ENUM -> VARCHAR";
                }
            }
        }
    } catch (Exception $tfacureError) {
        $results['actions'][] = "Schema repair tfacure: " . $tfacureError->getMessage();
    }

    syncSchemaRepairTfacureCaisseDates($pdo, $results);
    syncSchemaRepairPersonnelAvanceCicursale($pdo, $results);
    syncSchemaRepairPersonnelAvanceMoisAnnee($pdo, $results);

    /**
     * SYNC TRIGGERS
     */
    $triggers = [
        'tr_update_progression_after_etape_update' => [
            'table' => 'etapes_exportation',
            'event' => 'AFTER UPDATE',
            'sql' => "BEGIN
                DECLARE total_etapes INT DEFAULT 0;
                DECLARE etapes_terminees INT DEFAULT 0;
                DECLARE nouvelle_progression DECIMAL(5,2) DEFAULT 0;
                DECLARE nouveau_statut VARCHAR(20) DEFAULT 'en_attente';
                
                SELECT COUNT(*) as total, SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as terminees
                INTO total_etapes, etapes_terminees
                FROM etapes_exportation 
                WHERE exportation_id = NEW.exportation_id;
                
                IF total_etapes > 0 THEN
                    SET nouvelle_progression = (etapes_terminees / total_etapes) * 100;
                END IF;
                
                IF nouvelle_progression = 0 THEN SET nouveau_statut = 'en_attente';
                ELSEIF nouvelle_progression = 100 THEN SET nouveau_statut = 'terminee';
                ELSE SET nouveau_statut = 'en_cours';
                END IF;
                
                UPDATE exportations SET progression_pourcentage = nouvelle_progression, statut = nouveau_statut WHERE id = NEW.exportation_id;
            END"
        ],
        'trg_facture_credit_after_insert' => [
            'table' => 'tfacture_credit',
            'event' => 'AFTER INSERT',
            'sql' => "BEGIN
                INSERT INTO tcompte_credit (type_credit, code_beneficiaire, nom_beneficiaire, dette_totale, solde_restant, cicursale, last_modified_by)
                VALUES (NEW.type_credit, NEW.code_beneficiaire, NEW.nom_beneficiaire, NEW.montant_facture, NEW.montant_facture, NEW.cicursale, NEW.last_modified_by)
                ON DUPLICATE KEY UPDATE dette_totale = dette_totale + NEW.montant_facture, solde_restant = solde_restant + NEW.montant_facture, last_modified_by = NEW.last_modified_by, last_modified_at = NOW();
            END"
        ],
        'trg_paiement_credit_after_insert' => [
            'table' => 'tpaiement_credit',
            'event' => 'AFTER INSERT',
            'sql' => "BEGIN
                -- Update tcompte_credit for clients and agents
                UPDATE tcompte_credit 
                SET montant_paye = montant_paye + NEW.montant_paye, 
                    solde_restant = solde_restant - NEW.montant_paye, 
                    last_modified_by = NEW.last_modified_by, 
                    last_modified_at = NOW()
                WHERE type_credit = NEW.type_credit 
                  AND code_beneficiaire = NEW.code_beneficiaire
                  AND NEW.type_credit IN ('client', 'agent');
                
                -- Fournisseurs: t_dettes_fourn + tpaiement_credit (PAS tfacture_credit)
                UPDATE tfournisseurs f
                SET
                    detteTotale = COALESCE((
                        SELECT SUM(d.qte * d.pu)
                        FROM t_dettes_fourn d
                        WHERE d.fournisseur = f.Scompte
                           OR LOWER(TRIM(d.fournisseur)) = LOWER(TRIM(f.nomF))
                    ), COALESCE(f.detteTotale, 0)),
                    montantPaye = COALESCE((
                        SELECT SUM(p.montant_paye)
                        FROM tpaiement_credit p
                        WHERE p.type_credit = 'fournisseur'
                          AND p.code_beneficiaire = f.Scompte
                          AND COALESCE(p.annule, 0) = 0
                    ), 0),
                    montantF = COALESCE((
                        SELECT SUM(d.qte * d.pu)
                        FROM t_dettes_fourn d
                        WHERE d.fournisseur = f.Scompte
                           OR LOWER(TRIM(d.fournisseur)) = LOWER(TRIM(f.nomF))
                    ), COALESCE(f.detteTotale, 0)) - COALESCE((
                        SELECT SUM(p.montant_paye)
                        FROM tpaiement_credit p
                        WHERE p.type_credit = 'fournisseur'
                          AND p.code_beneficiaire = f.Scompte
                          AND COALESCE(p.annule, 0) = 0
                    ), 0),
                    synchro = 0,
                    last_modified_at = NOW()
                WHERE f.Scompte = NEW.code_beneficiaire
                  AND NEW.type_credit = 'fournisseur';
            END"
        ],
        // 🎯 NOUVEAU: Triggers de traçabilité de paie
        'trg_payroll_journal_after_insert' => [
            'table' => 't_payroll_journal',
            'event' => 'AFTER INSERT',
            'sql' => "BEGIN
                INSERT INTO t_payroll_audit (payroll_journal_id, action, user_action, date_action)
                VALUES (NEW.id, 'create', NEW.user_generation, NOW());
            END"
        ],
        'trg_payroll_journal_after_update' => [
            'table' => 't_payroll_journal',
            'event' => 'AFTER UPDATE',
            'sql' => "BEGIN
                IF OLD.statut != NEW.statut THEN
                    INSERT INTO t_payroll_audit (payroll_journal_id, action, field_changed, old_value, new_value, user_action, date_action)
                    VALUES (NEW.id, 'update', 'statut', OLD.statut, NEW.statut, NEW.last_modified_by, NOW());
                END IF;
                
                IF OLD.comptable_journalise = 0 AND NEW.comptable_journalise = 1 THEN
                    INSERT INTO t_payroll_audit (payroll_journal_id, action, field_changed, new_value, user_action, date_action)
                    VALUES (NEW.id, 'journalize', 'comptable_journalise', NEW.piece_comptable, NEW.comptable_user, NOW());
                END IF;
                
                IF OLD.caisse_sortie_code IS NULL AND NEW.caisse_sortie_code IS NOT NULL THEN
                    INSERT INTO t_payroll_audit (payroll_journal_id, action, field_changed, new_value, user_action, date_action)
                    VALUES (NEW.id, 'pay', 'caisse_sortie_code', NEW.caisse_sortie_code, NEW.caisse_user, NOW());
                END IF;
            END"
        ],
        'addP' => [
            'table' => 'tproduit',
            'event' => 'AFTER INSERT',
            'sql' => "BEGIN 
                IF NEW.stockIn > 0 THEN 
                    INSERT IGNORE INTO `tentree`( `codeOps`, `designation`, `qte`, `tva`, `observation`, `pu`, `paiement`, `codetresor`, `scompte`, `exercice`, `user`, cicursale, dateOps) 
                    VALUES (NEW.Scompte, NEW.designation, NEW.stockIn, '0', 'Initialisation Stock', NEW.montant, '-', '-', NEW.Scompte, NEW.exercice, NEW.user, NEW.cicursale, NEW.dateOps); 
                END IF; 
            END"
        ],
        'after_tranche_insert' => [
            'table' => 'tsa_tranche',
            'event' => 'AFTER INSERT',
            'sql' => "BEGIN
                DECLARE v_sim_mere_id INT;
                SELECT sim_mere_id INTO v_sim_mere_id FROM tsa_transaction WHERE id = NEW.transaction_id;
                UPDATE tsim_mere SET solde_unitees = solde_unitees - NEW.unitees_envoyees WHERE id = v_sim_mere_id;
                UPDATE tsa_transaction SET unitees_envoyees = unitees_envoyees + NEW.unitees_envoyees, unitees_restantes = nombre_unitees - (unitees_envoyees + NEW.unitees_envoyees), 
                etat = CASE WHEN (unitees_envoyees + NEW.unitees_envoyees) >= nombre_unitees THEN 'termine' ELSE 'en_cours' END WHERE id = NEW.transaction_id;
            END"
        ],
        'check_solde_sim_mere' => [
            'table' => 'tsim_mere',
            'event' => 'AFTER UPDATE',
            'sql' => "BEGIN
                IF NEW.solde_unitees < (NEW.target_mensuel * 0.1) AND NEW.statut = 'active' THEN
                    INSERT INTO tsa_alerte (type_alerte, priorite, titre, message)
                    VALUES ('solde_insuffisant', 'moyenne', CONCAT('Solde faible: ', NEW.nom), CONCAT('Solde de ', NEW.solde_unitees, ' unités.'));
                END IF;
            END"
        ]
    ];
    foreach ($triggers as $triggerName => $triggerDef) {
        try {
            // Drop existing trigger to allow updates
            $pdo->exec("DROP TRIGGER IF EXISTS `$triggerName` ");
            
            $sql = "CREATE TRIGGER `$triggerName` {$triggerDef['event']} ON `{$triggerDef['table']}` FOR EACH ROW {$triggerDef['sql']}";
            $pdo->exec($sql);
            $results['actions'][] = "Trigger synced: $triggerName";
        } catch (Exception $e) {
            $results['actions'][] = "Error on trigger $triggerName: " . $e->getMessage();
        }
    }

    /**
     * SYNC VIEWS (Complete set from production dump)
     */
    $views = [
        'comptesasbl1' => "SELECT `plan_comptableasbl`.`ref` AS `ref`, `plan_comptableasbl`.`Code_compte` AS `Code_compte`, `plan_comptableasbl`.`Libelle_compte` AS `Libelle_compte`, `plan_comptableasbl`.`Type_compte` AS `Type_compte`, `plan_comptableasbl`.`Sous_type_compte` AS `Sous_type_compte`, `plan_comptableasbl`.`Parent_compte` AS `cadre` FROM `plan_comptableasbl` union all select (select `plan_comptableasbl`.`ref` from `plan_comptableasbl` where `plan_comptableasbl`.`Code_compte` = `sous_comptes`.`ID_compte_principal` limit 1) AS `ref`,`sous_comptes`.`Code_sous_compte` AS `Code_sous_compte`,`sous_comptes`.`Libelle_sous_compte` AS `Libelle_sous_compte`,`sous_comptes`.`Type_sous_compte` AS `Type_sous_compte`,`sous_comptes`.`typeC` AS `typeC`,(select `plan_comptableasbl`.`Parent_compte` from `plan_comptableasbl` where `plan_comptableasbl`.`Code_compte` = `sous_comptes`.`ID_compte_principal` limit 1) AS `cadre` from `sous_comptes` union all select distinct `plan_comptableasbl`.`ref` AS `ref`,`plan_comptableasbl`.`Code_compte` AS `Code_compte`,`plan_comptableasbl`.`Libelle_compte` AS `Libelle_compte`,`plan_comptableasbl`.`Type_compte` AS `Type_compte`,`plan_comptableasbl`.`Sous_type_compte` AS `Sous_type_compte`,`plan_comptableasbl`.`Parent_compte` AS `cadre` from `plan_comptableasbl` union all select '' AS `Name_exp_19`,`t_personnel`.`code` AS `code`,`t_personnel`.`nom` AS `nom`,'' AS `Name_exp_22`,'' AS `Name_exp_23`,'' AS `Name_exp_24` from `t_personnel` ",
        'comptesasbl' => "SELECT DISTINCT `comptesasbl1`.`ref` AS `ref`, `comptesasbl1`.`Code_compte` AS `Code_compte`, `comptesasbl1`.`Libelle_compte` AS `Libelle_compte`, `comptesasbl1`.`Type_compte` AS `Type_compte`, `comptesasbl1`.`Sous_type_compte` AS `Sous_type_compte`, `comptesasbl1`.`cadre` AS `cadre` FROM `comptesasbl1` ",
        'v_alertes_stock' => "SELECT `b`.`id` AS `id`, `b`.`nom` AS `nom`, `b`.`quantite_stock` AS `quantite_stock`, `b`.`quantite_min` AS `quantite_min`, CASE WHEN `b`.`quantite_stock` <= `b`.`quantite_min` * 0.1 AND `b`.`quantite_min` > 0 THEN 'critique' WHEN `b`.`quantite_stock` <= `b`.`quantite_min` AND `b`.`quantite_min` > 0 THEN 'bas' ELSE 'normal' END AS `niveau_alerte` FROM `biens_stock` `b` WHERE `b`.`statut` = 'disponible' AND `b`.`quantite_min` > 0 AND `b`.`quantite_stock` <= `b`.`quantite_min` ",
        'v_clients_inactifs' => "SELECT `cc`.`code_beneficiaire` AS `code_beneficiaire`, `cc`.`nom_beneficiaire` AS `nom_beneficiaire`, `cc`.`phone_beneficiaire` AS `phone_beneficiaire`, `cc`.`solde_restant` AS `solde_restant`, `cc`.`cicursale` AS `cicursale`, (select max(`pc`.`date_paiement`) from `tpaiement_credit` `pc` where `pc`.`code_beneficiaire` = `cc`.`code_beneficiaire` and `pc`.`type_credit` = 'client') AS `dernier_paiement` FROM `tcompte_credit` AS `cc` WHERE `cc`.`type_credit` = 'client' AND `cc`.`solde_restant` > 0",
        'v_comptes_agents' => "SELECT `cc`.`id` AS `id`, `cc`.`code_beneficiaire` AS `code_beneficiaire`, `cc`.`nom_beneficiaire` AS `nom_beneficiaire`, `cc`.`solde_restant` AS `solde_restant`, `p`.`nom` AS `nom_agent` FROM `tcompte_credit` `cc` LEFT JOIN `t_personnel` `p` ON `cc`.`code_beneficiaire` = `p`.`code` WHERE `cc`.`type_credit` = 'agent'",
        'v_comptes_clients' => "SELECT `cc`.`id` AS `id`, `cc`.`code_beneficiaire` AS `code_beneficiaire`, `cc`.`nom_beneficiaire` AS `nom_beneficiaire`, `cc`.`solde_restant` AS `solde_restant`, `cl`.`nomclient` AS `nomclient`, `cl`.`phoneclient` AS `phoneclient` FROM `tcompte_credit` `cc` LEFT JOIN `tclient` `cl` ON `cc`.`code_beneficiaire` = `cl`.`Scompte` WHERE `cc`.`type_credit` = 'client'",
        'v_credit_daily_with_previous' => "SELECT `cs`.`id` AS `id`, `cs`.`type_credit` AS `type_credit`, `cs`.`code_beneficiaire` AS `code_beneficiaire`, `cs`.`nom_beneficiaire` AS `nom_beneficiaire`, `cs`.`date_snapshot` AS `date_snapshot`, `cs`.`solde_restant` AS `solde_restant`, lag(`cs`.`solde_restant`,1) over ( partition by `cs`.`type_credit`,`cs`.`code_beneficiaire` order by `cs`.`date_snapshot`) AS `solde_anterieur` FROM `tcredit_daily_snapshots` AS `cs` ",
        'v_credits_en_retard' => "SELECT `fc`.`id` AS `id`, `fc`.`codeOps` AS `codeOps`, `fc`.`dateOps` AS `dateOps`, `fc`.`date_echeance` AS `date_echeance`, `fc`.`type_credit` AS `type_credit`, `fc`.`code_beneficiaire` AS `code_beneficiaire`, `fc`.`nom_beneficiaire` AS `nom_beneficiaire`, `fc`.`montant_facture` AS `montant_facture`, `fc`.`cicursale` AS `cicursale`, `cc`.`solde_restant` AS `solde_compte_actuel`, `cc`.`dette_totale` AS `dette_totale`, `cc`.`montant_paye` AS `montant_paye`, DATEDIFF(CURDATE(), `fc`.`date_echeance`) AS `jours_retard` FROM `tfacture_credit` `fc` LEFT JOIN `tcompte_credit` `cc` ON `fc`.`code_beneficiaire` = `cc`.`code_beneficiaire` AND `fc`.`type_credit` = `cc`.`type_credit` WHERE `fc`.`date_echeance` IS NOT NULL AND `fc`.`date_echeance` < CURDATE() AND `cc`.`solde_restant` > 0 ORDER BY `fc`.`date_echeance` ASC",
        'v_etapes_avec_exportation' => "SELECT `ee`.`id` AS `id`, `ee`.`exportation_id` AS `exportation_id`, `ee`.`nom` AS `nom`, `e`.`code_lot` AS `code_lot`, `e`.`exportateur` AS `exportateur`, `e`.`statut` AS `statut_exportation` FROM `etapes_exportation` `ee` JOIN `exportations` `e` ON `ee`.`exportation_id` = `e`.`id` ",
        'v_exportations_avec_progression' => "SELECT `e`.`id` AS `id`, `e`.`code_lot` AS `code_lot`, `e`.`exportateur` AS `exportateur`, `e`.`statut` AS `statut`, count(`ee`.`id`) AS `total_etapes` FROM `exportations` `e` LEFT JOIN `etapes_exportation` `ee` ON `e`.`id` = `ee`.`exportation_id` GROUP BY `e`.`id` ",
        'v_factures_credit_detaillees' => "SELECT `fc`.`id` AS `id`, `fc`.`codeOps` AS `codeOps`, `fc`.`dateOps` AS `dateOps`, `fc`.`type_credit` AS `type_credit`, `fc`.`code_beneficiaire` AS `code_beneficiaire`, `fc`.`nom_beneficiaire` AS `nom_beneficiaire`, `fc`.`montant_facture` AS `montant_facture`, `cc`.`solde_restant` AS `solde_compte_actuel` FROM `tfacture_credit` `fc` LEFT JOIN `tcompte_credit` `cc` ON `fc`.`code_beneficiaire` = `cc`.`code_beneficiaire` AND `fc`.`type_credit` = `cc`.`type_credit` ",
        'v_grand_livre' => "SELECT `j`.`numero_piece` AS `numero_piece`, `j`.`date_piece` AS `date_piece`, `j`.`libelle_piece` AS `libelle_piece`, `j`.`code_compte` AS `code_compte`, COALESCE(`sc`.`Libelle_sous_compte`, `pc`.`Libelle_compte`, `ca`.`Libelle_compte`, `j`.`code_compte`) AS `libelle_compte`, `j`.`type_ecriture` AS `type_ecriture`, `j`.`montant` AS `montant`, `j`.`reference_externe` AS `reference_externe`, `j`.`cicursale` AS `cicursale`, `j`.`exercice` AS `exercice`, `j`.`user` AS `user`, `j`.`created_at` AS `created_at` FROM `t_journal_comptable` `j` LEFT JOIN `sous_comptes` `sc` ON `j`.`code_compte` = `sc`.`Code_sous_compte` LEFT JOIN `plan_comptableasbl` `pc` ON `j`.`code_compte` = `pc`.`Code_compte` LEFT JOIN `comptesasbl` `ca` ON `j`.`code_compte` = `ca`.`Code_compte` ORDER BY `j`.`date_piece`, `j`.`numero_piece`, `j`.`type_ecriture`",
        'v_mouvements_detailles' => "SELECT `m`.`id` AS `id`, `m`.`bien_id` AS `bien_id`, `m`.`type` AS `type`, `m`.`quantite` AS `quantite`, `b`.`nom` AS `bien_nom` FROM `mouvements_stock` `m` JOIN `biens_stock` `b` ON `m`.`bien_id` = `b`.`id` ",
        'v_paiements_credit_avec_tpaiement' => "SELECT `pc`.`id` AS `paiement_credit_id`, `pc`.`codeOps` AS `code_paiement_credit`, `pc`.`date_paiement` AS `date_paiement`, `tp`.`montant` AS `montant_tpaiement` FROM `tpaiement_credit` `pc` LEFT JOIN `tpaiement` `tp` ON `pc`.`paiement_tpaiement_id` = `tp`.`id` ",
        'v_paiements_credit_detailles' => "SELECT `pc`.`id` AS `id`, `pc`.`codeOps` AS `codeOps`, `pc`.`date_paiement` AS `date_paiement`, `pc`.`type_credit` AS `type_credit`, `pc`.`code_beneficiaire` AS `code_beneficiaire`, `pc`.`nom_beneficiaire` AS `nom_beneficiaire`, `pc`.`montant_paye` AS `montant_paye`, `cc`.`solde_restant` AS `solde_restant`, CONCAT(`p`.`nom`, ' ', IFNULL(`p`.`postnom`, '')) AS `nom_agent` FROM `tpaiement_credit` `pc` LEFT JOIN `tcompte_credit` `cc` ON `pc`.`code_beneficiaire` = `cc`.`code_beneficiaire` AND `pc`.`type_credit` = `cc`.`type_credit` LEFT JOIN `t_personnel` `p` ON `pc`.`code_beneficiaire` = `p`.`code` AND `pc`.`type_credit` = 'agent'",
        'v_sessions_marketeur' => "SELECT `s`.`id` AS `id`, `s`.`code_session` AS `code_session`, `s`.`code_marketeur` AS `code_marketeur`, `s`.`date_session` AS `date_session`, `s`.`heure_depart` AS `heure_depart`, `s`.`heure_retour` AS `heure_retour`, `s`.`statut` AS `statut`, `s`.`total_sorti` AS `total_sorti`, `s`.`total_vendu_cash` AS `total_vendu_cash`, `s`.`total_vendu_credit` AS `total_vendu_credit`, `s`.`total_retourne` AS `total_retourne`, `s`.`montant_verse` AS `montant_verse`, `s`.`devise` AS `devise`, `s`.`ecart` AS `ecart`, `s`.`cicursale` AS `cicursale`, `s`.`exercice` AS `exercice`, `s`.`user` AS `user`, `s`.`observations` AS `observations`, `m`.`nom` AS `nom_marketeur`, `m`.`prenom` AS `prenom_marketeur`, `m`.`telephone` AS `telephone_marketeur`, `m`.`adresse` AS `adresse_marketeur`, `m`.`commission_taux` AS `commission_taux`, `m`.`devise_principale` AS `devise_principale`, (select count(0) from `tmarketeur_session_produit` `sp` where `sp`.`code_session` = `s`.`code_session`) AS `nombre_produits` FROM `tmarketeur_session` `s` LEFT JOIN `tmarketeur` `m` ON `s`.`code_marketeur` = `m`.`code_marketeur` ",
        'v_statistiques_stock' => "SELECT count(0) AS `total_biens`, sum(case when `biens_stock`.`statut` = 'disponible' then 1 else 0 end) AS `biens_disponibles`, sum(case when `biens_stock`.`quantite_stock` <= `biens_stock`.`quantite_min` and `biens_stock`.`quantite_min` > 0 then 1 else 0 end) AS `biens_stock_bas` FROM `biens_stock` WHERE `biens_stock`.`statut` <> 'retire' ",
        'v_stats_mensuelles_credits' => "SELECT date_format(`fc`.`dateOps`,'%Y-%m') AS `mois`, `fc`.`type_credit` AS `type_credit`, count(`fc`.`id`) AS `nb_factures`, sum(`fc`.`montant_facture`) AS `montant_facture_total` FROM `tfacture_credit` AS `fc` GROUP BY date_format(`fc`.`dateOps`,'%Y-%m'), `fc`.`type_credit` ",
        'v_synthese_comptes_credit' => "SELECT `tcompte_credit`.`type_credit` AS `type_credit`, count(0) AS `total_comptes`, sum(`tcompte_credit`.`solde_restant`) AS `solde_restant_total` FROM `tcompte_credit` GROUP BY `tcompte_credit`.`type_credit` ",
        'v_synthese_marketeur' => "SELECT `m`.`id` AS `id`, `m`.`code_marketeur` AS `code_marketeur`, `m`.`nom` AS `nom`, count(`s`.`id`) AS `nombre_sessions` FROM `tmarketeur` `m` LEFT JOIN `tmarketeur_session` `s` ON `m`.`code_marketeur` = `s`.`code_marketeur` GROUP BY `m`.`id` ",
        'v_top_dettes_agents' => "SELECT `cc`.`code_beneficiaire` AS `code_beneficiaire`, `cc`.`nom_beneficiaire` AS `nom_beneficiaire`, `cc`.`solde_restant` AS `solde_restant` FROM `tcompte_credit` AS `cc` WHERE `cc`.`type_credit` = 'agent' AND `cc`.`solde_restant` > 0 ORDER BY `cc`.`solde_restant` DESC LIMIT 10 ",
        'v_top_dettes_clients' => "SELECT `cc`.`code_beneficiaire` AS `code_beneficiaire`, `cc`.`nom_beneficiaire` AS `nom_beneficiaire`, `cc`.`solde_restant` AS `solde_restant` FROM `tcompte_credit` AS `cc` WHERE `cc`.`type_credit` = 'client' AND `cc`.`solde_restant` > 0 ORDER BY `cc`.`solde_restant` DESC LIMIT 10 ",
        'v_liste_paie_detaillee' => "SELECT pa.*, pe.nom, pe.postnom, pe.prenom, pe.fonction, pe.service FROM t_paie pa LEFT JOIN t_personnel pe ON pa.code_agent = pe.code",
        'v_previsions_paie' => "SELECT mois, annee, SUM(net_a_payer) as total_a_payer, devise, COUNT(*) as nb_agents FROM t_paie WHERE statut <> 'paye' GROUP BY mois, annee, devise",
        // 🎯 NOUVEAU: Vues de traçabilité de paie
        'v_payroll_journal_synthese' => "SELECT pj.mois, pj.annee, pj.cicursale, pj.devise, COUNT(*) as nb_agents, SUM(pj.salaire_base) as total_base, SUM(pj.total_primes) as total_primes, SUM(pj.allocations_familiales) as total_alloc_fam, SUM(pj.brut) as total_brut, SUM(pj.cnss_ouvriere) as total_cnss, SUM(pj.iprh) as total_iprh, SUM(pj.total_avances_retenues) as total_avances, SUM(pj.total_credits_retenus) as total_credits, SUM(pj.net_a_payer) as total_net, SUM(CASE WHEN pj.statut = 'paye' THEN 1 ELSE 0 END) as nb_payes, SUM(CASE WHEN pj.statut = 'journalise' THEN 1 ELSE 0 END) as nb_journalises FROM t_payroll_journal pj GROUP BY pj.mois, pj.annee, pj.cicursale, pj.devise",
        'v_payroll_reconciliation_status' => "SELECT pr.mois, pr.annee, pr.cicursale, pr.devise, pr.total_net_calcule, pr.total_net_caisse, pr.ecart, pr.ecart_resolu, CASE WHEN ABS(pr.ecart) < 0.01 THEN 'RÉCONCILIÉ' WHEN pr.ecart_resolu = 1 THEN 'ÉCART EXPLIQUÉ' ELSE 'ÉCART À EXPLIQUER' END as statut_reconciliation, pr.valide_par, pr.date_validation FROM t_payroll_reconciliation pr ORDER BY pr.annee DESC, pr.mois DESC",
        // 🎯 NOUVEAU: Vues pour journalisation multi-comptes
        'v_journal_operations_groupes' => "SELECT `groupe_operation`, `numero_piece`, `date_piece`, `libelle_piece`, `reference_externe`, `cicursale`, `exercice`, `user`, `created_at`, SUM(CASE WHEN `type_ecriture` = 'debit' THEN `montant` ELSE 0 END) AS `total_debit`, SUM(CASE WHEN `type_ecriture` = 'credit' THEN `montant` ELSE 0 END) AS `total_credit`, COUNT(*) AS `nombre_ecritures`, SUM(CASE WHEN `type_ecriture` = 'debit' THEN 1 ELSE 0 END) AS `nb_debits`, SUM(CASE WHEN `type_ecriture` = 'credit' THEN 1 ELSE 0 END) AS `nb_credits`, ABS(SUM(CASE WHEN `type_ecriture` = 'debit' THEN `montant` ELSE 0 END) - SUM(CASE WHEN `type_ecriture` = 'credit' THEN `montant` ELSE 0 END)) AS `difference` FROM `t_journal_comptable` WHERE `groupe_operation` IS NOT NULL GROUP BY `groupe_operation`, `numero_piece`, `date_piece`, `libelle_piece`, `reference_externe`, `cicursale`, `exercice`, `user`, `created_at`",
        'v_journal_operations_desequilibrees' => "SELECT * FROM `v_journal_operations_groupes` WHERE `difference` > 0.01"
    ];

    /**
     * Caisse unifiee — vues v_entrees_caisse / v_sorties_caisse (SQL embarque dans ce fichier)
     */
    syncSchemaDetectCaisseUnifiedViews($pdo, $results);
    syncSchemaMigrateFacturationEntreesCaisseFilter($pdo, $results);
    syncSchemaRunInstallCaisseUnifiedViews($pdo, $results);
    syncSchemaVerifyCaisseUnifiedViews($pdo, $results);

    /**
     * SYNC VIEWS (hors v_entrees_caisse / v_sorties_caisse deja creees par le SQL ci-dessus)
     */
    foreach ($views as $viewName => $viewSql) {
        try {
            $pdo->exec("CREATE OR REPLACE VIEW `$viewName` AS $viewSql");
            $results['actions'][] = "View synced: $viewName";
        } catch (Exception $e) {
            $results['actions'][] = "Error on view $viewName: " . $e->getMessage();
        }
    }

    if (empty($results['actions'])) {
        $results['actions'][] = "All tables and views are already synced.";
    }

    return $results;
}

if (!defined('SYNC_SCHEMA_EMBEDDED_RUN')) {
    try {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');

        if (!isset($pdo) || !($pdo instanceof PDO)) {
            $pdo = getDbConnection();
        }

        $schemaAction = isset($_GET['action']) ? trim((string) $_GET['action']) : '';
        if ($schemaAction === 'cleanup_caisse_doublons') {
            if (($_GET['confirm'] ?? '') !== '1') {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Nettoyage destructif: ajoutez confirm=1 (backup recommande avant execution).',
                ], JSON_PRETTY_PRINT);
                exit;
            }
            $cleanupResults = [
                'status' => 'success',
                'timestamp' => date('Y-m-d H:i:s'),
                'actions' => [],
            ];
            syncSchemaRunCleanupCaisseDoublons($pdo, $cleanupResults);
            syncSchemaEmitJson($cleanupResults);
            exit;
        }

        syncSchemaEmitJson(syncSchemaRunAll($pdo));
    } catch (Throwable $e) {
        http_response_code(500);
        syncSchemaEmitJson(['status' => 'error', 'message' => $e->getMessage()]);
    }
}
