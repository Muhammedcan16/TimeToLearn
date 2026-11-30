<?php

declare(strict_types=1);

$instructorId = teacher_instructor_id() ?? 0;
$stats = teacher_stats($instructorId);
$courses = teacher_courses($instructorId);
$sessions = array_slice(array_values(array_filter(
    teacher_sessions($instructorId, 20),
    static fn (array $s): bool => in_array(($s['status'] ?? ''), ['scheduled', 'live'], true)
)), 0, 5);
$students = array_slice(teacher_students($instructorId), 0, 6);
$user = auth_user() ?? [];
$panelFlash = (string) ($panelFlash ?? '');

?>
<?php if ($panelFlash !== ''): ?>
    <div class="alert alert-error" style="margin-bottom:1rem;"><?= e($panelFlash) ?></div>
<?php endif; ?>

<section class="sp-hero">
    <div>
        <p class="sp-kicker">Eğitmen alanı</p>
        <h2>Merhaba, <?= e((string) ($user['name'] ?? 'Eğitmen')) ?></h2>
        <p>Kurslarınız, dersleriniz ve öğrencileriniz bu panelden yönetilir.</p>
    </div>
    <div class="sp-hero-actions">
        <a class="btn btn-outline" href="<?= e(teacher_panel_url('panel/degerlendirmeler')) ?>">Değerlendir</a>
        <a class="btn btn-outline" href="<?= e(teacher_panel_url('panel/dersler')) ?>">Dersler</a>
        <a class="btn btn-primary" href="<?= e(teacher_panel_url('panel/kurslar')) ?>">Kurslarım</a>
    </div>
</section>

<section class="sp-stats">
    <article class="sp-stat">
        <span>Kurs</span>
        <strong><?= (int) $stats['courses'] ?></strong>
    </article>
    <article class="sp-stat">
        <span>Öğrenci</span>
        <strong><?= (int) $stats['students'] ?></strong>
    </article>
    <article class="sp-stat">
        <span>Yaklaşan ders</span>
        <strong><?= (int) $stats['sessions'] ?></strong>
    </article>
    <article class="sp-stat">
        <span>Sertifika talebi</span>
        <strong><?= (int) $stats['cert_pending'] ?></strong>
    </article>
</section>

<section class="sp-layout">
    <div class="sp-col">
        <div class="panel-card sp-card">
            <div class="sp-card-head">
                <h2>Kurslarım</h2>
                <a href="<?= e(teacher_panel_url('panel/kurslar')) ?>">Tümü</a>
            </div>
            <?php if ($courses === []): ?>
                <p class="panel-muted" style="margin:0;">Henüz size atanmış yayınlı kurs yok.</p>
            <?php else: ?>
                <ul class="sp-list sp-list-simple">
                    <?php foreach (array_slice($courses, 0, 5) as $c): ?>
                        <li>
                            <div>
                                <strong><?= e((string) $c['title']) ?></strong>
                                <span><?= (int) ($c['enrollment_count'] ?? 0) ?> öğrenci</span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="panel-card sp-card">
            <div class="sp-card-head">
                <h2>Son öğrenciler</h2>
                <a href="<?= e(teacher_panel_url('panel/ogrenciler')) ?>">Tümü</a>
            </div>
            <?php if ($students === []): ?>
                <p class="panel-muted" style="margin:0;">Kayıtlı öğrenci görünmüyor.</p>
            <?php else: ?>
                <ul class="sp-list sp-list-simple">
                    <?php foreach ($students as $s): ?>
                        <li>
                            <div>
                                <strong><?= e((string) $s['name']) ?></strong>
                                <span><?= e((string) ($s['course_title'] ?? '')) ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="sp-col">
        <div class="panel-card sp-card sp-card-live">
            <div class="sp-card-head">
                <h2>Yaklaşan dersler</h2>
                <a href="<?= e(teacher_panel_url('panel/dersler')) ?>">Dersler</a>
            </div>
            <?php if ($sessions === []): ?>
                <p class="panel-muted" style="margin:0;">Planlanmış canlı ders yok.</p>
            <?php else: ?>
                <ul class="sp-session-list">
                    <?php foreach ($sessions as $s): ?>
                        <li>
                            <div>
                                <strong><?= e((string) ($s['title'] ?? $s['course_title'] ?? 'Ders')) ?></strong>
                                <time><?= e(date('d.m.Y H:i', strtotime((string) $s['starts_at']))) ?></time>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="sp-quick">
            <a class="sp-quick-link" href="<?= e(teacher_panel_url('panel/degerlendirmeler')) ?>">
                <span class="sp-quick-ico"><?= panel_nav_icon('results') ?></span>
                <span>
                    <strong>Değerlendirmeler</strong>
                    <span>Ödev ve sınav notlandır</span>
                </span>
            </a>
            <a class="sp-quick-link" href="<?= e(teacher_panel_url('panel/odevler')) ?>">
                <span class="sp-quick-ico"><?= panel_nav_icon('task') ?></span>
                <span>
                    <strong>Ödevler</strong>
                    <span>Oluştur ve ata</span>
                </span>
            </a>
            <a class="sp-quick-link" href="<?= e(teacher_panel_url('panel/sinavlar')) ?>">
                <span class="sp-quick-ico"><?= panel_nav_icon('exam') ?></span>
                <span>
                    <strong>Sınavlar</strong>
                    <span>Sınav yönet</span>
                </span>
            </a>
            <a class="sp-quick-link" href="<?= e(teacher_panel_url('panel/mesajlar')) ?>">
                <span class="sp-quick-ico"><?= panel_nav_icon('mail') ?></span>
                <span>
                    <strong>Mesajlar</strong>
                    <span>Öğrenci iletişimi</span>
                </span>
            </a>
        </div>
    </div>
</section>
