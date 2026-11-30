<?php

declare(strict_types=1);

$flash = '';
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $streamId = (int) ($_POST['stream_id'] ?? 0);
        if ($action === 'delete') {
            $res = admin_delete_livestream($streamId);
            $flash = $res['ok'] ? 'Yayın silindi.' : ($res['error'] ?? 'Silinemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'publish') {
            $published = ($_POST['publish'] ?? '') === '1';
            $res = admin_set_livestream_published($streamId, $published);
            $flash = $res['ok']
                ? ($published ? 'Sitede yayınlandı.' : 'Siteden kaldırıldı.')
                : ($res['error'] ?? 'Güncellenemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'status') {
            $status = (string) ($_POST['status'] ?? '');
            $res = admin_set_livestream_status($streamId, $status);
            $flash = $res['ok'] ? 'Durum güncellendi: ' . livestream_status_label($status) : ($res['error'] ?? 'Güncellenemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        }
    }
}

$rows = admin_livestreams();
?>
<div class="sp-page-intro" style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:flex-start;">
    <p style="margin:0;">Herkese açık ücretli / ücretsiz canlı yayınlar. Site: <code>canli-yayinlar</code></p>
    <a class="btn btn-primary btn-sm" href="<?= e(admin_panel_url('panel/canli-yayinlar/yeni')) ?>">+ Yeni yayın</a>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<div class="sp-course-grid">
    <?php if ($rows === []): ?>
        <div class="panel-card sp-empty">
            <h3>Henüz canlı yayın yok</h3>
            <p>İlk herkese açık yayını oluşturun.</p>
            <a class="btn btn-primary btn-sm" href="<?= e(admin_panel_url('panel/canli-yayinlar/yeni')) ?>">Yayın ekle</a>
        </div>
    <?php endif; ?>
    <?php foreach ($rows as $row): ?>
        <article class="panel-card sp-course-card">
            <?php if (!empty($row['cover_url'])): ?>
                <img src="<?= e((string) $row['cover_url']) ?>" alt="" style="width:100%;aspect-ratio:16/9;object-fit:cover;border-radius:0.5rem;margin-bottom:0.65rem;">
            <?php endif; ?>
            <div class="sp-card-head" style="margin-bottom:0.35rem;">
                <p class="sp-tag" style="margin:0;"><?= e((string) $row['status_label']) ?></p>
                <span class="sp-badge <?= !empty($row['is_published']) ? 'is-ok' : 'is-muted' ?>">
                    <?= !empty($row['is_published']) ? 'Sitede' : 'Gizli' ?>
                </span>
            </div>
            <h2><?= e((string) $row['title']) ?></h2>
            <p class="panel-muted">
                <?= e((string) $row['price_label']) ?>
                <?php if (!empty($row['instructor_name'])): ?>
                    · <?= e((string) $row['instructor_name']) ?>
                <?php endif; ?>
                <?php if (!empty($row['starts_label'])): ?>
                    · <?= e((string) $row['starts_label']) ?>
                <?php endif; ?>
            </p>
            <div class="sp-course-actions">
                <a class="btn btn-primary btn-sm" href="<?= e(admin_panel_url('panel/canli-yayinlar/' . (int) $row['id'])) ?>">Düzenle</a>
                <?php if (($row['status'] ?? '') === 'scheduled'): ?>
                    <form method="post" class="ap-inline-form">
                        <?= auth_csrf_field() ?>
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="stream_id" value="<?= (int) $row['id'] ?>">
                        <input type="hidden" name="status" value="live">
                        <button type="submit" class="btn btn-outline btn-sm">Canlı başlat</button>
                    </form>
                <?php elseif (($row['status'] ?? '') === 'live'): ?>
                    <form method="post" class="ap-inline-form">
                        <?= auth_csrf_field() ?>
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="stream_id" value="<?= (int) $row['id'] ?>">
                        <input type="hidden" name="status" value="ended">
                        <button type="submit" class="btn btn-outline btn-sm">Bitir</button>
                    </form>
                <?php endif; ?>
                <form method="post" class="ap-inline-form">
                    <?= auth_csrf_field() ?>
                    <input type="hidden" name="action" value="publish">
                    <input type="hidden" name="stream_id" value="<?= (int) $row['id'] ?>">
                    <?php if (!empty($row['is_published'])): ?>
                        <input type="hidden" name="publish" value="0">
                        <button type="submit" class="btn btn-outline btn-sm">Gizle</button>
                    <?php else: ?>
                        <input type="hidden" name="publish" value="1">
                        <button type="submit" class="btn btn-outline btn-sm">Sitede göster</button>
                    <?php endif; ?>
                </form>
                <form method="post">
                    <?= auth_csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="stream_id" value="<?= (int) $row['id'] ?>">
                    <button type="submit" class="btn btn-outline btn-sm"
                            data-confirm="Bu yayını silmek istediğinize emin misiniz?"
                            data-confirm-action="Sil">Sil</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</div>
