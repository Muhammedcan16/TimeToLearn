<?php

declare(strict_types=1);

$flash = '';
$flashType = 'success';
$filter = (string) ($_GET['durum'] ?? 'all');
$dayFilter = trim((string) ($_GET['gun'] ?? ''));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dayFilter)) {
    $dayFilter = '';
}
$showCreate = isset($_GET['yeni']) || (($_POST['action'] ?? '') === 'create');

$statusLabels = support_appointment_status_labels();
$departments = support_appointment_departments();
$cfg = appointments_config();
$meetingTypes = $cfg['meeting_types'] ?? [
    'ogrenci' => 'Öğrenci görüşmesi',
    'veli' => 'Veli görüşmesi',
];
$calendar = support_calendar_payload();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $action = (string) ($_POST['action'] ?? 'status');
        if ($action === 'create') {
            $res = support_appointment_create([
                'name' => (string) ($_POST['name'] ?? ''),
                'email' => (string) ($_POST['email'] ?? ''),
                'phone' => (string) ($_POST['phone'] ?? ''),
                'date' => (string) ($_POST['date'] ?? ''),
                'time' => (string) ($_POST['time'] ?? ''),
                'type' => (string) ($_POST['type'] ?? 'ogrenci'),
                'note' => (string) ($_POST['note'] ?? ''),
                'status' => (string) ($_POST['status'] ?? 'confirmed'),
                'meeting_link' => (string) ($_POST['meeting_link'] ?? ''),
            ]);
            if ($res['ok'] ?? false) {
                $flash = 'Randevu oluşturuldu.';
                $dayFilter = (string) ($_POST['date'] ?? $dayFilter);
                $showCreate = false;
                $calendar = support_calendar_payload();
            } else {
                $flash = (string) ($res['error'] ?? 'Oluşturulamadı.');
                $flashType = 'error';
                $showCreate = true;
            }
        } elseif ($action === 'complete') {
            $res = support_appointment_update_status(
                (string) ($_POST['id'] ?? ''),
                'completed'
            );
            if ($res['ok'] ?? false) {
                $flash = 'Görüşme yapıldı olarak işaretlendi.';
                $calendar = support_calendar_payload();
                $redirectGun = trim((string) ($_POST['redirect_gun'] ?? $dayFilter));
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $redirectGun)) {
                    $dayFilter = $redirectGun;
                }
            } else {
                $flash = (string) ($res['error'] ?? 'Güncellenemedi.');
                $flashType = 'error';
            }
        } else {
            $res = support_appointment_update_status(
                (string) ($_POST['id'] ?? ''),
                (string) ($_POST['status'] ?? '')
            );
            if ($res['ok'] ?? false) {
                $flash = 'Randevu durumu güncellendi.';
                $calendar = support_calendar_payload();
            } else {
                $flash = (string) ($res['error'] ?? 'Güncellenemedi.');
                $flashType = 'error';
            }
        }
    }
}

$appointments = support_appointments_sorted();
$allAppointments = $appointments;

if ($filter !== 'all') {
    $appointments = array_values(array_filter(
        $appointments,
        static fn(array $a): bool => (string) ($a['status'] ?? '') === $filter
    ));
}
if ($dayFilter !== '') {
    $appointments = array_values(array_filter(
        $appointments,
        static fn(array $a): bool => (string) ($a['date'] ?? '') === $dayFilter
    ));
}

