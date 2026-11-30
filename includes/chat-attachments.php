<?php

declare(strict_types=1);

/**
 * Panel / canlı sohbet dosya ekleri.
 */

function chat_attachment_ensure_columns(): void
{
    static $done = false;
    if ($done || !db_available()) {
        return;
    }
    $done = true;

    try {
        $pdo = db();
        $specs = [
            'chat_messages' => [
                'attachment_path' => 'VARCHAR(255) DEFAULT NULL',
                'attachment_name' => 'VARCHAR(255) DEFAULT NULL',
                'attachment_mime' => 'VARCHAR(120) DEFAULT NULL',
                'attachment_size' => 'INT UNSIGNED DEFAULT NULL',
            ],
            'guest_chat_messages' => [
                'attachment_path' => 'VARCHAR(255) DEFAULT NULL',
                'attachment_name' => 'VARCHAR(255) DEFAULT NULL',
                'attachment_mime' => 'VARCHAR(120) DEFAULT NULL',
                'attachment_size' => 'INT UNSIGNED DEFAULT NULL',
            ],
        ];
        foreach ($specs as $table => $cols) {
            foreach ($cols as $name => $ddl) {
                $check = $pdo->query('SHOW COLUMNS FROM `' . $table . '` LIKE ' . $pdo->quote($name))->fetchAll();
                if ($check === []) {
                    $pdo->exec('ALTER TABLE `' . $table . '` ADD COLUMN `' . $name . '` ' . $ddl);
                }
            }
        }
    } catch (Throwable $e) {
        error_log('chat_attachment_ensure_columns: ' . $e->getMessage());
    }
}

/** @return list<string> */
function chat_attachment_allowed_extensions(): array
{
    return ['pdf', 'zip', 'rar', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'txt'];
}

function chat_attachment_max_bytes(): int
{
    return 10 * 1024 * 1024;
}

/**
 * @param array<string,mixed> $file $_FILES item
 * @return array{ok:bool,error?:string,path?:string,name?:string,mime?:string,size?:int}
 */
function chat_store_attachment(array $file, string $bucket = 'internal'): array
{
    $bucket = in_array($bucket, ['internal', 'guest'], true) ? $bucket : 'internal';

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Dosya seçilmedi.'];
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Dosya yüklenemedi.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size < 1) {
        return ['ok' => false, 'error' => 'Dosya boş.'];
    }
    if ($size > chat_attachment_max_bytes()) {
        return ['ok' => false, 'error' => 'Dosya en fazla 10 MB olabilir.'];
    }

    $original = trim((string) ($file['name'] ?? 'dosya'));
    $original = $original !== '' ? $original : 'dosya';
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!in_array($ext, chat_attachment_allowed_extensions(), true)) {
        return ['ok' => false, 'error' => 'İzin verilen türler: pdf, zip, doc, docx, xls, xlsx, png, jpg, txt'];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'Geçersiz yükleme.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) ($finfo->file($tmp) ?: ($file['type'] ?? 'application/octet-stream'));
    $mime = mb_substr($mime, 0, 120);
    if (!security_upload_mime_ok($ext, $mime)) {
        return ['ok' => false, 'error' => 'Dosya türü doğrulanamadı.'];
    }

    $relDir = 'chat/' . $bucket . '/' . date('Y/m');
    $absDir = ROOT_PATH . '/storage/' . $relDir;
    if (!is_dir($absDir) && !mkdir($absDir, 0755, true) && !is_dir($absDir)) {
        return ['ok' => false, 'error' => 'Yükleme klasörü oluşturulamadı.'];
    }

    $safe = bin2hex(random_bytes(12)) . '.' . $ext;
    $abs = $absDir . '/' . $safe;
    if (!move_uploaded_file($tmp, $abs)) {
        return ['ok' => false, 'error' => 'Dosya kaydedilemedi.'];
    }

    return [
        'ok' => true,
        'path' => $relDir . '/' . $safe,
        'name' => mb_substr($original, 0, 200),
        'mime' => $mime,
        'size' => $size,
    ];
}

function chat_attachment_absolute_path(string $relative): string
{
    $abs = security_storage_abs_path($relative, 'chat/');

    return $abs ?? '';
}

/**
 * @param array<string,mixed> $row
 * @return array<string,mixed>|null
 */
function chat_attachment_public(?array $row): ?array
{
    if ($row === null) {
        return null;
    }
    $path = trim((string) ($row['attachment_path'] ?? ''));
    if ($path === '') {
        return null;
    }

    return [
        'name' => (string) ($row['attachment_name'] ?? 'dosya'),
        'mime' => (string) ($row['attachment_mime'] ?? ''),
        'size' => (int) ($row['attachment_size'] ?? 0),
        'is_image' => str_starts_with(strtolower((string) ($row['attachment_mime'] ?? '')), 'image/'),
    ];
}

