<?php

declare(strict_types=1);

/**
 * Oturum ve panel yetkilendirme (MySQL)
 *
 * Geliştirme: her rol (student/teacher/admin/support) aynı tarayıcıda
 * bağımsız oturum tutabilir; bir panele giriş diğerlerini düşürmez.
 */

function auth_boot(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $secure = function_exists('security_is_https') ? security_is_https() : false;
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => $secure,
            'use_strict_mode' => true,
        ]);
    }

    auth_migrate_legacy_session();
}

/** Eski tek-oturum anahtarını çoklu rol yapısına taşır. */
function auth_migrate_legacy_session(): void
{
    if (!isset($_SESSION['auth_roles']) || !is_array($_SESSION['auth_roles'])) {
        $_SESSION['auth_roles'] = [];
    }

    if (!empty($_SESSION['auth_user']) && is_array($_SESSION['auth_user'])) {
        $role = (string) ($_SESSION['auth_user']['role'] ?? 'student');
        if ($role !== '' && empty($_SESSION['auth_roles'][$role])) {
            $_SESSION['auth_roles'][$role] = $_SESSION['auth_user'];
        }
        unset($_SESSION['auth_user']);
    }
}

function auth_set_context(?string $role): void
{
    $GLOBALS['auth_context_role'] = $role;
}

function auth_context(): ?string
{
    $role = $GLOBALS['auth_context_role'] ?? null;
    if (is_string($role) && $role !== '') {
        return $role;
    }

    $panelRole = $GLOBALS['panelRole'] ?? null;
    if (is_string($panelRole) && $panelRole !== '') {
        return $panelRole;
    }

    return null;
}

function auth_csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

function auth_csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(auth_csrf_token()) . '">';
}

function auth_csrf_validate(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['_csrf'])
        && hash_equals($_SESSION['_csrf'], $token);
}

/** @return list<array<string, mixed>> */
function auth_users(): array
{
    if (!db_available()) {
        return [];
    }

    $stmt = db()->query(
        'SELECT id, name, email, phone, password_hash AS password, role, status, created_at
         FROM users
         ORDER BY id ASC'
    );
    $rows = $stmt->fetchAll();

    return is_array($rows) ? $rows : [];
}

function auth_find_by_email(string $email): ?array
{
    $email = mb_strtolower(trim($email));

    if (!db_available()) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT id, name, email, phone, password_hash AS password, role, status, created_at
         FROM users
         WHERE LOWER(email) = :email
         LIMIT 1'
    );
    $stmt->execute(['email' => $email]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/** Belirli rolün oturum kaydı. */
function auth_role_user(string $role): ?array
{
    auth_migrate_legacy_session();
    $user = $_SESSION['auth_roles'][$role] ?? null;

    return is_array($user) ? $user : null;
}

/**
 * Aktif kullanıcı.
 * $role verilirse o rolün oturumu; yoksa panel bağlamı; o da yoksa öğrenci.
 */
function auth_user(?string $role = null): ?array
{
    $role = $role ?? auth_context() ?? 'student';

    return auth_role_user($role);
}

function auth_check(?string $role = null): bool
{
    if ($role !== null) {
        return auth_role_user($role) !== null;
    }

    auth_migrate_legacy_session();
    foreach (['student', 'teacher', 'admin', 'support'] as $r) {
        if (auth_role_user($r) !== null) {
            return true;
        }
    }

    return false;
}

function auth_role(): ?string
{
    $user = auth_user();

    return is_array($user) ? ($user['role'] ?? null) : null;
}

/** Bu rol için giriş yapılmış mı? */
function auth_is(string $role): bool
{
    return auth_role_user($role) !== null;
}

function auth_login_session(array $user): void
{
    auth_migrate_legacy_session();

    $role = (string) ($user['role'] ?? 'student');
    if ($role === '') {
        $role = 'student';
    }

    // Başka roller açık olsa bile oturum kimliğini yenile (fixation riskini azaltır)
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $_SESSION['auth_roles'][$role] = [
        'id' => $user['id'] ?? null,
        'name' => $user['name'] ?? '',
        'email' => $user['email'] ?? '',
        'phone' => (string) ($user['phone'] ?? ''),
        'role' => $role,
    ];
    auth_set_context($role);

    if (db_available() && !empty($user['id'])) {
        try {
            $stmt = db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
            $stmt->execute(['id' => (int) $user['id']]);
        } catch (Throwable $e) {
            // giriş engellenmesin
        }
    }
}

/**
 * Çıkış. $role verilirse yalnız o paneli kapatır; null ise tüm roller.
 */
function auth_logout(?string $role = null): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    auth_migrate_legacy_session();

    if ($role !== null && $role !== '') {
        unset($_SESSION['auth_roles'][$role]);
        if (auth_context() === $role) {
            auth_set_context(null);
        }

        return;
    }

    $_SESSION['auth_roles'] = [];
    unset($_SESSION['auth_user']);
    auth_set_context(null);

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
    }
    session_destroy();
}

