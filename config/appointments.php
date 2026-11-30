<?php

declare(strict_types=1);

/**
 * Ön görüşme randevu ayarları
 * İleride admin panelden yönetilecek.
 */

return [
    'enabled' => true,
    'title' => 'Ön Görüşme Randevusu',
    'subtitle' => 'Ücretsiz ön görüşme için uygun bir gün ve saat seçin. Danışmanlarımız sizinle programı netleştirsin.',
    'duration_minutes' => 30,
    'timezone' => 'Europe/Istanbul',
    'lookahead_days' => 21,
    'meeting_types' => [
        'ogrenci' => 'Öğrenci görüşmesi',
        'veli' => 'Veli görüşmesi',
    ],
    // 1 = Pazartesi … 7 = Pazar
    'working_days' => [1, 2, 3, 4, 5, 6],
    'slot_times' => [
        '11:00',
        '11:30',
        '12:00',
        '13:30',
        '14:00',
        '14:30',
        '15:00',
        '15:30',
        '16:00',
        '16:30',
        '17:00',
    ],
    // Admin panelden kapatılacak tarihler (Y-m-d)
    'blocked_dates' => [],

    // Müşteri hizmetleri birim yönlendirme seçenekleri
    'departments' => [
        'self' => 'Kendim katılacağım',
        'ogrenci_isleri' => 'Öğrenci İşleri',
        'egitim' => 'Eğitim Birimi',
        'muhasebe' => 'Muhasebe & Kayıt',
        'teknik' => 'Teknik Destek',
    ],
];
