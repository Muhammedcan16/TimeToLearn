<?php

declare(strict_types=1);

$flash = '';
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $res = admin_review_certificate_request(
            (int) ($_POST['request_id'] ?? 0),
            (string) ($_POST['action'] ?? ''),
            trim((string) ($_POST['note'] ?? '')),
            trim((string) ($_POST['tc_kimlik'] ?? '')) ?: null
        );
        if ($res['ok']) {
            if (($_POST['action'] ?? '') === 'approve') {
                $flash = 'Sertifika üretildi ve öğrenci paneline teslim edildi'
                    . (!empty($res['code']) ? ' (' . $res['code'] . ').' : '.');
            } else {
                $flash = 'Başvuru reddedildi.';
            }
        } else {
            $flash = $res['error'] ?? 'İşlem başarısız.';
            $flashType = 'error';
        }
    }
}

$issued = admin_certificates();
$requests = admin_certificate_requests();
$statusLabels = [
    'pending' => 'Bekliyor',
    'approved' => 'Onaylandı',
    'rejected' => 'Reddedildi',
];
$pendingCount = count(array_filter($requests, static fn(array $r): bool => ($r['status'] ?? '') === 'pending'));
$approvedReq = count(array_filter($requests, static fn(array $r): bool => ($r['status'] ?? '') === 'approved'));
$rejectedCount = count(array_filter($requests, static fn(array $r): bool => ($r['status'] ?? '') === 'rejected'));
?>
<div class="panel-hero">
    <div>
        <h2>Sertifikalar</h2>
        <p class="panel-muted">Başvuruları inceleyin; onayda ad soyad ve T.C. ile şablon doldurulup öğrenci paneline teslim edilir.</p>
    </div>
    <span class="panel-badge"><?= $pendingCount ?> bekleyen</span>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<div class="tp-review-stats ap-cert-stats">
    <article class="panel-card tp-review-stat">
        <span class="panel-muted">Bekleyen</span>
        <strong><?= $pendingCount ?></strong>
    </article>
    <article class="panel-card tp-review-stat">
        <span class="panel-muted">Verilen</span>
        <strong><?= count($issued) ?></strong>
    </article>
    <article class="panel-card tp-review-stat">
        <span class="panel-muted">Başvuru</span>
        <strong><?= count($requests) ?></strong>
        <span class="panel-muted" style="font-size:0.78rem;"><?= $approvedReq ?> onay · <?= $rejectedCount ?> red</span>
    </article>
</div>

<div class="panel-card tp-review-toolbar ap-cert-toolbar" id="ap-cert-toolbar">
    <div class="tp-review-toolbar-row">
        <label class="tp-exam-search">
            <span class="tp-exam-search-label">Ara</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" id="ap-cert-q" placeholder="Ad soyad, e-posta, kurs veya seri no…" autocomplete="off" aria-label="Sertifika ara">
        </label>
    </div>
    <div class="ap-filter-bar ap-cert-section-filters" role="tablist" aria-label="Bölüm">
        <button type="button" class="ap-filter-pill is-active" data-section="all">Tümü</button>
        <button type="button" class="ap-filter-pill" data-section="requests">Başvurular (<?= count($requests) ?>)</button>
        <button type="button" class="ap-filter-pill" data-section="issued">Verilen (<?= count($issued) ?>)</button>
    </div>
</div>