/**
 * @return array{ok: bool, error?: string, user?: array}
 */
function auth_attempt(string $email, string $password, string $expectedRole): array
{
    $email = trim($email);
    $password = (string) $password;

    if ($email === '' || $password === '') {
        return ['ok' => false, 'error' => 'E-posta ve şifre gerekli.'];
    }

    if (function_exists('security_rate_limit') && !security_rate_limit('login:' . $expectedRole, 8, 900)) {
        return ['ok' => false, 'error' => 'Çok fazla deneme. Lütfen birkaç dakika sonra tekrar deneyin.'];
    }

    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı bağlantısı yok. Lütfen daha sonra deneyin.'];
    }

    $user = auth_find_by_email($email);

    if ($user === null || ($user['role'] ?? '') !== $expectedRole) {
        return ['ok' => false, 'error' => 'E-posta veya şifre hatalı.'];
    }

    if (($user['status'] ?? 'active') === 'banned' || ($user['status'] ?? 'active') === 'inactive') {
        return ['ok' => false, 'error' => 'Hesabınız aktif değil.'];
    }
    if (($user['status'] ?? 'active') === 'pending') {
        return ['ok' => false, 'error' => 'Hesabınız ödeme onayı bekliyor. Onay sonrası giriş yapabilirsiniz.'];
    }

    $hash = (string) ($user['password'] ?? '');
    if ($hash === '' || !password_verify($password, $hash)) {
        return ['ok' => false, 'error' => 'E-posta veya şifre hatalı.'];
    }

    auth_login_session($user);

    return ['ok' => true, 'user' => $user];
}

/**
 * @return array{ok: bool, error?: string}
 */
function auth_register_student(string $name, string $email, string $password): array
{
    $name = trim($name);
    $email = mb_strtolower(trim($email));

    if ($name === '' || $email === '' || $password === '') {
        return ['ok' => false, 'error' => 'Tüm alanlar zorunlu.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Geçerli bir e-posta girin.'];
    }

    $minLen = function_exists('security_password_min_length') ? security_password_min_length() : 8;
    if (strlen($password) < $minLen) {
        return ['ok' => false, 'error' => 'Şifre en az ' . $minLen . ' karakter olmalı.'];
    }

    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı bağlantısı yok. Lütfen daha sonra deneyin.'];
    }

    if (auth_find_by_email($email) !== null) {
        return ['ok' => false, 'error' => 'Bu e-posta ile kayıt zaten var.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt = db()->prepare(
            'INSERT INTO users (name, email, password_hash, password_hint, role, status, email_verified_at)
             VALUES (:name, :email, :password_hash, NULL, :role, :status, NOW())'
        );
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'password_hash' => $hash,
            'role' => 'student',
            'status' => 'active',
        ]);

        $user = [
            'id' => (int) db()->lastInsertId(),
            'name' => $name,
            'email' => $email,
            'role' => 'student',
        ];
        auth_login_session($user);

        return ['ok' => true];
    } catch (Throwable $e) {
        error_log('TimeToLearn register: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Kayıt kaydedilemedi. Veritabanı bağlantısını kontrol edin.'];
    }
}

function auth_require(string $role, string $loginPath): void
{
    if (auth_is($role)) {
        auth_set_context($role);

        return;
    }

    header('Location: ' . url(ltrim($loginPath, '/')));
    exit;
}

