<?php

declare(strict_types=1);

$instructorId = teacher_instructor_id() ?? 0;
$reviewKind = (string) ($reviewKind ?? '');
$reviewId = (int) ($reviewId ?? 0);
$flash = (string) ($pageFlash ?? '');
$flashType = (string) ($pageFlashType ?? 'success');
$listUrl = teacher_panel_url('panel/degerlendirmeler');

if ($reviewKind === 'odev' && $reviewId > 0):
    $gradeSubmission = teacher_assignment_submission_by_id($reviewId);
    if ($gradeSubmission === null):
        ?>
        <div class="panel-card sp-empty">
            <h3>Teslim bulunamadı</h3>
            <p><a href="<?= e($listUrl) ?>">Değerlendirmelere dön</a></p>
        </div>
        <?php
        return;
    endif;

    $assignmentId = (int) $gradeSubmission['assignment_id'];
    $maxScore = (int) ($gradeSubmission['max_score'] ?? 100);
    $pendingGrade = ($gradeSubmission['status'] ?? '') === 'submitted';
    $formUrl = teacher_panel_url('panel/degerlendirmeler/odev/' . $reviewId);
    $statusLabels = [
        'draft' => 'Taslak',
        'submitted' => 'Teslim',
        'graded' => 'Notlandı',
        'returned' => 'İade',
    ];
    ?>
