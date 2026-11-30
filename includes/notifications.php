<?php

declare(strict_types=1);

/**
 * Panel bildirimleri (zil)
 */

/**
 * @return array{ok:bool,id?:int,error?:string}
 */
function notify_user(
    int $userId,
    string $title,
    string $body = '',
    string $link = '',
    string $type = 'info'
): array {
    if (!db_available() || $userId < 1) {
        return ['ok' => false, 'error' => 'Kullanıcı yok.'];
    }

    $title = trim($title);
    $body = trim($body);
    $link = trim($link);
    $type = preg_replace('/[^a-z0-9_]/', '', strtolower($type)) ?: 'info';

    if ($title === '') {
        return ['ok' => false, 'error' => 'Başlık gerekli.'];
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO notifications (user_id, type, title, body, link)
             VALUES (:uid, :type, :title, :body, :link)'
        );
        $stmt->execute([
            'uid' => $userId,
            'type' => mb_substr($type, 0, 40),
            'title' => mb_substr($title, 0, 200),
            'body' => $body !== '' ? mb_substr($body, 0, 1000) : null,
            'link' => $link !== '' ? mb_substr($link, 0, 255) : null,
        ]);

        return ['ok' => true, 'id' => (int) db()->lastInsertId()];
    } catch (Throwable $e) {
        error_log('TimeToLearn notify_user: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Bildirim kaydedilemedi.'];
    }
}

/**
 * Belirli role sahip aktif kullanıcılara bildirim.
 *
 * @return int gönderilen sayısı
 */
function notify_role(string $role, string $title, string $body = '', string $link = '', string $type = 'info'): int
{
    if (!db_available() || !in_array($role, ['student', 'teacher', 'admin', 'support'], true)) {
        return 0;
    }

    try {
        $stmt = db()->prepare(
            'SELECT id FROM users WHERE role = :role AND status = "active"'
        );
        $stmt->execute(['role' => $role]);
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $n = 0;
        foreach ($ids as $id) {
            if (notify_user((int) $id, $title, $body, $link, $type)['ok'] ?? false) {
                $n++;
            }
        }

        return $n;
    } catch (Throwable $e) {
        return 0;
    }
}

/** Panel route yolu (url() için). */
function notifications_panel_link(string $role, string $suffix): string
{
    $suffix = trim($suffix, '/');

    return match ($role) {
        'admin' => panel_app_route('admin', $suffix === '' ? 'panel' : $suffix),
        'support' => panel_app_route('support', $suffix === '' ? 'panel' : $suffix),
        'teacher' => panel_app_route('teacher', $suffix === '' ? 'panel' : $suffix),
        default => panel_app_route('student', $suffix),
    };
}

/**
 * @return list<int>
 */
