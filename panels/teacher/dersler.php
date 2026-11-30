<?php

declare(strict_types=1);

$instructorId = teacher_instructor_id() ?? 0;
$platformName = meeting_platform_name();
$platformReady = meeting_platform_enabled();

$monthNames = [
    1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan', 5 => 'Mayıs', 6 => 'Haziran',
    7 => 'Temmuz', 8 => 'Ağustos', 9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık',
];
$weekdayNames = [
    1 => 'Pazartesi', 2 => 'Salı', 3 => 'Çarşamba', 4 => 'Perşembe',
    5 => 'Cuma', 6 => 'Cumartesi', 7 => 'Pazar',
];

$monthParam = trim((string) ($_GET['ay'] ?? ''));
$dayParam = trim((string) ($_GET['gun'] ?? ''));
$weekParam = trim((string) ($_GET['hafta'] ?? ''));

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

$gridStart = $monthStart;
while ((int) $gridStart->format('N') !== 1) {
    $gridStart = $gridStart->modify('-1 day');
}
$gridEnd = $monthEnd;
while ((int) $gridEnd->format('N') !== 7) {
    $gridEnd = $gridEnd->modify('+1 day');
}

$today = new DateTimeImmutable('today');
$todayYmd = $today->format('Y-m-d');

$weekStart = null;
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $weekParam)) {
    $weekStart = DateTimeImmutable::createFromFormat('!Y-m-d', $weekParam);
}
if (!$weekStart && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dayParam)) {
    $weekStart = DateTimeImmutable::createFromFormat('!Y-m-d', $dayParam);
}
if (!$weekStart) {
    $weekStart = $today;
}
$weekStart = $weekStart->setTime(0, 0);
while ((int) $weekStart->format('N') !== 1) {
    $weekStart = $weekStart->modify('-1 day');
}
$weekEnd = $weekStart->modify('+6 days');
$prevWeek = $weekStart->modify('-7 days');
$nextWeek = $weekStart->modify('+7 days');

$calFrom = $gridStart < $weekStart ? $gridStart : $weekStart;
$calTo = $gridEnd > $weekEnd ? $gridEnd : $weekEnd;
$events = $instructorId > 0
    ? teacher_lesson_calendar_events($instructorId, $calFrom->format('Y-m-d'), $calTo->format('Y-m-d'))
    : [];
$byDate = teacher_calendar_group_by_date($events);

