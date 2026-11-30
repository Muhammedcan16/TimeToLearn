<?php

declare(strict_types=1);

/**
 * Yönetim paneli — platform genel kontrol
 */

function admin_panel_nav_items(): array
{
    return [
        'dashboard' => ['label' => 'Özet', 'path' => 'panel', 'icon' => 'home', 'group' => 'Ana'],
        'randevular' => ['label' => 'Randevular', 'path' => 'panel/randevular', 'icon' => 'calendar', 'group' => 'Destek'],
        'musaitlik' => ['label' => 'Müsaitlik', 'path' => 'panel/musaitlik', 'icon' => 'clock', 'group' => 'Destek'],
        'mesajlar' => ['label' => 'Mesajlar', 'path' => 'panel/mesajlar', 'icon' => 'mail', 'group' => 'Destek'],
        'canli-gorusme' => ['label' => 'Canlı Görüşme', 'path' => 'panel/canli-gorusme', 'icon' => 'chat', 'group' => 'Destek'],
        'ogretmenler' => ['label' => 'Öğretmenler', 'path' => 'panel/ogretmenler', 'icon' => 'users', 'group' => 'Kullanıcılar'],
        'ogrenciler' => ['label' => 'Öğrenciler', 'path' => 'panel/ogrenciler', 'icon' => 'users', 'group' => 'Kullanıcılar'],
        'temsilciler' => ['label' => 'Temsilciler', 'path' => 'panel/temsilciler', 'icon' => 'chat', 'group' => 'Kullanıcılar'],
        'kurslar' => ['label' => 'Kurslar', 'path' => 'panel/kurslar', 'icon' => 'book', 'group' => 'İçerik'],
        'kuponlar' => ['label' => 'Kuponlar', 'path' => 'panel/kuponlar', 'icon' => 'ticket', 'group' => 'İçerik'],
        'kategoriler' => ['label' => 'Kategoriler', 'path' => 'panel/kategoriler', 'icon' => 'book', 'group' => 'İçerik'],
        'kesitler' => ['label' => 'Kesitler', 'path' => 'panel/kesitler', 'icon' => 'exam', 'group' => 'İçerik'],
        'canli-yayinlar' => ['label' => 'Canlı Yayınlar', 'path' => 'panel/canli-yayinlar', 'icon' => 'live', 'group' => 'İçerik'],
        'referanslar' => ['label' => 'Referanslar', 'path' => 'panel/referanslar', 'icon' => 'award', 'group' => 'İçerik'],
        'yorumlar' => ['label' => 'Yorumlar', 'path' => 'panel/yorumlar', 'icon' => 'results', 'group' => 'İçerik'],
        'kayitlar' => ['label' => 'Kayıtlar', 'path' => 'panel/kayitlar', 'icon' => 'task', 'group' => 'İçerik'],
        'muhasebe' => ['label' => 'Muhasebe', 'path' => 'panel/muhasebe', 'icon' => 'wallet', 'group' => 'Finans'],
        'sinavlar' => ['label' => 'Sınavlar', 'path' => 'panel/sinavlar', 'icon' => 'exam', 'group' => 'Değerlendirme'],
        'odevler' => ['label' => 'Ödevler', 'path' => 'panel/odevler', 'icon' => 'task', 'group' => 'Değerlendirme'],
        'sertifikalar' => ['label' => 'Sertifikalar', 'path' => 'panel/sertifikalar', 'icon' => 'award', 'group' => 'Değerlendirme'],
    ];
}

/** Sol menü altı (çıkış üstü) sabit linkler */
function admin_panel_foot_nav_items(): array
{
    return [
        'imza' => ['label' => 'İmza', 'path' => 'panel/imza', 'icon' => 'pen'],
    ];
}

function admin_panel_bottom_nav_items(): array
{
    $all = admin_panel_nav_items();

    return [
        'dashboard' => $all['dashboard'],
        'ogrenciler' => ['label' => 'Öğrenci', 'path' => 'panel/ogrenciler', 'icon' => 'users'],
        'kurslar' => $all['kurslar'],
        'muhasebe' => ['label' => 'Muhasebe', 'path' => 'panel/muhasebe', 'icon' => 'wallet'],
        'menu' => ['label' => 'Menü', 'path' => '', 'icon' => 'menu', 'action' => 'menu'],
    ];
}

/** @return array<string, int> */
function admin_stats(): array
{
    if (!db_available()) {
        return [
            'teachers' => 0,
            'students' => 0,
            'courses' => 0,
            'enrollments' => 0,
            'exams' => 0,
            'assignments' => 0,
            'certificates' => 0,
            'cert_pending' => 0,
            'sessions' => 0,
        ];
    }

    $pdo = db();
    $count = static function (string $sql) use ($pdo): int {
        return (int) $pdo->query($sql)->fetchColumn();
    };

    return [
        'teachers' => $count('SELECT COUNT(*) FROM users WHERE role = "teacher"'),
        'students' => $count('SELECT COUNT(*) FROM users WHERE role = "student"'),
        'courses' => $count('SELECT COUNT(*) FROM courses'),
        'enrollments' => $count('SELECT COUNT(*) FROM enrollments WHERE status IN ("active","completed","pending")'),
        'exams' => $count('SELECT COUNT(*) FROM exams'),
        'assignments' => $count('SELECT COUNT(*) FROM assignments'),
        'certificates' => $count('SELECT COUNT(*) FROM certificates'),
        'cert_pending' => $count('SELECT COUNT(*) FROM certificate_requests WHERE status = "pending"'),
        'sessions' => $count('SELECT COUNT(*) FROM live_sessions WHERE starts_at >= NOW() AND status IN ("scheduled","live")'),
    ];
}

/** @return list<array<string, mixed>> */
function admin_teachers(): array
{
    if (!db_available()) {
        return [];
    }

    try {
        $stmt = db()->query(
            'SELECT u.id, u.name, u.email, u.phone, u.status, u.created_at, u.last_login_at,
                    i.id AS instructor_id, i.specialty, i.courses_count, i.students_count, i.slug AS instructor_slug,
                    (SELECT COUNT(*) FROM courses c WHERE c.instructor_id = i.id) AS live_courses
             FROM users u
             LEFT JOIN instructors i ON i.user_id = u.id
             WHERE u.role = "teacher"
             ORDER BY u.created_at DESC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        error_log('TimeToLearn admin_teachers: ' . $e->getMessage());

        return [];
    }
}

/** @return list<array<string, mixed>> */
function admin_students(): array
{
    if (!db_available()) {
        return [];
    }

    try {
        $stmt = db()->query(
            'SELECT u.id, u.name, u.email, u.phone, u.tc_kimlik, u.status, u.created_at, u.last_login_at,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.user_id = u.id AND e.status IN ("active","completed","pending")) AS enrollment_count,
                    (SELECT COUNT(*) FROM certificates c WHERE c.user_id = u.id) AS certificate_count,
                    (SELECT COUNT(*) FROM payments p WHERE p.user_id = u.id AND p.status = "pending") AS pending_payment_count,
                    (SELECT p.method FROM payments p WHERE p.user_id = u.id AND p.status = "pending" ORDER BY p.id DESC LIMIT 1) AS pending_payment_method,
                    (SELECT c.title FROM payments p
                     LEFT JOIN courses c ON c.id = p.course_id
                     WHERE p.user_id = u.id AND p.status = "pending"
                     ORDER BY p.id DESC LIMIT 1) AS pending_course_title
             FROM users u
             WHERE u.role = "student"
             ORDER BY FIELD(u.status, "pending", "active", "inactive", "banned"), u.created_at DESC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        error_log('TimeToLearn admin_students: ' . $e->getMessage());

        return [];
    }
}

/** @return array<string, string> */
function admin_student_status_labels(): array
{
    return [
        'pending' => 'Bekliyor',
        'active' => 'Aktif',
        'inactive' => 'Pasif',
        'banned' => 'Engelli',
    ];
}

/** @return array<string, string> */
function admin_agent_status_labels(): array
{
    return [
        'active' => 'Aktif',
        'inactive' => 'Pasif',
        'banned' => 'Engelli',
    ];
}

/** @return list<array<string, mixed>> */
function admin_agents(): array
{
    if (!db_available()) {
        return [];
    }

    try {
        $stmt = db()->query(
            'SELECT u.id, u.name, u.email, u.phone, u.status, u.created_at, u.last_login_at
             FROM users u
             WHERE u.role = "support"
             ORDER BY FIELD(u.status, "active", "inactive", "banned"), u.created_at DESC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        error_log('TimeToLearn admin_agents: ' . $e->getMessage());

        return [];
    }
}

function admin_agent_by_id(int $userId): ?array
{
    return admin_user_by_id($userId, 'support');
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function admin_create_agent(array $data): array
{
    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı yok.'];
    }

    $name = trim((string) ($data['name'] ?? ''));
    $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
    $password = (string) ($data['password'] ?? '');
    $phone = trim((string) ($data['phone'] ?? '')) ?: null;
    $status = (string) ($data['status'] ?? 'active');

    if ($name === '') {
        return ['ok' => false, 'error' => 'Ad soyad gerekli.'];
    }
    $emailCheck = admin_email_available($email);
    if (!$emailCheck['ok']) {
        return $emailCheck;
    }
    $minLen = function_exists('security_password_min_length') ? security_password_min_length() : 8;
    if (strlen($password) < $minLen) {
        return ['ok' => false, 'error' => 'Şifre en az ' . $minLen . ' karakter olmalı.'];
    }
    if (!in_array($status, ['active', 'inactive', 'banned'], true)) {
        $status = 'active';
    }

    $stmt = db()->prepare(
        'INSERT INTO users (name, email, phone, password_hash, password_hint, role, status, email_verified_at)
         VALUES (:name, :email, :phone, :hash, :vault, "support", :status, NOW())'
    );
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'hash' => password_hash($password, PASSWORD_DEFAULT),
        'vault' => security_password_vault_seal($password),
        'status' => $status,
    ]);

    return ['ok' => true, 'id' => (int) db()->lastInsertId()];
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_update_agent(int $userId, array $data): array
{
    $user = admin_agent_by_id($userId);
    if ($user === null) {
        return ['ok' => false, 'error' => 'Müşteri temsilcisi bulunamadı.'];
    }

    $name = trim((string) ($data['name'] ?? ''));
    $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
    $phone = trim((string) ($data['phone'] ?? '')) ?: null;
    $status = (string) ($data['status'] ?? $user['status']);

    if ($name === '') {
        return ['ok' => false, 'error' => 'Ad soyad gerekli.'];
    }
    $emailCheck = admin_email_available($email, $userId);
    if (!$emailCheck['ok']) {
        return $emailCheck;
    }
    if (!in_array($status, ['active', 'inactive', 'banned'], true)) {
        return ['ok' => false, 'error' => 'Geçersiz durum.'];
    }

    $stmt = db()->prepare(
        'UPDATE users
         SET name = :name, email = :email, phone = :phone, status = :status
         WHERE id = :id AND role = "support"'
    );
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'status' => $status,
        'id' => $userId,
    ]);

    return ['ok' => true];
}

/**
 * @return array{flash:string,flashType:string}
 */
