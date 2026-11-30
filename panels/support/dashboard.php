<?php

declare(strict_types=1);

$stats = support_stats();
$user = auth_user();
$firstName = trim(explode(' ', (string) ($user['name'] ?? 'Destek'))[0] ?: 'Destek');
$recentAppts = array_slice(support_appointments_sorted(), 0, 5);
$recentChats = array_slice(support_chat_conversations((int) ($user['id'] ?? 0)), 0, 5);
$statusLabels = support_appointment_status_labels();

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Günaydın' : ($hour < 18 ? 'İyi günler' : 'İyi akşamlar');
$todayLabel = date('d.m.Y');

$alerts = [];
if ((int) $stats['appointments_pending'] > 0) {
    $alerts[] = [
        'tone' => 'warn',
        'label' => (int) $stats['appointments_pending'] . ' bekleyen randevu',
        'href' => support_ops_url('panel/randevular'),
    ];
}
if ((int) ($stats['appointments_need_link'] ?? 0) > 0) {
    $alerts[] = [
        'tone' => 'info',
        'label' => (int) $stats['appointments_need_link'] . ' görüşme linki eksik',
        'href' => support_ops_url('panel/randevular'),
    ];
}
if ((int) $stats['messages_new'] > 0) {
    $alerts[] = [
        'tone' => 'msg',
        'label' => (int) $stats['messages_new'] . ' okunmamış mesaj',
        'href' => support_ops_url('panel/mesajlar'),
    ];
}
?>
<section class="sp-dash">
    <header class="sp-dash-hero">
        <div class="sp-dash-hero-copy">
            <p class="sp-dash-kicker"><?= e($todayLabel) ?> · Müşteri Hizmetleri</p>
            <h2><?= e($greeting) ?>, <?= e($firstName) ?></h2>
            <p>Randevular, sohbetler ve kayıtlı kullanıcıları buradan yönetin.</p>
        </div>
        <div class="sp-dash-hero-actions">
            <a class="btn btn-primary" href="<?= e(support_ops_url('panel/randevular')) ?>">Randevular</a>
            <a class="btn btn-outline" href="<?= e(support_ops_url('panel/mesajlar')) ?>">Mesajlar</a>
        </div>
    </header>

    <?php if ($alerts !== []): ?>
        <div class="sp-dash-alerts" role="status">
            <?php foreach ($alerts as $alert): ?>
                <a class="sp-dash-alert sp-dash-alert-<?= e($alert['tone']) ?>" href="<?= e($alert['href']) ?>">
                    <?= e($alert['label']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="sp-dash-metrics">
        <article class="sp-dash-metric">
            <span>Bekleyen randevu</span>
            <strong><?= (int) $stats['appointments_pending'] ?></strong>
        </article>
        <article class="sp-dash-metric">
            <span>Bugün</span>
            <strong><?= (int) ($stats['appointments_today'] ?? 0) ?></strong>
        </article>
        <article class="sp-dash-metric">
            <span>Link bekleyen</span>
            <strong><?= (int) ($stats['appointments_need_link'] ?? 0) ?></strong>
        </article>
        <article class="sp-dash-metric">
            <span>Yeni mesaj</span>
            <strong><?= (int) $stats['messages_new'] ?></strong>
        </article>
    </div>

    <div class="sp-dash-shortcuts">
        <a class="sp-dash-shortcut" href="<?= e(support_ops_url('panel/randevular')) ?>">
            <span class="sp-dash-shortcut-icon" aria-hidden="true"><?= panel_nav_icon('calendar') ?></span>
            <span>
                <strong>Randevular</strong>
                <em>Ön görüşme takvimi</em>
            </span>
        </a>
        <a class="sp-dash-shortcut" href="<?= e(support_ops_url('panel/musaitlik')) ?>">
            <span class="sp-dash-shortcut-icon" aria-hidden="true"><?= panel_nav_icon('clock') ?></span>
            <span>
                <strong>Müsaitlik</strong>
                <em>Saat dilimlerini düzenle</em>
            </span>
        </a>
        <a class="sp-dash-shortcut" href="<?= e(support_ops_url('panel/mesajlar')) ?>">
            <span class="sp-dash-shortcut-icon" aria-hidden="true"><?= panel_nav_icon('mail') ?></span>
            <span>
                <strong>Mesajlar</strong>
                <em>İç sohbet</em>
            </span>
        </a>
        <a class="sp-dash-shortcut" href="<?= e(support_ops_url('panel/ogrenciler')) ?>">
            <span class="sp-dash-shortcut-icon" aria-hidden="true"><?= panel_nav_icon('users') ?></span>
            <span>
                <strong>Öğrenciler</strong>
                <em><?= (int) ($stats['students'] ?? 0) ?> kayıt</em>
            </span>
        </a>
        <a class="sp-dash-shortcut" href="<?= e(support_ops_url('panel/ogretmenler')) ?>">
            <span class="sp-dash-shortcut-icon" aria-hidden="true"><?= panel_nav_icon('book') ?></span>
            <span>
                <strong>Öğretmenler</strong>
                <em><?= (int) ($stats['teachers'] ?? 0) ?> kayıt</em>
            </span>
        </a>
        <a class="sp-dash-shortcut" href="<?= e(support_ops_url('panel/temsilciler')) ?>">
            <span class="sp-dash-shortcut-icon" aria-hidden="true"><?= panel_nav_icon('chat') ?></span>
            <span>
                <strong>Temsilciler</strong>
                <em><?= (int) ($stats['agents'] ?? 0) ?> kayıt</em>
            </span>
        </a>
    </div>

    <div class="sp-dash-grid">
        <article class="panel-card sp-dash-card">
            <div class="panel-card-head">
                <h3>Son randevular</h3>
                <a class="btn btn-outline btn-sm" href="<?= e(support_ops_url('panel/randevular')) ?>">Tümü</a>
            </div>
            <?php if ($recentAppts === []): ?>
                <p class="panel-muted">Henüz randevu yok.</p>
            <?php else: ?>
                <ul class="sp-dash-feed">
                    <?php foreach ($recentAppts as $a): ?>
                        <?php $st = (string) ($a['status'] ?? 'pending'); ?>
                        <li>
                            <a href="<?= e(support_ops_url('panel/randevular/' . rawurlencode((string) ($a['id'] ?? '')))) ?>">
                                <strong><?= e((string) ($a['name'] ?? '')) ?></strong>
                                <span><?= e((string) ($a['date'] ?? '')) ?> · <?= e((string) ($a['time'] ?? '')) ?></span>
                            </a>
                            <span class="panel-badge ap-badge-<?= e($st) ?>"><?= e($statusLabels[$st] ?? $st) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>

        <article class="panel-card sp-dash-card">
            <div class="panel-card-head">
                <h3>Son sohbetler</h3>
                <a class="btn btn-outline btn-sm" href="<?= e(support_ops_url('panel/mesajlar')) ?>">Tümü</a>
            </div>
            <?php if ($recentChats === []): ?>
                <p class="panel-muted">Henüz sohbet yok.</p>
            <?php else: ?>
                <ul class="sp-dash-feed">
                    <?php foreach ($recentChats as $m): ?>
                        <li>
                            <a href="<?= e(support_ops_url('panel/mesajlar/' . (int) ($m['id'] ?? 0))) ?>">
                                <strong><?= e((string) ($m['name'] ?? '')) ?></strong>
                                <span><?= e((string) ($m['role_label'] ?? '')) ?> · <?= e(mb_strimwidth((string) ($m['last_message'] ?? ''), 0, 64, '…', 'UTF-8')) ?></span>
                            </a>
                            <?php if (!empty($m['unread'])): ?>
                                <span class="panel-badge"><?= (int) $m['unread'] ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>
    </div>
</section>
