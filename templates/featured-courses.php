<?php

$allCourses = courses();
$featured = array_values(array_filter($allCourses, static fn(array $c): bool => !empty($c['featured'])));
$rest = array_values(array_filter($allCourses, static fn(array $c): bool => empty($c['featured'])));
$showcase = array_values(array_merge($featured, $rest));

if ($showcase === []) {
    return;
}

$perPage = 8; // 4 sütun × 2 sıra
$pages = array_chunk($showcase, $perPage);
$pageCount = count($pages);
$multiPage = $pageCount > 1;

?>
<section class="section showcase-section" id="populer-kurslar">
    <div class="container">
        <div class="section-header reveal">
            <h2>Canlı Eğitmenler, Gerçek Projeler</h2>
            <p>Uygulamalı programlarla kariyerinize doğrudan yansıyan beceriler kazanın</p>
        </div>

        <div class="section-carousel courses-pages-carousel reveal<?= $multiPage ? ' is-multipage' : '' ?>"
             id="courses-showcase-carousel"
             data-per-view="1"
             data-per-view-tablet="1"
             data-per-view-mobile="1"
             data-autoplay="<?= $multiPage ? '4500' : '0' ?>"
             data-dot-label="Kurs grubu">
            <div class="carousel-viewport">
                <div class="carousel-track">
                    <?php foreach ($pages as $pageIndex => $pageCourses): ?>
                        <div class="carousel-slide">
                            <div class="showcase-grid showcase-grid-4 courses-page-grid">
                                <?php foreach ($pageCourses as $course): ?>
                                    <article class="showcase-card showcase-card-compact">
                                        <div class="showcase-card-top">
                                            <div class="showcase-media">
                                                <?php if (!empty($course['image'])): ?>
                                                    <?= media_image($course['image'], $course['title'], 'showcase-image') ?>
                                                <?php else: ?>
                                                    <div class="showcase-image-placeholder" aria-hidden="true"></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="showcase-tags">
                                                <span class="tag tag-level"><?= e($course['level'] ?? 'Tüm Seviyeler') ?></span>
                                                <span class="tag tag-cat"><?= e($course['category']) ?></span>
                                            </div>
                                        </div>

                                        <div class="showcase-body">
                                            <h3>
                                                <a href="<?= e(course_url($course['slug'])) ?>"><?= e($course['title']) ?></a>
                                            </h3>
                                            <div class="showcase-meta">
                                                <span><?= (int) ($course['lessons'] ?? 0) ?> ders</span>
                                                <span><?= e($course['format'] ?? 'Canlı grup') ?></span>
                                                <span><?= e($course['duration']) ?></span>
                                            </div>

                                            <?php if (!empty($course['outcomes'])): ?>
                                                <ul class="showcase-outcomes">
                                                    <?php foreach (array_slice($course['outcomes'], 0, 3) as $outcome): ?>
                                                        <li><?= e($outcome) ?></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>

                                            <div class="showcase-actions">
                                                <a href="<?= e(payment_url((string) $course['slug'])) ?>" class="btn btn-primary btn-sm">Kayıt Ol</a>
                                                <a href="<?= e(course_url($course['slug'])) ?>" class="btn btn-ghost btn-sm">Detaylar</a>
                                            </div>

                                            <div class="showcase-foot">
                                                <span>Canlı</span>
                                                <span><?= e($course['instructor']) ?></span>
                                                <span><?= (int) $course['students'] ?> öğrenci</span>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($multiPage): ?>
                <div class="carousel-dots courses-pages-dots" role="tablist" aria-label="Kurs grupları"></div>
                <p class="courses-pages-hint" aria-hidden="true">Programları keşfedin · kartlara tıklayın</p>
            <?php endif; ?>
        </div>

        <div class="section-footer reveal">
            <a href="<?= url('kurslar') ?>" class="btn btn-outline btn-courses-cta">Tüm Kursları Gör</a>
        </div>
    </div>
</section>
