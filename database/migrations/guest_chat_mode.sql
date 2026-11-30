-- Eski guest_chat_sessions tablosuna mode ekler (sütun yoksa).
-- Duplicate column hatası alırsanız tablo zaten günceldir; yok sayın.

ALTER TABLE `guest_chat_sessions`
  ADD COLUMN `mode` ENUM('live','bot') NOT NULL DEFAULT 'live' AFTER `status`;
