<?php

declare(strict_types=1);

$pageTitle = 'Eğitmenler';
$pageDescription = 'TimeToLearn uzman eğitmen kadrosu. Alanında deneyimli eğitmenlerimizi keşfedin.';

?>
<section class="page-hero">
    <div class="container reveal">
        <h1>Alanında Uzman <span class="gradient-text">Eğitmenler</span></h1>
        <p>Deneyimli eğitmen kadromuzla canlı ve interaktif öğrenme deneyimi yaşayın.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="catalog-toolbar reveal" data-catalog-filter data-grid="instructors-grid">
            <label class="catalog-search">
                <span class="visually-hidden">Eğitmen ara</span>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" data-catalog-search placeholder="Eğitmen adına göre ara..." autocomplete="off">
            </label>
            <div class="catalog-filters courses-filter" data-catalog-categories>
                <button type="button" class="filter-btn active" data-filter="all">Tümü</button>
                <?php foreach (instructor_categories() as $category): ?>
                    <button type="button" class="filter-btn" data-filter="<?= e($category) ?>"><?= e($category) ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="instructors-page-grid reveal-group" id="instructors-grid">
            <?php foreach (instructors() as $i => $instructor): ?>
                <?php
                $searchText = mb_strtolower(
                    ($instructor['name'] ?? '') . ' ' . ($instructor['specialty'] ?? ''),
                    'UTF-8'
                );
                ?>
                <a href="<?= e(instructor_url($instructor['slug'])) ?>"
                   class="instructor-page-card reveal catalog-item"
                   data-category="<?= e($instructor['specialty']) ?>"
                   data-search="<?= e($searchText) ?>"
                   data-delay="<?= $i * 60 ?>">
                    <div class="instructor-page-photo">
                        <?php render_instructor_photo($instructor, 'instructor-page-img'); ?>
                    </div>
                    <div class="instructor-page-body">
                        <h2><?= e($instructor['name']) ?></h2>
                        <span class="instructor-specialty"><?= e($instructor['specialty']) ?></span>
                        <div class="instructor-page-meta">
                            <span>★ <?= e((string) $instructor['rating']) ?></span>
                            <?php $expLabel = format_instructor_experience($instructor['experience'] ?? null); ?>
                            <?php if ($expLabel !== ''): ?>
                                <span><?= e($expLabel) ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="instructor-page-bio"><?= e($instructor['bio']) ?></p>
                        <div class="instructor-stats">
                            <span><?= (int) $instructor['courses'] ?> kurs</span>
                        </div>
                        <span class="instructor-page-link">Profili Gör →</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        <p class="catalog-empty" data-catalog-empty hidden>Aramanıza uygun eğitmen bulunamadı.</p>
    </div>
</section>
