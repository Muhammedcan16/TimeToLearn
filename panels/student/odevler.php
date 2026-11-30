<?php

$uid = student_id();
$flash = '';
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $aid = (int) ($_POST['assignment_id'] ?? 0);
        $note = trim((string) ($_POST['note'] ?? ''));
        $result = student_submit_assignment($uid, $aid, $_FILES['homework'] ?? [], $note);
        if ($result['ok']) {
            $flash = 'Ödevin yüklendi.';
        } else {
            $flash = $result['error'] ?? 'Yükleme başarısız.';
            $flashType = 'error';
        }
    }
}

$assignments = student_assignments($uid);
$pendingCount = 0;
foreach ($assignments as $row) {
    $sub = (string) ($row['submission_status'] ?? '');
    $resubmit = !empty($row['resubmit_allowed']);
    $gradedLocked = !empty($row['submission_id'])
        && in_array($sub, ['graded', 'returned'], true)
        && !$resubmit;
    if (!$gradedLocked && (empty($row['submission_id']) || $resubmit)) {
        $pendingCount++;
    }
}

$statusTr = static function (string $status): string {
    return match ($status) {
        'submitted' => 'Teslim edildi',
        'graded' => 'Değerlendirildi',
        'returned' => 'İade edildi',
        'pending' => 'Bekliyor',
        default => $status !== '' ? $status : 'Teslim edildi',
    };
};

?>
<div class="sp-page-intro">
    <p>Ödevlerini buradan yükle. PDF, ZIP veya doküman kabul edilir (max 25 MB).</p>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<?php if (!$assignments): ?>
    <div class="panel-card sp-empty">
        <div class="sp-empty-icon"><?= panel_nav_icon('task') ?></div>
        <h3>Tanımlı ödev yok</h3>
        <p>Eğitmen ödev verdiğinde yükleme alanı burada açılır.</p>
    </div>
