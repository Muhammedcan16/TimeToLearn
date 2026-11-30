<?php

declare(strict_types=1);

$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = trim((string) ($_GET['durum'] ?? 'all'));
$allRows = admin_students();
$rows = $allRows;
$statusLabels = admin_student_status_labels();
$methodLabels = admin_payment_method_labels();

if ($q !== '') {
    $qLower = mb_strtolower($q, 'UTF-8');
    $rows = array_values(array_filter($rows, static function (array $r) use ($qLower): bool {
        $hay = mb_strtolower(
            ($r['name'] ?? '') . ' ' . ($r['email'] ?? '') . ' ' . ($r['phone'] ?? '') . ' ' . ($r['tc_kimlik'] ?? ''),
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

$pendingCount = count(array_filter(
    $allRows,
    static fn(array $r): bool => (string) ($r['status'] ?? '') === 'pending'
));

$listPath = panel_app_route('admin', 'panel/ogrenciler');
$flash = (string) ($pageFlash ?? '');
$flashType = (string) ($pageFlashType ?? 'success');
?>
<div class="panel-hero">
    <div>
        <h2>Öğrenciler</h2>
        <p class="panel-muted">
            Site ödeme formundan gelen yeni kayıtlar <strong>Bekliyor</strong> görünür.
            Muhasebede ödeme onaylanınca aktifleşir ve kursa kaydolur.
            Pasif hesaplar giriş yapamaz; silme işlemi kalıcıdır.
        </p>
    </div>
    <div class="ap-hero-actions">
        <?php if ($pendingCount > 0): ?>
            <a class="panel-badge" href="<?= e(admin_panel_url('panel/ogrenciler?durum=pending')) ?>" style="text-decoration:none;">
                <?= $pendingCount ?> bekleyen
            </a>
        <?php endif; ?>
        <span class="panel-badge"><?= count($rows) ?> kayıt</span>
        <a class="btn btn-primary btn-sm" href="<?= e(admin_panel_url('panel/ogrenciler/yeni')) ?>">+ Öğrenci ekle</a>
    </div>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<form class="panel-card pc-student-toolbar" method="get" action="<?= e(form_get_action($listPath)) ?>">
    <?= form_route_field($listPath) ?>
    <div class="pc-student-search">
        <label for="q">Ara</label>
        <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Ad, e-posta, telefon, T.C.…">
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
        <a class="btn btn-outline" href="<?= e(admin_panel_url('panel/ogrenciler')) ?>">Temizle</a>
    <?php endif; ?>
</form>

<div class="panel-card ap-table-wrap">
    <?php if ($rows === []): ?>
        <p class="panel-muted"><?= $q !== '' || $statusFilter !== 'all' ? 'Filtreye uygun öğrenci yok.' : 'Kayıtlı öğrenci yok.' ?></p>
    <?php else: ?>
        <table class="ap-table">
            <thead>
                <tr>
                    <th>Ad</th>
                    <th>E-posta</th>
                    <th>T.C.</th>
                    <th>Telefon</th>
                    <th>Kurs</th>
                    <th>Ödeme</th>
                    <th>Durum</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php
                    $sid = (int) $row['id'];
                    $st = (string) ($row['status'] ?? 'active');
                    $pendingPay = (int) ($row['pending_payment_count'] ?? 0) > 0;
                    $tc = preg_replace('/\D+/', '', (string) ($row['tc_kimlik'] ?? '')) ?? '';
                    ?>
                    <tr class="<?= $st === 'pending' ? 'is-active-row' : '' ?>">
                        <td><strong><?= e((string) $row['name']) ?></strong></td>
                        <td><?= e((string) $row['email']) ?></td>
                        <td>
                            <?php if (strlen($tc) === 11): ?>
                                <span style="font-family:ui-monospace,monospace;font-size:0.85rem;"><?= e($tc) ?></span>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= e((string) (($row['phone'] ?? '') !== '' ? $row['phone'] : '—')) ?></td>
                        <td>
                            <?php if ($st === 'pending' && !empty($row['pending_course_title'])): ?>
                                <span class="panel-muted" style="font-size:0.85rem;"><?= e((string) $row['pending_course_title']) ?></span>
                            <?php else: ?>
                                <?= (int) ($row['enrollment_count'] ?? 0) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($pendingPay): ?>
                                <span class="sp-badge is-warn">
                                    Bekliyor
                                    <?php
                                    $pm = (string) ($row['pending_payment_method'] ?? '');
                                    if ($pm !== '' && isset($methodLabels[$pm])):
                                        ?> · <?= e($methodLabels[$pm]) ?><?php
                                    endif;
                                    ?>
                                </span>
                            <?php elseif ($st === 'active'): ?>
                                <span class="sp-badge is-ok">—</span>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="panel-badge<?= $st === 'active' ? ' ap-badge-ok' : ($st === 'pending' ? '' : ($st === 'banned' || $st === 'inactive' ? ' ap-badge-cancelled' : '')) ?>">
                                <?= e($statusLabels[$st] ?? $st) ?>
                            </span>
                        </td>
                        <td>
                            <div class="ap-student-actions" style="flex-wrap:wrap;gap:0.35rem;">
                                <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/ogrenciler/' . $sid)) ?>">Detay</a>
                                <?php if ($st === 'inactive'): ?>
                                    <form method="post" action="<?= e(admin_panel_url('panel/ogrenciler')) ?>" style="display:inline;">
                                        <?= auth_csrf_field() ?>
                                        <input type="hidden" name="action" value="activate">
                                        <input type="hidden" name="student_id" value="<?= $sid ?>">
                                        <button type="submit" class="btn btn-primary btn-sm">Aktifleştir</button>
                                    </form>
                                <?php elseif (in_array($st, ['active', 'pending'], true)): ?>
                                    <form method="post" action="<?= e(admin_panel_url('panel/ogrenciler')) ?>" style="display:inline;">
                                        <?= auth_csrf_field() ?>
                                        <input type="hidden" name="action" value="deactivate">
                                        <input type="hidden" name="student_id" value="<?= $sid ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"
                                                data-confirm="Bu öğrenci hesabı pasifleştirilsin mi? Daha sonra tekrar aktifleştirebilirsiniz."
                                                data-confirm-action="Pasifleştir">Pasifleştir</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?= e(admin_panel_url('panel/ogrenciler')) ?>" style="display:inline;">
                                    <?= auth_csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="student_id" value="<?= $sid ?>">
                                    <button type="submit" class="btn btn-outline btn-sm"
                                            data-confirm="Bu öğrenci hesabı KALICI olarak silinecek. Ödemeler, kayıtlar ve ilgili veriler de silinir. Emin misiniz?"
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
