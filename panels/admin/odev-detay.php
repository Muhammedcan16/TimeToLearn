<?php

$assignmentId = (int) ($assignmentId ?? 0);
$assignment = admin_assignment_by_id($assignmentId);
$flash = '';
$flashType = 'success';

if ($assignment === null) {
    ?>
    <div class="panel-card sp-empty">
        <h3>Ödev bulunamadı</h3>
        <p><a href="<?= e(admin_panel_url('panel/odevler')) ?>">Ödev listesine dön</a></p>
    </div>
    <?php
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $scoreRaw = trim((string) ($_POST['score'] ?? ''));
        $score = $scoreRaw === '' ? null : (int) $scoreRaw;
        $res = admin_grade_submission(
            $assignmentId,
            (int) ($_POST['submission_id'] ?? 0),
            $score,
            trim((string) ($_POST['feedback'] ?? '')),
            (string) ($_POST['status'] ?? 'graded')
        );
        if ($res['ok']) {
            $flash = 'Teslim kaydedildi.';
        } else {
            $flash = $res['error'] ?? 'Kaydedilemedi.';
            $flashType = 'error';
        }
    }
}

$submissions = admin_assignment_submissions($assignmentId);
?>
<div class="sp-page-intro">
    <p>
        <a href="<?= e(admin_panel_url('panel/odevler')) ?>">← Ödevler</a>
        · Teslimleri inceleyin, dosyayı indirin ve notlandırın.
    </p>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card" style="margin-bottom:1.25rem;">
    <div class="sp-card-head">
        <h2 style="margin:0;"><?= e($assignment['title']) ?></h2>
        <span class="sp-badge <?= !empty($assignment['is_active']) ? 'is-ok' : 'is-muted' ?>">
            <?= !empty($assignment['is_active']) ? 'Aktif' : 'Pasif' ?>
        </span>
    </div>
    <p class="panel-muted" style="margin-top:0.65rem;">
        <?= e($assignment['course_title']) ?> · Eğitmen: <?= e($assignment['instructor_name'] ?? '—') ?>
    </p>
    <?php if (!empty($assignment['description'])): ?>
        <p><?= nl2br(e((string) $assignment['description'])) ?></p>
    <?php endif; ?>
    <ul class="sp-detail-list">
        <li><span>Son tarih</span><strong><?= !empty($assignment['due_at']) ? e(date('d.m.Y H:i', strtotime((string) $assignment['due_at']))) : '—' ?></strong></li>
        <li><span>Maks. puan</span><strong><?= (int) $assignment['max_score'] ?></strong></li>
        <li><span>Teslim</span><strong><?= count($submissions) ?></strong></li>
    </ul>
</section>

<section class="sp-courses-block">
    <h2 class="sp-section-title">Teslimler</h2>
    <?php if (!$submissions): ?>
        <div class="panel-card"><p class="panel-muted">Henüz teslim yok.</p></div>
    <?php else: ?>
        <div class="sp-assign-list">
            <?php foreach ($submissions as $s): ?>
                <?php $sid = (int) $s['id']; ?>
                <article class="panel-card sp-assign-card">
                    <div>
                        <div class="sp-card-head">
                            <h2 style="margin:0;font-size:1.05rem;"><?= e($s['student_name']) ?></h2>
                            <span class="sp-badge <?= ($s['status'] ?? '') === 'graded' ? 'is-ok' : (($s['status'] ?? '') === 'submitted' ? 'is-warn' : 'is-muted') ?>">
                                <?= e((string) ($s['status'] ?? '—')) ?>
                            </span>
                        </div>
                        <p class="panel-muted"><?= e($s['student_email']) ?></p>
                        <ul class="sp-detail-list">
                            <li><span>Teslim</span><strong><?= e(date('d.m.Y H:i', strtotime((string) $s['submitted_at']))) ?></strong></li>
                            <li><span>Dosya</span><strong><?= e((string) ($s['original_name'] ?? '—')) ?></strong></li>
                            <li><span>Puan</span><strong><?= $s['score'] !== null && $s['score'] !== '' ? (int) $s['score'] : '—' ?></strong></li>
                        </ul>
                        <?php if (!empty($s['note'])): ?>
                            <p><strong>Öğrenci notu:</strong> <?= e((string) $s['note']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($s['feedback'])): ?>
                            <p class="sp-feedback"><strong>Geri bildirim:</strong> <?= e((string) $s['feedback']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($s['file_path'])): ?>
                            <p style="margin-top:0.65rem;">
                                <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/odevler/' . $assignmentId . '/dosya/' . $sid)) ?>">Dosyayı indir</a>
                            </p>
                        <?php endif; ?>
                    </div>
                    <div class="sp-upload-form panel-form">
                        <form method="post">
                            <?= auth_csrf_field() ?>
                            <input type="hidden" name="submission_id" value="<?= $sid ?>">
                            <div class="form-group">
                                <label for="score-<?= $sid ?>">Puan (max <?= (int) $assignment['max_score'] ?>)</label>
                                <input id="score-<?= $sid ?>" type="number" name="score" min="0" max="<?= (int) $assignment['max_score'] ?>" value="<?= $s['score'] !== null && $s['score'] !== '' ? (int) $s['score'] : '' ?>">
                            </div>
                            <div class="form-group">
                                <label for="fb-<?= $sid ?>">Geri bildirim</label>
                                <textarea id="fb-<?= $sid ?>" name="feedback" rows="3"><?= e((string) ($s['feedback'] ?? '')) ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="st-<?= $sid ?>">Durum</label>
                                <select id="st-<?= $sid ?>" name="status" class="ap-select" style="width:100%;">
                                    <?php foreach (['submitted', 'graded', 'returned'] as $st): ?>
                                        <option value="<?= $st ?>" <?= ($s['status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Kaydet</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
