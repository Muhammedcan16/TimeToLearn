<?php

declare(strict_types=1);

$examId = (int) ($examId ?? 0);
$flash = (string) ($pageFlash ?? '');
$flashType = (string) ($pageFlashType ?? 'success');
$exam = teacher_exam_by_id($examId);

if ($exam === null) {
    ?>
    <div class="panel-card sp-empty">
        <h3>Sınav bulunamadı</h3>
        <p><a href="<?= e(teacher_panel_url('panel/sinavlar')) ?>">Listeye dön</a></p>
    </div>
    <?php
    return;
}

$courseId = (int) $exam['course_id'];
$students = teacher_course_students($courseId);
$assigneeIds = teacher_exam_assignee_ids($examId);
$assignMode = $assigneeIds === [] ? 'course' : 'students';
$questions = admin_exam_questions($examId);
$attempts = admin_exam_attempts($examId, 80);
$statusLabels = ['draft' => 'Taslak', 'open' => 'Açık', 'closed' => 'Kapalı'];
$typeLabels = ['mcq' => 'Çoktan seçmeli', 'fill' => 'Boşluk doldurma', 'code' => 'Klasik / açık uçlu'];

$editQuestionId = isset($_GET['duzenle']) && ctype_digit((string) $_GET['duzenle'])
    ? (int) $_GET['duzenle']
    : 0;
$editQuestion = null;
if ($editQuestionId > 0) {
    foreach ($questions as $qRow) {
        if ((int) ($qRow['id'] ?? 0) === $editQuestionId) {
            $editQuestion = $qRow;
            break;
        }
    }
    if ($editQuestion === null) {
        $editQuestionId = 0;
    }
}
$isEditingQuestion = $editQuestion !== null;
$eqType = $isEditingQuestion ? (string) ($editQuestion['question_type'] ?? 'mcq') : 'mcq';
$eqCorrect = $isEditingQuestion ? strtolower((string) ($editQuestion['correct_option'] ?? 'a')) : 'a';
if (!in_array($eqCorrect, ['a', 'b', 'c', 'd'], true)) {
    $eqCorrect = 'a';
}

$detailUrl = static function (int $eid): string {
    return teacher_panel_url('panel/sinavlar/' . $eid);
};

$reviewUrl = static function (int $aid): string {
    return teacher_panel_url('panel/degerlendirmeler/sinav/' . $aid);
};

$toLocal = static function (?string $dt): string {
    if ($dt === null || $dt === '') {
        return '';
    }
    $ts = strtotime($dt);

    return $ts ? date('Y-m-d\TH:i', $ts) : '';
};

$isQuestionFlash = $flash !== '' && (str_contains($flash, 'Soru') || str_contains($flash, 'soru'));
?>
<div class="panel-hero">
    <div>
        <p class="panel-muted" style="margin:0 0 0.35rem;"><a href="<?= e(teacher_panel_url('panel/sinavlar')) ?>">← Sınavlar</a></p>
        <h2><?= e((string) $exam['title']) ?></h2>
        <p class="panel-muted"><?= e((string) ($exam['course_title'] ?? '')) ?></p>
    </div>
    <span class="panel-badge"><?= e($statusLabels[(string) ($exam['status'] ?? '')] ?? (string) ($exam['status'] ?? '')) ?></span>
</div>

