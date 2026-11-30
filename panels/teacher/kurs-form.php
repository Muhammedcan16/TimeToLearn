<?php

$flash = '';
$flashType = 'success';
$categories = admin_categories();
$levels = ['Başlangıç', 'Orta', 'İleri'];
$formats = ['Canlı grup', 'Canlı birebir', 'Hibrit', 'Kayıtlı'];
$form = [
    'title' => '',
    'description' => '',
    'category_name' => '',
    'level' => 'Başlangıç',
    'format' => 'Canlı grup',
    'duration_label' => '',
    'lessons_count' => 8,
    'schedule_text' => '',
    'image' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = array_merge($form, [
        'title' => (string) ($_POST['title'] ?? ''),
        'description' => (string) ($_POST['description'] ?? ''),
        'category_name' => trim((string) ($_POST['category_name'] ?? '')),
        'level' => (string) ($_POST['level'] ?? 'Başlangıç'),
        'format' => (string) ($_POST['format'] ?? 'Canlı grup'),
        'duration_label' => (string) ($_POST['duration_label'] ?? ''),
        'lessons_count' => (int) ($_POST['lessons_count'] ?? 0),
        'schedule_text' => (string) ($_POST['schedule_text'] ?? ''),
    ]);

    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $file = $_FILES['image_file'] ?? null;
        if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = media_upload_image($file, 'course', (string) $form['title']);
            if (!$up['ok']) {
                $flash = $up['error'] ?? 'Görsel yüklenemedi.';
                $flashType = 'error';
            } else {
                $form['image'] = (string) ($up['path'] ?? '');
            }
        }

        if ($flashType !== 'error') {
            $catRes = admin_resolve_category_name($form['category_name']);
            if (!$catRes['ok']) {
                $flash = $catRes['error'] ?? 'Kategori işlenemedi.';
                $flashType = 'error';
            } else {
                $payload = $form;
                $payload['category_id'] = (int) ($catRes['id'] ?? 0);
                $res = teacher_create_course($payload);
                if ($res['ok']) {
                    panel_redirect(teacher_panel_url('panel/kurslar/' . (int) $res['id']));
                }
                if (!empty($form['image'])) {
                    media_delete_file($form['image']);
                }
                $flash = $res['error'] ?? 'Kurs oluşturulamadı.';
                $flashType = 'error';
            }
        }
    }
}

$levelOptions = $levels;
if ($form['level'] !== '' && !in_array($form['level'], $levelOptions, true)) {
    $levelOptions[] = $form['level'];
}
$formatOptions = $formats;
if ($form['format'] !== '' && !in_array($form['format'], $formatOptions, true)) {
    $formatOptions[] = $form['format'];
}
?>
<div class="cf-page">
    <header class="cf-head">
        <a class="cf-back" href="<?= e(teacher_panel_url('panel/kurslar')) ?>">← Kurslarım</a>
        <div>
            <h1 class="cf-title">Yeni kurs</h1>
            <p class="cf-lead">Taslak olarak kaydedilir. Yönetimin onayından sonra kurs aktif olacaktır.</p>
        </div>
    </header>

    <?php if ($flash !== ''): ?>
        <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>"><?= e($flash) ?></div>
    <?php endif; ?>

    <form class="cf-form" method="post" enctype="multipart/form-data">
        <?= auth_csrf_field() ?>

        <section class="cf-card">
            <div class="cf-card-head">
                <h2>1. Temel bilgiler</h2>
                <p>Öğrencinin gördüğü başlık, kategori ve kısa açıklama.</p>
            </div>
            <div class="cf-card-body">
                <div class="cf-field cf-field-full">
                    <label for="title">Kurs başlığı <span class="cf-req">*</span></label>
                    <input id="title" type="text" name="title" required maxlength="200"
                           value="<?= e($form['title']) ?>" placeholder="Örn. Python ile Veri Analizi">
                </div>
                <div class="cf-field">
                    <label for="category_name">Kategori</label>
                    <input id="category_name" type="text" name="category_name" list="cf-category-suggestions"
                           maxlength="120" autocomplete="off"
                           value="<?= e($form['category_name']) ?>"
                           placeholder="Örn. Veri Bilimi, Yazılım">
                    <datalist id="cf-category-suggestions">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat['name']) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                    <p class="cf-hint">Yazarak girin. Yoksa yeni kategori oluşturulur.</p>
                </div>
                <div class="cf-field cf-field-full">
                    <label for="description">Kısa açıklama</label>
                    <textarea id="description" name="description" rows="3" placeholder="Kursun ne kazandırdığını 2–3 cümleyle yazın"><?= e($form['description']) ?></textarea>
                </div>
            </div>
        </section>

        <section class="cf-card">
            <div class="cf-card-head">
                <h2>2. Kurs detayları</h2>
                <p>Seviye, format ve program özeti.</p>
            </div>
            <div class="cf-card-body">
                <div class="cf-grid cf-grid-3">
                    <div class="cf-field">
                        <label for="level">Seviye</label>
                        <select id="level" name="level" class="ap-select">
                            <?php foreach ($levelOptions as $lv): ?>
                                <option value="<?= e($lv) ?>" <?= $form['level'] === $lv ? 'selected' : '' ?>><?= e($lv) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cf-field">
                        <label for="format">Format</label>
                        <select id="format" name="format" class="ap-select">
                            <?php foreach ($formatOptions as $fmt): ?>
                                <option value="<?= e($fmt) ?>" <?= $form['format'] === $fmt ? 'selected' : '' ?>><?= e($fmt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cf-field">
                        <label for="duration_label">Süre</label>
                        <input id="duration_label" type="text" name="duration_label"
                               value="<?= e($form['duration_label']) ?>" placeholder="Örn. 10 hafta">
                    </div>
                    <div class="cf-field">
                        <label for="lessons_count">Ders sayısı</label>
                        <input id="lessons_count" type="number" name="lessons_count" min="0" max="200"
                               value="<?= (int) $form['lessons_count'] ?>">
                    </div>
                    <div class="cf-field cf-field-span-2">
                        <label for="schedule_text">Program özeti</label>
                        <input id="schedule_text" type="text" name="schedule_text"
                               value="<?= e($form['schedule_text']) ?>" placeholder="Örn. Salı–Perşembe 20:00">
                    </div>
                </div>
            </div>
        </section>

        <section class="cf-card">
            <div class="cf-card-head">
                <h2>3. Görsel</h2>
                <p>Katalog kartında görünecek kapak görseli (opsiyonel).</p>
            </div>
            <div class="cf-card-body">
                <?php media_upload_field('course', 'image_file', $form['image'] !== '' ? $form['image'] : null); ?>
            </div>
        </section>

        <div class="cf-actions">
            <button type="submit" class="btn btn-primary">Oluştur ve düzenlemeye geç</button>
            <a class="btn btn-outline" href="<?= e(teacher_panel_url('panel/kurslar')) ?>">Vazgeç</a>
        </div>
    </form>
</div>
