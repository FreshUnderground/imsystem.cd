-- =============================================================================
-- IM-SYSTEM — Dossiers / installations (suivi encaissé vs achats)
-- Fichier : database/migrations/015_finance_dossiers.sql
-- Préférer financeEnsureTables() / financeMigrateCaisseDossier() au runtime.
-- =============================================================================

CREATE TABLE IF NOT EXISTS t_fin_dossiers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL,
    titre VARCHAR(190) NOT NULL,
    client_name VARCHAR(190) NOT NULL DEFAULT '',
    type_dossier VARCHAR(40) NOT NULL DEFAULT 'autre',
    activity_id INT NULL DEFAULT NULL,
    devise ENUM('USD','CDF') NOT NULL DEFAULT 'USD',
    montant_devis DECIMAL(14,2) NULL DEFAULT NULL,
    statut ENUM('ouvert','termine','annule') NOT NULL DEFAULT 'ouvert',
    notes TEXT NULL,
    created_by INT NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_fin_dossier_code (code),
    INDEX idx_fin_dossier_statut (statut),
    INDEX idx_fin_dossier_type (type_dossier),
    INDEX idx_fin_dossier_client (client_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Colonne dossier_id sur t_fin_caisse : ajoutée automatiquement par PHP si absente.