<?php if ($flash !== '' && !$isQuestionFlash): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card panel-form" style="margin-bottom:1.25rem;">
    <h2 class="sp-section-title" style="margin-top:0;">Sınav ayarları</h2>
    <form method="post">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <div class="ap-form-grid">
            <div class="form-group">
                <label for="title">Başlık</label>
                <input id="title" type="text" name="title" required value="<?= e((string) $exam['title']) ?>">
            </div>
            <div class="form-group">
                <label for="status">Durum</label>
                <select id="status" name="status" class="ap-select" style="width:100%;">
                    <?php foreach ($statusLabels as $val => $lab): ?>
                        <option value="<?= e($val) ?>" <?= ($exam['status'] ?? '') === $val ? 'selected' : '' ?>><?= e($lab) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="starts_at">Başlangıç</label>
                <input id="starts_at" type="datetime-local" name="starts_at" value="<?= e($toLocal($exam['starts_at'] ?? null)) ?>">
            </div>
            <div class="form-group">
                <label for="ends_at">Bitiş</label>
                <input id="ends_at" type="datetime-local" name="ends_at" value="<?= e($toLocal($exam['ends_at'] ?? null)) ?>">
            </div>
            <div class="form-group">
                <label for="duration_minutes">Süre (dk)</label>
                <input id="duration_minutes" type="number" name="duration_minutes" min="5" max="300" value="<?= (int) ($exam['duration_minutes'] ?? 45) ?>">
            </div>
            <div class="form-group">
                <label for="pass_score">Geçme %</label>
                <input id="pass_score" type="number" name="pass_score" min="0" max="100" value="<?= (int) ($exam['pass_score'] ?? 60) ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="description">Açıklama</label>
            <textarea id="description" name="description" rows="2"><?= e((string) ($exam['description'] ?? '')) ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Kaydet</button>
    </form>
</section>

<section class="panel-card panel-form ta-assign-card" style="margin-bottom:1.25rem;">
    <div class="ta-assign-head">
        <div>
            <h2 class="sp-section-title" style="margin:0;">Atama</h2>
            <p class="panel-muted ta-assign-lead">Tüm sınıfa veya seçili öğrencilere verin.</p>
        </div>
        <span class="sp-badge <?= $assignMode === 'course' ? 'is-ok' : 'is-scheduled' ?>" id="ta-assign-badge">
            <?php if ($assignMode === 'course'): ?>
                Tüm sınıf
            <?php else: ?>
                <?= count($assigneeIds) ?> öğrenci
            <?php endif; ?>
        </span>
    </div>

    <form method="post" id="assign-form" class="ta-assign-form">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="assignees">

        <div class="ta-assign-modes" role="radiogroup" aria-label="Atama türü">
            <label class="ta-assign-mode<?= $assignMode === 'course' ? ' is-active' : '' ?>">
                <input type="radio" name="assign_mode" value="course" <?= $assignMode === 'course' ? 'checked' : '' ?>>
                <span class="ta-assign-mode-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </span>
                <span class="ta-assign-mode-copy">
                    <strong>Tüm sınıf</strong>
                    <em>Kayıtlı <?= count($students) ?> öğrenci</em>
                </span>
            </label>
            <label class="ta-assign-mode<?= $assignMode === 'students' ? ' is-active' : '' ?>">
                <input type="radio" name="assign_mode" value="students" <?= $assignMode === 'students' ? 'checked' : '' ?>>
                <span class="ta-assign-mode-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                </span>
                <span class="ta-assign-mode-copy">
                    <strong>Seçili öğrenciler</strong>
                    <em>Listeden tek tek seçin</em>
                </span>
            </label>
        </div>

        <div class="ta-assign-students" id="assignee-list" <?= $assignMode === 'course' ? 'hidden' : '' ?>>
            <?php if ($students === []): ?>
                <p class="panel-muted" style="margin:0;">Bu kursta kayıtlı öğrenci yok.</p>
            <?php else: ?>
                <div class="ta-assign-toolbar">
                    <input type="search" id="ta-assign-search" class="ta-assign-search" placeholder="Öğrenci ara…" aria-label="Öğrenci ara" autocomplete="off">
                    <div class="ta-assign-toolbar-actions">
                        <button type="button" class="btn btn-ghost btn-sm" id="ta-assign-all">Tümünü seç</button>
                        <button type="button" class="btn btn-ghost btn-sm" id="ta-assign-none">Temizle</button>
                    </div>
                </div>
                <p class="ta-assign-count panel-muted" id="ta-assign-count" aria-live="polite"></p>
                <div class="ta-assign-list" role="group" aria-label="Öğrenci listesi">
                    <?php foreach ($students as $st): ?>
                        <?php
                        $stId = (int) $st['id'];
                        $stName = (string) $st['name'];
                        $stEmail = (string) $st['email'];
                        $checked = in_array($stId, $assigneeIds, true);
                        $initials = mb_strtoupper(mb_substr(trim($stName) !== '' ? $stName : '?', 0, 1, 'UTF-8'), 'UTF-8');
                        $search = mb_strtolower(trim($stName . ' ' . $stEmail), 'UTF-8');
                        ?>
                        <label class="ta-assign-item<?= $checked ? ' is-checked' : '' ?>">
                            <input type="checkbox" name="assignee_ids[]" value="<?= $stId ?>"
                                <?= $checked ? 'checked' : '' ?>
                                data-search="<?= e($search) ?>">
                            <span class="ta-assign-avatar" aria-hidden="true"><?= e($initials) ?></span>
                            <span class="ta-assign-item-copy">
                                <strong><?= e($stName) ?></strong>
                                <em><?= e($stEmail) ?></em>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="panel-muted ta-assign-empty" id="ta-assign-empty" hidden>Aramaya uygun öğrenci yok.</p>
            <?php endif; ?>
        </div>

        <div class="ta-assign-footer">
            <button type="submit" class="btn btn-primary">Atamayı kaydet</button>
        </div>
    </form>