$createDefaults = [
    'name' => (string) ($_POST['name'] ?? ''),
    'email' => (string) ($_POST['email'] ?? ''),
    'phone' => (string) ($_POST['phone'] ?? ''),
    'date' => (string) ($_POST['date'] ?? $dayFilter),
    'time' => (string) ($_POST['time'] ?? ''),
    'type' => (string) ($_POST['type'] ?? 'ogrenci'),
    'note' => (string) ($_POST['note'] ?? ''),
    'status' => (string) ($_POST['status'] ?? 'confirmed'),
    'meeting_link' => (string) ($_POST['meeting_link'] ?? ''),
];
?>
<div class="panel-hero">
    <div>
        <h2>Ön görüşme randevuları</h2>
        <p class="panel-muted">Siteden gelen veya panelden verilen randevuları takvim ve listeden yönetin.</p>
    </div>
    <div class="ap-hero-actions">
        <a class="btn btn-primary btn-sm" href="<?= e(support_ops_url('panel/randevular?yeni=1' . ($dayFilter !== '' ? '&gun=' . rawurlencode($dayFilter) : ''))) ?>">Randevu ver</a>
        <a class="btn btn-outline btn-sm" href="<?= e(support_ops_url('panel/musaitlik')) ?>">Müsaitlik</a>
    </div>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType) ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<?php if ($showCreate): ?>
    <article class="panel-card pc-create-card">
        <div class="panel-card-head">
            <h3>Yeni randevu ver</h3>
            <a class="btn btn-ghost btn-sm" href="<?= e(support_ops_url('panel/randevular' . ($dayFilter !== '' ? '?gun=' . rawurlencode($dayFilter) : ''))) ?>">Kapat</a>
        </div>
        <form method="post" class="pc-create-form" id="pc-create-form"
              data-selected-time="<?= e($createDefaults['time']) ?>"
              data-musaitlik-url="<?= e(support_ops_url('panel/musaitlik')) ?>">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <script type="application/json" id="pc-create-slot-data"><?= json_encode([
                'dateSlots' => $calendar['dateSlots'] ?? [],
                'openByDate' => $calendar['openByDate'] ?? [],
                'defaultSlots' => $calendar['defaultSlots'] ?? [],
                'workingDays' => $calendar['workingDays'] ?? [],
                'blockedDates' => $calendar['blockedDates'] ?? [],
                'plannedTimes' => $calendar['plannedTimes'] ?? [],
            ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
            <div class="ap-form-row ap-form-row-inline">
                <div>
                    <label for="create-name">Ad Soyad *</label>
                    <input type="text" id="create-name" name="name" required value="<?= e($createDefaults['name']) ?>">
                </div>
                <div>
                    <label for="create-phone">Telefon *</label>
                    <input type="tel" id="create-phone" name="phone" required value="<?= e($createDefaults['phone']) ?>">
                </div>
            </div>
            <div class="ap-form-row">
                <label for="create-email">E-posta *</label>
                <input type="email" id="create-email" name="email" required value="<?= e($createDefaults['email']) ?>">
            </div>
            <div class="ap-form-row ap-form-row-inline pc-create-datetime">
                <div>
                    <label for="create-date">Tarih *</label>
                    <input type="date" id="create-date" name="date" required value="<?= e($createDefaults['date']) ?>">
                </div>
                <div class="pc-create-time-col">
                    <label for="create-time-trigger">Saat *</label>
                    <input type="hidden" id="create-time" name="time" value="<?= e($createDefaults['time']) ?>">
                    <button type="button"
                            class="pc-time-trigger"
                            id="create-time-trigger"
                            aria-expanded="false"
                            aria-controls="pc-create-slots">
                        <span id="pc-time-trigger-label"><?= $createDefaults['time'] !== '' ? e($createDefaults['time']) : 'Saat seçin' ?></span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                </div>
            </div>
            <div class="ap-form-row pc-create-slots-wrap" id="pc-create-slots-wrap" hidden>
                <p class="panel-muted ap-detail-hint" id="pc-create-slots-hint">Müsait saatlerden birine tıklayın.</p>
                <div class="pc-create-slots" id="pc-create-slots" role="listbox" aria-label="Müsait saatler"></div>
            </div>
            <div class="ap-form-row ap-form-row-inline">
                <div>
                    <label for="create-type">Tür</label>
                    <select id="create-type" name="type">
                        <?php foreach ($meetingTypes as $val => $lab): ?>
                            <option value="<?= e((string) $val) ?>" <?= $createDefaults['type'] === $val ? 'selected' : '' ?>><?= e((string) $lab) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="create-status">Durum</label>
                    <select id="create-status" name="status">
                        <?php foreach ($statusLabels as $val => $lab): ?>
                            <option value="<?= e($val) ?>" <?= $createDefaults['status'] === $val ? 'selected' : '' ?>><?= e($lab) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="ap-form-row">
                <label for="create-link">Toplantı linki (opsiyonel)</label>
                <input type="url" id="create-link" name="meeting_link" placeholder="https://meet.google.com/..." value="<?= e($createDefaults['meeting_link']) ?>">
            </div>
            <div class="ap-form-row">
                <label for="create-note">Not</label>
                <textarea id="create-note" name="note" rows="2"><?= e($createDefaults['note']) ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Randevuyu kaydet</button>
        </form>
    </article>
<?php endif; ?>

<div class="pc-board" id="pc-booking-board"
     data-mode="bookings"
     data-selected="<?= e($dayFilter) ?>"
     data-list-base="<?= e(support_ops_url('panel/randevular')) ?>">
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
            <div class="pc-days" id="pc-days" role="grid" aria-label="Randevu takvimi"></div>
            <div class="pc-legend">
                <span><i class="pc-dot is-pending"></i> Bekleyen</span>
                <span><i class="pc-dot is-confirmed"></i> Onaylı</span>
                <span><i class="pc-dot is-overdue"></i> Süresi geçen</span>
                <span><i class="pc-dot is-open"></i> Müsait slot</span>
            </div>
            <?php if ($dayFilter !== ''): ?>
                <p class="pc-selected-day">
                    Seçili gün: <strong><?= e($dayFilter) ?></strong>
                    <a href="<?= e(support_ops_url('panel/randevular' . ($filter !== 'all' ? '?durum=' . rawurlencode($filter) : ''))) ?>">Filtreyi temizle</a>
                </p>
            <?php endif; ?>
        </article>

        <article class="panel-card pc-day-summary">
            <h3 id="pc-booking-day-title"><?= $dayFilter !== '' ? e($dayFilter) : 'Gün özeti' ?></h3>
            <div id="pc-booking-day-body"<?= $dayFilter !== '' ? ' data-server-rendered="1"' : '' ?>>
                <?php if ($dayFilter === ''): ?>
                    <p class="panel-muted">Takvimden bir güne tıklayarak o günün randevularını listeleyin.</p>
                <?php else: ?>
                    <?php
                    $dayItems = array_values(array_filter(
                        $allAppointments,
                        static fn(array $a): bool => (string) ($a['date'] ?? '') === $dayFilter
                    ));
                    usort($dayItems, static function (array $a, array $b): int {
                        return strcmp((string) ($a['time'] ?? ''), (string) ($b['time'] ?? ''));
                    });
                    ?>
                    <?php if ($dayItems === []): ?>
                        <p class="panel-muted">Bu günde randevu yok.</p>
                        <div class="pc-day-actions">
                            <a class="btn btn-primary btn-sm" href="<?= e(support_ops_url('panel/randevular?gun=' . rawurlencode($dayFilter) . '&yeni=1')) ?>">Bu güne randevu ver</a>
                        </div>
                    <?php else: ?>
                        <div class="pc-mini-list">
                            <?php foreach ($dayItems as $item): ?>
                                <?php
                                $itemId = (string) ($item['id'] ?? '');
                                $itemStatus = (string) ($item['status'] ?? 'pending');
                                $isDone = $itemStatus === 'completed';
                                $isOverdue = support_appointment_is_overdue($item);
                                $sourceLabel = (($item['source'] ?? '') === 'panel') ? 'Panel' : 'Site';
                                ?>
                                <div class="pc-mini-item<?= $isDone ? ' is-completed' : '' ?><?= $isOverdue ? ' is-overdue' : '' ?>">
                                    <a class="pc-mini-item-main" href="<?= e(support_ops_url('panel/randevular/' . rawurlencode($itemId))) ?>">
                                        <strong><?= e((string) ($item['time'] ?? '')) ?> · <?= e((string) ($item['name'] ?? '')) ?></strong>
                                        <span>
                                            <?= e($statusLabels[$itemStatus] ?? $itemStatus) ?> · <?= e($sourceLabel) ?>
                                            <?php if ($isOverdue): ?> · <em class="pc-overdue-label">Süresi geçti</em><?php endif; ?>
                                        </span>
                                    </a>
                                    <button type="button"
                                            class="btn btn-outline btn-sm ap-note-btn"
                                            data-ap-note
                                            data-title="<?= e((string) ($item['name'] ?? 'Randevu')) ?>"
                                            data-note="<?= e((string) ($item['internal_note'] ?? '')) ?>">
                                        Bilgi
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="pc-day-actions" style="margin-top:0.75rem">
                            <a class="btn btn-outline btn-sm" href="<?= e(support_ops_url('panel/randevular?gun=' . rawurlencode($dayFilter))) ?>">Listede göster</a>
                            <a class="btn btn-primary btn-sm" href="<?= e(support_ops_url('panel/randevular?gun=' . rawurlencode($dayFilter) . '&yeni=1')) ?>">Randevu ver</a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </article>
    </div>
</div>

<div class="ap-filter-bar">
    <?php
    $baseQuery = $dayFilter !== '' ? ['gun' => $dayFilter] : [];
    $allHref = support_ops_url('panel/randevular' . ($dayFilter !== '' ? '?gun=' . rawurlencode($dayFilter) : ''));
    ?>
    <a class="ap-filter-pill<?= $filter === 'all' ? ' is-active' : '' ?>" href="<?= e($allHref) ?>">Tümü (<?= count($allAppointments) ?>)</a>
    <?php foreach ($statusLabels as $val => $lab): ?>
        <?php
        $count = count(array_filter($allAppointments, static fn(array $a): bool => (string) ($a['status'] ?? '') === $val));
        $q = $baseQuery;
        $q['durum'] = $val;
        $href = support_ops_url('panel/randevular?' . http_build_query($q));
        ?>
        <a class="ap-filter-pill<?= $filter === $val ? ' is-active' : '' ?>" href="<?= e($href) ?>"><?= e($lab) ?> (<?= $count ?>)</a>
    <?php endforeach; ?>
</div>

<div class="panel-card ap-table-wrap pc-list-card">
    <div class="panel-card-head">
        <h3>Randevu listesi<?= $dayFilter !== '' ? ' · ' . e($dayFilter) : '' ?></h3>
        <input type="search" id="pc-booking-search" placeholder="Ad, e-posta, telefon ara…" aria-label="Randevu ara">
    </div>

    <?php if ($appointments === []): ?>
        <p class="panel-muted">Bu filtrede randevu kaydı yok. Siteden gelen veya “Randevu ver” ile eklenen kayıtlar burada görünür.</p>
    <?php else: ?>
        <table class="ap-table" id="pc-booking-table">
            <thead>
                <tr>
                    <th>Tarih</th>
                    <th>Saat</th>
                    <th>Ad Soyad</th>
                    <th>İletişim</th>
                    <th>Kaynak</th>
                    <th>Birim</th>
                    <th>Durum</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointments as $a): ?>
                    <?php
                    $id = (string) ($a['id'] ?? '');
                    $detailUrl = support_ops_url('panel/randevular/' . rawurlencode($id));
                    $source = (string) ($a['source'] ?? 'website');
                    $sourceLabel = $source === 'panel' ? 'Panel' : 'Site';
                    $search = mb_strtolower(implode(' ', [
                        (string) ($a['name'] ?? ''),
                        (string) ($a['email'] ?? ''),
                        (string) ($a['phone'] ?? ''),
                        (string) ($a['date'] ?? ''),
                        (string) ($a['time'] ?? ''),
                    ]), 'UTF-8');
                    $waStatus = support_appointment_whatsapp_status($a);
                    $waSent = !empty($waStatus['sent']);
                    $isDone = ((string) ($a['status'] ?? '')) === 'completed';
                    $isOverdue = support_appointment_is_overdue($a);
                    $rowClass = 'pc-booking-row';
                    if ($isDone) {
                        $rowClass .= ' is-completed';
                    }
                    if ($isOverdue) {
                        $rowClass .= ' is-overdue';
                    }
                    ?>
                    <tr class="<?= e($rowClass) ?>" data-search="<?= e($search) ?>" data-date="<?= e((string) ($a['date'] ?? '')) ?>">
                        <td><?= e((string) ($a['date'] ?? '—')) ?></td>
                        <td><?= e((string) ($a['time'] ?? '—')) ?></td>
                        <td>
                            <a href="<?= e($detailUrl) ?>"><strong><?= e((string) ($a['name'] ?? '')) ?></strong></a>
                            <div class="panel-muted" style="font-size:0.82rem;"><?= e((string) ($a['type_label'] ?? '')) ?></div>
                        </td>
                        <td>
                            <div class="panel-muted"><?= e((string) ($a['phone'] ?? '')) ?></div>
                            <?php if ((string) ($a['phone'] ?? '') !== ''): ?>
                                <div class="ap-wa-status <?= $waSent ? 'is-sent' : 'is-pending' ?>">
                                    <?php if ($waSent): ?>
                                        WhatsApp mesajı gönderildi
                                        <?php if (!empty($waStatus['at'])): ?>
                                            <span class="ap-wa-status-meta"><?= e(date('d.m.Y H:i', strtotime((string) $waStatus['at']))) ?></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        WhatsApp mesajı gönderilmedi
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><span class="panel-badge"><?= e($sourceLabel) ?></span></td>
                        <td><?= e((string) ($a['assigned_unit_label'] ?? ($departments[$a['assigned_unit'] ?? ''] ?? '—'))) ?></td>
                        <td>
                            <span class="panel-badge ap-badge-<?= e((string) ($a['status'] ?? 'pending')) ?>"><?= e($statusLabels[(string) ($a['status'] ?? 'pending')] ?? '') ?></span>
                            <?php if ($isOverdue): ?>
                                <span class="panel-badge ap-badge-overdue">Süresi geçti</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="ap-row-actions">
                                <a class="btn btn-outline btn-sm" href="<?= e($detailUrl) ?>">Detay</a>
                                <button type="button"
                                        class="btn btn-outline btn-sm ap-note-btn"
                                        data-ap-note
                                        data-title="<?= e((string) ($a['name'] ?? 'Randevu')) ?>"
                                        data-note="<?= e((string) ($a['internal_note'] ?? '')) ?>">
                                    Bilgi
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="panel-muted pc-list-empty" id="pc-booking-empty" hidden>Aramaya uygun kayıt yok.</p>
    <?php endif; ?>
</div>
