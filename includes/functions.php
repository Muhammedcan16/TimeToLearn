<?php

declare(strict_types=1);

/**
 * Yardımcı fonksiyonlar
 */

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function asset(string $path): string
{
    return PUBLIC_URL_PATH . '/assets/' . ltrim($path, '/');
}

/** Geliştirici araçları caydırıcı script etiketi (DEVTOOLS_GUARD=1 iken aktif) */
function devtools_guard_script_tag(): string
{
    $raw = strtolower(trim((string) (getenv('DEVTOOLS_GUARD') ?: '0')));
    if (!in_array($raw, ['1', 'true', 'yes', 'on'], true)) {
        return '';
    }

    $file = PUBLIC_PATH . '/assets/js/devtools-guard.js';
    $v = is_file($file) ? (int) filemtime($file) : time();

    return '<script src="' . e(asset('js/devtools-guard.js')) . '?v=' . $v . '"></script>';
}

/**
 * Marka görselleri: primary | mark | favicon
 */
function brand_asset(string $which = 'primary'): string
{
    $map = [
        'primary' => 'images/brand/primary/timetolearn.png',
        'mark' => 'images/brand/mark/ikon.png',
        'favicon' => 'images/brand/favicon/favicon.png',
    ];
    $rel = $map[$which] ?? $map['primary'];
    $full = PUBLIC_PATH . '/assets/' . $rel;
    $href = asset($rel);
    if (is_file($full)) {
        $href .= '?v=' . (int) filemtime($full);
    }

    return $href;
}

function brand_favicon_tags(): string
{
    $href = e(brand_asset('favicon'));

    return '<link rel="icon" type="image/png" href="' . $href . '">'
        . '<link rel="apple-touch-icon" href="' . $href . '">';
}

/**
 * @param 'full'|'mark'|'mark-text' $variant
 */
function brand_logo_html(string $variant = 'full', string $class = 'logo', ?string $href = null, ?string $tagline = null): string
{
    global $config;
    $name = (string) ($config['name'] ?? 'TimeToLearn');
    $link = $href ?? url();
    $class = trim($class . ' logo-brand logo-brand-' . $variant);

    if ($variant === 'full') {
        return '<a href="' . e($link) . '" class="' . e($class) . '">'
            . '<img src="' . e(brand_asset('primary')) . '" alt="' . e($name) . '" class="logo-img logo-img-primary" width="180" height="48" decoding="async">'
            . '</a>';
    }

    $mark = '<img src="' . e(brand_asset('mark')) . '" alt="" class="logo-img logo-img-mark" width="40" height="40" decoding="async">';

    if ($variant === 'mark') {
        return '<a href="' . e($link) . '" class="' . e($class) . '" aria-label="' . e($name) . '">'
            . $mark
            . '</a>';
    }

    // mark-text
    $text = '<span class="logo-text-wrap">'
        . '<span class="logo-text">' . e($name) . '</span>'
        . ($tagline !== null && $tagline !== ''
            ? '<span class="logo-tagline">' . e($tagline) . '</span>'
            : '')
        . '</span>';

    return '<a href="' . e($link) . '" class="' . e($class) . '">'
        . $mark
        . $text
        . '</a>';
}

function url(string $path = ''): string
{
    $query = '';
    if (str_contains($path, '?')) {
        [$path, $query] = explode('?', $path, 2);
        $query = '?' . $query;
    }

    $path = ltrim($path, '/');

    // API uçları public/ altında kalır
    if (str_starts_with($path, 'api/')) {
        return PUBLIC_URL_PATH . '/' . $path . $query;
    }

    // mod_rewrite kapalıysa index.php?route= kullan (MAMP varsayılanı)
    if (!rewrite_enabled()) {
        if ($path === '') {
            return BASE_PATH . '/index.php' . $query;
        }

        $routeQuery = $query !== '' ? $query . '&route=' . rawurlencode($path) : '?route=' . rawurlencode($path);

        return BASE_PATH . '/index.php' . $routeQuery;
    }

    if ($path === '') {
        return (BASE_PATH === '' ? '/' : BASE_PATH . '/');
    }

    return BASE_PATH . '/' . $path . $query;
}

/**
 * Göreli yolu mutlak URL’ye çevir (e-posta / dış yönlendirme).
 * Öncelik: istek host’u; yoksa APP_URL.
 */
function absolute_url(string $href): string
{
    if (preg_match('#^https?://#i', $href)) {
        return $href;
    }
    $href = str_starts_with($href, '/') ? $href : '/' . ltrim($href, '/');

    $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host !== '') {
        $scheme = function_exists('security_is_https') && security_is_https() ? 'https' : 'http';

        return $scheme . '://' . $host . $href;
    }

    $app = rtrim((string) (($GLOBALS['config']['url'] ?? '') ?: ''), '/');
    if ($app === '') {
        $app = 'http://localhost';
    }
    $base = defined('BASE_PATH') ? BASE_PATH : '';
    if ($base !== '' && str_ends_with($app, $base) && str_starts_with($href, $base)) {
        return $app . substr($href, strlen($base));
    }

    return $app . $href;
}

