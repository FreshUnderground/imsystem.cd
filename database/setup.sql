-- Schema de reference IM-SYSTEM (vitrine)
-- Preferer install.php ou cli_install.php en local.
-- Les tables sont aussi creees au runtime (siteEnsureTables).

CREATE DATABASE IF NOT EXISTS `imsystem` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `imsystem`;

-- Voir database/migrations/002_leads_and_cta.sql pour leads + CTA.
-- Voir config/site_helper.php et config/site_content.php pour le DDL complet.
