<?php

$uid = student_id();
$enrollments = student_enrollments($uid);
$available = student_available_courses($uid);

?>
<div class="sp-page-intro">
    <p>Kayıtlı programların ve keşfedebileceğin diğer canlı kurslar.</p>
</div>

<section class="sp-courses-block">
    <div class="sp-section-head">
        <div>
            <h2 class="sp-section-title">Kurslarım</h2>
            <p class="panel-muted"><?= count($enrollments) ?> aktif kayıt</p>
        </div>
    </div>

    <?php if (!$enrollments): ?>
        <div class="panel-card sp-empty">
            <div class="sp-empty-icon"><?= panel_nav_icon('book') ?></div>
            <h3>Henüz kayıtlı kursun yok</h3>
            <p>Aşağıdaki programlardan birine kayıt olarak öğrenmeye başla.</p>
        </div>
    <?php else: ?>
        <div class="sp-course-grid sp-course-grid-media">
            <?php foreach ($enrollments as $row): ?>
                <?php
                $image = trim((string) ($row['image'] ?? ''));
                $progress = (int) ($row['progress_percent'] ?? 0);
                ?>
                <article class="panel-card sp-course-card sp-course-card-media">
                    <div class="sp-course-cover<?= $image === '' ? ' is-empty' : '' ?>">
                        <?php if ($image !== ''): ?>
                            <?= media_image($image, (string) $row['title'], 'sp-course-cover-img') ?>
                        <?php else: ?>
                            <div class="sp-course-cover-fallback" aria-hidden="true">
                                <span class="sp-course-cover-icon"><?= e($row['icon'] ?: '📘') ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($row['category_name'])): ?>
                            <span class="sp-course-cover-tag"><?= e($row['category_name']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="sp-course-body">
                        <h2><?= e($row['title']) ?></h2>
                        <p class="sp-course-instructor">
                            <?= e($row['instructor_name'] ?? 'Eğitmen') ?>
                            <?php if (!empty($row['format'])): ?>
                                <span>·</span> <?= e($row['format']) ?>
                            <?php endif; ?>
                            <?php if (!empty($row['duration_label'])): ?>
                                <span>·</span> <?= e($row['duration_label']) ?>
                            <?php endif; ?>
                        </p>
                        <div class="sp-meta-row">
                            <span><?= (int) ($row['lessons_count'] ?? 0) ?> ders</span>
                            <?php if (!empty($row['schedule_text'])): ?>
                                <span><?= e($row['schedule_text']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="sp-progress-block">
                            <div class="sp-progress-head">
                                <small>İlerleme</small>
                                <strong>%<?= $progress ?></strong>
                            </div>
                            <div class="sp-progress" aria-label="İlerleme %<?= $progress ?>">
                                <span style="width: <?= $progress ?>%"></span>
                            </div>
                        </div>
                        <div class="sp-course-actions">
                            <a class="btn btn-primary btn-sm" href="<?= e(student_panel_url('sinif')) ?>">Sınıfa Git</a>
                            <a class="btn btn-outline btn-sm" href="<?= e(student_panel_url('odevler')) ?>">Ödevler</a>
                            <a class="btn btn-outline btn-sm" href="<?= e(student_panel_url('sinavlar')) ?>">Sınavlar</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="sp-courses-block sp-courses-discover">
    <div class="sp-section-head">
        <div>
            <h2 class="sp-section-title">Diğer kurslar</h2>
            <p class="panel-muted">Henüz kayıtlı olmadığın programlar — ödeme ile kayıt ol.</p>
        </div>
        <a class="btn btn-outline btn-sm" href="<?= e(url('kurslar')) ?>">Tüm katalog</a>
    </div>

    <?php if (!$available): ?>
        <div class="panel-card sp-empty">
            <div class="sp-empty-icon"><?= panel_nav_icon('award') ?></div>
            <h3>Hepsi senin!</h3>
            <p>Yayındaki tüm kurslara kayıtlısın. Yeni programlar eklendiğinde burada görünür.</p>
        </div>
    <?php else: ?>
        <div class="sp-course-grid sp-course-grid-media">
            <?php foreach ($available as $row): ?>
                <?php
                $slug = trim((string) ($row['slug'] ?? ''));
                $registerHref = $slug !== '' ? payment_url($slug) : url('odeme');
                $image = trim((string) ($row['image'] ?? ''));
                ?>
                <article class="panel-card sp-course-card sp-course-card-media sp-course-card-discover">
                    <div class="sp-course-cover<?= $image === '' ? ' is-empty' : '' ?>">
                        <?php if ($image !== ''): ?>
                            <?= media_image($image, (string) $row['title'], 'sp-course-cover-img') ?>
                        <?php else: ?>
                            <div class="sp-course-cover-fallback" aria-hidden="true">
                                <span class="sp-course-cover-icon"><?= e($row['icon'] ?: '✨') ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($row['category_name'])): ?>
                            <span class="sp-course-cover-tag"><?= e($row['category_name']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="sp-course-body">
                        <h2><?= e($row['title']) ?></h2>
                        <?php if (!empty($row['description'])): ?>
                            <p class="panel-muted sp-course-desc">
                                <?= e(mb_strimwidth((string) $row['description'], 0, 110, '…')) ?>
                            </p>
                        <?php endif; ?>
                        <p class="sp-course-instructor">
                            <?= e($row['instructor_name'] ?? 'Eğitmen') ?>
                            <?php if (!empty($row['level'])): ?>
                                <span>·</span> <?= e($row['level']) ?>
                            <?php endif; ?>
                            <?php if (!empty($row['duration_label'])): ?>
                                <span>·</span> <?= e($row['duration_label']) ?>
                            <?php endif; ?>
                        </p>
                        <div class="sp-meta-row">
                            <span><?= (int) ($row['lessons_count'] ?? 0) ?> ders</span>
                            <span><?= (int) ($row['students_count'] ?? 0) ?> öğrenci</span>
                            <?php if (!empty($row['schedule_text'])): ?>
                                <span><?= e($row['schedule_text']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="sp-course-actions">
                            <a class="btn btn-primary btn-sm" href="<?= e($registerHref) ?>">Kursa kayıt ol</a>
                            <?php if ($slug !== ''): ?>
                                <a class="btn btn-outline btn-sm" href="<?= e(course_url($slug)) ?>">İncele</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