</section>
<script>
(function () {
    const form = document.getElementById('assign-form');
    const listWrap = document.getElementById('assignee-list');
    const badge = document.getElementById('ta-assign-badge');
    const search = document.getElementById('ta-assign-search');
    const countEl = document.getElementById('ta-assign-count');
    const emptyEl = document.getElementById('ta-assign-empty');
    const btnAll = document.getElementById('ta-assign-all');
    const btnNone = document.getElementById('ta-assign-none');
    if (!form || !listWrap) return;

    const modes = form.querySelectorAll('.ta-assign-mode');
    const radios = form.querySelectorAll('input[name="assign_mode"]');

    function checkedBoxes() {
        return [...listWrap.querySelectorAll('input[type="checkbox"]:checked')];
    }

    function visibleBoxes() {
        return [...listWrap.querySelectorAll('.ta-assign-item:not([hidden]) input[type="checkbox"]')];
    }

    function syncModeUi() {
        const mode = form.querySelector('input[name="assign_mode"]:checked')?.value || 'course';
        listWrap.hidden = mode !== 'students';
        modes.forEach((el) => {
            const input = el.querySelector('input[type="radio"]');
            el.classList.toggle('is-active', !!input?.checked);
        });
        if (badge) {
            if (mode === 'course') {
                badge.className = 'sp-badge is-ok';
                badge.textContent = 'Tüm sınıf';
            } else {
                badge.className = 'sp-badge is-scheduled';
                badge.textContent = checkedBoxes().length + ' öğrenci';
            }
        }
        updateCount();
    }

    function syncItemState(item) {
        const input = item.querySelector('input[type="checkbox"]');
        item.classList.toggle('is-checked', !!input?.checked);
    }

    function updateCount() {
        if (!countEl) return;
        const mode = form.querySelector('input[name="assign_mode"]:checked')?.value;
        if (mode !== 'students') {
            countEl.textContent = '';
            return;
        }
        const total = listWrap.querySelectorAll('input[type="checkbox"]').length;
        const selected = checkedBoxes().length;
        const visible = visibleBoxes().length;
        countEl.textContent = selected + ' / ' + total + ' seçili'
            + (search?.value.trim() ? ' · ' + visible + ' sonuç' : '');
        if (badge && mode === 'students') {
            badge.textContent = selected + ' öğrenci';
        }
    }

    function applySearch() {
        const q = (search?.value || '').trim().toLocaleLowerCase('tr');
        let visible = 0;
        listWrap.querySelectorAll('.ta-assign-item').forEach((item) => {
            const input = item.querySelector('input[type="checkbox"]');
            const hay = input?.dataset.search || '';
            const show = !q || hay.includes(q);
            item.hidden = !show;
            if (show) visible += 1;
        });
        if (emptyEl) emptyEl.hidden = visible > 0;
        updateCount();
    }

    radios.forEach((el) => el.addEventListener('change', syncModeUi));
    listWrap.querySelectorAll('.ta-assign-item').forEach((item) => {
        const input = item.querySelector('input[type="checkbox"]');
        input?.addEventListener('change', () => {
            syncItemState(item);
            updateCount();
        });
        syncItemState(item);
    });
    search?.addEventListener('input', applySearch);
    btnAll?.addEventListener('click', () => {
        visibleBoxes().forEach((input) => {
            input.checked = true;
            syncItemState(input.closest('.ta-assign-item'));
        });
        updateCount();
    });
    btnNone?.addEventListener('click', () => {
        visibleBoxes().forEach((input) => {
            input.checked = false;
            syncItemState(input.closest('.ta-assign-item'));
        });
        updateCount();
    });

    syncModeUi();
    applySearch();
})();
</script>

