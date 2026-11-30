<?php

declare(strict_types=1);

/**
 * Müşteri hizmetleri paneli — gizli URL, sitede linklenmez
 */

function support_panel_nav_items(): array
{
    return [
        'dashboard' => ['label' => 'Özet', 'path' => 'panel', 'icon' => 'home', 'group' => 'Ana'],
        'randevular' => ['label' => 'Randevular', 'path' => 'panel/randevular', 'icon' => 'calendar', 'group' => 'Destek'],
        'musaitlik' => ['label' => 'Müsaitlik', 'path' => 'panel/musaitlik', 'icon' => 'clock', 'group' => 'Destek'],
        'mesajlar' => ['label' => 'Mesajlar', 'path' => 'panel/mesajlar', 'icon' => 'mail', 'group' => 'Destek'],
        'canli-gorusme' => ['label' => 'Müşteri İle Canlı Görüşme', 'path' => 'panel/canli-gorusme', 'icon' => 'chat', 'group' => 'Destek'],
        'ogrenciler' => ['label' => 'Öğrenciler', 'path' => 'panel/ogrenciler', 'icon' => 'users', 'group' => 'Kayıtlar'],
        'ogretmenler' => ['label' => 'Öğretmenler', 'path' => 'panel/ogretmenler', 'icon' => 'book', 'group' => 'Kayıtlar'],
        'temsilciler' => ['label' => 'Müşteri temsilcileri', 'path' => 'panel/temsilciler', 'icon' => 'chat', 'group' => 'Kayıtlar'],
    ];
}

/**
 * Destek işlem sayfalarının URL’si — admin veya müşteri hizmetleri kabuğuna göre.
 */
function support_ops_url(string $suffix = ''): string
{
    return url(support_ops_path($suffix));
}

/** Destek işlem sayfasının route yolu (GET formları için). */
function support_ops_path(string $suffix = ''): string
{
    $role = (string) ($GLOBALS['panelRole'] ?? '');
    $suffix = trim($suffix, '/');

    if ($role === 'admin') {
        return panel_app_route('admin', $suffix === '' ? 'panel' : $suffix);
    }

    if ($role === 'student') {
        return panel_app_route('student', $suffix);
    }

    if ($role === 'teacher') {
        return panel_app_route('teacher', $suffix === '' ? 'panel' : $suffix);
    }

    // Destek: boş → giriş; "panel" veya alt → uygulama
    if ($suffix === '') {
        return support_path();
    }

    return panel_app_route('support', $suffix);
}

function support_panel_bottom_nav_items(): array
{
    $all = support_panel_nav_items();

    return [
        'dashboard' => $all['dashboard'],
        'randevular' => ['label' => 'Randevu', 'path' => 'panel/randevular', 'icon' => 'calendar'],
        'canli-gorusme' => ['label' => 'Canlı', 'path' => 'panel/canli-gorusme', 'icon' => 'chat'],
        'mesajlar' => ['label' => 'Mesaj', 'path' => 'panel/mesajlar', 'icon' => 'mail'],
        'menu' => ['label' => 'Menü', 'path' => '', 'icon' => 'menu', 'action' => 'menu'],
    ];
}

/** @return array<string, int> */
function support_stats(): array
{
    $bookings = appointments_bookings();
    $pending = 0;
    $confirmed = 0;
    $needLink = 0;
    $today = date('Y-m-d');
    $todayCount = 0;
    foreach ($bookings as $b) {
        $st = (string) ($b['status'] ?? 'pending');
        if ($st === 'pending') {
            $pending++;
        } elseif ($st === 'confirmed') {
            $confirmed++;
            if (trim((string) ($b['meeting_link'] ?? '')) === '') {
                $needLink++;
            }
        }
        if (($b['date'] ?? '') === $today && $st !== 'cancelled') {
            $todayCount++;
        }
    }

    $messages = support_chat_conversations((int) (auth_user()['id'] ?? 0));
    $newMessages = support_chat_unread_count((int) (auth_user()['id'] ?? 0));

    $students = 0;
    $teachers = 0;
    $agents = 0;
    if (db_available()) {
        try {
            $pdo = db();
            $students = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
            $teachers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'")->fetchColumn();
            $agents = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'support'")->fetchColumn();
        } catch (Throwable $e) {
            error_log('TimeToLearn support_stats: ' . $e->getMessage());
        }
    }

    return [
        'appointments_total' => count($bookings),
        'appointments_pending' => $pending,
        'appointments_confirmed' => $confirmed,
        'appointments_need_link' => $needLink,
        'appointments_today' => $todayCount,
        'messages_total' => count($messages),
        'messages_new' => $newMessages,
        'students' => $students,
        'teachers' => $teachers,
        'agents' => $agents,
    ];
}

/**
 * @return list<array<string, mixed>>
 */
function support_appointments_sorted(): array
{
    $list = appointments_enrich_assignees(appointments_bookings());
    usort($list, static function (array $a, array $b): int {
        $da = ((string) ($a['date'] ?? '')) . ' ' . ((string) ($a['time'] ?? ''));
        $db = ((string) ($b['date'] ?? '')) . ' ' . ((string) ($b['time'] ?? ''));

        return strcmp($db, $da);
    });

    return $list;
}

/** @return array<string, string> */
function support_appointment_departments(): array
{
    $cfg = appointments_config();

    return $cfg['departments'] ?? [
        'self' => 'Kendim katılacağım',
        'ogrenci_isleri' => 'Öğrenci İşleri',
        'egitim' => 'Eğitim Birimi',
        'muhasebe' => 'Muhasebe & Kayıt',
        'teknik' => 'Teknik Destek',
    ];
}

/** @return array<string, string> */
function support_appointment_status_labels(): array
{
    return [
        'pending' => 'Bekliyor',
        'confirmed' => 'Onaylandı',
        'cancelled' => 'İptal',
        'completed' => 'Tamamlandı',
    ];
}

function support_normalize_phone_tr(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '0')) {
        $digits = '90' . substr($digits, 1);
    } elseif (!str_starts_with($digits, '90')) {
        $digits = '90' . $digits;
    }

    return $digits;
}

function support_whatsapp_url(string $phone, string $message): string
{
    $digits = support_normalize_phone_tr($phone);
    if ($digits === '') {
        return '';
    }

    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
}

/**
 * Randevu için WhatsApp “gönderildi” kaydı var mı?
 *
 * @return array{sent:bool,at?:string,by?:string,target?:string}
 */
function support_appointment_whatsapp_status(array $booking): array
{
    $log = $booking['contact_log'] ?? [];
    if (!is_array($log)) {
        return ['sent' => false];
    }

    for ($i = count($log) - 1; $i >= 0; $i--) {
        $row = $log[$i];
        if (!is_array($row)) {
            continue;
        }
        if ((string) ($row['channel'] ?? '') !== 'whatsapp') {
            continue;
        }

        return [
            'sent' => true,
            'at' => (string) ($row['at'] ?? ''),
            'by' => (string) ($row['by'] ?? ''),
            'target' => (string) ($row['target'] ?? ''),
        ];
    }

    return ['sent' => false];
}

function support_mailto_url(string $email, string $subject, string $body): string
{
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return '';
    }

    return 'mailto:' . rawurlencode($email)
        . '?subject=' . rawurlencode($subject)
        . '&body=' . rawurlencode($body);
}

function support_appointment_datetime_label(array $booking): string
{
    $date = (string) ($booking['date'] ?? '');
    $time = (string) ($booking['time'] ?? '');
    if ($date === '') {
        return '—';
    }

    try {
        $dt = new DateTimeImmutable($date . ' ' . ($time !== '' ? $time : '00:00'));
        $dow = tr_weekday((int) $dt->format('N'));
        $month = tr_month((int) $dt->format('n'));

        return $dt->format('d') . ' ' . $month . ' ' . $dt->format('Y') . ' (' . $dow . ')' . ($time !== '' ? ' · ' . $time : '');
    } catch (Throwable $e) {
        return trim($date . ' ' . $time);
    }
}

/**
 * Tarih/saati geçmiş ve henüz tamamlanmamış / iptal edilmemiş randevu.
 */
