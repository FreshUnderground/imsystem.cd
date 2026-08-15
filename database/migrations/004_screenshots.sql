-- Captures d'écran (aperçu + galerie modules)
CREATE TABLE IF NOT EXISTS t_site_screenshots (
  id INT AUTO_INCREMENT PRIMARY KEY,
  gallery VARCHAR(40) NOT NULL DEFAULT 'apercu',
  title VARCHAR(160) NOT NULL,
  tag_or_desc VARCHAR(255) NOT NULL DEFAULT '',
  image_url TEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  INDEX idx_shots (gallery, is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
