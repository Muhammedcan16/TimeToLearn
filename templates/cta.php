<section class="section kesitler-cta-section<?= (($GLOBALS['currentPage'] ?? '') === 'home') ? ' cta-section' : '' ?>">
    <div class="container reveal">
        <div class="kesitler-cta">
            <div class="kesitler-cta-bg" aria-hidden="true">
                <span class="kesitler-cta-orb kesitler-cta-orb--a"></span>
                <span class="kesitler-cta-orb kesitler-cta-orb--b"></span>
                <div class="kesitler-cta-grid"></div>
            </div>

            <div class="kesitler-cta-layout">
                <div class="kesitler-cta-copy">
                    <h2>Canlı Eğitime Katılmak İster Misiniz?</h2>
                    <p>Programları inceleyin, size uygun kursa kayıt olun. Canlı derslerde eğitmenle birebir ilerleyin.</p>

                    <ul class="kesitler-cta-points">
                        <li>
                            <span class="kesitler-cta-point-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                            </span>
                            Canlı online ders
                        </li>
                        <li>
                            <span class="kesitler-cta-point-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M15.5 13.5 17 22l-5-2-5 2 1.5-8.5"/></svg>
                            </span>
                            Sertifika
                        </li>
                        <li>
                            <span class="kesitler-cta-point-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 7h20v14H2z"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/><path d="M12 12v4"/><path d="M10 14h4"/></svg>
                            </span>
                            Staj imkânı
                        </li>
                    </ul>

                    <div class="kesitler-cta-actions">
                        <a href="<?= e(url('kurslar')) ?>" class="btn btn-white btn-lg">
                            Kursları Gör
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </a>
                        <a href="<?= url('egitmenler') ?>" class="btn btn-glass btn-lg">Eğitmenleri Gör</a>
                    </div>
                </div>

                <div class="kesitler-cta-visual" aria-hidden="true">
                    <div class="kesitler-cta-stage kesitler-cta-stage--benefits">
                        <div class="kesitler-benefit kesitler-benefit--cert">
                            <div class="kesitler-benefit-sheet">
                                <div class="kesitler-benefit-seal">TTL</div>
                                <p class="kesitler-benefit-brand">TimeToLearn</p>
                                <p class="kesitler-benefit-label">Tamamlama Sertifikası</p>
                                <div class="kesitler-benefit-line"></div>
                                <div class="kesitler-benefit-line is-short"></div>
                                <p class="kesitler-benefit-meta">Canlı eğitim · Proje teslimi</p>
                            </div>
                            <span class="kesitler-benefit-tag">Sertifika</span>
                        </div>

                        <div class="kesitler-benefit kesitler-benefit--intern">
                            <div class="kesitler-benefit-card">
                                <div class="kesitler-intern-icon">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 7h20v14H2z"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/><path d="M12 12v4"/><path d="M10 14h4"/></svg>
                                </div>
                                <strong>Staj imkânı</strong>
                                <p>Uygun programlarda gerçek proje deneyimi</p>
                                <div class="kesitler-intern-bars" aria-hidden="true">
                                    <i></i><i></i><i></i>
                                </div>
                            </div>
                            <span class="kesitler-benefit-tag is-teal">Staj</span>
                        </div>

                        <div class="kesitler-benefit-path">
                            <span>Ders</span>
                            <em></em>
                            <span>Sertifika</span>
                            <em></em>
                            <span>Staj</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php
        $pageKey = (string) ($GLOBALS['currentPage'] ?? ($currentPage ?? ''));
        $partnerLogos = $pageKey === 'home' && function_exists('partner_logos') ? partner_logos() : [];
        if ($partnerLogos !== []):
        ?>
        <div class="partner-logos reveal" aria-label="Referans kurumlar">
            <p class="partner-logos-label">Referans kurumlar</p>
            <div class="partner-logos-viewport">
                <div class="partner-logos-track">
                    <?php foreach ([0, 1] as $loop): ?>
                        <?php foreach ($partnerLogos as $logo): ?>
                            <div class="partner-logo-item"<?= $loop === 1 ? ' aria-hidden="true"' : '' ?>>
                                <?php if (!empty($logo['url'])): ?>
                                    <a href="<?= e((string) $logo['url']) ?>" target="_blank" rel="noopener noreferrer" tabindex="<?= $loop === 1 ? '-1' : '0' ?>">
                                        <img src="<?= e(media_url((string) $logo['image'])) ?>" alt="<?= e((string) ($logo['name'] ?? 'Referans')) ?>" loading="lazy">
                                    </a>
                                <?php else: ?>
                                    <img src="<?= e(media_url((string) $logo['image'])) ?>" alt="<?= e((string) ($logo['name'] ?? 'Referans')) ?>" loading="lazy">
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>
