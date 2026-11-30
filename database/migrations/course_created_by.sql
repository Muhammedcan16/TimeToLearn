-- Kursu oluşturan kullanıcı (öğretmen paneli listesi / sahiplik)
ALTER TABLE `courses`
  ADD COLUMN `created_by` BIGINT UNSIGNED DEFAULT NULL AFTER `instructor_id`,
  ADD KEY `idx_courses_created_by` (`created_by`),
  ADD CONSTRAINT `fk_courses_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE;
