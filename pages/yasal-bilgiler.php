<?php

declare(strict_types=1);

$pageTitle = 'Yasal Bilgiler';
$pageDescription = '5651 sayılı kanun kapsamında TimeToLearn ticari ve vergi levhası bilgileri.';

$company = $config['company'] ?? [];

?>
<section class="page-hero page-hero-compact">
    <div class="container reveal">
        <h1>Yasal <span class="gradient-text">Bilgiler</span></h1>
        <p>5651 sayılı kanun 3. maddesi gereğince ticari bilgilerimiz</p>
        <button type="button" class="btn btn-primary" id="yasal-bilgiler-open-page" aria-haspopup="dialog" aria-controls="yasal-bilgiler-modal">
            Vergi Levhasını Görüntüle
        </button>
    </div>
</section>

<section class="section legal-section">
    <div class="container legal-doc reveal">
        <p>
            5651 sayılı Kanun’un 3. maddesi uyarınca yer sağlayıcı olarak ticari
            bilgilerimiz sitede erişilebilir durumdadır. Ayrıntılı levha için
            “Vergi Levhasını Görüntüle” butonunu kullanabilirsiniz.
        </p>

        <h2>Yasal Dokümanlar</h2>
        <ul class="legal-link-list">
            <li><a href="<?= url('gizlilik-politikasi') ?>">Gizlilik Politikası</a></li>
            <li><a href="<?= url('kullanim-sartlari') ?>">Kullanım Şartları</a></li>
            <li><a href="<?= url('kvkk-aydinlatma-metni') ?>">KVKK Aydınlatma Metni</a></li>
        </ul>

        <h2>Kısa Özet</h2>
        <ul>
            <li><strong>Marka Ünvanı:</strong> <?= e($company['brand_title'] ?? '') ?></li>
            <li><strong>Sorumlu:</strong> <?= e($company['responsible'] ?? '') ?></li>
            <li><strong>Vergi No:</strong> <?= e($company['tax_no'] ?? '') ?></li>
            <li><strong>Faaliyet:</strong> <?= e($company['activity'] ?? '') ?></li>
        </ul>
    </div>
</section>

<script>
document.getElementById('yasal-bilgiler-open-page')?.addEventListener('click', () => {
    document.getElementById('yasal-bilgiler-open')?.click();
});
</script>
