<?php

declare(strict_types=1);

$me = auth_user();
$meId = (int) ($me['id'] ?? 0);
$viewerRole = (string) ($me['role'] ?? ($GLOBALS['panelRole'] ?? ''));
$chatWithId = (int) ($chatWithId ?? ($_GET['kisi'] ?? 0));
$q = trim((string) ($_GET['q'] ?? ''));
$roleFilter = trim((string) ($_GET['rol'] ?? 'all'));
$flash = (string) ($chatFlash ?? '');
$flashType = (string) ($chatFlashType ?? 'success');
$chatChannel = (string) ($chatChannel ?? ($GLOBALS['chatChannel'] ?? 'default'));
$chatSection = (string) ($chatSection ?? ($GLOBALS['chatSection'] ?? 'mesajlar'));
if ($viewerRole === 'teacher' && !in_array($chatSection, ['mesajlar', 'iletisim'], true)) {
    $chatSection = $chatChannel === 'staff' ? 'iletisim' : 'mesajlar';
}
if ($viewerRole === 'teacher') {
    $GLOBALS['chatChannel'] = $chatChannel !== 'default' ? $chatChannel : ($chatSection === 'iletisim' ? 'staff' : 'students');
    $GLOBALS['chatSection'] = $chatSection;
}

$roleLabels = support_chat_role_labels();
$filterOptions = [
    'all' => 'Tümü',
    'student' => 'Öğrenci',
    'teacher' => 'Öğretmen',
    'support' => 'Müşteri temsilcisi',
];
if (in_array($viewerRole, ['admin', 'support'], true)) {
    $filterOptions['admin'] = 'Yönetici';
} elseif ($viewerRole === 'teacher') {
    if ($chatSection === 'iletisim' || $chatChannel === 'staff') {
        $filterOptions = [
            'all' => 'Tümü',
            'admin' => 'Yönetici',
            'support' => 'Müşteri temsilcisi',
            'teacher' => 'Öğretmen',
        ];
    } else {
        $filterOptions = [
            'all' => 'Tümü',
            'student' => 'Öğrenci',
        ];
    }
} elseif ($viewerRole === 'student') {
    $filterOptions = [
        'all' => 'Tümü',
        'teacher' => 'Öğretmen',
    ];
}

$allowedRoles = support_chat_allowed_roles($viewerRole, $chatChannel);
// Öğrenci listesinde öğretmenler + personelin açtığı mevcut sohbetler görünür
$studentVisibleRoles = ['teacher', 'admin', 'support'];
if ($roleFilter !== 'all' && !in_array($roleFilter, $allowedRoles, true)) {
    $roleFilter = 'all';
}
$dirRoles = $roleFilter === 'all' ? $allowedRoles : [$roleFilter];

if ($meId < 1) {
    ?>
    <div class="panel-card"><p class="panel-muted">Oturum bulunamadı.</p></div>
    <?php
    return;
}

if ($chatWithId > 0) {
    support_chat_mark_read($meId, $chatWithId);
}

$peer = $chatWithId > 0 ? support_chat_user_by_id($chatWithId) : null;
if ($peer !== null) {
    $peerRole = (string) ($peer['role'] ?? '');
    $peerOk = $viewerRole === 'student'
        ? support_chat_student_can_message($meId, $chatWithId)
        : in_array($peerRole, $allowedRoles, true);
    if (!$peerOk) {
        $peer = null;
        $chatWithId = 0;
        if ($flash === '') {
            $flash = $viewerRole === 'teacher' && ($chatSection === 'mesajlar' || $chatChannel === 'students')
                ? 'Bu sayfada yalnızca öğrencilere yazabilirsiniz. Personel için İletişim menüsünü kullanın.'
                : ($viewerRole === 'student'
                    ? 'Yalnızca öğretmenlerinize yazabilirsiniz. Destek veya yönetim size yazarsa yanıtlayabilirsiniz.'
                    : 'Bu kişi bu sohbet sayfasında açılamaz.');
            $flashType = 'error';
        }
    }
}

$thread = ($peer !== null) ? support_chat_thread($meId, $chatWithId) : [];
$conversations = support_chat_conversations($meId);
$directory = support_chat_directory($q, $meId, $dirRoles);
$chatLastId = 0;
foreach ($thread as $msg) {
    $chatLastId = max($chatLastId, (int) ($msg['id'] ?? 0));
}

$convMap = [];
foreach ($conversations as $c) {
    $convMap[(int) $c['id']] = $c;
}

$people = [];
if ($q !== '' || $roleFilter !== 'all') {
    foreach ($directory as $person) {
        $pid = (int) $person['id'];
        $people[] = $convMap[$pid] ?? array_merge($person, [
            'last_message' => '',
            'last_at' => '',
            'unread' => 0,
        ]);
    }
    // Arama yokken personel sohbetleri zaten conversations'ta; filtreliyken yalnız directory
} else {
    foreach ($conversations as $c) {
        $cRole = (string) ($c['role'] ?? '');
        if ($viewerRole === 'student') {
            if (!in_array($cRole, $studentVisibleRoles, true)) {
                continue;
            }
            // Personel sohbeti yalnız mevcut konuşmada
            if ($cRole !== 'teacher' && empty($c['last_message'])) {
                continue;
            }
        } elseif (!in_array($cRole, $allowedRoles, true)) {
            continue;
        }
        $people[] = $c;
    }
    foreach ($directory as $person) {
        $pid = (int) $person['id'];
        if (isset($convMap[$pid])) {
            continue;
        }
        $people[] = array_merge($person, [
            'last_message' => '',
            'last_at' => '',
            'unread' => 0,
        ]);
        if (count($people) >= 200) {
            break;
        }
    }
}

