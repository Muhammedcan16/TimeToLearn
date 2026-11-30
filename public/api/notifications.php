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
$me = auth_user($role);
$meId = (int) ($me['id'] ?? 0);
if ($meId < 1) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Kullanıcı bulunamadı.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$action = trim((string) ($_GET['action'] ?? $_POST['action'] ?? ($method === 'POST' ? 'mark_read' : 'poll')));

if ($action === 'poll' && $method === 'GET') {
    $afterId = (int) ($_GET['after_id'] ?? 0);
    if ($role === 'student') {
        deadline_reminders_process_user($meId);
    }
    $payload = notifications_poll($meId, $afterId);
    // İlk açılışta after_id=0: son bildirimleri getir (DESC list)
    if ($afterId < 1) {
        $payload['items'] = notifications_list($meId, 30, 0);
        $latest = 0;
        foreach ($payload['items'] as $item) {
            $latest = max($latest, (int) $item['id']);
        }
        $payload['latest_id'] = $latest;
    }
    $payload['nav_badges'] = panel_nav_message_badges($role, $meId);
    $payload['nav_deadlines'] = $role === 'student'
        ? student_deadline_nav_urgency($meId)
        : ['odevler' => 'none', 'sinavlar' => 'none'];
    echo json_encode($payload + ['me_id' => $meId], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'mark_read' && $method === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Oturum doğrulaması başarısız.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $id = (int) ($_POST['id'] ?? 0);
    notifications_mark_read($meId, $id);
    echo json_encode([
        'ok' => true,
        'unread' => notifications_unread_count($meId),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'mark_all' && $method === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Oturum doğrulaması başarısız.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    notifications_mark_all_read($meId);
    echo json_encode([
        'ok' => true,
        'unread' => 0,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Geçersiz istek.'], JSON_UNESCAPED_UNICODE);
