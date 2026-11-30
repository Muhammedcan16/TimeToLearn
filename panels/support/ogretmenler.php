<?php

declare(strict_types=1);

$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = trim((string) ($_GET['durum'] ?? 'all'));
$teachers = support_teachers($q);

if ($statusFilter !== 'all' && $statusFilter !== '') {
    $teachers = array_values(array_filter(
        $teachers,
        static fn(array $s): bool => (string) ($s['status'] ?? '') === $statusFilter
    ));
}

$statusLabels = [
    'active' => 'Aktif',
    'inactive' => 'Pasif',
    'banned' => 'Engelli',
];

$totalAll = count(support_teachers($q));
?>
<div class="panel-hero">
    <div>
        <h2>Öğretmenler</h2>
        <p class="panel-muted">Sistemde kayıtlı öğretmenler. Ad, e-posta, telefon veya uzmanlık alanı ile arayabilirsiniz.</p>
    </div>
    <div class="ap-hero-meta">
        <span class="panel-badge"><?= count($teachers) ?> kayıt</span>
    </div>
</div>

<form class="panel-card pc-student-toolbar" method="get" action="<?= e(form_get_action(support_ops_path('panel/ogretmenler'))) ?>">
    <?= form_route_field(support_ops_path('panel/ogretmenler')) ?>
    <div class="pc-student-search">
        <label for="q">Ara</label>
        <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Ad, e-posta, telefon, uzmanlık…">
    </div>
    <div class="pc-student-status">
        <label for="durum">Durum</label>
        <select id="durum" name="durum">
            <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Tümü</option>
            <?php foreach ($statusLabels as $val => $lab): ?>
                <option value="<?= e($val) ?>" <?= $statusFilter === $val ? 'selected' : '' ?>><?= e($lab) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-primary">Filtrele</button>
    <?php if ($q !== '' || ($statusFilter !== 'all' && $statusFilter !== '')): ?>
        <a class="btn btn-outline" href="<?= e(support_ops_url('panel/ogretmenler')) ?>">Temizle</a>
    <?php endif; ?>
</form>

<div class="panel-card ap-table-wrap">
    <?php if ($teachers === []): ?>
        <p class="panel-muted">
            <?= $q !== '' || ($statusFilter !== 'all' && $statusFilter !== '')
                ? 'Filtreye uygun öğretmen bulunamadı.'
                : 'Henüz kayıtlı öğretmen yok.' ?>
        </p>
    <?php else: ?>
        <table class="ap-table">
            <thead>
                <tr>
                    <th>Ad Soyad</th>
                    <th>E-posta</th>
                    <th>Telefon</th>
                    <th>Uzmanlık</th>
                    <th>Kurs</th>
                    <th>Öğrenci</th>
                    <th>Durum</th>
                    <th>Son giriş</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($teachers as $t): ?>
                    <?php
                    $st = (string) ($t['status'] ?? 'active');
                    $lastLogin = (string) ($t['last_login_at'] ?? '');
                    if ($lastLogin !== '' && str_contains($lastLogin, 'T')) {
                        $lastLogin = str_replace('T', ' ', substr($lastLogin, 0, 16));
                    }
                    ?>
                    <tr>
                        <td><strong><?= e((string) ($t['name'] ?? '')) ?></strong></td>
                        <td>
                            <?php if (!empty($t['email'])): ?>
                                <a href="mailto:<?= e((string) $t['email']) ?>"><?= e((string) $t['email']) ?></a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= e((string) (($t['phone'] ?? '') !== '' ? $t['phone'] : '—')) ?></td>
                        <td><?= e((string) (($t['specialty'] ?? '') !== '' ? $t['specialty'] : '—')) ?></td>
                        <td><?= (int) ($t['courses_count'] ?? 0) ?></td>
                        <td><?= (int) ($t['students_count'] ?? 0) ?></td>
                        <td>
                            <span class="panel-badge<?= $st === 'active' ? ' ap-badge-ok' : ($st === 'banned' ? ' ap-badge-cancelled' : '') ?>">
                                <?= e($statusLabels[$st] ?? $st) ?>
                            </span>
                        </td>
                        <td><?= e($lastLogin !== '' ? $lastLogin : '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($q === '' && $statusFilter === 'all'): ?>
            <p class="panel-muted" style="margin-top:0.75rem;">Toplam <?= (int) $totalAll ?> öğretmen listeleniyor.</p>
        <?php endif; ?>
    <?php endif; ?>
</div>
