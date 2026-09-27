<?php
// Manage request-api.

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../process/access-control.php';

// if (!isRole('superAdmin') &&
//     !isRole('superadmin') &&
//     !isRole('admin') &&
//     !isRole('nurse') &&
//     !isRole('baranggayCaptain') &&
//     !isRole('BHW')) {
//     http_response_code(401);
//     echo json_encode(['error' => 'Staff login required.']);
//     exit;
// }

$connection = (new Database())->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $result = $connection->query(
        "SELECT r.request_id, r.request_date, r.status,
                r.requester_first_name, r.requester_last_name,
                r.proxy_first_name, r.proxy_last_name,
                n.nature_name, r.id_front_path, r.id_back_path
         FROM document_requests r
         INNER JOIN request_natures n ON n.nature_id = r.nature_id
         WHERE r.status = 'Pending'
         ORDER BY r.request_date DESC"
    );

    if (!$result) {
        http_response_code(500);
        echo json_encode(['error' => 'Unable to load requests.']);
        exit;
    }

    $personal = [];
    $family = [];

    while ($request = $result->fetch_assoc()) {
        $item = [
            'id' => (int) $request['request_id'],
            'requester' => trim($request['requester_first_name'] . ' ' . $request['requester_last_name']),
            'date' => date('m-d-Y', strtotime($request['request_date'])),
            'file' => $request['id_front_path'],
            'backFile' => $request['id_back_path']
        ];

        if ($request['nature_name'] === 'Immediate Family') {
            $item['proxy'] = trim($request['proxy_first_name'] . ' ' . $request['proxy_last_name']);
            $family[] = $item;
        } else {
            $personal[] = $item;
        }
    }

    echo json_encode(['personal' => $personal, 'family' => $family]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestId = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $status = $action === 'approve' ? 'Approved' : ($action === 'reject' ? 'Declined' : '');

    if (!$requestId || $status === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid request action.']);
        exit;
    }

    $processedBy = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

    if ($processedBy === null) {
        $statement = $connection->prepare(
            "UPDATE document_requests
             SET status = ?, processed_by = NULL, processed_date = NOW()
             WHERE request_id = ? AND status = 'Pending'"
        );
        $statement->bind_param('si', $status, $requestId);
    } else {
        $statement = $connection->prepare(
            "UPDATE document_requests
             SET status = ?, processed_by = ?, processed_date = NOW()
             WHERE request_id = ? AND status = 'Pending'"
        );
        $statement->bind_param('sii', $status, $processedBy, $requestId);
    }

    if (!$statement || !$statement->execute()) {
        http_response_code(500);
        echo json_encode(['error' => 'Unable to update request.']);
        exit;
    }

    if ($statement->affected_rows !== 1) {
        http_response_code(404);
        echo json_encode(['error' => 'Request was not found or was already processed.']);
        exit;
    }

    echo json_encode(['success' => true, 'status' => $status]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed.']);
