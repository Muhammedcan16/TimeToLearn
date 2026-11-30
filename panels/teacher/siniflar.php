<?php

$instructorId = teacher_instructor_id() ?? 0;
$sessions = teacher_sessions($instructorId, 40);
$upcoming = [];
$past = [];
$now = time();
foreach ($sessions as $s) {
    $ts = strtotime((string) ($s['starts_at'] ?? '')) ?: 0;
    if (in_array(($s['status'] ?? ''), ['scheduled', 'live'], true) && $ts >= $now - 3600) {
        $upcoming[] = $s;
    } else {
        $past[] = $s;
    }
}

$platformName = meeting_platform_name();
$platformReady = meeting_platform_enabled();

?>
<div class="sp-page-intro">
    <p>
        Canlı sınıf oturumlarınız.
        <?php if ($platformReady): ?>
            Dersler <strong><?= e($platformName) ?></strong> üzerinden açılır.
        <?php else: ?>
            Görüşme platformu olarak <strong><?= e($platformName) ?></strong> bağlanacak; şimdilik kayıtlı toplantı linki varsa kullanılır.
        <?php endif; ?>
    </p>
</div>

<?php if ($instructorId < 1): ?>
    <div class="panel-card sp-empty">
        <h3>Eğitmen profili yok</h3>
        <p>Sınıf oturumları için eğitmen kaydı gerekir.</p>
    </div>
<?php else: ?>
    <section class="sp-courses-block" style="margin-bottom:1.5rem;">
        <h2 class="sp-section-title">Yaklaşan / canlı</h2>
        <?php if ($upcoming === []): ?>
            <div class="panel-card sp-empty">
                <div class="sp-empty-icon"><?= panel_nav_icon('live') ?></div>
                <h3>Yaklaşan oturum yok</h3>
                <p>Planlanan canlı dersler burada görünür.</p>
            </div>
        <?php else: ?>
            <div class="sp-course-grid">
                <?php foreach ($upcoming as $i => $s): ?>
                    <?php $join = meeting_join_for_live_session($s, 'host'); ?>
                    <article class="panel-card sp-session-card <?= $i === 0 ? 'is-next' : '' ?>">
                        <div class="sp-session-body" style="padding:0;">
                            <?php if (($s['status'] ?? '') === 'live'): ?>
                                <span class="sp-badge is-live">CANLI</span>
                            <?php else: ?>
                                <span class="sp-badge is-scheduled">Planlandı</span>
                            <?php endif; ?>
                            <h2><?= e((string) ($s['title'] ?? 'Canlı ders')) ?></h2>
                            <p class="panel-muted"><?= e((string) ($s['course_title'] ?? '')) ?></p>
                            <p><strong><?= e(date('d.m.Y H:i', strtotime((string) $s['starts_at']))) ?></strong>
                                <?php if (!empty($s['ends_at'])): ?>
                                    – <?= e(date('H:i', strtotime((string) $s['ends_at']))) ?>
                                <?php endif; ?>
                            </p>
                            <p class="panel-muted" style="font-size:0.78rem;margin:0.35rem 0 0;">
                                Oda: <code><?= e($join['room_id']) ?></code>
                            </p>
                            <div class="sp-course-actions">
                                <?php if (!empty($join['ready']) && !empty($join['url'])): ?>
                                    <a class="btn btn-primary btn-sm"
                                       href="<?= e((string) $join['url']) ?>"
                                       target="_blank"
                                       rel="noopener"
                                       title="<?= e($join['hint']) ?>"
                                       data-meeting-provider="<?= e($join['provider']) ?>"
                                       data-meeting-room="<?= e($join['room_id']) ?>">
                                        <?= e($join['label']) ?>
                                    </a>
                                <?php else: ?>
                                    <button type="button" class="btn btn-primary btn-sm" disabled title="<?= e($join['hint']) ?>">
                                        <?= e($join['label']) ?>
                                    </button>
                                    <span class="sp-badge is-muted"><?= e($join['hint']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($past !== []): ?>
        <section class="sp-courses-block">
            <h2 class="sp-section-title">Geçmiş oturumlar</h2>
            <div class="panel-card ap-table-wrap">
                <table class="ap-table">
                    <thead>
                        <tr>
                            <th>Ders</th>
                            <th>Kurs</th>
                            <th>Tarih</th>
                            <th>Durum</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($past, 0, 20) as $s): ?>
                            <tr>
                                <td><?= e((string) ($s['title'] ?? '—')) ?></td>
                                <td><?= e((string) ($s['course_title'] ?? '—')) ?></td>
                                <td><?= e(date('d.m.Y H:i', strtotime((string) $s['starts_at']))) ?></td>
                                <td><?= e((string) ($s['status'] ?? '—')) ?></td>
                                <td>
                                    <?php if (!empty($s['recording_url'])): ?>
                                        <a class="btn btn-outline btn-sm" href="<?= e((string) $s['recording_url']) ?>" target="_blank" rel="noopener">Kayıt</a>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>
