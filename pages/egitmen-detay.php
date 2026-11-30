<?php

declare(strict_types=1);

/** @var array $currentInstructor */

if (!isset($currentInstructor) || !is_array($currentInstructor)) {
    http_response_code(404);
    require PAGES_PATH . '/404.php';
    return;
}

$instructor = $currentInstructor;
$bio = trim((string) ($instructor['bio'] ?? ''));
$bioParagraphs = [];
if ($bio !== '') {
    $normalized = str_replace(["\r\n", "\r"], "\n", $bio);
    $chunks = preg_split("/\n{2,}/", $normalized) ?: [];
    $chunks = array_values(array_filter(array_map('trim', $chunks), static fn(string $c): bool => $c !== ''));
    if (count($chunks) <= 1 && str_contains($normalized, "\n")) {
        $chunks = preg_split("/\n+/", $normalized) ?: [];
        $chunks = array_values(array_filter(array_map('trim', $chunks), static fn(string $c): bool => $c !== ''));
    }
    $bioParagraphs = $chunks !== [] ? $chunks : [$bio];
}

$courseList = is_array($instructor['course_list'] ?? null) ? $instructor['course_list'] : [];
$courseCount = (int) ($instructor['courses'] ?? count($courseList));
$rating = (float) ($instructor['rating'] ?? 0);
$ratingLabel = $rating > 0
    ? rtrim(rtrim(number_format($rating, 1, ',', ''), '0'), ',')
    : '';
$experience = format_instructor_experience($instructor['experience'] ?? null, false);
$specialty = trim((string) ($instructor['specialty'] ?? ''));

$firstCourseSlug = '';
foreach ($courseList as $c) {
    if (is_array($c) && !empty($c['slug'])) {
        $firstCourseSlug = (string) $c['slug'];
        break;
    }
}
$ctaHref = $firstCourseSlug !== '' ? course_url($firstCourseSlug) : url('kurslar');

$pageTitle = $instructor['name'];
$pageDescription = $bio !== '' ? $bio : ($specialty !== '' ? $specialty . ' eğitmeni' : 'Eğitmen profili');

$facts = [];
if ($courseCount > 0) {
    $facts[] = ['n' => (string) $courseCount, 'l' => 'Kurs'];
}
if ($ratingLabel !== '') {
    $facts[] = ['n' => $ratingLabel, 'l' => 'Puan'];
}
if ($experience !== '') {
    $facts[] = ['n' => $experience, 'l' => 'Deneyim'];
}

$others = array_values(array_filter(
    instructors(),
    static fn(array $other): bool => ($other['slug'] ?? '') !== ($instructor['slug'] ?? '')
));
$others = array_slice($others, 0, 6);

?>
<section class="id-page">
    <div class="container">
        <div class="id-shell">
            <nav class="id-crumb reveal" aria-label="Breadcrumb">
                <a href="<?= url() ?>">Ana Sayfa</a>
                <span aria-hidden="true">/</span>
                <a href="<?= url('egitmenler') ?>">Eğitmenler</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page"><?= e($instructor['name']) ?></span>
            </nav>

            <header class="id-intro reveal">
                <figure class="id-intro-photo">
                    <?php render_instructor_photo($instructor, 'id-intro-img'); ?>
                </figure>

                <div class="id-intro-body">
                    <?php if ($specialty !== ''): ?>
                        <p class="id-intro-role"><?= e($specialty) ?></p>
                    <?php endif; ?>

                    <h1 class="id-intro-name"><?= e($instructor['name']) ?></h1>

                    <?php if ($facts !== []): ?>
                        <dl class="id-intro-facts">
                            <?php foreach ($facts as $fact): ?>
                                <div>
                                    <dt><?= e($fact['l']) ?></dt>
                                    <dd><?= e($fact['n']) ?></dd>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                    <?php endif; ?>

                    <div class="id-intro-actions">
                        <a href="#kurslar" class="btn btn-primary">Verdiği eğitimler</a>
                        <a href="<?= e($ctaHref) ?>" class="btn btn-outline">Kurslara git</a>
                    </div>
                </div>
            </header>

            <?php if ($bioParagraphs !== []): ?>
                <article class="id-about reveal" id="hakkinda" data-id-tilt>
                    <header class="id-about-head">
                        <h2>Hakkında</h2>
                    </header>
                    <div class="id-about-body">
                        <div class="id-prose">
                            <?php foreach ($bioParagraphs as $i => $para): ?>
                                <p<?= $i === 0 ? ' class="is-lead"' : '' ?>><?= nl2br(e($para)) ?></p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </article>
            <?php endif; ?>

            <article class="id-section reveal" id="kurslar">
                <div class="id-section-head">
                    <h2 class="id-section-title">Verdiği eğitimler</h2>
                </div>

                <?php if ($courseList === []): ?>
                    <p class="id-empty">Bu eğitmene ait yayınlanmış kurs henüz yok.</p>
                <?php else: ?>
                    <div class="id-courses">
                        <?php foreach ($courseList as $i => $course): ?>
                            <?php
                            if (!is_array($course)) {
                                continue;
                            }
                            $slug = (string) ($course['slug'] ?? '');
                            $href = $slug !== '' ? course_url($slug) : url('kurslar');
                            $metaParts = array_values(array_filter([
                                !empty($course['level']) ? (string) $course['level'] : '',
                                !empty($course['format']) ? (string) $course['format'] : '',
                                !empty($course['lessons']) ? ((int) $course['lessons'] . ' ders') : '',
                                !empty($course['duration']) ? (string) $course['duration'] : '',
                            ]));
                            ?>
                            <article class="id-course">
                                <a class="id-course-cover" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
                                    <?php if (!empty($course['image'])): ?>
                                        <?= media_image($course['image'], (string) $course['title'], 'id-course-img') ?>
                                    <?php else: ?>
                                        <span class="id-course-ph"></span>
                                    <?php endif; ?>
                                </a>
                                <div class="id-course-info">
                                    <?php if ($metaParts !== []): ?>
                                        <p class="id-course-meta"><?= e(implode(' · ', $metaParts)) ?></p>
                                    <?php endif; ?>
                                    <h3><a href="<?= e($href) ?>"><?= e((string) ($course['title'] ?? '')) ?></a></h3>
                                    <div class="id-course-actions">
                                        <a class="btn btn-primary btn-sm" href="<?= e($slug !== '' ? payment_url($slug) : register_url()) ?>">Kayıt Ol</a>
                                        <a class="btn btn-ghost btn-sm" href="<?= e($href) ?>">Detaylar</a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>
        </div>
    </div>
</section>

<?php if ($others !== []): ?>
<section class="section id-others">
    <div class="container">
        <div class="id-others-head reveal">
            <p class="id-others-eyebrow">Keşfet</p>
            <h2>Diğer <span class="gradient-text">Eğitmenler</span></h2>
        </div>
        <div class="id-others-grid reveal-group">
            <?php foreach ($others as $i => $other): ?>
                <a href="<?= e(instructor_url($other['slug'])) ?>"
                   class="id-other-card reveal"
                   data-delay="<?= min($i * 40, 200) ?>">
                    <div class="id-other-photo">
                        <?php render_instructor_photo($other, 'id-other-img'); ?>
                    </div>
                    <div class="id-other-copy">
                        <strong><?= e($other['name']) ?></strong>
                        <span><?= e($other['specialty']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="id-others-foot reveal">
            <a href="<?= url('egitmenler') ?>" class="btn btn-outline">Tüm Eğitmenler</a>
        </div>
    </div>
</section>
<?php endif; ?>
