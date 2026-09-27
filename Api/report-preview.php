<?php
// Serve read-only report previews with server-side scope checks.
require_once __DIR__ . '/../process/access-control.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
requireApiRole(['ADMIN', 'SUPERADMIN', 'NURSE', 'BHW']);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../classes/ReportPreview.php';
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') throw new RuntimeException('Only GET is allowed.', 405);
    foreach (['action', 'group', 'destination', 'month', 'purok'] as $key) {
        if (isset($_GET[$key]) && !is_string($_GET[$key])) throw new InvalidArgumentException('Invalid report filter.', 422);
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new Database();
    $report = new ReportPreview($db->getConnection(), (int)$_SESSION['user_id']);
    $action = $_GET['action'] ?? 'options';
    if ($action === 'options') $result = $report->options($_GET['group'] ?? '');
    elseif ($action === 'preview') $result = $report->preview($_GET['group'] ?? '', $_GET['destination'] ?? '', $_GET['month'] ?? '', $_GET['purok'] ?? '');
    else throw new InvalidArgumentException('Unknown report action.', 422);
    echo json_encode(['success' => true] + $result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $error) {
    $code = (int)$error->getCode();
    $safe = in_array($code, [403, 405, 422], true);
    http_response_code($safe ? $code : 503);
    if (!$safe) error_log('Report preview: ' . $error->getMessage());
    echo json_encode(['success' => false, 'message' => $safe ? $error->getMessage() : 'Report data could not be loaded. Blank templates are shown; check database setup.']);
}
