<?php

$flash = '';
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $action = (string) ($_POST['action'] ?? 'publish');
        if ($action === 'delete') {
            $res = admin_delete_course((int) ($_POST['course_id'] ?? 0));
            $flash = $res['ok'] ? 'Kurs kalıcı olarak silindi.' : ($res['error'] ?? 'Silinemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'assign') {
            $iid = (int) ($_POST['instructor_id'] ?? 0);
            $res = admin_assign_course_instructor((int) ($_POST['course_id'] ?? 0), $iid > 0 ? $iid : null);
            $flash = $res['ok'] ? 'Eğitmen atandı.' : ($res['error'] ?? 'Atama başarısız.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'approve' || $action === 'reject') {
            $res = admin_review_course(
                (int) ($_POST['course_id'] ?? 0),
                $action,
                (string) ($_POST['review_note'] ?? '')
            );
            if ($res['ok']) {
                $flash = $action === 'approve' ? 'Kurs onaylandı ve yayınlandı.' : 'Kurs reddedildi; öğretmene revizyon düştü.';
            } else {
                $flash = $res['error'] ?? 'İşlem başarısız.';
                $flashType = 'error';
            }
        } else {
            $published = ($_POST['publish'] ?? '') === '1';
            $res = admin_set_course_published((int) ($_POST['course_id'] ?? 0), $published);
            if ($res['ok']) {
                $flash = $published ? 'Kurs yayınlandı.' : 'Kurs yayından alındı.';
            } else {
                $flash = $res['error'] ?? 'Güncellenemedi.';
                $flashType = 'error';
            }
        }
    }
}

$rows = admin_courses();
$pending = admin_pending_courses();
$instructors = admin_instructors_options();

$q = trim((string) ($_GET['q'] ?? ''));
$instructorFilter = (int) ($_GET['egitmen'] ?? 0);
$listPath = panel_app_route('admin', 'panel/kurslar');

$matchCourse = static function (array $row) use ($q, $instructorFilter): bool {
    if ($instructorFilter > 0 && (int) ($row['instructor_id'] ?? 0) !== $instructorFilter) {
        return false;
    }
    if ($q === '') {
        return true;
    }
    $hay = mb_strtolower(
        trim(($row['title'] ?? '') . ' ' . ($row['instructor_name'] ?? '') . ' ' . ($row['category_name'] ?? '')),
        'UTF-8'
    );

    return str_contains($hay, mb_strtolower($q, 'UTF-8'));
};

if ($q !== '' || $instructorFilter > 0) {
    $rows = array_values(array_filter($rows, $matchCourse));
    $pending = array_values(array_filter($pending, $matchCourse));
}

