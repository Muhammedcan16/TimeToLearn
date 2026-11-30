<?php

declare(strict_types=1);

$courseId = (int) ($courseId ?? 0);
$ymd = (string) ($ymd ?? '');
$saat = (string) ($saat ?? '');
$sessionIdParam = (int) ($sessionId ?? 0);
$flash = (string) ($pageFlash ?? '');
$flashType = (string) ($pageFlashType ?? 'success');
$lessonTitle = (string) ($lessonTitle ?? '');
$endTime = (string) ($endTime ?? '');

$course = teacher_course_by_id($courseId);
if ($course === null || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) {
    ?>
    <div class="panel-card sp-empty">
        <h3>Sınıf bulunamadı</h3>
        <p><a href="<?= e(teacher_panel_url('panel/dersler')) ?>">Derslere dön</a></p>
    </div>
    <?php
    return;
}

$session = null;
if ($sessionIdParam > 0) {
    $stmt = db()->prepare('SELECT * FROM live_sessions WHERE id = :id AND course_id = :cid LIMIT 1');
    $stmt->execute(['id' => $sessionIdParam, 'cid' => $courseId]);
    $row = $stmt->fetch();
    $session = $row !== false ? $row : null;
}
if ($session === null) {
    $ensured = teacher_ensure_classroom_session(
        $courseId,
        $ymd,
        $saat !== '' ? $saat : null,
        $endTime !== '' ? $endTime : null,
        $lessonTitle !== '' ? $lessonTitle : null
    );
    if (!$ensured['ok'] || empty($ensured['session'])) {
        ?>
        <div class="panel-card sp-empty">
            <h3>Oturum oluşturulamadı</h3>
            <p><?= e((string) ($ensured['error'] ?? 'Bilinmeyen hata')) ?></p>
            <p><a href="<?= e(teacher_panel_url('panel/dersler')) ?>">Derslere dön</a></p>
        </div>
        <?php
        return;
    }
    $session = $ensured['session'];
}

$sessionId = (int) ($session['id'] ?? 0);
$curriculum = teacher_classroom_curriculum($courseId, $ymd);
$roster = teacher_classroom_roster($courseId, $sessionId);
$join = meeting_join_for_live_session($session, 'host');
$platformName = meeting_platform_name();
$weekNo = (int) ($curriculum['week_number'] ?? 1);
$week = $curriculum['week'];
$items = $curriculum['items'];
$typeLabels = admin_curriculum_item_labels();
$liveOpenUrl = (string) ($liveOpenUrl ?? '');

$presentCount = 0;
foreach ($roster as $r) {
    if (!empty($r['present'])) {
        $presentCount++;
    }
}

$backUrl = teacher_panel_url('panel/dersler?' . http_build_query([
    'ay' => substr($ymd, 0, 7),
    'gun' => $ymd,
]));
?>
<div class="panel-hero">
    <div>
        <p class="panel-muted" style="margin:0 0 0.35rem;"><a href="<?= e($backUrl) ?>">← Dersler</a></p>
        <h2>Sınıf · <?= e((string) $course['title']) ?></h2>
        <p class="panel-muted">
            <?= e(date('d.m.Y', strtotime($ymd))) ?>
            <?php if ($saat !== ''): ?> · <?= e(substr($saat, 0, 5)) ?><?php endif; ?>
            · <?= e((string) ($session['title'] ?? 'Canlı ders')) ?>
        </p>
    </div>
    <span class="panel-badge"><?= e((string) ($session['status'] ?? 'scheduled')) ?></span>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<?php if ($liveOpenUrl !== ''): ?>
    <div class="alert alert-success" style="margin-bottom:1rem;">
        Canlı ders ortamı açılıyor…
        <a href="<?= e($liveOpenUrl) ?>" target="_blank" rel="noopener">Açılmadıysa buraya tıklayın</a>
    </div>
    <script>
        window.open(<?= json_encode($liveOpenUrl, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP) ?>, '_blank');
    </script>
<?php endif; ?>

