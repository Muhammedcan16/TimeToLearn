<?php

declare(strict_types=1);

$pageTitle = 'Canlı Yayınlar';
$pageDescription = 'Herkese açık ücretli ve ücretsiz canlı yayınlar. Planlanan, canlı ve geçmiş yayınları keşfedin.';

$filter = trim((string) ($_GET['filtre'] ?? 'all'));
$allowedFilters = ['all', 'live', 'upcoming', 'free', 'paid', 'ended'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

$streams = livestreams_public($filter);
$allStreams = livestreams_public('all');
$liveCount = count(array_filter($allStreams, static fn(array $s): bool => $s['status'] === 'live'));
$upcomingCount = count(array_filter($allStreams, static fn(array $s): bool => $s['status'] === 'scheduled'));
?>
<section class="page-hero">
    <div class="container reveal">
        <h1>Canlı <span class="gradient-text">Yayınlar</span></h1>
        <p>Herkese açık ücretli ve ücretsiz canlı yayınlar. Canlı olanlara katılın, yaklaşanları takip edin.</p>
        <?php if ($liveCount > 0): ?>
            <a class="btn btn-primary" href="<?= e(url('canli-yayinlar?filtre=live')) ?>">
                <?= (int) $liveCount ?> yayın şu an canlı
            </a>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="catalog-toolbar reveal lv-toolbar">
            <div class="catalog-filters courses-filter" role="tablist" aria-label="Yayın filtresi">
                <?php
                $filters = [
                    'all' => 'Tümü',
                    'live' => 'Canlı' . ($liveCount > 0 ? ' (' . $liveCount . ')' : ''),
                    'upcoming' => 'Yaklaşan' . ($upcomingCount > 0 ? ' (' . $upcomingCount . ')' : ''),
                    'free' => 'Ücretsiz',
                    'paid' => 'Ücretli',
                    'ended' => 'Geçmiş',
                ];
                foreach ($filters as $key => $label):
                    $href = $key === 'all' ? url('canli-yayinlar') : url('canli-yayinlar?filtre=' . rawurlencode($key));
                    ?>
                    <a class="filter-btn<?= $filter === $key ? ' active' : '' ?>" href="<?= e($href) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($streams === []): ?>
            <div class="lv-empty reveal">
                <h2>Henüz yayın yok</h2>
                <p>
                    <?php if ($filter !== 'all'): ?>
                        Bu filtreye uygun yayın bulunamadı. Tüm yayınlara bakabilirsiniz.
                    <?php else: ?>
                        Yakında herkese açık canlı yayınlar burada listelenecek.
                    <?php endif; ?>
                </p>
                <?php if ($filter !== 'all'): ?>
                    <a class="btn btn-outline" href="<?= e(url('canli-yayinlar')) ?>">Tümünü göster</a>
                <?php else: ?>
                    <a class="btn btn-primary" href="<?= e(url('kurslar')) ?>">Kurslara göz at</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="lv-grid reveal-group">
                <?php foreach ($streams as $i => $stream): ?>
                    <article class="lv-card reveal" data-delay="<?= min($i * 50, 250) ?>">
                        <a class="lv-card-media" href="<?= e((string) $stream['url']) ?>">
                            <?php if (!empty($stream['cover_url'])): ?>
                                <img src="<?= e((string) $stream['cover_url']) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <div class="lv-card-placeholder" aria-hidden="true">
                                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="6" width="14" height="12" rx="2"/><path d="m17 10 4-2v8l-4-2v-4z"/></svg>
                                </div>
                            <?php endif; ?>
                            <span class="lv-badge lv-badge-<?= e((string) $stream['status']) ?>"><?= e((string) $stream['status_label']) ?></span>
                            <span class="lv-price <?= !empty($stream['is_free']) ? 'is-free' : 'is-paid' ?>">
                                <?= e((string) $stream['price_label']) ?>
                            </span>
                        </a>
                        <div class="lv-card-body">
                            <h2><a href="<?= e((string) $stream['url']) ?>"><?= e((string) $stream['title']) ?></a></h2>
                            <?php if (!empty($stream['summary'])): ?>
                                <p><?= e((string) $stream['summary']) ?></p>
                            <?php endif; ?>
                            <div class="lv-card-meta">
                                <?php if (!empty($stream['instructor_name'])): ?>
                                    <span><?= e((string) $stream['instructor_name']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($stream['starts_label'])): ?>
                                    <span><?= e((string) $stream['starts_label']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($stream['starts_ts']) && in_array(($stream['status'] ?? ''), ['scheduled', 'live'], true)): ?>
                                <p class="lv-countdown"
                                   data-lv-countdown
                                   data-starts-ts="<?= (int) $stream['starts_ts'] ?>"
                                   data-status="<?= e((string) $stream['status']) ?>">
                                    <?= e((string) ($stream['countdown_label'] ?? '')) ?>
                                </p>
                            <?php endif; ?>
                            <div class="lv-card-actions">
                                <a class="btn btn-primary btn-sm" href="<?= e((string) $stream['url']) ?>">Detay</a>
                                <?php if (!empty($stream['can_join'])): ?>
                                    <a class="btn btn-outline btn-sm" href="<?= e((string) $stream['stream_url']) ?>" target="_blank" rel="noopener">Katıl</a>
                                <?php elseif (!empty($stream['has_stream_link'])): ?>
                                    <span class="btn btn-outline btn-sm lv-join-locked"
                                          role="button"
                                          tabindex="0"
                                          aria-disabled="true"
                                          data-lv-join-locked
                                          data-starts-ts="<?= (int) ($stream['starts_ts'] ?? 0) ?>"
                                          data-join-url="<?= e((string) $stream['stream_url']) ?>"
                                          data-status="<?= e((string) ($stream['status'] ?? 'scheduled')) ?>">
                                        Katıl
                                        <span class="lv-join-tip" hidden></span>
                                    </span>
                                <?php elseif (($stream['status'] ?? '') === 'ended' && !empty($stream['recording_url'])): ?>
                                    <button type="button"
                                            class="btn btn-outline btn-sm"
                                            data-lv-recording
                                            data-lv-recording-url="<?= e((string) $stream['recording_url']) ?>"
                                            data-lv-recording-title="<?= e((string) ($stream['title'] ?? 'Yayın kaydı')) ?>">
                                        Kayıt İzle
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