<section class="ap-cert-section" data-cert-section="requests">
    <div class="tp-exam-list-head" style="margin-bottom:0.75rem;">
        <h2 class="sp-section-title" style="margin:0;">Başvurular</h2>
        <span class="panel-muted" id="ap-cert-req-count"><?= count($requests) ?> kayıt</span>
    </div>

    <?php if ($requests === []): ?>
        <div class="panel-card sp-empty">
            <div class="sp-empty-icon"><?= panel_nav_icon('award') ?></div>
            <h3>Başvuru yok</h3>
            <p>Öğrenciler sertifika talebi gönderince burada listelenir.</p>
        </div>
    <?php else: ?>
        <div class="panel-card ap-cert-filter-bar">
            <div class="ap-filter-bar" role="tablist" aria-label="Başvuru durumu">
                <button type="button" class="ap-filter-pill is-active" data-status="all">Tümü</button>
                <button type="button" class="ap-filter-pill" data-status="pending">Bekleyen (<?= $pendingCount ?>)</button>
                <button type="button" class="ap-filter-pill" data-status="approved">Onaylı (<?= $approvedReq ?>)</button>
                <button type="button" class="ap-filter-pill" data-status="rejected">Red (<?= $rejectedCount ?>)</button>
            </div>
        </div>

        <div class="ap-cert-request-list" id="ap-cert-requests">
            <?php foreach ($requests as $r): ?>
                <?php
                $st = (string) ($r['status'] ?? 'pending');
                $badgeClass = $st === 'pending' ? 'is-warn' : ($st === 'approved' ? 'is-ok' : 'is-muted');
                $search = mb_strtolower(trim(implode(' ', [
                    (string) ($r['student_name'] ?? ''),
                    (string) ($r['student_email'] ?? ''),
                    (string) ($r['course_title'] ?? ''),
                ])), 'UTF-8');
                ?>
                <article class="panel-card ap-cert-request"
                         data-search="<?= e($search) ?>"
                         data-status="<?= e($st) ?>"
                         data-kind="request">
                    <div class="ap-cert-request-main">
                        <div class="ap-cert-request-top">
                            <div>
                                <h3><?= e((string) ($r['student_name'] ?? 'Öğrenci')) ?></h3>
                                <p class="panel-muted"><?= e((string) ($r['student_email'] ?? '')) ?></p>
                            </div>
                            <span class="sp-badge <?= e($badgeClass) ?>"><?= e($statusLabels[$st] ?? $st) ?></span>
                        </div>
                        <ul class="sp-detail-list ap-cert-meta">
                            <li><span>Kurs</span><strong><?= e((string) ($r['course_title'] ?? '—')) ?></strong></li>
                            <li><span>T.C.</span><strong><?= !empty($r['student_tc']) ? e(certificate_mask_tc((string) $r['student_tc'])) : 'Kayıtlı değil' ?></strong></li>
                            <li><span>Talep</span><strong><?= e(date('d.m.Y H:i', strtotime((string) $r['requested_at']))) ?></strong></li>
                        </ul>
                        <?php if (!empty($r['note'])): ?>
                            <p class="ap-cert-note"><?= e((string) $r['note']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($r['teacher_note'])): ?>
                            <p class="sp-feedback"><strong>Not:</strong> <?= e((string) $r['teacher_note']) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if ($st === 'pending'): ?>
                        <form method="post" class="panel-form ap-cert-review">
                            <?= auth_csrf_field() ?>
                            <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                            <div class="form-group">
                                <label for="tc-<?= (int) $r['id'] ?>">T.C. Kimlik No</label>
                                <input id="tc-<?= (int) $r['id'] ?>" type="text" name="tc_kimlik"
                                       inputmode="numeric" maxlength="11" pattern="\d{11}"
                                       placeholder="11 hane"
                                       value="<?= e((string) ($r['student_tc'] ?? '')) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="note-<?= (int) $r['id'] ?>">Yönetim notu</label>
                                <textarea id="note-<?= (int) $r['id'] ?>" name="note" rows="2" placeholder="Opsiyonel"></textarea>
                            </div>
                            <div class="sp-course-actions">
                                <button type="submit" name="action" value="approve" class="btn btn-primary btn-sm">Onayla ve teslim et</button>
                                <button type="submit" name="action" value="reject" class="btn btn-outline btn-sm" formnovalidate
                                        data-confirm="Bu sertifika talebini reddetmek istediğinize emin misiniz?"
                                        data-confirm-action="Reddet">Reddet</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
            <p class="panel-muted ap-cert-empty" id="ap-cert-req-empty" hidden>Aramanıza uygun başvuru yok.</p>
        </div>
    <?php endif; ?>
</section>

