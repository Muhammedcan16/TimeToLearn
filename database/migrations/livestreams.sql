-- Herkese açık canlı yayınlar (ücretli / ücretsiz)
CREATE TABLE IF NOT EXISTS `livestreams` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `summary` VARCHAR(500) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `cover_image` VARCHAR(255) DEFAULT NULL,
  `instructor_name` VARCHAR(120) DEFAULT NULL,
  `stream_url` VARCHAR(500) DEFAULT NULL,
  `recording_url` VARCHAR(500) DEFAULT NULL,
  `is_free` TINYINT(1) NOT NULL DEFAULT 1,
  `price` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'TL',
  `status` ENUM('draft','scheduled','live','ended') NOT NULL DEFAULT 'scheduled',
  `starts_at` DATETIME DEFAULT NULL,
  `ends_at` DATETIME DEFAULT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_livestreams_slug` (`slug`),
  KEY `idx_livestreams_pub` (`is_published`, `status`, `starts_at`),
  CONSTRAINT `fk_livestreams_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
