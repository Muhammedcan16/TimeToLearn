<?php

declare(strict_types=1);

$flash = '';
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $res = admin_set_exam_status((int) ($_POST['exam_id'] ?? 0), (string) ($_POST['status'] ?? ''));
        if ($res['ok']) {
            $flash = 'Sınav durumu güncellendi.';
        } else {
            $flash = $res['error'] ?? 'Güncellenemedi.';
            $flashType = 'error';
        }
    }
}

$rows = admin_exams();
$statusLabels = ['draft' => 'Taslak', 'open' => 'Açık', 'closed' => 'Kapalı'];

$instructors = [];
$courses = [];
$openCount = 0;
$draftCount = 0;
$closedCount = 0;
$pendingAttempts = 0;

foreach ($rows as $row) {
    $iname = trim((string) ($row['instructor_name'] ?? ''));
    if ($iname !== '') {
        $instructors[$iname] = $iname;
    }
    $ctitle = trim((string) ($row['course_title'] ?? ''));
    if ($ctitle !== '') {
        $courses[$ctitle] = $ctitle;
    }
    $st = (string) ($row['status'] ?? 'draft');
    if ($st === 'open') {
        $openCount++;
    } elseif ($st === 'closed') {
        $closedCount++;
    } else {
        $draftCount++;
    }
    $pendingAttempts += (int) ($row['active_attempts'] ?? 0);
}
ksort($instructors, SORT_NATURAL | SORT_FLAG_CASE);
ksort($courses, SORT_NATURAL | SORT_FLAG_CASE);
?>
<div class="panel-hero">
    <div>
        <h2>Sınavlar</h2>
        <p class="panel-muted">Tüm sınavlar — eğitmen, kurs veya isme göre filtreleyin; detayda inceleme ve düzenleme yapın.</p>
    </div>
    <span class="panel-badge"><?= count($rows) ?> sınav</span>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<div class="tp-review-stats ap-sinav-stats">
    <article class="panel-card tp-review-stat">
        <span class="panel-muted">Açık</span>
        <strong><?= $openCount ?></strong>
    </article>
    <article class="panel-card tp-review-stat">
        <span class="panel-muted">Taslak</span>
        <strong><?= $draftCount ?></strong>
    </article>
    <article class="panel-card tp-review-stat">
        <span class="panel-muted">Kapalı</span>
        <strong><?= $closedCount ?></strong>
        <?php if ($pendingAttempts > 0): ?>
            <span class="panel-muted" style="font-size:0.78rem;"><?= $pendingAttempts ?> devam eden deneme</span>
        <?php endif; ?>
    </article>
</div>

<?php if ($rows === []): ?>
    <div class="panel-card sp-empty">
        <div class="sp-empty-icon"><?= panel_nav_icon('exam') ?></div>
        <h3>Sınav yok</h3>
        <p>Eğitmenler sınav oluşturunca burada listelenir.</p>
    </div>
