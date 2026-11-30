<?php

declare(strict_types=1);

/** @var array<string,mixed>|null $currentLivestream */
$stream = $currentLivestream ?? null;
if ($stream === null) {
    http_response_code(404);
    echo '<section class="section"><div class="container"><p>Yayın bulunamadı.</p></div></section>';
    return;
}

$pageTitle = (string) ($stream['title'] ?? 'Canlı Yayın');
$pageDescription = (string) ($stream['summary'] ?? $stream['description'] ?? 'TimeToLearn canlı yayın');
$contactUrl = url('iletisim') . (str_contains(url('iletisim'), '?') ? '&' : '?')
    . http_build_query([
        'konu' => 'Canlı yayın kaydı: ' . (string) ($stream['title'] ?? ''),
    ]);
?>
<section class="page-hero page-hero-compact">
    <div class="container reveal">
        <p class="lv-detail-kicker">
            <a href="<?= e(url('canli-yayinlar')) ?>">← Canlı Yayınlar</a>
        </p>
        <h1><?= e((string) $stream['title']) ?></h1>
        <p>
            <span class="lv-badge lv-badge-<?= e((string) $stream['status']) ?>"><?= e((string) $stream['status_label']) ?></span>
            <span class="lv-price <?= !empty($stream['is_free']) ? 'is-free' : 'is-paid' ?>" style="position:static;display:inline-flex;margin-left:0.4rem;">
                <?= e((string) $stream['price_label']) ?>
            </span>
        </p>
    </div>
</section>

<section class="section">
    <div class="container lv-detail reveal">
        <div class="lv-detail-media">
            <?php if (!empty($stream['cover_url'])): ?>
                <img src="<?= e((string) $stream['cover_url']) ?>" alt="">
            <?php else: ?>
                <div class="lv-card-placeholder lv-detail-placeholder" aria-hidden="true">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="6" width="14" height="12" rx="2"/><path d="m17 10 4-2v8l-4-2v-4z"/></svg>
                </div>
            <?php endif; ?>
        </div>

        <div class="lv-detail-info">
            <ul class="lv-detail-list">
                <?php if (!empty($stream['instructor_name'])): ?>
                    <li><span>Eğitmen</span><strong><?= e((string) $stream['instructor_name']) ?></strong></li>
                <?php endif; ?>
                <?php if (!empty($stream['starts_label'])): ?>
                    <li><span>Başlangıç</span><strong><?= e((string) $stream['starts_label']) ?></strong></li>
                <?php endif; ?>
                <?php if (!empty($stream['starts_ts']) && in_array(($stream['status'] ?? ''), ['scheduled', 'live'], true)): ?>
                    <li>
                        <span>Kalan süre</span>
                        <strong class="lv-countdown"
                                data-lv-countdown
                                data-starts-ts="<?= (int) $stream['starts_ts'] ?>"
                                data-status="<?= e((string) $stream['status']) ?>">
                            <?= e((string) ($stream['countdown_label'] ?? '')) ?>
                        </strong>
                    </li>
                <?php endif; ?>
                <li><span>Katılım</span><strong><?= e((string) $stream['price_label']) ?></strong></li>
                <li><span>Durum</span><strong><?= e((string) $stream['status_label']) ?></strong></li>
            </ul>

            <?php if (!empty($stream['summary'])): ?>
                <p class="lv-detail-summary"><?= e((string) $stream['summary']) ?></p>
            <?php endif; ?>

            <?php if (!empty($stream['description'])): ?>
                <div class="lv-detail-desc"><?= nl2br(e((string) $stream['description'])) ?></div>
            <?php endif; ?>

            <div class="lv-detail-actions">
                <?php if (!empty($stream['can_join'])): ?>
                    <a class="btn btn-primary" href="<?= e((string) $stream['stream_url']) ?>" target="_blank" rel="noopener">
                        Yayına katıl
                    </a>
                <?php elseif (!empty($stream['has_stream_link'])): ?>
                    <span class="btn btn-primary lv-join-locked"
                          role="button"
                          tabindex="0"
                          aria-disabled="true"
                          data-lv-join-locked
                          data-starts-ts="<?= (int) ($stream['starts_ts'] ?? 0) ?>"
                          data-join-url="<?= e((string) $stream['stream_url']) ?>"
                          data-status="<?= e((string) ($stream['status'] ?? 'scheduled')) ?>">
                        Yayına katıl
                        <span class="lv-join-tip" hidden></span>
                    </span>
                <?php elseif (($stream['status'] ?? '') === 'ended' && !empty($stream['recording_url'])): ?>
                    <button type="button"
                            class="btn btn-primary"
                            data-lv-recording
                            data-lv-recording-url="<?= e((string) $stream['recording_url']) ?>"
                            data-lv-recording-title="<?= e((string) ($stream['title'] ?? 'Yayın kaydı')) ?>">
                        Kayıdı izle
                    </button>
                <?php elseif (empty($stream['is_free'])): ?>
                    <a class="btn btn-primary" href="<?= e($contactUrl) ?>">
                        Kayıt olun · <?= e((string) $stream['price_label']) ?>
                    </a>
                <?php elseif (($stream['status'] ?? '') === 'scheduled'): ?>
                    <span class="btn btn-outline" aria-disabled="true">Yayın saatinde link burada görünür</span>
                <?php else: ?>
                    <span class="btn btn-outline" aria-disabled="true">Bu yayın sona erdi</span>
                <?php endif; ?>
                <a class="btn btn-outline" href="<?= e(url('canli-yayinlar')) ?>">Tüm yayınlar</a>
            </div>
        </div>
    </div>
</section>
