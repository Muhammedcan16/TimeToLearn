<?php

declare(strict_types=1);

$flash = '';
$flashType = 'success';
$editId = isset($_GET['edit']) && ctype_digit((string) $_GET['edit']) ? (int) $_GET['edit'] : 0;
$editing = $editId > 0 ? admin_coupon_by_id($editId) : null;
$editCourseIds = $editing ? admin_coupon_course_ids((int) $editing['id']) : [];

$form = [
    'code' => (string) ($editing['code'] ?? ''),
    'title' => (string) ($editing['title'] ?? ''),
    'discount_type' => (string) ($editing['discount_type'] ?? 'percent'),
    'discount_value' => (int) ($editing['discount_value'] ?? 10),
    'max_uses' => $editing !== null && $editing['max_uses'] !== null ? (string) (int) $editing['max_uses'] : '',
    'applies_to_all' => $editing === null ? 1 : (int) ($editing['applies_to_all'] ?? 0),
    'course_ids' => $editCourseIds,
    'starts_at' => !empty($editing['starts_at']) ? date('Y-m-d\TH:i', strtotime((string) $editing['starts_at'])) : '',
    'ends_at' => !empty($editing['ends_at']) ? date('Y-m-d\TH:i', strtotime((string) $editing['ends_at'])) : '',
    'is_active' => $editing === null ? 1 : (int) ($editing['is_active'] ?? 0),
    'note' => (string) ($editing['note'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $action = (string) ($_POST['action'] ?? 'save');
        if ($action === 'delete') {
            $res = admin_delete_coupon((int) ($_POST['coupon_id'] ?? 0));
            $flash = $res['ok'] ? 'Kupon silindi.' : ($res['error'] ?? 'Silinemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok'] && $editId === (int) ($_POST['coupon_id'] ?? 0)) {
                panel_redirect(admin_panel_url('panel/kuponlar'));
            }
        } else {
            $payload = [
                'code' => (string) ($_POST['code'] ?? ''),
                'title' => (string) ($_POST['title'] ?? ''),
                'discount_type' => (string) ($_POST['discount_type'] ?? 'percent'),
                'discount_value' => (int) ($_POST['discount_value'] ?? 0),
                'max_uses' => (string) ($_POST['max_uses'] ?? ''),
                'applies_to_all' => !empty($_POST['applies_to_all']) ? 1 : 0,
                'course_ids' => $_POST['course_ids'] ?? [],
                'starts_at' => (string) ($_POST['starts_at'] ?? ''),
                'ends_at' => (string) ($_POST['ends_at'] ?? ''),
                'is_active' => !empty($_POST['is_active']) ? 1 : 0,
                'note' => (string) ($_POST['note'] ?? ''),
            ];
            $form = array_merge($form, [
                'code' => coupon_normalize_code($payload['code']),
                'title' => $payload['title'],
                'discount_type' => $payload['discount_type'],
                'discount_value' => $payload['discount_value'],
                'max_uses' => $payload['max_uses'],
                'applies_to_all' => $payload['applies_to_all'],
                'course_ids' => is_array($payload['course_ids'])
                    ? array_map('intval', $payload['course_ids'])
                    : [],
                'starts_at' => $payload['starts_at'],
                'ends_at' => $payload['ends_at'],
                'is_active' => $payload['is_active'],
                'note' => $payload['note'],
            ]);
            $id = (int) ($_POST['coupon_id'] ?? 0);
            $res = $id > 0 ? admin_update_coupon($id, $payload) : admin_create_coupon($payload);
            if ($res['ok']) {
                panel_redirect(admin_panel_url('panel/kuponlar'));
            }
            $flash = $res['error'] ?? 'Kaydedilemedi.';
            $flashType = 'error';
        }
    }
}

$rows = admin_coupons();
$courses = admin_courses();
$tablesReady = coupons_available();