<?php else: ?>
    <section class="tp-exam-list-section">
        <div class="tp-exam-list-head">
            <h2 class="sp-section-title" style="margin:0;">Sınav listesi</h2>
            <span class="panel-muted" id="ap-sinav-count"><?= count($rows) ?> kayıt</span>
        </div>

        <div class="panel-card tp-exam-filters ap-sinav-filters" id="ap-sinav-filters">
            <div class="ap-odev-filter-row">
                <label class="tp-exam-search">
                    <span class="tp-exam-search-label">Ara</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" id="ap-sinav-q" placeholder="Sınav ismi ara…" autocomplete="off" aria-label="Sınav ara">
                </label>
                <div class="form-group ap-odev-select">
                    <label for="ap-sinav-instructor">Eğitmen</label>
                    <select id="ap-sinav-instructor" class="ap-select" aria-label="Eğitmen filtresi">
                        <option value="">Tüm eğitmenler</option>
                        <?php foreach ($instructors as $name): ?>
                            <option value="<?= e(mb_strtolower($name, 'UTF-8')) ?>"><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group ap-odev-select">
                    <label for="ap-sinav-course">Kurs</label>
                    <select id="ap-sinav-course" class="ap-select" aria-label="Kurs filtresi">
                        <option value="">Tüm kurslar</option>
                        <?php foreach ($courses as $title): ?>
                            <option value="<?= e(mb_strtolower($title, 'UTF-8')) ?>"><?= e($title) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="ap-filter-bar" role="tablist" aria-label="Durum filtresi">
                <button type="button" class="ap-filter-pill is-active" data-status="all">Tümü</button>
                <button type="button" class="ap-filter-pill" data-status="open">Açık (<?= $openCount ?>)</button>
                <button type="button" class="ap-filter-pill" data-status="draft">Taslak (<?= $draftCount ?>)</button>
                <button type="button" class="ap-filter-pill" data-status="closed">Kapalı (<?= $closedCount ?>)</button>
            </div>
        </div>

        <div class="panel-card ap-table-wrap">
            <table class="ap-table ap-sinav-table" id="ap-sinav-table">
                <thead>
                    <tr>
                        <th>Sınav</th>
                        <th>Kurs</th>
                        <th>Eğitmen</th>
                        <th>Durum</th>
                        <th>Soru</th>
                        <th>Deneme</th>
                        <th>Geçme</th>
                        <th>Süre</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $st = (string) ($row['status'] ?? 'draft');
                        $badgeClass = $st === 'open' ? 'is-ok' : ($st === 'draft' ? 'is-muted' : 'is-warn');
                        $instructor = trim((string) ($row['instructor_name'] ?? ''));
                        $course = trim((string) ($row['course_title'] ?? ''));
                        $title = (string) ($row['title'] ?? '');
                        $search = mb_strtolower(trim($title . ' ' . $course . ' ' . $instructor), 'UTF-8');
                        $activeAttempts = (int) ($row['active_attempts'] ?? 0);
                        ?>
                        <tr
                            data-search="<?= e($search) ?>"
                            data-instructor="<?= e(mb_strtolower($instructor, 'UTF-8')) ?>"
                            data-course="<?= e(mb_strtolower($course, 'UTF-8')) ?>"
                            data-status="<?= e($st) ?>"
                        >
                            <td>
                                <strong><?= e($title) ?></strong>
                                <?php if ($activeAttempts > 0): ?>
                                    <div class="ap-odev-badges">
                                        <span class="sp-badge is-warn"><?= $activeAttempts ?> devam ediyor</span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?= e($course !== '' ? $course : '—') ?></td>
                            <td><?= e($instructor !== '' ? $instructor : '—') ?></td>
                            <td>
                                <span class="sp-badge <?= e($badgeClass) ?>"><?= e($statusLabels[$st] ?? $st) ?></span>
                            </td>
                            <td><?= (int) ($row['question_count'] ?? 0) ?></td>
                            <td><?= (int) ($row['attempt_count'] ?? 0) ?></td>
                            <td>%<?= (int) ($row['pass_score'] ?? 0) ?></td>
                            <td><?= (int) ($row['duration_minutes'] ?? 0) ?> dk</td>
                            <td>
                                <div class="ap-sinav-actions">
                                    <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/sinavlar/' . (int) $row['id'])) ?>">Detay</a>
                                    <form method="post" class="ap-sinav-status-form">
                                        <?= auth_csrf_field() ?>
                                        <input type="hidden" name="exam_id" value="<?= (int) $row['id'] ?>">
                                        <select name="status" class="ap-select" aria-label="Durum">
                                            <?php foreach ($statusLabels as $val => $lab): ?>
                                                <option value="<?= e($val) ?>" <?= $st === $val ? 'selected' : '' ?>><?= e($lab) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-primary btn-sm">Kaydet</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="panel-muted" id="ap-sinav-empty" hidden style="margin:0.85rem 0 0;">Filtreye uygun sınav yok.</p>
        </div>
    </section>
<?php endif; ?>

<script>
(function () {
    const q = document.getElementById('ap-sinav-q');
    const instructor = document.getElementById('ap-sinav-instructor');
    const course = document.getElementById('ap-sinav-course');
    const pills = document.querySelectorAll('#ap-sinav-filters .ap-filter-pill');
    const rows = document.querySelectorAll('#ap-sinav-table tbody tr');
    const empty = document.getElementById('ap-sinav-empty');
    const countEl = document.getElementById('ap-sinav-count');
    if (!rows.length) return;

    let status = 'all';

    function apply() {
        const term = (q?.value || '').trim().toLocaleLowerCase('tr');
        const inst = instructor?.value || '';
        const crs = course?.value || '';
        let visible = 0;

        rows.forEach((row) => {
            const hay = row.dataset.search || '';
            let show = true;
            if (term && !hay.includes(term)) show = false;
            if (show && inst && (row.dataset.instructor || '') !== inst) show = false;
            if (show && crs && (row.dataset.course || '') !== crs) show = false;
            if (show && status !== 'all' && (row.dataset.status || '') !== status) show = false;
            row.hidden = !show;
            if (show) visible += 1;
        });

        if (empty) empty.hidden = visible > 0;
        if (countEl) countEl.textContent = visible + ' kayıt';
    }

    q?.addEventListener('input', apply);
    instructor?.addEventListener('change', apply);
    course?.addEventListener('change', apply);
    pills.forEach((pill) => {
        pill.addEventListener('click', () => {
            status = pill.dataset.status || 'all';
            pills.forEach((p) => p.classList.toggle('is-active', p === pill));
            apply();
        });
    });

    apply();
})();
</script>
