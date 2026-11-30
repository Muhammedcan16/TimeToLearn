<?php

$uid = student_id();
$attemptId = (int) ($attemptId ?? 0);
$result = student_result_by_id($uid, $attemptId);

if ($result === null) {
    echo '<div class="panel-card sp-empty"><div class="sp-empty-icon">' . panel_nav_icon('results') . '</div><h3>Sonuç bulunamadı</h3><p>Bu kayda erişimin yok.</p><a class="btn btn-outline" href="' . e(student_panel_url('sonuclar')) . '">Geri</a></div>';
    return;
}

$visible = !empty($result['result_visible']);
$pending = !empty($result['pending_review']);
$answers = student_result_answers($attemptId);

$typeLabels = [
    'mcq' => 'Çoktan seçmeli',
    'fill' => 'Boşluk doldurma',
    'code' => 'Kod / klasik',
];

?>
<div class="sp-page-intro">
    <p>
        <a href="<?= e(student_panel_url('sonuclar')) ?>">← Sonuçlar</a>
        · <?= e($result['course_title']) ?>
    </p>
    <h2 class="sp-inline-title"><?= e($result['exam_title']) ?></h2>
</div>

<div class="panel-card sp-result-summary">
    <?php if ($pending && !$visible): ?>
        <span class="sp-badge is-warn">Değerlendirme bekliyor</span>
        <h2>Klasik cevapların öğretmen notu bekliyor</h2>
        <p class="panel-muted">Otomatik puanlanan sorular işlendi; nihai skor öğretmen onayından sonra açıklanacak.</p>
    <?php elseif ($visible): ?>
        <span class="sp-badge <?= !empty($result['passed']) ? 'is-ok' : 'is-muted' ?>">
            <?= !empty($result['passed']) ? 'Geçti' : 'Kaldı' ?>
        </span>
        <h2>Skor: %<?= (int) ($result['score'] ?? 0) ?></h2>
        <p class="panel-muted">Geçme barı: %<?= (int) $result['pass_score'] ?> ·
            <?= e(date('d.m.Y H:i', strtotime((string) ($result['submitted_at'] ?? $result['started_at'])))) ?>
        </p>
    <?php else: ?>
        <span class="sp-badge is-scheduled">İşleniyor</span>
        <h2>Sonuç hazırlanıyor</h2>
    <?php endif; ?>

    <?php if (!empty($result['feedback']) && $visible): ?>
        <p class="sp-feedback"><strong>Öğretmen notu:</strong> <?= e($result['feedback']) ?></p>
    <?php endif; ?>
</div>

<?php if ($answers): ?>
    <section class="sp-result-answers">
        <h3 class="sp-section-title">Cevapların</h3>
        <?php foreach ($answers as $i => $a): ?>
            <?php
            $type = (string) ($a['question_type'] ?? 'mcq');
            $showGrade = $visible || $a['is_correct'] !== null;
            ?>
            <article class="panel-card sp-answer-card">
                <div class="sp-card-head">
                    <h2 style="margin:0;font-size:1rem;"><?= ($i + 1) ?>. <?= e($a['question']) ?></h2>
                    <span class="sp-badge"><?= e($typeLabels[$type] ?? $type) ?></span>
                </div>

                <div class="sp-answer-body">
                    <?php if ($type === 'mcq'): ?>
                        <p>
                            <strong>Seçimin:</strong>
                            <?php if (!empty($a['selected_option'])): ?>
                                <?= strtoupper((string) $a['selected_option']) ?>)
                                <?= e((string) ($a['option_' . $a['selected_option']] ?? '')) ?>
                            <?php else: ?>
                                <em>Boş / süre doldu</em>
                            <?php endif; ?>
                        </p>
                    <?php else: ?>
                        <pre class="sp-answer-pre"><?= e(trim((string) ($a['answer_text'] ?? '')) !== '' ? (string) $a['answer_text'] : '— Boş / süre doldu —') ?></pre>
                    <?php endif; ?>

                    <?php if ($showGrade): ?>
                        <p class="sp-answer-grade">
                            <?php if ($a['is_correct'] === null): ?>
                                <span class="sp-badge is-warn">Öğretmen değerlendirmesi</span>
                            <?php elseif ((int) $a['is_correct'] === 1): ?>
                                <span class="sp-badge is-ok">Doğru · <?= (int) ($a['points_awarded'] ?? 0) ?>/<?= (int) $a['max_points'] ?> puan</span>
                            <?php else: ?>
                                <span class="sp-badge is-muted">Yanlış · <?= (int) ($a['points_awarded'] ?? 0) ?>/<?= (int) $a['max_points'] ?> puan</span>
                            <?php endif; ?>
                            <?php if (!empty($a['timed_out'])): ?>
                                <span class="sp-badge is-warn">Süre doldu</span>
                            <?php endif; ?>
                        </p>
                    <?php else: ?>
                        <p class="panel-muted">Bu sorunun puanı henüz açıklanmadı.</p>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
