-- Ödev başlangıç tarihi (bitiş mevcut due_at alanında kalır)
ALTER TABLE `assignments`
  ADD COLUMN `starts_at` DATETIME DEFAULT NULL AFTER `description`;