function auth_find_by_id(int $id): ?array
{
    if ($id < 1 || !db_available()) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT id, name, email, phone, password_hash AS password, role, status, created_at
         FROM users
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/**
 * Oturum açmış kullanıcının kendi profilini günceller.
 * Değişiklik için mevcut şifre zorunlu; yeni şifre boş bırakılabilir.
 *
 * @return array{ok: bool, error?: string, user?: array{id:int,name:string,email:string,phone:string,role:string}}
 */
function auth_update_own_profile(
    int $userId,
    string $role,
    string $name,
    string $email,
    string $phone,
    string $currentPassword,
    string $newPassword = ''
): array {
    $name = trim($name);
    $email = mb_strtolower(trim($email));
    $phone = trim($phone);
    $currentPassword = (string) $currentPassword;
    $newPassword = (string) $newPassword;

    if ($userId < 1 || !in_array($role, ['student', 'teacher', 'admin', 'support'], true)) {
        return ['ok' => false, 'error' => 'Yetkisiz işlem.'];
    }

    if ($name === '' || $email === '') {
        return ['ok' => false, 'error' => 'Ad soyad ve e-posta zorunlu.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Geçerli bir e-posta girin.'];
    }

    if (mb_strlen($name) > 120) {
        return ['ok' => false, 'error' => 'Ad soyad çok uzun.'];
    }

    if (mb_strlen($phone) > 32) {
        return ['ok' => false, 'error' => 'Telefon numarası çok uzun.'];
    }

    if ($currentPassword === '') {
        return ['ok' => false, 'error' => 'Değişiklik için mevcut şifrenizi girin.'];
    }

    $minLen = function_exists('security_password_min_length') ? security_password_min_length() : 8;
    if ($newPassword !== '' && strlen($newPassword) < $minLen) {
        return ['ok' => false, 'error' => 'Yeni şifre en az ' . $minLen . ' karakter olmalı.'];
    }

    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı bağlantısı yok.'];
    }

    $user = auth_find_by_id($userId);
    if ($user === null || (string) ($user['role'] ?? '') !== $role) {
        return ['ok' => false, 'error' => 'Kullanıcı bulunamadı.'];
    }

    $hash = (string) ($user['password'] ?? '');
    if ($hash === '' || !password_verify($currentPassword, $hash)) {
        return ['ok' => false, 'error' => 'Mevcut şifre hatalı.'];
    }

    $emailOwner = auth_find_by_email($email);
    if ($emailOwner !== null && (int) ($emailOwner['id'] ?? 0) !== $userId) {
        return ['ok' => false, 'error' => 'Bu e-posta başka bir hesapta kullanılıyor.'];
    }

    $params = [
        'name' => $name,
        'email' => $email,
        'phone' => $phone !== '' ? $phone : null,
        'id' => $userId,
        'role' => $role,
    ];

    $sql = 'UPDATE users SET name = :name, email = :email, phone = :phone';
    if ($newPassword !== '') {
        $minLen = function_exists('security_password_min_length') ? security_password_min_length() : 8;
        if (strlen($newPassword) < $minLen) {
            return ['ok' => false, 'error' => 'Yeni şifre en az ' . $minLen . ' karakter olmalı.'];
        }
        $sql .= ', password_hash = :password_hash, password_hint = NULL';
        $params['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
    }
    $sql .= ' WHERE id = :id AND role = :role LIMIT 1';

    try {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
    } catch (Throwable $e) {
        error_log('TimeToLearn profile update: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Profil kaydedilemedi.'];
    }

    $updated = [
        'id' => $userId,
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'role' => $role,
    ];

    auth_migrate_legacy_session();
    $_SESSION['auth_roles'][$role] = $updated;
    auth_set_context($role);

    return ['ok' => true, 'user' => $updated];
}

function teacher_path(): string
{
    return resolve_route_slug('teacher', 'TEACHER_PATH', 'egitmen');
}

function admin_path(): string
{
    return resolve_route_slug('admin', 'ADMIN_PATH', 'ttl-yonetim');
}

function support_path(): string
{
    return resolve_route_slug('support', 'SUPPORT_PATH', 'ttl-destek');
}

/** Öğrenci paneli taban yolu (eski: panel) */
function student_path(): string
{
    return resolve_route_slug('student', 'STUDENT_PATH', 'panel');
}

/** Personel panellerinde giriş sonrası uygulama segmenti (eski: panel) */
function panel_inner_path(): string
{
    return resolve_route_slug('panel_inner', 'PANEL_INNER_PATH', 'panel');
}

function auth_login_path(): string
{
    return resolve_route_slug('login', 'AUTH_LOGIN_PATH', 'giris');
}

function auth_register_path(): string
{
    return resolve_route_slug('register', 'AUTH_REGISTER_PATH', 'kayit');
}

function auth_logout_path(): string
{
    return resolve_route_slug('logout', 'AUTH_LOGOUT_PATH', 'cikis');
}

function auth_forgot_path(): string
{
    return resolve_route_slug('forgot', 'AUTH_FORGOT_PATH', 'sifremi-unuttum');
}

function auth_reset_path(): string
{
    return resolve_route_slug('reset', 'AUTH_RESET_PATH', 'sifre-yenile');
}

/**
 * Şifre sıfırlama isteği. E-posta yoksa da aynı genel mesaj (sızdırmaz).
 * MAIL_ENABLED=0 iken yerel test için bağlantıyı da döner.
 *
 * @return array{ok:bool,error?:string,message?:string,dev_link?:string}
 */
function auth_request_password_reset(string $email): array
{
    $email = mb_strtolower(trim($email));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Geçerli bir e-posta girin.'];
    }

    if (function_exists('security_rate_limit') && !security_rate_limit('auth:forgot:' . $email, 5, 900)) {
        return ['ok' => false, 'error' => 'Çok fazla deneme. Lütfen biraz sonra tekrar deneyin.'];
    }

    $generic = 'Eğer bu e-posta ile kayıtlı bir hesap varsa, sıfırlama bağlantısı gönderildi.';

    if (!db_available()) {
        return ['ok' => true, 'message' => $generic];
    }

    $user = auth_find_by_email($email);
    $status = (string) ($user['status'] ?? 'active');
    if ($user === null || in_array($status, ['banned', 'inactive', 'disabled'], true)) {
        return ['ok' => true, 'message' => $generic];
    }

    $devLink = '';

    try {
        $raw = bin2hex(random_bytes(32));
        $hash = hash('sha256', $raw);
        $pdo = db();
        $pdo->prepare('DELETE FROM password_resets WHERE email = :email OR expires_at < NOW()')->execute(['email' => $email]);
        $pdo->prepare(
            'INSERT INTO password_resets (email, token, expires_at) VALUES (:email, :token, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
        )->execute(['email' => $email, 'token' => $hash]);

        $link = absolute_url(reset_url($raw));
        $name = e((string) ($user['name'] ?? 'Merhaba'));
        $site = e((string) (($GLOBALS['config']['name'] ?? 'TimeToLearn')));
        $html = '<p>Merhaba ' . $name . ',</p>'
            . '<p>' . $site . ' hesabınız için şifre sıfırlama talebi aldık.</p>'
            . '<p><a href="' . e($link) . '">Şifrenizi yenilemek için tıklayın</a></p>'
            . '<p>Bu bağlantı 1 saat geçerlidir. Siz talep etmediyseniz bu e-postayı yok sayın.</p>'
            . '<p style="word-break:break-all;font-size:12px;color:#666;">' . e($link) . '</p>';

        $sent = mail_send($email, html_entity_decode($site, ENT_QUOTES, 'UTF-8') . ' — Şifre sıfırlama', $html, "Merhaba,\n\nŞifre sıfırlama: {$link}\n\n1 saat geçerlidir.\n");
        if (!($sent['ok'] ?? false)) {
            error_log('TimeToLearn password reset mail: ' . ($sent['error'] ?? 'fail'));
        }
        // Yalnızca yerel + MAIL_ENABLED=0: ekranda link (canlıda asla)
        if (mail_dev_show_link()) {
            $devLink = $link;
        }
    } catch (Throwable $e) {
        error_log('TimeToLearn password reset: ' . $e->getMessage());
    }

    $out = ['ok' => true, 'message' => $generic];
    if ($devLink !== '' && mail_dev_show_link()) {
        $out['dev_link'] = $devLink;
        $out['message'] = 'Yerel mod: e-posta gönderilmedi (MAIL_ENABLED=0). Aşağıdaki bağlantıyı kullanın (1 saat geçerli).';
    }

    return $out;
}

