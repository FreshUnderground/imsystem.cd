-- Connexion BD tenant directe (suivi consultance sans licence API)
-- Appliqué aussi automatiquement via crmEnsureTables() / crmEnsureColumn()

-- Si votre MySQL/MariaDB ne supporte pas IF NOT EXISTS sur ADD COLUMN, ignorer les erreurs "Duplicate column".

ALTER TABLE `t_crm_clients`
  ADD COLUMN `database_name` VARCHAR(100) NULL DEFAULT NULL AFTER `licence_id`;

ALTER TABLE `t_crm_clients`
  ADD COLUMN `modules_json` TEXT NULL AFTER `database_name`;

ALTER TABLE `t_crm_clients`
  ADD INDEX `idx_crm_database` (`database_name`);
