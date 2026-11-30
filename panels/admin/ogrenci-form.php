<?php

$flash = '';
$flashType = 'success';
$form = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'tc_kimlik' => '',
    'password' => '',
    'status' => 'active',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = array_merge($form, [
        'name' => (string) ($_POST['name'] ?? ''),
        'email' => (string) ($_POST['email'] ?? ''),
        'phone' => (string) ($_POST['phone'] ?? ''),
        'tc_kimlik' => (string) ($_POST['tc_kimlik'] ?? ''),
        'password' => (string) ($_POST['password'] ?? ''),
        'status' => (string) ($_POST['status'] ?? 'active'),
    ]);

    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $res = admin_create_student($form);
        if ($res['ok']) {
            panel_redirect(admin_panel_url('panel/ogrenciler/' . (int) $res['id']));
        }
        $flash = $res['error'] ?? 'Kayıt oluşturulamadı.';
        $flashType = 'error';
    }
}
?>
<div class="sp-page-intro">
    <p><a href="<?= e(admin_panel_url('panel/ogrenciler')) ?>">← Öğrenciler</a> · Yeni öğrenci hesabı</p>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card panel-form">
    <form method="post">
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
                <label for="tc">T.C. Kimlik No</label>
                <input id="tc" type="text" name="tc_kimlik" maxlength="11" inputmode="numeric" value="<?= e($form['tc_kimlik']) ?>">
            </div>
            <div class="form-group">
                <label for="password">Şifre</label>
                <input id="password" type="text" name="password" required minlength="8" autocomplete="new-password" value="<?= e($form['password']) ?>">
            </div>
            <div class="form-group">
                <label for="status">Durum</label>
                <select id="status" name="status" class="ap-select" style="width:100%;">
                    <?php foreach (admin_student_status_labels() as $st => $lab): ?>
                        <option value="<?= e($st) ?>" <?= $form['status'] === $st ? 'selected' : '' ?>><?= e($lab) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="sp-course-actions">
            <button type="submit" class="btn btn-primary">Kaydet</button>
            <a class="btn btn-outline" href="<?= e(admin_panel_url('panel/ogrenciler')) ?>">Vazgeç</a>
        </div>
    </form>
</section>
