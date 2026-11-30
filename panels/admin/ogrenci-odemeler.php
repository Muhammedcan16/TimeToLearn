<?php

declare(strict_types=1);

$studentId = (int) ($studentId ?? 0);
$user = admin_user_by_id($studentId, 'student');
$flash = (string) ($pageFlash ?? '');
$flashType = (string) ($pageFlashType ?? 'success');

if ($user === null) {
    ?>
    <div class="panel-card sp-empty">
        <h3>Öğrenci bulunamadı</h3>
        <p><a href="<?= e(admin_panel_url('panel/ogrenciler')) ?>">Listeye dön</a></p>
    </div>
    <?php
    return;
}

$payments = admin_student_payments($studentId);
$enrollments = admin_student_enrollments($studentId);
$statusLabels = admin_payment_status_labels();
$methodLabels = admin_payment_method_labels();

$totalPaid = 0;
$totalPending = 0;
foreach ($payments as $p) {
    $amt = (int) ($p['amount'] ?? 0);
    $st = (string) ($p['status'] ?? '');
    if ($st === 'paid') {
        $totalPaid += $amt;
    } elseif ($st === 'pending' || $st === 'partial') {
        $totalPending += $amt;
    }
}
?>
<div class="panel-hero">
    <div>
        <p class="panel-muted" style="margin:0 0 0.35rem;">
            <a href="<?= e(admin_panel_url('panel/ogrenciler')) ?>">← Öğrenciler</a>
            ·
            <a href="<?= e(admin_panel_url('panel/ogrenciler/' . $studentId)) ?>">Detay</a>
        </p>
        <h2>Ödemeler · <?= e((string) $user['name']) ?></h2>
        <p class="panel-muted">Kurs ödemelerini ekleyin, durumlarını takip edin.</p>
    </div>
    <div class="ap-hero-actions">
        <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/ogrenciler/' . $studentId . '/kurslar')) ?>">Kurslar</a>
        <a class="btn btn-primary btn-sm" href="<?= e(admin_panel_url('panel/ogrenciler/' . $studentId)) ?>">Detay / Düzenle</a>
    </div>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card" style="margin-bottom:1.25rem;">
    <ul class="sp-detail-list">
        <li><span>Ödenen</span><strong><?= e(format_price_try($totalPaid)) ?></strong></li>
        <li><span>Bekleyen / kısmi</span><strong><?= e(format_price_try($totalPending)) ?></strong></li>
        <li><span>Kayıt</span><strong><?= count($payments) ?></strong></li>
    </ul>
</section>

<section class="panel-card panel-form" style="margin-bottom:1.25rem;">
    <h2 class="sp-section-title" style="margin-top:0;">Ödeme ekle</h2>
    <form method="post">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="create_payment">
        <div class="ap-form-grid">
            <div class="form-group">
                <label for="enrollment_id">Kurs kaydı</label>
                <select id="enrollment_id" name="enrollment_id" class="ap-select" style="width:100%;">
                    <option value="0">Kurs seçilmedi</option>
                    <?php foreach ($enrollments as $e): ?>
                        <?php
                        $price = isset($e['course_price']) && $e['course_price'] !== null && $e['course_price'] !== ''
                            ? (int) $e['course_price']
                            : 0;
                        ?>
                        <option value="<?= (int) $e['id'] ?>"
                                data-course="<?= (int) $e['course_id'] ?>"
                                data-amount="<?= $price ?>">
                            <?= e((string) ($e['course_title'] ?? 'Kurs')) ?>
                            <?= $price > 0 ? ' · ' . format_price_try($price) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <input type="hidden" name="course_id" id="course_id" value="0">
            <div class="form-group">
                <label for="amount">Tutar (₺)</label>
                <input id="amount" type="number" name="amount" min="0" value="0" required>
            </div>
            <div class="form-group">
                <label for="status">Durum</label>
                <select id="status" name="status" class="ap-select" style="width:100%;">
                    <?php foreach ($statusLabels as $val => $lab): ?>
                        <option value="<?= e($val) ?>" <?= $val === 'pending' ? 'selected' : '' ?>><?= e($lab) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="method">Yöntem</label>
                <select id="method" name="method" class="ap-select" style="width:100%;">
                    <option value="">—</option>
                    <?php foreach ($methodLabels as $val => $lab): ?>
                        <option value="<?= e($val) ?>"><?= e($lab) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="due_at">Vade</label>
                <input id="due_at" type="date" name="due_at">
            </div>
            <div class="form-group">
                <label for="paid_at">Ödeme tarihi</label>
                <input id="paid_at" type="datetime-local" name="paid_at">
            </div>
            <div class="form-group">
                <label for="reference">Referans / dekont no</label>
                <input id="reference" type="text" name="reference" placeholder="Opsiyonel">
            </div>
            <div class="form-group">
                <label for="note">Not</label>
                <input id="note" type="text" name="note" placeholder="Opsiyonel">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Kaydet</button>
    </form>
</section>
<script>
(function () {
    const enroll = document.getElementById('enrollment_id');
    const course = document.getElementById('course_id');
    const amount = document.getElementById('amount');
    if (!enroll || !course || !amount) return;
    const sync = () => {
        const opt = enroll.options[enroll.selectedIndex];
        course.value = opt && opt.dataset.course ? opt.dataset.course : '0';
        if (opt && opt.dataset.amount && Number(opt.dataset.amount) > 0) {
            amount.value = opt.dataset.amount;
        }
    };
    enroll.addEventListener('change', sync);
    sync();
})();
</script>

