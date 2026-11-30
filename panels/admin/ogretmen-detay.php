<?php

declare(strict_types=1);

$teacherId = (int) ($teacherId ?? 0);
$user = admin_teacher_by_id($teacherId);
$flash = (string) ($detailFlash ?? '');
$flashType = (string) ($detailFlashType ?? 'success');
$revealedPassword = (string) ($revealedPassword ?? '');

if ($user === null) {
    ?>
    <div class="panel-card sp-empty">
        <h3>Öğretmen bulunamadı</h3>
        <p><a href="<?= e(admin_panel_url('panel/ogretmenler')) ?>">Listeye dön</a></p>
    </div>
    <?php
    return;
}

$instructorId = (int) ($user['instructor_id'] ?? 0);
$courses = admin_teacher_courses($instructorId);
$allCourses = admin_courses_for_teacher_assign();
$statusLabels = ['active' => 'Aktif', 'inactive' => 'Pasif', 'banned' => 'Engelli'];
$st = (string) ($user['status'] ?? 'active');
?>
<div class="panel-hero">
    <div>
        <p class="panel-muted" style="margin:0 0 0.35rem;"><a href="<?= e(admin_panel_url('panel/ogretmenler')) ?>">← Öğretmenler</a></p>
        <h2><?= e((string) $user['name']) ?></h2>
        <p class="panel-muted">Hesap, profil, şifre ve kurs ataması.</p>
    </div>
    <div class="ap-hero-meta">
        <span class="panel-badge<?= $st === 'active' ? ' ap-badge-ok' : '' ?>"><?= e($statusLabels[$st] ?? $st) ?></span>
    </div>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card" style="margin-bottom:1.25rem;">
    <ul class="sp-detail-list">
        <li><span>E-posta</span><strong><?= e((string) $user['email']) ?></strong></li>
        <li><span>Telefon</span><strong><?= e((string) (($user['phone'] ?? '') !== '' ? $user['phone'] : '—')) ?></strong></li>
        <li><span>Uzmanlık</span><strong><?= e((string) (($user['specialty'] ?? '') !== '' ? $user['specialty'] : '—')) ?></strong></li>
        <li><span>Slug</span><strong><?= e((string) (($user['instructor_slug'] ?? '') !== '' ? $user['instructor_slug'] : '—')) ?></strong></li>
        <li><span>Kayıt</span><strong><?= e(date('d.m.Y H:i', strtotime((string) $user['created_at']))) ?></strong></li>
        <li><span>Son giriş</span><strong><?= !empty($user['last_login_at']) ? e(date('d.m.Y H:i', strtotime((string) $user['last_login_at']))) : '—' ?></strong></li>
    </ul>
    <?php if (!empty($user['bio'])): ?>
        <p style="margin-top:0.85rem;"><?= nl2br(e((string) $user['bio'])) ?></p>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/_sifre-yonetimi.php'; ?>

<section class="panel-card panel-form" style="margin-bottom:1.25rem;">
    <h2 class="sp-section-title" style="margin-top:0;">Bilgileri düzenle</h2>
    <form method="post" enctype="multipart/form-data">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <div class="ap-form-grid">
            <div class="form-group">
                <label for="name">Ad Soyad</label>
                <input id="name" type="text" name="name" required value="<?= e((string) $user['name']) ?>">
            </div>
            <div class="form-group">
                <label for="email">E-posta</label>
                <input id="email" type="email" name="email" required value="<?= e((string) $user['email']) ?>">
            </div>
            <div class="form-group">
                <label for="phone">Telefon</label>
                <input id="phone" type="text" name="phone" value="<?= e((string) ($user['phone'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="specialty">Uzmanlık</label>
                <input id="specialty" type="text" name="specialty" value="<?= e((string) ($user['specialty'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="experience">Deneyim</label>
                <input id="experience" type="text" name="experience" value="<?= e((string) ($user['experience'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="initials">Baş harfler</label>
                <input id="initials" type="text" name="initials" maxlength="4" value="<?= e((string) ($user['initials'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="rating">Puan (0–5)</label>
                <input id="rating" type="number" name="rating" min="0" max="5" step="0.1" value="<?= e((string) ($user['rating'] ?? '5.0')) ?>">
            </div>
            <div class="form-group">
                <label for="color">Renk teması (1–6)</label>
                <input id="color" type="number" name="color" min="1" max="6" value="<?= (int) ($user['color'] ?? 1) ?>">
            </div>
            <div class="form-group">
                <label for="status">Durum</label>
                <select id="status" name="status" class="ap-select" style="width:100%;">
                    <?php foreach ($statusLabels as $val => $lab): ?>
                        <option value="<?= e($val) ?>" <?= $st === $val ? 'selected' : '' ?>><?= e($lab) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <?php media_upload_field('instructor', 'image_file', !empty($user['image']) ? (string) $user['image'] : null); ?>

        <div class="form-group">
            <label for="bio">Biyografi</label>
            <textarea id="bio" name="bio" rows="3"><?= e((string) ($user['bio'] ?? '')) ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Kaydet</button>
    </form>
