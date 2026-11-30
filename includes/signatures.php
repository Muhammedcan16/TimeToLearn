<?php

declare(strict_types=1);

/**
 * Yönetici / öğretmen imza kaydı (sertifikada kullanılır)
 */

function signature_images_dir(): string
{
    $dir = PUBLIC_PATH . '/assets/images/signatures';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    return $dir;
}

function signature_column_ready(): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    if (!db_available()) {
        $ready = false;

        return false;
    }
    try {
        $col = db()->query("SHOW COLUMNS FROM users LIKE 'signature_path'")->fetch();
        $ready = (bool) $col;
    } catch (Throwable $e) {
        $ready = false;
    }

    return $ready;
}

function user_signature_path(int $userId): ?string
{
    if (!signature_column_ready() || $userId < 1) {
        return null;
    }

    $stmt = db()->prepare('SELECT signature_path FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $userId]);
    $path = trim((string) ($stmt->fetchColumn() ?: ''));

    return $path !== '' ? $path : null;
}

function user_signature_url(int $userId): string
{
    $path = user_signature_path($userId);
    if ($path === null) {
        return '';
    }

    return media_url($path);
}

function signature_delete_file(?string $relativePath): void
{
    if ($relativePath === null || $relativePath === '') {
        return;
    }

    $relativePath = ltrim(str_replace(['\\', '..'], ['/', ''], $relativePath), '/');
    if (!preg_match('#^signatures/[a-zA-Z0-9._-]+$#', $relativePath)) {
        return;
    }

    $abs = PUBLIC_PATH . '/assets/images/' . $relativePath;
    if (is_file($abs)) {
        @unlink($abs);
    }
}

/**
 * @return array{ok:bool,error?:string,path?:string}
 */
function user_set_signature_path(int $userId, string $relativePath): array
{
    if (!signature_column_ready() || $userId < 1) {
        return ['ok' => false, 'error' => 'İmza alanı henüz hazır değil. Migration çalıştırın.'];
    }

    $old = user_signature_path($userId);
    $stmt = db()->prepare('UPDATE users SET signature_path = :p WHERE id = :id');
    $stmt->execute(['p' => $relativePath, 'id' => $userId]);

    if ($old !== null && $old !== $relativePath) {
        signature_delete_file($old);
    }

    return ['ok' => true, 'path' => $relativePath];
}

/**
 * @return array{ok:bool,error?:string}
 */
function user_clear_signature(int $userId): array
{
    if (!signature_column_ready() || $userId < 1) {
        return ['ok' => false, 'error' => 'İmza silinemedi.'];
    }

    $old = user_signature_path($userId);
    $stmt = db()->prepare('UPDATE users SET signature_path = NULL WHERE id = :id');
    $stmt->execute(['id' => $userId]);
    signature_delete_file($old);

    return ['ok' => true];
}

/**
 * Canvas data URL (PNG) kaydet.
 *
 * @return array{ok:bool,error?:string,path?:string}
 */
function user_save_signature_data_url(int $userId, string $dataUrl): array
{
    if ($userId < 1) {
        return ['ok' => false, 'error' => 'Oturum gerekli.'];
    }

    $dataUrl = trim($dataUrl);
    if (!preg_match('#^data:image/png;base64,#i', $dataUrl)) {
        return ['ok' => false, 'error' => 'Geçersiz imza verisi.'];
    }

    $raw = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
    if ($raw === false || strlen($raw) < 32) {
        return ['ok' => false, 'error' => 'İmza okunamadı.'];
    }
    if (strlen($raw) > 1.5 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'İmza dosyası çok büyük (max 1.5 MB).'];
    }

    $probe = @imagecreatefromstring($raw);
    if ($probe === false) {
        return ['ok' => false, 'error' => 'Geçerli bir PNG imza değil.'];
    }
    imagedestroy($probe);

    $dir = signature_images_dir();
    $name = 'user-' . $userId . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.png';
    $dest = $dir . '/' . $name;
    if (file_put_contents($dest, $raw) === false) {
        return ['ok' => false, 'error' => 'İmza kaydedilemedi.'];
    }

    return user_set_signature_path($userId, 'signatures/' . $name);
}

/**
 * Yüklenen imza dosyasını kaydet.
 *
 * @param array<string, mixed> $file
 * @return array{ok:bool,error?:string,path?:string}
 */
function user_save_signature_upload(int $userId, array $file): array
{
    if ($userId < 1) {
        return ['ok' => false, 'error' => 'Oturum gerekli.'];
    }

    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Dosya seçilmedi.'];
    }
    if ($error !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Yükleme başarısız.'];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $size = (int) ($file['size'] ?? 0);
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'Geçersiz yükleme.'];
    }
    if ($size < 1 || $size > 2 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Dosya en fazla 2 MB olmalı.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmp);
    $extMap = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];
    if (!isset($extMap[$mime])) {
        return ['ok' => false, 'error' => 'Yalnızca PNG, JPG veya WebP yükleyebilirsiniz.'];
    }

    if (@getimagesize($tmp) === false) {
        return ['ok' => false, 'error' => 'Geçerli bir görsel değil.'];
    }

    $dir = signature_images_dir();
    $name = 'user-' . $userId . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.' . $extMap[$mime];
    $dest = $dir . '/' . $name;

    // Oranı koru, max 900×360 — şeffaflığı PNG/WebP için mümkünse koru
    $saved = signature_save_resized($tmp, $mime, $dest, 900, 360);
    if (!$saved && !move_uploaded_file($tmp, $dest)) {
        return ['ok' => false, 'error' => 'Dosya kaydedilemedi.'];
    }

    return user_set_signature_path($userId, 'signatures/' . $name);
}

