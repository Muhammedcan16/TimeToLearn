<?php

$courseId = (int) ($courseId ?? 0);
$course = teacher_course_by_id($courseId);
$flash = '';
$flashType = 'success';
$categories = admin_categories();
$weekdayLabels = admin_weekday_labels();
$itemLabels = admin_curriculum_item_labels();

if ($course === null) {
    ?>
    <div class="panel-card sp-empty">
        <h3>Kurs bulunamadı</h3>
        <p>Bu kurs size ait değil veya silinmiş.</p>
        <a class="btn btn-outline" href="<?= e(teacher_panel_url('panel/kurslar')) ?>">Kurslarıma dön</a>
    </div>
    <?php
    return;
}

$step = isset($_GET['adim']) && ctype_digit((string) $_GET['adim']) ? (int) $_GET['adim'] : 1;
$step = max(1, min(5, $step));

$stepUrl = static function (int $n) use ($courseId): string {
    return teacher_panel_url('panel/kurslar/' . $courseId . ($n > 1 ? '?adim=' . $n : ''));
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $action = (string) ($_POST['action'] ?? 'update');
        $goto = (string) ($_POST['goto'] ?? '');

        if ($action === 'submit') {
            $res = teacher_submit_course($courseId);
            $flash = $res['ok'] ? 'Kurs yönetime onay için gönderildi.' : ($res['error'] ?? 'Gönderilemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'save_plan') {
            $slots = [];
            $days = $_POST['slot_weekday'] ?? [];
            $starts = $_POST['slot_start'] ?? [];
            $ends = $_POST['slot_end'] ?? [];
            $labels = $_POST['slot_label'] ?? [];
            if (is_array($days)) {
                foreach ($days as $i => $day) {
                    $slots[] = [
                        'weekday' => (int) $day,
                        'start_time' => (string) ($starts[$i] ?? ''),
                        'end_time' => (string) ($ends[$i] ?? ''),
                        'label' => (string) ($labels[$i] ?? ''),
                    ];
                }
            }
            $res = teacher_save_course_plan(
                $courseId,
                (int) ($_POST['weeks_count'] ?? 8),
                trim((string) ($_POST['start_date'] ?? '')) ?: null,
                $slots
            );
            $flash = $res['ok'] ? 'Haftalık plan kaydedildi.' : ($res['error'] ?? 'Plan kaydedilemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok'] && $goto === 'next') {
                panel_redirect($stepUrl(3));
            }
        } elseif ($action === 'save_week') {
            $res = teacher_save_curriculum_week($courseId, (int) ($_POST['week_number'] ?? 0), $_POST);
            $flash = $res['ok'] ? 'Hafta müfredatı güncellendi.' : ($res['error'] ?? 'Kaydedilemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'save_weeks') {
            $weeksPayload = $_POST['weeks'] ?? [];
            $okAll = true;
            $err = '';
            if (is_array($weeksPayload)) {
                foreach ($weeksPayload as $wn => $weekData) {
                    if (!is_array($weekData)) {
                        continue;
                    }
                    $res = teacher_save_curriculum_week($courseId, (int) $wn, $weekData);
                    if (!$res['ok']) {
                        $okAll = false;
                        $err = $res['error'] ?? 'Kaydedilemedi.';
                        break;
                    }
                }
            }
            $flash = $okAll ? 'Müfredat kaydedildi.' : $err;
            $flashType = $okAll ? 'success' : 'error';
            if ($okAll && (string) ($_POST['goto'] ?? '') === 'next') {
                panel_redirect($stepUrl(4));
            }
        } elseif ($action === 'save_item') {
            $res = teacher_save_curriculum_item($courseId, $_POST, (int) ($_POST['item_id'] ?? 0) ?: null);
            $flash = $res['ok'] ? 'Takvim maddesi kaydedildi.' : ($res['error'] ?? 'Kaydedilemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'delete_item') {
            $res = teacher_delete_curriculum_item($courseId, (int) ($_POST['item_id'] ?? 0));
            $flash = $res['ok'] ? 'Madde silindi.' : ($res['error'] ?? 'Silinemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'create_assignment') {
            $res = teacher_create_assignment($courseId, $_POST);
            $flash = $res['ok'] ? 'Ödev eklendi.' : ($res['error'] ?? 'Ödev eklenemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok']) {
                panel_redirect($stepUrl(4));
            }
        } elseif ($action === 'update_assignment') {
            $res = teacher_update_assignment($courseId, (int) ($_POST['assignment_id'] ?? 0), $_POST);
            $flash = $res['ok'] ? 'Ödev güncellendi.' : ($res['error'] ?? 'Ödev güncellenemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'delete_assignment') {
            $res = teacher_delete_assignment($courseId, (int) ($_POST['assignment_id'] ?? 0));
            $flash = $res['ok'] ? 'Ödev silindi.' : ($res['error'] ?? 'Ödev silinemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'toggle_assignment') {
            $res = teacher_set_assignment_active(
                $courseId,
                (int) ($_POST['assignment_id'] ?? 0),
                ($_POST['active'] ?? '') === '1'
            );
            $flash = $res['ok'] ? 'Ödev durumu güncellendi.' : ($res['error'] ?? 'Güncellenemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'create_exam') {
            $res = teacher_create_exam($courseId, $_POST);
            $flash = $res['ok'] ? 'Sınav oluşturuldu. Soruları aşağıdan ekleyin.' : ($res['error'] ?? 'Sınav oluşturulamadı.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok']) {
                panel_redirect($stepUrl(5));
            }
        } elseif ($action === 'add_question') {
            $payload = $_POST;
            $payload['time_seconds'] = max(15, (int) ($_POST['time_seconds'] ?? 90));
            $payload['points'] = max(1, (int) ($_POST['points'] ?? 1));
            $res = teacher_save_exam_question($courseId, (int) ($_POST['exam_id'] ?? 0), $payload);
            $flash = $res['ok'] ? 'Soru eklendi.' : ($res['error'] ?? 'Soru eklenemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'exam_status') {
            $res = teacher_set_exam_status(
                $courseId,
                (int) ($_POST['exam_id'] ?? 0),
                (string) ($_POST['status'] ?? 'draft')
            );
            $flash = $res['ok'] ? 'Sınav durumu güncellendi.' : ($res['error'] ?? 'Güncellenemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } else {
            $payload = $_POST;
            $file = $_FILES['image_file'] ?? null;
            if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $up = media_upload_image($file, 'course', (string) ($_POST['slug'] ?? $course['slug'] ?? $course['title'] ?? 'kurs'));
                if (!$up['ok']) {
                    $flash = $up['error'] ?? 'Görsel yüklenemedi.';
                    $flashType = 'error';
                } else {
                    $payload['image'] = (string) ($up['path'] ?? '');
                }
            }
            if (!empty($_POST['remove_image'])) {
                $payload['image'] = '';
            }
            if ($flashType !== 'error') {
                $res = teacher_update_course($courseId, $payload);
                $flash = $res['ok'] ? 'Kurs bilgileri kaydedildi.' : ($res['error'] ?? 'Güncellenemedi.');
                $flashType = $res['ok'] ? 'success' : 'error';
                if ($res['ok'] && $goto === 'next') {
                    panel_redirect($stepUrl(2));
                }
            }
        }

        $course = teacher_course_by_id($courseId) ?? $course;
    }
}

admin_sync_curriculum_weeks($courseId, max(1, (int) ($course['weeks_count'] ?? 8)));
$slots = admin_course_lesson_slots($courseId);
if ($slots === []) {
    $slots = [['weekday' => 2, 'start_time' => '19:00:00', 'end_time' => '19:45:00', 'label' => 'Canlı ders']];
}
$weeks = admin_course_curriculum_weeks($courseId);
$items = admin_course_curriculum_items($courseId);
$weeksCount = max(1, (int) ($course['weeks_count'] ?? count($weeks) ?: 8));
$assignments = teacher_course_assignments($courseId);
$exams = teacher_course_exams($courseId);
$badge = course_approval_badge($course['approval_status'] ?? 'draft', (int) ($course['is_published'] ?? 0));
$status = (string) ($course['approval_status'] ?? 'draft');
$canSubmit = in_array($status, ['draft', 'rejected'], true);

$steps = [
    1 => ['label' => 'Temel bilgiler', 'hint' => 'Başlık, kategori, günler, görsel'],
    2 => ['label' => 'Haftalık plan', 'hint' => 'Hafta sayısı ve ders saatleri'],
    3 => ['label' => 'Müfredat', 'hint' => 'Haftalık konular'],
    4 => ['label' => 'Ödevler', 'hint' => 'Ödev organize et'],
    5 => ['label' => 'Sınavlar', 'hint' => 'Sınav hazırla'],
];
?>
<div class="sp-page-intro">
    <p>
        <a href="<?= e(teacher_panel_url('panel/kurslar')) ?>">← Kurslarım</a>
        · <?= e((string) ($course['title'] ?: 'Yeni kurs')) ?>
        <span class="sp-badge <?= e($badge['class']) ?>" style="margin-left:0.5rem;"><?= e($badge['label']) ?></span>
    </p>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<?php if ($status === 'rejected' && !empty($course['review_note'])): ?>
    <div class="alert alert-error" style="margin-bottom:1rem;">Yönetim notu: <?= e((string) $course['review_note']) ?></div>
<?php endif; ?>

<nav class="tp-wizard" aria-label="Kurs hazırlama adımları">
    <ol class="tp-wizard-steps">
        <?php foreach ($steps as $n => $meta): ?>
            <li class="tp-wizard-step <?= $step === $n ? 'is-active' : '' ?> <?= $step > $n ? 'is-done' : '' ?>">
                <a href="<?= e($stepUrl($n)) ?>">
                    <span class="tp-wizard-num"><?= $n ?></span>
                    <span class="tp-wizard-copy">
                        <strong><?= e($meta['label']) ?></strong>
                        <em><?= e($meta['hint']) ?></em>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>

<?php if ($step === 1): ?>
<section class="panel-card panel-form">
    <h2 class="sp-section-title" style="margin-top:0;">1 · Temel bilgiler</h2>
    <p class="panel-muted">Alanlar zorunlu değil; doldurdukça kaydedip sonraki adıma geçebilirsiniz. Yönetimin onayından sonra kurs aktif olacaktır.</p>
    <form method="post" enctype="multipart/form-data">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <div class="ap-form-grid">
            <div class="form-group">
                <label for="title">Başlık</label>
                <input id="title" type="text" name="title" value="<?= e((string) ($course['title'] ?? '')) ?>" placeholder="örn. Web Geliştirme 101">
            </div>
            <div class="form-group">
                <label for="category_id">Kategori</label>
                <select id="category_id" name="category_id" class="ap-select" style="width:100%;">
                    <option value="0">—</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (int) ($course['category_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="level">Seviye</label>
                <input id="level" type="text" name="level" value="<?= e((string) ($course['level'] ?? '')) ?>" placeholder="Başlangıç">
            </div>
            <div class="form-group">
                <label for="duration_label">Süre</label>
                <input id="duration_label" type="text" name="duration_label" value="<?= e((string) ($course['duration_label'] ?? '')) ?>" placeholder="10 hafta">
            </div>
            <div class="form-group">
                <label for="lessons_count">Ders sayısı</label>
                <input id="lessons_count" type="number" name="lessons_count" min="0" value="<?= (int) ($course['lessons_count'] ?? 0) ?>">
            </div>
            <div class="form-group">
                <label for="format">Format</label>
                <input id="format" type="text" name="format" value="<?= e((string) ($course['format'] ?? 'Canlı grup')) ?>">
            </div>
            <div class="form-group">
                <label for="schedule_text">Hangi günler (özet)</label>
                <input id="schedule_text" type="text" name="schedule_text" value="<?= e((string) ($course['schedule_text'] ?? '')) ?>" placeholder="Salı ve Perşembe 20:00">
            </div>
            <div class="form-group">
                <label for="slug">Slug (opsiyonel)</label>
                <input id="slug" type="text" name="slug" value="<?= e((string) ($course['slug'] ?? '')) ?>" placeholder="otomatik">
            </div>
        </div>
        <div class="form-group">
            <label for="description">Açıklama</label>
            <textarea id="description" name="description" rows="4" placeholder="Kurs hakkında kısa açıklama"><?= e((string) ($course['description'] ?? '')) ?></textarea>
        </div>
        <?php media_upload_field('course', 'image_file', !empty($course['image']) ? (string) $course['image'] : null); ?>
        <div class="tp-wizard-nav">
            <button type="submit" class="btn btn-primary" name="goto" value="next">Devam et →</button>
        </div>
    </form>
</section>

<?php elseif ($step === 2): ?>
<section class="panel-card panel-form">
    <h2 class="sp-section-title" style="margin-top:0;">2 · Haftalık plan</h2>
    <p class="panel-muted">Kaç hafta süreceği, başlangıç tarihi ve ders gün/saatleri.</p>
    <p class="panel-muted" style="margin-top:-0.35rem;"><strong>Kural:</strong> <?= e(course_lesson_plan_hint()) ?></p>
    <form method="post">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="save_plan">
        <div class="ap-form-grid">
            <div class="form-group">
                <label for="weeks_count">Hafta sayısı</label>
                <input id="weeks_count" type="number" name="weeks_count" min="1" max="52" value="<?= $weeksCount ?>">
            </div>
            <div class="form-group">
                <label for="start_date">Kurs başlangıcı</label>
                <input id="start_date" type="date" name="start_date" value="<?= e((string) ($course['start_date'] ?? '')) ?>">
            </div>
        </div>
        <h3 style="font-size:0.95rem;margin:1rem 0 0.5rem;">Ders günleri ve saatleri</h3>
        <div class="ap-slot-list" id="slot-list" data-lesson-min="<?= (int) course_lesson_minutes() ?>" data-break-min="<?= (int) course_break_minutes() ?>">
            <?php foreach ($slots as $slot): ?>
                <?php
                $startHm = substr((string) ($slot['start_time'] ?? '19:00:00'), 0, 5);
                $endHm = substr((string) (course_lesson_end_time($startHm) ?? ($slot['end_time'] ?? '19:45:00')), 0, 5);
                ?>
                <div class="ap-slot-row ap-form-grid">
                    <div class="form-group">
                        <label>Gün</label>
                        <select name="slot_weekday[]" class="ap-select" style="width:100%;">
                            <?php foreach ($weekdayLabels as $num => $lab): ?>
                                <option value="<?= $num ?>" <?= (int) ($slot['weekday'] ?? 0) === $num ? 'selected' : '' ?>><?= e($lab) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Başlangıç</label>
                        <input type="time" name="slot_start[]" class="js-slot-start" value="<?= e($startHm) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Bitiş (<?= (int) course_lesson_minutes() ?> dk)</label>
                        <input type="time" name="slot_end[]" class="js-slot-end" value="<?= e($endHm) ?>" readonly tabindex="-1">
                    </div>
                    <div class="form-group">
                        <label>Etiket</label>
                        <input type="text" name="slot_label[]" value="<?= e((string) ($slot['label'] ?? 'Canlı ders')) ?>">
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-outline btn-sm" id="add-slot" style="margin:0.5rem 0 1rem;">+ Ders günü ekle</button>
        <div class="tp-wizard-nav">
            <a class="btn btn-outline" href="<?= e($stepUrl(1)) ?>">← Geri</a>
            <button type="submit" class="btn btn-primary" name="goto" value="next">Devam et →</button>
        </div>
    </form>
</section>
<template id="slot-row-tpl">
    <div class="ap-slot-row ap-form-grid">
        <div class="form-group">
            <label>Gün</label>
            <select name="slot_weekday[]" class="ap-select" style="width:100%;">
                <?php foreach ($weekdayLabels as $num => $lab): ?>
                    <option value="<?= $num ?>"><?= e($lab) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group"><label>Başlangıç</label><input type="time" name="slot_start[]" class="js-slot-start" value="19:00" required></div>
        <div class="form-group"><label>Bitiş (<?= (int) course_lesson_minutes() ?> dk)</label><input type="time" name="slot_end[]" class="js-slot-end" value="19:45" readonly tabindex="-1"></div>
        <div class="form-group"><label>Etiket</label><input type="text" name="slot_label[]" value="Canlı ders"></div>
    </div>
</template>
<script>
(function () {
    const list = document.getElementById('slot-list');
    const btn = document.getElementById('add-slot');
    const tpl = document.getElementById('slot-row-tpl');
    if (!list) return;
    const lessonMin = parseInt(list.dataset.lessonMin || '45', 10);

    function addMinutes(hm, minutes) {
        const parts = (hm || '').split(':');
        if (parts.length < 2) return '';
        let total = parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10) + minutes;
        total = ((total % 1440) + 1440) % 1440;
        const h = String(Math.floor(total / 60)).padStart(2, '0');
        const m = String(total % 60).padStart(2, '0');
        return h + ':' + m;
    }

    function syncRow(row) {
        const start = row.querySelector('.js-slot-start');
        const end = row.querySelector('.js-slot-end');
        if (!start || !end || !start.value) return;
        end.value = addMinutes(start.value, lessonMin);
    }

    function wire(row) {
        const start = row.querySelector('.js-slot-start');
        if (!start) return;
        start.addEventListener('change', () => syncRow(row));
        start.addEventListener('input', () => syncRow(row));
        syncRow(row);
    }

    list.querySelectorAll('.ap-slot-row').forEach(wire);
    if (btn && tpl) {
        btn.addEventListener('click', () => {
            const node = tpl.content.cloneNode(true);
            const row = node.querySelector('.ap-slot-row');
            list.appendChild(node);
            if (row) wire(row);
        });
    }
})();
</script>

<?php elseif ($step === 3): ?>
<section class="sp-courses-block">
    <div class="sp-page-intro" style="padding:0;margin-bottom:1rem;">
        <h2 class="sp-section-title" style="margin:0;">3 · Haftalık müfredat</h2>
        <p class="panel-muted">Her haftanın başlığını ve konularını yazın. Devam et ile tüm haftalar kaydedilir.</p>
    </div>
    <?php if (!$weeks): ?>
        <div class="panel-card">
            <p class="panel-muted">Henüz hafta yok. <a href="<?= e($stepUrl(2)) ?>">Haftalık plana</a> dönüp hafta sayısını kaydedin.</p>
        </div>
        <div class="tp-wizard-nav" style="margin-top:1.25rem;">
            <a class="btn btn-outline" href="<?= e($stepUrl(2)) ?>">← Geri</a>
        </div>
    <?php else: ?>
        <form method="post">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="save_weeks">
            <div class="cf-weeks">
                <?php foreach ($weeks as $w): ?>
                    <?php $wn = (int) $w['week_number']; ?>
                    <article class="cf-week panel-form">
                        <div class="cf-week-head">
                            <span class="cf-week-num" aria-hidden="true"><?= $wn ?></span>
                            <div class="cf-week-title">
                                <label for="week-title-<?= $wn ?>">Hafta başlığı</label>
                                <input id="week-title-<?= $wn ?>" type="text"
                                       name="weeks[<?= $wn ?>][title]"
                                       value="<?= e((string) $w['title']) ?>"
                                       placeholder="<?= $wn ?>. Hafta">
                            </div>
                        </div>
                        <div class="cf-week-body">
                            <div class="form-group">
                                <label for="week-topics-<?= $wn ?>">Konular / müfredat</label>
                                <textarea id="week-topics-<?= $wn ?>" name="weeks[<?= $wn ?>][topics]" rows="3"
                                          placeholder="Bu hafta işlenecek konular…"><?= e((string) ($w['topics'] ?? '')) ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="week-notes-<?= $wn ?>">Not <span class="cf-opt">(opsiyonel)</span></label>
                                <input id="week-notes-<?= $wn ?>" type="text" name="weeks[<?= $wn ?>][notes]"
                                       value="<?= e((string) ($w['notes'] ?? '')) ?>" placeholder="Kısa not">
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="tp-wizard-nav" style="margin-top:1.25rem;">
                <a class="btn btn-outline" href="<?= e($stepUrl(2)) ?>">← Geri</a>
                <button type="submit" class="btn btn-primary" name="goto" value="next">Devam et →</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<?php elseif ($step === 4): ?>
<section class="panel-card panel-form" style="margin-bottom:1.25rem;">
    <h2 class="sp-section-title" style="margin-top:0;">4 · Ödev organize et</h2>
    <p class="panel-muted">
        İstediğiniz kadar ödev ekleyebilirsiniz. Her ödev için başlangıç / bitiş tarihi-saati ve aktif-pasif durumunu ayarlayın.
        Pasif ödevler öğrencide görünmez.
    </p>
</section>

<?php if ($assignments): ?>
    <div class="sp-assign-list" style="margin-bottom:1.25rem;">
        <?php foreach ($assignments as $a): ?>
            <?php $aid = (int) $a['id']; ?>
            <article class="panel-card panel-form sp-assign-card">
                <form method="post">
                    <?= auth_csrf_field() ?>
                    <input type="hidden" name="action" value="update_assignment">
                    <input type="hidden" name="assignment_id" value="<?= $aid ?>">
                    <div class="sp-card-head" style="align-items:center;">
                        <h3 style="margin:0;font-size:1.05rem;">Ödev #<?= $aid ?></h3>
                        <label class="ap-switch" title="Aktif / Pasif">
                            <input type="checkbox" name="is_active" value="1" <?= !empty($a['is_active']) ? 'checked' : '' ?>>
                            <span class="ap-switch-ui" aria-hidden="true"></span>
                            <span class="ap-switch-label"><?= !empty($a['is_active']) ? 'Aktif' : 'Pasif' ?></span>
                        </label>
                    </div>
                    <div class="ap-form-grid">
                        <div class="form-group">
                            <label>Ödev başlığı</label>
                            <input type="text" name="title" required value="<?= e((string) $a['title']) ?>">
                        </div>
                        <div class="form-group">
                            <label>Maks. puan</label>
                            <input type="number" name="max_score" min="1" max="1000" value="<?= (int) ($a['max_score'] ?? 100) ?>">
                        </div>
                        <div class="form-group">
                            <label>Başlangıç tarihi ve saati</label>
                            <input type="datetime-local" name="starts_at" value="<?= e(teacher_datetime_local_value($a['starts_at'] ?? null)) ?>">
                        </div>
                        <div class="form-group">
                            <label>Bitiş tarihi ve saati</label>
                            <input type="datetime-local" name="due_at" value="<?= e(teacher_datetime_local_value($a['due_at'] ?? null)) ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Ödev metni / yönerge</label>
                        <textarea name="description" rows="4"><?= e((string) ($a['description'] ?? '')) ?></textarea>
                    </div>
                    <div class="tp-wizard-nav" style="justify-content:flex-start;margin-top:0.75rem;">
                        <button type="submit" class="btn btn-primary btn-sm">Kaydet</button>
                    </div>
                </form>
                <form method="post" style="margin-top:0.5rem;">
                    <?= auth_csrf_field() ?>
                    <input type="hidden" name="action" value="delete_assignment">
                    <input type="hidden" name="assignment_id" value="<?= $aid ?>">
                    <button type="submit" class="btn btn-outline btn-sm" data-confirm="Bu ödev silinsin mi?" data-confirm-action="Sil">Sil</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<section class="panel-card panel-form" style="margin-bottom:1.25rem;">
    <h3 class="sp-section-title" style="margin-top:0;font-size:1.05rem;">Yeni ödev ekle</h3>
    <form method="post">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="create_assignment">
        <div class="sp-card-head" style="align-items:center;margin-bottom:0.75rem;">
            <span class="panel-muted" style="margin:0;">Oluşturulunca listede görünür; isterseniz pasif başlatın.</span>
            <label class="ap-switch" title="Aktif / Pasif">
                <input type="checkbox" name="is_active" value="1" checked>
                <span class="ap-switch-ui" aria-hidden="true"></span>
                <span class="ap-switch-label">Aktif</span>
            </label>
        </div>
        <div class="ap-form-grid">
            <div class="form-group">
                <label>Ödev başlığı</label>
                <input type="text" name="title" required placeholder="Örn: Mini site prototipi">
            </div>
            <div class="form-group">
                <label>Maks. puan</label>
                <input type="number" name="max_score" min="1" max="1000" value="100">
            </div>
            <div class="form-group">
                <label>Başlangıç tarihi ve saati</label>
                <input type="datetime-local" name="starts_at">
            </div>
            <div class="form-group">
                <label>Bitiş tarihi ve saati</label>
                <input type="datetime-local" name="due_at">
            </div>
        </div>
        <div class="form-group">
            <label>Ödev metni / yönerge</label>
            <textarea name="description" rows="4" placeholder="Öğrencinin yapması gerekenleri yazın"></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Ödev ekle</button>
    </form>
</section>

<div class="tp-wizard-nav">
    <a class="btn btn-outline" href="<?= e($stepUrl(3)) ?>">← Geri</a>
    <a class="btn btn-primary" href="<?= e($stepUrl(5)) ?>">Devam et →</a>
</div>

<script>
(function () {
    document.querySelectorAll('.ap-switch input[type="checkbox"]').forEach((input) => {
        const label = input.closest('.ap-switch')?.querySelector('.ap-switch-label');
        const sync = () => {
            if (label) label.textContent = input.checked ? 'Aktif' : 'Pasif';
        };
        input.addEventListener('change', sync);
        sync();
    });
})();
</script>

<?php else: /* step 5 — sınav (detaylı düzenleme sonraki adımda) */ ?>
<section class="panel-card panel-form" style="margin-bottom:1.25rem;">
    <h2 class="sp-section-title" style="margin-top:0;">5 · Sınav hazırla</h2>
    <p class="panel-muted">
        Birden fazla sınav ekleyebilirsiniz. Sorulara süre, şıklar, doğru cevap ve puan verin.
        Öğrenciler soruları karışık sırada görür. Not, <strong>Sonuçlar</strong> bölümünde görünür.
    </p>

    <?php foreach ($exams as $ex): ?>
        <?php $qs = admin_exam_questions((int) $ex['id']); ?>
        <article class="panel-card" style="margin-bottom:1rem;background:var(--bg-alt,#f7f8fc);">
            <div class="sp-card-head">
                <div>
                    <strong><?= e((string) $ex['title']) ?></strong>
                    <span class="sp-badge is-muted" style="margin-left:0.35rem;"><?= e((string) $ex['status']) ?></span>
                    <p class="panel-muted" style="margin:0.25rem 0 0;font-size:0.85rem;">
                        <?= count($qs) ?> soru · <?= (int) $ex['duration_minutes'] ?> dk (toplam rehber) · geçme %<?= (int) $ex['pass_score'] ?>
                    </p>
                </div>
                <form method="post" class="ap-inline-form">
                    <?= auth_csrf_field() ?>
                    <input type="hidden" name="action" value="exam_status">
                    <input type="hidden" name="exam_id" value="<?= (int) $ex['id'] ?>">
                    <select name="status" class="ap-select">
                        <?php foreach (['draft' => 'Taslak', 'open' => 'Açık', 'closed' => 'Kapalı'] as $st => $lab): ?>
                            <option value="<?= $st ?>" <?= ($ex['status'] ?? '') === $st ? 'selected' : '' ?>><?= $lab ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-outline btn-sm">Durum</button>
                </form>
            </div>

            <?php if ($qs): ?>
                <ol class="tp-exam-q-list">
                    <?php foreach ($qs as $qi => $q): ?>
                        <li>
                            <strong><?= ($qi + 1) ?>. <?= e((string) $q['question']) ?></strong>
                            <span class="panel-muted"> · <?= (int) $q['points'] ?> puan · <?= (int) ($q['time_seconds'] ?? 90) ?> sn</span>
                            <?php if (($q['question_type'] ?? '') === 'mcq'): ?>
                                <ul>
                                    <?php foreach (['a','b','c','d'] as $opt): ?>
                                        <?php if (trim((string) ($q['option_' . $opt] ?? '')) === '') continue; ?>
                                        <li<?= strtolower((string) ($q['correct_option'] ?? '')) === $opt ? ' class="is-correct"' : '' ?>>
                                            <?= strtoupper($opt) ?>) <?= e((string) $q['option_' . $opt]) ?>
                                            <?= strtolower((string) ($q['correct_option'] ?? '')) === $opt ? ' ✓' : '' ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>

            <form method="post" class="panel-form" style="margin-top:0.85rem;">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="add_question">
                <input type="hidden" name="exam_id" value="<?= (int) $ex['id'] ?>">
                <input type="hidden" name="question_type" value="mcq">
                <div class="form-group">
                    <label>Yeni soru</label>
                    <textarea name="question" rows="2" required placeholder="Soru metni"></textarea>
                </div>
                <div class="ap-form-grid">
                    <div class="form-group"><label>A</label><input type="text" name="option_a" required></div>
                    <div class="form-group"><label>B</label><input type="text" name="option_b" required></div>
                    <div class="form-group"><label>C</label><input type="text" name="option_c"></div>
                    <div class="form-group"><label>D</label><input type="text" name="option_d"></div>
                    <div class="form-group">
                        <label>Doğru şık</label>
                        <select name="correct_option" class="ap-select" style="width:100%;" required>
                            <option value="a">A</option><option value="b">B</option>
                            <option value="c">C</option><option value="d">D</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Puan</label><input type="number" name="points" min="1" value="1" required></div>
                    <div class="form-group"><label>Süre (sn)</label><input type="number" name="time_seconds" min="15" value="90" required></div>
                </div>
                <button type="submit" class="btn btn-outline btn-sm">Soru ekle</button>
            </form>
        </article>
    <?php endforeach; ?>

    <form method="post">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="create_exam">
        <div class="ap-form-grid">
            <div class="form-group"><label>Sınav başlığı</label><input type="text" name="title" required></div>
            <div class="form-group"><label>Rehber süre (dk)</label><input type="number" name="duration_minutes" min="5" value="45"></div>
            <div class="form-group"><label>Geçme puanı %</label><input type="number" name="pass_score" min="0" max="100" value="60"></div>
        </div>
        <div class="form-group"><label>Açıklama</label><textarea name="description" rows="2"></textarea></div>
        <button type="submit" class="btn btn-primary">Sınav oluştur</button>
    </form>
</section>

<div class="tp-wizard-nav">
    <a class="btn btn-outline" href="<?= e($stepUrl(4)) ?>">← Geri</a>
    <?php if ($canSubmit): ?>
        <form method="post" style="margin:0;">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="submit">
            <button type="submit" class="btn btn-primary"
                    data-confirm="Kurs yönetime onay için gönderilsin mi? Yönetimin onayından sonra kurs aktif olacaktır."
                    data-confirm-action="Gönder">Onaya gönder</button>
        </form>
    <?php elseif ($status === 'pending'): ?>
        <span class="sp-badge is-warn">Onay bekleniyor</span>
    <?php endif; ?>
</div>
<?php endif; ?>
