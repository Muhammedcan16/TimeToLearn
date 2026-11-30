<?php

declare(strict_types=1);

$studentId = (int) ($studentId ?? 0);
$user = admin_user_by_id($studentId, 'student');
$flash = (string) ($detailFlash ?? '');
$flashType = (string) ($detailFlashType ?? 'success');
$revealedPassword = (string) ($revealedPassword ?? '');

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
$grades = admin_student_grades($studentId);
$sessions = admin_student_sessions($studentId);
$allCourses = admin_courses();
$certs = function_exists('student_certificates') ? student_certificates($studentId) : [];
$statusLabels = admin_student_status_labels();
$enrollLabels = [
    'active' => 'Aktif',
    'pending' => 'Bekliyor',
    'completed' => 'Tamamlandı',
    'cancelled' => 'İptal',
];
$st = (string) ($user['status'] ?? 'active');

$enrolledCourseIds = [];
foreach ($enrollments as $e) {
    if (in_array((string) ($e['status'] ?? ''), ['active', 'pending', 'completed'], true)) {
        $enrolledCourseIds[(int) $e['course_id']] = true;
    }
}

$certCourseIds = [];
foreach ($certs as $c) {
    $certCourseIds[(int) ($c['course_id'] ?? 0)] = true;
}
?>
<div class="panel-hero">
    <div>
        <p class="panel-muted" style="margin:0 0 0.35rem;"><a href="<?= e(admin_panel_url('panel/ogrenciler')) ?>">← Öğrenciler</a></p>
        <h2><?= e((string) $user['name']) ?></h2>
        <p class="panel-muted">Hesap, kurs/sınıf ataması, notlar ve sertifika.</p>
    </div>
    <div class="ap-hero-meta">
        <span class="panel-badge<?= $st === 'active' ? ' ap-badge-ok' : ($st === 'pending' ? '' : ($st === 'banned' ? ' ap-badge-cancelled' : '')) ?>"><?= e($statusLabels[$st] ?? $st) ?></span>
    </div>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card" style="margin-bottom:1.25rem;">
    <ul class="sp-detail-list">
        <li><span>E-posta</span><strong><?= e((string) $user['email']) ?></strong></li>
        <li><span>Telefon</span><strong><?= e((string) (($user['phone'] ?? '') !== '' ? $user['phone'] : '—')) ?></strong></li>
        <li><span>T.C.</span><strong><?= e((string) (($user['tc_kimlik'] ?? '') !== '' ? $user['tc_kimlik'] : '—')) ?></strong></li>
        <li><span>Kayıt</span><strong><?= e(date('d.m.Y H:i', strtotime((string) $user['created_at']))) ?></strong></li>
        <li><span>Son giriş</span><strong><?= !empty($user['last_login_at']) ? e(date('d.m.Y H:i', strtotime((string) $user['last_login_at']))) : '—' ?></strong></li>
    </ul>
</section>

<?php require __DIR__ . '/_sifre-yonetimi.php'; ?>

<section class="panel-card panel-form" style="margin-bottom:1.25rem;">
    <h2 class="sp-section-title" style="margin-top:0;">Bilgileri düzenle</h2>
    <form method="post">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <div class="ap-form-grid">
            <div class="form-group">
                <label for="name">Ad Soyad</label>
                <input id="name" type="text" name="name" required value="<?= e((string) $user['name']) ?>">
            </div>
            <div class="form-group">
                <label for="email">E-posta</label>
                <input id="email" type="email" name="email" required value="<?= e((string) $user['email']) ?>">
            </div>
            <div class="form-group">
                <label for="phone">Telefon</label>
                <input id="phone" type="text" name="phone" value="<?= e((string) ($user['phone'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="tc">T.C. Kimlik No</label>
                <input id="tc" type="text" name="tc_kimlik" maxlength="11" value="<?= e((string) ($user['tc_kimlik'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="status">Durum</label>
                <select id="status" name="status" class="ap-select" style="width:100%;">
                    <?php foreach ($statusLabels as $val => $lab): ?>
                        <option value="<?= e($val) ?>" <?= $st === $val ? 'selected' : '' ?>><?= e($lab) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Kaydet</button>
    </form>
</section>