<div class="panel-hero">
    <div>
        <p class="panel-muted" style="margin:0 0 0.35rem;"><a href="<?= e($listUrl) ?>">← Değerlendirmeler</a></p>
        <h2><?= e((string) ($gradeSubmission['assignment_title'] ?? 'Ödev')) ?></h2>
        <p class="panel-muted"><?= e((string) ($gradeSubmission['course_title'] ?? '')) ?></p>
    </div>
    <span class="panel-badge">Ödev</span>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card panel-form tp-exam-grade" style="margin-bottom:1.25rem;" id="degerlendirme">
    <div class="sp-card-head" style="margin-bottom:0.85rem;">
        <div>
            <h2 class="sp-section-title" style="margin:0;">Ödev değerlendirme</h2>
            <p class="panel-muted" style="margin:0.35rem 0 0;">
                <?= e((string) ($gradeSubmission['student_name'] ?? '')) ?>
                · <?= e((string) ($gradeSubmission['student_email'] ?? '')) ?>
                <?php if (!empty($gradeSubmission['submitted_at'])): ?>
                    · <?= e(date('d.m.Y H:i', strtotime((string) $gradeSubmission['submitted_at']))) ?>
                <?php endif; ?>
            </p>
        </div>
        <a class="btn btn-outline btn-sm" href="<?= e($listUrl) ?>">Listeye dön</a>
    </div>

    <?php if ($pendingGrade): ?>
        <p class="sp-badge is-warn" style="margin-bottom:1rem;">Not bekleniyor</p>
    <?php elseif (($gradeSubmission['status'] ?? '') === 'graded'): ?>
        <p class="sp-badge is-ok" style="margin-bottom:1rem;">
            Notlandı
            <?php if ($gradeSubmission['score'] !== null && $gradeSubmission['score'] !== ''): ?>
                · <?= (int) $gradeSubmission['score'] ?> / <?= $maxScore ?>
            <?php endif; ?>
        </p>
    <?php else: ?>
        <p class="sp-badge is-muted" style="margin-bottom:1rem;">
            <?= e($statusLabels[(string) ($gradeSubmission['status'] ?? '')] ?? (string) ($gradeSubmission['status'] ?? '')) ?>
        </p>
    <?php endif; ?>

    <?php if (in_array((string) ($gradeSubmission['status'] ?? ''), ['graded', 'returned'], true)): ?>
        <div class="sp-course-actions" style="margin-bottom:1rem;flex-wrap:wrap;gap:0.5rem;">
            <?php if (!empty($gradeSubmission['resubmit_allowed'])): ?>
                <span class="sp-badge is-ok">Yeniden yükleme açık</span>
                <form method="post" action="<?= e($formUrl) ?>">
                    <?= auth_csrf_field() ?>
                    <input type="hidden" name="action" value="revoke_resubmit">
                    <button type="submit" class="btn btn-outline btn-sm">Yeniden yükleme iznini kaldır</button>
                </form>
            <?php else: ?>
                <form method="post" action="<?= e($formUrl) ?>">
                    <?= auth_csrf_field() ?>
                    <input type="hidden" name="action" value="allow_resubmit">
                    <button type="submit" class="btn btn-outline btn-sm">Yeniden ödev yüklemeye izin ver</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="tp-exam-grade-item <?= $pendingGrade ? 'is-pending' : '' ?>" style="margin-bottom:1rem;">
        <header>
            <strong>Teslim içeriği</strong>
        </header>
        <div class="tp-exam-grade-answer">
            <?php if (!empty($gradeSubmission['original_name'])): ?>
                <p style="margin:0 0 0.5rem;">
                    Dosya:
                    <a href="<?= e(teacher_panel_url('panel/degerlendirmeler/odev/' . $reviewId . '/dosya')) ?>">
                        <?= e((string) $gradeSubmission['original_name']) ?>
                    </a>
                </p>
            <?php else: ?>
                <p class="panel-muted" style="margin:0 0 0.5rem;">Dosya yüklenmemiş.</p>
            <?php endif; ?>
            <?php if (trim((string) ($gradeSubmission['note'] ?? '')) !== ''): ?>
                <p class="panel-muted" style="margin:0 0 0.25rem;">Öğrenci notu</p>
                <pre class="tp-exam-answer-text"><?= e((string) $gradeSubmission['note']) ?></pre>
            <?php endif; ?>
        </div>
    </div>

    <form method="post" action="<?= e($formUrl) ?>">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="grade">
        <input type="hidden" name="submission_id" value="<?= $reviewId ?>">
        <div class="ap-form-grid">
            <div class="form-group">
                <label for="score">Puan (0–<?= $maxScore ?>)</label>
                <input id="score" type="number" name="score" min="0" max="<?= $maxScore ?>"
                       value="<?= $gradeSubmission['score'] !== null && $gradeSubmission['score'] !== '' ? (int) $gradeSubmission['score'] : '' ?>"
                       <?= $pendingGrade ? 'required' : '' ?>>
            </div>
            <div class="form-group">
                <label for="grade_status">Durum</label>
                <select id="grade_status" name="status" class="ap-select" style="width:100%;">
                    <?php
                    $selectedStatus = $pendingGrade ? 'graded' : (string) ($gradeSubmission['status'] ?? 'graded');
                    foreach (['submitted' => 'Teslim', 'graded' => 'Notlandı', 'returned' => 'İade'] as $val => $lab):
                        ?>
                        <option value="<?= e($val) ?>" <?= $val === $selectedStatus ? 'selected' : '' ?>><?= e($lab) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="grid-column:1/-1;">
                <label for="feedback">Geri bildirim</label>
                <textarea id="feedback" name="feedback" rows="3"><?= e((string) ($gradeSubmission['feedback'] ?? '')) ?></textarea>
            </div>
        </div>
        <div class="sp-course-actions" style="flex-wrap:wrap;gap:0.5rem;">
            <button type="submit" class="btn btn-primary">Değerlendirmeyi kaydet</button>
            <a class="btn btn-outline" href="<?= e(teacher_panel_url('panel/odevler/' . $assignmentId)) ?>">Ödev ayarları</a>
        </div>
    </form>
</section>
    <?php
    return;
endif;

