<?php

$uid = student_id();
$exams = student_exams($uid);

$courses = [];
$countAll = count($exams);
$countTodo = 0;
$countActive = 0;
$countDone = 0;
$countClosed = 0;

foreach ($exams as $ex) {
    $ctitle = trim((string) ($ex['course_title'] ?? ''));
    if ($ctitle !== '') {
        $courses[$ctitle] = $ctitle;
    }
    $hasActive = !empty($ex['active_attempt_id']);
    $taken = !empty($ex['last_attempt_id']);
    $retakeAllowed = !empty($ex['retake_allowed']);
    $isOpen = ($ex['status'] ?? '') === 'open';
    $canEnter = $hasActive || !$taken || $retakeAllowed;

    if ($hasActive) {
        $countActive++;
    } elseif (!$isOpen) {
        $countClosed++;
    } elseif ($isOpen && $canEnter) {
        $countTodo++;
    } elseif ($taken) {
        $countDone++;
    }
}
ksort($courses, SORT_NATURAL | SORT_FLAG_CASE);

?>
<div class="sp-page-intro">
    <p>Sorular tek tek gelir; her sorunun kendi süresi vardır. Klasik soruların notu öğretmen onayından sonra Sonuçlar’da görünür. Tamamlanan sınava tekrar giriş yalnızca öğretmen izniyle açılır.</p>
</div>

<?php if (!$exams): ?>
    <div class="panel-card sp-empty">
        <div class="sp-empty-icon"><?= panel_nav_icon('exam') ?></div>
        <h3>Tanımlı sınav yok</h3>
        <p>Kurs sınavların açıldığında burada listelenir.</p>
    </div>
