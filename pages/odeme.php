<?php

declare(strict_types=1);

/** @var array|null $currentCourse */

$course = is_array($currentCourse ?? null) ? $currentCourse : null;
$flash = '';
$flashType = 'success';
$done = false;

$schoolLevels = ['İlkokul', 'Ortaokul', 'Lise', 'Üniversite'];
$gradeOptions = ['Hazırlık', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'];
$provinces = turkey_provinces();

$cardsEnabled = !empty($config['payment']['cards_enabled']);
$paymentMethods = [
    'havale' => 'Havale ile ödeme yapınız',
    'banka_karti' => 'Banka Kartı ile ödeme yapınız',
    'kredi_karti' => 'Kredi Kartı ile ödeme yapınız',
];
$enabledPaymentMethods = $cardsEnabled
    ? $paymentMethods
    : ['havale' => $paymentMethods['havale']];

$studentUser = auth_is('student') ? auth_user() : null;
$bank = is_array($config['bank'] ?? null) ? $config['bank'] : [];

$studentCity = '';
if ($studentUser !== null) {
    user_city_ensure_column();
    try {
        $st = db()->prepare('SELECT city FROM users WHERE id = :id LIMIT 1');
        $st->execute(['id' => (int) ($studentUser['id'] ?? 0)]);
        $studentCity = user_normalize_city((string) ($st->fetchColumn() ?: ''));
    } catch (Throwable $e) {
        $studentCity = '';
    }
}

$form = [
    'name' => (string) ($studentUser['name'] ?? ''),
    'tc' => '',
    'email' => (string) ($studentUser['email'] ?? ''),
    'phone' => '',
    'school_level' => '',
    'department' => '',
    'grade' => '',
    'city' => $studentCity,
    'payment_method' => 'havale',
    'transfer_note' => '',
    'coupon_code' => '',
];

$appliedCoupon = null;
$couponFlash = '';
$couponFlashType = 'success';
$basePrice = 0;
$price = 0;
$discountAmount = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name'] = trim((string) ($_POST['name'] ?? ''));
    $form['tc'] = preg_replace('/\D+/', '', (string) ($_POST['tc'] ?? '')) ?? '';
    $form['email'] = trim((string) ($_POST['email'] ?? ''));
    $form['phone'] = trim((string) ($_POST['phone'] ?? ''));
    $form['school_level'] = trim((string) ($_POST['school_level'] ?? ''));
    $form['department'] = trim((string) ($_POST['department'] ?? ''));
    $form['grade'] = trim((string) ($_POST['grade'] ?? ''));
    $form['city'] = trim((string) ($_POST['city'] ?? ''));
    $form['payment_method'] = trim((string) ($_POST['payment_method'] ?? 'havale'));
    $form['transfer_note'] = trim((string) ($_POST['transfer_note'] ?? ''));
    $form['coupon_code'] = coupon_normalize_code((string) ($_POST['coupon_code'] ?? ''));
    $slug = trim((string) ($_POST['course_slug'] ?? ($course['slug'] ?? '')));
    $course = $slug !== '' ? course_by_slug($slug) : $course;
    $formAction = (string) ($_POST['form_action'] ?? 'pay');
    $isCard = in_array($form['payment_method'], ['banka_karti', 'kredi_karti'], true);
    $isTransfer = $form['payment_method'] === 'havale';

    if ($course !== null) {
        $basePrice = course_price($course);
        $price = $basePrice;
        $cidPreview = 0;
        try {
            $stmt = db()->prepare('SELECT id FROM courses WHERE slug = :slug LIMIT 1');
            $stmt->execute(['slug' => (string) ($course['slug'] ?? '')]);
            $cidPreview = (int) $stmt->fetchColumn();
        } catch (Throwable $e) {
            $cidPreview = 0;
        }
        if ($form['coupon_code'] !== '' && $cidPreview > 0) {
            $appliedCoupon = coupon_apply($form['coupon_code'], $cidPreview, $basePrice);
            if (!empty($appliedCoupon['ok'])) {
                $price = (int) ($appliedCoupon['final_amount'] ?? $basePrice);
                $discountAmount = (int) ($appliedCoupon['discount_amount'] ?? 0);
            } elseif ($formAction === 'apply_coupon') {
                $couponFlash = $appliedCoupon['error'] ?? 'Kupon uygulanamadı.';
                $couponFlashType = 'error';
                $appliedCoupon = null;
            } else {
                $couponFlash = $appliedCoupon['error'] ?? 'Kupon geçersiz.';
                $couponFlashType = 'error';
                $appliedCoupon = null;
                $price = $basePrice;
                $discountAmount = 0;
            }
        }
    }

    if ($formAction === 'apply_coupon' || $formAction === 'clear_coupon') {
        if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
            $flash = 'Oturum doğrulaması başarısız. Lütfen tekrar deneyin.';
            $flashType = 'error';
            $form['coupon_code'] = '';
            $appliedCoupon = null;
            $discountAmount = 0;
            $price = $basePrice;
        } elseif ($formAction === 'clear_coupon') {
            $form['coupon_code'] = '';
            $appliedCoupon = null;
            $discountAmount = 0;
            $price = $basePrice;
            $couponFlash = 'Kupon kaldırıldı.';
            $couponFlashType = 'success';
        } elseif (!empty($appliedCoupon['ok'])) {
            $couponFlash = 'Kupon uygulandı: ' . (string) ($appliedCoupon['label'] ?? '');
            $couponFlashType = 'success';
        }
        // Ödeme validasyonuna girme — sadece kupon önizlemesi
    } elseif (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız. Lütfen tekrar deneyin.';
        $flashType = 'error';
    } elseif ($course === null) {
        $flash = 'Kurs seçilmedi.';
        $flashType = 'error';
    } elseif (!isset($enabledPaymentMethods[$form['payment_method']])) {
        $flash = $cardsEnabled
            ? 'Ödeme seçeneğini seçin.'
            : 'Kart ile ödeme şu an kapalı. Havale / EFT ile devam edin.';
        $flashType = 'error';
        $form['payment_method'] = 'havale';
    } elseif ($form['name'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $flash = 'Ad soyad ve geçerli e-posta gerekli.';
        $flashType = 'error';
    } elseif (strlen($form['tc']) !== 11) {
        $flash = 'T.C. kimlik numarası 11 haneli olmalıdır.';
        $flashType = 'error';
    } elseif ($form['phone'] === '') {
        $flash = 'Telefon numarası gerekli.';
        $flashType = 'error';
    } elseif (!in_array($form['school_level'], $schoolLevels, true)) {
        $flash = 'Okuduğunuz okulu seçin.';
        $flashType = 'error';
    } elseif ($form['department'] === '') {
        $flash = 'Okuduğunuz bölümü girin.';
        $flashType = 'error';
    } elseif (!in_array($form['grade'], $gradeOptions, true)) {
        $flash = 'Sınıf bilgisini seçin.';
        $flashType = 'error';
    } elseif (!in_array($form['city'], $provinces, true)) {
        $flash = 'Yaşadığınız ili seçin.';
        $flashType = 'error';
    } elseif ($form['coupon_code'] !== '' && empty($appliedCoupon['ok'])) {
        $flash = $couponFlash !== '' ? $couponFlash : 'Kupon geçersiz.';
        $flashType = 'error';
    } elseif ($isCard) {
        $flash = 'Kart ile ödeme kapalı. Havale / EFT ile devam edin.';
        $flashType = 'error';
        $form['payment_method'] = 'havale';
    } elseif ($isTransfer && empty($_POST['transfer_confirm'])) {
        $flash = 'Havale bilgisini okuduğunuzu onaylayın.';
        $flashType = 'error';
    } else {
        $cid = 0;
        try {
            $stmt = db()->prepare('SELECT id FROM courses WHERE slug = :slug LIMIT 1');
            $stmt->execute(['slug' => (string) ($course['slug'] ?? '')]);
            $cid = (int) $stmt->fetchColumn();
        } catch (Throwable $e) {
            $cid = 0;
        }

        $payAmount = $basePrice;
        $payDiscount = 0;
        $payCouponId = 0;
        $payCouponCode = '';
        $canPay = true;
        if ($form['coupon_code'] !== '') {
            $recheck = coupon_apply($form['coupon_code'], $cid, $basePrice);
            if (empty($recheck['ok'])) {
                $flash = $recheck['error'] ?? 'Kupon geçersiz.';
                $flashType = 'error';
                $canPay = false;
            } else {
                $payAmount = (int) ($recheck['final_amount'] ?? $basePrice);
                $payDiscount = (int) ($recheck['discount_amount'] ?? 0);
                $payCouponId = (int) ($recheck['coupon_id'] ?? 0);
                $payCouponCode = (string) ($recheck['code'] ?? '');
                $appliedCoupon = $recheck;
                $price = $payAmount;
                $discountAmount = $payDiscount;
            }
        }

        if ($canPay && $cid > 0) {
            $checkout = checkout_create_pending_payment([
                'name' => $form['name'],
                'email' => $form['email'],
                'phone' => $form['phone'],
                'tc' => $form['tc'],
                'city' => $form['city'],
                'course_id' => $cid,
                'amount' => $payAmount,
                'method' => $form['payment_method'],
                'note' => $form['transfer_note'],
                'reference' => 'Havale bildirimi',
                'coupon_id' => $payCouponId,
                'coupon_code' => $payCouponCode,
                'discount_amount' => $payDiscount,
                'original_amount' => $basePrice,
            ]);

            if (!$checkout['ok']) {
                $flash = $checkout['error'] ?? 'Ödeme kaydı oluşturulamadı.';
                $flashType = 'error';
            } else {
                $done = true;
                if (!empty($checkout['duplicate'])) {
                    $flash = 'Bu kurs için zaten bekleyen bir ödeme kaydınız var. Yönetim onayından sonra erişim açılır.';
                } else {
                    $flash = 'Havale bildiriminiz alındı. Yönetim onayından sonra kurs erişiminiz açılır.';
                }
            }
        }
    }
} elseif ($course !== null) {
    $basePrice = course_price($course);
    $price = $basePrice;
}