if ($reviewKind === 'sinav' && $reviewId > 0):
    $gradeAttempt = teacher_exam_attempt_by_id($reviewId);
    if ($gradeAttempt === null):
        ?>
        <div class="panel-card sp-empty">
            <h3>Deneme bulunamadı</h3>
            <p><a href="<?= e($listUrl) ?>">Değerlendirmelere dön</a></p>
        </div>
        <?php
        return;
    endif;

    $examId = (int) $gradeAttempt['exam_id'];
    $gradeAnswers = teacher_exam_attempt_answers($reviewId);
    $formUrl = teacher_panel_url('panel/degerlendirmeler/sinav/' . $reviewId);
    $typeLabels = ['mcq' => 'Çoktan seçmeli', 'fill' => 'Boşluk doldurma', 'code' => 'Klasik / açık uçlu'];
    $optionLabel = static function (array $q, string $opt): string {
        $map = [
            'a' => (string) ($q['option_a'] ?? ''),
            'b' => (string) ($q['option_b'] ?? ''),
            'c' => (string) ($q['option_c'] ?? ''),
            'd' => (string) ($q['option_d'] ?? ''),
        ];
        $text = $map[$opt] ?? '';

        return $text !== '' ? strtoupper($opt) . ') ' . $text : strtoupper($opt);
    };
    ?>