<section class="panel-card panel-form" style="margin-bottom:1.25rem;">
    <div class="sp-card-head" style="margin-bottom:0.85rem;">
        <div>
            <h2 class="sp-section-title" style="margin:0;">Canlı ders</h2>
            <p class="panel-muted" style="margin:0.35rem 0 0;">
                Ortam hazırsa dersi açın. Öğrenciler aynı oturuma katılır.
            </p>
        </div>
    </div>
    <form method="post">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="open_live">
        <input type="hidden" name="session_id" value="<?= $sessionId ?>">
        <button type="submit" class="btn btn-primary btn-lg"
            <?= empty($join['ready']) ? 'disabled title="' . e((string) ($join['hint'] ?? '')) . '"' : '' ?>>
            Canlı dersi aç
        </button>
        <?php if (empty($join['ready'])): ?>
            <p class="panel-muted" style="margin:0.75rem 0 0;">
                <?= e((string) ($join['hint'] ?? ($platformName . ' henüz bağlı değil'))) ?>
            </p>
        <?php else: ?>
            <p class="panel-muted" style="margin:0.75rem 0 0;">
                <?= e((string) ($join['hint'] ?? $platformName)) ?> — yeni sekmede açılır.
            </p>
        <?php endif; ?>
    </form>
</section>

<div class="panel-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem;">
    <section class="panel-card">
        <h2 class="sp-section-title" style="margin-top:0;">
            Bugünün müfredatı
            <span class="panel-muted" style="font-weight:500;">· <?= $weekNo ?>. hafta</span>
        </h2>
        <?php if ($week): ?>
            <h3 style="margin:0 0 0.5rem;font-size:1.05rem;"><?= e((string) ($week['title'] ?? '')) ?></h3>
            <?php if (!empty($week['topics'])): ?>
                <p style="margin:0 0 0.75rem;"><?= nl2br(e((string) $week['topics'])) ?></p>
            <?php endif; ?>
            <?php if (!empty($week['notes'])): ?>
                <p class="panel-muted" style="margin:0 0 0.75rem;"><?= nl2br(e((string) $week['notes'])) ?></p>
            <?php endif; ?>
        <?php else: ?>
            <p class="panel-muted"><?= $weekNo ?>. hafta için müfredat başlığı tanımlı değil.</p>
        <?php endif; ?>

        <?php if ($items !== []): ?>
            <ul class="tp-week-lessons" style="margin-top:0.75rem;">
                <?php foreach ($items as $item): ?>
                    <li>
                        <div class="tp-week-lesson-body">
                            <strong><?= e((string) ($item['title'] ?? '')) ?></strong>
                            <span class="panel-muted">
                                <?= e($typeLabels[(string) ($item['item_type'] ?? 'lesson')] ?? (string) ($item['item_type'] ?? '')) ?>
                            </span>
                            <?php if (!empty($item['description'])): ?>
                                <span><?= e((string) $item['description']) ?></span>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="panel-muted" style="margin:0.75rem 0 0;">Bu haftaya ait müfredat maddesi yok.</p>
        <?php endif; ?>
    </section>

    <section class="panel-card ap-table-wrap">
        <h2 class="sp-section-title" style="margin-top:0;">
            Öğrenci yoklaması
            <span class="panel-muted" style="font-weight:500;">· <?= $presentCount ?> / <?= count($roster) ?></span>
        </h2>
        <?php if ($roster === []): ?>
            <p class="panel-muted" style="margin:0;">Bu kursta kayıtlı öğrenci yok.</p>
        <?php else: ?>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Öğrenci</th>
                        <th>Durum</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($roster as $r): ?>
                        <tr>
                            <td>
                                <strong><?= e((string) $r['name']) ?></strong>
                                <div class="panel-muted" style="font-size:0.78rem;"><?= e((string) $r['email']) ?></div>
                            </td>
                            <td>
                                <?php if (!empty($r['present'])): ?>
                                    <span class="sp-badge is-ok">Katıldı</span>
                                <?php else: ?>
                                    <span class="sp-badge is-warn">Yok</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="post" style="display:inline;">
                                    <?= auth_csrf_field() ?>
                                    <input type="hidden" name="action" value="mark_attendance">
                                    <input type="hidden" name="session_id" value="<?= $sessionId ?>">
                                    <input type="hidden" name="user_id" value="<?= (int) $r['user_id'] ?>">
                                    <?php if (!empty($r['present'])): ?>
                                        <input type="hidden" name="present" value="0">
                                        <button type="submit" class="btn btn-outline btn-sm">Yok say</button>
                                    <?php else: ?>
                                        <input type="hidden" name="present" value="1">
                                        <button type="submit" class="btn btn-primary btn-sm">Katıldı</button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
