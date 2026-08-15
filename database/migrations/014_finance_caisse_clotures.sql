-- =============================================================================
-- IM-SYSTEM — Clôtures journalières caisse bureau (+ comptage / écarts)
-- Fichier : database/migrations/014_finance_caisse_clotures.sql
-- Préférer financeEnsureTables() (PHP) au runtime.
-- =============================================================================

CREATE TABLE IF NOT EXISTS t_fin_caisse_clotures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date_ops DATE NOT NULL,
    entrees_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
    sorties_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
    solde_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
    entrees_cdf DECIMAL(14,2) NOT NULL DEFAULT 0,
    sorties_cdf DECIMAL(14,2) NOT NULL DEFAULT 0,
    solde_cdf DECIMAL(14,2) NOT NULL DEFAULT 0,
    nb_mouvements INT NOT NULL DEFAULT 0,
    fond_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
    fond_cdf DECIMAL(14,2) NOT NULL DEFAULT 0,
    theorique_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
    theorique_cdf DECIMAL(14,2) NOT NULL DEFAULT 0,
    comptage_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
    comptage_cdf DECIMAL(14,2) NOT NULL DEFAULT 0,
    ecart_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
    ecart_cdf DECIMAL(14,2) NOT NULL DEFAULT 0,
    notes TEXT NULL,
    closed_by INT NULL DEFAULT NULL,
    closed_at DATETIME NOT NULL,
    reopened_by INT NULL DEFAULT NULL,
    reopened_at DATETIME NULL DEFAULT NULL,
    statut ENUM('cloture','rouvert') NOT NULL DEFAULT 'cloture',
    UNIQUE KEY uq_fin_cloture_date (date_ops),
    INDEX idx_fin_cloture_statut (statut),
    INDEX idx_fin_cloture_closed (closed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
