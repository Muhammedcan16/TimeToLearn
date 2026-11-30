<?php

declare(strict_types=1);

/** @var array $currentCourse */

if (!isset($currentCourse) || !is_array($currentCourse)) {
    http_response_code(404);
    require PAGES_PATH . '/404.php';
    return;
}

$course = $currentCourse;
$description = $course['description'] ?? 'Uzman eğitmenler eşliğinde canlı ve interaktif oturumlarla öğrenin. Ders kayıtlarına erişim ve tamamlama sertifikası dahildir.';
$schedule = $course['schedule'] ?? 'Haftada 2 gün · 19:00';
$level = $course['level'] ?? 'Tüm Seviyeler';
$modules = $course['modules'] ?? ['Canlı ders oturumları', 'Ders kayıt arşivi', 'Tamamlama sertifikası'];
$curriculum = is_array($course['curriculum'] ?? null) ? $course['curriculum'] : [];
if ($curriculum === [] && !empty($course['id'])) {
    $curriculum = catalog_course_curriculum((int) $course['id']);
}
$hasCertificate = array_key_exists('has_certificate', $course) ? !empty($course['has_certificate']) : true;
$hasInternship = !empty($course['has_internship']);
$price = isset($course['price']) && $course['price'] !== null ? (int) $course['price'] : null;
$lessonsCount = (int) ($course['lessons'] ?? count($modules));
$paymentHref = payment_url((string) $course['slug']);
$config = $GLOBALS['config'] ?? [];
$brandName = (string) ($config['name'] ?? 'TimeToLearn');

$instructorSlug = null;
$instructorId = (int) ($course['instructor_id'] ?? 0);
if ($instructorId > 0) {
    foreach (instructors() as $ins) {
        if ((int) ($ins['id'] ?? 0) === $instructorId) {
            $instructorSlug = (string) ($ins['slug'] ?? '');
            break;
        }
    }
}

$pageTitle = $course['title'];
$pageDescription = $description;

$lead = trim((string) $description);
if (mb_strlen($lead) > 170) {
    $cut = mb_substr($lead, 0, 167);
    $space = mb_strrpos($cut, ' ');
    $lead = ($space !== false ? mb_substr($cut, 0, $space) : $cut) . '…';
}

$weekCount = 0;
$examCount = 0;
$homeworkCount = 0;
$evalWeek = null;
foreach ($curriculum as $week) {
    if (!empty($week['is_evaluations'])) {
        $evalWeek = $week;
        continue;
    }
    $weekCount++;
    foreach ($week['items'] ?? [] as $item) {
        $t = (string) ($item['type'] ?? '');
        if ($t === 'exam') {
            $examCount++;
        } elseif (in_array($t, ['homework', 'assignment', 'project'], true)) {
            $homeworkCount++;
        }
    }
}
if (is_array($evalWeek)) {
    foreach ($evalWeek['items'] ?? [] as $item) {
        $t = (string) ($item['type'] ?? '');
        if ($t === 'exam') {
            $examCount++;
        } elseif (in_array($t, ['homework', 'assignment', 'project'], true)) {
            $homeworkCount++;
        }
    }
}

$highlights = [
    [
        'key' => 'calendar',
        'title' => 'Haftalık takvim',
        'text' => $weekCount > 0
            ? $weekCount . ' haftalık planlı müfredat'
            : 'Canlı derslerle ilerleyen yapılandırılmış program',
        'href' => '#mufredat',
    ],
    [
        'key' => 'homework',
        'title' => 'Ödevler',
        'text' => $homeworkCount > 0
            ? $homeworkCount . ' uygulama ödevi / proje'
            : 'Her aşamada pekiştiren pratik ödevler',
        'href' => '#degerlendirme',
    ],
    [
        'key' => 'exam',
        'title' => 'Sınavlar',
        'text' => $examCount > 0
            ? $examCount . ' ölçme ve değerlendirme'
            : 'İlerlemeyi ölçen sınav noktaları',
        'href' => '#degerlendirme',
    ],
];
if ($hasCertificate) {
    $highlights[] = [
        'key' => 'cert',
        'title' => 'Sertifika',
        'text' => 'Doğrulanabilir tamamlama sertifikası',
        'href' => '#dahil',
    ];
}
if ($hasInternship) {
    $highlights[] = [
        'key' => 'intern',
        'title' => 'Staj imkanı',
        'text' => 'Uygun öğrenciler için staj desteği',
        'href' => '#dahil',
    ];
}