<div class="panel-hero">
    <div>
        <p class="panel-muted" style="margin:0 0 0.35rem;"><a href="<?= e($listUrl) ?>">← Değerlendirmeler</a></p>
        <h2><?= e((string) ($gradeAttempt['exam_title'] ?? 'Sınav')) ?></h2>
        <p class="panel-muted"><?= e((string) ($gradeAttempt['course_title'] ?? '')) ?></p>
    </div>
    <span class="panel-badge">Sınav</span>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card panel-form tp-exam-grade" style="margin-bottom:1.25rem;" id="degerlendirme">
    <div class="sp-card-head" style="margin-bottom:0.85rem;">
        <div>
            <h2 class="sp-section-title" style="margin:0;">Sınav değerlendirme</h2>
            <p class="panel-muted" style="margin:0.35rem 0 0;">
                <?= e((string) ($gradeAttempt['student_name'] ?? '')) ?>
                · <?= e((string) ($gradeAttempt['student_email'] ?? '')) ?>
                <?php if (!empty($gradeAttempt['submitted_at'])): ?>
                    · <?= e(date('d.m.Y H:i', strtotime((string) $gradeAttempt['submitted_at']))) ?>
                <?php endif; ?>
            </p>
        </div>
        <a class="btn btn-outline btn-sm" href="<?= e($listUrl) ?>">Listeye dön</a>
    </div>

    <?php if (!empty($gradeAttempt['pending_review'])): ?>
        <p class="sp-badge is-warn" style="margin-bottom:1rem;">Eğitmen notu bekleniyor</p>
    <?php elseif (($gradeAttempt['status'] ?? '') === 'graded'): ?>
        <p class="sp-badge is-ok" style="margin-bottom:1rem;">
            Notlandı
            <?php if ($gradeAttempt['score'] !== null && $gradeAttempt['score'] !== ''): ?>
                · %<?= (int) $gradeAttempt['score'] ?>
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <div class="sp-course-actions" style="margin-bottom:1rem;flex-wrap:wrap;gap:0.5rem;">
        <?php if (!empty($gradeAttempt['retake_allowed'])): ?>
            <span class="sp-badge is-ok">Tekrar deneme açık</span>
            <form method="post" action="<?= e($formUrl) ?>">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="revoke_retake">
                <button type="submit" class="btn btn-outline btn-sm">Tekrar iznini kaldır</button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= e($formUrl) ?>">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="allow_retake">
                <button type="submit" class="btn btn-outline btn-sm">Tekrar deneme izni ver</button>
            </form>
        <?php endif; ?>
    </div>

    <form method="post" action="<?= e($formUrl) ?>">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="grade_attempt">
        <input type="hidden" name="attempt_id" value="<?= $reviewId ?>">

        <div class="tp-exam-grade-list">
            <?php foreach ($gradeAnswers as $i => $ans): ?>
                <?php
                $type = (string) ($ans['question_type'] ?? 'mcq');
                $maxPts = (int) ($ans['max_points'] ?? 0);
                $needsManual = $ans['points_awarded'] === null || $ans['points_awarded'] === ''
                    || $ans['is_correct'] === null || $ans['is_correct'] === '';
                $currentPts = $ans['points_awarded'] !== null && $ans['points_awarded'] !== ''
                    ? (int) $ans['points_awarded']
                    : '';
                $isCorrect = !$needsManual && (int) ($ans['is_correct'] ?? 0) === 1;
                $isWrong = !$needsManual && (int) ($ans['is_correct'] ?? 1) === 0;
                $itemClass = 'tp-exam-grade-item';
                if ($needsManual) {
                    $itemClass .= ' is-pending';
                } elseif ($isCorrect) {
                    $itemClass .= ' is-correct';
                } elseif ($isWrong) {
                    $itemClass .= ' is-wrong';
                }
                ?>
                <article class="<?= e($itemClass) ?>">
                    <header>
                        <div class="tp-exam-grade-head">
                            <strong><?= $i + 1 ?>. <?= e((string) $ans['question']) ?></strong>
                            <?php if ($needsManual): ?>
                                <span class="sp-badge is-warn">Bekliyor</span>
                            <?php elseif ($isCorrect): ?>
                                <span class="sp-badge is-ok">Doğru</span>
                            <?php elseif ($isWrong): ?>
                                <span class="sp-badge is-error">Yanlış</span>
                            <?php endif; ?>
                        </div>
                        <span class="panel-muted">
                            <?= e($typeLabels[$type] ?? $type) ?> · maks. <?= $maxPts ?> puan
                            <?php if ($needsManual): ?> · manuel değerlendirme<?php endif; ?>
                        </span>
                    </header>

                    <div class="tp-exam-grade-answer<?= $isCorrect ? ' is-correct' : ($isWrong ? ' is-wrong' : '') ?>">
                        <p class="panel-muted" style="margin:0 0 0.25rem;">Öğrenci cevabı</p>
                        <?php if ($type === 'mcq'): ?>
                            <?php $sel = strtolower((string) ($ans['selected_option'] ?? '')); ?>
                            <p style="margin:0;">
                                <?php if ($sel !== ''): ?>
                                    <?= e($optionLabel($ans, $sel)) ?>
                                <?php else: ?>
                                    <em>Cevap yok<?= !empty($ans['timed_out']) ? ' (süre doldu)' : '' ?></em>
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($ans['correct_option'])): ?>
                                <p class="panel-muted" style="margin:0.35rem 0 0;font-size:0.85rem;">
                                    Doğru şık: <?= e($optionLabel($ans, (string) $ans['correct_option'])) ?>
                                </p>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if (trim((string) ($ans['answer_text'] ?? '')) !== ''): ?>
                                <pre class="tp-exam-answer-text"><?= e((string) $ans['answer_text']) ?></pre>
                            <?php else: ?>
                                <p style="margin:0;"><em>Cevap yok<?= !empty($ans['timed_out']) ? ' (süre doldu)' : '' ?></em></p>
                            <?php endif; ?>
                            <?php if (trim((string) ($ans['answer_key'] ?? '')) !== ''): ?>
                                <p class="panel-muted" style="margin:0.35rem 0 0;font-size:0.85rem;">
                                    Anahtar: <?= e((string) $ans['answer_key']) ?>
                                </p>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <div class="form-group" style="margin:0.75rem 0 0;max-width:10rem;">
                        <label for="pts-<?= (int) $ans['id'] ?>">Puan (0–<?= $maxPts ?>)</label>
                        <input id="pts-<?= (int) $ans['id'] ?>"
                               type="number"
                               name="points[<?= (int) $ans['id'] ?>]"
                               min="0"
                               max="<?= $maxPts ?>"
                               value="<?= $currentPts !== '' ? (int) $currentPts : ($needsManual ? '' : 0) ?>"
                               <?= $needsManual ? 'required' : '' ?>>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="form-group" style="margin-top:1rem;">
            <label for="feedback">Geri bildirim (isteğe bağlı)</label>
            <textarea id="feedback" name="feedback" rows="2"><?= e((string) ($gradeAttempt['feedback'] ?? '')) ?></textarea>
        </div>
        <label class="form-group" style="display:flex;align-items:center;gap:0.5rem;">
            <input type="checkbox" name="publish" value="1" checked>
            Sonucu öğrenciye göster
        </label>
        <div class="sp-course-actions" style="flex-wrap:wrap;gap:0.5rem;">
            <button type="submit" class="btn btn-primary">Değerlendirmeyi kaydet</button>
            <a class="btn btn-outline" href="<?= e(teacher_panel_url('panel/sinavlar/' . $examId)) ?>">Sınav ayarları</a>
        </div>
    </form>