function support_appointment_is_overdue(array $booking): bool
{
    $st = (string) ($booking['status'] ?? '');
    if ($st === 'cancelled' || $st === 'completed') {
        return false;
    }

    $date = trim((string) ($booking['date'] ?? ''));
    if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

    $time = trim((string) ($booking['time'] ?? ''));
    if ($time === '') {
        $time = '00:00:00';
    }

    $cfg = appointments_config();
    $tzName = (string) ($cfg['timezone'] ?? 'Europe/Istanbul');

    try {
        $tz = new DateTimeZone($tzName);
        $start = new DateTimeImmutable($date . ' ' . $time, $tz);

        return $start < new DateTimeImmutable('now', $tz);
    } catch (Throwable $e) {
        return false;
    }
}

function support_appointments_overdue_count(): int
{
    $n = 0;
    foreach (appointments_bookings() as $b) {
        if (support_appointment_is_overdue($b)) {
            $n++;
        }
    }

    return $n;
}

function support_appointment_message_body(array $booking, string $kind = 'confirm'): string
{
    $name = trim((string) ($booking['name'] ?? ''));
    $type = trim((string) ($booking['type_label'] ?? $booking['type'] ?? 'Ön görüşme'));
    $link = trim((string) ($booking['meeting_link'] ?? ''));
    $duration = max(1, (int) ($booking['duration'] ?? 30));

    $dateLine = '—';
    $timeLine = '';
    $date = trim((string) ($booking['date'] ?? ''));
    $time = trim((string) ($booking['time'] ?? ''));
    if ($date !== '') {
        try {
            $dt = new DateTimeImmutable($date . ' ' . ($time !== '' ? $time : '00:00'));
            $dow = tr_weekday((int) $dt->format('N'));
            $month = tr_month((int) $dt->format('n'));
            $dateLine = $dt->format('d') . ' ' . $month . ' ' . $dt->format('Y') . ' ' . $dow;
            if ($time !== '') {
                $timeLine = substr($time, 0, 5);
            }
        } catch (Throwable $e) {
            $dateLine = support_appointment_datetime_label($booking);
        }
    }

    $linkDisplay = $link !== ''
        ? $link
        : 'Toplantı bağlantısı daha sonra paylaşılacaktır';

    $lines = [
        "Merhaba {$name},",
        'TimeToLearn ücretsiz ön görüşmeniz için sizi görüşmemize davet ediyoruz.',
        '',
        $dateLine,
    ];
    if ($timeLine !== '') {
        $lines[] = $timeLine;
    }
    $lines[] = "{$duration} dakika";
    $lines[] = $type;
    $lines[] = '';
    $lines[] = 'Görüşme bağlantısı:';
    $lines[] = $linkDisplay;
    $lines[] = '';
    $lines[] = 'Randevu saatinden birkaç dakika önce hazır bulunmanızı rica ederiz.';
    $lines[] = 'Sizi tanımaktan ve eğitim süreciniz hakkında görüşmekten memnuniyet duyacağız.';
    $lines[] = '';
    $lines[] = 'TimeToLearn Müşteri Hizmetleri';

    return implode("\n", $lines);
}

function support_appointment_find(string $id): ?array
{
    $booking = appointment_find_by_id($id);
    if ($booking === null) {
        return null;
    }
    $enriched = appointments_enrich_assignees([$booking]);

    return $enriched[0] ?? $booking;
}

/**
 * @param array<string, mixed> $fields
 * @return array{ok:bool,error?:string,booking?:array<string,mixed>}
 */
function support_appointment_update(string $id, array $fields): array
{
    $booking = appointment_find_by_id($id);
    if ($booking === null) {
        return ['ok' => false, 'error' => 'Randevu bulunamadı.'];
    }

    $allowedStatus = array_keys(support_appointment_status_labels());
    $allowedUnits = array_keys(support_appointment_departments());
    $allowedRoles = ['support', 'teacher', 'admin'];

    $beforeBooking = $booking;
    $beforeAssigneeId = (int) ($beforeBooking['assigned_admin_id'] ?? 0);
    $beforeParticipantIds = [];
    foreach ($beforeBooking['participants'] ?? [] as $p) {
        if (!is_array($p)) {
            continue;
        }
        $pid = (int) ($p['user_id'] ?? 0);
        if ($pid > 0) {
            $beforeParticipantIds[$pid] = true;
        }
    }

    if (isset($fields['status'])) {
        $status = (string) $fields['status'];
        if (!in_array($status, $allowedStatus, true)) {
            return ['ok' => false, 'error' => 'Geçersiz durum.'];
        }
        $booking['status'] = $status;
    }

    if (array_key_exists('assigned_user_id', $fields)) {
        $uid = (int) $fields['assigned_user_id'];
        if ($uid < 1) {
            $booking['assigned_admin_id'] = null;
            $booking['assigned_unit'] = '';
            $booking['assigned_unit_label'] = '';
            $booking['assigned_user'] = null;
        } else {
            $map = support_staff_by_ids([$uid]);
            if (!isset($map[$uid])) {
                return ['ok' => false, 'error' => 'Geçersiz yönlendirme kişisi.'];
            }
            $person = $map[$uid];
            $booking['assigned_admin_id'] = $uid;
            $booking['assigned_unit'] = $person['role'];
            $booking['assigned_unit_label'] = $person['name'] . ' · ' . $person['role_label'];
            $booking['assigned_user'] = $person;
        }
    } elseif (array_key_exists('assigned_unit', $fields)) {
        $unit = (string) $fields['assigned_unit'];
        if ($unit !== '' && !in_array($unit, $allowedUnits, true) && !in_array($unit, $allowedRoles, true)) {
            return ['ok' => false, 'error' => 'Geçersiz birim.'];
        }
        $booking['assigned_unit'] = $unit;
        if (!in_array($unit, $allowedRoles, true)) {
            $booking['assigned_admin_id'] = null;
            $booking['assigned_user'] = null;
        }
        $booking['assigned_unit_label'] = $unit !== '' ? (support_appointment_departments()[$unit] ?? $unit) : '';
    }

    if (array_key_exists('meeting_link', $fields)) {
        $booking['meeting_link'] = trim((string) $fields['meeting_link']);
    }

    if (array_key_exists('internal_note', $fields)) {
        $booking['internal_note'] = trim((string) $fields['internal_note']);
    }

    if (array_key_exists('participants', $fields) && is_array($fields['participants'])) {
        $clean = [];
        foreach ($fields['participants'] as $p) {
            if (!is_array($p)) {
                continue;
            }
            $pName = trim((string) ($p['name'] ?? ''));
            $pEmail = trim((string) ($p['email'] ?? ''));
            $pPhone = trim((string) ($p['phone'] ?? ''));
            if ($pName === '' && $pEmail === '' && $pPhone === '') {
                continue;
            }
            $clean[] = [
                'user_id' => (int) ($p['user_id'] ?? 0),
                'name' => $pName,
                'email' => $pEmail,
                'phone' => $pPhone,
                'role' => trim((string) ($p['role'] ?? '')),
                'role_label' => trim((string) ($p['role_label'] ?? '')),
            ];
        }
        $booking['participants'] = $clean;
    }

    if (!empty($fields['log_contact'])) {
        $log = $booking['contact_log'] ?? [];
        if (!is_array($log)) {
            $log = [];
        }
        $log[] = [
            'at' => date(DateTimeInterface::ATOM),
            'channel' => (string) ($fields['log_contact']['channel'] ?? 'note'),
            'target' => (string) ($fields['log_contact']['target'] ?? ''),
            'by' => (string) (auth_user()['name'] ?? 'Destek'),
        ];
        $booking['contact_log'] = array_slice($log, -50);
    }

    if (!empty($fields['link_sent'])) {
        $booking['link_sent_at'] = date(DateTimeInterface::ATOM);
    }

    $user = auth_user();
    if ($user) {
        $booking['handled_by'] = (string) ($user['name'] ?? 'Destek');
        $booking['handled_by_id'] = (int) ($user['id'] ?? 0);
    }

    $booking['updated_at'] = date(DateTimeInterface::ATOM);

    if (!appointment_persist($booking)) {
        return ['ok' => false, 'error' => 'Kayıt güncellenemedi.'];
    }

    $fresh = appointment_find_by_id($id) ?? $booking;
    $enriched = appointments_enrich_assignees([$fresh]);
    $fresh = $enriched[0] ?? $fresh;

    if (array_key_exists('assigned_user_id', $fields) || array_key_exists('participants', $fields)) {
        support_appointment_notify_staff(
            $fresh,
            $beforeAssigneeId,
            array_keys($beforeParticipantIds),
            (int) (auth_user()['id'] ?? 0)
        );
    }

    return ['ok' => true, 'booking' => $fresh];
}

