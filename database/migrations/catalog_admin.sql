-- Katalog yönetimi: kurs fiyatı + örnek kesitler
-- Mevcut veritabanına bir kez uygulayın (phpMyAdmin veya PDO).

-- Fiyat sütunu (yoksa ekleyin; zaten varsa hatayı yok sayın)
ALTER TABLE `courses`
  ADD COLUMN `price` INT UNSIGNED DEFAULT NULL COMMENT 'TL, opsiyonel' AFTER `image`;

INSERT INTO `kesitler`
  (`course_id`, `title`, `slug`, `instructor_name`, `category_name`, `duration_label`, `description`, `video`, `sort_order`, `is_published`)
SELECT * FROM (
  SELECT 2 AS course_id, 'React State Yönetimi' AS title, 'react-state-yonetimi' AS slug,
         'Mehmet Eğitmen' AS instructor_name, 'Web Geliştirme' AS category_name, '12 dk' AS duration_label,
         'useState ve useEffect hook’larının canlı kodlama ile anlatımı.' AS description,
         'dQw4w9WgXcQ' AS video, 1 AS sort_order, 1 AS is_published
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `kesitler` WHERE `slug` = 'react-state-yonetimi');

INSERT INTO `kesitler`
  (`course_id`, `title`, `slug`, `instructor_name`, `category_name`, `duration_label`, `description`, `video`, `sort_order`, `is_published`)
SELECT * FROM (
  SELECT 3, 'Python ile Veri Analizi', 'python-veri-analizi-kesit',
         'Mehmet Eğitmen', 'Veri Bilimi', '15 dk',
         'Pandas kütüphanesi ile gerçek veri seti üzerinde uygulama.',
         'dQw4w9WgXcQ', 2, 1
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `kesitler` WHERE `slug` = 'python-veri-analizi-kesit');

INSERT INTO `kesitler`
  (`course_id`, `title`, `slug`, `instructor_name`, `category_name`, `duration_label`, `description`, `video`, `sort_order`, `is_published`)
SELECT * FROM (
  SELECT 4, 'Figma ile Prototipleme', 'figma-prototipleme',
         'Mehmet Eğitmen', 'UI/UX Tasarım', '10 dk',
         'Mobil uygulama arayüzü tasarımının adım adım oluşturulması.',
         'dQw4w9WgXcQ', 3, 1
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `kesitler` WHERE `slug` = 'figma-prototipleme');

INSERT INTO `kesitler`
  (`course_id`, `title`, `slug`, `instructor_name`, `category_name`, `duration_label`, `description`, `video`, `sort_order`, `is_published`)
SELECT * FROM (
  SELECT NULL, 'İngilizce Konuşma Pratiği', 'ingilizce-konusma',
         'Selin Koç', 'Yabancı Dil', '8 dk',
         'Interaktif konuşma kulübünden canlı bir oturum kesiti.',
         'dQw4w9WgXcQ', 4, 1
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `kesitler` WHERE `slug` = 'ingilizce-konusma');

INSERT INTO `kesitler`
  (`course_id`, `title`, `slug`, `instructor_name`, `category_name`, `duration_label`, `description`, `video`, `sort_order`, `is_published`)
SELECT * FROM (
  SELECT 5, 'Google Ads Kampanya Kurulumu', 'google-ads-kampanya',
         'Mehmet Eğitmen', 'Dijital Pazarlama', '14 dk',
         'Arama ağı kampanyasının sıfırdan oluşturulması.',
         'dQw4w9WgXcQ', 5, 1
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `kesitler` WHERE `slug` = 'google-ads-kampanya');

INSERT INTO `kesitler`
  (`course_id`, `title`, `slug`, `instructor_name`, `category_name`, `duration_label`, `description`, `video`, `sort_order`, `is_published`)
SELECT * FROM (
  SELECT 1, 'Laravel API Geliştirme', 'laravel-api',
         'Mehmet Eğitmen', 'Web Geliştirme', '18 dk',
         'RESTful API endpoint’lerinin canlı kodlama ile geliştirilmesi.',
         'dQw4w9WgXcQ', 6, 1
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `kesitler` WHERE `slug` = 'laravel-api');
