-- Sınav: tamamlanan denemeden sonra tekrar giriş yalnızca öğretmen izniyle
ALTER TABLE `exam_attempts`
  ADD COLUMN `retake_allowed` TINYINT(1) NOT NULL DEFAULT 0
  COMMENT '1 = öğretmen tekrar denemeye izin verdi'
  AFTER `result_visible`;