/**
 * GET form action URL’si.
 * Rewrite kapalıyken tarayıcı action’daki ?route= değerini form alanlarıyla ezer;
 * bu yüzden action yalnızca index.php olur, route gizli alanla taşınır.
 */
function form_get_action(string $path = ''): string
{
    if (rewrite_enabled()) {
        return url($path);
    }

    return BASE_PATH . '/index.php';
}

/** Rewrite kapalıyken GET formuna eklenecek gizli route alanı. */
function form_route_field(string $path): string
{
    if (rewrite_enabled()) {
        return '';
    }

    $path = ltrim($path, '/');
    if ($path === '') {
        return '';
    }

    return '<input type="hidden" name="route" value="' . e($path) . '">';
}

function rewrite_enabled(): bool
{
    static $enabled = null;

    if ($enabled !== null) {
        return $enabled;
    }

    if (PHP_SAPI === 'cli-server') {
        $enabled = true;

        return $enabled;
    }

    if (!function_exists('apache_get_modules')) {
        $enabled = false;

        return $enabled;
    }

    $enabled = in_array('mod_rewrite', apache_get_modules(), true);

    return $enabled;
}

function platform_url(): string
{
    global $config;
    $config ??= $GLOBALS['config'] ?? [];
    return $config['platform_url'] ?? '#';
}

function login_url(): string
{
    return url(auth_login_path());
}

function register_url(): string
{
    return url(auth_register_path());
}

function forgot_url(): string
{
    return url(auth_forgot_path());
}

function reset_url(?string $token = null): string
{
    $base = url(auth_reset_path());
    if ($token === null || $token === '') {
        return $base;
    }

    return $base . (str_contains($base, '?') ? '&' : '?') . 'token=' . rawurlencode($token);
}

function is_active(string $page): string
{
    global $currentPage;
    return $currentPage === $page ? 'active' : '';
}

function render_template(string $name, array $data = []): void
{
    global $config, $currentPage;

    if (!isset($config) && isset($GLOBALS['config'])) {
        $config = $GLOBALS['config'];
    }
    if (!isset($currentPage) && isset($GLOBALS['currentPage'])) {
        $currentPage = $GLOBALS['currentPage'];
    }

    extract(array_merge([
        'config' => $config,
        'currentPage' => $currentPage ?? '',
    ], $data), EXTR_SKIP);

    $file = TEMPLATES_PATH . '/' . $name . '.php';
    if (is_readable($file)) {
        include $file;
    }
}

function media_image(?string $path, string $alt, string $class = ''): string
{
    if ($path === null || $path === '') {
        return '';
    }

    $classAttr = $class !== '' ? ' class="' . e($class) . '"' : '';
    $src = function_exists('media_url') ? media_url($path) : asset('images/' . ltrim($path, '/'));

    return '<img src="' . e($src) . '" alt="' . e($alt) . '" loading="lazy"' . $classAttr . '>';
}

function instructors(): array
{
    $fromDb = catalog_instructors_from_db();
    if ($fromDb !== null) {
        return $fromDb;
    }

    global $config;
    $config ??= $GLOBALS['config'] ?? [];
    $rows = $config['instructors'] ?? [];

    return array_map(static function (array $row): array {
        return catalog_normalize_instructor([
            'slug' => $row['slug'] ?? '',
            'name' => $row['name'] ?? '',
            'specialty' => $row['specialty'] ?? '',
            'bio' => $row['bio'] ?? '',
            'experience' => $row['experience'] ?? '',
            'rating' => $row['rating'] ?? 5,
            'initials' => $row['initials'] ?? 'TL',
            'color' => $row['color'] ?? 1,
            'image' => $row['image'] ?? null,
            'courses_count' => $row['courses'] ?? 0,
            'students_count' => $row['students'] ?? 0,
            'course_list' => $row['course_list'] ?? [],
        ]);
    }, is_array($rows) ? $rows : []);
}

function instructor_by_slug(string $slug): ?array
{
    $fromDb = catalog_instructor_by_slug_db($slug);
    if ($fromDb !== null) {
        return $fromDb;
    }

    foreach (instructors() as $instructor) {
        if (($instructor['slug'] ?? '') === $slug) {
            return $instructor;
        }
    }

    return null;
}

function instructor_url(string $slug): string
{
    return url('egitmenler/' . $slug);
}

function render_instructor_photo(array $instructor, string $class = 'instructor-photo'): void
{
    $image = $instructor['image'] ?? null;

    if ($image) {
        echo media_image($image, $instructor['name'], $class);
        return;
    }

    $color = (int) ($instructor['color'] ?? 1);
    echo '<div class="' . e($class) . ' ' . e($class) . '-placeholder instructor-avatar-' . $color . '">';
    echo e($instructor['initials']);
    echo '</div>';
}