<section class="sp-courses-block">
    <h2 class="sp-section-title">Kurs kayıtları</h2>
    <div class="panel-card panel-form" style="margin-bottom:1rem;">
        <form method="post" class="ap-form-grid" style="align-items:end;">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="enroll">
            <div class="form-group">
                <label for="enroll_course">Kurs ata</label>
                <select id="enroll_course" name="course_id" class="ap-select" required style="width:100%;">
                    <option value="">Kurs seçin…</option>
                    <?php foreach ($allCourses as $c): ?>
                        <?php $cid = (int) $c['id']; ?>
                        <option value="<?= $cid ?>" <?= isset($enrolledCourseIds[$cid]) ? 'disabled' : '' ?>>
                            <?= e((string) $c['title']) ?><?= isset($enrolledCourseIds[$cid]) ? ' (kayıtlı)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="enroll_status">Durum</label>
                <select id="enroll_status" name="status" class="ap-select" style="width:100%;">
                    <option value="active">Aktif</option>
                    <option value="pending">Bekliyor</option>
                    <option value="completed">Tamamlandı</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Kaydet</button>
        </form>
    </div>

    <div class="panel-card ap-table-wrap">
        <?php if ($enrollments === []): ?>
            <p class="panel-muted">Kayıt yok.</p>
        <?php else: ?>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Kurs</th>
                        <th>Eğitmen</th>
                        <th>İlerleme</th>
                        <th>Durum</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enrollments as $e): ?>
                        <?php $est = (string) ($e['status'] ?? ''); ?>
                        <tr>
                            <td><?= e((string) ($e['course_title'] ?? '')) ?></td>
                            <td><?= e((string) (($e['instructor_name'] ?? '') !== '' ? $e['instructor_name'] : '—')) ?></td>
                            <td>%<?= (int) ($e['progress_percent'] ?? 0) ?></td>
                            <td><?= e($enrollLabels[$est] ?? $est) ?></td>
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
</section>

