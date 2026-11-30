-- Kurs staj imkanı bayrağı
ALTER TABLE `courses`
  ADD COLUMN `has_internship` TINYINT(1) NOT NULL DEFAULT 0 AFTER `featured`;
