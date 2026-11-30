-- Kullanıcı imza görseli (sertifika imzası)
ALTER TABLE `users`
  ADD COLUMN `signature_path` VARCHAR(255) DEFAULT NULL AFTER `avatar`;
