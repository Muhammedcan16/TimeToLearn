<?php

declare(strict_types=1);

$streamId = (int) ($streamId ?? 0);
$stream = $streamId > 0 ? admin_livestream_by_id($streamId) : null;
$isNew = $streamId < 1;

if (!$isNew && $stream === null) {
    ?>
    <div class="panel-card sp-empty">
        <h3>Yayın bulunamadı</h3>
        <p><a href="<?= e(admin_panel_url('panel/canli-yayinlar')) ?>">Listeye dön</a></p>
    </div>
    <?php
    return;
}

$flash = '';
$flashType = 'success';

$toDatetimeLocal = static function (?string $raw): string {
    $raw = trim((string) $raw);
    if ($raw === '') {
        return '';
    }
    try {
        return (new DateTimeImmutable($raw))->format('Y-m-d\TH:i');
    } catch (Throwable $e) {
        return '';
    }
};

$form = [
    'title' => (string) ($stream['title'] ?? ''),
    'slug' => (string) ($stream['slug'] ?? ''),
    'summary' => (string) ($stream['summary'] ?? ''),
    'description' => (string) ($stream['description'] ?? ''),
    'cover_image' => (string) ($stream['cover_image'] ?? ''),
    'instructor_name' => (string) ($stream['instructor_name'] ?? ''),
    'stream_url' => (string) ($stream['stream_url'] ?? ''),
    'recording_url' => (string) ($stream['recording_url'] ?? ''),
    'is_free' => $stream === null ? 1 : (!empty($stream['is_free']) ? 1 : 0),
    'price' => (string) (($stream['price'] ?? 0) > 0 ? (int) $stream['price'] : ''),
    'status' => (string) ($stream['status'] ?? 'scheduled'),
    'starts_at' => $toDatetimeLocal($stream['starts_at'] ?? null),
    'ends_at' => $toDatetimeLocal($stream['ends_at'] ?? null),
    'is_published' => $stream === null ? 1 : (!empty($stream['is_published']) ? 1 : 0),
    'sort_order' => (int) ($stream['sort_order'] ?? 0),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = array_merge($form, [
        'title' => (string) ($_POST['title'] ?? ''),
        'slug' => (string) ($_POST['slug'] ?? $form['slug']),
        'summary' => (string) ($_POST['summary'] ?? ''),
        'description' => (string) ($_POST['description'] ?? ''),
        'instructor_name' => (string) ($_POST['instructor_name'] ?? ''),
        'stream_url' => (string) ($_POST['stream_url'] ?? ''),
        'recording_url' => (string) ($_POST['recording_url'] ?? ''),
        'is_free' => isset($_POST['is_free']) ? 1 : 0,
        'price' => (string) ($_POST['price'] ?? ''),
        'status' => (string) ($_POST['status'] ?? 'scheduled'),
        'starts_at' => (string) ($_POST['starts_at'] ?? ''),
        'ends_at' => (string) ($_POST['ends_at'] ?? ''),
        'is_published' => !empty($_POST['is_published']) ? 1 : 0,
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
    ]);

    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $cover = $form['cover_image'];
        if (!empty($_POST['remove_image'])) {
            $cover = '';
        }
        $file = $_FILES['image_file'] ?? null;
        if (is_array($file) && (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)) {
            $up = media_upload_image($file, 'livestream', $form['title'] !== '' ? $form['title'] : 'yayin');
            if (!($up['ok'] ?? false)) {
                $flash = (string) ($up['error'] ?? 'Görsel yüklenemedi.');
                $flashType = 'error';
            } else {
                $cover = (string) ($up['path'] ?? '');
            }
        }

        if ($flash === '') {
            $payload = $form;
            $payload['cover_image'] = $cover;
            $payload['price'] = (int) preg_replace('/\D+/', '', $form['price']) ?: 0;
            $payload['is_free'] = !empty($form['is_free']);
            $res = admin_save_livestream($payload, $isNew ? 0 : $streamId);
            if ($res['ok']) {
                $id = $isNew ? (int) ($res['id'] ?? 0) : $streamId;
                panel_redirect(admin_panel_url('panel/canli-yayinlar/' . $id));
            }
            $flash = $res['error'] ?? 'Kaydedilemedi.';
            $flashType = 'error';
        }
        $form['cover_image'] = $cover;
    }
}

