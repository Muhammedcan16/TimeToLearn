<?php

declare(strict_types=1);

$flash = '';
$flashType = 'success';
$state = support_availability_form_state();
$preview = appointment_availability();
$calendar = support_calendar_payload();
$selectedDate = trim((string) ($_GET['gun'] ?? ''));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
    $selectedDate = '';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $action = (string) ($_POST['action'] ?? 'settings');

        if ($action === 'save_day') {
            $day = trim((string) ($_POST['date'] ?? ''));
            $close = !empty($_POST['close_day']);
            $times = (array) ($_POST['day_times'] ?? []);
            $res = support_availability_save_day($day, $times, $close);
            if ($res['ok'] ?? false) {
                $flash = $close || $times === []
                    ? 'Gün sitede kapandı.'
                    : 'Gün müsaitliği kaydedildi. Sitede görünür.';
                $selectedDate = $day;
            } else {
                $flash = (string) ($res['error'] ?? 'Kaydedilemedi.');
                $flashType = 'error';
                $selectedDate = $day;
            }
        } else {
            $res = support_availability_save([
                'enabled' => !empty($_POST['enabled']),
                'lookahead_days' => (int) ($_POST['lookahead_days'] ?? 21),
                'duration_minutes' => (int) ($_POST['duration_minutes'] ?? 30),
                'working_days' => (array) ($_POST['working_days'] ?? []),
                'slot_times' => (array) ($_POST['slot_times'] ?? []),
                'blocked_dates' => $state['blocked_dates'],
                'date_slots' => $state['date_slots'],
            ]);
            if ($res['ok'] ?? false) {
                $flash = 'Genel müsaitlik ayarları kaydedildi.';
            } else {
                $flash = (string) ($res['error'] ?? 'Kaydedilemedi.');
                $flashType = 'error';
            }
        }

        $state = support_availability_form_state();
        $preview = appointment_availability();
        $calendar = support_calendar_payload();
    }
}

