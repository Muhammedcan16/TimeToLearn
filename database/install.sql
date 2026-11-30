-- =============================================================================
-- TimeToLearn — Tam kurulum betiği (MySQL 8 / MariaDB 10.4+)
-- =============================================================================
-- Kullanım:
--   1) phpMyAdmin'de Import ile bu dosyayı içe aktarın
--      veya: mysql -u root -p < database/install.sql
--   2) Charset: utf8mb4  /  Collation: utf8mb4_unicode_ci
--   3) Bu dosya tek seferlik tam kurulumu içerir (tablolar + demo seed)
--   4) Sonraki şema değişiklikleri için ayrı migration SQL dosyaları eklenir
--
-- Demo hesaplar (yalnızca hash; password_hint NULL — düz şifre saklanmaz):
--   ogrenci@timetolearn.com  / ogrenci123   (student)
--   ogretmen@timetolearn.com / ogretmen123  (teacher)
--   admin@timetolearn.com    / admin123     (admin)
--   destek@timetolearn.com   / destek123    (support)
-- Production’da bu hesapları silin veya şifreleri değiştirin.
-- =============================================================================

SET NAMES utf8mb4;
SET time_zone = '+03:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `timetolearn`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `timetolearn`;

-- ---------------------------------------------------------------------------
-- DROP (child → parent)
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `exam_attempt_answers`;
DROP TABLE IF EXISTS `exam_attempts`;
DROP TABLE IF EXISTS `exam_questions`;
DROP TABLE IF EXISTS `exam_assignees`;
DROP TABLE IF EXISTS `exams`;
DROP TABLE IF EXISTS `assignment_submissions`;
DROP TABLE IF EXISTS `assignment_assignees`;
DROP TABLE IF EXISTS `assignments`;
DROP TABLE IF EXISTS `session_attendance`;
DROP TABLE IF EXISTS `live_sessions`;
DROP TABLE IF EXISTS `instructor_meetings`;
DROP TABLE IF EXISTS `coupon_courses`;
DROP TABLE IF EXISTS `coupons`;
DROP TABLE IF EXISTS `course_curriculum_items`;
DROP TABLE IF EXISTS `course_curriculum_weeks`;
DROP TABLE IF EXISTS `course_lesson_slots`;
DROP TABLE IF EXISTS `course_modules`;
DROP TABLE IF EXISTS `course_outcomes`;
DROP TABLE IF EXISTS `accounting_entries`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `enrollments`;
DROP TABLE IF EXISTS `certificates`;
DROP TABLE IF EXISTS `certificate_requests`;
DROP TABLE IF EXISTS `teacher_messages`;
DROP TABLE IF EXISTS `chat_messages`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `guest_chat_messages`;
DROP TABLE IF EXISTS `guest_chat_sessions`;
DROP TABLE IF EXISTS `support_presence`;
DROP TABLE IF EXISTS `appointments`;
DROP TABLE IF EXISTS `appointment_blocked_dates`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `kesitler`;
DROP TABLE IF EXISTS `livestreams`;
DROP TABLE IF EXISTS `testimonials`;
DROP TABLE IF EXISTS `partner_logos`;
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `courses`;
DROP TABLE IF EXISTS `instructors`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

-- ---------------------------------------------------------------------------
-- Kullanıcılar
-- ---------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(32) DEFAULT NULL,
  `city` VARCHAR(40) DEFAULT NULL,
  `tc_kimlik` VARCHAR(11) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `password_hint` VARCHAR(255) DEFAULT NULL,
  `role` ENUM('student','teacher','admin','support') NOT NULL DEFAULT 'student',
  `status` ENUM('pending','active','inactive','banned') NOT NULL DEFAULT 'active',
  `avatar` VARCHAR(255) DEFAULT NULL,
  `signature_path` VARCHAR(255) DEFAULT NULL,
  `email_verified_at` DATETIME DEFAULT NULL,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Kategoriler
-- ---------------------------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `icon` VARCHAR(16) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Eğitmenler
-- ---------------------------------------------------------------------------
CREATE TABLE `instructors` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED DEFAULT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `specialty` VARCHAR(120) NOT NULL,
  `bio` TEXT DEFAULT NULL,
  `experience` VARCHAR(40) DEFAULT NULL,
  `rating` DECIMAL(2,1) NOT NULL DEFAULT 5.0,
  `initials` VARCHAR(4) DEFAULT NULL,
  `color` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `image` VARCHAR(255) DEFAULT NULL,
  `courses_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `students_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_instructors_slug` (`slug`),
  UNIQUE KEY `uq_instructors_user` (`user_id`),
  CONSTRAINT `fk_instructors_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Kurslar
