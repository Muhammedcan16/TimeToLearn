<?php

declare(strict_types=1);

/**
 * E-posta gönderimi — SMTP (canlı) veya PHP mail(); yerel testte log.
 */

function mail_config(): array
{
    $enabledRaw = strtolower(trim((string) (getenv('MAIL_ENABLED') ?: '0')));
    $secure = strtolower(trim((string) (getenv('MAIL_SMTP_SECURE') ?: 'tls')));
    if (!in_array($secure, ['tls', 'ssl', 'none', ''], true)) {
        $secure = 'tls';
    }
    if ($secure === '') {
        $secure = 'tls';
    }

    $port = (int) (getenv('MAIL_SMTP_PORT') ?: 0);
    if ($port < 1) {
        $port = $secure === 'ssl' ? 465 : 587;
    }

    $logFallbackRaw = strtolower(trim((string) (getenv('MAIL_LOG_FALLBACK') ?: '1')));

    return [
        'enabled' => in_array($enabledRaw, ['1', 'true', 'yes', 'on'], true),
        'from' => trim((string) (getenv('MAIL_FROM') ?: (getenv('CONTACT_EMAIL') ?: 'noreply@timetolearn.local'))),
        'from_name' => trim((string) (getenv('MAIL_FROM_NAME') ?: 'TimeToLearn')),
        'smtp_host' => trim((string) (getenv('MAIL_SMTP_HOST') ?: '')),
        'smtp_port' => $port,
        'smtp_user' => trim((string) (getenv('MAIL_SMTP_USER') ?: '')),
        'smtp_pass' => (string) (getenv('MAIL_SMTP_PASS') ?: ''),
        'smtp_secure' => $secure === 'none' ? '' : $secure,
        // Canlıda başarısız gönderimde log’a düşmesin (token sızmasın) — varsayılan yalnız yerel
        'log_fallback' => in_array($logFallbackRaw, ['1', 'true', 'yes', 'on'], true) && !mail_is_production(),
    ];
}

/** Canlı / prod ortam mı? */
function mail_is_production(): bool
{
    $env = strtolower(trim((string) (getenv('APP_ENV') ?: '')));
    if (in_array($env, ['production', 'prod', 'live'], true)) {
        return true;
    }
    if (in_array($env, ['local', 'dev', 'development'], true)) {
        return false;
    }

    $app = strtolower((string) (getenv('APP_URL') ?: ($GLOBALS['config']['url'] ?? '')));
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    foreach ([$app, $host] as $h) {
        if ($h !== '' && (str_contains($h, 'localhost') || str_contains($h, '127.0.0.1') || str_contains($h, '.local'))) {
            return false;
        }
    }

    // APP_ENV yok ve host localhost değil → prod say
    return $host !== '' || $app !== '';
}

/**
 * Yerelde sıfırlama linkini ekranda gösterme (canlıda asla).
 * MAIL_DEV_SHOW_LINK=1 ile zorla; prod’da MAIL_ENABLED=1 iken asla.
 */
function mail_dev_show_link(): bool
{
    if (mail_config()['enabled']) {
        return false;
    }
    if (mail_is_production()) {
        return false;
    }
    $force = strtolower(trim((string) (getenv('MAIL_DEV_SHOW_LINK') ?: '1')));

    return in_array($force, ['1', 'true', 'yes', 'on'], true);
}

/**
 * HTML e-posta gönder.
 *
 * @return array{ok:bool,error?:string,logged?:bool}
 */
function mail_send(string $to, string $subject, string $htmlBody, string $textBody = ''): array
{
    $to = mb_strtolower(trim($to));
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Geçersiz alıcı.'];
    }

    $cfg = mail_config();
    $from = $cfg['from'];
    $fromName = $cfg['from_name'] !== '' ? $cfg['from_name'] : 'TimeToLearn';
    if ($textBody === '') {
        $textBody = trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody)), ENT_QUOTES, 'UTF-8'));
    }

    $boundary = 'ttl_' . bin2hex(random_bytes(8));
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        'From: ' . mail_encode_address($fromName, $from),
        'Reply-To: ' . $from,
        'X-Mailer: TimeToLearn',
    ];

    $body = "--{$boundary}\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($textBody))
        . "--{$boundary}\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($htmlBody))
        . "--{$boundary}--\r\n";

    // Yerel / kapalı: yalnızca log (ekran linki ayrı kontrol)
    if (!$cfg['enabled']) {
        return mail_log_to_file($to, $subject, $textBody);
    }

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    if ($cfg['smtp_host'] !== '') {
        $smtp = mail_send_smtp($cfg, $to, $encodedSubject, $headers, $body);
        if ($smtp['ok'] ?? false) {
            return ['ok' => true];
        }
        error_log('TimeToLearn SMTP: ' . ($smtp['error'] ?? 'fail'));
        if ($cfg['log_fallback']) {
            $logged = mail_log_to_file($to, $subject, $textBody);

            return [
                'ok' => !empty($logged['ok']),
                'logged' => true,
                'error' => 'SMTP başarısız; yerel günlüğe yazıldı.',
            ];
        }

        return ['ok' => false, 'error' => $smtp['error'] ?? 'E-posta gönderilemedi.'];
    }

    $ok = @mail($to, $encodedSubject, $body, implode("\r\n", $headers));
    if (!$ok) {
        if ($cfg['log_fallback']) {
            $logged = mail_log_to_file($to, $subject, $textBody);

            return [
                'ok' => !empty($logged['ok']),
                'logged' => true,
                'error' => 'E-posta gönderilemedi; günlük dosyasına yazıldı.',
            ];
        }

        return ['ok' => false, 'error' => 'E-posta gönderilemedi.'];
    }

    return ['ok' => true];
}

