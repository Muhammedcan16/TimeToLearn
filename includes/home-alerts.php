<?php

declare(strict_types=1);

/**
 * Ana sayfa bilgilendirme pop-up’ları (ders / canlı yayın).
 */

function home_alerts_timezone(): DateTimeZone
{
    global $config;
    $tz = (string) ($config['timezone'] ?? 'Europe/Istanbul');

    try {
        return new DateTimeZone($tz !== '' ? $tz : 'Europe/Istanbul');
    } catch (Throwable $e) {
        return new DateTimeZone('Europe/Istanbul');
    }
}

function home_alerts_now(): DateTimeImmutable
{
    return new DateTimeImmutable('now', home_alerts_timezone());
}

/**
 * @return list<array<string,mixed>>
 */
function home_alerts_active_lessons(?DateTimeImmutable $now = null): array
{
    if (!db_available()) {
        return [];
    }

    $now = $now ?? home_alerts_now();
    $ymd = $now->format('Y-m-d');
    $time = $now->format('H:i:s');
    $dow = (int) $now->format('N');
    $out = [];
    $seen = [];

    // 1) Canlı oturum kaydı (live_sessions)
    try {
        $stmt = db()->query(
            'SELECT ls.id, ls.course_id, ls.title, ls.starts_at, ls.ends_at, ls.status,
                    c.title AS course_title, c.start_date, c.weeks_count, c.slug
             FROM live_sessions ls
             INNER JOIN courses c ON c.id = ls.course_id
             WHERE c.is_published = 1
               AND ls.status IN ("scheduled","live")
               AND ls.starts_at <= NOW()
               AND (ls.ends_at IS NULL OR ls.ends_at >= NOW())
             ORDER BY ls.starts_at DESC
             LIMIT 20'
        );
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $cid = (int) ($row['course_id'] ?? 0);
            $starts = (string) ($row['starts_at'] ?? '');
            $ends = (string) ($row['ends_at'] ?? '');
            if ($ends === '') {
                try {
                    $ends = (new DateTimeImmutable($starts, home_alerts_timezone()))
                        ->modify('+45 minutes')
                        ->format('Y-m-d H:i:s');
                } catch (Throwable $e) {
                    continue;
                }
            }
            $key = 'ls-' . (int) ($row['id'] ?? 0);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $weekNo = function_exists('teacher_course_week_number')
                ? teacher_course_week_number($row, $ymd)
                : 1;
            $out[] = [
                'id' => $key,
                'type' => 'lesson',
                'course_id' => $cid,
                'course_title' => (string) ($row['course_title'] ?? 'Kurs'),
                'title' => (string) ($row['title'] ?? 'Canlı ders'),
                'week' => $weekNo,
                'starts_at' => $starts,
                'ends_at' => $ends,
                'url' => url('kurslar/' . rawurlencode((string) ($row['slug'] ?? ''))),
                'message' => home_alerts_lesson_message(
                    (string) ($row['course_title'] ?? 'Kurs'),
                    $weekNo
                ),
            ];
        }
    } catch (Throwable $e) {
        // ignore
    }

    // 2) Haftalık ders slotları (şu anki gün/saat)
    try {
        $stmt = db()->query(
            'SELECT c.id AS course_id, c.title AS course_title, c.start_date, c.weeks_count, c.slug,
                    s.id AS slot_id, s.weekday, s.start_time, s.end_time, s.label
             FROM course_lesson_slots s
             INNER JOIN courses c ON c.id = s.course_id
             WHERE c.is_published = 1
               AND c.start_date IS NOT NULL
               AND c.start_date <> "0000-00-00"
               AND s.weekday = ' . $dow
        );
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $startRaw = trim((string) ($row['start_date'] ?? ''));
            $courseStart = DateTimeImmutable::createFromFormat('Y-m-d', substr($startRaw, 0, 10), home_alerts_timezone());
            if (!$courseStart) {
                continue;
            }
            $weeks = max(1, min(52, (int) ($row['weeks_count'] ?? 8)));
            $courseEnd = $courseStart->modify('+' . (($weeks * 7) - 1) . ' days');
            $today = $now->setTime(0, 0, 0);
            if ($today < $courseStart->setTime(0, 0, 0) || $today > $courseEnd->setTime(23, 59, 59)) {
                continue;
            }

            $startTime = substr((string) ($row['start_time'] ?? ''), 0, 8);
            $endTime = substr((string) ($row['end_time'] ?? ''), 0, 8);
            if ($startTime === '') {
                continue;
            }
            if (strlen($startTime) === 5) {
                $startTime .= ':00';
            }
            if ($endTime === '' || $endTime === '00:00:00') {
                try {
                    $endTime = (new DateTimeImmutable($ymd . ' ' . $startTime, home_alerts_timezone()))
                        ->modify('+45 minutes')
                        ->format('H:i:s');
                } catch (Throwable $e) {
                    continue;
                }
            } elseif (strlen($endTime) === 5) {
                $endTime .= ':00';
            }

            if ($time < $startTime || $time > $endTime) {
                continue;
            }

            $cid = (int) ($row['course_id'] ?? 0);
            $key = 'slot-' . $cid . '-' . $ymd . '-' . substr($startTime, 0, 5);
            if (isset($seen[$key]) || isset($seen['ls-course-' . $cid])) {
                // Aynı kurs için live_session varsa slot’u atla
                $hasLive = false;
                foreach ($out as $existing) {
                    if ((int) ($existing['course_id'] ?? 0) === $cid) {
                        $hasLive = true;
                        break;
                    }
                }
                if ($hasLive || isset($seen[$key])) {
                    continue;
                }
            }
            $seen[$key] = true;

            $weekNo = function_exists('teacher_course_week_number')
                ? teacher_course_week_number($row, $ymd)
                : 1;

            $out[] = [
                'id' => $key,
                'type' => 'lesson',
                'course_id' => $cid,
                'course_title' => (string) ($row['course_title'] ?? 'Kurs'),
                'title' => trim((string) ($row['label'] ?? '')) !== ''
                    ? (string) $row['label']
                    : 'Canlı ders',
                'week' => $weekNo,
                'starts_at' => $ymd . ' ' . $startTime,
                'ends_at' => $ymd . ' ' . $endTime,
                'url' => url('kurslar/' . rawurlencode((string) ($row['slug'] ?? ''))),
                'message' => home_alerts_lesson_message(
                    (string) ($row['course_title'] ?? 'Kurs'),
                    $weekNo
                ),
            ];
        }
    } catch (Throwable $e) {
        // ignore
    }

    return $out;
}

