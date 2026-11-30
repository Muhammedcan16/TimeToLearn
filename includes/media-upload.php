<?php

declare(strict_types=1);

/**
 * Kurs / eğitmen görsel yükleme
 */

/** @return array<string, array<string, mixed>> */
function media_image_specs(): array
{
    return [
        'course' => [
            'label' => 'Kurs görseli',
            'subdir' => 'courses',
            'ratio' => '4:3',
            'width' => 1200,
            'height' => 900,
            'max_bytes' => 2 * 1024 * 1024,
            'hint' => 'Önerilen boyut: 1200×900 px (4:3 yatay). JPG veya PNG, en fazla 2 MB. Liste kartları ve kurs detayında kullanılır.',
        ],
        'instructor' => [
            'label' => 'Eğitmen fotoğrafı',
            'subdir' => 'instructors',
            'ratio' => '1:1',
            'width' => 1000,
            'height' => 1000,
            'max_bytes' => 2 * 1024 * 1024,
            'hint' => 'Önerilen boyut: 1000×1000 px (kare). JPG veya PNG, en fazla 2 MB. Ana sayfa, eğitmenler listesi ve profilde kullanılır.',
        ],
        'partner' => [
            'label' => 'Referans logo',
            'subdir' => 'partners',
            'ratio' => 'yatay',
            'width' => 480,
            'height' => 160,
            'max_bytes' => 1024 * 1024,
            'hint' => 'Önerilen: 480×160 px (yatay logo). PNG (şeffaf) veya SVG yerine PNG/WebP, en fazla 1 MB. Ana sayfada ince şeritte gösterilir.',
        ],
        'livestream' => [
            'label' => 'Canlı yayın kapak görseli',
            'subdir' => 'livestreams',
            'ratio' => '16:9',
            'width' => 1280,
            'height' => 720,
            'max_bytes' => 2 * 1024 * 1024,
            'hint' => 'Önerilen: 1280×720 px (16:9). JPG veya PNG, en fazla 2 MB.',
        ],
    ];
}

function media_image_spec(string $type): ?array
{
    $specs = media_image_specs();

    return $specs[$type] ?? null;
}

function media_images_dir(string $subdir = ''): string
{
    $base = PUBLIC_PATH . '/assets/images';
    $subdir = trim(str_replace(['..', '\\'], '', $subdir), '/');

    return $subdir === '' ? $base : $base . '/' . $subdir;
}

/**
 * DB’de saklanan göreli yolu (örn. courses/foo.jpg) → public URL
 */
function media_url(?string $path): string
{
    if ($path === null || $path === '') {
        return '';
    }

    $path = ltrim(str_replace('\\', '/', $path), '/');
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }

    return asset('images/' . $path);
}

/**
 * Eski dosyayı sil (yalnızca images/courses veya images/instructors altı)
 */
function media_delete_file(?string $relativePath): void
{
    if ($relativePath === null || $relativePath === '') {
        return;
    }

    $relativePath = ltrim(str_replace(['\\', '..'], ['/', ''], $relativePath), '/');
    if (!preg_match('#^(courses|instructors|partners)/[a-zA-Z0-9._-]+$#', $relativePath)) {
        return;
    }

    $abs = media_images_dir() . '/' . $relativePath;
    if (is_file($abs)) {
        @unlink($abs);
    }
}

/**
 * @param array<string, mixed> $file $_FILES öğesi
 * @return array{ok:bool,path?:string,error?:string}
 */