$chatListBase = 'panel/' . ($viewerRole === 'teacher' ? $chatSection : 'mesajlar');
$chatBasePath = support_ops_path($chatListBase . ($chatWithId > 0 ? '/' . $chatWithId : ''));
$isStaff = in_array($viewerRole, ['admin', 'support'], true);

$pageHeading = 'Mesajlar';
$pageLead = 'Destek ekibi ve ilgili kişilerle WhatsApp tarzı sohbet.';
if ($viewerRole === 'admin') {
    $pageLead = 'Öğrenci, öğretmen ve müşteri temsilcilerine doğrudan yazın.';
} elseif ($viewerRole === 'support') {
    $pageLead = 'Öğrenci, öğretmen ve ekip üyeleriyle sohbet edin.';
} elseif ($viewerRole === 'teacher') {
    if ($chatSection === 'iletisim') {
        $pageHeading = 'İletişim';
        $pageLead = 'Yönetici, müşteri temsilcisi ve diğer öğretmenlerle yazışın.';
    } else {
        $pageHeading = 'Mesajlar';
        $pageLead = 'Yalnızca öğrencilerinizle mesajlaşın.';
    }
} elseif ($viewerRole === 'student') {
    $pageLead = 'Yalnızca öğretmenlerinize yazabilirsiniz. Yönetici veya müşteri hizmetleri size yazarsa bu sohbetten yanıtlayabilirsiniz.';
}
?>
<div class="panel-hero">
    <div>
        <h2><?= e($pageHeading) ?></h2>
        <p class="panel-muted"><?= e($pageLead) ?></p>
    </div>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType) ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<div class="chat-app" id="chat-app"
     data-chat-live="1"
     data-chat-api="<?= e(url('api/chat.php')) ?>"
     data-chat-role="<?= e($viewerRole) ?>"
     data-chat-channel="<?= e($chatChannel) ?>"
     data-chat-section="<?= e($chatSection) ?>"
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
                   placeholder="Ad, e-posta veya rol ara…"
                   autocomplete="off"
                   aria-label="Kişi ara">
            <?php if ($q !== ''): ?>
                <a class="chat-search-clear"
                   href="<?= e(support_ops_url($chatListBase . ($chatWithId > 0 ? '/' . $chatWithId : '') . ($roleFilter !== 'all' ? '?rol=' . rawurlencode($roleFilter) : ''))) ?>"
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
                $href = support_ops_url($chatListBase . ($chatWithId > 0 ? '/' . $chatWithId : ''));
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
                        : 'Henüz yazışılacak kişi yok.' ?>
                </p>
            <?php else: ?>
                <?php foreach ($people as $person): ?>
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
                    $href = support_ops_url($chatListBase . '/' . $pid);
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
                                <span class="chat-role chat-role-<?= e($personRole) ?>"><?= e((string) ($person['role_label'] ?? $roleLabels[$personRole] ?? '')) ?></span>
                                <?php if ($preview !== ''): ?>
                                    <span class="chat-preview"><?= e(mb_strimwidth($preview, 0, 42, '…', 'UTF-8')) ?></span>
                                <?php else: ?>
                                    <span class="chat-preview is-muted">Yeni sohbet başlat</span>
                                <?php endif; ?>
                            </span>
                        </span>
                        <?php if (((int) ($person['unread'] ?? 0)) > 0): ?>
                            <span class="chat-unread"><?= (int) $person['unread'] ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </aside>

    <section class="chat-main">
        <?php if ($peer === null): ?>
            <div class="chat-placeholder">
                <div class="chat-placeholder-icon"><?= panel_nav_icon('mail') ?></div>
                <h3><?= $isStaff ? 'Kime yazmak istersiniz?' : 'Sohbet seçin' ?></h3>
                <p>
                    <?php if ($viewerRole === 'admin'): ?>
                        Soldan öğrenci, öğretmen veya müşteri temsilcisi seçerek mesaj gönderin.
                    <?php elseif ($viewerRole === 'teacher' && $chatSection === 'iletisim'): ?>
                        Soldan yönetici, müşteri temsilcisi veya başka bir öğretmen seçin.
                    <?php elseif ($viewerRole === 'teacher'): ?>
                        Soldan bir öğrenci seçerek mesaj gönderin.
                    <?php elseif ($viewerRole === 'student'): ?>
                        Soldan bir öğretmen seçerek yazın. Destek veya yönetim size ulaşırsa sohbet listesinde görünür.
                    <?php endif; ?>
                </p>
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
                    <p class="chat-thread-empty">Henüz mesaj yok. İlk mesajı siz yazın.</p>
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

            <form method="post" class="chat-compose" id="chat-compose" enctype="multipart/form-data">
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
