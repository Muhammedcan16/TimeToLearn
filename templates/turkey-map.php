<?php

declare(strict_types=1);

$cityCounts = turkey_map_display_counts();
$cityCountsJson = json_encode($cityCounts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$mapSvgPath = PUBLIC_PATH . '/assets/images/maps/turkey.svg';
$mapSvg = is_readable($mapSvgPath) ? (string) file_get_contents($mapSvgPath) : '';
if ($mapSvg !== '') {
    // Inline SVG: kök sınıfa stiller bağlanır
    $mapSvg = preg_replace('/^<\?xml[^>]*>\s*/', '', $mapSvg) ?? $mapSvg;
    $mapSvg = preg_replace(
        '/<svg([^>]*)>/',
        '<svg$1 class="tr-map-svg" role="img" aria-label="Türkiye iller haritası">',
        $mapSvg,
        1
    ) ?? $mapSvg;
    // Kaynak SVG’deki inline fill, hover stillerini ezer — temizle
    $mapSvg = preg_replace('/\sstyle="fill:[^"]*"/i', '', $mapSvg) ?? $mapSvg;
}
?>
<section class="section turkey-map-section" id="turkiye-haritasi">
    <div class="container">
        <div class="section-header reveal">
            <h2>Türkiye Genelinde Öğrencilerimiz</h2>
        </div>

        <div class="tr-map-wrap reveal"
             id="turkey-map"
             data-city-counts="<?= e((string) $cityCountsJson) ?>">
            <?php if ($mapSvg !== ''): ?>
                <div class="tr-map-canvas" aria-hidden="false">
                    <?= $mapSvg ?>
                </div>
            <?php else: ?>
                <p class="panel-muted">Harita yüklenemedi.</p>
            <?php endif; ?>
            <div class="tr-map-tooltip" id="tr-map-tooltip" hidden role="status"></div>
        </div>
    </div>
</section>