$listDays = [];
foreach ($preview['days'] as $day) {
    $listDays[] = $day;
}
usort($listDays, static fn(array $a, array $b): int => strcmp((string) $a['date'], (string) $b['date']));
?>
<div class="panel-hero">
    <div>
        <h2>Müsaitlik takvimi</h2>
        <p class="panel-muted">Takvimden gün seçip saatleri işaretleyin. Kaydettiğiniz müsaitlik anasayfa ve iletişim takviminde görünür.</p>
    </div>
    <div class="ap-hero-meta">
        <span class="panel-badge<?= !empty($state['enabled']) ? ' ap-badge-ok' : '' ?>"><?= !empty($state['enabled']) ? 'Sitede açık' : 'Sitede kapalı' ?></span>
        <span class="panel-badge"><?= count($listDays) ?> müsait gün</span>
    </div>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType) ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<div class="pc-board" id="pc-avail-board"
     data-mode="availability"
     data-selected="<?= e($selectedDate) ?>">
    <script type="application/json" id="pc-calendar-data"><?= json_encode($calendar, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

    <div class="pc-layout">
        <article class="panel-card pc-calendar-card">
            <div class="pc-cal-head">
                <button type="button" class="pc-nav" id="pc-prev" aria-label="Önceki ay">‹</button>
                <h3 id="pc-month-label">Takvim</h3>
                <button type="button" class="pc-nav" id="pc-next" aria-label="Sonraki ay">›</button>
            </div>
            <div class="pc-weekdays" aria-hidden="true">
                <span>Pzt</span><span>Sal</span><span>Çar</span><span>Per</span><span>Cum</span><span>Cmt</span><span>Paz</span>
            </div>
            <div class="pc-days" id="pc-days" role="grid" aria-label="Müsaitlik takvimi"></div>
            <div class="pc-legend">
                <span><i class="pc-dot is-open"></i> Müsait</span>
                <span><i class="pc-dot is-booked"></i> Randevu var</span>
                <span><i class="pc-dot is-blocked"></i> Kapalı</span>
            </div>
        </article>

        <article class="panel-card pc-day-editor">
            <form method="post" id="pc-day-form">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="save_day">
                <input type="hidden" name="date" id="pc-day-date" value="<?= e($selectedDate) ?>">

                <h3 id="pc-day-title">Bir gün seçin</h3>
                <p class="panel-muted" id="pc-day-hint">Takvimden bir güne tıklayın; sitede gösterilecek saatleri işaretleyin.</p>

                <div class="pc-slot-grid" id="pc-slot-grid" hidden>
                    <?php foreach ($state['all_slot_options'] as $slot): ?>
                        <label class="pc-slot-check">
                            <input type="checkbox" name="day_times[]" value="<?= e($slot) ?>">
                            <span><?= e($slot) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="pc-day-actions" id="pc-day-actions" hidden>
                    <button type="submit" class="btn btn-primary">Müsaitliği kaydet</button>
                    <button type="submit" name="close_day" value="1" class="btn btn-outline"
                            data-confirm="Bu gün sitede kapatılsın mı?"
                            data-confirm-action="Kapat">Günü kapat</button>
                </div>
            </form>
        </article>
    </div>
</div>

<article class="panel-card pc-list-card">
    <div class="panel-card-head">
        <h3>Müsait gün listesi</h3>
        <div class="pc-list-tools">
            <input type="search" id="pc-list-filter" placeholder="Tarih veya gün ara…" aria-label="Liste filtresi">
            <select id="pc-list-month" aria-label="Ay filtresi">
                <option value="">Tüm aylar</option>
            </select>
        </div>
    </div>

    <?php if ($listDays === []): ?>
        <p class="panel-muted">Henüz sitede görünen müsait gün yok. Takvimden gün ve saat seçip kaydedin.</p>
    <?php else: ?>
        <div class="ap-table-wrap">
            <table class="ap-table" id="pc-avail-table">
                <thead>
                    <tr>
                        <th>Gün</th>
                        <th>Tarih</th>
                        <th>Saatler</th>
                        <th>Kaynak</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($listDays as $day): ?>
                        <?php
                        $date = (string) $day['date'];
                        $source = array_key_exists($date, $state['date_slots']) ? 'Takvim seçimi' : 'Haftalık şablon';
                        $monthKey = substr($date, 0, 7);
                        ?>
                        <tr class="pc-list-row"
                            data-date="<?= e($date) ?>"
                            data-month="<?= e($monthKey) ?>"
                            data-search="<?= e(mb_strtolower(($day['weekday'] ?? '') . ' ' . ($day['label'] ?? '') . ' ' . implode(' ', $day['times'] ?? []), 'UTF-8')) ?>">
                            <td><strong><?= e((string) ($day['weekday'] ?? '')) ?></strong></td>
                            <td><?= e((string) ($day['label'] ?? $date)) ?></td>
                            <td>
                                <div class="pc-chip-row">
                                    <?php foreach ($day['times'] as $time): ?>
                                        <span class="pc-chip"><?= e($time) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td><span class="panel-muted"><?= e($source) ?></span></td>
                            <td><a class="btn btn-outline btn-sm" href="<?= e(support_ops_url('panel/musaitlik?gun=' . rawurlencode($date))) ?>">Düzenle</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="panel-muted pc-list-empty" id="pc-list-empty" hidden>Filtreye uygun kayıt yok.</p>
    <?php endif; ?>
</article>

<details class="panel-card pc-settings">
    <summary>Genel ayarlar (haftalık şablon)</summary>
    <form method="post" class="pc-settings-form">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="settings">

        <label class="ap-check-row ap-check-main">
            <input type="checkbox" name="enabled" value="1" <?= !empty($state['enabled']) ? 'checked' : '' ?>>
            <span>Randevu takvimi sitede aktif</span>
        </label>

        <div class="ap-form-row ap-form-row-inline">
            <div>
                <label for="lookahead_days">İleri görünüm (gün)</label>
                <input type="number" name="lookahead_days" id="lookahead_days" min="7" max="90" value="<?= (int) $state['lookahead_days'] ?>">
            </div>
            <div>
                <label for="duration_minutes">Görüşme süresi (dk)</label>
                <input type="number" name="duration_minutes" id="duration_minutes" min="15" max="120" step="15" value="<?= (int) $state['duration_minutes'] ?>">
            </div>
        </div>

        <fieldset class="ap-fieldset">
            <legend>Varsayılan çalışma günleri</legend>
            <p class="panel-muted ap-detail-hint">Takvimde özel gün seçilmemişse bu günler ve saatler kullanılır.</p>
            <div class="ap-check-grid">
                <?php foreach ($state['weekday_labels'] as $num => $label): ?>
                    <label class="ap-check-row">
                        <input type="checkbox" name="working_days[]" value="<?= (int) $num ?>" <?= in_array($num, $state['working_days'], true) ? 'checked' : '' ?>>
                        <span><?= e($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <fieldset class="ap-fieldset">
            <legend>Varsayılan saat dilimleri</legend>
            <div class="ap-check-grid ap-slot-grid">
                <?php foreach ($state['all_slot_options'] as $slot): ?>
                    <label class="ap-check-row">
                        <input type="checkbox" name="slot_times[]" value="<?= e($slot) ?>" <?= in_array($slot, $state['slot_times'], true) ? 'checked' : '' ?>>
                        <span><?= e($slot) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <button type="submit" class="btn btn-primary">Şablon ayarlarını kaydet</button>
    </form>
</details>
