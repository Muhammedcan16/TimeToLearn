-- Sınav: öğrenciye özel karışık soru sırası
ALTER TABLE `exam_attempts`
  ADD COLUMN `question_order` JSON DEFAULT NULL COMMENT 'Öğrenciye özel soru id sırası' AFTER `current_index`;
