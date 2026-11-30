<?php

declare(strict_types=1);

$pageTitle = 'Kurslar';
$pageDescription = 'TimeToLearn canlı kursları. Uzman eğitmenlerle interaktif online eğitim programları.';

?>
<section class="page-hero">
    <div class="container reveal">
        <h1>Programınızı <span class="gradient-text">Seçin</span></h1>
        <p>Uzman eğitmenlerle canlı dersler, kayıt erişimi ve sertifika. Hedefinize uygun programı bulun.</p>
    </div>
</section>

<section class="section courses-page-section">
    <div class="container">
        <div class="catalog-toolbar reveal" data-catalog-filter data-grid="courses-grid">
            <label class="catalog-search">
                <span class="visually-hidden">Kurs ara</span>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" data-catalog-search placeholder="Kurs adına göre ara..." autocomplete="off">
            </label>
            <div class="catalog-filters courses-filter" data-catalog-categories>
                <button type="button" class="filter-btn active" data-filter="all">Tümü</button>
                <?php foreach (course_categories() as $category): ?>
                    <button type="button" class="filter-btn" data-filter="<?= e($category) ?>"><?= e($category) ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="courses-showcase-grid reveal-group" id="courses-grid">
            <?php foreach (courses() as $i => $course): ?>
                <?php
                $searchText = mb_strtolower(
                    ($course['title'] ?? '') . ' ' . ($course['instructor'] ?? '') . ' ' . ($course['category'] ?? ''),
                    'UTF-8'
                );
                ?>
                <article class="showcase-card showcase-card-compact reveal catalog-item"
                         data-category="<?= e($course['category']) ?>"
                         data-search="<?= e($searchText) ?>"
                         data-delay="<?= min($i * 40, 240) ?>">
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
                        <h3><a href="<?= e(course_url($course['slug'])) ?>"><?= e($course['title']) ?></a></h3>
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
        <p class="catalog-empty" data-catalog-empty hidden>Aramanıza uygun kurs bulunamadı.</p>
    </div>
</section>
