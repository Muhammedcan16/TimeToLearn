<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="<?= e($config['charset']) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <title><?= e($pageTitle) ?> | <?= e($config['name']) ?></title>
    <?= brand_favicon_tags() ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600;12..96,700;12..96,800&family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>?v=<?= (int) @filemtime(PUBLIC_PATH . '/assets/css/main.css') ?>">
    <?= devtools_guard_script_tag() ?>
</head>
<body class="site-body">
    <div class="ambient-bg" aria-hidden="true"></div>
    <div class="scroll-progress" id="scroll-progress" aria-hidden="true"></div>

    <header class="site-header" id="site-header">
        <div class="container header-inner">
            <?= brand_logo_html('full', 'logo') ?>

            <nav class="main-nav" id="main-nav" aria-label="Ana menü">
                <a href="<?= url() ?>" class="nav-link <?= is_active('home') ?>">Ana Sayfa</a>
                <a href="<?= url('kurslar') ?>" class="nav-link <?= is_active('kurslar') ?>">Kurslar</a>
                <a href="<?= url('egitmenler') ?>" class="nav-link <?= is_active('egitmenler') ?>">Eğitmenler</a>
                <a href="<?= url('kesitler') ?>" class="nav-link <?= is_active('kesitler') ?>">Kesitler</a>
                <a href="<?= url('canli-yayinlar') ?>" class="nav-link <?= is_active('canli-yayinlar') ?>">Canlı Yayınlar</a>
                <a href="<?= url('iletisim') ?>" class="nav-link <?= is_active('iletisim') ?>">İletişim</a>
                <button type="button" class="nav-live-support" id="nav-live-support" data-open-guest-chat>
                    <span class="nav-live-support-dot" aria-hidden="true"></span>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 11.5a8.5 8.5 0 0 1-12.3 7.6L3 21l1.9-5.5A8.5 8.5 0 1 1 21 11.5z"/>
                    </svg>
                    <span>Canlı Destek</span>
                </button>

                <div class="nav-auth-mobile">
                    <?php if (auth_is('student')): ?>
                        <a href="<?= e(student_panel_url()) ?>" class="btn btn-primary">Panelim</a>
                        <a href="<?= e(logout_url('student')) ?>" class="btn btn-outline">Çıkış Yap</a>
                    <?php else: ?>
                        <a href="<?= e(login_url()) ?>" class="btn btn-primary">Giriş Yap</a>
                    <?php endif; ?>
                </div>
            </nav>

            <div class="header-actions">
                <div class="header-auth">
                    <?php if (auth_is('student')): ?>
                        <div class="header-user">
                            <a href="<?= e(student_panel_url()) ?>" class="btn btn-primary btn-sm">Panelim</a>
                            <a href="<?= e(logout_url('student')) ?>" class="btn btn-ghost btn-sm">Çıkış</a>
                        </div>
                    <?php else: ?>
                        <a href="<?= e(login_url()) ?>" class="btn btn-primary btn-sm">Giriş Yap</a>
                    <?php endif; ?>
                </div>
                <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Menüyü aç" aria-expanded="false" aria-controls="main-nav">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </header>
    <div class="nav-backdrop" id="nav-backdrop" hidden></div>

    <main class="site-main">
        <?php
        $ambientIconClass = 'page-icon';
        require TEMPLATES_PATH . '/ambient-icons.php';
        ?>