function kesitler(): array
{
    $fromDb = catalog_kesitler_from_db();
    if ($fromDb !== null) {
        return $fromDb;
    }

    global $config;
    $config ??= $GLOBALS['config'] ?? [];
    $rows = $config['kesitler'] ?? [];

    return array_map(static function (array $row): array {
        return catalog_normalize_kesit([
            'title' => $row['title'] ?? '',
            'instructor_name' => $row['instructor'] ?? '',
            'category_name' => $row['category'] ?? '',
            'duration_label' => $row['duration'] ?? '',
            'description' => $row['description'] ?? '',
            'image' => $row['image'] ?? null,
            'video' => $row['video'] ?? null,
            'slug' => $row['slug'] ?? '',
        ]);
    }, is_array($rows) ? $rows : []);
}

function courses(): array
{
    $fromDb = catalog_courses_from_db();
    if ($fromDb !== null) {
        return $fromDb;
    }

    global $config;
    $config ??= $GLOBALS['config'] ?? [];
    $rows = $config['courses'] ?? [];

    return array_map(static function (array $row): array {
        return catalog_normalize_course([
            'slug' => $row['slug'] ?? '',
            'title' => $row['title'] ?? '',
            'description' => $row['description'] ?? '',
            'category_name' => $row['category'] ?? '',
            'instructor_name' => $row['instructor'] ?? '',
            'level' => $row['level'] ?? 'Başlangıç',
            'format' => $row['format'] ?? 'Canlı grup',
            'duration_label' => $row['duration'] ?? '',
            'lessons_count' => $row['lessons'] ?? 0,
            'students_count' => $row['students'] ?? 0,
            'schedule_text' => $row['schedule'] ?? '',
            'icon' => $row['icon'] ?? '📘',
            'image' => $row['image'] ?? null,
            'featured' => !empty($row['featured']),
            'price' => $row['price'] ?? null,
            'outcomes' => $row['outcomes'] ?? [],
            'modules' => $row['modules'] ?? [],
            'is_published' => 1,
        ]);
    }, is_array($rows) ? $rows : []);
}

function course_url(string $slug): string
{
    return url('kurslar/' . $slug);
}

function payment_url(string $slug = ''): string
{
    $slug = trim($slug, '/');

    return $slug === '' ? url('odeme') : url('odeme/' . $slug);
}

/**
 * Kurs ücreti (TL). Config/DB’de price yoksa varsayılan.
 */
function course_price(array $course): int
{
    if (isset($course['price']) && is_numeric($course['price']) && (int) $course['price'] > 0) {
        return (int) $course['price'];
    }

    $level = (string) ($course['level'] ?? 'Başlangıç');

    return match ($level) {
        'İleri', 'İleri Seviye' => 8990,
        'Orta' => 6990,
        default => 4990,
    };
}

function format_price_try(int $amount): string
{
    return number_format($amount, 0, ',', '.') . ' ₺';
}

/**
 * Eğitmen deneyimi.
 * $withLabel true → “5 yıl deneyim”; false → “5 yıl” (yanında Deneyim etiketi varken).
 */
function format_instructor_experience(?string $experience, bool $withLabel = true): string
{
    $value = trim((string) $experience);
    if ($value === '') {
        return '';
    }

    if (preg_match('/^\d+([.,]\d+)?$/u', $value) === 1) {
        $base = $value . ' yıl';
    } elseif (preg_match('/^(\d+([.,]\d+)?)\s*y[ıi]l(\s+deneyim)?$/iu', $value, $m) === 1) {
        $base = $m[1] . ' yıl';
    } elseif (stripos($value, 'deneyim') !== false) {
        return $withLabel ? $value : trim(str_ireplace('deneyim', '', $value));
    } else {
        $base = $value;
    }

    return $withLabel ? ($base . (stripos($base, 'deneyim') !== false ? '' : ' deneyim')) : $base;
}

function course_by_slug(string $slug): ?array
{
    $fromDb = catalog_course_by_slug_db($slug);
    if ($fromDb !== null) {
        return $fromDb;
    }

    foreach (courses() as $course) {
        if (($course['slug'] ?? '') === $slug) {
            return $course;
        }
    }

    return null;
}

function course_categories(): array
{
    if (db_available()) {
        try {
            $stmt = db()->query(
                'SELECT cat.name
                 FROM categories cat
                 INNER JOIN courses c ON c.category_id = cat.id AND c.is_published = 1
                 WHERE cat.is_active = 1
                 GROUP BY cat.id, cat.name, cat.sort_order
                 ORDER BY cat.sort_order ASC, cat.name ASC'
            );
            $names = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
            if ($names !== []) {
                return array_values(array_map('strval', $names));
            }
        } catch (Throwable $e) {
            // düş
        }
    }

    $categories = array_unique(array_filter(array_column(courses(), 'category')));
    sort($categories);

    return array_values($categories);
}

function instructor_categories(): array
{
    $categories = array_unique(array_filter(array_column(instructors(), 'specialty')));
    sort($categories);

    return array_values($categories);
}

