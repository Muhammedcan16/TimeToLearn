<?php

declare(strict_types=1);

$pageTitle = 'Eğitimlerden Kesitler';
$pageDescription = 'Canlı eğitimlerimizden örnek kesitler. Ders atmosferini ve eğitmen kalitesini keşfedin.';

?>
<section class="page-hero">
    <div class="container reveal">
        <h1>Eğitimlerden <span class="gradient-text">Kesitler</span></h1>
        <p>Canlı derslerimizden kısa önizlemelerle öğrenme deneyimimizi yakından görün.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="catalog-toolbar reveal" data-catalog-filter data-grid="kesitler-grid">
            <label class="catalog-search">
                <span class="visually-hidden">Kesit ara</span>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" data-catalog-search placeholder="Kesit veya eğitmen adına göre ara..." autocomplete="off">
            </label>
            <div class="catalog-filters courses-filter" data-catalog-categories>
                <button type="button" class="filter-btn active" data-filter="all">Tümü</button>
                <?php foreach (kesit_categories() as $category): ?>
                    <button type="button" class="filter-btn" data-filter="<?= e($category) ?>"><?= e($category) ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="kesitler-grid reveal-group" id="kesitler-grid">
            <?php foreach (kesitler() as $i => $kesit): ?>
                <?php
                $searchText = mb_strtolower(
                    ($kesit['title'] ?? '') . ' ' . ($kesit['instructor'] ?? '') . ' ' . ($kesit['category'] ?? ''),
                    'UTF-8'
                );
                $embed = $kesit['video_embed'] ?? null;
                $thumb = $kesit['video_thumb'] ?? null;
                $rawVideo = trim((string) ($kesit['video'] ?? ''));
                $watchUrl = $embed;
                if ($watchUrl === null && $rawVideo !== '') {
                    $watchUrl = preg_match('#^https?://#i', $rawVideo)
                        ? $rawVideo
                        : 'https://www.youtube.com/embed/' . rawurlencode($rawVideo);
                }
                $canWatch = $watchUrl !== null && $watchUrl !== '';
                ?>
                <article class="kesit-card reveal catalog-item"
                         data-category="<?= e($kesit['category']) ?>"
                         data-search="<?= e($searchText) ?>"
                         data-delay="<?= min($i * 50, 250) ?>">
                    <?php if ($canWatch): ?>
                        <button type="button"
                                class="kesit-media kesit-media-trigger"
                                data-lv-recording
                                data-lv-recording-url="<?= e((string) $watchUrl) ?>"
                                data-lv-recording-title="<?= e((string) ($kesit['title'] ?? 'Kesit')) ?>"
                                aria-label="<?= e('İzle: ' . (string) ($kesit['title'] ?? 'Kesit')) ?>">
                            <?php if (!empty($kesit['image'])): ?>
                                <?= media_image($kesit['image'], $kesit['title'], 'kesit-image') ?>
                            <?php elseif ($thumb): ?>
                                <img class="kesit-image" src="<?= e($thumb) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <div class="kesit-placeholder" aria-hidden="true"></div>
                            <?php endif; ?>
                            <span class="kesit-play" aria-hidden="true">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor"><polygon points="5,3 19,12 5,21"/></svg>
                            </span>
                            <?php if (!empty($kesit['duration'])): ?>
                                <span class="kesit-duration"><?= e($kesit['duration']) ?></span>
                            <?php endif; ?>
                        </button>
                    <?php else: ?>
                        <div class="kesit-media">
                            <?php if (!empty($kesit['image'])): ?>
                                <?= media_image($kesit['image'], $kesit['title'], 'kesit-image') ?>
                            <?php elseif ($thumb): ?>
                                <img class="kesit-image" src="<?= e($thumb) ?>" alt="<?= e($kesit['title']) ?>" loading="lazy">
                                <span class="kesit-play" aria-hidden="true">
                                    <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor"><polygon points="5,3 19,12 5,21"/></svg>
                                </span>
                                <?php if (!empty($kesit['duration'])): ?>
                                    <span class="kesit-duration"><?= e($kesit['duration']) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="kesit-placeholder">
                                    <span class="kesit-play" aria-hidden="true">
                                        <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor"><polygon points="5,3 19,12 5,21"/></svg>
                                    </span>
                                    <span class="kesit-duration"><?= e($kesit['duration'] ?? '') ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <div class="kesit-body">
                        <span class="kesit-category"><?= e($kesit['category']) ?></span>
                        <h2><?= e($kesit['title']) ?></h2>
                        <p><?= e($kesit['description']) ?></p>
                        <div class="kesit-meta">
                            <span><?= e($kesit['instructor']) ?></span>
                            <span><?= e($kesit['duration']) ?></span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="catalog-empty" data-catalog-empty hidden>Aramanıza uygun kesit bulunamadı.</p>
    </div>
</section>

<?php render_template('cta'); ?>
