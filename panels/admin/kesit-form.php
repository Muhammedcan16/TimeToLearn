<?php

$kesitId = (int) ($kesitId ?? 0);
$kesit = $kesitId > 0 ? admin_kesit_by_id($kesitId) : null;
$isNew = $kesitId < 1;
$categories = admin_categories(true);

if (!$isNew && $kesit === null) {
    ?>
    <div class="panel-card sp-empty">
        <h3>Kesit bulunamadı</h3>
        <p><a href="<?= e(admin_panel_url('panel/kesitler')) ?>">Listeye dön</a></p>
    </div>
    <?php
    return;
}

$flash = '';
$flashType = 'success';
$form = [
    'title' => (string) ($kesit['title'] ?? ''),
    'slug' => (string) ($kesit['slug'] ?? ''),
    'instructor_name' => (string) ($kesit['instructor_name'] ?? ''),
    'category_name' => (string) ($kesit['category_name'] ?? ''),
    'duration_label' => (string) ($kesit['duration_label'] ?? ''),
    'description' => (string) ($kesit['description'] ?? ''),
    'video' => (string) ($kesit['video'] ?? ''),
    'course_id' => (int) ($kesit['course_id'] ?? 0),
    'sort_order' => (int) ($kesit['sort_order'] ?? 0),
    'is_published' => $kesit === null ? 1 : (int) ($kesit['is_published'] ?? 0),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = array_merge($form, [
        'title' => (string) ($_POST['title'] ?? ''),
        'slug' => (string) ($_POST['slug'] ?? $form['slug']),
        'instructor_name' => (string) ($_POST['instructor_name'] ?? $form['instructor_name']),
        'category_name' => (string) ($_POST['category_name'] ?? ''),
        'duration_label' => (string) ($_POST['duration_label'] ?? $form['duration_label']),
        'description' => (string) ($_POST['description'] ?? $form['description']),
        'video' => (string) ($_POST['video'] ?? ''),
        'course_id' => (int) ($_POST['course_id'] ?? $form['course_id']),
        'sort_order' => (int) ($_POST['sort_order'] ?? $form['sort_order']),
        'is_published' => !empty($_POST['is_published']) ? 1 : 0,
    ]);

    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $res = $isNew ? admin_create_kesit($form) : admin_update_kesit($kesitId, $form);
        if ($res['ok']) {
            $id = $isNew ? (int) ($res['id'] ?? 0) : $kesitId;
            panel_redirect(admin_panel_url('panel/kesitler/' . $id));
        }
        $flash = $res['error'] ?? 'Kaydedilemedi.';
        $flashType = 'error';
    }
}

$previewEmbed = youtube_embed_url($form['video']);
$previewThumb = youtube_thumb_url($form['video']);
$listUrl = admin_panel_url('panel/kesitler');
?>
<div class="sp-page-intro">
    <p>
        <a href="<?= e($listUrl) ?>">← Kesitler</a>
        · <?= $isNew ? 'Yeni kesit' : 'Kesiti düzenle' ?>
    </p>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card panel-form ak-kesit-form">
    <div class="ak-kesit-head">
        <div>
            <h2 class="ak-kesit-title"><?= $isNew ? 'Yeni kesit' : 'Kesiti düzenle' ?></h2>
            <p class="panel-muted ak-kesit-lead">
                Bu içerik yalnızca sitedeki <a href="<?= e(url('kesitler')) ?>" target="_blank" rel="noopener">Kesitler</a> sayfasında görünür.
                Kategori seçip YouTube videosunu eklemeniz yeterli.
            </p>
        </div>
        <span class="ak-kesit-icon" aria-hidden="true"><?= panel_nav_icon('exam') ?></span>
    </div>

    <?php if ($categories === []): ?>
        <div class="panel-card sp-empty" style="margin:0;box-shadow:none;">
            <h3>Önce kategori ekleyin</h3>
            <p>Kesit filtresi için en az bir kategori gerekir.</p>
            <a class="btn btn-primary btn-sm" href="<?= e(admin_panel_url('panel/kategoriler')) ?>">Kategoriler</a>
        </div>
    <?php else: ?>
        <form method="post" class="ak-kesit-body">
            <?= auth_csrf_field() ?>

            <div class="ak-kesit-layout">
                <div class="ak-kesit-fields">
                    <div class="form-group">
                        <label for="category_name">Kategori</label>
                        <select id="category_name" name="category_name" class="ap-select" required>
                            <option value="">Kategori seçin</option>
                            <?php foreach ($categories as $cat): ?>
                                <?php $catName = (string) ($cat['name'] ?? ''); ?>
                                <option value="<?= e($catName) ?>" <?= $form['category_name'] === $catName ? 'selected' : '' ?>>
                                    <?= e($catName) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="ak-kesit-hint">Kesitler sayfasındaki filtrelerde kullanılır.</span>
                    </div>

                    <div class="form-group">
                        <label for="video">YouTube videosu</label>
                        <input id="video" type="text" name="video" required value="<?= e($form['video']) ?>"
                               placeholder="https://www.youtube.com/watch?v=... veya video ID"
                               autocomplete="off">
                        <span class="ak-kesit-hint">Video linki veya 11 karakterlik video ID.</span>
                    </div>

                    <div class="form-group">
                        <label for="title">Başlık <span class="panel-muted">(isteğe bağlı)</span></label>
                        <input id="title" type="text" name="title" value="<?= e($form['title']) ?>"
                               placeholder="Boş bırakırsanız kategori adı kullanılır" autocomplete="off">
                    </div>

                    <label class="ak-kesit-publish">
                        <input type="checkbox" name="is_published" value="1" <?= !empty($form['is_published']) ? 'checked' : '' ?>>
                        <span>
                            <strong>Yayında göster</strong>
                            <em>Kapalıysa Kesitler sayfasında listelenmez.</em>
                        </span>
                    </label>
                </div>

                <aside class="ak-kesit-preview">
                    <p class="ak-kesit-preview-label">Önizleme</p>
                    <div class="ak-kesit-preview-frame<?= $previewEmbed ? ' has-video' : '' ?>">
                        <?php if ($previewEmbed): ?>
                            <iframe src="<?= e($previewEmbed) ?>" title="Önizleme" allowfullscreen
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
                        <?php elseif ($previewThumb): ?>
                            <img src="<?= e($previewThumb) ?>" alt="">
                        <?php else: ?>
                            <div class="ak-kesit-preview-empty">
                                <span><?= panel_nav_icon('exam') ?></span>
                                <p>Video linki girildiğinde burada önizleme görünür.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </aside>
            </div>

            <div class="ak-kesit-actions">
                <button type="submit" class="btn btn-primary"><?= $isNew ? 'Kesiti kaydet' : 'Güncelle' ?></button>
                <a class="btn btn-outline" href="<?= e($listUrl) ?>">Vazgeç</a>
                <?php if (!$isNew): ?>
                    <a class="btn btn-outline" href="<?= e(url('kesitler')) ?>" target="_blank" rel="noopener">Sitede gör</a>
                <?php endif; ?>
            </div>
        </form>
    <?php endif; ?>
</section>
