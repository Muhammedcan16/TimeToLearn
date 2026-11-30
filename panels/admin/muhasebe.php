<?php

declare(strict_types=1);

$flash = (string) ($pageFlash ?? '');
$flashType = (string) ($pageFlashType ?? 'success');

$tracks = admin_accounting_tracks();
$validTabs = array_merge(['ozet'], array_keys($tracks));
$tab = trim((string) ($_GET['sekme'] ?? 'ozet'));
if (!in_array($tab, $validTabs, true)) {
    $tab = 'ozet';
}

$from = trim((string) ($_GET['baslangic'] ?? ''));
$to = trim((string) ($_GET['bitis'] ?? ''));
if ($from !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $from = '';
}
if ($to !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $to = '';
}

$fromArg = $from !== '' ? $from : null;
$toArg = $to !== '' ? $to : null;

$summary = admin_accounting_summary($fromArg, $toArg);
$trackTotals = $summary['tracks'] ?? [];
$payrollRows = admin_teacher_payroll_rows($fromArg, $toArg);
$payrollSummary = admin_teacher_payroll_summary($payrollRows);
$payrollGroups = admin_teacher_payroll_grouped($payrollRows);

$students = admin_users_options_by_role('student');
$teachers = admin_users_options_by_role('teacher');
$supportStaff = admin_users_options_by_role('support');
$courses = admin_courses();

$categoryLabels = admin_accounting_category_labels();
$statusLabels = admin_accounting_status_labels();
$methodLabels = admin_accounting_method_labels();
$expenseKinds = admin_accounting_other_expense_kinds();
$typeLabels = ['income' => 'Gelir', 'expense' => 'Gider'];

$activeCategory = $tab !== 'ozet' ? (string) ($tracks[$tab]['category'] ?? '') : '';
$entries = $activeCategory !== ''
    ? admin_accounting_entries(null, $fromArg, $toArg, 300, $activeCategory)
    : [];

/** Uzun "Kurs ödemesi · kişi · kurs · yöntem" başlıklarını kısaltır. */
$entryLabel = static function (array $row): string {
    $party = trim((string) ($row['party_name'] ?? ''));
    if ($party !== '') {
        return $party;
    }
    $title = trim((string) ($row['title'] ?? ''));
    if ($title === '') {
        return 'Kayıt';
    }
    $parts = array_values(array_filter(array_map('trim', explode('·', $title)), static fn(string $p): bool => $p !== ''));
    if ($parts === []) {
        return $title;
    }
    // "Kurs ödemesi" / "Öğrenci ücreti" gibi genel etiketleri atla
    $skip = ['kurs ödemesi', 'öğrenci ücreti', 'öğretmen ödemesi', 'temsilci ödemesi'];
    foreach ($parts as $part) {
        if (!in_array(mb_strtolower($part, 'UTF-8'), $skip, true)) {
            return $part;
        }
    }

    return $parts[0];
};

$listPath = panel_app_route('admin', 'panel/muhasebe');
$tabUrl = static function (string $sekme) use ($listPath, $from, $to): string {
    $q = ['sekme' => $sekme];
    if ($from !== '') {
        $q['baslangic'] = $from;
    }
    if ($to !== '') {
        $q['bitis'] = $to;
    }

    return admin_panel_url('panel/muhasebe?' . http_build_query($q));
};

$renderEntryActions = static function (array $row) use ($statusLabels, $methodLabels): void {
    $st = (string) ($row['status'] ?? '');
    $method = (string) ($row['method'] ?? '');
    $party = trim((string) ($row['party_name'] ?? ''));
    $course = trim((string) ($row['course_title'] ?? ''));
    $subtitle = trim($party . ($course !== '' ? ' · ' . $course : ''));
    $entryId = (int) ($row['id'] ?? 0);
    $viewUrl = $entryId > 0 ? proforma_url($entryId, false) : '';
    $pdfUrl = $entryId > 0 ? proforma_url($entryId, true) : '';
    ?>
    <div class="sp-course-actions ap-muh-row-actions">
        <?php if ($st === 'pending' && !empty($row['payment_id'])): ?>
            <form method="post">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="confirm_payment">
                <input type="hidden" name="entry_id" value="<?= $entryId ?>">
                <input type="hidden" name="payment_id" value="<?= (int) $row['payment_id'] ?>">
                <button type="submit" class="btn btn-primary btn-sm"
                        data-confirm="Ödeme alındı olarak işaretlensin ve öğrenci kursa kaydedilsin mi?"
                        data-confirm-action="Onayla">Ödeme alındı</button>
            </form>
            <?php
            $refHint = (string) ($row['reference'] ?? '');
            if (str_starts_with($refHint, 'GW ·')): ?>
                <span class="panel-muted" style="font-size:0.72rem;">Kart / gateway — otomatik onay bekleniyor</span>
            <?php endif; ?>
        <?php elseif ($st === 'completed' && str_starts_with((string) ($row['reference'] ?? ''), 'GW ·')): ?>
            <span class="panel-badge ap-badge-ok" style="font-size:0.72rem;">Gateway otomatik</span>
        <?php endif; ?>
        <?php if ($entryId > 0): ?>
            <button type="button"
                    class="btn btn-outline btn-sm"
                    data-muh-proforma
                    data-view-url="<?= e($viewUrl) ?>"
                    data-pdf-url="<?= e($pdfUrl) ?>"
                    data-title="<?= e(trim((string) ($row['title'] ?? 'Proforma'))) ?>">
                Proforma
            </button>
            <a class="btn btn-outline btn-sm" href="<?= e($pdfUrl) ?>">PDF</a>
        <?php endif; ?>
        <button type="button"
                class="btn btn-outline btn-sm"
                data-muh-edit
                data-id="<?= $entryId ?>"
                data-title="<?= e((string) ($row['title'] ?? '')) ?>"
                data-amount="<?= (int) ($row['amount'] ?? 0) ?>"
                data-status="<?= e($st) ?>"
                data-method="<?= e($method) ?>"
                data-date="<?= e((string) ($row['entry_date'] ?? '')) ?>"
                data-note="<?= e((string) ($row['note'] ?? '')) ?>"
                data-reference="<?= e((string) ($row['reference'] ?? '')) ?>"
                data-subtitle="<?= e($subtitle) ?>">
            Düzenle
        </button>
    </div>
    <?php
};
?>
<div class="panel-hero ap-muh-hero">
    <div class="ap-muh-hero-copy">
        <h2>Muhasebe</h2>
        <p class="panel-muted">Öğrenci tahsilatları, öğretmen ve temsilci ödemeleri ile diğer harcamaları ayrı kanallarda takip edin.</p>
    </div>
    <form class="ap-muh-period ap-muh-period-inline" method="get" action="<?= e(form_get_action($listPath)) ?>">
        <?= form_route_field($listPath) ?>
        <input type="hidden" name="sekme" value="<?= e($tab) ?>">
        <div class="ap-muh-period-fields">
            <div class="form-group">
                <label for="baslangic">Başlangıç</label>
                <input id="baslangic" type="date" name="baslangic" value="<?= e($from) ?>">
            </div>
            <div class="form-group">
                <label for="bitis">Bitiş</label>
                <input id="bitis" type="date" name="bitis" value="<?= e($to) ?>">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Uygula</button>
            <?php if ($from !== '' || $to !== ''): ?>
                <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/muhasebe?sekme=' . rawurlencode($tab))) ?>">Temizle</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="ap-accounting-summary ap-muh-net-row">
    <article class="panel-card ap-acc-stat is-income">
        <span>Toplam tahsilat</span>
        <strong><?= e(format_price_try((int) $summary['income'])) ?></strong>
        <?php if ((int) $summary['pending_income'] > 0): ?>
            <em class="panel-muted">Bekleyen <?= e(format_price_try((int) $summary['pending_income'])) ?></em>
        <?php endif; ?>
    </article>
    <article class="panel-card ap-acc-stat is-expense">
        <span>Toplam gider</span>
        <strong><?= e(format_price_try((int) $summary['expense'])) ?></strong>
        <?php if ((int) $summary['pending_expense'] > 0): ?>
            <em class="panel-muted">Bekleyen <?= e(format_price_try((int) $summary['pending_expense'])) ?></em>
        <?php endif; ?>
    </article>
    <article class="panel-card ap-acc-stat is-net">
        <span>Net (tamamlanan)</span>
        <strong><?= e(format_price_try((int) $summary['net'])) ?></strong>
        <em class="panel-muted">Seçili dönem</em>
    </article>
