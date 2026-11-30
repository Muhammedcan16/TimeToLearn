-- Ödev: notlandıktan sonra yeniden yükleme yalnızca öğretmen izniyle
ALTER TABLE `assignment_submissions`
  ADD COLUMN `resubmit_allowed` TINYINT(1) NOT NULL DEFAULT 0
  COMMENT '1 = öğretmen yeniden yüklemeye izin verdi'
  AFTER `graded_at`;