<section class="panel-card panel-form tp-q-card" id="sorular" style="margin-bottom:1.25rem;">
    <div class="tp-q-head">
        <div>
            <h2 class="tp-q-title"><?= $isEditingQuestion ? 'Soruyu düzenle' : 'Soru ekle' ?></h2>
            <p class="panel-muted tp-q-lead">Önce soru türünü seçin; alanlar türe göre açılır. Klasik sorularda anahtarı boş bırakırsanız puanlamayı siz yaparsınız.</p>
        </div>
        <span class="sp-badge is-muted"><?= count($questions) ?> soru</span>
    </div>

    <?php if ($isQuestionFlash): ?>
        <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
    <?php endif; ?>

    <?php if ($isEditingQuestion): ?>
        <p class="tp-q-editing-banner">
            <span>Soru #<?= $editQuestionId ?> düzenleniyor</span>
            <a href="<?= e($detailUrl($examId) . '#sorular') ?>">Vazgeç</a>
        </p>
    <?php endif; ?>

    <form method="post" class="tp-q-form" id="tp-q-form" action="<?= e($detailUrl($examId) . '#sorular') ?>">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="<?= $isEditingQuestion ? 'update_question' : 'add_question' ?>">
        <?php if ($isEditingQuestion): ?>
            <input type="hidden" name="question_id" value="<?= $editQuestionId ?>">
        <?php endif; ?>

        <div class="tp-q-block">
            <h3 class="tp-q-block-title">Soru türü</h3>
            <div class="tp-q-types" role="radiogroup" aria-label="Soru türü">
                <?php foreach ([
                    'mcq' => ['Çoktan seçmeli', 'A–D şıkları'],
                    'fill' => ['Boşluk doldurma', 'Kısa cevap / anahtar'],
                    'code' => ['Klasik', 'Açık uçlu · manuel not'],
                ] as $val => $lab): ?>
                    <label class="tp-q-type<?= $eqType === $val ? ' is-active' : '' ?>">
                        <input type="radio" name="question_type" value="<?= e($val) ?>" <?= $eqType === $val ? 'checked' : '' ?>>
                        <strong><?= e($lab[0]) ?></strong>
                        <em><?= e($lab[1]) ?></em>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="tp-q-block">
            <h3 class="tp-q-block-title">Soru metni</h3>
            <div class="form-group" style="margin:0;">
                <label for="question">Soru</label>
                <textarea id="question" name="question" rows="3" required placeholder="Soruyu buraya yazın…"><?= e((string) ($editQuestion['question'] ?? '')) ?></textarea>
            </div>
            <div class="tp-q-meta">
                <div class="form-group">
                    <label for="points">Puan</label>
                    <input id="points" type="number" name="points" min="1" value="<?= (int) ($editQuestion['points'] ?? 1) ?>">
                </div>
                <div class="form-group">
                    <label for="time_seconds">Süre (sn)</label>
                    <input id="time_seconds" type="number" name="time_seconds" min="15" value="<?= (int) ($editQuestion['time_seconds'] ?? 90) ?>">
                </div>
            </div>
        </div>

        <div class="tp-q-block" data-q-panel="mcq" <?= $eqType !== 'mcq' ? 'hidden' : '' ?>>
            <h3 class="tp-q-block-title">Şıklar · doğru cevabı seçin</h3>
            <div class="tp-q-options" role="radiogroup" aria-label="Doğru şık">
                <?php foreach (['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D'] as $opt => $lab): ?>
                    <?php
                    $optVal = (string) ($editQuestion['option_' . $opt] ?? '');
                    $isCorrect = $eqCorrect === $opt;
                    ?>
                    <div class="tp-q-choice<?= $isCorrect ? ' is-correct' : '' ?>">
                        <label class="tp-q-choice-radio" title="Doğru şık: <?= $lab ?>">
                            <input type="radio" name="correct_option" value="<?= e($opt) ?>" <?= $isCorrect ? 'checked' : '' ?>>
                            <span class="tp-q-choice-letter"><?= $lab ?></span>
                        </label>
                        <input class="tp-q-choice-input" type="text" name="option_<?= $opt ?>"
                               value="<?= e($optVal) ?>"
                               placeholder="<?= $lab ?> şıkkını yazın"
                               autocomplete="off"
                               <?= in_array($opt, ['a', 'b'], true) ? 'required' : '' ?>>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="tp-create-hint" style="margin-top:0.65rem;">Soldaki harfe tıklayarak doğru şıkkı işaretleyin. En az A ve B dolu olmalı.</p>
        </div>

        <div class="tp-q-block" data-q-panel="fill" <?= $eqType !== 'fill' ? 'hidden' : '' ?>>
            <h3 class="tp-q-block-title">Cevap anahtarı</h3>
            <div class="form-group" style="margin:0;">
                <label for="answer_key">Beklenen cevap</label>
                <input id="answer_key" type="text" name="answer_key"
                       value="<?= e((string) ($editQuestion['answer_key'] ?? '')) ?>"
                       placeholder="Örn. Ankara" autocomplete="off"
                       <?= $eqType !== 'fill' ? 'disabled' : '' ?>>
                <span class="tp-create-hint">Doluysa otomatik kontrol edilir; boşsa eğitmen puanlar.</span>
            </div>
        </div>

        <div class="tp-q-block" data-q-panel="code" <?= $eqType !== 'code' ? 'hidden' : '' ?>>
            <h3 class="tp-q-block-title">Klasik değerlendirme</h3>
            <p class="panel-muted" style="margin:0;">Cevap anahtarı kullanılmaz. Öğrenci yazısını Değerlendirmeler sayfasından puanlarsınız.</p>
        </div>

        <div class="tp-q-foot">
            <?php if ($isEditingQuestion): ?>
                <a class="btn btn-outline" href="<?= e($detailUrl($examId) . '#sorular') ?>">Vazgeç</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary">
                <?= $isEditingQuestion ? 'Soruyu kaydet' : 'Soru ekle' ?>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
            </button>
        </div>
    </form>

    <div class="tp-q-list-wrap">
        <h3 class="tp-q-list-title">Mevcut sorular</h3>
        <?php if ($questions === []): ?>
            <p class="panel-muted" style="margin:0;">Henüz soru yok. Yukarıdan ilk soruyu ekleyin.</p>
        <?php else: ?>
            <ul class="tp-q-list">
                <?php foreach ($questions as $i => $q): ?>
                    <?php
                    $qid = (int) ($q['id'] ?? 0);
                    $qt = (string) ($q['question_type'] ?? 'mcq');
                    $manual = in_array($qt, ['fill', 'code'], true) && trim((string) ($q['answer_key'] ?? '')) === '';
                    $correctOpt = strtolower((string) ($q['correct_option'] ?? ''));
                    ?>
                    <li class="tp-q-item<?= $editQuestionId === $qid ? ' is-editing' : '' ?>" data-q-item>
                        <div class="tp-q-item-row">
                            <button type="button" class="tp-q-toggle" data-q-toggle aria-expanded="false" aria-label="Soruyu aç/kapa">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div class="tp-q-item-main">
                                <strong><?= ($i + 1) ?>. <?= e((string) $q['question']) ?></strong>
                                <div class="tp-q-item-meta">
                                    <span class="sp-badge is-muted"><?= e($typeLabels[$qt] ?? $qt) ?></span>
                                    <span class="panel-muted"><?= (int) $q['points'] ?> puan · <?= (int) ($q['time_seconds'] ?? 0) ?> sn</span>
                                    <?php if ($manual): ?>
                                        <span class="sp-badge is-warn">Manuel not</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="tp-q-item-actions">
                                <a class="btn btn-outline btn-sm" href="<?= e($detailUrl($examId) . '?duzenle=' . $qid . '#sorular') ?>">Düzenle</a>
                                <form method="post" action="<?= e($detailUrl($examId) . '#sorular') ?>" class="tp-q-delete-form"
                                      onsubmit="return confirm('Bu soru silinsin mi?');">
                                    <?= auth_csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_question">
                                    <input type="hidden" name="question_id" value="<?= $qid ?>">
                                    <button type="submit" class="btn btn-outline btn-sm tp-q-delete-btn">Sil</button>
                                </form>
                            </div>
                        </div>
                        <div class="tp-q-item-detail" hidden>
                            <?php if ($qt === 'mcq'): ?>
                                <ul class="tp-q-preview-options">
                                    <?php foreach (['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D'] as $opt => $lab): ?>
                                        <?php $txt = trim((string) ($q['option_' . $opt] ?? '')); ?>
                                        <?php if ($txt === '') continue; ?>
                                        <li class="<?= $correctOpt === $opt ? 'is-correct' : '' ?>">
                                            <span><?= $lab ?></span>
                                            <em><?= e($txt) ?></em>
                                            <?php if ($correctOpt === $opt): ?><strong>Doğru</strong><?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php elseif ($qt === 'fill'): ?>
                                <p class="panel-muted" style="margin:0;">
                                    Anahtar:
                                    <strong><?= trim((string) ($q['answer_key'] ?? '')) !== '' ? e((string) $q['answer_key']) : '— (manuel)' ?></strong>
                                </p>
                            <?php else: ?>
                                <p class="panel-muted" style="margin:0;">Açık uçlu soru · eğitmen puanlar.</p>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
