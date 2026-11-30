<?php

declare(strict_types=1);

$me = auth_user();
$meId = (int) ($me['id'] ?? 0);
$role = (string) ($GLOBALS['panelRole'] ?? 'support');
$sessionId = (int) ($guestSessionId ?? ($_GET['oturum'] ?? 0));
$csrf = auth_csrf_token();
$apiUrl = url('api/guest-chat-agent.php');
$basePath = support_ops_path('panel/canli-gorusme');

if ($meId < 1) {
    ?>
    <div class="panel-card"><p class="panel-muted">Oturum bulunamadı.</p></div>
    <?php
    return;
}

guest_chat_touch_presence($meId);

$sessions = guest_chat_list_sessions('open', 60);
$archived = guest_chat_list_sessions('closed', 80);
$active = $sessionId > 0 ? guest_chat_session_by_id($sessionId) : null;
$isArchived = $active !== null && (string) ($active['status'] ?? '') === 'closed';
if ($active === null) {
    $sessionId = 0;
}
$thread = $active !== null ? guest_chat_messages((int) $active['id'], 0) : [];
$chatLastId = 0;
foreach ($thread as $msg) {
    $chatLastId = max($chatLastId, (int) ($msg['id'] ?? 0));
}
$onlineCount = count(guest_chat_online_agents());
$unreadTotal = guest_chat_unread_for_agents();

