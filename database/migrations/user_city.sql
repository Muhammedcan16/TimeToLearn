-- Öğrenci yaşadığı il
ALTER TABLE `users`
  ADD COLUMN `city` VARCHAR(40) DEFAULT NULL AFTER `phone`;
