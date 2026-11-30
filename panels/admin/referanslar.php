<?php

$flash = '';
$flashType = 'success';
$editId = isset($_GET['edit']) && ctype_digit((string) $_GET['edit']) ? (int) $_GET['edit'] : 0;
$editing = $editId > 0 ? admin_partner_logo_by_id($editId) : null;

$form = [
    'name' => (string) ($editing['name'] ?? ''),
    'image' => (string) ($editing['image'] ?? ''),
    'url' => (string) ($editing['url'] ?? ''),
    'sort_order' => (int) ($editing['sort_order'] ?? 0),
    'is_active' => $editing === null ? 1 : (int) ($editing['is_active'] ?? 0),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $action = (string) ($_POST['action'] ?? 'save');
        if ($action === 'delete') {
            $res = admin_delete_partner_logo((int) ($_POST['logo_id'] ?? 0));
            $flash = $res['ok'] ? 'Logo silindi.' : ($res['error'] ?? 'Silinemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok'] && $editId === (int) ($_POST['logo_id'] ?? 0)) {
                panel_redirect(admin_panel_url('panel/referanslar'));
            }
        } else {
            $payload = [
                'name' => (string) ($_POST['name'] ?? ''),
                'url' => (string) ($_POST['url'] ?? ''),
                'sort_order' => (int) ($_POST['sort_order'] ?? 0),
                'is_active' => !empty($_POST['is_active']) ? 1 : 0,
                'image' => (string) ($form['image'] ?? ''),
            ];
            $form = array_merge($form, $payload);

            $file = $_FILES['image_file'] ?? null;
            $uploadedNew = false;
            if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $up = media_upload_image($file, 'partner', (string) $payload['name']);
                if (!$up['ok']) {
                    $flash = $up['error'] ?? 'Logo yüklenemedi.';
                    $flashType = 'error';
                } else {
                    $payload['image'] = (string) ($up['path'] ?? '');
                    $form['image'] = $payload['image'];
                    $uploadedNew = true;
                }
            }

            if ($flashType !== 'error') {
                $id = (int) ($_POST['logo_id'] ?? 0);
                $res = $id > 0
                    ? admin_update_partner_logo($id, $payload)
                    : admin_create_partner_logo($payload);
                if ($res['ok']) {
                    panel_redirect(admin_panel_url('panel/referanslar'));
                }
                if ($uploadedNew && $payload['image'] !== '') {
                    media_delete_file($payload['image']);
                }
                $flash = $res['error'] ?? 'Kaydedilemedi.';
                $flashType = 'error';
            }
        }
    }
}

$rows = admin_partner_logos();
?>
<div class="sp-page-intro">
    <p>Referans kurum logoları — ana sayfada “Sertifikalı Programlar” bölümünün altında ince şerit olarak kayar.</p>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card panel-form" style="margin-bottom:1.25rem;">
    <h2 class="sp-section-title" style="margin-top:0;"><?= $editing ? 'Logoyu düzenle' : 'Yeni referans logo' ?></h2>
    <form method="post" enctype="multipart/form-data">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="logo_id" value="<?= $editing ? (int) $editing['id'] : 0 ?>">
        <div class="ap-form-grid">
            <div class="form-group">
                <label for="name">Kurum adı</label>
                <input id="name" type="text" name="name" required value="<?= e($form['name']) ?>" placeholder="örn. Acme Eğitim">
            </div>
            <div class="form-group">
                <label for="url">Bağlantı (opsiyonel)</label>
                <input id="url" type="url" name="url" value="<?= e($form['url']) ?>" placeholder="https://...">
            </div>
            <div class="form-group">
                <label for="sort_order">Sıra</label>
                <input id="sort_order" type="number" name="sort_order" value="<?= (int) $form['sort_order'] ?>">
            </div>
            <label class="form-group" style="display:flex;align-items:center;gap:0.5rem;">
                <input type="checkbox" name="is_active" value="1" <?= !empty($form['is_active']) ? 'checked' : '' ?>>
                Aktif (sitede görünür)
            </label>
        </div>
        <?php media_upload_field('partner', 'image_file', $form['image'] !== '' ? $form['image'] : null); ?>
        <div class="sp-course-actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Güncelle' : 'Ekle' ?></button>
            <?php if ($editing): ?>
                <a class="btn btn-outline" href="<?= e(admin_panel_url('panel/referanslar')) ?>">Vazgeç</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<div class="panel-card ap-table-wrap">
    <?php if ($rows === []): ?>
        <p class="panel-muted">Henüz referans logo yok. En az bir aktif logo ekleyince ana sayfada şerit görünür.</p>
    <?php else: ?>
        <table class="ap-table">
            <thead>
                <tr>
                    <th>Logo</th>
                    <th>Kurum</th>
                    <th>Sıra</th>
                    <th>Durum</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <?php if (!empty($row['image'])): ?>
                                <img src="<?= e(media_url((string) $row['image'])) ?>" alt=""
                                     style="max-height:28px;max-width:100px;object-fit:contain;vertical-align:middle;">
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= e((string) ($row['name'] ?? '')) ?>
                            <?php if (!empty($row['url'])): ?>
                                <br><a href="<?= e((string) $row['url']) ?>" target="_blank" rel="noopener noreferrer" class="panel-muted" style="font-size:0.85em;">Bağlantı</a>
                            <?php endif; ?>
                        </td>
                        <td><?= (int) ($row['sort_order'] ?? 0) ?></td>
                        <td>
                            <span class="sp-badge <?= !empty($row['is_active']) ? 'is-ok' : 'is-muted' ?>">
                                <?= !empty($row['is_active']) ? 'Aktif' : 'Pasif' ?>
                            </span>
                        </td>
                        <td style="white-space:nowrap;">
                            <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/referanslar?edit=' . (int) $row['id'])) ?>">Düzenle</a>
                            <form method="post" style="display:inline;">
                                <?= auth_csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="logo_id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm"
                                        data-confirm="Bu logoyu silmek istediğinize emin misiniz?"
                                        data-confirm-action="Sil">Sil</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