</section>

<section class="sp-courses-block">
    <h2 class="sp-section-title">Kurs ataması</h2>
    <?php if ($instructorId < 1): ?>
        <div class="panel-card"><p class="panel-muted">Eğitmen profili yok; kurs atanamaz. Öğretmen kaydını düzenleyip kaydedin.</p></div>
    <?php else: ?>
        <div class="panel-card panel-form" style="margin-bottom:1rem;">
            <form method="post" class="ap-form-grid" style="align-items:end;">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="assign_course">
                <div class="form-group" style="grid-column:1 / -1;">
                    <label for="course_id">Kurs ata</label>
                    <select id="course_id" name="course_id" class="ap-select" required style="width:100%;">
                        <option value="">Kurs seçin…</option>
                        <?php foreach ($allCourses as $c): ?>
                            <?php
                            $cid = (int) $c['id'];
                            $assignedTo = (int) ($c['instructor_id'] ?? 0);
                            $mine = $assignedTo === $instructorId;
                            $label = (string) $c['title'];
                            if ($assignedTo > 0 && !$mine) {
                                $label .= ' — şu an: ' . ((string) ($c['instructor_name'] ?? 'başka eğitmen'));
                            } elseif ($mine) {
                                $label .= ' — (zaten bu öğretmen)';
                            }
                            ?>
                            <option value="<?= $cid ?>" <?= $mine ? 'disabled' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Ata</button>
            </form>
        </div>

        <div class="panel-card ap-table-wrap">
            <?php if ($courses === []): ?>
                <p class="panel-muted">Bağlı kurs yok.</p>
            <?php else: ?>
                <table class="ap-table">
                    <thead>
                        <tr>
                            <th>Kurs</th>
                            <th>Seviye</th>
                            <th>Öğrenci</th>
                            <th>Yayın</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $c): ?>
                            <tr>
                                <td>
                                    <a href="<?= e(admin_panel_url('panel/kurslar/' . (int) $c['id'])) ?>"><?= e((string) $c['title']) ?></a>
                                </td>
                                <td><?= e((string) ($c['level'] ?? '—')) ?></td>
                                <td><?= (int) ($c['students_count'] ?? 0) ?></td>
                                <td><?= !empty($c['is_published']) ? 'Evet' : 'Hayır' ?></td>
                                <td>
                                    <form method="post" style="display:inline;">
                                        <?= auth_csrf_field() ?>
                                        <input type="hidden" name="action" value="unassign_course">
                                        <input type="hidden" name="course_id" value="<?= (int) $c['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"
                                                data-confirm="Kurs atamasını kaldırmak istediğinize emin misiniz?"
                                                data-confirm-action="Kaldır">Kaldır</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<section class="panel-card" style="margin-top:1.25rem;">
    <h2 class="sp-section-title" style="margin-top:0;">Hesap durumu</h2>
    <p class="panel-muted">Pasif hesap giriş yapamaz; daha sonra tekrar aktifleştirilebilir.</p>
    <div class="sp-course-actions" style="flex-wrap:wrap;gap:0.5rem;">
        <?php if ($st === 'inactive'): ?>
            <form method="post">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="activate">
                <button type="submit" class="btn btn-primary btn-sm">Aktifleştir</button>
            </form>
        <?php else: ?>
            <form method="post">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="deactivate">
                <button type="submit" class="btn btn-outline btn-sm"
                        data-confirm="Bu öğretmen hesabı pasifleştirilsin mi?"
                        data-confirm-action="Pasifleştir">Pasifleştir</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<section class="panel-card" style="margin-top:1.25rem;border-color:#fecaca;">
    <h2 class="sp-section-title" style="margin-top:0;color:#b91c1c;">Tehlikeli alan</h2>
    <p class="panel-muted">Öğretmen hesabını kalıcı siler. Kurs bağlantısı varsa önce atamaları kaldırın.</p>
    <form method="post">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <button type="submit" class="btn btn-outline btn-sm"
                data-confirm="Bu öğretmen hesabı KALICI olarak silinecek. Emin misiniz?"
                data-confirm-action="Sil">Öğretmeni sil</button>
    </form>
</section>
