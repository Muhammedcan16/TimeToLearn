<?php

declare(strict_types=1);

/**
 * Site ziyaretçisi ↔ müşteri temsilcisi canlı sohbet
 */

function guest_chat_normalize_phone(string $phone): string
{
    $phone = trim($phone);
    $digits = preg_replace('/\D+/', '', $phone) ?? '';

    return $digits;
}

/** Temsilci “online” sayılma süresi (sn). */
function guest_chat_online_ttl(): int
{
    return 120;
}

/**
 * Ziyaretçiye gösterilen temsilci adı: ad açık, soyadın ilk harfi + yıldız.
 * Örn. "Ayşe Yılmaz" → "Ayşe Y*****"
 */
function guest_chat_mask_person_name(string $fullName): string
{
    $fullName = trim(preg_replace('/\s+/u', ' ', $fullName) ?? '');
    if ($fullName === '') {
        return 'Müşteri Temsilcisi';
    }

    $parts = preg_split('/\s+/u', $fullName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if ($parts === []) {
        return 'Müşteri Temsilcisi';
    }
    if (count($parts) === 1) {
        return $parts[0];
    }

    $surname = (string) array_pop($parts);
    $given = implode(' ', $parts);
    $first = mb_substr($surname, 0, 1);
    $restLen = max(mb_strlen($surname) - 1, 1);

    return $given . ' ' . $first . str_repeat('*', $restLen);
}

/**
 * Sık sorulan sorular (çevrimdışı bot).
 *
 * @return list<array{id:string,q:string,a:string}>
 */
function guest_chat_faq_items(): array
{
    return [
        [
            'id' => 'nasil',
            'q' => 'TimeToLearn nasıl çalışır?',
            'a' => 'Kurs seçip kayıt olursunuz; ödeme onayından sonra öğrenci paneli açılır. Canlı derslere katılır, ödev ve sınavları paneldan takip eder, programı tamamlayınca sertifikanızı alırsınız.',
        ],
        [
            'id' => 'canli',
            'q' => 'Dersler canlı mı, kayıt mı?',
            'a' => 'Dersler canlı ve etkileşimlidir. Kaçırdığınız oturumların kayıtlarına öğrenci panelinden tekrar erişirsiniz.',
        ],
        [
            'id' => 'odeme',
            'q' => 'Ödeme nasıl yapılır? Sertifika alıyor muyum?',
            'a' => 'Kart veya havale ile ödeme yapabilirsiniz; onay sonrası erişim açılır. Programı başarıyla tamamlayanlara doğrulanabilir TimeToLearn sertifikası düzenlenir.',
        ],
        [
            'id' => 'destek',
            'q' => 'Hangi seviyeye uygunum? Destek nasıl alırım?',
            'a' => 'Her kursun seviyesi sayfasında belirtilir; emin değilseniz alan keşfi quiz’ini deneyin veya ön görüşme randevusu alın. Bu sohbet ve iletişim formu ile de yazabilirsiniz.',
        ],
    ];
}

function guest_chat_faq_by_id(string $id): ?array
{
    foreach (guest_chat_faq_items() as $item) {
        if ($item['id'] === $id) {
            return $item;
        }
    }

    return null;
}

function guest_chat_touch_presence(int $userId): void
{
    if (!db_available() || $userId < 1) {
        return;
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO support_presence (user_id, last_seen_at)
             VALUES (:id, NOW())
             ON DUPLICATE KEY UPDATE last_seen_at = NOW()'
        );
        $stmt->execute(['id' => $userId]);
    } catch (Throwable $e) {
        error_log('TimeToLearn guest_chat_touch_presence: ' . $e->getMessage());
    }
}

/**
 * @return list<array{id:int,name:string,open_count:int}>
 */
function guest_chat_online_agents(): array
{
    if (!db_available()) {
        return [];
    }

    $ttl = guest_chat_online_ttl();

    try {
        $stmt = db()->prepare(
            'SELECT u.id, u.name,
                    (SELECT COUNT(*) FROM guest_chat_sessions s
                      WHERE s.assigned_agent_id = u.id AND s.status = "open") AS open_count
             FROM users u
             INNER JOIN support_presence p ON p.user_id = u.id
             WHERE u.role = "support"
               AND u.status = "active"
               AND p.last_seen_at >= (NOW() - INTERVAL :ttl SECOND)
             ORDER BY open_count ASC, u.name ASC'
        );
        $stmt->bindValue('ttl', $ttl, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'open_count' => (int) ($row['open_count'] ?? 0),
            ];
        }

        return $out;
    } catch (Throwable $e) {
        error_log('TimeToLearn guest_chat_online_agents: ' . $e->getMessage());

        return [];
    }
}

