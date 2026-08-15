-- URL API ERP par licence (appareils Flutter multi-utilisateurs)
-- Idempotent via siteEnsureLicenceTables() aussi

ALTER TABLE `tlicence`
  ADD COLUMN `erp_api_url` VARCHAR(512) NULL DEFAULT NULL;
