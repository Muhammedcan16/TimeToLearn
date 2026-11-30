<?php

declare(strict_types=1);

$flash = (string) ($pageFlash ?? '');
$flashType = (string) ($pageFlashType ?? 'success');
$instructorId = teacher_instructor_id() ?? 0;
$courses = teacher_courses($instructorId);
$rows = teacher_exams($instructorId);
$statusLabels = ['draft' => 'Taslak', 'open' => 'Açık', 'closed' => 'Kapalı'];
?>
<div class="panel-hero">
    <div>
        <h2>Sınavlar</h2>
        <p class="panel-muted">Yeni sınav oluşturun ve atayın. Klasik soru notlandırması için <a href="<?= e(teacher_panel_url('panel/degerlendirmeler')) ?>">Değerlendirmeler</a> sayfasına gidin.</p>
    </div>
    <span class="panel-badge"><?= count($rows) ?> sınav</span>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<?php if ($instructorId < 1): ?>
    <div class="panel-card sp-empty"><h3>Eğitmen profili yok</h3></div>
<?php else: ?>

<section class="panel-card panel-form tp-create-card" style="margin-bottom:1.25rem;">
    <div class="tp-create-head">
        <div>
            <h2 class="tp-create-title">Yeni sınav</h2>
            <p class="panel-muted tp-create-lead">Önce temel bilgileri girin; soru ekleme ve öğrenci ataması oluşturduktan sonra detayda yapılır.</p>
        </div>
        <span class="tp-create-icon" aria-hidden="true"><?= panel_nav_icon('exam') ?></span>
    </div>

    <?php if ($courses === []): ?>
        <p class="panel-muted">Önce bir kurs oluşturun.</p>
    <?php else: ?>
        <form method="post" class="tp-create-form">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="create">

            <div class="tp-create-block">
                <h3 class="tp-create-block-title">Temel bilgiler</h3>
                <div class="tp-create-grid tp-create-grid--2">
                    <div class="form-group">
                        <label for="course_id">Kurs / sınıf</label>
                        <select id="course_id" name="course_id" class="ap-select" required>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"><?= e((string) $c['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="title">Başlık</label>
                        <input id="title" type="text" name="title" required placeholder="örn. Ara sınav" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label for="status">Durum</label>
                        <select id="status" name="status" class="ap-select">
                            <?php foreach ($statusLabels as $val => $lab): ?>
                                <option value="<?= e($val) ?>" <?= $val === 'draft' ? 'selected' : '' ?>><?= e($lab) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="tp-create-hint">Taslak ile başlayıp soruları ekledikten sonra Açık yapabilirsiniz.</span>
                    </div>
                </div>
            </div>

            <div class="tp-create-block">
                <h3 class="tp-create-block-title">Zamanlama</h3>
                <div class="tp-create-grid tp-create-grid--3">
                    <div class="form-group">
                        <label for="starts_at">Başlangıç</label>
                        <input id="starts_at" type="datetime-local" name="starts_at">
                    </div>
                    <div class="form-group">
                        <label for="ends_at">Bitiş</label>
                        <input id="ends_at" type="datetime-local" name="ends_at">
                    </div>
                    <div class="form-group">
                        <label for="duration_minutes">Süre (dakika)</label>
                        <input id="duration_minutes" type="number" name="duration_minutes" min="5" max="300" value="45">
                    </div>
                </div>
            </div>

            <div class="tp-create-block">
                <h3 class="tp-create-block-title">Değerlendirme</h3>
                <div class="tp-create-grid tp-create-grid--2">
                    <div class="form-group">
                        <label for="pass_score">Geçme yüzdesi (%)</label>
                        <input id="pass_score" type="number" name="pass_score" min="0" max="100" value="60">
                        <span class="tp-create-hint">Öğrencinin sınavı geçmesi için gereken minimum skor.</span>
                    </div>
                    <div class="form-group tp-create-desc">
                        <label for="description">Açıklama <span class="panel-muted">(isteğe bağlı)</span></label>
                        <textarea id="description" name="description" rows="3" placeholder="Öğrenciye kısa yönerge veya sınav notu"></textarea>
                    </div>
                </div>
            </div>

            <div class="tp-create-foot">
                <p class="panel-muted tp-create-note">Sonraki adım: detay sayfasında soru ekleyin ve sınıf / öğrenci atayın.</p>
                <button type="submit" class="btn btn-primary">
                    Sınavı oluştur
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                </button>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="tp-exam-list-section">
    <div class="tp-exam-list-head">
        <h2 class="sp-section-title" style="margin:0;">Sınav listesi</h2>
        <span class="panel-muted" id="tp-exam-list-count"><?= count($rows) ?> kayıt</span>
    </div>

    <?php if ($rows === []): ?>
        <div class="panel-card sp-empty"><h3>Sınav yok</h3><p>Yukarıdan yeni sınav oluşturun.</p></div>
    <?php else: ?>
        <div class="panel-card tp-exam-filters" id="tp-exam-filters">
            <div class="tp-exam-filter-row">
                <label class="tp-exam-search">
                    <span class="tp-exam-search-label">Ara</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" id="tp-exam-q" placeholder="İsim veya kurs ara…" autocomplete="off" aria-label="Sınav ara">
                </label>
                <div class="tp-exam-date-range">
                    <label>
                        <span>Başlangıç</span>
                        <input type="date" id="tp-exam-from" aria-label="Başlangıç tarihi">
                    </label>
                    <label>
                        <span>Bitiş</span>
                        <input type="date" id="tp-exam-to" aria-label="Bitiş tarihi">
                    </label>
                </div>
            </div>
            <div class="ap-filter-bar tp-exam-status-filters" role="tablist" aria-label="Durum filtresi">
                <button type="button" class="ap-filter-pill is-active" data-status="all">Tümü</button>
                <button type="button" class="ap-filter-pill" data-status="open">Açık</button>
                <button type="button" class="ap-filter-pill" data-status="draft">Taslak</button>
                <button type="button" class="ap-filter-pill" data-status="closed">Kapalı</button>
            </div>
        </div>

        <div class="panel-card ap-table-wrap">
            <table class="ap-table tp-exam-table" id="tp-exam-table">
                <thead>
                    <tr>
                        <th>Sınav</th>
                        <th>Durum</th>
                        <th>Başlangıç</th>
                        <th>Bitiş</th>
                        <th>Soru</th>
                        <th>Deneme</th>
                        <th>Atama</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $st = (string) ($row['status'] ?? 'draft');
                        $pendingCount = (int) ($row['pending_count'] ?? 0);
                        $startsAt = !empty($row['starts_at']) ? strtotime((string) $row['starts_at']) : 0;
                        $endsAt = !empty($row['ends_at']) ? strtotime((string) $row['ends_at']) : 0;
                        $search = mb_strtolower(
                            trim((string) ($row['title'] ?? '') . ' ' . (string) ($row['course_title'] ?? '')),
                            'UTF-8'
                        );
                        $badgeClass = $st === 'open' ? 'is-ok' : ($st === 'draft' ? 'is-muted' : 'is-warn');
                        ?>
                        <tr
                            data-search="<?= e($search) ?>"
                            data-status="<?= e($st) ?>"
                            data-start="<?= $startsAt ? date('Y-m-d', $startsAt) : '' ?>"
                            data-end="<?= $endsAt ? date('Y-m-d', $endsAt) : '' ?>"
                        >
                            <td>
                                <strong><?= e((string) $row['title']) ?></strong>
                                <div class="panel-muted" style="font-size:0.78rem;"><?= e((string) ($row['course_title'] ?? '')) ?></div>
                                <?php if ($pendingCount > 0): ?>
                                    <span class="sp-badge is-warn" style="margin-top:0.35rem;"><?= $pendingCount ?> değerlendirme</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="sp-badge <?= e($badgeClass) ?>"><?= e($statusLabels[$st] ?? $st) ?></span>
                            </td>
                            <td><?= $startsAt ? e(date('d.m.Y H:i', $startsAt)) : '—' ?></td>
                            <td><?= $endsAt ? e(date('d.m.Y H:i', $endsAt)) : '—' ?></td>
                            <td><?= (int) ($row['question_count'] ?? 0) ?></td>
                            <td><?= (int) ($row['attempt_count'] ?? 0) ?></td>
                            <td><?= (int) ($row['assignee_count'] ?? 0) > 0 ? ((int) $row['assignee_count'] . ' öğrenci') : 'Tüm sınıf' ?></td>
                            <td>
                                <div class="sp-course-actions" style="justify-content:flex-end;flex-wrap:wrap;gap:0.35rem;">
                                    <a class="btn btn-outline btn-sm" href="<?= e(teacher_panel_url('panel/sinavlar/' . (int) $row['id'])) ?>">Görüntüle</a>
                                    <?php if ($pendingCount > 0): ?>
                                        <a class="btn btn-primary btn-sm" href="<?= e(teacher_panel_url('panel/degerlendirmeler')) ?>">Değerlendir</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="panel-muted tp-exam-filter-empty" id="tp-exam-filter-empty" hidden style="margin:0.85rem 0 0;">Filtreye uygun sınav yok.</p>
        </div>

