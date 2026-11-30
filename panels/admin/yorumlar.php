<?php

declare(strict_types=1);

$flash = '';
$flashType = 'success';
$editId = isset($_GET['edit']) && ctype_digit((string) $_GET['edit']) ? (int) $_GET['edit'] : 0;
$editing = $editId > 0 ? admin_testimonial_by_id($editId) : null;

$form = [
    'name' => (string) ($editing['name'] ?? ''),
    'role' => (string) ($editing['role'] ?? ''),
    'text' => (string) ($editing['text'] ?? ''),
    'initials' => (string) ($editing['initials'] ?? ''),
    'color' => (int) ($editing['color'] ?? 1),
    'rating' => (int) ($editing['rating'] ?? 5),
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
            $res = admin_delete_testimonial((int) ($_POST['testimonial_id'] ?? 0));
            $flash = $res['ok'] ? 'Yorum silindi.' : ($res['error'] ?? 'Silinemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok'] && $editId === (int) ($_POST['testimonial_id'] ?? 0)) {
                panel_redirect(admin_panel_url('panel/yorumlar'));
            }
        } else {
            $payload = [
                'name' => (string) ($_POST['name'] ?? ''),
                'role' => (string) ($_POST['role'] ?? ''),
                'text' => (string) ($_POST['text'] ?? ''),
                'initials' => (string) ($_POST['initials'] ?? ''),
                'color' => (int) ($_POST['color'] ?? 1),
                'rating' => (int) ($_POST['rating'] ?? 5),
                'sort_order' => (int) ($_POST['sort_order'] ?? 0),
                'is_active' => !empty($_POST['is_active']) ? 1 : 0,
            ];
            $form = array_merge($form, $payload);
            $id = (int) ($_POST['testimonial_id'] ?? 0);
            $res = $id > 0
                ? admin_update_testimonial($id, $payload)
                : admin_create_testimonial($payload);
            if ($res['ok']) {
                panel_redirect(admin_panel_url('panel/yorumlar'));
            }
            $flash = $res['error'] ?? 'Kaydedilemedi.';
            $flashType = 'error';
        }
    }
}

$rows = admin_testimonials();
$colorOptions = [
    1 => ['label' => 'Mor', 'bg' => 'linear-gradient(135deg, #8b5cf6, #6366f1)'],
    2 => ['label' => 'Turuncu', 'bg' => 'linear-gradient(135deg, #f59e0b, #ef4444)'],
    3 => ['label' => 'Yeşil', 'bg' => 'linear-gradient(135deg, #10b981, #06b6d4)'],
    4 => ['label' => 'İndigo', 'bg' => 'linear-gradient(135deg, #6366f1, #14b8a6)'],
];
$previewInitials = trim($form['initials']) !== ''
    ? $form['initials']
    : (trim($form['name']) !== '' ? testimonial_make_initials($form['name']) : 'EY');
