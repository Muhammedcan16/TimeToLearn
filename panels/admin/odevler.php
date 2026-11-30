<?php

declare(strict_types=1);

$rows = admin_assignments();
$now = time();

$instructors = [];
$courses = [];
$pendingTotal = 0;
$activeCount = 0;
$pastDueCount = 0;

foreach ($rows as $row) {
    $iname = trim((string) ($row['instructor_name'] ?? ''));
    if ($iname !== '') {
        $instructors[$iname] = $iname;
    }
    $ctitle = trim((string) ($row['course_title'] ?? ''));
    if ($ctitle !== '') {
        $courses[$ctitle] = $ctitle;
    }
    $pendingTotal += (int) ($row['pending_count'] ?? 0);
    if (!empty($row['is_active'])) {
        $activeCount++;
    }
    if (!empty($row['due_at']) && strtotime((string) $row['due_at']) < $now) {
        $pastDueCount++;
    }
}
ksort($instructors, SORT_NATURAL | SORT_FLAG_CASE);
ksort($courses, SORT_NATURAL | SORT_FLAG_CASE);
?>
<div class="panel-hero">
    <div>
        <h2>Ödevler</h2>
        <p class="panel-muted">Tanımlı ödevler ve teslimler — eğitmen veya kursa göre filtreleyin; detayda inceleme ve notlandırma yapın.</p>
    </div>
    <span class="panel-badge"><?= count($rows) ?> ödev</span>
</div>

<div class="tp-review-stats ap-odev-stats">
    <article class="panel-card tp-review-stat">
        <span class="panel-muted">Toplam</span>
        <strong><?= count($rows) ?></strong>
    </article>
    <article class="panel-card tp-review-stat">
        <span class="panel-muted">Aktif</span>
        <strong><?= $activeCount ?></strong>
    </article>
    <article class="panel-card tp-review-stat">
        <span class="panel-muted">Bekleyen teslim</span>
        <strong><?= $pendingTotal ?></strong>
        <?php if ($pastDueCount > 0): ?>
            <span class="panel-muted" style="font-size:0.78rem;"><?= $pastDueCount ?> süresi geçmiş</span>
        <?php endif; ?>
    </article>
</div>

<?php if ($rows === []): ?>
    <div class="panel-card sp-empty">
        <div class="sp-empty-icon"><?= panel_nav_icon('task') ?></div>
        <h3>Ödev yok</h3>
        <p>Eğitmenler ödev oluşturunca burada listelenir.</p>
    </div>
