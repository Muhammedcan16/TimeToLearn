<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!db_available()) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'Veritabanı bağlantısı yok.']);
    exit;
}

$cfg = appointments_config();

if (empty($cfg['enabled'])) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'Randevu sistemi şu an kapalı.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $availability = appointment_availability();
    echo json_encode(['ok' => true, 'data' => $availability], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

if (!security_rate_limit('appointment:post', 8, 600)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Çok fazla deneme. Lütfen biraz sonra tekrar deneyin.']);
    exit;
}

$input = $_POST;
if (empty($input)) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw ?: '', true);
    if (is_array($decoded)) {
        $input = $decoded;
    }
}

$csrf = (string) ($input['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
if (!auth_csrf_validate($csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.']);
    exit;
}

$name = trim((string) ($input['name'] ?? ''));
$email = trim((string) ($input['email'] ?? ''));
$phone = trim((string) ($input['phone'] ?? ''));
$date = trim((string) ($input['date'] ?? ''));
$time = trim((string) ($input['time'] ?? ''));
$type = trim((string) ($input['type'] ?? ''));
$note = trim((string) ($input['note'] ?? ''));

$validTypes = array_keys($cfg['meeting_types'] ?? []);
$availability = appointment_availability();
$validSlot = false;

foreach ($availability['days'] as $day) {
    if ($day['date'] === $date && in_array($time, $day['times'], true)) {
        $validSlot = true;
        break;
    }
}

if (
    $name === ''
    || $phone === ''
    || $email === ''
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || !in_array($type, $validTypes, true)
    || !$validSlot
) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Lütfen tüm alanları doğru doldurun ve uygun bir slot seçin.']);
    exit;
}

// Çift rezervasyon koruması
foreach (appointments_bookings() as $booking) {
    if (
        ($booking['status'] ?? '') !== 'cancelled'
        && ($booking['date'] ?? '') === $date
        && ($booking['time'] ?? '') === $time
    ) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'Bu saat az önce doldu. Lütfen başka bir slot seçin.']);
        exit;
    }
}

$result = appointment_insert([
    'name' => $name,
    'email' => $email,
    'phone' => $phone,
    'date' => $date,
    'time' => $time,
    'type' => $type,
    'note' => $note,
    'duration' => (int) ($cfg['duration_minutes'] ?? 30),
    'status' => 'pending',
    'assigned_unit' => '',
    'meeting_link' => '',
    'participants' => [],
    'internal_note' => '',
    'contact_log' => [],
    'source' => 'website',
]);

if (!($result['ok'] ?? false)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => (string) ($result['error'] ?? 'Randevu kaydedilemedi.')]);
    exit;
}

$booking = $result['booking'];

echo json_encode([
    'ok' => true,
    'message' => 'Randevunuz alındı. En kısa sürede onay için sizinle iletişime geçeceğiz.',
    'booking' => [
        'id' => $booking['id'] ?? '',
        'date' => $date,
        'time' => $time,
        'type' => $booking['type_label'] ?? $type,
        'duration' => $booking['duration'] ?? 30,
    ],
], JSON_UNESCAPED_UNICODE);
