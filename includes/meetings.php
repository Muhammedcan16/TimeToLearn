<?php

declare(strict_types=1);

/**
 * Canlı sınıf / görüşme linkleme — Toplanalım entegrasyon iskeleti.
 * TOPLANALIM_ENABLED=1 olana kadar mevcut meeting_url yedek olarak kullanılır.
 */

/** @return array{enabled:bool,base_url:string,join_path:string,name:string} */
function meeting_platform_config(): array
{
    $enabledRaw = strtolower(trim((string) (getenv('TOPLANALIM_ENABLED') ?: '0')));
    $enabled = in_array($enabledRaw, ['1', 'true', 'yes', 'on'], true);

    return [
        'enabled' => $enabled,
        'base_url' => rtrim((string) (getenv('TOPLANALIM_BASE_URL') ?: 'https://app.toplanalim.com'), '/'),
        'join_path' => (string) (getenv('TOPLANALIM_JOIN_PATH') ?: '/o/{room}'),
        'name' => trim((string) (getenv('TOPLANALIM_NAME') ?: 'Toplanalım')) ?: 'Toplanalım',
    ];
}

function meeting_platform_enabled(): bool
{
    return meeting_platform_config()['enabled'];
}

function meeting_platform_name(): string
{
    return meeting_platform_config()['name'];
}

/**
 * Oturum için kalıcı oda kimliği (Toplanalım room id).
 */
function meeting_session_room_id(array $session): string
{
    $custom = trim((string) ($session['meeting_room_id'] ?? ''));
    if ($custom !== '') {
        return $custom;
    }

    $id = (int) ($session['id'] ?? 0);
    if ($id > 0) {
        return 'ttl-s' . $id;
    }

    $courseId = (int) ($session['course_id'] ?? 0);
    $starts = preg_replace('/\D+/', '', (string) ($session['starts_at'] ?? '')) ?? '';

    return 'ttl-c' . $courseId . ($starts !== '' ? '-' . substr($starts, 0, 12) : '');
}

/**
 * Toplanalım katılım URL’si üretir (platform açıkken).
 *
 * @param 'host'|'participant'|'guest' $role
 */
function meeting_build_toplanalim_url(array $session, string $role = 'participant'): string
{
    $cfg = meeting_platform_config();
    $room = rawurlencode(meeting_session_room_id($session));
    $path = str_replace(
        ['{room}', '{role}', '{session_id}'],
        [$room, rawurlencode($role), (string) (int) ($session['id'] ?? 0)],
        $cfg['join_path']
    );
    if ($path === '' || $path[0] !== '/') {
        $path = '/' . ltrim($path, '/');
    }

    $url = $cfg['base_url'] . $path;
    $user = auth_user();
    $query = [
        'role' => $role,
        'src' => 'timetolearn',
    ];
    if ($user) {
        $query['uid'] = (string) (int) ($user['id'] ?? 0);
        $query['name'] = (string) ($user['name'] ?? '');
    }
    $sessionId = (int) ($session['id'] ?? 0);
    if ($sessionId > 0) {
        $query['sid'] = (string) $sessionId;
    }

    return $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
}

/**
 * Canlı sınıf oturumu için katılım durumu.
 *
 * @param 'host'|'participant' $role  host = öğretmen, participant = öğrenci
 * @return array{
 *   ready:bool,
 *   url:?string,
 *   label:string,
 *   hint:string,
 *   provider:string,
 *   room_id:string,
 *   external:bool
 * }
 */
function meeting_join_for_live_session(array $session, string $role = 'participant'): array
{
    $role = $role === 'host' ? 'host' : 'participant';
    $name = meeting_platform_name();
    $roomId = meeting_session_room_id($session);
    $legacy = trim((string) ($session['meeting_url'] ?? ''));

    if (meeting_platform_enabled()) {
        return [
            'ready' => true,
            'url' => meeting_build_toplanalim_url($session, $role),
            'label' => $role === 'host' ? 'Sınıfa gir' : 'Sınıfa katıl',
            'hint' => $name . ' ile açılır',
            'provider' => 'toplanalim',
            'room_id' => $roomId,
            'external' => true,
        ];
    }

    // Geçici: manuel / eski meeting_url
    if ($legacy !== '') {
        return [
            'ready' => true,
            'url' => $legacy,
            'label' => $role === 'host' ? 'Sınıfa gir' : 'Sınıfa katıl',
            'hint' => 'Geçici toplantı linki',
            'provider' => 'legacy',
            'room_id' => $roomId,
            'external' => true,
        ];
    }

    return [
        'ready' => false,
        'url' => null,
        'label' => $role === 'host' ? 'Sınıfa gir' : 'Sınıfa katıl',
        'hint' => 'Toplantı linki henüz eklenmedi',
        'provider' => 'none',
        'room_id' => $roomId,
        'external' => false,
    ];
}

/**
 * Randevu / destek görüşmeleri için aynı iskelet (ileride Toplanalım).
 *
 * @return array{ready:bool,url:?string,label:string,hint:string,provider:string,external:bool}
 */
function meeting_join_for_booking(array $booking, string $role = 'host'): array
{
    $name = meeting_platform_name();
    $legacy = trim((string) ($booking['meeting_link'] ?? ''));
    $bookingId = (int) ($booking['id'] ?? 0);
    $roomId = 'ttl-a' . max(0, $bookingId);

    if (meeting_platform_enabled() && $bookingId > 0) {
        $sessionLike = [
            'id' => $bookingId,
            'meeting_room_id' => $roomId,
            'course_id' => 0,
            'starts_at' => (string) ($booking['starts_at'] ?? ''),
        ];

        return [
            'ready' => true,
            'url' => meeting_build_toplanalim_url($sessionLike, $role === 'host' ? 'host' : 'participant'),
            'label' => 'Görüşmeye gir',
            'hint' => $name . ' ile açılır',
            'provider' => 'toplanalim',
            'external' => true,
        ];
    }

    if ($legacy !== '') {
        return [
            'ready' => true,
            'url' => $legacy,
            'label' => 'Görüşmeye gir',
            'hint' => 'Kayıtlı toplantı linki',
            'provider' => 'legacy',
            'external' => true,
        ];
    }

    return [
        'ready' => false,
        'url' => null,
        'label' => 'Görüşmeye gir',
        'hint' => 'Görüşme linki henüz eklenmedi',
        'provider' => 'none',
        'external' => false,
    ];
}