/**
 * Yönlendirilen kişi (kendim hariç) ve yeni ek katılımcılara panel bildirimi.
 *
 * @param array<string, mixed> $booking
 * @param list<int> $previousParticipantIds
 */
function support_appointment_notify_staff(
    array $booking,
    int $previousAssigneeId,
    array $previousParticipantIds,
    int $actorId
): void {
    $appointmentId = (string) ($booking['id'] ?? '');
    if ($appointmentId === '') {
        return;
    }

    $when = support_appointment_datetime_label($booking);
    $customer = trim((string) ($booking['name'] ?? ''));
    $body = trim($customer . ($when !== '' && $when !== '—' ? ' · ' . $when : ''));
    $prevParticipants = [];
    foreach ($previousParticipantIds as $pid) {
        $pid = (int) $pid;
        if ($pid > 0) {
            $prevParticipants[$pid] = true;
        }
    }

    $notifyIds = [];

    $assigneeId = (int) ($booking['assigned_admin_id'] ?? 0);
    // Kendim katılacağım (= oturumdaki kullanıcı) dışındaki yeni yönlendirme
    if (
        $assigneeId > 0
        && $assigneeId !== $actorId
        && $assigneeId !== $previousAssigneeId
    ) {
        $notifyIds[$assigneeId] = 'assign';
    }

    foreach ($booking['participants'] ?? [] as $p) {
        if (!is_array($p)) {
            continue;
        }
        $pid = (int) ($p['user_id'] ?? 0);
        if ($pid < 1 || $pid === $actorId || isset($prevParticipants[$pid])) {
            continue;
        }
        if (!isset($notifyIds[$pid])) {
            $notifyIds[$pid] = 'participant';
        }
    }

    if ($notifyIds === []) {
        return;
    }

    $staff = support_staff_by_ids(array_keys($notifyIds));

    foreach ($notifyIds as $uid => $kind) {
        $role = (string) ($staff[$uid]['role'] ?? '');
        if ($role === '') {
            continue;
        }
        $title = $kind === 'assign' ? 'Randevu size yönlendirildi' : 'Randevuya katılımcı eklendiniz';
        $link = match ($role) {
            'admin' => notifications_panel_link('admin', 'panel/randevular/' . $appointmentId),
            'support' => notifications_panel_link('support', 'panel/randevular/' . $appointmentId),
            'teacher' => notifications_panel_link('teacher', 'panel'),
            default => notifications_panel_link('support', 'panel/randevular/' . $appointmentId),
        };
        $note = $body;
        if ($role === 'teacher' && $note !== '') {
            $note .= ' — Destek paneli üzerinden randevu detayını takip edin.';
        }
        notify_user($uid, $title, $note, $link, 'appointment');
    }
}

function support_appointment_update_status(string $id, string $status): array
{
    return support_appointment_update($id, ['status' => $status]);
}

/**
 * @return list<array{name:string,email:string,phone:string,role:string}>
 */
function support_appointment_recipients(array $booking): array
{
    $list = [[
        'name' => (string) ($booking['name'] ?? ''),
        'email' => (string) ($booking['email'] ?? ''),
        'phone' => (string) ($booking['phone'] ?? ''),
        'role' => 'Randevu sahibi',
    ]];

    foreach ($booking['participants'] ?? [] as $p) {
        if (!is_array($p)) {
            continue;
        }
        $list[] = [
            'name' => (string) ($p['name'] ?? ''),
            'email' => (string) ($p['email'] ?? ''),
            'phone' => (string) ($p['phone'] ?? ''),
            'role' => (string) (($p['role_label'] ?? '') !== '' ? $p['role_label'] : 'Katılımcı'),
        ];
    }

    return $list;
}

/**
 * Sistemdeki öğretmen / yönetici / destek kullanıcıları (katılımcı / yönlendirme seçimi).
 * Öncelik: müşteri hizmetleri → öğretmen → yönetici.
 *
 * @return list<array{id:int,name:string,email:string,phone:string,role:string,role_label:string,search:string}>
 */
function support_staff_directory(): array
{
    $roleLabels = [
        'support' => 'Müşteri Hizmetleri',
        'teacher' => 'Öğretmen',
        'admin' => 'Yönetici',
    ];

    if (!db_available()) {
        return [];
    }

    try {
        $stmt = db()->query(
            "SELECT id, name, email, phone, role
             FROM users
             WHERE role IN ('support','teacher','admin')
               AND status = 'active'
             ORDER BY
               FIELD(role, 'support', 'teacher', 'admin'),
               name ASC
             LIMIT 500"
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }

    $out = [];
    foreach ($rows as $row) {
        $role = (string) ($row['role'] ?? '');
        $name = (string) ($row['name'] ?? '');
        $email = (string) ($row['email'] ?? '');
        $phone = (string) ($row['phone'] ?? '');
        $label = $roleLabels[$role] ?? $role;
        $out[] = [
            'id' => (int) ($row['id'] ?? 0),
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'role' => $role,
            'role_label' => $label,
            'search' => mb_strtolower(trim($name . ' ' . $email . ' ' . $phone . ' ' . $label), 'UTF-8'),
        ];
    }

    return $out;
}

/**
 * @param list<int> $ids
 * @return array<int, array{id:int,name:string,role:string,role_label:string}>
 */
function support_staff_by_ids(array $ids): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
    if ($ids === [] || !db_available()) {
        return [];
    }

    $roleLabels = [
        'support' => 'Müşteri Hizmetleri',
        'teacher' => 'Öğretmen',
        'admin' => 'Yönetici',
    ];

    try {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = db()->prepare(
            "SELECT id, name, role
             FROM users
             WHERE id IN ($placeholders)
               AND role IN ('support','teacher','admin')"
        );
        $stmt->execute($ids);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }

    $out = [];
    foreach ($rows as $row) {
        $id = (int) ($row['id'] ?? 0);
        $role = (string) ($row['role'] ?? '');
        $out[$id] = [
            'id' => $id,
            'name' => (string) ($row['name'] ?? ''),
            'role' => $role,
            'role_label' => $roleLabels[$role] ?? $role,
        ];
    }

    return $out;
}

/**
 * @param list<array<string, mixed>> $bookings
 * @return list<array<string, mixed>>
 */
function appointments_enrich_assignees(array $bookings): array
{
    if ($bookings === []) {
        return $bookings;
    }

    $ids = [];
    foreach ($bookings as $b) {
        $id = (int) ($b['assigned_admin_id'] ?? 0);
        if ($id > 0) {
            $ids[] = $id;
        }
    }
    $map = support_staff_by_ids($ids);
    $depts = support_appointment_departments();

    foreach ($bookings as &$b) {
        $id = (int) ($b['assigned_admin_id'] ?? 0);
        if ($id > 0 && isset($map[$id])) {
            $person = $map[$id];
            $b['assigned_unit'] = $person['role'];
            $b['assigned_unit_label'] = $person['name'] . ' · ' . $person['role_label'];
            $b['assigned_user'] = $person;
        } elseif ($id < 1) {
            $unit = (string) ($b['assigned_unit'] ?? '');
            $b['assigned_unit_label'] = $unit !== '' ? (string) ($depts[$unit] ?? $b['assigned_unit_label'] ?? $unit) : '';
            $b['assigned_user'] = null;
        }
    }
    unset($b);

    return $bookings;
}

