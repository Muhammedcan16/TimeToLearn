<?php

declare(strict_types=1);

$studentId = (int) ($studentId ?? 0);
$sekme = (string) ($sekme ?? 'kurslar');
$allowedTabs = ['kurslar', 'odevler', 'sinavlar', 'devam'];
if (!in_array($sekme, $allowedTabs, true)) {
    $sekme = 'kurslar';
}

$flash = (string) ($pageFlash ?? '');
$flashType = (string) ($pageFlashType ?? 'success');
$student = teacher_student_by_id($studentId);

if ($student === null) {
    ?>
    <div class="panel-card sp-empty">
        <h3>Öğrenci bulunamadı</h3>
        <p>Bu öğrenci sizin kurslarınıza kayıtlı değil.</p>
        <p><a href="<?= e(teacher_panel_url('panel/ogrenciler')) ?>">Listeye dön</a></p>
    </div>
    <?php
    return;
}

$tabUrl = static function (string $tab) use ($studentId): string {
    return teacher_panel_url('panel/ogrenciler/' . $studentId . '?sekme=' . rawurlencode($tab));
};

$enrollments = teacher_student_enrollments($studentId);
$assignments = $sekme === 'odevler' ? teacher_student_assignments($studentId) : [];
$exams = $sekme === 'sinavlar' ? teacher_student_exams($studentId) : [];
$attendance = $sekme === 'devam' ? teacher_student_attendance($studentId) : [];

$enrollLabels = [
    'active' => 'Aktif',
    'pending' => 'Bekliyor',
    'completed' => 'Tamamlandı',
];
$tabs = [
    'kurslar' => 'Kurslar',
    'odevler' => 'Ödevler',
    'sinavlar' => 'Sınavlar',
    'devam' => 'Yoklama',
];
?>
<div class="panel-hero">
    <div>
        <p class="panel-muted" style="margin:0 0 0.35rem;"><a href="<?= e(teacher_panel_url('panel/ogrenciler')) ?>">← Öğrenciler</a></p>
        <h2><?= e((string) $student['name']) ?></h2>
        <p class="panel-muted"><?= e((string) $student['email']) ?></p>
    </div>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<nav class="tp-wizard" aria-label="Öğrenci takibi">
    <ol class="tp-wizard-steps tp-wizard-steps-4">
        <?php $tabIndex = 0; foreach ($tabs as $key => $label): $tabIndex++; ?>
            <li class="tp-wizard-step <?= $sekme === $key ? 'is-active' : '' ?>">
                <a href="<?= e($tabUrl($key)) ?>">
                    <span class="tp-wizard-num"><?= $tabIndex ?></span>
                    <span class="tp-wizard-copy">
                        <strong><?= e($label) ?></strong>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>

<?php if ($sekme === 'kurslar'): ?>
    <section class="panel-card ap-table-wrap">
        <h2 class="sp-section-title" style="margin-top:0;">Kayıtlı kurslar</h2>
        <?php if ($enrollments === []): ?>
            <p class="panel-muted" style="margin:0;">Kurs kaydı yok.</p>
        <?php else: ?>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Kurs</th>
                        <th>Durum</th>
                        <th>İlerleme</th>
                        <th>Kayıt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enrollments as $e): ?>
                        <tr>
                            <td><strong><?= e((string) ($e['course_title'] ?? '')) ?></strong></td>
                            <td><?= e($enrollLabels[(string) ($e['status'] ?? '')] ?? (string) ($e['status'] ?? '—')) ?></td>
                            <td>%<?= (int) ($e['progress_percent'] ?? 0) ?></td>
                            <td><?= !empty($e['enrolled_at']) ? e(date('d.m.Y', strtotime((string) $e['enrolled_at']))) : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

<?php elseif ($sekme === 'odevler'): ?>
    <section class="panel-card ap-table-wrap">
        <h2 class="sp-section-title" style="margin-top:0;">Ödevler</h2>
        <?php if ($assignments === []): ?>
            <p class="panel-muted" style="margin:0;">Bu öğrenciye ait ödev kaydı yok.</p>
        <?php else: ?>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Ödev</th>
                        <th>Kurs</th>
                        <th>Durum</th>
                        <th>Puan</th>
                        <th>Teslim</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $a): ?>
                        <?php
                        $st = (string) ($a['submission_status'] ?? '');
                        $hasSub = !empty($a['submission_id']);
                        ?>
                        <tr>
                            <td><strong><?= e((string) $a['title']) ?></strong></td>
                            <td><?= e((string) ($a['course_title'] ?? '')) ?></td>
                            <td>
                                <?php if (!$hasSub): ?>
                                    <span class="sp-badge is-warn">Teslim yok</span>
                                <?php elseif ($st === 'graded'): ?>
                                    <span class="sp-badge is-ok">Notlandı</span>
                                <?php elseif ($st === 'submitted'): ?>
                                    <span class="sp-badge is-warn">Bekliyor</span>
                                <?php else: ?>
                                    <span class="sp-badge is-muted"><?= e($st) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($a['score'] !== null && $a['score'] !== ''): ?>
                                    <?= (int) $a['score'] ?> / <?= (int) $a['max_score'] ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td><?= !empty($a['submitted_at']) ? e(date('d.m.Y H:i', strtotime((string) $a['submitted_at']))) : '—' ?></td>
                            <td>
                                <?php if ($hasSub): ?>
                                    <a class="btn btn-outline btn-sm"
                                       href="<?= e(teacher_panel_url('panel/degerlendirmeler/odev/' . (int) $a['submission_id'])) ?>">
                                        Aç
                                    </a>
                                <?php else: ?>
                                    <a class="btn btn-outline btn-sm" href="<?= e(teacher_panel_url('panel/odevler/' . (int) $a['id'])) ?>">Ödev</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

