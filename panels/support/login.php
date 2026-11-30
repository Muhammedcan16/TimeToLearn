<?php

declare(strict_types=1);

// Doğrudan URL ile açılırsa gizli destek giriş yoluna yönlendir
if (!defined('ROOT_PATH')) {
    require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
    header('Location: ' . support_panel_url(), true, 302);
    exit;
}

/** @var string $error */
$authMode = 'support';
$formAction = support_panel_url();
?>
<div class="auth-screen" data-auth="support">
    <?php include INCLUDES_PATH . '/auth-visual.php'; ?>

    <section class="auth-panel">
        <div class="auth-panel-inner">
            <a href="<?= e(url()) ?>" class="auth-back">← Ana sayfa</a>

            <p class="auth-eyebrow">Müşteri hizmetleri</p>
            <h1>Giriş Yap</h1>
            <p class="auth-lead">Randevu, mesaj ve öğrenci taleplerini buradan yönetin. Bu adres sitede yayınlanmaz.</p>

            <?php if (($error ?? '') !== ''): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form class="auth-form" method="post" action="<?= e($formAction) ?>" novalidate>
                <?= auth_csrf_field() ?>
                <div class="form-group">
                    <label for="email">E-posta</label>
                    <input type="email" id="email" name="email" required autocomplete="username" placeholder="destek@mail.com" value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="password">Şifre</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                </div>
                <button type="submit" class="btn btn-primary btn-lg auth-submit">Giriş Yap</button>
            </form>

            <p class="auth-switch auth-switch-muted">Yalnızca yetkili müşteri hizmetleri hesabı ile giriş yapılabilir.</p>
        </div>
    </section>
</div>
