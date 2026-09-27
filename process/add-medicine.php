<?php
// Manage add-medicine.
require_once __DIR__ . "/access-control.php";
requireRole(["NURSE", "ADMIN", "SUPERADMIN"]);
?>
<?php

include '../config/db.php';
require_once __DIR__ . '/medicine-status.php';

$db = new Database;
$connection = $db->getConnection();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $medicine_name = $_POST['medicineName'];
    $generic_name  = $_POST['genericName'];
    $category      = (int)$_POST['category']; // Convert category ID to integer.
    $status        = $_POST['status'];
    $dosage        = $_POST['dosage'];
    $unit          = $_POST['unit'];
    $quantity      = (int)$_POST['quantity'];
    $reorder_level = (int)$_POST['reorderLevel'];
    $expiration    = $_POST['expirationDate']; 

    $status = medicineStockStatus($quantity, $reorder_level, $expiration, $status);


    $stmt = $connection->prepare("
        INSERT INTO medicines
        (
            medicine_name,
            generic_name,
            category_id,
            status,
            dosage,
            unit,
            stock_units,
            reorder_level,
            expiration_date
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if (!$stmt) {
        die("Prepare failed: " . $connection->error); 
    }

    $stmt->bind_param(
        "ssisssiis",
        $medicine_name,
        $generic_name,
        $category,
        $status,
        $dosage,
        $unit,
        $quantity,
        $reorder_level,
        $expiration
    );

    if ($stmt->execute()) {
        header("Location: ../pages/inventory.php?page=1&success=1");
        exit;
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close(); 
}

$connection->close(); 

?>
