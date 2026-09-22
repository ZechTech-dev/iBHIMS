<?php

include '../../config/db.php';

header('Content-Type: application/json');

$db = new Database();
$connection = $db->getConnection();

$filter = $_GET['filter'] ?? 'Week';
$category_id = isset($_GET['category_id']) && $_GET['category_id'] !== ''
    ? (int) $_GET['category_id']
    : 0;

$start_date = '';
$end_date = '';

if ($filter === 'Week') {

    $start_date = date('Y-m-d', strtotime('monday this week'));
    $end_date = date('Y-m-d', strtotime('monday next week'));

} elseif ($filter === 'Month') {

    $start_date = date('Y-m-01');
    $end_date = date('Y-m-01', strtotime('first day of next month'));

} elseif ($filter === 'Year') {

    $start_date = date('Y-01-01');
    $end_date = date('Y-01-01', strtotime('first day of next year'));

} elseif ($filter === 'All Time') {

    $start_date = '';
    $end_date = '';

} elseif ($filter === 'Custom') {

    $start_date = $_GET['start_date'] ?? '';
    $custom_end_date = $_GET['end_date'] ?? '';

    if (empty($start_date) || empty($custom_end_date)) {

        echo json_encode([
            'success' => false,
            'message' => 'Start date and end date are required for Custom Range.'
        ]);

        exit;
    }

    $end_date = date(
        'Y-m-d',
        strtotime($custom_end_date . ' +1 day')
    );

} else {

    echo json_encode([
        'success' => false,
        'message' => 'Invalid report filter.'
    ]);

    exit;
}

// Inventory by category
$query = "SELECT
            mc.category_id,
            mc.category_name AS category,
            COALESCE(SUM(
                CASE
                    WHEN m.medicine_id IS NOT NULL
                    THEN m.stock_units
                    ELSE 0
                END
            ), 0) AS total
        FROM medicine_categories mc

        LEFT JOIN medicines m
            ON m.category_id = mc.category_id
            AND m.status != 'Inactive'

        WHERE (? = 0 OR mc.category_id = ?)

        GROUP BY mc.category_id, mc.category_name

        ORDER BY mc.category_name ASC";

$stmt = $connection->prepare($query);

if (!$stmt) {

    echo json_encode([
        'success' => false,
        'message' => 'SQL Error: ' . $connection->error
    ]);

    exit;
}

$stmt->bind_param(
    "ii",
    $category_id,
    $category_id
);

if (!$stmt->execute()) {

    echo json_encode([
        'success' => false,
        'message' => 'Execution Error: ' . $stmt->error
    ]);

    exit;
}

$result = $stmt->get_result();

$records = $result->fetch_all(MYSQLI_ASSOC);

echo json_encode([

    'success' => true,

    'filter' => $filter,

    'start_date' => $start_date,

    'end_date' => $end_date,

    'data' => $records

]);

?>