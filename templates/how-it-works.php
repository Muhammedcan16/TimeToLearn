<section class="section how-section">
    <div class="container categories-block">
        <div class="section-header reveal">
            <h2>Hangi Alanda <span class="gradient-text">Eğitim</span> Alacaksınız?</h2>
            <p>Canlı kurslarımızı keşfedin, size uygun olanı seçin</p>
        </div>

        <div class="section-carousel courses-carousel reveal" id="courses-carousel"
             data-per-view="4"
             data-per-view-tablet="2"
             data-per-view-mobile="1"
             data-autoplay="5000"
             data-dot-label="Kurs">
            <button class="carousel-btn carousel-prev" type="button" aria-label="Önceki kurslar">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
            </button>

            <div class="carousel-viewport">
                <div class="carousel-track">
                    <?php foreach (courses() as $course): ?>
                        <div class="carousel-slide">
                            <a href="<?= e(course_url($course['slug'])) ?>" class="course-card">
                                <div class="course-card-media">
                                    <?php if (!empty($course['image'])): ?>
                                        <?= media_image($course['image'], $course['title'], 'course-card-image') ?>
                                    <?php else: ?>
                                        <div class="course-card-image-placeholder" aria-hidden="true"></div>
                                    <?php endif; ?>
                                    <span class="course-card-badge">Canlı</span>
                                </div>
                                <div class="course-card-body">
                                    <span class="course-card-category"><?= e($course['category']) ?></span>
                                    <strong><?= e($course['title']) ?></strong>
                                    <span class="course-card-instructor"><?= e($course['instructor']) ?></span>
                                    <div class="course-card-meta">
                                        <span><?= e($course['duration']) ?></span>
                                        <span><?= (int) $course['students'] ?> öğrenci</span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <button class="carousel-btn carousel-next" type="button" aria-label="Sonraki kurslar">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            </button>

            <div class="carousel-dots" role="tablist" aria-label="Kurs slaytları"></div>
        </div>

        <div class="categories-footer reveal">
            <a href="<?= url('kurslar') ?>" class="btn btn-outline">Tüm Kursları Gör</a>
        </div>
    </div>

    <div class="container instructors-block">
        <div class="section-header reveal">
            <h2>Alanında Uzman <span class="gradient-text">Eğitmenler</span></h2>
            <p>Deneyimli eğitmen kadromuzla canlı ve interaktif öğrenme deneyimi</p>
        </div>

        <div class="section-carousel instructors-carousel reveal" id="instructors-carousel"
             data-per-view="3"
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
                                <div class="instructor-carousel-photo-wrap">
                                    <?php render_instructor_photo($instructor, 'instructor-carousel-img'); ?>
                                </div>
                                <div class="instructor-carousel-body">
                                    <h3><?= e($instructor['name']) ?></h3>
                                    <span class="instructor-specialty"><?= e($instructor['specialty']) ?></span>
                                    <div class="instructor-carousel-meta">
                                        <span>★ <?= e((string) $instructor['rating']) ?></span>
                                        <?php $expLabel = format_instructor_experience($instructor['experience'] ?? null); ?>
                                        <?php if ($expLabel !== ''): ?>
                                            <span><?= e($expLabel) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="instructor-stats">
                                        <span><?= (int) $instructor['courses'] ?> kurs</span>
                                        <span><?= number_format((int) $instructor['students'], 0, ',', '.') ?> öğrenci</span>
                                    </div>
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

        <div class="categories-footer reveal">
            <a href="<?= url('egitmenler') ?>" class="btn btn-outline">Tüm Eğitmenleri Gör</a>
        </div>
    </div>
</section>
