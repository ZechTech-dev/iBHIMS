<?php
// Load the selected medicine for editing.
require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["NURSE", "BHW", "ADMIN", "SUPERADMIN"]);
?>
<?php

require_once '../config/db.php';

header('Content-Type: application/json');

$db = new Database();
$connection = $db->getConnection();

$medicine_id = $_GET['medicine_id'] ?? '';

if (
    !ctype_digit((string)$medicine_id) ||
    (int)$medicine_id <= 0
) {

    echo json_encode([
        'success' => false,
        'message' => 'Invalid medicine ID.'
    ]);

    exit;

}

$medicine_id = (int)$medicine_id;

// Get medicine

$query = "
    SELECT

        m.medicine_id,
        m.medicine_name,
        m.generic_name,
        m.category_id,
        c.category_name,
        m.status,
        m.dosage,
        m.unit,
        m.stock_units,
        m.reorder_level,
        m.expiration_date

    FROM medicines m
    LEFT JOIN medicine_categories c ON c.category_id = m.category_id

    WHERE m.medicine_id = ?
";

$stmt = $connection->prepare($query);

if (!$stmt) {

    echo json_encode([
        'success' => false,
        'message' => 'Unable to prepare medicine query.'
    ]);

    exit;

}

$stmt->bind_param(
    'i',
    $medicine_id
);

if (!$stmt->execute()) {

    echo json_encode([
        'success' => false,
        'message' => 'Unable to retrieve medicine.'
    ]);

    exit;

}

$result = $stmt->get_result();

$medicine = $result->fetch_assoc();

$stmt->close();


if (!$medicine) {

    echo json_encode([
        'success' => false,
        'message' => 'Medicine record not found.'
    ]);

    exit;

}

echo json_encode([
    'success' => true,
    'medicine' => $medicine
]);

exit;
