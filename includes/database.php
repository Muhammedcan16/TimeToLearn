<?php

declare(strict_types=1);

/**
 * PDO veritabanı bağlantısı
 */

function db_config(): array
{
    global $config;
    $config ??= $GLOBALS['config'] ?? [];

    return $config['db'] ?? [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'timetolearn',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') ?: 'root',
        'socket' => getenv('DB_SOCKET') ?: '',
        'charset' => 'utf8mb4',
    ];
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = db_config();
    $host = (string) ($cfg['host'] ?? 'localhost');
    $port = (int) ($cfg['port'] ?? 3306);
    $name = (string) ($cfg['name'] ?? 'timetolearn');
    $user = (string) ($cfg['user'] ?? 'root');
    $pass = (string) ($cfg['pass'] ?? '');
    $charset = (string) ($cfg['charset'] ?? 'utf8mb4');
    $socket = (string) ($cfg['socket'] ?? getenv('DB_SOCKET') ?: '');

    // MAMP: önce kendi soketi; yoksa TCP (127.0.0.1) — "localhost" Mac'te yanlış sockete gider
    if ($socket === '' && PHP_OS_FAMILY === 'Darwin') {
        $mampSock = '/Applications/MAMP/tmp/mysql/mysql.sock';
        if (@is_readable($mampSock)) {
            $socket = $mampSock;
        }
    }

    $attempts = [];
    if ($socket !== '') {
        $attempts[] = sprintf('mysql:unix_socket=%s;dbname=%s;charset=%s', $socket, $name, $charset);
    }
    // localhost yerine 127.0.0.1 → unix socket karışıklığını önler
    $tcpHost = ($host === 'localhost') ? '127.0.0.1' : $host;
    $attempts[] = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $tcpHost, $port, $name, $charset);

    $last = null;
    foreach ($attempts as $dsn) {
        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            return $pdo;
        } catch (Throwable $e) {
            $last = $e;
            $pdo = null;
        }
    }

    throw $last ?? new RuntimeException('Veritabanına bağlanılamadı.');
}

function db_available(): bool
{
    static $ok = null;

    if ($ok !== null) {
        return $ok;
    }

    try {
        db()->query('SELECT 1');
        $ok = true;
    } catch (Throwable $e) {
        $ok = false;
        error_log('TimeToLearn DB: ' . $e->getMessage());
    }

    return $ok;
}