$heroImage = (string) ($course['image'] ?? '');

/** @var list<array{day:string,time:string}> */
$scheduleSlots = [];
$scheduleRaw = trim((string) $schedule);
if ($scheduleRaw !== '') {
    foreach (preg_split('/\s*·\s*/u', $scheduleRaw) ?: [] as $part) {
        $part = trim((string) $part);
        if ($part === '') {
            continue;
        }
        if (preg_match('/^(\S+)\s+(.+)$/u', $part, $m)) {
            $scheduleSlots[] = ['day' => (string) $m[1], 'time' => (string) $m[2]];
        } else {
            $scheduleSlots[] = ['day' => '', 'time' => $part];
        }
    }
}

$metaBits = array_values(array_filter([
    trim((string) ($course['category'] ?? '')),
    trim((string) $level),
    trim((string) ($course['format'] ?? 'Canlı grup')),
    trim((string) ($course['duration'] ?? '')),
], static fn(string $v): bool => $v !== ''));
?>
<section class="cd-hero<?= $heroImage !== '' ? ' has-media' : '' ?>">
    <div class="cd-hero-atmosphere" aria-hidden="true"></div>
    <div class="container cd-hero-frame">
        <nav class="breadcrumb cd-crumb reveal" aria-label="Breadcrumb">
            <a href="<?= url() ?>">Ana Sayfa</a>
            <span aria-hidden="true">/</span>
            <a href="<?= url('kurslar') ?>">Kurslar</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= e($course['title']) ?></span>
        </nav>

        <div class="cd-hero-split">
            <div class="cd-hero-copy">
                <p class="cd-hero-brand reveal" data-delay="40">
                    <img src="<?= e(brand_asset('mark')) ?>" alt="" width="32" height="32" decoding="async">
                    <span><?= e($brandName) ?></span>
                </p>

                <h1 class="cd-hero-title reveal" data-delay="80"><?= e($course['title']) ?></h1>
                <p class="cd-hero-lead reveal" data-delay="120"><?= e($lead) ?></p>

                <div class="cd-hero-actions reveal" data-delay="160">
                    <a href="<?= e($paymentHref) ?>" class="btn btn-primary">Kursa Kayıt Ol</a>
                    <a href="#mufredat" class="btn btn-outline">Müfredatı İncele</a>
                </div>
            </div>

            <div class="cd-hero-visual reveal-right" data-delay="100">
                <?php if ($heroImage !== ''): ?>
                    <?= media_image($heroImage, (string) $course['title'], 'cd-hero-image') ?>
                <?php else: ?>
                    <div class="cd-hero-placeholder" aria-hidden="true">
                        <img src="<?= e(brand_asset('mark')) ?>" alt="" width="72" height="72" decoding="async">
                        <span><?= e($brandName) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="cd-meta" aria-label="Kurs bilgisi">
    <div class="container">
        <ul class="cd-meta-list reveal">
            <?php foreach ($metaBits as $bit): ?>
                <li><?= e($bit) ?></li>
            <?php endforeach; ?>
            <?php if (!empty($course['instructor'])): ?>
                <li>
                    Eğitmen
                    <?php if ($instructorSlug): ?>
                        <a href="<?= e(instructor_url($instructorSlug)) ?>"><?= e($course['instructor']) ?></a>
                    <?php else: ?>
                        <strong><?= e($course['instructor']) ?></strong>
                    <?php endif; ?>
                </li>
            <?php endif; ?>
            <?php if ($weekCount > 0): ?>
                <li><?= $weekCount ?> haftalık müfredat</li>
            <?php endif; ?>
        </ul>
    </div>
</section>