function kesit_categories(): array
{
    $categories = array_unique(array_filter(array_column(kesitler(), 'category')));
    sort($categories);

    return array_values($categories);
}

/** @return array<string, mixed> */
function appointments_runtime_settings(): array
{
    if (!db_available()) {
        return [];
    }

    try {
        $stmt = db()->prepare('SELECT setting_value FROM settings WHERE setting_key = :k LIMIT 1');
        $stmt->execute(['k' => 'appointment_runtime']);
        $raw = $stmt->fetchColumn();
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $data = json_decode($raw, true);

        return is_array($data) ? $data : [];
    } catch (Throwable $e) {
        error_log('TimeToLearn appointments settings: ' . $e->getMessage());

        return [];
    }
}

function appointments_save_runtime_settings(array $settings): bool
{
    if (!db_available()) {
        return false;
    }

    $payload = json_encode($settings, JSON_UNESCAPED_UNICODE);
    if ($payload === false) {
        return false;
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO settings (setting_key, setting_value) VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );

        return $stmt->execute(['k' => 'appointment_runtime', 'v' => $payload]);
    } catch (Throwable $e) {
        error_log('TimeToLearn appointments settings save: ' . $e->getMessage());

        return false;
    }
}

function appointments_config(): array
{
    global $config;
    $config ??= $GLOBALS['config'] ?? [];
    $base = $config['appointments'] ?? [];
    $runtime = appointments_runtime_settings();

    foreach (['enabled', 'working_days', 'slot_times', 'blocked_dates', 'lookahead_days', 'duration_minutes', 'timezone', 'title', 'subtitle', 'date_slots'] as $key) {
        if (array_key_exists($key, $runtime)) {
            $base[$key] = $runtime[$key];
        }
    }

    return $base;
}

function appointment_normalize_time(string $time): string
{
    if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $time)) {
        return substr($time, 0, 5);
    }

    return $time;
}

/**
 * DB satırını panel/API’nin kullandığı dizi şekline çevirir.
 *
 * @param array<string, mixed> $row
 * @return array<string, mixed>
 */
function appointment_row_to_array(array $row): array
{
    $cfg = appointments_config();
    $type = (string) ($row['type'] ?? 'ogrenci');
    $unit = (string) ($row['assigned_unit'] ?? '');
    $participants = $row['participants'] ?? [];
    if (is_string($participants)) {
        $participants = json_decode($participants, true) ?: [];
    }
    if (!is_array($participants)) {
        $participants = [];
    }
    $contactLog = $row['contact_log'] ?? [];
    if (is_string($contactLog)) {
        $contactLog = json_decode($contactLog, true) ?: [];
    }
    if (!is_array($contactLog)) {
        $contactLog = [];
    }

    $time = appointment_normalize_time((string) ($row['appointment_time'] ?? ''));
    $depts = $cfg['departments'] ?? [];

    return [
        'id' => (string) ($row['id'] ?? ''),
        'name' => (string) ($row['name'] ?? ''),
        'email' => (string) ($row['email'] ?? ''),
        'phone' => (string) ($row['phone'] ?? ''),
        'date' => (string) ($row['appointment_date'] ?? ''),
        'time' => $time,
        'type' => $type,
        'type_label' => (string) (($cfg['meeting_types'][$type] ?? null) ?: $type),
        'note' => (string) ($row['note'] ?? ''),
        'duration' => (int) ($row['duration_minutes'] ?? 30),
        'status' => (string) ($row['status'] ?? 'pending'),
        'assigned_unit' => $unit,
        'assigned_unit_label' => $unit !== '' ? (string) ($depts[$unit] ?? $unit) : '',
        'meeting_link' => (string) ($row['meeting_link'] ?? ''),
        'participants' => $participants,
        'internal_note' => (string) ($row['internal_note'] ?? ''),
        'contact_log' => $contactLog,
        'link_sent_at' => isset($row['link_sent_at']) && $row['link_sent_at'] !== null ? (string) $row['link_sent_at'] : null,
        'created_at' => (string) ($row['created_at'] ?? ''),
        'updated_at' => (string) ($row['updated_at'] ?? ''),
        'source' => (string) ($row['source'] ?? 'website'),
        'handled_by' => (string) ($row['handled_by_name'] ?? ''),
        'handled_by_id' => (int) ($row['handled_by_id'] ?? 0),
        'assigned_admin_id' => isset($row['assigned_admin_id']) ? (int) $row['assigned_admin_id'] : null,
    ];
}

