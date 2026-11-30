<?php

declare(strict_types=1);

$instructorId = teacher_instructor_id() ?? 0;
$students = teacher_students_overview($instructorId);
$enrollLabels = [
    'active' => 'Aktif',
    'pending' => 'Bekliyor',
    'completed' => 'Tamamlandı',
];
?>
<div class="panel-hero">
    <div>
        <h2>Öğrenciler</h2>
        <p class="panel-muted">Yalnızca sizin kurslarınıza kayıtlı öğrenciler. Kurs, ödev, sınav ve devam takibi yapın.</p>
    </div>
    <span class="panel-badge"><?= count($students) ?> öğrenci</span>
</div>

<?php if ($instructorId < 1): ?>
    <div class="panel-card sp-empty">
        <h3>Eğitmen profili yok</h3>
        <p>Öğrenci listesi için eğitmen kaydı gerekir.</p>
    </div>
<?php elseif ($students === []): ?>
    <div class="panel-card sp-empty">
        <div class="sp-empty-icon"><?= panel_nav_icon('users') ?></div>
        <h3>Öğrenci yok</h3>
        <p>Kurslarınıza kayıt olduğunda öğrenciler burada listelenir.</p>
    </div>
<?php else: ?>
    <div class="panel-card ap-table-wrap">
        <table class="ap-table">
            <thead>
                <tr>
                    <th>Öğrenci</th>
                    <th>Kursları</th>
                    <th>Ort. ilerleme</th>
                    <th>Takip</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $s): ?>
                    <?php $sid = (int) $s['user_id']; ?>
                    <tr>
                        <td>
                            <strong><?= e((string) $s['name']) ?></strong><br>
                            <span class="panel-muted"><?= e((string) $s['email']) ?></span>
                        </td>
                        <td>
                            <ul class="tp-student-course-list">
                                <?php foreach ($s['courses'] as $c): ?>
                                    <li>
                                        <strong><?= e((string) $c['title']) ?></strong>
                                        <span class="panel-muted">
                                            · <?= e($enrollLabels[(string) ($c['status'] ?? '')] ?? (string) ($c['status'] ?? '')) ?>
                                            · %<?= (int) ($c['progress_percent'] ?? 0) ?>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </td>
                        <td>%<?= (int) ($s['avg_progress'] ?? 0) ?></td>
                        <td>
                            <div class="sp-course-actions" style="flex-wrap:wrap;gap:0.35rem;">
                                <a class="btn btn-outline btn-sm" href="<?= e(teacher_panel_url('panel/ogrenciler/' . $sid . '?sekme=kurslar')) ?>">Kurslar</a>
                                <a class="btn btn-outline btn-sm" href="<?= e(teacher_panel_url('panel/ogrenciler/' . $sid . '?sekme=odevler')) ?>">Ödevler</a>
                                <a class="btn btn-outline btn-sm" href="<?= e(teacher_panel_url('panel/ogrenciler/' . $sid . '?sekme=sinavlar')) ?>">Sınavlar</a>
                                <a class="btn btn-primary btn-sm" href="<?= e(teacher_panel_url('panel/ogrenciler/' . $sid . '?sekme=devam')) ?>">Yoklama</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
