<section class="section instructors-home-section" id="egitmenler-home">
    <div class="container">
        <div class="section-header reveal">
            <h2>Okulumuzun Merkezinde Eğitmenler Var</h2>
            <p>Sektör deneyimli eğitmenlerle canlı, geri bildirim odaklı öğrenme</p>
        </div>

        <div class="section-carousel instructors-carousel reveal" id="instructors-carousel"
             data-per-view="4"
             data-per-view-tablet="2"
             data-per-view-mobile="1"
             data-autoplay="6000"
             data-dot-label="Eğitmen">
            <button class="carousel-btn carousel-prev" type="button" aria-label="Önceki eğitmenler">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
            </button>

            <div class="carousel-viewport">
                <div class="carousel-track">
                    <?php foreach (instructors() as $instructor): ?>
                        <div class="carousel-slide">
                            <a href="<?= e(instructor_url($instructor['slug'])) ?>" class="instructor-carousel-card">
                                <div class="instructor-carousel-photo">
                                    <?php render_instructor_photo($instructor, 'instructor-carousel-img'); ?>
                                </div>
                                <div class="instructor-carousel-body">
                                    <strong><?= e($instructor['name']) ?></strong>
                                    <span class="instructor-carousel-title"><?= e($instructor['specialty'] ?? '') ?></span>
                                    <?php if (!empty($instructor['bio'])): ?>
                                        <p class="instructor-carousel-quote">“<?= e(mb_strimwidth($instructor['bio'], 0, 110, '…')) ?>”</p>
                                    <?php endif; ?>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <button class="carousel-btn carousel-next" type="button" aria-label="Sonraki eğitmenler">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            </button>

            <div class="carousel-dots" role="tablist" aria-label="Eğitmen slaytları"></div>
        </div>

        <div class="section-footer reveal">
            <a href="<?= url('egitmenler') ?>" class="btn btn-outline">Tüm Eğitmenler</a>
        </div>
    </div>
</section>
