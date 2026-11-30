-- Kurs bazlı öğretmen ders ücreti (TL)
-- Mevcut veritabanına bir kez uygulayın.

ALTER TABLE `courses`
  ADD COLUMN `teacher_lesson_rate` INT UNSIGNED DEFAULT NULL
  COMMENT 'Öğretmene 45 dk ders birimi ücreti (TL)'
  AFTER `price`;
