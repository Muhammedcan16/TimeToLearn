-- Kart ödeme gateway alanları (PayTR / mock)
-- Tek tek eklenir; mevcut kolon varsa atlanır (ensure_columns da çalışır).

ALTER TABLE `payments` ADD COLUMN `gateway` VARCHAR(40) DEFAULT NULL;
ALTER TABLE `payments` ADD COLUMN `gateway_order_id` VARCHAR(64) DEFAULT NULL;
ALTER TABLE `payments` ADD COLUMN `gateway_payment_id` VARCHAR(120) DEFAULT NULL;
ALTER TABLE `payments` ADD COLUMN `gateway_status` VARCHAR(40) DEFAULT NULL;
ALTER TABLE `payments` ADD COLUMN `gateway_payload` TEXT DEFAULT NULL;
ALTER TABLE `payments` ADD UNIQUE KEY `uq_payments_gateway_order` (`gateway_order_id`);
ALTER TABLE `payments` ADD KEY `idx_payments_gateway` (`gateway`);