function guest_chat_has_online_agent(): bool
{
    return guest_chat_online_agents() !== [];
}

/**
 * @return array{ok:bool,error?:string,session?:array<string,mixed>,mode?:string,faqs?:list}
 */
function guest_chat_start(string $name, string $phone): array
{
    if (!db_available()) {
        return ['ok' => false, 'error' => 'Şu an sohbet açılamıyor. Lütfen daha sonra deneyin.'];
    }

    $name = trim($name);
    $phoneRaw = trim($phone);
    $phoneDigits = guest_chat_normalize_phone($phoneRaw);

    if ($name === '' || mb_strlen($name) < 2) {
        return ['ok' => false, 'error' => 'Lütfen ad soyadınızı yazın.'];
    }
    if (mb_strlen($name) > 120) {
        return ['ok' => false, 'error' => 'Ad soyad çok uzun.'];
    }
    if (strlen($phoneDigits) < 10) {
        return ['ok' => false, 'error' => 'Geçerli bir telefon numarası girin.'];
    }
    if (strlen($phoneDigits) > 15) {
        return ['ok' => false, 'error' => 'Telefon numarası geçersiz.'];
    }

    try {
        $online = guest_chat_online_agents();
        $mode = $online !== [] ? 'live' : 'bot';
        $agentId = $online !== [] ? (int) $online[0]['id'] : null;
        $agentName = $online !== [] ? (string) $online[0]['name'] : '';

        $token = bin2hex(random_bytes(32));
        $stmt = db()->prepare(
            'INSERT INTO guest_chat_sessions
                (token, visitor_name, visitor_phone, status, mode, assigned_agent_id, last_message_at)
             VALUES
                (:token, :name, :phone, "open", :mode, :agent, NOW())'
        );
        $stmt->execute([
            'token' => $token,
            'name' => $name,
            'phone' => $phoneRaw,
            'mode' => $mode,
            'agent' => $agentId,
        ]);
        $id = (int) db()->lastInsertId();

        $agentDisplay = guest_chat_mask_person_name($agentName);
        if ($mode === 'live') {
            $welcome = 'Merhaba ' . $name . '! Size ' . $agentDisplay
                . ' yardımcı olacak. Sorunuzu yazabilirsiniz.';
        } else {
            $welcome = 'Merhaba ' . $name . '! Şu an tüm temsilcilerimiz meşgul veya çevrimdışı. '
                . 'Aşağıdaki sık sorulan sorulardan birini seçebilir veya mesaj bırakabilirsiniz; '
                . 'temsilci bağlandığında sizinle ilgilenecektir.';
        }
        guest_chat_insert_message($id, 'agent', null, $welcome);

        $session = guest_chat_session_by_id($id);
        if ($session === null) {
            return ['ok' => false, 'error' => 'Oturum oluşturulamadı.'];
        }

        if ($mode === 'live') {
            $link = notifications_panel_link('support', 'panel/canli-gorusme/' . $id);
            $body = $name . ' canlı sohbete bağlandı.';
            if ($agentId !== null && $agentId > 0) {
                notify_user($agentId, 'Yeni canlı sohbet', $body, $link, 'guest_chat');
            } else {
                notify_role('support', 'Yeni canlı sohbet', $body, $link, 'guest_chat');
            }
            notify_role('admin', 'Yeni canlı sohbet', $body, notifications_panel_link('admin', 'panel/canli-gorusme/' . $id), 'guest_chat');
        }

        $payload = [
            'ok' => true,
            'session' => guest_chat_public_session($session, true),
            'mode' => $mode,
        ];
        if ($mode === 'bot') {
            $payload['faqs'] = array_map(
                static fn(array $f): array => ['id' => $f['id'], 'q' => $f['q']],
                guest_chat_faq_items()
            );
        }

        return $payload;
    } catch (Throwable $e) {
        error_log('TimeToLearn guest_chat_start: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Sohbet başlatılamadı. Tablolar kurulmuş mu? (guest_chat migration)'];
    }
}

/**
 * @param array<string,mixed> $session
 * @return array<string,mixed>
 */
