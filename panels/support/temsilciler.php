<?php

declare(strict_types=1);

$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = trim((string) ($_GET['durum'] ?? 'all'));
$agents = support_agents($q);

if ($statusFilter !== 'all' && $statusFilter !== '') {
    $agents = array_values(array_filter(
        $agents,
        static fn(array $s): bool => (string) ($s['status'] ?? '') === $statusFilter
    ));
}

$statusLabels = [
    'active' => 'Aktif',
    'inactive' => 'Pasif',
    'banned' => 'Engelli',
];

$totalAll = count(support_agents($q));
?>
<div class="panel-hero">
    <div>
        <h2>Müşteri temsilcileri</h2>
        <p class="panel-muted">Destek ekibindeki müşteri temsilcileri. Ad, e-posta veya telefon ile arayabilirsiniz.</p>
    </div>
    <div class="ap-hero-meta">
        <span class="panel-badge"><?= count($agents) ?> kayıt</span>
    </div>
</div>

<form class="panel-card pc-student-toolbar" method="get" action="<?= e(form_get_action(support_ops_path('panel/temsilciler'))) ?>">
    <?= form_route_field(support_ops_path('panel/temsilciler')) ?>
    <div class="pc-student-search">
        <label for="q">Ara</label>
        <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Ad, e-posta, telefon…">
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
        <a class="btn btn-outline" href="<?= e(support_ops_url('panel/temsilciler')) ?>">Temizle</a>
    <?php endif; ?>
</form>

<div class="panel-card ap-table-wrap">
    <?php if ($agents === []): ?>
        <p class="panel-muted">
            <?= $q !== '' || ($statusFilter !== 'all' && $statusFilter !== '')
                ? 'Filtreye uygun müşteri temsilcisi bulunamadı.'
                : 'Henüz kayıtlı müşteri temsilcisi yok.' ?>
        </p>
    <?php else: ?>
        <table class="ap-table">
            <thead>
                <tr>
                    <th>Ad Soyad</th>
                    <th>E-posta</th>
                    <th>Telefon</th>
                    <th>Durum</th>
                    <th>Kayıt</th>
                    <th>Son giriş</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($agents as $a): ?>
                    <?php
                    $st = (string) ($a['status'] ?? 'active');
                    $created = (string) ($a['created_at'] ?? '');
                    $lastLogin = (string) ($a['last_login_at'] ?? '');
                    if ($created !== '' && str_contains($created, 'T')) {
                        $created = str_replace('T', ' ', substr($created, 0, 16));
                    }
                    if ($lastLogin !== '' && str_contains($lastLogin, 'T')) {
                        $lastLogin = str_replace('T', ' ', substr($lastLogin, 0, 16));
                    }
                    ?>
                    <tr>
                        <td><strong><?= e((string) ($a['name'] ?? '')) ?></strong></td>
                        <td>
                            <?php if (!empty($a['email'])): ?>
                                <a href="mailto:<?= e((string) $a['email']) ?>"><?= e((string) $a['email']) ?></a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= e((string) (($a['phone'] ?? '') !== '' ? $a['phone'] : '—')) ?></td>
                        <td>
                            <span class="panel-badge<?= $st === 'active' ? ' ap-badge-ok' : ($st === 'banned' ? ' ap-badge-cancelled' : '') ?>">
                                <?= e($statusLabels[$st] ?? $st) ?>
                            </span>
                        </td>
                        <td><?= e($created !== '' ? $created : '—') ?></td>
                        <td><?= e($lastLogin !== '' ? $lastLogin : '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($q === '' && $statusFilter === 'all'): ?>
            <p class="panel-muted" style="margin-top:0.75rem;">Toplam <?= (int) $totalAll ?> müşteri temsilcisi listeleniyor.</p>
        <?php endif; ?>
    <?php endif; ?>
</div>