<div class="panel-card ap-table-wrap">
    <?php if ($payments === []): ?>
        <p class="panel-muted" style="margin:0;">Henüz ödeme kaydı yok.</p>
    <?php else: ?>
        <table class="ap-table">
            <thead>
                <tr>
                    <th>Kurs</th>
                    <th>Tutar</th>
                    <th>Durum</th>
                    <th>Yöntem</th>
                    <th>Vade</th>
                    <th>Ödeme</th>
                    <th>Referans</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $p): ?>
                    <?php
                    $pst = (string) ($p['status'] ?? 'pending');
                    $pmethod = (string) ($p['method'] ?? '');
                    $paidLocal = '';
                    if (!empty($p['paid_at'])) {
                        $paidLocal = date('Y-m-d\TH:i', strtotime((string) $p['paid_at']));
                    }
                    ?>
                    <tr>
                        <td>
                            <strong><?= e((string) (($p['course_title'] ?? '') !== '' ? $p['course_title'] : 'Genel')) ?></strong>
                            <?php if (!empty($p['note'])): ?>
                                <div class="panel-muted" style="font-size:0.78rem;"><?= e((string) $p['note']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e(format_price_try((int) ($p['amount'] ?? 0))) ?></td>
                        <td>
                            <span class="panel-badge<?= $pst === 'paid' ? ' ap-badge-ok' : ($pst === 'cancelled' || $pst === 'refunded' ? ' ap-badge-cancelled' : '') ?>">
                                <?= e($statusLabels[$pst] ?? $pst) ?>
                            </span>
                        </td>
                        <td><?= e($methodLabels[$pmethod] ?? ($pmethod !== '' ? $pmethod : '—')) ?></td>
                        <td><?= !empty($p['due_at']) ? e(date('d.m.Y', strtotime((string) $p['due_at']))) : '—' ?></td>
                        <td><?= !empty($p['paid_at']) ? e(date('d.m.Y H:i', strtotime((string) $p['paid_at']))) : '—' ?></td>
                        <td>
                            <?php
                            $ref = trim((string) ($p['reference'] ?? ''));
                            $gwOrder = trim((string) ($p['gateway_order_id'] ?? ''));
                            $gwStatus = trim((string) ($p['gateway_status'] ?? ''));
                            $gwName = trim((string) ($p['gateway'] ?? ''));
                            ?>
                            <?= e($ref !== '' ? $ref : '—') ?>
                            <?php if ($gwOrder !== '' || $gwName !== ''): ?>
                                <div class="panel-muted" style="font-size:0.75rem;margin-top:0.2rem;">
                                    <?php if ($gwName !== ''): ?>
                                        <span><?= e(strtoupper($gwName)) ?></span>
                                    <?php endif; ?>
                                    <?php if ($gwOrder !== ''): ?>
                                        · <code style="font-size:0.72rem;"><?= e($gwOrder) ?></code>
                                    <?php endif; ?>
                                    <?php if ($gwStatus !== ''): ?>
                                        · <?= e($gwStatus) ?>
                                    <?php endif; ?>
                                    <?php if ($pst === 'paid' && $gwName !== ''): ?>
                                        · otomatik
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <details class="ap-payment-edit">
                                <summary class="btn btn-outline btn-sm">Düzenle</summary>
                                <form method="post" class="panel-form" style="margin-top:0.75rem;min-width:16rem;">
                                    <?= auth_csrf_field() ?>
                                    <input type="hidden" name="action" value="update_payment">
                                    <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                                    <div class="form-group">
                                        <label>Tutar (₺)</label>
                                        <input type="number" name="amount" min="0" value="<?= (int) ($p['amount'] ?? 0) ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Durum</label>
                                        <select name="status" class="ap-select" style="width:100%;">
                                            <?php foreach ($statusLabels as $val => $lab): ?>
                                                <option value="<?= e($val) ?>" <?= $pst === $val ? 'selected' : '' ?>><?= e($lab) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Yöntem</label>
                                        <select name="method" class="ap-select" style="width:100%;">
                                            <option value="">—</option>
                                            <?php foreach ($methodLabels as $val => $lab): ?>
                                                <option value="<?= e($val) ?>" <?= $pmethod === $val ? 'selected' : '' ?>><?= e($lab) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Vade</label>
                                        <input type="date" name="due_at" value="<?= e((string) ($p['due_at'] ?? '')) ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Ödeme tarihi</label>
                                        <input type="datetime-local" name="paid_at" value="<?= e($paidLocal) ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Referans</label>
                                        <input type="text" name="reference" value="<?= e((string) ($p['reference'] ?? '')) ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Not</label>
                                        <input type="text" name="note" value="<?= e((string) ($p['note'] ?? '')) ?>">
                                    </div>
                                    <div class="ap-row-actions" style="flex-direction:row;flex-wrap:wrap;">
                                        <button type="submit" class="btn btn-primary btn-sm">Kaydet</button>
                                    </div>
                                </form>
                                <form method="post" style="margin-top:0.5rem;">
                                    <?= auth_csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_payment">
                                    <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm"
                                            data-confirm="Bu ödeme kaydı silinsin mi?"
                                            data-confirm-action="Sil">Sil</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