/**
 * @return array{ok:bool,error?:string}
 */
function auth_reset_password_with_token(string $rawToken, string $password): array
{
    $rawToken = trim($rawToken);
    $password = (string) $password;
    $minLen = security_password_min_length();

    if ($rawToken === '' || !preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
        return ['ok' => false, 'error' => 'Geçersiz veya süresi dolmuş bağlantı.'];
    }
    if (strlen($password) < $minLen) {
        return ['ok' => false, 'error' => 'Şifre en az ' . $minLen . ' karakter olmalı.'];
    }
    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı bağlantısı yok.'];
    }

    if (function_exists('security_rate_limit') && !security_rate_limit('auth:reset:' . substr($rawToken, 0, 16), 10, 900)) {
        return ['ok' => false, 'error' => 'Çok fazla deneme. Lütfen biraz sonra tekrar deneyin.'];
    }

    $hash = hash('sha256', $rawToken);

    try {
        $stmt = db()->prepare(
            'SELECT email FROM password_resets WHERE token = :token AND expires_at > NOW() LIMIT 1'
        );
        $stmt->execute(['token' => $hash]);
        $email = (string) ($stmt->fetchColumn() ?: '');
        if ($email === '') {
            return ['ok' => false, 'error' => 'Geçersiz veya süresi dolmuş bağlantı.'];
        }

        $user = auth_find_by_email($email);
        if ($user === null) {
            return ['ok' => false, 'error' => 'Geçersiz veya süresi dolmuş bağlantı.'];
        }

        $pwHash = password_hash($password, PASSWORD_DEFAULT);
        $upd = db()->prepare(
            'UPDATE users SET password_hash = :hash, password_hint = NULL WHERE id = :id'
        );
        $upd->execute([
            'hash' => $pwHash,
            'id' => (int) ($user['id'] ?? 0),
        ]);

        db()->prepare('DELETE FROM password_resets WHERE email = :email')->execute(['email' => $email]);

        return ['ok' => true];
    } catch (Throwable $e) {
        error_log('TimeToLearn auth_reset_password: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Şifre güncellenemedi. Lütfen tekrar deneyin.'];
    }
}

