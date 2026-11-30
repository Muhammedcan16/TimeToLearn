-- Kuponlar: kod, yüzde/sabit indirim, kullanım limiti, kurs kapsamı
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(64) NOT NULL,
  `title` VARCHAR(190) DEFAULT NULL,
  `discount_type` ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  `discount_value` INT UNSIGNED NOT NULL DEFAULT 0,
  `max_uses` INT UNSIGNED DEFAULT NULL,
  `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `applies_to_all` TINYINT(1) NOT NULL DEFAULT 1,
  `starts_at` DATETIME DEFAULT NULL,
  `ends_at` DATETIME DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `note` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_coupons_code` (`code`),
  KEY `idx_coupons_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `coupon_courses` (
  `coupon_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`coupon_id`, `course_id`),
  KEY `idx_coupon_courses_course` (`course_id`),
  CONSTRAINT `fk_coupon_courses_coupon`
    FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_coupon_courses_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- payments: kupon izi (kolonlar yoksa eklenir — tekrar çalıştırmada hata verebilir)
ALTER TABLE `payments`
  ADD COLUMN `coupon_id` INT UNSIGNED DEFAULT NULL AFTER `note`,
  ADD COLUMN `coupon_code` VARCHAR(64) DEFAULT NULL AFTER `coupon_id`,
  ADD COLUMN `discount_amount` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `coupon_code`,
  ADD COLUMN `original_amount` INT UNSIGNED DEFAULT NULL AFTER `discount_amount`,
  ADD KEY `idx_payments_coupon` (`coupon_id`);