/** @return array{ok:bool,error?:string} */
function support_availability_save(array $input): array
{
    $current = appointments_runtime_settings();
    $base = appointments_config();

    $enabled = !empty($input['enabled']);
    $lookahead = max(7, min(90, (int) ($input['lookahead_days'] ?? ($base['lookahead_days'] ?? 21))));
    $duration = max(15, min(120, (int) ($input['duration_minutes'] ?? ($base['duration_minutes'] ?? 30))));

    $workingDays = [];
    foreach ((array) ($input['working_days'] ?? []) as $d) {
        $d = (int) $d;
        if ($d >= 1 && $d <= 7) {
            $workingDays[] = $d;
        }
    }
    if ($workingDays === []) {
        $workingDays = [1, 2, 3, 4, 5];
    }
    sort($workingDays);

    $slotTimes = [];
    foreach ((array) ($input['slot_times'] ?? []) as $time) {
        $time = trim((string) $time);
        if (preg_match('/^\d{2}:\d{2}$/', $time)) {
            $slotTimes[] = $time;
        }
    }
    if ($slotTimes === []) {
        return ['ok' => false, 'error' => 'En az bir varsayılan saat dilimi seçin.'];
    }
    sort($slotTimes);

    $blocked = [];
    foreach ((array) ($input['blocked_dates'] ?? []) as $date) {
        $date = trim((string) $date);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $blocked[] = $date;
        }
    }
    $blocked = array_values(array_unique($blocked));
    sort($blocked);

    $dateSlots = is_array($current['date_slots'] ?? null) ? $current['date_slots'] : [];
    if (array_key_exists('date_slots', $input) && is_array($input['date_slots'])) {
        $dateSlots = [];
        foreach ($input['date_slots'] as $date => $times) {
            $date = trim((string) $date);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                continue;
            }
            $clean = [];
            foreach ((array) $times as $time) {
                $time = trim((string) $time);
                if (preg_match('/^\d{2}:\d{2}$/', $time)) {
                    $clean[] = $time;
                }
            }
            sort($clean);
            $dateSlots[$date] = array_values(array_unique($clean));
        }
        ksort($dateSlots);
    }

    $settings = array_merge($current, [
        'enabled' => $enabled,
        'lookahead_days' => $lookahead,
        'duration_minutes' => $duration,
        'working_days' => $workingDays,
        'slot_times' => $slotTimes,
        'blocked_dates' => $blocked,
        'date_slots' => $dateSlots,
        'updated_at' => date(DateTimeInterface::ATOM),
        'updated_by' => (string) (auth_user()['name'] ?? 'Destek'),
    ]);

    if (!appointments_save_runtime_settings($settings)) {
        return ['ok' => false, 'error' => 'Müsaitlik ayarları kaydedilemedi.'];
    }

    return ['ok' => true];
}

/**
 * Tek bir günün müsait saatlerini kaydet / kapat.
 *
 * @param list<string> $times
 * @return array{ok:bool,error?:string}
 */
function support_availability_save_day(string $date, array $times, bool $closeDay = false): array
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return ['ok' => false, 'error' => 'Geçersiz tarih.'];
    }

    $current = appointments_runtime_settings();
    $base = appointments_config();
    $blocked = $base['blocked_dates'] ?? [];
    $dateSlots = is_array($base['date_slots'] ?? null) ? $base['date_slots'] : [];

    if ($closeDay || $times === []) {
        $blocked[] = $date;
        $blocked = array_values(array_unique($blocked));
        sort($blocked);
        unset($dateSlots[$date]);
    } else {
        $clean = [];
        foreach ($times as $time) {
            $time = trim((string) $time);
            if (preg_match('/^\d{2}:\d{2}$/', $time)) {
                $clean[] = $time;
            }
        }
        sort($clean);
        $clean = array_values(array_unique($clean));
        if ($clean === []) {
            return ['ok' => false, 'error' => 'En az bir saat seçin veya günü kapatın.'];
        }
        $dateSlots[$date] = $clean;
        ksort($dateSlots);
        $blocked = array_values(array_filter($blocked, static fn(string $d): bool => $d !== $date));
    }

    $settings = array_merge($current, [
        'enabled' => array_key_exists('enabled', $current) ? !empty($current['enabled']) : !empty($base['enabled']),
        'lookahead_days' => (int) ($base['lookahead_days'] ?? 21),
        'duration_minutes' => (int) ($base['duration_minutes'] ?? 30),
        'working_days' => $base['working_days'] ?? [1, 2, 3, 4, 5],
        'slot_times' => $base['slot_times'] ?? [],
        'blocked_dates' => $blocked,
        'date_slots' => $dateSlots,
        'updated_at' => date(DateTimeInterface::ATOM),
        'updated_by' => (string) (auth_user()['name'] ?? 'Destek'),
    ]);

    if (!appointments_save_runtime_settings($settings)) {
        return ['ok' => false, 'error' => 'Gün kaydedilemedi.'];
    }

    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string,booking?:array<string,mixed>}
 */
function support_appointment_create(array $data): array
{
    $cfg = appointments_config();
    $name = trim((string) ($data['name'] ?? ''));
    $email = trim((string) ($data['email'] ?? ''));
    $phone = trim((string) ($data['phone'] ?? ''));
    $date = trim((string) ($data['date'] ?? ''));
    $time = trim((string) ($data['time'] ?? ''));
    if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $time)) {
        $time = substr($time, 0, 5);
    }
    $type = trim((string) ($data['type'] ?? 'ogrenci'));
    $note = trim((string) ($data['note'] ?? ''));
    $status = trim((string) ($data['status'] ?? 'confirmed'));
    $meetingLink = trim((string) ($data['meeting_link'] ?? ''));

    $allowedStatus = array_keys(support_appointment_status_labels());
    $validTypes = array_keys($cfg['meeting_types'] ?? ['ogrenci' => 'Öğrenci görüşmesi', 'veli' => 'Veli görüşmesi']);

    if ($name === '' || $phone === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Ad, telefon ve geçerli e-posta zorunludur.'];
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) {
        return ['ok' => false, 'error' => 'Tarih ve saat seçin.'];
    }

    $daySlots = support_day_configured_slots($date);
    if ($daySlots === []) {
        return ['ok' => false, 'error' => 'Bu gün için müsaitlik tanımlı değil. Önce Müsaitlik takviminden saat açın.'];
    }
    if (!in_array($time, $daySlots, true)) {
        return ['ok' => false, 'error' => 'Seçilen saat bu günün müsaitlik listesinde yok.'];
    }

    if (!in_array($type, $validTypes, true)) {
        $type = 'ogrenci';
    }
    if (!in_array($status, $allowedStatus, true)) {
        $status = 'confirmed';
    }

    $bookings = appointments_bookings();
    foreach ($bookings as $booking) {
        if (
            ($booking['status'] ?? '') !== 'cancelled'
            && ($booking['date'] ?? '') === $date
            && ($booking['time'] ?? '') === $time
        ) {
            return ['ok' => false, 'error' => 'Bu saat dolu. Başka bir slot seçin.'];
        }
    }

    $me = auth_user();
    $meId = (int) ($me['id'] ?? 0);
    $meRole = (string) ($me['role'] ?? 'support');
    if (!in_array($meRole, ['support', 'teacher', 'admin'], true)) {
        $meRole = 'support';
    }

    $booking = [
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'date' => $date,
        'time' => $time,
        'type' => $type,
        'note' => $note,
        'duration' => (int) ($cfg['duration_minutes'] ?? 30),
        'status' => $status,
        'assigned_unit' => $meRole,
        'assigned_admin_id' => $meId > 0 ? $meId : null,
        'meeting_link' => $meetingLink,
        'participants' => [],
        'internal_note' => '',
        'contact_log' => [],
        'source' => 'panel',
        'handled_by' => (string) ($me['name'] ?? 'Destek'),
        'handled_by_id' => $meId,
    ];

    return appointment_insert($booking);
}

/**
 * Bir gün için müsaitlikte tanımlı saatler (dolu olanlar dahil).
 *
 * @return list<string>
 */
function support_day_configured_slots(string $date): array
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return [];
    }

    $cfg = appointments_config();
    $blocked = $cfg['blocked_dates'] ?? [];
    if (in_array($date, $blocked, true)) {
        return [];
    }

    $dateSlots = is_array($cfg['date_slots'] ?? null) ? $cfg['date_slots'] : [];
    if (array_key_exists($date, $dateSlots)) {
        $raw = is_array($dateSlots[$date]) ? $dateSlots[$date] : [];
    } else {
        try {
            $dt = new DateTimeImmutable($date . ' 12:00:00');
            $isoDow = (int) $dt->format('N');
        } catch (Throwable $e) {
            return [];
        }
        $workingDays = $cfg['working_days'] ?? [];
        if (!in_array($isoDow, $workingDays, true)) {
            return [];
        }
        $raw = $cfg['slot_times'] ?? [];
    }

    $times = [];
    foreach ($raw as $time) {
        $time = trim((string) $time);
        if (preg_match('/^\d{2}:\d{2}$/', $time)) {
            $times[] = $time;
        }
    }
    sort($times);

    return array_values(array_unique($times));
}

/**
 * Panelden randevu verirken seçilebilir saatler.
 *
 * @return list<array{time:string,taken:bool}>
 */
