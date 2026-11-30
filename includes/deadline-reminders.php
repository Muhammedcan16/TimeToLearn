<?php

declare(strict_types=1);

/**
 * Öğrenci ödev / sınav süre uyarıları (2s · 1s · 30dk · 10dk · 2dk)
 */

/** @return list<int> */
function deadline_reminder_thresholds(): array
{
    return [120, 60, 30, 10, 2];
}

function deadline_reminder_ensure_table(): bool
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
        db()->exec(
            'CREATE TABLE IF NOT EXISTS deadline_reminder_log (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NOT NULL,
                subject_type VARCHAR(20) NOT NULL,
                subject_id BIGINT UNSIGNED NOT NULL,
                threshold_minutes SMALLINT UNSIGNED NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_deadline_reminder (user_id, subject_type, subject_id, threshold_minutes),
                KEY idx_deadline_user (user_id)
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $ready = true;
    } catch (Throwable $e) {
        error_log('TimeToLearn deadline_reminder_ensure_table: ' . $e->getMessage());
        $ready = false;
    }

    return $ready;
}

/**
 * @return list<array{type:string,id:int,title:string,course:string,deadline_at:string,seconds_left:int}>
 */
function student_pending_deadlines(int $userId): array
{
    if ($userId < 1) {
        return [];
    }

    $now = time();
    $out = [];

    foreach (student_assignments($userId) as $a) {
        $dueRaw = (string) ($a['due_at'] ?? '');
        if ($dueRaw === '') {
            continue;
        }
        $dueTs = strtotime($dueRaw);
        if ($dueTs === false || $dueTs <= $now) {
            continue;
        }

        $subStatus = (string) ($a['submission_status'] ?? '');
        $resubmit = !empty($a['resubmit_allowed']);
        $gradedLocked = !empty($a['submission_id'])
            && in_array($subStatus, ['graded', 'returned'], true)
            && !$resubmit;
        if ($gradedLocked) {
            continue;
        }

        $needsAction = empty($a['submission_id'])
            || $resubmit
            || $subStatus === 'draft';
        if (!$needsAction) {
            continue;
        }

        $out[] = [
            'type' => 'assignment',
            'id' => (int) ($a['id'] ?? 0),
            'title' => (string) ($a['title'] ?? 'Ödev'),
            'course' => (string) ($a['course_title'] ?? ''),
            'deadline_at' => $dueRaw,
            'seconds_left' => $dueTs - $now,
        ];
    }

    foreach (student_exams($userId) as $ex) {
        if ((string) ($ex['status'] ?? '') !== 'open') {
            continue;
        }
        $endRaw = (string) ($ex['ends_at'] ?? '');
        if ($endRaw === '') {
            continue;
        }
        $endTs = strtotime($endRaw);
        if ($endTs === false || $endTs <= $now) {
            continue;
        }

        $hasActive = !empty($ex['active_attempt_id']);
        $taken = !empty($ex['last_attempt_id']);
        $retake = !empty($ex['retake_allowed']);
        $canEnter = $hasActive || !$taken || $retake;
        if (!$canEnter) {
            continue;
        }

        $out[] = [
            'type' => 'exam',
            'id' => (int) ($ex['id'] ?? 0),
            'title' => (string) ($ex['title'] ?? 'Sınav'),
            'course' => (string) ($ex['course_title'] ?? ''),
            'deadline_at' => $endRaw,
            'seconds_left' => $endTs - $now,
        ];
    }

    return $out;
}

/**
 * @return array{odevler:string,sinavlar:string} none|warn|urgent
 */
function student_deadline_nav_urgency(int $userId): array
{
    $state = ['odevler' => 'none', 'sinavlar' => 'none'];
    if ($userId < 1) {
        return $state;
    }

    $warnMax = 2 * 3600;
    $urgentMax = 30 * 60;

    foreach (student_pending_deadlines($userId) as $item) {
        $left = (int) $item['seconds_left'];
        if ($left <= 0 || $left > $warnMax) {
            continue;
        }
        $key = $item['type'] === 'exam' ? 'sinavlar' : 'odevler';
        $level = $left <= $urgentMax ? 'urgent' : 'warn';
        if ($state[$key] === 'urgent') {
            continue;
        }
        if ($level === 'urgent' || $state[$key] === 'none') {
            $state[$key] = $level;
        }
    }

    return $state;
}

