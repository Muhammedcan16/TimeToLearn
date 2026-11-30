<?php

declare(strict_types=1);

$agentId = (int) ($agentId ?? 0);
$user = admin_agent_by_id($agentId);
$flash = (string) ($detailFlash ?? '');
$flashType = (string) ($detailFlashType ?? 'success');
$revealedPassword = (string) ($revealedPassword ?? '');

if ($user === null) {
    ?>
    <div class="panel-card sp-empty">
        <h3>Müşteri temsilcisi bulunamadı</h3>
        <p><a href="<?= e(admin_panel_url('panel/temsilciler')) ?>">Listeye dön</a></p>
    </div>
    <?php
    return;
}

$statusLabels = admin_agent_status_labels();
$st = (string) ($user['status'] ?? 'active');
?>
<div class="panel-hero">
    <div>
        <p class="panel-muted" style="margin:0 0 0.35rem;"><a href="<?= e(admin_panel_url('panel/temsilciler')) ?>">← Müşteri Temsilcileri</a></p>
        <h2><?= e((string) $user['name']) ?></h2>
        <p class="panel-muted">Hesap bilgileri ve şifre yönetimi.</p>
    </div>
    <div class="ap-hero-meta">
        <span class="panel-badge<?= $st === 'active' ? ' ap-badge-ok' : ($st === 'banned' || $st === 'inactive' ? ' ap-badge-cancelled' : '') ?>"><?= e($statusLabels[$st] ?? $st) ?></span>
    </div>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card" style="margin-bottom:1.25rem;">
    <ul class="sp-detail-list">
        <li><span>E-posta</span><strong><?= e((string) $user['email']) ?></strong></li>
        <li><span>Telefon</span><strong><?= e((string) (($user['phone'] ?? '') !== '' ? $user['phone'] : '—')) ?></strong></li>
        <li><span>Kayıt</span><strong><?= e(date('d.m.Y H:i', strtotime((string) $user['created_at']))) ?></strong></li>
        <li><span>Son giriş</span><strong><?= !empty($user['last_login_at']) ? e(date('d.m.Y H:i', strtotime((string) $user['last_login_at']))) : '—' ?></strong></li>
    </ul>
</section>

<section class="panel-card panel-form" style="margin-bottom:1.25rem;">
    <h2 class="sp-section-title" style="margin-top:0;">Bilgileri güncelle</h2>
    <form method="post">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <div class="ap-form-grid">
            <div class="form-group">
                <label for="name">Ad Soyad</label>
                <input id="name" type="text" name="name" required value="<?= e((string) $user['name']) ?>">
            </div>
            <div class="form-group">
                <label for="email">E-posta</label>
                <input id="email" type="email" name="email" required value="<?= e((string) $user['email']) ?>">
            </div>
            <div class="form-group">
                <label for="phone">Telefon</label>
                <input id="phone" type="text" name="phone" value="<?= e((string) ($user['phone'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="status">Durum</label>
                <select id="status" name="status" class="ap-select" style="width:100%;">
                    <?php foreach ($statusLabels as $val => $lab): ?>
                        <option value="<?= e($val) ?>" <?= $st === $val ? 'selected' : '' ?>><?= e($lab) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Kaydet</button>
    </form>
</section>

<?php require __DIR__ . '/_sifre-yonetimi.php'; ?>

<section class="panel-card" style="margin-top:1.25rem;">
    <h2 class="sp-section-title" style="margin-top:0;">Hesap durumu</h2>
    <p class="panel-muted">Pasif hesap giriş yapamaz; daha sonra tekrar aktifleştirilebilir.</p>
    <div class="sp-course-actions" style="flex-wrap:wrap;gap:0.5rem;">
        <?php if ($st === 'inactive'): ?>
            <form method="post">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="activate">
                <button type="submit" class="btn btn-primary btn-sm">Aktifleştir</button>
            </form>
        <?php else: ?>
            <form method="post">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="deactivate">
                <button type="submit" class="btn btn-outline btn-sm"
                        data-confirm="Bu temsilci hesabı pasifleştirilsin mi?"
                        data-confirm-action="Pasifleştir">Pasifleştir</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<section class="panel-card" style="margin-top:1.25rem;border-color:#fecaca;">
    <h2 class="sp-section-title" style="margin-top:0;color:#b91c1c;">Tehlikeli alan</h2>
    <p class="panel-muted">Müşteri temsilcisi hesabını kalıcı siler. Bu işlem geri alınamaz.</p>
    <form method="post">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <button type="submit" class="btn btn-outline btn-sm"
                data-confirm="Bu hesap KALICI olarak silinecek. Emin misiniz?"
                data-confirm-action="Sil">Temsilciyi sil</button>
    </form>
</section>
