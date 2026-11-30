-- Ödeme bekleyen (site kaydı) öğrenci durumu
ALTER TABLE `users`
  MODIFY COLUMN `status` ENUM('pending','active','inactive','banned') NOT NULL DEFAULT 'active';

-- Daha önce site ödemesiyle oluşturulup aktif kalan, henüz kursu olmayan hesapları beklemeye al
UPDATE `users` u
SET u.`status` = 'pending'
WHERE u.`role` = 'student'
  AND u.`status` = 'active'
  AND EXISTS (
        SELECT 1 FROM `payments` p
        WHERE p.`user_id` = u.`id` AND p.`status` = 'pending'
  )
  AND NOT EXISTS (
        SELECT 1 FROM `enrollments` e
        WHERE e.`user_id` = u.`id` AND e.`status` IN ('active','completed')
  );