function chat_attachment_size_label(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1024 * 1024) {
        return number_format($bytes / 1024, 1, ',', '.') . ' KB';
    }

    return number_format($bytes / (1024 * 1024), 1, ',', '.') . ' MB';
}

/**
 * Dosya eki için HTML (kaçışlı).
 *
 * @param array<string,mixed>|null $att
 */
function chat_attachment_markup(?array $att): string
{
    if ($att === null || empty($att['url'])) {
        return '';
    }
    $name = (string) ($att['name'] ?? 'dosya');
    $url = (string) $att['url'];
    $size = (int) ($att['size'] ?? 0);
    $isImage = !empty($att['is_image']);
    $sizeLabel = $size > 0 ? chat_attachment_size_label($size) : '';

    if ($isImage) {
        return '<a class="chat-attach chat-attach-image" href="' . e($url) . '" target="_blank" rel="noopener">'
            . '<img src="' . e($url) . '" alt="' . e($name) . '" loading="lazy">'
            . '<span class="chat-attach-name">' . e($name) . ($sizeLabel !== '' ? ' · ' . e($sizeLabel) : '') . '</span>'
            . '</a>';
    }

    return '<a class="chat-attach" href="' . e($url) . '" target="_blank" rel="noopener" download>'
        . '<span class="chat-attach-icon" aria-hidden="true">'
        . '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>'
        . '</span>'
        . '<span class="chat-attach-meta"><strong>' . e($name) . '</strong>'
        . ($sizeLabel !== '' ? '<span>' . e($sizeLabel) . '</span>' : '')
        . '</span></a>';
}

/**
 * Otomatik "📎 dosya" gövdesini gizle (ek varsa).
 */
function chat_message_visible_body(string $body, ?array $att): string
{
    $body = trim($body);
    if ($att === null) {
        return $body;
    }
    $name = (string) ($att['name'] ?? 'Dosya');
    if ($body === '📎 ' . $name || $body === '📎 Dosya' || $body === '') {
        return '';
    }

    return $body;
}

function chat_attachment_download_url_internal(int $messageId, string $role): string
{
    return url('api/chat-file.php?id=' . $messageId . '&role=' . rawurlencode($role));
}

function chat_attachment_download_url_guest(int $messageId, string $token = ''): string
{
    $q = 'id=' . $messageId;
    if ($token !== '') {
        $q .= '&token=' . rawurlencode($token);
    }

    return url('api/guest-chat-file.php?' . $q);
}

/**
 * @param array<string,mixed> $row DB/message row
 * @return array<string,mixed>
 */
function support_chat_format_message(array $row, ?string $viewerRole = null): array
{
    $att = chat_attachment_public($row);
    $id = (int) ($row['id'] ?? $row['from_id'] ?? 0);
    // id is message id
    $msgId = (int) ($row['id'] ?? 0);
    $out = [
        'id' => (string) $msgId,
        'thread_key' => (string) ($row['thread_key'] ?? ''),
        'from_id' => (int) ($row['from_id'] ?? $row['from_user_id'] ?? 0),
        'to_id' => (int) ($row['to_id'] ?? $row['to_user_id'] ?? 0),
        'body' => (string) ($row['body'] ?? ''),
        'created_at' => (string) ($row['created_at'] ?? ''),
        'read_at' => isset($row['read_at']) && $row['read_at'] !== null ? (string) $row['read_at'] : null,
        'attachment' => $att,
    ];
    if ($att !== null && $msgId > 0) {
        $role = $viewerRole ?? (string) (auth_context() ?? ($GLOBALS['panelRole'] ?? 'student'));
        $out['attachment']['url'] = chat_attachment_download_url_internal($msgId, $role);
    }

    return $out;
}

function chat_serve_file(string $absolutePath, string $downloadName, string $mime): void
{
    if ($absolutePath === '' || !is_readable($absolutePath)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Dosya bulunamadı.';
        exit;
    }

    $mime = $mime !== '' ? $mime : 'application/octet-stream';
    $isImage = str_starts_with(strtolower($mime), 'image/');
    $disposition = $isImage ? 'inline' : 'attachment';
    $safeName = str_replace(['"', "\r", "\n"], '', $downloadName);

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) filesize($absolutePath));
    header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
    header('Cache-Control: private, max-age=0, must-revalidate');
    readfile($absolutePath);
    exit;
}
