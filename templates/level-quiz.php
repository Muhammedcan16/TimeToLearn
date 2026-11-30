<?php

declare(strict_types=1);

$quizCourses = array_values(array_map(static function (array $c): array {
    return [
        'slug' => (string) ($c['slug'] ?? ''),
        'title' => (string) ($c['title'] ?? ''),
        'category' => (string) ($c['category'] ?? ''),
        'level' => (string) ($c['level'] ?? 'Başlangıç'),
        'icon' => (string) ($c['icon'] ?? '📘'),
        'duration' => (string) ($c['duration'] ?? ''),
        'url' => course_url((string) ($c['slug'] ?? '')),
    ];
}, courses()));
?>
<section class="section level-quiz-section" id="seviye-tespit">
    <div class="container">
        <div class="level-quiz-banner reveal">
            <div class="level-quiz-banner-copy">
                <h2>Hangi Yazılım Alanında İlerlemelisin?</h2>
                <p>Önce ilgi alanını netleştiriyoruz; ardından seviye testiyle sana uygun eğitim yolunu öneriyoruz.</p>
            </div>
            <button type="button" class="btn btn-primary btn-lg" id="level-quiz-open" data-level-quiz-open>
                Alan Testine Başla
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
            </button>
        </div>
    </div>
</section>

<div class="level-quiz-modal" id="level-quiz-modal" hidden role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="level-quiz-title">
    <div class="level-quiz-backdrop" data-level-quiz-close tabindex="-1"></div>
    <div class="level-quiz-dialog">
        <div class="level-quiz-toolbar">
            <button type="button" class="level-quiz-close" data-level-quiz-close aria-label="Kapat">&times;</button>
        </div>

        <div class="level-quiz-panel" data-panel="intro">
            <h3 id="level-quiz-title">İlerleme Alanı Keşfi</h3>
            <p class="level-quiz-lead">Doğru/yanlış yok. İlgini yansıtan seçenekleri işaretle; önce alanını, sonra istersen seviyeni birlikte bulalım.</p>
            <ul class="level-quiz-levels" aria-label="Olası alanlar">
                <li>Web Frontend</li>
                <li>Backend</li>
                <li>DevOps</li>
                <li>Oyun</li>
                <li>Siber Güvenlik</li>
            </ul>
            <div class="level-quiz-steps-hint">
                <span><strong>1</strong> Alan keşfi</span>
                <span><strong>2</strong> Seviye ölçümü</span>
                <span><strong>3</strong> Eğitim önerisi</span>
            </div>
            <button type="button" class="btn btn-primary btn-lg" data-level-quiz-start>Sorulara Geç</button>
        </div>

        <div class="level-quiz-panel" data-panel="question" hidden>
            <div class="level-quiz-progress" aria-hidden="true">
                <div class="level-quiz-progress-bar" id="level-quiz-progress-bar"></div>
            </div>
            <p class="level-quiz-phase" id="level-quiz-phase">Alan keşfi</p>
            <p class="level-quiz-step" id="level-quiz-step">Soru 1 / 6</p>
            <div class="level-quiz-scene" id="level-quiz-q-scene" aria-hidden="true"></div>
            <h3 class="level-quiz-question" id="level-quiz-question"></h3>
            <div class="level-quiz-options" id="level-quiz-options" role="radiogroup" aria-labelledby="level-quiz-question"></div>
            <div class="level-quiz-nav">
                <button type="button" class="btn btn-outline" data-level-quiz-prev hidden>Geri</button>
                <button type="button" class="btn btn-primary" data-level-quiz-next disabled>Devam</button>
            </div>
        </div>

        <div class="level-quiz-panel" data-panel="area-result" hidden>
            <div class="level-quiz-scene" id="level-quiz-area-scene" aria-hidden="true"></div>
            <p class="level-quiz-phase">Alanın hazır</p>
            <h3 class="level-quiz-result-title" id="level-quiz-area-title"></h3>
            <p class="level-quiz-result-track" id="level-quiz-area-track"></p>
            <p class="level-quiz-result-desc" id="level-quiz-area-desc"></p>
            <p class="level-quiz-result-alt" id="level-quiz-area-alt" hidden></p>
            <div class="level-quiz-bridge">
                <p>Şimdi bu alandaki seviyeni ölçelim; sana uygun kursları birlikte seçelim.</p>
                <button type="button" class="btn btn-primary btn-lg" data-level-quiz-skill-start>
                    Seviye Testine Geç
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                </button>
            </div>
            <div class="level-quiz-result-actions">
                <a href="<?= url('kurslar') ?>" class="btn btn-outline">Kurslara Göz At</a>
                <button type="button" class="btn btn-ghost" data-level-quiz-restart>Başa Dön</button>
            </div>
        </div>

        <div class="level-quiz-panel" data-panel="final-result" hidden>
            <div class="level-quiz-scene" id="level-quiz-final-scene" aria-hidden="true"></div>
            <p class="level-quiz-phase">Sonuç</p>
            <h3 class="level-quiz-result-title" id="level-quiz-final-title"></h3>
            <p class="level-quiz-result-track" id="level-quiz-final-track"></p>
            <p class="level-quiz-result-desc" id="level-quiz-final-desc"></p>
            <div class="level-quiz-badges" id="level-quiz-final-badges"></div>
            <div class="level-quiz-recs" id="level-quiz-recs" hidden>
                <h4>Sana uygun eğitimler</h4>
                <div class="level-quiz-rec-list" id="level-quiz-rec-list"></div>
            </div>
            <div class="level-quiz-result-actions">
                <a href="<?= url('kurslar') ?>" class="btn btn-primary" id="level-quiz-courses-link">Tüm Kurslar</a>
                <a href="<?= url('iletisim') ?>" class="btn btn-outline">Danışmanlık Al</a>
                <button type="button" class="btn btn-ghost" data-level-quiz-restart>Tekrar Dene</button>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="level-quiz-courses-data"><?= json_encode($quizCourses, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
