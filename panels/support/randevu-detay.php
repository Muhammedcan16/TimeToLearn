<?php

declare(strict_types=1);

$appointmentId = (string) ($appointmentId ?? '');
$booking = support_appointment_find($appointmentId);
$flash = '';
$flashType = 'success';
$statusLabels = support_appointment_status_labels();

if ($booking === null) {
    ?>
    <div class="panel-card sp-empty">
        <h3>Randevu bulunamadı</h3>
        <p><a href="<?= e(support_ops_url('panel/randevular')) ?>">Randevu listesine dön</a></p>
    </div>
    <?php
    return;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $action = (string) ($_POST['action'] ?? 'save');

        if ($action === 'save') {
            $participants = [];
            $pIds = (array) ($_POST['participant_user_id'] ?? []);
            $pNames = (array) ($_POST['participant_name'] ?? []);
            $pEmails = (array) ($_POST['participant_email'] ?? []);
            $pPhones = (array) ($_POST['participant_phone'] ?? []);
            $pRoles = (array) ($_POST['participant_role'] ?? []);
            $pRoleLabels = (array) ($_POST['participant_role_label'] ?? []);
            $count = max(count($pIds), count($pNames), count($pEmails), count($pPhones));
            for ($i = 0; $i < $count; $i++) {
                $participants[] = [
                    'user_id' => (int) ($pIds[$i] ?? 0),
                    'name' => trim((string) ($pNames[$i] ?? '')),
                    'email' => trim((string) ($pEmails[$i] ?? '')),
                    'phone' => trim((string) ($pPhones[$i] ?? '')),
                    'role' => trim((string) ($pRoles[$i] ?? '')),
                    'role_label' => trim((string) ($pRoleLabels[$i] ?? '')),
                ];
            }

            $res = support_appointment_update($appointmentId, [
                'status' => (string) ($_POST['status'] ?? 'pending'),
                'assigned_user_id' => (int) ($_POST['assigned_user_id'] ?? 0),
                'meeting_link' => (string) ($_POST['meeting_link'] ?? ''),
                'internal_note' => (string) ($_POST['internal_note'] ?? ''),
                'participants' => $participants,
            ]);
        } elseif ($action === 'save_meeting_link') {
            $res = support_appointment_update($appointmentId, [
                'meeting_link' => (string) ($_POST['meeting_link'] ?? ''),
            ]);
        } elseif ($action === 'log_whatsapp') {
            $target = (string) ($_POST['target'] ?? '');
            $res = support_appointment_update($appointmentId, [
                'log_contact' => [
                    'channel' => 'whatsapp',
                    'target' => $target,
                ],
                'link_sent' => !empty($_POST['mark_link_sent']),
            ]);
        } else {
            $res = ['ok' => false, 'error' => 'Geçersiz işlem.'];
        }

        if ($res['ok'] ?? false) {
            $flash = match ($action) {
                'save' => 'Randevu güncellendi.',
                'save_meeting_link' => 'Toplantı linki kaydedildi.',
                default => 'İletişim kaydı eklendi.',
            };
            $booking = support_appointment_find($appointmentId) ?? $booking;
        } else {
            $flash = (string) ($res['error'] ?? 'Güncellenemedi.');
            $flashType = 'error';
        }
    }
}

$recipients = support_appointment_recipients($booking);
$waBody = support_appointment_message_body($booking, !empty($booking['meeting_link']) ? 'link' : 'confirm');
$participants = is_array($booking['participants'] ?? null) ? $booking['participants'] : [];
$staffDirectory = support_staff_directory();
$contactLog = is_array($booking['contact_log'] ?? null) ? array_reverse($booking['contact_log']) : [];
$waStatus = support_appointment_whatsapp_status($booking);
$waSent = !empty($waStatus['sent']);
$channelLabels = [
    'whatsapp' => 'WhatsApp mesajı',
    'note' => 'Not',
    'email' => 'E-posta',
    'phone' => 'Telefon',
];
$assignedUserId = (int) ($booking['assigned_admin_id'] ?? 0);
$assignedUser = is_array($booking['assigned_user'] ?? null) ? $booking['assigned_user'] : null;
if ($assignedUser === null && $assignedUserId > 0) {
    foreach ($staffDirectory as $person) {
        if ((int) $person['id'] === $assignedUserId) {
            $assignedUser = $person;
            break;
        }
    }
}

