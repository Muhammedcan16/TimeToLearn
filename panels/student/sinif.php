<?php

$uid = student_id();
$sessions = student_upcoming_sessions($uid, 8);

$monthParam = trim((string) ($_GET['ay'] ?? ''));
$dayParam = trim((string) ($_GET['gun'] ?? ''));

$monthStart = null;
if (preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
    $monthStart = DateTimeImmutable::createFromFormat('!Y-m-d', $monthParam . '-01');
}
if (!$monthStart) {
    $monthStart = new DateTimeImmutable('first day of this month');
}
$monthStart = $monthStart->setTime(0, 0);

$prevMonth = $monthStart->modify('-1 month');
$nextMonth = $monthStart->modify('+1 month');
$monthEnd = $monthStart->modify('last day of this month');

// Takvim ızgarası: Pazartesi başlangıç
$gridStart = $monthStart;
while ((int) $gridStart->format('N') !== 1) {
    $gridStart = $gridStart->modify('-1 day');
}
$gridEnd = $monthEnd;
while ((int) $gridEnd->format('N') !== 7) {
    $gridEnd = $gridEnd->modify('+1 day');
}

$events = student_class_calendar_events(
    $uid,
    $gridStart->format('Y-m-d'),
    $gridEnd->format('Y-m-d')
);
$byDate = student_calendar_group_by_date($events);

$today = (new DateTimeImmutable('today'))->format('Y-m-d');
$selectedDay = $dayParam;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDay)) {
    // Ay içinde bugün varsa onu, yoksa ayın ilk dolu gününü veya 1'ini seç
    if (substr($today, 0, 7) === $monthStart->format('Y-m')) {
        $selectedDay = $today;
    } else {
        $selectedDay = $monthStart->format('Y-m-d');
        foreach (array_keys($byDate) as $ymd) {
            if (str_starts_with($ymd, $monthStart->format('Y-m'))) {
                $selectedDay = $ymd;
                break;
            }
        }
    }
}

$dayEvents = $byDate[$selectedDay] ?? [];
$monthLabel = [
    1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan', 5 => 'Mayıs', 6 => 'Haziran',
    7 => 'Temmuz', 8 => 'Ağustos', 9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık',
][(int) $monthStart->format('n')] . ' ' . $monthStart->format('Y');

$calUrl = static function (?string $ay = null, ?string $gun = null) use ($monthStart): string {
    $q = [];
    $ay = $ay ?? $monthStart->format('Y-m');
    $q['ay'] = $ay;
    if ($gun) {
        $q['gun'] = $gun;
    }
    return student_panel_url('sinif?' . http_build_query($q));
};

$typeClass = static function (string $type): string {
    return match ($type) {
        'live' => 'is-live',
        'session', 'lesson' => 'is-lesson',
        'homework' => 'is-homework',
        'exam' => 'is-exam',
        default => 'is-plan',
    };
};
?>
<div class="sp-page-intro">
    <p>Takvimden ders, ödev ve sınavları takip edin. İleri aylara geçerek kurs sürecinin tamamını görebilirsiniz.</p>
</div>

<section class="panel-card sp-cal-card">
    <div class="sp-cal-head">
        <a class="btn btn-outline btn-sm" href="<?= e($calUrl($prevMonth->format('Y-m'))) ?>" aria-label="Önceki ay">←</a>
        <h2 class="sp-cal-title"><?= e($monthLabel) ?></h2>
        <a class="btn btn-outline btn-sm" href="<?= e($calUrl($nextMonth->format('Y-m'))) ?>" aria-label="Sonraki ay">→</a>
    </div>

    <div class="sp-cal-weekdays" aria-hidden="true">
        <span>Pzt</span><span>Sal</span><span>Çar</span><span>Per</span><span>Cum</span><span>Cmt</span><span>Paz</span>
    </div>

    <div class="sp-cal-grid" role="grid" aria-label="Ders takvimi">
        <?php
        for ($d = $gridStart; $d <= $gridEnd; $d = $d->modify('+1 day')):
            $ymd = $d->format('Y-m-d');
            $inMonth = $d->format('Y-m') === $monthStart->format('Y-m');
            $dayEv = $byDate[$ymd] ?? [];
            $dots = [];
            foreach ($dayEv as $ev) {
                $dots[$ev['type']] = true;
            }
            $classes = ['sp-cal-day'];
            if (!$inMonth) {
                $classes[] = 'is-out';
            }
            if ($ymd === $today) {
                $classes[] = 'is-today';
            }
            if ($ymd === $selectedDay) {
                $classes[] = 'is-selected';
            }
            if ($dayEv !== []) {
                $classes[] = 'has-events';
            }
            ?>
            <a class="<?= e(implode(' ', $classes)) ?>"
               href="<?= e($calUrl($monthStart->format('Y-m'), $ymd)) ?>"
               role="gridcell"
               aria-label="<?= e($d->format('d.m.Y')) ?><?= $dayEv ? ', ' . count($dayEv) . ' etkinlik' : '' ?>">
                <span class="sp-cal-day-num"><?= e($d->format('j')) ?></span>
                <?php if ($dots): ?>
                    <span class="sp-cal-dots" aria-hidden="true">
                        <?php foreach (array_slice(array_keys($dots), 0, 4) as $t): ?>
                            <i class="<?= e($typeClass($t)) ?>"></i>
                        <?php endforeach; ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endfor; ?>
    </div>

    <div class="sp-cal-legend" aria-label="Gösterge">
        <span><i class="is-lesson"></i> Ders / oturum</span>
        <span><i class="is-homework"></i> Ödev</span>
        <span><i class="is-exam"></i> Sınav</span>
        <span><i class="is-live"></i> Canlı</span>
    </div>