</section>

<section class="ap-muh-tracks" aria-label="Takip kanalları">
    <?php foreach ($tracks as $key => $track): ?>
        <?php
        $cat = (string) $track['category'];
        $tot = $trackTotals[$cat] ?? ['completed' => 0, 'pending' => 0, 'count' => 0];
        $mainAmount = (int) $tot['completed'];
        if ($key === 'ogretmen') {
            $mainAmount = (int) $payrollSummary['balance'];
        }
        ?>
        <a class="panel-card ap-muh-track is-<?= e((string) $track['tone']) ?><?= $tab === $key ? ' is-active' : '' ?>"
           href="<?= e($tabUrl($key)) ?>">
            <span class="ap-muh-track-label"><?= e((string) $track['label']) ?></span>
            <strong class="ap-muh-track-amount">
                <?php if ($key === 'ogretmen'): ?>
                    <?= e(format_price_try((int) $payrollSummary['balance'])) ?>
                <?php else: ?>
                    <?= e(format_price_try($mainAmount)) ?>
                <?php endif; ?>
            </strong>
            <span class="ap-muh-track-meta">
                <?php if ($key === 'ogretmen'): ?>
                    Hak ediş <?= e(format_price_try((int) $payrollSummary['accrued'])) ?>
                    · ödenen <?= e(format_price_try((int) $payrollSummary['paid'])) ?>
                <?php elseif ((int) $tot['pending'] > 0): ?>
                    Tamamlanan <?= e(format_price_try((int) $tot['completed'])) ?>
                    · bekleyen <?= e(format_price_try((int) $tot['pending'])) ?>
                <?php else: ?>
                    <?= (int) $tot['count'] ?> kayıt · <?= e((string) $track['blurb']) ?>
                <?php endif; ?>
            </span>
        </a>
    <?php endforeach; ?>
</section>

<nav class="ap-filter-bar ap-muh-tabs" aria-label="Muhasebe bölümleri">
    <a class="ap-filter-pill<?= $tab === 'ozet' ? ' is-active' : '' ?>" href="<?= e($tabUrl('ozet')) ?>">Özet</a>
    <?php foreach ($tracks as $key => $track): ?>
        <a class="ap-filter-pill<?= $tab === $key ? ' is-active' : '' ?>" href="<?= e($tabUrl($key)) ?>"><?= e((string) $track['label']) ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($tab === 'ozet'): ?>
<section class="ap-muh-section">
    <div class="tp-exam-list-head">
        <div>
            <h2 class="sp-section-title" style="margin:0;">Dönem özeti</h2>
            <p class="panel-muted" style="margin:0.35rem 0 0;">Her kanalı ayrı takip edin. Detay için üstteki kartlardan birine gidin.</p>
        </div>
    </div>

    <div class="ap-muh-overview-grid">
        <?php foreach ($tracks as $key => $track): ?>
            <?php
            $cat = (string) $track['category'];
            $tot = $trackTotals[$cat] ?? ['completed' => 0, 'pending' => 0, 'count' => 0];
            $recent = admin_accounting_entries(null, $fromArg, $toArg, 5, $cat);
            ?>
            <article class="panel-card ap-muh-overview-card">
                <header>
                    <h3><?= e((string) $track['label']) ?></h3>
                    <a href="<?= e($tabUrl($key)) ?>">Kanala git →</a>
                </header>
                <p class="ap-muh-overview-total">
                    <?php if ($key === 'ogretmen'): ?>
                        Kalan <strong><?= e(format_price_try((int) $payrollSummary['balance'])) ?></strong>
                    <?php else: ?>
                        <strong><?= e(format_price_try((int) $tot['completed'])) ?></strong>
                    <?php endif; ?>
                </p>
                <ul class="ap-muh-overview-list">
                    <?php if ($recent === []): ?>
                        <li class="panel-muted">Henüz kayıt yok</li>
                    <?php else: ?>
                        <?php foreach ($recent as $row): ?>
                            <li>
                                <span><?= e((string) ($row['title'] ?? '')) ?></span>
                                <strong><?= e(format_price_try((int) ($row['amount'] ?? 0))) ?></strong>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($tab === 'ogrenci'): ?>