$listUrl = admin_panel_url('panel/canli-yayinlar');
?>
<div class="sp-page-intro">
    <p>
        <a href="<?= e($listUrl) ?>">← Canlı Yayınlar</a>
        · <?= $isNew ? 'Yeni yayın' : 'Yayını düzenle' ?>
    </p>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card panel-form">
    <h2 style="margin-top:0;"><?= $isNew ? 'Yeni canlı yayın' : 'Canlı yayını düzenle' ?></h2>
    <p class="panel-muted">
        Bu kayıt sitedeki <a href="<?= e(url('canli-yayinlar')) ?>" target="_blank" rel="noopener">Canlı Yayınlar</a> sayfasında listelenir.
        Ücretsiz yayınlarda yayın linki; ücretlilerde fiyat ve kayıt yönlendirmesi kullanılır.
    </p>

    <form method="post" enctype="multipart/form-data" class="ak-kesit-body" style="margin-top:1rem;">
        <?= auth_csrf_field() ?>

        <div class="form-row" style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
            <div class="form-group">
                <label for="title">Başlık</label>
                <input id="title" type="text" name="title" required value="<?= e($form['title']) ?>" maxlength="200">
            </div>
            <div class="form-group">
                <label for="slug">URL kısa adı <span class="panel-muted">(isteğe bağlı)</span></label>
                <input id="slug" type="text" name="slug" value="<?= e($form['slug']) ?>" placeholder="otomatik üretilir">
            </div>
        </div>

        <div class="form-group">
            <label for="summary">Kısa özet</label>
            <input id="summary" type="text" name="summary" value="<?= e($form['summary']) ?>" maxlength="500"
                   placeholder="Liste kartında görünen kısa açıklama">
        </div>

        <div class="form-group">
            <label for="description">Detaylı açıklama</label>
            <textarea id="description" name="description" rows="5"><?= e($form['description']) ?></textarea>
        </div>

        <div class="form-row" style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
            <div class="form-group">
                <label for="instructor_name">Eğitmen / sunucu</label>
                <input id="instructor_name" type="text" name="instructor_name" value="<?= e($form['instructor_name']) ?>">
            </div>
            <div class="form-group">
                <label for="status">Durum</label>
                <select id="status" name="status" class="ap-select">
                    <?php foreach (livestream_status_labels() as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $form['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row" style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
            <div class="form-group">
                <label for="starts_at">Başlangıç</label>
                <input id="starts_at" type="datetime-local" name="starts_at" value="<?= e($form['starts_at']) ?>">
            </div>
            <div class="form-group">
                <label for="ends_at">Bitiş <span class="panel-muted">(isteğe bağlı)</span></label>
                <input id="ends_at" type="datetime-local" name="ends_at" value="<?= e($form['ends_at']) ?>">
            </div>
        </div>

        <div class="form-row" style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
            <div class="form-group">
                <label for="stream_url">Yayın / katılım linki</label>
                <input id="stream_url" type="url" name="stream_url" value="<?= e($form['stream_url']) ?>"
                       placeholder="https://zoom.us/... veya YouTube Live">
            </div>
            <div class="form-group">
                <label for="recording_url">Kayıt linki <span class="panel-muted">(yayın bitince)</span></label>
                <input id="recording_url" type="url" name="recording_url" value="<?= e($form['recording_url']) ?>">
            </div>
        </div>

        <div class="form-row" style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));align-items:end;">
            <label class="ak-kesit-publish" style="margin:0;">
                <input type="checkbox" name="is_free" value="1" id="lv-is-free" <?= !empty($form['is_free']) ? 'checked' : '' ?>>
                <span>
                    <strong>Ücretsiz yayın</strong>
                    <em>Kapalıysa fiyat zorunludur.</em>
                </span>
            </label>
            <div class="form-group" id="lv-price-wrap">
                <label for="price">Fiyat (₺)</label>
                <input id="price" type="number" name="price" min="0" step="1" value="<?= e($form['price']) ?>" placeholder="0">
            </div>
            <div class="form-group">
                <label for="sort_order">Sıra</label>
                <input id="sort_order" type="number" name="sort_order" value="<?= (int) $form['sort_order'] ?>">
            </div>
        </div>

        <?php media_upload_field('livestream', 'image_file', $form['cover_image'] !== '' ? $form['cover_image'] : null); ?>

        <label class="ak-kesit-publish">
            <input type="checkbox" name="is_published" value="1" <?= !empty($form['is_published']) ? 'checked' : '' ?>>
            <span>
                <strong>Sitede göster</strong>
                <em>Kapalıysa Canlı Yayınlar sayfasında listelenmez.</em>
            </span>
        </label>

        <div class="ak-kesit-actions" style="margin-top:1.25rem;">
            <button type="submit" class="btn btn-primary"><?= $isNew ? 'Kaydet' : 'Güncelle' ?></button>
            <a class="btn btn-outline" href="<?= e($listUrl) ?>">Vazgeç</a>
            <?php if (!$isNew && !empty($form['is_published']) && $form['slug'] !== ''): ?>
                <a class="btn btn-outline" href="<?= e(url('canli-yayinlar/' . rawurlencode($form['slug']))) ?>" target="_blank" rel="noopener">Sitede gör</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<script>
(() => {
    const free = document.getElementById('lv-is-free');
    const price = document.getElementById('price');
    const wrap = document.getElementById('lv-price-wrap');
    if (!free || !price) return;
    const sync = () => {
        price.disabled = free.checked;
        if (wrap) wrap.style.opacity = free.checked ? '0.55' : '1';
    };
    free.addEventListener('change', sync);
    sync();
})();
</script>
