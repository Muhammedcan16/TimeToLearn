<?php

declare(strict_types=1);

$uid = student_id();
$flash = '';
$flashType = 'success';
$panelFlash = (string) ($panelFlash ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } elseif ((string) ($_POST['action'] ?? '') === 'request_certificate') {
        $res = student_request_certificate(
            $uid,
            (int) ($_POST['course_id'] ?? 0),
            trim((string) ($_POST['note'] ?? ''))
        );
        if ($res['ok']) {
            $flash = 'Sertifika talebiniz alındı. Öğretmen onayı bekleniyor.';
            $flashType = 'success';
        } else {
            $flash = $res['error'] ?? 'Talep gönderilemedi.';
            $flashType = 'error';
        }
    }
}

$certs = student_certificates($uid);
$enrollments = student_enrollments($uid);

?>
<div class="sp-page-intro">
    <p>
        Onaylanan sertifikalar burada listelenir. Kurs başarınız %80 ve üzerindeyse,
        sınav ile ödev değerlendirmelerinizi tamamladıktan sonra talepte bulunabilirsiniz.
    </p>
</div>

<?php if ($panelFlash !== ''): ?>
    <div class="alert alert-error" style="margin-bottom:1rem;"><?= e($panelFlash) ?></div>
<?php endif; ?>
<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<?php if (!$certs && !$enrollments): ?>
    <div class="panel-card sp-empty">
        <div class="sp-empty-icon"><?= panel_nav_icon('award') ?></div>
        <h3>Sertifika yok</h3>
        <p>Bir kursa kaydolup tamamladığında sertifikan burada belirir.</p>
        <a class="btn btn-primary" href="<?= e(url('kurslar')) ?>">Kurslara Git</a>
    </div>
<?php else: ?>
    <section class="sp-cert-grid">
        <?php if ($certs): ?>
            <?php foreach ($certs as $c): ?>
                <article class="panel-card sp-cert-card is-earned">
                    <p class="sp-kicker" style="color:var(--primary);opacity:1;">Sertifika</p>
                    <h2><?= e((string) $c['course_title']) ?></h2>
                    <p class="sp-cert-code">Seri: <?= e((string) $c['code']) ?></p>
                    <?php if (!empty($c['recipient_name'])): ?>
                        <p class="panel-muted"><?= e((string) $c['recipient_name']) ?></p>
                    <?php endif; ?>
                    <p class="panel-muted">Veriliş: <?= e(date('d.m.Y', strtotime((string) $c['issued_at']))) ?></p>
                    <?php if (!empty($c['delivered_at'])): ?>
                        <p class="panel-muted" style="font-size:0.82rem;">Panele teslim: <?= e(date('d.m.Y H:i', strtotime((string) $c['delivered_at']))) ?></p>
                    <?php endif; ?>
                    <div class="sp-cert-seal" aria-hidden="true">
                        <img src="<?= e(brand_asset('mark')) ?>" alt="" width="40" height="40" decoding="async">
                    </div>
                    <div class="sp-course-actions" style="margin-top:0.85rem;">
                        <a class="btn btn-primary btn-sm" href="<?= e(certificate_public_url((string) $c['code'])) ?>" target="_blank" rel="noopener">Görüntüle</a>
                        <a class="btn btn-outline btn-sm" href="<?= e(certificate_download_url((string) $c['code'])) ?>">İndir</a>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php foreach ($enrollments as $row): ?>
            <?php
            $courseId = (int) $row['course_id'];
            $earned = false;
            foreach ($certs as $c) {
                if ((int) $c['course_id'] === $courseId) {
                    $earned = true;
                    break;
                }
            }
            if ($earned) {
                continue;
            }

            $ready = student_course_certificate_readiness($uid, $courseId);
            $req = $ready['request'];
            $reqStatus = is_array($req) ? (string) ($req['status'] ?? '') : '';
            ?>
            <article class="panel-card sp-cert-card">
                <p class="sp-kicker" style="color:var(--text-muted);opacity:1;">
                    <?php if ($reqStatus === 'pending'): ?>
                        Talep bekliyor
                    <?php elseif ($reqStatus === 'rejected'): ?>
                        Reddedildi
                    <?php else: ?>
                        Kurs durumu
                    <?php endif; ?>
                </p>
                <h2><?= e((string) $row['title']) ?></h2>
                <div class="sp-progress-block">
                    <div class="sp-progress"><span style="width: <?= (int) $ready['progress'] ?>%"></span></div>
                    <small>Başarı %<?= (int) $ready['progress'] ?> · Hedef %80</small>
                </div>
                <ul class="sp-detail-list" style="margin-top:0.75rem;">
                    <li>
                        <span>Sınavlar</span>
                        <strong>
                            <?php if ($ready['exams_total'] < 1): ?>
                                —
                            <?php else: ?>
                                <?= (int) $ready['exams_done'] ?> / <?= (int) $ready['exams_total'] ?>
                            <?php endif; ?>
                        </strong>
                    </li>
                    <li>
                        <span>Ödevler</span>
                        <strong>
                            <?php if ($ready['assignments_total'] < 1): ?>
                                —
                            <?php else: ?>
                                <?= (int) $ready['assignments_done'] ?> / <?= (int) $ready['assignments_total'] ?>
                            <?php endif; ?>
                        </strong>
                    </li>
                </ul>

                <?php if ($reqStatus === 'pending'): ?>
                    <p class="panel-muted" style="margin-top:0.85rem;">
                        Sertifika talebiniz öğretmen onayında. Sonuç burada güncellenecek.
                    </p>
                <?php elseif ($reqStatus === 'rejected'): ?>
                    <p class="panel-muted" style="margin-top:0.85rem;">
                        Önceki talebiniz reddedildi<?= !empty($req['teacher_note']) ? ': ' . e((string) $req['teacher_note']) : '.' ?>
                    </p>
                    <?php if ($ready['can_request']): ?>
                        <form method="post" style="margin-top:0.85rem;">
                            <?= auth_csrf_field() ?>
                            <input type="hidden" name="action" value="request_certificate">
                            <input type="hidden" name="course_id" value="<?= $courseId ?>">
                            <button type="submit" class="btn btn-primary btn-sm">Tekrar talepte bulun</button>
                        </form>
                    <?php endif; ?>
                <?php elseif (!$ready['progress_ok']): ?>
                    <p class="panel-muted" style="margin-top:0.85rem;">
                        Başarınız %80’in altında. Öğretmeniniz ile iletişime geçin.
                    </p>
                    <a class="btn btn-outline btn-sm" href="<?= e(student_panel_url('mesajlar')) ?>" style="margin-top:0.65rem;">
                        Öğretmenle iletişime geç
                    </a>
                <?php elseif (!$ready['evaluations_complete']): ?>
                    <p class="panel-muted" style="margin-top:0.85rem;">
                        Sertifika talebi için bu kurstaki tüm sınav ve ödev değerlendirmelerini tamamlamalısınız.
                    </p>
                <?php elseif ($ready['can_request']): ?>
                    <p class="panel-muted" style="margin-top:0.85rem;">
                        Koşullar sağlandı. Sertifika için talepte bulunabilirsiniz.
                    </p>
                    <form method="post" style="margin-top:0.85rem;">
                        <?= auth_csrf_field() ?>
                        <input type="hidden" name="action" value="request_certificate">
                        <input type="hidden" name="course_id" value="<?= $courseId ?>">
                        <button type="submit" class="btn btn-primary btn-sm">Sertifika talebinde bulun</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
