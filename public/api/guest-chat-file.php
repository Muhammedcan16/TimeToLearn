<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

$msgId = (int) ($_GET['id'] ?? 0);
$token = trim((string) ($_GET['token'] ?? ''));

if ($msgId < 1 || !db_available()) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Dosya bulunamadı.';
    exit;
}

chat_attachment_ensure_columns();

try {
    $stmt = db()->prepare(
        'SELECT m.id, m.session_id, m.attachment_path, m.attachment_name, m.attachment_mime,
                s.token AS session_token
         FROM guest_chat_messages m
         INNER JOIN guest_chat_sessions s ON s.id = m.session_id
         WHERE m.id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $msgId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $row = false;
}

if ($row === false || $row === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Dosya bulunamadı.';
    exit;
}

$allowed = false;
if ($token !== '' && hash_equals((string) ($row['session_token'] ?? ''), $token)) {
    $allowed = true;
} elseif (auth_is('support') || auth_is('admin')) {
    $allowed = true;
}

if (!$allowed) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Erişim yok.';
    exit;
}

$path = chat_attachment_absolute_path((string) ($row['attachment_path'] ?? ''));
$name = (string) ($row['attachment_name'] ?? 'dosya');
$mime = (string) ($row['attachment_mime'] ?? 'application/octet-stream');
chat_serve_file($path, $name, $mime);
