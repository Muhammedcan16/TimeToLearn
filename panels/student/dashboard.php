<?php

$uid = student_id();
$stats = student_stats($uid);
$enrollments = student_enrollments($uid);
$sessions = student_upcoming_sessions($uid, 3);
$assignments = array_slice(student_assignments($uid), 0, 3);

?>
<section class="sp-hero">
    <div>
        <p class="sp-kicker">Hoş geldin</p>
        <h2><?= e($user['name'] ?? 'Öğrenci') ?></h2>
        <p>Kursların, canlı sınıfın, ödevlerin ve sertifika yolun tek panelde.</p>
    </div>
    <div class="sp-hero-actions">
        <a class="btn btn-primary" href="<?= e(student_panel_url('sinif')) ?>">Canlı Sınıf</a>
        <a class="btn btn-outline" href="<?= e(student_panel_url('kurslar')) ?>">Kurslarım</a>
    </div>
</section>

<section class="sp-stats">
    <article class="sp-stat">
        <span>Aktif kurs</span>
        <strong><?= (int) $stats['courses'] ?></strong>
    </article>
    <article class="sp-stat">
        <span>Yaklaşan ders</span>
        <strong><?= (int) $stats['upcoming'] ?></strong>
    </article>
    <article class="sp-stat">
        <span>Bekleyen ödev</span>
        <strong><?= (int) $stats['assignments_open'] ?></strong>
    </article>
    <article class="sp-stat">
        <span>Açık sınav</span>
        <strong><?= (int) $stats['exams_open'] ?></strong>
    </article>
    <article class="sp-stat">
        <span>Sertifika</span>
        <strong><?= (int) $stats['certificates'] ?></strong>
    </article>
</section>

<section class="sp-layout">
    <div class="sp-col">
        <div class="panel-card sp-card">
            <div class="sp-card-head">
                <h2>Kurslarım</h2>
                <a href="<?= e(student_panel_url('kurslar')) ?>">Tümü</a>
            </div>
            <?php if (!$enrollments): ?>
                <div class="sp-empty" style="padding:1.25rem 0.5rem;">
                    <p>Henüz kayıtlı kursun yok.</p>
                    <a class="btn btn-primary btn-sm" href="<?= e(url('kurslar')) ?>">Kurslara göz at</a>
                </div>
            <?php else: ?>
                <ul class="sp-list">
                    <?php foreach ($enrollments as $row): ?>
                        <li>
                            <div>
                                <strong><?= e($row['title']) ?></strong>
                                <span><?= e($row['instructor_name'] ?? 'Eğitmen') ?> · <?= e($row['level'] ?? '') ?></span>
                            </div>
                            <div class="sp-progress" aria-label="İlerleme">
                                <span style="width: <?= (int) $row['progress_percent'] ?>%"></span>
                            </div>
                            <em>%<?= (int) $row['progress_percent'] ?></em>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="panel-card sp-card">
            <div class="sp-card-head">
                <h2>Ödevler</h2>
                <a href="<?= e(student_panel_url('odevler')) ?>">Tümü</a>
            </div>
            <?php if (!$assignments): ?>
                <p class="panel-muted">Bekleyen ödev yok.</p>
            <?php else: ?>
                <ul class="sp-list sp-list-simple">
                    <?php foreach ($assignments as $a): ?>
                        <li>
                            <div>
                                <strong><?= e($a['title']) ?></strong>
                                <span><?= e($a['course_title']) ?></span>
                            </div>
                            <span class="sp-badge <?= empty($a['submission_id']) ? 'is-warn' : 'is-ok' ?>">
                                <?= empty($a['submission_id']) ? 'Bekliyor' : 'Yüklendi' ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="sp-col">
        <div class="panel-card sp-card sp-card-live">
            <div class="sp-card-head">
                <h2>Yaklaşan canlı dersler</h2>
                <a href="<?= e(student_panel_url('sinif')) ?>">Sınıf</a>
            </div>
            <?php if (!$sessions): ?>
                <p class="panel-muted">Planlanmış ders bulunmuyor.</p>
            <?php else: ?>
                <ul class="sp-session-list">
                    <?php foreach ($sessions as $s): ?>
                        <li>
                            <div>
                                <strong><?= e($s['title']) ?></strong>
                                <span><?= e($s['course_title']) ?> · <?= e($s['instructor_name'] ?? '') ?></span>
                                <time><?= e(date('d.m.Y H:i', strtotime((string) $s['starts_at']))) ?></time>
                            </div>
                            <?php
                            $join = meeting_join_for_live_session($s, 'participant');
                            if (!empty($join['ready']) && !empty($join['url'])):
                            ?>
                                <a class="btn btn-primary btn-sm"
                                   href="<?= e((string) $join['url']) ?>"
                                   target="_blank"
                                   rel="noopener"
                                   title="<?= e($join['hint']) ?>"
                                   data-meeting-provider="<?= e($join['provider']) ?>">Katıl</a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="sp-quick">
            <a class="sp-quick-link" href="<?= e(student_panel_url('mesajlar')) ?>">
                <span class="sp-quick-ico"><?= panel_nav_icon('mail') ?></span>
                <span>
                    <strong>Mesajlar</strong>
                    <span>Öğretmenine yaz</span>
                </span>
            </a>
            <a class="sp-quick-link" href="<?= e(student_panel_url('sinavlar')) ?>">
                <span class="sp-quick-ico"><?= panel_nav_icon('exam') ?></span>
                <span>
                    <strong>Sınavlar</strong>
                    <span>Açık sınavlara gir</span>
                </span>
            </a>
            <a class="sp-quick-link" href="<?= e(student_panel_url('sonuclar')) ?>">
                <span class="sp-quick-ico"><?= panel_nav_icon('results') ?></span>
                <span>
                    <strong>Sonuçlar</strong>
                    <span>Sınav skorların</span>
                </span>
            </a>
            <a class="sp-quick-link" href="<?= e(student_panel_url('sertifikalar')) ?>">
                <span class="sp-quick-ico"><?= panel_nav_icon('award') ?></span>
                <span>
                    <strong>Sertifika</strong>
                    <span>Tamamlama belgen</span>
                </span>
            </a>
        </div>
    </div>
</section>
