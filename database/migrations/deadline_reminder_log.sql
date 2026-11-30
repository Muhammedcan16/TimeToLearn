-- Ödev / sınav süre uyarıları (eşik başına bir kez)
-- Mevcut veritabanına bir kez uygulayın.

CREATE TABLE IF NOT EXISTS `deadline_reminder_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `subject_type` VARCHAR(20) NOT NULL,
  `subject_id` BIGINT UNSIGNED NOT NULL,
  `threshold_minutes` SMALLINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_deadline_reminder` (`user_id`, `subject_type`, `subject_id`, `threshold_minutes`),
  KEY `idx_deadline_user` (`user_id`),
  CONSTRAINT `fk_deadline_reminder_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
