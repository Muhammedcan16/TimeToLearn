<?php

$uid = student_id();
$all = student_results_all($uid);
$exams = $all['exams'];
$assignments = $all['assignments'];
$hasAny = $exams !== [] || $assignments !== [];

?>
<div class="sp-page-intro">
    <p>Bu sayfada sana ait tüm sınav ve ödev değerlendirme sonuçları listelenir.</p>
    <?php if ($hasAny): ?>
        <p class="panel-muted" style="margin:0.35rem 0 0;">
            <?= count($exams) ?> sınav · <?= count($assignments) ?> ödev
        </p>
    <?php endif; ?>
</div>

<?php if (!$hasAny): ?>
    <div class="panel-card sp-empty">
        <div class="sp-empty-icon"><?= panel_nav_icon('results') ?></div>
        <h3>Henüz sonuç yok</h3>
        <p>Bir sınavı veya ödevi tamamladığında kayıtların burada görünür.</p>
        <div class="sp-course-actions">
            <a class="btn btn-primary" href="<?= e(student_panel_url('sinavlar')) ?>">Sınavlara Git</a>
            <a class="btn btn-outline" href="<?= e(student_panel_url('odevler')) ?>">Ödevlere Git</a>
        </div>
    </div>
<?php else: ?>

<section class="sp-courses-block" style="margin-bottom:1.75rem;">
    <h2 class="sp-section-title">Sınav sonuçları</h2>
    <?php if ($exams === []): ?>
        <div class="panel-card"><p class="panel-muted" style="margin:0;">Henüz tamamlanmış sınav yok.</p></div>
    <?php else: ?>
        <div class="sp-result-list">
            <?php foreach ($exams as $r): ?>
                <?php
                $visible = !empty($r['result_visible']);
                $pending = !empty($r['pending_review']);
                ?>
                <article class="panel-card sp-result-card">
                    <div class="sp-result-main">
                        <div class="sp-card-head" style="margin-bottom:0.4rem;">
                            <h2 style="margin:0;"><?= e((string) $r['exam_title']) ?></h2>
                            <?php if ($pending && !$visible): ?>
                                <span class="sp-badge is-warn">Değerlendirme bekliyor</span>
                            <?php elseif ($visible && !empty($r['passed'])): ?>
                                <span class="sp-badge is-ok">Geçti</span>
                            <?php elseif ($visible): ?>
                                <span class="sp-badge is-muted">Kaldı</span>
                            <?php else: ?>
                                <span class="sp-badge is-scheduled">İşleniyor</span>
                            <?php endif; ?>
                        </div>
                        <p class="panel-muted"><?= e((string) $r['course_title']) ?></p>
                        <ul class="sp-detail-list">
                            <li>
                                <span>Tarih</span>
                                <strong><?= e(date('d.m.Y H:i', strtotime((string) ($r['submitted_at'] ?? $r['started_at'])))) ?></strong>
                            </li>
                            <li>
                                <span>Skor</span>
                                <strong>
                                    <?php if ($visible && $r['score'] !== null): ?>
                                        %<?= (int) $r['score'] ?>
                                    <?php elseif ($pending): ?>
                                        Öğretmen notu bekleniyor
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </strong>
                            </li>
                            <li>
                                <span>Geçme barı</span>
                                <strong>%<?= (int) $r['pass_score'] ?></strong>
                            </li>
                        </ul>
                        <?php if (!empty($r['feedback']) && $visible): ?>
                            <p class="sp-feedback"><strong>Öğretmen notu:</strong> <?= e((string) $r['feedback']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="sp-result-actions">
                        <a class="btn btn-primary btn-sm" href="<?= e(student_panel_url('sonuclar/' . (int) $r['id'])) ?>">Detay</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="sp-courses-block">
    <h2 class="sp-section-title">Ödev sonuçları</h2>
    <?php if ($assignments === []): ?>
        <div class="panel-card"><p class="panel-muted" style="margin:0;">Henüz teslim edilmiş ödev yok.</p></div>
    <?php else: ?>
        <div class="sp-result-list">
            <?php foreach ($assignments as $r): ?>
                <?php
                $st = (string) ($r['status'] ?? '');
                $graded = $st === 'graded';
                $pending = $st === 'submitted';
                $returned = $st === 'returned';
                ?>
                <article class="panel-card sp-result-card">
                    <div class="sp-result-main">
                        <div class="sp-card-head" style="margin-bottom:0.4rem;">
                            <h2 style="margin:0;"><?= e((string) $r['assignment_title']) ?></h2>
                            <?php if ($pending): ?>
                                <span class="sp-badge is-warn">Değerlendirme bekliyor</span>
                            <?php elseif ($graded): ?>
                                <span class="sp-badge is-ok">Notlandı</span>
                            <?php elseif ($returned): ?>
                                <span class="sp-badge is-muted">İade</span>
                            <?php else: ?>
                                <span class="sp-badge is-scheduled"><?= e($st) ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="panel-muted"><?= e((string) $r['course_title']) ?></p>
                        <ul class="sp-detail-list">
                            <li>
                                <span>Teslim</span>
                                <strong><?= e(date('d.m.Y H:i', strtotime((string) ($r['submitted_at'] ?? 'now')))) ?></strong>
                            </li>
                            <li>
                                <span>Skor</span>
                                <strong>
                                    <?php if ($graded && $r['score'] !== null && $r['score'] !== ''): ?>
                                        <?= (int) $r['score'] ?> / <?= (int) $r['max_score'] ?>
                                    <?php elseif ($pending): ?>
                                        Öğretmen notu bekleniyor
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </strong>
                            </li>
                            <li>
                                <span>Maks. puan</span>
                                <strong><?= (int) $r['max_score'] ?></strong>
                            </li>
                        </ul>
                        <?php if (!empty($r['feedback']) && ($graded || $returned)): ?>
                            <p class="sp-feedback"><strong>Öğretmen notu:</strong> <?= e((string) $r['feedback']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="sp-result-actions">
                        <a class="btn btn-primary btn-sm" href="<?= e(student_panel_url('sonuclar/odev/' . (int) $r['id'])) ?>">Detay</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php endif; ?>
