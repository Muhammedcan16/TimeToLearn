<?php

$instructorId = teacher_instructor_id() ?? 0;
$teacherId = teacher_user_id();
$flash = '';
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $requestId = (int) ($_POST['request_id'] ?? 0);
        $note = trim((string) ($_POST['note'] ?? ''));
        if (in_array($action, ['approve', 'reject'], true) && $requestId > 0) {
            $res = teacher_review_certificate($teacherId, $requestId, $action, $note);
            if ($res['ok']) {
                $flash = $action === 'approve' ? 'Sertifika onaylandı ve öğrenciye teslim edildi.' : 'Başvuru reddedildi.';
            } else {
                $flash = $res['error'] ?? 'İşlem başarısız.';
                $flashType = 'error';
            }
        }
    }
}

$requests = teacher_certificate_requests($instructorId);
$pending = array_values(array_filter($requests, static fn (array $r): bool => ($r['status'] ?? '') === 'pending'));
$others = array_values(array_filter($requests, static fn (array $r): bool => ($r['status'] ?? '') !== 'pending'));

?>
<div class="sp-page-intro">
    <p>Öğrenci sertifika başvurularını inceleyin, onaylayın veya reddedin.</p>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<?php if ($instructorId < 1): ?>
    <div class="panel-card sp-empty">
        <h3>Eğitmen profili yok</h3>
        <p>Sertifika işlemleri için eğitmen kaydı gerekir.</p>
    </div>
<?php else: ?>
    <section class="sp-courses-block" style="margin-bottom:1.5rem;">
        <h2 class="sp-section-title">Bekleyen talepler (<?= count($pending) ?>)</h2>
        <?php if ($pending === []): ?>
            <div class="panel-card"><p class="panel-muted" style="margin:0;">Bekleyen sertifika talebi yok.</p></div>
        <?php else: ?>
            <div class="sp-cert-grid">
                <?php foreach ($pending as $r): ?>
                    <article class="panel-card sp-cert-card">
                        <p class="sp-kicker" style="color:var(--primary);opacity:1;">Bekliyor</p>
                        <h2><?= e((string) ($r['course_title'] ?? 'Kurs')) ?></h2>
                        <p class="panel-muted"><?= e((string) ($r['student_name'] ?? '')) ?> · <?= e((string) ($r['student_email'] ?? '')) ?></p>
                        <p class="panel-muted">İlerleme %<?= (int) ($r['progress_percent'] ?? 0) ?></p>
                        <?php if (!empty($r['note'])): ?>
                            <p><?= e((string) $r['note']) ?></p>
                        <?php endif; ?>
                        <p class="panel-muted" style="font-size:0.82rem;">
                            Talep: <?= e(date('d.m.Y H:i', strtotime((string) $r['requested_at']))) ?>
                        </p>
                        <form method="post" class="panel-form" style="margin-top:0.85rem;">
                            <?= auth_csrf_field() ?>
                            <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                            <div class="form-group">
                                <label>Not (opsiyonel)</label>
                                <textarea name="note" rows="2" placeholder="Öğrenciye not"></textarea>
                            </div>
                            <div class="sp-course-actions">
                                <button type="submit" name="action" value="approve" class="btn btn-primary btn-sm">Onayla</button>
                                <button type="submit" name="action" value="reject" class="btn btn-outline btn-sm"
                                        data-confirm="Bu sertifika talebini reddetmek istediğinize emin misiniz?"
                                        data-confirm-action="Reddet">Reddet</button>
                            </div>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($others !== []): ?>
        <section class="sp-courses-block">
            <h2 class="sp-section-title">Geçmiş talepler</h2>
            <div class="panel-card ap-table-wrap">
                <table class="ap-table">
                    <thead>
                        <tr>
                            <th>Öğrenci</th>
                            <th>Kurs</th>
                            <th>Durum</th>
                            <th>Tarih</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($others as $r): ?>
                            <tr>
                                <td><?= e((string) ($r['student_name'] ?? '—')) ?></td>
                                <td><?= e((string) ($r['course_title'] ?? '—')) ?></td>
                                <td><?= e((string) ($r['status'] ?? '—')) ?></td>
                                <td><?= !empty($r['reviewed_at']) ? e(date('d.m.Y', strtotime((string) $r['reviewed_at']))) : e(date('d.m.Y', strtotime((string) $r['requested_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>
