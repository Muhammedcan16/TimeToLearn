<?php

declare(strict_types=1);

$flash = (string) ($pageFlash ?? '');
$flashType = (string) ($pageFlashType ?? 'success');
$instructorId = teacher_instructor_id() ?? 0;
$courses = teacher_courses($instructorId);
$rows = teacher_assignments($instructorId);
?>
<div class="panel-hero">
    <div>
        <h2>Ödevler</h2>
        <p class="panel-muted">Yeni ödev oluşturun, atayın ve teslimleri yönetin. Notlandırma için <a href="<?= e(teacher_panel_url('panel/degerlendirmeler')) ?>">Değerlendirmeler</a> sayfasına gidin.</p>
    </div>
    <span class="panel-badge"><?= count($rows) ?> ödev</span>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<?php if ($instructorId < 1): ?>
    <div class="panel-card sp-empty"><h3>Eğitmen profili yok</h3></div>
<?php else: ?>

<section class="panel-card panel-form tp-create-card" style="margin-bottom:1.25rem;">
    <div class="tp-create-head">
        <div>
            <h2 class="tp-create-title">Yeni ödev</h2>
            <p class="panel-muted tp-create-lead">Temel bilgileri girin; sınıf / öğrenci ataması oluşturduktan sonra detayda yapılır. Varsayılan: tüm sınıf.</p>
        </div>
        <span class="tp-create-icon" aria-hidden="true"><?= panel_nav_icon('task') ?></span>
    </div>

    <?php if ($courses === []): ?>
        <p class="panel-muted">Önce bir kurs oluşturun.</p>
    <?php else: ?>
        <form method="post" class="tp-create-form">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="create">

            <div class="tp-create-block">
                <h3 class="tp-create-block-title">Temel bilgiler</h3>
                <div class="tp-create-grid tp-create-grid--2">
                    <div class="form-group">
                        <label for="course_id">Kurs / sınıf</label>
                        <select id="course_id" name="course_id" class="ap-select" required>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"><?= e((string) $c['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="title">Başlık</label>
                        <input id="title" type="text" name="title" required placeholder="örn. 1. Hafta ödevi" autocomplete="off">
                    </div>
                    <div class="form-group" style="align-self:end;">
                        <label class="ap-switch" style="margin:0;">
                            <input type="checkbox" name="is_active" value="1" checked>
                            <span class="ap-switch-ui" aria-hidden="true"></span>
                            <span class="ap-switch-label">Aktif</span>
                        </label>
                        <span class="tp-create-hint">Kapalı ödevler öğrenci listesinde görünmez.</span>
                    </div>
                </div>
            </div>

            <div class="tp-create-block">
                <h3 class="tp-create-block-title">Zamanlama ve puan</h3>
                <div class="tp-create-grid tp-create-grid--3">
                    <div class="form-group">
                        <label for="starts_at">Başlangıç</label>
                        <input id="starts_at" type="datetime-local" name="starts_at">
                    </div>
                    <div class="form-group">
                        <label for="due_at">Son teslim</label>
                        <input id="due_at" type="datetime-local" name="due_at">
                    </div>
                    <div class="form-group">
                        <label for="max_score">Maks. puan</label>
                        <input id="max_score" type="number" name="max_score" min="1" max="1000" value="100">
                    </div>
                </div>
            </div>

            <div class="tp-create-block">
                <h3 class="tp-create-block-title">Yönerge</h3>
                <div class="form-group tp-create-desc">
                    <label for="description">Açıklama <span class="panel-muted">(isteğe bağlı)</span></label>
                    <textarea id="description" name="description" rows="3" placeholder="Öğrenciye yönerge"></textarea>
                </div>
            </div>

            <div class="tp-create-foot">
                <p class="panel-muted tp-create-note">Sonraki adım: detay sayfasında sınıf / öğrenci ataması yapın.</p>
                <button type="submit" class="btn btn-primary">
                    Ödevi oluştur
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                </button>
            </div>
        </form>
    <?php endif; ?>
</section>

<div class="sp-exam-grid">
    <?php foreach ($rows as $row): ?>
        <?php $pendingCount = (int) ($row['pending_count'] ?? 0); ?>
        <article class="panel-card sp-exam-card">
            <div class="sp-card-head" style="margin-bottom:0.5rem;">
                <span class="sp-badge <?= !empty($row['is_active']) ? 'is-ok' : 'is-muted' ?>">
                    <?= !empty($row['is_active']) ? 'Aktif' : 'Pasif' ?>
                </span>
                <?php if ($pendingCount > 0): ?>
                    <span class="sp-badge is-warn"><?= $pendingCount ?> değerlendirme</span>
                <?php endif; ?>
            </div>
            <h2><?= e((string) $row['title']) ?></h2>
            <p class="panel-muted"><?= e((string) ($row['course_title'] ?? '')) ?></p>
            <ul class="sp-detail-list">
                <li>
                    <span>Başlangıç</span>
                    <strong><?= !empty($row['starts_at']) ? e(date('d.m.Y H:i', strtotime((string) $row['starts_at']))) : '—' ?></strong>
                </li>
                <li>
                    <span>Son teslim</span>
                    <strong><?= !empty($row['due_at']) ? e(date('d.m.Y H:i', strtotime((string) $row['due_at']))) : '—' ?></strong>
                </li>
                <li><span>Maks. puan</span><strong><?= (int) ($row['max_score'] ?? 100) ?></strong></li>
                <li><span>Teslim</span><strong><?= (int) ($row['submission_count'] ?? 0) ?></strong></li>
                <li>
                    <span>Atama</span>
                    <strong><?= (int) ($row['assignee_count'] ?? 0) > 0 ? ((int) $row['assignee_count'] . ' öğrenci') : 'Tüm sınıf' ?></strong>
                </li>
            </ul>
            <div class="sp-course-actions" style="margin-top:auto;">
                <a class="btn btn-outline btn-sm" href="<?= e(teacher_panel_url('panel/odevler/' . (int) $row['id'])) ?>">Görüntüle</a>
                <?php if ($pendingCount > 0): ?>
                    <a class="btn btn-primary btn-sm" href="<?= e(teacher_panel_url('panel/degerlendirmeler')) ?>">Değerlendir</a>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php if ($rows === []): ?>
    <div class="panel-card sp-empty"><h3>Ödev yok</h3><p>Yukarıdan yeni ödev oluşturun.</p></div>
<?php endif; ?>
<?php endif; ?>
