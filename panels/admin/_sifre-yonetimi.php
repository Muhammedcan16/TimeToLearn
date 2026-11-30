<?php

declare(strict_types=1);

/**
 * Admin detay — şifre kutusu (öğrenci / öğretmen / temsilci).
 * Beklenen: $user, $revealedPassword
 */
$revealedPassword = (string) ($revealedPassword ?? '');
$vaultEnabled = security_password_vault_enabled();
$hasPasswordVault = $vaultEnabled && security_password_vault_has((string) ($user['password_hint'] ?? ''));
$revealFormId = 'ap-reveal-pw-' . (int) ($user['id'] ?? 0);
?>
<section class="panel-card panel-form" style="margin-bottom:1.25rem;">
    <h2 class="sp-section-title" style="margin-top:0;">Şifre</h2>
    <div class="ap-password-box">
        <?php if ($revealedPassword !== ''): ?>
            <p class="panel-muted" style="margin:0 0 0.4rem;">Şifre:</p>
            <code id="pwd-display"><?= e($revealedPassword) ?></code>
            <button type="button" class="btn btn-outline btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('pwd-display').textContent.trim())">Kopyala</button>
        <?php elseif ($hasPasswordVault): ?>
            <p class="panel-muted" style="margin:0;">Saklanmış şifre var. Görmek için yönetici şifrenizi girin.</p>
        <?php elseif (!$vaultEnabled): ?>
            <p class="panel-muted" style="margin:0;">Şifre kasası kapalı (güvenlik). Kullanıcıya yeni şifre belirleyip iletebilirsiniz.</p>
        <?php else: ?>
            <p class="panel-muted" style="margin:0;">Saklanmış şifre yok (kullanıcı kendi değiştirmiş olabilir). Yeni şifre belirleyebilirsiniz.</p>
        <?php endif; ?>
    </div>

    <?php if ($hasPasswordVault): ?>
        <div style="margin-top:0.85rem;">
            <button type="button" class="btn btn-outline btn-sm" id="<?= e($revealFormId) ?>-toggle"
                    aria-expanded="false" aria-controls="<?= e($revealFormId) ?>">
                Şifreyi göster
            </button>
            <form method="post" id="<?= e($revealFormId) ?>" class="ap-reveal-pw-form" hidden style="margin-top:0.75rem;">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="reveal_password">
                <div class="form-group" style="margin-bottom:0.65rem;">
                    <label for="<?= e($revealFormId) ?>-admin">Yönetici şifreniz</label>
                    <input id="<?= e($revealFormId) ?>-admin" type="password" name="admin_password" required autocomplete="current-password" placeholder="Kendi giriş şifreniz">
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Doğrula ve göster</button>
            </form>
        </div>
        <script>
        (function () {
            var btn = document.getElementById(<?= json_encode($revealFormId . '-toggle') ?>);
            var form = document.getElementById(<?= json_encode($revealFormId) ?>);
            if (!btn || !form) return;
            btn.addEventListener('click', function () {
                var open = form.hidden;
                form.hidden = !open;
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) {
                    var inp = form.querySelector('input[name="admin_password"]');
                    if (inp) inp.focus();
                }
            });
        })();
        </script>
    <?php endif; ?>

    <form method="post" style="margin-top:1rem;">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <div class="form-group">
            <label for="password">Yeni şifre</label>
            <input id="password" type="text" name="password" required minlength="8" autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Şifreyi güncelle</button>
    </form>
</section>
