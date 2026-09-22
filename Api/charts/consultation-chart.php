<?php

include '../../config/db.php';

header('Content-Type: application/json');

$db = new Database();
$connection = $db->getConnection();

$filter = $_GET['filter'] ?? 'Week';

$start_date = '';
$end_date = '';

// Report filter

if ($filter === 'Week') {

    $start_date = date(
        'Y-m-d',
        strtotime('monday this week')
    );

    $end_date = date(
        'Y-m-d',
        strtotime('monday next week')
    );

    $query = "SELECT
                DATE(consultation_date) AS consultation_period,
                COUNT(*) AS total
            FROM consultations
            WHERE consultation_date >= ?
            AND consultation_date < ?
            GROUP BY DATE(consultation_date)
            ORDER BY DATE(consultation_date) ASC";
}


elseif ($filter === 'Month') {

    $start_date = date('Y-m-01');

    $end_date = date(
        'Y-m-01',
        strtotime('first day of next month')
    );

    $query = "SELECT
                DATE(consultation_date) AS consultation_period,
                COUNT(*) AS total
            FROM consultations
            WHERE consultation_date >= ?
            AND consultation_date < ?
            GROUP BY DATE(consultation_date)
            ORDER BY DATE(consultation_date) ASC";
}


elseif ($filter === 'Year') {

    $start_date = date('Y-01-01');

    $end_date = date(
        'Y-01-01',
        strtotime('first day of next year')
    );

    $query = "SELECT
                DATE_FORMAT(consultation_date, '%Y-%m') AS consultation_period,
                COUNT(*) AS total
            FROM consultations
            WHERE consultation_date >= ?
            AND consultation_date < ?
            GROUP BY DATE_FORMAT(consultation_date, '%Y-%m')
            ORDER BY DATE_FORMAT(consultation_date, '%Y-%m') ASC";
}


elseif ($filter === 'All Time') {

    $start_date = '';
    $end_date = '';

    $query = "SELECT
                DATE_FORMAT(consultation_date, '%Y-%m') AS consultation_period,
                COUNT(*) AS total
            FROM consultations
            GROUP BY DATE_FORMAT(consultation_date, '%Y-%m')
            ORDER BY DATE_FORMAT(consultation_date, '%Y-%m') ASC";
}


elseif ($filter === 'Custom') {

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

    $query = "SELECT
                DATE(consultation_date) AS consultation_period,
                COUNT(*) AS total
            FROM consultations
            WHERE consultation_date >= ?
            AND consultation_date < ?
            GROUP BY DATE(consultation_date)
            ORDER BY DATE(consultation_date) ASC";
}


else {

    echo json_encode([
        'success' => false,
        'message' => 'Invalid report filter.'
    ]);

    exit;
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

// Response

echo json_encode([

    'success' => true,

    'filter' => $filter,

    'start_date' => $start_date,

    'end_date' => $end_date,

    'data' => $records

]);

?>