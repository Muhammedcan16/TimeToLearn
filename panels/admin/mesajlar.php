<?php

declare(strict_types=1);

$me = auth_user();
$meId = (int) ($me['id'] ?? 0);
$chatWithId = (int) ($chatWithId ?? ($_GET['kisi'] ?? 0));
$q = trim((string) ($_GET['q'] ?? ''));
$roleFilter = trim((string) ($_GET['rol'] ?? 'all'));
$flash = (string) ($chatFlash ?? '');
$flashType = (string) ($chatFlashType ?? 'success');

$roleLabels = support_chat_role_labels();
$filterOptions = [
    'all' => 'Tümü',
    'student' => 'Öğrenci',
    'teacher' => 'Öğretmen',
    'support' => 'Müşteri temsilcisi',
];
$groupOrder = ['student', 'teacher', 'support'];

if (!in_array($roleFilter, ['all', 'student', 'teacher', 'support'], true)) {
    $roleFilter = 'all';
}

if ($meId < 1) {
    ?>
    <div class="panel-card"><p class="panel-muted">Oturum bulunamadı. Yönetim paneline giriş yapın.</p></div>
    <?php
    return;
}

if ($chatWithId > 0) {
    support_chat_mark_read($meId, $chatWithId);
}

$peer = $chatWithId > 0 ? support_chat_user_by_id($chatWithId) : null;
if ($peer === null && $chatWithId > 0) {
    // admin_chat_people üzerinden bul
    foreach (admin_chat_people('', 0, 'all') as $p) {
        if ((int) ($p['id'] ?? 0) === $chatWithId) {
            $peer = $p;
            break;
        }
    }
}

$thread = ($peer !== null) ? support_chat_thread($meId, $chatWithId) : [];
$conversations = support_chat_conversations($meId);
$chatLastId = 0;
foreach ($thread as $msg) {
    $chatLastId = max($chatLastId, (int) ($msg['id'] ?? 0));
}
$convMap = [];
foreach ($conversations as $c) {
    $convMap[(int) $c['id']] = $c;
}

$people = admin_chat_people($q, $meId, $roleFilter);
foreach ($people as &$person) {
    $pid = (int) $person['id'];
    if (isset($convMap[$pid])) {
        $person['last_message'] = (string) ($convMap[$pid]['last_message'] ?? '');
        $person['last_at'] = (string) ($convMap[$pid]['last_at'] ?? '');
        $person['unread'] = (int) ($convMap[$pid]['unread'] ?? 0);
    }
}
unset($person);

// Son mesajı olanlar üste
usort($people, static function (array $a, array $b): int {
    $ta = (string) ($a['last_at'] ?? '');
    $tb = (string) ($b['last_at'] ?? '');
    if ($ta !== '' || $tb !== '') {
        return strcmp($tb, $ta);
    }

    return strcmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
});

$grouped = [];
foreach ($groupOrder as $roleKey) {
    $grouped[$roleKey] = [];
}
foreach ($people as $person) {
    $role = (string) ($person['role'] ?? 'student');
    if (!isset($grouped[$role])) {
        $grouped[$role] = [];
    }
    $grouped[$role][] = $person;
}

