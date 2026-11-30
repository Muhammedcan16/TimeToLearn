<?php
/** @var string $error */
$authMode = 'register';
?>
<div class="auth-screen" data-auth="register">
    <?php include INCLUDES_PATH . '/auth-visual.php'; ?>

    <section class="auth-panel">
        <div class="auth-panel-inner">
            <a href="<?= e(url()) ?>" class="auth-back">← Ana sayfa</a>

            <p class="auth-eyebrow">Öğrenci hesabı</p>
            <h1>Kayıt Ol</h1>
            <p class="auth-lead">Öğrenci paneline erişmek için hesabını oluştur.</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form class="auth-form" method="post" action="<?= e(register_url()) ?>" novalidate>
                <?= auth_csrf_field() ?>
                <div class="form-group">
                    <label for="name">Ad Soyad</label>
                    <input type="text" id="name" name="name" required autocomplete="name" placeholder="Adın Soyadın" value="<?= e($_POST['name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="email">E-posta</label>
                    <input type="email" id="email" name="email" required autocomplete="email" placeholder="ornek@mail.com" value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="password">Şifre</label>
                    <input type="password" id="password" name="password" required autocomplete="new-password" minlength="8" placeholder="En az 8 karakter">
                </div>
                <button type="submit" class="btn btn-primary btn-lg auth-submit">Hesap Oluştur</button>
            </form>

            <p class="auth-switch">Zaten hesabın var mı? <a href="<?= e(login_url()) ?>">Giriş Yap</a></p>
        </div>
    </section>
</div>
