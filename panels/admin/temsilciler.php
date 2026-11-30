<?php

declare(strict_types=1);

$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = trim((string) ($_GET['durum'] ?? 'all'));
$allRows = admin_agents();
$rows = $allRows;
$statusLabels = admin_agent_status_labels();
$flash = (string) ($pageFlash ?? '');
$flashType = (string) ($pageFlashType ?? 'success');

if ($q !== '') {
    $qLower = mb_strtolower($q, 'UTF-8');
    $rows = array_values(array_filter($rows, static function (array $r) use ($qLower): bool {
        $hay = mb_strtolower(
            ($r['name'] ?? '') . ' ' . ($r['email'] ?? '') . ' ' . ($r['phone'] ?? ''),
            'UTF-8'
        );

        return str_contains($hay, $qLower);
    }));
}

if ($statusFilter !== 'all' && $statusFilter !== '') {
    $rows = array_values(array_filter(
        $rows,
        static fn(array $r): bool => (string) ($r['status'] ?? '') === $statusFilter
    ));
}

$listPath = panel_app_route('admin', 'panel/temsilciler');
?>
<div class="panel-hero">
    <div>
        <h2>Müşteri Temsilcileri</h2>
        <p class="panel-muted">
            Destek paneline giriş yapacak müşteri temsilcilerini yönetin.
            Pasif hesaplar giriş yapamaz; silme işlemi kalıcıdır.
        </p>
    </div>
    <div class="ap-hero-actions">
        <span class="panel-badge"><?= count($rows) ?> kayıt</span>
        <a class="btn btn-primary btn-sm" href="<?= e(admin_panel_url('panel/temsilciler/yeni')) ?>">+ Temsilci ekle</a>
    </div>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<form class="panel-card pc-student-toolbar" method="get" action="<?= e(form_get_action($listPath)) ?>">
    <?= form_route_field($listPath) ?>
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
        <a class="btn btn-outline" href="<?= e(admin_panel_url('panel/temsilciler')) ?>">Temizle</a>
    <?php endif; ?>
</form>

<div class="panel-card ap-table-wrap">
    <?php if ($rows === []): ?>
        <p class="panel-muted"><?= $q !== '' || $statusFilter !== 'all' ? 'Filtreye uygun temsilci yok.' : 'Kayıtlı müşteri temsilcisi yok.' ?></p>
    <?php else: ?>
        <table class="ap-table">
            <thead>
                <tr>
                    <th>Ad</th>
                    <th>E-posta</th>
                    <th>Telefon</th>
                    <th>Durum</th>
                    <th>Kayıt</th>
                    <th>Son giriş</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php
                    $aid = (int) $row['id'];
                    $st = (string) ($row['status'] ?? 'active');
                    ?>
                    <tr>
                        <td><strong><?= e((string) $row['name']) ?></strong></td>
                        <td><?= e((string) $row['email']) ?></td>
                        <td><?= e((string) (($row['phone'] ?? '') !== '' ? $row['phone'] : '—')) ?></td>
                        <td>
                            <span class="panel-badge<?= $st === 'active' ? ' ap-badge-ok' : ($st === 'banned' || $st === 'inactive' ? ' ap-badge-cancelled' : '') ?>">
                                <?= e($statusLabels[$st] ?? $st) ?>
                            </span>
                        </td>
                        <td><?= !empty($row['created_at']) ? e(date('d.m.Y H:i', strtotime((string) $row['created_at']))) : '—' ?></td>
                        <td><?= !empty($row['last_login_at']) ? e(date('d.m.Y H:i', strtotime((string) $row['last_login_at']))) : '—' ?></td>
                        <td>
                            <div class="ap-student-actions" style="flex-wrap:wrap;gap:0.35rem;">
                                <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/temsilciler/' . $aid)) ?>">Detay</a>
                                <?php if ($st === 'inactive'): ?>
                                    <form method="post" action="<?= e(admin_panel_url('panel/temsilciler')) ?>" style="display:inline;">
                                        <?= auth_csrf_field() ?>
                                        <input type="hidden" name="action" value="activate">
                                        <input type="hidden" name="agent_id" value="<?= $aid ?>">
                                        <button type="submit" class="btn btn-primary btn-sm">Aktifleştir</button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="<?= e(admin_panel_url('panel/temsilciler')) ?>" style="display:inline;">
                                        <?= auth_csrf_field() ?>
                                        <input type="hidden" name="action" value="deactivate">
                                        <input type="hidden" name="agent_id" value="<?= $aid ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"
                                                data-confirm="Bu temsilci hesabı pasifleştirilsin mi? Daha sonra tekrar aktifleştirebilirsiniz."
                                                data-confirm-action="Pasifleştir">Pasifleştir</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?= e(admin_panel_url('panel/temsilciler')) ?>" style="display:inline;">
                                    <?= auth_csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="agent_id" value="<?= $aid ?>">
                                    <button type="submit" class="btn btn-outline btn-sm"
                                            data-confirm="Bu müşteri temsilcisi hesabı KALICI olarak silinecek. Emin misiniz?"
                                            data-confirm-action="Sil">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
