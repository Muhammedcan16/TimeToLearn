<?php

declare(strict_types=1);

/**
 * Güvenlik yardımcıları — başlıklar, rate limit, yükleme MIME.
 */

function security_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    $proto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));

    return $proto === 'https';
}

function security_send_headers(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    if (security_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

function security_client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        return $ip;
    }

    return '0.0.0.0';
}

/**
 * Basit dosya tabanlı rate limit.
 * @return bool true = izin ver
 */
function security_rate_limit(string $bucket, int $maxAttempts, int $windowSeconds): bool
{
    $maxAttempts = max(1, $maxAttempts);
    $windowSeconds = max(1, $windowSeconds);
    $ip = security_client_ip();
    $key = hash('sha256', $bucket . '|' . $ip);
    $dir = ROOT_PATH . '/storage/rate-limit';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return false;
    }

    $file = $dir . '/' . $key . '.json';
    $now = time();
    $data = ['start' => $now, 'count' => 0];

    $fp = @fopen($file, 'c+');
    if ($fp === false) {
        return false;
    }

    try {
        flock($fp, LOCK_EX);
        $raw = stream_get_contents($fp);
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        $start = (int) ($data['start'] ?? $now);
        $count = (int) ($data['count'] ?? 0);
        if ($now - $start >= $windowSeconds) {
            $start = $now;
            $count = 0;
        }

        $count++;
        $allowed = $count <= $maxAttempts;

        rewind($fp);
        ftruncate($fp, 0);
        fwrite($fp, json_encode(['start' => $start, 'count' => $count], JSON_UNESCAPED_UNICODE));
        fflush($fp);

        return $allowed;
    } finally {
        flock($fp, LOCK_UN);
        fclose($fp);
    }
}

/** @return array<string, list<string>> ext => mime list */
function security_upload_mime_map(): array
{
    return [
        'pdf' => ['application/pdf'],
        'txt' => ['text/plain', 'text/plain; charset=utf-8', 'application/octet-stream'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'doc' => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'xls' => ['application/vnd.ms-excel', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'zip' => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
        'rar' => ['application/x-rar-compressed', 'application/vnd.rar', 'application/octet-stream'],
    ];
}

function security_upload_mime_ok(string $ext, string $mime): bool
{
    $ext = strtolower($ext);
    $mime = strtolower(trim(explode(';', $mime)[0] ?? $mime));
    $map = security_upload_mime_map();
    if (!isset($map[$ext])) {
        return false;
    }

    return in_array($mime, $map[$ext], true);
}

/**
 * storage altındaki relative path'i doğrula.
 * @return string|null absolute path
 */
function security_storage_abs_path(string $relative, string $requiredPrefix = 'uploads/'): ?string
{
    $relative = str_replace('\\', '/', ltrim($relative, '/'));
    if ($relative === '' || str_contains($relative, '..')) {
        return null;
    }
    $requiredPrefix = str_replace('\\', '/', ltrim($requiredPrefix, '/'));
    if ($requiredPrefix !== '' && !str_starts_with($relative, $requiredPrefix)) {
        return null;
    }

    $root = realpath(ROOT_PATH . '/storage');
    if ($root === false) {
        return null;
    }

    $abs = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    $real = realpath($abs);
    if ($real === false || !str_starts_with($real, $root)) {
        return null;
    }

    return $real;
}

function security_password_min_length(): int
{
    return 8;
}

/** AES-256-GCM anahtarı (URL_SECRET türevi). */
function security_password_vault_key(): string
{
    $secret = trim((string) (getenv('URL_SECRET') ?: ''));
    if ($secret === '' || $secret === 'degistir-bunu-uzun-rastgele-bir-anahtar') {
        $secret = trim((string) (getenv('ADMIN_PASSWORD') ?: 'timetolearn-local-vault'));
    }

    return hash('sha256', 'ttl-pw-vault-v1|' . $secret, true);
}

/**
 * Şifre kasası (admin’in düz şifreyi görmesi). Varsayılan kapalı.
 * Açmak için .env → PASSWORD_VAULT_ENABLED=1
 */
function security_password_vault_enabled(): bool
{
    $raw = strtolower(trim((string) (getenv('PASSWORD_VAULT_ENABLED') ?: '0')));

    return in_array($raw, ['1', 'true', 'yes', 'on'], true);
}

function security_password_vault_has(?string $sealed): bool
{
    return is_string($sealed) && str_starts_with($sealed, 'enc:v1:');
}

/** Düz şifreyi saklamak için mühürle (password_hint kolonuna). Vault kapalıysa null. */
function security_password_vault_seal(string $plain): ?string
{
    if (!security_password_vault_enabled()) {
        return null;
    }

    $plain = trim($plain);
    if ($plain === '' || !function_exists('openssl_encrypt')) {
        return null;
    }

    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', security_password_vault_key(), OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($cipher === false || $tag === '') {
        return null;
    }

    return 'enc:v1:' . base64_encode($iv . $tag . $cipher);
}

/** Mühürlü şifreyi aç. Vault kapalı / eski düz metin / geçersiz → null. */
function security_password_vault_open(?string $sealed): ?string
{
    if (!security_password_vault_enabled()) {
        return null;
    }
    if (!security_password_vault_has($sealed) || !function_exists('openssl_decrypt')) {
        return null;
    }

    $raw = base64_decode(substr((string) $sealed, 7), true);
    if ($raw === false || strlen($raw) < 29) {
        return null;
    }

    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', security_password_vault_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($plain === false || $plain === '') {
        return null;
    }

    return $plain;
}
