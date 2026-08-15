-- CRM cycle client IM-SYSTEM

CREATE TABLE IF NOT EXISTS `t_crm_clients` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(200) NOT NULL,
  `contact_name` VARCHAR(160) NULL,
  `email` VARCHAR(190) NULL,
  `phone` VARCHAR(60) NULL,
  `company` VARCHAR(200) NULL,
  `sector` VARCHAR(120) NULL,
  `city` VARCHAR(120) NULL,
  `pipeline_status` VARCHAR(40) NOT NULL DEFAULT 'prospect',
  `lead_id` INT NULL DEFAULT NULL,
  `licence_id` BIGINT NULL DEFAULT NULL,
  `notes` TEXT NULL,
  `created_by` INT NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_crm_pipeline` (`pipeline_status`),
  INDEX `idx_crm_lead` (`lead_id`),
  INDEX `idx_crm_licence` (`licence_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `t_crm_trainings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `client_id` INT NOT NULL,
  `date_prevue` DATE NULL,
  `mode` ENUM('onsite','remote') NOT NULL DEFAULT 'onsite',
  `formateur_user_id` INT NULL DEFAULT NULL,
  `statut` ENUM('planifiee','en_cours','cloturee','annulee') NOT NULL DEFAULT 'planifiee',
  `checklist_json` TEXT NULL,
  `compte_rendu` TEXT NULL,
  `cloture_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_train_client` (`client_id`),
  INDEX `idx_train_statut` (`statut`),
  CONSTRAINT `fk_train_client` FOREIGN KEY (`client_id`) REFERENCES `t_crm_clients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `t_crm_subscriptions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `client_id` INT NOT NULL,
  `date_debut` DATE NOT NULL,
  `date_fin` DATE NOT NULL,
  `montant` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `periodicite` ENUM('annuelle','mensuelle') NOT NULL DEFAULT 'annuelle',
  `statut` ENUM('actif','expire','suspendu') NOT NULL DEFAULT 'actif',
  `notes` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_sub_client` (`client_id`),
  INDEX `idx_sub_statut` (`statut`),
  CONSTRAINT `fk_sub_client` FOREIGN KEY (`client_id`) REFERENCES `t_crm_clients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `t_crm_collections` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `subscription_id` INT NOT NULL,
  `echeance` DATE NOT NULL,
  `montant` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `statut` ENUM('a_relancer','paye','en_retard','annule') NOT NULL DEFAULT 'a_relancer',
  `paye_at` DATETIME NULL DEFAULT NULL,
  `reference` VARCHAR(120) NULL,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_col_sub` (`subscription_id`),
  INDEX `idx_col_statut` (`statut`),
  INDEX `idx_col_echeance` (`echeance`),
  CONSTRAINT `fk_col_sub` FOREIGN KEY (`subscription_id`) REFERENCES `t_crm_subscriptions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `t_crm_tickets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `client_id` INT NULL DEFAULT NULL,
  `type` ENUM('suivi','correction','interne') NOT NULL DEFAULT 'suivi',
  `sujet` VARCHAR(255) NOT NULL,
  `description` TEXT NULL,
  `priorite` ENUM('basse','normale','haute','urgente') NOT NULL DEFAULT 'normale',
  `statut` ENUM('ouvert','en_cours','resolu','ferme') NOT NULL DEFAULT 'ouvert',
  `assignee_id` INT NULL DEFAULT NULL,
  `source` VARCHAR(60) NULL DEFAULT 'admin',
  `feedback_id` INT NULL DEFAULT NULL,
  `created_by` INT NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_ticket_client` (`client_id`),
  INDEX `idx_ticket_statut` (`statut`),
  INDEX `idx_ticket_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `t_crm_ticket_events` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ticket_id` INT NOT NULL,
  `user_id` INT NULL DEFAULT NULL,
  `event_type` VARCHAR(40) NOT NULL DEFAULT 'note',
  `message` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_te_ticket` (`ticket_id`),
  CONSTRAINT `fk_te_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `t_crm_tickets`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `t_crm_feedback` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `licence_id` BIGINT NULL DEFAULT NULL,
  `licence_key` VARCHAR(100) NULL,
  `severity` ENUM('info','warning','error','critical') NOT NULL DEFAULT 'error',
  `message` TEXT NOT NULL,
  `context_json` TEXT NULL,
  `statut` ENUM('nouveau','vu','corrige','ignore') NOT NULL DEFAULT 'nouveau',
  `ticket_id` INT NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_fb_statut` (`statut`),
  INDEX `idx_fb_licence` (`licence_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