function admin_handle_agents_list_post(): array
{
    $out = ['flash' => '', 'flashType' => 'success'];
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error'];
    }

    $action = (string) ($_POST['action'] ?? '');
    $agentId = (int) ($_POST['agent_id'] ?? 0);
    if ($agentId < 1 || admin_agent_by_id($agentId) === null) {
        return ['flash' => 'Müşteri temsilcisi bulunamadı.', 'flashType' => 'error'];
    }

    if ($action === 'deactivate') {
        $res = admin_set_user_status($agentId, 'inactive');
        $out['flash'] = $res['ok']
            ? 'Hesap pasifleştirildi. İsterseniz daha sonra tekrar aktifleştirebilirsiniz.'
            : ($res['error'] ?? 'Pasifleştirilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'activate') {
        $res = admin_set_user_status($agentId, 'active');
        $out['flash'] = $res['ok']
            ? 'Hesap tekrar aktifleştirildi.'
            : ($res['error'] ?? 'Aktifleştirilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'delete') {
        $res = admin_delete_user($agentId, 'support');
        $out['flash'] = $res['ok']
            ? 'Müşteri temsilcisi hesabı kalıcı olarak silindi.'
            : ($res['error'] ?? 'Silinemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    }

    return $out;
}

/**
 * @return array{flash:string,flashType:string,revealedPassword:string}
 */
function admin_handle_agent_detail_post(int $agentId): array
{
    $out = ['flash' => '', 'flashType' => 'success', 'revealedPassword' => ''];
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error', 'revealedPassword' => ''];
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update') {
        $res = admin_update_agent($agentId, $_POST);
        $out['flash'] = $res['ok'] ? 'Bilgiler güncellendi.' : ($res['error'] ?? 'Güncellenemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'password') {
        $pwd = (string) ($_POST['password'] ?? '');
        $res = admin_set_user_password($agentId, $pwd, 'support');
        if ($res['ok']) {
            $out['flash'] = 'Şifre güncellendi.';
            $out['revealedPassword'] = $pwd;
        } else {
            $out['flash'] = $res['error'] ?? 'Şifre güncellenemedi.';
            $out['flashType'] = 'error';
        }
    } elseif ($action === 'reveal_password') {
        $res = admin_reveal_user_password($agentId, 'support', (string) ($_POST['admin_password'] ?? ''));
        if ($res['ok']) {
            $out['flash'] = 'Şifre doğrulandı ve gösterildi.';
            $out['revealedPassword'] = (string) ($res['password'] ?? '');
        } else {
            $out['flash'] = $res['error'] ?? 'Şifre gösterilemedi.';
            $out['flashType'] = 'error';
        }
    } elseif ($action === 'deactivate') {
        $res = admin_set_user_status($agentId, 'inactive');
        $out['flash'] = $res['ok']
            ? 'Hesap pasifleştirildi. Daha sonra tekrar aktifleştirebilirsiniz.'
            : ($res['error'] ?? 'Pasifleştirilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'activate') {
        $res = admin_set_user_status($agentId, 'active');
        $out['flash'] = $res['ok']
            ? 'Hesap tekrar aktifleştirildi.'
            : ($res['error'] ?? 'Aktifleştirilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'delete') {
        $res = admin_delete_user($agentId, 'support');
        if ($res['ok']) {
            panel_redirect(admin_panel_url('panel/temsilciler'), 303);
        }
        $out['flash'] = $res['error'] ?? 'Silinemedi.';
        $out['flashType'] = 'error';
    }

    return $out;
}

function admin_user_by_id(int $userId, ?string $role = null): ?array
{
    if (!db_available() || $userId < 1) {
        return null;
    }

    $sql = 'SELECT u.* FROM users u WHERE u.id = :id';
    $params = ['id' => $userId];
    if ($role !== null) {
        $sql .= ' AND u.role = :role';
        $params['role'] = $role;
    }
    $sql .= ' LIMIT 1';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

function admin_teacher_by_id(int $userId): ?array
{
    if (!db_available() || $userId < 1) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT u.*,
                i.id AS instructor_id, i.slug AS instructor_slug, i.specialty, i.bio,
                i.experience, i.rating, i.initials, i.color, i.image, i.is_active AS instructor_active,
                i.courses_count, i.students_count
         FROM users u
         LEFT JOIN instructors i ON i.user_id = u.id
         WHERE u.id = :id AND u.role = "teacher"
         LIMIT 1'
    );
    $stmt->execute(['id' => $userId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/** @return list<array<string, mixed>> */
function admin_student_enrollments(int $userId): array
{
    if (!db_available() || $userId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT e.*, c.title AS course_title, c.slug AS course_slug, c.price AS course_price,
                c.level AS course_level, c.duration_label AS course_duration,
                i.name AS instructor_name
         FROM enrollments e
         INNER JOIN courses c ON c.id = e.course_id
         LEFT JOIN instructors i ON i.id = c.instructor_id
         WHERE e.user_id = :uid
         ORDER BY e.enrolled_at DESC'
    );
    $stmt->execute(['uid' => $userId]);

    return $stmt->fetchAll() ?: [];
}

/** @return array<string, string> */
function admin_payment_status_labels(): array
{
    return [
        'pending' => 'Bekliyor',
        'paid' => 'Ödendi',
        'partial' => 'Kısmi',
        'refunded' => 'İade',
        'cancelled' => 'İptal',
    ];
}

/** @return array<string, string> */
function admin_payment_method_labels(): array
{
    return [
        'havale' => 'Havale / EFT',
        'banka_karti' => 'Banka kartı',
        'kredi_karti' => 'Kredi kartı',
        'nakit' => 'Nakit',
        'diger' => 'Diğer',
    ];
}

/** @return list<array<string, mixed>> */
function admin_student_payments(int $userId): array
{
    if (!db_available() || $userId < 1) {
        return [];
    }

    try {
        $stmt = db()->prepare(
            'SELECT p.*, c.title AS course_title
             FROM payments p
             LEFT JOIN courses c ON c.id = p.course_id
             WHERE p.user_id = :uid
             ORDER BY COALESCE(p.paid_at, p.created_at) DESC, p.id DESC'
        );
        $stmt->execute(['uid' => $userId]);

        return $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        error_log('TimeToLearn payments list: ' . $e->getMessage());

        return [];
    }
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function admin_create_payment(int $userId, array $data): array
{
    if (!db_available() || $userId < 1) {
        return ['ok' => false, 'error' => 'Veritabanı yok.'];
    }

    $user = admin_user_by_id($userId, 'student');
    if ($user === null) {
        return ['ok' => false, 'error' => 'Öğrenci bulunamadı.'];
    }

    $statuses = array_keys(admin_payment_status_labels());
    $methods = array_keys(admin_payment_method_labels());
    $status = (string) ($data['status'] ?? 'pending');
    if (!in_array($status, $statuses, true)) {
        $status = 'pending';
    }
    $method = trim((string) ($data['method'] ?? ''));
    if ($method !== '' && !in_array($method, $methods, true)) {
        $method = 'diger';
    }
    if ($method === '') {
        $method = null;
    }

    $courseId = (int) ($data['course_id'] ?? 0);
    $enrollmentId = (int) ($data['enrollment_id'] ?? 0);
    if ($courseId < 1) {
        $courseId = null;
    }
    if ($enrollmentId < 1) {
        $enrollmentId = null;
    }

    if ($enrollmentId !== null) {
        $enStmt = db()->prepare(
            'SELECT id, course_id FROM enrollments WHERE id = :id AND user_id = :uid LIMIT 1'
        );
        $enStmt->execute(['id' => $enrollmentId, 'uid' => $userId]);
        $en = $enStmt->fetch();
        if (!$en) {
            return ['ok' => false, 'error' => 'Kayıt bulunamadı.'];
        }
        if ($courseId === null) {
            $courseId = (int) $en['course_id'];
        }
    }

    $amount = max(0, (int) ($data['amount'] ?? 0));
    $dueAt = trim((string) ($data['due_at'] ?? ''));
    $paidAt = trim((string) ($data['paid_at'] ?? ''));
    $reference = trim((string) ($data['reference'] ?? ''));
    $note = trim((string) ($data['note'] ?? ''));
    $couponId = (int) ($data['coupon_id'] ?? 0);
    $couponCode = coupon_normalize_code((string) ($data['coupon_code'] ?? ''));
    $discountAmount = max(0, (int) ($data['discount_amount'] ?? 0));
    $originalAmount = isset($data['original_amount']) ? max(0, (int) $data['original_amount']) : null;
    if ($couponId < 1) {
        $couponId = null;
        $couponCode = '';
        $discountAmount = 0;
        $originalAmount = null;
    }

    if ($status === 'paid' && $paidAt === '') {
        $paidAt = date('Y-m-d H:i:s');
    }
    if ($status !== 'paid' && $status !== 'partial') {
        $paidAt = '';
    }

    try {
        $hasCouponCols = false;
        try {
            db()->query('SELECT coupon_id FROM payments LIMIT 1');
            $hasCouponCols = true;
        } catch (Throwable $e) {
            $hasCouponCols = false;
        }

        if ($hasCouponCols) {
            $stmt = db()->prepare(
                'INSERT INTO payments
                 (user_id, course_id, enrollment_id, amount, currency, status, method, paid_at, due_at, reference, note,
                  coupon_id, coupon_code, discount_amount, original_amount)
                 VALUES
                 (:user_id, :course_id, :enrollment_id, :amount, "TRY", :status, :method, :paid_at, :due_at, :reference, :note,
                  :coupon_id, :coupon_code, :discount_amount, :original_amount)'
            );
            $stmt->execute([
                'user_id' => $userId,
                'course_id' => $courseId,
                'enrollment_id' => $enrollmentId,
                'amount' => $amount,
                'status' => $status,
                'method' => $method,
                'paid_at' => $paidAt !== '' ? str_replace('T', ' ', $paidAt) : null,
                'due_at' => $dueAt !== '' ? $dueAt : null,
                'reference' => $reference !== '' ? $reference : null,
                'note' => $note !== '' ? $note : null,
                'coupon_id' => $couponId,
                'coupon_code' => $couponCode !== '' ? $couponCode : null,
                'discount_amount' => $discountAmount,
                'original_amount' => $originalAmount,
            ]);
        } else {
            $stmt = db()->prepare(
                'INSERT INTO payments
                 (user_id, course_id, enrollment_id, amount, currency, status, method, paid_at, due_at, reference, note)
                 VALUES
                 (:user_id, :course_id, :enrollment_id, :amount, "TRY", :status, :method, :paid_at, :due_at, :reference, :note)'
            );
            $stmt->execute([
                'user_id' => $userId,
                'course_id' => $courseId,
                'enrollment_id' => $enrollmentId,
                'amount' => $amount,
                'status' => $status,
                'method' => $method,
                'paid_at' => $paidAt !== '' ? str_replace('T', ' ', $paidAt) : null,
                'due_at' => $dueAt !== '' ? $dueAt : null,
                'reference' => $reference !== '' ? $reference : null,
                'note' => $note !== '' ? $note : null,
            ]);
        }

        $newId = (int) db()->lastInsertId();
        admin_sync_payment_to_accounting($newId);

        return ['ok' => true, 'id' => $newId];
    } catch (Throwable $e) {
        error_log('TimeToLearn create payment: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Ödeme kaydı eklenemedi. payments tablosu kurulu mu?'];
    }
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_update_payment(int $userId, int $paymentId, array $data): array
{
    if (!db_available() || $userId < 1 || $paymentId < 1) {
        return ['ok' => false, 'error' => 'Geçersiz istek.'];
    }

    $check = db()->prepare('SELECT id FROM payments WHERE id = :id AND user_id = :uid LIMIT 1');
    $check->execute(['id' => $paymentId, 'uid' => $userId]);
    if (!$check->fetch()) {
        return ['ok' => false, 'error' => 'Ödeme bulunamadı.'];
    }

    $statuses = array_keys(admin_payment_status_labels());
    $methods = array_keys(admin_payment_method_labels());
    $status = (string) ($data['status'] ?? 'pending');
    if (!in_array($status, $statuses, true)) {
        return ['ok' => false, 'error' => 'Geçersiz durum.'];
    }
    $method = trim((string) ($data['method'] ?? ''));
    if ($method !== '' && !in_array($method, $methods, true)) {
        $method = 'diger';
    }
    if ($method === '') {
        $method = null;
    }

    $amount = max(0, (int) ($data['amount'] ?? 0));
    $dueAt = trim((string) ($data['due_at'] ?? ''));
    $paidAt = trim((string) ($data['paid_at'] ?? ''));
    $reference = trim((string) ($data['reference'] ?? ''));
    $note = trim((string) ($data['note'] ?? ''));

    if ($status === 'paid' && $paidAt === '') {
        $paidAt = date('Y-m-d H:i:s');
    }
    if ($status !== 'paid' && $status !== 'partial') {
        $paidAt = '';
    }

    try {
        $stmt = db()->prepare(
            'UPDATE payments SET
                amount = :amount,
                status = :status,
                method = :method,
                paid_at = :paid_at,
                due_at = :due_at,
                reference = :reference,
                note = :note
             WHERE id = :id AND user_id = :uid'
        );
        $stmt->execute([
            'amount' => $amount,
            'status' => $status,
            'method' => $method,
            'paid_at' => $paidAt !== '' ? str_replace('T', ' ', $paidAt) : null,
            'due_at' => $dueAt !== '' ? $dueAt : null,
            'reference' => $reference !== '' ? $reference : null,
            'note' => $note !== '' ? $note : null,
            'id' => $paymentId,
            'uid' => $userId,
        ]);

        admin_sync_payment_to_accounting($paymentId);

        return ['ok' => true];
    } catch (Throwable $e) {
        error_log('TimeToLearn update payment: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Ödeme güncellenemedi.'];
    }
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_delete_payment(int $userId, int $paymentId): array
{
    if (!db_available() || $userId < 1 || $paymentId < 1) {
        return ['ok' => false, 'error' => 'Geçersiz istek.'];
    }

    try {
        try {
            $acc = db()->prepare('DELETE FROM accounting_entries WHERE payment_id = :pid');
            $acc->execute(['pid' => $paymentId]);
        } catch (Throwable $e) {
            // accounting tablosu yoksa sessiz geç
        }
        $stmt = db()->prepare('DELETE FROM payments WHERE id = :id AND user_id = :uid');
        $stmt->execute(['id' => $paymentId, 'uid' => $userId]);
        if ($stmt->rowCount() < 1) {
            return ['ok' => false, 'error' => 'Ödeme bulunamadı.'];
        }

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Ödeme silinemedi.'];
    }
}

/**
 * @return array{flash:string,flashType:string}
 */
function admin_handle_student_payments_post(int $studentId): array
{
    $out = ['flash' => '', 'flashType' => 'success'];

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }

    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error'];
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create_payment') {
        $res = admin_create_payment($studentId, $_POST);
        $out['flash'] = $res['ok'] ? 'Ödeme kaydı eklendi.' : ($res['error'] ?? 'Eklenemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'update_payment') {
        $res = admin_update_payment($studentId, (int) ($_POST['payment_id'] ?? 0), $_POST);
        $out['flash'] = $res['ok'] ? 'Ödeme güncellendi.' : ($res['error'] ?? 'Güncellenemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'delete_payment') {
        $res = admin_delete_payment($studentId, (int) ($_POST['payment_id'] ?? 0));
        $out['flash'] = $res['ok'] ? 'Ödeme silindi.' : ($res['error'] ?? 'Silinemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'enrollment_status') {
        $res = admin_set_enrollment_status((int) ($_POST['enrollment_id'] ?? 0), (string) ($_POST['status'] ?? ''));
        $out['flash'] = $res['ok'] ? 'Kayıt durumu güncellendi.' : ($res['error'] ?? 'Güncellenemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    }

    return $out;
}

/** @return array<string, string> */
function admin_accounting_category_labels(): array
{
    return [
        'student_fee' => 'Öğrenci tahsilatı',
        'teacher_payout' => 'Öğretmen ödemesi',
        'support_payout' => 'Temsilci ödemesi',
        'other_income' => 'Diğer gelir',
        'other_expense' => 'Diğer harcama',
    ];
}

/** Diğer harcama alt türleri (reference alanında saklanır). */
function admin_accounting_other_expense_kinds(): array
{
    return [
        'server' => 'Sunucu / hosting',
        'ads' => 'Reklam / pazarlama',
        'tax' => 'Vergi / resmi ödemeler',
        'software' => 'Yazılım / abonelik',
        'office' => 'Ofis / operasyon',
        'other' => 'Diğer',
    ];
}

/**
 * Dört ana takip kanalı.
 *
 * @return array<string, array{label:string,category:string,tone:string,blurb:string}>
 */
function admin_accounting_tracks(): array
{
    return [
        'ogrenci' => [
            'label' => 'Öğrenci tahsilatları',
            'category' => 'student_fee',
            'tone' => 'income',
            'blurb' => 'Kurs kayıtlarından alınan ödemeler',
        ],
        'ogretmen' => [
            'label' => 'Öğretmen ödemeleri',
            'category' => 'teacher_payout',
            'tone' => 'expense',
            'blurb' => 'Kurs başına ayrı birim ücret; bir öğretmen birden fazla kurs',
        ],
        'temsilci' => [
            'label' => 'Temsilci ödemeleri',
            'category' => 'support_payout',
            'tone' => 'expense',
            'blurb' => 'Müşteri temsilcilerine yapılacak ödemeler',
        ],
        'diger' => [
            'label' => 'Diğer harcamalar',
            'category' => 'other_expense',
            'tone' => 'other',
            'blurb' => 'Sunucu, reklam, vergi ve operasyon giderleri',
        ],
    ];
}

/** @return array<string, string> */
function admin_accounting_status_labels(): array
{
    return [
        'pending' => 'Bekliyor',
        'completed' => 'Tamamlandı',
        'cancelled' => 'İptal',
    ];
}

/** @return array<string, string> */
function admin_accounting_method_labels(): array
{
    return admin_payment_method_labels();
}

/**
 * @return list<array{id:int,name:string,email:string,role:string}>
 */
function admin_users_options_by_role(string $role): array
{
    if (!db_available() || !in_array($role, ['student', 'teacher', 'support'], true)) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT id, name, email, role FROM users WHERE role = :role ORDER BY name ASC'
    );
    $stmt->execute(['role' => $role]);

    return $stmt->fetchAll() ?: [];
}

/**
 * @return array{
 *   income:int,expense:int,net:int,pending_income:int,pending_expense:int,count:int,
 *   tracks:array<string,array{completed:int,pending:int,count:int}>
 * }
 */
function admin_accounting_summary(?string $from = null, ?string $to = null): array
{
    $trackKeys = ['student_fee', 'teacher_payout', 'support_payout', 'other_expense', 'other_income'];
    $emptyTracks = [];
    foreach ($trackKeys as $key) {
        $emptyTracks[$key] = ['completed' => 0, 'pending' => 0, 'count' => 0];
    }
    $empty = [
        'income' => 0,
        'expense' => 0,
        'net' => 0,
        'pending_income' => 0,
        'pending_expense' => 0,
        'count' => 0,
        'tracks' => $emptyTracks,
    ];
    if (!db_available()) {
        return $empty;
    }

    try {
        $where = ['1=1'];
        $params = [];
        if ($from) {
            $where[] = 'entry_date >= :from';
            $params['from'] = $from;
        }
        if ($to) {
            $where[] = 'entry_date <= :to';
            $params['to'] = $to;
        }
        $sql = 'SELECT entry_type, category, status, SUM(amount) AS total, COUNT(*) AS cnt
                FROM accounting_entries
                WHERE ' . implode(' AND ', $where) . '
                GROUP BY entry_type, category, status';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll() ?: [];

        $out = $empty;
        foreach ($rows as $row) {
            $amt = (int) ($row['total'] ?? 0);
            $cnt = (int) ($row['cnt'] ?? 0);
            $type = (string) ($row['entry_type'] ?? '');
            $st = (string) ($row['status'] ?? '');
            $cat = (string) ($row['category'] ?? '');
            $out['count'] += $cnt;

            if (isset($out['tracks'][$cat])) {
                $out['tracks'][$cat]['count'] += $cnt;
                if ($st === 'completed') {
                    $out['tracks'][$cat]['completed'] += $amt;
                } elseif ($st === 'pending') {
                    $out['tracks'][$cat]['pending'] += $amt;
                }
            }

            if ($st === 'completed') {
                if ($type === 'income') {
                    $out['income'] += $amt;
                } elseif ($type === 'expense') {
                    $out['expense'] += $amt;
                }
            } elseif ($st === 'pending') {
                if ($type === 'income') {
                    $out['pending_income'] += $amt;
                } elseif ($type === 'expense') {
                    $out['pending_expense'] += $amt;
                }
            }
        }
        $out['net'] = $out['income'] - $out['expense'];

        return $out;
    } catch (Throwable $e) {
        error_log('TimeToLearn accounting summary: ' . $e->getMessage());

        return $empty;
    }
}

/**
 * @return list<array<string, mixed>>
 */
function admin_accounting_entries(
    ?string $type = null,
    ?string $from = null,
    ?string $to = null,
    int $limit = 200,
    ?string $category = null
): array {
    if (!db_available()) {
        return [];
    }

    try {
        $where = ['1=1'];
        $params = [];
        if ($type === 'income' || $type === 'expense') {
            $where[] = 'a.entry_type = :type';
            $params['type'] = $type;
        }
        $validCats = array_keys(admin_accounting_category_labels());
        if ($category !== null && $category !== '' && in_array($category, $validCats, true)) {
            $where[] = 'a.category = :category';
            $params['category'] = $category;
        }
        if ($from) {
            $where[] = 'a.entry_date >= :from';
            $params['from'] = $from;
        }
        if ($to) {
            $where[] = 'a.entry_date <= :to';
            $params['to'] = $to;
        }
        $limit = max(1, min(500, $limit));
        $sql = 'SELECT a.*,
                       u.name AS party_name, u.role AS party_role, u.email AS party_email,
                       c.title AS course_title
                FROM accounting_entries a
                LEFT JOIN users u ON u.id = a.party_user_id
                LEFT JOIN courses c ON c.id = a.course_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY FIELD(a.status, "pending", "completed", "cancelled"), a.entry_date DESC, a.id DESC
                LIMIT ' . $limit;
        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        error_log('TimeToLearn accounting list: ' . $e->getMessage());

        return [];
    }
}

function admin_ensure_course_teacher_lesson_rate_column(): bool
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
        $cols = db()->query('SHOW COLUMNS FROM courses LIKE "teacher_lesson_rate"')->fetchAll();
        if ($cols === []) {
            db()->exec(
                'ALTER TABLE courses
                 ADD COLUMN teacher_lesson_rate INT UNSIGNED DEFAULT NULL
                 COMMENT "Öğretmene ders başı ödenecek tutar (TL)"
                 AFTER price'
            );
        }
        $ready = true;
    } catch (Throwable $e) {
        error_log('TimeToLearn admin_ensure_course_teacher_lesson_rate_column: ' . $e->getMessage());
        $ready = false;
    }

    return $ready;
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_set_course_teacher_lesson_rate(int $courseId, string $rateRaw): array
{
    if (!admin_ensure_course_teacher_lesson_rate_column() || $courseId < 1) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }
    $rate = trim($rateRaw) !== '' && is_numeric($rateRaw) ? max(0, (int) $rateRaw) : null;
    try {
        $stmt = db()->prepare('UPDATE courses SET teacher_lesson_rate = :rate WHERE id = :id');
        $stmt->execute(['rate' => $rate, 'id' => $courseId]);

        return $stmt->rowCount() >= 0 ? ['ok' => true] : ['ok' => false, 'error' => 'Güncellenemedi.'];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Güncellenemedi.'];
    }
}

/**
 * Öğretmen × kurs bazlı ders / öğrenci / ücret özeti.
 *
 * @return list<array<string,mixed>>
 */
function admin_teacher_payroll_rows(?string $from = null, ?string $to = null): array
{
    if (!db_available()) {
        return [];
    }
    admin_ensure_course_teacher_lesson_rate_column();

    try {
        $sql = 'SELECT
                    i.id AS instructor_id,
                    i.name AS instructor_name,
                    u.id AS teacher_user_id,
                    u.email AS teacher_email,
                    c.id AS course_id,
                    c.title AS course_title,
                    c.lessons_count AS planned_lessons,
                    c.teacher_lesson_rate AS lesson_rate,
                    c.price AS course_price,
                    (SELECT COUNT(*) FROM course_lesson_slots cls WHERE cls.course_id = c.id) AS slots_per_week,
                    (SELECT COUNT(*) FROM enrollments e
                      WHERE e.course_id = c.id AND e.status IN ("active","completed")) AS students_count,
                    (SELECT COALESCE(SUM(a.amount), 0) FROM accounting_entries a
                      WHERE a.category = "teacher_payout"
                        AND a.party_user_id = u.id
                        AND a.course_id = c.id
                        AND a.status = "completed") AS paid_amount,
                    (SELECT COALESCE(SUM(a.amount), 0) FROM accounting_entries a
                      WHERE a.category = "teacher_payout"
                        AND a.party_user_id = u.id
                        AND a.course_id = c.id
                        AND a.status = "pending") AS pending_amount,
                    (SELECT COALESCE(SUM(a.amount), 0) FROM accounting_entries a
                      WHERE a.category = "student_fee"
                        AND a.course_id = c.id
                        AND a.status = "completed") AS course_income
                FROM courses c
                INNER JOIN instructors i ON i.id = c.instructor_id
                LEFT JOIN users u ON u.id = i.user_id
                WHERE c.instructor_id IS NOT NULL
                ORDER BY i.name ASC, c.title ASC';

        $stmt = db()->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $sessionSql = 'SELECT id, starts_at, ends_at FROM live_sessions ls
                       WHERE ls.course_id = :cid AND ls.instructor_id = :iid
                         AND ls.status IN ("completed","live")';
        $sessionParamsBase = [];
        if ($from) {
            $sessionSql .= ' AND DATE(ls.starts_at) >= :sfrom';
            $sessionParamsBase['sfrom'] = $from;
        }
        if ($to) {
            $sessionSql .= ' AND DATE(ls.starts_at) <= :sto';
            $sessionParamsBase['sto'] = $to;
        }
        $sessionStmt = db()->prepare($sessionSql);

        $out = [];
        foreach ($rows as $row) {
            $rate = $row['lesson_rate'] !== null && $row['lesson_rate'] !== ''
                ? (int) $row['lesson_rate']
                : 0;
            $courseId = (int) ($row['course_id'] ?? 0);
            $instructorId = (int) ($row['instructor_id'] ?? 0);
            $params = array_merge($sessionParamsBase, [
                'cid' => $courseId,
                'iid' => $instructorId,
            ]);
            $sessionStmt->execute($params);
            $sessions = $sessionStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $sessionCount = count($sessions);
            $units = 0;
            foreach ($sessions as $session) {
                $units += course_billable_units_from_session($session);
            }
            $accrued = $rate > 0 ? $units * $rate : 0;
            $paid = (int) ($row['paid_amount'] ?? 0);
            $pending = (int) ($row['pending_amount'] ?? 0);
            $balance = max(0, $accrued - $paid - $pending);
            $slotsPerWeek = (int) ($row['slots_per_week'] ?? 0);
            $out[] = [
                'instructor_id' => $instructorId,
                'instructor_name' => (string) ($row['instructor_name'] ?? ''),
                'teacher_user_id' => (int) ($row['teacher_user_id'] ?? 0),
                'teacher_email' => (string) ($row['teacher_email'] ?? ''),
                'course_id' => $courseId,
                'course_title' => (string) ($row['course_title'] ?? ''),
                'planned_lessons' => (int) ($row['planned_lessons'] ?? 0),
                'slots_per_week' => $slotsPerWeek,
                'lesson_rate' => $rate,
                'course_price' => $row['course_price'] !== null ? (int) $row['course_price'] : null,
                'sessions_taught' => $sessionCount,
                'lesson_units' => $units,
                'students_count' => (int) ($row['students_count'] ?? 0),
                'accrued' => $accrued,
                'paid_amount' => $paid,
                'pending_amount' => $pending,
                'balance' => $balance,
                'course_income' => (int) ($row['course_income'] ?? 0),
            ];
        }

        return $out;
    } catch (Throwable $e) {
        error_log('TimeToLearn admin_teacher_payroll_rows: ' . $e->getMessage());

        return [];
    }
}

/**
 * @return array{accrued:int,paid:int,pending:int,balance:int,teachers:int,courses:int}
 */
function admin_teacher_payroll_summary(array $rows): array
{
    $out = [
        'accrued' => 0,
        'paid' => 0,
        'pending' => 0,
        'balance' => 0,
        'teachers' => 0,
        'courses' => count($rows),
    ];
    $teacherIds = [];
    foreach ($rows as $row) {
        $out['accrued'] += (int) ($row['accrued'] ?? 0);
        $out['paid'] += (int) ($row['paid_amount'] ?? 0);
        $out['pending'] += (int) ($row['pending_amount'] ?? 0);
        $out['balance'] += (int) ($row['balance'] ?? 0);
        $tid = (int) ($row['instructor_id'] ?? 0);
        if ($tid > 0) {
            $teacherIds[$tid] = true;
        }
    }
    $out['teachers'] = count($teacherIds);

    return $out;
}

/**
 * @return array{ok:bool,error?:string,amount?:int,id?:int}
 */
function admin_pay_teacher_for_course(array $data): array
{
    $courseId = (int) ($data['course_id'] ?? 0);
    $teacherUserId = (int) ($data['party_user_id'] ?? 0);
    $amount = max(0, (int) ($data['amount'] ?? 0));
    if ($courseId < 1 || $teacherUserId < 1) {
        return ['ok' => false, 'error' => 'Öğretmen ve kurs gerekli.'];
    }
    if ($amount < 1) {
        return ['ok' => false, 'error' => 'Tutar 0’dan büyük olmalı.'];
    }

    $courseTitle = '';
    try {
        $c = db()->prepare(
            'SELECT c.title, c.instructor_id, i.user_id AS instructor_user_id
             FROM courses c
             INNER JOIN instructors i ON i.id = c.instructor_id
             WHERE c.id = :id
             LIMIT 1'
        );
        $c->execute(['id' => $courseId]);
        $course = $c->fetch(PDO::FETCH_ASSOC);
        if ($course === false) {
            return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
        }
        if ((int) ($course['instructor_user_id'] ?? 0) !== $teacherUserId) {
            return ['ok' => false, 'error' => 'Bu kurs seçilen öğretmene ait değil.'];
        }
        $courseTitle = (string) ($course['title'] ?? '');
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        $title = 'Öğretmen ödemesi' . ($courseTitle !== '' ? ' · ' . $courseTitle : '');
    }

    $res = admin_create_accounting_entry([
        'category' => 'teacher_payout',
        'title' => $title,
        'amount' => $amount,
        'status' => (string) ($data['status'] ?? 'completed'),
        'party_user_id' => $teacherUserId,
        'course_id' => $courseId,
        'method' => (string) ($data['method'] ?? 'havale'),
        'entry_date' => (string) ($data['entry_date'] ?? date('Y-m-d')),
        'paid_at' => (string) ($data['paid_at'] ?? date('Y-m-d H:i:s')),
        'reference' => (string) ($data['reference'] ?? ''),
        'note' => (string) ($data['note'] ?? ''),
    ]);
    if ($res['ok']) {
        $res['amount'] = $amount;
    }

    return $res;
}

/**
 * Öğretmen satırlarını eğitmen altında kurs listesi olarak gruplar.
 * Bir eğitmen birden fazla kursa farklı birim ücretle bağlı olabilir.
 *
 * @param list<array<string,mixed>> $rows
 * @return list<array<string,mixed>>
 */
function admin_teacher_payroll_grouped(array $rows): array
{
    $groups = [];
    foreach ($rows as $row) {
        $key = (int) ($row['instructor_id'] ?? 0);
        if ($key < 1) {
            $key = 0 - (int) ($row['course_id'] ?? 0);
        }
        if (!isset($groups[$key])) {
            $groups[$key] = [
                'instructor_id' => (int) ($row['instructor_id'] ?? 0),
                'instructor_name' => (string) ($row['instructor_name'] ?? ''),
                'teacher_user_id' => (int) ($row['teacher_user_id'] ?? 0),
                'teacher_email' => (string) ($row['teacher_email'] ?? ''),
                'courses' => [],
                'course_count' => 0,
                'accrued' => 0,
                'paid_amount' => 0,
                'pending_amount' => 0,
                'balance' => 0,
                'lesson_units' => 0,
                'sessions_taught' => 0,
                'students_count' => 0,
            ];
        }
        $groups[$key]['courses'][] = $row;
        $groups[$key]['course_count'] += 1;
        $groups[$key]['accrued'] += (int) ($row['accrued'] ?? 0);
        $groups[$key]['paid_amount'] += (int) ($row['paid_amount'] ?? 0);
        $groups[$key]['pending_amount'] += (int) ($row['pending_amount'] ?? 0);
        $groups[$key]['balance'] += (int) ($row['balance'] ?? 0);
        $groups[$key]['lesson_units'] += (int) ($row['lesson_units'] ?? 0);
        $groups[$key]['sessions_taught'] += (int) ($row['sessions_taught'] ?? 0);
        $groups[$key]['students_count'] += (int) ($row['students_count'] ?? 0);
    }

    return array_values($groups);
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function admin_create_accounting_entry(array $data): array
{
    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı yok.'];
    }

    $categories = array_keys(admin_accounting_category_labels());
    $statuses = array_keys(admin_accounting_status_labels());
    $methods = array_keys(admin_accounting_method_labels());

    $category = (string) ($data['category'] ?? '');
    if (!in_array($category, $categories, true)) {
        return ['ok' => false, 'error' => 'Kategori seçin.'];
    }

    $entryType = in_array($category, ['student_fee', 'other_income'], true) ? 'income' : 'expense';
    if (isset($data['entry_type']) && in_array((string) $data['entry_type'], ['income', 'expense'], true)) {
        $entryType = (string) $data['entry_type'];
    }
    // Kategori tipini zorla tutarlı tut
    if (in_array($category, ['student_fee', 'other_income'], true)) {
        $entryType = 'income';
    } elseif (in_array($category, ['teacher_payout', 'support_payout', 'other_expense'], true)) {
        $entryType = 'expense';
    }

    $amount = max(0, (int) ($data['amount'] ?? 0));
    if ($amount < 1) {
        return ['ok' => false, 'error' => 'Tutar 0’dan büyük olmalı.'];
    }

    $status = (string) ($data['status'] ?? 'completed');
    if (!in_array($status, $statuses, true)) {
        $status = 'completed';
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        $title = admin_accounting_category_labels()[$category] ?? 'Kayıt';
    }

    $partyId = (int) ($data['party_user_id'] ?? 0);
    if ($partyId < 1) {
        $partyId = null;
    } else {
        $expectedRole = match ($category) {
            'student_fee' => 'student',
            'teacher_payout' => 'teacher',
            'support_payout' => 'support',
            default => null,
        };
        if ($expectedRole !== null) {
            $u = db()->prepare('SELECT id FROM users WHERE id = :id AND role = :role LIMIT 1');
            $u->execute(['id' => $partyId, 'role' => $expectedRole]);
            if (!$u->fetch()) {
                return ['ok' => false, 'error' => 'Seçilen kişi bu kategori için uygun değil.'];
            }
        }
    }

    $courseId = (int) ($data['course_id'] ?? 0);
    if ($courseId < 1) {
        $courseId = null;
    }

    $method = trim((string) ($data['method'] ?? ''));
    if ($method !== '' && !in_array($method, $methods, true)) {
        $method = 'diger';
    }
    if ($method === '') {
        $method = null;
    }

    $entryDate = trim((string) ($data['entry_date'] ?? ''));
    if ($entryDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $entryDate)) {
        $entryDate = date('Y-m-d');
    }

    $paidAt = trim((string) ($data['paid_at'] ?? ''));
    if ($status === 'completed' && $paidAt === '') {
        $paidAt = date('Y-m-d H:i:s');
    }
    if ($status !== 'completed') {
        $paidAt = '';
    }

    $reference = trim((string) ($data['reference'] ?? ''));
    $note = trim((string) ($data['note'] ?? ''));
    $paymentId = (int) ($data['payment_id'] ?? 0);
    if ($paymentId < 1) {
        $paymentId = null;
    }

    $createdBy = (int) (auth_user()['id'] ?? 0);
    if ($createdBy < 1) {
        $createdBy = null;
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO accounting_entries
             (entry_type, category, amount, currency, status, title, party_user_id, course_id, payment_id,
              method, reference, note, entry_date, paid_at, created_by)
             VALUES
             (:entry_type, :category, :amount, "TRY", :status, :title, :party_user_id, :course_id, :payment_id,
              :method, :reference, :note, :entry_date, :paid_at, :created_by)'
        );
        $stmt->execute([
            'entry_type' => $entryType,
            'category' => $category,
            'amount' => $amount,
            'status' => $status,
            'title' => $title,
            'party_user_id' => $partyId,
            'course_id' => $courseId,
            'payment_id' => $paymentId,
            'method' => $method,
            'reference' => $reference !== '' ? $reference : null,
            'note' => $note !== '' ? $note : null,
            'entry_date' => $entryDate,
            'paid_at' => $paidAt !== '' ? str_replace('T', ' ', $paidAt) : null,
            'created_by' => $createdBy,
        ]);

        return ['ok' => true, 'id' => (int) db()->lastInsertId()];
    } catch (Throwable $e) {
        error_log('TimeToLearn accounting create: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Kayıt eklenemedi. accounting_entries tablosu kurulu mu?'];
    }
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_update_accounting_entry(int $entryId, array $data): array
{
    if (!db_available() || $entryId < 1) {
        return ['ok' => false, 'error' => 'Geçersiz kayıt.'];
    }

    $check = db()->prepare('SELECT id, payment_id FROM accounting_entries WHERE id = :id LIMIT 1');
    $check->execute(['id' => $entryId]);
    $existing = $check->fetch();
    if (!$existing) {
        return ['ok' => false, 'error' => 'Kayıt bulunamadı.'];
    }

    $statuses = array_keys(admin_accounting_status_labels());
    $methods = array_keys(admin_accounting_method_labels());
    $status = (string) ($data['status'] ?? 'completed');
    if (!in_array($status, $statuses, true)) {
        return ['ok' => false, 'error' => 'Geçersiz durum.'];
    }

    $amount = max(0, (int) ($data['amount'] ?? 0));
    if ($amount < 1) {
        return ['ok' => false, 'error' => 'Tutar 0’dan büyük olmalı.'];
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        return ['ok' => false, 'error' => 'Başlık gerekli.'];
    }

    $method = trim((string) ($data['method'] ?? ''));
    if ($method !== '' && !in_array($method, $methods, true)) {
        $method = 'diger';
    }
    if ($method === '') {
        $method = null;
    }

    $entryDate = trim((string) ($data['entry_date'] ?? ''));
    if ($entryDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $entryDate)) {
        $entryDate = date('Y-m-d');
    }

    $paidAt = trim((string) ($data['paid_at'] ?? ''));
    if ($status === 'completed' && $paidAt === '') {
        $paidAt = date('Y-m-d H:i:s');
    }
    if ($status !== 'completed') {
        $paidAt = '';
    }

    $reference = trim((string) ($data['reference'] ?? ''));
    $note = trim((string) ($data['note'] ?? ''));

    try {
        $stmt = db()->prepare(
            'UPDATE accounting_entries SET
                amount = :amount,
                status = :status,
                title = :title,
                method = :method,
                reference = :reference,
                note = :note,
                entry_date = :entry_date,
                paid_at = :paid_at
             WHERE id = :id'
        );
        $stmt->execute([
            'amount' => $amount,
            'status' => $status,
            'title' => $title,
            'method' => $method,
            'reference' => $reference !== '' ? $reference : null,
            'note' => $note !== '' ? $note : null,
            'entry_date' => $entryDate,
            'paid_at' => $paidAt !== '' ? str_replace('T', ' ', $paidAt) : null,
            'id' => $entryId,
        ]);

        $linkedPaymentId = (int) ($existing['payment_id'] ?? 0);
        if ($linkedPaymentId > 0) {
            if ($status === 'completed') {
                $mark = admin_mark_payment_received($linkedPaymentId);
                if (!$mark['ok']) {
                    return ['ok' => false, 'error' => $mark['error'] ?? 'Ödeme onaylanamadı.'];
                }
            } elseif ($status === 'cancelled') {
                admin_cancel_checkout_payment($linkedPaymentId);
            }
        }

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Güncellenemedi.'];
    }
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_delete_accounting_entry(int $entryId): array
{
    if (!db_available() || $entryId < 1) {
        return ['ok' => false, 'error' => 'Geçersiz kayıt.'];
    }

    try {
        $stmt = db()->prepare('DELETE FROM accounting_entries WHERE id = :id');
        $stmt->execute(['id' => $entryId]);
        if ($stmt->rowCount() < 1) {
            return ['ok' => false, 'error' => 'Kayıt bulunamadı.'];
        }

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Silinemedi.'];
    }
}

/**
 * Öğrenci ödemesini muhasebe defterine yansıt (pending / paid / partial).
 */
function admin_sync_payment_to_accounting(int $paymentId): void
{
    if (!db_available() || $paymentId < 1) {
        return;
    }

    try {
        $stmt = db()->prepare(
            'SELECT p.*, u.name AS student_name, c.title AS course_title
             FROM payments p
             INNER JOIN users u ON u.id = p.user_id
             LEFT JOIN courses c ON c.id = p.course_id
             WHERE p.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $paymentId]);
        $p = $stmt->fetch();
        if (!$p) {
            return;
        }

        $status = (string) ($p['status'] ?? '');
        $existing = db()->prepare('SELECT id FROM accounting_entries WHERE payment_id = :pid LIMIT 1');
        $existing->execute(['pid' => $paymentId]);
        $row = $existing->fetch();

        if (!in_array($status, ['pending', 'paid', 'partial'], true)) {
            if ($row) {
                $del = db()->prepare('DELETE FROM accounting_entries WHERE payment_id = :pid');
                $del->execute(['pid' => $paymentId]);
            }

            return;
        }

        $accStatus = $status === 'paid' ? 'completed' : 'pending';
        $title = 'Kurs ödemesi';
        if (!empty($p['course_title'])) {
            $title .= ' · ' . (string) $p['course_title'];
        }

        $entryDate = !empty($p['paid_at'])
            ? date('Y-m-d', strtotime((string) $p['paid_at']))
            : date('Y-m-d', strtotime((string) ($p['created_at'] ?? 'now')));

        if ($row) {
            $upd = db()->prepare(
                'UPDATE accounting_entries SET
                    amount = :amount,
                    status = :status,
                    title = :title,
                    method = :method,
                    reference = :reference,
                    note = :note,
                    entry_date = :entry_date,
                    paid_at = :paid_at,
                    party_user_id = :party,
                    course_id = :course
                 WHERE payment_id = :pid'
            );
            $upd->execute([
                'amount' => (int) ($p['amount'] ?? 0),
                'status' => $accStatus,
                'title' => $title,
                'method' => $p['method'] ?? null,
                'reference' => $p['reference'] ?? null,
                'note' => $p['note'] ?? null,
                'entry_date' => $entryDate,
                'paid_at' => $p['paid_at'] ?? null,
                'party' => (int) $p['user_id'],
                'course' => !empty($p['course_id']) ? (int) $p['course_id'] : null,
                'pid' => $paymentId,
            ]);
        } else {
            admin_create_accounting_entry([
                'category' => 'student_fee',
                'entry_type' => 'income',
                'amount' => (int) ($p['amount'] ?? 0),
                'status' => $accStatus,
                'title' => $title,
                'party_user_id' => (int) $p['user_id'],
                'course_id' => (int) ($p['course_id'] ?? 0),
                'payment_id' => $paymentId,
                'method' => (string) ($p['method'] ?? ''),
                'reference' => (string) ($p['reference'] ?? ''),
                'note' => (string) ($p['note'] ?? ''),
                'entry_date' => $entryDate,
                'paid_at' => (string) ($p['paid_at'] ?? ''),
            ]);
        }
    } catch (Throwable $e) {
        error_log('TimeToLearn payment→accounting sync: ' . $e->getMessage());
    }
}

/**
 * Site ödeme formundan bekleyen ödeme + muhasebe kaydı oluşturur (kurs henüz açılmaz).
 *
 * @param array{
 *   name:string,email:string,phone?:string,tc?:string,
 *   course_id:int,amount:int,method:string,note?:string,reference?:string
 * } $data
 * @return array{ok:bool,error?:string,payment_id?:int,user_id?:int}
 */
function checkout_create_pending_payment(array $data): array
{
    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı bağlantısı yok.'];
    }

    $name = trim((string) ($data['name'] ?? ''));
    $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
    $phone = trim((string) ($data['phone'] ?? ''));
    $tc = preg_replace('/\D+/', '', (string) ($data['tc'] ?? '')) ?? '';
    $courseId = (int) ($data['course_id'] ?? 0);
    $amount = max(0, (int) ($data['amount'] ?? 0));
    $method = trim((string) ($data['method'] ?? 'diger'));
    $note = trim((string) ($data['note'] ?? ''));
    $reference = trim((string) ($data['reference'] ?? ''));
    $couponId = (int) ($data['coupon_id'] ?? 0);
    $couponCode = coupon_normalize_code((string) ($data['coupon_code'] ?? ''));
    $discountAmount = max(0, (int) ($data['discount_amount'] ?? 0));
    $originalAmount = isset($data['original_amount'])
        ? max(0, (int) $data['original_amount'])
        : $amount;
    $city = user_normalize_city((string) ($data['city'] ?? ''));

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Ad soyad ve geçerli e-posta gerekli.'];
    }
    if ($courseId < 1 || admin_course_by_id($courseId) === null) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }
    if ($amount < 0) {
        return ['ok' => false, 'error' => 'Geçersiz tutar.'];
    }

    $methods = array_keys(admin_payment_method_labels());
    if (!in_array($method, $methods, true)) {
        $method = 'diger';
    }

    $userId = 0;
    if (auth_is('student')) {
        $userId = (int) (auth_user()['id'] ?? 0);
    }

    if ($userId < 1) {
        $existing = auth_find_by_email($email);
        if ($existing !== null) {
            if (($existing['role'] ?? '') !== 'student') {
                return ['ok' => false, 'error' => 'Bu e-posta öğrenci hesabı değil. Giriş yaparak ödeme yapın.'];
            }
            $userId = (int) $existing['id'];
        } else {
            $password = bin2hex(random_bytes(4)) . 'Aa1';
            $created = admin_create_student([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'phone' => $phone,
                'tc_kimlik' => $tc,
                'status' => 'pending',
            ]);
            if (!$created['ok']) {
                return ['ok' => false, 'error' => $created['error'] ?? 'Öğrenci hesabı oluşturulamadı.'];
            }
            $userId = (int) ($created['id'] ?? 0);
        }
    }

    if ($userId < 1) {
        return ['ok' => false, 'error' => 'Öğrenci bulunamadı.'];
    }

    if ($city !== '') {
        user_set_city($userId, $city);
    }

    // Profil bilgilerini güncelle
    try {
        $upd = db()->prepare(
            'UPDATE users SET
                name = :name,
                phone = COALESCE(NULLIF(:phone, ""), phone),
                tc_kimlik = COALESCE(NULLIF(:tc, ""), tc_kimlik)
             WHERE id = :id AND role = "student"'
        );
        $upd->execute([
            'name' => $name,
            'phone' => $phone,
            'tc' => strlen($tc) === 11 ? $tc : '',
            'id' => $userId,
        ]);
    } catch (Throwable $e) {
        // ignore profile update
    }

    $enrolled = db()->prepare(
        'SELECT id, status FROM enrollments
         WHERE user_id = :uid AND course_id = :cid AND status IN ("active","completed","pending")
         LIMIT 1'
    );
    $enrolled->execute(['uid' => $userId, 'cid' => $courseId]);
    $enRow = $enrolled->fetch();
    if ($enRow && in_array((string) ($enRow['status'] ?? ''), ['active', 'completed'], true)) {
        return ['ok' => false, 'error' => 'Bu kursa zaten kayıtlısınız.'];
    }

    $pendingDup = db()->prepare(
        'SELECT id FROM payments
         WHERE user_id = :uid AND course_id = :cid AND status = "pending"
         ORDER BY id DESC LIMIT 1'
    );
    $pendingDup->execute(['uid' => $userId, 'cid' => $courseId]);
    $dup = $pendingDup->fetch();
    if ($dup) {
        return [
            'ok' => true,
            'payment_id' => (int) $dup['id'],
            'user_id' => $userId,
            'duplicate' => true,
        ];
    }

    $methodLabels = admin_payment_method_labels();
    $autoNote = 'Site ödemesi · ' . ($methodLabels[$method] ?? $method);
    if ($couponCode !== '' && $discountAmount > 0) {
        $autoNote .= ' · Kupon ' . $couponCode . ' (−' . format_price_try($discountAmount) . ')';
    }
    if ($note !== '') {
        $autoNote .= ' · ' . $note;
    }

    $res = admin_create_payment($userId, [
        'course_id' => $courseId,
        'amount' => $amount,
        'status' => 'pending',
        'method' => $method,
        'reference' => $reference,
        'note' => $autoNote,
        'due_at' => date('Y-m-d', strtotime('+7 days')),
        'coupon_id' => $couponId > 0 ? $couponId : null,
        'coupon_code' => $couponCode,
        'discount_amount' => $discountAmount,
        'original_amount' => $originalAmount,
    ]);

    if (!$res['ok']) {
        return ['ok' => false, 'error' => $res['error'] ?? 'Ödeme kaydı oluşturulamadı.'];
    }

    $course = admin_course_by_id($courseId);
    $courseTitle = (string) ($course['title'] ?? 'Kurs');
    notify_role(
        'admin',
        'Yeni ödeme talebi',
        $name . ' · ' . $courseTitle,
        notifications_panel_link('admin', 'panel/muhasebe'),
        'payment'
    );

    return [
        'ok' => true,
        'payment_id' => (int) ($res['id'] ?? 0),
        'user_id' => $userId,
    ];
}

/**
 * Muhasebede ödeme alındı: payments=paid, muhasebe tamamlandı, öğrenci kursa alınır.
 *
 * @return array{ok:bool,error?:string}
 */
function admin_mark_payment_received(int $paymentId): array
{
    if (!db_available() || $paymentId < 1) {
        return ['ok' => false, 'error' => 'Ödeme bulunamadı.'];
    }

    $stmt = db()->prepare('SELECT * FROM payments WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $paymentId]);
    $payment = $stmt->fetch();
    if (!$payment) {
        return ['ok' => false, 'error' => 'Ödeme bulunamadı.'];
    }

    $userId = (int) ($payment['user_id'] ?? 0);
    $courseId = (int) ($payment['course_id'] ?? 0);
    if ($userId < 1 || $courseId < 1) {
        return ['ok' => false, 'error' => 'Ödeme kaydında öğrenci veya kurs eksik.'];
    }

    try {
        $wasPaid = (string) ($payment['status'] ?? '') === 'paid';
        if (!$wasPaid) {
            $upd = db()->prepare(
                'UPDATE payments SET status = "paid", paid_at = COALESCE(paid_at, NOW()) WHERE id = :id'
            );
            $upd->execute(['id' => $paymentId]);
        }

        admin_sync_payment_to_accounting($paymentId);

        if (!$wasPaid) {
            $couponId = (int) ($payment['coupon_id'] ?? 0);
            if ($couponId > 0) {
                coupon_increment_usage($couponId);
            }
        }

        // Ödeme onaylandı → bekleyen hesabı aktifleştir (yeni site kaydı)
        db()->prepare(
            'UPDATE users SET status = "active" WHERE id = :id AND role = "student" AND status = "pending"'
        )->execute(['id' => $userId]);

        $enroll = admin_enroll_student($userId, $courseId, 'active');
        if (!$enroll['ok']) {
            return ['ok' => false, 'error' => $enroll['error'] ?? 'Kurs kaydı açılamadı.'];
        }

        $enStmt = db()->prepare(
            'SELECT id FROM enrollments WHERE user_id = :uid AND course_id = :cid LIMIT 1'
        );
        $enStmt->execute(['uid' => $userId, 'cid' => $courseId]);
        $enId = (int) ($enStmt->fetchColumn() ?: 0);
        if ($enId > 0) {
            db()->prepare('UPDATE payments SET enrollment_id = :eid WHERE id = :id')
                ->execute(['eid' => $enId, 'id' => $paymentId]);
        }

        $course = admin_course_by_id($courseId);
        notify_user(
            $userId,
            'Ödemeniz onaylandı',
            (string) ($course['title'] ?? 'Kurs') . ' kaydınız aktifleştirildi.',
            notifications_panel_link('student', 'kurslar'),
            'payment'
        );

        return ['ok' => true];
    } catch (Throwable $e) {
        error_log('TimeToLearn mark payment received: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Ödeme onaylanamadı.'];
    }
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_cancel_checkout_payment(int $paymentId): array
{
    if (!db_available() || $paymentId < 1) {
        return ['ok' => false, 'error' => 'Ödeme bulunamadı.'];
    }

    $stmt = db()->prepare('SELECT id, user_id, status FROM payments WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $paymentId]);
    $payment = $stmt->fetch();
    if (!$payment) {
        return ['ok' => false, 'error' => 'Ödeme bulunamadı.'];
    }

    try {
        db()->prepare(
            'UPDATE payments SET status = "cancelled", paid_at = NULL WHERE id = :id'
        )->execute(['id' => $paymentId]);
        admin_sync_payment_to_accounting($paymentId);

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'İptal edilemedi.'];
    }
}

/**
 * @return array{flash:string,flashType:string}
 */
function admin_handle_accounting_post(): array
{
    $out = ['flash' => '', 'flashType' => 'success'];

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }

    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error'];
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create_entry') {
        $payload = $_POST;
        $kind = trim((string) ($payload['expense_kind'] ?? ''));
        $kinds = admin_accounting_other_expense_kinds();
        if (($payload['category'] ?? '') === 'other_expense' && isset($kinds[$kind])) {
            if (trim((string) ($payload['title'] ?? '')) === '') {
                $payload['title'] = $kinds[$kind];
            }
            if (trim((string) ($payload['reference'] ?? '')) === '') {
                $payload['reference'] = $kind;
            }
        }
        $res = admin_create_accounting_entry($payload);
        $out['flash'] = $res['ok'] ? 'Kayıt eklendi.' : ($res['error'] ?? 'Eklenemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'update_entry') {
        $res = admin_update_accounting_entry((int) ($_POST['entry_id'] ?? 0), $_POST);
        $out['flash'] = $res['ok'] ? 'Kayıt güncellendi.' : ($res['error'] ?? 'Güncellenemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'confirm_payment') {
        $entryId = (int) ($_POST['entry_id'] ?? 0);
        $entry = db_available() && $entryId > 0
            ? db()->prepare('SELECT payment_id FROM accounting_entries WHERE id = :id LIMIT 1')
            : null;
        $paymentId = 0;
        if ($entry) {
            $entry->execute(['id' => $entryId]);
            $paymentId = (int) ($entry->fetchColumn() ?: 0);
        }
        if ($paymentId < 1) {
            $paymentId = (int) ($_POST['payment_id'] ?? 0);
        }
        $res = admin_mark_payment_received($paymentId);
        $out['flash'] = $res['ok']
            ? 'Ödeme alındı olarak işaretlendi. Öğrenci kursa kaydedildi.'
            : ($res['error'] ?? 'Onaylanamadı.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'delete_entry') {
        $res = admin_delete_accounting_entry((int) ($_POST['entry_id'] ?? 0));
        $out['flash'] = $res['ok'] ? 'Kayıt silindi.' : ($res['error'] ?? 'Silinemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'set_teacher_rate') {
        $res = admin_set_course_teacher_lesson_rate(
            (int) ($_POST['course_id'] ?? 0),
            (string) ($_POST['teacher_lesson_rate'] ?? '')
        );
        $out['flash'] = $res['ok'] ? 'Kurs birim ücreti kaydedildi.' : ($res['error'] ?? 'Kaydedilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'pay_teacher') {
        $res = admin_pay_teacher_for_course($_POST);
        $out['flash'] = $res['ok']
            ? ('Öğretmen ödemesi kaydedildi' . (!empty($res['amount']) ? ': ' . format_price_try((int) $res['amount']) : '.'))
            : ($res['error'] ?? 'Ödeme kaydedilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    }

    return $out;
}

/** @return list<array<string, mixed>> */
function admin_teacher_courses(int $instructorId): array
{
    if (!db_available() || $instructorId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT c.id, c.title, c.slug, c.is_published, c.students_count, c.level
         FROM courses c
         WHERE c.instructor_id = :iid
         ORDER BY c.title ASC'
    );
    $stmt->execute(['iid' => $instructorId]);

    return $stmt->fetchAll() ?: [];
}

function admin_slugify(string $text): string
{
    $map = [
        'ş' => 's', 'Ş' => 's', 'ı' => 'i', 'İ' => 'i', 'ğ' => 'g', 'Ğ' => 'g',
        'ü' => 'u', 'Ü' => 'u', 'ö' => 'o', 'Ö' => 'o', 'ç' => 'c', 'Ç' => 'c',
    ];
    $text = strtr(mb_strtolower(trim($text), 'UTF-8'), $map);
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text) ?? '';
    $text = trim($text, '-');

    return $text !== '' ? $text : 'kullanici';
}

function admin_unique_instructor_slug(string $base, ?int $ignoreInstructorId = null): string
{
    $slug = admin_slugify($base);
    $n = 0;
    while (true) {
        $candidate = $n === 0 ? $slug : $slug . '-' . $n;
        $sql = 'SELECT id FROM instructors WHERE slug = :slug';
        $params = ['slug' => $candidate];
        if ($ignoreInstructorId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreInstructorId;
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
 * @return array{ok:bool,error?:string}
 */
function admin_email_available(string $email, ?int $ignoreUserId = null): array
{
    $email = mb_strtolower(trim($email));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Geçerli bir e-posta girin.'];
    }

    $sql = 'SELECT id FROM users WHERE LOWER(email) = :email';
    $params = ['email' => $email];
    if ($ignoreUserId !== null) {
        $sql .= ' AND id <> :id';
        $params['id'] = $ignoreUserId;
    }
    $sql .= ' LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    if ($stmt->fetch()) {
        return ['ok' => false, 'error' => 'Bu e-posta zaten kayıtlı.'];
    }

    return ['ok' => true];
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function admin_create_student(array $data): array
{
    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı yok.'];
    }

    $name = trim((string) ($data['name'] ?? ''));
    $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
    $password = (string) ($data['password'] ?? '');
    $phone = trim((string) ($data['phone'] ?? '')) ?: null;
    $tc = preg_replace('/\D+/', '', (string) ($data['tc_kimlik'] ?? '')) ?: null;
    $status = (string) ($data['status'] ?? 'active');

    if ($name === '') {
        return ['ok' => false, 'error' => 'Ad soyad gerekli.'];
    }
    $emailCheck = admin_email_available($email);
    if (!$emailCheck['ok']) {
        return $emailCheck;
    }
    $minLen = function_exists('security_password_min_length') ? security_password_min_length() : 8;
    if (strlen($password) < $minLen) {
        return ['ok' => false, 'error' => 'Şifre en az ' . $minLen . ' karakter olmalı.'];
    }
    if ($tc !== null && strlen($tc) !== 11) {
        return ['ok' => false, 'error' => 'T.C. kimlik no 11 haneli olmalı.'];
    }
    if (!in_array($status, ['pending', 'active', 'inactive', 'banned'], true)) {
        $status = 'active';
    }

    $stmt = db()->prepare(
        'INSERT INTO users (name, email, phone, tc_kimlik, password_hash, password_hint, role, status, email_verified_at)
         VALUES (:name, :email, :phone, :tc, :hash, :vault, "student", :status, NOW())'
    );
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'tc' => $tc,
        'hash' => password_hash($password, PASSWORD_DEFAULT),
        'vault' => security_password_vault_seal($password),
        'status' => $status,
    ]);

    return ['ok' => true, 'id' => (int) db()->lastInsertId()];
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_update_student(int $userId, array $data): array
{
    $user = admin_user_by_id($userId, 'student');
    if ($user === null) {
        return ['ok' => false, 'error' => 'Öğrenci bulunamadı.'];
    }

    $name = trim((string) ($data['name'] ?? ''));
    $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
    $phone = trim((string) ($data['phone'] ?? '')) ?: null;
    $tc = preg_replace('/\D+/', '', (string) ($data['tc_kimlik'] ?? '')) ?: null;
    $status = (string) ($data['status'] ?? $user['status']);

    if ($name === '') {
        return ['ok' => false, 'error' => 'Ad soyad gerekli.'];
    }
    $emailCheck = admin_email_available($email, $userId);
    if (!$emailCheck['ok']) {
        return $emailCheck;
    }
    if ($tc !== null && strlen($tc) !== 11) {
        return ['ok' => false, 'error' => 'T.C. kimlik no 11 haneli olmalı.'];
    }
    if (!in_array($status, ['pending', 'active', 'inactive', 'banned'], true)) {
        return ['ok' => false, 'error' => 'Geçersiz durum.'];
    }

    $stmt = db()->prepare(
        'UPDATE users
         SET name = :name, email = :email, phone = :phone, tc_kimlik = :tc, status = :status
         WHERE id = :id AND role = "student"'
    );
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'tc' => $tc,
        'status' => $status,
        'id' => $userId,
    ]);

    return ['ok' => true];
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function admin_create_teacher(array $data): array
{
    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı yok.'];
    }

    $name = trim((string) ($data['name'] ?? ''));
    $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
    $password = (string) ($data['password'] ?? '');
    $phone = trim((string) ($data['phone'] ?? '')) ?: null;
    $status = (string) ($data['status'] ?? 'active');
    $specialty = trim((string) ($data['specialty'] ?? '')) ?: 'Genel';
    $bio = trim((string) ($data['bio'] ?? '')) ?: null;
    $experience = trim((string) ($data['experience'] ?? '')) ?: null;
    $initials = trim((string) ($data['initials'] ?? ''));
    if ($initials === '') {
        $parts = preg_split('/\s+/', $name) ?: [];
        $initials = mb_strtoupper(mb_substr($parts[0] ?? 'T', 0, 1) . mb_substr($parts[1] ?? 'T', 0, 1));
    }
    $image = trim((string) ($data['image'] ?? '')) ?: null;
    $rating = (float) ($data['rating'] ?? 5);
    if ($rating < 0) {
        $rating = 0;
    }
    if ($rating > 5) {
        $rating = 5;
    }
    $color = max(1, min(6, (int) ($data['color'] ?? 1)));

    if ($name === '') {
        return ['ok' => false, 'error' => 'Ad soyad gerekli.'];
    }
    $emailCheck = admin_email_available($email);
    if (!$emailCheck['ok']) {
        return $emailCheck;
    }
    $minLen = function_exists('security_password_min_length') ? security_password_min_length() : 8;
    if (strlen($password) < $minLen) {
        return ['ok' => false, 'error' => 'Şifre en az ' . $minLen . ' karakter olmalı.'];
    }
    if (!in_array($status, ['active', 'inactive', 'banned'], true)) {
        $status = 'active';
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, phone, password_hash, password_hint, role, status, email_verified_at)
             VALUES (:name, :email, :phone, :hash, :vault, "teacher", :status, NOW())'
        );
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'vault' => security_password_vault_seal($password),
            'status' => $status,
        ]);
        $userId = (int) $pdo->lastInsertId();
        $slug = admin_unique_instructor_slug($name);

        $ins = $pdo->prepare(
            'INSERT INTO instructors
                (user_id, slug, name, specialty, bio, experience, rating, initials, color, image, is_active)
             VALUES
                (:uid, :slug, :name, :specialty, :bio, :experience, :rating, :initials, :color, :image, :active)'
        );
        $ins->execute([
            'uid' => $userId,
            'slug' => $slug,
            'name' => $name,
            'specialty' => $specialty,
            'bio' => $bio,
            'experience' => $experience,
            'rating' => $rating,
            'initials' => mb_substr($initials, 0, 4),
            'color' => $color,
            'image' => $image,
            'active' => $status === 'active' ? 1 : 0,
        ]);
        $pdo->commit();

        return ['ok' => true, 'id' => $userId];
    } catch (Throwable $e) {
        $pdo->rollBack();

        return ['ok' => false, 'error' => 'Öğretmen oluşturulamadı.'];
    }
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_update_teacher(int $userId, array $data): array
{
    $teacher = admin_teacher_by_id($userId);
    if ($teacher === null) {
        return ['ok' => false, 'error' => 'Öğretmen bulunamadı.'];
    }

    $name = trim((string) ($data['name'] ?? ''));
    $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
    $phone = trim((string) ($data['phone'] ?? '')) ?: null;
    $status = (string) ($data['status'] ?? $teacher['status']);
    $specialty = trim((string) ($data['specialty'] ?? '')) ?: 'Genel';
    $bio = trim((string) ($data['bio'] ?? '')) ?: null;
    $experience = trim((string) ($data['experience'] ?? '')) ?: null;
    $initials = trim((string) ($data['initials'] ?? '')) ?: null;
    $image = trim((string) ($data['image'] ?? '')) ?: null;
    $rating = (float) ($data['rating'] ?? ($teacher['rating'] ?? 5));
    if ($rating < 0) {
        $rating = 0;
    }
    if ($rating > 5) {
        $rating = 5;
    }
    $color = max(1, min(6, (int) ($data['color'] ?? ($teacher['color'] ?? 1))));

    if ($name === '') {
        return ['ok' => false, 'error' => 'Ad soyad gerekli.'];
    }
    $emailCheck = admin_email_available($email, $userId);
    if (!$emailCheck['ok']) {
        return $emailCheck;
    }
    if (!in_array($status, ['active', 'inactive', 'banned'], true)) {
        return ['ok' => false, 'error' => 'Geçersiz durum.'];
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'UPDATE users
             SET name = :name, email = :email, phone = :phone, status = :status
             WHERE id = :id AND role = "teacher"'
        );
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'status' => $status,
            'id' => $userId,
        ]);

        $instructorId = (int) ($teacher['instructor_id'] ?? 0);
        if ($instructorId > 0) {
            $upd = $pdo->prepare(
                'UPDATE instructors
                 SET name = :name, specialty = :specialty, bio = :bio, experience = :experience,
                     rating = :rating, initials = COALESCE(:initials, initials), color = :color,
                     image = :image, is_active = :active
                 WHERE id = :id'
            );
            $upd->execute([
                'name' => $name,
                'specialty' => $specialty,
                'bio' => $bio,
                'experience' => $experience,
                'rating' => $rating,
                'initials' => $initials !== null && $initials !== '' ? mb_substr($initials, 0, 4) : null,
                'color' => $color,
                'image' => $image,
                'active' => $status === 'active' ? 1 : 0,
                'id' => $instructorId,
            ]);
        } else {
            $slug = admin_unique_instructor_slug($name);
            $ins = $pdo->prepare(
                'INSERT INTO instructors
                    (user_id, slug, name, specialty, bio, experience, rating, initials, color, image, is_active)
                 VALUES
                    (:uid, :slug, :name, :specialty, :bio, :experience, :rating, :initials, :color, :image, :active)'
            );
            $parts = preg_split('/\s+/', $name) ?: [];
            $autoInit = mb_strtoupper(mb_substr($parts[0] ?? 'T', 0, 1) . mb_substr($parts[1] ?? 'T', 0, 1));
            $ins->execute([
                'uid' => $userId,
                'slug' => $slug,
                'name' => $name,
                'specialty' => $specialty,
                'bio' => $bio,
                'experience' => $experience,
                'rating' => $rating,
                'initials' => mb_substr($initials ?: $autoInit, 0, 4),
                'color' => $color,
                'image' => $image,
                'active' => $status === 'active' ? 1 : 0,
            ]);
        }

        $pdo->commit();

        return ['ok' => true];
    } catch (Throwable $e) {
        $pdo->rollBack();

        return ['ok' => false, 'error' => 'Güncellenemedi.'];
    }
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_set_user_password(int $userId, string $password, string $role): array
{
    if (!db_available() || $userId < 1) {
        return ['ok' => false, 'error' => 'Kullanıcı bulunamadı.'];
    }
    if (!in_array($role, ['student', 'teacher', 'support'], true)) {
        return ['ok' => false, 'error' => 'Geçersiz rol.'];
    }
    if (strlen($password) < (function_exists('security_password_min_length') ? security_password_min_length() : 8)) {
        return ['ok' => false, 'error' => 'Şifre en az ' . (function_exists('security_password_min_length') ? security_password_min_length() : 8) . ' karakter olmalı.'];
    }

    $user = admin_user_by_id($userId, $role);
    if ($user === null) {
        return ['ok' => false, 'error' => 'Kullanıcı bulunamadı.'];
    }

    $vault = security_password_vault_seal($password);

    $stmt = db()->prepare(
        'UPDATE users SET password_hash = :hash, password_hint = :vault WHERE id = :id AND role = :role'
    );
    $stmt->execute([
        'hash' => password_hash($password, PASSWORD_DEFAULT),
        'vault' => $vault,
        'id' => $userId,
        'role' => $role,
    ]);

    return ['ok' => true];
}

/**
 * Yönetici kendi şifresini doğrular; başarılıysa hedef kullanıcının kasadaki şifresini döner.
 *
 * @return array{ok:bool,password?:string,error?:string}
 */
function admin_reveal_user_password(int $userId, string $role, string $adminPassword): array
{
    if (!security_password_vault_enabled()) {
        return ['ok' => false, 'error' => 'Şifre kasası kapalı. Yeni şifre belirleyin veya PASSWORD_VAULT_ENABLED=1 yapın.'];
    }
    if (!db_available() || $userId < 1) {
        return ['ok' => false, 'error' => 'Kullanıcı bulunamadı.'];
    }
    if (!in_array($role, ['student', 'teacher', 'support'], true)) {
        return ['ok' => false, 'error' => 'Geçersiz rol.'];
    }

    $admin = auth_user('admin') ?? auth_user();
    if ($admin === null || (string) ($admin['role'] ?? '') !== 'admin') {
        return ['ok' => false, 'error' => 'Yetkisiz.'];
    }

    $adminId = (int) ($admin['id'] ?? 0);
    if ($adminId < 1) {
        return ['ok' => false, 'error' => 'Yetkisiz.'];
    }

    if (function_exists('security_rate_limit') && !security_rate_limit('admin:reveal-pw:' . $adminId, 8, 900)) {
        return ['ok' => false, 'error' => 'Çok fazla deneme. Lütfen biraz sonra tekrar deneyin.'];
    }

    $adminRow = auth_find_by_id($adminId);
    if ($adminRow === null || (string) ($adminRow['role'] ?? '') !== 'admin') {
        return ['ok' => false, 'error' => 'Yetkisiz.'];
    }

    $hash = (string) ($adminRow['password'] ?? '');
    if ($adminPassword === '' || $hash === '' || !password_verify($adminPassword, $hash)) {
        return ['ok' => false, 'error' => 'Yönetici şifresi hatalı.'];
    }

    $user = admin_user_by_id($userId, $role);
    if ($user === null) {
        return ['ok' => false, 'error' => 'Kullanıcı bulunamadı.'];
    }

    $plain = security_password_vault_open((string) ($user['password_hint'] ?? ''));
    if ($plain === null || $plain === '') {
        return [
            'ok' => false,
            'error' => 'Bu hesap için saklanmış şifre yok. Kullanıcı kendi değiştirmiş olabilir; yeni şifre belirleyin.',
        ];
    }

    return ['ok' => true, 'password' => $plain];
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_delete_user(int $userId, string $role): array
{
    if (!db_available() || $userId < 1) {
        return ['ok' => false, 'error' => 'Silinemedi.'];
    }
    if (!in_array($role, ['student', 'teacher', 'support'], true)) {
        return ['ok' => false, 'error' => 'Geçersiz rol.'];
    }

    $me = auth_user();
    if ((int) ($me['id'] ?? 0) === $userId) {
        return ['ok' => false, 'error' => 'Kendi hesabınızı silemezsiniz.'];
    }

    $user = admin_user_by_id($userId, $role);
    if ($user === null) {
        return ['ok' => false, 'error' => 'Kullanıcı bulunamadı.'];
    }

    if ($role === 'teacher') {
        $teacher = admin_teacher_by_id($userId);
        $instructorId = (int) ($teacher['instructor_id'] ?? 0);
        if ($instructorId > 0) {
            $cnt = db()->prepare('SELECT COUNT(*) FROM courses WHERE instructor_id = :id');
            $cnt->execute(['id' => $instructorId]);
            if ((int) $cnt->fetchColumn() > 0) {
                return ['ok' => false, 'error' => 'Bu öğretmene bağlı kurs var. Önce kursları taşıyın veya silin.'];
            }
            db()->prepare('DELETE FROM instructors WHERE id = :id')->execute(['id' => $instructorId]);
        }
    }

    $stmt = db()->prepare('DELETE FROM users WHERE id = :id AND role = :role');
    $stmt->execute(['id' => $userId, 'role' => $role]);

    return $stmt->rowCount() > 0 ? ['ok' => true] : ['ok' => false, 'error' => 'Silinemedi.'];
}

/** @return list<array<string, mixed>> */
function admin_courses(): array
{
    if (!db_available()) {
        return [];
    }

    $stmt = db()->query(
        'SELECT c.*, cat.name AS category_name, i.name AS instructor_name, i.id AS instructor_id_ref,
                (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status IN ("active","completed","pending")) AS enrollment_count,
                (SELECT COUNT(*) FROM exams ex WHERE ex.course_id = c.id) AS exam_count,
                (SELECT COUNT(*) FROM assignments a WHERE a.course_id = c.id) AS assignment_count
         FROM courses c
         LEFT JOIN categories cat ON cat.id = c.category_id
         LEFT JOIN instructors i ON i.id = c.instructor_id
         ORDER BY c.featured DESC, c.title ASC'
    );

    return $stmt->fetchAll() ?: [];
}

function admin_course_by_id(int $courseId): ?array
{
    if (!db_available() || $courseId < 1) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT c.*, cat.name AS category_name, i.name AS instructor_name, i.specialty AS instructor_specialty,
                u.email AS instructor_email,
                (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status IN ("active","completed","pending")) AS enrollment_count,
                (SELECT COUNT(*) FROM exams ex WHERE ex.course_id = c.id) AS exam_count,
                (SELECT COUNT(*) FROM assignments a WHERE a.course_id = c.id) AS assignment_count,
                (SELECT COUNT(*) FROM live_sessions ls WHERE ls.course_id = c.id) AS session_count
         FROM courses c
         LEFT JOIN categories cat ON cat.id = c.category_id
         LEFT JOIN instructors i ON i.id = c.instructor_id
         LEFT JOIN users u ON u.id = i.user_id
         WHERE c.id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $courseId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/** @return list<array<string, mixed>> */
function admin_categories(bool $onlyActive = true): array
{
    if (!db_available()) {
        return [];
    }

    $sql = 'SELECT id, name, slug, icon, sort_order, is_active,
                   (SELECT COUNT(*) FROM courses c WHERE c.category_id = categories.id) AS course_count
            FROM categories';
    if ($onlyActive) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, name ASC';

    return db()->query($sql)->fetchAll() ?: [];
}

function admin_category_by_id(int $id): ?array
{
    if (!db_available() || $id < 1) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT id, name, slug, icon, sort_order, is_active,
                (SELECT COUNT(*) FROM courses c WHERE c.category_id = categories.id) AS course_count
         FROM categories WHERE id = :id LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/**
 * Kategori adını bulur; yoksa oluşturur. Boş ad → id 0.
 *
 * @return array{ok:bool,id?:int,error?:string}
 */
function admin_resolve_category_name(string $name): array
{
    $name = trim($name);
    if ($name === '') {
        return ['ok' => true, 'id' => 0];
    }

    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı yok.'];
    }

    if (mb_strlen($name) > 120) {
        return ['ok' => false, 'error' => 'Kategori adı çok uzun.'];
    }

    try {
        $stmt = db()->prepare(
            'SELECT id FROM categories WHERE LOWER(TRIM(name)) = LOWER(:name) LIMIT 1'
        );
        $stmt->execute(['name' => $name]);
        $id = (int) ($stmt->fetchColumn() ?: 0);
        if ($id > 0) {
            return ['ok' => true, 'id' => $id];
        }
    } catch (Throwable $e) {
        // devam — oluşturmayı dene
    }

    $created = admin_create_category([
        'name' => $name,
        'slug' => '',
        'icon' => '',
        'sort_order' => 0,
        'is_active' => 1,
    ]);

    if (!$created['ok']) {
        return ['ok' => false, 'error' => $created['error'] ?? 'Kategori oluşturulamadı.'];
    }

    return ['ok' => true, 'id' => (int) ($created['id'] ?? 0)];
}

function admin_unique_category_slug(string $base, ?int $ignoreId = null): string
{
    $slug = admin_slugify($base);
    $n = 0;
    while (true) {
        $candidate = $n === 0 ? $slug : $slug . '-' . $n;
        $sql = 'SELECT id FROM categories WHERE slug = :slug';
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
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function admin_create_category(array $data): array
{
    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı yok.'];
    }

    $name = trim((string) ($data['name'] ?? ''));
    if ($name === '') {
        return ['ok' => false, 'error' => 'Kategori adı gerekli.'];
    }

    $slugInput = trim((string) ($data['slug'] ?? ''));
    $slug = admin_unique_category_slug($slugInput !== '' ? $slugInput : $name);
    $icon = trim((string) ($data['icon'] ?? '')) ?: null;
    $sort = (int) ($data['sort_order'] ?? 0);
    $active = !empty($data['is_active']) ? 1 : 0;

    $stmt = db()->prepare(
        'INSERT INTO categories (name, slug, icon, sort_order, is_active)
         VALUES (:name, :slug, :icon, :sort_order, :is_active)'
    );
    $stmt->execute([
        'name' => $name,
        'slug' => $slug,
        'icon' => $icon,
        'sort_order' => $sort,
        'is_active' => $active,
    ]);

    return ['ok' => true, 'id' => (int) db()->lastInsertId()];
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_update_category(int $id, array $data): array
{
    if (admin_category_by_id($id) === null) {
        return ['ok' => false, 'error' => 'Kategori bulunamadı.'];
    }

    $name = trim((string) ($data['name'] ?? ''));
    if ($name === '') {
        return ['ok' => false, 'error' => 'Kategori adı gerekli.'];
    }

    $slugInput = trim((string) ($data['slug'] ?? ''));
    $slug = admin_unique_category_slug($slugInput !== '' ? $slugInput : $name, $id);

    $stmt = db()->prepare(
        'UPDATE categories SET
            name = :name, slug = :slug, icon = :icon,
            sort_order = :sort_order, is_active = :is_active
         WHERE id = :id'
    );
    $stmt->execute([
        'name' => $name,
        'slug' => $slug,
        'icon' => trim((string) ($data['icon'] ?? '')) ?: null,
        'sort_order' => (int) ($data['sort_order'] ?? 0),
        'is_active' => !empty($data['is_active']) ? 1 : 0,
        'id' => $id,
    ]);

    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_delete_category(int $id): array
{
    $cat = admin_category_by_id($id);
    if ($cat === null) {
        return ['ok' => false, 'error' => 'Kategori bulunamadı.'];
    }
    if ((int) ($cat['course_count'] ?? 0) > 0) {
        return ['ok' => false, 'error' => 'Bu kategoriye bağlı kurs var. Önce kursları taşıyın.'];
    }

    $stmt = db()->prepare('DELETE FROM categories WHERE id = :id');
    $stmt->execute(['id' => $id]);

    return $stmt->rowCount() > 0 ? ['ok' => true] : ['ok' => false, 'error' => 'Silinemedi.'];
}

/** @return list<array<string, mixed>> */
function admin_kesitler(): array
{
    if (!db_available()) {
        return [];
    }

    $stmt = db()->query(
        'SELECT k.*, c.title AS course_title
         FROM kesitler k
         LEFT JOIN courses c ON c.id = k.course_id
         ORDER BY k.sort_order ASC, k.id DESC'
    );

    return $stmt->fetchAll() ?: [];
}

function admin_kesit_by_id(int $id): ?array
{
    if (!db_available() || $id < 1) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT k.*, c.title AS course_title
         FROM kesitler k
         LEFT JOIN courses c ON c.id = k.course_id
         WHERE k.id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

function admin_unique_kesit_slug(string $base, ?int $ignoreId = null): string
{
    $slug = admin_slugify($base);
    $n = 0;
    while (true) {
        $candidate = $n === 0 ? $slug : $slug . '-' . $n;
        $sql = 'SELECT id FROM kesitler WHERE slug = :slug';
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
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function admin_create_kesit(array $data): array
{
    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı yok.'];
    }

    $category = trim((string) ($data['category_name'] ?? ''));
    if ($category === '') {
        return ['ok' => false, 'error' => 'Kategori gerekli.'];
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        $title = $category;
    }

    $videoRaw = trim((string) ($data['video'] ?? ''));
    if ($videoRaw === '') {
        return ['ok' => false, 'error' => 'YouTube linki veya video ID gerekli.'];
    }
    $videoId = youtube_video_id($videoRaw);
    if ($videoId === null) {
        return ['ok' => false, 'error' => 'Geçerli bir YouTube linki veya 11 karakterlik video ID girin.'];
    }

    $courseId = (int) ($data['course_id'] ?? 0);
    if ($courseId > 0) {
        if (admin_course_by_id($courseId) === null) {
            return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
        }
    } else {
        $courseId = 0;
    }

    $slugInput = trim((string) ($data['slug'] ?? ''));
    $slug = admin_unique_kesit_slug($slugInput !== '' ? $slugInput : $title);

    $stmt = db()->prepare(
        'INSERT INTO kesitler
            (course_id, title, slug, instructor_name, category_name, duration_label,
             description, image, video, sort_order, is_published)
         VALUES
            (:course_id, :title, :slug, :instructor_name, :category_name, :duration_label,
             :description, :image, :video, :sort_order, :is_published)'
    );
    $stmt->execute([
        'course_id' => $courseId > 0 ? $courseId : null,
        'title' => $title,
        'slug' => $slug,
        'instructor_name' => trim((string) ($data['instructor_name'] ?? '')) ?: null,
        'category_name' => $category,
        'duration_label' => trim((string) ($data['duration_label'] ?? '')) ?: null,
        'description' => trim((string) ($data['description'] ?? '')) ?: null,
        'image' => trim((string) ($data['image'] ?? '')) ?: null,
        'video' => $videoId,
        'sort_order' => (int) ($data['sort_order'] ?? 0),
        'is_published' => !empty($data['is_published']) ? 1 : 0,
    ]);

    return ['ok' => true, 'id' => (int) db()->lastInsertId()];
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_update_kesit(int $id, array $data): array
{
    if (admin_kesit_by_id($id) === null) {
        return ['ok' => false, 'error' => 'Kesit bulunamadı.'];
    }

    $category = trim((string) ($data['category_name'] ?? ''));
    if ($category === '') {
        return ['ok' => false, 'error' => 'Kategori gerekli.'];
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        $title = $category;
    }

    $videoRaw = trim((string) ($data['video'] ?? ''));
    if ($videoRaw === '') {
        return ['ok' => false, 'error' => 'YouTube linki veya video ID gerekli.'];
    }
    $videoId = youtube_video_id($videoRaw);
    if ($videoId === null) {
        return ['ok' => false, 'error' => 'Geçerli bir YouTube linki veya 11 karakterlik video ID girin.'];
    }

    $courseId = (int) ($data['course_id'] ?? 0);
    if ($courseId > 0 && admin_course_by_id($courseId) === null) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }

    $slugInput = trim((string) ($data['slug'] ?? ''));
    $slug = admin_unique_kesit_slug($slugInput !== '' ? $slugInput : $title, $id);

    $stmt = db()->prepare(
        'UPDATE kesitler SET
            course_id = :course_id,
            title = :title,
            slug = :slug,
            instructor_name = :instructor_name,
            category_name = :category_name,
            duration_label = :duration_label,
            description = :description,
            image = :image,
            video = :video,
            sort_order = :sort_order,
            is_published = :is_published
         WHERE id = :id'
    );
    $stmt->execute([
        'course_id' => $courseId > 0 ? $courseId : null,
        'title' => $title,
        'slug' => $slug,
        'instructor_name' => trim((string) ($data['instructor_name'] ?? '')) ?: null,
        'category_name' => $category,
        'duration_label' => trim((string) ($data['duration_label'] ?? '')) ?: null,
        'description' => trim((string) ($data['description'] ?? '')) ?: null,
        'image' => trim((string) ($data['image'] ?? '')) ?: null,
        'video' => $videoId,
        'sort_order' => (int) ($data['sort_order'] ?? 0),
        'is_published' => !empty($data['is_published']) ? 1 : 0,
        'id' => $id,
    ]);

    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_delete_kesit(int $id): array
{
    if (admin_kesit_by_id($id) === null) {
        return ['ok' => false, 'error' => 'Kesit bulunamadı.'];
    }

    $stmt = db()->prepare('DELETE FROM kesitler WHERE id = :id');
    $stmt->execute(['id' => $id]);

    return $stmt->rowCount() > 0 ? ['ok' => true] : ['ok' => false, 'error' => 'Silinemedi.'];
}

/**
 * @return list<array<string,mixed>>
 */
function admin_partner_logos(): array
{
    $stmt = db()->query(
        'SELECT id, name, image, url, sort_order, is_active, created_at
         FROM partner_logos
         ORDER BY sort_order ASC, id ASC'
    );

    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function admin_partner_logo_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM partner_logos WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

/**
 * @param array<string,mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function admin_create_partner_logo(array $data): array
{
    $name = trim((string) ($data['name'] ?? ''));
    $image = trim((string) ($data['image'] ?? ''));
    $url = trim((string) ($data['url'] ?? ''));
    $sortOrder = (int) ($data['sort_order'] ?? 0);
    $isActive = !empty($data['is_active']) ? 1 : 0;

    if ($name === '') {
        return ['ok' => false, 'error' => 'Kurum adı gerekli.'];
    }
    if ($image === '' || !preg_match('#^partners/[a-zA-Z0-9._-]+$#', $image)) {
        return ['ok' => false, 'error' => 'Geçerli bir logo yükleyin.'];
    }
    if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
        return ['ok' => false, 'error' => 'Bağlantı geçerli bir URL olmalı (https://...).'];
    }

    $stmt = db()->prepare(
        'INSERT INTO partner_logos (name, image, url, sort_order, is_active)
         VALUES (:name, :image, :url, :sort_order, :is_active)'
    );
    $stmt->execute([
        'name' => $name,
        'image' => $image,
        'url' => $url !== '' ? $url : null,
        'sort_order' => $sortOrder,
        'is_active' => $isActive,
    ]);

    return ['ok' => true, 'id' => (int) db()->lastInsertId()];
}

/**
 * @param array<string,mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_update_partner_logo(int $id, array $data): array
{
    $existing = admin_partner_logo_by_id($id);
    if ($existing === null) {
        return ['ok' => false, 'error' => 'Kayıt bulunamadı.'];
    }

    $name = trim((string) ($data['name'] ?? ''));
    $image = trim((string) ($data['image'] ?? $existing['image']));
    $url = trim((string) ($data['url'] ?? ''));
    $sortOrder = (int) ($data['sort_order'] ?? 0);
    $isActive = !empty($data['is_active']) ? 1 : 0;

    if ($name === '') {
        return ['ok' => false, 'error' => 'Kurum adı gerekli.'];
    }
    if ($image === '' || !preg_match('#^partners/[a-zA-Z0-9._-]+$#', $image)) {
        return ['ok' => false, 'error' => 'Geçerli bir logo gerekli.'];
    }
    if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
        return ['ok' => false, 'error' => 'Bağlantı geçerli bir URL olmalı (https://...).'];
    }

    $stmt = db()->prepare(
        'UPDATE partner_logos
         SET name = :name, image = :image, url = :url, sort_order = :sort_order, is_active = :is_active
         WHERE id = :id'
    );
    $stmt->execute([
        'name' => $name,
        'image' => $image,
        'url' => $url !== '' ? $url : null,
        'sort_order' => $sortOrder,
        'is_active' => $isActive,
        'id' => $id,
    ]);

    if ($image !== (string) $existing['image'] && (string) $existing['image'] !== '') {
        media_delete_file((string) $existing['image']);
    }

    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_delete_partner_logo(int $id): array
{
    $existing = admin_partner_logo_by_id($id);
    if ($existing === null) {
        return ['ok' => false, 'error' => 'Kayıt bulunamadı.'];
    }

    $stmt = db()->prepare('DELETE FROM partner_logos WHERE id = :id');
    $stmt->execute(['id' => $id]);
    if ($stmt->rowCount() < 1) {
        return ['ok' => false, 'error' => 'Silinemedi.'];
    }

    media_delete_file((string) ($existing['image'] ?? ''));

    return ['ok' => true];
}

function admin_testimonials_ensure_table(): bool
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
            'CREATE TABLE IF NOT EXISTS testimonials (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(120) NOT NULL,
                role VARCHAR(160) NOT NULL DEFAULT "",
                text VARCHAR(1000) NOT NULL,
                initials VARCHAR(8) NOT NULL DEFAULT "",
                color TINYINT UNSIGNED NOT NULL DEFAULT 1,
                rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_testimonials_active (is_active, sort_order)
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $ready = true;
    } catch (Throwable $e) {
        error_log('TimeToLearn admin_testimonials_ensure_table: ' . $e->getMessage());
        $ready = false;
    }

    return $ready;
}

function testimonial_make_initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $out = '';
    foreach (array_slice(array_values(array_filter($parts)), 0, 2) as $part) {
        $out .= mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8');
    }

    return $out !== '' ? mb_substr($out, 0, 8, 'UTF-8') : '??';
}

/**
 * Config’teki varsayılan yorumları tablo boşsa doldurur.
 */
function admin_testimonials_seed_defaults(): void
{
    if (!admin_testimonials_ensure_table()) {
        return;
    }

    try {
        $count = (int) db()->query('SELECT COUNT(*) FROM testimonials')->fetchColumn();
        if ($count > 0) {
            return;
        }
    } catch (Throwable $e) {
        return;
    }

    $defaults = $GLOBALS['config']['testimonials'] ?? [];
    if (!is_array($defaults) || $defaults === []) {
        return;
    }

    $stmt = db()->prepare(
        'INSERT INTO testimonials (name, role, text, initials, color, rating, sort_order, is_active)
         VALUES (:name, :role, :text, :initials, :color, 5, :sort, 1)'
    );
    $sort = 0;
    foreach ($defaults as $row) {
        if (!is_array($row)) {
            continue;
        }
        $name = trim((string) ($row['name'] ?? ''));
        $text = trim((string) ($row['text'] ?? ''));
        if ($name === '' || $text === '') {
            continue;
        }
        $initials = trim((string) ($row['initials'] ?? ''));
        if ($initials === '') {
            $initials = testimonial_make_initials($name);
        }
        $color = max(1, min(4, (int) ($row['color'] ?? 1)));
        $stmt->execute([
            'name' => mb_substr($name, 0, 120),
            'role' => mb_substr(trim((string) ($row['role'] ?? '')), 0, 160),
            'text' => mb_substr($text, 0, 1000),
            'initials' => mb_substr($initials, 0, 8),
            'color' => $color,
            'sort' => $sort++,
        ]);
    }
}

/**
 * @return list<array<string,mixed>>
 */
function admin_testimonials(): array
{
    if (!admin_testimonials_ensure_table()) {
        return [];
    }
    admin_testimonials_seed_defaults();

    $stmt = db()->query(
        'SELECT id, name, role, text, initials, color, rating, sort_order, is_active, created_at
         FROM testimonials
         ORDER BY sort_order ASC, id ASC'
    );

    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function admin_testimonial_by_id(int $id): ?array
{
    if (!admin_testimonials_ensure_table() || $id < 1) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM testimonials WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

/**
 * @param array<string,mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function admin_create_testimonial(array $data): array
{
    if (!admin_testimonials_ensure_table()) {
        return ['ok' => false, 'error' => 'Tablo oluşturulamadı.'];
    }

    $name = trim((string) ($data['name'] ?? ''));
    $text = trim((string) ($data['text'] ?? ''));
    $role = trim((string) ($data['role'] ?? ''));
    $initials = trim((string) ($data['initials'] ?? ''));
    $color = max(1, min(4, (int) ($data['color'] ?? 1)));
    $rating = max(1, min(5, (int) ($data['rating'] ?? 5)));
    $sort = (int) ($data['sort_order'] ?? 0);
    $active = !empty($data['is_active']) ? 1 : 0;

    if ($name === '' || $text === '') {
        return ['ok' => false, 'error' => 'İsim ve yorum metni gerekli.'];
    }
    if ($initials === '') {
        $initials = testimonial_make_initials($name);
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO testimonials (name, role, text, initials, color, rating, sort_order, is_active)
             VALUES (:name, :role, :text, :initials, :color, :rating, :sort, :active)'
        );
        $stmt->execute([
            'name' => mb_substr($name, 0, 120),
            'role' => mb_substr($role, 0, 160),
            'text' => mb_substr($text, 0, 1000),
            'initials' => mb_substr($initials, 0, 8),
            'color' => $color,
            'rating' => $rating,
            'sort' => $sort,
            'active' => $active,
        ]);

        return ['ok' => true, 'id' => (int) db()->lastInsertId()];
    } catch (Throwable $e) {
        error_log('TimeToLearn admin_create_testimonial: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Yorum kaydedilemedi.'];
    }
}

/**
 * @param array<string,mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_update_testimonial(int $id, array $data): array
{
    $existing = admin_testimonial_by_id($id);
    if ($existing === null) {
        return ['ok' => false, 'error' => 'Yorum bulunamadı.'];
    }

    $name = trim((string) ($data['name'] ?? ''));
    $text = trim((string) ($data['text'] ?? ''));
    $role = trim((string) ($data['role'] ?? ''));
    $initials = trim((string) ($data['initials'] ?? ''));
    $color = max(1, min(4, (int) ($data['color'] ?? 1)));
    $rating = max(1, min(5, (int) ($data['rating'] ?? 5)));
    $sort = (int) ($data['sort_order'] ?? 0);
    $active = !empty($data['is_active']) ? 1 : 0;

    if ($name === '' || $text === '') {
        return ['ok' => false, 'error' => 'İsim ve yorum metni gerekli.'];
    }
    if ($initials === '') {
        $initials = testimonial_make_initials($name);
    }

    try {
        $stmt = db()->prepare(
            'UPDATE testimonials
             SET name = :name, role = :role, text = :text, initials = :initials,
                 color = :color, rating = :rating, sort_order = :sort, is_active = :active
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'name' => mb_substr($name, 0, 120),
            'role' => mb_substr($role, 0, 160),
            'text' => mb_substr($text, 0, 1000),
            'initials' => mb_substr($initials, 0, 8),
            'color' => $color,
            'rating' => $rating,
            'sort' => $sort,
            'active' => $active,
        ]);

        return ['ok' => true];
    } catch (Throwable $e) {
        error_log('TimeToLearn admin_update_testimonial: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Yorum güncellenemedi.'];
    }
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_delete_testimonial(int $id): array
{
    if (admin_testimonial_by_id($id) === null) {
        return ['ok' => false, 'error' => 'Yorum bulunamadı.'];
    }
    $stmt = db()->prepare('DELETE FROM testimonials WHERE id = :id');
    $stmt->execute(['id' => $id]);

    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_set_kesit_published(int $id, bool $published): array
{
    if (admin_kesit_by_id($id) === null) {
        return ['ok' => false, 'error' => 'Kesit bulunamadı.'];
    }

    $stmt = db()->prepare('UPDATE kesitler SET is_published = :p WHERE id = :id');
    $stmt->execute(['p' => $published ? 1 : 0, 'id' => $id]);

    return ['ok' => true];
}

/** @return list<array<string, mixed>> */
function admin_instructors_options(): array
{
    if (!db_available()) {
        return [];
    }

    $stmt = db()->query(
        'SELECT i.id, i.name, i.specialty, i.slug, u.email
         FROM instructors i
         LEFT JOIN users u ON u.id = i.user_id
         WHERE i.is_active = 1
         ORDER BY i.name ASC'
    );

    return $stmt->fetchAll() ?: [];
}

function admin_unique_course_slug(string $base, ?int $ignoreCourseId = null): string
{
    $slug = admin_slugify($base);
    $n = 0;
    while (true) {
        $candidate = $n === 0 ? $slug : $slug . '-' . $n;
        $sql = 'SELECT id FROM courses WHERE slug = :slug';
        $params = ['slug' => $candidate];
        if ($ignoreCourseId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreCourseId;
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
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function admin_create_course(array $data): array
{
    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı yok.'];
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        return ['ok' => false, 'error' => 'Kurs başlığı gerekli.'];
    }

    $categoryId = (int) ($data['category_id'] ?? 0);
    $instructorId = (int) ($data['instructor_id'] ?? 0);
    $slugInput = trim((string) ($data['slug'] ?? ''));
    $slug = admin_unique_course_slug($slugInput !== '' ? $slugInput : $title);

    if ($categoryId > 0) {
        $chk = db()->prepare('SELECT id FROM categories WHERE id = :id LIMIT 1');
        $chk->execute(['id' => $categoryId]);
        if (!$chk->fetch()) {
            return ['ok' => false, 'error' => 'Kategori bulunamadı.'];
        }
    } else {
        $categoryId = 0;
    }

    if ($instructorId > 0) {
        $chk = db()->prepare('SELECT id FROM instructors WHERE id = :id LIMIT 1');
        $chk->execute(['id' => $instructorId]);
        if (!$chk->fetch()) {
            return ['ok' => false, 'error' => 'Eğitmen bulunamadı.'];
        }
    } else {
        $instructorId = 0;
    }

    $stmt = db()->prepare(
        'INSERT INTO courses
            (category_id, instructor_id, slug, title, description, level, format, duration_label,
             lessons_count, schedule_text, icon, image, price, teacher_lesson_rate, featured, has_internship, is_published, approval_status)
         VALUES
            (:category_id, :instructor_id, :slug, :title, :description, :level, :format, :duration_label,
             :lessons_count, :schedule_text, :icon, :image, :price, :teacher_lesson_rate, :featured, :has_internship, :is_published, :approval_status)'
    );
    admin_ensure_course_teacher_lesson_rate_column();
    $priceRaw = trim((string) ($data['price'] ?? ''));
    $price = $priceRaw !== '' && is_numeric($priceRaw) ? max(0, (int) $priceRaw) : null;
    $rateRaw = trim((string) ($data['teacher_lesson_rate'] ?? ''));
    $teacherRate = $rateRaw !== '' && is_numeric($rateRaw) ? max(0, (int) $rateRaw) : null;
    $image = trim((string) ($data['image'] ?? '')) ?: null;
    $published = !empty($data['is_published']) ? 1 : 0;
    $stmt->execute([
        'category_id' => $categoryId > 0 ? $categoryId : null,
        'instructor_id' => $instructorId > 0 ? $instructorId : null,
        'slug' => $slug,
        'title' => $title,
        'description' => trim((string) ($data['description'] ?? '')) ?: null,
        'level' => trim((string) ($data['level'] ?? '')) ?: 'Başlangıç',
        'format' => trim((string) ($data['format'] ?? '')) ?: 'Canlı grup',
        'duration_label' => trim((string) ($data['duration_label'] ?? '')) ?: null,
        'lessons_count' => max(0, (int) ($data['lessons_count'] ?? 0)),
        'schedule_text' => trim((string) ($data['schedule_text'] ?? '')) ?: null,
        'icon' => trim((string) ($data['icon'] ?? '')) ?: '📘',
        'image' => $image,
        'price' => $price,
        'teacher_lesson_rate' => $teacherRate,
        'featured' => !empty($data['featured']) ? 1 : 0,
        'has_internship' => !empty($data['has_internship']) ? 1 : 0,
        'is_published' => $published,
        'approval_status' => $published ? 'approved' : 'draft',
    ]);

    return ['ok' => true, 'id' => (int) db()->lastInsertId()];
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_update_course(int $courseId, array $data): array
{
    $course = admin_course_by_id($courseId);
    if ($course === null) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        return ['ok' => false, 'error' => 'Kurs başlığı gerekli.'];
    }

    $categoryId = (int) ($data['category_id'] ?? 0);
    $instructorId = (int) ($data['instructor_id'] ?? 0);
    $slugInput = trim((string) ($data['slug'] ?? ''));
    $slug = admin_unique_course_slug($slugInput !== '' ? $slugInput : $title, $courseId);

    if ($categoryId > 0) {
        $chk = db()->prepare('SELECT id FROM categories WHERE id = :id LIMIT 1');
        $chk->execute(['id' => $categoryId]);
        if (!$chk->fetch()) {
            return ['ok' => false, 'error' => 'Kategori bulunamadı.'];
        }
    }

    if ($instructorId > 0) {
        $chk = db()->prepare('SELECT id FROM instructors WHERE id = :id LIMIT 1');
        $chk->execute(['id' => $instructorId]);
        if (!$chk->fetch()) {
            return ['ok' => false, 'error' => 'Eğitmen bulunamadı.'];
        }
    }

    $priceRaw = trim((string) ($data['price'] ?? ''));
    $price = $priceRaw !== '' && is_numeric($priceRaw) ? max(0, (int) $priceRaw) : null;
    $rateRaw = trim((string) ($data['teacher_lesson_rate'] ?? ''));
    $teacherRate = $rateRaw !== '' && is_numeric($rateRaw) ? max(0, (int) $rateRaw) : null;
    $image = array_key_exists('image', $data)
        ? (trim((string) ($data['image'] ?? '')) ?: null)
        : ($course['image'] ?? null);

    admin_ensure_course_teacher_lesson_rate_column();
    $stmt = db()->prepare(
        'UPDATE courses SET
            category_id = :category_id,
            instructor_id = :instructor_id,
            slug = :slug,
            title = :title,
            description = :description,
            level = :level,
            format = :format,
            duration_label = :duration_label,
            lessons_count = :lessons_count,
            schedule_text = :schedule_text,
            icon = :icon,
            image = :image,
            price = :price,
            teacher_lesson_rate = :teacher_lesson_rate,
            featured = :featured,
            has_internship = :has_internship,
            is_published = :is_published
         WHERE id = :id'
    );
    $stmt->execute([
        'category_id' => $categoryId > 0 ? $categoryId : null,
        'instructor_id' => $instructorId > 0 ? $instructorId : null,
        'slug' => $slug,
        'title' => $title,
        'description' => trim((string) ($data['description'] ?? '')) ?: null,
        'level' => trim((string) ($data['level'] ?? '')) ?: 'Başlangıç',
        'format' => trim((string) ($data['format'] ?? '')) ?: 'Canlı grup',
        'duration_label' => trim((string) ($data['duration_label'] ?? '')) ?: null,
        'lessons_count' => max(0, (int) ($data['lessons_count'] ?? 0)),
        'schedule_text' => trim((string) ($data['schedule_text'] ?? '')) ?: null,
        'icon' => trim((string) ($data['icon'] ?? '')) ?: '📘',
        'image' => $image,
        'price' => $price,
        'teacher_lesson_rate' => $teacherRate,
        'featured' => !empty($data['featured']) ? 1 : 0,
        'has_internship' => !empty($data['has_internship']) ? 1 : 0,
        'is_published' => !empty($data['is_published']) ? 1 : 0,
        'id' => $courseId,
    ]);

    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_assign_course_instructor(int $courseId, ?int $instructorId): array
{
    if (admin_course_by_id($courseId) === null) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }

    if ($instructorId !== null && $instructorId > 0) {
        $chk = db()->prepare('SELECT id FROM instructors WHERE id = :id LIMIT 1');
        $chk->execute(['id' => $instructorId]);
        if (!$chk->fetch()) {
            return ['ok' => false, 'error' => 'Eğitmen bulunamadı.'];
        }
    } else {
        $instructorId = null;
    }

    $stmt = db()->prepare('UPDATE courses SET instructor_id = :iid WHERE id = :id');
    $stmt->execute(['iid' => $instructorId, 'id' => $courseId]);

    return ['ok' => true];
}

/** @return list<array<string, mixed>> */
function admin_course_enrollments(int $courseId, int $limit = 30): array
{
    if (!db_available() || $courseId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT e.*, u.name AS student_name, u.email AS student_email
         FROM enrollments e
         INNER JOIN users u ON u.id = e.user_id
         WHERE e.course_id = :cid
         ORDER BY e.enrolled_at DESC
         LIMIT ' . max(1, $limit)
    );
    $stmt->execute(['cid' => $courseId]);

    return $stmt->fetchAll() ?: [];
}

/** @return array<int, string> */
function admin_weekday_labels(): array
{
    return [
        1 => 'Pazartesi',
        2 => 'Salı',
        3 => 'Çarşamba',
        4 => 'Perşembe',
        5 => 'Cuma',
        6 => 'Cumartesi',
        7 => 'Pazar',
    ];
}

/** Tek ders bloğu süresi (dakika). */
function course_lesson_minutes(): int
{
    return 45;
}

/** Dersler arası mola (dakika). */
function course_break_minutes(): int
{
    return 15;
}

/**
 * Canlı oturum süresinden faturalanabilir 45 dk ders birimi.
 * Örn: 45 dk → 1; 45+15+45 (105 dk) → 2.
 */
function course_billable_units_from_duration(int $durationMinutes): int
{
    $lesson = course_lesson_minutes();
    $break = course_break_minutes();
    if ($durationMinutes < 1) {
        return 0;
    }
    // Model: birim × 45 + (birim − 1) × 15  ⇒  süre ≈ birim × 60 − 15
    $units = (int) round(($durationMinutes + $break) / ($lesson + $break));

    return max(1, $units);
}

/**
 * Live session satırından 45 dk birim sayısı.
 *
 * @param array<string,mixed> $session
 */
function course_billable_units_from_session(array $session): int
{
    $start = strtotime((string) ($session['starts_at'] ?? ''));
    $end = strtotime((string) ($session['ends_at'] ?? ''));
    if ($start === false) {
        return 0;
    }
    if ($end === false || $end <= $start) {
        return 1;
    }
    $mins = (int) max(1, (int) round(($end - $start) / 60));

    return course_billable_units_from_duration($mins);
}

/**
 * Kursun belirli günündeki slotlardan oturum penceresi (ilk başlangıç → son bitiş).
 *
 * @return array{starts:string,ends:string,units:int}|null  Y-m-d H:i:s
 */
function course_day_live_window(int $courseId, string $ymd): ?array
{
    if ($courseId < 1 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd) || !db_available()) {
        return null;
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $ymd);
    if (!$dt) {
        return null;
    }
    $weekday = (int) $dt->format('N');
    try {
        $stmt = db()->prepare(
            'SELECT start_time, end_time FROM course_lesson_slots
             WHERE course_id = :cid AND weekday = :wd
             ORDER BY start_time ASC'
        );
        $stmt->execute(['cid' => $courseId, 'wd' => $weekday]);
        $slots = $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        return null;
    }
    if ($slots === []) {
        return null;
    }
    $firstStart = substr((string) ($slots[0]['start_time'] ?? ''), 0, 8);
    $lastEnd = substr((string) ($slots[count($slots) - 1]['end_time'] ?? ''), 0, 8);
    if ($firstStart === '' || strlen($firstStart) < 5) {
        return null;
    }
    if (preg_match('/^\d{2}:\d{2}$/', $firstStart)) {
        $firstStart .= ':00';
    }
    if ($lastEnd === '' || strlen($lastEnd) < 5) {
        $lastEnd = course_lesson_end_time($firstStart) ?? '00:00:00';
    } elseif (preg_match('/^\d{2}:\d{2}$/', $lastEnd)) {
        $lastEnd .= ':00';
    }

    return [
        'starts' => $ymd . ' ' . $firstStart,
        'ends' => $ymd . ' ' . $lastEnd,
        'units' => count($slots),
    ];
}

/**
 * Başlangıç saatinden 45 dk sonrası bitiş.
 *
 * @return string|null HH:MM:SS
 */
function course_lesson_end_time(string $startTime): ?string
{
    $startTime = trim($startTime);
    if ($startTime === '') {
        return null;
    }
    if (preg_match('/^\d{1,2}:\d{2}$/', $startTime)) {
        $startTime .= ':00';
    }
    $dt = DateTimeImmutable::createFromFormat('H:i:s', $startTime);
    if (!$dt) {
        return null;
    }

    return $dt->modify('+' . course_lesson_minutes() . ' minutes')->format('H:i:s');
}

/**
 * Slotları 45 dk ders + aynı gün 15 dk mola kuralına göre normalize eder.
 *
 * @param list<array{weekday?:int,start_time?:string,end_time?:string,label?:string}> $slots
 * @return array{ok:bool,error?:string,slots?:list<array{weekday:int,start_time:string,end_time:string,label:?string}>}
 */
function course_normalize_lesson_slots(array $slots): array
{
    $lessonMin = course_lesson_minutes();
    $breakMin = course_break_minutes();
    $clean = [];

    foreach ($slots as $slot) {
        $day = (int) ($slot['weekday'] ?? 0);
        $startRaw = trim((string) ($slot['start_time'] ?? ''));
        if ($day < 1 || $day > 7 || $startRaw === '') {
            continue;
        }
        if (preg_match('/^\d{1,2}:\d{2}$/', $startRaw)) {
            $startRaw .= ':00';
        }
        $startDt = DateTimeImmutable::createFromFormat('H:i:s', $startRaw);
        if (!$startDt) {
            return ['ok' => false, 'error' => 'Geçersiz ders başlangıç saati.'];
        }
        $endTime = course_lesson_end_time($startRaw);
        if ($endTime === null) {
            return ['ok' => false, 'error' => 'Ders bitiş saati hesaplanamadı.'];
        }
        // Gece yarısını aşan 45 dk bloğu kabul etme
        $endDt = DateTimeImmutable::createFromFormat('H:i:s', $endTime);
        if ($endDt && $endDt < $startDt) {
            return ['ok' => false, 'error' => 'Ders 45 dakika sürmeli; başlangıç saati çok geç (gece yarısını aşıyor).'];
        }

        $label = trim((string) ($slot['label'] ?? '')) ?: null;
        $clean[] = [
            'weekday' => $day,
            'start_time' => $startDt->format('H:i:s'),
            'end_time' => $endTime,
            'label' => $label,
            '_start_ts' => (int) $startDt->format('G') * 60 + (int) $startDt->format('i'),
            '_end_ts' => (int) DateTimeImmutable::createFromFormat('H:i:s', $endTime)->format('G') * 60
                + (int) DateTimeImmutable::createFromFormat('H:i:s', $endTime)->format('i'),
        ];
    }

    usort($clean, static function (array $a, array $b): int {
        if ($a['weekday'] !== $b['weekday']) {
            return $a['weekday'] <=> $b['weekday'];
        }

        return $a['_start_ts'] <=> $b['_start_ts'];
    });

    $byDay = [];
    foreach ($clean as $s) {
        $byDay[$s['weekday']][] = $s;
    }

    $labels = admin_weekday_labels();
    foreach ($byDay as $day => $daySlots) {
        for ($i = 1, $n = count($daySlots); $i < $n; $i++) {
            $prev = $daySlots[$i - 1];
            $curr = $daySlots[$i];
            $gap = $curr['_start_ts'] - $prev['_end_ts'];
            if ($gap < $breakMin) {
                $dayName = $labels[$day] ?? ('Gün ' . $day);
                return [
                    'ok' => false,
                    'error' => $dayName . ' gününde dersler arasında en az '
                        . $breakMin . ' dk mola olmalı (her ders ' . $lessonMin . ' dk). '
                        . 'Örn: ' . substr($prev['start_time'], 0, 5) . '–' . substr($prev['end_time'], 0, 5)
                        . ' sonrası en erken '
                        . sprintf('%02d:%02d', intdiv($prev['_end_ts'] + $breakMin, 60) % 24, ($prev['_end_ts'] + $breakMin) % 60)
                        . '.',
                ];
            }
        }
    }

    $out = [];
    foreach ($clean as $s) {
        unset($s['_start_ts'], $s['_end_ts']);
        $out[] = $s;
    }

    return ['ok' => true, 'slots' => $out];
}

function course_lesson_plan_hint(): string
{
    return 'Her ders ' . course_lesson_minutes() . ' dakikadır; aynı gündeki dersler arasında en az '
        . course_break_minutes() . ' dakika mola bırakın (45 + 15 kuralı).';
}

/** @return array<string, string> */
function admin_curriculum_item_labels(): array
{
    return [
        'lesson' => 'Ders',
        'homework' => 'Ödev',
        'project' => 'Proje',
        'exam' => 'Sınav',
    ];
}

/** @return list<array<string, mixed>> */
function admin_course_lesson_slots(int $courseId): array
{
    if (!db_available() || $courseId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT * FROM course_lesson_slots WHERE course_id = :cid ORDER BY sort_order ASC, weekday ASC, start_time ASC'
    );
    $stmt->execute(['cid' => $courseId]);

    return $stmt->fetchAll() ?: [];
}

/** @return list<array<string, mixed>> */
function admin_course_curriculum_weeks(int $courseId): array
{
    if (!db_available() || $courseId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT * FROM course_curriculum_weeks WHERE course_id = :cid ORDER BY week_number ASC'
    );
    $stmt->execute(['cid' => $courseId]);

    return $stmt->fetchAll() ?: [];
}

/** @return list<array<string, mixed>> */
function admin_course_curriculum_items(int $courseId): array
{
    if (!db_available() || $courseId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT * FROM course_curriculum_items
         WHERE course_id = :cid
         ORDER BY week_number ASC, sort_order ASC, scheduled_at ASC, id ASC'
    );
    $stmt->execute(['cid' => $courseId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * Hafta satırlarını weeks_count'a göre senkronlar.
 */
function admin_sync_curriculum_weeks(int $courseId, int $weeksCount): void
{
    $weeksCount = max(1, min(52, $weeksCount));
    $existing = admin_course_curriculum_weeks($courseId);
    $byWeek = [];
    foreach ($existing as $w) {
        $byWeek[(int) $w['week_number']] = $w;
    }

    $ins = db()->prepare(
        'INSERT INTO course_curriculum_weeks (course_id, week_number, title, topics)
         VALUES (:cid, :wn, :title, NULL)'
    );
    for ($n = 1; $n <= $weeksCount; $n++) {
        if (!isset($byWeek[$n])) {
            $ins->execute([
                'cid' => $courseId,
                'wn' => $n,
                'title' => $n . '. Hafta',
            ]);
        }
    }

    db()->prepare(
        'DELETE FROM course_curriculum_weeks WHERE course_id = :cid AND week_number > :max'
    )->execute(['cid' => $courseId, 'max' => $weeksCount]);
}

/**
 * @param list<array{weekday:int,start_time:string,end_time?:string,label?:string}> $slots
 * @return array{ok:bool,error?:string}
 */
function admin_save_course_plan(int $courseId, int $weeksCount, ?string $startDate, array $slots): array
{
    if (admin_course_by_id($courseId) === null) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }

    $weeksCount = max(1, min(52, $weeksCount));
    $start = null;
    if ($startDate !== null && trim($startDate) !== '') {
        $ts = strtotime($startDate);
        if ($ts === false) {
            return ['ok' => false, 'error' => 'Geçersiz başlangıç tarihi.'];
        }
        $start = date('Y-m-d', $ts);
    }

    $labels = admin_weekday_labels();
    $normalized = course_normalize_lesson_slots($slots);
    if (!($normalized['ok'] ?? false)) {
        return ['ok' => false, 'error' => (string) ($normalized['error'] ?? 'Ders saatleri geçersiz.')];
    }
    $cleanSlots = $normalized['slots'] ?? [];
    $parts = [];
    foreach ($cleanSlots as $slot) {
        $day = (int) $slot['weekday'];
        $timeLabel = substr((string) $slot['start_time'], 0, 5) . '–' . substr((string) $slot['end_time'], 0, 5);
        $parts[] = ($labels[$day] ?? '') . ' ' . $timeLabel;
    }

    $scheduleText = $parts !== [] ? implode(' · ', $parts) : null;
    $durationLabel = $weeksCount . ' hafta';

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $upd = $pdo->prepare(
            'UPDATE courses
             SET weeks_count = :weeks, start_date = :start_date,
                 duration_label = :duration, schedule_text = :schedule
             WHERE id = :id'
        );
        $upd->execute([
            'weeks' => $weeksCount,
            'start_date' => $start,
            'duration' => $durationLabel,
            'schedule' => $scheduleText,
            'id' => $courseId,
        ]);

        $pdo->prepare('DELETE FROM course_lesson_slots WHERE course_id = :cid')->execute(['cid' => $courseId]);
        $ins = $pdo->prepare(
            'INSERT INTO course_lesson_slots (course_id, weekday, start_time, end_time, label, sort_order)
             VALUES (:cid, :weekday, :start_time, :end_time, :label, :sort_order)'
        );
        $i = 0;
        foreach ($cleanSlots as $s) {
            $i++;
            $ins->execute([
                'cid' => $courseId,
                'weekday' => $s['weekday'],
                'start_time' => $s['start_time'],
                'end_time' => $s['end_time'],
                'label' => $s['label'],
                'sort_order' => $i,
            ]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();

        return ['ok' => false, 'error' => 'Plan kaydedilemedi.'];
    }

    admin_sync_curriculum_weeks($courseId, $weeksCount);

    return ['ok' => true];
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_save_curriculum_week(int $courseId, int $weekNumber, array $data): array
{
    if (admin_course_by_id($courseId) === null) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }
    if ($weekNumber < 1 || $weekNumber > 52) {
        return ['ok' => false, 'error' => 'Geçersiz hafta.'];
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        $title = $weekNumber . '. Hafta';
    }

    $stmt = db()->prepare(
        'INSERT INTO course_curriculum_weeks (course_id, week_number, title, topics, notes)
         VALUES (:cid, :wn, :title, :topics, :notes)
         ON DUPLICATE KEY UPDATE
            title = VALUES(title),
            topics = VALUES(topics),
            notes = VALUES(notes)'
    );
    $stmt->execute([
        'cid' => $courseId,
        'wn' => $weekNumber,
        'title' => $title,
        'topics' => trim((string) ($data['topics'] ?? '')) ?: null,
        'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
    ]);

    return ['ok' => true];
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_save_curriculum_item(int $courseId, array $data, ?int $itemId = null): array
{
    if (admin_course_by_id($courseId) === null) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        return ['ok' => false, 'error' => 'Başlık gerekli.'];
    }

    $type = (string) ($data['item_type'] ?? 'lesson');
    if (!isset(admin_curriculum_item_labels()[$type])) {
        return ['ok' => false, 'error' => 'Geçersiz tür.'];
    }

    $week = max(1, min(52, (int) ($data['week_number'] ?? 1)));
    $scheduled = trim((string) ($data['scheduled_at'] ?? ''));
    $scheduledAt = $scheduled !== '' ? date('Y-m-d H:i:s', strtotime($scheduled)) : null;

    $payload = [
        'cid' => $courseId,
        'wn' => $week,
        'type' => $type,
        'title' => $title,
        'description' => trim((string) ($data['description'] ?? '')) ?: null,
        'scheduled_at' => $scheduledAt,
        'sort_order' => max(0, (int) ($data['sort_order'] ?? 0)),
    ];

    if ($itemId !== null && $itemId > 0) {
        $chk = db()->prepare('SELECT id FROM course_curriculum_items WHERE id = :id AND course_id = :cid LIMIT 1');
        $chk->execute(['id' => $itemId, 'cid' => $courseId]);
        if (!$chk->fetch()) {
            return ['ok' => false, 'error' => 'Kayıt bulunamadı.'];
        }
        $stmt = db()->prepare(
            'UPDATE course_curriculum_items SET
                week_number = :wn, item_type = :type, title = :title,
                description = :description, scheduled_at = :scheduled_at, sort_order = :sort_order
             WHERE id = :id AND course_id = :cid'
        );
        $payload['id'] = $itemId;
        $stmt->execute($payload);

        return ['ok' => true];
    }

    $stmt = db()->prepare(
        'INSERT INTO course_curriculum_items
            (course_id, week_number, item_type, title, description, scheduled_at, sort_order)
         VALUES
            (:cid, :wn, :type, :title, :description, :scheduled_at, :sort_order)'
    );
    $stmt->execute($payload);

    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_delete_curriculum_item(int $courseId, int $itemId): array
{
    if ($courseId < 1 || $itemId < 1) {
        return ['ok' => false, 'error' => 'Silinemedi.'];
    }

    $stmt = db()->prepare('DELETE FROM course_curriculum_items WHERE id = :id AND course_id = :cid');
    $stmt->execute(['id' => $itemId, 'cid' => $courseId]);

    return $stmt->rowCount() > 0 ? ['ok' => true] : ['ok' => false, 'error' => 'Kayıt bulunamadı.'];
}

/** @return list<array<string, mixed>> */
function admin_enrollments(): array
{
    if (!db_available()) {
        return [];
    }

    $stmt = db()->query(
        'SELECT e.*, u.name AS student_name, u.email AS student_email,
                c.title AS course_title, i.name AS instructor_name
         FROM enrollments e
         INNER JOIN users u ON u.id = e.user_id
         INNER JOIN courses c ON c.id = e.course_id
         LEFT JOIN instructors i ON i.id = c.instructor_id
         ORDER BY e.enrolled_at DESC'
    );

    return $stmt->fetchAll() ?: [];
}

/** @return list<array<string, mixed>> */
function admin_exams(): array
{
    if (!db_available()) {
        return [];
    }

    $stmt = db()->query(
        'SELECT ex.*, c.title AS course_title, i.name AS instructor_name, i.id AS instructor_id,
                (SELECT COUNT(*) FROM exam_questions q WHERE q.exam_id = ex.id) AS question_count,
                (SELECT COUNT(*) FROM exam_attempts a WHERE a.exam_id = ex.id AND a.status IN ("submitted","graded")) AS attempt_count,
                (SELECT COUNT(*) FROM exam_attempts a WHERE a.exam_id = ex.id AND a.status = "in_progress") AS active_attempts
         FROM exams ex
         INNER JOIN courses c ON c.id = ex.course_id
         LEFT JOIN instructors i ON i.id = c.instructor_id
         ORDER BY ex.created_at DESC'
    );

    return $stmt->fetchAll() ?: [];
}

function admin_exam_by_id(int $examId): ?array
{
    if (!db_available() || $examId < 1) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT ex.*, c.title AS course_title, c.slug AS course_slug,
                i.name AS instructor_name, i.id AS instructor_id, u.email AS instructor_email
         FROM exams ex
         INNER JOIN courses c ON c.id = ex.course_id
         LEFT JOIN instructors i ON i.id = c.instructor_id
         LEFT JOIN users u ON u.id = i.user_id
         WHERE ex.id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $examId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/** @return list<array<string, mixed>> */
function admin_exam_questions(int $examId): array
{
    if (!db_available() || $examId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT * FROM exam_questions WHERE exam_id = :eid ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute(['eid' => $examId]);

    return $stmt->fetchAll() ?: [];
}

/** @return list<array<string, mixed>> */
function admin_exam_attempts(int $examId, int $limit = 50): array
{
    if (!db_available() || $examId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT a.*, u.name AS student_name, u.email AS student_email
         FROM exam_attempts a
         INNER JOIN users u ON u.id = a.user_id
         WHERE a.exam_id = :eid
         ORDER BY COALESCE(a.submitted_at, a.started_at) DESC
         LIMIT ' . max(1, $limit)
    );
    $stmt->execute(['eid' => $examId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_update_exam(int $examId, array $data): array
{
    if (!db_available() || $examId < 1 || admin_exam_by_id($examId) === null) {
        return ['ok' => false, 'error' => 'Sınav bulunamadı.'];
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        return ['ok' => false, 'error' => 'Başlık gerekli.'];
    }

    $status = (string) ($data['status'] ?? 'draft');
    if (!in_array($status, ['draft', 'open', 'closed'], true)) {
        return ['ok' => false, 'error' => 'Geçersiz durum.'];
    }

    $starts = trim((string) ($data['starts_at'] ?? ''));
    $ends = trim((string) ($data['ends_at'] ?? ''));
    $startsAt = $starts !== '' ? date('Y-m-d H:i:s', strtotime($starts)) : null;
    $endsAt = $ends !== '' ? date('Y-m-d H:i:s', strtotime($ends)) : null;

    $stmt = db()->prepare(
        'UPDATE exams SET
            title = :title,
            description = :description,
            duration_minutes = :duration,
            pass_score = :pass_score,
            status = :status,
            starts_at = :starts_at,
            ends_at = :ends_at
         WHERE id = :id'
    );
    $stmt->execute([
        'title' => $title,
        'description' => trim((string) ($data['description'] ?? '')) ?: null,
        'duration' => max(1, (int) ($data['duration_minutes'] ?? 30)),
        'pass_score' => min(100, max(0, (int) ($data['pass_score'] ?? 60))),
        'status' => $status,
        'starts_at' => $startsAt,
        'ends_at' => $endsAt,
        'id' => $examId,
    ]);

    return ['ok' => true];
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_save_exam_question(int $examId, array $data, ?int $questionId = null): array
{
    if (!db_available() || $examId < 1 || admin_exam_by_id($examId) === null) {
        return ['ok' => false, 'error' => 'Sınav bulunamadı.'];
    }

    $question = trim((string) ($data['question'] ?? ''));
    if ($question === '') {
        return ['ok' => false, 'error' => 'Soru metni gerekli.'];
    }

    $type = (string) ($data['question_type'] ?? 'mcq');
    if (!in_array($type, ['mcq', 'fill', 'code'], true)) {
        $type = 'mcq';
    }

    $points = max(1, (int) ($data['points'] ?? 1));
    $timeSeconds = max(15, (int) ($data['time_seconds'] ?? 90));
    $sortOrder = max(0, (int) ($data['sort_order'] ?? 0));
    $hint = trim((string) ($data['input_hint'] ?? '')) ?: null;
    $answerKey = trim((string) ($data['answer_key'] ?? '')) ?: null;

    $optA = $optB = $optC = $optD = null;
    $correct = null;
    if ($type === 'mcq') {
        $optA = trim((string) ($data['option_a'] ?? ''));
        $optB = trim((string) ($data['option_b'] ?? ''));
        $optC = trim((string) ($data['option_c'] ?? ''));
        $optD = trim((string) ($data['option_d'] ?? ''));
        $correct = strtolower(trim((string) ($data['correct_option'] ?? '')));
        if (!in_array($correct, ['a', 'b', 'c', 'd'], true)) {
            return ['ok' => false, 'error' => 'Doğru şık seçilmeli (a–d).'];
        }
        if ($optA === '' || $optB === '') {
            return ['ok' => false, 'error' => 'En az A ve B şıkları gerekli.'];
        }
    }

    $payload = [
        'question' => $question,
        'qtype' => $type,
        'a' => $optA,
        'b' => $optB,
        'c' => $optC !== '' ? $optC : null,
        'd' => $optD !== '' ? $optD : null,
        'correct' => $correct,
        'akey' => $answerKey,
        'hint' => $hint,
        'points' => $points,
        'time_sec' => $timeSeconds,
        'sort_order' => $sortOrder,
        'eid' => $examId,
    ];

    if ($questionId !== null && $questionId > 0) {
        $chk = db()->prepare('SELECT id FROM exam_questions WHERE id = :id AND exam_id = :eid LIMIT 1');
        $chk->execute(['id' => $questionId, 'eid' => $examId]);
        if (!$chk->fetch()) {
            return ['ok' => false, 'error' => 'Soru bulunamadı.'];
        }

        $stmt = db()->prepare(
            'UPDATE exam_questions SET
                question = :question, question_type = :qtype,
                option_a = :a, option_b = :b, option_c = :c, option_d = :d,
                correct_option = :correct, answer_key = :akey, input_hint = :hint,
                points = :points, time_seconds = :time_sec, sort_order = :sort_order
             WHERE id = :id AND exam_id = :eid'
        );
        $payload['id'] = $questionId;
        $stmt->execute($payload);

        return ['ok' => true];
    }

    if ($sortOrder === 0) {
        $max = db()->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM exam_questions WHERE exam_id = :eid');
        $max->execute(['eid' => $examId]);
        $payload['sort_order'] = ((int) $max->fetchColumn()) + 1;
    }

    $stmt = db()->prepare(
        'INSERT INTO exam_questions
            (exam_id, question, question_type, option_a, option_b, option_c, option_d,
             correct_option, answer_key, input_hint, points, time_seconds, sort_order)
         VALUES
            (:eid, :question, :qtype, :a, :b, :c, :d, :correct, :akey, :hint, :points, :time_sec, :sort_order)'
    );
    $stmt->execute($payload);

    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_delete_exam_question(int $examId, int $questionId): array
{
    if (!db_available() || $examId < 1 || $questionId < 1) {
        return ['ok' => false, 'error' => 'Silinemedi.'];
    }

    $stmt = db()->prepare('DELETE FROM exam_questions WHERE id = :id AND exam_id = :eid');
    $stmt->execute(['id' => $questionId, 'eid' => $examId]);

    return $stmt->rowCount() > 0 ? ['ok' => true] : ['ok' => false, 'error' => 'Soru bulunamadı.'];
}

/** @return list<array<string, mixed>> */
function admin_course_assignments(int $courseId): array
{
    return teacher_course_assignments($courseId);
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function admin_create_course_assignment(int $courseId, array $data): array
{
    if (!db_available() || admin_course_by_id($courseId) === null) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        return ['ok' => false, 'error' => 'Ödev başlığı gerekli.'];
    }

    $startsAt = teacher_parse_datetime_local($data['starts_at'] ?? null);
    $dueAt = teacher_parse_datetime_local($data['due_at'] ?? null);
    if ($startsAt !== null && $dueAt !== null && $dueAt < $startsAt) {
        return ['ok' => false, 'error' => 'Bitiş, başlangıçtan önce olamaz.'];
    }

    $active = isset($data['is_active']) && (
        (string) $data['is_active'] === '1'
        || $data['is_active'] === 1
        || $data['is_active'] === true
        || (string) $data['is_active'] === 'on'
    );

    $stmt = db()->prepare(
        'INSERT INTO assignments (course_id, title, description, starts_at, due_at, max_score, is_active)
         VALUES (:cid, :title, :description, :starts_at, :due_at, :max_score, :is_active)'
    );
    $stmt->execute([
        'cid' => $courseId,
        'title' => $title,
        'description' => trim((string) ($data['description'] ?? '')) ?: null,
        'starts_at' => $startsAt,
        'due_at' => $dueAt,
        'max_score' => max(1, min(1000, (int) ($data['max_score'] ?? 100))),
        'is_active' => $active ? 1 : 0,
    ]);

    return ['ok' => true, 'id' => (int) db()->lastInsertId()];
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_update_course_assignment(int $courseId, int $assignmentId, array $data): array
{
    if (!db_available() || admin_course_by_id($courseId) === null || $assignmentId < 1) {
        return ['ok' => false, 'error' => 'Kurs veya ödev bulunamadı.'];
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        return ['ok' => false, 'error' => 'Ödev başlığı gerekli.'];
    }

    $startsAt = teacher_parse_datetime_local($data['starts_at'] ?? null);
    $dueAt = teacher_parse_datetime_local($data['due_at'] ?? null);
    if ($startsAt !== null && $dueAt !== null && $dueAt < $startsAt) {
        return ['ok' => false, 'error' => 'Bitiş, başlangıçtan önce olamaz.'];
    }

    $active = isset($data['is_active']) && (
        (string) $data['is_active'] === '1'
        || $data['is_active'] === 1
        || $data['is_active'] === true
        || (string) $data['is_active'] === 'on'
    );

    $stmt = db()->prepare(
        'UPDATE assignments
         SET title = :title,
             description = :description,
             starts_at = :starts_at,
             due_at = :due_at,
             max_score = :max_score,
             is_active = :is_active
         WHERE id = :id AND course_id = :cid'
    );
    $stmt->execute([
        'title' => $title,
        'description' => trim((string) ($data['description'] ?? '')) ?: null,
        'starts_at' => $startsAt,
        'due_at' => $dueAt,
        'max_score' => max(1, min(1000, (int) ($data['max_score'] ?? 100))),
        'is_active' => $active ? 1 : 0,
        'id' => $assignmentId,
        'cid' => $courseId,
    ]);

    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_delete_course_assignment(int $courseId, int $assignmentId): array
{
    if (!db_available() || $courseId < 1 || $assignmentId < 1) {
        return ['ok' => false, 'error' => 'Ödev silinemedi.'];
    }

    $stmt = db()->prepare('DELETE FROM assignments WHERE id = :id AND course_id = :cid');
    $stmt->execute(['id' => $assignmentId, 'cid' => $courseId]);

    return $stmt->rowCount() > 0 ? ['ok' => true] : ['ok' => false, 'error' => 'Ödev bulunamadı.'];
}

/** @return list<array<string, mixed>> */
function admin_assignments(): array
{
    if (!db_available()) {
        return [];
    }

    $stmt = db()->query(
        'SELECT a.*, c.title AS course_title, i.name AS instructor_name,
                (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id) AS submission_count,
                (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id AND s.status = "submitted") AS pending_count
         FROM assignments a
         INNER JOIN courses c ON c.id = a.course_id
         LEFT JOIN instructors i ON i.id = c.instructor_id
         ORDER BY a.due_at IS NULL, a.due_at DESC, a.id DESC'
    );

    return $stmt->fetchAll() ?: [];
}

function admin_assignment_by_id(int $assignmentId): ?array
{
    if (!db_available() || $assignmentId < 1) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT a.*, c.title AS course_title, c.slug AS course_slug,
                i.name AS instructor_name, i.id AS instructor_id
         FROM assignments a
         INNER JOIN courses c ON c.id = a.course_id
         LEFT JOIN instructors i ON i.id = c.instructor_id
         WHERE a.id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $assignmentId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/** @return list<array<string, mixed>> */
function admin_assignment_submissions(int $assignmentId): array
{
    if (!db_available() || $assignmentId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT s.*, u.name AS student_name, u.email AS student_email
         FROM assignment_submissions s
         INNER JOIN users u ON u.id = s.user_id
         WHERE s.assignment_id = :aid
         ORDER BY s.submitted_at DESC'
    );
    $stmt->execute(['aid' => $assignmentId]);

    return $stmt->fetchAll() ?: [];
}

function admin_assignment_submission(int $assignmentId, int $submissionId): ?array
{
    if (!db_available() || $assignmentId < 1 || $submissionId < 1) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT s.*, u.name AS student_name, u.email AS student_email
         FROM assignment_submissions s
         INNER JOIN users u ON u.id = s.user_id
         WHERE s.id = :sid AND s.assignment_id = :aid
         LIMIT 1'
    );
    $stmt->execute(['sid' => $submissionId, 'aid' => $assignmentId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_grade_submission(int $assignmentId, int $submissionId, ?int $score, string $feedback = '', string $status = 'graded'): array
{
    if (!db_available() || $assignmentId < 1 || $submissionId < 1) {
        return ['ok' => false, 'error' => 'Teslim bulunamadı.'];
    }

    $assignment = admin_assignment_by_id($assignmentId);
    $submission = admin_assignment_submission($assignmentId, $submissionId);
    if ($assignment === null || $submission === null) {
        return ['ok' => false, 'error' => 'Teslim bulunamadı.'];
    }

    if (!in_array($status, ['submitted', 'graded', 'returned'], true)) {
        return ['ok' => false, 'error' => 'Geçersiz durum.'];
    }

    $max = (int) ($assignment['max_score'] ?? 100);
    if ($score !== null) {
        $score = max(0, min($max, $score));
    }

    $stmt = db()->prepare(
        'UPDATE assignment_submissions
         SET score = :score,
             feedback = :feedback,
             status = :status,
             graded_at = NOW()
         WHERE id = :id AND assignment_id = :aid'
    );
    $stmt->execute([
        'score' => $score,
        'feedback' => trim($feedback) !== '' ? trim($feedback) : null,
        'status' => $status,
        'id' => $submissionId,
        'aid' => $assignmentId,
    ]);

    $studentId = (int) ($submission['user_id'] ?? 0);
    if ($studentId > 0 && in_array($status, ['graded', 'returned'], true)) {
        notify_user(
            $studentId,
            'Ödeviniz değerlendirildi',
            (string) ($assignment['title'] ?? 'Ödev'),
            notifications_panel_link('student', 'odevler'),
            'assignment'
        );
    }

    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_stream_submission_file(int $assignmentId, int $submissionId): array
{
    $row = admin_assignment_submission($assignmentId, $submissionId);
    if ($row === null) {
        return ['ok' => false, 'error' => 'Dosya bulunamadı.'];
    }

    $relative = (string) ($row['file_path'] ?? '');
    if ($relative === '') {
        return ['ok' => false, 'error' => 'Yüklenmiş dosya yok.'];
    }

    $abs = security_storage_abs_path($relative, 'uploads/assignments/');
    if ($abs === null || !is_readable($abs)) {
        return ['ok' => false, 'error' => 'Dosya okunamadı.'];
    }

    $name = (string) ($row['original_name'] ?: basename($abs));
    $mime = mime_content_type($abs) ?: 'application/octet-stream';

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) filesize($abs));
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $name) . '"');
    header('X-Content-Type-Options: nosniff');
    readfile($abs);
    exit;
}

/** @return list<array<string, mixed>> */
function admin_certificates(): array
{
    if (!db_available()) {
        return [];
    }

    $stmt = db()->query(
        'SELECT cert.*, u.name AS student_name, u.email AS student_email, c.title AS course_title
         FROM certificates cert
         INNER JOIN users u ON u.id = cert.user_id
         INNER JOIN courses c ON c.id = cert.course_id
         ORDER BY cert.issued_at DESC'
    );

    return $stmt->fetchAll() ?: [];
}

/** @return list<array<string, mixed>> */
function admin_certificate_requests(): array
{
    if (!db_available()) {
        return [];
    }

    $stmt = db()->query(
        'SELECT cr.*, u.name AS student_name, u.email AS student_email, u.tc_kimlik AS student_tc,
                c.title AS course_title
         FROM certificate_requests cr
         INNER JOIN users u ON u.id = cr.user_id
         INNER JOIN courses c ON c.id = cr.course_id
         ORDER BY FIELD(cr.status, "pending", "approved", "rejected"), cr.requested_at DESC'
    );

    return $stmt->fetchAll() ?: [];
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_set_user_status(int $userId, string $status): array
{
    if (!db_available() || $userId < 1) {
        return ['ok' => false, 'error' => 'İşlem yapılamadı.'];
    }

    $allowed = ['pending', 'active', 'inactive', 'banned'];
    if (!in_array($status, $allowed, true)) {
        return ['ok' => false, 'error' => 'Geçersiz durum.'];
    }

    $me = auth_user();
    if ((int) ($me['id'] ?? 0) === $userId) {
        return ['ok' => false, 'error' => 'Kendi hesabınızı pasife alamazsınız.'];
    }

    $stmt = db()->prepare('UPDATE users SET status = :st WHERE id = :id AND role IN ("student","teacher","support")');
    $stmt->execute(['st' => $status, 'id' => $userId]);

    return $stmt->rowCount() > 0 ? ['ok' => true] : ['ok' => false, 'error' => 'Kullanıcı bulunamadı.'];
}

/**
 * Öğrenciler listesi: pasifleştir / aktifleştir / sil.
 *
 * @return array{flash:string,flashType:string}
 */
function admin_handle_students_list_post(): array
{
    $out = ['flash' => '', 'flashType' => 'success'];
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error'];
    }

    $action = (string) ($_POST['action'] ?? '');
    $studentId = (int) ($_POST['student_id'] ?? 0);
    if ($studentId < 1 || admin_user_by_id($studentId, 'student') === null) {
        return ['flash' => 'Öğrenci bulunamadı.', 'flashType' => 'error'];
    }

    if ($action === 'deactivate') {
        $res = admin_set_user_status($studentId, 'inactive');
        $out['flash'] = $res['ok']
            ? 'Öğrenci hesabı pasifleştirildi. İsterseniz daha sonra tekrar aktifleştirebilirsiniz.'
            : ($res['error'] ?? 'Pasifleştirilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'activate') {
        $res = admin_set_user_status($studentId, 'active');
        $out['flash'] = $res['ok']
            ? 'Öğrenci hesabı tekrar aktifleştirildi.'
            : ($res['error'] ?? 'Aktifleştirilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'delete') {
        $res = admin_delete_user($studentId, 'student');
        $out['flash'] = $res['ok']
            ? 'Öğrenci hesabı kalıcı olarak silindi.'
            : ($res['error'] ?? 'Silinemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    }

    return $out;
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_set_course_published(int $courseId, bool $published): array
{
    if (!db_available() || $courseId < 1) {
        return ['ok' => false, 'error' => 'İşlem yapılamadı.'];
    }

    if ($published) {
        $stmt = db()->prepare(
            'UPDATE courses
             SET is_published = 1,
                 approval_status = "approved",
                 reviewed_at = NOW(),
                 reviewed_by = :aid
             WHERE id = :id'
        );
        $stmt->execute([
            'aid' => (int) (auth_user()['id'] ?? 0) ?: null,
            'id' => $courseId,
        ]);
    } else {
        $stmt = db()->prepare(
            'UPDATE courses SET is_published = 0 WHERE id = :id'
        );
        $stmt->execute(['id' => $courseId]);
    }

    return ['ok' => true];
}

/**
 * Kursu ve bağlı kayıtları kalıcı siler (yalnızca yönetici paneli).
 *
 * @return array{ok:bool,error?:string}
 */
function admin_delete_course(int $courseId): array
{
    if (!db_available() || $courseId < 1) {
        return ['ok' => false, 'error' => 'Kurs silinemedi.'];
    }

    $course = admin_course_by_id($courseId);
    if ($course === null) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }

    // Sertifika dosyaları (DB CASCADE; diskteki html/pdf kalmasın)
    try {
        $certs = db()->prepare('SELECT code, html_path FROM certificates WHERE course_id = :id');
        $certs->execute(['id' => $courseId]);
        foreach ($certs->fetchAll(PDO::FETCH_ASSOC) ?: [] as $cert) {
            $code = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) ($cert['code'] ?? '')) ?: '';
            if ($code !== '') {
                $dir = certificate_storage_dir();
                foreach ([$code . '.html', $code . '.pdf', $code . '.pdf.sha256'] as $file) {
                    $abs = $dir . '/' . $file;
                    if (is_file($abs)) {
                        @unlink($abs);
                    }
                }
            }
            $rel = trim((string) ($cert['html_path'] ?? ''));
            if ($rel !== '') {
                $abs = ROOT_PATH . '/storage/' . ltrim($rel, '/');
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }
        }
    } catch (Throwable $e) {
        // certificates tablosu yoksa devam
    }

    $image = trim((string) ($course['image'] ?? ''));

    try {
        $stmt = db()->prepare('DELETE FROM courses WHERE id = :id');
        $stmt->execute(['id' => $courseId]);
    } catch (Throwable $e) {
        error_log('admin_delete_course: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Kurs silinemedi (bağlı kayıtlar).'];
    }

    if ($stmt->rowCount() < 1) {
        return ['ok' => false, 'error' => 'Kurs silinemedi.'];
    }

    if ($image !== '') {
        media_delete_file($image);
    }

    return ['ok' => true];
}

/**
 * Öğretmenin gönderdiği kursu onayla / reddet.
 *
 * @return array{ok:bool,error?:string}
 */
function admin_review_course(int $courseId, string $action, string $note = ''): array
{
    if (!db_available() || $courseId < 1) {
        return ['ok' => false, 'error' => 'İşlem yapılamadı.'];
    }

    $course = admin_course_by_id($courseId);
    if ($course === null) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }

    $adminId = (int) (auth_user()['id'] ?? 0) ?: null;
    $note = trim($note);

    if ($action === 'approve') {
        $stmt = db()->prepare(
            'UPDATE courses
             SET approval_status = "approved",
                 is_published = 1,
                 reviewed_at = NOW(),
                 reviewed_by = :aid,
                 review_note = :note
             WHERE id = :id'
        );
        $stmt->execute([
            'aid' => $adminId,
            'note' => $note !== '' ? $note : null,
            'id' => $courseId,
        ]);

        $teacherId = (int) ($course['created_by'] ?? 0);
        if ($teacherId < 1) {
            $ids = notifications_course_teacher_ids($courseId);
            $teacherId = $ids[0] ?? 0;
        }
        if ($teacherId > 0) {
            notify_user(
                $teacherId,
                'Kursunuz onaylandı',
                (string) ($course['title'] ?? 'Kurs') . ' yayınlandı.',
                notifications_panel_link('teacher', 'panel/kurslar/' . $courseId),
                'course'
            );
        }

        return ['ok' => true];
    }

    if ($action === 'reject') {
        $stmt = db()->prepare(
            'UPDATE courses
             SET approval_status = "rejected",
                 is_published = 0,
                 reviewed_at = NOW(),
                 reviewed_by = :aid,
                 review_note = :note
             WHERE id = :id'
        );
        $stmt->execute([
            'aid' => $adminId,
            'note' => $note !== '' ? $note : 'Yönetim incelemesi sonrası revizyon istendi.',
            'id' => $courseId,
        ]);

        $teacherId = (int) ($course['created_by'] ?? 0);
        if ($teacherId < 1) {
            $ids = notifications_course_teacher_ids($courseId);
            $teacherId = $ids[0] ?? 0;
        }
        if ($teacherId > 0) {
            notify_user(
                $teacherId,
                'Kurs revizyon istedi',
                (string) ($course['title'] ?? 'Kurs') . ' için geri bildirim var.',
                notifications_panel_link('teacher', 'panel/kurslar/' . $courseId),
                'course'
            );
        }

        return ['ok' => true];
    }

    return ['ok' => false, 'error' => 'Geçersiz işlem.'];
}

/** @return list<array<string, mixed>> */
function admin_pending_courses(): array
{
    if (!db_available()) {
        return [];
    }

    $stmt = db()->query(
        'SELECT c.*, cat.name AS category_name, i.name AS instructor_name,
                (SELECT COUNT(*) FROM course_curriculum_weeks w WHERE w.course_id = c.id) AS week_count,
                (SELECT COUNT(*) FROM assignments a WHERE a.course_id = c.id) AS assignment_count,
                (SELECT COUNT(*) FROM exams ex WHERE ex.course_id = c.id) AS exam_count
         FROM courses c
         LEFT JOIN categories cat ON cat.id = c.category_id
         LEFT JOIN instructors i ON i.id = c.instructor_id
         WHERE c.approval_status = "pending"
         ORDER BY c.submitted_at DESC, c.updated_at DESC'
    );

    return $stmt->fetchAll() ?: [];
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_set_exam_status(int $examId, string $status): array
{
    if (!db_available() || $examId < 1) {
        return ['ok' => false, 'error' => 'İşlem yapılamadı.'];
    }

    $allowed = ['draft', 'open', 'closed'];
    if (!in_array($status, $allowed, true)) {
        return ['ok' => false, 'error' => 'Geçersiz durum.'];
    }

    $stmt = db()->prepare('UPDATE exams SET status = :st WHERE id = :id');
    $stmt->execute(['st' => $status, 'id' => $examId]);

    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_set_enrollment_status(int $enrollmentId, string $status): array
{
    if (!db_available() || $enrollmentId < 1) {
        return ['ok' => false, 'error' => 'İşlem yapılamadı.'];
    }

    $allowed = ['active', 'completed', 'cancelled', 'pending'];
    if (!in_array($status, $allowed, true)) {
        return ['ok' => false, 'error' => 'Geçersiz durum.'];
    }

    $stmt = db()->prepare('UPDATE enrollments SET status = :st WHERE id = :id');
    $stmt->execute(['st' => $status, 'id' => $enrollmentId]);

    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string,code?:string}
 */
function admin_review_certificate_request(int $requestId, string $action, string $note = '', ?string $tcKimlik = null): array
{
    if (!db_available() || $requestId < 1) {
        return ['ok' => false, 'error' => 'İşlem yapılamadı.'];
    }

    $stmt = db()->prepare('SELECT * FROM certificate_requests WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $requestId]);
    $row = $stmt->fetch();
    if (!$row || ($row['status'] ?? '') !== 'pending') {
        return ['ok' => false, 'error' => 'Başvuru bulunamadı veya işlenmiş.'];
    }

    $adminId = (int) (auth_user()['id'] ?? 0);

    if ($action === 'approve') {
        $issue = certificate_issue_for_user(
            (int) $row['user_id'],
            (int) $row['course_id'],
            $tcKimlik
        );
        if (!$issue['ok']) {
            return ['ok' => false, 'error' => $issue['error'] ?? 'Sertifika üretilemedi.'];
        }

        $upd = db()->prepare(
            'UPDATE certificate_requests
             SET status = "approved", teacher_note = :note, reviewed_at = NOW(), reviewed_by = :aid
             WHERE id = :id'
        );
        $upd->execute([
            'note' => $note !== '' ? $note : 'Yönetim onayı — sertifika öğrenci paneline teslim edildi.',
            'aid' => $adminId ?: null,
            'id' => $requestId,
        ]);

        return ['ok' => true, 'code' => $issue['code'] ?? null];
    }

    $upd = db()->prepare(
        'UPDATE certificate_requests
         SET status = "rejected", teacher_note = :note, reviewed_at = NOW(), reviewed_by = :aid
         WHERE id = :id'
    );
    $upd->execute([
        'note' => $note !== '' ? $note : 'Başvuru reddedildi.',
        'aid' => $adminId ?: null,
        'id' => $requestId,
    ]);

    return ['ok' => true];
}

/**
 * Yönetim sohbet listesi: kayıtlı öğrenci, öğretmen, müşteri temsilcisi.
 *
 * @return list<array<string, mixed>>
 */
function admin_chat_people(string $q = '', ?int $excludeId = null, string $roleFilter = 'all'): array
{
    $excludeId = $excludeId ?? (int) (auth_user()['id'] ?? 0);
    $roleLabels = support_chat_role_labels();
    $qLower = mb_strtolower(trim($q), 'UTF-8');
    $out = [];

    $sources = [
        'student' => admin_students(),
        'teacher' => admin_teachers(),
        'support' => support_agents(),
    ];

    foreach ($sources as $role => $rows) {
        if ($roleFilter !== 'all' && $roleFilter !== $role) {
            continue;
        }
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id < 1 || $id === $excludeId) {
                continue;
            }
            $name = (string) ($row['name'] ?? '');
            $email = (string) ($row['email'] ?? '');
            $phone = (string) ($row['phone'] ?? '');
            $label = $roleLabels[$role] ?? $role;
            if ($qLower !== '') {
                $hay = mb_strtolower($name . ' ' . $email . ' ' . $phone . ' ' . $label, 'UTF-8');
                if (!str_contains($hay, $qLower)) {
                    continue;
                }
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
                'initials' => $initials !== '' ? $initials : '?',
                'last_message' => '',
                'last_at' => '',
                'unread' => 0,
            ];
        }
    }

    return $out;
}

/**
 * Admin: öğrenciyi kursa kaydet (yayınlanmamış kurslara da izin verir).
 *
 * @return array{ok:bool,error?:string}
 */
function admin_enroll_student(int $userId, int $courseId, string $status = 'active'): array
{
    if (!db_available() || $userId < 1 || $courseId < 1) {
        return ['ok' => false, 'error' => 'Kayıt yapılamadı.'];
    }

    if (admin_user_by_id($userId, 'student') === null) {
        return ['ok' => false, 'error' => 'Öğrenci bulunamadı.'];
    }
    if (admin_course_by_id($courseId) === null) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }

    $allowed = ['active', 'pending', 'completed'];
    if (!in_array($status, $allowed, true)) {
        $status = 'active';
    }

    $exists = db()->prepare(
        'SELECT id, status FROM enrollments WHERE user_id = :uid AND course_id = :cid LIMIT 1'
    );
    $exists->execute(['uid' => $userId, 'cid' => $courseId]);
    $row = $exists->fetch();

    if ($row) {
        $prev = (string) ($row['status'] ?? '');
        $upd = db()->prepare(
            'UPDATE enrollments SET status = :st, enrolled_at = IF(status = "cancelled", NOW(), enrolled_at)
             WHERE id = :id'
        );
        $upd->execute(['st' => $status, 'id' => (int) $row['id']]);
        if ($prev === 'cancelled' && $status !== 'cancelled') {
            $bump = db()->prepare('UPDATE courses SET students_count = students_count + 1 WHERE id = :id');
            $bump->execute(['id' => $courseId]);
        }

        return ['ok' => true];
    }

    $ins = db()->prepare(
        'INSERT INTO enrollments (user_id, course_id, status, progress_percent, enrolled_at)
         VALUES (:uid, :cid, :st, 0, NOW())'
    );
    $ins->execute(['uid' => $userId, 'cid' => $courseId, 'st' => $status]);

    $bump = db()->prepare('UPDATE courses SET students_count = students_count + 1 WHERE id = :id');
    $bump->execute(['id' => $courseId]);

    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string,code?:string}
 */
function admin_issue_certificate(int $userId, int $courseId, ?string $tcKimlik = null, ?string $name = null): array
{
    if (admin_user_by_id($userId, 'student') === null) {
        return ['ok' => false, 'error' => 'Öğrenci bulunamadı.'];
    }
    if (admin_course_by_id($courseId) === null) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }

    $exists = db()->prepare(
        'SELECT id, code FROM certificates WHERE user_id = :uid AND course_id = :cid LIMIT 1'
    );
    $exists->execute(['uid' => $userId, 'cid' => $courseId]);
    $row = $exists->fetch();
    if ($row) {
        return ['ok' => true, 'code' => (string) ($row['code'] ?? '')];
    }

    return certificate_issue_for_user($userId, $courseId, $tcKimlik, $name);
}

/**
 * @return array{exams:list<array<string,mixed>>,assignments:list<array<string,mixed>>}
 */
function admin_student_grades(int $userId): array
{
    $empty = ['exams' => [], 'assignments' => []];
    if (!db_available() || $userId < 1) {
        return $empty;
    }

    try {
        $exams = db()->prepare(
            'SELECT a.id, a.score, a.max_score, a.passed, a.status, a.submitted_at, a.feedback,
                    ex.title AS exam_title, c.title AS course_title
             FROM exam_attempts a
             INNER JOIN exams ex ON ex.id = a.exam_id
             LEFT JOIN courses c ON c.id = ex.course_id
             WHERE a.user_id = :uid AND a.status IN ("submitted","graded")
             ORDER BY COALESCE(a.submitted_at, a.started_at) DESC
             LIMIT 100'
        );
        $exams->execute(['uid' => $userId]);
        $examRows = $exams->fetchAll() ?: [];
    } catch (Throwable $e) {
        $examRows = [];
    }

    try {
        $asg = db()->prepare(
            'SELECT s.id, s.score, s.feedback, s.status, s.graded_at, s.submitted_at,
                    a.title AS assignment_title, a.max_score, c.title AS course_title
             FROM assignment_submissions s
             INNER JOIN assignments a ON a.id = s.assignment_id
             LEFT JOIN courses c ON c.id = a.course_id
             WHERE s.user_id = :uid
             ORDER BY COALESCE(s.graded_at, s.submitted_at) DESC
             LIMIT 100'
        );
        $asg->execute(['uid' => $userId]);
        $asgRows = $asg->fetchAll() ?: [];
    } catch (Throwable $e) {
        $asgRows = [];
    }

    return ['exams' => $examRows, 'assignments' => $asgRows];
}

/**
 * @return list<array<string, mixed>>
 */
function admin_student_sessions(int $userId, int $limit = 50): array
{
    if (!db_available() || $userId < 1) {
        return [];
    }

    try {
        $stmt = db()->prepare(
            'SELECT ls.*, c.title AS course_title, i.name AS instructor_name
             FROM live_sessions ls
             INNER JOIN enrollments e ON e.course_id = ls.course_id
               AND e.user_id = :uid
               AND e.status IN ("active","completed","pending")
             INNER JOIN courses c ON c.id = ls.course_id
             LEFT JOIN instructors i ON i.id = ls.instructor_id
             ORDER BY ls.starts_at DESC
             LIMIT ' . max(1, $limit)
        );
        $stmt->execute(['uid' => $userId]);

        return $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * @return list<array<string, mixed>>
 */
function admin_courses_for_teacher_assign(): array
{
    if (!db_available()) {
        return [];
    }

    $stmt = db()->query(
        'SELECT c.id, c.title, c.instructor_id, c.is_published, i.name AS instructor_name
         FROM courses c
         LEFT JOIN instructors i ON i.id = c.instructor_id
         ORDER BY c.title ASC'
    );

    return $stmt->fetchAll() ?: [];
}

/**
 * @return array{flash:string,flashType:string,revealedPassword:string}
 */
function admin_handle_student_detail_post(int $studentId): array
{
    $out = ['flash' => '', 'flashType' => 'success', 'revealedPassword' => ''];

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }

    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error', 'revealedPassword' => ''];
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update') {
        $res = admin_update_student($studentId, $_POST);
        $out['flash'] = $res['ok'] ? 'Bilgiler güncellendi.' : ($res['error'] ?? 'Güncellenemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'password') {
        $pwd = (string) ($_POST['password'] ?? '');
        $res = admin_set_user_password($studentId, $pwd, 'student');
        if ($res['ok']) {
            $out['flash'] = 'Şifre güncellendi.';
            $out['revealedPassword'] = $pwd;
        } else {
            $out['flash'] = $res['error'] ?? 'Şifre güncellenemedi.';
            $out['flashType'] = 'error';
        }
    } elseif ($action === 'reveal_password') {
        $res = admin_reveal_user_password($studentId, 'student', (string) ($_POST['admin_password'] ?? ''));
        if ($res['ok']) {
            $out['flash'] = 'Şifre doğrulandı ve gösterildi.';
            $out['revealedPassword'] = (string) ($res['password'] ?? '');
        } else {
            $out['flash'] = $res['error'] ?? 'Şifre gösterilemedi.';
            $out['flashType'] = 'error';
        }
    } elseif ($action === 'enroll') {
        $res = admin_enroll_student($studentId, (int) ($_POST['course_id'] ?? 0), (string) ($_POST['status'] ?? 'active'));
        $out['flash'] = $res['ok'] ? 'Kurs kaydı eklendi.' : ($res['error'] ?? 'Kayıt eklenemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'enrollment_status') {
        $res = admin_set_enrollment_status((int) ($_POST['enrollment_id'] ?? 0), (string) ($_POST['status'] ?? ''));
        $out['flash'] = $res['ok'] ? 'Kayıt durumu güncellendi.' : ($res['error'] ?? 'Güncellenemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'issue_certificate') {
        $res = admin_issue_certificate(
            $studentId,
            (int) ($_POST['course_id'] ?? 0),
            trim((string) ($_POST['tc_kimlik'] ?? '')) ?: null,
            trim((string) ($_POST['recipient_name'] ?? '')) ?: null
        );
        if ($res['ok']) {
            $code = (string) ($res['code'] ?? '');
            $out['flash'] = $code !== '' ? ('Sertifika verildi: ' . $code) : 'Sertifika verildi.';
        } else {
            $out['flash'] = $res['error'] ?? 'Sertifika verilemedi.';
            $out['flashType'] = 'error';
        }
    } elseif ($action === 'deactivate') {
        $res = admin_set_user_status($studentId, 'inactive');
        $out['flash'] = $res['ok']
            ? 'Hesap pasifleştirildi. Daha sonra tekrar aktifleştirebilirsiniz.'
            : ($res['error'] ?? 'Pasifleştirilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'activate') {
        $res = admin_set_user_status($studentId, 'active');
        $out['flash'] = $res['ok']
            ? 'Hesap tekrar aktifleştirildi.'
            : ($res['error'] ?? 'Aktifleştirilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'delete') {
        $res = admin_delete_user($studentId, 'student');
        if ($res['ok']) {
            panel_redirect(admin_panel_url('panel/ogrenciler'), 303);
        }
        $out['flash'] = $res['error'] ?? 'Silinemedi.';
        $out['flashType'] = 'error';
    }

    return $out;
}

/**
 * Öğretmenler listesi: pasifleştir / aktifleştir / sil.
 *
 * @return array{flash:string,flashType:string}
 */
function admin_handle_teachers_list_post(): array
{
    $out = ['flash' => '', 'flashType' => 'success'];
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error'];
    }

    $action = (string) ($_POST['action'] ?? '');
    $teacherId = (int) ($_POST['teacher_id'] ?? 0);
    if ($teacherId < 1 || admin_user_by_id($teacherId, 'teacher') === null) {
        return ['flash' => 'Öğretmen bulunamadı.', 'flashType' => 'error'];
    }

    if ($action === 'deactivate') {
        $res = admin_set_user_status($teacherId, 'inactive');
        $out['flash'] = $res['ok']
            ? 'Öğretmen hesabı pasifleştirildi. İsterseniz daha sonra tekrar aktifleştirebilirsiniz.'
            : ($res['error'] ?? 'Pasifleştirilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'activate') {
        $res = admin_set_user_status($teacherId, 'active');
        $out['flash'] = $res['ok']
            ? 'Öğretmen hesabı tekrar aktifleştirildi.'
            : ($res['error'] ?? 'Aktifleştirilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'delete') {
        $res = admin_delete_user($teacherId, 'teacher');
        $out['flash'] = $res['ok']
            ? 'Öğretmen hesabı kalıcı olarak silindi.'
            : ($res['error'] ?? 'Silinemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    }

    return $out;
}

/**
 * @return array{flash:string,flashType:string,revealedPassword:string}
 */
function admin_handle_teacher_detail_post(int $teacherId): array
{
    $out = ['flash' => '', 'flashType' => 'success', 'revealedPassword' => ''];

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }

    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error', 'revealedPassword' => ''];
    }

    $action = (string) ($_POST['action'] ?? '');
    $teacher = admin_teacher_by_id($teacherId);
    $instructorId = (int) ($teacher['instructor_id'] ?? 0);

    if ($action === 'update') {
        $payload = $_POST;
        $oldImage = (string) ($teacher['image'] ?? '');
        $newImage = $oldImage;
        $uploadedPath = null;

        if (!empty($_POST['remove_image'])) {
            $newImage = '';
        }

        $file = $_FILES['image_file'] ?? null;
        if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = media_upload_image($file, 'instructor', (string) ($_POST['name'] ?? $teacher['name'] ?? 'teacher'));
            if (!$up['ok']) {
                $out['flash'] = $up['error'] ?? 'Fotoğraf yüklenemedi.';
                $out['flashType'] = 'error';

                return $out;
            }
            $uploadedPath = (string) ($up['path'] ?? '');
            $newImage = $uploadedPath;
        }

        $payload['image'] = $newImage;
        $res = admin_update_teacher($teacherId, $payload);
        if ($res['ok']) {
            if ($oldImage !== '' && $oldImage !== $newImage) {
                media_delete_file($oldImage);
            }
            $out['flash'] = 'Bilgiler güncellendi.';
        } else {
            if ($uploadedPath) {
                media_delete_file($uploadedPath);
            }
            $out['flash'] = $res['error'] ?? 'Güncellenemedi.';
            $out['flashType'] = 'error';
        }
    } elseif ($action === 'password') {
        $pwd = (string) ($_POST['password'] ?? '');
        $res = admin_set_user_password($teacherId, $pwd, 'teacher');
        if ($res['ok']) {
            $out['flash'] = 'Şifre güncellendi.';
            $out['revealedPassword'] = $pwd;
        } else {
            $out['flash'] = $res['error'] ?? 'Şifre güncellenemedi.';
            $out['flashType'] = 'error';
        }
    } elseif ($action === 'reveal_password') {
        $res = admin_reveal_user_password($teacherId, 'teacher', (string) ($_POST['admin_password'] ?? ''));
        if ($res['ok']) {
            $out['flash'] = 'Şifre doğrulandı ve gösterildi.';
            $out['revealedPassword'] = (string) ($res['password'] ?? '');
        } else {
            $out['flash'] = $res['error'] ?? 'Şifre gösterilemedi.';
            $out['flashType'] = 'error';
        }
    } elseif ($action === 'assign_course') {
        if ($instructorId < 1) {
            $out['flash'] = 'Öğretmenin eğitmen profili yok.';
            $out['flashType'] = 'error';
        } else {
            $res = admin_assign_course_instructor((int) ($_POST['course_id'] ?? 0), $instructorId);
            $out['flash'] = $res['ok'] ? 'Kurs öğretmene atandı.' : ($res['error'] ?? 'Atama yapılamadı.');
            $out['flashType'] = $res['ok'] ? 'success' : 'error';
        }
    } elseif ($action === 'unassign_course') {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $course = admin_course_by_id($courseId);
        if ($course === null || (int) ($course['instructor_id'] ?? 0) !== $instructorId) {
            $out['flash'] = 'Kurs bu öğretmene ait değil.';
            $out['flashType'] = 'error';
        } else {
            $res = admin_assign_course_instructor($courseId, null);
            $out['flash'] = $res['ok'] ? 'Kurs ataması kaldırıldı.' : ($res['error'] ?? 'Kaldırılamadı.');
            $out['flashType'] = $res['ok'] ? 'success' : 'error';
        }
    } elseif ($action === 'deactivate') {
        $res = admin_set_user_status($teacherId, 'inactive');
        $out['flash'] = $res['ok']
            ? 'Hesap pasifleştirildi. Daha sonra tekrar aktifleştirebilirsiniz.'
            : ($res['error'] ?? 'Pasifleştirilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'activate') {
        $res = admin_set_user_status($teacherId, 'active');
        $out['flash'] = $res['ok']
            ? 'Hesap tekrar aktifleştirildi.'
            : ($res['error'] ?? 'Aktifleştirilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'delete') {
        $res = admin_delete_user($teacherId, 'teacher');
        if ($res['ok']) {
            panel_redirect(admin_panel_url('panel/ogretmenler'), 303);
        }
        $out['flash'] = $res['error'] ?? 'Silinemedi.';
        $out['flashType'] = 'error';
    }

    return $out;
}
