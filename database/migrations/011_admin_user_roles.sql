-- Plusieurs rôles par agent (droits cumulés)

CREATE TABLE IF NOT EXISTS `t_admin_user_roles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `role` VARCHAR(40) NOT NULL,
  UNIQUE KEY `uq_user_role` (`user_id`, `role`),
  INDEX `idx_ur_user` (`user_id`),
  INDEX `idx_ur_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `t_admin_user_roles` (`user_id`, `role`)
SELECT `id`, `role` FROM `t_admin_users`
WHERE `role` IS NOT NULL AND `role` <> '';
