-- Migrations leads + CTA (MySQL 8+)
-- En pratique, siteEnsureLeadColumns() et siteEnsureCtaTable() appliquent cela au runtime.

USE `imsystem`;

-- lead_status (ignorer l'erreur si la colonne existe deja)
-- ALTER TABLE t_site_contact_messages ADD COLUMN lead_status VARCHAR(32) NOT NULL DEFAULT 'nouveau' AFTER is_read;

CREATE TABLE IF NOT EXISTS t_site_cta_events (
  event_key VARCHAR(80) NOT NULL PRIMARY KEY,
  hits INT NOT NULL DEFAULT 0,
  last_hit_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