$activeCount = count(array_filter($rows, static fn(array $r): bool => !empty($r['is_active'])));
$totalReserved = 0;
foreach ($rows as $r) {
    $totalReserved += coupon_usage_reserved((int) ($r['id'] ?? 0));
}
?>
<div class="cp-page">
    <header class="panel-hero cp-hero">
        <div>
            <h2>Kuponlar</h2>
            <p class="panel-muted">İndirim kodu oluşturun; yüzde veya sabit tutar, kullanım limiti ve kurs kapsamı belirleyin.</p>
        </div>
        <div class="ap-hero-actions">
            <span class="panel-badge"><?= count($rows) ?> kupon</span>
            <span class="panel-badge"><?= $activeCount ?> aktif</span>
            <span class="panel-badge"><?= $totalReserved ?> kullanım</span>
            <?php if ($editing): ?>
                <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/kuponlar')) ?>">+ Yeni kupon</a>
            <?php endif; ?>
        </div>
    </header>

    <?php if (!$tablesReady): ?>
        <div class="alert alert-error" style="margin-bottom:1rem;">
            Kupon tabloları bulunamadı. <code>database/migrations/coupons.sql</code> dosyasını çalıştırın.
        </div>
    <?php endif; ?>

    <?php if ($flash !== ''): ?>
        <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
    <?php endif; ?>

    <section class="panel-card panel-form cp-form-card">
        <div class="cp-form-head">
            <div>
                <h3 class="cp-form-title"><?= $editing ? 'Kuponyu düzenle' : 'Yeni kupon oluştur' ?></h3>
                <p class="panel-muted cp-form-lead">
                    <?= $editing
                        ? 'Kod: <code>' . e((string) ($editing['code'] ?? '')) . '</code>'
                        : 'Ödeme sayfasında kullanılacak indirim kodunu tanımlayın.' ?>
                </p>
            </div>
            <?php if ($editing): ?>
                <span class="sp-badge is-warn">Düzenleme</span>
            <?php endif; ?>
        </div>

        <form method="post" id="coupon-form" class="cp-form">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="coupon_id" value="<?= $editing ? (int) $editing['id'] : 0 ?>">

            <div class="cp-section">
                <p class="cp-section-label">Temel bilgi</p>
                <div class="cp-grid cp-grid-2">
                    <div class="form-group cp-code-group">
                        <label for="code">Kupon kodu</label>
                        <div class="cp-code-field">
                            <span class="cp-code-affix" aria-hidden="true">#</span>
                            <input id="code" type="text" name="code" required maxlength="64"
                                   pattern="[A-Za-z0-9_-]{3,64}"
                                   placeholder="YAZ2026"
                                   value="<?= e($form['code']) ?>"
                                   autocomplete="off"
                                   style="text-transform:uppercase;">
                        </div>
                        <p class="cp-hint">Harf, rakam, _ veya - · 3–64 karakter</p>
                    </div>
                    <div class="form-group">
                        <label for="title">Kampanya adı <span class="cp-optional">opsiyonel</span></label>
                        <input id="title" type="text" name="title" maxlength="190"
                               placeholder="Örn. Yaz kampanyası"
                               value="<?= e($form['title']) ?>">
                    </div>
                </div>
            </div>

            <div class="cp-section">
                <p class="cp-section-label">İndirim</p>
                <div class="cp-discount-block">
                    <div class="cp-seg" role="radiogroup" aria-label="İndirim türü">
                        <label class="cp-seg-opt <?= $form['discount_type'] === 'percent' ? 'is-active' : '' ?>">
                            <input type="radio" name="discount_type" value="percent" id="discount_type_percent"
                                   <?= $form['discount_type'] === 'percent' ? 'checked' : '' ?>>
                            <span>Yüzde (%)</span>
                        </label>
                        <label class="cp-seg-opt <?= $form['discount_type'] === 'fixed' ? 'is-active' : '' ?>">
                            <input type="radio" name="discount_type" value="fixed" id="discount_type_fixed"
                                   <?= $form['discount_type'] === 'fixed' ? 'checked' : '' ?>>
                            <span>Sabit tutar (₺)</span>
                        </label>
                    </div>
                    <div class="cp-grid cp-grid-2">
                        <div class="form-group">
                            <label for="discount_value">Miktar</label>
                            <div class="cp-value-field">
                                <input id="discount_value" type="number" name="discount_value" required min="1"
                                       max="<?= $form['discount_type'] === 'percent' ? '100' : '999999' ?>"
                                       value="<?= (int) $form['discount_value'] ?>">
                                <span class="cp-value-suffix" id="discount-suffix"><?= $form['discount_type'] === 'percent' ? '%' : '₺' ?></span>
                            </div>
                            <p class="cp-hint" id="discount-hint">
                                <?= $form['discount_type'] === 'percent' ? '1–100 arası yüzde indirim' : 'Kurs ücretinden düşülecek tutar' ?>
                            </p>
                        </div>
                        <div class="form-group">
                            <label for="max_uses">Kullanım limiti <span class="cp-optional">boş = sınırsız</span></label>
                            <input id="max_uses" type="number" name="max_uses" min="1" placeholder="Örn. 100"
                                   value="<?= e($form['max_uses']) ?>">
                            <p class="cp-hint">Kaç kez kullanılabileceğini sınırlayın</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="cp-section">
                <p class="cp-section-label">Kapsam</p>
                <div class="cp-toggles">
                    <label class="ap-switch cp-toggle">
                        <input type="checkbox" name="applies_to_all" value="1" id="applies_to_all"
                               <?= !empty($form['applies_to_all']) ? 'checked' : '' ?>>
                        <span class="ap-switch-ui" aria-hidden="true"></span>
                        <span class="ap-switch-label">Tüm kurslarda geçerli</span>
                    </label>
                    <label class="ap-switch cp-toggle">
                        <input type="checkbox" name="is_active" value="1" id="is_active"
                               <?= !empty($form['is_active']) ? 'checked' : '' ?>>
                        <span class="ap-switch-ui" aria-hidden="true"></span>
                        <span class="ap-switch-label">Aktif (ödemede kullanılabilir)</span>
                    </label>
                </div>

                <div class="cp-courses" id="coupon-courses-wrap" <?= !empty($form['applies_to_all']) ? 'hidden' : '' ?>>
                    <div class="cp-courses-head">
                        <div>
                            <strong>Kurs seçin</strong>
                            <p class="panel-muted">Kupon yalnızca işaretlenen kurslarda çalışır.</p>
                        </div>
                        <div class="cp-courses-tools">
                            <button type="button" class="btn btn-outline btn-sm" id="cp-select-all">Tümünü seç</button>
                            <button type="button" class="btn btn-outline btn-sm" id="cp-clear-all">Temizle</button>
                        </div>
                    </div>
                    <?php if ($courses === []): ?>
                        <p class="panel-muted">Henüz kurs yok.</p>
                    <?php else: ?>
                        <div class="cp-course-list" role="group" aria-label="Kurs listesi">
                            <?php foreach ($courses as $course): ?>
                                <?php
                                $cid = (int) ($course['id'] ?? 0);
                                $checked = in_array($cid, $form['course_ids'], true);
                                ?>
                                <label class="cp-course-item<?= $checked ? ' is-checked' : '' ?>">
                                    <input type="checkbox" name="course_ids[]" value="<?= $cid ?>"
                                           <?= $checked ? 'checked' : '' ?>>
                                    <span class="cp-course-check" aria-hidden="true"></span>
                                    <span class="cp-course-meta">
                                        <strong><?= e((string) ($course['title'] ?? '')) ?></strong>
                                        <em><?= e((string) ($course['category_name'] ?? 'Kurs')) ?></em>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="cp-section">
                <p class="cp-section-label">Geçerlilik & not</p>
                <div class="cp-grid cp-grid-2">
                    <div class="form-group">
                        <label for="starts_at">Başlangıç <span class="cp-optional">opsiyonel</span></label>
                        <input id="starts_at" type="datetime-local" name="starts_at" value="<?= e($form['starts_at']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="ends_at">Bitiş <span class="cp-optional">opsiyonel</span></label>
                        <input id="ends_at" type="datetime-local" name="ends_at" value="<?= e($form['ends_at']) ?>">
                    </div>
                </div>
                <div class="form-group" style="margin-top:0.85rem;">
                    <label for="note">İç not <span class="cp-optional">opsiyonel</span></label>
                    <textarea id="note" name="note" rows="2" placeholder="Yalnızca yönetim görür"><?= e($form['note']) ?></textarea>
                </div>
            </div>

            <div class="cp-form-actions">
                <button type="submit" class="btn btn-primary" <?= !$tablesReady ? 'disabled' : '' ?>>
                    <?= $editing ? 'Değişiklikleri kaydet' : 'Kupon oluştur' ?>
                </button>
                <?php if ($editing): ?>
                    <a class="btn btn-outline" href="<?= e(admin_panel_url('panel/kuponlar')) ?>">Vazgeç</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="cp-list-block">
        <div class="cp-list-head">
            <h3 class="cp-form-title">Kayıtlı kuponlar</h3>
            <p class="panel-muted"><?= count($rows) ?> kayıt</p>
        </div>

        <?php if ($rows === []): ?>
            <div class="panel-card cp-empty">
                <p class="panel-muted">Henüz kupon yok. Yukarıdan ilk kodunuzu oluşturun.</p>
            </div>
        <?php else: ?>
            <div class="cp-cards">
                <?php foreach ($rows as $row): ?>
                    <?php
                    $reserved = coupon_usage_reserved((int) $row['id']);
                    $max = $row['max_uses'] !== null ? (int) $row['max_uses'] : null;
                    $scope = !empty($row['applies_to_all'])
                        ? 'Tüm kurslar'
                        : ((int) ($row['course_link_count'] ?? 0) . ' kurs');
                    $pct = $max !== null && $max > 0 ? min(100, (int) round($reserved / $max * 100)) : null;
                    $isEditingRow = $editing && (int) $editing['id'] === (int) $row['id'];
                    ?>
                    <article class="panel-card cp-card<?= $isEditingRow ? ' is-editing' : '' ?><?= empty($row['is_active']) ? ' is-inactive' : '' ?>">
                        <div class="cp-card-top">
                            <div class="cp-card-code">
                                <code><?= e((string) ($row['code'] ?? '')) ?></code>
                                <?php if (!empty($row['title'])): ?>
                                    <span><?= e((string) $row['title']) ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="sp-badge <?= !empty($row['is_active']) ? 'is-ok' : 'is-muted' ?>">
                                <?= !empty($row['is_active']) ? 'Aktif' : 'Pasif' ?>
                            </span>
                        </div>
                        <div class="cp-card-stats">
                            <div>
                                <span>İndirim</span>
                                <strong><?= e(coupon_discount_label($row)) ?></strong>
                            </div>
                            <div>
                                <span>Kapsam</span>
                                <strong><?= e($scope) ?></strong>
                            </div>
                            <div>
                                <span>Kullanım</span>
                                <strong><?= (int) $reserved ?><?= $max !== null ? ' / ' . $max : ' / ∞' ?></strong>
                            </div>
                        </div>
                        <?php if ($pct !== null): ?>
                            <div class="cp-usage-bar" aria-hidden="true">
                                <i style="width:<?= $pct ?>%"></i>
                            </div>
                        <?php endif; ?>
                        <div class="cp-card-actions">
                            <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/kuponlar?edit=' . (int) $row['id'])) ?>">Düzenle</a>
                            <form method="post">
                                <?= auth_csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="coupon_id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm"
                                        data-confirm="Bu kuponu silmek istediğinize emin misiniz?"
                                        data-confirm-action="Sil">Sil</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<script>
