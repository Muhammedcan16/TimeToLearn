<?php

$flash = '';
$flashType = 'success';
$form = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'password' => '',
    'status' => 'active',
    'specialty' => '',
    'bio' => '',
    'experience' => '',
    'initials' => '',
    'rating' => '5.0',
    'color' => 1,
    'image' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = array_merge($form, [
        'name' => (string) ($_POST['name'] ?? ''),
        'email' => (string) ($_POST['email'] ?? ''),
        'phone' => (string) ($_POST['phone'] ?? ''),
        'password' => (string) ($_POST['password'] ?? ''),
        'status' => (string) ($_POST['status'] ?? 'active'),
        'specialty' => (string) ($_POST['specialty'] ?? ''),
        'bio' => (string) ($_POST['bio'] ?? ''),
        'experience' => (string) ($_POST['experience'] ?? ''),
        'initials' => (string) ($_POST['initials'] ?? ''),
        'rating' => (string) ($_POST['rating'] ?? '5.0'),
        'color' => (int) ($_POST['color'] ?? 1),
    ]);

    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $file = $_FILES['image_file'] ?? null;
        if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = media_upload_image($file, 'instructor', (string) $form['name']);
            if (!$up['ok']) {
                $flash = $up['error'] ?? 'Fotoğraf yüklenemedi.';
                $flashType = 'error';
            } else {
                $form['image'] = (string) ($up['path'] ?? '');
            }
        }

        if ($flashType !== 'error') {
            $res = admin_create_teacher($form);
            if ($res['ok']) {
                panel_redirect(admin_panel_url('panel/ogretmenler/' . (int) $res['id']));
            }
            if (!empty($form['image'])) {
                media_delete_file($form['image']);
            }
            $flash = $res['error'] ?? 'Kayıt oluşturulamadı.';
            $flashType = 'error';
        }
    }
}
?>
<div class="sp-page-intro">
    <p><a href="<?= e(admin_panel_url('panel/ogretmenler')) ?>">← Öğretmenler</a> · Yeni öğretmen + eğitmen profili</p>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card panel-form">
    <form method="post" enctype="multipart/form-data">
        <?= auth_csrf_field() ?>
        <div class="ap-form-grid">
            <div class="form-group">
                <label for="name">Ad Soyad</label>
                <input id="name" type="text" name="name" required value="<?= e($form['name']) ?>">
            </div>
            <div class="form-group">
                <label for="email">E-posta</label>
                <input id="email" type="email" name="email" required value="<?= e($form['email']) ?>">
            </div>
            <div class="form-group">
                <label for="phone">Telefon</label>
                <input id="phone" type="text" name="phone" value="<?= e($form['phone']) ?>">
            </div>
            <div class="form-group">
                <label for="password">Şifre</label>
                <input id="password" type="text" name="password" required minlength="8" value="<?= e($form['password']) ?>">
            </div>
            <div class="form-group">
                <label for="specialty">Uzmanlık</label>
                <input id="specialty" type="text" name="specialty" value="<?= e($form['specialty']) ?>" placeholder="örn. Web Geliştirme">
            </div>
            <div class="form-group">
                <label for="experience">Deneyim</label>
                <input id="experience" type="text" name="experience" value="<?= e($form['experience']) ?>" placeholder="örn. 8 yıl">
            </div>
            <div class="form-group">
                <label for="initials">Baş harfler</label>
                <input id="initials" type="text" name="initials" maxlength="4" value="<?= e($form['initials']) ?>">
            </div>
            <div class="form-group">
                <label for="rating">Puan (0–5)</label>
                <input id="rating" type="number" name="rating" min="0" max="5" step="0.1" value="<?= e((string) $form['rating']) ?>">
            </div>
            <div class="form-group">
                <label for="color">Renk teması (1–6)</label>
                <input id="color" type="number" name="color" min="1" max="6" value="<?= (int) $form['color'] ?>">
            </div>
            <div class="form-group">
                <label for="status">Durum</label>
                <select id="status" name="status" class="ap-select" style="width:100%;">
                    <?php foreach (['active', 'inactive', 'banned'] as $st): ?>
                        <option value="<?= $st ?>" <?= $form['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <?php media_upload_field('instructor', 'image_file', $form['image'] !== '' ? $form['image'] : null); ?>

        <div class="form-group">
            <label for="bio">Biyografi</label>
            <textarea id="bio" name="bio" rows="3"><?= e($form['bio']) ?></textarea>
        </div>
        <div class="sp-course-actions">
            <button type="submit" class="btn btn-primary">Kaydet</button>
            <a class="btn btn-outline" href="<?= e(admin_panel_url('panel/ogretmenler')) ?>">Vazgeç</a>
        </div>
    </form>
</section>
