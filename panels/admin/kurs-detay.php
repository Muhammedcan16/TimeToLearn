<?php

$courseId = (int) ($courseId ?? 0);
$course = admin_course_by_id($courseId);
$flash = '';
$flashType = 'success';
$categories = admin_categories();
$instructors = admin_instructors_options();
$weekdayLabels = admin_weekday_labels();
$itemLabels = admin_curriculum_item_labels();

if ($course === null) {
    ?>
    <div class="panel-card sp-empty">
        <h3>Kurs bulunamadı</h3>
        <p><a href="<?= e(admin_panel_url('panel/kurslar')) ?>">Kurs listesine dön</a></p>
    </div>
    <?php
    return;
}

$tabs = [
    'bilgi' => ['label' => 'Temel bilgiler', 'hint' => 'Başlık, fiyat, yayın'],
    'plan' => ['label' => 'Haftalık plan', 'hint' => 'Hafta ve ders saatleri'],
    'mufredat' => ['label' => 'Müfredat', 'hint' => 'Haftalık konular'],
    'takvim' => ['label' => 'Ödevler', 'hint' => 'Ödev organize et'],
    'ogrenciler' => ['label' => 'Öğrenciler', 'hint' => 'Kayıt listesi'],
];
$tab = trim((string) ($_GET['sekme'] ?? 'bilgi'));
if (!isset($tabs[$tab])) {
    $tab = 'bilgi';
}
$tabKeys = array_keys($tabs);
$tabIndex = (int) array_search($tab, $tabKeys, true);

$tabUrl = static function (string $key) use ($courseId): string {
    return admin_panel_url('panel/kurslar/' . $courseId . ($key !== 'bilgi' ? '?sekme=' . rawurlencode($key) : ''));
};