-- ---------------------------------------------------------------------------
CREATE TABLE `courses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `instructor_id` INT UNSIGNED DEFAULT NULL,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `level` VARCHAR(40) DEFAULT 'Başlangıç',
  `format` VARCHAR(60) DEFAULT 'Canlı grup',
  `duration_label` VARCHAR(40) DEFAULT NULL COMMENT 'örn: 10 hafta',
  `weeks_count` SMALLINT UNSIGNED NOT NULL DEFAULT 8,
  `start_date` DATE DEFAULT NULL,
  `lessons_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `schedule_text` VARCHAR(120) DEFAULT NULL,
  `icon` VARCHAR(16) DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `price` INT UNSIGNED DEFAULT NULL COMMENT 'TL, opsiyonel',
  `teacher_lesson_rate` INT UNSIGNED DEFAULT NULL COMMENT 'Öğretmene 45 dk ders birimi ücreti (TL)',
  `featured` TINYINT(1) NOT NULL DEFAULT 0,
  `has_internship` TINYINT(1) NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `approval_status` ENUM('draft','pending','approved','rejected') NOT NULL DEFAULT 'draft',
  `submitted_at` DATETIME DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  `reviewed_by` BIGINT UNSIGNED DEFAULT NULL,
  `review_note` TEXT DEFAULT NULL,
  `students_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_courses_slug` (`slug`),
  KEY `idx_courses_featured` (`featured`),
  KEY `idx_courses_published` (`is_published`),
  KEY `idx_courses_approval` (`approval_status`),
  KEY `idx_courses_created_by` (`created_by`),
  CONSTRAINT `fk_courses_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_courses_instructor`
    FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_courses_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `course_modules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_course_modules_course` (`course_id`),
  CONSTRAINT `fk_course_modules_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `course_outcomes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `text` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_course_outcomes_course` (`course_id`),
  CONSTRAINT `fk_course_outcomes_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `course_lesson_slots` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `weekday` TINYINT UNSIGNED NOT NULL COMMENT '1=Pzt … 7=Paz',
  `start_time` TIME NOT NULL,
  `end_time` TIME DEFAULT NULL,
  `label` VARCHAR(80) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_cls_course` (`course_id`),
  CONSTRAINT `fk_cls_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `course_curriculum_weeks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `week_number` SMALLINT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `topics` TEXT DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ccw_course_week` (`course_id`, `week_number`),
  CONSTRAINT `fk_ccw_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `course_curriculum_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `week_number` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `item_type` ENUM('lesson','homework','project','exam') NOT NULL DEFAULT 'lesson',
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `scheduled_at` DATETIME DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cci_course_week` (`course_id`, `week_number`),
  KEY `idx_cci_type` (`item_type`),
  CONSTRAINT `fk_cci_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Kayıtlar / canlı ders / katılım
-- ---------------------------------------------------------------------------
CREATE TABLE `enrollments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `status` ENUM('pending','active','completed','cancelled') NOT NULL DEFAULT 'pending',
  `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `enrolled_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at` DATETIME DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_enrollment_user_course` (`user_id`, `course_id`),
  KEY `idx_enrollments_status` (`status`),
  CONSTRAINT `fk_enrollments_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_enrollments_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED DEFAULT NULL,
  `enrollment_id` BIGINT UNSIGNED DEFAULT NULL,
  `amount` INT UNSIGNED NOT NULL DEFAULT 0,
  `currency` CHAR(3) NOT NULL DEFAULT 'TRY',
  `status` ENUM('pending','paid','partial','refunded','cancelled') NOT NULL DEFAULT 'pending',
  `method` VARCHAR(40) DEFAULT NULL,
  `paid_at` DATETIME DEFAULT NULL,
  `due_at` DATE DEFAULT NULL,
  `reference` VARCHAR(120) DEFAULT NULL,
  `gateway` VARCHAR(40) DEFAULT NULL,
  `gateway_order_id` VARCHAR(64) DEFAULT NULL,
  `gateway_payment_id` VARCHAR(120) DEFAULT NULL,
  `gateway_status` VARCHAR(40) DEFAULT NULL,
  `gateway_payload` TEXT DEFAULT NULL,
  `note` TEXT DEFAULT NULL,
  `coupon_id` INT UNSIGNED DEFAULT NULL,
  `coupon_code` VARCHAR(64) DEFAULT NULL,
  `discount_amount` INT UNSIGNED NOT NULL DEFAULT 0,
  `original_amount` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_payments_user` (`user_id`),
  KEY `idx_payments_course` (`course_id`),
  KEY `idx_payments_status` (`status`),
  KEY `idx_payments_coupon` (`coupon_id`),
  UNIQUE KEY `uq_payments_gateway_order` (`gateway_order_id`),
  KEY `idx_payments_gateway` (`gateway`),
  CONSTRAINT `fk_payments_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_enrollment`
    FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `coupons` (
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

CREATE TABLE `coupon_courses` (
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

CREATE TABLE `accounting_entries` (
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

CREATE TABLE `live_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `instructor_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(200) NOT NULL,
  `starts_at` DATETIME NOT NULL,
  `ends_at` DATETIME DEFAULT NULL,
  `meeting_url` VARCHAR(500) DEFAULT NULL,
  `recording_url` VARCHAR(500) DEFAULT NULL,
  `status` ENUM('scheduled','live','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_live_sessions_starts` (`starts_at`),
  KEY `idx_live_sessions_status` (`status`),
  CONSTRAINT `fk_live_sessions_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_live_sessions_instructor`
    FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `session_attendance` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `joined_at` DATETIME DEFAULT NULL,
  `left_at` DATETIME DEFAULT NULL,
  `duration_seconds` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attendance_session_user` (`session_id`, `user_id`),
  CONSTRAINT `fk_attendance_session`
    FOREIGN KEY (`session_id`) REFERENCES `live_sessions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attendance_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Sertifikalar
