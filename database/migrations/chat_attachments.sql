-- Sohbet dosya ekleri
ALTER TABLE `chat_messages`
  ADD COLUMN `attachment_path` VARCHAR(255) DEFAULT NULL AFTER `body`,
  ADD COLUMN `attachment_name` VARCHAR(255) DEFAULT NULL AFTER `attachment_path`,
  ADD COLUMN `attachment_mime` VARCHAR(120) DEFAULT NULL AFTER `attachment_name`,
  ADD COLUMN `attachment_size` INT UNSIGNED DEFAULT NULL AFTER `attachment_mime`;

ALTER TABLE `guest_chat_messages`
  ADD COLUMN `attachment_path` VARCHAR(255) DEFAULT NULL AFTER `body`,
  ADD COLUMN `attachment_name` VARCHAR(255) DEFAULT NULL AFTER `attachment_path`,
  ADD COLUMN `attachment_mime` VARCHAR(120) DEFAULT NULL AFTER `attachment_name`,
  ADD COLUMN `attachment_size` INT UNSIGNED DEFAULT NULL AFTER `attachment_mime`;
