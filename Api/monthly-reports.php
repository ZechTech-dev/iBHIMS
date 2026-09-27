<?php
// Protect every report request and return clear JSON messages.
require_once __DIR__ . '/../process/access-control.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
requireApiRole(['ADMIN', 'SUPERADMIN', 'NURSE', 'BHW']);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../classes/MonthlyReport.php';
date_default_timezone_set('Asia/Manila');

try {
    $method = $_SERVER['REQUEST_METHOD'];
    if (!in_array($method, ['GET', 'POST'], true)) throw new RuntimeException('Only GET and POST requests are allowed.', 405);
    $db = new Database();
    $reports = new MonthlyReport($db->getConnection(), (int)$_SESSION['user_id']);
    if (!$reports->isReady()) throw new RuntimeException('Monthly reporting is not set up yet. Ask your administrator to install the included monthly reports migration.', 503);
    if (empty($_SESSION['report_token'])) $_SESSION['report_token'] = bin2hex(random_bytes(32));
    $result = [];
    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'options';
        if ($action === 'options') {
            $result = ['puroks' => $reports->getPuroks(), 'bhws' => $reports->getBhws(), 'can_manage' => $reports->canManage(), 'indicators' => reportIndicators(), 'programs' => reportPrograms(), 'token' => $_SESSION['report_token']];
        } elseif ($action === 'view') {
            $month = $_GET['month'] ?? '';
            if (($_GET['destination'] ?? '') === 'munoz') {
                $result = ['destination' => 'munoz', 'report' => $reports->getSummary($month)];
            } elseif (($_GET['destination'] ?? '') === 'barangay') {
                $id = filter_var($_GET['purok_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if (!$id) throw new InvalidArgumentException('Choose a valid purok.', 422);
                $result = ['destination' => 'barangay', 'report' => $reports->getReport($id, $month)];
            } else throw new InvalidArgumentException('Choose Barangay or Muñoz.', 422);
        } else throw new InvalidArgumentException('Unknown report action.', 422);
    } else {
        // Require a session token for every change.
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) throw new InvalidArgumentException('Invalid report data.', 422);
        if (!is_string($input['token'] ?? null) || !hash_equals($_SESSION['report_token'], $input['token'])) throw new RuntimeException('Your form expired. Refresh the page and try again.', 403);
        $id = filter_var($input['purok_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($id === false) throw new InvalidArgumentException('Choose a valid purok.', 422);
        if (($input['action'] ?? '') === 'save') {
            $revision = filter_var($input['revision'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($revision === false) throw new InvalidArgumentException('Reload the report before saving.', 422);
            $result = ['destination' => 'barangay', 'report' => $reports->saveReport($id, $input['month'] ?? '', $revision, $input['values'] ?? null, $input['details'] ?? null), 'message' => 'Monthly report saved.'];
        } elseif (($input['action'] ?? '') === 'purok') {
            $bhwId = filter_var($input['bhw_user_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($bhwId === false || !is_string($input['purok_name'] ?? null)) throw new InvalidArgumentException('Enter valid assignment details.', 422);
            $reports->savePurok($id, $input['purok_name'], $bhwId);
            $result = ['message' => 'Purok assignment saved.'];
        } else throw new InvalidArgumentException('Unknown report action.', 422);
    }
    echo json_encode(['success' => true] + $result, JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    $code = (int)$error->getCode();
    $safe = in_array($code, [403, 404, 405, 409, 422, 503], true);
    http_response_code($safe ? $code : 500);
    if (!$safe) error_log('Monthly report error: ' . $error->getMessage());
    $message = $safe ? $error->getMessage() : 'Unable to process the report. Check the database setup and try again.';
    if ($code === 1062) { http_response_code(409); $message = 'That purok name already exists. Select it to update its assignment.'; }
    echo json_encode(['success' => false, 'message' => $message]);
}
