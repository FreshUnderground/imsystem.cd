-- =============================================================================
-- IM-SYSTEM — Ajout module Dépôt Relais (site + catalogue licences)
-- Fichier : database/migrations/010_add_depot_relais_module.sql
-- =============================================================================

START TRANSACTION;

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
  name = 'Dépôt Relais',
  category = 'Opérations',
  icon = '🥤',
  summary = 'Achats usine, emballages, consignes, précommandes et ristournes.',
  description = 'Module métier pour la distribution boissons / dépôt relais : produits et emballages, commandes fournisseurs (usine), réceptions avec contrôle d’écarts, bons gratuits, stock d’emballages, cautions, précommandes clients avec acomptes, ristournes clients et fournisseurs, et bordereaux bancaires.',
  how_it_works = 'Vous configurez emballages et produits boissons, passez commande à l’usine, réceptionnez avec contrôle de conformité, gérez les consignes / cautions, enregistrez précommandes et acomptes clients, puis calculez et payez les ristournes selon les paliers définis.',
  utility = 'Sécurise tout le flux dépôt relais — de l’usine au client — avec consignes, acomptes et ristournes traçables.',
  scope_text = 'Emballages et produits boissons (marques, contenances)\nCommandes fournisseurs / usine et lignes\nRéceptions, BL usine, écarts et conformité\nBons gratuits et stock d’emballages\nCautions et mouvements d’emballage\nPrécommandes clients, acomptes et avoirs\nRistournes clients / fournisseurs (paliers, campagnes)\nBordereaux bancaires',
  details_text = 'Tables ERP : tdepot_* (emballage, commande, réception, ristourne…)\nCode licence : depot_relais\nLien caisse pour acomptes et versements\nConçu pour dépôts relais et distribution boissons en RDC',
  is_active = 1,
  sort_order = 85
WHERE code = 'depot_relais';

INSERT IGNORE INTO t_licence_modules_catalog (code, name, description, sort_order, is_active)
VALUES ('depot_relais', 'Dépôt Relais Boissons', 'Achats usine, consignes, ristournes, précommandes', 85, 1);

UPDATE t_licence_modules_catalog
SET name = 'Dépôt Relais Boissons',
    description = 'Achats usine, consignes, ristournes, précommandes',
    sort_order = 85,
    is_active = 1
WHERE code = 'depot_relais';

COMMIT;
