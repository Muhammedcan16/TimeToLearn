<?php

declare(strict_types=1);

/**
 * Uygulama başlatıcı — tüm sayfalarda include edilir
 */

// Proje kök dizini
define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('PAGES_PATH', ROOT_PATH . '/pages');
define('TEMPLATES_PATH', ROOT_PATH . '/templates');
define('INCLUDES_PATH', ROOT_PATH . '/includes');

// .env dosyası varsa yükle (basit key=value parser)
$envFile = ROOT_PATH . '/.env';
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        putenv(trim($key) . '=' . trim($value, " \t\"'"));
    }
}

$config = require ROOT_PATH . '/config/app.php';
$GLOBALS['config'] = $config;

$composerAutoload = ROOT_PATH . '/vendor/autoload.php';
if (is_readable($composerAutoload)) {
    require_once $composerAutoload;
}

require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/security.php';
require_once INCLUDES_PATH . '/database.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/mail.php';
require_once INCLUDES_PATH . '/meetings.php';
require_once INCLUDES_PATH . '/student-panel.php';
require_once INCLUDES_PATH . '/teacher-panel.php';
require_once INCLUDES_PATH . '/admin-panel.php';
require_once INCLUDES_PATH . '/coupons.php';
require_once INCLUDES_PATH . '/support-panel.php';
require_once INCLUDES_PATH . '/guest-chat.php';
require_once INCLUDES_PATH . '/notifications.php';
require_once INCLUDES_PATH . '/deadline-reminders.php';
require_once INCLUDES_PATH . '/certificates.php';
require_once INCLUDES_PATH . '/proforma.php';
require_once INCLUDES_PATH . '/chat-attachments.php';
require_once INCLUDES_PATH . '/livestreams.php';
require_once INCLUDES_PATH . '/home-alerts.php';
require_once INCLUDES_PATH . '/signatures.php';
require_once INCLUDES_PATH . '/catalog.php';
require_once INCLUDES_PATH . '/media-upload.php';
require_once INCLUDES_PATH . '/panel-router.php';
auth_boot();
security_send_headers();

// Alt dizin kurulumu için taban yol (örn. /timetolearn)
// public/ yalnızca asset + API; uygulama kökü bir üst dizindir.
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
if (str_ends_with($scriptDir, '/api')) {
    $scriptDir = dirname($scriptDir);
}
if (str_ends_with($scriptDir, '/public')) {
    $scriptDir = dirname($scriptDir);
}
define('BASE_PATH', $scriptDir === '/' || $scriptDir === '' ? '' : $scriptDir);
define('PUBLIC_URL_PATH', BASE_PATH . '/public');

// Sayfa meta bilgileri (sayfa dosyası override edebilir)
$pageTitle = $config['name'];
$pageDescription = $config['description'];
$currentPage = '';
