<?php

$instructorId = teacher_instructor_id() ?? 0;
$courses = teacher_courses($instructorId);

?>
<div class="sp-page-intro" style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:flex-start;">
    <p style="margin:0;">Size atanan veya sizin oluşturduğunuz kurslar. Müfredat, ödev ve sınav ekleyin; yayın için yönetici onayı gerekir.</p>
    <?php if ($instructorId > 0): ?>
        <a class="btn btn-primary btn-sm" href="<?= e(teacher_panel_url('panel/kurslar/yeni')) ?>">+ Yeni kurs</a>
    <?php endif; ?>
</div>

<?php if ($instructorId < 1): ?>
    <div class="panel-card sp-empty">
        <h3>Eğitmen profili yok</h3>
        <p>Hesabınıza bağlı eğitmen kaydı bulunamadı. Yönetimle iletişime geçin.</p>
    </div>
<?php elseif ($courses === []): ?>
    <div class="panel-card sp-empty">
        <div class="sp-empty-icon"><?= panel_nav_icon('book') ?></div>
        <h3>Henüz kurs yok</h3>
        <p>Yeni bir kurs oluşturup müfredatını hazırlayın; ardından yönetime onay için gönderin.</p>
        <a class="btn btn-primary" href="<?= e(teacher_panel_url('panel/kurslar/yeni')) ?>">Kurs oluştur</a>
    </div>
<?php else: ?>
    <div class="sp-course-grid">
        <?php foreach ($courses as $row): ?>
            <?php $badge = course_approval_badge($row['approval_status'] ?? 'draft', (int) ($row['is_published'] ?? 0)); ?>
            <article class="panel-card sp-course-card">
                <?php if (!empty($row['image'])): ?>
                    <img src="<?= e(media_url((string) $row['image'])) ?>" alt="" style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:10px;margin-bottom:0.75rem;">
                <?php else: ?>
                    <div class="sp-course-icon" aria-hidden="true"><?= e($row['icon'] ?: '📘') ?></div>
                <?php endif; ?>
                <div class="sp-card-head" style="margin-bottom:0.35rem;">
                    <p class="sp-tag" style="margin:0;"><?= e((string) ($row['category_name'] ?? '')) ?></p>
                    <span class="sp-badge <?= e($badge['class']) ?>"><?= e($badge['label']) ?></span>
                </div>
                <h2><?= e((string) $row['title']) ?></h2>
                <p class="panel-muted">
                    <?= e((string) ($row['level'] ?? '')) ?> ·
                    <?= e((string) ($row['format'] ?? '')) ?> ·
                    <?= e((string) ($row['duration_label'] ?? '')) ?>
                </p>
                <?php if (($row['approval_status'] ?? '') === 'rejected' && !empty($row['review_note'])): ?>
                    <p class="panel-muted" style="font-size:0.85rem;color:#b91c1c;"><?= e((string) $row['review_note']) ?></p>
                <?php endif; ?>
                <ul class="sp-detail-list">
                    <li><span>Kayıtlı öğrenci</span><strong><?= (int) ($row['enrollment_count'] ?? 0) ?></strong></li>
                    <li><span>Ödev</span><strong><?= (int) ($row['assignment_count'] ?? 0) ?></strong></li>
                    <li><span>Sınav</span><strong><?= (int) ($row['exam_count'] ?? 0) ?></strong></li>
                </ul>
                <div class="sp-course-actions">
                    <a class="btn btn-primary btn-sm" href="<?= e(teacher_panel_url('panel/kurslar/' . (int) $row['id'])) ?>">Düzenle</a>
                    <?php if (!empty($row['is_published']) && !empty($row['slug'])): ?>
                        <a class="btn btn-outline btn-sm" href="<?= e(course_url((string) $row['slug'])) ?>" target="_blank" rel="noopener">Sitede aç</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