<section class="ap-cert-section" data-cert-section="issued" style="margin-top:1.5rem;">
    <div class="tp-exam-list-head" style="margin-bottom:0.75rem;">
        <h2 class="sp-section-title" style="margin:0;">Verilen sertifikalar</h2>
        <span class="panel-muted" id="ap-cert-issued-count"><?= count($issued) ?> kayıt</span>
    </div>

    <?php if ($issued === []): ?>
        <div class="panel-card sp-empty">
            <div class="sp-empty-icon"><?= panel_nav_icon('award') ?></div>
            <h3>Henüz sertifika yok</h3>
            <p>Onaylanan başvurular burada listelenir.</p>
        </div>
    <?php else: ?>
        <div class="panel-card ap-table-wrap">
            <table class="ap-table ap-cert-table" id="ap-cert-issued-table">
                <thead>
                    <tr>
                        <th>Öğrenci</th>
                        <th>Kurs</th>
                        <th>Seri</th>
                        <th>Veriliş</th>
                        <th>Teslim</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($issued as $c): ?>
                        <?php
                        $recipient = trim((string) ($c['recipient_name'] ?? '')) !== ''
                            ? (string) $c['recipient_name']
                            : (string) ($c['student_name'] ?? '');
                        $search = mb_strtolower(trim(implode(' ', [
                            $recipient,
                            (string) ($c['student_name'] ?? ''),
                            (string) ($c['student_email'] ?? ''),
                            (string) ($c['course_title'] ?? ''),
                            (string) ($c['code'] ?? ''),
                        ])), 'UTF-8');
                        $issuedAt = !empty($c['issued_at']) ? strtotime((string) $c['issued_at']) : 0;
                        $deliveredAt = !empty($c['delivered_at']) ? strtotime((string) $c['delivered_at']) : 0;
                        ?>
                        <tr data-search="<?= e($search) ?>" data-kind="issued">
                            <td>
                                <strong><?= e($recipient !== '' ? $recipient : '—') ?></strong>
                                <?php if (!empty($c['student_email'])): ?>
                                    <div class="panel-muted" style="font-size:0.78rem;"><?= e((string) $c['student_email']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= e((string) ($c['course_title'] ?? '—')) ?></td>
                            <td><code class="ap-cert-code"><?= e((string) ($c['code'] ?? '')) ?></code></td>
                            <td><?= $issuedAt ? e(date('d.m.Y', $issuedAt)) : '—' ?></td>
                            <td><?= $deliveredAt ? e(date('d.m.Y H:i', $deliveredAt)) : '—' ?></td>
                            <td>
                                <div class="sp-course-actions" style="justify-content:flex-end;flex-wrap:wrap;gap:0.35rem;">
                                    <a class="btn btn-outline btn-sm" href="<?= e(certificate_public_url((string) $c['code'])) ?>" target="_blank" rel="noopener">Görüntüle</a>
                                    <a class="btn btn-primary btn-sm" href="<?= e(certificate_download_url((string) $c['code'])) ?>">İndir</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="panel-muted ap-cert-empty" id="ap-cert-issued-empty" hidden style="margin:0.85rem 0 0;">Aramanıza uygun sertifika yok.</p>
        </div>
    <?php endif; ?>
</section>

<script>
(function () {
    const qInput = document.getElementById('ap-cert-q');
    const sectionPills = document.querySelectorAll('.ap-cert-section-filters .ap-filter-pill');
    const statusPills = document.querySelectorAll('.ap-cert-filter-bar .ap-filter-pill');
    const sections = document.querySelectorAll('[data-cert-section]');
    const requests = document.querySelectorAll('#ap-cert-requests .ap-cert-request');
    const issuedRows = document.querySelectorAll('#ap-cert-issued-table tbody tr');
    const reqEmpty = document.getElementById('ap-cert-req-empty');
    const issuedEmpty = document.getElementById('ap-cert-issued-empty');
    const reqCount = document.getElementById('ap-cert-req-count');
    const issuedCount = document.getElementById('ap-cert-issued-count');

    let section = 'all';
    let status = 'all';

    function apply() {
        const q = (qInput?.value || '').trim().toLocaleLowerCase('tr');
        let reqVisible = 0;
        let issuedVisible = 0;

        sections.forEach((el) => {
            const key = el.getAttribute('data-cert-section');
            el.hidden = !(section === 'all' || section === key);
        });

        requests.forEach((card) => {
            const hay = card.dataset.search || '';
            const st = card.dataset.status || '';
            let show = section === 'all' || section === 'requests';
            if (show && status !== 'all' && st !== status) show = false;
            if (show && q && !hay.includes(q)) show = false;
            card.hidden = !show;
            if (show) reqVisible += 1;
        });

        issuedRows.forEach((row) => {
            const hay = row.dataset.search || '';
            let show = section === 'all' || section === 'issued';
            if (show && q && !hay.includes(q)) show = false;
            row.hidden = !show;
            if (show) issuedVisible += 1;
        });

        if (reqEmpty) reqEmpty.hidden = reqVisible > 0 || requests.length === 0;
        if (issuedEmpty) issuedEmpty.hidden = issuedVisible > 0 || issuedRows.length === 0;
        if (reqCount) reqCount.textContent = reqVisible + ' kayıt';
        if (issuedCount) issuedCount.textContent = issuedVisible + ' kayıt';
    }

    qInput?.addEventListener('input', apply);
    sectionPills.forEach((pill) => {
        pill.addEventListener('click', () => {
            section = pill.dataset.section || 'all';
            sectionPills.forEach((p) => p.classList.toggle('is-active', p === pill));
            apply();
        });
    });
    statusPills.forEach((pill) => {
        pill.addEventListener('click', () => {
            status = pill.dataset.status || 'all';
            statusPills.forEach((p) => p.classList.toggle('is-active', p === pill));
            apply();
        });
    });

    apply();
})();
</script>
