<?php

declare(strict_types=1);

$stats = admin_stats();
$supportStats = support_stats();
$user = auth_user();
$firstName = trim(explode(' ', (string) ($user['name'] ?? 'Yönetici'))[0] ?: 'Yönetici');
$recentEnrollments = array_slice(admin_enrollments(), 0, 5);
$recentAppts = array_slice(support_appointments_sorted(), 0, 5);
$recentChats = array_slice(support_chat_conversations((int) ($user['id'] ?? 0)), 0, 5);
$pendingCerts = array_values(array_filter(
    admin_certificate_requests(),
    static fn(array $r): bool => ($r['status'] ?? '') === 'pending'
));
$statusLabels = support_appointment_status_labels();

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Günaydın' : ($hour < 18 ? 'İyi günler' : 'İyi akşamlar');
$todayLabel = date('d.m.Y');

$enrollmentStatus = [
    'active' => 'Aktif',
    'pending' => 'Bekliyor',
    'completed' => 'Tamamlandı',
    'cancelled' => 'İptal',
];

$alerts = [];
if ((int) ($stats['cert_pending'] ?? 0) > 0) {
    $alerts[] = [
        'tone' => 'warn',
        'label' => (int) $stats['cert_pending'] . ' bekleyen sertifika',
        'href' => admin_panel_url('panel/sertifikalar'),
    ];
}
if ((int) ($supportStats['appointments_pending'] ?? 0) > 0) {
    $alerts[] = [
        'tone' => 'info',
        'label' => (int) $supportStats['appointments_pending'] . ' bekleyen randevu',
        'href' => admin_panel_url('panel/randevular'),
    ];
}
if ((int) ($supportStats['messages_new'] ?? 0) > 0) {
    $alerts[] = [
        'tone' => 'msg',
        'label' => (int) $supportStats['messages_new'] . ' okunmamış mesaj',
        'href' => admin_panel_url('panel/mesajlar'),
    ];
}
?>
<section class="ad-dash">
    <header class="ad-dash-hero">
        <div class="ad-dash-hero-copy">
            <p class="ad-dash-kicker"><?= e($todayLabel) ?> · Yönetim merkezi</p>
            <h2><?= e($greeting) ?>, <?= e($firstName) ?></h2>
            <p>Kullanıcılar, kurslar, değerlendirme ve müşteri hizmetlerini buradan yönetin.</p>
        </div>
        <div class="ad-dash-hero-actions">
            <a class="btn btn-primary" href="<?= e(admin_panel_url('panel/kurslar')) ?>">Kurslar</a>
            <a class="btn btn-outline" href="<?= e(admin_panel_url('panel/ogrenciler')) ?>">Öğrenciler</a>
        </div>
    </header>

    <?php if ($alerts !== []): ?>
        <div class="ad-dash-alerts" role="status">
            <?php foreach ($alerts as $alert): ?>
                <a class="ad-dash-alert ad-dash-alert-<?= e($alert['tone']) ?>" href="<?= e($alert['href']) ?>">
                    <?= e($alert['label']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="ad-dash-metrics">
        <article class="ad-dash-metric">
            <span>Öğretmen</span>
            <strong><?= (int) $stats['teachers'] ?></strong>
        </article>
        <article class="ad-dash-metric">
            <span>Öğrenci</span>
            <strong><?= (int) $stats['students'] ?></strong>
        </article>
        <article class="ad-dash-metric">
            <span>Kurs</span>
            <strong><?= (int) $stats['courses'] ?></strong>
        </article>
        <article class="ad-dash-metric">
            <span>Kayıt</span>
            <strong><?= (int) $stats['enrollments'] ?></strong>
        </article>
        <article class="ad-dash-metric">
            <span>Sınav</span>
            <strong><?= (int) $stats['exams'] ?></strong>
        </article>
        <article class="ad-dash-metric">
            <span>Ödev</span>
            <strong><?= (int) $stats['assignments'] ?></strong>
        </article>
        <article class="ad-dash-metric">
            <span>Sertifika</span>
            <strong><?= (int) $stats['certificates'] ?></strong>
        </article>
        <article class="ad-dash-metric<?= (int) ($stats['cert_pending'] ?? 0) > 0 ? ' is-warn' : '' ?>">
            <span>Bekleyen sert.</span>
            <strong><?= (int) $stats['cert_pending'] ?></strong>
        </article>
    </div>

    <div class="ad-dash-shortcuts">
        <a class="ad-dash-shortcut" href="<?= e(admin_panel_url('panel/ogretmenler')) ?>">
            <span class="ad-dash-shortcut-icon" aria-hidden="true"><?= panel_nav_icon('users') ?></span>
            <span>
                <strong>Öğretmenler</strong>
                <em>Eğitmen hesapları</em>
            </span>
        </a>
        <a class="ad-dash-shortcut" href="<?= e(admin_panel_url('panel/ogrenciler')) ?>">
            <span class="ad-dash-shortcut-icon" aria-hidden="true"><?= panel_nav_icon('users') ?></span>
            <span>
                <strong>Öğrenciler</strong>
                <em><?= (int) $stats['students'] ?> kayıt</em>
            </span>
        </a>
        <a class="ad-dash-shortcut" href="<?= e(admin_panel_url('panel/kurslar')) ?>">
            <span class="ad-dash-shortcut-icon" aria-hidden="true"><?= panel_nav_icon('book') ?></span>
            <span>
                <strong>Kurslar</strong>
                <em><?= (int) $stats['courses'] ?> kurs</em>
            </span>
        </a>
        <a class="ad-dash-shortcut" href="<?= e(admin_panel_url('panel/sinavlar')) ?>">
            <span class="ad-dash-shortcut-icon" aria-hidden="true"><?= panel_nav_icon('exam') ?></span>
            <span>
                <strong>Sınavlar</strong>
                <em>Aç / kapat</em>
            </span>
        </a>
        <a class="ad-dash-shortcut" href="<?= e(admin_panel_url('panel/odevler')) ?>">
            <span class="ad-dash-shortcut-icon" aria-hidden="true"><?= panel_nav_icon('task') ?></span>
            <span>
                <strong>Ödevler</strong>
                <em>Teslim takibi</em>
            </span>
        </a>
        <a class="ad-dash-shortcut" href="<?= e(admin_panel_url('panel/sertifikalar')) ?>">
            <span class="ad-dash-shortcut-icon" aria-hidden="true"><?= panel_nav_icon('award') ?></span>
            <span>
                <strong>Sertifikalar</strong>
                <em><?= (int) $stats['cert_pending'] ?> bekleyen</em>
            </span>
        </a>
        <a class="ad-dash-shortcut" href="<?= e(admin_panel_url('panel/randevular')) ?>">
            <span class="ad-dash-shortcut-icon" aria-hidden="true"><?= panel_nav_icon('calendar') ?></span>
            <span>
                <strong>Randevular</strong>
                <em><?= (int) ($supportStats['appointments_pending'] ?? 0) ?> bekleyen</em>
            </span>
        </a>
        <a class="ad-dash-shortcut" href="<?= e(admin_panel_url('panel/mesajlar')) ?>">
            <span class="ad-dash-shortcut-icon" aria-hidden="true"><?= panel_nav_icon('mail') ?></span>
            <span>
                <strong>Mesajlar</strong>
                <em><?= (int) ($supportStats['messages_new'] ?? 0) ?> okunmamış</em>
            </span>
        </a>
    </div>

    <div class="ad-dash-grid">
        <article class="panel-card ad-dash-card">
            <div class="panel-card-head">
                <h3>Son kayıtlar</h3>
                <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/kayitlar')) ?>">Tümü</a>
            </div>
            <?php if ($recentEnrollments === []): ?>
                <p class="panel-muted">Henüz kurs kaydı yok.</p>
            <?php else: ?>
                <ul class="ad-dash-feed">
                    <?php foreach ($recentEnrollments as $row): ?>
                        <?php $st = (string) ($row['status'] ?? ''); ?>
                        <li>
                            <div>
                                <strong><?= e((string) ($row['student_name'] ?? '')) ?></strong>
                                <span><?= e((string) ($row['course_title'] ?? '')) ?></span>
                            </div>
                            <span class="panel-badge"><?= e($enrollmentStatus[$st] ?? $st) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>

        <article class="panel-card ad-dash-card">
            <div class="panel-card-head">
                <h3>Sertifika başvuruları</h3>
                <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/sertifikalar')) ?>">Tümü</a>
            </div>
            <?php if ($pendingCerts === []): ?>
                <p class="panel-muted">Bekleyen başvuru yok.</p>
            <?php else: ?>
                <ul class="ad-dash-feed">
                    <?php foreach (array_slice($pendingCerts, 0, 5) as $c): ?>
                        <li>
                            <div>
                                <strong><?= e((string) ($c['student_name'] ?? '')) ?></strong>
                                <span><?= e((string) ($c['course_title'] ?? '')) ?></span>
                            </div>
                            <span class="panel-badge ap-badge-pending">Bekliyor</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>

        <article class="panel-card ad-dash-card">
            <div class="panel-card-head">
                <h3>Ön görüşme randevuları</h3>
                <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/randevular')) ?>">Tümü</a>
            </div>
            <p class="ad-dash-meta">
                Bekleyen <?= (int) ($supportStats['appointments_pending'] ?? 0) ?>
                · Bugün <?= (int) ($supportStats['appointments_today'] ?? 0) ?>
                · Link bekleyen <?= (int) ($supportStats['appointments_need_link'] ?? 0) ?>
            </p>
            <?php if ($recentAppts === []): ?>
                <p class="panel-muted">Henüz randevu yok.</p>
            <?php else: ?>
                <ul class="ad-dash-feed">
                    <?php foreach ($recentAppts as $a): ?>
                        <?php $st = (string) ($a['status'] ?? 'pending'); ?>
                        <li>
                            <a href="<?= e(admin_panel_url('panel/randevular/' . rawurlencode((string) ($a['id'] ?? '')))) ?>">
                                <strong><?= e((string) ($a['name'] ?? '')) ?></strong>
                                <span><?= e((string) ($a['date'] ?? '')) ?> · <?= e((string) ($a['time'] ?? '')) ?></span>
                            </a>
                            <span class="panel-badge ap-badge-<?= e($st) ?>"><?= e($statusLabels[$st] ?? $st) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>

        <article class="panel-card ad-dash-card">
            <div class="panel-card-head">
                <h3>Son sohbetler</h3>
                <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/mesajlar')) ?>">Tümü</a>
            </div>
            <?php if ($recentChats === []): ?>
                <p class="panel-muted">Henüz sohbet yok.</p>
            <?php else: ?>
                <ul class="ad-dash-feed">
                    <?php foreach ($recentChats as $m): ?>
                        <li>
                            <a href="<?= e(admin_panel_url('panel/mesajlar/' . (int) ($m['id'] ?? 0))) ?>">
                                <strong><?= e((string) ($m['name'] ?? '')) ?></strong>
                                <span><?= e(mb_strimwidth((string) ($m['last_message'] ?? ''), 0, 72, '…', 'UTF-8')) ?></span>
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