$hasFilter = $q !== '' || $instructorFilter > 0;
?>
<div class="sp-page-intro" style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:flex-start;">
    <p style="margin:0;">Kurslar — öğretmen onayları, yayın ve hoca atama.</p>
    <a class="btn btn-primary btn-sm" href="<?= e(admin_panel_url('panel/kurslar/yeni')) ?>">+ Yeni kurs</a>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<form class="panel-card pc-student-toolbar" method="get" action="<?= e(form_get_action($listPath)) ?>" style="margin-bottom:1.25rem;">
    <?= form_route_field($listPath) ?>
    <div class="pc-student-search">
        <label for="q">Kurs / eğitmen</label>
        <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Kurs adı veya eğitmen…">
    </div>
    <div class="pc-student-status">
        <label for="egitmen">Eğitmen</label>
        <select id="egitmen" name="egitmen">
            <option value="0">Tümü</option>
            <?php foreach ($instructors as $ins): ?>
                <option value="<?= (int) $ins['id'] ?>" <?= $instructorFilter === (int) $ins['id'] ? 'selected' : '' ?>>
                    <?= e((string) $ins['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-primary">Filtrele</button>
    <?php if ($hasFilter): ?>
        <a class="btn btn-outline" href="<?= e(admin_panel_url('panel/kurslar')) ?>">Temizle</a>
    <?php endif; ?>
    <span class="panel-badge" style="align-self:center;"><?= count($rows) ?> kurs</span>
</form>

<?php if ($pending): ?>
<section class="sp-courses-block" style="margin-bottom:1.5rem;">
    <h2 class="sp-section-title">Onay bekleyen kurslar (<?= count($pending) ?>)</h2>
    <div class="sp-course-grid">
        <?php foreach ($pending as $row): ?>
            <article class="panel-card sp-course-card">
                <div class="sp-card-head" style="margin-bottom:0.35rem;">
                    <p class="sp-tag" style="margin:0;"><?= e($row['category_name'] ?? '') ?></p>
                    <span class="sp-badge is-warn">Onay bekliyor</span>
                </div>
                <h2><?= e($row['title']) ?></h2>
                <p class="panel-muted">
                    <?= e($row['instructor_name'] ?? 'Öğretmen') ?> ·
                    <?= !empty($row['submitted_at']) ? e(date('d.m.Y H:i', strtotime((string) $row['submitted_at']))) : '' ?>
                </p>
                <ul class="sp-detail-list">
                    <li><span>Hafta</span><strong><?= (int) ($row['week_count'] ?? 0) ?></strong></li>
                    <li><span>Ödev</span><strong><?= (int) ($row['assignment_count'] ?? 0) ?></strong></li>
                    <li><span>Sınav</span><strong><?= (int) ($row['exam_count'] ?? 0) ?></strong></li>
                </ul>
                <div class="sp-course-actions">
                    <a class="btn btn-primary btn-sm" href="<?= e(admin_panel_url('panel/kurslar/' . (int) $row['id'])) ?>">İncele</a>
                    <form method="post" class="ap-inline-form">
                        <?= auth_csrf_field() ?>
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="course_id" value="<?= (int) $row['id'] ?>">
                        <button type="submit" class="btn btn-outline btn-sm"
                                data-confirm="Kurs onaylanıp yayınlansın mı?"
                                data-confirm-action="Onayla">Onayla</button>
                    </form>
                    <form method="post" class="ap-inline-form">
                        <?= auth_csrf_field() ?>
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="course_id" value="<?= (int) $row['id'] ?>">
                        <input type="hidden" name="review_note" value="Lütfen müfredatı gözden geçirip tekrar gönderin.">
                        <button type="submit" class="btn btn-outline btn-sm"
                                data-confirm="Kurs reddedilsin mi?"
                                data-confirm-action="Reddet">Reddet</button>
                    </form>
                    <form method="post" class="ap-inline-form">
                        <?= auth_csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="course_id" value="<?= (int) $row['id'] ?>">
                        <button type="submit" class="btn btn-outline btn-sm"
                                data-confirm="Bu kurs KALICI olarak silinecek. Kayıtlar, sınavlar, ödevler ve sertifikalar da silinir. Emin misiniz?"
                                data-confirm-action="Sil">Sil</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<div class="sp-course-grid">
    <?php foreach ($rows as $row): ?>
        <?php $badge = course_approval_badge($row['approval_status'] ?? null, (int) ($row['is_published'] ?? 0)); ?>
        <article class="panel-card sp-course-card">
            <div class="sp-course-icon" aria-hidden="true">
                <?php if (!empty($row['image'])): ?>
                    <img src="<?= e(media_url((string) $row['image'])) ?>" alt="" style="width:48px;height:36px;object-fit:cover;border-radius:6px;">
                <?php else: ?>
                    📘
                <?php endif; ?>
            </div>
            <div class="sp-card-head" style="margin-bottom:0.35rem;">
                <p class="sp-tag" style="margin:0;"><?= e($row['category_name'] ?? '') ?></p>
                <span class="sp-badge <?= e($badge['class']) ?>"><?= e($badge['label']) ?></span>
            </div>
            <h2><?= e($row['title']) ?></h2>
            <p class="panel-muted">
                <?= e($row['instructor_name'] ?? 'Atanmamış') ?> ·
                <?= e($row['level'] ?? '') ?> ·
                <?= e($row['duration_label'] ?? '') ?>
            </p>
            <ul class="sp-detail-list">
                <li><span>Kayıt</span><strong><?= (int) $row['enrollment_count'] ?></strong></li>
                <li><span>Sınav</span><strong><?= (int) $row['exam_count'] ?></strong></li>
                <li><span>Ödev</span><strong><?= (int) $row['assignment_count'] ?></strong></li>
            </ul>

            <form method="post" class="ap-inline-form" style="margin:0.65rem 0;">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="assign">
                <input type="hidden" name="course_id" value="<?= (int) $row['id'] ?>">
                <select name="instructor_id" class="ap-select" style="min-width:10rem;">
                    <option value="0">Hoca seç…</option>
                    <?php foreach ($instructors as $ins): ?>
                        <option value="<?= (int) $ins['id'] ?>" <?= (int) ($row['instructor_id'] ?? 0) === (int) $ins['id'] ? 'selected' : '' ?>>
                            <?= e($ins['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-outline btn-sm">Ata</button>
            </form>

            <div class="sp-course-actions">
                <a class="btn btn-primary btn-sm" href="<?= e(admin_panel_url('panel/kurslar/' . (int) $row['id'])) ?>">İncele</a>
                <form method="post" class="ap-inline-form">
                    <?= auth_csrf_field() ?>
                    <input type="hidden" name="course_id" value="<?= (int) $row['id'] ?>">
                    <?php if (!empty($row['is_published'])): ?>
                        <input type="hidden" name="publish" value="0">
                        <button type="submit" class="btn btn-outline btn-sm"
                                data-confirm="Bu kursu yayından almak istediğinize emin misiniz?"
                                data-confirm-action="Yayından al">Yayından Al</button>
                    <?php else: ?>
                        <input type="hidden" name="publish" value="1">
                        <button type="submit" class="btn btn-outline btn-sm">Yayınla</button>
                    <?php endif; ?>
                </form>
                <form method="post" class="ap-inline-form">
                    <?= auth_csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="course_id" value="<?= (int) $row['id'] ?>">
                    <button type="submit" class="btn btn-outline btn-sm"
                            data-confirm="«<?= e($row['title']) ?>» kursu KALICI olarak silinecek. Kayıtlar (<?= (int) $row['enrollment_count'] ?>), sınavlar, ödevler ve sertifikalar da silinir. Emin misiniz?"
                            data-confirm-action="Sil">Sil</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php if (!$rows): ?>
    <div class="panel-card sp-empty">
        <?php if ($hasFilter): ?>
            <h3>Sonuç yok</h3>
            <p>Filtreye uygun kurs bulunamadı.</p>
            <a class="btn btn-outline" href="<?= e(admin_panel_url('panel/kurslar')) ?>">Filtreyi temizle</a>
        <?php else: ?>
            <h3>Kurs yok</h3>
            <p>Henüz kurs kaydı yok. Yeni kurs ekleyerek başlayın.</p>
            <a class="btn btn-primary" href="<?= e(admin_panel_url('panel/kurslar/yeni')) ?>">Kurs ekle</a>
        <?php endif; ?>
    </div>
<?php endif; ?>
