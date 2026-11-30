<?php

$pageTitle = 'Sertifika Doğrulama';
$pageDescription = 'TimeToLearn sertifika seri numarası ile belgenin geçerliliğini kontrol edin.';
$currentPage = 'sertifika-dogrula';

$seri = certificate_normalize_code((string) ($_GET['seri'] ?? $_POST['seri'] ?? ''));
$error = '';

if ($seri !== '') {
    $cert = certificate_by_code($seri);
    if ($cert === null) {
        $error = 'Bu seri numarasına ait sertifika bulunamadı. Numarayı kontrol edip tekrar deneyin.';
    } else {
        $download = isset($_GET['indir']) || isset($_POST['indir']);
        certificate_serve_html($cert, $download);
    }
}
?>
<section class="cv-stage" aria-labelledby="cv-title">
    <div class="cv-stage-bg" aria-hidden="true">
        <span class="cv-orb cv-orb-a"></span>
        <span class="cv-orb cv-orb-b"></span>
        <span class="cv-grid"></span>
    </div>

    <div class="container cv-stage-inner">
        <div class="cv-seal" aria-hidden="true">
            <span class="cv-seal-ring"></span>
            <span class="cv-seal-mark">TTL</span>
        </div>

        <p class="cv-brand"><?= e($config['name']) ?></p>
        <h1 id="cv-title">Sertifika Sorgula</h1>
        <p class="cv-lead">Belgenizdeki seri numarasını girin; geçerliliği anında doğrulayın, görüntüleyin veya indirin.</p>

        <?php if ($error !== ''): ?>
            <div class="cv-alert" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form class="cv-form" method="get" action="<?= e(form_get_action('sertifika-dogrula')) ?>">
            <?= form_route_field('sertifika-dogrula') ?>
            <label class="cv-label" for="seri">Seri numarası</label>
            <div class="cv-field">
                <input id="seri" type="text" name="seri" required
                       placeholder="TTL-2026-XXXXXXXX"
                       value="<?= e($seri) ?>"
                       autocomplete="off"
                       spellcheck="false"
                       aria-describedby="cv-hint">
                <button type="submit" class="btn btn-primary btn-lg cv-submit">Gir</button>
            </div>
            <p id="cv-hint" class="cv-hint">Seri numarası, sertifikanın ortasındaki mühür altında yer alır.</p>
        </form>

        <ul class="cv-steps">
            <li>
                <strong>1</strong>
                <span>Seri numarasını girin</span>
            </li>
            <li>
                <strong>2</strong>
                <span>Belge açılır</span>
            </li>
            <li>
                <strong>3</strong>
                <span>İndirin veya yazdırın</span>
            </li>
        </ul>
    </div>
</section>