$waMeta = [
    'date' => (string) ($booking['date'] ?? ''),
    'time' => (string) ($booking['time'] ?? ''),
    'type' => (string) ($booking['type_label'] ?? $booking['type'] ?? 'Ön görüşme'),
    'duration' => (int) ($booking['duration'] ?? 30),
    'link' => trim((string) ($booking['meeting_link'] ?? '')),
    'date_label' => '—',
    'time_label' => '',
];
$dateRaw = trim($waMeta['date']);
$timeRaw = trim($waMeta['time']);
if ($dateRaw !== '') {
    try {
        $dt = new DateTimeImmutable($dateRaw . ' ' . ($timeRaw !== '' ? $timeRaw : '00:00'));
        $waMeta['date_label'] = $dt->format('d') . ' ' . tr_month((int) $dt->format('n')) . ' ' . $dt->format('Y') . ' ' . tr_weekday((int) $dt->format('N'));
        if ($timeRaw !== '') {
            $waMeta['time_label'] = substr($timeRaw, 0, 5);
        }
    } catch (Throwable $e) {
        $waMeta['date_label'] = support_appointment_datetime_label($booking);
    }
}
?>
<div class="panel-hero ap-detail-hero">
    <div>
        <a class="panel-back-link" href="<?= e(support_ops_url('panel/randevular')) ?>">← Randevular</a>
        <h2><?= e((string) ($booking['name'] ?? 'Randevu')) ?></h2>
        <p class="panel-muted"><?= e(support_appointment_datetime_label($booking)) ?> · <?= e((string) ($booking['type_label'] ?? '')) ?></p>
    </div>
    <div class="ap-detail-badges">
        <span class="panel-badge ap-badge-<?= e((string) ($booking['status'] ?? 'pending')) ?>"><?= e($statusLabels[(string) ($booking['status'] ?? 'pending')] ?? '') ?></span>
        <?php if ($waSent): ?>
            <span class="panel-badge ap-badge-ok">WhatsApp gönderildi</span>
        <?php else: ?>
            <span class="panel-badge ap-badge-pending">WhatsApp gönderilmedi</span>
        <?php endif; ?>
        <?php if (support_appointment_is_overdue($booking)): ?>
            <span class="panel-badge ap-badge-overdue">Süresi geçti</span>
        <?php endif; ?>
        <?php if (!empty($booking['assigned_unit_label'])): ?>
            <span class="panel-badge ap-badge-unit"><?= e((string) $booking['assigned_unit_label']) ?></span>
        <?php endif; ?>
    </div>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType) ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<div class="panel-grid ap-detail-grid">
    <article class="panel-card">
        <h3>Randevu bilgileri</h3>
        <dl class="ap-detail-list">
            <div><dt>Ad Soyad</dt><dd><?= e((string) ($booking['name'] ?? '')) ?></dd></div>
            <div><dt>E-posta</dt><dd><a href="mailto:<?= e((string) ($booking['email'] ?? '')) ?>"><?= e((string) ($booking['email'] ?? '')) ?></a></dd></div>
            <div><dt>Telefon</dt><dd><?= e((string) ($booking['phone'] ?? '')) ?></dd></div>
            <div><dt>Not</dt><dd><?= e((string) ($booking['note'] ?? '—')) ?></dd></div>
            <div><dt>Kaynak</dt><dd><?= e((string) ($booking['source'] ?? 'website')) ?></dd></div>
            <div><dt>Oluşturulma</dt><dd><?= e((string) ($booking['created_at'] ?? '—')) ?></dd></div>
            <?php if (!empty($booking['link_sent_at'])): ?>
                <div><dt>Link gönderildi</dt><dd><?= e(date('d.m.Y H:i', strtotime((string) $booking['link_sent_at']))) ?></dd></div>
            <?php endif; ?>
            <div>
                <dt>WhatsApp</dt>
                <dd>
                    <?php if ($waSent): ?>
                        Gönderildi
                        <?php if (!empty($waStatus['at'])): ?>
                            · <?= e(date('d.m.Y H:i', strtotime((string) $waStatus['at']))) ?>
                        <?php endif; ?>
                        <?php if (!empty($waStatus['by'])): ?>
                            · <?= e((string) $waStatus['by']) ?>
                        <?php endif; ?>
                    <?php else: ?>
                        Gönderilmedi
                    <?php endif; ?>
                </dd>
            </div>
            <?php if (!empty($booking['handled_by'])): ?>
                <div><dt>Son işlem</dt><dd><?= e((string) $booking['handled_by']) ?></dd></div>
            <?php endif; ?>
        </dl>
    </article>

    <article class="panel-card" id="ap-wa-panel"
             data-wa-date-label="<?= e($waMeta['date_label']) ?>"
             data-wa-time-label="<?= e($waMeta['time_label']) ?>"
             data-wa-type="<?= e($waMeta['type']) ?>"
             data-wa-duration="<?= (int) $waMeta['duration'] ?>">
        <h3>Hızlı iletişim</h3>
        <p class="panel-muted ap-detail-hint">WhatsApp ile müşteriye / katılımcılara mesaj gönderin. Meet veya Toplanalım linki eklenirse mesaja otomatik yazılır.</p>

        <form method="post" class="ap-wa-link-form" id="ap-wa-link-form">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="save_meeting_link">
            <div class="ap-wa-link-head">
                <span class="ap-wa-link-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                </span>
                <div>
                    <label for="wa_meeting_link">Toplantı linki</label>
                    <p>Google Meet veya Toplanalım bağlantısını yapıştırın</p>
                </div>
            </div>
            <div class="ap-wa-link-field">
                <input type="text"
                       name="meeting_link"
                       id="wa_meeting_link"
                       value="<?= e((string) ($booking['meeting_link'] ?? '')) ?>"
                       placeholder="https://meet.google.com/… veya toplanalim.com/…"
                       autocomplete="off"
                       spellcheck="false">
                <button type="submit" class="ap-wa-link-save">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                    Kaydet
                </button>
            </div>
            <p class="ap-wa-link-hint" id="ap-wa-link-hint">
                <?php if (!empty($booking['meeting_link'])): ?>
                    Link mesaja eklenecek. WhatsApp’a tıklamadan önce kaydetmeniz önerilir.
                <?php else: ?>
                    Link yoksa mesajda “Toplantı bağlantısı daha sonra paylaşılacaktır” yazar.
                <?php endif; ?>
            </p>
        </form>

        <div class="ap-contact-actions">
            <?php foreach ($recipients as $r): ?>
                <?php
                $wa = support_whatsapp_url((string) $r['phone'], $waBody);
                $digits = support_normalize_phone_tr((string) $r['phone']);
                ?>
                <div class="ap-contact-card">
                    <div>
                        <strong><?= e((string) $r['name']) ?></strong>
                        <span class="panel-muted"><?= e((string) $r['role']) ?></span>
                    </div>
                    <div class="ap-contact-card-meta">
                        <?php if ($r['phone'] !== ''): ?><span><?= e((string) $r['phone']) ?></span><?php endif; ?>
                    </div>
                    <div class="ap-contact-card-actions">
                        <?php if ($wa !== '' && $digits !== ''): ?>
                            <?php
                            $cardWaSent = false;
                            foreach ($contactLog as $logEntry) {
                                if (!is_array($logEntry)) {
                                    continue;
                                }
                                if ((string) ($logEntry['channel'] ?? '') !== 'whatsapp') {
                                    continue;
                                }
                                $logTarget = support_normalize_phone_tr((string) ($logEntry['target'] ?? ''));
                                if ($logTarget === $digits || $logTarget === '') {
                                    $cardWaSent = true;
                                    break;
                                }
                            }
                            ?>
                            <?php if ($cardWaSent): ?>
                                <span class="ap-wa-card-status is-sent">Gönderildi</span>
                            <?php else: ?>
                                <span class="ap-wa-card-status is-pending">Gönderilmedi</span>
                            <?php endif; ?>
                            <a class="btn btn-outline btn-sm ap-wa-btn"
                               href="<?= e($wa) ?>"
                               target="_blank"
                               rel="noopener"
                               data-wa-phone="<?= e($digits) ?>"
                               data-wa-name="<?= e((string) $r['name']) ?>">WhatsApp</a>
                            <form method="post" class="panel-inline-form">
                                <?= auth_csrf_field() ?>
                                <input type="hidden" name="action" value="log_whatsapp">
                                <input type="hidden" name="target" value="<?= e((string) $r['phone']) ?>">
                                <input type="hidden" name="mark_link_sent" value="<?= !empty($booking['meeting_link']) ? '1' : '0' ?>" class="ap-wa-mark-link">
                                <button type="submit" class="btn btn-ghost btn-sm"><?= $cardWaSent ? 'Tekrar işaretle' : 'WP gönderildi' ?></button>
                            </form>
                        <?php else: ?>
                            <span class="panel-muted">Telefon yok</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </article>