$chatBasePath = support_ops_path('panel/mesajlar' . ($chatWithId > 0 ? '/' . $chatWithId : ''));
$counts = [
    'student' => count($grouped['student'] ?? []),
    'teacher' => count($grouped['teacher'] ?? []),
    'support' => count($grouped['support'] ?? []),
];
?>
<div class="panel-hero">
    <div>
        <h2>Mesajlar</h2>
        <p class="panel-muted">Kayıtlı öğrenci, öğretmen ve müşteri temsilcilerine yazın.</p>
    </div>
    <div class="ap-hero-meta">
        <span class="panel-badge"><?= (int) $counts['student'] ?> öğrenci</span>
        <span class="panel-badge"><?= (int) $counts['teacher'] ?> öğretmen</span>
        <span class="panel-badge"><?= (int) $counts['support'] ?> temsilci</span>
    </div>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType) ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<div class="chat-app chat-app-admin" id="chat-app"
     data-chat-live="1"
     data-chat-api="<?= e(url('api/chat.php')) ?>"
     data-chat-role="<?= e((string) ($me['role'] ?? 'admin')) ?>"
     data-chat-channel="default"
     data-chat-section="mesajlar"
     data-chat-me="<?= (int) $meId ?>"
     data-chat-peer="<?= (int) $chatWithId ?>"
     data-chat-after="<?= (int) $chatLastId ?>"
     data-chat-csrf="<?= e(auth_csrf_token()) ?>">
    <aside class="chat-sidebar">
        <form class="chat-search" method="get" action="<?= e(form_get_action($chatBasePath)) ?>">
            <?= form_route_field($chatBasePath) ?>
            <?php if ($roleFilter !== 'all'): ?>
                <input type="hidden" name="rol" value="<?= e($roleFilter) ?>">
            <?php endif; ?>
            <input type="search"
                   name="q"
                   value="<?= e($q) ?>"
                   placeholder="Ad veya e-posta ara…"
                   autocomplete="off"
                   aria-label="Kişi ara">
            <?php if ($q !== ''): ?>
                <a class="chat-search-clear"
                   href="<?= e(support_ops_url('panel/mesajlar' . ($chatWithId > 0 ? '/' . $chatWithId : '') . ($roleFilter !== 'all' ? '?rol=' . rawurlencode($roleFilter) : ''))) ?>"
                   aria-label="Aramayı temizle">×</a>
            <?php endif; ?>
        </form>

        <div class="chat-role-filters" role="tablist" aria-label="Rol filtresi">
            <?php foreach ($filterOptions as $val => $lab): ?>
                <?php
                $qs = [];
                if ($q !== '') {
                    $qs['q'] = $q;
                }
                if ($val !== 'all') {
                    $qs['rol'] = $val;
                }
                $href = support_ops_url('panel/mesajlar' . ($chatWithId > 0 ? '/' . $chatWithId : ''));
                if ($qs !== []) {
                    $href .= (str_contains($href, '?') ? '&' : '?') . http_build_query($qs);
                }
                ?>
                <a class="chat-role-filter<?= $roleFilter === $val ? ' is-active' : '' ?>"
                   href="<?= e($href) ?>"
                   role="tab"
                   aria-selected="<?= $roleFilter === $val ? 'true' : 'false' ?>">
                    <?= e($lab) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="chat-people" id="chat-people">
            <?php if ($people === []): ?>
                <p class="panel-muted chat-empty">
                    <?= $q !== '' || $roleFilter !== 'all'
                        ? 'Filtreye uygun kişi bulunamadı.'
                        : 'Henüz kayıtlı öğrenci, öğretmen veya temsilci yok.' ?>
                </p>
            <?php else: ?>
                <?php foreach ($groupOrder as $roleKey): ?>
                    <?php
                    $group = $grouped[$roleKey] ?? [];
                    if ($group === []) {
                        continue;
                    }
                    ?>
                    <p class="chat-group-label"><?= e($roleLabels[$roleKey] ?? $roleKey) ?> (<?= count($group) ?>)</p>
                    <?php foreach ($group as $person): ?>
                        <?php
                        $pid = (int) ($person['id'] ?? 0);
                        $isActive = $pid === $chatWithId;
                        $qs = [];
                        if ($q !== '') {
                            $qs['q'] = $q;
                        }
                        if ($roleFilter !== 'all') {
                            $qs['rol'] = $roleFilter;
                        }
                        $href = support_ops_url('panel/mesajlar/' . $pid);
                        if ($qs !== []) {
                            $href .= '?' . http_build_query($qs);
                        }
                        $preview = (string) ($person['last_message'] ?? '');
                        $lastAt = (string) ($person['last_at'] ?? '');
                        $timeLabel = '';
                        if ($lastAt !== '') {
                            try {
                                $timeLabel = (new DateTimeImmutable($lastAt))->format('d.m H:i');
                            } catch (Throwable $e) {
                                $timeLabel = '';
                            }
                        }
                        $personRole = (string) ($person['role'] ?? '');
                        ?>
                        <a class="chat-person<?= $isActive ? ' is-active' : '' ?><?= ((int) ($person['unread'] ?? 0)) > 0 ? ' has-unread' : '' ?>"
                           href="<?= e($href) ?>"
                           data-peer-id="<?= $pid ?>">
                            <span class="chat-avatar chat-avatar-<?= e($personRole) ?>" aria-hidden="true"><?= e((string) ($person['initials'] ?? '?')) ?></span>
                            <span class="chat-person-meta">
                                <span class="chat-person-top">
                                    <strong><?= e((string) ($person['name'] ?? '')) ?></strong>
                                    <?php if ($timeLabel !== ''): ?><time><?= e($timeLabel) ?></time><?php endif; ?>
                                </span>
                                <span class="chat-person-sub">
                                    <span class="chat-role chat-role-<?= e($personRole) ?>"><?= e((string) ($person['role_label'] ?? '')) ?></span>
                                    <?php if ($preview !== ''): ?>
                                        <span class="chat-preview"><?= e(mb_strimwidth($preview, 0, 42, '…', 'UTF-8')) ?></span>
                                    <?php else: ?>
                                        <span class="chat-preview is-muted">Yeni sohbet</span>
                                    <?php endif; ?>
                                </span>
                            </span>
                            <?php if (((int) ($person['unread'] ?? 0)) > 0): ?>
                                <span class="chat-unread"><?= (int) $person['unread'] ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </aside>

    <section class="chat-main">
        <?php if ($peer === null): ?>
            <div class="chat-placeholder">
                <div class="chat-placeholder-icon"><?= panel_nav_icon('mail') ?></div>
                <h3>Sohbet başlatın</h3>
                <p>Soldaki listeden bir öğrenci, öğretmen veya müşteri temsilcisi seçin.</p>
            </div>
        <?php else: ?>
            <header class="chat-head">
                <span class="chat-avatar chat-avatar-<?= e((string) ($peer['role'] ?? '')) ?>" aria-hidden="true"><?= e((string) ($peer['initials'] ?? '?')) ?></span>
                <div>
                    <strong><?= e((string) ($peer['name'] ?? '')) ?></strong>
                    <span>
                        <span class="chat-role chat-role-<?= e((string) ($peer['role'] ?? '')) ?>"><?= e((string) ($peer['role_label'] ?? '')) ?></span>
                        <?= !empty($peer['email']) ? ' · ' . e((string) $peer['email']) : '' ?>
                    </span>
                </div>
            </header>

            <div class="chat-thread" id="chat-thread">
                <?php if ($thread === []): ?>
                    <p class="chat-thread-empty">Henüz mesaj yok. İlk mesajı yazın.</p>
                <?php else: ?>
                    <?php foreach ($thread as $msg): ?>
                        <?php
                        $mine = (int) ($msg['from_id'] ?? 0) === $meId;
                        $at = (string) ($msg['created_at'] ?? '');
                        $atLabel = $at;
                        try {
                            $atLabel = (new DateTimeImmutable($at))->format('d.m.Y H:i');
                        } catch (Throwable $e) {
                        }
                        ?>
                        <div class="chat-bubble-row<?= $mine ? ' is-mine' : ' is-theirs' ?>" data-msg-id="<?= (int) ($msg['id'] ?? 0) ?>">
                            <div class="chat-bubble">
                                <?php
                                $att = isset($msg['attachment']) && is_array($msg['attachment']) ? $msg['attachment'] : null;
                                $visibleBody = chat_message_visible_body((string) ($msg['body'] ?? ''), $att);
                                ?>
                                <?php if ($visibleBody !== ''): ?>
                                    <p><?= nl2br(e($visibleBody)) ?></p>
                                <?php endif; ?>
                                <?= chat_attachment_markup($att) ?>
                                <time><?= e($atLabel) ?></time>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <form method="post" class="chat-compose" id="chat-compose" action="" enctype="multipart/form-data">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="to_id" value="<?= (int) $chatWithId ?>">
                <label class="chat-attach-btn" title="Dosya ekle">
                    <input type="file" name="attachment" id="chat-attach" accept=".pdf,.zip,.rar,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.gif,.webp,.txt" hidden>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                    <span class="sr-only">Dosya ekle</span>
                </label>
                <span class="chat-attach-name-preview" id="chat-attach-preview" hidden></span>
                <textarea name="body"
                          id="chat-body"
                          rows="1"
                          maxlength="4000"
                          placeholder="Mesaj yazın veya dosya ekleyin…"
                          title="Enter: gönder · Shift+Enter: yeni satır"
                          aria-label="Mesaj"></textarea>
                <button type="submit" class="btn btn-primary">Gönder</button>
            </form>
        <?php endif; ?>
    </section>
</div>
