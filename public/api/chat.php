<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$allowedRoles = ['student', 'teacher', 'admin', 'support'];
$role = trim((string) ($_GET['role'] ?? $_POST['role'] ?? ''));
if (!in_array($role, $allowedRoles, true) || !auth_is($role)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Oturum gerekli.'], JSON_UNESCAPED_UNICODE);
    exit;
}

auth_set_context($role);
$GLOBALS['panelRole'] = $role;

$channel = trim((string) ($_GET['channel'] ?? $_POST['channel'] ?? 'default'));
$section = trim((string) ($_GET['section'] ?? $_POST['section'] ?? 'mesajlar'));
if ($channel === '') {
    $channel = 'default';
}
if ($section === '') {
    $section = 'mesajlar';
}
$GLOBALS['chatChannel'] = $channel;
$GLOBALS['chatSection'] = $section;

$me = auth_user($role);
$meId = (int) ($me['id'] ?? 0);
if ($meId < 1) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Kullanıcı bulunamadı.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$action = trim((string) ($_GET['action'] ?? $_POST['action'] ?? ($method === 'POST' ? 'send' : 'poll')));

if ($action === 'poll' && $method === 'GET') {
    $peerId = (int) ($_GET['peer_id'] ?? 0);
    $afterId = (int) ($_GET['after_id'] ?? 0);
    $payload = support_chat_live_poll($meId, $peerId, $afterId);
    $payload['nav_badges'] = panel_nav_message_badges($role, $meId);
    echo json_encode(['ok' => true, 'me_id' => $meId] + $payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'send' && $method === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Oturum doğrulaması başarısız.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $toId = (int) ($_POST['to_id'] ?? 0);
    $file = isset($_FILES['attachment']) && is_array($_FILES['attachment']) ? $_FILES['attachment'] : null;
    $res = support_chat_send($meId, $toId, (string) ($_POST['body'] ?? ''), $file);
    if (!($res['ok'] ?? false)) {
        http_response_code(422);
        echo json_encode([
            'ok' => false,
            'error' => (string) ($res['error'] ?? 'Gönderilemedi.'),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'message' => $res['message'],
        'me_id' => $meId,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Geçersiz istek.'], JSON_UNESCAPED_UNICODE);