</section>
    <?php
    return;
endif;

$assignmentPending = $instructorId > 0 ? teacher_assignment_pending_submissions($instructorId, 80) : [];
$examPending = $instructorId > 0 ? teacher_exam_pending_attempts($instructorId, 80) : [];
$assignmentRows = $instructorId > 0 ? teacher_assignment_review_submissions($instructorId, 120) : [];
$examRows = $instructorId > 0 ? teacher_exam_review_attempts($instructorId, 120) : [];

$items = [];
foreach ($assignmentRows as $p) {
    $isPending = ($p['status'] ?? '') === 'submitted';
    $ts = !empty($p['submitted_at']) ? strtotime((string) $p['submitted_at']) : 0;
    $items[] = [
        'kind' => 'assignment',
        'id' => (int) $p['id'],
        'pending' => $isPending,
        'sort' => ($isPending ? 0 : 1_000_000_000_000) - ($ts ?: 0),
        'title' => (string) ($p['assignment_title'] ?? 'Ödev'),
        'student' => (string) ($p['student_name'] ?? ''),
        'email' => (string) ($p['student_email'] ?? ''),
        'course' => (string) ($p['course_title'] ?? ''),
        'status' => (string) ($p['status'] ?? ''),
        'score_label' => ($p['score'] !== null && $p['score'] !== '')
            ? ((int) $p['score'] . ' / ' . (int) ($p['max_score'] ?? 100))
            : '—',
        'result_label' => !empty($p['original_name']) ? (string) $p['original_name'] : '—',
        'result_href' => !empty($p['original_name'])
            ? teacher_panel_url('panel/degerlendirmeler/odev/' . (int) $p['id'] . '/dosya')
            : '',
        'when' => !empty($p['submitted_at']) ? date('d.m.Y H:i', strtotime((string) $p['submitted_at'])) : '—',
        'when_ymd' => $ts ? date('Y-m-d', $ts) : '',
        'href' => teacher_panel_url('panel/degerlendirmeler/odev/' . (int) $p['id']),
        'action_url' => teacher_panel_url('panel/degerlendirmeler/odev/' . (int) $p['id']),
        'allow_flag' => !empty($p['resubmit_allowed']),
        'allow_action' => 'allow_resubmit',
        'revoke_action' => 'revoke_resubmit',
        'allow_label' => 'Yeniden yükle izni',
        'revoke_label' => 'İzni kaldır',
        'can_allow' => in_array((string) ($p['status'] ?? ''), ['graded', 'returned'], true),
    ];
}
foreach ($examRows as $p) {
    $isPending = !empty($p['pending_review']);
    $ts = !empty($p['submitted_at']) ? strtotime((string) $p['submitted_at']) : 0;
    $passed = $p['passed'] ?? null;
    $resultLabel = '—';
    if (!$isPending && $passed !== null && $passed !== '') {
        $resultLabel = !empty($passed) ? 'Geçti' : 'Kaldı';
    }
    $items[] = [
        'kind' => 'exam',
        'id' => (int) $p['id'],
        'pending' => $isPending,
        'sort' => ($isPending ? 0 : 1_000_000_000_000) - ($ts ?: 0),
        'title' => (string) ($p['exam_title'] ?? 'Sınav'),
        'student' => (string) ($p['student_name'] ?? ''),
        'email' => (string) ($p['student_email'] ?? ''),
        'course' => (string) ($p['course_title'] ?? ''),
        'status' => (string) ($p['status'] ?? ''),
        'score_label' => $isPending
            ? 'Bekliyor'
            : (($p['score'] !== null && $p['score'] !== '') ? ('%' . (int) $p['score']) : '—'),
        'result_label' => $resultLabel,
        'result_href' => '',
        'when' => !empty($p['submitted_at']) ? date('d.m.Y H:i', strtotime((string) $p['submitted_at'])) : '—',
        'when_ymd' => $ts ? date('Y-m-d', $ts) : '',
        'href' => teacher_panel_url('panel/degerlendirmeler/sinav/' . (int) $p['id']),
        'action_url' => teacher_panel_url('panel/degerlendirmeler/sinav/' . (int) $p['id']),
        'allow_flag' => !empty($p['retake_allowed']),
        'allow_action' => 'allow_retake',
        'revoke_action' => 'revoke_retake',
        'allow_label' => 'Tekrar izin ver',
        'revoke_label' => 'İzni kaldır',
        'can_allow' => in_array((string) ($p['status'] ?? ''), ['submitted', 'graded'], true),
    ];
}