$pageTitle = $course ? ('Ödeme: ' . $course['title']) : 'Ödeme';
$method = isset($enabledPaymentMethods[$form['payment_method']]) ? $form['payment_method'] : 'havale';
$form['payment_method'] = $method;
$showCard = $cardsEnabled && in_array($method, ['banka_karti', 'kredi_karti'], true);
$showTransfer = $method === 'havale';
$bankName = (string) ($bank['bank_name'] ?? '');
$bankAccount = (string) ($bank['account_name'] ?? ($config['name'] ?? 'TimeToLearn'));
$bankIban = (string) ($bank['iban'] ?? '');
$bankBranch = (string) ($bank['branch'] ?? '');
?>
<section class="pay-stage">
    <div class="container<?= ($course && !$done) ? '' : ' pay-layout' ?>">
        <header class="pay-intro<?= ($course && !$done) ? ' pay-intro-checkout' : '' ?>">
            <p class="pay-eyebrow">Kayıt & ödeme</p>
            <h1><?= $done ? 'Kayıt Tamamlandı' : 'Ödeme' ?></h1>
            <p class="pay-lead">
                <?= $done
                    ? 'Teşekkürler. Kurs erişiminiz kısa süre içinde aktifleşir.'
                    : 'Kurs kaydınızı tamamlamak için bilgilerinizi ve ödeme yönteminizi girin.' ?>
            </p>

            <?php if ($flash !== ''): ?>
                <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
            <?php endif; ?>
        </header>

        <?php if ($done): ?>
            <div class="pay-main-span">
                <div class="pay-success">
                    <p>Ödeme kaydınız muhasebeye iletildi. Onaylandıktan sonra kurs erişiminiz açılır.</p>
                    <div class="pay-success-actions">
                        <?php if (auth_is('student')): ?>
                            <a class="btn btn-primary" href="<?= e(student_panel_url('kurslar')) ?>">Panele git</a>
                        <?php else: ?>
                            <a class="btn btn-primary" href="<?= e(login_url()) ?>">Giriş Yap</a>
                        <?php endif; ?>
                        <a class="btn btn-outline" href="<?= e(url('kurslar')) ?>">Kurslara dön</a>
                    </div>
                </div>
            </div>
        <?php elseif ($course === null): ?>
            <div class="pay-main-span">
                <div class="pay-empty">
                    <p>Ödeme için önce bir program seçin.</p>
                    <a class="btn btn-primary" href="<?= e(url('kurslar')) ?>">Kursları gör</a>
                </div>
            </div>
        <?php else: ?>
            <form class="pay-form pay-layout is-checkout" method="post" action="<?= e(payment_url((string) $course['slug'])) ?>" novalidate id="pay-form" autocomplete="off" data-pay-method="<?= e($method) ?>" data-base-price="<?= (int) $basePrice ?>" data-final-price="<?= (int) $price ?>">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="course_slug" value="<?= e((string) $course['slug']) ?>">
                <input type="hidden" name="form_action" id="pay-form-action" value="pay">

                <fieldset id="pay-contact-fieldset" class="pay-cell-contact">
                    <legend>İletişim bilgileri</legend>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Ad Soyad</label>
                            <input id="name" type="text" name="name" required autocomplete="name" value="<?= e($form['name']) ?>">
                        </div>
                        <div class="form-group">
                            <label for="tc">T.C. Kimlik No</label>
                            <input id="tc" type="text" name="tc" required inputmode="numeric" maxlength="11" pattern="\d{11}" placeholder="11 hane" value="<?= e($form['tc']) ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">E-posta</label>
                            <input id="email" type="email" name="email" required autocomplete="email" value="<?= e($form['email']) ?>">
                        </div>
                        <div class="form-group">
                            <label for="phone">Telefon</label>
                            <input id="phone" type="tel" name="phone" required autocomplete="tel" placeholder="05xx xxx xx xx" value="<?= e($form['phone']) ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="school_level">Okuduğu okul</label>
                            <select id="school_level" name="school_level" required>
                                <option value="">Seçin</option>
                                <?php foreach ($schoolLevels as $level): ?>
                                    <option value="<?= e($level) ?>" <?= $form['school_level'] === $level ? 'selected' : '' ?>><?= e($level) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="department">Okuduğu bölüm</label>
                            <input id="department" type="text" name="department" required placeholder="Örn. Bilgisayar Mühendisliği" value="<?= e($form['department']) ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="grade">Kaçıncı sınıf</label>
                            <select id="grade" name="grade" required>
                                <option value="">Seçin</option>
                                <?php foreach ($gradeOptions as $grade): ?>
                                    <option value="<?= e($grade) ?>" <?= $form['grade'] === $grade ? 'selected' : '' ?>><?= e($grade === 'Hazırlık' ? 'Hazırlık' : $grade . '. sınıf') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="city">Yaşadığı il</label>
                            <select id="city" name="city" required>
                                <option value="">Seçin</option>
                                <?php foreach ($provinces as $province): ?>
                                    <option value="<?= e($province) ?>" <?= $form['city'] === $province ? 'selected' : '' ?>><?= e($province) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </fieldset>

                <aside class="pay-summary-card pay-cell-summary">
                    <p class="pay-summary-kicker">Seçilen program</p>
                    <div class="pay-summary-icon" aria-hidden="true"><?= $course['icon'] ?? '📘' ?></div>
                    <h2><?= e($course['title']) ?></h2>
                    <p class="pay-lead" style="margin:0 0 0.25rem;"><?= e($course['category'] ?? '') ?> · <?= e($course['instructor'] ?? '') ?></p>
                    <ul class="pay-summary-list">
                        <li><span>Süre</span><strong><?= e($course['duration'] ?? '—') ?></strong></li>
                        <li><span>Format</span><strong><?= e($course['format'] ?? 'Canlı grup') ?></strong></li>
                        <li><span>Seviye</span><strong><?= e($course['level'] ?? '—') ?></strong></li>
                        <li><span>Ders</span><strong><?= (int) ($course['lessons'] ?? 0) ?></strong></li>
                    </ul>

                    <div class="pay-summary-total">
                        <?php if ($discountAmount > 0): ?>
                            <div class="pay-summary-lines">
                                <div><span>Kurs ücreti</span><strong><?= e(format_price_try($basePrice)) ?></strong></div>
                                <div class="is-discount"><span>İndirim</span><strong>−<?= e(format_price_try($discountAmount)) ?></strong></div>
                            </div>
                        <?php endif; ?>
                        <span>Toplam</span>
                        <strong id="pay-total-amount"><?= e(format_price_try($price)) ?></strong>
                    </div>
                    <a class="pay-summary-back" href="<?= e(course_url((string) $course['slug'])) ?>">← Kurs detayına dön</a>
                </aside>

                <fieldset class="pay-method-fieldset pay-cell-method" id="pay-method-fieldset">
                    <legend>Ödeme bilgileri</legend>
                    <p class="pay-method-hint"><?= $cardsEnabled ? 'Ödeme seçeneğinizi seçin' : 'Şu an yalnızca havale / EFT ile ödeme alınıyor.' ?></p>
                    <div class="pay-method-list" role="radiogroup" aria-label="Ödeme seçeneği">
                        <?php foreach ($paymentMethods as $value => $label): ?>
                            <?php $methodOff = !isset($enabledPaymentMethods[$value]); ?>
                            <label class="pay-method-option <?= $method === $value ? 'is-active' : '' ?><?= $methodOff ? ' is-disabled' : '' ?>">
                                <input type="radio" name="payment_method" value="<?= e($value) ?>"
                                       <?= $method === $value ? 'checked' : '' ?>
                                       <?= $methodOff ? 'disabled' : 'required' ?>>
                                <span class="pay-method-check" aria-hidden="true"></span>
                                <span class="pay-method-text"><?= e($label) ?></span>
                                <?php if ($methodOff): ?>
                                    <span class="pay-method-soon">Yakında</span>
                                <?php endif; ?>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="pay-panel pay-panel-card" id="pay-panel-card" <?= $showCard ? '' : 'hidden' ?>>
                        <div class="pay-gateway-box">
                            <p class="pay-gateway-title">Kart bilgileri</p>
                            <p class="pay-bank-note" style="margin:0 0 0.85rem;">
                                Kart ile ödeme şu an kapalı.
                            </p>
                            <div class="form-group">
                                <label for="holder_text">Kart üzerindeki ad soyad</label>
                                <input id="holder_text" type="text" name="cc_owner"
                                       autocomplete="cc-name" placeholder="AD SOYAD"
                                       <?= $showCard ? 'required' : '' ?> maxlength="50">
                            </div>
                            <div class="form-group">
                                <label for="acct_ref">Kart numarası</label>
                                <input id="acct_ref" type="text" name="card_number"
                                       inputmode="numeric" autocomplete="cc-number"
                                       placeholder="•••• •••• •••• ••••"
                                       <?= $showCard ? 'required' : '' ?> maxlength="19">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="thru_code">Son kullanma (AA/YY)</label>
                                    <input id="thru_code" type="text" name="expiry"
                                           inputmode="numeric" autocomplete="cc-exp"
                                           placeholder="AA/YY"
                                           <?= $showCard ? 'required' : '' ?> maxlength="5">
                                </div>
                                <div class="form-group">
                                    <label for="chk_val_display">CVV</label>
                                    <input id="chk_val_display" type="text"
                                           inputmode="numeric" autocomplete="cc-csc"
                                           placeholder="•••"
                                           <?= $showCard ? 'required' : '' ?> maxlength="4">
                                    <input type="hidden" name="cvv" id="chk_val" value="">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pay-panel pay-panel-transfer" id="pay-panel-transfer" <?= $showTransfer ? '' : 'hidden' ?>>
                        <div class="pay-bank-box">
                            <p class="pay-bank-title">Havale / EFT bilgileri</p>
                            <ul class="pay-bank-list">
                                <?php if ($bankName !== ''): ?>
                                    <li><span>Banka</span><strong><?= e($bankName) ?></strong></li>
                                <?php endif; ?>
                                <li><span>Hesap adı</span><strong><?= e($bankAccount) ?></strong></li>
                                <?php if ($bankBranch !== ''): ?>
                                    <li><span>Şube</span><strong><?= e($bankBranch) ?></strong></li>
                                <?php endif; ?>
                                <li class="pay-bank-iban">
                                    <span>IBAN</span>
                                    <strong id="pay-iban-value"><?= e($bankIban) ?></strong>
                                    <button type="button" class="btn btn-outline btn-sm" id="pay-iban-copy">Kopyala</button>
                                </li>
                                <li><span>Açıklama</span><strong><?= e((string) ($course['title'] ?? 'Kurs kaydı')) ?> · <?= e($form['name'] !== '' ? $form['name'] : 'Ad Soyad') ?></strong></li>
                            </ul>
                            <p class="pay-bank-note">
                                Tutarı <strong><?= e(format_price_try($price)) ?></strong> olarak gönderin.
                                Dekont onayından sonra kurs erişiminiz açılır.
                            </p>
                            <label class="pay-transfer-confirm">
                                <input type="checkbox" name="transfer_confirm" value="1" <?= $showTransfer ? 'required' : '' ?>>
                                <span>Banka bilgilerini okudum, havale / EFT yapacağım.</span>
                            </label>
                            <div class="form-group" style="margin-top:0.85rem;">
                                <label for="transfer_note">Not (opsiyonel)</label>
                                <textarea id="transfer_note" name="transfer_note" rows="2" placeholder="Dekont no veya ek bilgi"><?= e($form['transfer_note']) ?></textarea>
                            </div>
                        </div>
                    </div>
                </fieldset>

                <div class="pay-card-slot pay-cell-visual" id="pay-visual-slot" data-mode="<?= $showTransfer ? 'transfer' : 'card' ?>">
                    <div class="pay-card-visual" id="pay-card-visual" aria-hidden="true" <?= $showTransfer ? 'hidden' : '' ?>>
                        <div class="pay-card-face pay-card-face-secure">
                            <div class="pay-card-top">
                                <span class="pay-card-chip"></span>
                                <span class="pay-card-brand" id="pay-card-brand">
                                    <?= $method === 'banka_karti' ? 'Banka Kartı' : 'Kredi Kartı' ?>
                                </span>
                            </div>
                            <div class="pay-card-number" id="pay-card-number">•••• •••• •••• ••••</div>
                            <div class="pay-card-bottom">
                                <div>
                                    <span class="pay-card-label">Kart sahibi</span>
                                    <strong id="pay-card-name">AD SOYAD</strong>
                                </div>
                                <div>
                                    <span class="pay-card-label">SKT</span>
                                    <strong id="pay-card-exp">AA/YY</strong>
                                </div>
                                <div>
                                    <span class="pay-card-label">CVV</span>
                                    <strong id="pay-card-cvc">•••</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pay-receipt-visual" id="pay-receipt-visual" aria-hidden="true" <?= $showTransfer ? '' : 'hidden' ?>>
                        <div class="pay-receipt">
                            <div class="pay-receipt-paper">
                                <div class="pay-receipt-head">
                                    <span class="pay-receipt-bank"><?= e($bankName !== '' ? $bankName : $bankAccount) ?></span>
                                    <span class="pay-receipt-type">HAVALE DEKONTU</span>
                                </div>
                                <div class="pay-receipt-rows">
                                    <div><span>Alıcı</span><strong><?= e($bankAccount) ?></strong></div>
                                    <div><span>Tutar</span><strong class="pay-receipt-amount"><?= e(format_price_try($price)) ?></strong></div>
                                    <div><span>Durum</span><strong class="pay-receipt-status">İşleniyor…</strong></div>
                                </div>
                                <div class="pay-receipt-barcode" aria-hidden="true"></div>
                                <div class="pay-receipt-stamp">ONAY</div>
                            </div>
                            <p class="pay-receipt-caption">Dekont önizlemesi</p>
                        </div>
                    </div>
                </div>

                <div class="pay-cell-actions">
                    <p class="pay-note">
                        <?php if ($showCard): ?>
                            «Öde ve kaydol» sonrası yalnızca 3D Secure kodunu girersiniz. Kart numarası saklanmaz.
                        <?php else: ?>
                            Havale sonrası dekont onayıyla kurs erişiminiz açılır.
                        <?php endif; ?>
                    </p>
                    <div class="pay-actions-row">
                        <button type="submit" class="btn btn-primary btn-lg pay-submit" id="pay-submit"
                                data-price-label="<?= e(format_price_try($price)) ?>">
                            <?php if ($showTransfer): ?>
                                Havale bildirimi gönder
                            <?php else: ?>
                                <?= e(format_price_try($price)) ?> öde ve kaydol
                            <?php endif; ?>
                        </button>
                        <div class="pay-coupon pay-coupon-inline">
                            <label class="visually-hidden" for="coupon_code">Kupon kodu</label>
                            <div class="pay-coupon-row">
                                <input id="coupon_code" type="text" name="coupon_code"
                                       value="<?= e($form['coupon_code']) ?>"
                                       placeholder="Kupon kodu"
                                       autocomplete="off" maxlength="64"
                                       style="text-transform:uppercase;"
                                       aria-label="Kupon kodu">
                                <?php if (!empty($appliedCoupon['ok'])): ?>
                                    <button type="submit" name="form_action" value="clear_coupon" class="btn btn-outline pay-coupon-btn" formnovalidate>Kaldır</button>
                                <?php else: ?>
                                    <button type="submit" name="form_action" value="apply_coupon" class="btn btn-outline pay-coupon-btn" formnovalidate>Uygula</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php if ($couponFlash !== ''): ?>
                        <p class="pay-coupon-msg <?= $couponFlashType === 'error' ? 'is-error' : 'is-ok' ?>"><?= e($couponFlash) ?></p>
                    <?php elseif (!empty($appliedCoupon['ok'])): ?>
                        <p class="pay-coupon-msg is-ok"><?= e((string) ($appliedCoupon['label'] ?? 'İndirim uygulandı')) ?></p>
                    <?php endif; ?>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>