</section>

<section class="panel-card sp-cal-day-panel">
    <h2 class="sp-section-title" style="margin-top:0;">
        <?= e(date('d.m.Y', strtotime($selectedDay))) ?>
        <?php if ($selectedDay === $today): ?><span class="sp-badge is-ok">Bugün</span><?php endif; ?>
    </h2>

    <?php if ($dayEvents === []): ?>
        <p class="panel-muted">Bu günde planlanmış ders, ödev veya sınav yok.</p>
    <?php else: ?>
        <ul class="sp-cal-event-list">
            <?php foreach ($dayEvents as $ev): ?>
                <li class="sp-cal-event <?= e($typeClass((string) $ev['type'])) ?>">
                    <div class="sp-cal-event-time">
                        <strong><?= e((string) ($ev['time'] ?? '—')) ?></strong>
                        <?php if (!empty($ev['end_time'])): ?>
                            <span>– <?= e((string) $ev['end_time']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="sp-cal-event-body">
                        <span class="sp-badge"><?= e((string) $ev['label']) ?></span>
                        <h3><?= e((string) $ev['title']) ?></h3>
                        <p class="panel-muted">
                            <?= e((string) $ev['course_title']) ?>
                            <?php if (!empty($ev['meta'])): ?> · <?= e((string) $ev['meta']) ?><?php endif; ?>
                        </p>
                        <?php if (!empty($ev['url'])): ?>
                            <a class="btn btn-outline btn-sm" href="<?= e((string) $ev['url']) ?>" <?= str_starts_with((string) $ev['url'], 'http') ? 'target="_blank" rel="noopener"' : '' ?>>
                                <?= ($ev['type'] ?? '') === 'live' || ($ev['type'] ?? '') === 'session' ? 'Katıl / Aç' : 'Git' ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<div class="sp-classroom" style="margin-top:1.25rem;">
    <aside class="panel-card sp-classroom-side">
        <h2>Sınıf durumu</h2>
        <p class="panel-muted">Mikrofon ve kameranı dersten önce kontrol et. Kaçırdığın dersler kayıt arşivinden izlenebilir.</p>
        <ul class="sp-detail-list">
            <li><span>Ortam</span><strong>TimeToLearn Live</strong></li>
            <li><span>Takip</span><strong>Takvim + oturumlar</strong></li>
            <li><span>Destek</span><strong>Sohbet + el kaldırma</strong></li>
        </ul>
    </aside>

    <div class="sp-classroom-main">
        <h2 class="sp-section-title" style="margin:0 0 0.5rem;">Yaklaşan oturumlar</h2>
        <?php if (!$sessions): ?>
            <div class="panel-card sp-empty">
                <div class="sp-empty-icon"><?= panel_nav_icon('live') ?></div>
                <h3>Yaklaşan oturum yok</h3>
                <p>Planlanan canlı dersler ve takvimdeki etkinlikler burada görünür.</p>
            </div>
        <?php else: ?>
            <?php foreach ($sessions as $i => $s): ?>
                <article class="panel-card sp-session-card <?= $i === 0 ? 'is-next' : '' ?>">
                    <div class="sp-session-visual" aria-hidden="true">
                        <div class="sp-session-stage">
                            <span class="sp-session-avatar"><?= e(mb_substr((string) ($s['instructor_name'] ?? 'E'), 0, 1)) ?></span>
                            <span class="sp-pulse"></span>
                        </div>
                        <p><?= ($s['status'] ?? '') === 'live' ? 'CANLI' : 'PLANLANDI' ?></p>
                    </div>
                    <div class="sp-session-body">
                        <?php if ($i === 0): ?>
                            <span class="sp-badge is-live">Sıradaki</span>
                        <?php endif; ?>
                        <h2><?= e($s['title']) ?></h2>
                        <p class="panel-muted"><?= e($s['course_title']) ?> · <?= e($s['instructor_name'] ?? '') ?></p>
                        <p><strong><?= e(date('d.m.Y H:i', strtotime((string) $s['starts_at']))) ?></strong></p>
                        <div class="sp-course-actions">
                            <?php $join = meeting_join_for_live_session($s, 'participant'); ?>
                            <?php if (!empty($join['ready']) && !empty($join['url'])): ?>
                                <a class="btn btn-primary"
                                   href="<?= e((string) $join['url']) ?>"
                                   target="_blank"
                                   rel="noopener"
                                   title="<?= e($join['hint']) ?>"
                                   data-meeting-provider="<?= e($join['provider']) ?>"
                                   data-meeting-room="<?= e($join['room_id']) ?>">
                                    <?= e($join['label']) ?>
                                </a>
                            <?php else: ?>
                                <button type="button" class="btn btn-primary" disabled title="<?= e($join['hint']) ?>">
                                    <?= e($join['label']) ?>
                                </button>
                                <span class="sp-badge is-muted"><?= e($join['hint']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($s['recording_url'])): ?>
                                <a class="btn btn-outline" href="<?= e($s['recording_url']) ?>" target="_blank" rel="noopener">Kaydı İzle</a>
                            <?php else: ?>
                                <span class="sp-badge is-muted">Kayıt ders sonrası</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