<?php else: ?>
    <?php if ($pendingCount > 0): ?>
        <div class="sp-assign-summary-bar">
            <strong><?= (int) $pendingCount ?></strong>
            <span>teslim edilmesi gereken ödev</span>
        </div>
    <?php endif; ?>

    <div class="sp-assign-list" data-assign-list>
        <?php foreach ($assignments as $a): ?>
            <?php
            $subStatus = (string) ($a['submission_status'] ?? '');
            $resubmitAllowed = !empty($a['resubmit_allowed']);
            $gradedLocked = !empty($a['submission_id'])
                && in_array($subStatus, ['graded', 'returned'], true)
                && !$resubmitAllowed;
            $pastDue = !empty($a['due_at']) && strtotime((string) $a['due_at']) < time();
            $needsSubmit = !$gradedLocked && (empty($a['submission_id']) || $resubmitAllowed);
            $countdown = $needsSubmit ? student_due_countdown(isset($a['due_at']) ? (string) $a['due_at'] : null) : null;

            $badgeClass = 'is-warn';
            $badgeLabel = 'Bekliyor';
            if ($gradedLocked) {
                $badgeClass = 'is-ok';
                $badgeLabel = 'Değerlendirildi';
            } elseif ($resubmitAllowed) {
                $badgeClass = 'is-warn';
                $badgeLabel = 'Yeniden yükleme açık';
            } elseif (!empty($a['submission_id'])) {
                $badgeClass = 'is-ok';
                $badgeLabel = 'Teslim edildi';
            } elseif ($pastDue) {
                $badgeClass = 'is-danger';
                $badgeLabel = 'Süre doldu';
            }

            $isOpen = $needsSubmit && !($pastDue && empty($a['submission_id']) && !$resubmitAllowed);
            ?>
            <details class="panel-card sp-assign-item<?= $needsSubmit ? ' is-pending' : '' ?>"<?= $isOpen ? ' open' : '' ?>>
                <summary class="sp-assign-summary">
                    <div class="sp-assign-summary-text">
                        <strong><?= e($a['title']) ?></strong>
                        <span><?= e($a['course_title']) ?></span>
                    </div>
                    <div class="sp-assign-summary-side">
                        <?php if ($countdown !== null): ?>
                            <span
                                class="sp-due-countdown<?= !empty($countdown['urgent']) ? ' is-urgent' : '' ?><?= !empty($countdown['expired']) ? ' is-expired' : '' ?>"
                                data-due-at="<?= e($countdown['due_iso']) ?>"
                                data-live-countdown
                                title="Teslim sonu: <?= e(date('d.m.Y H:i', strtotime((string) $a['due_at']))) ?>"
                            >
                                <span class="sp-due-countdown-label">Kalan</span>
                                <strong data-countdown-value><?= e($countdown['label']) ?></strong>
                            </span>
                        <?php elseif (!empty($a['due_at'])): ?>
                            <span class="sp-due-date panel-muted">
                                Son: <?= e(date('d.m.Y H:i', strtotime((string) $a['due_at']))) ?>
                            </span>
                        <?php endif; ?>
                        <span class="sp-badge <?= e($badgeClass) ?>"><?= e($badgeLabel) ?></span>
                        <span class="sp-assign-chevron" aria-hidden="true"></span>
                    </div>
                </summary>

                <div class="sp-assign-panel">
                    <div class="sp-assign-main">
                        <?php if (!empty($a['description'])): ?>
                            <p class="sp-assign-desc"><?= nl2br(e((string) $a['description'])) ?></p>
                        <?php endif; ?>
                        <ul class="sp-detail-list">
                            <li><span>Başlangıç</span><strong><?= !empty($a['starts_at']) ? e(date('d.m.Y H:i', strtotime((string) $a['starts_at']))) : '—' ?></strong></li>
                            <li><span>Bitiş</span><strong><?= !empty($a['due_at']) ? e(date('d.m.Y H:i', strtotime((string) $a['due_at']))) : '—' ?></strong></li>
                            <li><span>Puan</span><strong><?= (int) $a['max_score'] ?></strong></li>
                            <li>
                                <span>Durum</span>
                                <strong>
                                    <?php if (!empty($a['submission_id'])): ?>
                                        <?= e($statusTr($subStatus)) ?>
                                        <?php if ($a['score'] !== null): ?> · <?= (int) $a['score'] ?> puan<?php endif; ?>
                                    <?php else: ?>
                                        Teslim edilmedi
                                    <?php endif; ?>
                                </strong>
                            </li>
                        </ul>
                        <?php if (!empty($a['feedback'])): ?>
                            <p class="sp-feedback"><strong>Geri bildirim:</strong> <?= e($a['feedback']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($a['original_name'])): ?>
                            <p class="panel-muted">Son dosya: <?= e($a['original_name']) ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if ($gradedLocked): ?>
                        <div class="sp-upload-form">
                            <p class="panel-muted" style="margin:0;">
                                Değerlendirme tamamlandı. Yeniden yüklemek için öğretmeninizin izin vermesi gerekir.
                            </p>
                        </div>
                    <?php elseif ($pastDue && empty($a['submission_id'])): ?>
                        <div class="sp-upload-form">
                            <p class="panel-muted" style="margin:0;">Teslim süresi dolmuş.</p>
                        </div>
                    <?php elseif ($pastDue && !$resubmitAllowed): ?>
                        <div class="sp-upload-form">
                            <p class="panel-muted" style="margin:0;">Süre doldu; yeni yükleme yapılamaz.</p>
                        </div>
                    <?php else: ?>
                        <form class="sp-upload-form" method="post" enctype="multipart/form-data">
                            <?= auth_csrf_field() ?>
                            <input type="hidden" name="assignment_id" value="<?= (int) $a['id'] ?>">
                            <div class="form-group">
                                <label for="hw-<?= (int) $a['id'] ?>">Dosya (max 25 MB)</label>
                                <input type="file" id="hw-<?= (int) $a['id'] ?>" name="homework" required>
                            </div>
                            <div class="form-group">
                                <label for="note-<?= (int) $a['id'] ?>">Not (opsiyonel)</label>
                                <textarea id="note-<?= (int) $a['id'] ?>" name="note" rows="2" placeholder="Kısa açıklama"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <?= empty($a['submission_id']) ? 'Ödevi Yükle' : 'Yeniden Yükle' ?>
                            </button>
                            <?php if ($resubmitAllowed): ?>
                                <p class="panel-muted" style="margin:0.5rem 0 0;">Öğretmen yeniden yükleme izni verdi.</p>
                            <?php endif; ?>
                        </form>
                    <?php endif; ?>
                </div>
            </details>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