<?php else: ?>
    <div class="sp-exam-list-head">
        <h2 class="sp-section-title" style="margin:0;">Sınavlarım</h2>
        <span class="panel-muted" id="sp-exam-count"><?= $countAll ?> kayıt</span>
    </div>

    <div class="panel-card sp-exam-filters" id="sp-exam-filters">
        <div class="sp-exam-filter-row">
            <label class="tp-exam-search">
                <span class="tp-exam-search-label">Ara</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" id="sp-exam-q" placeholder="Sınav veya kurs ara…" autocomplete="off" aria-label="Sınav ara">
            </label>
            <div class="form-group sp-exam-select">
                <label for="sp-exam-course">Kurs</label>
                <select id="sp-exam-course" class="ap-select" aria-label="Kurs filtresi">
                    <option value="">Tüm kurslar</option>
                    <?php foreach ($courses as $title): ?>
                        <option value="<?= e(mb_strtolower($title, 'UTF-8')) ?>"><?= e($title) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="ap-filter-bar" role="tablist" aria-label="Durum filtresi">
            <button type="button" class="ap-filter-pill is-active" data-filter="all">Tümü (<?= $countAll ?>)</button>
            <button type="button" class="ap-filter-pill" data-filter="todo">Girilmeli (<?= $countTodo ?>)</button>
            <button type="button" class="ap-filter-pill" data-filter="active">Devam (<?= $countActive ?>)</button>
            <button type="button" class="ap-filter-pill" data-filter="done">Tamamlanan (<?= $countDone ?>)</button>
            <button type="button" class="ap-filter-pill" data-filter="closed">Kapalı (<?= $countClosed ?>)</button>
        </div>
    </div>

    <div class="sp-exam-list" id="sp-exam-list">
        <?php foreach ($exams as $ex): ?>
            <?php
            $hasActive = !empty($ex['active_attempt_id']);
            $pending = !empty($ex['last_pending']) && empty($ex['last_visible']);
            $taken = !empty($ex['last_attempt_id']);
            $retakeAllowed = !empty($ex['retake_allowed']);
            $isOpen = ($ex['status'] ?? '') === 'open';
            $canEnter = $hasActive || !$taken || $retakeAllowed;
            $courseTitle = trim((string) ($ex['course_title'] ?? ''));
            $title = (string) ($ex['title'] ?? '');
            $search = mb_strtolower(trim($title . ' ' . $courseTitle), 'UTF-8');

            if ($hasActive) {
                $filterKey = 'active';
                $badgeClass = 'is-live';
                $badgeLabel = 'Devam ediyor';
            } elseif ($retakeAllowed && $isOpen) {
                $filterKey = 'todo';
                $badgeClass = 'is-ok';
                $badgeLabel = 'Tekrar açık';
            } elseif ($isOpen && $canEnter) {
                $filterKey = 'todo';
                $badgeClass = 'is-ok';
                $badgeLabel = 'Açık';
            } elseif ($isOpen && $taken && !$retakeAllowed) {
                $filterKey = 'done';
                $badgeClass = 'is-muted';
                $badgeLabel = 'Tamamlandı';
            } else {
                $filterKey = 'closed';
                $badgeClass = 'is-muted';
                $badgeLabel = 'Kapalı';
            }

            $needsAction = ($filterKey === 'todo' || $filterKey === 'active');
            $countdown = null;
            if ($needsAction && !empty($ex['ends_at'])) {
                $countdown = student_due_countdown((string) $ex['ends_at']);
            }

            $stateLabel = 'Girilmedi';
            if ($hasActive) {
                $stateLabel = 'Yarım kaldı — devam et';
            } elseif ($pending) {
                $stateLabel = 'Değerlendirme bekliyor';
            } elseif ($taken && !empty($ex['last_visible'])) {
                $stateLabel = '%' . (int) $ex['last_score'] . (!empty($ex['last_passed']) ? ' · Geçti' : ' · Kaldı');
            } elseif ($taken) {
                $stateLabel = 'Tamamlandı';
            }
            ?>
            <details
                class="panel-card sp-exam-item<?= $needsAction ? ' is-pending' : '' ?>"
                data-search="<?= e($search) ?>"
                data-course="<?= e(mb_strtolower($courseTitle, 'UTF-8')) ?>"
                data-filter="<?= e($filterKey) ?>"
                <?= $needsAction ? ' open' : '' ?>
            >
                <summary class="sp-exam-summary">
                    <div class="sp-exam-summary-text">
                        <strong><?= e($title) ?></strong>
                        <span><?= e($courseTitle !== '' ? $courseTitle : 'Kurs') ?></span>
                    </div>
                    <div class="sp-exam-summary-side">
                        <?php if ($countdown !== null): ?>
                            <span
                                class="sp-due-countdown<?= !empty($countdown['urgent']) ? ' is-urgent' : '' ?><?= !empty($countdown['expired']) ? ' is-expired' : '' ?>"
                                data-due-at="<?= e($countdown['due_iso']) ?>"
                                data-live-countdown
                                title="Bitiş: <?= e(date('d.m.Y H:i', strtotime((string) $ex['ends_at']))) ?>"
                            >
                                <span class="sp-due-countdown-label">Kalan</span>
                                <strong data-countdown-value><?= e($countdown['label']) ?></strong>
                            </span>
                        <?php endif; ?>
                        <span class="sp-badge <?= e($badgeClass) ?>"><?= e($badgeLabel) ?></span>
                        <span class="sp-assign-chevron" aria-hidden="true"></span>
                    </div>
                </summary>

                <div class="sp-exam-panel">
                    <?php if (!empty($ex['description'])): ?>
                        <p class="sp-exam-desc"><?= e((string) $ex['description']) ?></p>
                    <?php endif; ?>
                    <ul class="sp-detail-list">
                        <li><span>Başlangıç</span><strong><?= !empty($ex['starts_at']) ? e(date('d.m.Y H:i', strtotime((string) $ex['starts_at']))) : '—' ?></strong></li>
                        <li><span>Bitiş</span><strong><?= !empty($ex['ends_at']) ? e(date('d.m.Y H:i', strtotime((string) $ex['ends_at']))) : '—' ?></strong></li>
                        <li><span>Soru</span><strong><?= (int) $ex['question_count'] ?></strong></li>
                        <li><span>Geçme</span><strong>%<?= (int) $ex['pass_score'] ?></strong></li>
                        <li><span>Son durum</span><strong><?= e($stateLabel) ?></strong></li>
                    </ul>
                    <div class="sp-exam-actions">
                        <?php if ($isOpen && $canEnter): ?>
                            <a class="btn btn-primary btn-sm" href="<?= e(student_panel_url('sinavlar/' . (int) $ex['id'])) ?>">
                                <?= $hasActive ? 'Devam Et' : ($taken ? 'Tekrar Dene' : 'Sınava Gir') ?>
                            </a>
                        <?php elseif ($isOpen && $taken && !$retakeAllowed): ?>
                            <p class="panel-muted" style="margin:0;font-size:0.88rem;">
                                Tekrar deneme kapalı. Öğretmeniniz izin verirse burada açılır.
                            </p>
                        <?php endif; ?>
                        <?php if ($taken && !$hasActive): ?>
                            <a class="btn btn-outline btn-sm" href="<?= e(student_panel_url('sonuclar')) ?>">Sonuçlar</a>
                        <?php endif; ?>
                    </div>
                </div>
            </details>
        <?php endforeach; ?>
        <p class="panel-muted sp-exam-empty" id="sp-exam-empty" hidden>Filtreye uygun sınav yok.</p>
    </div>

    <script>
    (function () {
        const q = document.getElementById('sp-exam-q');
        const course = document.getElementById('sp-exam-course');
        const pills = document.querySelectorAll('#sp-exam-filters .ap-filter-pill');
        const items = document.querySelectorAll('#sp-exam-list .sp-exam-item');
        const empty = document.getElementById('sp-exam-empty');
        const countEl = document.getElementById('sp-exam-count');
        if (!items.length) return;

        let filter = 'all';

        function apply() {
            const term = (q?.value || '').trim().toLocaleLowerCase('tr');
            const crs = course?.value || '';
            let visible = 0;

            items.forEach((item) => {
                const hay = item.dataset.search || '';
                let show = true;
                if (term && !hay.includes(term)) show = false;
                if (show && crs && (item.dataset.course || '') !== crs) show = false;
                if (show && filter !== 'all' && (item.dataset.filter || '') !== filter) show = false;
                item.hidden = !show;
                if (show) visible += 1;
            });

            if (empty) empty.hidden = visible > 0;
            if (countEl) countEl.textContent = visible + ' kayıt';
        }

        q?.addEventListener('input', apply);
        course?.addEventListener('change', apply);
        pills.forEach((pill) => {
            pill.addEventListener('click', () => {
                filter = pill.dataset.filter || 'all';
                pills.forEach((p) => p.classList.toggle('is-active', p === pill));
                apply();
            });
        });
    })();
    </script>
<?php endif; ?>