/** @return list<array<string, mixed>> */
function appointments_bookings(): array
{
    if (!db_available()) {
        return [];
    }

    try {
        $stmt = db()->query(
            'SELECT * FROM appointments
             ORDER BY appointment_date DESC, appointment_time DESC'
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return array_map('appointment_row_to_array', $rows);
    } catch (Throwable $e) {
        error_log('TimeToLearn appointments list: ' . $e->getMessage());

        return [];
    }
}

/**
 * @param array<string, mixed> $booking Panel/API şekli (date, time, duration, …)
 * @return array{ok:bool,error?:string,booking?:array<string,mixed>}
 */
function appointment_insert(array $booking): array
{
    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı bağlantısı yok.'];
    }

    $time = appointment_normalize_time((string) ($booking['time'] ?? ''));
    if (strlen($time) === 5) {
        $time .= ':00';
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO appointments (
                name, email, phone, type, appointment_date, appointment_time, duration_minutes,
                note, status, source, assigned_unit, meeting_link, participants, internal_note,
                contact_log, handled_by_name, handled_by_id, assigned_admin_id
             ) VALUES (
                :name, :email, :phone, :type, :date, :time, :duration,
                :note, :status, :source, :assigned_unit, :meeting_link, :participants, :internal_note,
                :contact_log, :handled_by_name, :handled_by_id, :assigned_admin_id
             )'
        );
        $stmt->execute([
            'name' => (string) ($booking['name'] ?? ''),
            'email' => (string) ($booking['email'] ?? ''),
            'phone' => (string) ($booking['phone'] ?? ''),
            'type' => (string) ($booking['type'] ?? 'ogrenci'),
            'date' => (string) ($booking['date'] ?? ''),
            'time' => $time,
            'duration' => (int) ($booking['duration'] ?? 30),
            'note' => (string) ($booking['note'] ?? ''),
            'status' => (string) ($booking['status'] ?? 'pending'),
            'source' => (string) ($booking['source'] ?? 'website'),
            'assigned_unit' => (string) ($booking['assigned_unit'] ?? '') ?: null,
            'meeting_link' => (string) ($booking['meeting_link'] ?? '') ?: null,
            'participants' => json_encode($booking['participants'] ?? [], JSON_UNESCAPED_UNICODE),
            'internal_note' => (string) ($booking['internal_note'] ?? '') ?: null,
            'contact_log' => json_encode($booking['contact_log'] ?? [], JSON_UNESCAPED_UNICODE),
            'handled_by_name' => (string) ($booking['handled_by'] ?? '') ?: null,
            'handled_by_id' => ((int) ($booking['handled_by_id'] ?? 0)) ?: null,
            'assigned_admin_id' => !empty($booking['assigned_admin_id']) ? (int) $booking['assigned_admin_id'] : null,
        ]);

        $id = (int) db()->lastInsertId();
        $row = appointment_find_by_id((string) $id);
        if ($row === null) {
            return ['ok' => false, 'error' => 'Randevu kaydedildi ancak okunamadı.'];
        }

        $who = (string) ($booking['name'] ?? 'Ziyaretçi');
        $when = trim((string) ($booking['date'] ?? '') . ' ' . (string) ($booking['time'] ?? ''));
        notify_role(
            'support',
            'Yeni randevu',
            $who . ($when !== '' ? ' · ' . $when : ''),
            notifications_panel_link('support', 'panel/randevular/' . $id),
            'appointment'
        );
        notify_role(
            'admin',
            'Yeni randevu',
            $who . ($when !== '' ? ' · ' . $when : ''),
            notifications_panel_link('admin', 'panel/randevular/' . $id),
            'appointment'
        );

        return ['ok' => true, 'booking' => $row];
    } catch (Throwable $e) {
        error_log('TimeToLearn appointment insert: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Randevu kaydedilemedi.'];
    }
}

