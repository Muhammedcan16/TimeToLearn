<?php

declare(strict_types=1);

/**
 * Sertifika HTML şablonu, indirme ve seri no doğrulama
 */

function certificate_storage_dir(): string
{
    $dir = ROOT_PATH . '/storage/certificates';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    return $dir;
}

/** Liste ekranlarında kısmi gizleme (sertifika belgesinde kullanılmaz). */
function certificate_mask_tc(string $tc): string
{
    $tc = preg_replace('/\D+/', '', $tc) ?? '';
    if (strlen($tc) < 5) {
        return $tc;
    }

    return substr($tc, 0, 3) . '*****' . substr($tc, -3);
}

function certificate_format_tc(string $tc): string
{
    $tc = preg_replace('/\D+/', '', $tc) ?? '';

    return $tc;
}

function certificate_normalize_code(string $code): string
{
    $code = strtoupper(trim($code));
    $code = preg_replace('/\s+/', '', $code) ?? '';

    return $code;
}

function certificate_generate_serial(): string
{
    return 'TTL-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
}

function certificate_public_url(string $code): string
{
    return url('sertifika/' . rawurlencode(certificate_normalize_code($code)));
}

function certificate_download_url(string $code): string
{
    return url('sertifika/' . rawurlencode(certificate_normalize_code($code)) . '?indir=1');
}

function certificate_verify_url(): string
{
    return url('sertifika-dogrula');
}

/** Yerel dosyayı data-URI’ye çevir (HTML/PDF’de logo kaybını önler). */
function certificate_file_data_uri(string $absPath): string
{
    if (!is_file($absPath) || !is_readable($absPath)) {
        return '';
    }

    $bin = @file_get_contents($absPath);
    if ($bin === false || $bin === '') {
        return '';
    }

    $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
    $mime = match ($ext) {
        'jpg', 'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'svg' => 'image/svg+xml',
        default => 'image/png',
    };

    return 'data:' . $mime . ';base64,' . base64_encode($bin);
}

/** Marka dosyası (primary/mark/favicon) → data-URI. */
function certificate_brand_data_uri(string $which = 'mark'): string
{
    $map = [
        'primary' => 'images/brand/primary/timetolearn.png',
        'mark' => 'images/brand/mark/ikon.png',
        'favicon' => 'images/brand/favicon/favicon.png',
    ];
    $rel = $map[$which] ?? $map['mark'];

    return certificate_file_data_uri(PUBLIC_PATH . '/assets/' . $rel);
}

/**
 * Hazır mühür görseli (altın halka + lacivert + beyaz logo).
 * Tek PNG — CSS/PDF’de bozulmaz.
 */
function certificate_mark_seal_data_uri(): string
{
    $seal = PUBLIC_PATH . '/assets/images/brand/mark/muhur.png';
    $uri = certificate_file_data_uri($seal);
    if ($uri !== '') {
        return $uri;
    }

    return certificate_brand_data_uri('mark');
}

/** Doğrulama QR’ı — yerel üretim (ağ gerekmez). */
function certificate_qr_data_uri(string $payload, int $size = 160): string
{
    $payload = trim($payload);
    if ($payload === '') {
        return '';
    }

    try {
        if (class_exists(\Endroid\QrCode\Builder\Builder::class)) {
            $result = \Endroid\QrCode\Builder\Builder::create()
                ->writer(new \Endroid\QrCode\Writer\PngWriter())
                ->data($payload)
                ->encoding(new \Endroid\QrCode\Encoding\Encoding('UTF-8'))
                ->size($size)
                ->margin(2)
                ->build();

            return 'data:image/png;base64,' . base64_encode($result->getString());
        }
    } catch (Throwable $e) {
        error_log('certificate_qr_data_uri: ' . $e->getMessage());
    }

    // Yedek: dış API
    return certificate_embed_image(
        'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size . '&margin=2&data=' . rawurlencode($payload)
    );
}

/**
 * Web URL veya göreli yolu yerel dosya / data-URI’ye çözümle.
 * İmza ve medya URL’leri için.
 */
