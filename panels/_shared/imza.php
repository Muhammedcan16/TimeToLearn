<?php

declare(strict_types=1);

$user = auth_user();
$userId = (int) ($user['id'] ?? 0);
$userName = trim((string) ($user['name'] ?? 'İmza'));
$flash = '';
$flashType = 'success';
$role = (string) ($GLOBALS['panelRole'] ?? '');
$roleLabel = $role === 'teacher' ? 'Eğitmen imzası' : 'Yönetici imzası';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $userId > 0) {
    $res = panel_handle_signature_post($userId);
    $flash = (string) ($res['flash'] ?? '');
    $flashType = (string) ($res['flashType'] ?? 'success');
}

$sigUrl = $userId > 0 ? user_signature_url($userId) : '';
$hasSig = $sigUrl !== '';
$columnReady = signature_column_ready();
?>
<header class="sp-sig-hero panel-card">
    <div class="sp-sig-hero-copy">
        <p class="sp-sig-eyebrow"><?= e($roleLabel) ?></p>
        <h2 class="sp-sig-title">Sertifika imzanız</h2>
        <p class="sp-sig-lead">
            İmzanızı buraya çizerek veya dosya yükleyerek kaydedin.
            Onayladığınız sertifikalarda otomatik yer alır.
        </p>
        <ul class="sp-sig-points">
            <li>Şeffaf PNG tercih edilir</li>
            <li>Yatay imza en iyi sonucu verir</li>
            <li>Tek kayıt tüm sertifikalarda kullanılır</li>
        </ul>
    </div>
    <div class="sp-sig-hero-visual" aria-hidden="true">
        <div class="sp-sig-mini-cert">
            <span class="sp-sig-mini-brand">TimeToLearn</span>
            <span class="sp-sig-mini-line"></span>
            <div class="sp-sig-mini-foot">
                <div class="sp-sig-mini-sign">
                    <?php if ($hasSig): ?>
                        <img src="<?= e($sigUrl) ?>?v=<?= time() ?>" alt="">
                    <?php else: ?>
                        <em>imza</em>
                    <?php endif; ?>
                    <strong><?= e(mb_strimwidth($userName, 0, 22, '…')) ?></strong>
                </div>
                <div class="sp-sig-mini-seal">TTL</div>
            </div>
        </div>
    </div>
</header>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<?php if (!$columnReady): ?>
    <div class="alert alert-error" style="margin-bottom:1rem;">
        İmza alanı henüz veritabanında yok. <code>database/migrations/user_signature.sql</code> dosyasını çalıştırın.
    </div>
<?php endif; ?>

<section class="sp-sig-layout">
    <article class="panel-card sp-sig-status <?= $hasSig ? 'is-ready' : 'is-empty' ?>">
        <div class="sp-sig-status-head">
            <div>
                <p class="sp-sig-status-label">Durum</p>
                <h3><?= $hasSig ? 'İmza hazır' : 'İmza bekleniyor' ?></h3>
            </div>
            <span class="sp-badge <?= $hasSig ? 'is-ok' : 'is-warn' ?>">
                <?= $hasSig ? 'Aktif' : 'Eksik' ?>
            </span>
        </div>

        <div class="sp-sig-preview <?= $hasSig ? '' : 'is-empty' ?>">
            <?php if ($hasSig): ?>
                <img src="<?= e($sigUrl) ?>?v=<?= time() ?>" alt="Kayıtlı imzanız" width="360" height="140">
            <?php else: ?>
                <div class="sp-sig-empty-icon" aria-hidden="true"><?= panel_nav_icon('pen') ?></div>
                <span>Henüz kayıtlı imza yok</span>
            <?php endif; ?>
        </div>

        <?php if ($hasSig): ?>
            <p class="panel-muted sp-sig-hint">
                Bu görsel sertifikada <?= e(mb_strtolower($roleLabel)) ?> olarak basılır.
            </p>
            <form method="post" class="sp-sig-status-actions">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn btn-outline btn-sm"
                        data-confirm="İmzanız silinsin mi? Sertifikalarda görünmez."
                        data-confirm-action="Sil">İmzayı sil</button>
            </form>
        <?php else: ?>
            <p class="panel-muted sp-sig-hint">
                Sağdaki sekmeden çizerek veya dosya yükleyerek kaydedin.
            </p>
        <?php endif; ?>
    </article>

    <div class="panel-card sp-sig-workspace">
        <div class="sp-sig-tabs" role="tablist" aria-label="İmza yöntemi">
            <button type="button" class="sp-sig-tab is-active" data-sig-tab="draw" role="tab" aria-selected="true">İmza çiz</button>
            <button type="button" class="sp-sig-tab" data-sig-tab="upload" role="tab" aria-selected="false">Dosya yükle</button>
        </div>

        <div class="sp-sig-pane is-active" data-sig-pane="draw" role="tabpanel">
            <div class="sp-sig-pane-head">
                <div>
                    <h3>Dijital imza alanı</h3>
                    <p class="panel-muted">Mouse veya parmak ile imzanızı atın.</p>
                </div>
                <button type="button" class="btn btn-outline btn-sm" id="sp-sig-clear" <?= $columnReady ? '' : 'disabled' ?>>Temizle</button>
            </div>
            <div class="sp-sig-canvas-wrap">
                <span class="sp-sig-canvas-hint" id="sp-sig-canvas-hint">Buraya imzalayın</span>
                <canvas id="sp-sig-canvas" width="640" height="220" aria-label="İmza alanı"></canvas>
            </div>
            <form method="post" id="sp-sig-draw-form" class="sp-sig-pane-actions">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="save_draw">
                <input type="hidden" name="signature_data" id="sp-sig-data" value="">
                <button type="submit" class="btn btn-primary" id="sp-sig-save-draw" <?= $columnReady ? '' : 'disabled' ?>>Çizimi kaydet</button>
            </form>
        </div>

        <div class="sp-sig-pane" data-sig-pane="upload" role="tabpanel" hidden>
            <div class="sp-sig-pane-head">
                <div>
                    <h3>Görsel yükle</h3>
                    <p class="panel-muted">Şeffaf PNG önerilir · max 2 MB · örn. 600×200</p>
                </div>
            </div>
            <form method="post" enctype="multipart/form-data" class="sp-sig-upload-form" id="sp-sig-upload-form">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="save_upload">
                <label class="sp-sig-drop" for="signature_file">
                    <input type="file" id="signature_file" name="signature_file" accept="image/png,image/jpeg,image/webp" required <?= $columnReady ? '' : 'disabled' ?>>
                    <span class="sp-sig-drop-icon" aria-hidden="true"><?= panel_nav_icon('award') ?></span>
                    <strong>Dosya seç veya sürükle</strong>
                    <span class="panel-muted" id="sp-sig-file-name">PNG, JPG veya WebP</span>
                </label>
                <div class="sp-sig-pane-actions">
                    <button type="submit" class="btn btn-primary" <?= $columnReady ? '' : 'disabled' ?>>Yükle ve kaydet</button>
                </div>
            </form>
        </div>
    </div>