<?php elseif ($sekme === 'sinavlar'): ?>
    <section class="panel-card ap-table-wrap">
        <h2 class="sp-section-title" style="margin-top:0;">Sınavlar</h2>
        <?php if ($exams === []): ?>
            <p class="panel-muted" style="margin:0;">Bu öğrenciye ait sınav kaydı yok.</p>
        <?php else: ?>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Sınav</th>
                        <th>Kurs</th>
                        <th>Durum</th>
                        <th>Skor</th>
                        <th>Teslim</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($exams as $ex): ?>
                        <?php
                        $pending = !empty($ex['pending_review']);
                        $attemptId = (int) ($ex['attempt_id'] ?? 0);
                        $ast = (string) ($ex['attempt_status'] ?? '');
                        ?>
                        <tr>
                            <td><strong><?= e((string) $ex['title']) ?></strong></td>
                            <td><?= e((string) ($ex['course_title'] ?? '')) ?></td>
                            <td>
                                <?php if ($attemptId < 1): ?>
                                    <span class="sp-badge is-warn">Girmedi</span>
                                <?php elseif ($ast === 'in_progress'): ?>
                                    <span class="sp-badge is-muted">Devam ediyor</span>
                                <?php elseif ($pending): ?>
                                    <span class="sp-badge is-warn">Değerlendirme bekliyor</span>
                                <?php elseif ($ast === 'graded'): ?>
                                    <span class="sp-badge is-ok"><?= !empty($ex['passed']) ? 'Geçti' : 'Kaldı' ?></span>
                                <?php else: ?>
                                    <span class="sp-badge is-muted"><?= e($ast !== '' ? $ast : 'Teslim') ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($pending): ?>
                                    Bekliyor
                                <?php elseif ($ex['score'] !== null && $ex['score'] !== ''): ?>
                                    %<?= (int) $ex['score'] ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= !empty($ex['submitted_at'])
                                    ? e(date('d.m.Y H:i', strtotime((string) $ex['submitted_at'])))
                                    : '—' ?>
                            </td>
                            <td>
                                <?php if ($attemptId > 0): ?>
                                    <a class="btn btn-outline btn-sm"
                                       href="<?= e(teacher_panel_url('panel/degerlendirmeler/sinav/' . $attemptId)) ?>">
                                        Aç
                                    </a>
                                <?php else: ?>
                                    <a class="btn btn-outline btn-sm" href="<?= e(teacher_panel_url('panel/sinavlar/' . (int) $ex['id'])) ?>">Sınav</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

<?php else: ?>
    <section class="panel-card ap-table-wrap">
        <h2 class="sp-section-title" style="margin-top:0;">Ders devamlılığı</h2>
        <p class="panel-muted">Canlı oturumlara katılım. Yoklama işaretleyerek takip edebilirsiniz.</p>
        <?php if ($attendance === []): ?>
            <p class="panel-muted" style="margin:0;">Bu öğrencinin kurslarında canlı oturum yok.</p>
        <?php else: ?>
            <?php
            $presentCount = 0;
            $pastCount = 0;
            $now = time();
            foreach ($attendance as $row) {
                $starts = strtotime((string) ($row['starts_at'] ?? '')) ?: 0;
                if ($starts > 0 && $starts <= $now) {
                    $pastCount++;
                    if (!empty($row['joined_at']) || !empty($row['attendance_id'])) {
                        $presentCount++;
                    }
                }
            }
            ?>
            <p class="panel-muted" style="margin:0 0 1rem;">
                Geçmiş oturumlar: <?= $presentCount ?> / <?= $pastCount ?> katılım
                <?php if ($pastCount > 0): ?>
                    (<?= (int) round(($presentCount / $pastCount) * 100) ?>%)
                <?php endif; ?>
            </p>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Oturum</th>
                        <th>Kurs</th>
                        <th>Tarih</th>
                        <th>Durum</th>
                        <th>Yoklama</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendance as $row): ?>
                        <?php
                        $present = !empty($row['joined_at']) || !empty($row['attendance_id']);
                        $sid = (int) ($row['session_id'] ?? 0);
                        ?>
                        <tr>
                            <td><strong><?= e((string) ($row['session_title'] ?? 'Ders')) ?></strong></td>
                            <td><?= e((string) ($row['course_title'] ?? '')) ?></td>
                            <td><?= !empty($row['starts_at']) ? e(date('d.m.Y H:i', strtotime((string) $row['starts_at']))) : '—' ?></td>
                            <td>
                                <?php if ($present): ?>
                                    <span class="sp-badge is-ok">Katıldı</span>
                                <?php else: ?>
                                    <span class="sp-badge is-warn">Yok</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="post" style="display:inline;">
                                    <?= auth_csrf_field() ?>
                                    <input type="hidden" name="action" value="mark_attendance">
                                    <input type="hidden" name="session_id" value="<?= $sid ?>">
                                    <?php if ($present): ?>
                                        <input type="hidden" name="present" value="0">
                                        <button type="submit" class="btn btn-outline btn-sm">Yok say</button>
                                    <?php else: ?>
                                        <input type="hidden" name="present" value="1">
                                        <button type="submit" class="btn btn-primary btn-sm">Katıldı</button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
<?php endif; ?>