(function () {
    var all = document.getElementById('applies_to_all');
    var wrap = document.getElementById('coupon-courses-wrap');
    var value = document.getElementById('discount_value');
    var hint = document.getElementById('discount-hint');
    var suffix = document.getElementById('discount-suffix');
    var segs = document.querySelectorAll('.cp-seg-opt');
    var typeRadios = document.querySelectorAll('input[name="discount_type"]');

    function syncCourses() {
        if (!all || !wrap) return;
        if (all.checked) wrap.setAttribute('hidden', '');
        else wrap.removeAttribute('hidden');
    }

    function syncType() {
        var checked = document.querySelector('input[name="discount_type"]:checked');
        var isPercent = !checked || checked.value === 'percent';
        segs.forEach(function (el) {
            var input = el.querySelector('input');
            el.classList.toggle('is-active', !!(input && input.checked));
        });
        if (!value || !hint || !suffix) return;
        if (isPercent) {
            value.max = '100';
            hint.textContent = '1–100 arası yüzde indirim';
            suffix.textContent = '%';
        } else {
            value.removeAttribute('max');
            value.max = '999999';
            hint.textContent = 'Kurs ücretinden düşülecek tutar';
            suffix.textContent = '₺';
        }
    }

    function syncCourseItem(item) {
        var input = item.querySelector('input[type="checkbox"]');
        item.classList.toggle('is-checked', !!(input && input.checked));
    }

    if (all) all.addEventListener('change', syncCourses);
    typeRadios.forEach(function (r) { r.addEventListener('change', syncType); });

    document.querySelectorAll('.cp-course-item').forEach(function (item) {
        var input = item.querySelector('input[type="checkbox"]');
        if (!input) return;
        input.addEventListener('change', function () { syncCourseItem(item); });
        syncCourseItem(item);
    });

    var selectAll = document.getElementById('cp-select-all');
    var clearAll = document.getElementById('cp-clear-all');
    if (selectAll) {
        selectAll.addEventListener('click', function () {
            document.querySelectorAll('.cp-course-item input[type="checkbox"]').forEach(function (cb) {
                cb.checked = true;
                syncCourseItem(cb.closest('.cp-course-item'));
            });
        });
    }
    if (clearAll) {
        clearAll.addEventListener('click', function () {
            document.querySelectorAll('.cp-course-item input[type="checkbox"]').forEach(function (cb) {
                cb.checked = false;
                syncCourseItem(cb.closest('.cp-course-item'));
            });
        });
    }

    syncCourses();
    syncType();
})();
</script>
