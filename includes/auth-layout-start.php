<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="<?= e($config['charset']) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($pageDescription ?? 'TimeToLearn hesap girişi') ?>">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?> | <?= e($config['name']) ?></title>
    <?= brand_favicon_tags() ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600;12..96,700;12..96,800&family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/auth.css') ?>">
    <?= devtools_guard_script_tag() ?>
</head>
<body class="auth-body is-<?= e(preg_replace('/[^a-z]/', '', (string) ($authMode ?? 'login'))) ?>">