$stayOnTab = static function (string $key) use ($tabUrl): never {
    panel_redirect($tabUrl($key));
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedTab = trim((string) ($_POST['return_tab'] ?? $tab));
    if (isset($tabs[$postedTab])) {
        $tab = $postedTab;
        $tabIndex = (int) array_search($tab, $tabKeys, true);
    }

    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $action = (string) ($_POST['action'] ?? 'update');
        $returnTab = $tab;

        if ($action === 'publish') {
            $published = ($_POST['publish'] ?? '') === '1';
            $res = admin_set_course_published($courseId, $published);
            $flash = $res['ok'] ? ($published ? 'Kurs yayınlandı.' : 'Yayından alındı.') : ($res['error'] ?? 'İşlem başarısız.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok']) {
                $stayOnTab($returnTab);
            }
        } elseif ($action === 'approve' || $action === 'reject') {
            if ($action === 'approve' && array_key_exists('price', $_POST)) {
                $priceRaw = trim((string) ($_POST['price'] ?? ''));
                $price = $priceRaw !== '' && is_numeric($priceRaw) ? max(0, (int) $priceRaw) : null;
                $priceStmt = db()->prepare('UPDATE courses SET price = :price WHERE id = :id');
                $priceStmt->execute(['price' => $price, 'id' => $courseId]);
            }
            $res = admin_review_course($courseId, $action, (string) ($_POST['review_note'] ?? ''));
            $flash = $res['ok']
                ? ($action === 'approve' ? 'Kurs onaylandı ve yayınlandı.' : 'Kurs reddedildi.')
                : ($res['error'] ?? 'İşlem başarısız.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok']) {
                $stayOnTab('bilgi');
            }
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
            $res = admin_save_course_plan(
                $courseId,
                (int) ($_POST['weeks_count'] ?? 8),
                trim((string) ($_POST['start_date'] ?? '')) ?: null,
                $slots
            );
            $flash = $res['ok'] ? 'Haftalık plan kaydedildi.' : ($res['error'] ?? 'Plan kaydedilemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok']) {
                $goto = (string) ($_POST['goto'] ?? '');
                if ($goto === 'next') {
                    panel_redirect($tabUrl('mufredat'));
                }
                $stayOnTab('plan');
            }
        } elseif ($action === 'save_week') {
            $res = admin_save_curriculum_week($courseId, (int) ($_POST['week_number'] ?? 0), $_POST);
            $flash = $res['ok'] ? 'Hafta müfredatı güncellendi.' : ($res['error'] ?? 'Kaydedilemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok']) {
                $stayOnTab('mufredat');
            }
        } elseif ($action === 'save_weeks') {
            $weeksPayload = $_POST['weeks'] ?? [];
            $okAll = true;
            $err = '';
            if (is_array($weeksPayload)) {
                foreach ($weeksPayload as $wn => $weekData) {
                    if (!is_array($weekData)) {
                        continue;
                    }
                    $res = admin_save_curriculum_week($courseId, (int) $wn, $weekData);
                    if (!$res['ok']) {
                        $okAll = false;
                        $err = $res['error'] ?? 'Kaydedilemedi.';
                        break;
                    }
                }
            }
            $flash = $okAll ? 'Müfredat kaydedildi.' : $err;
            $flashType = $okAll ? 'success' : 'error';
            if ($okAll) {
                $goto = (string) ($_POST['goto'] ?? '');
                if ($goto === 'next') {
                    panel_redirect($tabUrl('takvim'));
                }
                $stayOnTab('mufredat');
            }
        } elseif ($action === 'save_item') {
            $iid = (int) ($_POST['item_id'] ?? 0);
            $res = admin_save_curriculum_item($courseId, $_POST, $iid > 0 ? $iid : null);
            $flash = $res['ok'] ? 'Takvim maddesi kaydedildi.' : ($res['error'] ?? 'Kaydedilemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok']) {
                $stayOnTab('takvim');
            }
        } elseif ($action === 'delete_item') {
            $res = admin_delete_curriculum_item($courseId, (int) ($_POST['item_id'] ?? 0));
            $flash = $res['ok'] ? 'Madde silindi.' : ($res['error'] ?? 'Silinemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok']) {
                $stayOnTab('takvim');
            }
        } elseif ($action === 'create_assignment') {
            $res = admin_create_course_assignment($courseId, $_POST);
            $flash = $res['ok'] ? 'Ödev eklendi.' : ($res['error'] ?? 'Ödev eklenemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok']) {
                $stayOnTab('takvim');
            }
        } elseif ($action === 'update_assignment') {
            $res = admin_update_course_assignment($courseId, (int) ($_POST['assignment_id'] ?? 0), $_POST);
            $flash = $res['ok'] ? 'Ödev güncellendi.' : ($res['error'] ?? 'Ödev güncellenemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok']) {
                $stayOnTab('takvim');
            }
        } elseif ($action === 'delete_assignment') {
            $res = admin_delete_course_assignment($courseId, (int) ($_POST['assignment_id'] ?? 0));
            $flash = $res['ok'] ? 'Ödev silindi.' : ($res['error'] ?? 'Ödev silinemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok']) {
                $stayOnTab('takvim');
            }
        } else {
            $payload = $_POST;
            $payload['featured'] = !empty($_POST['featured']) ? 1 : 0;
            $payload['has_internship'] = !empty($_POST['has_internship']) ? 1 : 0;
            $payload['is_published'] = !empty($_POST['is_published']) ? 1 : 0;

            $oldImage = (string) ($course['image'] ?? '');
            $newImage = $oldImage;
            $uploadedPath = null;

            if (!empty($_POST['remove_image'])) {
                $newImage = '';
            }

            $file = $_FILES['image_file'] ?? null;
            if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $up = media_upload_image(
                    $file,
                    'course',
                    (string) ($_POST['slug'] ?? $course['slug'] ?? $course['title'] ?? 'course')
                );
                if (!$up['ok']) {
                    $flash = $up['error'] ?? 'Görsel yüklenemedi.';
                    $flashType = 'error';
                } else {
                    $uploadedPath = (string) ($up['path'] ?? '');
                    $newImage = $uploadedPath;
                }
            }

            if ($flashType !== 'error') {
                $payload['image'] = $newImage;
                $res = admin_update_course($courseId, $payload);
                if ($res['ok']) {
                    if ($oldImage !== '' && $oldImage !== $newImage) {
                        media_delete_file($oldImage);
                    }
                    $goto = (string) ($_POST['goto'] ?? '');
                    if ($goto === 'next') {
                        panel_redirect($tabUrl('plan'));
                    }
                    $stayOnTab('bilgi');
                }
                if ($uploadedPath) {
                    media_delete_file($uploadedPath);
                }
                $flash = $res['error'] ?? 'Güncellenemedi.';
                $flashType = 'error';
            }
        }
        $course = admin_course_by_id($courseId) ?? $course;
    }
}

