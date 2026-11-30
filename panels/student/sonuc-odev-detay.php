<?php

declare(strict_types=1);

$uid = student_id();
$submissionId = (int) ($submissionId ?? 0);
$result = student_assignment_result_by_id($uid, $submissionId);

if ($result === null) {
    echo '<div class="panel-card sp-empty"><div class="sp-empty-icon">' . panel_nav_icon('results') . '</div><h3>Sonuç bulunamadı</h3><p>Bu kayda erişimin yok.</p><a class="btn btn-outline" href="' . e(student_panel_url('sonuclar')) . '">Geri</a></div>';
    return;
}

$st = (string) ($result['status'] ?? '');
$graded = $st === 'graded';
$pending = $st === 'submitted';
$returned = $st === 'returned';
$maxScore = (int) ($result['max_score'] ?? 100);
$statusLabels = [
    'submitted' => 'Teslim edildi',
    'graded' => 'Notlandı',
    'returned' => 'İade edildi',
];
?>
<div class="sp-page-intro">
    <p>
        <a href="<?= e(student_panel_url('sonuclar')) ?>">← Sonuçlar</a>
        · <?= e((string) $result['course_title']) ?>
    </p>
    <h2 class="sp-inline-title"><?= e((string) $result['assignment_title']) ?></h2>
    <p class="panel-muted"><span class="sp-badge is-muted">Ödev</span></p>
</div>

<div class="panel-card sp-result-summary">
    <?php if ($pending): ?>
        <span class="sp-badge is-warn">Değerlendirme bekliyor</span>
        <h2>Ödevin teslim edildi</h2>
        <p class="panel-muted">Öğretmen notu açıklandığında skor burada görünür.</p>
    <?php elseif ($graded): ?>
        <span class="sp-badge is-ok">Notlandı</span>
        <h2>
            Skor:
            <?php if ($result['score'] !== null && $result['score'] !== ''): ?>
                <?= (int) $result['score'] ?> / <?= $maxScore ?>
            <?php else: ?>
                —
            <?php endif; ?>
        </h2>
        <p class="panel-muted">
            Teslim: <?= e(date('d.m.Y H:i', strtotime((string) $result['submitted_at']))) ?>
            <?php if (!empty($result['graded_at'])): ?>
                · Not: <?= e(date('d.m.Y H:i', strtotime((string) $result['graded_at']))) ?>
            <?php endif; ?>
        </p>
    <?php elseif ($returned): ?>
        <span class="sp-badge is-muted">İade edildi</span>
        <h2>Ödev iade edildi</h2>
        <p class="panel-muted">Öğretmen geri bildirimini kontrol et; gerekirse yeniden yükle.</p>
    <?php else: ?>
        <span class="sp-badge is-scheduled"><?= e($statusLabels[$st] ?? $st) ?></span>
        <h2>Ödev sonucu</h2>
    <?php endif; ?>

    <?php if (!empty($result['feedback']) && ($graded || $returned)): ?>
        <p class="sp-feedback"><strong>Öğretmen notu:</strong> <?= e((string) $result['feedback']) ?></p>
    <?php endif; ?>
</div>

<section class="panel-card" style="margin-top:1rem;">
    <h3 class="sp-section-title" style="margin-top:0;">Teslim bilgisi</h3>
    <ul class="sp-detail-list">
        <li><span>Durum</span><strong><?= e($statusLabels[$st] ?? $st) ?></strong></li>
        <li><span>Maks. puan</span><strong><?= $maxScore ?></strong></li>
        <li>
            <span>Dosya</span>
            <strong><?= !empty($result['original_name']) ? e((string) $result['original_name']) : '—' ?></strong>
        </li>
        <li>
            <span>Son teslim tarihi</span>
            <strong><?= !empty($result['due_at']) ? e(date('d.m.Y H:i', strtotime((string) $result['due_at']))) : '—' ?></strong>
        </li>
    </ul>
    <?php if (trim((string) ($result['note'] ?? '')) !== ''): ?>
        <p class="panel-muted" style="margin:1rem 0 0.35rem;">Senin notun</p>
        <pre class="sp-answer-pre"><?= e((string) $result['note']) ?></pre>
    <?php endif; ?>
    <?php if (!empty($result['assignment_description'])): ?>
        <p class="panel-muted" style="margin:1rem 0 0.35rem;">Ödev yönergesi</p>
        <p style="margin:0;"><?= nl2br(e((string) $result['assignment_description'])) ?></p>
    <?php endif; ?>
    <div class="sp-course-actions" style="margin-top:1.1rem;">
        <a class="btn btn-outline" href="<?= e(student_panel_url('odevler')) ?>">Ödevlere git</a>
        <a class="btn btn-primary" href="<?= e(student_panel_url('sonuclar')) ?>">Tüm sonuçlar</a>
    </div>
</section>
