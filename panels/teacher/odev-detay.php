<?php

declare(strict_types=1);

$assignmentId = (int) ($assignmentId ?? 0);
$flash = (string) ($pageFlash ?? '');
$flashType = (string) ($pageFlashType ?? 'success');
$assignment = teacher_assignment_by_id($assignmentId);

if ($assignment === null) {
    ?>
    <div class="panel-card sp-empty">
        <h3>Ödev bulunamadı</h3>
        <p><a href="<?= e(teacher_panel_url('panel/odevler')) ?>">Listeye dön</a></p>
    </div>
    <?php
    return;
}

$courseId = (int) $assignment['course_id'];
$maxScore = (int) ($assignment['max_score'] ?? 100);
$students = teacher_course_students($courseId);
$assigneeIds = teacher_assignment_assignee_ids($assignmentId);
$assignMode = $assigneeIds === [] ? 'course' : 'students';
$submissions = admin_assignment_submissions($assignmentId);
$statusLabels = [
    'draft' => 'Taslak',
    'submitted' => 'Teslim',
    'graded' => 'Notlandı',
    'returned' => 'İade',
];

$detailUrl = static function (int $aid): string {
    return teacher_panel_url('panel/odevler/' . $aid);
};

$reviewUrl = static function (int $sid): string {
    return teacher_panel_url('panel/degerlendirmeler/odev/' . $sid);
};

$toLocal = static function (?string $dt): string {
    if ($dt === null || $dt === '') {
        return '';
    }
    $ts = strtotime($dt);

    return $ts ? date('Y-m-d\TH:i', $ts) : '';
};
?>
<div class="panel-hero">
    <div>
        <p class="panel-muted" style="margin:0 0 0.35rem;"><a href="<?= e(teacher_panel_url('panel/odevler')) ?>">← Ödevler</a></p>
        <h2><?= e((string) $assignment['title']) ?></h2>
        <p class="panel-muted"><?= e((string) ($assignment['course_title'] ?? '')) ?></p>
    </div>
    <span class="panel-badge"><?= !empty($assignment['is_active']) ? 'Aktif' : 'Pasif' ?></span>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card panel-form" style="margin-bottom:1.25rem;">
    <h2 class="sp-section-title" style="margin-top:0;">Ödev ayarları</h2>
    <form method="post">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <div class="ap-form-grid">
            <div class="form-group">
                <label for="title">Başlık</label>
                <input id="title" type="text" name="title" required value="<?= e((string) $assignment['title']) ?>">
            </div>
            <div class="form-group">
                <label for="max_score">Maks. puan</label>
                <input id="max_score" type="number" name="max_score" min="1" max="1000" value="<?= $maxScore ?>">
            </div>
            <div class="form-group">
                <label for="starts_at">Başlangıç</label>
                <input id="starts_at" type="datetime-local" name="starts_at" value="<?= e($toLocal($assignment['starts_at'] ?? null)) ?>">
            </div>
            <div class="form-group">
                <label for="due_at">Son teslim</label>
                <input id="due_at" type="datetime-local" name="due_at" value="<?= e($toLocal($assignment['due_at'] ?? null)) ?>">
            </div>
            <label class="form-group ap-switch" style="align-self:end;">
                <input type="checkbox" name="is_active" value="1" <?= !empty($assignment['is_active']) ? 'checked' : '' ?>>
                <span class="ap-switch-ui" aria-hidden="true"></span>
                <span class="ap-switch-label">Aktif</span>
            </label>
        </div>
        <div class="form-group">
            <label for="description">Açıklama</label>
            <textarea id="description" name="description" rows="3"><?= e((string) ($assignment['description'] ?? '')) ?></textarea>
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

<section class="sp-courses-block" id="<?= $gradeSubmission === null ? 'degerlendirme' : '' ?>">
    <h2 class="sp-section-title">Teslimler / değerlendirme</h2>
    <div class="panel-card ap-table-wrap">
        <?php if ($submissions === []): ?>
            <p class="panel-muted" style="margin:0;">Henüz teslim yok.</p>
        <?php else: ?>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Öğrenci</th>
                        <th>Durum</th>
                        <th>Puan</th>
                        <th>Dosya</th>
                        <th>Teslim</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($submissions as $s): ?>
                        <?php
                        $sid = (int) $s['id'];
                        $st = (string) ($s['status'] ?? '');
                        $isPending = $st === 'submitted';
                        ?>
                        <tr>
                            <td>
                                <strong><?= e((string) ($s['student_name'] ?? '—')) ?></strong>
                                <div class="panel-muted" style="font-size:0.78rem;"><?= e((string) ($s['student_email'] ?? '')) ?></div>
                            </td>
                            <td>
                                <?php if ($isPending): ?>
                                    <span class="sp-badge is-warn">Not bekleniyor</span>
                                <?php elseif ($st === 'graded'): ?>
                                    <span class="sp-badge is-ok">Notlandı</span>
                                <?php else: ?>
                                    <span class="sp-badge is-muted"><?= e($statusLabels[$st] ?? $st) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($s['score'] !== null && $s['score'] !== ''): ?>
                                    <?= (int) $s['score'] ?> / <?= $maxScore ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($s['original_name'])): ?>
                                    <a href="<?= e(teacher_panel_url('panel/odevler/' . $assignmentId . '/dosya/' . $sid)) ?>">
                                        <?= e((string) $s['original_name']) ?>
                                    </a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td><?= !empty($s['submitted_at']) ? e(date('d.m.Y H:i', strtotime((string) $s['submitted_at']))) : '—' ?></td>
                            <td>
                                <div class="sp-course-actions" style="justify-content:flex-end;flex-wrap:wrap;gap:0.35rem;">
                                    <a class="btn btn-<?= $isPending ? 'primary' : 'outline' ?> btn-sm"
                                       href="<?= e($reviewUrl($sid)) ?>">
                                        <?= $isPending ? 'Değerlendir' : 'İncele' ?>
                                    </a>
                                    <?php if (in_array($st, ['graded', 'returned'], true)): ?>
                                        <?php if (!empty($s['resubmit_allowed'])): ?>
                                            <form method="post" action="<?= e($detailUrl($assignmentId)) ?>">
                                                <?= auth_csrf_field() ?>
                                                <input type="hidden" name="action" value="revoke_resubmit">
                                                <input type="hidden" name="submission_id" value="<?= $sid ?>">
                                                <button type="submit" class="btn btn-outline btn-sm">İzni kaldır</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="post" action="<?= e($detailUrl($assignmentId)) ?>">
                                                <?= auth_csrf_field() ?>
                                                <input type="hidden" name="action" value="allow_resubmit">
                                                <input type="hidden" name="submission_id" value="<?= $sid ?>">
                                                <button type="submit" class="btn btn-outline btn-sm">Yeniden yükle izni</button>
                                            </form>
                                        <?php endif; ?>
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

<form method="post" style="margin-top:1.25rem;">
    <?= auth_csrf_field() ?>
    <input type="hidden" name="action" value="delete">
    <button type="submit" class="btn btn-outline"
            data-confirm="Bu ödev silinsin mi?"
            data-confirm-action="Sil">Ödevi sil</button>
</form>