$previewColor = max(1, min(4, (int) $form['color']));
$previewRating = max(1, min(5, (int) $form['rating']));
?>
<div class="panel-hero" style="margin-bottom:1rem;">
    <div>
        <h2>Yorumlar</h2>
        <p class="panel-muted">Ana sayfadaki “Yüzlerce Öğrenen Bizimle” bölümünü buradan yönetin.</p>
    </div>
    <span class="panel-badge"><?= count($rows) ?> kayıt</span>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card panel-form tp-create-card ap-testimonial-card" style="margin-bottom:1.25rem;">
    <div class="tp-create-head">
        <div>
            <h2 class="tp-create-title"><?= $editing ? 'Yorumu düzenle' : 'Yeni yorum' ?></h2>
            <p class="panel-muted tp-create-lead">İsim ve metin zorunlu. Baş harf boşsa addan üretilir; sağda kart önizlemesi güncellenir.</p>
        </div>
        <span class="tp-create-icon" aria-hidden="true"><?= panel_nav_icon('results') ?></span>
    </div>

    <form method="post" class="tp-create-form ap-testimonial-form" id="ap-testimonial-form">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="testimonial_id" value="<?= $editing ? (int) $editing['id'] : 0 ?>">

        <div class="ap-testimonial-layout">
            <div class="ap-testimonial-fields">
                <div class="tp-create-block">
                    <h3 class="tp-create-block-title">Kişi</h3>
                    <div class="tp-create-grid tp-create-grid--2">
                        <div class="form-group">
                            <label for="name">Ad Soyad</label>
                            <input id="name" type="text" name="name" required value="<?= e($form['name']) ?>"
                                   placeholder="örn. Elif Yılmaz" autocomplete="off" data-preview="name">
                        </div>
                        <div class="form-group">
                            <label for="role">Rol / program</label>
                            <input id="role" type="text" name="role" value="<?= e($form['role']) ?>"
                                   placeholder="örn. Web Geliştirme Öğrencisi" autocomplete="off" data-preview="role">
                        </div>
                        <div class="form-group">
                            <label for="initials">Baş harfler <span class="panel-muted">(isteğe bağlı)</span></label>
                            <input id="initials" type="text" name="initials" maxlength="8" value="<?= e($form['initials']) ?>"
                                   placeholder="Otomatik" autocomplete="off" data-preview="initials">
                        </div>
                        <div class="form-group">
                            <label for="sort_order">Sıra</label>
                            <input id="sort_order" type="number" name="sort_order" value="<?= (int) $form['sort_order'] ?>">
                        </div>
                    </div>
                </div>

                <div class="tp-create-block">
                    <h3 class="tp-create-block-title">Görünüm</h3>
                    <div class="ap-testimonial-look">
                        <fieldset class="ap-testimonial-colors">
                            <legend>Avatar rengi</legend>
                            <div class="ap-testimonial-swatches" role="radiogroup" aria-label="Avatar rengi">
                                <?php foreach ($colorOptions as $val => $meta): ?>
                                    <label class="ap-testimonial-swatch<?= (int) $form['color'] === $val ? ' is-active' : '' ?>" title="<?= e($meta['label']) ?>">
                                        <input type="radio" name="color" value="<?= $val ?>"
                                               <?= (int) $form['color'] === $val ? 'checked' : '' ?> data-preview="color">
                                        <span style="background:<?= e($meta['bg']) ?>"></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>

                        <fieldset class="ap-testimonial-rating">
                            <legend>Yıldız</legend>
                            <div class="ap-testimonial-stars" role="radiogroup" aria-label="Yıldız">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <label class="ap-testimonial-star<?= (int) $form['rating'] === $i ? ' is-active' : '' ?>">
                                        <input type="radio" name="rating" value="<?= $i ?>"
                                               <?= (int) $form['rating'] === $i ? 'checked' : '' ?> data-preview="rating">
                                        <span><?= $i ?>★</span>
                                    </label>
                                <?php endfor; ?>
                            </div>
                        </fieldset>
                    </div>

                    <label class="ap-testimonial-active">
                        <input type="checkbox" name="is_active" value="1" <?= !empty($form['is_active']) ? 'checked' : '' ?>>
                        <span>
                            <strong>Aktif</strong>
                            <em>Ana sayfada göster</em>
                        </span>
                    </label>
                </div>

                <div class="tp-create-block">
                    <h3 class="tp-create-block-title">Yorum metni</h3>
                    <div class="form-group">
                        <label for="text" class="visually-hidden">Yorum</label>
                        <textarea id="text" name="text" rows="5" required
                                  placeholder="Öğrenci geri bildirimi…"
                                  data-preview="text"><?= e($form['text']) ?></textarea>
                    </div>
                </div>
            </div>

            <aside class="ap-testimonial-preview" aria-live="polite">
                <p class="ap-testimonial-preview-label">Önizleme</p>
                <blockquote class="ap-testimonial-preview-card">
                    <div class="ap-testimonial-preview-stars" data-preview-stars><?= e(str_repeat('★', $previewRating)) ?></div>
                    <p data-preview-text><?= trim($form['text']) !== '' ? e('"' . $form['text'] . '"') : '“Yorum metni burada görünecek.”' ?></p>
                    <footer>
                        <div class="ap-testimonial-preview-avatar ap-testimonial-preview-avatar--<?= $previewColor ?>"
                             data-preview-avatar
                             data-color="<?= $previewColor ?>">
                            <span data-preview-initials><?= e($previewInitials) ?></span>
                        </div>
                        <div>
                            <strong data-preview-name><?= trim($form['name']) !== '' ? e($form['name']) : 'Ad Soyad' ?></strong>
                            <span data-preview-role><?= trim($form['role']) !== '' ? e($form['role']) : 'Rol / program' ?></span>
                        </div>
                    </footer>
                </blockquote>
            </aside>
        </div>

        <div class="tp-create-foot">
            <?php if ($editing): ?>
                <a class="btn btn-outline" href="<?= e(admin_panel_url('panel/yorumlar')) ?>">Vazgeç</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary">
                <?= $editing ? 'Kaydet' : 'Yorumu ekle' ?>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
            </button>
        </div>
    </form>
