<?php

$uid = student_id();
$examId = (int) ($examId ?? 0);
$exam = student_exam_by_id($examId, $uid);
$error = '';
$doneSummary = null;

if ($exam === null) {
    echo '<div class="panel-card sp-empty"><div class="sp-empty-icon">' . panel_nav_icon('exam') . '</div><h3>Sınav bulunamadı</h3><p>Bu sınava erişimin yok veya kaldırılmış.</p><a class="btn btn-outline" href="' . e(student_panel_url('sinavlar')) . '">Sınavlara dön</a></div>';
    return;
}

$questions = student_exam_questions_public($examId);
$attempt = student_exam_active_attempt($uid, $examId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $error = 'Oturum doğrulaması başarısız.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'start') {
            $res = student_exam_start($uid, $examId);
            if (!$res['ok']) {
                $error = $res['error'] ?? 'Sınav başlatılamadı.';
            } else {
                panel_redirect(student_panel_url('sinavlar/' . $examId));
            }
        } elseif ($action === 'answer') {
            $attemptId = (int) ($_POST['attempt_id'] ?? 0);
            $questionId = (int) ($_POST['question_id'] ?? 0);
            $timedOut = !empty($_POST['timed_out']);
            $type = (string) ($_POST['question_type'] ?? 'mcq');
            $option = isset($_POST['option']) ? (string) $_POST['option'] : null;
            $text = isset($_POST['answer_text']) ? (string) $_POST['answer_text'] : null;

            if ($type === 'mcq') {
                $res = student_exam_answer($uid, $attemptId, $questionId, $option, null, $timedOut);
            } else {
                $res = student_exam_answer($uid, $attemptId, $questionId, null, $text, $timedOut);
            }

            if (!$res['ok']) {
                $error = $res['error'] ?? 'Cevap kaydedilemedi.';
                $attempt = student_exam_active_attempt($uid, $examId);
            } elseif (!empty($res['done'])) {
                $doneSummary = $res;
            } else {
                panel_redirect(student_panel_url('sinavlar/' . $examId));
            }
        }
    }
}

if ($doneSummary === null) {
    $attempt = student_exam_active_attempt($uid, $examId);
}

$totalSeconds = 0;
foreach (student_exam_questions($examId) as $q) {
    $totalSeconds += (int) ($q['time_seconds'] ?? 90);
}

$typeLabels = [
    'mcq' => 'Çoktan seçmeli',
    'fill' => 'Boşluk doldurma',
    'code' => 'Kod / klasik',
];

?>
<div class="sp-page-intro">
    <p>
        <a href="<?= e(student_panel_url('sinavlar')) ?>">← Sınavlar</a>
        · <?= e($exam['course_title']) ?>
    </p>
    <h2 class="sp-inline-title"><?= e($exam['title']) ?></h2>
    <p><?= e((string) ($exam['description'] ?? '')) ?></p>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error" style="margin-bottom:1rem;"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($doneSummary !== null): ?>
    <div class="panel-card sp-exam-done">
        <p class="sp-kicker" style="color:var(--primary);opacity:1;">Sınav tamamlandı</p>
        <?php if (!empty($doneSummary['pending_review'])): ?>
            <h2>Cevapların alındı</h2>
            <p class="panel-muted">
                Klasik sorular öğretmen değerlendirmesi bekliyor.
                Sonuçlar açıklandığında <strong>Sonuçlar</strong> sayfasında görünecek.
            </p>
            <div class="sp-course-actions">
                <a class="btn btn-primary" href="<?= e(student_panel_url('sonuclar')) ?>">Sonuçlara Git</a>
                <a class="btn btn-outline" href="<?= e(student_panel_url('sinavlar')) ?>">Sınavlar</a>
            </div>
        <?php elseif (!empty($doneSummary['result_visible'])): ?>
            <h2>Skorun: %<?= (int) ($doneSummary['score'] ?? 0) ?></h2>
            <p class="panel-muted">
                <?= !empty($doneSummary['passed']) ? 'Tebrikler, sınavı geçtin.' : 'Bu denemede geçme barı tutmadı.' ?>
            </p>
            <div class="sp-course-actions">
                <a class="btn btn-primary" href="<?= e(student_panel_url('sonuclar/' . (int) ($doneSummary['attempt_id'] ?? 0))) ?>">Detayı Gör</a>
                <a class="btn btn-outline" href="<?= e(student_panel_url('sonuclar')) ?>">Tüm Sonuçlar</a>
            </div>
        <?php else: ?>
            <h2>Sınav gönderildi</h2>
            <p class="panel-muted">Sonuçlar hazır olduğunda paneline düşecek.</p>
            <a class="btn btn-primary" href="<?= e(student_panel_url('sonuclar')) ?>">Sonuçlar</a>
        <?php endif; ?>
    </div>
    <?php return; ?>
<?php endif; ?>

<?php if (!$questions): ?>
    <div class="panel-card sp-empty">
        <div class="sp-empty-icon"><?= panel_nav_icon('exam') ?></div>
        <h3>Soru yok</h3>
        <p>Bu sınavda henüz soru tanımlanmamış.</p>
    </div>
    <?php return; ?>
<?php endif; ?>

