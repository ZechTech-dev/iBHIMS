<?php

include '../../config/db.php';

header('Content-Type: application/json');

$db = new Database();
$connection = $db->getConnection();

$filter = $_GET['filter'] ?? 'Week';

$start_date = '';
$end_date = '';

// Set dates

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

// Common diagnoses

if ($filter === 'All Time') {

    $query = "SELECT
                diagnosis,
                COUNT(*) AS total
            FROM consultations
            GROUP BY diagnosis
            ORDER BY total DESC, diagnosis ASC";

} else {

    $query = "SELECT
                diagnosis,
                COUNT(*) AS total
            FROM consultations
            WHERE consultation_date >= ?
            AND consultation_date < ?
            GROUP BY diagnosis
            ORDER BY total DESC, diagnosis ASC";
}

$stmt = $connection->prepare($query);

if (!$stmt) {

    echo json_encode([
        'success' => false,
        'message' => 'SQL Error: ' . $connection->error
    ]);

    exit;
}

if ($filter !== 'All Time') {

    $stmt->bind_param(
        "ss",
        $start_date,
        $end_date
    );
}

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