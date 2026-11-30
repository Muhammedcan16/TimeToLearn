<?php

declare(strict_types=1);

/**
 * Herkese açık canlı yayınlar (ücretli / ücretsiz).
 */

function livestreams_ensure_table(): void
{
    static $done = false;
    if ($done || !db_available()) {
        return;
    }
    $done = true;

    try {
        $pdo = db();
        $exists = $pdo->query("SHOW TABLES LIKE 'livestreams'")->fetchAll();
        if ($exists !== []) {
            return;
        }
        $sql = ROOT_PATH . '/database/migrations/livestreams.sql';
        if (is_readable($sql)) {
            $pdo->exec((string) file_get_contents($sql));
        }
    } catch (Throwable $e) {
        error_log('livestreams_ensure_table: ' . $e->getMessage());
    }
}

/** @return array<string,string> */
function livestream_status_labels(): array
{
    return [
        'draft' => 'Taslak',
        'scheduled' => 'Planlandı',
        'live' => 'Canlı',
        'ended' => 'Sona erdi',
    ];
}

function livestream_status_label(string $status): string
{
    return livestream_status_labels()[$status] ?? $status;
}

/**
 * Kalan süre parçaları (gün / saat / dakika).
 *
 * @return array{days:int,hours:int,minutes:int,seconds:int,total:int}
 */
function livestream_countdown_parts(int $remainingSec): array
{
    $total = max(0, $remainingSec);
    $days = intdiv($total, 86400);
    $hours = intdiv($total % 86400, 3600);
    $minutes = intdiv($total % 3600, 60);
    $seconds = $total % 60;

    return [
        'days' => $days,
        'hours' => $hours,
        'minutes' => $minutes,
        'seconds' => $seconds,
        'total' => $total,
    ];
}

/**
 * Örn: "2 gün 5 saat 12 dakika kaldı" / "Canlı başladı"
 */
function livestream_countdown_label(int $remainingSec, string $status = 'scheduled'): string
{
    if ($status === 'ended') {
        return 'Yayın sona erdi';
    }
    if ($remainingSec <= 0 || $status === 'live') {
        return 'Canlı yayın başladı';
    }

    $p = livestream_countdown_parts($remainingSec);

    return $p['days'] . ' gün ' . $p['hours'] . ' saat ' . $p['minutes'] . ' dakika kaldı';
}

/**
 * @param array<string,mixed> $row
 * @return array<string,mixed>
 */
function livestream_normalize(array $row): array
{
    $isFree = !empty($row['is_free']);
    $price = (int) ($row['price'] ?? 0);
    $status = (string) ($row['status'] ?? 'scheduled');
    $startsAt = (string) ($row['starts_at'] ?? '');
    $endsAt = (string) ($row['ends_at'] ?? '');
    $cover = trim((string) ($row['cover_image'] ?? ''));

    $whenLabel = '';
    $startsTs = 0;
    $remainingSec = 0;
    if ($startsAt !== '') {
        try {
            $tz = function_exists('home_alerts_timezone')
                ? home_alerts_timezone()
                : new DateTimeZone('Europe/Istanbul');
            $starts = new DateTimeImmutable($startsAt, $tz);
            $whenLabel = $starts->format('d.m.Y H:i');
            $startsTs = $starts->getTimestamp();
            $nowTs = (function_exists('home_alerts_now')
                ? home_alerts_now()
                : new DateTimeImmutable('now', $tz)
            )->getTimestamp();
            $remainingSec = $startsTs - $nowTs;
        } catch (Throwable $e) {
            $whenLabel = $startsAt;
        }
    }

    $countdownLabel = $startsTs > 0
        ? livestream_countdown_label($remainingSec, $status)
        : '';

    $hasStreamLink = $isFree
        && in_array($status, ['scheduled', 'live'], true)
        && trim((string) ($row['stream_url'] ?? '')) !== '';
    $joinUnlocked = $status === 'live'
        || ($startsTs > 0 && $remainingSec <= 0);

    return [
        'id' => (int) ($row['id'] ?? 0),
        'title' => (string) ($row['title'] ?? ''),
        'slug' => (string) ($row['slug'] ?? ''),
        'summary' => (string) ($row['summary'] ?? ''),
        'description' => (string) ($row['description'] ?? ''),
        'cover_image' => $cover,
        'cover_url' => $cover !== '' ? (function_exists('media_url') ? media_url($cover) : asset('images/' . ltrim($cover, '/'))) : '',
        'instructor_name' => (string) ($row['instructor_name'] ?? ''),
        'stream_url' => trim((string) ($row['stream_url'] ?? '')),
        'recording_url' => trim((string) ($row['recording_url'] ?? '')),
        'is_free' => $isFree,
        'price' => $price,
        'price_label' => $isFree ? 'Ücretsiz' : format_price_try($price),
        'status' => $status,
        'status_label' => livestream_status_label($status),
        'starts_at' => $startsAt,
        'ends_at' => $endsAt,
        'starts_label' => $whenLabel,
        'starts_ts' => $startsTs,
        'remaining_sec' => $remainingSec,
        'countdown_label' => $countdownLabel,
        'is_published' => !empty($row['is_published']),
        'sort_order' => (int) ($row['sort_order'] ?? 0),
        'url' => url('canli-yayinlar/' . rawurlencode((string) ($row['slug'] ?? ''))),
        'has_stream_link' => $hasStreamLink,
        'can_join' => $hasStreamLink && $joinUnlocked,
    ];
}

