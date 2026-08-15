-- =============================================================================
-- IM-SYSTEM — Module Direction Finance (bureau INVESTEE)
-- Fichier : database/migrations/010_finance_direction.sql
--
-- Préférer financeEnsureTables() (PHP) au runtime ; ce SQL documente le schéma.
-- Usage :
--   mysql -u root -p nom_de_la_base < database/migrations/010_finance_direction.sql
-- =============================================================================

START TRANSACTION;

CREATE TABLE IF NOT EXISTS t_fin_activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL,
    name VARCHAR(120) NOT NULL,
    is_autre TINYINT(1) NOT NULL DEFAULT 0,
    kind VARCHAR(32) NOT NULL DEFAULT 'revenu',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_fin_act_code (code),
    INDEX idx_fin_act_kind (kind)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS t_fin_caisse (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sens ENUM('ENTREE','SORTIE') NOT NULL,
    date_ops DATE NOT NULL,
    montant DECIMAL(14,2) NOT NULL DEFAULT 0,
    devise ENUM('USD','CDF') NOT NULL DEFAULT 'USD',
    taux_change DECIMAL(14,6) NULL DEFAULT NULL,
    activity_id INT NOT NULL,
    activity_autre VARCHAR(190) NULL DEFAULT NULL,
    mode_paiement ENUM('especes','mobile_money','virement','cheque','autre') NOT NULL DEFAULT 'especes',
    tiers VARCHAR(190) NULL DEFAULT NULL,
    libelle VARCHAR(255) NOT NULL DEFAULT '',
    collection_id INT NULL DEFAULT NULL,
    receipt_no VARCHAR(30) NOT NULL,
    statut ENUM('valide','annule') NOT NULL DEFAULT 'valide',
    created_by INT NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_fin_receipt (receipt_no),
    INDEX idx_fin_caisse_date (date_ops),
    INDEX idx_fin_caisse_sens (sens),
    INDEX idx_fin_caisse_act (activity_id),
    INDEX idx_fin_caisse_statut (statut),
    CONSTRAINT fk_fin_caisse_act FOREIGN KEY (activity_id) REFERENCES t_fin_activities(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS t_fin_budget_lines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    annee SMALLINT NOT NULL,
    activity_id INT NOT NULL,
    nature ENUM('revenu','charge') NOT NULL,
    cost_type ENUM('fixe','variable','na') NOT NULL DEFAULT 'na',
    montant DECIMAL(14,2) NOT NULL DEFAULT 0,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_fin_bud_annee (annee),
    CONSTRAINT fk_fin_bud_act FOREIGN KEY (activity_id) REFERENCES t_fin_activities(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS t_fin_cost_catalog (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    activity_id INT NULL DEFAULT NULL,
    cost_type ENUM('fixe','variable') NOT NULL DEFAULT 'fixe',
    montant_mensuel DECIMAL(14,2) NOT NULL DEFAULT 0,
    devise ENUM('USD','CDF') NOT NULL DEFAULT 'USD',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_fin_cost_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS t_fin_treasury_weeks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    week_start DATE NOT NULL,
    solde_bancaire DECIMAL(14,2) NOT NULL DEFAULT 0,
    devise ENUM('USD','CDF') NOT NULL DEFAULT 'USD',
    salaires_a_payer DECIMAL(14,2) NOT NULL DEFAULT 0,
    fournisseurs_a_regler DECIMAL(14,2) NOT NULL DEFAULT 0,
    notes TEXT NULL,
    created_by INT NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_fin_tres_week (week_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS t_fin_tax_deadlines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(190) NOT NULL,
    date_echeance DATE NOT NULL,
    montant DECIMAL(14,2) NOT NULL DEFAULT 0,
    devise ENUM('USD','CDF') NOT NULL DEFAULT 'USD',
    statut ENUM('a_venir','paye','reporte') NOT NULL DEFAULT 'a_venir',
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_fin_tax_date (date_echeance)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS t_fin_acquisition_spend (
    id INT AUTO_INCREMENT PRIMARY KEY,
    periode_mois CHAR(7) NOT NULL,
    montant DECIMAL(14,2) NOT NULL DEFAULT 0,
    devise ENUM('USD','CDF') NOT NULL DEFAULT 'USD',
    libelle VARCHAR(190) NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_fin_acq_mois (periode_mois)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS t_fin_pricing_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reviewed_at DATE NOT NULL,
    notes TEXT NOT NULL,
    created_by INT NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS t_fin_plan_weeks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    week_start DATE NOT NULL,
    titre VARCHAR(190) NULL DEFAULT NULL,
    notes TEXT NULL,
    statut ENUM('brouillon','actif','cloture') NOT NULL DEFAULT 'actif',
    created_by INT NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_fin_plan_week (week_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS t_fin_plan_tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plan_week_id INT NOT NULL,
    libelle VARCHAR(255) NOT NULL,
    activity_id INT NULL DEFAULT NULL,
    assignee_id INT NOT NULL,
    priorite ENUM('basse','normale','haute') NOT NULL DEFAULT 'normale',
    jour_prevu DATE NULL DEFAULT NULL,
    statut ENUM('a_faire','fait','non_fait') NOT NULL DEFAULT 'a_faire',
    motif_non_fait TEXT NULL,
    done_at DATETIME NULL DEFAULT NULL,
    done_by INT NULL DEFAULT NULL,
    created_by INT NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_fin_task_week (plan_week_id),
    INDEX idx_fin_task_assignee (assignee_id),
    INDEX idx_fin_task_statut (statut),
    CONSTRAINT fk_fin_task_week FOREIGN KEY (plan_week_id) REFERENCES t_fin_plan_weeks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO t_fin_activities (code, name, is_autre, is_active, sort_order, kind) VALUES
('im_system', 'IM-SYSTEM', 0, 1, 10, 'revenu'),
('developpement', 'Développement logiciel', 0, 1, 20, 'revenu'),
('videosurveillance', 'Vidéosurveillance', 0, 1, 30, 'revenu'),
('support_informatique', 'Support informatique', 0, 1, 40, 'revenu'),
('formations', 'Formations', 0, 1, 50, 'revenu'),
('communication_digitale', 'Communication digitale', 0, 1, 60, 'revenu'),
('courant', 'Courant (électricité)', 0, 1, 210, 'charge_bureau'),
('restauration', 'Restauration', 0, 1, 220, 'charge_bureau'),
('eau', 'Eau', 0, 1, 230, 'charge_bureau'),
('loyer', 'Loyer', 0, 1, 240, 'charge_bureau'),
('internet_telecom', 'Internet / télécom', 0, 1, 250, 'charge_bureau'),
('frais_generaux', 'Autres charges bureau', 0, 1, 260, 'charge_bureau'),
('salaires', 'Salaires', 0, 1, 310, 'charge_personnel'),
('primes', 'Primes', 0, 1, 320, 'charge_personnel'),
('avances', 'Avances', 0, 1, 330, 'charge_personnel'),
('credit_personnel', 'Crédit personnel', 0, 1, 340, 'charge_personnel'),
('frais_technique', 'Frais technique', 0, 1, 350, 'charge_personnel'),
('autre', 'Autre', 1, 1, 900, 'autre')
ON DUPLICATE KEY UPDATE name=VALUES(name), is_active=1, sort_order=VALUES(sort_order), kind=VALUES(kind);

COMMIT;