function guest_chat_public_session(array $session, bool $forVisitor = false): array
{
    $agentName = (string) ($session['agent_name'] ?? '');
    $display = $agentName !== '' ? guest_chat_mask_person_name($agentName) : '';

    return [
        'id' => (int) ($session['id'] ?? 0),
        'token' => (string) ($session['token'] ?? ''),
        'status' => (string) ($session['status'] ?? ''),
        'mode' => (string) ($session['mode'] ?? 'live'),
        'visitor_name' => (string) ($session['visitor_name'] ?? ''),
        'visitor_phone' => (string) ($session['visitor_phone'] ?? ''),
        'assigned_agent_id' => isset($session['assigned_agent_id']) ? (int) $session['assigned_agent_id'] : null,
        // Ziyaretçiye asla tam soyad verilmez
        'agent_name' => $forVisitor ? $display : $agentName,
        'agent_display_name' => $display,
    ];
}

function guest_chat_session_by_token(string $token): ?array
{
    if (!db_available() || $token === '' || strlen($token) !== 64) {
        return null;
    }

    try {
        $stmt = db()->prepare(
            'SELECT s.*, a.name AS agent_name
             FROM guest_chat_sessions s
             LEFT JOIN users a ON a.id = s.assigned_agent_id
             WHERE s.token = :token LIMIT 1'
        );
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    } catch (Throwable $e) {
        error_log('TimeToLearn guest_chat_session_by_token: ' . $e->getMessage());

        return null;
    }
}