<script>
(function () {
    const q = document.getElementById('tp-exam-q');
    const from = document.getElementById('tp-exam-from');
    const to = document.getElementById('tp-exam-to');
    const pills = document.querySelectorAll('.tp-exam-status-filters .ap-filter-pill');
    const rows = document.querySelectorAll('#tp-exam-table tbody tr');
    const empty = document.getElementById('tp-exam-filter-empty');
    const countEl = document.getElementById('tp-exam-list-count');
    if (!rows.length) return;

    let status = 'all';

    function apply() {
        const term = (q?.value || '').trim().toLocaleLowerCase('tr');
        const fromVal = from?.value || '';
        const toVal = to?.value || '';
        let visible = 0;

        rows.forEach((row) => {
            const hay = row.dataset.search || '';
            const st = row.dataset.status || '';
            const start = row.dataset.start || '';
            const end = row.dataset.end || '';

            let show = true;
            if (term && !hay.includes(term)) show = false;
            if (show && status !== 'all' && st !== status) show = false;
            if (show && fromVal) {
                const ref = start || end;
                if (!ref || ref < fromVal) show = false;
            }
            if (show && toVal) {
                const ref = end || start;
                if (!ref || ref > toVal) show = false;
            }

            row.hidden = !show;
            if (show) visible += 1;
        });

        if (empty) empty.hidden = visible > 0;
        if (countEl) countEl.textContent = visible + ' kayıt';
    }

    q?.addEventListener('input', apply);
    from?.addEventListener('change', apply);
    to?.addEventListener('change', apply);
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
    <?php endif; ?>
</section>
<?php endif; ?>
