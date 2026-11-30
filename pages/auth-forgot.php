<?php
/** @var string $error */
/** @var string $success */
$authMode = 'forgot';
$error = (string) ($error ?? '');
$success = (string) ($success ?? '');
?>
<div class="auth-screen" data-auth="forgot">
    <?php include INCLUDES_PATH . '/auth-visual.php'; ?>

    <section class="auth-panel">
        <div class="auth-panel-inner">
            <a href="<?= e(login_url()) ?>" class="auth-back">← Girişe dön</a>

            <p class="auth-eyebrow">Hesap güvenliği</p>
            <h1>Şifremi Unuttum</h1>
            <p class="auth-lead">Kayıtlı e-postanı yaz; sıfırlama bağlantısı gönderelim.</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>
            <?php if ($success !== ''): ?>
                <div class="alert alert-success" role="alert"><?= e($success) ?></div>
            <?php endif; ?>
            <?php if (!empty($devResetLink)): ?>
                <p class="auth-dev-link">
                    <a href="<?= e($devResetLink) ?>">Şifreyi yenile →</a>
                </p>
                <p class="auth-switch-muted" style="margin-top:0.5rem;word-break:break-all;font-size:0.78rem;">
                    <?= e($devResetLink) ?>
                </p>
            <?php endif; ?>

            <?php if ($success === ''): ?>
                <form class="auth-form" method="post" action="<?= e(forgot_url()) ?>" novalidate>
                    <?= auth_csrf_field() ?>
                    <div class="form-group">
                        <label for="email">E-posta</label>
                        <input type="email" id="email" name="email" required autocomplete="email"
                               placeholder="ornek@mail.com" value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg auth-submit">Bağlantı gönder</button>
                </form>
            <?php endif; ?>

            <p class="auth-switch"><a href="<?= e(login_url()) ?>">Giriş Yap</a></p>
        </div>
    </section>
</div>
