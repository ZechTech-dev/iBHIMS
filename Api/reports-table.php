<?php
require_once __DIR__ . '/../classes/medicine-status.php';
require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["NURSE", "BHW", "ADMIN", "SUPERADMIN"]);
?>
<?php

include '../config/db.php';

header('Content-Type: application/json');

$db = new Database();
$connection = $db->getConnection();
syncMedicineStatuses($connection);

// Low and expired medicines

$query = "SELECT
            m.medicine_name AS medicine,
            c.category_name AS category,
            m.stock_units AS stock,
            m.reorder_level AS reorder_level,
            m.expiration_date AS expiration,
            m.status AS status

        FROM medicines m

        INNER JOIN medicine_categories c
            ON c.category_id = m.category_id

        WHERE m.status IN ('Low Stock', 'Out of Stock', 'Expired')

        ORDER BY
            CASE
                WHEN m.status = 'Expired' THEN 1
                WHEN m.status = 'Low Stock' THEN 2
                ELSE 3
            END,
            m.medicine_name ASC";

$stmt = $connection->prepare($query);

if (!$stmt) {

    echo json_encode([
        'success' => false,
        'message' => 'SQL Error: ' . $connection->error
    ]);

    exit;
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
    'data' => $records
]);

?>