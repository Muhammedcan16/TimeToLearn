<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

$allowedRoles = ['student', 'teacher', 'admin', 'support'];
$role = trim((string) ($_GET['role'] ?? ''));
if (!in_array($role, $allowedRoles, true) || !auth_is($role)) {
    http_response_code(401);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Oturum gerekli.';
    exit;
}

auth_set_context($role);
$me = auth_user($role);
$meId = (int) ($me['id'] ?? 0);
$msgId = (int) ($_GET['id'] ?? 0);

if ($meId < 1 || $msgId < 1 || !db_available()) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Dosya bulunamadı.';
    exit;
}

chat_attachment_ensure_columns();

try {
    $stmt = db()->prepare(
        'SELECT id, from_user_id, to_user_id, attachment_path, attachment_name, attachment_mime
         FROM chat_messages
         WHERE id = :id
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

$fromId = (int) ($row['from_user_id'] ?? 0);
$toId = (int) ($row['to_user_id'] ?? 0);
if ($meId !== $fromId && $meId !== $toId) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Erişim yok.';
    exit;
}

$path = chat_attachment_absolute_path((string) ($row['attachment_path'] ?? ''));
$name = (string) ($row['attachment_name'] ?? 'dosya');
$mime = (string) ($row['attachment_mime'] ?? 'application/octet-stream');
chat_serve_file($path, $name, $mime);
