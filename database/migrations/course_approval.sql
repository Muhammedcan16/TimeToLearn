-- Öğretmen kurs önerisi / yönetici onay süreci
-- Mevcut veritabanına bir kez uygulayın.

ALTER TABLE `courses`
  ADD COLUMN `approval_status` ENUM('draft','pending','approved','rejected') NOT NULL DEFAULT 'draft' AFTER `is_published`,
  ADD COLUMN `submitted_at` DATETIME DEFAULT NULL AFTER `approval_status`,
  ADD COLUMN `reviewed_at` DATETIME DEFAULT NULL AFTER `submitted_at`,
  ADD COLUMN `reviewed_by` BIGINT UNSIGNED DEFAULT NULL AFTER `reviewed_at`,
  ADD COLUMN `review_note` TEXT DEFAULT NULL AFTER `reviewed_by`,
  ADD KEY `idx_courses_approval` (`approval_status`);

-- Mevcut yayınlı kurslar onaylı kabul edilir
UPDATE `courses`
SET `approval_status` = 'approved'
WHERE `is_published` = 1;

UPDATE `courses`
SET `approval_status` = 'draft'
WHERE `is_published` = 0 AND (`approval_status` IS NULL OR `approval_status` = 'draft');