</div>

<form method="post" class="panel-card ap-detail-form">
    <?= auth_csrf_field() ?>
    <input type="hidden" name="action" value="save">

    <div class="panel-grid ap-detail-form-grid">
        <div>
            <h3>Yönetim</h3>
            <div class="ap-form-row">
                <label for="status">Durum</label>
                <select name="status" id="status">
                    <?php foreach ($statusLabels as $val => $lab): ?>
                        <option value="<?= e($val) ?>" <?= (($booking['status'] ?? '') === $val) ? 'selected' : '' ?>><?= e($lab) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ap-form-row">
                <label for="assigned_user_trigger">Birim yönlendirme</label>
                <p class="panel-muted ap-detail-hint" style="margin:0 0 0.45rem;">Görüşmeye kim katılacak? Önce müşteri hizmetleri, sonra öğretmen, en son yönetici listelenir.</p>
                <div class="ap-assignee-picker" id="ap-assignee-picker"<?= $assignedUserId > 0 ? ' data-has-value="1"' : '' ?>>
                    <input type="hidden" name="assigned_user_id" id="assigned_user_id" value="<?= $assignedUserId > 0 ? $assignedUserId : '' ?>">
                    <button type="button" class="ap-assignee-trigger" id="assigned_user_trigger" aria-haspopup="listbox" aria-expanded="false">
                        <span class="ap-assignee-trigger-text" id="ap-assignee-label">
                            <?php if ($assignedUser): ?>
                                <?= e((string) $assignedUser['name']) ?>
                                <em>· <?= e((string) ($assignedUser['role_label'] ?? '')) ?></em>
                            <?php else: ?>
                                — Seçin —
                            <?php endif; ?>
                        </span>
                        <span class="ap-assignee-trigger-caret" aria-hidden="true">▾</span>
                    </button>
                    <div class="ap-assignee-dropdown" id="ap-assignee-dropdown" hidden>
                        <input type="search" id="ap-assignee-search" placeholder="Ad veya rol ara…" aria-label="Kişi ara" autocomplete="off">
                        <div class="ap-assignee-list" id="ap-assignee-list" role="listbox">
                            <button type="button" class="ap-assignee-option is-clear" data-id="" data-name="" data-role-label="" data-search="secimi kaldir">
                                <strong>— Seçimi kaldır —</strong>
                            </button>
                            <?php foreach ($staffDirectory as $person): ?>
                                <button type="button"
                                        class="ap-assignee-option<?= $assignedUserId === (int) $person['id'] ? ' is-selected' : '' ?>"
                                        role="option"
                                        data-id="<?= (int) $person['id'] ?>"
                                        data-name="<?= e($person['name']) ?>"
                                        data-role="<?= e($person['role']) ?>"
                                        data-role-label="<?= e($person['role_label']) ?>"
                                        data-search="<?= e($person['search']) ?>"
                                        <?= $assignedUserId === (int) $person['id'] ? 'aria-selected="true"' : '' ?>>
                                    <span class="ap-assignee-option-main">
                                        <strong><?= e($person['name']) ?></strong>
                                        <span><?= e($person['role_label']) ?><?= $person['phone'] !== '' ? ' · ' . e($person['phone']) : '' ?></span>
                                    </span>
                                    <span class="panel-badge"><?= e($person['role_label']) ?></span>
                                </button>
                            <?php endforeach; ?>
                            <p class="panel-muted ap-assignee-empty" id="ap-assignee-empty" hidden>Sonuç yok.</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="ap-form-row">
                <label for="meeting_link">Toplantı linki</label>
                <input type="text"
                       name="meeting_link"
                       id="meeting_link"
                       value="<?= e((string) ($booking['meeting_link'] ?? '')) ?>"
                       placeholder="https://toplanalim.com/... veya https://meet.google.com/...">
                <p class="panel-muted ap-detail-hint">Toplanalım veya Google Meet linkini buraya yapıştırın. Kaydettikten sonra yukarıdan katılımcılara iletebilirsiniz.</p>
            </div>
            <div class="ap-form-row">
                <label for="internal_note">İç not</label>
                <textarea name="internal_note" id="internal_note" rows="4" placeholder="Sadece destek ekibi görür"><?= e((string) ($booking['internal_note'] ?? '')) ?></textarea>
            </div>
        </div>

        <div>
            <h3>Ek katılımcılar</h3>
            <p class="panel-muted ap-detail-hint">Sistemdeki kişilerden arayıp ekleyin (önce müşteri hizmetleri, sonra öğretmen, en son yönetici). Yeni eklenenlere panel bildirimi gider.</p>

            <div class="ap-selected-participants" id="ap-selected-participants">
                <?php foreach ($participants as $p): ?>
                    <?php if (trim((string) ($p['name'] ?? '')) === '' && trim((string) ($p['email'] ?? '')) === '') { continue; } ?>
                    <div class="ap-selected-chip"
                         data-id="<?= (int) ($p['user_id'] ?? 0) ?>"
                         data-email="<?= e((string) ($p['email'] ?? '')) ?>">
                        <input type="hidden" name="participant_user_id[]" value="<?= (int) ($p['user_id'] ?? 0) ?>">
                        <input type="hidden" name="participant_name[]" value="<?= e((string) ($p['name'] ?? '')) ?>">
                        <input type="hidden" name="participant_email[]" value="<?= e((string) ($p['email'] ?? '')) ?>">
                        <input type="hidden" name="participant_phone[]" value="<?= e((string) ($p['phone'] ?? '')) ?>">
                        <input type="hidden" name="participant_role[]" value="<?= e((string) ($p['role'] ?? '')) ?>">
                        <input type="hidden" name="participant_role_label[]" value="<?= e((string) ($p['role_label'] ?? '')) ?>">
                        <div>
                            <strong><?= e((string) ($p['name'] ?? '')) ?></strong>
                            <span><?= e((string) (($p['role_label'] ?? '') !== '' ? $p['role_label'] : 'Katılımcı')) ?> · <?= e((string) ($p['email'] ?? '')) ?></span>
                        </div>
                        <button type="button" class="ap-chip-remove" aria-label="Kaldır">×</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="panel-muted ap-detail-hint" id="ap-selected-empty" <?= count(array_filter($participants, static fn(array $p): bool => trim((string) ($p['name'] ?? '')) !== '' || trim((string) ($p['email'] ?? '')) !== '')) > 0 ? 'hidden' : '' ?>>Henüz ek katılımcı seçilmedi.</p>

            <div class="ap-assignee-picker ap-participant-picker" id="ap-participant-picker">
                <button type="button" class="ap-assignee-trigger" id="ap-participant-trigger" aria-haspopup="listbox" aria-expanded="false">
                    <span class="ap-assignee-trigger-text">Kişi ara ve ekle…</span>
                    <span class="ap-assignee-trigger-caret" aria-hidden="true">▾</span>
                </button>
                <div class="ap-assignee-dropdown" id="ap-participant-dropdown" hidden>
                    <input type="search" id="ap-staff-search" placeholder="Ad, e-posta veya rol ara…" aria-label="Kişi ara" autocomplete="off">
                    <div class="ap-filter-bar ap-staff-role-filters">
                        <button type="button" class="ap-filter-pill is-active" data-role="">Tümü</button>
                        <button type="button" class="ap-filter-pill" data-role="support">Müşteri Hizmetleri</button>
                        <button type="button" class="ap-filter-pill" data-role="teacher">Öğretmen</button>
                        <button type="button" class="ap-filter-pill" data-role="admin">Yönetici</button>
                    </div>
                    <div class="ap-assignee-list ap-staff-list" id="ap-staff-list" role="listbox" aria-label="Sistem kullanıcıları">
                        <?php if ($staffDirectory === []): ?>
                            <p class="panel-muted">Kayıtlı kullanıcı bulunamadı.</p>
                        <?php else: ?>
                            <?php foreach ($staffDirectory as $person): ?>
                                <button type="button"
                                        class="ap-assignee-option ap-staff-item"
                                        role="option"
                                        data-id="<?= (int) $person['id'] ?>"
                                        data-name="<?= e($person['name']) ?>"
                                        data-email="<?= e($person['email']) ?>"
                                        data-phone="<?= e($person['phone']) ?>"
                                        data-role="<?= e($person['role']) ?>"
                                        data-role-label="<?= e($person['role_label']) ?>"
                                        data-search="<?= e($person['search']) ?>">
                                    <span class="ap-assignee-option-main ap-staff-item-main">
                                        <strong><?= e($person['name']) ?></strong>
                                        <span><?= e($person['role_label']) ?><?= $person['phone'] !== '' ? ' · ' . e($person['phone']) : '' ?></span>
                                    </span>
                                    <span class="panel-badge"><?= e($person['role_label']) ?></span>
                                </button>
                            <?php endforeach; ?>
                            <p class="panel-muted ap-assignee-empty ap-staff-empty" id="ap-staff-empty" hidden>Sonuç yok.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="ap-detail-form-actions">
        <button type="submit" class="btn btn-primary">Kaydet</button>
    </div>