<section class="ap-muh-section">
    <div class="tp-exam-list-head">
        <div>
            <h2 class="sp-section-title" style="margin:0;">Öğrenci tahsilatları</h2>
            <p class="panel-muted" style="margin:0.35rem 0 0;">Site ödemeleri bekliyor olarak düşer; onaylayınca öğrenci kursa alınır.</p>
        </div>
        <div class="ap-muh-section-actions">
            <span class="panel-muted"><?= count($entries) ?> kayıt</span>
            <button type="button" class="btn btn-primary btn-sm" id="ap-muh-collect-open" data-muh-collect-open>
                Tahsilat ekle
            </button>
        </div>
    </div>

    <div class="panel-card ap-table-wrap">
        <?php if ($entries === []): ?>
            <p class="panel-muted" style="margin:0;">Bu dönemde öğrenci tahsilatı yok.</p>
        <?php else: ?>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Tarih</th>
                        <th>Öğrenci / kurs</th>
                        <th>Tutar</th>
                        <th>Durum</th>
                        <th>Yöntem</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $row): ?>
                        <?php $st = (string) ($row['status'] ?? ''); $method = (string) ($row['method'] ?? ''); ?>
                        <tr>
                            <td><?= !empty($row['entry_date']) ? e(date('d.m.Y', strtotime((string) $row['entry_date']))) : '—' ?></td>
                            <td>
                                <strong><?= e($entryLabel($row)) ?></strong>
                                <?php if (!empty($row['course_title'])): ?>
                                    <div class="panel-muted" style="font-size:0.78rem;"><?= e((string) $row['course_title']) ?></div>
                                <?php elseif (!empty($row['party_name']) && $entryLabel($row) !== (string) $row['party_name']): ?>
                                    <div class="panel-muted" style="font-size:0.78rem;"><?= e((string) $row['party_name']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= e(format_price_try((int) ($row['amount'] ?? 0))) ?></strong></td>
                            <td>
                                <?php if ($st === 'pending'): ?>
                                    <span class="sp-badge is-warn">Bekliyor</span>
                                <?php elseif ($st === 'completed'): ?>
                                    <span class="sp-badge is-ok">Tamamlandı</span>
                                <?php else: ?>
                                    <?= e($statusLabels[$st] ?? $st) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= e($methodLabels[$method] ?? ($method !== '' ? $method : '—')) ?></td>
                            <td><?php $renderEntryActions($row); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($tab === 'ogretmen'): ?>
<section class="ap-muh-section">
    <div class="tp-exam-list-head">
        <div>
            <h2 class="sp-section-title" style="margin:0;">Öğretmen ders ödemeleri</h2>
            <p class="panel-muted" style="margin:0.35rem 0 0;">
                Bir öğretmen birden fazla kurs verebilir; her kursun <strong>45 dk birim ücreti ayrı</strong> tanımlanır.
                Aynı günde 45 dk + 15 dk mola + 45 dk modeli <strong>2 birim</strong> sayılır.
            </p>
        </div>
        <span class="panel-muted">
            <?= (int) ($payrollSummary['teachers'] ?? 0) ?> öğretmen · <?= (int) ($payrollSummary['courses'] ?? 0) ?> kurs
        </span>
    </div>

    <?php if ($payrollGroups === []): ?>
        <div class="panel-card sp-empty">
            <h3>Eğitmenli kurs yok</h3>
            <p>Kurslara eğitmen atayın; her kurs için ayrı ders ücreti belirleyin.</p>
            <a class="btn btn-outline" href="<?= e(admin_panel_url('panel/kurslar')) ?>">Kurslar</a>
        </div>
    <?php else: ?>
        <div class="panel-card ap-muh-teacher-toolbar">
            <label class="tp-exam-search">
                <span class="tp-exam-search-label">Ara</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" id="ap-muh-teacher-q" placeholder="Öğretmen veya kurs ara…" autocomplete="off" aria-label="Öğretmen ara">
            </label>
        </div>

        <div class="ap-muh-teacher-groups" id="ap-muh-teacher-groups">
            <?php foreach ($payrollGroups as $group): ?>
                <?php
                $groupSearch = mb_strtolower(trim(
                    $group['instructor_name'] . ' ' . $group['teacher_email'] . ' ' .
                    implode(' ', array_map(static fn(array $c): string => (string) ($c['course_title'] ?? ''), $group['courses']))
                ), 'UTF-8');
                ?>
                <article class="panel-card ap-muh-teacher-card" data-search="<?= e($groupSearch) ?>">
                    <header class="ap-muh-teacher-card-head">
                        <div>
                            <h3><?= e($group['instructor_name'] !== '' ? $group['instructor_name'] : 'Öğretmen') ?></h3>
                            <?php if ($group['teacher_email'] !== ''): ?>
                                <p class="panel-muted" style="margin:0.15rem 0 0;font-size:0.82rem;"><?= e($group['teacher_email']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="ap-muh-teacher-card-stats">
                            <span><strong><?= (int) $group['course_count'] ?></strong> kurs</span>
                            <span>Birim <strong><?= (int) $group['lesson_units'] ?></strong></span>
                            <span>Hak ediş <strong><?= e(format_price_try((int) $group['accrued'])) ?></strong></span>
                            <span class="<?= (int) $group['balance'] > 0 ? 'ap-muh-balance-due' : '' ?>">
                                Kalan <strong><?= e(format_price_try((int) $group['balance'])) ?></strong>
                            </span>
                        </div>
                    </header>

                    <div class="ap-table-wrap">
                        <table class="ap-table ap-muh-teacher-table">
                            <thead>
                                <tr>
                                    <th>Kurs</th>
                                    <th>45 dk birim</th>
                                    <th>Öğrenci</th>
                                    <th>Birim ücreti (kurs)</th>
                                    <th>Hak ediş</th>
                                    <th>Ödenen</th>
                                    <th>Kalan</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($group['courses'] as $row): ?>
                                    <?php
                                    $canPay = (int) $row['teacher_user_id'] > 0
                                        && ((int) $row['balance'] > 0 || (int) $row['lesson_rate'] > 0);
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($row['course_title']) ?></strong>
                                            <?php if (!empty($row['course_price'])): ?>
                                                <div class="panel-muted" style="font-size:0.75rem;">
                                                    Öğrenci ücreti <?= e(format_price_try((int) $row['course_price'])) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?= (int) ($row['lesson_units'] ?? $row['sessions_taught'] ?? 0) ?></strong>
                                            <div class="panel-muted" style="font-size:0.75rem;">
                                                <?= (int) $row['sessions_taught'] ?> oturum
                                                <?php if ((int) ($row['slots_per_week'] ?? 0) > 0): ?>
                                                    · haftada <?= (int) $row['slots_per_week'] ?>×45 dk
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td><?= (int) $row['students_count'] ?></td>
                                        <td>
                                            <form method="post" class="ap-muh-rate-form">
                                                <?= auth_csrf_field() ?>
                                                <input type="hidden" name="action" value="set_teacher_rate">
                                                <input type="hidden" name="course_id" value="<?= (int) $row['course_id'] ?>">
                                                <input type="number" name="teacher_lesson_rate" min="0"
                                                       value="<?= (int) $row['lesson_rate'] > 0 ? (int) $row['lesson_rate'] : '' ?>"
                                                       placeholder="₺ / 45 dk" aria-label="<?= e($row['course_title']) ?> birim ücreti">
                                                <button type="submit" class="btn btn-outline btn-sm">Kaydet</button>
                                            </form>
                                        </td>
                                        <td><strong><?= e(format_price_try((int) $row['accrued'])) ?></strong></td>
                                        <td>
                                            <?= e(format_price_try((int) $row['paid_amount'])) ?>
                                            <?php if ((int) $row['pending_amount'] > 0): ?>
                                                <div class="panel-muted" style="font-size:0.75rem;">+<?= e(format_price_try((int) $row['pending_amount'])) ?> bekliyor</div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong class="<?= (int) $row['balance'] > 0 ? 'ap-muh-balance-due' : '' ?>">
                                                <?= e(format_price_try((int) $row['balance'])) ?>
                                            </strong>
                                        </td>
                                        <td>
                                            <?php if ($canPay): ?>
                                                <?php
                                                $payAmount = max(1, (int) $row['balance'] > 0 ? (int) $row['balance'] : (int) $row['lesson_rate']);
                                                ?>
                                                <button type="button"
                                                        class="btn btn-primary btn-sm"
                                                        data-muh-pay
                                                        data-teacher="<?= e($group['instructor_name'] !== '' ? $group['instructor_name'] : 'Öğretmen') ?>"
                                                        data-course="<?= e($row['course_title']) ?>"
                                                        data-course-id="<?= (int) $row['course_id'] ?>"
                                                        data-party-user-id="<?= (int) $row['teacher_user_id'] ?>"
                                                        data-amount="<?= $payAmount ?>"
                                                        data-balance="<?= (int) $row['balance'] ?>"
                                                        data-rate="<?= (int) $row['lesson_rate'] ?>"
                                                        data-units="<?= (int) ($row['lesson_units'] ?? 0) ?>"
                                                        data-accrued="<?= (int) $row['accrued'] ?>"
                                                        data-paid="<?= (int) $row['paid_amount'] ?>">
                                                    Öde
                                                </button>
                                            <?php else: ?>
                                                <span class="panel-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="panel-muted" id="ap-muh-teacher-empty" hidden style="margin:0.85rem 0 0;">Aramanıza uygun kayıt yok.</p>
    <?php endif; ?>

    <div class="tp-exam-list-head" style="margin-top:1.25rem;">
        <div>
            <h2 class="sp-section-title" style="margin:0;">Ödeme kayıtları</h2>
            <p class="panel-muted" style="margin:0.35rem 0 0;">Öğretmenlere kurs bazında yapılan (veya bekleyen) ödemeler.</p>
        </div>
        <span class="panel-muted"><?= count($entries) ?> kayıt</span>
    </div>

    <div class="panel-card ap-table-wrap">
        <?php if ($entries === []): ?>
            <p class="panel-muted" style="margin:0;">Bu dönemde öğretmen ödemesi kaydı yok.</p>
        <?php else: ?>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Tarih</th>
                        <th>Öğretmen / kurs</th>
                        <th>Tutar</th>
                        <th>Durum</th>
                        <th>Yöntem</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $row): ?>
                        <?php $st = (string) ($row['status'] ?? ''); $method = (string) ($row['method'] ?? ''); ?>
                        <tr>
                            <td><?= !empty($row['entry_date']) ? e(date('d.m.Y', strtotime((string) $row['entry_date']))) : '—' ?></td>
                            <td>
                                <strong><?= e($entryLabel($row)) ?></strong>
                                <?php if (!empty($row['course_title'])): ?>
                                    <div class="panel-muted" style="font-size:0.78rem;"><?= e((string) $row['course_title']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= e(format_price_try((int) ($row['amount'] ?? 0))) ?></strong></td>
                            <td>
                                <?php if ($st === 'pending'): ?>
                                    <span class="sp-badge is-warn">Bekliyor</span>
                                <?php elseif ($st === 'completed'): ?>
                                    <span class="sp-badge is-ok">Tamamlandı</span>
                                <?php else: ?>
                                    <?= e($statusLabels[$st] ?? $st) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= e($methodLabels[$method] ?? ($method !== '' ? $method : '—')) ?></td>
                            <td><?php $renderEntryActions($row); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($tab === 'temsilci'): ?>
<section class="ap-muh-section">
    <div class="tp-exam-list-head">
        <div>
            <h2 class="sp-section-title" style="margin:0;">Temsilci ödemeleri</h2>
            <p class="panel-muted" style="margin:0.35rem 0 0;">Müşteri temsilcilerine yapılan veya planlanan ödemeleri buradan takip edin.</p>
        </div>
        <span class="panel-muted"><?= count($entries) ?> kayıt</span>
    </div>

    <section class="panel-card panel-form tp-create-card ap-muh-create">
        <div class="tp-create-head">
            <div>
                <h2 class="tp-create-title">Ödeme ekle</h2>
                <p class="panel-muted tp-create-lead">Temsilciye ödeme kaydı oluşturun.</p>
            </div>
        </div>
        <form method="post" class="tp-create-form">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="create_entry">
            <input type="hidden" name="category" value="support_payout">
            <div class="tp-create-block">
                <div class="tp-create-grid tp-create-grid--3">
                    <div class="form-group" style="grid-column:1 / -1;">
                        <label for="sp-title">Başlık</label>
                        <input id="sp-title" type="text" name="title" placeholder="örn. Mart ayı temsilci ücreti">
                    </div>
                    <div class="form-group">
                        <label for="sp-party">Temsilci</label>
                        <select id="sp-party" name="party_user_id" class="ap-select" required>
                            <option value="">Seçin</option>
                            <?php foreach ($supportStaff as $u): ?>
                                <option value="<?= (int) $u['id'] ?>"><?= e((string) $u['name']) ?> · <?= e((string) $u['email']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="sp-amount">Tutar (₺)</label>
                        <input id="sp-amount" type="number" name="amount" min="1" required>
                    </div>
                    <div class="form-group">
                        <label for="sp-status">Durum</label>
                        <select id="sp-status" name="status" class="ap-select">
                            <?php foreach ($statusLabels as $val => $lab): ?>
                                <option value="<?= e($val) ?>" <?= $val === 'completed' ? 'selected' : '' ?>><?= e($lab) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="sp-method">Yöntem</label>
                        <select id="sp-method" name="method" class="ap-select">
                            <?php foreach ($methodLabels as $val => $lab): ?>
                                <option value="<?= e($val) ?>" <?= $val === 'havale' ? 'selected' : '' ?>><?= e($lab) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="sp-date">Tarih</label>
                        <input id="sp-date" type="date" name="entry_date" value="<?= e(date('Y-m-d')) ?>" required>
                    </div>
                    <div class="form-group" style="grid-column:1 / -1;">
                        <label for="sp-note">Not</label>
                        <input id="sp-note" type="text" name="note" placeholder="Opsiyonel">
                    </div>
                </div>
            </div>
            <div class="tp-create-foot">
                <button type="submit" class="btn btn-primary">Ödemeyi kaydet</button>
            </div>
        </form>
    </section>

    <div class="panel-card ap-table-wrap">
        <?php if ($entries === []): ?>
            <p class="panel-muted" style="margin:0;">Bu dönemde temsilci ödemesi yok.</p>
        <?php else: ?>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Tarih</th>
                        <th>Temsilci</th>
                        <th>Tutar</th>
                        <th>Durum</th>
                        <th>Yöntem</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $row): ?>
                        <?php $st = (string) ($row['status'] ?? ''); $method = (string) ($row['method'] ?? ''); ?>
                        <tr>
                            <td><?= !empty($row['entry_date']) ? e(date('d.m.Y', strtotime((string) $row['entry_date']))) : '—' ?></td>
                            <td>
                                <strong><?= e($entryLabel($row)) ?></strong>
                            </td>
                            <td><strong><?= e(format_price_try((int) ($row['amount'] ?? 0))) ?></strong></td>
                            <td>
                                <?php if ($st === 'pending'): ?>
                                    <span class="sp-badge is-warn">Bekliyor</span>
                                <?php elseif ($st === 'completed'): ?>
                                    <span class="sp-badge is-ok">Tamamlandı</span>
                                <?php else: ?>
                                    <?= e($statusLabels[$st] ?? $st) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= e($methodLabels[$method] ?? ($method !== '' ? $method : '—')) ?></td>
                            <td><?php $renderEntryActions($row); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($tab === 'diger'): ?>
<section class="ap-muh-section">
    <div class="tp-exam-list-head">
        <div>
            <h2 class="sp-section-title" style="margin:0;">Diğer harcamalar</h2>
            <p class="panel-muted" style="margin:0.35rem 0 0;">Sunucu, reklam, vergi ve operasyon giderlerini buradan kaydedin.</p>
        </div>
        <span class="panel-muted"><?= count($entries) ?> kayıt</span>
    </div>

    <section class="panel-card panel-form tp-create-card ap-muh-create">
        <div class="tp-create-head">
            <div>
                <h2 class="tp-create-title">Harcama ekle</h2>
                <p class="panel-muted tp-create-lead">Tür seçerek hızlıca gider kaydı oluşturun.</p>
            </div>
        </div>
        <form method="post" class="tp-create-form">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="create_entry">
            <input type="hidden" name="category" value="other_expense">
            <div class="tp-create-block">
                <div class="tp-create-grid tp-create-grid--3">
                    <div class="form-group">
                        <label for="ot-kind">Harcama türü</label>
                        <select id="ot-kind" name="expense_kind" class="ap-select" required>
                            <?php foreach ($expenseKinds as $val => $lab): ?>
                                <option value="<?= e($val) ?>"><?= e($lab) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="ot-amount">Tutar (₺)</label>
                        <input id="ot-amount" type="number" name="amount" min="1" required>
                    </div>
                    <div class="form-group">
                        <label for="ot-status">Durum</label>
                        <select id="ot-status" name="status" class="ap-select">
                            <?php foreach ($statusLabels as $val => $lab): ?>
                                <option value="<?= e($val) ?>" <?= $val === 'completed' ? 'selected' : '' ?>><?= e($lab) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:1 / -1;">
                        <label for="ot-title">Başlık <span class="panel-muted">(opsiyonel — boşsa tür adı kullanılır)</span></label>
                        <input id="ot-title" type="text" name="title" placeholder="örn. AWS Mart faturası">
                    </div>
                    <div class="form-group">
                        <label for="ot-method">Yöntem</label>
                        <select id="ot-method" name="method" class="ap-select">
                            <option value="">—</option>
                            <?php foreach ($methodLabels as $val => $lab): ?>
                                <option value="<?= e($val) ?>"><?= e($lab) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="ot-date">Tarih</label>
                        <input id="ot-date" type="date" name="entry_date" value="<?= e(date('Y-m-d')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="ot-ref">Fatura / referans</label>
                        <input id="ot-ref" type="text" name="note" placeholder="Opsiyonel">
                    </div>
                </div>
            </div>
            <div class="tp-create-foot">
                <button type="submit" class="btn btn-primary">Harcamayı kaydet</button>
            </div>
        </form>
    </section>

    <div class="panel-card ap-table-wrap">
        <?php if ($entries === []): ?>
            <p class="panel-muted" style="margin:0;">Bu dönemde diğer harcama kaydı yok.</p>
        <?php else: ?>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Tarih</th>
                        <th>Tür / başlık</th>
                        <th>Tutar</th>
                        <th>Durum</th>
                        <th>Yöntem</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $row): ?>
                        <?php
                        $st = (string) ($row['status'] ?? '');
                        $method = (string) ($row['method'] ?? '');
                        $ref = (string) ($row['reference'] ?? '');
                        $kindLabel = $expenseKinds[$ref] ?? '';
                        ?>
                        <tr>
                            <td><?= !empty($row['entry_date']) ? e(date('d.m.Y', strtotime((string) $row['entry_date']))) : '—' ?></td>
                            <td>
                                <strong><?= e((string) ($row['title'] ?? '')) ?></strong>
                                <?php if ($kindLabel !== ''): ?>
                                    <div class="panel-muted" style="font-size:0.78rem;"><?= e($kindLabel) ?></div>
                                <?php elseif (!empty($row['note'])): ?>
                                    <div class="panel-muted" style="font-size:0.78rem;"><?= e((string) $row['note']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= e(format_price_try((int) ($row['amount'] ?? 0))) ?></strong></td>
                            <td>
                                <?php if ($st === 'pending'): ?>
                                    <span class="sp-badge is-warn">Bekliyor</span>
                                <?php elseif ($st === 'completed'): ?>
                                    <span class="sp-badge is-ok">Tamamlandı</span>
                                <?php else: ?>
                                    <?= e($statusLabels[$st] ?? $st) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= e($methodLabels[$method] ?? ($method !== '' ? $method : '—')) ?></td>
                            <td><?php $renderEntryActions($row); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<div id="ap-muh-collect-overlay" class="panel-confirm-overlay ap-muh-collect-overlay" hidden>
    <div class="panel-confirm-dialog ap-muh-collect-dialog" role="dialog" aria-modal="true" aria-labelledby="ap-muh-collect-title">
        <div class="ap-muh-collect-head">
            <div>
                <p class="ap-muh-collect-kicker">Öğrenci tahsilatı</p>
                <h3 id="ap-muh-collect-title" class="panel-confirm-title">Tahsilat ekle</h3>
                <p class="ap-muh-collect-sub">Manuel öğrenci ödemesini deftere işleyin.</p>
            </div>
            <button type="button" class="ap-muh-edit-x" id="ap-muh-collect-close" aria-label="Kapat">&times;</button>
        </div>

        <form method="post" id="ap-muh-collect-form" class="ap-muh-collect-form">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="create_entry">
            <input type="hidden" name="category" value="student_fee">

            <div class="ap-muh-collect-fields">
                <label class="ap-muh-collect-field ap-muh-collect-full" for="st-title">
                    <span>Başlık</span>
                    <input id="st-title" type="text" name="title" placeholder="örn. İngilizce A1 kurs ücreti">
                </label>
                <label class="ap-muh-collect-field" for="st-party">
                    <span>Öğrenci</span>
                    <select id="st-party" name="party_user_id" class="ap-select">
                        <option value="0">—</option>
                        <?php foreach ($students as $u): ?>
                            <option value="<?= (int) $u['id'] ?>"><?= e((string) $u['name']) ?> · <?= e((string) $u['email']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="ap-muh-collect-field" for="st-course">
                    <span>Kurs</span>
                    <select id="st-course" name="course_id" class="ap-select">
                        <option value="0">—</option>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= e((string) $c['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="ap-muh-collect-field" for="st-amount">
                    <span>Tutar (₺)</span>
                    <input id="st-amount" type="number" name="amount" min="1" required inputmode="numeric">
                </label>
                <label class="ap-muh-collect-field" for="st-status">
                    <span>Durum</span>
                    <select id="st-status" name="status" class="ap-select">
                        <?php foreach ($statusLabels as $val => $lab): ?>
                            <option value="<?= e($val) ?>" <?= $val === 'completed' ? 'selected' : '' ?>><?= e($lab) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="ap-muh-collect-field" for="st-method">
                    <span>Yöntem</span>
                    <select id="st-method" name="method" class="ap-select">
                        <option value="">—</option>
                        <?php foreach ($methodLabels as $val => $lab): ?>
                            <option value="<?= e($val) ?>"><?= e($lab) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="ap-muh-collect-field" for="st-date">
                    <span>Tarih</span>
                    <input id="st-date" type="date" name="entry_date" value="<?= e(date('Y-m-d')) ?>" required>
                </label>
            </div>

            <div class="ap-muh-collect-actions">
                <button type="button" class="btn btn-outline" id="ap-muh-collect-cancel">Vazgeç</button>
                <button type="submit" class="btn btn-primary">Tahsilatı kaydet</button>
            </div>
        </form>
    </div>
</div>

<div id="ap-muh-pay-overlay" class="panel-confirm-overlay ap-muh-pay-overlay" hidden>
    <div class="panel-confirm-dialog ap-muh-pay-dialog" role="dialog" aria-modal="true" aria-labelledby="ap-muh-pay-title">
        <div class="ap-muh-pay-head">
            <div>
                <p class="ap-muh-pay-kicker">Öğretmen ödemesi</p>
                <h3 id="ap-muh-pay-title" class="panel-confirm-title">Ödeme kaydet</h3>
                <p class="ap-muh-pay-sub" id="ap-muh-pay-sub"></p>
            </div>
            <button type="button" class="ap-muh-edit-x" id="ap-muh-pay-close" aria-label="Kapat">&times;</button>
        </div>

        <div class="ap-muh-pay-stats" id="ap-muh-pay-stats">
            <div><span>Hak ediş</span><strong id="ap-muh-pay-stat-accrued">—</strong></div>
            <div><span>Ödenen</span><strong id="ap-muh-pay-stat-paid">—</strong></div>
            <div><span>Kalan</span><strong id="ap-muh-pay-stat-balance">—</strong></div>
        </div>

        <form method="post" id="ap-muh-pay-form" class="ap-muh-pay-form-modal">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="pay_teacher">
            <input type="hidden" name="course_id" id="ap-muh-pay-course-id" value="">
            <input type="hidden" name="party_user_id" id="ap-muh-pay-party" value="">

            <div class="ap-muh-pay-chips" id="ap-muh-pay-chips" hidden></div>

            <div class="ap-muh-pay-fields">
                <label class="ap-muh-pay-field ap-muh-pay-amount-field" for="ap-muh-pay-amount">
                    <span>Tutar (₺)</span>
                    <input id="ap-muh-pay-amount" type="number" name="amount" min="1" required inputmode="numeric">
                </label>
                <label class="ap-muh-pay-field" for="ap-muh-pay-method">
                    <span>Yöntem</span>
                    <select id="ap-muh-pay-method" name="method" class="ap-select">
                        <?php foreach ($methodLabels as $val => $lab): ?>
                            <option value="<?= e($val) ?>" <?= $val === 'havale' ? 'selected' : '' ?>><?= e($lab) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="ap-muh-pay-field ap-muh-pay-full" for="ap-muh-pay-note">
                    <span>Not <em>(opsiyonel)</em></span>
                    <input id="ap-muh-pay-note" type="text" name="note" placeholder="örn. Mart dönem hak edişi" maxlength="200">
                </label>
            </div>

            <div class="ap-muh-pay-actions">
                <button type="button" class="btn btn-outline" id="ap-muh-pay-cancel">Vazgeç</button>
                <button type="submit" class="btn btn-primary">Ödemeyi kaydet</button>
            </div>
        </form>
    </div>
</div>

<div id="ap-muh-proforma-overlay" class="panel-confirm-overlay ap-muh-proforma-overlay" hidden>
    <div class="panel-confirm-dialog ap-muh-proforma-dialog" role="dialog" aria-modal="true" aria-labelledby="ap-muh-proforma-title">
        <div class="ap-muh-proforma-head">
            <div>
                <p class="ap-muh-proforma-kicker">Belge</p>
                <h3 id="ap-muh-proforma-title" class="panel-confirm-title">Proforma</h3>
            </div>
            <div class="ap-muh-proforma-head-actions">
                <a class="btn btn-primary btn-sm" id="ap-muh-proforma-download" href="#" target="_blank" rel="noopener">PDF indir</a>
                <button type="button" class="ap-muh-edit-x" id="ap-muh-proforma-close" aria-label="Kapat">&times;</button>
            </div>
        </div>
        <iframe id="ap-muh-proforma-frame" class="ap-muh-proforma-frame" title="Proforma önizleme"></iframe>
    </div>
</div>

<div id="ap-muh-edit-overlay" class="panel-confirm-overlay ap-muh-edit-overlay" hidden>
    <div class="panel-confirm-dialog ap-muh-edit-dialog" role="dialog" aria-modal="true" aria-labelledby="ap-muh-edit-title">
        <div class="ap-muh-edit-head">
            <div>
                <h3 id="ap-muh-edit-title" class="panel-confirm-title">Kaydı düzenle</h3>
                <p class="ap-muh-edit-sub" id="ap-muh-edit-sub" hidden></p>
            </div>
            <button type="button" class="ap-muh-edit-x" id="ap-muh-edit-close" aria-label="Kapat">&times;</button>
        </div>
        <form method="post" id="ap-muh-edit-form" class="ap-muh-edit-form">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="update_entry">
            <input type="hidden" name="entry_id" id="ap-muh-edit-id" value="">
            <input type="hidden" name="reference" id="ap-muh-edit-reference" value="">
            <div class="ap-muh-edit-grid">
                <div class="form-group ap-muh-edit-full">
                    <label for="ap-muh-edit-title-input">Başlık</label>
                    <input id="ap-muh-edit-title-input" type="text" name="title" required>
                </div>
                <div class="form-group">
                    <label for="ap-muh-edit-amount">Tutar (₺)</label>
                    <input id="ap-muh-edit-amount" type="number" name="amount" min="1" required>
                </div>
                <div class="form-group">
                    <label for="ap-muh-edit-date">Tarih</label>
                    <input id="ap-muh-edit-date" type="date" name="entry_date" required>
                </div>
                <div class="form-group">
                    <label for="ap-muh-edit-status">Durum</label>
                    <select id="ap-muh-edit-status" name="status" class="ap-select">
                        <?php foreach ($statusLabels as $val => $lab): ?>
                            <option value="<?= e($val) ?>"><?= e($lab) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="ap-muh-edit-method">Yöntem</label>
                    <select id="ap-muh-edit-method" name="method" class="ap-select">
                        <option value="">—</option>
                        <?php foreach ($methodLabels as $val => $lab): ?>
                            <option value="<?= e($val) ?>"><?= e($lab) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group ap-muh-edit-full">
                    <label for="ap-muh-edit-note">Not <span class="panel-muted">(opsiyonel)</span></label>
                    <input id="ap-muh-edit-note" type="text" name="note" placeholder="Kısa not">
                </div>
            </div>
            <div class="ap-muh-edit-actions">
                <button type="submit" form="ap-muh-delete-form" class="btn btn-outline btn-sm ap-muh-edit-delete"
                        data-confirm="Bu muhasebe kaydı silinsin mi?"
                        data-confirm-action="Sil">Sil</button>
                <div class="ap-muh-edit-actions-right">
                    <button type="button" class="btn btn-outline" id="ap-muh-edit-cancel">Vazgeç</button>
                    <button type="submit" class="btn btn-primary">Kaydet</button>
                </div>
            </div>
        </form>
        <form method="post" id="ap-muh-delete-form" class="ap-muh-delete-form">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="action" value="delete_entry">
            <input type="hidden" name="entry_id" id="ap-muh-delete-id" value="">
        </form>
    </div>
</div>

<script>
(function () {
    const q = document.getElementById('ap-muh-teacher-q');
    const cards = document.querySelectorAll('#ap-muh-teacher-groups .ap-muh-teacher-card');
    const empty = document.getElementById('ap-muh-teacher-empty');
    if (q && cards.length) {
        q.addEventListener('input', () => {
            const term = q.value.trim().toLocaleLowerCase('tr');
            let visible = 0;
            cards.forEach((card) => {
                const show = !term || (card.dataset.search || '').includes(term);
                card.hidden = !show;
                if (show) visible += 1;
            });
            if (empty) empty.hidden = visible > 0;
        });
    }

    function money(n) {
        return (Number(n) || 0).toLocaleString('tr-TR') + ' ₺';
    }

    function openOverlay(overlay) {
        overlay.hidden = false;
        void overlay.offsetWidth;
        overlay.classList.add('is-open');
        document.body.classList.add('panel-confirm-open');
    }

    function closeOverlay(overlay, timerRef) {
        overlay.classList.remove('is-open');
        document.body.classList.remove('panel-confirm-open');
        if (timerRef.t) window.clearTimeout(timerRef.t);
        timerRef.t = window.setTimeout(() => {
            if (!overlay.classList.contains('is-open')) overlay.hidden = true;
            timerRef.t = 0;
        }, 200);
    }

    const collectOverlay = document.getElementById('ap-muh-collect-overlay');
    const collectForm = document.getElementById('ap-muh-collect-form');
    if (collectOverlay && collectForm) {
        const collectTimer = { t: 0 };
        const closeCollect = () => closeOverlay(collectOverlay, collectTimer);

        function openCollect() {
            openOverlay(collectOverlay);
            document.getElementById('st-title')?.focus();
        }

        document.querySelectorAll('[data-muh-collect-open]').forEach((btn) => {
            btn.addEventListener('click', openCollect);
        });
        document.getElementById('ap-muh-collect-close')?.addEventListener('click', closeCollect);
        document.getElementById('ap-muh-collect-cancel')?.addEventListener('click', closeCollect);
        collectOverlay.addEventListener('click', (e) => {
            if (e.target === collectOverlay) closeCollect();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && collectOverlay.classList.contains('is-open')) closeCollect();
        });
    }

    const proformaOverlay = document.getElementById('ap-muh-proforma-overlay');
    const proformaFrame = document.getElementById('ap-muh-proforma-frame');
    const proformaDownload = document.getElementById('ap-muh-proforma-download');
    const proformaTitle = document.getElementById('ap-muh-proforma-title');
    if (proformaOverlay && proformaFrame) {
        const proformaTimer = { t: 0 };
        const closeProforma = () => {
            closeOverlay(proformaOverlay, proformaTimer);
            proformaFrame.removeAttribute('src');
        };

        function openProforma(btn) {
            const viewUrl = btn.dataset.viewUrl || '';
            const pdfUrl = btn.dataset.pdfUrl || '';
            const title = (btn.dataset.title || 'Proforma').trim();
            if (proformaTitle) proformaTitle.textContent = title !== '' ? title : 'Proforma';
            if (proformaDownload) {
                proformaDownload.href = pdfUrl || '#';
                proformaDownload.toggleAttribute('hidden', !pdfUrl);
            }
            proformaFrame.src = viewUrl;
            openOverlay(proformaOverlay);
        }

        document.querySelectorAll('[data-muh-proforma]').forEach((btn) => {
            btn.addEventListener('click', () => openProforma(btn));
        });
        document.getElementById('ap-muh-proforma-close')?.addEventListener('click', closeProforma);
        proformaOverlay.addEventListener('click', (e) => {
            if (e.target === proformaOverlay) closeProforma();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && proformaOverlay.classList.contains('is-open')) closeProforma();
        });
    }

    const payOverlay = document.getElementById('ap-muh-pay-overlay');
    const payForm = document.getElementById('ap-muh-pay-form');
    if (payOverlay && payForm) {
        const payTimer = { t: 0 };
        const subEl = document.getElementById('ap-muh-pay-sub');
        const chipsEl = document.getElementById('ap-muh-pay-chips');
        const amountEl = document.getElementById('ap-muh-pay-amount');
        const closePay = () => closeOverlay(payOverlay, payTimer);

        function setChipActive(val) {
            chipsEl?.querySelectorAll('[data-pay-chip]').forEach((chip) => {
                chip.classList.toggle('is-active', Number(chip.dataset.payChip) === Number(val));
            });
        }

        function openPay(btn) {
            const teacher = btn.dataset.teacher || 'Öğretmen';
            const course = btn.dataset.course || 'Kurs';
            const balance = Number(btn.dataset.balance || 0);
            const rate = Number(btn.dataset.rate || 0);
            const accrued = Number(btn.dataset.accrued || 0);
            const paid = Number(btn.dataset.paid || 0);
            const amount = Number(btn.dataset.amount || balance || rate || 1);

            document.getElementById('ap-muh-pay-course-id').value = btn.dataset.courseId || '';
            document.getElementById('ap-muh-pay-party').value = btn.dataset.partyUserId || '';
            document.getElementById('ap-muh-pay-stat-accrued').textContent = money(accrued);
            document.getElementById('ap-muh-pay-stat-paid').textContent = money(paid);
            document.getElementById('ap-muh-pay-stat-balance').textContent = money(balance);
            if (subEl) subEl.textContent = teacher + ' · ' + course;
            amountEl.value = String(Math.max(1, amount));
            document.getElementById('ap-muh-pay-note').value = '';
            document.getElementById('ap-muh-pay-method').value = 'havale';

            const chips = [];
            if (balance > 0) chips.push({ label: 'Kalan', value: balance });
            if (rate > 0 && rate !== balance) chips.push({ label: '1 birim', value: rate });
            if (accrued > 0 && accrued !== balance && accrued !== rate) chips.push({ label: 'Hak ediş', value: accrued });

            if (chipsEl) {
                if (chips.length) {
                    chipsEl.hidden = false;
                    chipsEl.innerHTML = chips.map((c) => (
                        '<button type="button" class="ap-muh-pay-chip" data-pay-chip="' + c.value + '">' +
                        '<em>' + c.label + '</em><strong>' + money(c.value) + '</strong></button>'
                    )).join('');
                    setChipActive(amountEl.value);
                } else {
                    chipsEl.hidden = true;
                    chipsEl.innerHTML = '';
                }
            }

            openOverlay(payOverlay);
            amountEl.focus();
            amountEl.select();
        }

        document.querySelectorAll('[data-muh-pay]').forEach((btn) => {
            btn.addEventListener('click', () => openPay(btn));
        });
        chipsEl?.addEventListener('click', (e) => {
            const chip = e.target.closest('[data-pay-chip]');
            if (!chip) return;
            amountEl.value = chip.dataset.payChip || '';
            setChipActive(amountEl.value);
            amountEl.focus();
        });
        amountEl?.addEventListener('input', () => setChipActive(amountEl.value));
        document.getElementById('ap-muh-pay-close')?.addEventListener('click', closePay);
        document.getElementById('ap-muh-pay-cancel')?.addEventListener('click', closePay);
        payOverlay.addEventListener('click', (e) => {
            if (e.target === payOverlay) closePay();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && payOverlay.classList.contains('is-open')) closePay();
        });
    }

    const overlay = document.getElementById('ap-muh-edit-overlay');
    const form = document.getElementById('ap-muh-edit-form');
    if (overlay && form) {
        const editTimer = { t: 0 };
        const subEl = document.getElementById('ap-muh-edit-sub');
        const closeEdit = () => closeOverlay(overlay, editTimer);

        function openEdit(btn) {
            document.getElementById('ap-muh-edit-id').value = btn.dataset.id || '';
            document.getElementById('ap-muh-delete-id').value = btn.dataset.id || '';
            document.getElementById('ap-muh-edit-title-input').value = btn.dataset.title || '';
            document.getElementById('ap-muh-edit-amount').value = btn.dataset.amount || '';
            document.getElementById('ap-muh-edit-status').value = btn.dataset.status || 'completed';
            document.getElementById('ap-muh-edit-method').value = btn.dataset.method || '';
            document.getElementById('ap-muh-edit-date').value = btn.dataset.date || '';
            document.getElementById('ap-muh-edit-note').value = btn.dataset.note || '';
            document.getElementById('ap-muh-edit-reference').value = btn.dataset.reference || '';
            const sub = (btn.dataset.subtitle || '').trim();
            if (subEl) {
                subEl.textContent = sub;
                subEl.hidden = !sub;
            }
            openOverlay(overlay);
            document.getElementById('ap-muh-edit-amount')?.focus();
        }

        document.querySelectorAll('[data-muh-edit]').forEach((btn) => {
            btn.addEventListener('click', () => openEdit(btn));
        });
        document.getElementById('ap-muh-edit-close')?.addEventListener('click', closeEdit);
        document.getElementById('ap-muh-edit-cancel')?.addEventListener('click', closeEdit);
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) closeEdit();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && overlay.classList.contains('is-open')) closeEdit();
        });
    }
})();
</script>
