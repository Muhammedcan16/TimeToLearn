<?php

declare(strict_types=1);

$pageTitle = 'Kullanım Şartları';
$pageDescription = 'TimeToLearn web sitesi ve hizmetleri için kullanım şartları.';

?>
<section class="page-hero page-hero-compact">
    <div class="container reveal">
        <h1>Kullanım <span class="gradient-text">Şartları</span></h1>
        <p>Son güncelleme: <?= e((string) ($config['legal_updated_at'] ?? '29.09.2026')) ?></p>
    </div>
</section>

<section class="section legal-section">
    <div class="container legal-doc reveal">
        <p>
            Bu Kullanım Şartları, <?= e($config['name']) ?> web sitesini ve bağlantılı
            hizmetleri kullanımınızı düzenler. Siteyi kullanarak bu şartları kabul etmiş sayılırsınız.
        </p>

        <h2>1. Hizmetin Kapsamı</h2>
        <p>
            Platform; canlı eğitim programları, eğitmen tanıtımları, ön görüşme randevusu
            ve hesap erişimi gibi bilgilendirme ve kayıt hizmetleri sunar. Eğitim içerikleri
            ve program detayları güncellenebilir.
        </p>

        <h2>2. Kullanıcı Yükümlülükleri</h2>
        <ul>
            <li>Doğru ve güncel bilgi sağlamak</li>
            <li>Hesap güvenliğini korumak</li>
            <li>Yasalara ve üçüncü kişi haklarına saygı göstermek</li>
            <li>Platformu kötüye kullanmamak</li>
        </ul>

        <h2>3. Fikri Mülkiyet</h2>
        <p>
            Sitedeki metin, görsel, marka ve yazılım unsurları <?= e($config['name']) ?>
            veya lisans verenlerine aittir. İzinsiz kopyalama, çoğaltma veya ticari kullanım yasaktır.
        </p>

        <h2>4. Randevu Ve Kayıtlar</h2>
        <p>
            Ön görüşme randevuları talep niteliğindedir; kesin kayıt ve ücretlendirme
            ayrıca bilgilendirilir. Uygunsuz veya eksik başvurularda işlem yapılmayabilir.
        </p>

        <h2>5. Sorumluluk Sınırı</h2>
        <p>
            Platform, kesintisiz ve hatasız çalışma taahhüdü vermez. Dolaylı zararlardan
            yasal olarak izin verilen azami ölçüde sorumluluk kabul edilmez.
        </p>

        <h2>6. Değişiklikler</h2>
        <p>
            Bu şartlar gerektiğinde güncellenebilir. Güncel sürüm bu sayfada yayınlanır.
        </p>

        <h2>7. İletişim</h2>
        <p>
            <a href="mailto:<?= e($config['contact']['email']) ?>"><?= e($config['contact']['email']) ?></a>
            · <?= e($config['contact']['phone']) ?>
            · <a href="<?= url('iletisim') ?>">İletişim sayfası</a>
        </p>
    </div>
</section>