$selectedDay = $dayParam;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDay)) {
    if (substr($todayYmd, 0, 7) === $monthStart->format('Y-m')) {
        $selectedDay = $todayYmd;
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

$weekEvents = [];
for ($d = $weekStart; $d <= $weekEnd; $d = $d->modify('+1 day')) {
    $ymd = $d->format('Y-m-d');
    $weekEvents[$ymd] = [
        'date' => $d,
        'events' => $byDate[$ymd] ?? [],
    ];
}

$monthLabel = ($monthNames[(int) $monthStart->format('n')] ?? '') . ' ' . $monthStart->format('Y');
$weekLabel = $weekStart->format('d.m') . ' – ' . $weekEnd->format('d.m.Y');

$pageUrl = static function (?string $ay = null, ?string $gun = null, ?string $hafta = null) use ($monthStart, $weekStart): string {
    $q = [
        'ay' => $ay ?? $monthStart->format('Y-m'),
        'hafta' => $hafta ?? $weekStart->format('Y-m-d'),
    ];
    if ($gun) {
        $q['gun'] = $gun;
    }

    return teacher_panel_url('panel/dersler?' . http_build_query($q));
};

$typeClass = static function (string $type): string {
    return match ($type) {
        'live' => 'is-live',
        'session', 'lesson' => 'is-lesson',
        default => 'is-plan',
    };
};

$renderJoin = static function (array $ev): void {
    $courseId = (int) ($ev['course_id'] ?? 0);
    $ymd = (string) ($ev['date'] ?? '');
    if ($courseId < 1 || $ymd === '') {
        return;
    }
    $sessionId = null;
    if (!empty($ev['session']) && is_array($ev['session'])) {
        $sessionId = (int) ($ev['session']['id'] ?? 0) ?: null;
    }
    $href = teacher_classroom_url(
        $courseId,
        $ymd,
        !empty($ev['time']) ? (string) $ev['time'] : null,
        $sessionId
    );
    // başlık / bitiş query ile sınıf sayfasına taşı
    $extra = [];
    if (!empty($ev['title'])) {
        $extra['baslik'] = (string) $ev['title'];
    }
    if (!empty($ev['end_time'])) {
        $extra['bitis'] = (string) $ev['end_time'];
    }
    if ($extra !== []) {
        $href .= (str_contains($href, '?') ? '&' : '?') . http_build_query($extra);
    }
    echo '<a class="btn btn-primary btn-sm" href="' . e($href) . '">Sınıfa gir</a>';
};
?>
<div class="panel-hero">
    <div>
        <h2>Dersler</h2>
        <p class="panel-muted">
            Tüm kurslarınızın ders takvimi.
            <?php if ($platformReady): ?>
                Canlı oturumlar <strong><?= e($platformName) ?></strong> üzerinden açılır.
            <?php else: ?>
                Canlı giriş için oturuma toplantı linki ekleyin
                (veya <strong><?= e($platformName) ?></strong> entegrasyonunu açın).
            <?php endif; ?>
        </p>
    </div>
</div>

<?php if ($instructorId < 1): ?>
    <div class="panel-card sp-empty">
        <h3>Eğitmen profili yok</h3>
        <p>Ders takvimi için eğitmen kaydı gerekir.</p>
    </div>
<?php else: ?>

<section class="panel-card sp-cal-card" style="margin-bottom:1.5rem;">
    <div class="sp-cal-head">
        <a class="btn btn-outline btn-sm" href="<?= e($pageUrl($prevMonth->format('Y-m'), null, $weekStart->format('Y-m-d'))) ?>" aria-label="Önceki ay">←</a>
        <h2 class="sp-cal-title"><?= e($monthLabel) ?></h2>
        <a class="btn btn-outline btn-sm" href="<?= e($pageUrl($nextMonth->format('Y-m'), null, $weekStart->format('Y-m-d'))) ?>" aria-label="Sonraki ay">→</a>
    </div>

    <div class="sp-cal-weekdays" aria-hidden="true">
        <span>Pzt</span><span>Sal</span><span>Çar</span><span>Per</span><span>Cum</span><span>Cmt</span><span>Paz</span>
    </div>

    <div class="sp-cal-grid" role="grid" aria-label="Ders takvimi">
        <?php for ($d = $gridStart; $d <= $gridEnd; $d = $d->modify('+1 day')):
            $ymd = $d->format('Y-m-d');
            $inMonth = $d->format('Y-m') === $monthStart->format('Y-m');
            $dayEv = $byDate[$ymd] ?? [];
            $classes = ['sp-cal-day'];
            if (!$inMonth) {
                $classes[] = 'is-out';
            }
            if ($ymd === $todayYmd) {
                $classes[] = 'is-today';
            }
            if ($ymd === $selectedDay) {
                $classes[] = 'is-selected';
            }
            if ($dayEv !== []) {
                $classes[] = 'has-events';
            }
            // Gün seçince haftayı da o güne kaydır
            $dayWeek = $d;
            while ((int) $dayWeek->format('N') !== 1) {
                $dayWeek = $dayWeek->modify('-1 day');
            }
            $href = $pageUrl($monthStart->format('Y-m'), $ymd, $dayWeek->format('Y-m-d'));
            ?>
            <a class="<?= e(implode(' ', $classes)) ?>" href="<?= e($href) ?>" role="gridcell">
                <span class="sp-cal-day-num"><?= e($d->format('j')) ?></span>
                <?php if ($dayEv !== []): ?>
                    <span class="sp-cal-dots">
                        <?php
                        $seen = [];
                        foreach (array_slice($dayEv, 0, 3) as $ev):
                            $tc = $typeClass((string) ($ev['type'] ?? 'lesson'));
                            if (isset($seen[$tc])) {
                                continue;
                            }
                            $seen[$tc] = true;
                            ?>
                            <i class="<?= e($tc) ?>"></i>
                        <?php endforeach; ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endfor; ?>
    </div>

    <div class="sp-cal-legend">
        <span><i class="is-lesson"></i> Ders</span>
        <span><i class="is-live"></i> Canlı / oturum</span>
    </div>

    <div class="sp-cal-day-panel">
        <h3 style="margin:0 0 0.75rem;font-size:1rem;">
            <?= e(date('d.m.Y', strtotime($selectedDay))) ?>
            · <?= e($weekdayNames[(int) date('N', strtotime($selectedDay))] ?? '') ?>
        </h3>
        <?php if ($dayEvents === []): ?>
            <p class="panel-muted" style="margin:0;">Bu günde ders yok.</p>
        <?php else: ?>
            <ul class="sp-cal-event-list">
                <?php foreach ($dayEvents as $ev): ?>
                    <li class="sp-cal-event <?= e($typeClass((string) ($ev['type'] ?? 'lesson'))) ?>">
                        <div class="sp-cal-event-time">
                            <strong><?= e((string) ($ev['time'] ?? '')) ?></strong>
                            <?php if (!empty($ev['end_time'])): ?>
                                <span>– <?= e((string) $ev['end_time']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="sp-cal-event-body">
                            <h3><?= e((string) ($ev['title'] ?? 'Ders')) ?></h3>
                            <p class="panel-muted">
                                <?= e((string) ($ev['course_title'] ?? '')) ?>
                                <?php if (!empty($ev['meta'])): ?> · <?= e((string) $ev['meta']) ?><?php endif; ?>
                                · <?= e((string) ($ev['label'] ?? 'Ders')) ?>
                            </p>
                            <div class="sp-course-actions" style="margin-top:0.45rem;">
                                <?php $renderJoin($ev); ?>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<section class="sp-courses-block">
    <div class="sp-cal-head" style="margin-bottom:1rem;">
        <a class="btn btn-outline btn-sm" href="<?= e($pageUrl($monthStart->format('Y-m'), $selectedDay, $prevWeek->format('Y-m-d'))) ?>">← Önceki hafta</a>
        <h2 class="sp-section-title" style="margin:0;">Haftalık liste · <?= e($weekLabel) ?></h2>
        <a class="btn btn-outline btn-sm" href="<?= e($pageUrl($monthStart->format('Y-m'), $selectedDay, $nextWeek->format('Y-m-d'))) ?>">Sonraki hafta →</a>
    </div>

    <?php
    $weekHasAny = false;
    foreach ($weekEvents as $block) {
        if ($block['events'] !== []) {
            $weekHasAny = true;
            break;
        }
    }
    ?>

    <?php if (!$weekHasAny): ?>
        <div class="panel-card sp-empty">
            <div class="sp-empty-icon"><?= panel_nav_icon('live') ?></div>
            <h3>Bu hafta ders yok</h3>
            <p>Kurs başlangıç tarihi ve ders günleri tanımlıysa burada listelenir.</p>
        </div>
    <?php else: ?>
        <div class="tp-week-list">
            <?php foreach ($weekEvents as $ymd => $block): ?>
                <?php if ($block['events'] === []) {
                    continue;
                } ?>
                <?php /** @var DateTimeImmutable $dayObj */ $dayObj = $block['date']; ?>
                <article class="panel-card tp-week-day <?= $ymd === $todayYmd ? 'is-today' : '' ?>">
                    <header class="tp-week-day-head">
                        <h3><?= e($weekdayNames[(int) $dayObj->format('N')] ?? '') ?></h3>
                        <span class="panel-muted"><?= e($dayObj->format('d.m.Y')) ?></span>
                    </header>
                    <ul class="tp-week-lessons">
                        <?php foreach ($block['events'] as $ev): ?>
                            <li>
                                <div class="tp-week-lesson-time">
                                    <strong><?= e((string) ($ev['time'] ?? '')) ?></strong>
                                    <?php if (!empty($ev['end_time'])): ?>
                                        <span>– <?= e((string) $ev['end_time']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="tp-week-lesson-body">
                                    <strong><?= e((string) ($ev['title'] ?? 'Ders')) ?></strong>
                                    <span class="panel-muted">
                                        <?= e((string) ($ev['course_title'] ?? '')) ?>
                                        <?php if (!empty($ev['meta'])): ?> · <?= e((string) $ev['meta']) ?><?php endif; ?>
                                    </span>
                                    <span class="sp-badge <?= e($typeClass((string) ($ev['type'] ?? 'lesson'))) ?>">
                                        <?= e((string) ($ev['label'] ?? 'Ders')) ?>
                                    </span>
                                </div>
                                <div class="tp-week-lesson-actions">
                                    <?php $renderJoin($ev); ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