function support_day_slot_choices(string $date): array
{
    $configured = support_day_configured_slots($date);
    if ($configured === []) {
        return [];
    }

    $taken = [];
    foreach (appointments_bookings() as $booking) {
        if (($booking['status'] ?? '') === 'cancelled') {
            continue;
        }
        if (($booking['date'] ?? '') === $date) {
            $taken[(string) ($booking['time'] ?? '')] = true;
        }
    }

    $out = [];
    foreach ($configured as $time) {
        $out[] = [
            'time' => $time,
            'taken' => isset($taken[$time]),
        ];
    }

    return $out;
}

/**
 * Panel takvimleri için işaretleme verisi.
 *
 * @return array<string, mixed>
 */
function support_calendar_payload(): array
{
    $cfg = appointments_config();
    $state = support_availability_form_state();
    $preview = appointment_availability();
    $bookings = support_appointments_sorted();

    $openByDate = [];
    foreach ($preview['days'] as $day) {
        $openByDate[$day['date']] = $day['times'];
    }

    $bookingsByDate = [];
    foreach ($bookings as $b) {
        $date = (string) ($b['date'] ?? '');
        if ($date === '') {
            continue;
        }
        $bookingsByDate[$date][] = [
            'id' => (string) ($b['id'] ?? ''),
            'time' => (string) ($b['time'] ?? ''),
            'name' => (string) ($b['name'] ?? ''),
            'status' => (string) ($b['status'] ?? 'pending'),
            'type_label' => (string) ($b['type_label'] ?? ''),
            'source' => (string) ($b['source'] ?? 'website'),
            'phone' => (string) ($b['phone'] ?? ''),
            'email' => (string) ($b['email'] ?? ''),
            'meeting_link' => (string) ($b['meeting_link'] ?? ''),
            'internal_note' => (string) ($b['internal_note'] ?? ''),
            'overdue' => support_appointment_is_overdue($b),
        ];
    }

    $plannedTimes = [];
    foreach ($bookings as $b) {
        if (($b['status'] ?? '') === 'cancelled') {
            continue;
        }
        $plannedTimes[(string) ($b['date'] ?? '') . '|' . (string) ($b['time'] ?? '')] = true;
    }

    return [
        'today' => date('Y-m-d'),
        'enabled' => !empty($cfg['enabled']),
        'slotOptions' => $state['all_slot_options'],
        'defaultSlots' => $state['slot_times'],
        'workingDays' => $state['working_days'],
        'blockedDates' => $state['blocked_dates'],
        'dateSlots' => $state['date_slots'],
        'openByDate' => $openByDate,
        'bookingsByDate' => $bookingsByDate,
        'plannedTimes' => array_keys($plannedTimes),
        'statusLabels' => support_appointment_status_labels(),
        'weekdayLabels' => $state['weekday_labels'],
        'monthLabels' => [
            1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan', 5 => 'Mayıs', 6 => 'Haziran',
            7 => 'Temmuz', 8 => 'Ağustos', 9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık',
        ],
    ];
}

/** @return array<string, mixed> */
function support_availability_form_state(): array
{
    $cfg = appointments_config();
    $dateSlots = [];
    foreach ((array) ($cfg['date_slots'] ?? []) as $date => $times) {
        $date = (string) $date;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            continue;
        }
        $clean = [];
        foreach ((array) $times as $time) {
            $time = trim((string) $time);
            if (preg_match('/^\d{2}:\d{2}$/', $time)) {
                $clean[] = $time;
            }
        }
        sort($clean);
        $dateSlots[$date] = array_values(array_unique($clean));
    }
    ksort($dateSlots);

    return [
        'enabled' => !empty($cfg['enabled']),
        'lookahead_days' => (int) ($cfg['lookahead_days'] ?? 21),
        'duration_minutes' => (int) ($cfg['duration_minutes'] ?? 30),
        'working_days' => $cfg['working_days'] ?? [1, 2, 3, 4, 5, 6],
        'slot_times' => $cfg['slot_times'] ?? [],
        'blocked_dates' => $cfg['blocked_dates'] ?? [],
        'date_slots' => $dateSlots,
        'all_slot_options' => [
            '09:00', '09:30', '10:00', '10:30', '11:00', '11:30',
            '12:00', '12:30', '13:00', '13:30', '14:00', '14:30',
            '15:00', '15:30', '16:00', '16:30', '17:00', '17:30', '18:00',
        ],
        'weekday_labels' => [
            1 => 'Pazartesi',
            2 => 'Salı',
            3 => 'Çarşamba',
            4 => 'Perşembe',
            5 => 'Cuma',
            6 => 'Cumartesi',
            7 => 'Pazar',
        ],
    ];
}

/**
 * Dahili sohbet (WhatsApp tarzı) — öğretmen / yönetici / öğrenci / destek.
 */

/** @return list<array<string, mixed>> */
function support_chat_all_messages(): array
{
    if (!db_available()) {
        return [];
    }

    try {
        $stmt = db()->query(
            'SELECT id, thread_key, from_user_id AS from_id, to_user_id AS to_id, body, created_at, read_at
             FROM chat_messages
             ORDER BY created_at ASC, id ASC'
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => (string) $row['id'],
                'thread_key' => (string) $row['thread_key'],
                'from_id' => (int) $row['from_id'],
                'to_id' => (int) $row['to_id'],
                'body' => (string) $row['body'],
                'created_at' => (string) $row['created_at'],
                'read_at' => $row['read_at'] !== null ? (string) $row['read_at'] : null,
            ];
        }

        return $out;
    } catch (Throwable $e) {
        error_log('TimeToLearn chat list: ' . $e->getMessage());

        return [];
    }
}

/** @return array<string, string> */
function support_chat_role_labels(): array
{
    return [
        'student' => 'Öğrenci',
        'teacher' => 'Öğretmen',
        'admin' => 'Yönetici',
        'support' => 'Müşteri temsilcisi',
    ];
}

/**
 * Görüntüleyen role (ve isteğe bağlı kanala) göre yazılabilecek roller.
 *
 * Öğretmen paneli:
 * - students / mesajlar → yalnız öğrenci
 * - staff / iletisim → yönetici, destek, diğer öğretmenler
 *
 * @return list<string>
 */
function support_chat_allowed_roles(?string $viewerRole = null, ?string $channel = null): array
{
    $viewerRole = $viewerRole ?? (string) (auth_user()['role'] ?? ($GLOBALS['panelRole'] ?? ''));
    $channel = $channel ?? (string) ($GLOBALS['chatChannel'] ?? 'default');

    if ($viewerRole === 'teacher') {
        return match ($channel) {
            'students', 'mesajlar' => ['student'],
            'staff', 'iletisim' => ['admin', 'support', 'teacher'],
            default => ['student'],
        };
    }

    if ($viewerRole === 'student') {
        return ['teacher'];
    }

    return match ($viewerRole) {
        'admin' => ['student', 'teacher', 'support', 'admin'],
        'support' => ['student', 'teacher', 'support', 'admin'],
        default => ['student', 'teacher', 'support', 'admin'],
    };
}

/**
 * Öğrenci yalnızca öğretmenlere yeni sohbet açabilir.
 * Yönetici / destek / öğretmen öğrenciye yazdıysa mevcut konuşmada yanıt verebilir.
 */
function support_chat_student_can_message(int $fromId, int $toId): bool
{
    if ($fromId < 1 || $toId < 1 || $fromId === $toId) {
        return false;
    }

    $peer = support_chat_user_by_id($toId);
    if ($peer === null) {
        return false;
    }

    $peerRole = (string) ($peer['role'] ?? '');
    if ($peerRole === 'teacher') {
        return true;
    }

    if (in_array($peerRole, ['admin', 'support'], true)) {
        return support_chat_thread($fromId, $toId) !== [];
    }

    return false;
}

/** Aktif sohbet sayfası yolu (öğretmen: mesajlar | iletisim). */
function support_chat_section_path(): string
{
    $section = (string) ($GLOBALS['chatSection'] ?? '');
    if (in_array($section, ['iletisim', 'mesajlar'], true)) {
        return 'panel/' . $section;
    }

    return 'panel/mesajlar';
}

/**
 * Sistemdeki kullanıcılar (sohbet listesi).
 *
 * @param list<string>|null $roles Yalnızca bu roller; null ise görüntüleyene göre
 * @return list<array{id:int,name:string,email:string,phone:string,role:string,role_label:string,status:string,search:string,initials:string}>
 */