<?php if ($attempt === null): ?>
    <?php
    $completed = student_exam_latest_completed_attempt($uid, $examId);
    $canStart = $completed === null || !empty($completed['retake_allowed']);
    ?>
    <div class="panel-card sp-exam-intro">
        <ul class="sp-detail-list">
            <li><span>Soru sayısı</span><strong><?= count($questions) ?></strong></li>
            <li><span>Tahmini süre</span><strong><?= max(1, (int) ceil($totalSeconds / 60)) ?> dk</strong></li>
            <li><span>Geçme barı</span><strong>%<?= (int) $exam['pass_score'] ?></strong></li>
            <li><span>Akış</span><strong>Sorular tek tek · her sorunun kendi süresi</strong></li>
        </ul>
        <?php if (($exam['status'] ?? '') !== 'open'): ?>
            <p class="panel-muted" style="margin-top:1rem;">Bu sınav şu an açık değil.</p>
            <a class="btn btn-outline" href="<?= e(student_panel_url('sinavlar')) ?>">Sınavlara dön</a>
        <?php elseif (!$canStart): ?>
            <p class="panel-muted" style="margin-top:1rem;">
                Bu sınavı tamamladınız. Tekrar denemek için öğretmeninizin panelden izin vermesi gerekir.
            </p>
            <div class="sp-course-actions" style="margin-top:1rem;">
                <a class="btn btn-primary" href="<?= e(student_panel_url('sonuclar')) ?>">Sonuçlar</a>
                <a class="btn btn-outline" href="<?= e(student_panel_url('sinavlar')) ?>">Sınavlara dön</a>
            </div>
        <?php else: ?>
            <p class="panel-muted" style="margin-top:1rem;">
                Süre dolunca soru otomatik geçer. Klasik sorularda cevap anahtarı yoksa not öğretmen onayından sonra Sonuçlar’da görünür.
                <?php if ($completed !== null): ?>
                    <br>Öğretmeniniz tekrar deneme izni verdi.
                <?php endif; ?>
            </p>
            <form method="post" class="sp-exam-start-form">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="start">
                <button type="submit" class="btn btn-primary btn-lg">
                    <?= $completed !== null ? 'Tekrar Dene' : 'Sınava Başla' ?>
                </button>
            </form>
        <?php endif; ?>
    </div>
    <?php return; ?>
<?php endif; ?>

<?php
$idx = (int) ($attempt['current_index'] ?? 0);
$fullQuestions = student_exam_questions_for_attempt($attempt);
$current = $fullQuestions[$idx] ?? null;
if ($current === null) {
    $fin = student_exam_finalize($uid, (int) $attempt['id']);
    if (!empty($fin['done'])) {
        panel_redirect(student_panel_url('sinavlar/' . $examId));
    }
    echo '<div class="panel-card"><p class="panel-muted">Soru bulunamadı.</p></div>';
    return;
}
$type = (string) ($current['question_type'] ?? 'mcq');
$qNum = $idx + 1;
$qTotal = count($fullQuestions);
$timeSec = max(15, (int) ($current['time_seconds'] ?? 90));
?>

<div class="sp-exam-player panel-card"
     id="exam-player"
     data-seconds="<?= $timeSec ?>"
     data-warn="10">
    <div class="sp-exam-toolbar">
        <div>
            <span class="sp-badge"><?= e($typeLabels[$type] ?? $type) ?></span>
            <strong class="sp-exam-progress">Soru <?= $qNum ?> / <?= $qTotal ?></strong>
        </div>
        <div class="sp-exam-timer" id="exam-timer" aria-live="polite">
            <span class="sp-exam-timer-label">Kalan süre</span>
            <strong id="exam-timer-value"><?= sprintf('%02d:%02d', intdiv($timeSec, 60), $timeSec % 60) ?></strong>
        </div>
    </div>

    <div class="sp-exam-track" aria-hidden="true">
        <span style="width: <?= (int) round(($qNum / max(1, $qTotal)) * 100) ?>%"></span>
    </div>

    <h2 class="sp-exam-q"><?= e($current['question']) ?></h2>
    <p class="panel-muted"><?= (int) $current['points'] ?> puan · <?= $timeSec ?> sn</p>

    <form method="post" class="sp-exam-step-form" id="exam-step-form">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="answer">
        <input type="hidden" name="attempt_id" value="<?= (int) $attempt['id'] ?>">
        <input type="hidden" name="question_id" value="<?= (int) $current['id'] ?>">
        <input type="hidden" name="question_type" value="<?= e($type) ?>">
        <input type="hidden" name="timed_out" id="exam-timed-out" value="0">

        <?php if ($type === 'mcq'): ?>
            <div class="sp-exam-options">
                <?php foreach (['a', 'b', 'c', 'd'] as $opt): ?>
                    <?php if (trim((string) ($current['option_' . $opt] ?? '')) === '') continue; ?>
                    <label class="sp-option">
                        <input type="radio" name="option" value="<?= $opt ?>" required>
                        <span><?= strtoupper($opt) ?>) <?= e($current['option_' . $opt]) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php elseif ($type === 'fill'): ?>
            <div class="form-group">
                <label for="answer_text">Cevabın</label>
                <input type="text" id="answer_text" name="answer_text" class="sp-exam-input"
                       placeholder="<?= e((string) ($current['input_hint'] ?? 'Cevabı yazın')) ?>"
                       autocomplete="off">
            </div>
            <p class="panel-muted">Cevap anahtarı tanımlıysa anında puanlanır; değilse öğretmen notu bekler.</p>
        <?php else: ?>
            <div class="form-group">
                <label for="answer_text">Kod / yanıt</label>
                <textarea id="answer_text" name="answer_text" class="sp-exam-code" rows="8"
                          placeholder="<?= e((string) ($current['input_hint'] ?? 'Kodunu buraya yaz')) ?>"
                          spellcheck="false"></textarea>
            </div>
            <p class="panel-muted">Anahtarsız klasik sorular öğretmen değerlendirmesinden sonra Sonuçlar’da duyurulur.</p>
        <?php endif; ?>

        <button type="submit" class="btn btn-primary btn-lg" id="exam-next-btn">
            <?= $qNum >= $qTotal ? 'Sınavı Bitir' : 'Sonraki Soru' ?>
        </button>
    </form>
</div>