</section>

<script>
(function () {
    const form = document.getElementById('ap-testimonial-form');
    if (!form) return;

    const nameEl = form.querySelector('[data-preview="name"]');
    const roleEl = form.querySelector('[data-preview="role"]');
    const initialsEl = form.querySelector('[data-preview="initials"]');
    const textEl = form.querySelector('[data-preview="text"]');

    function makeInitials(name) {
        const parts = String(name || '').trim().split(/\s+/).filter(Boolean).slice(0, 2);
        const out = parts.map((p) => p.charAt(0)).join('').toLocaleUpperCase('tr');
        return out || '??';
    }

    function sync() {
        const name = nameEl?.value.trim() || '';
        const role = roleEl?.value.trim() || '';
        const initials = initialsEl?.value.trim() || makeInitials(name || 'Elif Yılmaz');
        const text = textEl?.value.trim() || '';
        const color = form.querySelector('input[name="color"]:checked')?.value || '1';
        const rating = parseInt(form.querySelector('input[name="rating"]:checked')?.value || '5', 10);

        form.querySelector('[data-preview-name]').textContent = name || 'Ad Soyad';
        form.querySelector('[data-preview-role]').textContent = role || 'Rol / program';
        form.querySelector('[data-preview-initials]').textContent = initials;
        form.querySelector('[data-preview-text]').textContent = text ? `“${text}”` : '“Yorum metni burada görünecek.”';
        form.querySelector('[data-preview-stars]').textContent = '★'.repeat(Math.max(1, Math.min(5, rating)));

        const avatar = form.querySelector('[data-preview-avatar]');
        if (avatar) {
            avatar.className = `ap-testimonial-preview-avatar ap-testimonial-preview-avatar--${color}`;
            avatar.dataset.color = color;
        }

        form.querySelectorAll('.ap-testimonial-swatch').forEach((el) => {
            el.classList.toggle('is-active', !!el.querySelector('input:checked'));
        });
        form.querySelectorAll('.ap-testimonial-star').forEach((el) => {
            el.classList.toggle('is-active', !!el.querySelector('input:checked'));
        });
    }

    form.addEventListener('input', sync);
    form.addEventListener('change', sync);
    sync();
})();
</script>

<div class="panel-card ap-table-wrap">
    <?php if ($rows === []): ?>
        <p class="panel-muted">Henüz yorum yok. Yukarıdan ekleyin; aktif yorumlar ana sayfada görünür.</p>
    <?php else: ?>
        <table class="ap-table">
            <thead>
                <tr>
                    <th>Kişi</th>
                    <th>Yorum</th>
                    <th>Yıldız</th>
                    <th>Sıra</th>
                    <th>Durum</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php
                    $preview = (string) ($row['text'] ?? '');
                    if (mb_strlen($preview) > 90) {
                        $preview = mb_substr($preview, 0, 90) . '…';
                    }
                    $stars = str_repeat('★', max(1, min(5, (int) ($row['rating'] ?? 5))));
                    ?>
                    <tr>
                        <td>
                            <strong><?= e((string) ($row['name'] ?? '')) ?></strong>
                            <div class="panel-muted" style="font-size:0.82rem;">
                                <?= e((string) ($row['initials'] ?? '')) ?>
                                <?php if (trim((string) ($row['role'] ?? '')) !== ''): ?>
                                    · <?= e((string) $row['role']) ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><?= e($preview) ?></td>
                        <td><?= e($stars) ?></td>
                        <td><?= (int) ($row['sort_order'] ?? 0) ?></td>
                        <td>
                            <span class="sp-badge <?= !empty($row['is_active']) ? 'is-ok' : 'is-muted' ?>">
                                <?= !empty($row['is_active']) ? 'Aktif' : 'Pasif' ?>
                            </span>
                        </td>
                        <td style="white-space:nowrap;">
                            <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/yorumlar?edit=' . (int) $row['id'])) ?>">Düzenle</a>
                            <form method="post" style="display:inline;">
                                <?= auth_csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="testimonial_id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm"
                                        data-confirm="Bu yorumu silmek istediğinize emin misiniz?"
                                        data-confirm-action="Sil">Sil</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