/**
 * @return list<array<string,mixed>>
 */
function livestreams_public(string $filter = 'all'): array
{
    livestreams_ensure_table();
    if (!db_available()) {
        return [];
    }

    try {
        $sql = 'SELECT * FROM livestreams
                WHERE is_published = 1 AND status <> "draft"
                ORDER BY
                  CASE status
                    WHEN "live" THEN 0
                    WHEN "scheduled" THEN 1
                    ELSE 2
                  END,
                  starts_at IS NULL, starts_at ASC, sort_order ASC, id DESC';
        $rows = db()->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }

    $out = [];
    foreach ($rows as $row) {
        $item = livestream_normalize($row);
        if ($filter === 'free' && !$item['is_free']) {
            continue;
        }
        if ($filter === 'paid' && $item['is_free']) {
            continue;
        }
        if ($filter === 'live' && $item['status'] !== 'live') {
            continue;
        }
        if ($filter === 'upcoming' && $item['status'] !== 'scheduled') {
            continue;
        }
        if ($filter === 'ended' && $item['status'] !== 'ended') {
            continue;
        }
        $out[] = $item;
    }

    return $out;
}

function livestream_by_slug(string $slug): ?array
{
    livestreams_ensure_table();
    $slug = trim($slug);
    if ($slug === '' || !db_available()) {
        return null;
    }

    try {
        $stmt = db()->prepare(
            'SELECT * FROM livestreams
             WHERE slug = :slug AND is_published = 1 AND status <> "draft"
             LIMIT 1'
        );
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return null;
    }

    return $row ? livestream_normalize($row) : null;
}

/** @return list<array<string,mixed>> */
function admin_livestreams(): array
{
    livestreams_ensure_table();
    if (!db_available()) {
        return [];
    }

    try {
        $rows = db()->query(
            'SELECT * FROM livestreams
             ORDER BY
               CASE status WHEN "live" THEN 0 WHEN "scheduled" THEN 1 ELSE 2 END,
               starts_at IS NULL, starts_at DESC, id DESC'
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }

    return array_map('livestream_normalize', $rows);
}

function admin_livestream_by_id(int $id): ?array
{
    livestreams_ensure_table();
    if ($id < 1 || !db_available()) {
        return null;
    }

    try {
        $stmt = db()->prepare('SELECT * FROM livestreams WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return null;
    }

    return $row ? livestream_normalize($row) : null;
}

function admin_unique_livestream_slug(string $base, ?int $ignoreId = null): string
{
    $slug = admin_slugify($base);
    $n = 0;
    while (true) {
        $candidate = $n === 0 ? $slug : $slug . '-' . $n;
        $sql = 'SELECT id FROM livestreams WHERE slug = :slug';
        $params = ['slug' => $candidate];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreId;
        }
        $sql .= ' LIMIT 1';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $candidate;
        }
        $n++;
    }
}