</section>

<script>
(function () {
    const tabs = document.querySelectorAll('[data-sig-tab]');
    const panes = document.querySelectorAll('[data-sig-pane]');
    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const key = tab.getAttribute('data-sig-tab');
            tabs.forEach((t) => {
                const on = t === tab;
                t.classList.toggle('is-active', on);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            panes.forEach((pane) => {
                const on = pane.getAttribute('data-sig-pane') === key;
                pane.classList.toggle('is-active', on);
                pane.hidden = !on;
            });
        });
    });

    const fileInput = document.getElementById('signature_file');
    const fileName = document.getElementById('sp-sig-file-name');
    const drop = document.querySelector('.sp-sig-drop');
    fileInput?.addEventListener('change', () => {
        const name = fileInput.files && fileInput.files[0] ? fileInput.files[0].name : 'PNG, JPG veya WebP';
        if (fileName) fileName.textContent = name;
    });
    if (drop && fileInput) {
        ['dragenter', 'dragover'].forEach((ev) => {
            drop.addEventListener(ev, (e) => {
                e.preventDefault();
                drop.classList.add('is-drag');
            });
        });
        ['dragleave', 'drop'].forEach((ev) => {
            drop.addEventListener(ev, (e) => {
                e.preventDefault();
                drop.classList.remove('is-drag');
            });
        });
        drop.addEventListener('drop', (e) => {
            const files = e.dataTransfer && e.dataTransfer.files;
            if (!files || !files.length) return;
            fileInput.files = files;
            fileInput.dispatchEvent(new Event('change'));
        });
    }

    const canvas = document.getElementById('sp-sig-canvas');
    const hint = document.getElementById('sp-sig-canvas-hint');
    const clearBtn = document.getElementById('sp-sig-clear');
    const form = document.getElementById('sp-sig-draw-form');
    const dataInput = document.getElementById('sp-sig-data');
    if (!canvas || !form || !dataInput) return;

    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    let drawing = false;
    let hasInk = false;
    let lastX = 0;
    let lastY = 0;

    function setHint(visible) {
        if (hint) hint.hidden = !visible;
    }

    function resizeForDpr() {
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        const cssW = canvas.clientWidth || 640;
        const cssH = Math.round(cssW * (220 / 640));
        canvas.style.height = cssH + 'px';
        canvas.width = Math.round(cssW * ratio);
        canvas.height = Math.round(cssH * ratio);
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.strokeStyle = '#0f172a';
        ctx.lineWidth = 2.6;
        hasInk = false;
        setHint(true);
    }

    function pos(e) {
        const rect = canvas.getBoundingClientRect();
        const src = e.touches && e.touches[0] ? e.touches[0] : e;
        return { x: src.clientX - rect.left, y: src.clientY - rect.top };
    }

    function start(e) {
        e.preventDefault();
        drawing = true;
        const p = pos(e);
        lastX = p.x;
        lastY = p.y;
        setHint(false);
    }

    function move(e) {
        if (!drawing) return;
        e.preventDefault();
        const p = pos(e);
        ctx.beginPath();
        ctx.moveTo(lastX, lastY);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
        lastX = p.x;
        lastY = p.y;
        hasInk = true;
    }

    function end() { drawing = false; }

    function clearPad() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        hasInk = false;
        setHint(true);
    }

    canvas.addEventListener('mousedown', start);
    canvas.addEventListener('mousemove', move);
    window.addEventListener('mouseup', end);
    canvas.addEventListener('touchstart', start, { passive: false });
    canvas.addEventListener('touchmove', move, { passive: false });
    canvas.addEventListener('touchend', end);
    clearBtn?.addEventListener('click', clearPad);
    window.addEventListener('resize', resizeForDpr);

    form.addEventListener('submit', (e) => {
        if (!hasInk) {
            e.preventDefault();
            alert('Önce imzanızı çizin.');
            return;
        }
        dataInput.value = canvas.toDataURL('image/png');
    });

    resizeForDpr();
})();
</script>