/**
 * URL slug çözücü: açık .env değeri → URL_SECRET ile HMAC → varsayılan.
 * URL_SECRET doluysa tahmin edilemez opaq yollar üretilir.
 */
function resolve_route_slug(string $key, string $envName, string $fallback): string
{
    $explicit = trim((string) (getenv($envName) ?: ''), "/ \t");
    if ($explicit !== '') {
        return sanitize_route_slug($explicit);
    }

    $secret = trim((string) (getenv('URL_SECRET') ?: ''));
    if ($secret !== '') {
        $raw = hash_hmac('sha256', 'ttl.route.' . $key, $secret, true);
        $slug = substr(rtrim(strtr(base64_encode($raw), '+/', '-_'), '='), 0, 14);

        return sanitize_route_slug($slug !== '' ? $slug : $fallback);
    }

    return sanitize_route_slug($fallback);
}

function sanitize_route_slug(string $slug): string
{
    $slug = trim($slug, "/ \t");
    $slug = preg_replace('#[^A-Za-z0-9_-]+#', '-', $slug) ?? '';
    $slug = trim($slug, '-_');

    return $slug !== '' ? $slug : 'x';
}

/**
 * Panel içi yol kelimeleri (opaque hale getirilecek sabit segmentler).
 *
 * @return list<string>
 */
function panel_path_tokens(): array
{
    static $tokens = null;
    if ($tokens !== null) {
        return $tokens;
    }

    $tokens = [
        'dashboard',
        'kurslar',
        'sinif',
        'odevler',
        'sinavlar',
        'sonuclar',
        'sertifikalar',
        'mesajlar',
        'gorusme',
        'odev',
        'sinav',
        'dosya',
        'yeni',
        'iletisim',
        'siniflar',
        'ogrenciler',
        'dersler',
        'degerlendirmeler',
        'imza',
        'ogretmenler',
        'temsilciler',
        'kuponlar',
        'kategoriler',
        'kesitler',
        'canli-yayinlar',
        'referanslar',
        'yorumlar',
        'kayitlar',
        'muhasebe',
        'randevular',
        'musaitlik',
        'canli-gorusme',
        'odemeler',
        'panel',
    ];

    return $tokens;
}

/** Bilinen yol kelimesini opaque (veya düz) slug'a çevir. */
function panel_opaque_segment(string $plain): string
{
    $plain = trim($plain, "/ \t");
    if ($plain === '' || ctype_digit($plain)) {
        return $plain;
    }

    $secret = trim((string) (getenv('URL_SECRET') ?: ''));
    if ($secret === '') {
        return $plain;
    }

    if (!in_array($plain, panel_path_tokens(), true)) {
        return $plain;
    }

    $raw = hash_hmac('sha256', 'ttl.seg.' . $plain, $secret, true);
    $slug = substr(rtrim(strtr(base64_encode($raw), '+/', '-_'), '='), 0, 12);

    return sanitize_route_slug($slug !== '' ? $slug : $plain);
}

