<?php

$flash = '';
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $res = admin_set_enrollment_status((int) ($_POST['enrollment_id'] ?? 0), (string) ($_POST['status'] ?? ''));
        if ($res['ok']) {
            $flash = 'Kayıt durumu güncellendi.';
        } else {
            $flash = $res['error'] ?? 'Güncellenemedi.';
            $flashType = 'error';
        }
    }
}

$rows = admin_enrollments();
?>
<div class="sp-page-intro">
    <p>Öğrenci–kurs kayıtları ve ilerleme durumları.</p>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<div class="panel-card ap-table-wrap">
    <?php if (!$rows): ?>
        <p class="panel-muted">Kayıt bulunmuyor.</p>
    <?php else: ?>
        <table class="ap-table">
            <thead>
                <tr>
                    <th>Öğrenci</th>
                    <th>Kurs</th>
                    <th>Eğitmen</th>
                    <th>İlerleme</th>
                    <th>Durum</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <strong><?= e($row['student_name']) ?></strong>
                            <div class="panel-muted" style="font-size:0.8rem;"><?= e($row['student_email']) ?></div>
                        </td>
                        <td><?= e($row['course_title']) ?></td>
                        <td><?= e($row['instructor_name'] ?? '—') ?></td>
                        <td>%<?= (int) $row['progress_percent'] ?></td>
                        <td><span class="sp-badge"><?= e($row['status']) ?></span></td>
                        <td>
                            <form method="post" class="ap-inline-form">
                                <?= auth_csrf_field() ?>
                                <input type="hidden" name="enrollment_id" value="<?= (int) $row['id'] ?>">
                                <select name="status" class="ap-select">
                                    <?php foreach (['active', 'pending', 'completed', 'cancelled'] as $st): ?>
                                        <option value="<?= $st ?>" <?= ($row['status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Kaydet</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
