<?php
/** @var string $error */
/** @var string $token */
$authMode = 'reset';
$error = (string) ($error ?? '');
$token = (string) ($token ?? '');
?>
<div class="auth-screen" data-auth="reset">
    <?php include INCLUDES_PATH . '/auth-visual.php'; ?>

    <section class="auth-panel">
        <div class="auth-panel-inner">
            <a href="<?= e(login_url()) ?>" class="auth-back">← Girişe dön</a>

            <p class="auth-eyebrow">Hesap güvenliği</p>
            <h1>Yeni Şifre</h1>
            <p class="auth-lead">En az <?= (int) security_password_min_length() ?> karakterlik yeni şifreni belirle.</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($token !== ''): ?>
                <form class="auth-form" method="post" action="<?= e(reset_url()) ?>" novalidate>
                    <?= auth_csrf_field() ?>
                    <input type="hidden" name="token" value="<?= e($token) ?>">
                    <div class="form-group">
                        <label for="password">Yeni şifre</label>
                        <input type="password" id="password" name="password" required
                               minlength="<?= (int) security_password_min_length() ?>"
                               autocomplete="new-password" placeholder="••••••••">
                    </div>
                    <div class="form-group">
                        <label for="password_confirm">Şifre tekrar</label>
                        <input type="password" id="password_confirm" name="password_confirm" required
                               minlength="<?= (int) security_password_min_length() ?>"
                               autocomplete="new-password" placeholder="••••••••">
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg auth-submit">Şifreyi kaydet</button>
                </form>
            <?php else: ?>
                <p class="auth-switch">Bağlantı geçersiz. <a href="<?= e(forgot_url()) ?>">Yeni bağlantı iste</a></p>
            <?php endif; ?>
        </div>
    </section>
</div>