</form>

<article class="panel-card">
    <h3>İletişim geçmişi</h3>
    <?php if ($contactLog === []): ?>
        <p class="panel-muted">Henüz iletişim kaydı yok. WhatsApp yazdıktan sonra “WP gönderildi” ile işaretleyin.</p>
    <?php else: ?>
        <ul class="panel-list ap-contact-log">
            <?php foreach ($contactLog as $entry): ?>
                <?php
                $ch = (string) ($entry['channel'] ?? '');
                $chLabel = $channelLabels[$ch] ?? ($ch !== '' ? $ch : 'Kayıt');
                $atRaw = (string) ($entry['at'] ?? '');
                $atLabel = $atRaw !== '' ? date('d.m.Y H:i', strtotime($atRaw)) : '—';
                ?>
                <li>
                    <strong><?= e($chLabel) ?></strong>
                    <?php if ((string) ($entry['target'] ?? '') !== ''): ?>
                        <span><?= e((string) $entry['target']) ?></span>
                    <?php endif; ?>
                    <span class="panel-muted"><?= e((string) ($entry['by'] ?? '—')) ?> · <?= e($atLabel) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</article>

<script>
(function () {
    const list = document.getElementById('ap-staff-list');
    const selectedWrap = document.getElementById('ap-selected-participants');
    const emptyHint = document.getElementById('ap-selected-empty');
    const searchInput = document.getElementById('ap-staff-search');
    const emptyFilter = document.getElementById('ap-staff-empty');
    const roleBtns = document.querySelectorAll('.ap-staff-role-filters .ap-filter-pill');

    // —— Birim yönlendirme (aranabilir tek seçim)
    const assigneePicker = document.getElementById('ap-assignee-picker');
    const assigneeHidden = document.getElementById('assigned_user_id');
    const assigneeTrigger = document.getElementById('assigned_user_trigger');
    const assigneeLabel = document.getElementById('ap-assignee-label');
    const assigneeDropdown = document.getElementById('ap-assignee-dropdown');
    const assigneeSearch = document.getElementById('ap-assignee-search');
    const assigneeList = document.getElementById('ap-assignee-list');
    const assigneeEmpty = document.getElementById('ap-assignee-empty');

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    if (assigneePicker && assigneeHidden && assigneeTrigger && assigneeDropdown && assigneeList) {
        let open = false;

        function setOpen(next) {
            open = !!next;
            if (open) {
                assigneeDropdown.removeAttribute('hidden');
            } else {
                assigneeDropdown.setAttribute('hidden', '');
            }
            assigneeTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            assigneePicker.classList.toggle('is-open', open);
            if (open) {
                if (assigneeSearch) assigneeSearch.value = '';
                filterAssignee('');
                window.setTimeout(() => assigneeSearch?.focus(), 20);
            }
        }

        function setAssignee(id, name, roleLabel) {
            assigneeHidden.value = id ? String(id) : '';
            assigneePicker.dataset.hasValue = id ? '1' : '';
            if (id && name) {
                assigneeLabel.innerHTML = escapeHtml(name) + ' <em>· ' + escapeHtml(roleLabel || '') + '</em>';
            } else {
                assigneeLabel.textContent = '— Seçin —';
            }
            assigneeList.querySelectorAll('.ap-assignee-option').forEach((opt) => {
                const selected = String(opt.dataset.id || '') === String(id || '');
                opt.classList.toggle('is-selected', selected && id !== '');
                opt.setAttribute('aria-selected', selected && id !== '' ? 'true' : 'false');
            });
            setOpen(false);
        }

        function filterAssignee(q) {
            const needle = String(q || '').trim().toLocaleLowerCase('tr');
            let visible = 0;
            assigneeList.querySelectorAll('.ap-assignee-option').forEach((opt) => {
                if (opt.classList.contains('is-clear')) {
                    opt.hidden = false;
                    return;
                }
                const show = !needle || (opt.dataset.search || '').includes(needle);
                opt.hidden = !show;
                if (show) visible += 1;
            });
            if (assigneeEmpty) assigneeEmpty.hidden = visible > 0;
        }

        assigneeTrigger.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            setOpen(!open);
        });

        assigneeSearch?.addEventListener('input', () => filterAssignee(assigneeSearch.value));

        assigneeList.addEventListener('click', (e) => {
            const opt = e.target.closest('.ap-assignee-option');
            if (!opt) return;
            e.preventDefault();
            e.stopPropagation();
            setAssignee(opt.dataset.id || '', opt.dataset.name || '', opt.dataset.roleLabel || '');
        });

        document.addEventListener('click', (e) => {
            if (!open) return;
            if (assigneePicker.contains(e.target)) return;
            setOpen(false);
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && open) setOpen(false);
        });

        // Sayfa yükünde kapalı kalsın
        setOpen(false);
    }

    if (!list || !selectedWrap) return;

    const participantPicker = document.getElementById('ap-participant-picker');
    const participantTrigger = document.getElementById('ap-participant-trigger');
    const participantDropdown = document.getElementById('ap-participant-dropdown');
    let participantOpen = false;
    let roleFilter = '';

    function setParticipantOpen(next) {
        participantOpen = !!next;
        if (participantDropdown) {
            if (participantOpen) {
                participantDropdown.removeAttribute('hidden');
            } else {
                participantDropdown.setAttribute('hidden', '');
            }
        }
        participantTrigger?.setAttribute('aria-expanded', participantOpen ? 'true' : 'false');
        participantPicker?.classList.toggle('is-open', participantOpen);
        if (participantOpen) {
            if (searchInput) searchInput.value = '';
            roleFilter = '';
            roleBtns.forEach((b) => b.classList.toggle('is-active', (b.dataset.role || '') === ''));
            applyFilters();
            window.setTimeout(() => searchInput?.focus(), 20);
        }
    }

    participantTrigger?.addEventListener('click', (e) => {
        e.preventDefault();
        setParticipantOpen(!participantOpen);
    });

    document.addEventListener('click', (e) => {
        if (!participantOpen || !participantPicker) return;
        if (participantPicker.contains(e.target)) return;
        setParticipantOpen(false);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && participantOpen) setParticipantOpen(false);
    });

    function selectedKeys() {
        return new Set(
            [...selectedWrap.querySelectorAll('.ap-selected-chip')].map((chip) => {
                const id = chip.dataset.id || '0';
                const email = (chip.dataset.email || '').toLowerCase();
                return id !== '0' ? 'id:' + id : 'email:' + email;
            })
        );
    }

    function refreshEmpty() {
        const has = selectedWrap.querySelector('.ap-selected-chip');
        if (emptyHint) emptyHint.hidden = Boolean(has);
        markAddedInList();
    }

    function markAddedInList() {
        const keys = selectedKeys();
        list.querySelectorAll('.ap-staff-item').forEach((item) => {
            const id = item.dataset.id || '0';
            const email = (item.dataset.email || '').toLowerCase();
            const key = id !== '0' ? 'id:' + id : 'email:' + email;
            item.classList.toggle('is-added', keys.has(key));
            item.classList.toggle('is-selected', keys.has(key));
            item.disabled = keys.has(key);
        });
    }

    function applyFilters() {
        const q = (searchInput?.value || '').trim().toLocaleLowerCase('tr');
        let visible = 0;
        list.querySelectorAll('.ap-staff-item').forEach((item) => {
            const okRole = !roleFilter || item.dataset.role === roleFilter;
            const okSearch = !q || (item.dataset.search || '').includes(q);
            const show = okRole && okSearch;
            item.hidden = !show;
            if (show) visible += 1;
        });
        if (emptyFilter) emptyFilter.hidden = visible > 0;
    }

    function addPerson(person) {
        const id = String(person.id || '0');
        const email = String(person.email || '').toLowerCase();
        const keys = selectedKeys();
        const key = id !== '0' ? 'id:' + id : 'email:' + email;
        if (keys.has(key)) return;

        const chip = document.createElement('div');
        chip.className = 'ap-selected-chip';
        chip.dataset.id = id;
        chip.dataset.email = email;
        chip.innerHTML =
            '<input type="hidden" name="participant_user_id[]" value="' + escapeHtml(id) + '">'
            + '<input type="hidden" name="participant_name[]" value="' + escapeHtml(person.name) + '">'
            + '<input type="hidden" name="participant_email[]" value="' + escapeHtml(person.email) + '">'
            + '<input type="hidden" name="participant_phone[]" value="' + escapeHtml(person.phone) + '">'
            + '<input type="hidden" name="participant_role[]" value="' + escapeHtml(person.role) + '">'
            + '<input type="hidden" name="participant_role_label[]" value="' + escapeHtml(person.roleLabel) + '">'
            + '<div><strong>' + escapeHtml(person.name) + '</strong>'
            + '<span>' + escapeHtml(person.roleLabel || 'Katılımcı') + ' · ' + escapeHtml(person.email) + '</span></div>'
            + '<button type="button" class="ap-chip-remove" aria-label="Kaldır">×</button>';
        selectedWrap.appendChild(chip);
        refreshEmpty();
        setParticipantOpen(false);
    }

    list.addEventListener('click', (e) => {
        const item = e.target.closest('.ap-staff-item');
        if (!item || item.disabled) return;
        addPerson({
            id: item.dataset.id,
            name: item.dataset.name,
            email: item.dataset.email,
            phone: item.dataset.phone,
            role: item.dataset.role,
            roleLabel: item.dataset.roleLabel,
        });
    });

    selectedWrap.addEventListener('click', (e) => {
        const btn = e.target.closest('.ap-chip-remove');
        if (!btn) return;
        btn.closest('.ap-selected-chip')?.remove();
        refreshEmpty();
    });

    searchInput?.addEventListener('input', applyFilters);
    roleBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            roleBtns.forEach((b) => b.classList.remove('is-active'));
            btn.classList.add('is-active');
            roleFilter = btn.dataset.role || '';
            applyFilters();
        });
    });

    refreshEmpty();
    applyFilters();

    // —— WhatsApp mesajı: toplantı linkine göre canlı güncelle
    const waPanel = document.getElementById('ap-wa-panel');
    const waLinkForm = document.getElementById('ap-wa-link-form');
    const waLinkInput = document.getElementById('wa_meeting_link');
    const waLinkHint = document.getElementById('ap-wa-link-hint');
    const formLinkInput = document.getElementById('meeting_link');
    if (waPanel && waLinkInput) {
        const dateLabel = waPanel.dataset.waDateLabel || '—';
        const timeLabel = waPanel.dataset.waTimeLabel || '';
        const typeLabel = waPanel.dataset.waType || 'Ön görüşme';
        const duration = waPanel.dataset.waDuration || '30';

        function buildWaMessage(name, link) {
            const linkText = String(link || '').trim() || 'Toplantı bağlantısı daha sonra paylaşılacaktır';
            const lines = [
                'Merhaba ' + name + ',',
                'TimeToLearn ücretsiz ön görüşmeniz için sizi görüşmemize davet ediyoruz.',
                '',
                dateLabel,
            ];
            if (timeLabel) lines.push(timeLabel);
            lines.push(duration + ' dakika');
            lines.push(typeLabel);
            lines.push('');
            lines.push('Görüşme bağlantısı:');
            lines.push(linkText);
            lines.push('');
            lines.push('Randevu saatinden birkaç dakika önce hazır bulunmanızı rica ederiz.');
            lines.push('Sizi tanımaktan ve eğitim süreciniz hakkında görüşmekten memnuniyet duyacağız.');
            lines.push('');
            lines.push('TimeToLearn Müşteri Hizmetleri');
            return lines.join('\n');
        }

        function syncWaButtons() {
            const link = waLinkInput.value.trim();
            waLinkForm?.classList.toggle('is-filled', link !== '');
            if (waLinkHint) {
                waLinkHint.textContent = link
                    ? 'Link mesaja eklenecek. WhatsApp’a tıklamadan önce kaydetmeniz önerilir.'
                    : 'Link yoksa mesajda “Toplantı bağlantısı daha sonra paylaşılacaktır” yazar.';
            }
            waPanel.querySelectorAll('.ap-wa-btn').forEach((btn) => {
                const phone = btn.dataset.waPhone || '';
                const name = btn.dataset.waName || '';
                if (!phone) return;
                btn.href = 'https://wa.me/' + phone + '?text=' + encodeURIComponent(buildWaMessage(name, link));
            });
            waPanel.querySelectorAll('.ap-wa-mark-link').forEach((inp) => {
                inp.value = link ? '1' : '0';
            });
            if (formLinkInput && formLinkInput !== waLinkInput) {
                formLinkInput.value = waLinkInput.value;
            }
        }

        waLinkInput.addEventListener('input', syncWaButtons);
        waLinkInput.addEventListener('change', syncWaButtons);
        formLinkInput?.addEventListener('input', () => {
            waLinkInput.value = formLinkInput.value;
            syncWaButtons();
        });
        syncWaButtons();
    }
})();
</script>