function deadline_reminder_claim(int $userId, string $subjectType, int $subjectId, int $thresholdMinutes): bool
{
    if (!deadline_reminder_ensure_table() || $userId < 1 || $subjectId < 1) {
        return false;
    }
    if (!in_array($subjectType, ['assignment', 'exam'], true)) {
        return false;
    }
    if (!in_array($thresholdMinutes, deadline_reminder_thresholds(), true)) {
        return false;
    }

    try {
        $stmt = db()->prepare(
            'INSERT IGNORE INTO deadline_reminder_log (user_id, subject_type, subject_id, threshold_minutes)
             VALUES (:uid, :stype, :sid, :thr)'
        );
        $stmt->execute([
            'uid' => $userId,
            'stype' => $subjectType,
            'sid' => $subjectId,
            'thr' => $thresholdMinutes,
        ]);

        return $stmt->rowCount() > 0;
    } catch (Throwable $e) {
        error_log('TimeToLearn deadline_reminder_claim: ' . $e->getMessage());

        return false;
    }
}

function deadline_reminder_label(int $minutes): string
{
    return match ($minutes) {
        120 => '2 saat',
        60 => '1 saat',
        30 => '30 dakika',
        10 => '10 dakika',
        2 => '2 dakika',
        default => $minutes . ' dakika',
    };
}

/**
 * Eşikleri bir kez bildirir. Poll sırasında throttle edilir.
 */
function deadline_reminders_process_user(int $userId, bool $force = false): void
{
    if ($userId < 1 || !db_available()) {
        return;
    }

    if (!$force) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $last = (int) ($_SESSION['deadline_reminders_at'] ?? 0);
            if ($last > 0 && (time() - $last) < 45) {
                return;
            }
            $_SESSION['deadline_reminders_at'] = time();
        }
    }

    if (!deadline_reminder_ensure_table()) {
        return;
    }

    foreach (student_pending_deadlines($userId) as $item) {
        $left = (int) $item['seconds_left'];
        if ($left <= 0) {
            continue;
        }
        $leftMin = (int) ceil($left / 60);
        $kind = $item['type'] === 'exam' ? 'Sınav' : 'Ödev';
        $link = $item['type'] === 'exam'
            ? notifications_panel_link('student', 'panel/sinavlar/' . $item['id'])
            : notifications_panel_link('student', 'panel/odevler');
        $type = $item['type'] === 'exam' ? 'deadline_exam' : 'deadline_assignment';
        $bodyParts = array_filter([
            $item['course'] !== '' ? $item['course'] : null,
            $item['title'],
        ]);
        $body = implode(' · ', $bodyParts);

        foreach (deadline_reminder_thresholds() as $thr) {
            if ($leftMin > $thr) {
                continue;
            }
            if (!deadline_reminder_claim($userId, $item['type'], $item['id'], $thr)) {
                continue;
            }
            notify_user(
                $userId,
                $kind . ' bitiyor: ' . deadline_reminder_label($thr),
                $body,
                $link,
                $type
            );
        }
    }
}

function panel_nav_deadline_dot_html(string $navKey, array $urgencyMap): string
{
    if (!in_array($navKey, ['odevler', 'sinavlar'], true)) {
        return '';
    }
    $level = (string) ($urgencyMap[$navKey] ?? 'none');
    if ($level !== 'warn' && $level !== 'urgent') {
        $level = 'none';
    }
    $attrs = ' class="panel-nav-deadline-dot'
        . ($level === 'warn' ? ' is-warn' : '')
        . ($level === 'urgent' ? ' is-urgent' : '')
        . '" data-nav-deadline="' . e($navKey) . '"';
    if ($level === 'none') {
        $attrs .= ' hidden';
    }
    $title = $level === 'urgent'
        ? 'Son 30 dakika veya daha az'
        : ($level === 'warn' ? 'Süresi 2 saat içinde bitiyor' : '');

        return '<span' . $attrs . ($title !== '' ? ' title="' . e($title) . '"' : '') . ' aria-hidden="true"></span>';
}

/**
 * Tüm aktif öğrenciler için süre uyarılarını işle (CLI / cron).
 *
 * @return array{users:int,processed:int}
 */
function deadline_reminders_process_all(): array
{
    $stats = ['users' => 0, 'processed' => 0];
    if (!db_available() || !deadline_reminder_ensure_table()) {
        return $stats;
    }

    try {
        $stmt = db()->query(
            "SELECT id FROM users WHERE role = 'student' AND status = 'active' ORDER BY id ASC"
        );
        $ids = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
    } catch (Throwable $e) {
        error_log('TimeToLearn deadline_reminders_process_all: ' . $e->getMessage());

        return $stats;
    }

    foreach ($ids as $id) {
        $uid = (int) $id;
        if ($uid < 1) {
            continue;
        }
        $stats['users']++;
        deadline_reminders_process_user($uid, true);
        $stats['processed']++;
    }

    return $stats;
}
