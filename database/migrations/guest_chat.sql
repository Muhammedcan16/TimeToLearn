-- Site ziyaretçi canlı sohbeti (müşteri temsilcisi widget)
-- Mevcut veritabanına bir kez uygulayın (phpMyAdmin veya mysql CLI).

CREATE TABLE IF NOT EXISTS `support_presence` (
  `user_id` BIGINT UNSIGNED NOT NULL,
  `last_seen_at` DATETIME NOT NULL,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_support_presence_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `guest_chat_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `token` CHAR(64) NOT NULL,
  `visitor_name` VARCHAR(120) NOT NULL,
  `visitor_phone` VARCHAR(32) NOT NULL,
  `status` ENUM('open','closed') NOT NULL DEFAULT 'open',
  `mode` ENUM('live','bot') NOT NULL DEFAULT 'live',
  `assigned_agent_id` BIGINT UNSIGNED DEFAULT NULL,
  `last_message_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `closed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_guest_chat_token` (`token`),
  KEY `idx_guest_chat_status` (`status`, `last_message_at`),
  CONSTRAINT `fk_guest_chat_agent`
    FOREIGN KEY (`assigned_agent_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `guest_chat_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `sender` ENUM('visitor','agent') NOT NULL,
  `agent_user_id` BIGINT UNSIGNED DEFAULT NULL,
  `body` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_by_visitor_at` DATETIME DEFAULT NULL,
  `read_by_agent_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_guest_msg_session` (`session_id`, `id`),
  CONSTRAINT `fk_guest_msg_session`
    FOREIGN KEY (`session_id`) REFERENCES `guest_chat_sessions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_guest_msg_agent`
    FOREIGN KEY (`agent_user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
