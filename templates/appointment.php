<?php

$apptCfg = appointments_config();
if (empty($apptCfg['enabled'])) {
    return;
}

$availability = appointment_availability();
$meetingTypes = $apptCfg['meeting_types'] ?? [];
$duration = (int) ($apptCfg['duration_minutes'] ?? 30);
$isPage = !empty($is_page);
// Eski hide_header kullanımı: sayfa modunda başlık gösterilir
$showHeader = empty($hide_header) || $isPage;

?>
<section class="section appointment-section<?= $isPage ? ' appointment-section-page' : '' ?>" id="on-gorusme">
    <div class="container">
        <?php if ($showHeader): ?>
        <div class="section-header reveal">
            <h2><?= e($apptCfg['title'] ?? 'Ön Görüşme Randevusu') ?></h2>
            <p><?= e($apptCfg['subtitle'] ?? 'Uygun bir gün ve saat seçerek ücretsiz ön görüşme planlayın.') ?></p>
        </div>
        <?php endif; ?>

        <div class="appointment-board reveal"
             id="appointment-board"
             data-api="<?= e(url('api/appointment.php')) ?>"
             data-csrf="<?= e(auth_csrf_token()) ?>"
             data-duration="<?= $duration ?>">

            <div class="appointment-calendar" id="appointment-calendar">
                <div class="appointment-cal-head">
                    <button type="button" class="appointment-nav" id="appt-prev" aria-label="Önceki ay">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
                    </button>
                    <h3 id="appt-month-label">Takvim</h3>
                    <button type="button" class="appointment-nav" id="appt-next" aria-label="Sonraki ay">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                </div>

                <div class="appointment-weekdays" aria-hidden="true">
                    <span>Pzt</span><span>Sal</span><span>Çar</span><span>Per</span><span>Cum</span><span>Cmt</span><span>Paz</span>
                </div>
                <div class="appointment-days" id="appt-days" role="grid" aria-label="Uygun günler"></div>

                <div class="appointment-slots-wrap">
                    <p class="appointment-slots-title" id="appt-slots-title">Önce bir gün seçin</p>
                    <div class="appointment-slots" id="appt-slots" role="listbox" aria-label="Uygun saatler"></div>
                </div>
            </div>

            <form class="appointment-form" id="appointment-form" novalidate>
                <div class="appointment-selected" id="appt-selected" hidden>
                    <span class="appointment-selected-label">Seçilen randevu</span>
                    <strong id="appt-selected-text">—</strong>
                    <span class="appointment-selected-meta"><?= $duration ?> dk · Online / telefon</span>
                </div>

                <input type="hidden" name="date" id="appt-date" value="">
                <input type="hidden" name="time" id="appt-time" value="">

                <div class="form-group">
                    <label for="appt-type">Görüşme türü *</label>
                    <div class="appointment-type-toggle" role="radiogroup" aria-label="Görüşme türü">
                        <?php $firstType = true; foreach ($meetingTypes as $value => $label): ?>
                            <label class="appointment-type-option">
                                <input type="radio" name="type" value="<?= e($value) ?>" <?= $firstType ? 'checked' : '' ?> required>
                                <span><?= e($label) ?></span>
                            </label>
                        <?php $firstType = false; endforeach; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="appt-name">Ad Soyad *</label>
                        <input type="text" id="appt-name" name="name" placeholder="Adınız Soyadınız" required autocomplete="name">
                    </div>
                    <div class="form-group">
                        <label for="appt-phone">Telefon *</label>
                        <input type="tel" id="appt-phone" name="phone" placeholder="05XX XXX XX XX" required autocomplete="tel">
                    </div>
                </div>

                <div class="form-group">
                    <label for="appt-email">E-posta *</label>
                    <input type="email" id="appt-email" name="email" placeholder="ornek@email.com" required autocomplete="email">
                </div>

                <div class="form-group">
                    <label for="appt-note">Not (opsiyonel)</label>
                    <textarea id="appt-note" name="note" rows="3" placeholder="Hedefleriniz veya sormak istedikleriniz..."></textarea>
                </div>

                <div class="alert alert-error" id="appt-error" hidden></div>
                <div class="alert alert-success" id="appt-success" hidden></div>

                <button type="submit" class="btn btn-primary btn-lg appointment-submit" id="appt-submit" disabled>
                    Randevu Planla
                </button>
                <p class="appointment-hint">Randevunuz alındıktan sonra danışmanımız onay için sizinle iletişime geçer.</p>
            </form>
        </div>
    </div>

    <script type="application/json" id="appt-availability-data"><?= json_encode($availability, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</section>
