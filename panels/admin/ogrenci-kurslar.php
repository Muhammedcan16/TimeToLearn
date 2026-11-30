<?php

declare(strict_types=1);

$studentId = (int) ($studentId ?? 0);
$user = admin_user_by_id($studentId, 'student');
$flash = (string) ($pageFlash ?? '');
$flashType = (string) ($pageFlashType ?? 'success');

if ($user === null) {
    ?>
    <div class="panel-card sp-empty">
        <h3>Öğrenci bulunamadı</h3>
        <p><a href="<?= e(admin_panel_url('panel/ogrenciler')) ?>">Listeye dön</a></p>
    </div>
    <?php
    return;
}

$enrollments = admin_student_enrollments($studentId);
$enrollLabels = [
    'active' => 'Aktif',
    'pending' => 'Bekliyor',
    'completed' => 'Tamamlandı',
    'cancelled' => 'İptal',
];
?>
<div class="panel-hero">
    <div>
        <p class="panel-muted" style="margin:0 0 0.35rem;">
            <a href="<?= e(admin_panel_url('panel/ogrenciler')) ?>">← Öğrenciler</a>
            ·
            <a href="<?= e(admin_panel_url('panel/ogrenciler/' . $studentId)) ?>">Detay</a>
        </p>
        <h2>Kurslar · <?= e((string) $user['name']) ?></h2>
        <p class="panel-muted">Öğrencinin kayıtlı olduğu kurslar ve ilerleme durumu.</p>
    </div>
    <div class="ap-hero-actions">
        <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/ogrenciler/' . $studentId . '/odemeler')) ?>">Ödemeler</a>
        <a class="btn btn-primary btn-sm" href="<?= e(admin_panel_url('panel/ogrenciler/' . $studentId)) ?>">Detay / Düzenle</a>
    </div>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<div class="panel-card ap-table-wrap">
    <?php if ($enrollments === []): ?>
        <p class="panel-muted" style="margin:0;">Bu öğrencinin kayıtlı olduğu kurs yok.</p>
        <p style="margin:0.85rem 0 0;">
            <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/ogrenciler/' . $studentId)) ?>">Detaydan kurs ata</a>
        </p>
    <?php else: ?>
        <table class="ap-table">
            <thead>
                <tr>
                    <th>Kurs</th>
                    <th>Eğitmen</th>
                    <th>Süre / seviye</th>
                    <th>Fiyat</th>
                    <th>İlerleme</th>
                    <th>Kayıt</th>
                    <th>Durum</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($enrollments as $e): ?>
                    <?php
                    $est = (string) ($e['status'] ?? '');
                    $price = isset($e['course_price']) && $e['course_price'] !== null && $e['course_price'] !== ''
                        ? (int) $e['course_price']
                        : null;
                    ?>
                    <tr>
                        <td>
                            <strong><?= e((string) ($e['course_title'] ?? '')) ?></strong>
                            <?php if (!empty($e['course_id'])): ?>
                                <div class="panel-muted" style="font-size:0.78rem;">
                                    <a href="<?= e(admin_panel_url('panel/kurslar/' . (int) $e['course_id'])) ?>">Kurs paneli</a>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><?= e((string) (($e['instructor_name'] ?? '') !== '' ? $e['instructor_name'] : '—')) ?></td>
                        <td>
                            <?= e((string) (($e['course_duration'] ?? '') !== '' ? $e['course_duration'] : '—')) ?>
                            <div class="panel-muted" style="font-size:0.78rem;"><?= e((string) (($e['course_level'] ?? '') !== '' ? $e['course_level'] : '')) ?></div>
                        </td>
                        <td><?= $price !== null ? e(format_price_try($price)) : '—' ?></td>
                        <td>%<?= (int) ($e['progress_percent'] ?? 0) ?></td>
                        <td><?= !empty($e['enrolled_at']) ? e(date('d.m.Y', strtotime((string) $e['enrolled_at']))) : '—' ?></td>
                        <td>
                            <span class="panel-badge<?= $est === 'active' ? ' ap-badge-ok' : ($est === 'cancelled' ? ' ap-badge-cancelled' : '') ?>">
                                <?= e($enrollLabels[$est] ?? $est) ?>
                            </span>
                        </td>
                        <td>
                            <form method="post" class="panel-inline-form">
                                <?= auth_csrf_field() ?>
                                <input type="hidden" name="action" value="enrollment_status">
                                <input type="hidden" name="enrollment_id" value="<?= (int) $e['id'] ?>">
                                <select name="status" class="ap-select">
                                    <?php foreach ($enrollLabels as $val => $lab): ?>
                                        <option value="<?= e($val) ?>" <?= $est === $val ? 'selected' : '' ?>><?= e($lab) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-outline btn-sm">Güncelle</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