-- ---------------------------------------------------------------------------
CREATE TABLE `certificates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `code` VARCHAR(40) NOT NULL,
  `recipient_name` VARCHAR(160) DEFAULT NULL,
  `tc_kimlik` VARCHAR(11) DEFAULT NULL,
  `issued_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `delivered_at` DATETIME DEFAULT NULL,
  `pdf_path` VARCHAR(255) DEFAULT NULL,
  `html_path` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_certificates_code` (`code`),
  UNIQUE KEY `uq_certificates_user_course` (`user_id`, `course_id`),
  CONSTRAINT `fk_certificates_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_certificates_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `certificate_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `note` TEXT DEFAULT NULL,
  `teacher_note` TEXT DEFAULT NULL,
  `requested_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_at` DATETIME DEFAULT NULL,
  `reviewed_by` BIGINT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cert_request_user_course_pending` (`user_id`, `course_id`, `status`),
  KEY `idx_cert_req_course` (`course_id`),
  CONSTRAINT `fk_cert_req_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cert_req_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cert_req_reviewer`
    FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `teacher_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `instructor_id` INT UNSIGNED NOT NULL,
  `student_user_id` BIGINT UNSIGNED DEFAULT NULL,
  `course_id` INT UNSIGNED DEFAULT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `body` TEXT NOT NULL,
  `sender_role` ENUM('student','teacher','admin') NOT NULL,
  `parent_id` BIGINT UNSIGNED DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tm_instructor` (`instructor_id`),
  KEY `idx_tm_student` (`student_user_id`),
  CONSTRAINT `fk_tm_instructor`
    FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tm_student`
    FOREIGN KEY (`student_user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tm_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Randevular
