<?php

declare(strict_types=1);

$pageTitle = 'Platform';
$pageDescription = 'TimeToLearn canlı eğitim platformu hakkında bilgi alın.';

?>
<section class="page-hero">
    <div class="container reveal">
        <h1>Canlı Eğitim <span class="gradient-text">Platformu</span></h1>
        <p>Gerçek zamanlı dersler, kayıtlar ve interaktif öğrenme ortamı tek bir yerde.</p>
        <a href="<?= e(platform_url()) ?>" class="btn btn-primary btn-lg" target="_blank" rel="noopener">
            <?= e($config['platform_cta']) ?>
        </a>
    </div>
</section>

<section class="section">
    <div class="container platform-grid">
        <div class="platform-card reveal" data-delay="0">
            <h3>Canlı Dersler</h3>
            <p>Eğitmenlerle anlık etkileşim kurun, sorularınızı hemen sorun.</p>
        </div>
        <div class="platform-card reveal" data-delay="80">
            <h3>Kayıt Arşivi</h3>
            <p>Kaçırdığınız dersleri istediğiniz zaman tekrar izleyin.</p>
        </div>
        <div class="platform-card reveal" data-delay="160">
            <h3>İlerleme Takibi</h3>
            <p>Öğrenme yolculuğunuzu adım adım takip edin.</p>
        </div>
        <div class="platform-card reveal" data-delay="240">
            <h3>Mobil Uyumlu</h3>
            <p>Her cihazdan kesintisiz eğitime erişin.</p>
        </div>
    </div>
</section>

<?php render_template('cta'); ?>
