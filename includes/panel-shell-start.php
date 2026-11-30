<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="<?= e($config['charset'] ?? 'UTF-8') ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle ?? 'Panel') ?> | <?= e($config['name']) ?></title>
    <?= brand_favicon_tags() ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600;12..96,700;12..96,800&family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/panel.css') ?>?v=<?= (int) @filemtime(PUBLIC_PATH . '/assets/css/panel.css') ?>">
    <?= devtools_guard_script_tag() ?>
</head>
<body class="panel-body panel-role-<?= e($panelRole ?? 'student') ?>">
<?php if (($panelNav ?? '') === 'login'): ?>
    <div class="panel-auth-page">
        <div class="panel-auth-card">
            <?= brand_logo_html('full', 'logo panel-auth-logo') ?>
<?php else: ?>
    <?php
    $roleLabel = match ($panelRole ?? '') {
        'teacher' => 'Eğitmen Paneli',
        'admin' => 'Yönetim Paneli',
        'support' => 'Müşteri Hizmetleri',
        default => 'Öğrenci Paneli',
    };
    $roleEyebrow = match ($panelRole ?? '') {
        'teacher' => 'Eğitmen Alanı',
        'admin' => 'Yönetim Alanı',
        'support' => 'Destek Alanı',
        default => 'Öğrenci Alanı',
    };
    // Müşteri temsilcisi panele girdiyse canlı destekte "online" sayılsın
    if (($panelRole ?? '') === 'support') {
        $presenceUser = auth_user('support');
        $presenceId = (int) ($presenceUser['id'] ?? 0);
        if ($presenceId > 0 && function_exists('guest_chat_touch_presence')) {
            guest_chat_touch_presence($presenceId);
        }
    }
    ?>
    <div class="panel-app">
        <div class="panel-overlay" id="panel-overlay" hidden></div>

        <aside class="panel-sidebar" id="panel-sidebar" aria-label="Panel menüsü">
            <div class="panel-side-top">
                <a href="<?= url() ?>" class="panel-side-brand logo-brand logo-brand-mark-text">
                    <img src="<?= e(brand_asset('mark')) ?>" alt="" class="logo-img logo-img-mark" width="40" height="40" decoding="async">
                    <span class="panel-side-brand-text">
                        <strong><?= e($config['name']) ?></strong>
                        <span><?= e($roleLabel) ?></span>
                    </span>
                </a>
                <button type="button" class="panel-side-close" id="panel-side-close" aria-label="Menüyü kapat">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>

            <div class="panel-side-scroll">
            <nav class="panel-nav">
                <?php
                $navBadges = panel_nav_message_badges((string) ($panelRole ?? ''), (int) ($user['id'] ?? 0));
                $navDeadlines = ['odevler' => 'none', 'sinavlar' => 'none'];
                if (($panelRole ?? '') === 'student') {
                    $studentUid = (int) ($user['id'] ?? 0);
                    deadline_reminders_process_user($studentUid);
                    $navDeadlines = student_deadline_nav_urgency($studentUid);
                }
                ?>
                <?php if (($panelRole ?? '') === 'student'): ?>
                    <?php
                    $lastGroup = null;
                    foreach (student_panel_nav_items() as $navKey => $navItem):
                        $group = (string) ($navItem['group'] ?? '');
                        if ($group !== '' && $group !== $lastGroup):
                            $lastGroup = $group;
                    ?>
                        <p class="panel-nav-label"><?= e($group) ?></p>
                    <?php endif; ?>
                        <a class="panel-nav-link <?= ($panelNav ?? '') === $navKey ? 'is-active' : '' ?>"
                           href="<?= e(student_panel_url($navItem['path'])) ?>"
                           <?= ($panelNav ?? '') === $navKey ? 'aria-current="page"' : '' ?>>
                            <?= panel_nav_icon((string) ($navItem['icon'] ?? 'home')) ?>
                            <span><?= e($navItem['label']) ?></span>
                            <?= panel_nav_deadline_dot_html($navKey, $navDeadlines) ?>
                            <?= panel_nav_badge_html($navKey, $navBadges) ?>
                        </a>
                    <?php endforeach; ?>
                <?php elseif (($panelRole ?? '') === 'teacher'): ?>
                    <?php
                    $lastGroup = null;
                    foreach (teacher_panel_nav_items() as $navKey => $navItem):
                        $group = (string) ($navItem['group'] ?? '');
                        if ($group !== '' && $group !== $lastGroup):
                            $lastGroup = $group;
                    ?>
                        <p class="panel-nav-label"><?= e($group) ?></p>
                    <?php endif; ?>
                        <a class="panel-nav-link <?= ($panelNav ?? '') === $navKey ? 'is-active' : '' ?>"
                           href="<?= e(teacher_panel_url($navItem['path'])) ?>"
                           <?= ($panelNav ?? '') === $navKey ? 'aria-current="page"' : '' ?>>
                            <?= panel_nav_icon((string) ($navItem['icon'] ?? 'home')) ?>
                            <span><?= e($navItem['label']) ?></span>
                            <?= panel_nav_badge_html($navKey, $navBadges) ?>
                        </a>
                    <?php endforeach; ?>
                <?php elseif (($panelRole ?? '') === 'support'): ?>
                    <?php
                    $lastGroup = null;
                    foreach (support_panel_nav_items() as $navKey => $navItem):
                        $group = (string) ($navItem['group'] ?? '');
                        if ($group !== '' && $group !== $lastGroup):
                            $lastGroup = $group;
                    ?>
                        <p class="panel-nav-label"><?= e($group) ?></p>
                    <?php endif; ?>
                        <a class="panel-nav-link <?= ($panelNav ?? '') === $navKey ? 'is-active' : '' ?>"
                           href="<?= e(support_panel_url($navItem['path'])) ?>"
                           <?= ($panelNav ?? '') === $navKey ? 'aria-current="page"' : '' ?>>
                            <?= panel_nav_icon((string) ($navItem['icon'] ?? 'home')) ?>
                            <span><?= e($navItem['label']) ?></span>
                            <?= panel_nav_badge_html($navKey, $navBadges) ?>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php
                    $lastGroup = null;
                    foreach (admin_panel_nav_items() as $navKey => $navItem):
                        $group = (string) ($navItem['group'] ?? '');
                        if ($group !== '' && $group !== $lastGroup):
                            $lastGroup = $group;
                    ?>
                        <p class="panel-nav-label"><?= e($group) ?></p>
                    <?php endif; ?>
                        <a class="panel-nav-link <?= ($panelNav ?? '') === $navKey ? 'is-active' : '' ?>"
                           href="<?= e(admin_panel_url($navItem['path'])) ?>"
                           <?= ($panelNav ?? '') === $navKey ? 'aria-current="page"' : '' ?>>
                            <?= panel_nav_icon((string) ($navItem['icon'] ?? 'home')) ?>
                            <span><?= e($navItem['label']) ?></span>
                            <?= panel_nav_badge_html($navKey, $navBadges) ?>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </nav>
            </div>

            <div class="panel-side-foot">
                <?php
                $footNavItems = [];
                if (($panelRole ?? '') === 'admin' && function_exists('admin_panel_foot_nav_items')) {
                    $footNavItems = admin_panel_foot_nav_items();
                    $footNavBase = static fn(string $path): string => admin_panel_url($path);
                } elseif (($panelRole ?? '') === 'teacher' && function_exists('teacher_panel_foot_nav_items')) {
                    $footNavItems = teacher_panel_foot_nav_items();
                    $footNavBase = static fn(string $path): string => teacher_panel_url($path);
                }
                ?>
                <?php if ($footNavItems !== []): ?>
                    <nav class="panel-foot-nav" aria-label="Hesap">
                        <?php foreach ($footNavItems as $navKey => $navItem): ?>
                            <a class="panel-nav-link panel-foot-nav-link <?= ($panelNav ?? '') === $navKey ? 'is-active' : '' ?>"
                               href="<?= e($footNavBase((string) $navItem['path'])) ?>"
                               <?= ($panelNav ?? '') === $navKey ? 'aria-current="page"' : '' ?>>
                                <?= panel_nav_icon((string) ($navItem['icon'] ?? 'home')) ?>
                                <span><?= e((string) $navItem['label']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
                <button type="button"
                        class="panel-user-chip"
                        id="panel-profile-btn"
                        aria-haspopup="dialog"
                        aria-controls="panel-profile-overlay"
                        aria-expanded="false"
                        title="Profili düzenle">
                    <span class="panel-user-avatar" aria-hidden="true"><?= e(panel_user_initials($user ?? null)) ?></span>
                    <span class="panel-user-meta">
                        <strong data-profile-name><?= e($user['name'] ?? 'Kullanıcı') ?></strong>
                        <span data-profile-email><?= e($user['email'] ?? '') ?></span>
                    </span>
                    <span class="panel-user-edit" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </span>
                </button>
                <div class="panel-side-actions">
                    <?php if (!in_array(($panelRole ?? ''), ['support', 'student'], true)): ?>
                        <a class="panel-side-link" href="<?= e(url()) ?>">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 6H5a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-5"/><path d="M14 4h6v6"/><path d="m20 4-9 9"/></svg>
                            Siteye dön
                        </a>
                    <?php endif; ?>
                    <a class="panel-logout" href="<?= e(logout_url($panelRole ?? null)) ?>">Çıkış Yap</a>
                </div>
            </div>
        </aside>

        <div class="panel-main">
            <header class="panel-topbar">
                <div class="panel-topbar-left">
                    <button type="button" class="panel-menu-btn" id="panel-menu-btn" aria-label="Menüyü aç" aria-controls="panel-sidebar" aria-expanded="false">
                        <span></span><span></span><span></span>
                    </button>
                    <a href="<?= e(($panelRole ?? '') === 'student' ? student_panel_url() : url()) ?>" class="panel-top-brand logo-brand logo-brand-mark" aria-label="<?= e($config['name']) ?>">
                        <img src="<?= e(brand_asset('mark')) ?>" alt="" class="logo-img logo-img-mark" width="36" height="36" decoding="async">
                    </a>
                    <div class="panel-top-titles">
                        <p class="panel-top-eyebrow"><?= e($roleEyebrow) ?></p>
                        <h1 class="panel-top-title"><?= e($pageTitle ?? 'Panel') ?></h1>
                    </div>
                </div>
                <?php if (($panelRole ?? '') === 'student'): ?>
                    <div class="panel-topbar-actions">
                        <a class="btn btn-outline btn-sm panel-top-hide-sm" href="<?= e(student_panel_url('odevler')) ?>">Ödevler</a>
                        <a class="btn btn-primary btn-sm panel-top-hide-sm" href="<?= e(student_panel_url('sinif')) ?>">Sınıfa Git</a>
                        <?= panel_notifications_bell_html('student', (int) ($user['id'] ?? 0)) ?>
                        <button type="button"
                                class="panel-top-avatar"
                                data-profile-open
                                aria-haspopup="dialog"
                                aria-controls="panel-profile-overlay"
                                aria-label="Profil ayarları">
                            <?= e(panel_user_initials($user ?? null)) ?>
                        </button>
                    </div>
                <?php elseif (($panelRole ?? '') === 'admin'): ?>
                    <div class="panel-topbar-actions">
                        <a class="btn btn-outline btn-sm panel-top-hide-sm" href="<?= e(admin_panel_url('panel/kayitlar')) ?>">Kayıtlar</a>
                        <a class="btn btn-primary btn-sm panel-top-hide-sm" href="<?= e(admin_panel_url('panel/kurslar')) ?>">Kurslar</a>
                        <?= panel_notifications_bell_html('admin', (int) ($user['id'] ?? 0)) ?>
                        <button type="button"
                                class="panel-top-avatar"
                                data-profile-open
                                aria-haspopup="dialog"
                                aria-controls="panel-profile-overlay"
                                aria-label="Profil ayarları">
                            <?= e(panel_user_initials($user ?? null)) ?>
                        </button>
                    </div>
                <?php elseif (($panelRole ?? '') === 'teacher'): ?>
                    <div class="panel-topbar-actions">
                        <a class="btn btn-primary btn-sm panel-top-hide-sm" href="<?= e(teacher_panel_url('panel/dersler')) ?>">Dersler</a>
                        <?= panel_notifications_bell_html('teacher', (int) ($user['id'] ?? 0)) ?>
                        <button type="button"
                                class="panel-top-avatar"
                                data-profile-open
                                aria-haspopup="dialog"
                                aria-controls="panel-profile-overlay"
                                aria-label="Profil ayarları">
                            <?= e(panel_user_initials($user ?? null)) ?>
                        </button>
                    </div>
                <?php elseif (($panelRole ?? '') === 'support'): ?>
                    <div class="panel-topbar-actions">
                        <a class="btn btn-outline btn-sm panel-top-hide-sm" href="<?= e(support_panel_url('panel/canli-gorusme')) ?>">Canlı görüşme</a>
                        <a class="btn btn-primary btn-sm panel-top-hide-sm" href="<?= e(support_panel_url('panel/randevular')) ?>">Randevular</a>
                        <?= panel_notifications_bell_html('support', (int) ($user['id'] ?? 0)) ?>
                        <button type="button"
                                class="panel-top-avatar"
                                data-profile-open
                                aria-haspopup="dialog"
                                aria-controls="panel-profile-overlay"
                                aria-label="Profil ayarları">
                            <?= e(panel_user_initials($user ?? null)) ?>
                        </button>
                    </div>
                <?php endif; ?>
            </header>
            <div class="panel-content">
            <?php if (!empty($panelFlash)): ?>
                <div class="alert alert-error" style="margin-bottom:1rem;"><?= e($panelFlash) ?></div>
            <?php endif; ?>
<?php endif; ?>