<?php if ($scheduleSlots !== []): ?>
<section class="cd-schedule" aria-label="Ders saatleri">
    <div class="container">
        <div class="cd-schedule-inner reveal">
            <div class="cd-schedule-head">
                <p class="cd-eyebrow">Ders saatleri</p>
                <h2 class="cd-schedule-title">Haftalık takvim</h2>
            </div>
            <ul class="cd-schedule-slots">
                <?php foreach ($scheduleSlots as $slot): ?>
                    <li class="cd-schedule-slot">
                        <?php if ($slot['day'] !== ''): ?>
                            <span class="cd-schedule-day"><?= e($slot['day']) ?></span>
                        <?php endif; ?>
                        <strong class="cd-schedule-time"><?= e($slot['time']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="cd-rail" aria-label="Program özeti">
    <div class="container">
        <div class="cd-rail-grid reveal-group">
            <?php foreach ($highlights as $i => $h): ?>
                <a class="cd-rail-item reveal is-<?= e($h['key']) ?>" href="<?= e($h['href']) ?>" data-delay="<?= (int) min($i * 60, 300) ?>">
                    <span class="cd-rail-icon" aria-hidden="true">
                        <?php if ($h['key'] === 'calendar'): ?>
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/></svg>
                        <?php elseif ($h['key'] === 'homework'): ?>
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 4h9a2 2 0 0 1 2 2v14l-4-2-4 2V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v3"/><path d="M9 12h6M9 16h4"/></svg>
                        <?php elseif ($h['key'] === 'exam'): ?>
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
                        <?php elseif ($h['key'] === 'cert'): ?>
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="5"/><path d="m9 13.5-1.5 7.5L12 18l4.5 3L15 13.5"/></svg>
                        <?php else: ?>
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 12h18"/></svg>
                        <?php endif; ?>
                    </span>
                    <span class="cd-rail-copy">
                        <strong><?= e($h['title']) ?></strong>
                        <em><?= e($h['text']) ?></em>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section cd-section">
    <div class="container">
        <div class="cd-layout">
            <div class="cd-main">
                <article class="cd-block reveal" id="hakkinda">
                    <header class="cd-block-head">
                        <p class="cd-eyebrow">Program</p>
                        <h2>Kurs Hakkında</h2>
                    </header>
                    <div class="cd-prose">
                        <p><?= nl2br(e($description)) ?></p>
                    </div>
                </article>

                <?php if (!empty($course['outcomes'])): ?>
                <article class="cd-block reveal" id="kazanimlar">
                    <header class="cd-block-head">
                        <p class="cd-eyebrow">Sonuç</p>
                        <h2>Bu Programda Kazanacaklarınız</h2>
                    </header>
                    <ul class="cd-outcomes">
                        <?php foreach ($course['outcomes'] as $i => $outcome): ?>
                            <li class="reveal" data-delay="<?= (int) min($i * 45, 270) ?>">
                                <span class="cd-outcomes-mark" aria-hidden="true"></span>
                                <?= e($outcome) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </article>
                <?php endif; ?>

                <article class="cd-block reveal" id="mufredat">
                    <header class="cd-block-head cd-block-head-row">
                        <div>
                            <p class="cd-eyebrow">Takvim</p>
                            <h2>Müfredat Takvimi</h2>
                            <p class="cd-block-lead">Hafta hafta ilerleyen canlı ders planı; ödev ve sınavlar programın doğal parçasıdır.</p>
                        </div>
                        <?php if ($weekCount > 0): ?>
                            <div class="cd-cal-badge" aria-hidden="true">
                                <strong><?= $weekCount ?></strong>
                                <span>hafta</span>
                            </div>
                        <?php endif; ?>
                    </header>

                    <?php if ($curriculum !== []): ?>
                        <div class="cd-calendar" data-cd-calendar>
                            <div class="cd-calendar-line" aria-hidden="true"></div>
                            <?php foreach ($curriculum as $index => $week): ?>
                                <?php
                                $isEval = !empty($week['is_evaluations']);
                                $weekNum = (int) ($week['week_number'] ?? $index + 1);
                                $weekTitle = (string) ($week['title'] ?? ($weekNum . '. Hafta'));
                                $itemCount = count($week['items'] ?? []);
                                $openFirst = $index === 0;
                                ?>
                                <details class="cd-week<?= $isEval ? ' is-eval' : '' ?>"<?= $openFirst ? ' open' : '' ?>>
                                    <summary class="cd-week-summary">
                                        <span class="cd-week-node" aria-hidden="true">
                                            <?= $isEval ? '★' : e((string) $weekNum) ?>
                                        </span>
                                        <span class="cd-week-main">
                                            <span class="cd-week-kicker"><?= $isEval ? 'Değerlendirme' : ($weekNum . '. Hafta') ?></span>
                                            <span class="cd-week-title"><?= e($weekTitle) ?></span>
                                        </span>
                                        <?php if ($itemCount > 0): ?>
                                            <span class="cd-week-count"><?= $itemCount ?> madde</span>
                                        <?php endif; ?>
                                    </summary>
                                    <div class="cd-week-body">
                                        <?php if (!empty($week['topics'])): ?>
                                            <p class="cd-week-topics"><?= nl2br(e((string) $week['topics'])) ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($week['notes'])): ?>
                                            <p class="cd-week-notes"><strong>Not:</strong> <?= e((string) $week['notes']) ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($week['items'])): ?>
                                            <ul class="cd-week-items">
                                                <?php foreach ($week['items'] as $item): ?>
                                                    <?php $itype = (string) ($item['type'] ?? 'lesson'); ?>
                                                    <li class="cd-week-item is-<?= e($itype) ?>">
                                                        <span class="cd-week-badge"><?= e((string) ($item['type_label'] ?? 'Plan')) ?></span>
                                                        <div>
                                                            <strong><?= e((string) ($item['title'] ?? '')) ?></strong>
                                                            <?php if (!empty($item['description'])): ?>
                                                                <p><?= nl2br(e((string) $item['description'])) ?></p>
                                                            <?php endif; ?>
                                                        </div>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php elseif (empty($week['topics']) && empty($week['notes'])): ?>
                                            <p class="cd-week-empty">Bu hafta için detay yakında eklenecek.</p>
                                        <?php endif; ?>
                                    </div>
                                </details>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <ul class="cd-outcomes">
                            <?php foreach ($modules as $module): ?>
                                <li>
                                    <span class="cd-outcomes-mark" aria-hidden="true"></span>
                                    <?= e($module) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </article>

                <article class="cd-block reveal" id="degerlendirme">
                    <header class="cd-block-head">
                        <p class="cd-eyebrow">Ölçme</p>
                        <h2>Ödevler ve Sınavlar</h2>
                        <p class="cd-block-lead">Öğrendiklerinizi pratikte pekiştirin; sınavlarla ilerlemeyi net görün.</p>
                    </header>
                    <div class="cd-eval-grid">
                        <div class="cd-eval-card is-hw reveal" data-delay="40">
                            <div class="cd-eval-top">
                                <span class="cd-eval-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 4h9a2 2 0 0 1 2 2v14l-4-2-4 2V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v3"/><path d="M9 12h6M9 16h4"/></svg>
                                </span>
                                <strong>Ödev &amp; proje</strong>
                            </div>
                            <p>Her kritik konuda uygulama ödevleri ve proje teslimleri ile kalıcı beceri kazanırsınız.</p>
                            <?php if ($homeworkCount > 0): ?>
                                <span class="cd-eval-stat"><?= $homeworkCount ?> tanımlı ödev</span>
                            <?php else: ?>
                                <span class="cd-eval-stat">Program süresince aktif ödevler</span>
                            <?php endif; ?>
                        </div>
                        <div class="cd-eval-card is-exam reveal" data-delay="100">
                            <div class="cd-eval-top">
                                <span class="cd-eval-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
                                </span>
                                <strong>Sınavlar</strong>
                            </div>
                            <p>Konu sonu ve dönem sonu sınavlarıyla bilginizi ölçün; zayıf noktaları erken görün.</p>
                            <?php if ($examCount > 0): ?>
                                <span class="cd-eval-stat"><?= $examCount ?> tanımlı sınav</span>
                            <?php else: ?>
                                <span class="cd-eval-stat">Ölçme noktaları müfredatta</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>

                <?php if ($hasCertificate || $hasInternship): ?>
                <article class="cd-block reveal" id="dahil">
                    <header class="cd-block-head">
                        <p class="cd-eyebrow">Avantaj</p>
                        <h2>Programa Dahil</h2>
                    </header>
                    <div class="cd-perks">
                        <?php if ($hasCertificate): ?>
                            <div class="cd-perk is-cert reveal" data-delay="40">
                                <div class="cd-perk-visual" aria-hidden="true">
                                    <img src="<?= e(brand_asset('mark')) ?>" alt="" width="48" height="48" decoding="async">
                                </div>
                                <div class="cd-perk-copy">
                                    <strong>Tamamlama sertifikası</strong>
                                    <p>Programı başarıyla bitirenlere doğrulanabilir <?= e($brandName) ?> sertifikası düzenlenir. İş ve kariyer dosyanıza ekleyebilirsiniz.</p>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if ($hasInternship): ?>
                            <div class="cd-perk is-intern reveal" data-delay="100">
                                <div class="cd-perk-visual" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 12h18"/></svg>
                                </div>
                                <div class="cd-perk-copy">
                                    <strong>Staj imkanı</strong>
                                    <p>Uygun performans gösteren öğrenciler için staj / işe giriş desteği sunulur. Süreç ve koşullar kayıt sonrası detaylandırılır.</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
                <?php endif; ?>
            </div>

            <aside class="cd-aside reveal" data-delay="80">
                <div class="cd-enroll" id="kayit">
                    <p class="cd-enroll-kicker"><?= e($brandName) ?> · Canlı program</p>
                    <?php if ($price !== null && $price > 0): ?>
                        <p class="cd-enroll-price">
                            <strong><?= e(format_price_try($price)) ?></strong>
                            <span>KDV dahil fiyatlandırmadır. Taksitlendirme yapılabilmektedir.</span>
                        </p>
                    <?php else: ?>
                        <p class="cd-enroll-price">
                            <strong>Kayıt için başvurun</strong>
                            <span>Kontenjan sınırlı</span>
                        </p>
                    <?php endif; ?>

                    <ul class="cd-enroll-facts">
                        <li><span>Süre</span><strong><?= e($course['duration'] ?: '—') ?></strong></li>
                        <li><span>Ders</span><strong><?= $lessonsCount ?></strong></li>
                        <li><span>Seviye</span><strong><?= e($level) ?></strong></li>
                        <li><span>Format</span><strong><?= e($course['format'] ?? 'Canlı grup') ?></strong></li>
                        <?php if ($weekCount > 0): ?>
                            <li><span>Müfredat</span><strong><?= $weekCount ?> hafta</strong></li>
                        <?php endif; ?>
                    </ul>

                    <?php if ($hasCertificate || $hasInternship || $examCount > 0): ?>
                        <ul class="cd-enroll-notes">
                            <?php if ($hasCertificate): ?><li>Kurs sonunda sertifika</li><?php endif; ?>
                            <?php if ($hasInternship): ?><li>Staj imkanı var</li><?php endif; ?>
                            <?php if ($examCount > 0): ?><li>Sınavlarla ölçüm</li><?php endif; ?>
                        </ul>
                    <?php endif; ?>

                    <a href="<?= e($paymentHref) ?>" class="btn btn-primary cd-enroll-cta">Kursa Kayıt Ol</a>
                    <p class="cd-enroll-hint">Canlı dersler · kayıt arşivi · uzman eğitmen</p>
                </div>
            </aside>
        </div>
    </div>