/**
 * Gelen URL segmentini düz kelimeye çevir (opaque veya eski düz isim).
 */
function panel_decode_segment(string $token): string
{
    $token = trim($token, "/ \t");
    if ($token === '' || ctype_digit($token)) {
        return $token;
    }

    $known = panel_path_tokens();
    if (in_array($token, $known, true)) {
        return $token;
    }

    $secret = trim((string) (getenv('URL_SECRET') ?: ''));
    if ($secret === '') {
        return $token;
    }

    static $reverse = null;
    if ($reverse === null) {
        $reverse = [];
        foreach ($known as $plain) {
            $reverse[panel_opaque_segment($plain)] = $plain;
        }
    }

    return $reverse[$token] ?? $token;
}

/** Panel alt yolu encode: kurslar/12/odev → opaque/12/opaque */
function panel_encode_app_path(string $suffix): string
{
    $suffix = trim($suffix, '/');
    if ($suffix === '') {
        return '';
    }

    $parts = explode('/', $suffix);
    $encoded = [];
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $encoded[] = panel_opaque_segment(rawurldecode($part));
    }

    return implode('/', $encoded);
}

/** Panel alt yolu decode */
function panel_decode_app_path(string $suffix): string
{
    $suffix = trim($suffix, '/');
    if ($suffix === '') {
        return '';
    }

    $parts = explode('/', $suffix);
    $decoded = [];
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $decoded[] = panel_decode_segment(rawurldecode($part));
    }

    return implode('/', $decoded);
}

/**
 * Rol paneli route yolu (url() için, BASE_PATH olmadan).
 * $suffix: "panel/kurslar", "kurslar" veya "" kabul eder; "panel" → panel_inner_path().
 * URL_SECRET varken iç sayfa isimleri opaque üretilir.
 */
function panel_app_route(string $role, string $suffix = ''): string
{
    $suffix = trim($suffix, '/');
    $query = '';
    if (str_contains($suffix, '?')) {
        [$suffix, $query] = explode('?', $suffix, 2);
        $suffix = trim($suffix, '/');
        $query = '?' . $query;
    }

    $inner = panel_inner_path();
    if ($suffix === 'panel' || str_starts_with($suffix, 'panel/')) {
        $rest = $suffix === 'panel' ? '' : substr($suffix, strlen('panel/'));
        $suffix = $rest;
    } elseif ($suffix === $inner || str_starts_with($suffix, $inner . '/')) {
        $rest = $suffix === $inner ? '' : substr($suffix, strlen($inner) + 1);
        $suffix = $rest;
    }

    $suffix = panel_encode_app_path($suffix);

    $path = match ($role) {
        'teacher' => $suffix === ''
            ? teacher_path() . '/' . $inner
            : teacher_path() . '/' . $inner . '/' . $suffix,
        'admin' => $suffix === ''
            ? admin_path() . '/' . $inner
            : admin_path() . '/' . $inner . '/' . $suffix,
        'support' => $suffix === ''
            ? support_path() . '/' . $inner
            : support_path() . '/' . $inner . '/' . $suffix,
        default => $suffix === '' ? student_path() : student_path() . '/' . $suffix,
    };

    return $path . $query;
}

function student_panel_url(string $suffix = ''): string
{
    return url(panel_app_route('student', $suffix));
}

function teacher_panel_url(string $suffix = ''): string
{
    $suffix = trim($suffix, '/');
    if ($suffix === '') {
        return url(teacher_path());
    }

    return url(panel_app_route('teacher', $suffix));
}

function admin_panel_url(string $suffix = ''): string
{
    $suffix = trim($suffix, '/');
    if ($suffix === '') {
        return url(admin_path());
    }

    return url(panel_app_route('admin', $suffix));
}

function support_panel_url(string $suffix = ''): string
{
    $suffix = trim($suffix, '/');
    if ($suffix === '') {
        return url(support_path());
    }

    return url(panel_app_route('support', $suffix));
}

function logout_url(?string $role = null): string
{
    $role = $role ?? auth_context();
    $base = auth_logout_path();
    if ($role !== null && $role !== '') {
        return url($base . '?role=' . rawurlencode($role));
    }

    return url($base);
}
