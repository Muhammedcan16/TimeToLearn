<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$allowedRoles = ['support', 'admin'];
$role = trim((string) ($_GET['role'] ?? $_POST['role'] ?? ''));
if (!in_array($role, $allowedRoles, true) || !auth_is($role)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Oturum gerekli.'], JSON_UNESCAPED_UNICODE);
    exit;
}

auth_set_context($role);
$me = auth_user($role);
$meId = (int) ($me['id'] ?? 0);
if ($meId < 1) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Kullanıcı bulunamadı.'], JSON_UNESCAPED_UNICODE);
    exit;
}

guest_chat_touch_presence($meId);

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$action = trim((string) ($_GET['action'] ?? $_POST['action'] ?? ($method === 'POST' ? 'send' : 'poll')));

if ($action === 'heartbeat' && $method === 'POST') {
    echo json_encode(['ok' => true, 'online_count' => count(guest_chat_online_agents())], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'poll' && $method === 'GET') {
    $sessionId = (int) ($_GET['session_id'] ?? 0);
    $afterId = (int) ($_GET['after_id'] ?? 0);
    $payload = guest_chat_agent_poll($sessionId > 0 ? $sessionId : null, $afterId);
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

    $sessionId = (int) ($_POST['session_id'] ?? 0);
    $file = isset($_FILES['attachment']) && is_array($_FILES['attachment']) ? $_FILES['attachment'] : null;
    $res = guest_chat_agent_reply($sessionId, $meId, (string) ($_POST['body'] ?? ''), $file);
    if (!($res['ok'] ?? false)) {
        http_response_code(422);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['ok' => true, 'message' => $res['message'], 'me_id' => $meId], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'close' && $method === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Oturum doğrulaması başarısız.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $sessionId = (int) ($_POST['session_id'] ?? 0);
    $res = guest_chat_close($sessionId);
    if (!($res['ok'] ?? false)) {
        http_response_code(422);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Geçersiz istek.'], JSON_UNESCAPED_UNICODE);