</section>

<section class="section section-alt showcase-section">
    <div class="container">
        <div class="section-header reveal">
            <h2>Diğer <span class="gradient-text">Kurslar</span></h2>
            <p>Uygulamalı programlarla kariyerinize doğrudan yansıyan beceriler kazanın</p>
        </div>
        <div class="showcase-grid showcase-grid-4 reveal-group">
            <?php
            $others = array_values(array_filter(
                courses(),
                static fn(array $c): bool => ($c['slug'] ?? '') !== ($course['slug'] ?? '')
            ));
            $others = array_slice($others, 0, 4);
            foreach ($others as $i => $other):
            ?>
                <article class="showcase-card showcase-card-compact reveal" data-delay="<?= min($i * 50, 280) ?>">
                    <div class="showcase-card-top">
                        <div class="showcase-media">
                            <?php if (!empty($other['image'])): ?>
                                <?= media_image($other['image'], $other['title'], 'showcase-image') ?>
                            <?php else: ?>
                                <div class="showcase-image-placeholder" aria-hidden="true"></div>
                            <?php endif; ?>
                        </div>
                        <div class="showcase-tags">
                            <span class="tag tag-level"><?= e($other['level'] ?? 'Tüm Seviyeler') ?></span>
                            <span class="tag tag-cat"><?= e($other['category']) ?></span>
                        </div>
                    </div>

                    <div class="showcase-body">
                        <h3><a href="<?= e(course_url($other['slug'])) ?>"><?= e($other['title']) ?></a></h3>
                        <div class="showcase-meta">
                            <span><?= (int) ($other['lessons'] ?? 0) ?> ders</span>
                            <span><?= e($other['format'] ?? 'Canlı grup') ?></span>
                            <span><?= e($other['duration']) ?></span>
                        </div>
                        <div class="showcase-actions">
                            <a href="<?= e(payment_url((string) $other['slug'])) ?>" class="btn btn-primary btn-sm">Kayıt Ol</a>
                            <a href="<?= e(course_url($other['slug'])) ?>" class="btn btn-ghost btn-sm">Detaylar</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="section-footer reveal">
            <a href="<?= url('kurslar') ?>" class="btn btn-outline">Tüm Kursları Gör</a>
        </div>
    </div>
</section>