<?php else: ?>
    <section class="tp-exam-list-section">
        <div class="tp-exam-list-head">
            <h2 class="sp-section-title" style="margin:0;">Ödev listesi</h2>
            <span class="panel-muted" id="ap-odev-count"><?= count($rows) ?> kayıt</span>
        </div>

        <div class="panel-card tp-exam-filters ap-odev-filters" id="ap-odev-filters">
            <div class="ap-odev-filter-row">
                <label class="tp-exam-search">
                    <span class="tp-exam-search-label">Ara</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" id="ap-odev-q" placeholder="Ödev başlığı ara…" autocomplete="off" aria-label="Ödev ara">
                </label>
                <div class="form-group ap-odev-select">
                    <label for="ap-odev-instructor">Eğitmen</label>
                    <select id="ap-odev-instructor" class="ap-select" aria-label="Eğitmen filtresi">
                        <option value="">Tüm eğitmenler</option>
                        <?php foreach ($instructors as $name): ?>
                            <option value="<?= e(mb_strtolower($name, 'UTF-8')) ?>"><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group ap-odev-select">
                    <label for="ap-odev-course">Kurs</label>
                    <select id="ap-odev-course" class="ap-select" aria-label="Kurs filtresi">
                        <option value="">Tüm kurslar</option>
                        <?php foreach ($courses as $title): ?>
                            <option value="<?= e(mb_strtolower($title, 'UTF-8')) ?>"><?= e($title) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="ap-filter-bar" role="tablist" aria-label="Durum filtresi">
                <button type="button" class="ap-filter-pill is-active" data-state="all">Tümü</button>
                <button type="button" class="ap-filter-pill" data-state="active">Aktif</button>
                <button type="button" class="ap-filter-pill" data-state="inactive">Pasif</button>
                <button type="button" class="ap-filter-pill" data-state="pending">Bekleyen teslim</button>
                <button type="button" class="ap-filter-pill" data-state="overdue">Süresi geçmiş</button>
            </div>
        </div>

        <div class="panel-card ap-table-wrap">
            <table class="ap-table ap-odev-table" id="ap-odev-table">
                <thead>
                    <tr>
                        <th>Ödev</th>
                        <th>Kurs</th>
                        <th>Eğitmen</th>
                        <th>Son tarih</th>
                        <th>Puan</th>
                        <th>Teslim</th>
                        <th>Bekleyen</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $dueTs = !empty($row['due_at']) ? strtotime((string) $row['due_at']) : 0;
                        $isActive = !empty($row['is_active']);
                        $pending = (int) ($row['pending_count'] ?? 0);
                        $isOverdue = $dueTs > 0 && $dueTs < $now;
                        $instructor = trim((string) ($row['instructor_name'] ?? ''));
                        $course = trim((string) ($row['course_title'] ?? ''));
                        $title = (string) ($row['title'] ?? '');
                        $search = mb_strtolower(trim($title . ' ' . $course . ' ' . $instructor), 'UTF-8');
                        ?>
                        <tr
                            data-search="<?= e($search) ?>"
                            data-instructor="<?= e(mb_strtolower($instructor, 'UTF-8')) ?>"
                            data-course="<?= e(mb_strtolower($course, 'UTF-8')) ?>"
                            data-active="<?= $isActive ? '1' : '0' ?>"
                            data-pending="<?= $pending > 0 ? '1' : '0' ?>"
                            data-overdue="<?= $isOverdue ? '1' : '0' ?>"
                        >
                            <td>
                                <strong><?= e($title) ?></strong>
                                <div class="ap-odev-badges">
                                    <span class="sp-badge <?= $isActive ? 'is-ok' : 'is-muted' ?>"><?= $isActive ? 'Aktif' : 'Pasif' ?></span>
                                    <?php if ($isOverdue): ?>
                                        <span class="sp-badge is-warn">Süre doldu</span>
                                    <?php endif; ?>
                                    <?php if ($pending > 0): ?>
                                        <span class="sp-badge is-warn"><?= $pending ?> bekliyor</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?= e($course !== '' ? $course : '—') ?></td>
                            <td><?= e($instructor !== '' ? $instructor : '—') ?></td>
                            <td><?= $dueTs ? e(date('d.m.Y H:i', $dueTs)) : '—' ?></td>
                            <td><?= (int) ($row['max_score'] ?? 0) ?></td>
                            <td><?= (int) ($row['submission_count'] ?? 0) ?></td>
                            <td><?= $pending ?></td>
                            <td>
                                <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/odevler/' . (int) $row['id'])) ?>">Detay</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="panel-muted" id="ap-odev-empty" hidden style="margin:0.85rem 0 0;">Filtreye uygun ödev yok.</p>
        </div>
    </section>
<?php endif; ?>

<script>
(function () {
    const q = document.getElementById('ap-odev-q');
    const instructor = document.getElementById('ap-odev-instructor');
    const course = document.getElementById('ap-odev-course');
    const pills = document.querySelectorAll('#ap-odev-filters .ap-filter-pill');
    const rows = document.querySelectorAll('#ap-odev-table tbody tr');
    const empty = document.getElementById('ap-odev-empty');
    const countEl = document.getElementById('ap-odev-count');
    if (!rows.length) return;

    let state = 'all';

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
            if (show && state === 'active' && row.dataset.active !== '1') show = false;
            if (show && state === 'inactive' && row.dataset.active !== '0') show = false;
            if (show && state === 'pending' && row.dataset.pending !== '1') show = false;
            if (show && state === 'overdue' && row.dataset.overdue !== '1') show = false;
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
            state = pill.dataset.state || 'all';
            pills.forEach((p) => p.classList.toggle('is-active', p === pill));
            apply();
        });
    });

    apply();
})();
</script>
