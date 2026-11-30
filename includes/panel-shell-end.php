<?php if (($panelNav ?? '') === 'login'): ?>
        </div>
    </div>
<?php else: ?>
            </div>

            <?php
            $bottomItems = [];
            $bottomUrlFn = null;
            $accentKey = '';
            if (($panelRole ?? '') === 'student') {
                $bottomItems = student_panel_bottom_nav_items();
                $bottomUrlFn = 'student_panel_url';
                $accentKey = 'sinif';
            } elseif (($panelRole ?? '') === 'admin') {
                $bottomItems = admin_panel_bottom_nav_items();
                $bottomUrlFn = 'admin_panel_url';
                $accentKey = 'kurslar';
            } elseif (($panelRole ?? '') === 'support') {
                $bottomItems = support_panel_bottom_nav_items();
                $bottomUrlFn = 'support_panel_url';
                $accentKey = 'randevular';
            } elseif (($panelRole ?? '') === 'teacher' && function_exists('teacher_panel_bottom_nav_items')) {
                $bottomItems = teacher_panel_bottom_nav_items();
                $bottomUrlFn = 'teacher_panel_url';
                $accentKey = 'dersler';
            }
            ?>
            <?php if ($bottomItems && $bottomUrlFn): ?>
                <?php $navBadges = $navBadges ?? panel_nav_message_badges((string) ($panelRole ?? ''), (int) (($user ?? [])['id'] ?? 0)); ?>
                <nav class="panel-bottom-nav" aria-label="Hızlı erişim">
                    <?php foreach ($bottomItems as $navKey => $navItem): ?>
                        <?php
                        $isMenu = ($navItem['action'] ?? '') === 'menu';
                        $isActive = !$isMenu && ($panelNav ?? '') === $navKey;
                        $href = $isMenu ? '#' : $bottomUrlFn($navItem['path']);
                        ?>
                        <?php if ($isMenu): ?>
                            <button type="button"
                                    class="panel-bottom-link<?= $isActive ? ' is-active' : '' ?>"
                                    id="panel-bottom-menu"
                                    aria-label="Tüm menü"
                                    aria-controls="panel-sidebar"
                                    aria-expanded="false">
                                <?= panel_nav_icon((string) ($navItem['icon'] ?? 'menu')) ?>
                                <span><?= e($navItem['label']) ?></span>
                            </button>
                        <?php else: ?>
                            <a class="panel-bottom-link<?= $isActive ? ' is-active' : '' ?><?= $navKey === $accentKey ? ' is-accent' : '' ?>"
                               href="<?= e($href) ?>"
                               <?= $isActive ? 'aria-current="page"' : '' ?>>
                                <?= panel_nav_icon((string) ($navItem['icon'] ?? 'home')) ?>
                                <span><?= e($navItem['label']) ?></span>
                                <?= panel_nav_badge_html($navKey, $navBadges) ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </div>
    </div>

    <div id="panel-confirm-overlay" class="panel-confirm-overlay" hidden>
        <div class="panel-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="panel-confirm-title">
            <h3 id="panel-confirm-title" class="panel-confirm-title">Emin misiniz?</h3>
            <p class="panel-confirm-message" id="panel-confirm-message">Bu işlemi gerçekleştirmek istediğinize emin misiniz?</p>
            <div class="panel-confirm-actions">
                <button type="button" class="btn btn-outline" id="panel-confirm-cancel">Vazgeç</button>
                <button type="button" class="btn btn-primary" id="panel-confirm-ok">Sil</button>
            </div>
        </div>
    </div>

    <div id="panel-profile-overlay" class="panel-confirm-overlay panel-profile-overlay" hidden>
        <div class="panel-confirm-dialog panel-profile-dialog" role="dialog" aria-modal="true" aria-labelledby="panel-profile-title">
            <div class="panel-profile-head">
                <h3 id="panel-profile-title" class="panel-confirm-title">Profil ayarları</h3>
                <button type="button" class="panel-profile-close" id="panel-profile-close" aria-label="Kapat">&times;</button>
            </div>
            <p class="panel-profile-lead">İsim, iletişim ve şifre bilgilerinizi güncelleyin. Kaydetmek için mevcut şifreniz gerekir.</p>
            <form id="panel-profile-form" class="panel-profile-form" novalidate>
                <div class="panel-profile-grid">
                    <label class="panel-profile-field">
                        <span>Ad soyad</span>
                        <input type="text" name="name" id="panel-profile-name" autocomplete="name" required maxlength="120">
                    </label>
                    <label class="panel-profile-field">
                        <span>Telefon</span>
                        <input type="tel" name="phone" id="panel-profile-phone" autocomplete="tel" maxlength="32" placeholder="05xx xxx xx xx">
                    </label>
                    <label class="panel-profile-field panel-profile-field-full">
                        <span>E-posta</span>
                        <input type="email" name="email" id="panel-profile-email" autocomplete="email" required maxlength="190">
                    </label>
                </div>
                <div class="panel-profile-sec">
                    <p class="panel-profile-sec-title">Şifre değiştir</p>
                    <label class="panel-profile-field panel-profile-field-full">
                        <span>Yeni şifre <em>(opsiyonel)</em></span>
                        <input type="password" name="new_password" id="panel-profile-new-password" autocomplete="new-password" minlength="8" placeholder="Değiştirmek istemiyorsanız boş bırakın">
                    </label>
                    <label class="panel-profile-field panel-profile-field-full">
                        <span>Yeni şifre (tekrar)</span>
                        <input type="password" name="new_password_confirm" id="panel-profile-new-password-confirm" autocomplete="new-password" minlength="8">
                    </label>
                </div>
                <label class="panel-profile-field panel-profile-field-full panel-profile-auth">
                    <span>Mevcut şifre <em>(zorunlu)</em></span>
                    <input type="password" name="current_password" id="panel-profile-current-password" autocomplete="current-password" required>
                </label>
                <p class="panel-profile-error" id="panel-profile-error" hidden></p>
                <p class="panel-profile-success" id="panel-profile-success" hidden>Profil güncellendi.</p>
                <div class="panel-confirm-actions">
                    <button type="button" class="btn btn-outline" id="panel-profile-cancel">Vazgeç</button>
                    <button type="submit" class="btn btn-primary" id="panel-profile-save">Kaydet</button>
                </div>
            </form>
        </div>
    </div>

    <div id="panel-note-overlay" class="panel-confirm-overlay panel-note-overlay" hidden>
        <div class="panel-confirm-dialog panel-note-dialog" role="dialog" aria-modal="true" aria-labelledby="panel-note-title">
            <h3 id="panel-note-title" class="panel-confirm-title">İç not</h3>
            <div class="panel-note-body" id="panel-note-body"></div>
            <div class="panel-confirm-actions">
                <button type="button" class="btn btn-primary" id="panel-note-close">Kapat</button>
            </div>
        </div>
    </div>

    <script
        src="<?= asset('js/panel.js') ?>?v=<?= (int) @filemtime(PUBLIC_PATH . '/assets/js/panel.js') ?>"
        data-profile-api="<?= e(url('api/profile.php')) ?>"
        data-panel-role="<?= e((string) ($panelRole ?? '')) ?>"
        data-csrf="<?= e(auth_csrf_token()) ?>"
        <?php if (in_array(($panelRole ?? ''), ['support', 'admin'], true)): ?>
            data-guest-chat-api="<?= e(url('api/guest-chat-agent.php')) ?>"
        <?php endif; ?>
    ></script>
    <script src="<?= asset('js/notifications.js') ?>?v=<?= (int) @filemtime(PUBLIC_PATH . '/assets/js/notifications.js') ?>"></script>
<?php endif; ?>
</body>
</html>
