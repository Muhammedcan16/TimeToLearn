<?php
/** @var string $authMode login|register|teacher|admin */
$authMode = $authMode ?? 'login';
$isRegister = $authMode === 'register';
$isTeacher = $authMode === 'teacher';
$isAdmin = $authMode === 'admin';

if ($isTeacher) {
    $eyebrow = 'Eğitmen alanı';
    $title = 'Canlı derslerini yönet, öğrencilerini takip et.';
    $lead = 'Sınıf, ödev, sınav ve görüşmeler. Eğitmen paneline buradan gir.';
    $points = ['Canlı sınıf yönetimi', 'Ödev & sınav değerlendirme', 'Öğrenci ilerleme takibi'];
    $tagline = 'Eğitmen Platformu';
} elseif ($isAdmin) {
    $eyebrow = 'Yönetim alanı';
    $title = 'Platformu güvenli şekilde yönet.';
    $lead = 'Kurslar, kullanıcılar ve sistem ayarları yalnızca yetkili erişimle.';
    $points = ['Kullanıcı yönetimi', 'Kurs & içerik kontrolü', 'Güvenli yönetim erişimi'];
    $tagline = 'Yönetim Paneli';
} elseif ($isRegister) {
    $eyebrow = 'Öğrenmeye başla';
    $title = 'Canlı dersler, gerçek projeler, ölçülebilir ilerleme.';
    $lead = 'Hesabını oluştur; eğitmenle görüş, sınıfa gir, sertifikanı kazan.';
    $points = ['Canlı sınıf & kayıt', 'Ödev & sınav', 'Sertifikalı bitirme'];
    $tagline = 'Canlı Eğitim Platformu';
} else {
    $eyebrow = 'Tekrar hoş geldin';
    $title = 'Derslerin, ödevlerin ve sınıfın tek panelde.';
    $lead = 'Kaldığın yerden devam et. Görüşme, sınıf, sınav ve sertifika seni bekliyor.';
    $points = ['Canlı sınıf & kayıt', 'Ödev & sınav', 'Sertifikalı bitirme'];
    $tagline = 'Canlı Eğitim Platformu';
}
?>
<aside class="auth-stage" aria-hidden="true">
    <div class="auth-stage-bg">
        <span class="auth-orb auth-orb-a"></span>
        <span class="auth-orb auth-orb-b"></span>
        <span class="auth-orb auth-orb-c"></span>
        <span class="auth-grid"></span>
    </div>

    <a href="<?= e(url()) ?>" class="auth-stage-brand logo-brand logo-brand-mark-text">
        <img src="<?= e(brand_asset('mark')) ?>" alt="" class="logo-img logo-img-mark" width="44" height="44" decoding="async">
        <span class="auth-stage-brand-text">
            <strong><?= e($config['name']) ?></strong>
            <span><?= e($tagline) ?></span>
        </span>
    </a>

    <div class="auth-stage-copy">
        <p class="auth-stage-eyebrow"><?= e($eyebrow) ?></p>
        <h2 class="auth-stage-title"><?= e($title) ?></h2>
        <p class="auth-stage-lead"><?= e($lead) ?></p>
    </div>

    <div class="auth-stage-scene" id="auth-stage-scene">
        <?php if ($isTeacher || $isAdmin): ?>
            <div class="auth-float auth-float-live">
                <div class="auth-live-bar">
                    <span class="auth-live-dot"></span>
                    <?= $isTeacher ? 'Canlı Sınıf' : 'Sistem' ?>
                </div>
                <div class="auth-live-grid">
                    <div class="auth-avatar auth-avatar-t"><?= $isTeacher ? 'E' : 'A' ?></div>
                    <div class="auth-avatar auth-avatar-s">12</div>
                    <div class="auth-avatar auth-avatar-s is-muted">+</div>
                </div>
                <div class="auth-live-wave">
                    <span></span><span></span><span></span><span></span><span></span>
                </div>
            </div>

            <div class="auth-float auth-float-progress">
                <svg viewBox="0 0 72 72" class="auth-ring" aria-hidden="true">
                    <circle cx="36" cy="36" r="30" class="auth-ring-track"></circle>
                    <circle cx="36" cy="36" r="30" class="auth-ring-value"></circle>
                </svg>
                <div class="auth-ring-label">
                    <strong data-auth-progress><?= $isTeacher ? '8' : '24' ?></strong>
                    <span><?= $isTeacher ? 'Ders' : 'Kurs' ?></span>
                </div>
            </div>

            <div class="auth-float auth-float-chat">
                <?php if ($isTeacher): ?>
                    <div class="auth-chat-bubble is-in">Ödevler kontrol edildi</div>
                    <div class="auth-chat-bubble is-out">Sınav notları yayınlandı</div>
                <?php else: ?>
                    <div class="auth-chat-bubble is-in">Yeni kurs yayınlandı</div>
                    <div class="auth-chat-bubble is-out">Kullanıcılar güncellendi</div>
                <?php endif; ?>
            </div>

            <div class="auth-float auth-float-cert">
                <span class="auth-cert-seal"><?= $isTeacher ? '✎' : '⚙' ?></span>
                <div>
                    <strong><?= $isTeacher ? 'Değerlendirme' : 'Kontrol' ?></strong>
                    <span><?= $isTeacher ? 'Öğrenci takibi' : 'Yönetim merkezi' ?></span>
                </div>
            </div>
        <?php else: ?>
            <div class="auth-float auth-float-live">
                <div class="auth-live-bar">
                    <span class="auth-live-dot"></span>
                    Canlı Ders
                </div>
                <div class="auth-live-grid">
                    <div class="auth-avatar auth-avatar-t">E</div>
                    <div class="auth-avatar auth-avatar-s">Ö</div>
                    <div class="auth-avatar auth-avatar-s is-muted">+</div>
                </div>
                <div class="auth-live-wave">
                    <span></span><span></span><span></span><span></span><span></span>
                </div>
            </div>

            <div class="auth-float auth-float-progress">
                <svg viewBox="0 0 72 72" class="auth-ring" aria-hidden="true">
                    <circle cx="36" cy="36" r="30" class="auth-ring-track"></circle>
                    <circle cx="36" cy="36" r="30" class="auth-ring-value"></circle>
                </svg>
                <div class="auth-ring-label">
                    <strong data-auth-progress>65%</strong>
                    <span>İlerleme</span>
                </div>
            </div>

            <div class="auth-float auth-float-chat">
                <div class="auth-chat-bubble is-in">Ödevini yükledim ✓</div>
                <div class="auth-chat-bubble is-out">Harika, sınava hazırsın</div>
            </div>

            <div class="auth-float auth-float-cert">
                <span class="auth-cert-seal">★</span>
                <div>
                    <strong>Sertifika</strong>
                    <span>Kurs tamamlandı</span>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <ul class="auth-stage-points">
        <?php foreach ($points as $point): ?>
            <li><span></span> <?= e($point) ?></li>
        <?php endforeach; ?>
    </ul>
</aside>