function support_chat_directory(string $q = '', ?int $excludeId = null, ?array $roles = null): array
{
    $roleLabels = support_chat_role_labels();
    $allowed = $roles ?? support_chat_allowed_roles();
    $allowedMap = array_fill_keys($allowed, true);
    $qLower = mb_strtolower(trim($q), 'UTF-8');
    $excludeId = $excludeId ?? (int) (auth_user()['id'] ?? 0);
    $out = [];

    $source = [];
    if (db_available()) {
        try {
            $stmt = db()->query(
                "SELECT id, name, email, phone, role, status
                 FROM users
                 WHERE status IN ('active','inactive')
                 ORDER BY
                   FIELD(role, 'admin', 'support', 'teacher', 'student'),
                   name ASC
                 LIMIT 1000"
            );
            $source = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            $source = [];
        }
    }

    foreach ($source as $row) {
        $id = (int) ($row['id'] ?? 0);
        if ($id < 1 || $id === $excludeId) {
            continue;
        }
        $role = (string) ($row['role'] ?? 'student');
        if (!isset($roleLabels[$role]) || !isset($allowedMap[$role])) {
            continue;
        }
        $name = (string) ($row['name'] ?? '');
        $email = (string) ($row['email'] ?? '');
        $phone = (string) ($row['phone'] ?? '');
        $label = $roleLabels[$role];
        $search = mb_strtolower(trim($name . ' ' . $email . ' ' . $phone . ' ' . $label), 'UTF-8');
        if ($qLower !== '' && !str_contains($search, $qLower)) {
            continue;
        }

        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        $out[] = [
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'role' => $role,
            'role_label' => $label,
            'status' => (string) ($row['status'] ?? 'active'),
            'search' => $search,
            'initials' => $initials !== '' ? $initials : '?',
        ];
    }

    return $out;
}

function support_chat_user_by_id(int $userId): ?array
{
    if ($userId < 1) {
        return null;
    }
    // Peer lookup: tüm roller (izin kontrolü gönderimde)
    foreach (support_chat_directory('', 0, array_keys(support_chat_role_labels())) as $user) {
        if ((int) $user['id'] === $userId) {
            return $user;
        }
    }

    return null;
}

function support_chat_thread_key(int $a, int $b): string
{
    $pair = [$a, $b];
    sort($pair);

    return $pair[0] . '_' . $pair[1];
}

/**
 * İki kullanıcı arasındaki mesajlar (eskiden yeniye).
 *
 * @return list<array<string, mixed>>
 */