$weeksCount = max(1, (int) ($course['weeks_count'] ?? 8));
try {
    admin_sync_curriculum_weeks($courseId, $weeksCount);
    $slots = admin_course_lesson_slots($courseId);
    $weeks = admin_course_curriculum_weeks($courseId);
    $items = admin_course_curriculum_items($courseId);
} catch (Throwable $e) {
    $slots = [];
    $weeks = [];
    $items = [];
    if ($flash === '') {
        $flash = 'Müfredat tabloları henüz yok. database/install.sql dosyasını içe aktarın.';
        $flashType = 'error';
    }
}

$itemsByWeek = [];
foreach ($items as $it) {
    $itemsByWeek[(int) $it['week_number']][] = $it;
}

$enrollments = admin_course_enrollments($courseId);
$assignments = admin_course_assignments($courseId);
$badge = course_approval_badge($course['approval_status'] ?? null, (int) ($course['is_published'] ?? 0));

if ($slots === []) {
    $slots = [
        ['weekday' => 2, 'start_time' => '19:00:00', 'end_time' => '19:45:00', 'label' => 'Canlı ders'],
        ['weekday' => 4, 'start_time' => '19:00:00', 'end_time' => '19:45:00', 'label' => 'Canlı ders'],
    ];
}
?>
<div class="sp-page-intro">
    <p>
        <a href="<?= e(admin_panel_url('panel/kurslar')) ?>">← Kurslar</a>
        · <?= e((string) ($course['title'] ?: 'Kurs')) ?>
        <span class="sp-badge <?= e($badge['class']) ?>" style="margin-left:0.45rem;"><?= e($badge['label']) ?></span>
    </p>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<?php if (($course['approval_status'] ?? '') === 'pending'): ?>
    <section class="ap-course-review" aria-labelledby="ap-course-review-title">
        <header class="ap-course-review-head">
            <div class="ap-course-review-status" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </div>
            <div>
                <p class="ap-course-review-kicker">İnceleme</p>
                <h2 id="ap-course-review-title">Onay bekliyor</h2>
                <p>Eğitmen onaya gönderdi. Yayın fiyatını girip onaylayın veya revizyon notuyla geri gönderin.</p>
            </div>
        </header>

        <div class="ap-course-review-grid">
            <form method="post" class="ap-course-review-panel is-approve">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="approve">
                <input type="hidden" name="return_tab" value="bilgi">
                <div class="ap-course-review-panel-head">
                    <strong>Onayla ve yayınla</strong>
                    <span>Kurs sitede görünür olur</span>
                </div>
                <label class="ap-course-review-field" for="approve_price">
                    <span>Yayın fiyatı (₺)</span>
                    <input id="approve_price" type="number" name="price" min="0"
                           value="<?= isset($course['price']) && $course['price'] !== null && $course['price'] !== '' ? (int) $course['price'] : '' ?>"
                           placeholder="örn. 4500" inputmode="numeric">
                </label>
                <button type="submit" class="btn btn-primary"
                        data-confirm="Fiyat kaydedilip kurs yayınlansın mı?"
                        data-confirm-action="Onayla">Onayla ve yayınla</button>
            </form>

            <form method="post" class="ap-course-review-panel is-revise" id="ap-course-revise-form">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="return_tab" value="bilgi">
                <div class="ap-course-review-panel-head">
                    <strong>Revizyon iste</strong>
                    <span>Eğitmene görünür not</span>
                </div>
                <label class="ap-course-review-field" for="review_note">
                    <span>Revizyon notu</span>
                    <textarea id="review_note" name="review_note" rows="3" maxlength="500"
                              placeholder="Örn. Müfredatı netleştirin, haftalık planı güncelleyin…"
                              required></textarea>
                </label>
                <div class="ap-course-review-revise-foot">
                    <p class="ap-course-review-hint">Not, eğitmen paneline iletilir.</p>
                    <button type="submit" class="btn btn-outline ap-course-review-revise-btn"
                            data-confirm="Kurs eğitmene revizyon için geri gönderilsin mi?"
                            data-confirm-action="Revizyon iste">Revizyon iste</button>
                </div>
            </form>
        </div>
    </section>
<?php endif; ?>

<nav class="tp-wizard" aria-label="Kurs düzenleme sekmeleri">
    <ol class="tp-wizard-steps tp-wizard-steps-5">
        <?php foreach ($tabs as $key => $meta): ?>
            <?php
            $i = array_search($key, $tabKeys, true);
            $n = is_int($i) ? $i + 1 : 1;
            ?>
            <li class="tp-wizard-step <?= $tab === $key ? 'is-active' : '' ?> <?= $tabIndex > $i ? 'is-done' : '' ?>">
                <a href="<?= e($tabUrl($key)) ?>">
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

