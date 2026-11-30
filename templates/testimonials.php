<?php
$testimonials = function_exists('site_testimonials') ? site_testimonials() : ($config['testimonials'] ?? []);
if (!is_array($testimonials) || $testimonials === []) {
    return;
}
?>
<section class="section testimonials-section">
    <div class="container">
        <div class="section-header reveal">
            <h2>Yüzlerce Öğrenen Bizimle</h2>
            <p>Canlı derslerde ilerleyen öğrencilerin gerçek geri bildirimleri</p>
        </div>

        <div class="testimonials-carousel reveal" id="testimonials-carousel">
            <button class="carousel-btn carousel-prev" type="button" aria-label="Önceki yorumlar">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
            </button>

            <div class="testimonials-viewport">
                <div class="testimonials-track">
                    <?php foreach ($testimonials as $testimonial): ?>
                        <?php
                        $rating = max(1, min(5, (int) ($testimonial['rating'] ?? 5)));
                        $stars = str_repeat('★', $rating);
                        ?>
                        <div class="testimonial-slide">
                            <blockquote class="testimonial-card">
                                <div class="testimonial-body">
                                    <div class="stars" aria-label="<?= $rating ?> üzerinden 5"><?= e($stars) ?></div>
                                    <p class="testimonial-quote"><?= e((string) ($testimonial['text'] ?? '')) ?></p>
                                </div>
                                <footer class="testimonial-author">
                                    <div class="testimonial-avatar testimonial-avatar-<?= (int) ($testimonial['color'] ?? 1) ?>" aria-hidden="true">
                                        <?= e((string) ($testimonial['initials'] ?? '')) ?>
                                    </div>
                                    <div class="testimonial-meta">
                                        <strong><?= e((string) ($testimonial['name'] ?? '')) ?></strong>
                                        <span><?= e((string) ($testimonial['role'] ?? '')) ?></span>
                                    </div>
                                </footer>
                            </blockquote>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <button class="carousel-btn carousel-next" type="button" aria-label="Sonraki yorumlar">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            </button>

            <div class="carousel-dots" role="tablist" aria-label="Yorum slaytları"></div>
        </div>
    </div>
</section>
