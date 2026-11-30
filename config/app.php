<?php

declare(strict_types=1);

/**
 * TimeToLearn — Tanıtım sitesi yapılandırması
 */

return [
    'name' => 'TimeToLearn',
    'tagline' => 'Canlı Eğitimle Geleceğini Kur',
    'description' => 'Uzman eğitmenlerle canlı dersler, uygulamalı projeler ve ücretsiz ön görüşmeyle size uygun öğrenme yolunu birlikte belirleyelim.',
    'url' => getenv('APP_URL') ?: 'http://localhost:8000',
    'locale' => 'tr_TR',
    'charset' => 'UTF-8',
    // Yasal metinlerde gösterilen sabit güncelleme tarihi (d.m.Y)
    'legal_updated_at' => getenv('LEGAL_UPDATED_AT') ?: '29.09.2026',

    'db' => [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'timetolearn',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') !== false && getenv('DB_PASS') !== '' ? getenv('DB_PASS') : 'root',
        'socket' => getenv('DB_SOCKET') ?: '',
        'charset' => 'utf8mb4',
    ],

    // Canlı eğitim platformu (ayrı projede geliştirilecek)
    'platform_url' => getenv('PLATFORM_URL') ?: 'https://platform.timetolearn.com',
    // Canlı eğitim panelleri — yollar URL_SECRET veya *_PATH ile üretilir (sitede linklenmez)
    'panels' => [
        'teacher_path' => null, // teacher_path()
        'admin_path' => null,   // admin_path()
        'support_path' => null, // support_path()
        'student_path' => null, // student_path()
    ],

    'login_path' => null,    // auth_login_path()
    'register_path' => null, // auth_register_path()
    'logout_path' => null,   // auth_logout_path()

    'contact' => [
        'email' => getenv('CONTACT_EMAIL') ?: 'info@timetolearn.com',
        'phone' => getenv('CONTACT_PHONE') ?: '+90 555 000 00 00',
    ],

    // 5651 sayılı Kanun md. 3 — ticari / vergi levhası bilgileri
    'company' => [
        'brand_title' => 'Yazılımxyz',
        'invoice_title' => 'Yazılımxyz Yazılım Hizmetleri',
        'responsible' => 'Muhammedcan ÖZCAN',
        'tax_no' => '6700428938',
        'phone' => '0546 179 90 60',
        'address' => 'Esentepe mah Tuna cad sağlık(160) sok no1a nilüfer/bursa',
        'email' => 'muhammedcan.ozc4n@gmail.com',
        'activity' => '621000- Bilgisayar Programlama Faaliyetleri',
    ],

    'bank' => [
        // Banka adı/şube boş bırakılırsa ödeme sayfasında gösterilmez (IBAN yeterli)
        'bank_name' => getenv('BANK_NAME') ?: '',
        'account_name' => getenv('BANK_ACCOUNT_NAME') ?: 'Muhammedcan Özcan',
        'iban' => getenv('BANK_IBAN') ?: 'TR89 0001 0002 6195 3480 4950 01',
        'branch' => getenv('BANK_BRANCH') ?: '',
    ],

    'payment' => [
        // Kart tahsilatı bu repoda yok. Yalnızca havale / EFT.
        'cards_enabled' => false,
    ],

    'social' => [
        'instagram' => '#',
        'twitter' => '#',
        'linkedin' => '#',
        'youtube' => '#',
    ],

    'categories' => [
        ['name' => 'Web Geliştirme', 'icon' => '💻', 'courses' => 24, 'image' => null],
        ['name' => 'Veri Bilimi', 'icon' => '📊', 'courses' => 18, 'image' => null],
        ['name' => 'Dijital Pazarlama', 'icon' => '📱', 'courses' => 15, 'image' => null],
        ['name' => 'UI/UX Tasarım', 'icon' => '🎨', 'courses' => 12, 'image' => null],
        ['name' => 'Yabancı Dil', 'icon' => '🌍', 'courses' => 20, 'image' => null],
        ['name' => 'Finans & Muhasebe', 'icon' => '💰', 'courses' => 10, 'image' => null],
        ['name' => 'Kişisel Gelişim', 'icon' => '🚀', 'courses' => 14, 'image' => null],
        ['name' => 'Sınav Hazırlık', 'icon' => '📝', 'courses' => 16, 'image' => null],
        ['name' => 'Mobil Uygulama', 'icon' => '📲', 'courses' => 11, 'image' => null],
        ['name' => 'Grafik Tasarım', 'icon' => '✏️', 'courses' => 9, 'image' => null],
    ],

    'instructors' => require ROOT_PATH . '/config/instructors.php',

    'kesitler' => require ROOT_PATH . '/config/kesitler.php',

    'courses' => require ROOT_PATH . '/config/courses.php',

    'appointments' => require ROOT_PATH . '/config/appointments.php',

    'testimonials' => [
        [
            'name' => 'Elif Yılmaz',
            'role' => 'Web Geliştirme Öğrencisi',
            'text' => 'Canlı dersler sayesinde sorularımı anında sorabiliyorum. Eğitmenler gerçekten ilgili ve deneyimli.',
            'initials' => 'EY',
            'color' => 1,
        ],
        [
            'name' => 'Mehmet Kaya',
            'role' => 'Veri Bilimi Öğrencisi',
            'text' => 'Kayıt arşivi harika! İşten sonra kaçırdığım dersleri tekrar izleyebiliyorum. Çok pratik bir sistem.',
            'initials' => 'MK',
            'color' => 2,
        ],
        [
            'name' => 'Selin Arslan',
            'role' => 'Dijital Pazarlama Öğrencisi',
            'text' => 'Mobil uygulamadan da sorunsuz katılıyorum. Yolda, evde. Her yerde öğrenmeye devam ediyorum.',
            'initials' => 'SA',
            'color' => 3,
        ],
        [
            'name' => 'Ahmet Çelik',
            'role' => 'UI/UX Tasarım Öğrencisi',
            'text' => 'Eğitmenlerin geri bildirimleri çok değerli. Portfolyomu bu platform sayesinde güçlendirdim.',
            'initials' => 'AÇ',
            'color' => 4,
        ],
        [
            'name' => 'Deniz Aktaş',
            'role' => 'React Öğrencisi',
            'text' => 'Canlı oturumlardaki kodlama pratikleri iş hayatıma doğrudan yansıdı. Kesinlikle tavsiye ederim.',
            'initials' => 'DA',
            'color' => 1,
        ],
        [
            'name' => 'Fatma Güneş',
            'role' => 'İngilizce Öğrencisi',
            'text' => 'Küçük sınıflar ve interaktif dersler sayesinde konuşma pratiğim inanılmaz gelişti.',
            'initials' => 'FG',
            'color' => 2,
        ],
    ],
];
