<?php

declare(strict_types=1);

/**
 * Ödev / sınav süre uyarıları — cron ile çalıştırın (CLI only).
 *
 * Crontab örneği (her 5 dakika):
 *   php /path/to/timetolearn/scripts/deadline-reminders-cron.php
 *
 * Log için çıktıyı yönlendirin:
 *   ... >> /path/to/timetolearn/storage/logs/deadline-cron.log 2>&1
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only\n");
    exit(1);
}

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (!db_available()) {
    fwrite(STDERR, "DB unavailable\n");
    exit(1);
}

$stats = deadline_reminders_process_all();
$ts = date('c');
echo "[{$ts}] users={$stats['users']} processed={$stats['processed']}\n";
exit(0);
