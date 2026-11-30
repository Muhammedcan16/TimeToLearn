<?php

declare(strict_types=1);

$pageTitle = 'Sayfa Bulunamadı';
$pageDescription = 'Aradığınız sayfa mevcut değil.';

?>
<section class="page-hero">
    <div class="container text-center">
        <h1>404</h1>
        <p>Aradığınız sayfa bulunamadı.</p>
        <a href="<?= url() ?>" class="btn btn-primary">Ana Sayfaya Dön</a>
    </div>
</section>