/**
 * @param array<string,mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function admin_save_livestream(array $data, int $id = 0): array
{
    livestreams_ensure_table();
    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı yok.'];
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        return ['ok' => false, 'error' => 'Başlık gerekli.'];
    }

    $slugInput = trim((string) ($data['slug'] ?? ''));
    $slug = admin_unique_livestream_slug($slugInput !== '' ? $slugInput : $title, $id > 0 ? $id : null);
    $summary = mb_substr(trim((string) ($data['summary'] ?? '')), 0, 500);
    $description = trim((string) ($data['description'] ?? ''));
    $instructor = mb_substr(trim((string) ($data['instructor_name'] ?? '')), 0, 120);
    $streamUrl = mb_substr(trim((string) ($data['stream_url'] ?? '')), 0, 500);
    $recordingUrl = mb_substr(trim((string) ($data['recording_url'] ?? '')), 0, 500);
    $cover = mb_substr(trim((string) ($data['cover_image'] ?? '')), 0, 255);
    $isFree = !empty($data['is_free']) ? 1 : 0;
    $price = max(0, (int) ($data['price'] ?? 0));
    if ($isFree) {
        $price = 0;
    } elseif ($price < 1) {
        return ['ok' => false, 'error' => 'Ücretli yayın için fiyat girin.'];
    }

    $status = (string) ($data['status'] ?? 'scheduled');
    if (!isset(livestream_status_labels()[$status])) {
        $status = 'scheduled';
    }

    $startsAt = trim((string) ($data['starts_at'] ?? ''));
    $endsAt = trim((string) ($data['ends_at'] ?? ''));
    $startsAt = $startsAt !== '' ? str_replace('T', ' ', $startsAt) : null;
    $endsAt = $endsAt !== '' ? str_replace('T', ' ', $endsAt) : null;
    if ($startsAt !== null && strlen($startsAt) === 16) {
        $startsAt .= ':00';
    }
    if ($endsAt !== null && strlen($endsAt) === 16) {
        $endsAt .= ':00';
    }

    $isPublished = !empty($data['is_published']) ? 1 : 0;
    $sortOrder = (int) ($data['sort_order'] ?? 0);
    $createdBy = (int) (auth_user()['id'] ?? 0) ?: null;

    try {
        if ($id > 0) {
            if (admin_livestream_by_id($id) === null) {
                return ['ok' => false, 'error' => 'Yayın bulunamadı.'];
            }
            $stmt = db()->prepare(
                'UPDATE livestreams SET
                    title = :title, slug = :slug, summary = :summary, description = :description,
                    cover_image = :cover, instructor_name = :instructor,
                    stream_url = :stream_url, recording_url = :recording_url,
                    is_free = :is_free, price = :price, status = :status,
                    starts_at = :starts_at, ends_at = :ends_at,
                    is_published = :published, sort_order = :sort_order
                 WHERE id = :id'
            );
            $stmt->execute([
                'title' => $title,
                'slug' => $slug,
                'summary' => $summary !== '' ? $summary : null,
                'description' => $description !== '' ? $description : null,
                'cover' => $cover !== '' ? $cover : null,
                'instructor' => $instructor !== '' ? $instructor : null,
                'stream_url' => $streamUrl !== '' ? $streamUrl : null,
                'recording_url' => $recordingUrl !== '' ? $recordingUrl : null,
                'is_free' => $isFree,
                'price' => $price,
                'status' => $status,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'published' => $isPublished,
                'sort_order' => $sortOrder,
                'id' => $id,
            ]);

            return ['ok' => true, 'id' => $id];
        }

        $stmt = db()->prepare(
            'INSERT INTO livestreams
                (title, slug, summary, description, cover_image, instructor_name,
                 stream_url, recording_url, is_free, price, status, starts_at, ends_at,
                 is_published, sort_order, created_by)
             VALUES
                (:title, :slug, :summary, :description, :cover, :instructor,
                 :stream_url, :recording_url, :is_free, :price, :status, :starts_at, :ends_at,
                 :published, :sort_order, :created_by)'
        );
        $stmt->execute([
            'title' => $title,
            'slug' => $slug,
            'summary' => $summary !== '' ? $summary : null,
            'description' => $description !== '' ? $description : null,
            'cover' => $cover !== '' ? $cover : null,
            'instructor' => $instructor !== '' ? $instructor : null,
            'stream_url' => $streamUrl !== '' ? $streamUrl : null,
            'recording_url' => $recordingUrl !== '' ? $recordingUrl : null,
            'is_free' => $isFree,
            'price' => $price,
            'status' => $status,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'published' => $isPublished,
            'sort_order' => $sortOrder,
            'created_by' => $createdBy,
        ]);

        return ['ok' => true, 'id' => (int) db()->lastInsertId()];
    } catch (Throwable $e) {
        error_log('admin_save_livestream: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Kayıt başarısız.'];
    }
}

/** @return array{ok:bool,error?:string} */
function admin_delete_livestream(int $id): array
{
    if (admin_livestream_by_id($id) === null) {
        return ['ok' => false, 'error' => 'Yayın bulunamadı.'];
    }
    try {
        $stmt = db()->prepare('DELETE FROM livestreams WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Silinemedi.'];
    }
}

/** @return array{ok:bool,error?:string} */
function admin_set_livestream_published(int $id, bool $published): array
{
    if (admin_livestream_by_id($id) === null) {
        return ['ok' => false, 'error' => 'Yayın bulunamadı.'];
    }
    try {
        $stmt = db()->prepare('UPDATE livestreams SET is_published = :p WHERE id = :id');
        $stmt->execute(['p' => $published ? 1 : 0, 'id' => $id]);

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Güncellenemedi.'];
    }
}

/** @return array{ok:bool,error?:string} */
function admin_set_livestream_status(int $id, string $status): array
{
    if (!isset(livestream_status_labels()[$status])) {
        return ['ok' => false, 'error' => 'Geçersiz durum.'];
    }
    if (admin_livestream_by_id($id) === null) {
        return ['ok' => false, 'error' => 'Yayın bulunamadı.'];
    }
    try {
        $stmt = db()->prepare('UPDATE livestreams SET status = :s WHERE id = :id');
        $stmt->execute(['s' => $status, 'id' => $id]);

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Güncellenemedi.'];
    }
}