<?php if ($tab === 'bilgi'): ?>
<section class="panel-card panel-form">
    <div class="sp-card-head" style="margin-bottom:1rem;">
        <div>
            <h2 class="sp-section-title" style="margin:0;">1 · Temel bilgiler</h2>
            <p class="panel-muted" style="margin:0.35rem 0 0;">Kurs kartı, fiyat, staj ve yayın ayarları.</p>
        </div>
        <div class="sp-course-actions">
            <?php if (!empty($course['slug'])): ?>
                <a class="btn btn-outline btn-sm" href="<?= e(course_url((string) $course['slug'])) ?>" target="_blank" rel="noopener">Sitede aç</a>
            <?php endif; ?>
            <form method="post" class="ap-inline-form">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="publish">
                <input type="hidden" name="return_tab" value="bilgi">
                <?php if (!empty($course['is_published'])): ?>
                    <input type="hidden" name="publish" value="0">
                    <button type="submit" class="btn btn-outline btn-sm"
                            data-confirm="Bu kursu yayından almak istediğinize emin misiniz?"
                            data-confirm-action="Yayından al">Yayından al</button>
                <?php else: ?>
                    <input type="hidden" name="publish" value="1">
                    <button type="submit" class="btn btn-primary btn-sm">Yayınla</button>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <ul class="sp-detail-list" style="margin-bottom:1.1rem;">
        <li><span>Eğitmen</span><strong><?= e($course['instructor_name'] ?? 'Atanmamış') ?></strong></li>
        <li><span>Hafta</span><strong><?= (int) ($course['weeks_count'] ?? 0) ?: '—' ?></strong></li>
        <li><span>Kayıt</span><strong><?= (int) ($course['enrollment_count'] ?? 0) ?></strong></li>
        <li><span>Ödev</span><strong><?= (int) ($course['assignment_count'] ?? 0) ?></strong></li>
        <li><span>Sınav</span><strong><?= (int) ($course['exam_count'] ?? 0) ?></strong></li>
        <li><span>Staj</span><strong><?= !empty($course['has_internship']) ? 'Var' : 'Yok' ?></strong></li>
    </ul>

    <form method="post" enctype="multipart/form-data">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="return_tab" value="bilgi">
        <div class="ap-form-grid">
            <div class="form-group">
                <label for="title">Başlık</label>
                <input id="title" type="text" name="title" required value="<?= e($course['title']) ?>">
            </div>
            <div class="form-group">
                <label for="slug">Slug</label>
                <input id="slug" type="text" name="slug" value="<?= e($course['slug']) ?>">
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
                <label for="instructor_id">Hoca / Eğitmen</label>
                <select id="instructor_id" name="instructor_id" class="ap-select" style="width:100%;">
                    <option value="0">Atanmamış</option>
                    <?php foreach ($instructors as $ins): ?>
                        <option value="<?= (int) $ins['id'] ?>" <?= (int) ($course['instructor_id'] ?? 0) === (int) $ins['id'] ? 'selected' : '' ?>>
                            <?= e($ins['name']) ?><?= !empty($ins['specialty']) ? ' — ' . e($ins['specialty']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="level">Seviye</label>
                <input id="level" type="text" name="level" value="<?= e((string) ($course['level'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="format">Format</label>
                <input id="format" type="text" name="format" value="<?= e((string) ($course['format'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="duration_label">Süre</label>
                <input id="duration_label" type="text" name="duration_label" value="<?= e((string) ($course['duration_label'] ?? '')) ?>" placeholder="örn. 10 hafta">
            </div>
            <div class="form-group">
                <label for="schedule_text">Program</label>
                <input id="schedule_text" type="text" name="schedule_text" value="<?= e((string) ($course['schedule_text'] ?? '')) ?>" placeholder="örn. Salı–Perşembe 20:00">
            </div>
            <div class="form-group">
                <label for="lessons_count">Ders sayısı</label>
                <input id="lessons_count" type="number" name="lessons_count" min="0" value="<?= (int) ($course['lessons_count'] ?? 0) ?>">
            </div>
            <div class="form-group">
                <label for="price">Fiyat (₺, opsiyonel)</label>
                <input id="price" type="number" name="price" min="0" value="<?= isset($course['price']) && $course['price'] !== null && $course['price'] !== '' ? (int) $course['price'] : '' ?>">
            </div>
            <div class="form-group">
                <label for="teacher_lesson_rate">Öğretmen 45 dk ders ücreti (₺)</label>
                <input id="teacher_lesson_rate" type="number" name="teacher_lesson_rate" min="0"
                       value="<?= isset($course['teacher_lesson_rate']) && $course['teacher_lesson_rate'] !== null && $course['teacher_lesson_rate'] !== '' ? (int) $course['teacher_lesson_rate'] : '' ?>"
                       placeholder="Birim: 45 dk">
                <p class="panel-muted" style="margin:0.35rem 0 0;font-size:0.8rem;">
                    45+15+45 modelinde aynı gün 2 birim ödenir.
                </p>
            </div>
        </div>

        <?php media_upload_field('course', 'image_file', !empty($course['image']) ? (string) $course['image'] : null); ?>

        <div class="form-group">
            <label for="description">Açıklama</label>
            <textarea id="description" name="description" rows="4"><?= e((string) ($course['description'] ?? '')) ?></textarea>
        </div>
        <div class="cf-toggles" style="margin:1rem 0 0.25rem;">
            <label class="cf-toggle">
                <input type="checkbox" name="featured" value="1" <?= !empty($course['featured']) ? 'checked' : '' ?>>
                <span class="cf-toggle-ui" aria-hidden="true"></span>
                <span>
                    <strong>Öne çıkan</strong>
                    <small>Ana sayfa ve katalogda vurgulanır.</small>
                </span>
            </label>
            <label class="cf-toggle">
                <input type="checkbox" name="has_internship" value="1" <?= !empty($course['has_internship']) ? 'checked' : '' ?>>
                <span class="cf-toggle-ui" aria-hidden="true"></span>
                <span>
                    <strong>Staj imkanı</strong>
                    <small>Kurs kartında staj rozeti gösterilir.</small>
                </span>
            </label>
            <label class="cf-toggle">
                <input type="checkbox" name="is_published" value="1" <?= !empty($course['is_published']) ? 'checked' : '' ?>>
                <span class="cf-toggle-ui" aria-hidden="true"></span>
                <span>
                    <strong>Yayında</strong>
                    <small>Kapalıysa kurs sitede görünmez.</small>
                </span>
            </label>
        </div>
        <div class="tp-wizard-nav cf-actions" style="position:static;background:none;padding-top:1rem;">
            <button type="submit" class="btn btn-primary" name="goto" value="next">Devam et →</button>
        </div>
    </form>
</section>

<?php elseif ($tab === 'plan'): ?>
<section class="panel-card panel-form">
    <h2 class="sp-section-title" style="margin-top:0;">2 · Haftalık plan</h2>
    <p class="panel-muted">Kaç hafta süreceği, başlangıç tarihi ve ders gün/saatleri.</p>
    <p class="panel-muted"><strong>Kural:</strong> <?= e(course_lesson_plan_hint()) ?></p>
    <form method="post">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="save_plan">
        <input type="hidden" name="return_tab" value="plan">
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
                        <input type="text" name="slot_label[]" value="<?= e((string) ($slot['label'] ?? 'Canlı ders')) ?>" placeholder="Canlı ders">
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-outline btn-sm" id="add-slot" style="margin:0.5rem 0 1rem;">+ Ders günü ekle</button>
        <div class="tp-wizard-nav">
            <a class="btn btn-outline" href="<?= e($tabUrl('bilgi')) ?>">← Geri</a>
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
        <div class="form-group">
            <label>Başlangıç</label>
            <input type="time" name="slot_start[]" class="js-slot-start" value="19:00" required>
        </div>
        <div class="form-group">
            <label>Bitiş (<?= (int) course_lesson_minutes() ?> dk)</label>
            <input type="time" name="slot_end[]" class="js-slot-end" value="19:45" readonly tabindex="-1">
        </div>
        <div class="form-group">
            <label>Etiket</label>
            <input type="text" name="slot_label[]" value="Canlı ders">
        </div>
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
        return String(Math.floor(total / 60)).padStart(2, '0') + ':' + String(total % 60).padStart(2, '0');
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

<?php elseif ($tab === 'mufredat'): ?>
<section class="sp-courses-block">
    <div class="sp-page-intro" style="padding:0;margin-bottom:1rem;">
        <h2 class="sp-section-title" style="margin:0;">3 · Haftalık müfredat</h2>
        <p class="panel-muted">Her haftanın başlığını ve konularını yazın. Devam et ile tüm haftalar kaydedilir.</p>
    </div>
    <?php if (!$weeks): ?>
        <div class="panel-card">
            <p class="panel-muted">Henüz hafta yok. <a href="<?= e($tabUrl('plan')) ?>">Haftalık plana</a> dönüp hafta sayısını kaydedin.</p>
        </div>
        <div class="tp-wizard-nav" style="margin-top:1.25rem;">
            <a class="btn btn-outline" href="<?= e($tabUrl('plan')) ?>">← Geri</a>
        </div>
    <?php else: ?>
        <form method="post">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="save_weeks">
            <input type="hidden" name="return_tab" value="mufredat">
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
                            <?php if (!empty($itemsByWeek[$wn])): ?>
                                <ul class="sp-detail-list" style="margin-top:0.35rem;">
                                    <?php foreach ($itemsByWeek[$wn] as $it): ?>
                                        <li>
                                            <span><?= e($itemLabels[$it['item_type']] ?? $it['item_type']) ?></span>
                                            <strong>
                                                <?= e($it['title']) ?>
                                                <?php if (!empty($it['scheduled_at'])): ?>
                                                    · <?= e(date('d.m.Y H:i', strtotime((string) $it['scheduled_at']))) ?>
                                                <?php endif; ?>
                                            </strong>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="tp-wizard-nav" style="margin-top:1.25rem;">
                <a class="btn btn-outline" href="<?= e($tabUrl('plan')) ?>">← Geri</a>
                <button type="submit" class="btn btn-primary" name="goto" value="next">Devam et →</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<?php elseif ($tab === 'takvim'): ?>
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
                    <input type="hidden" name="return_tab" value="takvim">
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
                    <div class="tp-wizard-nav" style="justify-content:flex-start;margin-top:0.75rem;gap:0.5rem;">
                        <button type="submit" class="btn btn-primary btn-sm">Kaydet</button>
                    </div>
                </form>
                <form method="post" style="margin-top:0.5rem;">
                    <?= auth_csrf_field() ?>
                    <input type="hidden" name="action" value="delete_assignment">
                    <input type="hidden" name="return_tab" value="takvim">
                    <input type="hidden" name="assignment_id" value="<?= $aid ?>">
                    <button type="submit" class="btn btn-outline btn-sm"
                            data-confirm="Bu ödev silinsin mi?"
                            data-confirm-action="Sil">Sil</button>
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
        <input type="hidden" name="return_tab" value="takvim">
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
    <a class="btn btn-outline" href="<?= e($tabUrl('mufredat')) ?>">← Geri</a>
    <a class="btn btn-primary" href="<?= e($tabUrl('ogrenciler')) ?>">Devam et →</a>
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

<?php else: ?>
<section class="sp-courses-block">
    <div class="sp-page-intro" style="padding:0;margin-bottom:1rem;">
        <h2 class="sp-section-title" style="margin:0;">5 · Kayıtlı öğrenciler</h2>
        <p class="panel-muted">Bu kursa kayıtlı öğrencilerin listesi.</p>
    </div>
    <div class="panel-card ap-table-wrap">
        <?php if (!$enrollments): ?>
            <p class="panel-muted" style="margin:0;">Bu kursa kayıtlı öğrenci yok.</p>
        <?php else: ?>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Öğrenci</th>
                        <th>İlerleme</th>
                        <th>Durum</th>
                        <th>Kayıt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enrollments as $e): ?>
                        <tr>
                            <td>
                                <strong><?= e($e['student_name']) ?></strong>
                                <div class="panel-muted" style="font-size:0.8rem;"><?= e($e['student_email']) ?></div>
                            </td>
                            <td>%<?= (int) $e['progress_percent'] ?></td>
                            <td><?= e($e['status']) ?></td>
                            <td><?= e(date('d.m.Y', strtotime((string) $e['enrolled_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <div class="tp-wizard-nav" style="margin-top:1.25rem;">
        <a class="btn btn-outline" href="<?= e($tabUrl('takvim')) ?>">← Geri</a>
        <a class="btn btn-outline" href="<?= e(admin_panel_url('panel/kurslar')) ?>">Kurs listesi</a>
    </div>
</section>
<?php endif; ?>
