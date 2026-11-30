    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div class="footer-brand">
                <?= brand_logo_html('full', 'logo footer-logo') ?>
                <p class="footer-desc">
                    Canlı eğitmenler, gerçek projeler ve sertifikalı programlarla öğrenme yolculuğunuz.
                </p>
                <a class="footer-whatsapp" href="https://wa.me/<?= e(preg_replace('/\D+/', '', $config['contact']['phone'])) ?>" target="_blank" rel="noopener">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20 3.9A10 10 0 0 0 3.3 17.6L2 22l4.5-1.2A10 10 0 1 0 20 3.9zm-8 16.1a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-2.6.7.7-2.5-.2-.3A8.2 8.2 0 1 1 12 20zm4.5-6.1c-.2-.1-1.4-.7-1.6-.8s-.4-.1-.5.1-.6.8-.7.9-.3.2-.5.1a6.7 6.7 0 0 1-2-1.2 7.4 7.4 0 0 1-1.4-1.7c-.1-.3 0-.4.1-.5l.4-.4.2-.3a.4.4 0 0 0 0-.5l-.8-1.9c-.2-.5-.4-.4-.5-.4h-.5a1 1 0 0 0-.7.3 2.9 2.9 0 0 0-.9 2.2 5 5 0 0 0 1 2.6 11.5 11.5 0 0 0 4.4 3.9c.6.2 1 .4 1.4.5a3.3 3.3 0 0 0 1.5.1 2.5 2.5 0 0 0 1.6-1.1 2 2 0 0 0 .1-1.1c-.1-.1-.2-.1-.4-.2z"/></svg>
                    WhatsApp: <?= e($config['contact']['phone']) ?>
                </a>
            </div>

            <div class="footer-links">
                <h4>Okul</h4>
                <a href="<?= url() ?>">Ana Sayfa</a>
                <a href="<?= url('egitmenler') ?>">Eğitmenler</a>
                <a href="<?= url('kesitler') ?>">Kesitler</a>
                <a href="<?= url('canli-yayinlar') ?>">Canlı Yayınlar</a>
                <a href="<?= url('hakkimizda') ?>">Hakkımızda</a>
                <a href="<?= url() ?>#sss">SSS</a>
                <a href="<?= url('iletisim') ?>">İletişim</a>
                <a href="<?= url() ?>#on-gorusme">Ön Görüşme</a>
            </div>

            <div class="footer-links">
                <h4>Kurslar</h4>
                <a href="<?= url('kurslar') ?>">Tüm Kurslar</a>
                <?php foreach (array_slice(course_categories(), 0, 6) as $category): ?>
                    <a href="<?= url('kurslar') ?>"><?= e($category) ?></a>
                <?php endforeach; ?>
            </div>

            <div class="footer-links">
                <h4>Hesap</h4>
                <?php if (auth_is('student')): ?>
                    <a href="<?= e(student_panel_url()) ?>">Öğrenci Paneli</a>
                    <a href="<?= e(logout_url('student')) ?>">Çıkış Yap</a>
                <?php else: ?>
                    <a href="<?= e(login_url()) ?>">Giriş Yap</a>
                    <a href="<?= e(register_url()) ?>">Kayıt Ol</a>
                <?php endif; ?>
                <a href="<?= url('iletisim') ?>">Randevu Al</a>
            </div>

            <div class="footer-verify">
                <h4>Sertifika Sorgula</h4>
                <p>Seri numarasını girerek belgenin geçerliliğini kontrol edin.</p>
                <form class="footer-verify-form" method="get" action="<?= e(form_get_action('sertifika-dogrula')) ?>">
                    <?= form_route_field('sertifika-dogrula') ?>
                    <label class="visually-hidden" for="footer-seri">Seri numarası</label>
                    <input id="footer-seri" type="text" name="seri" required
                           placeholder="TTL-2026-XXXXXXXX"
                           autocomplete="off" spellcheck="false">
                    <button type="submit" class="btn btn-primary btn-sm">Gir</button>
                </form>
                <a class="footer-verify-link" href="<?= e(url('sertifika-dogrula')) ?>">Doğrulama sayfası →</a>
                <div class="footer-partners" aria-label="Ödeme ve iş ortakları">
                    <?php
                    $footerLogos = [
                        ['file' => 'paytr-logo.png', 'alt' => 'PayTR', 'w' => 90, 'h' => 15],
                        ['file' => 'toplanalim-logo.png', 'alt' => 'Toplanalım', 'w' => 90, 'h' => 22],
                        ['file' => 'yazilim-xyz-logo.png', 'alt' => 'Yazılım XYZ', 'w' => 90, 'h' => 25],
                    ];
                    foreach ($footerLogos as $logo):
                        $logoPath = PUBLIC_PATH . '/assets/images/brand/' . $logo['file'];
                        $logoVer = is_file($logoPath) ? (int) filemtime($logoPath) : time();
                        ?>
                        <img
                            src="<?= e(asset('images/brand/' . $logo['file'])) ?>?v=<?= $logoVer ?>"
                            alt="<?= e($logo['alt']) ?>"
                            width="<?= (int) $logo['w'] ?>"
                            height="<?= (int) $logo['h'] ?>"
                            loading="lazy"
                            decoding="async"
                        >
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="container footer-bottom">
            <p>&copy; <?= date('Y') ?> <?= e($config['name']) ?></p>
            <nav class="footer-legal" aria-label="Yasal">
                <a href="<?= url('gizlilik-politikasi') ?>">Gizlilik Politikası</a>
                <a href="<?= url('kullanim-sartlari') ?>">Kullanım Şartları</a>
                <a href="<?= url('kvkk-aydinlatma-metni') ?>">KVKK Aydınlatma Metni</a>
                <button type="button" class="footer-legal-btn" id="yasal-bilgiler-open" aria-haspopup="dialog" aria-controls="yasal-bilgiler-modal">
                    Yasal Bilgiler
                </button>
                <a href="<?= url('iletisim') ?>">İletişim</a>
            </nav>
        </div>
    </footer>

    <?php $company = $config['company'] ?? []; ?>
    <div class="lv-recording-modal" id="lv-recording-modal" hidden role="dialog" aria-modal="true" aria-labelledby="lv-recording-title">
        <div class="lv-recording-backdrop" data-lv-recording-close></div>
        <div class="lv-recording-dialog" role="document">
            <header class="lv-recording-head">
                <h2 id="lv-recording-title">Yayın kaydı</h2>
                <button type="button" class="lv-recording-close" data-lv-recording-close aria-label="Kapat">×</button>
            </header>
            <div class="lv-recording-frame" id="lv-recording-frame"></div>
        </div>
    </div>

    <div class="legal-modal" id="yasal-bilgiler-modal" hidden role="dialog" aria-modal="true" aria-labelledby="yasal-bilgiler-title">
        <div class="legal-modal-backdrop" data-yasal-close></div>
        <div class="legal-modal-dialog" role="document">
            <button type="button" class="legal-modal-close" data-yasal-close aria-label="Kapat">×</button>
            <p class="legal-modal-notice">
                5651 sayılı kanun 3. maddesi gereğince ticari bilgilerimiz sayfada mevcuttur.
            </p>
            <div class="vergi-levhasi">
                <header class="vergi-levhasi-head">
                    <span class="vergi-levhasi-badge">VERGİ LEVHASI</span>
                    <h2 id="yasal-bilgiler-title">Ticari Bilgiler</h2>
                    <p>5651 sayılı kanun 3. maddesine göre</p>
                </header>
                <dl class="vergi-levhasi-grid">
                    <div>
                        <dt>Marka Ünvanı</dt>
                        <dd><?= e($company['brand_title'] ?? '') ?></dd>
                    </div>
                    <div>
                        <dt>Sorumlu Kişi(ler)</dt>
                        <dd><?= e($company['responsible'] ?? '') ?></dd>
                    </div>
                    <div>
                        <dt>Vergi No</dt>
                        <dd><?= e($company['tax_no'] ?? '') ?></dd>
                    </div>
                    <div>
                        <dt>Telefon</dt>
                        <dd>
                            <a href="tel:<?= e(preg_replace('/\s+/', '', $company['phone'] ?? '')) ?>">
                                <?= e($company['phone'] ?? '') ?>
                            </a>
                        </dd>
                    </div>
                    <div class="is-full">
                        <dt>Adres</dt>
                        <dd><?= e($company['address'] ?? '') ?></dd>
                    </div>
                    <div class="is-full">
                        <dt>E-posta</dt>
                        <dd>
                            <a href="mailto:<?= e($company['email'] ?? '') ?>">
                                <?= e($company['email'] ?? '') ?>
                            </a>
                        </dd>
                    </div>
                    <div class="is-full">
                        <dt>Sunulan Faaliyet Adı</dt>
                        <dd><?= e($company['activity'] ?? '') ?></dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

    <div class="gc-widget" id="gc-widget"
         data-api="<?= e(url('api/guest-chat.php')) ?>"
         data-csrf="<?= e(auth_csrf_token()) ?>"
         data-appointment="<?= e(url('iletisim')) ?>">
        <button type="button" class="gc-launcher" id="gc-launcher" aria-expanded="false" aria-controls="gc-panel">
            <span class="gc-launcher-dot" id="gc-online-dot" hidden></span>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 11.5a8.5 8.5 0 0 1-12.3 7.6L3 21l1.9-5.5A8.5 8.5 0 1 1 21 11.5z"/>
            </svg>
            <span class="gc-launcher-label" id="gc-launcher-label">Canlı Destek</span>
        </button>

        <div class="gc-backdrop" id="gc-backdrop" hidden></div>
        <div class="gc-panel" id="gc-panel" hidden role="dialog" aria-modal="true" aria-labelledby="gc-panel-title">
            <header class="gc-panel-head">
                <div>
                    <h2 id="gc-panel-title">Müşteri Temsilcisi</h2>
                    <p class="gc-panel-sub" id="gc-panel-sub">Size yardımcı olalım</p>
                </div>
                <button type="button" class="gc-panel-close" id="gc-panel-close" aria-label="Kapat">×</button>
            </header>

            <div class="gc-panel-body" id="gc-step-intro">
                <p class="gc-intro-status" id="gc-intro-status" data-online="0">Temsilci durumu kontrol ediliyor…</p>
                <p id="gc-intro-copy">Ad soyad ve telefonunuzu yazın. Çevrimiçi temsilci varsa canlı görüşmeye bağlanır, yoksa SSS ile devam edersiniz.</p>
                <form id="gc-start-form" class="gc-form">
                    <label for="gc-name">Ad Soyad</label>
                    <input id="gc-name" name="name" type="text" required autocomplete="name" maxlength="120" placeholder="Adınız Soyadınız">
                    <label for="gc-phone">Telefon</label>
                    <input id="gc-phone" name="phone" type="tel" required autocomplete="tel" maxlength="32" placeholder="05xx xxx xx xx">
                    <p class="gc-error" id="gc-start-error" hidden></p>
                    <button type="submit" class="btn btn-primary" style="width:100%;">Devam et</button>
                </form>
            </div>

            <div class="gc-panel-body gc-chat-wrap" id="gc-step-chat" hidden>
                <span class="gc-status-pill" id="gc-mode-pill" hidden></span>
                <p class="gc-agent-line" id="gc-agent-line" hidden></p>
                <div class="gc-faqs" id="gc-faqs" hidden></div>
                <div class="gc-messages" id="gc-messages" aria-live="polite"></div>
                <form class="gc-compose" id="gc-send-form" enctype="multipart/form-data">
                    <label class="gc-attach-btn" title="Dosya ekle">
                        <input type="file" id="gc-attach" name="attachment" accept=".pdf,.zip,.rar,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.gif,.webp,.txt" hidden>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                        <span class="sr-only">Dosya ekle</span>
                    </label>
                    <textarea id="gc-input" name="body" rows="1" maxlength="4000" placeholder="Mesaj veya dosya…" autocomplete="off" title="Enter: gönder · Shift+Enter: yeni satır"></textarea>
                    <button type="submit" class="btn btn-primary btn-sm">Gönder</button>
                </form>
                <div class="gc-chat-actions">
                    <button type="button" class="gc-action-btn" id="gc-restart">Yeni sohbet</button>
                    <button type="button" class="gc-action-btn gc-action-btn-danger" id="gc-end">Görüşmeyi sonlandır</button>
                </div>
            </div>
        </div>
    </div>

    <?php if (($currentPage ?? '') === 'home'): ?>
        <?php
        $homeAlerts = home_alerts_payload();
        $homeAlertsJson = json_encode($homeAlerts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        ?>
        <div class="home-alert" id="home-alert" hidden role="dialog" aria-modal="true" aria-labelledby="home-alert-title">
            <div class="home-alert-backdrop" data-home-alert-close></div>
            <div class="home-alert-dialog">
                <button type="button" class="home-alert-close" data-home-alert-close aria-label="Kapat">×</button>
                <p class="home-alert-kicker" id="home-alert-kicker">Bilgilendirme</p>
                <h2 class="home-alert-title" id="home-alert-title"></h2>
                <div class="home-alert-timer" id="home-alert-timer" hidden>
                    <p class="home-alert-text" id="home-alert-text"></p>
                    <p class="home-alert-countdown" id="home-alert-countdown"></p>
                </div>
                <p class="home-alert-text home-alert-text-solo" id="home-alert-text-solo" hidden></p>
                <div class="home-alert-actions">
                    <a class="btn btn-primary" id="home-alert-link" href="#">İncele</a>
                    <button type="button" class="btn btn-outline" data-home-alert-close>Tamam</button>
                </div>
            </div>
        </div>
        <script type="application/json" id="home-alerts-data"><?= $homeAlertsJson ?></script>
        <script>
            window.TTL_HOME_ALERTS_API = <?= json_encode(url('api/home-alerts.php'), JSON_UNESCAPED_SLASHES) ?>;
        </script>
    <?php endif; ?>

    <script src="<?= asset('js/main.js') ?>?v=<?= (int) @filemtime(PUBLIC_PATH . '/assets/js/main.js') ?>"></script>
</body>
</html>
