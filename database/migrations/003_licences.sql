-- Licences IM-SYSTEM (catalogue multi-tenant) — domaine imsystem.cd
-- Compatible ERP Flutter : api/verify_licence.php

CREATE TABLE IF NOT EXISTS `tlicence` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `licence_key` VARCHAR(100) NOT NULL UNIQUE,
  `subdomain` VARCHAR(100) NOT NULL DEFAULT '',
  `database_name` VARCHAR(100) NOT NULL,
  `client_name` VARCHAR(200) NOT NULL,
  `date_activation` DATE NOT NULL,
  `date_expiration` DATE NOT NULL,
  `pc_limit` INT NOT NULL DEFAULT 1,
  `status` ENUM('active','expired','suspended') NOT NULL DEFAULT 'active',
  `notes` TEXT NULL,
  `provision_status` ENUM('pending','ok','error') NOT NULL DEFAULT 'pending',
  `provisioned_at` DATETIME NULL DEFAULT NULL,
  `provision_log` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_licence_status` (`status`),
  INDEX `idx_licence_db` (`database_name`),
  INDEX `idx_licence_sub` (`subdomain`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tlicence_pc` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `licence_id` BIGINT NOT NULL,
  `pc_identifier` VARCHAR(255) NOT NULL,
  `pc_name` VARCHAR(100) NULL,
  `activated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_tlicence_pc_licence` FOREIGN KEY (`licence_id`) REFERENCES `tlicence`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_pc_per_licence` (`licence_id`, `pc_identifier`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `t_licence_modules_catalog` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tlicence_modules` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `licence_id` BIGINT NOT NULL,
  `module_id` INT NOT NULL,
  `assigned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_tlm_licence` FOREIGN KEY (`licence_id`) REFERENCES `tlicence`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tlm_module` FOREIGN KEY (`module_id`) REFERENCES `t_licence_modules_catalog`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_licence_module` (`licence_id`, `module_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
