<?php

declare(strict_types=1);

$pageTitle = 'Gizlilik Politikası';
$pageDescription = 'TimeToLearn gizlilik politikası. Kişisel verilerinizin nasıl işlendiğini öğrenin.';

?>
<section class="page-hero page-hero-compact">
    <div class="container reveal">
        <h1>Gizlilik <span class="gradient-text">Politikası</span></h1>
        <p>Son güncelleme: <?= e((string) ($config['legal_updated_at'] ?? '29.09.2026')) ?></p>
    </div>
</section>

<section class="section legal-section">
    <div class="container legal-doc reveal">
        <p>
            Bu Gizlilik Politikası, <?= e($config['name']) ?> (“Platform”) olarak
            web sitemizi ve ilgili hizmetlerimizi kullanırken kişisel verilerinizin
            nasıl toplandığını, işlendiğini ve korunduğunu açıklar.
        </p>

        <h2>1. Toplanan Veriler</h2>
        <p>Hizmetlerimizi sunmak için aşağıdaki verileri toplayabiliriz:</p>
        <ul>
            <li>Kimlik ve iletişim bilgileri (ad soyad, e-posta, telefon)</li>
            <li>Randevu ve başvuru formlarında paylaştığınız bilgiler</li>
            <li>Hesap oluşturma sırasında verdiğiniz kullanıcı bilgileri</li>
            <li>Teknik veriler (IP adresi, tarayıcı türü, oturum bilgileri)</li>
        </ul>

        <h2>2. Verilerin Kullanım Amacı</h2>
        <ul>
            <li>Ön görüşme ve eğitim süreçlerini yürütmek</li>
            <li>Hesap yönetimi ve müşteri desteği sağlamak</li>
            <li>Yasal yükümlülükleri yerine getirmek</li>
            <li>Hizmet kalitesini ve güvenliğini iyileştirmek</li>
        </ul>

        <h2>3. Paylaşım</h2>
        <p>
            Kişisel verileriniz, yasal zorunluluklar veya hizmetin ifası için gerekli
            olduğu durumlar dışında üçüncü taraflarla satılmaz. İş ortaklarımız yalnızca
            hizmetin sunulması kapsamında ve gerekli ölçüde veri işleyebilir.
        </p>

        <h2>4. Saklama Ve Güvenlik</h2>
        <p>
            Verileriniz, işleme amacının gerektirdiği süre boyunca ve yürürlükteki mevzuata
            uygun şekilde saklanır. Yetkisiz erişime karşı makul teknik ve idari tedbirler uygulanır.
        </p>

        <h2>5. Haklarınız</h2>
        <p>
            KVKK kapsamındaki haklarınız için
            <a href="<?= url('kvkk-aydinlatma-metni') ?>">KVKK Aydınlatma Metni</a>
            sayfasını inceleyebilirsiniz.
        </p>

        <h2>6. İletişim</h2>
        <p>
            Gizlilik ile ilgili talepleriniz için:
            <a href="mailto:<?= e($config['contact']['email']) ?>"><?= e($config['contact']['email']) ?></a>
            · <?= e($config['contact']['phone']) ?>
        </p>
    </div>
</section>