function notifications_course_teacher_ids(int $courseId): array
{
    if (!db_available() || $courseId < 1) {
        return [];
    }

    try {
        $stmt = db()->prepare(
            'SELECT DISTINCT u.id
             FROM users u
             LEFT JOIN instructors i ON i.user_id = u.id
             INNER JOIN courses c ON c.id = :cid
             WHERE u.role = "teacher" AND u.status = "active"
               AND (
                    (c.created_by IS NOT NULL AND c.created_by = u.id)
                    OR (c.instructor_id IS NOT NULL AND i.id = c.instructor_id)
               )'
        );
        $stmt->execute(['cid' => $courseId]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

        return array_map('intval', $rows);
    } catch (Throwable $e) {
        return [];
    }
}

function notifications_unread_count(int $userId): int
{
    if (!db_available() || $userId < 1) {
        return 0;
    }

    try {
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND read_at IS NULL'
        );
        $stmt->execute(['uid' => $userId]);

        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * @return list<array<string,mixed>>
 */
function notifications_list(int $userId, int $limit = 30, int $afterId = 0): array
{
    if (!db_available() || $userId < 1) {
        return [];
    }

    $limit = max(1, min(50, $limit));

    try {
        if ($afterId > 0) {
            $stmt = db()->prepare(
                'SELECT id, type, title, body, link, read_at, created_at
                 FROM notifications
                 WHERE user_id = :uid AND id > :after
                 ORDER BY id ASC
                 LIMIT ' . $limit
            );
            $stmt->execute(['uid' => $userId, 'after' => $afterId]);
        } else {
            $stmt = db()->prepare(
                'SELECT id, type, title, body, link, read_at, created_at
                 FROM notifications
                 WHERE user_id = :uid
                 ORDER BY id DESC
                 LIMIT ' . $limit
            );
            $stmt->execute(['uid' => $userId]);
        }

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = [];
        foreach ($rows as $row) {
            $link = (string) ($row['link'] ?? '');
            $out[] = [
                'id' => (int) $row['id'],
                'type' => (string) $row['type'],
                'title' => (string) $row['title'],
                'body' => (string) ($row['body'] ?? ''),
                'link' => $link,
                'page' => notifications_page_label($link),
                'href' => $link !== '' ? url($link) : '',
                'read' => !empty($row['read_at']),
                'created_at' => (string) $row['created_at'],
            ];
        }

        return $out;
    } catch (Throwable $e) {
        error_log('TimeToLearn notifications_list: ' . $e->getMessage());

        return [];
    }
}

/** Bildirim linkinden okunabilir sayfa adı */
function notifications_page_label(string $link): string
{
    $link = trim($link, '/');
    if ($link === '') {
        return '';
    }

    $path = $link;
    if (str_contains($path, '?')) {
        $path = explode('?', $path, 2)[0];
    }
    $parts = array_values(array_filter(explode('/', $path)));
    $last = (string) end($parts);
    if ($last !== '' && ctype_digit($last) && count($parts) >= 2) {
        $last = (string) $parts[count($parts) - 2];
    }

    $map = [
        'panel' => 'Özet',
        'dashboard' => 'Özet',
        'muhasebe' => 'Muhasebe',
        'kayitlar' => 'Kayıtlar',
        'kurslar' => 'Kurslar',
        'odevler' => 'Ödevler',
        'sinavlar' => 'Sınavlar',
        'sonuclar' => 'Sonuçlar',
        'mesajlar' => 'Mesajlar',
        'randevular' => 'Randevular',
        'canli-gorusme' => 'Canlı görüşme',
        'ogrenciler' => 'Öğrenciler',
        'ogretmenler' => 'Öğretmenler',
        'temsilciler' => 'Temsilciler',
        'sertifikalar' => 'Sertifikalar',
        'sinif' => 'Sınıf',
        'dersler' => 'Dersler',
        'musaitlik' => 'Müsaitlik',
    ];

    return $map[$last] ?? ($last !== '' ? $last : 'Panel');
}

/**
 * @return array{ok:bool,unread:int,items:list,latest_id:int}
 */
function notifications_poll(int $userId, int $afterId = 0): array
{
    $items = notifications_list($userId, 30, $afterId > 0 ? $afterId : 0);
    // İlk yüklemede after=0 → son 30 (DESC); poll after>0 → yeni olanlar ASC
    if ($afterId < 1) {
        // UI için yeniden eskiden yeniye sıralama gerekmez; listeyi olduğu gibi ver
    }
    $latest = $afterId;
    foreach ($items as $item) {
        $latest = max($latest, (int) $item['id']);
    }

    return [
        'ok' => true,
        'unread' => notifications_unread_count($userId),
        'items' => $items,
        'latest_id' => $latest,
    ];
}

function notifications_mark_read(int $userId, int $notificationId): bool
{
    if (!db_available() || $userId < 1 || $notificationId < 1) {
        return false;
    }

    try {
        $stmt = db()->prepare(
            'UPDATE notifications SET read_at = NOW()
             WHERE id = :id AND user_id = :uid AND read_at IS NULL'
        );
        $stmt->execute(['id' => $notificationId, 'uid' => $userId]);

        return $stmt->rowCount() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function notifications_mark_all_read(int $userId): int
{
    if (!db_available() || $userId < 1) {
        return 0;
    }

    try {
        $stmt = db()->prepare(
            'UPDATE notifications SET read_at = NOW()
             WHERE user_id = :uid AND read_at IS NULL'
        );
        $stmt->execute(['uid' => $userId]);

        return $stmt->rowCount();
    } catch (Throwable $e) {
        return 0;
    }
}

/** Panel kabuğundaki zil HTML’i */
function panel_notifications_bell_html(string $role, int $userId): string
{
    if ($userId < 1) {
        return '';
    }

    $unread = notifications_unread_count($userId);
    $api = e(url('api/notifications.php'));
    $csrf = e(auth_csrf_token());
    $roleEsc = e($role);
    $badge = $unread > 0
        ? '<span class="panel-notif-badge" data-notif-badge>' . e((string) min(99, $unread)) . '</span>'
        : '<span class="panel-notif-badge" data-notif-badge hidden></span>';

    return <<<HTML
<div class="panel-notif" id="panel-notif" data-api="{$api}" data-role="{$roleEsc}" data-csrf="{$csrf}" data-latest-id="0">
    <button type="button" class="panel-notif-bell" id="panel-notif-bell" aria-expanded="false" aria-controls="panel-notif-pop" aria-label="Bildirimler" data-notif-toggle="1">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5"/>
            <path d="M9 17a3 3 0 0 0 6 0"/>
        </svg>
        {$badge}
    </button>
    <div class="panel-notif-pop" id="panel-notif-pop" hidden role="dialog" aria-label="Bildirimler">
        <div class="panel-notif-pop-head">
            <strong>Bildirimler</strong>
            <button type="button" class="btn btn-outline btn-sm" id="panel-notif-read-all">Tümünü okudum</button>
        </div>
        <div class="panel-notif-list" id="panel-notif-list">
            <p class="panel-muted panel-notif-empty">Bildirim yok.</p>
        </div>
    </div>
</div>
HTML;
}