function support_chat_thread(int $userA, int $userB): array
{
    if ($userA < 1 || $userB < 1 || $userA === $userB || !db_available()) {
        return [];
    }

    chat_attachment_ensure_columns();

    try {
        $key = support_chat_thread_key($userA, $userB);
        $stmt = db()->prepare(
            'SELECT id, thread_key, from_user_id AS from_id, to_user_id AS to_id, body,
                    attachment_path, attachment_name, attachment_mime, attachment_size,
                    created_at, read_at
             FROM chat_messages
             WHERE thread_key = :key
             ORDER BY id ASC
             LIMIT 2000'
        );
        $stmt->execute(['key' => $key]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = [];
        foreach ($rows as $row) {
            $out[] = support_chat_format_message($row);
        }

        return $out;
    } catch (Throwable $e) {
        error_log('TimeToLearn chat thread: ' . $e->getMessage());

        return [];
    }
}

/**
 * Belirli id’den sonraki mesajlar (canlı sohbet poll).
 *
 * @return list<array<string, mixed>>
 */
function support_chat_messages_after(int $userA, int $userB, int $afterId = 0): array
{
    if ($userA < 1 || $userB < 1 || $userA === $userB || !db_available()) {
        return [];
    }

    chat_attachment_ensure_columns();

    try {
        $key = support_chat_thread_key($userA, $userB);
        $stmt = db()->prepare(
            'SELECT id, thread_key, from_user_id AS from_id, to_user_id AS to_id, body,
                    attachment_path, attachment_name, attachment_mime, attachment_size,
                    created_at, read_at
             FROM chat_messages
             WHERE thread_key = :key AND id > :after
             ORDER BY id ASC
             LIMIT 200'
        );
        $stmt->execute(['key' => $key, 'after' => max(0, $afterId)]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = [];
        foreach ($rows as $row) {
            $out[] = support_chat_format_message($row);
        }

        return $out;
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Canlı sohbet özeti: yeni mesajlar + konuşma listesi güncellemesi.
 *
 * @return array{messages:list<array<string,mixed>>,conversations:list<array<string,mixed>>,unread_total:int}
 */
function support_chat_live_poll(int $userId, int $peerId = 0, int $afterId = 0): array
{
    $messages = [];
    if ($peerId > 0) {
        $messages = support_chat_messages_after($userId, $peerId, $afterId);
        if ($messages !== []) {
            support_chat_mark_read($userId, $peerId);
        }
    }

    $conversations = [];
    if (db_available() && $userId > 0) {
        try {
            $stmt = db()->prepare(
                'SELECT m.id, m.body, m.created_at, m.from_user_id, m.to_user_id,
                        CASE WHEN m.from_user_id = :uid THEN m.to_user_id ELSE m.from_user_id END AS peer_id
                 FROM chat_messages m
                 INNER JOIN (
                     SELECT thread_key, MAX(id) AS max_id
                     FROM chat_messages
                     WHERE from_user_id = :uid2 OR to_user_id = :uid3
                     GROUP BY thread_key
                 ) latest ON latest.max_id = m.id
                 ORDER BY m.created_at DESC
                 LIMIT 100'
            );
            $stmt->execute(['uid' => $userId, 'uid2' => $userId, 'uid3' => $userId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $unreadStmt = db()->prepare(
                'SELECT from_user_id AS peer_id, COUNT(*) AS unread
                 FROM chat_messages
                 WHERE to_user_id = :uid AND read_at IS NULL
                 GROUP BY from_user_id'
            );
            $unreadStmt->execute(['uid' => $userId]);
            $unreadMap = [];
            foreach ($unreadStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $u) {
                $unreadMap[(int) $u['peer_id']] = (int) $u['unread'];
            }

            foreach ($rows as $row) {
                $pid = (int) $row['peer_id'];
                if ($pid < 1) {
                    continue;
                }
                $conversations[] = [
                    'id' => $pid,
                    'last_message' => (string) $row['body'],
                    'last_at' => (string) $row['created_at'],
                    'unread' => ($peerId > 0 && $pid === $peerId) ? 0 : ($unreadMap[$pid] ?? 0),
                ];
            }
        } catch (Throwable $e) {
            error_log('TimeToLearn chat poll: ' . $e->getMessage());
        }
    }

    return [
        'messages' => $messages,
        'conversations' => $conversations,
        'unread_total' => support_chat_unread_count($userId),
    ];
}

/**
 * @param array<string,mixed>|null $file $_FILES['attachment'] optional
 * @return array{ok:bool,error?:string,message?:array<string,mixed>}
 */
function support_chat_send(int $fromId, int $toId, string $body, ?array $file = null): array
{
    chat_attachment_ensure_columns();

    $body = trim($body);
    if ($fromId < 1 || $toId < 1 || $fromId === $toId) {
        return ['ok' => false, 'error' => 'Geçersiz alıcı.'];
    }

    $hasFile = is_array($file) && (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
    if ($body === '' && !$hasFile) {
        return ['ok' => false, 'error' => 'Mesaj veya dosya gerekli.'];
    }
    if (mb_strlen($body) > 4000) {
        return ['ok' => false, 'error' => 'Mesaj çok uzun.'];
    }
    if (support_chat_user_by_id($toId) === null) {
        return ['ok' => false, 'error' => 'Kullanıcı bulunamadı.'];
    }

    $peer = support_chat_user_by_id($toId);
    $peerRole = (string) ($peer['role'] ?? '');
    $viewerRole = (string) (auth_user()['role'] ?? ($GLOBALS['panelRole'] ?? ''));

    if ($viewerRole === 'student') {
        if (!support_chat_student_can_message($fromId, $toId)) {
            return ['ok' => false, 'error' => 'Yalnızca öğretmenlerinize yazabilirsiniz. Destek veya yönetim size yazarsa yanıtlayabilirsiniz.'];
        }
    } elseif (!in_array($peerRole, support_chat_allowed_roles(), true)) {
        return ['ok' => false, 'error' => 'Bu kullanıcıya mesaj gönderemezsiniz.'];
    }

    $attachment = null;
    if ($hasFile) {
        $stored = chat_store_attachment($file, 'internal');
        if (!($stored['ok'] ?? false)) {
            return ['ok' => false, 'error' => (string) ($stored['error'] ?? 'Dosya yüklenemedi.')];
        }
        $attachment = $stored;
        if ($body === '') {
            $body = '📎 ' . (string) ($stored['name'] ?? 'Dosya');
        }
    }

    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı bağlantısı yok.'];
    }

    try {
        $threadKey = support_chat_thread_key($fromId, $toId);
        $stmt = db()->prepare(
            'INSERT INTO chat_messages
                (thread_key, from_user_id, to_user_id, body, attachment_path, attachment_name, attachment_mime, attachment_size)
             VALUES
                (:thread_key, :from_id, :to_id, :body, :apath, :aname, :amime, :asize)'
        );
        $stmt->execute([
            'thread_key' => $threadKey,
            'from_id' => $fromId,
            'to_id' => $toId,
            'body' => $body,
            'apath' => $attachment['path'] ?? null,
            'aname' => $attachment['name'] ?? null,
            'amime' => $attachment['mime'] ?? null,
            'asize' => $attachment['size'] ?? null,
        ]);
        $id = (int) db()->lastInsertId();

        $from = support_chat_user_by_id($fromId);
        $fromName = (string) ($from['name'] ?? 'Kullanıcı');
        $peerRole = (string) ($peer['role'] ?? '');
        $link = match ($peerRole) {
            'admin' => notifications_panel_link('admin', 'panel/mesajlar/' . $fromId),
            'support' => notifications_panel_link('support', 'panel/mesajlar/' . $fromId),
            'teacher' => notifications_panel_link('teacher', 'panel/mesajlar/' . $fromId),
            default => notifications_panel_link('student', 'mesajlar/' . $fromId),
        };
        $preview = mb_strlen($body) > 80 ? mb_substr($body, 0, 80) . '…' : $body;
        notify_user($toId, 'Yeni mesaj', $fromName . ': ' . $preview, $link, 'chat');

        return [
            'ok' => true,
            'message' => support_chat_format_message([
                'id' => $id,
                'thread_key' => $threadKey,
                'from_id' => $fromId,
                'to_id' => $toId,
                'body' => $body,
                'attachment_path' => $attachment['path'] ?? null,
                'attachment_name' => $attachment['name'] ?? null,
                'attachment_mime' => $attachment['mime'] ?? null,
                'attachment_size' => $attachment['size'] ?? null,
                'created_at' => date('Y-m-d H:i:s'),
                'read_at' => null,
            ]),
        ];
    } catch (Throwable $e) {
        error_log('TimeToLearn chat send: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Mesaj kaydedilemedi.'];
    }
}

/**
 * Mesaj POST’unu kabuk HTML’den önce işler (PRG yönlendirmesi için).
 *
 * @return array{flash:string,flashType:string,chatWithId:?int}
 */
function support_chat_handle_incoming_post(): array
{
    $out = ['flash' => '', 'flashType' => 'success', 'chatWithId' => null];

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }

    $meId = (int) (auth_user()['id'] ?? 0);
    if ($meId < 1) {
        $out['flash'] = 'Oturum bulunamadı.';
        $out['flashType'] = 'error';
        return $out;
    }

    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $out['flash'] = 'Oturum doğrulaması başarısız.';
        $out['flashType'] = 'error';
        return $out;
    }

    $toId = (int) ($_POST['to_id'] ?? 0);
    $out['chatWithId'] = $toId > 0 ? $toId : null;
    $file = isset($_FILES['attachment']) && is_array($_FILES['attachment']) ? $_FILES['attachment'] : null;
    $res = support_chat_send($meId, $toId, (string) ($_POST['body'] ?? ''), $file);

    if ($res['ok'] ?? false) {
        if (($GLOBALS['panelRole'] ?? '') === '') {
            $GLOBALS['panelRole'] = (string) (auth_user()['role'] ?? 'support');
        }
        header('Location: ' . support_ops_url(support_chat_section_path() . '/' . $toId), true, 303);
        exit;
    }

    $out['flash'] = (string) ($res['error'] ?? 'Gönderilemedi.');
    $out['flashType'] = 'error';

    return $out;
}

function support_chat_mark_read(int $readerId, int $peerId): void
{
    if ($readerId < 1 || $peerId < 1 || !db_available()) {
        return;
    }

    try {
        $key = support_chat_thread_key($readerId, $peerId);
        $stmt = db()->prepare(
            'UPDATE chat_messages
             SET read_at = NOW()
             WHERE thread_key = :key
               AND to_user_id = :reader
               AND read_at IS NULL'
        );
        $stmt->execute(['key' => $key, 'reader' => $readerId]);
    } catch (Throwable $e) {
        error_log('TimeToLearn chat mark read: ' . $e->getMessage());
    }
}

function support_chat_unread_count(int $userId): int
{
    if ($userId < 1 || !db_available()) {
        return 0;
    }

    try {
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM chat_messages
             WHERE to_user_id = :uid AND read_at IS NULL'
        );
        $stmt->execute(['uid' => $userId]);

        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Belirli rollerden gelen okunmamış mesaj sayısı (öğretmen: mesajlar vs iletişim).
 *
 * @param list<string>|null $fromRoles null = tüm roller
 */
function support_chat_unread_count_from_roles(int $userId, ?array $fromRoles = null): int
{
    if ($userId < 1 || !db_available()) {
        return 0;
    }
    if ($fromRoles === null || $fromRoles === []) {
        return support_chat_unread_count($userId);
    }

    $roles = array_values(array_filter(array_map('strval', $fromRoles)));
    if ($roles === []) {
        return 0;
    }

    try {
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $stmt = db()->prepare(
            "SELECT COUNT(*) FROM chat_messages m
             INNER JOIN users u ON u.id = m.from_user_id
             WHERE m.to_user_id = ? AND m.read_at IS NULL
               AND u.role IN ($placeholders)"
        );
        $stmt->execute(array_merge([$userId], $roles));

        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Sol menü / alt nav için okunmamış mesaj rozetleri.
 *
 * @return array<string,int> navKey => count
 */
function panel_nav_message_badges(string $role, ?int $userId = null): array
{
    $userId = $userId ?? (int) (auth_user($role)['id'] ?? 0);
    $badges = [
        'mesajlar' => 0,
        'iletisim' => 0,
        'canli-gorusme' => 0,
        'degerlendirmeler' => 0,
        'randevular' => 0,
    ];

    if ($userId < 1) {
        return $badges;
    }

    if ($role === 'teacher') {
        $badges['mesajlar'] = support_chat_unread_count_from_roles($userId, ['student']);
        $badges['iletisim'] = support_chat_unread_count_from_roles($userId, ['admin', 'support', 'teacher']);
        if (function_exists('teacher_instructor_id')) {
            $iid = teacher_instructor_id() ?? 0;
            if ($iid > 0) {
                $odev = count(teacher_assignment_pending_submissions($iid, 200));
                $sinav = count(teacher_exam_pending_attempts($iid, 200));
                $badges['degerlendirmeler'] = $odev + $sinav;
            }
        }
    } elseif (in_array($role, ['student', 'admin', 'support'], true)) {
        $badges['mesajlar'] = support_chat_unread_count($userId);
    }

    if (in_array($role, ['admin', 'support'], true) && function_exists('guest_chat_unread_for_agents')) {
        $badges['canli-gorusme'] = guest_chat_unread_for_agents();
    }

    if (in_array($role, ['admin', 'support'], true)) {
        $badges['randevular'] = support_appointments_overdue_count();
    }

    return $badges;
}

function panel_nav_badge_html(string $navKey, array $badges): string
{
    $n = max(0, (int) ($badges[$navKey] ?? 0));
    $label = $n > 99 ? '99+' : (string) $n;
    $attrs = ' class="panel-nav-badge" data-nav-badge="' . e($navKey) . '"';
    if ($n < 1) {
        $attrs .= ' hidden';
    }

    return '<span' . $attrs . '>' . e($label) . '</span>';
}

/**
 * Sol panel: sohbet geçmişi olan kişiler (son mesaja göre).
 *
 * @return list<array<string, mixed>>
 */
function support_chat_conversations(int $userId): array
{
    if ($userId < 1) {
        return [];
    }

    $byPeer = [];
    foreach (support_chat_all_messages() as $msg) {
        $from = (int) ($msg['from_id'] ?? 0);
        $to = (int) ($msg['to_id'] ?? 0);
        if ($from !== $userId && $to !== $userId) {
            continue;
        }
        $peerId = $from === $userId ? $to : $from;
        $prev = $byPeer[$peerId] ?? null;
        if ($prev === null || strcmp((string) ($msg['created_at'] ?? ''), (string) ($prev['created_at'] ?? '')) > 0) {
            $byPeer[$peerId] = $msg;
        }
    }

    $dir = [];
    foreach (support_chat_directory('', $userId) as $u) {
        $dir[(int) $u['id']] = $u;
    }

    $out = [];
    foreach ($byPeer as $peerId => $last) {
        $peer = $dir[$peerId] ?? support_chat_user_by_id((int) $peerId);
        if ($peer === null) {
            continue;
        }
        $unread = 0;
        foreach (support_chat_thread($userId, (int) $peerId) as $m) {
            if ((int) ($m['to_id'] ?? 0) === $userId && empty($m['read_at'])) {
                $unread++;
            }
        }
        $out[] = array_merge($peer, [
            'last_message' => (string) ($last['body'] ?? ''),
            'last_at' => (string) ($last['created_at'] ?? ''),
            'unread' => $unread,
        ]);
    }

    usort($out, static fn(array $a, array $b): int => strcmp((string) ($b['last_at'] ?? ''), (string) ($a['last_at'] ?? '')));

    return $out;
}

/**
 * @return list<array{created_at:string,name:string,email:string,phone:string,interest:string,message:string,status:string}>
 */
function support_contact_messages(): array
{
    $rows = [];

    if (!db_available()) {
        return [];
    }

    try {
        $stmt = db()->query(
            'SELECT id, name, email, phone, interest, message, status, created_at
             FROM contact_messages
             ORDER BY created_at DESC
             LIMIT 200'
        );
        $dbRows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($dbRows as $r) {
            $rows[] = [
                'id' => (string) (int) $r['id'],
                'created_at' => (string) $r['created_at'],
                'name' => (string) $r['name'],
                'email' => (string) $r['email'],
                'phone' => (string) ($r['phone'] ?? ''),
                'interest' => (string) ($r['interest'] ?? ''),
                'message' => (string) ($r['message'] ?? ''),
                'status' => (string) ($r['status'] ?? 'new'),
            ];
        }
    } catch (Throwable $e) {
        error_log('TimeToLearn contact messages: ' . $e->getMessage());
    }

    return $rows;
}

/**
 * Destek paneli kullanıcı listesi (öğretmen / müşteri temsilcisi).
 *
 * @return list<array<string, mixed>>
 */
function support_users_by_role(string $role, string $q = ''): array
{
    $role = trim($role);
    if (!in_array($role, ['teacher', 'support'], true)) {
        return [];
    }

    $q = trim($q);
    $qLower = mb_strtolower($q, 'UTF-8');

    if (db_available()) {
        try {
            if ($role === 'teacher') {
                if ($q !== '') {
                    $like = '%' . $q . '%';
                    $stmt = db()->prepare(
                        'SELECT u.id, u.name, u.email, u.phone, u.status, u.created_at, u.last_login_at,
                                i.specialty, i.courses_count, i.students_count
                         FROM users u
                         LEFT JOIN instructors i ON i.user_id = u.id
                         WHERE u.role = "teacher"
                           AND (
                                u.name LIKE :q OR u.email LIKE :q2 OR u.phone LIKE :q3
                                OR IFNULL(i.specialty, "") LIKE :q4
                           )
                         ORDER BY u.name ASC
                         LIMIT 300'
                    );
                    $stmt->execute(['q' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like]);
                } else {
                    $stmt = db()->query(
                        'SELECT u.id, u.name, u.email, u.phone, u.status, u.created_at, u.last_login_at,
                                i.specialty, i.courses_count, i.students_count
                         FROM users u
                         LEFT JOIN instructors i ON i.user_id = u.id
                         WHERE u.role = "teacher"
                         ORDER BY u.name ASC
                         LIMIT 300'
                    );
                }
            } elseif ($q !== '') {
                $like = '%' . $q . '%';
                $stmt = db()->prepare(
                    'SELECT id, name, email, phone, status, created_at, last_login_at
                     FROM users
                     WHERE role = "support"
                       AND (name LIKE :q OR email LIKE :q2 OR phone LIKE :q3)
                     ORDER BY name ASC
                     LIMIT 300'
                );
                $stmt->execute(['q' => $like, 'q2' => $like, 'q3' => $like]);
            } else {
                $stmt = db()->query(
                    'SELECT id, name, email, phone, status, created_at, last_login_at
                     FROM users
                     WHERE role = "support"
                     ORDER BY name ASC
                     LIMIT 300'
                );
            }

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            if ($rows !== []) {
                return $rows;
            }
        } catch (Throwable $e) {
            try {
                if ($q !== '') {
                    $like = '%' . $q . '%';
                    $stmt = db()->prepare(
                        "SELECT id, name, email, phone, status, created_at, last_login_at
                         FROM users
                         WHERE role = :role
                           AND (name LIKE :q OR email LIKE :q2 OR phone LIKE :q3)
                         ORDER BY name ASC
                         LIMIT 300"
                    );
                    $stmt->execute(['role' => $role, 'q' => $like, 'q2' => $like, 'q3' => $like]);
                } else {
                    $stmt = db()->prepare(
                        "SELECT id, name, email, phone, status, created_at, last_login_at
                         FROM users
                         WHERE role = :role
                         ORDER BY name ASC
                         LIMIT 300"
                    );
                    $stmt->execute(['role' => $role]);
                }

                return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (Throwable $e2) {
                error_log('TimeToLearn support_users_by_role: ' . $e2->getMessage());

                return [];
            }
        }
    }

    return [];
}

function support_teachers(string $q = ''): array
{
    return support_users_by_role('teacher', $q);
}

function support_agents(string $q = ''): array
{
    return support_users_by_role('support', $q);
}

function support_students(string $q = ''): array
{
    $q = trim($q);
    $qLower = mb_strtolower($q, 'UTF-8');

    if (db_available()) {
        try {
            if ($q !== '') {
                $like = '%' . $q . '%';
                $stmt = db()->prepare(
                    'SELECT u.id, u.name, u.email, u.phone, u.tc_kimlik, u.status, u.created_at, u.last_login_at,
                            (SELECT COUNT(*) FROM enrollments e
                             WHERE e.user_id = u.id AND e.status IN ("active","completed","pending")) AS enrollment_count
                     FROM users u
                     WHERE u.role = "student"
                       AND (
                            u.name LIKE :q OR u.email LIKE :q2 OR u.phone LIKE :q3
                            OR IFNULL(u.tc_kimlik, "") LIKE :q4
                       )
                     ORDER BY u.created_at DESC
                     LIMIT 300'
                );
                $stmt->execute(['q' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like]);
            } else {
                $stmt = db()->query(
                    'SELECT u.id, u.name, u.email, u.phone, u.tc_kimlik, u.status, u.created_at, u.last_login_at,
                            (SELECT COUNT(*) FROM enrollments e
                             WHERE e.user_id = u.id AND e.status IN ("active","completed","pending")) AS enrollment_count
                     FROM users u
                     WHERE u.role = "student"
                     ORDER BY u.created_at DESC
                     LIMIT 300'
                );
            }

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            if ($rows !== []) {
                return $rows;
            }
        } catch (Throwable $e) {
            // tc_kimlik / enrollments yoksa sade sorguya düş
            try {
                if ($q !== '') {
                    $like = '%' . $q . '%';
                    $stmt = db()->prepare(
                        "SELECT id, name, email, phone, status, created_at, last_login_at
                         FROM users
                         WHERE role = 'student'
                           AND (name LIKE :q OR email LIKE :q2 OR phone LIKE :q3)
                         ORDER BY created_at DESC
                         LIMIT 300"
                    );
                    $stmt->execute(['q' => $like, 'q2' => $like, 'q3' => $like]);
                } else {
                    $stmt = db()->query(
                        "SELECT id, name, email, phone, status, created_at, last_login_at
                         FROM users
                         WHERE role = 'student'
                         ORDER BY created_at DESC
                         LIMIT 300"
                    );
                }

                return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (Throwable $e2) {
                error_log('TimeToLearn support_students: ' . $e2->getMessage());

                return [];
            }
        }
    }

    return [];
}
