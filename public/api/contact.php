<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('iletisim'));
    exit;
}

if (!security_rate_limit('contact:post', 6, 600)) {
    header('Location: ' . url('iletisim?error=rate'));
    exit;
}

if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
    header('Location: ' . url('iletisim?error=1'));
    exit;
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$interest = trim($_POST['interest'] ?? '');
$message = trim($_POST['message'] ?? '');

$validInterests = ['web', 'veri', 'tasarim', 'pazarlama', 'dil', 'diger'];

if (
    $name === ''
    || $email === ''
    || $phone === ''
    || $interest === ''
    || !in_array($interest, $validInterests, true)
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    header('Location: ' . url('iletisim?error=1'));
    exit;
}

if (!db_available()) {
    header('Location: ' . url('iletisim?error=1'));
    exit;
}

try {
    $stmt = db()->prepare(
        'INSERT INTO contact_messages (name, email, phone, interest, message, status)
         VALUES (:name, :email, :phone, :interest, :message, :status)'
    );
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'interest' => $interest,
        'message' => $message,
        'status' => 'new',
    ]);
} catch (Throwable $e) {
    error_log('TimeToLearn contact: ' . $e->getMessage());
    header('Location: ' . url('iletisim?error=1'));
    exit;
}

header('Location: ' . url('iletisim?success=1'));
exit;
