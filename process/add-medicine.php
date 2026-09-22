<?php

include '../config/db.php';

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
    $expiration    = $_POST['expirationDate']; // HTML date is already YYYY-MM-DD.
    $supplier      = $_POST['supplier'];

    $batch_number = "BATCH-" . time() . "-" . mt_rand(1000, 9999); // Generate unique batch number.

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
            expiration_date,
            batch_number,
            supplier
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if (!$stmt) {
        die("Prepare failed: " . $connection->error); // Show SQL preparation errors.
    }

    $stmt->bind_param(
        "ssisssiisss",
        $medicine_name,
        $generic_name,
        $category,
        $status,
        $dosage,
        $unit,
        $quantity,
        $reorder_level,
        $expiration,
        $batch_number,
        $supplier
    );

    if ($stmt->execute()) {
        header("Location: ../pages/inventory.php?page=1&success=1");
        exit;
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close(); // Close the prepared statement.
}

$connection->close(); // Close the database connection.

?>