function guest_chat_session_by_id(int $id): ?array
{
    if (!db_available() || $id < 1) {
        return null;
    }

    try {
        $stmt = db()->prepare(
            'SELECT s.*, a.name AS agent_name
             FROM guest_chat_sessions s
             LEFT JOIN users a ON a.id = s.assigned_agent_id
             WHERE s.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * @return array{ok:bool,error?:string,message?:array<string,mixed>,bot_message?:array<string,mixed>}
 */
function guest_chat_visitor_send(string $token, string $body, ?string $faqId = null, ?array $file = null): array
{
    $session = guest_chat_session_by_token($token);
    if ($session === null) {
        return ['ok' => false, 'error' => 'Sohbet oturumu bulunamadı.'];
    }
    if ((string) ($session['status'] ?? '') !== 'open') {
        return ['ok' => false, 'error' => 'Bu sohbet kapatılmış. Yeni bir sohbet başlatabilirsiniz.'];
    }

    $faqId = $faqId !== null ? trim($faqId) : '';
    $body = trim($body);
    $faq = $faqId !== '' ? guest_chat_faq_by_id($faqId) : null;

    if ($faq !== null) {
        $body = $faq['q'];
    }

    $hasFile = is_array($file) && (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
    if ($body === '' && !$hasFile) {
        return ['ok' => false, 'error' => 'Mesaj veya dosya gerekli.'];
    }
    if (mb_strlen($body) > 4000) {
        return ['ok' => false, 'error' => 'Mesaj çok uzun.'];
    }

    $msg = guest_chat_insert_message((int) $session['id'], 'visitor', null, $body, $file);
    if ($msg === null) {
        return ['ok' => false, 'error' => 'Mesaj gönderilemedi.'];
    }
    if (!empty($msg['_error'])) {
        return ['ok' => false, 'error' => (string) $msg['_error']];
    }

    $out = ['ok' => true, 'message' => guest_chat_public_message($msg, true, $token)];

    $mode = (string) ($session['mode'] ?? 'live');
    if ($mode === 'bot') {
        $reply = guest_chat_bot_reply_text($body !== '' ? $body : 'Dosya gönderildi', $faq);
        $botMsg = guest_chat_insert_message((int) $session['id'], 'agent', null, $reply);
        if ($botMsg !== null) {
            $out['bot_message'] = guest_chat_public_message($botMsg, true, $token);
        }
    } else {
        $sid = (int) $session['id'];
        $name = (string) ($session['visitor_name'] ?? 'Ziyaretçi');
        $previewBody = $body !== '' ? $body : ((string) ($msg['attachment_name'] ?? 'Dosya'));
        $preview = mb_strlen($previewBody) > 80 ? mb_substr($previewBody, 0, 80) . '…' : $previewBody;
        $link = notifications_panel_link('support', 'panel/canli-gorusme/' . $sid);
        $agentId = (int) ($session['assigned_agent_id'] ?? 0);
        if ($agentId > 0) {
            notify_user($agentId, 'Canlı sohbet mesajı', $name . ': ' . $preview, $link, 'guest_chat');
        } else {
            notify_role('support', 'Canlı sohbet mesajı', $name . ': ' . $preview, $link, 'guest_chat');
        }
        notify_role('admin', 'Canlı sohbet mesajı', $name . ': ' . $preview, notifications_panel_link('admin', 'panel/canli-gorusme/' . $sid), 'guest_chat');
    }

    return $out;
}

function guest_chat_bot_reply_text(string $visitorBody, ?array $faq = null): string
{
    if ($faq !== null) {
        return $faq['a'] . "\n\nBaşka bir sorunuz varsa aşağıdaki seçeneklerden birini kullanabilir veya yazabilirsiniz.";
    }

    $lower = mb_strtolower($visitorBody, 'UTF-8');
    foreach (guest_chat_faq_items() as $item) {
        $qLower = mb_strtolower($item['q'], 'UTF-8');
        if ($qLower !== '' && (str_contains($lower, mb_substr($qLower, 0, 18)) || str_contains($qLower, $lower))) {
            return $item['a'] . "\n\nBaşka bir sorunuz olursa seçeneklerden devam edebilirsiniz.";
        }
        // anahtar kelime eşleşmeleri
        $needles = match ($item['id']) {
            'canli' => ['canlı', 'canli', 'kayıt', 'kayit'],
            'sertifika' => ['sertifika'],
            'seviye' => ['seviye', 'uygunum'],
            'kacirma' => ['kaçır', 'kacir'],
            'giris' => ['giriş', 'giris', 'nasıl giriş'],
            'odeme' => ['ödeme', 'odeme', 'havale', 'kart'],
            'randevu' => ['randevu', 'görüşme', 'gorusme'],
            default => [],
        };
        foreach ($needles as $n) {
            if (str_contains($lower, $n)) {
                return $item['a'] . "\n\nBaşka bir sorunuz olursa seçeneklerden devam edebilirsiniz.";
            }
        }
    }

    return 'Mesajınızı aldık. Temsilcilerimiz şu an çevrimdışı; en kısa sürede dönüş yapacağız. '
        . 'Hemen yanıt için aşağıdaki sık sorulan sorulardan birini seçebilir veya siteden ön görüşme randevusu alabilirsiniz.';
}

/**
 * @return array{ok:bool,error?:string,message?:array<string,mixed>}
 */
function guest_chat_agent_reply(int $sessionId, int $agentUserId, string $body, ?array $file = null): array
{
    $session = guest_chat_session_by_id($sessionId);
    if ($session === null) {
        return ['ok' => false, 'error' => 'Sohbet bulunamadı.'];
    }
    if ((string) ($session['status'] ?? '') !== 'open') {
        return ['ok' => false, 'error' => 'Bu sohbet kapatılmış.'];
    }

    $body = trim($body);
    $hasFile = is_array($file) && (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
    if ($body === '' && !$hasFile) {
        return ['ok' => false, 'error' => 'Mesaj veya dosya gerekli.'];
    }
    if (mb_strlen($body) > 4000) {
        return ['ok' => false, 'error' => 'Mesaj çok uzun.'];
    }

    $msg = guest_chat_insert_message($sessionId, 'agent', $agentUserId, $body, $file);
    if ($msg === null) {
        return ['ok' => false, 'error' => 'Mesaj gönderilemedi.'];
    }
    if (!empty($msg['_error'])) {
        return ['ok' => false, 'error' => (string) $msg['_error']];
    }

    try {
        $stmt = db()->prepare(
            'UPDATE guest_chat_sessions
             SET assigned_agent_id = COALESCE(assigned_agent_id, :aid),
                 mode = "live"
             WHERE id = :id'
        );
        $stmt->execute(['aid' => $agentUserId, 'id' => $sessionId]);
    } catch (Throwable $e) {
        // ignore
    }

    guest_chat_touch_presence($agentUserId);

    $msg['agent_name'] = (string) (auth_user()['name'] ?? '');

    return ['ok' => true, 'message' => guest_chat_public_message($msg)];
}

/**
 * @param array<string,mixed>|null $file $_FILES item
 * @return array<string,mixed>|null
 */
function guest_chat_insert_message(int $sessionId, string $sender, ?int $agentUserId, string $body, ?array $file = null): ?array
{
    if (!db_available() || $sessionId < 1 || !in_array($sender, ['visitor', 'agent'], true)) {
        return null;
    }

    chat_attachment_ensure_columns();

    $attachment = null;
    $hasFile = is_array($file) && (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
    if ($hasFile) {
        $stored = chat_store_attachment($file, 'guest');
        if (!($stored['ok'] ?? false)) {
            return ['_error' => (string) ($stored['error'] ?? 'Dosya yüklenemedi.')];
        }
        $attachment = $stored;
        if (trim($body) === '') {
            $body = '📎 ' . (string) ($stored['name'] ?? 'Dosya');
        }
    }

    try {
        $pdo = db();
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'INSERT INTO guest_chat_messages
                (session_id, sender, agent_user_id, body, attachment_path, attachment_name, attachment_mime, attachment_size)
             VALUES
                (:sid, :sender, :agent, :body, :apath, :aname, :amime, :asize)'
        );
        $stmt->execute([
            'sid' => $sessionId,
            'sender' => $sender,
            'agent' => $agentUserId,
            'body' => $body,
            'apath' => $attachment['path'] ?? null,
            'aname' => $attachment['name'] ?? null,
            'amime' => $attachment['mime'] ?? null,
            'asize' => $attachment['size'] ?? null,
        ]);
        $id = (int) $pdo->lastInsertId();
        $upd = $pdo->prepare('UPDATE guest_chat_sessions SET last_message_at = NOW() WHERE id = :id');
        $upd->execute(['id' => $sessionId]);
        $pdo->commit();

        return [
            'id' => $id,
            'session_id' => $sessionId,
            'sender' => $sender,
            'agent_user_id' => $agentUserId,
            'body' => $body,
            'attachment_path' => $attachment['path'] ?? null,
            'attachment_name' => $attachment['name'] ?? null,
            'attachment_mime' => $attachment['mime'] ?? null,
            'attachment_size' => $attachment['size'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
            'agent_name' => null,
        ];
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        error_log('TimeToLearn guest_chat_insert_message: ' . $e->getMessage());

        return null;
    }
}

/**
 * @return list<array<string,mixed>>
 */
function guest_chat_messages(int $sessionId, int $afterId = 0): array
{
    if (!db_available() || $sessionId < 1) {
        return [];
    }

    try {
        $sql = 'SELECT m.id, m.session_id, m.sender, m.agent_user_id, m.body,
                       m.attachment_path, m.attachment_name, m.attachment_mime, m.attachment_size,
                       m.created_at, u.name AS agent_name
                FROM guest_chat_messages m
                LEFT JOIN users u ON u.id = m.agent_user_id
                WHERE m.session_id = :sid';
        $params = ['sid' => $sessionId];
        if ($afterId > 0) {
            $sql .= ' AND m.id > :after';
            $params['after'] = $afterId;
        }
        $sql .= ' ORDER BY m.id ASC';

        chat_attachment_ensure_columns();
        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

function guest_chat_mark_read_visitor(int $sessionId): void
{
    if (!db_available() || $sessionId < 1) {
        return;
    }
    try {
        $stmt = db()->prepare(
            'UPDATE guest_chat_messages
             SET read_by_visitor_at = NOW()
             WHERE session_id = :sid AND sender = "agent" AND read_by_visitor_at IS NULL'
        );
        $stmt->execute(['sid' => $sessionId]);
    } catch (Throwable $e) {
        // ignore
    }
}

function guest_chat_mark_read_agent(int $sessionId): void
{
    if (!db_available() || $sessionId < 1) {
        return;
    }
    try {
        $stmt = db()->prepare(
            'UPDATE guest_chat_messages
             SET read_by_agent_at = NOW()
             WHERE session_id = :sid AND sender = "visitor" AND read_by_agent_at IS NULL'
        );
        $stmt->execute(['sid' => $sessionId]);
    } catch (Throwable $e) {
        // ignore
    }
}

/**
 * @return array{ok:bool,error?:string}
 */
function guest_chat_close(int $sessionId): array
{
    $session = guest_chat_session_by_id($sessionId);
    if ($session === null) {
        return ['ok' => false, 'error' => 'Sohbet bulunamadı.'];
    }
    if ((string) ($session['status'] ?? '') === 'closed') {
        return ['ok' => true];
    }
    try {
        $stmt = db()->prepare(
            'UPDATE guest_chat_sessions SET status = "closed", closed_at = NOW() WHERE id = :id'
        );
        $stmt->execute(['id' => $sessionId]);

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Kapatılamadı.'];
    }
}

/**
 * Ziyaretçi kendi sohbetini token ile sonlandırır.
 *
 * @return array{ok:bool,error?:string}
 */
function guest_chat_visitor_close(string $token): array
{
    $session = guest_chat_session_by_token($token);
    if ($session === null) {
        return ['ok' => false, 'error' => 'Sohbet oturumu bulunamadı.'];
    }

    $sid = (int) $session['id'];
    if ((string) ($session['status'] ?? '') !== 'closed') {
        guest_chat_insert_message(
            $sid,
            'agent',
            null,
            'Ziyaretçi görüşmeyi sonlandırdı. İyi günler dileriz.'
        );
        $closed = guest_chat_close($sid);
        if (!($closed['ok'] ?? false)) {
            return $closed;
        }

        $agentId = (int) ($session['assigned_agent_id'] ?? 0);
        $name = (string) ($session['visitor_name'] ?? 'Ziyaretçi');
        $link = notifications_panel_link('support', 'panel/canli-gorusme/' . $sid);
        $body = $name . ' görüşmeyi sonlandırdı.';
        if ($agentId > 0) {
            notify_user($agentId, 'Canlı sohbet kapandı', $body, $link, 'guest_chat');
        } else {
            notify_role('support', 'Canlı sohbet kapandı', $body, $link, 'guest_chat');
        }
    }

    return ['ok' => true];
}

/**
 * @return list<array<string,mixed>>
 */
function guest_chat_list_sessions(string $status = 'open', int $limit = 80): array
{
    if (!db_available()) {
        return [];
    }

    $limit = max(1, min(200, $limit));
    try {
        if ($status === 'all') {
            $stmt = db()->prepare(
                'SELECT s.*,
                        (SELECT COUNT(*) FROM guest_chat_messages m
                          WHERE m.session_id = s.id AND m.sender = "visitor" AND m.read_by_agent_at IS NULL) AS unread_count,
                        a.name AS agent_name
                 FROM guest_chat_sessions s
                 LEFT JOIN users a ON a.id = s.assigned_agent_id
                 ORDER BY COALESCE(s.last_message_at, s.created_at) DESC
                 LIMIT ' . $limit
            );
            $stmt->execute();
        } else {
            $stmt = db()->prepare(
                'SELECT s.*,
                        (SELECT COUNT(*) FROM guest_chat_messages m
                          WHERE m.session_id = s.id AND m.sender = "visitor" AND m.read_by_agent_at IS NULL) AS unread_count,
                        a.name AS agent_name
                 FROM guest_chat_sessions s
                 LEFT JOIN users a ON a.id = s.assigned_agent_id
                 WHERE s.status = :st
                 ORDER BY COALESCE(s.last_message_at, s.created_at) DESC
                 LIMIT ' . $limit
            );
            $stmt->execute(['st' => $status === 'closed' ? 'closed' : 'open']);
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        error_log('TimeToLearn guest_chat_list_sessions: ' . $e->getMessage());

        return [];
    }
}

function guest_chat_unread_for_agents(): int
{
    if (!db_available()) {
        return 0;
    }
    try {
        $stmt = db()->query(
            'SELECT COUNT(*) FROM guest_chat_messages m
             INNER JOIN guest_chat_sessions s ON s.id = m.session_id
             WHERE s.status = "open" AND m.sender = "visitor" AND m.read_by_agent_at IS NULL'
        );

        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * @return array{ok:bool,error?:string,messages?:list,session?:array,sessions?:list,archived?:list,unread?:int,online_count?:int}
 */
function guest_chat_agent_poll(?int $sessionId, int $afterId = 0): array
{
    $sessions = guest_chat_list_sessions_brief('open', 40);
    $archived = guest_chat_list_sessions_brief('closed', 80);
    $meta = [
        'sessions' => $sessions,
        'archived' => $archived,
        'unread' => guest_chat_unread_for_agents(),
        'online_count' => count(guest_chat_online_agents()),
    ];

    if ($sessionId !== null && $sessionId > 0) {
        $session = guest_chat_session_by_id($sessionId);
        if ($session === null) {
            return ['ok' => false, 'error' => 'Sohbet bulunamadı.'] + $meta;
        }
        if ((string) ($session['status'] ?? '') === 'open') {
            guest_chat_mark_read_agent($sessionId);
        }
        $messages = guest_chat_messages($sessionId, $afterId);

        return [
            'ok' => true,
            'session' => guest_chat_public_session($session),
            'messages' => array_map('guest_chat_public_message', $messages),
        ] + $meta;
    }

    return [
        'ok' => true,
        'messages' => [],
    ] + $meta;
}

/**
 * @return list<array<string,mixed>>
 */
function guest_chat_list_sessions_brief(string $status = 'open', int $limit = 40): array
{
    $rows = guest_chat_list_sessions($status, $limit);
    $out = [];
    foreach ($rows as $row) {
        $out[] = [
            'id' => (int) $row['id'],
            'visitor_name' => (string) $row['visitor_name'],
            'visitor_phone' => (string) $row['visitor_phone'],
            'status' => (string) $row['status'],
            'mode' => (string) ($row['mode'] ?? 'live'),
            'unread_count' => (int) ($row['unread_count'] ?? 0),
            'last_message_at' => (string) ($row['last_message_at'] ?? $row['created_at'] ?? ''),
            'closed_at' => (string) ($row['closed_at'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'agent_name' => (string) ($row['agent_name'] ?? ''),
        ];
    }

    return $out;
}

/**
 * @param array<string,mixed> $msg
 * @return array<string,mixed>
 */
function guest_chat_public_message(array $msg, bool $forVisitor = false, string $token = ''): array
{
    $agentName = (string) ($msg['agent_name'] ?? '');
    $att = chat_attachment_public($msg);
    $msgId = (int) ($msg['id'] ?? 0);
    if ($att !== null && $msgId > 0) {
        $att['url'] = chat_attachment_download_url_guest($msgId, $forVisitor ? $token : '');
    }

    return [
        'id' => $msgId,
        'session_id' => (int) ($msg['session_id'] ?? 0),
        'sender' => (string) ($msg['sender'] ?? ''),
        'body' => (string) ($msg['body'] ?? ''),
        'created_at' => (string) ($msg['created_at'] ?? ''),
        'agent_name' => $forVisitor && $agentName !== ''
            ? guest_chat_mask_person_name($agentName)
            : $agentName,
        'attachment' => $att,
    ];
}

/**
 * @return array{ok:bool,error?:string,session?:array,messages?:list,mode?:string,faqs?:list}
 */
function guest_chat_visitor_poll(string $token, int $afterId = 0): array
{
    $session = guest_chat_session_by_token($token);
    if ($session === null) {
        return ['ok' => false, 'error' => 'Sohbet oturumu bulunamadı.'];
    }

    $sid = (int) $session['id'];
    guest_chat_mark_read_visitor($sid);
    $messages = guest_chat_messages($sid, $afterId);
    $mode = (string) ($session['mode'] ?? 'live');

    $out = [
        'ok' => true,
        'session' => guest_chat_public_session($session, true),
        'messages' => array_map(
            static fn(array $m): array => guest_chat_public_message($m, true, $token),
            $messages
        ),
        'mode' => $mode,
        'online' => guest_chat_has_online_agent(),
    ];
    if ($mode === 'bot') {
        $out['faqs'] = array_map(
            static fn(array $f): array => ['id' => $f['id'], 'q' => $f['q']],
            guest_chat_faq_items()
        );
    }

    return $out;
}

/**
 * @return array{ok:bool,online:bool,online_count:int,status_text:string,faqs:list}
 */
function guest_chat_status_payload(): array
{
    $online = guest_chat_online_agents();
    $count = count($online);
    $isOnline = $count > 0;

    return [
        'ok' => true,
        'online' => $isOnline,
        'online_count' => $count,
        'status_text' => $isOnline
            ? ($count === 1
                ? 'Aktif müşteri temsilcimiz çevrimiçi. Bilgilerinizden sonra canlı bağlanırsınız'
                : $count . ' aktif müşteri temsilcimiz çevrimiçi. Bilgilerinizden sonra canlı bağlanırsınız')
            : 'Şu an temsilci çevrimdışı. Bilgiden sonra SSS ile yardımcı oluruz',
        'faqs' => array_map(
            static fn(array $f): array => ['id' => $f['id'], 'q' => $f['q']],
            guest_chat_faq_items()
        ),
    ];
}