<script>
(function () {
    const form = document.getElementById('tp-q-form');
    if (form) {
        const types = form.querySelectorAll('.tp-q-type');
        const panels = form.querySelectorAll('[data-q-panel]');
        const answerKey = form.querySelector('#answer_key');
        const choices = form.querySelectorAll('.tp-q-choice');

        function syncType() {
            const type = form.querySelector('input[name="question_type"]:checked')?.value || 'mcq';
            types.forEach((el) => {
                const input = el.querySelector('input[type="radio"]');
                el.classList.toggle('is-active', !!input?.checked);
            });
            panels.forEach((panel) => {
                panel.hidden = panel.getAttribute('data-q-panel') !== type;
            });
            form.querySelectorAll('.tp-q-choice-input').forEach((input) => {
                const name = input.getAttribute('name') || '';
                const need = type === 'mcq' && (name === 'option_a' || name === 'option_b');
                input.required = need;
                input.disabled = type !== 'mcq';
            });
            form.querySelectorAll('input[name="correct_option"]').forEach((input) => {
                input.disabled = type !== 'mcq';
            });
            if (answerKey) {
                answerKey.disabled = type !== 'fill';
            }
        }

        function syncCorrectChoice() {
            const selected = form.querySelector('input[name="correct_option"]:checked')?.value;
            choices.forEach((el) => {
                const input = el.querySelector('input[name="correct_option"]');
                el.classList.toggle('is-correct', !!input && input.value === selected);
            });
        }

        form.querySelectorAll('input[name="question_type"]').forEach((el) => {
            el.addEventListener('change', syncType);
        });
        form.querySelectorAll('input[name="correct_option"]').forEach((el) => {
            el.addEventListener('change', syncCorrectChoice);
        });
        form.addEventListener('submit', () => {
            const type = form.querySelector('input[name="question_type"]:checked')?.value || 'mcq';
            if (type !== 'fill' && answerKey) {
                answerKey.disabled = false;
                if (type === 'code' || type === 'mcq') answerKey.value = '';
            }
            // disabled alanlar POST'a gitmez; mcq dışı türlerde şıkları temizle
            if (type !== 'mcq') {
                form.querySelectorAll('.tp-q-choice-input').forEach((input) => {
                    input.disabled = false;
                    input.value = '';
                });
                form.querySelectorAll('input[name="correct_option"]').forEach((input) => {
                    input.disabled = false;
                });
            }
        });
        syncType();
        syncCorrectChoice();
    }

    document.querySelectorAll('[data-q-item]').forEach((item) => {
        const btn = item.querySelector('[data-q-toggle]');
        const detail = item.querySelector('.tp-q-item-detail');
        if (!btn || !detail) return;
        btn.addEventListener('click', () => {
            const open = btn.getAttribute('aria-expanded') === 'true';
            btn.setAttribute('aria-expanded', open ? 'false' : 'true');
            item.classList.toggle('is-open', !open);
            detail.hidden = open;
        });
    });

    if (location.hash === '#sorular') {
        document.getElementById('sorular')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
})();
</script>

<section class="sp-courses-block">
    <h2 class="sp-section-title">Sonuçlar / değerlendirme</h2>
    <div class="panel-card ap-table-wrap">
        <?php if ($attempts === []): ?>
            <p class="panel-muted" style="margin:0;">Henüz deneme yok.</p>
        <?php else: ?>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Öğrenci</th>
                        <th>Durum</th>
                        <th>Puan</th>
                        <th>Sonuç</th>
                        <th>Teslim</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attempts as $a): ?>
                        <?php
                        $pending = !empty($a['pending_review']);
                        $aid = (int) $a['id'];
                        $canReview = in_array((string) ($a['status'] ?? ''), ['submitted', 'graded'], true);
                        ?>
                        <tr>
                            <td>
                                <strong><?= e((string) ($a['student_name'] ?? '—')) ?></strong>
                                <div class="panel-muted" style="font-size:0.78rem;"><?= e((string) ($a['student_email'] ?? '')) ?></div>
                            </td>
                            <td>
                                <?php if ($pending): ?>
                                    <span class="sp-badge is-warn">Değerlendirme bekliyor</span>
                                <?php elseif (($a['status'] ?? '') === 'graded'): ?>
                                    <span class="sp-badge is-ok">Notlandı</span>
                                <?php elseif (($a['status'] ?? '') === 'in_progress'): ?>
                                    <span class="sp-badge is-muted">Devam ediyor</span>
                                <?php else: ?>
                                    <span class="sp-badge is-muted"><?= e((string) ($a['status'] ?? '—')) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($pending): ?>
                                    Bekliyor
                                <?php elseif ($a['score'] !== null && $a['score'] !== ''): ?>
                                    %<?= (int) $a['score'] ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($pending || $a['passed'] === null || $a['passed'] === ''): ?>
                                    —
                                <?php else: ?>
                                    <?= !empty($a['passed']) ? 'Geçti' : 'Kaldı' ?>
                                <?php endif; ?>
                            </td>
                            <td><?= !empty($a['submitted_at']) ? e(date('d.m.Y H:i', strtotime((string) $a['submitted_at']))) : '—' ?></td>
                            <td>
                                <div class="sp-course-actions" style="flex-wrap:wrap;gap:0.35rem;">
                                    <?php if ($canReview): ?>
                                        <a class="btn btn-<?= $pending ? 'primary' : 'outline' ?> btn-sm"
                                           href="<?= e($reviewUrl($aid)) ?>">
                                            <?= $pending ? 'Değerlendir' : 'İncele' ?>
                                        </a>
                                        <?php if (!empty($a['retake_allowed'])): ?>
                                            <form method="post" style="display:inline;">
                                                <?= auth_csrf_field() ?>
                                                <input type="hidden" name="action" value="revoke_retake">
                                                <input type="hidden" name="attempt_id" value="<?= $aid ?>">
                                                <button type="submit" class="btn btn-outline btn-sm">İzni kaldır</button>
                                            </form>
                                            <span class="sp-badge is-ok">Tekrar açık</span>
                                        <?php else: ?>
                                            <form method="post" style="display:inline;">
                                                <?= auth_csrf_field() ?>
                                                <input type="hidden" name="action" value="allow_retake">
                                                <input type="hidden" name="attempt_id" value="<?= $aid ?>">
                                                <button type="submit" class="btn btn-outline btn-sm">Tekrar izin ver</button>
                                            </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