usort($items, static fn(array $a, array $b): int => $a['sort'] <=> $b['sort']);

$pendingCount = count(array_filter($items, static fn(array $i): bool => !empty($i['pending'])));
$odevCount = count($assignmentRows);
$sinavCount = count($examRows);
$total = count($items);
$pendingOdev = count($assignmentPending);
$pendingSinav = count($examPending);
?>
<div class="panel-hero">
    <div>
        <h2>Değerlendirmeler</h2>
        <p class="panel-muted">Ödev teslimleri ve sınav sonuçlarını buradan inceleyin, notlandırın veya tekrar izni verin.</p>
    </div>
    <span class="panel-badge"><?= $pendingCount ?> bekleyen</span>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<?php if ($instructorId < 1): ?>
    <div class="panel-card sp-empty"><h3>Eğitmen profili yok</h3></div>
<?php else: ?>

<div class="tp-review-stats">
    <article class="panel-card tp-review-stat">
        <span class="panel-muted">Bekleyen</span>
        <strong><?= $pendingCount ?></strong>
    </article>
    <article class="panel-card tp-review-stat">
        <span class="panel-muted">Ödev</span>
        <strong><?= $odevCount ?></strong>
        <?php if ($pendingOdev > 0): ?><span class="panel-muted" style="font-size:0.78rem;"><?= $pendingOdev ?> not bekliyor</span><?php endif; ?>
    </article>
    <article class="panel-card tp-review-stat">
        <span class="panel-muted">Sınav</span>
        <strong><?= $sinavCount ?></strong>
        <?php if ($pendingSinav > 0): ?><span class="panel-muted" style="font-size:0.78rem;"><?= $pendingSinav ?> not bekliyor</span><?php endif; ?>
    </article>
</div>

