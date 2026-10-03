<?php
require_once __DIR__ . '/../process/access-control.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'redirect' => '/iBHIMS/auth/login.php?expired=1']);
    exit();
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'POST'], true)) { http_response_code(405); exit(); }
if ($method === 'POST') {
    if (!isSameOriginMutation()) { http_response_code(403); exit(); }
    $_SESSION['last_activity'] = time();
}
echo json_encode(['success' => true, 'remaining' => max(0, SESSION_IDLE_SECONDS - (time() - $_SESSION['last_activity']))]);
