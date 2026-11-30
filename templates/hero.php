<section class="hero">
    <div class="hero-bg" aria-hidden="true">
        <div class="hero-plane"></div>
        <div class="hero-grain"></div>
    </div>

    <div class="container hero-inner">
        <div class="hero-content">
            <h1 class="reveal" data-delay="60">
                Canlı Eğitimle<br>
                <span class="gradient-text">Geleceğini Kur</span>
            </h1>
            <p class="reveal" data-delay="120">
                Uzman eğitmenlerle canlı dersler, uygulamalı projeler ve ücretsiz ön görüşmeyle size uygun öğrenme yolunu birlikte belirleyelim.
            </p>
            <div class="hero-actions reveal" data-delay="180">
                <a href="<?= url('kurslar') ?>" class="btn btn-primary btn-lg">
                    <span>Kurslara Git</span>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                </a>
                <a href="#on-gorusme" class="btn btn-ghost btn-lg">Randevu Al</a>
            </div>
        </div>

        <div class="hero-visual reveal-right" data-delay="120">
            <div class="device-showcase" id="device-showcase" data-device="desktop">
                <div class="device-stage">
                    <div class="device-frame" id="device-frame">
                        <div class="device-notch" aria-hidden="true"></div>
                        <div class="device-screen">
                            <div class="journey-widget" id="journey-widget" aria-label="Öğrenme süreci animasyonu">
                                <div class="journey-header">
                                    <div class="journey-dots" aria-hidden="true">
                                        <span></span><span></span><span></span>
                                    </div>
                                    <span class="journey-title">TimeToLearn</span>
                                    <div class="journey-step-label" id="journey-step-label">Kayıt Ol</div>
                                </div>

                                <div class="journey-progress" aria-hidden="true">
                                    <div class="journey-progress-track">
                                        <div class="journey-progress-fill" id="journey-progress-fill"></div>
                                    </div>
                                    <ol class="journey-steps">
                                        <li class="journey-step active" data-step="0"><span>1</span>Kayıt</li>
                                        <li class="journey-step" data-step="1"><span>2</span>Ara & Seç</li>
                                        <li class="journey-step" data-step="2"><span>3</span>Üye Ol</li>
                                        <li class="journey-step" data-step="3"><span>4</span>Takvim</li>
                                        <li class="journey-step" data-step="4"><span>5</span>Canlı Ders</li>
                                    </ol>
                                </div>

                                <div class="journey-screen">
                                    <div class="journey-slide active" data-slide="0">
                                        <div class="slide-heading">
                                            <div class="slide-icon">👋</div>
                                            <div>
                                                <strong>Hesap Oluştur</strong>
                                                <span>Öğrenme yolculuğuna başla</span>
                                            </div>
                                        </div>
                                        <div class="mock-form">
                                            <div class="mock-field filled"><span class="mock-label">Ad Soyad</span><span class="mock-value">Ayşe Yılmaz</span></div>
                                            <div class="mock-field filled"><span class="mock-label">E-posta</span><span class="mock-value">ayse@email.com</span></div>
                                            <div class="mock-field"><span class="mock-label">Şifre</span><span class="mock-value mock-mask">••••••••</span></div>
                                            <button class="mock-btn mock-btn-primary" type="button">Kayıt Ol</button>
                                        </div>
                                    </div>

                                    <div class="journey-slide" data-slide="1">
                                        <div class="mock-search">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                                            <span class="mock-search-text">web geliştirme</span>
                                            <span class="mock-search-cursor"></span>
                                        </div>
                                        <div class="mock-courses">
                                            <div class="mock-course">
                                                <div class="mock-course-icon">💻</div>
                                                <div class="mock-course-info">
                                                    <strong>Web Geliştirme 101</strong>
                                                    <span class="mock-instructor">Dr. Mehmet Kaya</span>
                                                </div>
                                                <span class="mock-badge">Canlı</span>
                                            </div>
                                            <div class="mock-course selected">
                                                <div class="mock-course-icon">⚛️</div>
                                                <div class="mock-course-info">
                                                    <strong>React ile Uygulama</strong>
                                                    <span class="mock-instructor">Elif Demir</span>
                                                </div>
                                                <span class="mock-badge">Canlı</span>
                                            </div>
                                            <div class="mock-course">
                                                <div class="mock-course-icon">🎨</div>
                                                <div class="mock-course-info">
                                                    <strong>UI/UX Tasarım</strong>
                                                    <span class="mock-instructor">Can Öztürk</span>
                                                </div>
                                                <span class="mock-badge">Canlı</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="journey-slide" data-slide="2">
                                        <div class="mock-enroll-card">
                                            <div class="mock-enroll-header">
                                                <div class="mock-course-icon lg">⚛️</div>
                                                <div>
                                                    <strong>React ile Uygulama</strong>
                                                    <span>Elif Demir · 8 hafta</span>
                                                </div>
                                            </div>
                                            <ul class="mock-enroll-features">
                                                <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg> Canlı oturumlar</li>
                                                <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg> Kayıt erişimi</li>
                                                <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg> Sertifika</li>
                                            </ul>
                                            <button class="mock-btn mock-btn-primary" type="button">Eğitime Üye Ol</button>
                                            <div class="mock-success">
                                                <div class="mock-success-icon">
                                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg>
                                                </div>
                                                <span>Eğitime başarıyla katıldınız!</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="journey-slide" data-slide="3">
                                        <div class="slide-heading compact">
                                            <div class="slide-icon">📅</div>
                                            <div>
                                                <strong>Ders Takvimi</strong>
                                                <span>React ile Uygulama</span>
                                            </div>
                                        </div>
                                        <div class="mock-calendar">
                                            <div class="mock-cal-day">
                                                <span class="mock-cal-name">Pzt</span>
                                                <span class="mock-cal-num">8</span>
                                                <span class="mock-cal-event">19:00</span>
                                            </div>
                                            <div class="mock-cal-day">
                                                <span class="mock-cal-name">Sal</span>
                                                <span class="mock-cal-num">9</span>
                                            </div>
                                            <div class="mock-cal-day active">
                                                <span class="mock-cal-name">Çar</span>
                                                <span class="mock-cal-num">10</span>
                                                <span class="mock-cal-event">19:00</span>
                                            </div>
                                            <div class="mock-cal-day">
                                                <span class="mock-cal-name">Per</span>
                                                <span class="mock-cal-num">11</span>
                                            </div>
                                            <div class="mock-cal-day">
                                                <span class="mock-cal-name">Cum</span>
                                                <span class="mock-cal-num">12</span>
                                            </div>
                                        </div>
                                        <div class="mock-upcoming">
                                            <div class="mock-upcoming-item highlight">
                                                <span class="mock-upcoming-time">Bugün · 19:00</span>
                                                <strong>Modül 3: State Yönetimi</strong>
                                                <span class="mock-upcoming-meta">Elif Demir · 90 dk</span>
                                            </div>
                                            <div class="mock-upcoming-item">
                                                <span class="mock-upcoming-time">Cum · 19:00</span>
                                                <strong>Modül 4: Hooks</strong>
                                                <span class="mock-upcoming-meta">Elif Demir · 90 dk</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="journey-slide" data-slide="4">
                                        <div class="mock-live-header">
                                            <span class="live-dot"></span>
                                            <span>Modül 3: State Yönetimi</span>
                                            <span class="mock-live-viewers">42 katılımcı</span>
                                        </div>
                                        <div class="mock-live-video">
                                            <div class="mock-instructor-avatar">E</div>
                                            <div class="mock-live-overlay">
                                                <span class="mock-live-badge">CANLI</span>
                                                <span>Elif Demir</span>
                                            </div>
                                            <div class="video-wave">
                                                <span></span><span></span><span></span><span></span><span></span>
                                            </div>
                                        </div>
                                        <div class="mock-live-chat">
                                            <div class="chat-msg"><span class="chat-avatar">A</span> Anlatım çok net, teşekkürler!</div>
                                            <div class="chat-msg"><span class="chat-avatar chat-avatar-2">M</span> useState örneğini tekrar gösterebilir misiniz?</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="device-home" aria-hidden="true"></div>
                    </div>
                    <div class="device-laptop-base" aria-hidden="true">
                        <div class="device-laptop-gap"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
