-- Rapports client, contrats consultance, sync, liens partage

CREATE TABLE IF NOT EXISTS `t_crm_contracts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `client_id` INT NOT NULL,
  `subscription_id` INT NULL DEFAULT NULL,
  `ref` VARCHAR(60) NOT NULL,
  `date_debut` DATE NOT NULL,
  `date_fin` DATE NOT NULL,
  `montant` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `clauses_json` TEXT NULL,
  `statut` ENUM('brouillon','actif','expire','resilie') NOT NULL DEFAULT 'brouillon',
  `pdf_path` VARCHAR(255) NULL,
  `created_by` INT NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_contract_client` (`client_id`),
  INDEX `idx_contract_statut` (`statut`),
  UNIQUE KEY `uq_contract_ref` (`ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `t_crm_sync_events` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `licence_id` BIGINT NULL DEFAULT NULL,
  `client_id` INT NULL DEFAULT NULL,
  `type` ENUM('schema','app','data') NOT NULL DEFAULT 'schema',
  `statut` ENUM('ok','error','pending') NOT NULL DEFAULT 'ok',
  `message` TEXT NULL,
  `payload_json` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_sync_licence` (`licence_id`),
  INDEX `idx_sync_client` (`client_id`),
  INDEX `idx_sync_type` (`type`),
  INDEX `idx_sync_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `t_crm_report_snapshots` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `client_id` INT NOT NULL,
  `period_start` DATE NOT NULL,
  `period_end` DATE NOT NULL,
  `modules_json` TEXT NULL,
  `metrics_json` MEDIUMTEXT NULL,
  `generated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_snap_client` (`client_id`),
  INDEX `idx_snap_period` (`period_start`, `period_end`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `t_crm_share_links` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `token` VARCHAR(64) NOT NULL,
  `client_id` INT NOT NULL,
  `report_type` VARCHAR(40) NOT NULL DEFAULT 'full',
  `period_start` DATE NOT NULL,
  `period_end` DATE NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `revoked_at` DATETIME NULL DEFAULT NULL,
  `views_count` INT NOT NULL DEFAULT 0,
  `created_by` INT NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_share_token` (`token`),
  INDEX `idx_share_client` (`client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