$renderSessionRow = static function (array $s, int $sessionId, bool $archivedRow = false): void {
    $sid = (int) $s['id'];
    $unread = (int) ($s['unread_count'] ?? 0);
    $mode = (string) ($s['mode'] ?? 'live');
    $href = support_ops_url('panel/canli-gorusme/' . $sid);
    $isActive = $sid === $sessionId;
    $when = (string) ($archivedRow
        ? ($s['closed_at'] ?? $s['last_message_at'] ?? $s['created_at'] ?? '')
        : ($s['last_message_at'] ?? $s['created_at'] ?? ''));
    $whenLabel = $when !== '' ? date($archivedRow ? 'd.m H:i' : 'H:i', strtotime($when)) : '';
    $agentLabel = $mode === 'bot' ? 'SSS botu' : (string) ($s['agent_name'] ?: 'Canlı');
    ?>
    <a class="chat-person<?= $isActive ? ' is-active' : '' ?><?= (!$archivedRow && $unread > 0) ? ' has-unread' : '' ?><?= $archivedRow ? ' is-archived' : '' ?>"
       href="<?= e($href) ?>"
       data-session-id="<?= $sid ?>"
       data-status="<?= e((string) ($s['status'] ?? ($archivedRow ? 'closed' : 'open'))) ?>">
        <span class="chat-avatar chat-avatar-support"><?= e(mb_strtoupper(mb_substr((string) $s['visitor_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
        <span class="chat-person-meta">
            <span class="chat-person-top">
                <strong><?= e((string) $s['visitor_name']) ?></strong>
                <?php if ($whenLabel !== ''): ?>
                    <time><?= e($whenLabel) ?></time>
                <?php endif; ?>
            </span>
            <span class="chat-person-sub">
                <span class="chat-role"><?= e((string) $s['visitor_phone']) ?></span>
                <span class="chat-preview<?= $mode === 'bot' ? ' is-muted' : '' ?>">
                    <?= $archivedRow ? 'Arşiv · ' : '' ?><?= e($agentLabel) ?>
                </span>
            </span>
        </span>
        <?php if (!$archivedRow && $unread > 0): ?>
            <span class="chat-unread"><?= $unread ?></span>
        <?php endif; ?>
    </a>
    <?php
};
?>
<div class="panel-hero">
    <div>
        <h2>Müşteri İle Canlı Görüşme</h2>
        <p class="panel-muted">
            Sitedeki sohbet widget’ından gelen ziyaretçiler burada listelenir.
            Kapatılan görüşmeler arşivde saklanır; ad, telefon ve mesaj geçmişi korunur.
        </p>
    </div>
    <div class="ap-hero-actions">
        <span class="panel-badge ap-badge-ok" id="gc-online-badge"><?= (int) $onlineCount ?> temsilci online</span>
        <?php if ($unreadTotal > 0): ?>
            <span class="panel-badge"><?= (int) $unreadTotal ?> okunmamış</span>
        <?php endif; ?>
    </div>
</div>

<div class="chat-app gc-app"
     id="guest-chat-app"
     data-api="<?= e($apiUrl) ?>"
     data-role="<?= e($role) ?>"
     data-csrf="<?= e($csrf) ?>"
     data-session-id="<?= (int) $sessionId ?>"
     data-session-status="<?= e((string) ($active['status'] ?? '')) ?>"
     data-after-id="<?= (int) $chatLastId ?>"
     data-base-path="<?= e($basePath) ?>">
    <aside class="chat-sidebar">
        <div class="chat-search gc-side-label">
            <p class="panel-muted">Açık sohbetler</p>
        </div>
        <div class="chat-people" id="gc-session-list">
            <?php if ($sessions === []): ?>
                <p class="chat-empty panel-muted">Şu an açık ziyaretçi sohbeti yok.</p>
            <?php else: ?>
                <?php foreach ($sessions as $s): ?>
                    <?php $renderSessionRow($s, $sessionId, false); ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <details class="gc-archive" id="gc-archive"<?= $isArchived ? ' open' : '' ?>>
            <summary class="gc-archive-summary">
                <span>Arşiv</span>
                <span class="gc-archive-count" id="gc-archive-count"><?= count($archived) ?></span>
            </summary>
            <div class="chat-people gc-archive-list" id="gc-archive-list">
                <?php if ($archived === []): ?>
                    <p class="chat-empty panel-muted">Henüz kapatılmış sohbet yok.</p>
                <?php else: ?>
                    <?php foreach ($archived as $s): ?>
                        <?php $renderSessionRow($s, $sessionId, true); ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </details>
    </aside>

    <section class="chat-main">
        <?php if ($active === null): ?>
            <div class="chat-placeholder">
                <div class="chat-placeholder-icon">💬</div>
                <h3>Sohbet seçin</h3>
                <p>Soldan açık bir sohbet veya arşivden geçmiş bir görüşme seçin.</p>
            </div>
        <?php else: ?>
            <header class="chat-head">
                <div>
                    <strong><?= e((string) $active['visitor_name']) ?></strong>
                    <span>
                        <?= e((string) $active['visitor_phone']) ?>
                        · <?php if ($isArchived): ?>
                            Arşiv (kapatıldı<?= !empty($active['closed_at']) ? ' · ' . e(date('d.m.Y H:i', strtotime((string) $active['closed_at']))) : '' ?>)
                        <?php else: ?>
                            <?= ((string) ($active['mode'] ?? '')) === 'bot' ? 'Bot modu (yanıtlarsanız canlıya geçer)' : 'Canlı görüşme' ?>
                        <?php endif; ?>
                    </span>
                </div>
                <?php if (!$isArchived): ?>
                    <form method="post" action="#" class="gc-close-form" id="gc-close-form" onsubmit="return false;">
                        <?= auth_csrf_field() ?>
                        <input type="hidden" name="session_id" value="<?= (int) $active['id'] ?>">
                        <button type="button" class="btn btn-outline btn-sm" id="gc-close-btn"
                                data-confirm="Bu sohbeti kapatmak istediğinize emin misiniz? Ziyaretçi bilgileri ve mesaj geçmişi arşive taşınır."
                                data-confirm-action="Sohbeti kapat">Kapat</button>
                    </form>
                <?php else: ?>
                    <span class="panel-badge">Arşiv</span>
                <?php endif; ?>
            </header>
            <div class="chat-thread" id="gc-thread">
                <?php if ($thread === []): ?>
                    <p class="chat-thread-empty">Henüz mesaj yok.</p>
                <?php else: ?>
                    <?php foreach ($thread as $msg): ?>
                        <?php
                        $mine = (string) ($msg['sender'] ?? '') === 'agent' && (int) ($msg['agent_user_id'] ?? 0) === $meId;
                        $isAgent = (string) ($msg['sender'] ?? '') === 'agent';
                        ?>
                        <div class="chat-bubble-row <?= $isAgent ? 'is-mine' : 'is-theirs' ?>" data-msg-id="<?= (int) $msg['id'] ?>">
                            <div class="chat-bubble">
                                <?php if ($isAgent && !$mine && !empty($msg['agent_name'])): ?>
                                    <small style="display:block;font-size:0.72rem;color:#64748b;margin-bottom:0.15rem;"><?= e((string) $msg['agent_name']) ?></small>
                                <?php elseif ($isAgent && (int) ($msg['agent_user_id'] ?? 0) < 1): ?>
                                    <small style="display:block;font-size:0.72rem;color:#64748b;margin-bottom:0.15rem;">Sistem</small>
                                <?php endif; ?>
                                <?php
                                $pub = guest_chat_public_message($msg);
                                $att = isset($pub['attachment']) && is_array($pub['attachment']) ? $pub['attachment'] : null;
                                $visibleBody = chat_message_visible_body((string) ($msg['body'] ?? ''), $att);
                                ?>
                                <?php if ($visibleBody !== ''): ?>
                                    <p><?= e($visibleBody) ?></p>
                                <?php endif; ?>
                                <?= chat_attachment_markup($att) ?>
                                <time><?= e(date('H:i', strtotime((string) $msg['created_at']))) ?></time>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php if (!$isArchived): ?>
                <form class="chat-compose" id="gc-compose" method="post" action="#" enctype="multipart/form-data" onsubmit="return false;">
                    <label class="chat-attach-btn" title="Dosya ekle">
                        <input type="file" name="attachment" id="gc-attach" accept=".pdf,.zip,.rar,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.gif,.webp,.txt" hidden>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                        <span class="sr-only">Dosya ekle</span>
                    </label>
                    <span class="chat-attach-name-preview" id="gc-attach-preview" hidden></span>
                    <textarea name="body" id="gc-body" rows="1" placeholder="Yanıt yazın veya dosya ekleyin…" title="Enter: gönder · Shift+Enter: yeni satır"></textarea>
                    <button type="button" class="btn btn-primary" id="gc-send-btn">Gönder</button>
                </form>
            <?php else: ?>
                <div class="gc-archive-note">Bu görüşme kapatılmış. Ziyaretçi bilgileri ve mesaj geçmişi arşivde saklanıyor.</div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>