function signature_save_resized(string $tmp, string $mime, string $dest, int $maxW, int $maxH): bool
{
    if (!function_exists('imagecreatetruecolor')) {
        return false;
    }

    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($tmp),
        'image/png' => @imagecreatefrompng($tmp),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
        default => false,
    };
    if ($src === false) {
        return false;
    }

    $sw = imagesx($src);
    $sh = imagesy($src);
    if ($sw < 1 || $sh < 1) {
        imagedestroy($src);

        return false;
    }

    $scale = min(1.0, min($maxW / $sw, $maxH / $sh));
    $dw = max(1, (int) round($sw * $scale));
    $dh = max(1, (int) round($sh * $scale));

    $dst = imagecreatetruecolor($dw, $dh);
    if ($dst === false) {
        imagedestroy($src);

        return false;
    }

    if ($mime === 'image/png' || $mime === 'image/webp') {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $dw, $dh, $transparent);
    } else {
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $dw, $dh, $white);
    }

    imagecopyresampled($dst, $src, 0, 0, 0, 0, $dw, $dh, $sw, $sh);
    imagedestroy($src);

    $ok = match ($mime) {
        'image/jpeg' => imagejpeg($dst, $dest, 90),
        'image/png' => imagepng($dst, $dest, 6),
        'image/webp' => function_exists('imagewebp') ? imagewebp($dst, $dest, 90) : false,
        default => false,
    };
    imagedestroy($dst);

    return (bool) $ok;
}

/**
 * Kurs eğitmeninin imza URL’si.
 */
function certificate_instructor_signature_url(int $courseId): string
{
    if (!db_available() || $courseId < 1 || !signature_column_ready()) {
        return '';
    }

    $stmt = db()->prepare(
        'SELECT u.signature_path
         FROM courses c
         INNER JOIN instructors i ON i.id = c.instructor_id
         INNER JOIN users u ON u.id = i.user_id
         WHERE c.id = :cid AND u.signature_path IS NOT NULL AND u.signature_path != ""
         LIMIT 1'
    );
    $stmt->execute(['cid' => $courseId]);
    $path = trim((string) ($stmt->fetchColumn() ?: ''));

    return $path !== '' ? media_url($path) : '';
}

/**
 * Yönetici imza URL’si (aktif admin; mümkünse isim eşleşmesi).
 */
function certificate_admin_signature_url(): string
{
    if (!db_available() || !signature_column_ready()) {
        return '';
    }

    $adminName = certificate_admin_signer_name();

    try {
        $stmt = db()->prepare(
            'SELECT signature_path FROM users
             WHERE role = "admin" AND status = "active"
               AND signature_path IS NOT NULL AND signature_path != ""
               AND name = :name
             ORDER BY id ASC LIMIT 1'
        );
        $stmt->execute(['name' => $adminName]);
        $path = trim((string) ($stmt->fetchColumn() ?: ''));
        if ($path !== '') {
            return media_url($path);
        }

        $path = (string) (db()->query(
            'SELECT signature_path FROM users
             WHERE role = "admin" AND status = "active"
               AND signature_path IS NOT NULL AND signature_path != ""
             ORDER BY id ASC LIMIT 1'
        )->fetchColumn() ?: '');

        return $path !== '' ? media_url($path) : '';
    } catch (Throwable $e) {
        return '';
    }
}

/**
 * Panel imza sayfası POST işleyici.
 *
 * @return array{flash:string,flashType:string}
 */
function panel_handle_signature_post(int $userId): array
{
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error'];
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_draw') {
        $res = user_save_signature_data_url($userId, (string) ($_POST['signature_data'] ?? ''));
        if ($res['ok']) {
            return ['flash' => 'İmzanız kaydedildi.', 'flashType' => 'success'];
        }

        return ['flash' => $res['error'] ?? 'Kayıt başarısız.', 'flashType' => 'error'];
    }

    if ($action === 'save_upload') {
        $res = user_save_signature_upload($userId, $_FILES['signature_file'] ?? []);
        if ($res['ok']) {
            return ['flash' => 'İmza dosyası yüklendi.', 'flashType' => 'success'];
        }

        return ['flash' => $res['error'] ?? 'Yükleme başarısız.', 'flashType' => 'error'];
    }

    if ($action === 'delete') {
        $res = user_clear_signature($userId);
        if ($res['ok']) {
            return ['flash' => 'İmza silindi.', 'flashType' => 'success'];
        }

        return ['flash' => $res['error'] ?? 'Silinemedi.', 'flashType' => 'error'];
    }

    return ['flash' => 'Geçersiz işlem.', 'flashType' => 'error'];
}
