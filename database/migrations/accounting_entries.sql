-- Genel muhasebe defteri (gelir / gider)
CREATE TABLE IF NOT EXISTS `accounting_entries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entry_type` ENUM('income','expense') NOT NULL,
  `category` ENUM(
    'student_fee',
    'teacher_payout',
    'support_payout',
    'other_income',
    'other_expense'
  ) NOT NULL,
  `amount` INT UNSIGNED NOT NULL DEFAULT 0,
  `currency` CHAR(3) NOT NULL DEFAULT 'TRY',
  `status` ENUM('pending','completed','cancelled') NOT NULL DEFAULT 'completed',
  `title` VARCHAR(200) NOT NULL,
  `party_user_id` BIGINT UNSIGNED DEFAULT NULL,
  `course_id` INT UNSIGNED DEFAULT NULL,
  `payment_id` BIGINT UNSIGNED DEFAULT NULL,
  `method` VARCHAR(40) DEFAULT NULL,
  `reference` VARCHAR(120) DEFAULT NULL,
  `note` TEXT DEFAULT NULL,
  `entry_date` DATE NOT NULL,
  `paid_at` DATETIME DEFAULT NULL,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_accounting_type` (`entry_type`),
  KEY `idx_accounting_category` (`category`),
  KEY `idx_accounting_status` (`status`),
  KEY `idx_accounting_date` (`entry_date`),
  KEY `idx_accounting_party` (`party_user_id`),
  UNIQUE KEY `uq_accounting_payment` (`payment_id`),
  CONSTRAINT `fk_accounting_party`
    FOREIGN KEY (`party_user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_accounting_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_accounting_payment`
    FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_accounting_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