-- ---------------------------------------------------------------------------
CREATE TABLE `appointments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(32) NOT NULL,
  `type` ENUM('ogrenci','veli') NOT NULL DEFAULT 'ogrenci',
  `appointment_date` DATE NOT NULL,
  `appointment_time` TIME NOT NULL,
  `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  `note` TEXT DEFAULT NULL,
  `status` ENUM('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
  `source` VARCHAR(40) NOT NULL DEFAULT 'website',
  `assigned_admin_id` BIGINT UNSIGNED DEFAULT NULL,
  `assigned_unit` VARCHAR(40) DEFAULT NULL,
  `meeting_link` VARCHAR(500) DEFAULT NULL,
  `participants` JSON DEFAULT NULL,
  `internal_note` TEXT DEFAULT NULL,
  `contact_log` JSON DEFAULT NULL,
  `link_sent_at` DATETIME DEFAULT NULL,
  `handled_by_name` VARCHAR(120) DEFAULT NULL,
  `handled_by_id` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_appointments_slot` (`appointment_date`, `appointment_time`),
  KEY `idx_appointments_status` (`status`),
  KEY `idx_appointments_email` (`email`),
  CONSTRAINT `fk_appointments_admin`
    FOREIGN KEY (`assigned_admin_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_appointments_handled_by`
    FOREIGN KEY (`handled_by_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `appointment_blocked_dates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `blocked_date` DATE NOT NULL,
  `reason` VARCHAR(200) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_blocked_date` (`blocked_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- İletişim / kesitler / ayarlar
-- ---------------------------------------------------------------------------
CREATE TABLE `contact_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(32) DEFAULT NULL,
  `interest` VARCHAR(80) DEFAULT NULL,
  `message` TEXT DEFAULT NULL,
  `status` ENUM('new','read','replied','archived') NOT NULL DEFAULT 'new',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `kesitler` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `instructor_name` VARCHAR(120) DEFAULT NULL,
  `category_name` VARCHAR(100) DEFAULT NULL,
  `duration_label` VARCHAR(20) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `video` VARCHAR(255) DEFAULT NULL COMMENT 'YouTube ID veya video yolu',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kesitler_slug` (`slug`),
  CONSTRAINT `fk_kesitler_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `livestreams` (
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

CREATE TABLE `partner_logos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `url` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_partner_logos_active` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `testimonials` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `role` VARCHAR(160) NOT NULL DEFAULT '',
  `text` VARCHAR(1000) NOT NULL,
  `initials` VARCHAR(8) NOT NULL DEFAULT '',
  `color` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_testimonials_active` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_resets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(190) NOT NULL,
  `token` VARCHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_password_resets_token` (`token`),
  KEY `idx_password_resets_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Ödevler / sınavlar
-- ---------------------------------------------------------------------------
CREATE TABLE `assignments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `starts_at` DATETIME DEFAULT NULL,
  `due_at` DATETIME DEFAULT NULL,
  `max_score` SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_assignments_course` (`course_id`),
  CONSTRAINT `fk_assignments_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `assignment_assignees` (
  `assignment_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`assignment_id`, `user_id`),
  KEY `idx_assignment_assignees_user` (`user_id`),
  CONSTRAINT `fk_assignment_assignees_assignment`
    FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_assignment_assignees_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `assignment_submissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `assignment_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `original_name` VARCHAR(255) DEFAULT NULL,
  `note` TEXT DEFAULT NULL,
  `status` ENUM('draft','submitted','graded','returned') NOT NULL DEFAULT 'submitted',
  `score` SMALLINT UNSIGNED DEFAULT NULL,
  `feedback` TEXT DEFAULT NULL,
  `submitted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `graded_at` DATETIME DEFAULT NULL,
  `resubmit_allowed` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = öğretmen yeniden yüklemeye izin verdi',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_submission_assignment_user` (`assignment_id`, `user_id`),
  CONSTRAINT `fk_submissions_assignment`
    FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_submissions_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `exams` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 45,
  `starts_at` DATETIME DEFAULT NULL,
  `ends_at` DATETIME DEFAULT NULL,
  `status` ENUM('draft','open','closed') NOT NULL DEFAULT 'open',
  `pass_score` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_exams_course` (`course_id`),
  CONSTRAINT `fk_exams_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `exam_assignees` (
  `exam_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`exam_id`, `user_id`),
  KEY `idx_exam_assignees_user` (`user_id`),
  CONSTRAINT `fk_exam_assignees_exam`
    FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_exam_assignees_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `exam_questions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `exam_id` BIGINT UNSIGNED NOT NULL,
  `question` TEXT NOT NULL,
  `question_type` ENUM('mcq','fill','code') NOT NULL DEFAULT 'mcq',
  `option_a` VARCHAR(255) DEFAULT NULL,
  `option_b` VARCHAR(255) DEFAULT NULL,
  `option_c` VARCHAR(255) DEFAULT NULL,
  `option_d` VARCHAR(255) DEFAULT NULL,
  `correct_option` ENUM('a','b','c','d') DEFAULT NULL,
  `answer_key` TEXT DEFAULT NULL,
  `input_hint` VARCHAR(255) DEFAULT NULL,
  `points` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `time_seconds` SMALLINT UNSIGNED NOT NULL DEFAULT 90,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_exam_questions_exam` (`exam_id`),
  CONSTRAINT `fk_exam_questions_exam`
    FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `exam_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `exam_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `status` ENUM('in_progress','submitted','graded') NOT NULL DEFAULT 'submitted',
  `current_index` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `question_order` JSON DEFAULT NULL COMMENT 'Öğrenciye özel soru id sırası',
  `answers_json` JSON DEFAULT NULL,
  `score` SMALLINT UNSIGNED DEFAULT NULL,
  `max_score` SMALLINT UNSIGNED DEFAULT NULL,
  `passed` TINYINT(1) DEFAULT NULL,
  `pending_review` TINYINT(1) NOT NULL DEFAULT 0,
  `result_visible` TINYINT(1) NOT NULL DEFAULT 0,
  `retake_allowed` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = öğretmen tekrar denemeye izin verdi',
  `feedback` TEXT DEFAULT NULL,
  `started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `submitted_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_exam_attempts_user` (`user_id`),
  CONSTRAINT `fk_exam_attempts_exam`
    FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_exam_attempts_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `exam_attempt_answers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_id` BIGINT UNSIGNED NOT NULL,
  `question_id` BIGINT UNSIGNED NOT NULL,
  `selected_option` ENUM('a','b','c','d') DEFAULT NULL,
  `answer_text` MEDIUMTEXT DEFAULT NULL,
  `is_correct` TINYINT(1) DEFAULT NULL,
  `points_awarded` SMALLINT UNSIGNED DEFAULT NULL,
  `timed_out` TINYINT(1) NOT NULL DEFAULT 0,
  `answered_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attempt_question` (`attempt_id`, `question_id`),
  KEY `idx_eaa_question` (`question_id`),
  CONSTRAINT `fk_eaa_attempt`
    FOREIGN KEY (`attempt_id`) REFERENCES `exam_attempts` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_eaa_question`
    FOREIGN KEY (`question_id`) REFERENCES `exam_questions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `instructor_meetings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED DEFAULT NULL,
  `instructor_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `meeting_url` VARCHAR(500) DEFAULT NULL,
  `scheduled_at` DATETIME NOT NULL,
  `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  `status` ENUM('scheduled','live','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_meetings_scheduled` (`scheduled_at`),
  CONSTRAINT `fk_meetings_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_meetings_instructor`
    FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Destek sohbeti
-- ---------------------------------------------------------------------------
CREATE TABLE `chat_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `thread_key` VARCHAR(40) NOT NULL,
  `from_user_id` BIGINT UNSIGNED NOT NULL,
  `to_user_id` BIGINT UNSIGNED NOT NULL,
  `body` TEXT NOT NULL,
  `attachment_path` VARCHAR(255) DEFAULT NULL,
  `attachment_name` VARCHAR(255) DEFAULT NULL,
  `attachment_mime` VARCHAR(120) DEFAULT NULL,
  `attachment_size` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_chat_thread` (`thread_key`),
  KEY `idx_chat_to_user` (`to_user_id`),
  CONSTRAINT `fk_chat_from_user`
    FOREIGN KEY (`from_user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_chat_to_user`
    FOREIGN KEY (`to_user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Panel bildirimleri
-- ---------------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `type` VARCHAR(40) NOT NULL DEFAULT 'info',
  `title` VARCHAR(200) NOT NULL,
  `body` VARCHAR(1000) DEFAULT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `read_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_unread` (`user_id`, `read_at`, `id`),
  CONSTRAINT `fk_notifications_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Ödev / sınav süre uyarı logu (eşik başına bir kez)
-- ---------------------------------------------------------------------------
CREATE TABLE `deadline_reminder_log` (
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

-- ---------------------------------------------------------------------------
-- Ziyaretçi canlı sohbet (site widget ↔ müşteri temsilcisi)
-- ---------------------------------------------------------------------------
CREATE TABLE `support_presence` (
  `user_id` BIGINT UNSIGNED NOT NULL,
  `last_seen_at` DATETIME NOT NULL,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_support_presence_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `guest_chat_sessions` (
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

CREATE TABLE `guest_chat_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `sender` ENUM('visitor','agent') NOT NULL,
  `agent_user_id` BIGINT UNSIGNED DEFAULT NULL,
  `body` TEXT NOT NULL,
  `attachment_path` VARCHAR(255) DEFAULT NULL,
  `attachment_name` VARCHAR(255) DEFAULT NULL,
  `attachment_mime` VARCHAR(120) DEFAULT NULL,
  `attachment_size` INT UNSIGNED DEFAULT NULL,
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

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- SEED VERİ
-- =============================================================================

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `tc_kimlik`, `password_hash`, `password_hint`, `role`, `status`, `email_verified_at`) VALUES
(1, 'Ayşe Öğrenci', 'ogrenci@timetolearn.com', NULL, '12345678901', '$2y$12$0BmplBVEnr8iYIkN3Wd7DuRv4h8ggGwksoDpeIPx4SYQ3WmS6cTSa', NULL, 'student', 'active', NOW()),
(2, 'Mehmet Eğitmen', 'ogretmen@timetolearn.com', NULL, NULL, '$2y$12$UO5f3ab2cuuA7wSUchlk/u3Lzl8LGMMQVCHN3d/2m0TfQnQt1VOVq', NULL, 'teacher', 'active', NOW()),
(3, 'Yönetici', 'admin@timetolearn.com', NULL, NULL, '$2y$12$tNZl3ku52hlTzs2/dil7LupJpUpjHisW3ZcQoblQ9yinTx31P./9i', NULL, 'admin', 'active', NOW()),
(4, 'Destek Temsilcisi', 'destek@timetolearn.com', NULL, NULL, '$2y$12$2QyBwqlKq5/obFmdUKT2LuHMimADdZivTcor1eGOGnwc9PGq2Mtpa', NULL, 'support', 'active', NOW());

INSERT INTO `categories` (`id`, `name`, `slug`, `icon`, `sort_order`) VALUES
(1, 'Web Geliştirme', 'web-gelistirme', '💻', 1),
(2, 'Veri Bilimi', 'veri-bilimi', '📊', 2),
(3, 'Dijital Pazarlama', 'dijital-pazarlama', '📱', 3),
(4, 'UI/UX Tasarım', 'ui-ux-tasarim', '🎨', 4),
(5, 'Yabancı Dil', 'yabanci-dil', '🌍', 5);

INSERT INTO `instructors` (`id`, `user_id`, `slug`, `name`, `specialty`, `bio`, `experience`, `rating`, `initials`, `color`, `courses_count`, `students_count`) VALUES
(1, 2, 'mehmet-egitmen', 'Mehmet Eğitmen', 'Web Geliştirme', 'Canlı web geliştirme eğitimleri verir.', '10 yıl', 4.9, 'ME', 1, 1, 0);

INSERT INTO `courses` (
  `id`, `category_id`, `instructor_id`, `slug`, `title`, `description`, `level`, `format`,
  `duration_label`, `weeks_count`, `start_date`, `lessons_count`, `schedule_text`, `icon`, `featured`, `is_published`, `students_count`
) VALUES
(1, 1, 1, 'web-gelistirme-101', 'Web Geliştirme 101',
 'HTML, CSS ve JavaScript temellerinden başlayarak modern web siteleri geliştirmeyi öğrenin.',
 'Başlangıç', 'Canlı grup', '8 hafta', 8, CURDATE(), 20, 'Salı & Perşembe · 19:00–19:45', '💻', 1, 1, 0),
(2, 1, 1, 'react-ile-uygulama', 'React ile Uygulama',
 'Modern React ekosistemiyle gerçek uygulamalar geliştirin. Hook’lar, state yönetimi ve bileşen mimarisi.',
 'Orta', 'Canlı grup', '8 hafta', 8, NULL, 16, 'Çarşamba & Cuma · 19:00', '⚛️', 1, 1, 248),
(3, 2, 1, 'python-veri-analizi', 'Python ile Veri Analizi',
 'Python, Pandas ve görselleştirme araçlarıyla veriyi okuyun, temizleyin ve anlamlı içgörülere dönüştürün.',
 'Başlangıç', 'Canlı grup', '12 hafta', 12, NULL, 24, 'Pazartesi & Çarşamba · 20:00', '📊', 1, 1, 195),
(4, 4, 1, 'ui-ux-temelleri', 'UI/UX Tasarım Temelleri',
 'Kullanıcı odaklı arayüz tasarımı, wireframe ve prototipleme ile ürün deneyimini güçlendirin.',
 'Başlangıç', 'Canlı grup', '6 hafta', 6, NULL, 12, 'Cumartesi · 11:00', '🎨', 1, 1, 162),
(5, 3, 1, 'dijital-pazarlama-101', 'Dijital Pazarlama 101',
 'Sosyal medya, içerik ve performans reklamlarıyla markanı büyütmeyi öğren.',
 'Başlangıç', 'Canlı grup', '8 hafta', 8, NULL, 14, 'Salı · 20:00', '📣', 0, 1, 140);

INSERT INTO `course_modules` (`course_id`, `title`, `sort_order`) VALUES
(1, 'HTML & CSS Temelleri', 1),
(1, 'JavaScript Giriş', 2),
(1, 'Responsive Tasarım', 3),
(1, 'Mini Proje', 4);

INSERT INTO `course_outcomes` (`course_id`, `text`, `sort_order`) VALUES
(1, 'HTML & CSS ile responsive sayfalar oluşturma', 1),
(1, 'JavaScript ile etkileşimli arayüzler', 2),
(1, 'Kurs sonunda canlı yayında bir mini site', 3);

INSERT INTO `course_lesson_slots` (`course_id`, `weekday`, `start_time`, `end_time`, `label`, `sort_order`) VALUES
(1, 2, '19:00:00', '19:45:00', 'Canlı ders', 1),
(1, 4, '19:00:00', '19:45:00', 'Canlı ders', 2);

INSERT INTO `course_curriculum_weeks` (`course_id`, `week_number`, `title`, `topics`) VALUES
(1, 1, 'HTML & CSS Temelleri', 'Semantik HTML, flexbox, temel layout'),
(1, 2, 'JavaScript Giriş', 'Değişkenler, DOM, olaylar'),
(1, 3, 'Responsive Tasarım', 'Media query, mobil-önce yaklaşım'),
(1, 4, 'Mini Proje', 'Tek sayfalık tanıtım sitesi');

INSERT INTO `course_curriculum_items`
  (`course_id`, `week_number`, `item_type`, `title`, `description`, `scheduled_at`, `sort_order`) VALUES
(1, 2, 'homework', 'HTML/CSS Alıştırma', 'İlk sayfa taslağını yükleyin', DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 23 HOUR, 1),
(1, 4, 'project', 'Mini Site Prototipi', 'ZIP olarak teslim', DATE_ADD(CURDATE(), INTERVAL 28 DAY) + INTERVAL 23 HOUR, 1),
(1, 4, 'exam', 'Web Temelleri Ara Sınavı', 'Çevrimiçi sınav penceresi', DATE_ADD(CURDATE(), INTERVAL 25 DAY) + INTERVAL 19 HOUR, 2);

INSERT INTO `enrollments` (`user_id`, `course_id`, `status`, `progress_percent`, `enrolled_at`) VALUES
(1, 1, 'active', 42, NOW());

INSERT INTO `live_sessions` (`course_id`, `instructor_id`, `title`, `starts_at`, `ends_at`, `meeting_url`, `status`) VALUES
(1, 1, 'Canlı Ders: HTML & CSS Tekrarı', DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 1 DAY) + INTERVAL 45 MINUTE, 'https://meet.timetolearn.com/demo-sinif', 'scheduled'),
(1, 1, 'Canlı Ders: JavaScript DOM', DATE_ADD(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 2 DAY) + INTERVAL 45 MINUTE, 'https://meet.timetolearn.com/js-dom', 'scheduled'),
(2, 1, 'Canlı Ders: React Hooks', DATE_ADD(NOW(), INTERVAL 3 DAY), DATE_ADD(NOW(), INTERVAL 3 DAY) + INTERVAL 45 MINUTE, 'https://meet.timetolearn.com/react-hooks', 'scheduled');

INSERT INTO `instructor_meetings` (`course_id`, `instructor_id`, `title`, `meeting_url`, `scheduled_at`, `duration_minutes`, `status`, `notes`) VALUES
(1, 1, 'Birebir soru-cevap', 'https://meet.timetolearn.com/demo-gorusme', DATE_ADD(NOW(), INTERVAL 2 DAY), 30, 'scheduled', 'Ödev ve proje sorularınız için');

INSERT INTO `assignments` (`course_id`, `title`, `description`, `due_at`, `max_score`) VALUES
(1, 'Mini Site Prototipi', 'HTML/CSS ile tek sayfalık bir tanıtım sitesi hazırlayın ve ZIP olarak yükleyin.', DATE_ADD(NOW(), INTERVAL 7 DAY), 100);

INSERT INTO `exams` (`id`, `course_id`, `title`, `description`, `duration_minutes`, `starts_at`, `ends_at`, `status`, `pass_score`) VALUES
(1, 1, 'Web Temelleri Ara Sınavı', 'HTML, CSS ve JavaScript temel kavramları', 30, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 14 DAY), 'open', 60);

INSERT INTO `exam_questions`
  (`exam_id`, `question`, `question_type`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `answer_key`, `input_hint`, `points`, `time_seconds`, `sort_order`) VALUES
(1, 'HTML’de bir bağlantı hangi etiketle oluşturulur?', 'mcq', '<link>', '<a>', '<href>', '<url>', 'b', NULL, NULL, 25, 60, 1),
(1, 'CSS’te metin rengini hangi özellik belirler?', 'mcq', 'font-size', 'background', 'color', 'margin', 'c', NULL, NULL, 25, 60, 2),
(1, 'JavaScript’te değişken tanımlamak için hangisi kullanılır?', 'mcq', 'var / let / const', 'define', 'dim', 'set', 'a', NULL, NULL, 25, 75, 3),
(1, 'Responsive tasarımda genişlik birimi olarak hangisi sık kullanılır?', 'mcq', 'cm', '% / rem / vw', 'kg', 'dpi', 'b', NULL, NULL, 25, 75, 4),
(1, 'HTML’de en büyük başlık etiketi nedir? (ör. h1)', 'fill', NULL, NULL, NULL, NULL, NULL, 'h1|<h1>|H1', 'Etiket adını yazın', 20, 45, 5),
(1, 'JavaScript ile konsola "Merhaba" yazdıran tek satırlık kodu yazın.', 'code', NULL, NULL, NULL, NULL, NULL, NULL, 'console.log(...)', 25, 120, 6);

INSERT INTO `certificate_requests` (`user_id`, `course_id`, `status`, `note`, `requested_at`) VALUES
(1, 1, 'pending', 'Kurs ilerlemem %65, sınavı tamamladım. Sertifika için başvuruyorum.', NOW());

INSERT INTO `teacher_messages`
  (`instructor_id`, `student_user_id`, `course_id`, `subject`, `body`, `sender_role`, `is_read`, `created_at`) VALUES
(1, 1, 1, 'Ödev hakkında soru',
 'Merhaba hocam, mini site ödevinde responsive kırılım noktalarını nasıl seçmeliyim?',
 'student', 0, NOW());

INSERT INTO `kesitler`
  (`id`, `course_id`, `title`, `slug`, `instructor_name`, `category_name`, `duration_label`, `description`, `video`, `sort_order`, `is_published`)
VALUES
(1, 2, 'React State Yönetimi', 'react-state-yonetimi', 'Mehmet Eğitmen', 'Web Geliştirme', '12 dk',
 'useState ve useEffect hook’larının canlı kodlama ile anlatımı.', 'dQw4w9WgXcQ', 1, 1),
(2, 3, 'Python ile Veri Analizi', 'python-veri-analizi-kesit', 'Mehmet Eğitmen', 'Veri Bilimi', '15 dk',
 'Pandas kütüphanesi ile gerçek veri seti üzerinde uygulama.', 'dQw4w9WgXcQ', 2, 1),
(3, 4, 'Figma ile Prototipleme', 'figma-prototipleme', 'Mehmet Eğitmen', 'UI/UX Tasarım', '10 dk',
 'Mobil uygulama arayüzü tasarımının adım adım oluşturulması.', 'dQw4w9WgXcQ', 3, 1),
(4, NULL, 'İngilizce Konuşma Pratiği', 'ingilizce-konusma', 'Selin Koç', 'Yabancı Dil', '8 dk',
 'Interaktif konuşma kulübünden canlı bir oturum kesiti.', 'dQw4w9WgXcQ', 4, 1),
(5, 5, 'Google Ads Kampanya Kurulumu', 'google-ads-kampanya', 'Mehmet Eğitmen', 'Dijital Pazarlama', '14 dk',
 'Arama ağı kampanyasının sıfırdan oluşturulması.', 'dQw4w9WgXcQ', 5, 1),
(6, 1, 'Laravel API Geliştirme', 'laravel-api', 'Mehmet Eğitmen', 'Web Geliştirme', '18 dk',
 'RESTful API endpoint’lerinin canlı kodlama ile geliştirilmesi.', 'dQw4w9WgXcQ', 6, 1);

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'TimeToLearn'),
('appointment_enabled', '1'),
('appointment_duration_minutes', '30'),
('appointment_timezone', 'Europe/Istanbul'),
('appointment_lookahead_days', '21'),
('company_brand_title', 'Yazılımxyz'),
('company_responsible', 'Muhammedcan ÖZCAN'),
('company_tax_no', '6700428938'),
('company_phone', '0546 179 90 60'),
('company_address', 'Esentepe mah Tuna cad sağlık(160) sok no1a nilüfer/bursa'),
('company_email', 'muhammedcan.ozc4n@gmail.com'),
('company_activity', '621000- Bilgisayar Programlama Faaliyetleri'),
('appointment_runtime', '{"enabled":true,"lookahead_days":21,"duration_minutes":30,"working_days":[1,2,3,4,5,6],"slot_times":["11:00","11:30","12:00","13:30","14:00","14:30","15:00","15:30","16:00","16:30","17:00"],"blocked_dates":[],"date_slots":{}}');

-- =============================================================================
-- Bitti
-- =============================================================================