<div class="panel-card tp-review-toolbar" id="tp-review-toolbar">
    <div class="tp-review-toolbar-row">
        <label class="tp-exam-search">
            <span class="tp-exam-search-label">Ara</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" id="tp-review-q" placeholder="Öğrenci, sınav veya ödev ara…" autocomplete="off" aria-label="Değerlendirme ara">
        </label>
        <div class="tp-exam-date-range">
            <label>
                <span>Başlangıç</span>
                <input type="date" id="tp-review-from" aria-label="Teslim başlangıç tarihi">
            </label>
            <label>
                <span>Bitiş</span>
                <input type="date" id="tp-review-to" aria-label="Teslim bitiş tarihi">
            </label>
        </div>
    </div>
    <div class="ap-filter-bar tp-review-filters" role="tablist" aria-label="Değerlendirme filtresi">
        <button type="button" class="ap-filter-pill is-active" data-filter="all">Tümü (<?= $total ?>)</button>
        <button type="button" class="ap-filter-pill" data-filter="pending">Bekleyen (<?= $pendingCount ?>)</button>
        <button type="button" class="ap-filter-pill" data-filter="assignment">Ödevler (<?= $odevCount ?>)</button>
        <button type="button" class="ap-filter-pill" data-filter="exam">Sınavlar (<?= $sinavCount ?>)</button>
    </div>
</div>

<?php if ($items === []): ?>
    <div class="panel-card sp-empty">
        <div class="sp-empty-icon"><?= panel_nav_icon('results') ?></div>
        <h3>Henüz değerlendirme yok</h3>
        <p>Öğrenciler ödev teslim ettikçe veya sınav tamamladıkça burada listelenir.</p>
        <div class="tp-review-empty-actions">
            <a class="btn btn-outline" href="<?= e(teacher_panel_url('panel/odevler')) ?>">Ödevler</a>
            <a class="btn btn-outline" href="<?= e(teacher_panel_url('panel/sinavlar')) ?>">Sınavlar</a>
        </div>
    </div>
