<?php

declare(strict_types=1);

/**
 * Kuponlar — oluşturma, doğrulama, ödeme indirimi
 */

function coupon_normalize_code(string $code): string
{
    $code = mb_strtoupper(trim($code), 'UTF-8');
    $code = preg_replace('/\s+/u', '', $code) ?? '';

    return mb_substr($code, 0, 64);
}

function coupons_available(): bool
{
    if (!db_available()) {
        return false;
    }

    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }

    try {
        db()->query('SELECT 1 FROM coupons LIMIT 1');
        $ok = true;
    } catch (Throwable $e) {
        $ok = false;
    }

    return $ok;
}

/**
 * @return list<array<string, mixed>>
 */
function admin_coupons(): array
{
    if (!coupons_available()) {
        return [];
    }

    $rows = db()->query(
        'SELECT c.*,
                (SELECT COUNT(*) FROM coupon_courses cc WHERE cc.coupon_id = c.id) AS course_link_count
         FROM coupons c
         ORDER BY c.created_at DESC, c.id DESC'
    )->fetchAll() ?: [];

    return $rows;
}

function admin_coupon_by_id(int $id): ?array
{
    if (!coupons_available() || $id < 1) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM coupons WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

function admin_coupon_by_code(string $code): ?array
{
    $code = coupon_normalize_code($code);
    if (!coupons_available() || $code === '') {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM coupons WHERE code = :code LIMIT 1');
    $stmt->execute(['code' => $code]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/**
 * @return list<int>
 */
function admin_coupon_course_ids(int $couponId): array
{
    if (!coupons_available() || $couponId < 1) {
        return [];
    }

    $stmt = db()->prepare('SELECT course_id FROM coupon_courses WHERE coupon_id = :id');
    $stmt->execute(['id' => $couponId]);
    $ids = [];
    foreach ($stmt->fetchAll() ?: [] as $row) {
        $ids[] = (int) ($row['course_id'] ?? 0);
    }

    return array_values(array_filter($ids, static fn(int $id): bool => $id > 0));
}

/**
 * @param list<int|string> $courseIds
 */
function admin_sync_coupon_courses(int $couponId, bool $appliesToAll, array $courseIds): void
{
    if (!coupons_available() || $couponId < 1) {
        return;
    }

    db()->prepare('DELETE FROM coupon_courses WHERE coupon_id = :id')->execute(['id' => $couponId]);

    if ($appliesToAll) {
        return;
    }

    $ins = db()->prepare(
        'INSERT IGNORE INTO coupon_courses (coupon_id, course_id) VALUES (:cid, :course_id)'
    );
    foreach ($courseIds as $courseId) {
        $courseId = (int) $courseId;
        if ($courseId < 1) {
            continue;
        }
        $ins->execute(['cid' => $couponId, 'course_id' => $courseId]);
    }
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string,code?:string,discount_type?:string,discount_value?:int,max_uses?:?int,applies_to_all?:bool,course_ids?:list<int>,starts_at?:?string,ends_at?:?string,is_active?:int,title?:string,note?:string}
 */
function admin_coupon_normalize_payload(array $data): array
{
    $code = coupon_normalize_code((string) ($data['code'] ?? ''));
    if ($code === '') {
        return ['ok' => false, 'error' => 'Kupon kodu gerekli.'];
    }
    if (!preg_match('/^[A-Z0-9_-]{3,64}$/', $code)) {
        return ['ok' => false, 'error' => 'Kod 3–64 karakter; harf, rakam, _ veya - olmalı.'];
    }

    $type = (string) ($data['discount_type'] ?? 'percent');
    if (!in_array($type, ['percent', 'fixed'], true)) {
        $type = 'percent';
    }

    $value = (int) ($data['discount_value'] ?? 0);
    if ($type === 'percent') {
        if ($value < 1 || $value > 100) {
            return ['ok' => false, 'error' => 'Yüzde indirim 1–100 arasında olmalı.'];
        }
    } elseif ($value < 1) {
        return ['ok' => false, 'error' => 'Sabit indirim tutarı en az 1 ₺ olmalı.'];
    }

    $maxUsesRaw = trim((string) ($data['max_uses'] ?? ''));
    $maxUses = null;
    if ($maxUsesRaw !== '') {
        $maxUses = (int) $maxUsesRaw;
        if ($maxUses < 1) {
            return ['ok' => false, 'error' => 'Kullanım limiti en az 1 olmalı (boş = sınırsız).'];
        }
    }

    $appliesToAll = !empty($data['applies_to_all']);
    $courseIds = [];
    if (!$appliesToAll) {
        $raw = $data['course_ids'] ?? [];
        if (!is_array($raw)) {
            $raw = [];
        }
        foreach ($raw as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $courseIds[] = $id;
            }
        }
        $courseIds = array_values(array_unique($courseIds));
        if ($courseIds === []) {
            return ['ok' => false, 'error' => 'En az bir kurs seçin veya “Tüm kurslarda geçerli” işaretleyin.'];
        }
    }

    $startsAt = trim((string) ($data['starts_at'] ?? ''));
    $endsAt = trim((string) ($data['ends_at'] ?? ''));
    if ($startsAt !== '') {
        $startsAt = str_replace('T', ' ', $startsAt);
        if (strlen($startsAt) === 16) {
            $startsAt .= ':00';
        }
        if (strtotime($startsAt) === false) {
            return ['ok' => false, 'error' => 'Geçersiz başlangıç tarihi.'];
        }
    } else {
        $startsAt = null;
    }
    if ($endsAt !== '') {
        $endsAt = str_replace('T', ' ', $endsAt);
        if (strlen($endsAt) === 16) {
            $endsAt .= ':00';
        }
        if (strtotime($endsAt) === false) {
            return ['ok' => false, 'error' => 'Geçersiz bitiş tarihi.'];
        }
    } else {
        $endsAt = null;
    }

    return [
        'ok' => true,
        'code' => $code,
        'title' => trim((string) ($data['title'] ?? '')),
        'discount_type' => $type,
        'discount_value' => $value,
        'max_uses' => $maxUses,
        'applies_to_all' => $appliesToAll,
        'course_ids' => $courseIds,
        'starts_at' => $startsAt,
        'ends_at' => $endsAt,
        'is_active' => !empty($data['is_active']) ? 1 : 0,
        'note' => trim((string) ($data['note'] ?? '')),
    ];
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function admin_create_coupon(array $data): array
{
    if (!coupons_available()) {
        return ['ok' => false, 'error' => 'Kupon tablosu yok. Migration çalıştırın.'];
    }

    $norm = admin_coupon_normalize_payload($data);
    if (!$norm['ok']) {
        return ['ok' => false, 'error' => $norm['error'] ?? 'Geçersiz veri.'];
    }

    if (admin_coupon_by_code($norm['code']) !== null) {
        return ['ok' => false, 'error' => 'Bu kupon kodu zaten kayıtlı.'];
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO coupons
             (code, title, discount_type, discount_value, max_uses, applies_to_all, starts_at, ends_at, is_active, note)
             VALUES
             (:code, :title, :discount_type, :discount_value, :max_uses, :applies_to_all, :starts_at, :ends_at, :is_active, :note)'
        );
        $stmt->execute([
            'code' => $norm['code'],
            'title' => $norm['title'] !== '' ? $norm['title'] : null,
            'discount_type' => $norm['discount_type'],
            'discount_value' => $norm['discount_value'],
            'max_uses' => $norm['max_uses'],
            'applies_to_all' => $norm['applies_to_all'] ? 1 : 0,
            'starts_at' => $norm['starts_at'],
            'ends_at' => $norm['ends_at'],
            'is_active' => $norm['is_active'],
            'note' => $norm['note'] !== '' ? $norm['note'] : null,
        ]);
        $id = (int) db()->lastInsertId();
        admin_sync_coupon_courses($id, (bool) $norm['applies_to_all'], $norm['course_ids']);

        return ['ok' => true, 'id' => $id];
    } catch (Throwable $e) {
        error_log('TimeToLearn create coupon: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Kupon kaydedilemedi.'];
    }
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function admin_update_coupon(int $id, array $data): array
{
    if (!coupons_available() || $id < 1) {
        return ['ok' => false, 'error' => 'Kupon bulunamadı.'];
    }
    if (admin_coupon_by_id($id) === null) {
        return ['ok' => false, 'error' => 'Kupon bulunamadı.'];
    }

    $norm = admin_coupon_normalize_payload($data);
    if (!$norm['ok']) {
        return ['ok' => false, 'error' => $norm['error'] ?? 'Geçersiz veri.'];
    }

    $existing = admin_coupon_by_code($norm['code']);
    if ($existing !== null && (int) $existing['id'] !== $id) {
        return ['ok' => false, 'error' => 'Bu kupon kodu başka bir kayıtta kullanılıyor.'];
    }

    try {
        $stmt = db()->prepare(
            'UPDATE coupons SET
                code = :code,
                title = :title,
                discount_type = :discount_type,
                discount_value = :discount_value,
                max_uses = :max_uses,
                applies_to_all = :applies_to_all,
                starts_at = :starts_at,
                ends_at = :ends_at,
                is_active = :is_active,
                note = :note
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'code' => $norm['code'],
            'title' => $norm['title'] !== '' ? $norm['title'] : null,
            'discount_type' => $norm['discount_type'],
            'discount_value' => $norm['discount_value'],
            'max_uses' => $norm['max_uses'],
            'applies_to_all' => $norm['applies_to_all'] ? 1 : 0,
            'starts_at' => $norm['starts_at'],
            'ends_at' => $norm['ends_at'],
            'is_active' => $norm['is_active'],
            'note' => $norm['note'] !== '' ? $norm['note'] : null,
        ]);
        admin_sync_coupon_courses($id, (bool) $norm['applies_to_all'], $norm['course_ids']);

        return ['ok' => true];
    } catch (Throwable $e) {
        error_log('TimeToLearn update coupon: ' . $e->getMessage());

        return ['ok' => false, 'error' => 'Kupon güncellenemedi.'];
    }
}

/**
 * @return array{ok:bool,error?:string}
 */
function admin_delete_coupon(int $id): array
{
    if (!coupons_available() || $id < 1) {
        return ['ok' => false, 'error' => 'Kupon bulunamadı.'];
    }

    try {
        $stmt = db()->prepare('DELETE FROM coupons WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Kupon silinemedi.'];
    }
}

function coupon_usage_reserved(int $couponId): int
{
    if (!coupons_available() || $couponId < 1) {
        return 0;
    }

    try {
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM payments
             WHERE coupon_id = :cid AND status IN ("pending","paid","partial")'
        );
        $stmt->execute(['cid' => $couponId]);

        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        $stmt = db()->prepare('SELECT used_count FROM coupons WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $couponId]);

        return (int) ($stmt->fetchColumn() ?: 0);
    }
}

/**
 * Kuponu kurs tutarına uygular.
 *
 * @return array{
 *   ok:bool,
 *   error?:string,
 *   coupon_id?:int,
 *   code?:string,
 *   discount_type?:string,
 *   discount_value?:int,
 *   discount_amount?:int,
 *   original_amount?:int,
 *   final_amount?:int,
 *   label?:string
 * }
 */
function coupon_apply(string $code, int $courseId, int $originalAmount): array
{
    $code = coupon_normalize_code($code);
    if ($code === '') {
        return ['ok' => false, 'error' => 'Kupon kodu girin.'];
    }
    if ($courseId < 1) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }
    if ($originalAmount < 0) {
        return ['ok' => false, 'error' => 'Geçersiz tutar.'];
    }

    $coupon = admin_coupon_by_code($code);
    if ($coupon === null) {
        return ['ok' => false, 'error' => 'Kupon bulunamadı.'];
    }
    if (empty($coupon['is_active'])) {
        return ['ok' => false, 'error' => 'Bu kupon pasif.'];
    }

    $now = time();
    $starts = !empty($coupon['starts_at']) ? strtotime((string) $coupon['starts_at']) : null;
    $ends = !empty($coupon['ends_at']) ? strtotime((string) $coupon['ends_at']) : null;
    if ($starts !== null && $starts !== false && $now < $starts) {
        return ['ok' => false, 'error' => 'Bu kupon henüz geçerli değil.'];
    }
    if ($ends !== null && $ends !== false && $now > $ends) {
        return ['ok' => false, 'error' => 'Bu kuponun süresi dolmuş.'];
    }

    $maxUses = $coupon['max_uses'] !== null ? (int) $coupon['max_uses'] : null;
    if ($maxUses !== null && $maxUses > 0) {
        $used = coupon_usage_reserved((int) $coupon['id']);
        if ($used >= $maxUses) {
            return ['ok' => false, 'error' => 'Kupon kullanım limitine ulaşıldı.'];
        }
    }

    $appliesAll = !empty($coupon['applies_to_all']);
    if (!$appliesAll) {
        $ids = admin_coupon_course_ids((int) $coupon['id']);
        if (!in_array($courseId, $ids, true)) {
            return ['ok' => false, 'error' => 'Bu kupon seçilen kurs için geçerli değil.'];
        }
    }

    $type = (string) ($coupon['discount_type'] ?? 'percent');
    $value = (int) ($coupon['discount_value'] ?? 0);
    if ($type === 'percent') {
        $discount = (int) floor($originalAmount * $value / 100);
        $label = '%' . $value . ' indirim';
    } else {
        $discount = min($originalAmount, $value);
        $label = format_price_try($value) . ' indirim';
    }
    $discount = max(0, min($originalAmount, $discount));
    $final = max(0, $originalAmount - $discount);

    return [
        'ok' => true,
        'coupon_id' => (int) $coupon['id'],
        'code' => (string) $coupon['code'],
        'discount_type' => $type,
        'discount_value' => $value,
        'discount_amount' => $discount,
        'original_amount' => $originalAmount,
        'final_amount' => $final,
        'label' => $label,
    ];
}

function coupon_increment_usage(int $couponId): void
{
    if (!coupons_available() || $couponId < 1) {
        return;
    }

    try {
        db()->prepare(
            'UPDATE coupons SET used_count = used_count + 1 WHERE id = :id'
        )->execute(['id' => $couponId]);
    } catch (Throwable $e) {
        // ignore
    }
}

function coupon_discount_label(array $coupon): string
{
    $type = (string) ($coupon['discount_type'] ?? 'percent');
    $value = (int) ($coupon['discount_value'] ?? 0);

    if ($type === 'percent') {
        return '%' . $value;
    }

    return format_price_try($value);
}
