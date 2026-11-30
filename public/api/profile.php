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

if ($method === 'GET') {
    $row = auth_find_by_id($meId);
    if ($row === null || (string) ($row['role'] ?? '') !== $role) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Profil bulunamadı.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'user' => [
            'id' => (int) $row['id'],
            'name' => (string) ($row['name'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'role' => (string) ($row['role'] ?? $role),
        ],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Güvenlik doğrulaması başarısız.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$result = auth_update_own_profile(
    $meId,
    $role,
    (string) ($_POST['name'] ?? ''),
    (string) ($_POST['email'] ?? ''),
    (string) ($_POST['phone'] ?? ''),
    (string) ($_POST['current_password'] ?? ''),
    (string) ($_POST['new_password'] ?? '')
);

if (!($result['ok'] ?? false)) {
    http_response_code(422);
    echo json_encode([
        'ok' => false,
        'error' => (string) ($result['error'] ?? 'Kaydedilemedi.'),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'ok' => true,
    'user' => $result['user'] ?? null,
], JSON_UNESCAPED_UNICODE);