<?php else: ?>
    <section class="sp-courses-block" id="tp-review-list">
        <h2 class="sp-section-title">Teslimler / sonuçlar</h2>
        <div class="panel-card ap-table-wrap">
            <table class="ap-table tp-review-table">
                <thead>
                    <tr>
                        <th>Tür</th>
                        <th>Öğrenci</th>
                        <th>Başlık</th>
                        <th>Durum</th>
                        <th>Puan</th>
                        <th>Sonuç / Dosya</th>
                        <th>Teslim</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $searchHaystack = mb_strtolower(
                            trim(
                                $item['student'] . ' ' .
                                $item['email'] . ' ' .
                                $item['title'] . ' ' .
                                $item['course']
                            ),
                            'UTF-8'
                        );
                        ?>
                        <tr
                            data-kind="<?= e($item['kind']) ?>"
                            data-pending="<?= !empty($item['pending']) ? '1' : '0' ?>"
                            data-search="<?= e($searchHaystack) ?>"
                            data-date="<?= e((string) ($item['when_ymd'] ?? '')) ?>"
                        >
                            <td>
                                <span class="sp-badge <?= $item['kind'] === 'exam' ? 'is-scheduled' : 'is-warn' ?>">
                                    <?= $item['kind'] === 'exam' ? 'Sınav' : 'Ödev' ?>
                                </span>
                            </td>
                            <td>
                                <strong><?= e($item['student'] !== '' ? $item['student'] : '—') ?></strong>
                                <?php if ($item['email'] !== ''): ?>
                                    <div class="panel-muted" style="font-size:0.78rem;"><?= e($item['email']) ?></div>
                                <?php endif; ?>
                                <?php if ($item['course'] !== ''): ?>
                                    <div class="panel-muted" style="font-size:0.78rem;"><?= e($item['course']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= e($item['title']) ?></td>
                            <td>
                                <?php if (!empty($item['pending'])): ?>
                                    <span class="sp-badge is-warn"><?= $item['kind'] === 'exam' ? 'Değerlendirme bekliyor' : 'Not bekleniyor' ?></span>
                                <?php elseif (($item['status'] ?? '') === 'graded'): ?>
                                    <span class="sp-badge is-ok">Notlandı</span>
                                <?php elseif (($item['status'] ?? '') === 'returned'): ?>
                                    <span class="sp-badge is-muted">İade</span>
                                <?php else: ?>
                                    <span class="sp-badge is-muted"><?= e((string) ($item['status'] ?? '—')) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($item['score_label']) ?></td>
                            <td>
                                <?php if ($item['result_href'] !== ''): ?>
                                    <a href="<?= e($item['result_href']) ?>"><?= e($item['result_label']) ?></a>
                                <?php else: ?>
                                    <?= e($item['result_label']) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= e($item['when']) ?></td>
                            <td>
                                <div class="sp-course-actions" style="justify-content:flex-end;flex-wrap:wrap;gap:0.35rem;">
                                    <a class="btn btn-<?= !empty($item['pending']) ? 'primary' : 'outline' ?> btn-sm"
                                       href="<?= e($item['href']) ?>">
                                        <?= !empty($item['pending']) ? 'Değerlendir' : 'İncele' ?>
                                    </a>
                                    <?php if (!empty($item['can_allow'])): ?>
                                        <?php if (!empty($item['allow_flag'])): ?>
                                            <span class="sp-badge is-ok"><?= $item['kind'] === 'exam' ? 'Tekrar açık' : 'Yeniden yükleme açık' ?></span>
                                            <form method="post" action="<?= e($item['action_url']) ?>" style="display:inline;">
                                                <?= auth_csrf_field() ?>
                                                <input type="hidden" name="action" value="<?= e($item['revoke_action']) ?>">
                                                <button type="submit" class="btn btn-outline btn-sm"><?= e($item['revoke_label']) ?></button>
                                            </form>
                                        <?php else: ?>
                                            <form method="post" action="<?= e($item['action_url']) ?>" style="display:inline;">
                                                <?= auth_csrf_field() ?>
                                                <input type="hidden" name="action" value="<?= e($item['allow_action']) ?>">
                                                <button type="submit" class="btn btn-outline btn-sm"><?= e($item['allow_label']) ?></button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="panel-muted tp-review-filter-empty" id="tp-review-filter-empty" hidden style="margin:0.85rem 0 0;">Bu filtrede kayıt yok.</p>
        </div>
    </section>
<?php endif; ?>

<script>
(function () {
    const pills = document.querySelectorAll('.tp-review-filters .ap-filter-pill');
    const rows = document.querySelectorAll('#tp-review-list tbody tr');
    const empty = document.getElementById('tp-review-filter-empty');
    const qInput = document.getElementById('tp-review-q');
    const fromInput = document.getElementById('tp-review-from');
    const toInput = document.getElementById('tp-review-to');
    if (!pills.length || !rows.length) return;

    let activeFilter = 'all';

    function applyFilters() {
        const q = (qInput?.value || '').trim().toLocaleLowerCase('tr');
        const from = fromInput?.value || '';
        const to = toInput?.value || '';
        let visible = 0;

        rows.forEach((row) => {
            const kind = row.dataset.kind || '';
            const pending = row.dataset.pending === '1';
            const search = row.dataset.search || '';
            const date = row.dataset.date || '';

            let show = true;
            if (activeFilter === 'pending') show = pending;
            else if (activeFilter === 'assignment' || activeFilter === 'exam') show = kind === activeFilter;

            if (show && q !== '') {
                show = search.includes(q);
            }
            if (show && from !== '' && (date === '' || date < from)) show = false;
            if (show && to !== '' && (date === '' || date > to)) show = false;

            row.hidden = !show;
            if (show) visible += 1;
        });

        if (empty) empty.hidden = visible > 0;
    }

    pills.forEach((pill) => {
        pill.addEventListener('click', () => {
            activeFilter = pill.dataset.filter || 'all';
            pills.forEach((p) => p.classList.toggle('is-active', p === pill));
            applyFilters();
        });
    });

    qInput?.addEventListener('input', applyFilters);
    fromInput?.addEventListener('change', applyFilters);
    toInput?.addEventListener('change', applyFilters);
})();
</script>

<?php endif; ?>