function appointment_find_by_id(string $id): ?array
{
    if (!db_available() || !ctype_digit($id)) {
        return null;
    }

    try {
        $stmt = db()->prepare('SELECT * FROM appointments WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => (int) $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? appointment_row_to_array($row) : null;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * @param array<string, mixed> $booking
 */
function appointment_persist(array $booking): bool
{
    if (!db_available()) {
        return false;
    }

    $id = (int) ($booking['id'] ?? 0);
    if ($id < 1) {
        return false;
    }

    $time = appointment_normalize_time((string) ($booking['time'] ?? ''));
    if (strlen($time) === 5) {
        $time .= ':00';
    }

    try {
        $stmt = db()->prepare(
            'UPDATE appointments SET
                name = :name,
                email = :email,
                phone = :phone,
                type = :type,
                appointment_date = :date,
                appointment_time = :time,
                duration_minutes = :duration,
                note = :note,
                status = :status,
                source = :source,
                assigned_unit = :assigned_unit,
                meeting_link = :meeting_link,
                participants = :participants,
                internal_note = :internal_note,
                contact_log = :contact_log,
                link_sent_at = :link_sent_at,
                handled_by_name = :handled_by_name,
                handled_by_id = :handled_by_id,
                assigned_admin_id = :assigned_admin_id
             WHERE id = :id'
        );

        $linkSent = $booking['link_sent_at'] ?? null;
        if (is_string($linkSent) && $linkSent !== '') {
            try {
                $linkSent = (new DateTimeImmutable($linkSent))->format('Y-m-d H:i:s');
            } catch (Throwable $e) {
                $linkSent = null;
            }
        } else {
            $linkSent = null;
        }

        $assignedAdminId = (int) ($booking['assigned_admin_id'] ?? 0);

        return $stmt->execute([
            'id' => $id,
            'name' => (string) ($booking['name'] ?? ''),
            'email' => (string) ($booking['email'] ?? ''),
            'phone' => (string) ($booking['phone'] ?? ''),
            'type' => (string) ($booking['type'] ?? 'ogrenci'),
            'date' => (string) ($booking['date'] ?? ''),
            'time' => $time,
            'duration' => (int) ($booking['duration'] ?? 30),
            'note' => (string) ($booking['note'] ?? ''),
            'status' => (string) ($booking['status'] ?? 'pending'),
            'source' => (string) ($booking['source'] ?? 'website'),
            'assigned_unit' => (string) ($booking['assigned_unit'] ?? '') ?: null,
            'meeting_link' => (string) ($booking['meeting_link'] ?? '') ?: null,
            'participants' => json_encode($booking['participants'] ?? [], JSON_UNESCAPED_UNICODE),
            'internal_note' => (string) ($booking['internal_note'] ?? '') ?: null,
            'contact_log' => json_encode($booking['contact_log'] ?? [], JSON_UNESCAPED_UNICODE),
            'link_sent_at' => $linkSent,
            'handled_by_name' => (string) ($booking['handled_by'] ?? '') ?: null,
            'handled_by_id' => ((int) ($booking['handled_by_id'] ?? 0)) ?: null,
            'assigned_admin_id' => $assignedAdminId > 0 ? $assignedAdminId : null,
        ]);
    } catch (Throwable $e) {
        error_log('TimeToLearn appointment persist: ' . $e->getMessage());

        return false;
    }
}

/** @return list<string> Y-m-d already taken for a given time */
function appointment_taken_slots(): array
{
    $taken = [];
    foreach (appointments_bookings() as $booking) {
        if (($booking['status'] ?? '') === 'cancelled') {
            continue;
        }
        $date = $booking['date'] ?? '';
        $time = $booking['time'] ?? '';
        if ($date !== '' && $time !== '') {
            $taken[] = $date . '|' . $time;
        }
    }

    return $taken;
}

/**
 * Takvim için kullanılabilir gün/slot verisi (panel müsaitlik ayarlarına göre).
 *
 * @return array{days: list<array{date: string, label: string, times: list<string>}>}
 */
function appointment_availability(): array
{
    $cfg = appointments_config();
    if (empty($cfg['enabled'])) {
        return ['days' => []];
    }

    $tz = new DateTimeZone($cfg['timezone'] ?? 'Europe/Istanbul');
    $now = new DateTimeImmutable('now', $tz);
    $lookahead = max(7, (int) ($cfg['lookahead_days'] ?? 21));
    $workingDays = $cfg['working_days'] ?? [1, 2, 3, 4, 5];
    $slotTimes = $cfg['slot_times'] ?? [];
    $blocked = $cfg['blocked_dates'] ?? [];
    $dateSlots = is_array($cfg['date_slots'] ?? null) ? $cfg['date_slots'] : [];
    $taken = appointment_taken_slots();
    $duration = (int) ($cfg['duration_minutes'] ?? 30);

    $days = [];
    for ($i = 0; $i < $lookahead; $i++) {
        $day = $now->modify('+' . $i . ' day')->setTime(0, 0);
        $isoDow = (int) $day->format('N');
        $date = $day->format('Y-m-d');

        if (in_array($date, $blocked, true)) {
            continue;
        }

        if (array_key_exists($date, $dateSlots)) {
            $rawTimes = is_array($dateSlots[$date]) ? $dateSlots[$date] : [];
        } elseif (in_array($isoDow, $workingDays, true)) {
            $rawTimes = $slotTimes;
        } else {
            continue;
        }

        $times = [];
        foreach ($rawTimes as $time) {
            if (!is_string($time) || !preg_match('/^\d{2}:\d{2}$/', $time)) {
                continue;
            }
            $slotStart = DateTimeImmutable::createFromFormat('Y-m-d H:i', $date . ' ' . $time, $tz);
            if ($slotStart === false) {
                continue;
            }
            if ($slotStart <= $now) {
                continue;
            }
            if (in_array($date . '|' . $time, $taken, true)) {
                continue;
            }
            $times[] = $time;
        }

        if ($times === []) {
            continue;
        }

        $days[] = [
            'date' => $date,
            'label' => $day->format('d.m.Y'),
            'weekday' => tr_weekday($isoDow),
            'times' => $times,
        ];
    }

    return [
        'days' => $days,
        'duration' => $duration,
        'timezone' => $cfg['timezone'] ?? 'Europe/Istanbul',
        'meeting_types' => $cfg['meeting_types'] ?? [],
    ];
}

function tr_weekday(int $isoDow): string
{
    return match ($isoDow) {
        1 => 'Pazartesi',
        2 => 'Salı',
        3 => 'Çarşamba',
        4 => 'Perşembe',
        5 => 'Cuma',
        6 => 'Cumartesi',
        7 => 'Pazar',
        default => '',
    };
}

function tr_month(int $month): string
{
    return match ($month) {
        1 => 'Ocak',
        2 => 'Şubat',
        3 => 'Mart',
        4 => 'Nisan',
        5 => 'Mayıs',
        6 => 'Haziran',
        7 => 'Temmuz',
        8 => 'Ağustos',
        9 => 'Eylül',
        10 => 'Ekim',
        11 => 'Kasım',
        12 => 'Aralık',
        default => '',
    };
}

/** @return list<string> */
function turkey_provinces(): array
{
    return [
        'Adana', 'Adıyaman', 'Afyonkarahisar', 'Ağrı', 'Amasya', 'Ankara', 'Antalya', 'Artvin',
        'Aydın', 'Balıkesir', 'Bilecik', 'Bingöl', 'Bitlis', 'Bolu', 'Burdur', 'Bursa',
        'Çanakkale', 'Çankırı', 'Çorum', 'Denizli', 'Diyarbakır', 'Edirne', 'Elazığ', 'Erzincan',
        'Erzurum', 'Eskişehir', 'Gaziantep', 'Giresun', 'Gümüşhane', 'Hakkari', 'Hatay', 'Isparta',
        'Mersin', 'İstanbul', 'İzmir', 'Kars', 'Kastamonu', 'Kayseri', 'Kırklareli', 'Kırşehir',
        'Kocaeli', 'Konya', 'Kütahya', 'Malatya', 'Manisa', 'Kahramanmaraş', 'Mardin', 'Muğla',
        'Muş', 'Nevşehir', 'Niğde', 'Ordu', 'Rize', 'Sakarya', 'Samsun', 'Siirt',
        'Sinop', 'Sivas', 'Tekirdağ', 'Tokat', 'Trabzon', 'Tunceli', 'Şanlıurfa', 'Uşak',
        'Van', 'Yozgat', 'Zonguldak', 'Aksaray', 'Bayburt', 'Karaman', 'Kırıkkale', 'Batman',
        'Şırnak', 'Bartın', 'Ardahan', 'Iğdır', 'Yalova', 'Karabük', 'Kilis', 'Osmaniye',
        'Düzce',
    ];
}

function user_city_ensure_column(): void
{
    static $done = false;
    if ($done || !db_available()) {
        return;
    }
    $done = true;

    try {
        $pdo = db();
        $check = $pdo->query('SHOW COLUMNS FROM `users` LIKE ' . $pdo->quote('city'))->fetchAll();
        if ($check === []) {
            $pdo->exec('ALTER TABLE `users` ADD COLUMN `city` VARCHAR(40) DEFAULT NULL AFTER `phone`');
        }
    } catch (Throwable $e) {
        error_log('user_city_ensure_column: ' . $e->getMessage());
    }
}

function user_normalize_city(?string $city): string
{
    $city = trim((string) $city);
    if ($city === '') {
        return '';
    }
    foreach (turkey_provinces() as $province) {
        if (mb_strtolower($province, 'UTF-8') === mb_strtolower($city, 'UTF-8')) {
            return $province;
        }
    }

    return '';
}

/**
 * İl bazında öğrenci sayıları.
 *
 * @return array<string,int>
 */
function student_counts_by_city(): array
{
    $counts = array_fill_keys(turkey_provinces(), 0);
    if (!db_available()) {
        return $counts;
    }

    user_city_ensure_column();

    try {
        $stmt = db()->query(
            'SELECT city, COUNT(*) AS cnt
             FROM users
             WHERE role = "student"
               AND status IN ("active","pending")
               AND city IS NOT NULL
               AND city <> ""
             GROUP BY city'
        );
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        foreach ($rows as $row) {
            $city = user_normalize_city((string) ($row['city'] ?? ''));
            if ($city !== '' && isset($counts[$city])) {
                $counts[$city] += (int) ($row['cnt'] ?? 0);
            }
        }
    } catch (Throwable $e) {
        error_log('student_counts_by_city: ' . $e->getMessage());
    }

    return $counts;
}

/**
 * Ana sayfa haritası için bölgesel dağılımlı öğrenci sayıları (toplam ≤ 600).
 * Marmara ve İç Anadolu yüksek; Doğu / Güneydoğu Anadolu illeri 0; diğer bölgeler düşük.
 *
 * @return array<string,int>
 */
function turkey_map_display_counts(): array
{
    $marmara = [
        'İstanbul', 'Bursa', 'Kocaeli', 'Sakarya', 'Tekirdağ', 'Balıkesir',
        'Çanakkale', 'Edirne', 'Kırklareli', 'Yalova', 'Bilecik',
    ];
    $icAnadolu = [
        'Ankara', 'Konya', 'Kayseri', 'Eskişehir', 'Sivas', 'Aksaray',
        'Niğde', 'Nevşehir', 'Kırşehir', 'Kırıkkale', 'Karaman', 'Çankırı', 'Yozgat',
    ];
    $doguAnadolu = [
        'Ağrı', 'Ardahan', 'Bingöl', 'Bitlis', 'Elazığ', 'Erzincan', 'Erzurum',
        'Hakkari', 'Hakkâri', 'Iğdır', 'Kars', 'Malatya', 'Muş', 'Tunceli', 'Van',
    ];
    $guneydogu = [
        'Adıyaman', 'Batman', 'Diyarbakır', 'Gaziantep', 'Kilis', 'Mardin',
        'Siirt', 'Şanlıurfa', 'Şırnak',
    ];

    $boost = array_fill_keys(array_merge($marmara, $icAnadolu), true);
    $empty = array_fill_keys(array_merge($doguAnadolu, $guneydogu), true);
    $counts = array_fill_keys(turkey_provinces(), 0);

    // Bu illerde öğrenci olmasın (Akdeniz / Karadeniz / Marmara’dan 1–2’şer)
    $forceEmpty = array_fill_keys([
        'Burdur', 'Osmaniye', 'Isparta', 'Hatay', // Akdeniz
        'Bayburt', 'Bartın', 'Gümüşhane', 'Sinop', // Karadeniz
        'Bilecik', 'Yalova', // Marmara
    ], true);

    // Sabit tohum: her yüklemede aynı dağılım
    mt_srand(26092602);

    $total = 0;
    $maxTotal = 600;

    // Marmara + İç Anadolu (yüksek)
    foreach (turkey_provinces() as $city) {
        if (!isset($boost[$city]) || isset($forceEmpty[$city])) {
            continue;
        }
        $max = match ($city) {
            'İstanbul' => 72,
            'Ankara' => 52,
            'Bursa', 'Kocaeli' => 32,
            'Konya', 'Kayseri', 'Eskişehir', 'Sakarya', 'Tekirdağ', 'Balıkesir' => 26,
            default => 16,
        };
        $min = match ($city) {
            'İstanbul' => 48,
            'Ankara' => 34,
            'Bursa', 'Kocaeli' => 18,
            'Konya', 'Kayseri', 'Eskişehir', 'Sakarya', 'Tekirdağ', 'Balıkesir' => 12,
            default => 7,
        };
        $n = mt_rand($min, $max);
        $counts[$city] = $n;
        $total += $n;
    }

    // Doğu / Güneydoğu: çoğu 0; bazı illere 1–2 serpiştir
    $sprinkleEast = [
        'Diyarbakır', 'Şanlıurfa', 'Gaziantep', 'Malatya', 'Elazığ',
        'Erzurum', 'Van', 'Mardin', 'Batman', 'Kahramanmaraş',
    ];
    $sprinkleSet = array_fill_keys($sprinkleEast, true);

    foreach (turkey_provinces() as $city) {
        if (!isset($empty[$city])) {
            continue;
        }
        if (isset($sprinkleSet[$city])) {
            $n = mt_rand(1, 2);
            $counts[$city] = $n;
            $total += $n;
        } else {
            $counts[$city] = 0;
        }
    }

    // Diğer bölgeler (Ege, Akdeniz, Karadeniz…): düşük
    foreach (turkey_provinces() as $city) {
        if (isset($boost[$city]) || isset($empty[$city])) {
            continue;
        }
        if (isset($forceEmpty[$city])) {
            $counts[$city] = 0;
            continue;
        }
        $max = match ($city) {
            'İzmir', 'Antalya', 'Adana', 'Mersin' => 10,
            'Trabzon', 'Samsun', 'Denizli', 'Manisa', 'Aydın', 'Muğla' => 7,
            default => 4,
        };
        $n = mt_rand(1, $max);
        $counts[$city] = $n;
        $total += $n;
    }

    // Toplam 600’ü aşarsa yalnızca dolu illerde orantılı küçült
    if ($total > $maxTotal) {
        $factor = $maxTotal / $total;
        $adjusted = 0;
        $active = [];
        foreach ($counts as $city => $n) {
            if ($n > 0) {
                $active[] = $city;
            }
        }
        $last = count($active) - 1;
        foreach ($active as $i => $city) {
            if ($i === $last) {
                $counts[$city] = max(1, $maxTotal - $adjusted);
                break;
            }
            $n = (int) max(1, floor($counts[$city] * $factor));
            $counts[$city] = $n;
            $adjusted += $n;
        }
    }

    mt_srand();

    return $counts;
}

function user_set_city(int $userId, string $city): void
{
    if ($userId < 1) {
        return;
    }
    $city = user_normalize_city($city);
    if ($city === '') {
        return;
    }

    user_city_ensure_column();

    try {
        $stmt = db()->prepare('UPDATE users SET city = :city WHERE id = :id AND role = "student"');
        $stmt->execute(['city' => $city, 'id' => $userId]);
    } catch (Throwable $e) {
        error_log('user_set_city: ' . $e->getMessage());
    }
}
