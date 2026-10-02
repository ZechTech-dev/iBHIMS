<?php
require_once __DIR__ . '/../classes/medicine-status.php';
require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["NURSE", "BHW", "ADMIN", "SUPERADMIN"]);
?>
<?php

require_once '../config/db.php';
header('Content-Type: application/json; charset=utf-8');

$db = new Database();
$connection = $db->getConnection();
syncMedicineStatuses($connection);

$filter = $_GET['filter'] ?? 'Week';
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
} elseif ($filter === 'Custom') {
    $start_date = $_GET['start_date'] ?? '';
    $end_date = $_GET['end_date'] ?? '';
    if ($start_date !== '' && $end_date !== '') {
        $end_date = date('Y-m-d', strtotime($end_date . ' +1 day'));
    }
}

$params = [];
$types = '';
$where = '';
if ($start_date !== '' && $end_date !== '') {
    $where = ' WHERE consultation_date >= ? AND consultation_date < ? ';
    $params = [$start_date, $end_date];
    $types = 'ss';
}

function rows(mysqli $connection, string $sql, string $types = '', array $params = []): array {
    $stmt = $connection->prepare($sql);
    if (!$stmt) return [];
    if ($types !== '') $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) { $stmt->close(); return []; }
    $result = $stmt->get_result();
    $data = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $data;
}

$consultations = rows($connection,
    'SELECT DATE(consultation_date) AS period, COUNT(*) AS total FROM consultations' . $where . ' GROUP BY DATE(consultation_date) ORDER BY DATE(consultation_date) ASC',
    $types, $params
);

$diagnoses = rows($connection,
    'SELECT ct.type_name AS diagnosis, COUNT(*) AS total FROM consultations c JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id' . str_replace(' WHERE consultation_date', ' WHERE c.consultation_date', $where) . ' GROUP BY ct.type_name ORDER BY total DESC, diagnosis ASC',
    $types, $params
);

$categories = rows($connection,
    'SELECT c.category_name AS category, COUNT(m.medicine_id) AS medicine_count, COALESCE(SUM(m.stock_units), 0) AS total_stock FROM medicine_categories c LEFT JOIN medicines m ON m.category_id = c.category_id GROUP BY c.category_id, c.category_name ORDER BY c.category_name ASC'
);

$statuses = rows($connection,
    "SELECT status, COUNT(*) AS total FROM medicines GROUP BY status ORDER BY FIELD(status, 'In Stock', 'Low Stock', 'Out of Stock', 'Expired', 'Inactive')"
);

echo json_encode([
    'success' => true,
    'filter' => $filter,
    'consultations' => $consultations,
    'diagnoses' => $diagnoses,
    'categories' => $categories,
    'statuses' => $statuses
]);