function home_alerts_lesson_message(string $courseTitle, int $weekNo): string
{
    $courseTitle = trim($courseTitle) !== '' ? trim($courseTitle) : 'Kurs';
    $weekNo = max(1, $weekNo);

    return $courseTitle . ' kursumuz ders işlemeye başladı · ' . $weekNo . '. hafta dersi';
}

/**
 * Canlı yayın hatırlatmaları.
 *
 * @return list<array<string,mixed>>
 */
function home_alerts_livestreams(?DateTimeImmutable $now = null): array
{
    livestreams_ensure_table();
    if (!db_available()) {
        return [];
    }

    $now = $now ?? home_alerts_now();
    $out = [];

    try {
        $stmt = db()->query(
            'SELECT id, title, slug, starts_at, ends_at, status, is_free, price, stream_url
             FROM livestreams
             WHERE is_published = 1
               AND status IN ("scheduled","live")
               AND starts_at IS NOT NULL
               AND starts_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
               AND starts_at <= DATE_ADD(NOW(), INTERVAL 120 DAY)
             ORDER BY starts_at ASC
             LIMIT 30'
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }

    foreach ($rows as $row) {
        $startsRaw = (string) ($row['starts_at'] ?? '');
        try {
            $starts = new DateTimeImmutable($startsRaw, home_alerts_timezone());
        } catch (Throwable $e) {
            continue;
        }

        $remaining = $starts->getTimestamp() - $now->getTimestamp();
        $elapsed = $now->getTimestamp() - $starts->getTimestamp();
        $status = (string) ($row['status'] ?? 'scheduled');
        $id = (int) ($row['id'] ?? 0);
        $title = (string) ($row['title'] ?? 'Canlı yayın');
        $url = url('canli-yayinlar/' . rawurlencode((string) ($row['slug'] ?? '')));
        $countdown = livestream_countdown_label($remaining, $status);
        $phases = [];

        // 1 gün kala (~18–26 saat)
        if ($remaining > 18 * 3600 && $remaining <= 26 * 3600) {
            $phases[] = [
                'phase' => 'day',
                'kicker' => 'Canlı yayın hatırlatması',
                'message' => 'Başlamasına kalan süre',
                'countdown' => $countdown,
                'ttl_sec' => 0,
            ];
        }
        // Son 1 saat
        if ($remaining > 1800 && $remaining <= 3600) {
            $phases[] = [
                'phase' => 'hour',
                'kicker' => 'Canlı yayın yaklaşıyor',
                'message' => 'Başlamasına kalan süre',
                'countdown' => $countdown,
                'ttl_sec' => 0,
            ];
        }
        // Son 30 dk — tek seferlik, başlayana kadar süre gösterilir
        if ($remaining > 0 && $remaining <= 1800) {
            $phases[] = [
                'phase' => 'half',
                'kicker' => 'Canlı yayın yaklaşıyor',
                'message' => 'Başlamasına kalan süre',
                'countdown' => $countdown,
                'ttl_sec' => 0,
            ];
        }
        // Başladı: 3 dakika
        if ($elapsed >= 0 && $elapsed <= 180 && ($status === 'live' || $status === 'scheduled')) {
            $phases[] = [
                'phase' => 'started',
                'kicker' => 'Canlı yayın başladı',
                'message' => 'Yayın şu an canlı',
                'countdown' => 'Canlı yayın başladı',
                'ttl_sec' => max(5, 180 - $elapsed),
            ];
        }

        if ($phases === []) {
            continue;
        }

        $out[] = [
            'id' => 'stream-' . $id,
            'type' => 'stream',
            'stream_id' => $id,
            'title' => $title,
            'url' => $url,
            'starts_at' => $startsRaw,
            'starts_ts' => $starts->getTimestamp(),
            'status' => $status,
            'remaining_sec' => $remaining,
            'elapsed_sec' => $elapsed,
            'countdown' => $countdown,
            'phases' => $phases,
        ];
    }

    return $out;
}

/**
 * @return array{ok:bool,server_time:string,server_ts:int,lessons:list,streams:list}
 */
function home_alerts_payload(): array
{
    $now = home_alerts_now();

    return [
        'ok' => true,
        'server_time' => $now->format('Y-m-d H:i:s'),
        'server_ts' => $now->getTimestamp(),
        'lessons' => home_alerts_active_lessons($now),
        'streams' => home_alerts_livestreams($now),
    ];
}
