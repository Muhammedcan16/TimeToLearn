<?php

declare(strict_types=1);

$pageTitle = 'KVKK Aydınlatma Metni';
$pageDescription = 'TimeToLearn KVKK kapsamında kişisel verilerin işlenmesine ilişkin aydınlatma metni.';

?>
<section class="page-hero page-hero-compact">
    <div class="container reveal">
        <h1>KVKK <span class="gradient-text">Aydınlatma Metni</span></h1>
        <p>Son güncelleme: <?= e((string) ($config['legal_updated_at'] ?? '29.09.2026')) ?></p>
        <p>6698 sayılı Kişisel Verilerin Korunması Kanunu kapsamında bilgilendirme</p>
    </div>
</section>

<section class="section legal-section">
    <div class="container legal-doc reveal">
        <p>
            <?= e($config['name']) ?> olarak, 6698 sayılı Kişisel Verilerin Korunması Kanunu
            (“KVKK”) uyarınca veri sorumlusu sıfatıyla kişisel verilerinizi aşağıdaki
            çerçevede işlemekteyiz.
        </p>

        <h2>1. Veri Sorumlusu</h2>
        <p>
            <strong><?= e($config['name']) ?></strong><br>
            E-posta: <a href="mailto:<?= e($config['contact']['email']) ?>"><?= e($config['contact']['email']) ?></a><br>
            Telefon: <?= e($config['contact']['phone']) ?>
        </p>

        <h2>2. İşlenen Kişisel Veriler</h2>
        <ul>
            <li>Kimlik bilgileri (ad, soyad)</li>
            <li>İletişim bilgileri (e-posta, telefon)</li>
            <li>Eğitim ve tercih bilgileri (ilgi alanı, seviye, görüşme notları)</li>
            <li>İşlem güvenliği verileri (IP, oturum, log kayıtları)</li>
        </ul>

        <h2>3. İşleme Amaçları</h2>
        <ul>
            <li>Ön görüşme ve danışmanlık süreçlerinin yürütülmesi</li>
            <li>Eğitim programlarının planlanması ve sunulması</li>
            <li>Kullanıcı hesabı ve destek hizmetlerinin sağlanması</li>
            <li>Yasal yükümlülüklerin yerine getirilmesi</li>
            <li>İletişim taleplerinin yanıtlanması</li>
        </ul>

        <h2>4. Hukuki Sebepler</h2>
        <p>
            Verileriniz; sözleşmenin kurulması/ifası, meşru menfaat, hukuki yükümlülük
            ve açık rızanızın bulunduğu hallerde KVKK’nın 5. ve 6. maddelerine dayalı olarak işlenir.
        </p>

        <h2>5. Aktarım</h2>
        <p>
            Kişisel verileriniz, hizmetin gerektirdiği ölçüde ve KVKK’ya uygun olarak
            hizmet sağlayıcılarla paylaşılabilir; yurt dışına aktarım halinde gerekli
            güvenceler sağlanır.
        </p>

        <h2>6. Saklama Süresi</h2>
        <p>
            Veriler, ilgili mevzuatta öngörülen veya işleme amacının gerektirdiği süre
            boyunca muhafaza edilir; süre sonunda silinir, yok edilir veya anonim hale getirilir.
        </p>

        <h2>7. Haklarınız</h2>
        <p>KVKK’nın 11. maddesi kapsamında:</p>
        <ul>
            <li>Kişisel verilerinizin işlenip işlenmediğini öğrenme</li>
            <li>İşlenmişse buna ilişkin bilgi talep etme</li>
            <li>İşleme amacını ve amaca uygun kullanılıp kullanılmadığını öğrenme</li>
            <li>Yurt içinde/yurt dışında aktarıldığı üçüncü kişileri bilme</li>
            <li>Eksik veya yanlış işlenmişse düzeltilmesini isteme</li>
            <li>KVKK’da öngörülen şartlarda silinmesini veya yok edilmesini isteme</li>
            <li>İşlemeye itiraz etme ve zararın giderilmesini talep etme</li>
        </ul>

        <h2>8. Başvuru</h2>
        <p>
            Taleplerinizi
            <a href="mailto:<?= e($config['contact']['email']) ?>"><?= e($config['contact']['email']) ?></a>
            adresine iletebilir veya
            <a href="<?= url('iletisim') ?>">İletişim</a> sayfasından bize ulaşabilirsiniz.
        </p>
    </div>
</section>
