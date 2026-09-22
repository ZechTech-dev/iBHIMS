<?php

include '../../config/db.php';

header('Content-Type: application/json; charset=utf-8');

$db = new Database();
$connection = $db->getConnection();

$category_id = isset($_GET['category_id']) && $_GET['category_id'] !== ''
    ? (int) $_GET['category_id']
    : null;

$query = "
    SELECT
        SUM(
            CASE
                WHEN m.expiration_date < CURDATE()
                THEN 0
                WHEN m.status = 'In Stock'
                THEN 1
                ELSE 0
            END
        ) AS in_stock,

        SUM(
            CASE
                WHEN m.expiration_date < CURDATE()
                THEN 0
                WHEN m.status = 'Low Stock'
                THEN 1
                ELSE 0
            END
        ) AS low_stock,

        SUM(
            CASE
                WHEN m.expiration_date < CURDATE()
                THEN 0
                WHEN m.status = 'Out of Stock'
                THEN 1
                ELSE 0
            END
        ) AS out_of_stock,

        SUM(
            CASE
                WHEN m.expiration_date < CURDATE()
                THEN 1
                WHEN m.status = 'Expired'
                THEN 1
                ELSE 0
            END
        ) AS expired

    FROM medicines m
    WHERE m.status <> 'Inactive'
";

$params = [];
$types = '';

if ($category_id !== null) {
    $query .= " AND m.category_id = ?";
    $params[] = $category_id;
    $types .= 'i';
}

$stmt = $connection->prepare($query);

if (!$stmt) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to prepare stock status query: ' . $connection->error
    ]);
    exit;
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

if (!$stmt->execute()) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to execute stock status query: ' . $stmt->error
    ]);
    exit;
}

$result = $stmt->get_result();
$data_row = $result->fetch_assoc();

$response_data = [
    'In Stock' => (int) ($data_row['in_stock'] ?? 0),
    'Low Stock' => (int) ($data_row['low_stock'] ?? 0),
    'Out of Stock' => (int) ($data_row['out_of_stock'] ?? 0),
    'Expired' => (int) ($data_row['expired'] ?? 0)
];

$total = array_sum($response_data);

echo json_encode([
    'success' => true,
    'data' => $response_data,
    'total' => $total,
    'has_data' => $total > 0
]);