<section class="sp-courses-block">
    <h2 class="sp-section-title">Kayıtlı sınıflar</h2>
    <div class="panel-card ap-table-wrap">
        <?php if ($sessions === []): ?>
            <p class="panel-muted">Kayıtlı kurslara bağlı canlı sınıf bulunamadı.</p>
        <?php else: ?>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Sınıf</th>
                        <th>Kurs</th>
                        <th>Eğitmen</th>
                        <th>Başlangıç</th>
                        <th>Durum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sessions as $s): ?>
                        <tr>
                            <td><?= e((string) ($s['title'] ?? '')) ?></td>
                            <td><?= e((string) ($s['course_title'] ?? '')) ?></td>
                            <td><?= e((string) (($s['instructor_name'] ?? '') !== '' ? $s['instructor_name'] : '—')) ?></td>
                            <td><?= !empty($s['starts_at']) ? e(date('d.m.Y H:i', strtotime((string) $s['starts_at']))) : '—' ?></td>
                            <td><?= e((string) ($s['status'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>

<section class="sp-courses-block">
    <h2 class="sp-section-title">Notlar</h2>
    <div class="panel-grid" style="margin-bottom:0;">
        <article class="panel-card ap-table-wrap">
            <h3 style="margin:0 0 0.75rem;font-size:1rem;">Sınavlar</h3>
            <?php if ($grades['exams'] === []): ?>
                <p class="panel-muted">Sınav notu yok.</p>
            <?php else: ?>
                <table class="ap-table">
                    <thead><tr><th>Sınav</th><th>Kurs</th><th>Puan</th><th>Sonuç</th></tr></thead>
                    <tbody>
                        <?php foreach ($grades['exams'] as $ex): ?>
                            <tr>
                                <td><?= e((string) ($ex['exam_title'] ?? '')) ?></td>
                                <td><?= e((string) ($ex['course_title'] ?? '—')) ?></td>
                                <td><?= e((string) ($ex['score'] ?? '—')) ?><?= isset($ex['max_score']) ? ' / ' . (int) $ex['max_score'] : '' ?></td>
                                <td><?= !empty($ex['passed']) ? 'Geçti' : 'Kaldı' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </article>
        <article class="panel-card ap-table-wrap">
            <h3 style="margin:0 0 0.75rem;font-size:1rem;">Ödevler</h3>
            <?php if ($grades['assignments'] === []): ?>
                <p class="panel-muted">Ödev notu yok.</p>
            <?php else: ?>
                <table class="ap-table">
                    <thead><tr><th>Ödev</th><th>Kurs</th><th>Puan</th><th>Durum</th></tr></thead>
                    <tbody>
                        <?php foreach ($grades['assignments'] as $as): ?>
                            <tr>
                                <td><?= e((string) ($as['assignment_title'] ?? '')) ?></td>
                                <td><?= e((string) ($as['course_title'] ?? '—')) ?></td>
                                <td>
                                    <?= $as['score'] !== null && $as['score'] !== '' ? e((string) $as['score']) : '—' ?>
                                    <?= !empty($as['max_score']) ? ' / ' . (int) $as['max_score'] : '' ?>
                                </td>
                                <td><?= e((string) ($as['status'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </article>
    </div>
</section>

<section class="sp-courses-block">
    <h2 class="sp-section-title">Sertifikalar</h2>
    <div class="panel-card panel-form" style="margin-bottom:1rem;">
        <form method="post" class="ap-form-grid" style="align-items:end;">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="issue_certificate">
            <div class="form-group">
                <label for="cert_course">Sertifika ver</label>
                <select id="cert_course" name="course_id" class="ap-select" required style="width:100%;">
                    <option value="">Kurs seçin…</option>
                    <?php foreach ($enrollments as $e): ?>
                        <?php
                        $cid = (int) ($e['course_id'] ?? 0);
                        if ($cid < 1 || (string) ($e['status'] ?? '') === 'cancelled') {
                            continue;
                        }
                        ?>
                        <option value="<?= $cid ?>" <?= isset($certCourseIds[$cid]) ? 'disabled' : '' ?>>
                            <?= e((string) ($e['course_title'] ?? '')) ?><?= isset($certCourseIds[$cid]) ? ' (mevcut)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="cert_tc">T.C. (opsiyonel)</label>
                <input id="cert_tc" type="text" name="tc_kimlik" maxlength="11" value="<?= e((string) ($user['tc_kimlik'] ?? '')) ?>" placeholder="11 hane">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Sertifika ver</button>
        </form>
        <p class="panel-muted" style="margin-top:0.65rem;">Sertifika için geçerli T.C. kimlik no gerekir.</p>
    </div>

    <div class="panel-card">
        <?php if ($certs === []): ?>
            <p class="panel-muted">Sertifika yok.</p>
        <?php else: ?>
            <ul class="sp-detail-list">
                <?php foreach ($certs as $c): ?>
                    <li>
                        <span><?= e((string) ($c['course_title'] ?? '')) ?></span>
                        <strong>
                            <a href="<?= e(admin_panel_url('panel/sertifikalar/' . rawurlencode((string) ($c['code'] ?? '')))) ?>" target="_blank" rel="noopener"><?= e((string) ($c['code'] ?? '')) ?></a>
                        </strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<section class="panel-card" style="margin-top:1.25rem;">
    <h2 class="sp-section-title" style="margin-top:0;">Hesap durumu</h2>
    <p class="panel-muted">Pasif hesap giriş yapamaz; daha sonra tekrar aktifleştirilebilir.</p>
    <div class="sp-course-actions" style="flex-wrap:wrap;gap:0.5rem;">
        <?php if ($st === 'inactive'): ?>
            <form method="post">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="activate">
                <button type="submit" class="btn btn-primary btn-sm">Aktifleştir</button>
            </form>
        <?php else: ?>
            <form method="post">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="deactivate">
                <button type="submit" class="btn btn-outline btn-sm"
                        data-confirm="Bu öğrenci hesabı pasifleştirilsin mi?"
                        data-confirm-action="Pasifleştir">Pasifleştir</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<section class="panel-card" style="margin-top:1.25rem;border-color:#fecaca;">
    <h2 class="sp-section-title" style="margin-top:0;color:#b91c1c;">Tehlikeli alan</h2>
    <p class="panel-muted">Öğrenci hesabını kalıcı siler. Bu işlem geri alınamaz.</p>
    <form method="post">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <button type="submit" class="btn btn-outline btn-sm"
                data-confirm="Bu öğrenci hesabı KALICI olarak silinecek. Emin misiniz?"
                data-confirm-action="Sil">Öğrenciyi sil</button>
    </form>
</section>