function certificate_embed_image(string $urlOrPath): string
{
    $raw = trim($urlOrPath);
    if ($raw === '') {
        return '';
    }

    if (str_starts_with($raw, 'data:')) {
        return $raw;
    }

    // Zaten public assets altı göreli
    $path = $raw;
    if (preg_match('#(/assets/images/|images/)(.+)$#', $raw, $m)) {
        $candidate = PUBLIC_PATH . '/assets/images/' . ltrim($m[2], '/');
        $uri = certificate_file_data_uri($candidate);
        if ($uri !== '') {
            return $uri;
        }
    }

    // signatures/foo.png gibi DB yolu
    if (!str_contains($raw, '://') && !str_starts_with($raw, '/')) {
        $candidate = PUBLIC_PATH . '/assets/images/' . ltrim(str_replace('\\', '/', $raw), '/');
        $uri = certificate_file_data_uri($candidate);
        if ($uri !== '') {
            return $uri;
        }
    }

    // HTTP(S) — QR vb.
    if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
        $ctx = stream_context_create([
            'http' => ['timeout' => 8, 'ignore_errors' => true],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $bin = @file_get_contents($raw, false, $ctx);
        if ($bin !== false && $bin !== '') {
            $mime = 'image/png';
            if (str_starts_with($bin, "\xFF\xD8")) {
                $mime = 'image/jpeg';
            }

            return 'data:' . $mime . ';base64,' . base64_encode($bin);
        }
    }

    return $raw;
}

function certificate_admin_signer_name(): string
{
    $fromEnv = trim((string) (getenv('CERT_ADMIN_NAME') ?: ''));
    if ($fromEnv !== '') {
        return $fromEnv;
    }

    $fromConfig = trim((string) (($GLOBALS['config']['company']['responsible'] ?? '') ?: ''));
    if ($fromConfig !== '') {
        return $fromConfig;
    }

    if (db_available()) {
        try {
            $name = db()->query(
                'SELECT name FROM users WHERE role = "admin" AND status = "active" ORDER BY id ASC LIMIT 1'
            )->fetchColumn();
            if (is_string($name) && trim($name) !== '') {
                return trim($name);
            }
        } catch (Throwable $e) {
            // ignore
        }
    }

    return 'Yönetici';
}

/**
 * @param array{
 *   code:string,
 *   recipient_name:string,
 *   tc_kimlik:string,
 *   course_title:string,
 *   issued_at:string,
 *   instructor_name?:string,
 *   admin_name?:string,
 *   instructor_signature_url?:string,
 *   admin_signature_url?:string,
 *   download_url?:string
 * } $data
 */
function certificate_render_html(array $data): string
{
    $name = e($data['recipient_name']);
    $tc = e(certificate_format_tc($data['tc_kimlik']));
    $course = e($data['course_title']);
    $code = e($data['code']);
    $date = e($data['issued_at']);
    $instructor = e($data['instructor_name'] ?? 'TimeToLearn');
    $admin = e($data['admin_name'] ?? certificate_admin_signer_name());
    $instructorSig = certificate_embed_image(trim((string) ($data['instructor_signature_url'] ?? '')));
    $adminSig = certificate_embed_image(trim((string) ($data['admin_signature_url'] ?? '')));
    $instructorSigHtml = $instructorSig !== ''
        ? '<img class="sign-img" src="' . e($instructorSig) . '" alt="">'
        : '';
    $adminSigHtml = $adminSig !== ''
        ? '<img class="sign-img" src="' . e($adminSig) . '" alt="">'
        : '';
    $brand = e(($GLOBALS['config']['name'] ?? 'TimeToLearn'));
    $downloadUrl = e($data['download_url'] ?? certificate_download_url($data['code']));
    $qrUrl = e(certificate_qr_data_uri(certificate_public_url($data['code'])));
    $homeUrl = e(url());
    $faviconTags = brand_favicon_tags();
    $logoUrl = e(certificate_brand_data_uri('primary') ?: brand_asset('primary'));
    $markUrl = e(certificate_brand_data_uri('mark') ?: brand_asset('mark'));
    $sealMarkUrl = e(certificate_mark_seal_data_uri() ?: $markUrl);

    return <<<HTML
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Başarı Sertifikası: {$name} · {$code}</title>
{$faviconTags}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600;1,700&family=Source+Serif+4:opsz,wght@8..60,400;8..60,600;8..60,700&display=swap" rel="stylesheet">
<style>
  @page { size: 297mm 190mm; margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  html, body { margin: 0; padding: 0; }
  body {
    min-height: 100vh;
    display: grid;
    place-items: center;
    background: #b8c0cc;
    font-family: "Source Serif 4", Georgia, "Times New Roman", serif;
    color: #1a1a1a;
    padding: 4.2rem 1rem 2rem;
  }

  .toolbar {
    position: fixed; top: 0; left: 0; right: 0; z-index: 50;
    display: flex; flex-direction: column; gap: .35rem;
    padding: .65rem 1rem;
    background: #0b2a5b; color: #fff;
    font-family: system-ui, sans-serif;
  }
  .toolbar-row {
    display: flex; flex-wrap: wrap; align-items: center;
    justify-content: space-between; gap: .5rem .75rem;
  }
  .toolbar-brand { line-height: 0; }
  .toolbar-brand img { height: 30px; width: auto; max-width: 160px; object-fit: contain; }
  .toolbar-actions { display: flex; flex-wrap: wrap; gap: .4rem; margin-left: auto; }
  .toolbar a.btn, .toolbar button {
    appearance: none; border: 0; border-radius: 6px;
    padding: .48rem .95rem; font: inherit; font-weight: 700; font-size: .8rem;
    cursor: pointer; text-decoration: none; color: #0b2a5b; background: #fff;
  }
  .toolbar a.btn.is-primary { background: #c9a227; color: #111; }

  .sheet {
    width: 297mm;
    height: 190mm;
    max-width: min(297mm, 96vw);
    max-height: min(190mm, calc(96vw * 190 / 297));
    position: relative;
    background: #fff;
    box-shadow: 0 18px 48px rgba(11, 42, 91, .25);
    overflow: hidden;
  }

  .band {
    position: absolute; inset: 0; z-index: 0;
    background:
      repeating-linear-gradient(45deg, rgba(255,255,255,.04) 0 2px, transparent 2px 7px),
      linear-gradient(135deg, #3a6cb0, #0b2a5b 40%, #0a234c 70%, #2a5694);
  }
  .band > i {
    position: absolute; inset: 6mm;
    background:
      radial-gradient(ellipse 65% 50% at 50% 40%, rgba(201,162,39,.06), transparent 72%),
      #fffef9;
    display: block;
  }

  .gold {
    position: absolute; inset: 6mm; z-index: 1; pointer-events: none;
    box-shadow:
      inset 0 0 0 0.45mm #0b2a5b,
      inset 0 0 0 1.5mm #c9a227,
      inset 0 0 0 2mm #0b2a5b,
      inset 0 0 0 2.6mm #e6c65c;
  }
  .gold::after {
    content: "";
    position: absolute; inset: 2.2mm;
    border: 0.3mm solid rgba(184,134,11,.45);
  }

  /* Diploma köşe süslemeleri */
  .corner {
    position: absolute; z-index: 3; width: 26mm; height: 26mm; pointer-events: none;
  }
  .corner svg { width: 100%; height: 100%; display: block; }
  .corner.tl { top: 8.5mm; left: 8.5mm; }
  .corner.tr { top: 8.5mm; right: 8.5mm; transform: scaleX(-1); }
  .corner.bl { bottom: 8.5mm; left: 8.5mm; width: 22mm; height: 22mm; transform: scaleY(-1); }
  .corner.br { bottom: 8.5mm; right: 8.5mm; width: 22mm; height: 22mm; transform: scale(-1); }

  /* Yan filigran süs */
  .flourish {
    position: absolute; z-index: 3; width: 7mm; height: 38mm; pointer-events: none;
    top: 48%; transform: translateY(-50%);
  }
  .flourish svg { width: 100%; height: 100%; display: block; }
  .flourish.left { left: 9.5mm; }
  .flourish.right { right: 9.5mm; transform: translateY(-50%) scaleX(-1); }

  .page {
    position: absolute;
    z-index: 2;
    left: 17mm; right: 17mm;
    top: 12mm; bottom: 14mm;
    display: grid;
    grid-template-rows:
      11mm
      26mm
      30mm
      1fr
      42mm;
    row-gap: 0;
  }

  .head {
    display: grid;
    grid-template-columns: 1fr 1fr;
    align-items: center;
    column-gap: 6mm;
  }
  .meta {
    font-size: 2.8mm;
    line-height: 1.4;
    color: #333;
    padding-left: 8mm;
  }
  .meta.right {
    text-align: right;
    padding-left: 0;
    padding-right: 8mm;
  }
  .meta b {
    display: block;
    font-size: 2.4mm;
    font-weight: 700;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: #0b2a5b;
    margin-bottom: 0.5mm;
  }
  .meta span { display: block; font-size: 3.1mm; font-weight: 700; word-break: break-word; }

  .titles {
    text-align: center;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    align-items: center;
    padding: 0 12mm 1mm;
  }
  .titles .brand-logo {
    display: block;
    height: 11mm;
    width: auto;
    max-width: 68mm;
    object-fit: contain;
    margin: 0 auto 1.5mm;
  }
  .titles h1 {
    margin: 0;
    font-family: "Cormorant Garamond", Georgia, serif;
    font-size: 9.5mm;
    font-weight: 700;
    line-height: .95;
    letter-spacing: .015em;
    color: #0b2a5b;
  }

  .ornament {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 2.5mm;
    margin: 0 0 3.5mm;
    flex-shrink: 0;
  }
  .ornament i {
    display: block;
    height: 0.4mm;
    width: 32mm;
    background: linear-gradient(90deg, transparent, #c9a227 20%, #e6c65c 50%, #c9a227 80%, transparent);
  }
  .ornament span {
    width: 2.4mm; height: 2.4mm;
    border: 0.4mm solid #c9a227;
    background: rgba(201,162,39,.15);
    transform: rotate(45deg);
    flex-shrink: 0;
  }

  .who {
    text-align: center;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    align-items: center;
    padding: 2mm 12mm 0;
  }
  .who .label {
    font-size: 2.6mm;
    font-weight: 600;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: #6a6a6a;
    margin: 0 0 2.5mm;
  }
  .who .name {
    font-family: "Cormorant Garamond", Georgia, serif;
    font-size: 11.5mm;
    font-weight: 700;
    font-style: italic;
    line-height: 1;
    color: #111;
    margin: 0;
  }
  .who .tc {
    margin-top: 2mm;
    font-size: 3.5mm;
    font-weight: 700;
    letter-spacing: .1em;
    color: #222;
  }

  .bodies {
    display: block;
    text-align: center;
    padding: 3mm 18mm 0;
    width: 100%;
  }
  .bodies p {
    margin: 0 auto;
    max-width: 200mm;
    font-size: 4.5mm;
    line-height: 1.7;
    text-align: center;
    color: #222;
  }
  .bodies strong {
    font-weight: 700;
    color: #0b2a5b;
  }
  .bodies .course {
    display: inline-block;
    margin: 3.5mm 0;
    padding: 0 2mm;
    font-family: "Cormorant Garamond", Georgia, serif;
    font-size: 6.2mm;
    font-weight: 700;
    font-style: italic;
    color: #0b2a5b;
    line-height: 1.35;
  }

  /* Alt: QR | eğitmen | mühür | yönetim — simetrik, kesilmesin */
  .foot {
    position: relative;
    display: grid;
    grid-template-columns: 1fr 34mm 1fr;
    column-gap: 6mm;
    align-items: end;
    justify-items: center;
    padding: 0 20mm 0.5mm;
  }
  .qr-box {
    position: absolute;
    left: 3mm;
    bottom: 0.5mm;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-end;
    gap: 0.8mm;
    z-index: 2;
  }
  .qr-box img {
    width: 13mm; height: 13mm;
    border: 0.25mm solid #c9a227;
    padding: 0.5mm;
    background: #fff;
    display: block;
  }
  .qr-box span {
    font-size: 1.7mm;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: #666;
    text-align: center;
    line-height: 1.2;
  }

  .sign {
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-end;
    min-height: 0;
    width: 100%;
    padding-bottom: 0;
  }
  .sign-img {
    display: block;
    max-width: 44mm;
    height: 9mm;
    object-fit: contain;
    object-position: center bottom;
    margin: 0 auto 0.5mm;
  }
  .sign .rule {
    width: 50mm;
    max-width: 90%;
    border-top: 0.35mm solid #333;
    padding-top: 1mm;
    margin: 0 auto;
    text-align: center;
  }
  .sign .rule strong {
    display: block;
    font-size: 3mm;
    font-weight: 700;
    line-height: 1.2;
    text-align: center;
  }
  .sign .rule span {
    display: block;
    margin-top: 0.25mm;
    font-size: 2.3mm;
    color: #555;
    text-align: center;
  }

  /* Hazır mühür PNG */
  .seal-wrap {
    display: flex;
    align-items: flex-end;
    justify-content: center;
    padding-bottom: 6mm;
    width: 100%;
  }
  .seal-img {
    display: block;
    width: 28mm;
    height: 28mm;
    object-fit: contain;
  }

  body.is-pdf,
  body.is-pdf * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  body.is-pdf {
    background: #fff !important;
    padding: 0 !important;
    margin: 0 !important;
    min-height: 0 !important;
    display: block !important;
    width: 297mm;
    height: 190mm;
    overflow: hidden;
  }
  body.is-pdf .no-print { display: none !important; }
  body.is-pdf .sheet {
    width: 297mm !important;
    height: 190mm !important;
    max-width: none !important;
    max-height: none !important;
    box-shadow: none !important;
    margin: 0 !important;
    page-break-after: avoid;
    page-break-inside: avoid;
  }
  @media print {
    html, body {
      background: #fff !important;
      padding: 0 !important;
      margin: 0 !important;
      min-height: 0 !important;
      display: block !important;
      width: 297mm;
      height: 190mm;
      overflow: hidden;
    }
    .sheet {
      width: 297mm !important;
      height: 190mm !important;
      max-width: none !important;
      max-height: none !important;
      box-shadow: none !important;
      margin: 0 !important;
      page-break-after: avoid;
      page-break-inside: avoid;
    }
    .no-print { display: none !important; }
  }
  @media screen and (max-width: 900px) {
    body { padding: 5.2rem .6rem 1.2rem; }
    .sheet {
      width: 100%;
      height: auto;
      max-width: 100%;
      max-height: none;
      aspect-ratio: 297 / 190;
    }
  }
</style>
</head>
<body>
  <div class="toolbar no-print">
    <div class="toolbar-row">
      <a class="toolbar-brand" href="{$homeUrl}" aria-label="{$brand}">
        <img src="{$logoUrl}" alt="{$brand}" width="160" height="34" decoding="async">
      </a>
      <div class="toolbar-actions">
        <a class="btn is-primary" href="{$downloadUrl}">İndir PDF</a>
      </div>
    </div>
  </div>

  <div class="sheet">
    <div class="band" aria-hidden="true"><i></i></div>
    <div class="gold" aria-hidden="true"></div>

    <div class="corner tl" aria-hidden="true">
      <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M8 8h42M8 8v42" stroke="#0b2a5b" stroke-width="2.2"/>
        <path d="M8 8h34M8 8v34" stroke="#c9a227" stroke-width="1.4"/>
        <path d="M14 14 C28 12, 40 20, 48 36 C36 28, 22 24, 14 14Z" fill="#0b2a5b" opacity=".9"/>
        <path d="M14 14 C26 18, 34 30, 36 48 C28 36, 18 26, 14 14Z" fill="#c9a227"/>
        <circle cx="22" cy="22" r="3.2" fill="#e6c65c" stroke="#0b2a5b" stroke-width="0.8"/>
        <path d="M50 12 C58 18, 62 28, 64 40" stroke="#c9a227" stroke-width="1.3" fill="none"/>
        <path d="M12 50 C18 58, 28 62, 40 64" stroke="#c9a227" stroke-width="1.3" fill="none"/>
        <path d="M46 16 C52 14, 58 16, 62 22" stroke="#0b2a5b" stroke-width="1" fill="none"/>
        <path d="M16 46 C14 52, 16 58, 22 62" stroke="#0b2a5b" stroke-width="1" fill="none"/>
        <circle cx="58" cy="20" r="1.6" fill="#c9a227"/>
        <circle cx="20" cy="58" r="1.6" fill="#c9a227"/>
        <path d="M30 10 Q38 8 44 14" stroke="#e6c65c" stroke-width="0.9" fill="none"/>
        <path d="M10 30 Q8 38 14 44" stroke="#e6c65c" stroke-width="0.9" fill="none"/>
      </svg>
    </div>
    <div class="corner tr" aria-hidden="true">
      <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M8 8h42M8 8v42" stroke="#0b2a5b" stroke-width="2.2"/>
        <path d="M8 8h34M8 8v34" stroke="#c9a227" stroke-width="1.4"/>
        <path d="M14 14 C28 12, 40 20, 48 36 C36 28, 22 24, 14 14Z" fill="#0b2a5b" opacity=".9"/>
        <path d="M14 14 C26 18, 34 30, 36 48 C28 36, 18 26, 14 14Z" fill="#c9a227"/>
        <circle cx="22" cy="22" r="3.2" fill="#e6c65c" stroke="#0b2a5b" stroke-width="0.8"/>
        <path d="M50 12 C58 18, 62 28, 64 40" stroke="#c9a227" stroke-width="1.3" fill="none"/>
        <path d="M12 50 C18 58, 28 62, 40 64" stroke="#c9a227" stroke-width="1.3" fill="none"/>
        <path d="M46 16 C52 14, 58 16, 62 22" stroke="#0b2a5b" stroke-width="1" fill="none"/>
        <path d="M16 46 C14 52, 16 58, 22 62" stroke="#0b2a5b" stroke-width="1" fill="none"/>
        <circle cx="58" cy="20" r="1.6" fill="#c9a227"/>
        <circle cx="20" cy="58" r="1.6" fill="#c9a227"/>
        <path d="M30 10 Q38 8 44 14" stroke="#e6c65c" stroke-width="0.9" fill="none"/>
        <path d="M10 30 Q8 38 14 44" stroke="#e6c65c" stroke-width="0.9" fill="none"/>
      </svg>
    </div>
    <div class="corner bl" aria-hidden="true">
      <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M8 8h42M8 8v42" stroke="#0b2a5b" stroke-width="2.2"/>
        <path d="M8 8h34M8 8v34" stroke="#c9a227" stroke-width="1.4"/>
        <path d="M14 14 C28 12, 40 20, 48 36 C36 28, 22 24, 14 14Z" fill="#0b2a5b" opacity=".9"/>
        <path d="M14 14 C26 18, 34 30, 36 48 C28 36, 18 26, 14 14Z" fill="#c9a227"/>
        <circle cx="22" cy="22" r="3.2" fill="#e6c65c" stroke="#0b2a5b" stroke-width="0.8"/>
        <path d="M50 12 C58 18, 62 28, 64 40" stroke="#c9a227" stroke-width="1.3" fill="none"/>
        <path d="M12 50 C18 58, 28 62, 40 64" stroke="#c9a227" stroke-width="1.3" fill="none"/>
        <circle cx="58" cy="20" r="1.6" fill="#c9a227"/>
        <circle cx="20" cy="58" r="1.6" fill="#c9a227"/>
      </svg>
    </div>
    <div class="corner br" aria-hidden="true">
      <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M8 8h42M8 8v42" stroke="#0b2a5b" stroke-width="2.2"/>
        <path d="M8 8h34M8 8v34" stroke="#c9a227" stroke-width="1.4"/>
        <path d="M14 14 C28 12, 40 20, 48 36 C36 28, 22 24, 14 14Z" fill="#0b2a5b" opacity=".9"/>
        <path d="M14 14 C26 18, 34 30, 36 48 C28 36, 18 26, 14 14Z" fill="#c9a227"/>
        <circle cx="22" cy="22" r="3.2" fill="#e6c65c" stroke="#0b2a5b" stroke-width="0.8"/>
        <path d="M50 12 C58 18, 62 28, 64 40" stroke="#c9a227" stroke-width="1.3" fill="none"/>
        <path d="M12 50 C18 58, 28 62, 40 64" stroke="#c9a227" stroke-width="1.3" fill="none"/>
        <circle cx="58" cy="20" r="1.6" fill="#c9a227"/>
        <circle cx="20" cy="58" r="1.6" fill="#c9a227"/>
      </svg>
    </div>

    <div class="flourish left" aria-hidden="true">
      <svg viewBox="0 0 40 200" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M20 8 C28 40, 8 70, 22 100 C34 130, 10 160, 20 192" stroke="#c9a227" stroke-width="1.6"/>
        <path d="M14 20 C22 48, 6 78, 16 108" stroke="#0b2a5b" stroke-width="1" opacity=".7"/>
        <circle cx="20" cy="100" r="4" fill="#c9a227" stroke="#0b2a5b" stroke-width="0.8"/>
        <circle cx="20" cy="100" r="1.6" fill="#fffef9"/>
        <path d="M12 55 Q20 48 28 55" stroke="#e6c65c" stroke-width="1" fill="none"/>
        <path d="M12 145 Q20 138 28 145" stroke="#e6c65c" stroke-width="1" fill="none"/>
      </svg>
    </div>
    <div class="flourish right" aria-hidden="true">
      <svg viewBox="0 0 40 200" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M20 8 C28 40, 8 70, 22 100 C34 130, 10 160, 20 192" stroke="#c9a227" stroke-width="1.6"/>
        <path d="M14 20 C22 48, 6 78, 16 108" stroke="#0b2a5b" stroke-width="1" opacity=".7"/>
        <circle cx="20" cy="100" r="4" fill="#c9a227" stroke="#0b2a5b" stroke-width="0.8"/>
        <circle cx="20" cy="100" r="1.6" fill="#fffef9"/>
        <path d="M12 55 Q20 48 28 55" stroke="#e6c65c" stroke-width="1" fill="none"/>
        <path d="M12 145 Q20 138 28 145" stroke="#e6c65c" stroke-width="1" fill="none"/>
      </svg>
    </div>

    <div class="page">
      <header class="head">
        <div class="meta">
          <b>Sertifika No</b>
          <span>{$code}</span>
        </div>
        <div class="meta right">
          <b>Veriliş Tarihi</b>
          <span>{$date}</span>
        </div>
      </header>

      <section class="titles">
        <img class="brand-logo" src="{$logoUrl}" alt="{$brand}" width="220" height="56" decoding="async">
        <h1>Başarı Sertifikası</h1>
      </section>

      <section class="who">
        <div class="ornament" aria-hidden="true"><i></i><span></span><i></i></div>
        <p class="label">Bu sertifika aşağıda adı geçen kişiye verilmiştir</p>
        <p class="name">{$name}</p>
        <p class="tc">T.C. : {$tc}</p>
      </section>

      <section class="bodies">
        <p>
          Bu belge ile onaylanır ki,
          <strong>{$tc}</strong> numaralı
          <strong>{$name}</strong> isimli öğrencimiz
          <br>
          <span class="course">{$course}</span>
          <br>
          eğitimimizi başarı ile tamamlamıştır.
        </p>
      </section>

      <footer class="foot">
        <div class="qr-box">
          <img src="{$qrUrl}" alt="QR" width="60" height="60" loading="lazy">
          <span>Doğrula</span>
        </div>
        <div class="sign">
          {$instructorSigHtml}
          <div class="rule">
            <strong>{$instructor}</strong>
            <span>Eğitmen</span>
          </div>
        </div>
        <div class="seal-wrap">
          <img class="seal-img" src="{$sealMarkUrl}" alt="{$brand}" width="112" height="112" decoding="async">
        </div>
        <div class="sign">
          {$adminSigHtml}
          <div class="rule">
            <strong>{$admin}</strong>
            <span>Yönetim</span>
          </div>
        </div>
      </footer>
    </div>
  </div>
</body>
</html>
HTML;
}

function certificate_issue_for_user(int $userId, int $courseId, ?string $overrideTc = null, ?string $overrideName = null): array
{
    if (!db_available() || $userId < 1 || $courseId < 1) {
        return ['ok' => false, 'error' => 'Sertifika oluşturulamadı.'];
    }

    $userStmt = db()->prepare('SELECT id, name, tc_kimlik FROM users WHERE id = :id LIMIT 1');
    $userStmt->execute(['id' => $userId]);
    $user = $userStmt->fetch();
    if (!$user) {
        return ['ok' => false, 'error' => 'Öğrenci bulunamadı.'];
    }

    $courseStmt = db()->prepare(
        'SELECT c.title, i.name AS instructor_name
         FROM courses c
         LEFT JOIN instructors i ON i.id = c.instructor_id
         WHERE c.id = :id LIMIT 1'
    );
    $courseStmt->execute(['id' => $courseId]);
    $course = $courseStmt->fetch();
    if (!$course) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }

    $name = trim($overrideName ?: (string) $user['name']);
    $tc = preg_replace('/\D+/', '', $overrideTc ?: (string) ($user['tc_kimlik'] ?? '')) ?? '';
    if ($name === '') {
        return ['ok' => false, 'error' => 'Öğrenci adı gerekli.'];
    }
    if (strlen($tc) !== 11) {
        return ['ok' => false, 'error' => 'Geçerli 11 haneli T.C. kimlik no gerekli.'];
    }

    if (empty($user['tc_kimlik'])) {
        $updTc = db()->prepare('UPDATE users SET tc_kimlik = :tc WHERE id = :id');
        $updTc->execute(['tc' => $tc, 'id' => $userId]);
    }

    $code = certificate_generate_serial();
    for ($i = 0; $i < 5; $i++) {
        $exists = db()->prepare('SELECT id FROM certificates WHERE code = :c LIMIT 1');
        $exists->execute(['c' => $code]);
        if (!$exists->fetch()) {
            break;
        }
        $code = certificate_generate_serial();
    }

    $issuedAt = date('d.m.Y');
    $adminName = certificate_admin_signer_name();
    $html = certificate_render_html([
        'code' => $code,
        'recipient_name' => $name,
        'tc_kimlik' => $tc,
        'course_title' => (string) $course['title'],
        'issued_at' => $issuedAt,
        'instructor_name' => (string) ($course['instructor_name'] ?? 'TimeToLearn'),
        'admin_name' => $adminName,
        'instructor_signature_url' => certificate_instructor_signature_url($courseId),
        'admin_signature_url' => certificate_admin_signature_url(),
    ]);

    $fileName = $code . '.html';
    $abs = certificate_storage_dir() . '/' . $fileName;
    if (file_put_contents($abs, $html) === false) {
        return ['ok' => false, 'error' => 'Sertifika dosyası yazılamadı.'];
    }
    $relative = 'certificates/' . $fileName;

    $ins = db()->prepare(
        'INSERT INTO certificates
            (user_id, course_id, code, recipient_name, tc_kimlik, html_path, issued_at, delivered_at)
         VALUES
            (:uid, :cid, :code, :name, :tc, :path, NOW(), NOW())
         ON DUPLICATE KEY UPDATE
            code = VALUES(code),
            recipient_name = VALUES(recipient_name),
            tc_kimlik = VALUES(tc_kimlik),
            html_path = VALUES(html_path),
            issued_at = NOW(),
            delivered_at = NOW()'
    );
    $ins->execute([
        'uid' => $userId,
        'cid' => $courseId,
        'code' => $code,
        'name' => $name,
        'tc' => $tc,
        'path' => $relative,
    ]);

    return ['ok' => true, 'path' => $relative, 'code' => $code];
}

function certificate_by_code(string $code): ?array
{
    if (!db_available()) {
        return null;
    }

    $code = certificate_normalize_code($code);
    if ($code === '') {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT cert.*, u.name AS student_name, c.title AS course_title,
                i.name AS instructor_name
         FROM certificates cert
         INNER JOIN users u ON u.id = cert.user_id
         INNER JOIN courses c ON c.id = cert.course_id
         LEFT JOIN instructors i ON i.id = c.instructor_id
         WHERE UPPER(cert.code) = :code
         LIMIT 1'
    );
    $stmt->execute(['code' => $code]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/**
 * @return array{html:string,filename:string,pdf:?string}
 */
function certificate_build_payload(array $cert): array
{
    $code = (string) $cert['code'];
    $courseId = (int) ($cert['course_id'] ?? 0);
    $data = [
        'code' => $code,
        'recipient_name' => (string) ($cert['recipient_name'] ?: $cert['student_name'] ?? ''),
        'tc_kimlik' => (string) ($cert['tc_kimlik'] ?? ''),
        'course_title' => (string) ($cert['course_title'] ?? ''),
        'issued_at' => date('d.m.Y', strtotime((string) ($cert['issued_at'] ?? 'now'))),
        'instructor_name' => (string) ($cert['instructor_name'] ?? 'TimeToLearn'),
        'admin_name' => certificate_admin_signer_name(),
        'instructor_signature_url' => $courseId > 0 ? certificate_instructor_signature_url($courseId) : '',
        'admin_signature_url' => certificate_admin_signature_url(),
        'download_url' => certificate_download_url($code),
    ];

    $html = certificate_render_html($data);

    $relative = (string) ($cert['html_path'] ?? '');
    if ($relative !== '') {
        $abs = ROOT_PATH . '/storage/' . ltrim($relative, '/');
        @file_put_contents($abs, $html);
    }

    $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', $code) ?: 'sertifika';

    return [
        'html' => $html,
        'pdf' => null,
        'filename' => 'TimeToLearn-Basari-Sertifikasi-' . $safe . '.pdf',
    ];
}




/**
 * Sertifika PDF’si — önce tarayıcı (site ile aynı), yoksa mPDF.
 *
 * @param array<string,mixed> $data
 */
function certificate_build_pdf_binary(array $data): ?string
{
    // Tarayıcı (Brave/Chrome) ASLA açılmaz — yalnızca mPDF
    return certificate_build_pdf_via_mpdf($data);
}

/**
 * mPDF sertifika — çerçeve Rect ile çizilir (HTML taşması kenarı yemez).
 *
 * @param array<string,mixed> $data
 */
function certificate_build_pdf_via_mpdf(array $data): ?string
{
    if (!class_exists(\Mpdf\Mpdf::class)) {
        return null;
    }

    $name = e($data['recipient_name'] ?? '');
    $tc = e(certificate_format_tc((string) ($data['tc_kimlik'] ?? '')));
    $course = e($data['course_title'] ?? '');
    $code = e($data['code'] ?? '');
    $date = e($data['issued_at'] ?? '');
    $instructor = e($data['instructor_name'] ?? 'TimeToLearn');
    $admin = e($data['admin_name'] ?? certificate_admin_signer_name());
    $brand = e(($GLOBALS['config']['name'] ?? 'TimeToLearn'));

    $mark = certificate_brand_data_uri('mark');
    $logo = certificate_brand_data_uri('primary');
    $instructorSig = certificate_embed_image(trim((string) ($data['instructor_signature_url'] ?? '')));
    $adminSig = certificate_embed_image(trim((string) ($data['admin_signature_url'] ?? '')));
    $qr = certificate_qr_data_uri(certificate_public_url((string) ($data['code'] ?? '')));

    $logoImg = $logo !== '' ? '<img src="' . $logo . '" style="height:10mm;" alt="' . $brand . '">' : '';
    $sealSrc = certificate_mark_seal_data_uri() ?: $mark;
    $sealMark = $sealSrc !== '' ? '<img src="' . $sealSrc . '" width="90" height="90" style="width:24mm;height:24mm;" alt="">' : '';
    $qrImg = $qr !== '' ? '<img src="' . $qr . '" width="50" height="50" style="width:13mm;height:13mm;border:0.25mm solid #c9a227;padding:0.35mm;" alt="">' : '';
    $insSigImg = $instructorSig !== '' ? '<img src="' . $instructorSig . '" style="height:8mm;max-width:42mm;" alt="">' : '<div style="height:8mm;"></div>';
    $admSigImg = $adminSig !== '' ? '<img src="' . $adminSig . '" style="height:8mm;max-width:42mm;" alt="">' : '<div style="height:8mm;"></div>';

    $css = <<<CSS
body { margin: 0; padding: 0; font-family: dejavusans, serif; color: #1a1a1a; background: #fffef9; }
.strong { font-weight: bold; color: #0b2a5b; }
.sign-line { border-top: 0.3mm solid #333; margin: 0.6mm auto 0; padding-top: 0.6mm; width: 46mm; text-align: center; }
.sign-name { font-size: 8pt; font-weight: bold; }
.sign-role { font-size: 6.5pt; color: #555; }
.qr-label { font-size: 5.5pt; color: #666; text-transform: uppercase; }
CSS;

    $topHtml = <<<HTML
<!DOCTYPE html>
<html lang="tr"><head><meta charset="UTF-8"><style>{$css}</style></head><body>
<table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;">
  <tr>
    <td width="50%" style="font-size:7pt;color:#333;padding:0 0 2mm 1mm;"><b style="font-size:6pt;color:#0b2a5b;text-transform:uppercase;letter-spacing:0.4pt;">Sertifika No</b><br>{$code}</td>
    <td width="50%" align="right" style="font-size:7pt;color:#333;padding:0 1mm 2mm 0;"><b style="font-size:6pt;color:#0b2a5b;text-transform:uppercase;letter-spacing:0.4pt;">Veriliş Tarihi</b><br>{$date}</td>
  </tr>
</table>
<table width="100%" cellspacing="0" cellpadding="0"><tr><td align="center">{$logoImg}</td></tr></table>
<table width="100%" cellspacing="0" cellpadding="0" style="margin-top:1.5mm;"><tr><td align="center" style="font-size:22pt;font-weight:bold;color:#0b2a5b;line-height:1.05;">Başarı Sertifikası</td></tr></table>
<table width="100%" cellspacing="0" cellpadding="0" style="margin-top:1.2mm;"><tr><td align="center" style="color:#c9a227;font-size:8pt;letter-spacing:1.2pt;">◆ ─────────── ◆ ─────────── ◆</td></tr></table>
<table width="100%" cellspacing="0" cellpadding="0" style="margin-top:4mm;"><tr><td align="center" style="font-size:6.5pt;letter-spacing:0.5pt;text-transform:uppercase;color:#666;">Bu sertifika aşağıda adı geçen kişiye verilmiştir</td></tr></table>
<table width="100%" cellspacing="0" cellpadding="0" style="margin-top:1.5mm;"><tr><td align="center" style="font-size:26pt;font-style:italic;font-weight:bold;color:#111;line-height:1.05;">{$name}</td></tr></table>
<table width="100%" cellspacing="0" cellpadding="0" style="margin-top:1.5mm;"><tr><td align="center" style="font-size:9.5pt;font-weight:bold;letter-spacing:0.6pt;">T.C. : {$tc}</td></tr></table>
<table width="100%" cellspacing="0" cellpadding="0" style="margin-top:4mm;"><tr><td align="center" style="font-size:10.5pt;line-height:1.45;padding:0 10mm;">
  Bu belge ile onaylanır ki, <span class="strong">{$tc}</span> numaralı <span class="strong">{$name}</span> isimli öğrencimiz<br>
  <span style="font-size:11.5pt;font-style:italic;font-weight:bold;color:#0b2a5b;">{$course}</span><br>
  eğitimimizi başarı ile tamamlamıştır.
</td></tr></table>
</body></html>
HTML;

    // Mühür sayfa ortasında (42 | 16 | 42). QR sol blok içinde.
    $footHtml = <<<HTML
<!DOCTYPE html>
<html lang="tr"><head><meta charset="UTF-8"><style>{$css}</style></head><body>
<table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;">
  <tr>
    <td width="42%" height="34mm" valign="middle" align="center">
      <table width="100%" cellspacing="0" cellpadding="0"><tr>
        <td width="30%" align="center" valign="middle">{$qrImg}<br><span class="qr-label">Doğrula</span></td>
        <td width="70%" align="center" valign="middle">{$insSigImg}<div class="sign-line"><div class="sign-name">{$instructor}</div><div class="sign-role">Eğitmen</div></div></td>
      </tr></table>
    </td>
    <td width="16%" height="34mm" align="center" valign="middle">{$sealMark}</td>
    <td width="42%" height="34mm" align="center" valign="middle">{$admSigImg}<div class="sign-line"><div class="sign-name">{$admin}</div><div class="sign-role">Yönetim</div></div></td>
  </tr>
</table>
</body></html>
HTML;

    try {
        $tmpDir = ROOT_PATH . '/storage/mpdf';
        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0755, true);
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => [297, 190],
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 11,
            'margin_bottom' => 11,
            'tempDir' => $tmpDir,
        ]);
        $mpdf->SetAutoPageBreak(false);
        $mpdf->SetTitle('Başarı Sertifikası: ' . ($data['recipient_name'] ?? '') . ' · ' . ($data['code'] ?? ''));
        $mpdf->SetAuthor($GLOBALS['config']['name'] ?? 'TimeToLearn');
        $mpdf->SetDefaultBodyCSS('background-color', '#fffef9');
        $mpdf->WriteHTML($topHtml);

        // Footer’ı alttan 36mm’e sabitle — boşluk kayık görünümü yaratmasın
        $mpdf->SetY(190 - 11 - 32);
        $mpdf->WriteHTML($footHtml);

        certificate_mpdf_draw_frame($mpdf);

        return $mpdf->Output('', 'S');
    } catch (Throwable $e) {
        error_log('certificate_build_pdf_via_mpdf: ' . $e->getMessage());

        return null;
    }
}

/** Lacivert + altın çerçeve (mm, sayfa 297×190). HTML’den sonra çizilir. */
function certificate_mpdf_draw_frame(\Mpdf\Mpdf $mpdf): void
{
    $mpdf->SetFillColor(11, 42, 91);
    $mpdf->Rect(0, 0, 297, 6.2, 'F');
    $mpdf->Rect(0, 183.8, 297, 6.2, 'F');
    $mpdf->Rect(0, 0, 6.2, 190, 'F');
    $mpdf->Rect(290.8, 0, 6.2, 190, 'F');

    $mpdf->SetDrawColor(201, 162, 39);
    $mpdf->SetLineWidth(1.4);
    $mpdf->Rect(6.2, 6.2, 284.6, 177.6, 'D');

    $mpdf->SetDrawColor(11, 42, 91);
    $mpdf->SetLineWidth(0.35);
    $mpdf->Rect(8.4, 8.4, 280.2, 173.2, 'D');

    $mpdf->SetDrawColor(230, 198, 92);
    $mpdf->SetLineWidth(0.25);
    $mpdf->Rect(9.4, 9.4, 278.2, 171.2, 'D');
}

function certificate_serve_html(array $cert, bool $download = false): void
{
    $payload = certificate_build_payload($cert);

    if (!$download) {
        header('Content-Type: text/html; charset=utf-8');
        echo $payload['html'];
        exit;
    }

    // İndir: mPDF ile PDF (ek tarayıcı süreci yok)
    $code = (string) ($cert['code'] ?? '');
    $courseId = (int) ($cert['course_id'] ?? 0);
    $data = [
        'code' => $code,
        'recipient_name' => (string) ($cert['recipient_name'] ?: $cert['student_name'] ?? ''),
        'tc_kimlik' => (string) ($cert['tc_kimlik'] ?? ''),
        'course_title' => (string) ($cert['course_title'] ?? ''),
        'issued_at' => date('d.m.Y', strtotime((string) ($cert['issued_at'] ?? 'now'))),
        'instructor_name' => (string) ($cert['instructor_name'] ?? 'TimeToLearn'),
        'admin_name' => certificate_admin_signer_name(),
        'instructor_signature_url' => $courseId > 0 ? certificate_instructor_signature_url($courseId) : '',
        'admin_signature_url' => certificate_admin_signature_url(),
        'download_url' => certificate_download_url($code),
    ];

    $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', $code) ?: 'sertifika';
    $cacheDir = certificate_storage_dir();
    $cachePdf = $cacheDir . '/' . $safe . '.pdf';
    $hash = hash('sha256', json_encode($data, JSON_UNESCAPED_UNICODE));
    $hashFile = $cacheDir . '/' . $safe . '.pdf.sha256';

    $pdf = null;
    if (is_file($cachePdf) && is_file($hashFile) && trim((string) @file_get_contents($hashFile)) === $hash) {
        $pdf = @file_get_contents($cachePdf) ?: null;
    }

    if (!is_string($pdf) || $pdf === '' || !str_starts_with($pdf, '%PDF')) {
        $pdf = certificate_build_pdf_binary($data);
        if (is_string($pdf) && str_starts_with($pdf, '%PDF')) {
            @file_put_contents($cachePdf, $pdf);
            @file_put_contents($hashFile, $hash);
        }
    }

    if (is_string($pdf) && $pdf !== '' && str_starts_with($pdf, '%PDF')) {
        $filename = 'TimeToLearn-Basari-Sertifikasi-' . $safe . '.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . (string) strlen($pdf));
        header('X-Content-Type-Options: nosniff');
        echo $pdf;
        exit;
    }

    // Yedek: yazdırılabilir HTML
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: inline; filename="' . $safe . '.html"');
    echo $payload['html'];
    exit;
}
