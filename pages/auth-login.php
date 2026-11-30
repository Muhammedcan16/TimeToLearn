<?php
/** @var string $error */
$authMode = 'login';
?>
<div class="auth-screen" data-auth="login">
    <?php include INCLUDES_PATH . '/auth-visual.php'; ?>

    <section class="auth-panel">
        <div class="auth-panel-inner">
            <a href="<?= e(url()) ?>" class="auth-back">← Ana sayfa</a>

            <p class="auth-eyebrow">Öğrenci hesabı</p>
            <h1>Giriş Yap</h1>
            <p class="auth-lead">Canlı derslerine, ödevlerine ve sınıfına buradan ulaş.</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="alert alert-success" role="alert"><?= e($success) ?></div>
            <?php endif; ?>

            <form class="auth-form" method="post" action="<?= e(login_url()) ?>" novalidate>
                <?= auth_csrf_field() ?>
                <div class="form-group">
                    <label for="email">E-posta</label>
                    <input type="email" id="email" name="email" required autocomplete="email" placeholder="ornek@mail.com" value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="password">Şifre</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                </div>
                <p class="auth-forgot-link"><a href="<?= e(forgot_url()) ?>">Şifremi unuttum</a></p>
                <button type="submit" class="btn btn-primary btn-lg auth-submit">Giriş Yap</button>
            </form>

            <p class="auth-switch">Hesabın yok mu? <a href="<?= e(register_url()) ?>">Kayıt Ol</a></p>
        </div>
    </section>
</div>
