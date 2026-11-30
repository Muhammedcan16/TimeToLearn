<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$action = trim((string) ($_GET['action'] ?? $_POST['action'] ?? ($method === 'GET' ? 'status' : '')));

if ($action === 'status' && $method === 'GET') {
    echo json_encode(guest_chat_status_payload(), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'start' && $method === 'POST') {
    if (!security_rate_limit('guest-chat:start', 10, 600)) {
        http_response_code(429);
        echo json_encode(['ok' => false, 'error' => 'Çok fazla deneme. Lütfen biraz sonra tekrar deneyin.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Oturum doğrulaması başarısız. Sayfayı yenileyin.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $res = guest_chat_start(
        (string) ($_POST['name'] ?? ''),
        (string) ($_POST['phone'] ?? '')
    );
    if (!($res['ok'] ?? false)) {
        http_response_code(422);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $token = (string) ($res['session']['token'] ?? '');
    $poll = guest_chat_visitor_poll($token, 0);
    echo json_encode([
        'ok' => true,
        'session' => $res['session'],
        'mode' => $res['mode'] ?? 'live',
        'faqs' => $res['faqs'] ?? ($poll['faqs'] ?? []),
        'messages' => $poll['messages'] ?? [],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'poll' && $method === 'GET') {
    $token = trim((string) ($_GET['token'] ?? ''));
    $afterId = (int) ($_GET['after_id'] ?? 0);
    $res = guest_chat_visitor_poll($token, $afterId);
    if (!($res['ok'] ?? false)) {
        http_response_code(404);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'send' && $method === 'POST') {
    if (!security_rate_limit('guest-chat:send', 60, 300)) {
        http_response_code(429);
        echo json_encode(['ok' => false, 'error' => 'Çok fazla mesaj. Lütfen biraz bekleyin.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Oturum doğrulaması başarısız.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $token = trim((string) ($_POST['token'] ?? ''));
    $faqId = isset($_POST['faq_id']) ? trim((string) $_POST['faq_id']) : null;
    $file = isset($_FILES['attachment']) && is_array($_FILES['attachment']) ? $_FILES['attachment'] : null;
    $res = guest_chat_visitor_send($token, (string) ($_POST['body'] ?? ''), $faqId, $file);
    if (!($res['ok'] ?? false)) {
        http_response_code(422);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'close' && $method === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Oturum doğrulaması başarısız.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $token = trim((string) ($_POST['token'] ?? ''));
    $res = guest_chat_visitor_close($token);
    if (!($res['ok'] ?? false)) {
        http_response_code(422);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Geçersiz istek.'], JSON_UNESCAPED_UNICODE);
