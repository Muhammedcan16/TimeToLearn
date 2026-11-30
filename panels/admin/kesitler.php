<?php

$flash = '';
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $kesitId = (int) ($_POST['kesit_id'] ?? 0);
        if ($action === 'delete') {
            $res = admin_delete_kesit($kesitId);
            $flash = $res['ok'] ? 'Kesit silindi.' : ($res['error'] ?? 'Silinemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'publish') {
            $published = ($_POST['publish'] ?? '') === '1';
            $res = admin_set_kesit_published($kesitId, $published);
            $flash = $res['ok']
                ? ($published ? 'Kesit yayınlandı.' : 'Yayından alındı.')
                : ($res['error'] ?? 'Güncellenemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        }
    }
}

$rows = admin_kesitler();
?>
<div class="sp-page-intro" style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:flex-start;">
    <p style="margin:0;">Kesitler — site <code>kesitler</code> sayfası için kategori + YouTube videosu.</p>
    <a class="btn btn-primary btn-sm" href="<?= e(admin_panel_url('panel/kesitler/yeni')) ?>">+ Yeni kesit</a>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<div class="sp-course-grid">
    <?php if ($rows === []): ?>
        <div class="panel-card sp-empty">
            <h3>Henüz kesit yok</h3>
            <p>YouTube linki ekleyerek ilk kesiti oluşturun.</p>
            <a class="btn btn-primary btn-sm" href="<?= e(admin_panel_url('panel/kesitler/yeni')) ?>">Kesit ekle</a>
        </div>
    <?php endif; ?>
    <?php foreach ($rows as $row): ?>
        <?php
        $thumb = youtube_thumb_url((string) ($row['video'] ?? ''));
        $embed = youtube_embed_url((string) ($row['video'] ?? ''));
        ?>
        <article class="panel-card sp-course-card">
            <?php if ($thumb): ?>
                <img src="<?= e($thumb) ?>" alt="" style="width:100%;aspect-ratio:16/9;object-fit:cover;border-radius:0.5rem;margin-bottom:0.65rem;">
            <?php endif; ?>
            <div class="sp-card-head" style="margin-bottom:0.35rem;">
                <p class="sp-tag" style="margin:0;"><?= e((string) ($row['category_name'] ?? '')) ?></p>
                <span class="sp-badge <?= !empty($row['is_published']) ? 'is-ok' : 'is-muted' ?>">
                    <?= !empty($row['is_published']) ? 'Yayında' : 'Taslak' ?>
                </span>
            </div>
            <h2><?= e((string) $row['title']) ?></h2>
            <p class="panel-muted">
                <?= e((string) ($row['instructor_name'] ?? '—')) ?> ·
                <?= e((string) ($row['duration_label'] ?? '')) ?>
                <?php if (!empty($row['course_title'])): ?>
                    · <?= e((string) $row['course_title']) ?>
                <?php endif; ?>
            </p>
            <?php if ($embed): ?>
                <p class="panel-muted" style="font-size:0.8rem;word-break:break-all;">
                    YouTube: <code><?= e((string) ($row['video'] ?? '')) ?></code>
                </p>
            <?php endif; ?>
            <div class="sp-course-actions">
                <a class="btn btn-primary btn-sm" href="<?= e(admin_panel_url('panel/kesitler/' . (int) $row['id'])) ?>">Düzenle</a>
                <form method="post" class="ap-inline-form">
                    <?= auth_csrf_field() ?>
                    <input type="hidden" name="action" value="publish">
                    <input type="hidden" name="kesit_id" value="<?= (int) $row['id'] ?>">
                    <?php if (!empty($row['is_published'])): ?>
                        <input type="hidden" name="publish" value="0">
                        <button type="submit" class="btn btn-outline btn-sm"
                                data-confirm="Bu kesiti yayından almak istediğinize emin misiniz?"
                                data-confirm-action="Yayından al">Yayından al</button>
                    <?php else: ?>
                        <input type="hidden" name="publish" value="1">
                        <button type="submit" class="btn btn-outline btn-sm">Yayınla</button>
                    <?php endif; ?>
                </form>
                <form method="post">
                    <?= auth_csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="kesit_id" value="<?= (int) $row['id'] ?>">
                    <button type="submit" class="btn btn-outline btn-sm"
                            data-confirm="Bu kesiti silmek istediğinize emin misiniz?"
                            data-confirm-action="Sil">Sil</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</div>
