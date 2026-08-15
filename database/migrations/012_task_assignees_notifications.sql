-- Tâches multi-agents + notifications

CREATE TABLE IF NOT EXISTS `t_fin_plan_task_assignees` (
  `task_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  PRIMARY KEY (`task_id`, `user_id`),
  INDEX `idx_fin_ta_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `t_fin_plan_task_assignees` (`task_id`, `user_id`)
SELECT t.`id`, t.`assignee_id`
FROM `t_fin_plan_tasks` t
LEFT JOIN `t_fin_plan_task_assignees` a ON a.`task_id` = t.`id`
WHERE t.`assignee_id` > 0 AND a.`task_id` IS NULL;

CREATE TABLE IF NOT EXISTS `t_admin_notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `type` VARCHAR(40) NOT NULL,
  `title` VARCHAR(190) NOT NULL,
  `body` TEXT NULL,
  `link` VARCHAR(255) NULL DEFAULT NULL,
  `related_type` VARCHAR(40) NULL DEFAULT NULL,
  `related_id` INT NULL DEFAULT NULL,
  `alert_date` DATE NULL DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_notif_user` (`user_id`, `is_read`, `created_at`),
  UNIQUE KEY `uq_notif_once` (`user_id`, `type`, `related_id`, `alert_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