function media_upload_image(array $file, string $type, string $basenameHint = ''): array
{
    $spec = media_image_spec($type);
    if ($spec === null) {
        return ['ok' => false, 'error' => 'Geçersiz görsel türü.'];
    }

    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Dosya seçilmedi.'];
    }
    if ($error !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Yükleme başarısız (kod: ' . $error . ').'];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $size = (int) ($file['size'] ?? 0);
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'Geçersiz yükleme.'];
    }
    if ($size < 1 || $size > (int) $spec['max_bytes']) {
        $mb = max(1, (int) ceil(((int) $spec['max_bytes']) / (1024 * 1024)));

        return ['ok' => false, 'error' => 'Dosya boyutu en fazla ' . $mb . ' MB olmalı.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmp);
    $extMap = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($extMap[$mime])) {
        return ['ok' => false, 'error' => 'Yalnızca JPG, PNG veya WebP yükleyebilirsiniz.'];
    }

    $info = @getimagesize($tmp);
    if ($info === false) {
        return ['ok' => false, 'error' => 'Geçerli bir görsel dosyası değil.'];
    }

    $dir = media_images_dir((string) $spec['subdir']);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return ['ok' => false, 'error' => 'Görsel klasörü oluşturulamadı.'];
    }

    $hint = preg_replace('/[^a-z0-9]+/i', '-', mb_strtolower($basenameHint !== '' ? $basenameHint : 'img')) ?? 'img';
    $hint = trim($hint, '-') ?: 'img';
    $hint = mb_substr($hint, 0, 40);
    $name = $hint . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.' . $extMap[$mime];
    $dest = $dir . '/' . $name;

    $targetW = (int) $spec['width'];
    $targetH = (int) $spec['height'];
    $saved = media_save_resized($tmp, $mime, $dest, $targetW, $targetH);
    if (!$saved) {
        if (!move_uploaded_file($tmp, $dest)) {
            return ['ok' => false, 'error' => 'Dosya kaydedilemedi.'];
        }
    }

    return ['ok' => true, 'path' => $spec['subdir'] . '/' . $name];
}

/**
 * Oranı koruyarak max kutuya sığdırır; gerekirse GD ile yeniden boyutlandırır.
 */
function media_save_resized(string $tmp, string $mime, string $dest, int $maxW, int $maxH): bool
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
    }

    imagecopyresampled($dst, $src, 0, 0, 0, 0, $dw, $dh, $sw, $sh);
    imagedestroy($src);

    $ok = match ($mime) {
        'image/jpeg' => imagejpeg($dst, $dest, 85),
        'image/png' => imagepng($dst, $dest, 6),
        'image/webp' => function_exists('imagewebp') ? imagewebp($dst, $dest, 85) : false,
        default => false,
    };
    imagedestroy($dst);

    return (bool) $ok;
}

/**
 * Panelde boyut bilgisi + dosya input
 *
 * @param array<string, mixed>|null $currentImagePath DB image path
 */
function media_upload_field(string $type, string $inputName = 'image_file', ?string $currentPath = null): void
{
    $spec = media_image_spec($type);
    if ($spec === null) {
        return;
    }
    ?>
    <div class="form-group ap-media-upload">
        <label for="<?= e($inputName) ?>"><?= e((string) $spec['label']) ?></label>
        <p class="panel-muted ap-media-hint"><?= e((string) $spec['hint']) ?></p>
        <p class="ap-media-size">
            <strong><?= (int) $spec['width'] ?>×<?= (int) $spec['height'] ?> px</strong>
            · oran <?= e((string) $spec['ratio']) ?>
        </p>
        <?php if ($currentPath): ?>
            <div class="ap-media-preview">
                <?php
                $previewW = $type === 'instructor' ? 120 : ($type === 'partner' ? 160 : 160);
                $previewH = $type === 'instructor' ? 120 : ($type === 'partner' ? 54 : 120);
                ?>
                <img src="<?= e(media_url($currentPath)) ?>" alt="Mevcut görsel"
                     width="<?= $previewW ?>" height="<?= $previewH ?>"
                     style="width:<?= $previewW ?>px;height:<?= $previewH ?>px;">
                <span class="panel-muted">Mevcut görsel — yeni dosya seçerseniz değişir.</span>
            </div>
            <label class="ap-media-remove">
                <input type="checkbox" name="remove_image" value="1">
                Görseli kaldır
            </label>
        <?php endif; ?>
        <input id="<?= e($inputName) ?>" type="file" name="<?= e($inputName) ?>"
               accept="image/jpeg,image/png,image/webp">
    </div>
    <?php
}