function mail_encode_address(string $name, string $email): string
{
    $name = trim(str_replace(["\r", "\n"], '', $name));
    $email = trim(str_replace(["\r", "\n"], '', $email));
    if ($name === '') {
        return $email;
    }

    return '=?UTF-8?B?' . base64_encode($name) . '?= <' . $email . '>';
}

/**
 * @return array{ok:bool,logged?:bool,error?:string}
 */
function mail_log_to_file(string $to, string $subject, string $textBody): array
{
    $dir = ROOT_PATH . '/storage/logs';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return ['ok' => false, 'error' => 'Mail günlüğü yazılamadı.'];
    }

    $line = sprintf(
        "[%s] TO=%s SUBJECT=%s\n%s\n----\n",
        date('c'),
        $to,
        $subject,
        $textBody
    );
    $ok = @file_put_contents($dir . '/mail.log', $line, FILE_APPEND | LOCK_EX) !== false;

    return $ok ? ['ok' => true, 'logged' => true] : ['ok' => false, 'error' => 'Mail günlüğü yazılamadı.'];
}

/**
 * Basit SMTP (AUTH LOGIN + STARTTLS / SSL).
 *
 * @param array<string,mixed> $cfg
 * @param list<string> $headers
 * @return array{ok:bool,error?:string}
 */
function mail_send_smtp(array $cfg, string $to, string $encodedSubject, array $headers, string $body): array
{
    $host = (string) $cfg['smtp_host'];
    $port = (int) $cfg['smtp_port'];
    $secure = (string) ($cfg['smtp_secure'] ?? '');
    $user = (string) ($cfg['smtp_user'] ?? '');
    $pass = (string) ($cfg['smtp_pass'] ?? '');
    $from = (string) $cfg['from'];

    $remote = ($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $errno = 0;
    $errstr = '';
    $fp = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT);
    if ($fp === false) {
        return ['ok' => false, 'error' => 'SMTP bağlantısı kurulamadı: ' . $errstr];
    }
    stream_set_timeout($fp, 20);

    $read = static function () use ($fp): string {
        $data = '';
        while (!feof($fp)) {
            $line = fgets($fp, 515);
            if ($line === false) {
                break;
            }
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }

        return $data;
    };
    $write = static function (string $cmd) use ($fp): void {
        fwrite($fp, $cmd . "\r\n");
    };
    $expect = static function (string $resp, string $code) use ($fp): ?string {
        if (!str_starts_with($resp, $code)) {
            fclose($fp);

            return trim($resp) !== '' ? trim($resp) : 'Beklenen SMTP kodu ' . $code;
        }

        return null;
    };

    $greeting = $read();
    if ($err = $expect($greeting, '220')) {
        return ['ok' => false, 'error' => $err];
    }

    $ehloHost = 'timetolearn';
    $appHost = parse_url((string) (getenv('APP_URL') ?: ''), PHP_URL_HOST);
    if (is_string($appHost) && $appHost !== '') {
        $ehloHost = $appHost;
    } elseif (!empty($_SERVER['HTTP_HOST'])) {
        $ehloHost = explode(':', (string) $_SERVER['HTTP_HOST'])[0];
    }

    $write('EHLO ' . $ehloHost);
    $ehlo = $read();
    if ($err = $expect($ehlo, '250')) {
        return ['ok' => false, 'error' => $err];
    }

    if ($secure === 'tls') {
        $write('STARTTLS');
        $tls = $read();
        if ($err = $expect($tls, '220')) {
            return ['ok' => false, 'error' => $err];
        }
        $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
            $crypto = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
        }
        if (!@stream_socket_enable_crypto($fp, true, $crypto)) {
            fclose($fp);

            return ['ok' => false, 'error' => 'STARTTLS başarısız.'];
        }
        $write('EHLO ' . $ehloHost);
        $ehlo2 = $read();
        if ($err = $expect($ehlo2, '250')) {
            return ['ok' => false, 'error' => $err];
        }
    }

    if ($user !== '') {
        $write('AUTH LOGIN');
        if ($err = $expect($read(), '334')) {
            return ['ok' => false, 'error' => $err];
        }
        $write(base64_encode($user));
        if ($err = $expect($read(), '334')) {
            return ['ok' => false, 'error' => $err];
        }
        $write(base64_encode($pass));
        $auth = $read();
        if ($err = $expect($auth, '235')) {
            return ['ok' => false, 'error' => 'SMTP kimlik doğrulama başarısız: ' . $err];
        }
    }

    $write('MAIL FROM:<' . $from . '>');
    if ($err = $expect($read(), '250')) {
        return ['ok' => false, 'error' => $err];
    }
    $write('RCPT TO:<' . $to . '>');
    $rcpt = $read();
    if (!str_starts_with($rcpt, '250') && !str_starts_with($rcpt, '251')) {
        fclose($fp);

        return ['ok' => false, 'error' => 'RCPT reddedildi: ' . trim($rcpt)];
    }
    $write('DATA');
    if ($err = $expect($read(), '354')) {
        return ['ok' => false, 'error' => $err];
    }

    $msg = 'Subject: ' . $encodedSubject . "\r\n"
        . 'To: <' . $to . ">\r\n"
        . implode("\r\n", $headers) . "\r\n\r\n"
        . $body;
    // SMTP dot-stuffing
    $msg = preg_replace('/^\./m', '..', $msg) ?? $msg;
    $write($msg . "\r\n.");
    if ($err = $expect($read(), '250')) {
        return ['ok' => false, 'error' => $err];
    }
    $write('QUIT');
    fclose($fp);

    return ['ok' => true];
}
