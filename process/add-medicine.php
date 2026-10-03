<?php

require_once __DIR__ . "/access-control.php";
requireRole(["NURSE", "ADMIN", "SUPERADMIN"]);
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/medicine-status.php";
require_once __DIR__ . "/../classes/Notifications.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    http_response_code(405);
    exit("Method not allowed.");
}

function addMedicineFailure(string $message): void
{
    $_SESSION["flash_toast"] = ["message" => $message, "type" => "error"];
    header("Location: ../pages/inventory.php?page=1");
    exit();
}

$medicineName = trim($_POST["medicineName"] ?? "");
$genericName = trim($_POST["genericName"] ?? "");
$categoryId = trim((string) ($_POST["category"] ?? ""));
$status = trim($_POST["status"] ?? "");
$dosage = trim($_POST["dosage"] ?? "");
$unit = trim($_POST["unit"] ?? "");
$quantityText = trim((string) ($_POST["quantity"] ?? ""));
$reorderText = trim((string) ($_POST["reorderLevel"] ?? ""));
$expirationMonth = trim($_POST["expirationDate"] ?? "");
$allowedStatuses = ["In Stock", "Low Stock", "Out of Stock", "Expired", "Inactive"];

if (
    $medicineName === "" ||
    strlen($medicineName) > 150 ||
    $genericName === "" ||
    strlen($genericName) > 150
) {
    addMedicineFailure("Enter a medicine and generic name up to 150 characters.");
}
if (!ctype_digit($categoryId) || (int) $categoryId < 1) {
    addMedicineFailure("Choose a valid category.");
}
if (!in_array($status, $allowedStatuses, true)) {
    addMedicineFailure("Choose a valid stock status.");
}
if ($dosage === "" || strlen($dosage) > 100 || $unit === "" || strlen($unit) > 50) {
    addMedicineFailure("Enter a valid dosage and unit.");
}
if (
    !ctype_digit($quantityText) ||
    !ctype_digit($reorderText) ||
    (float) $quantityText > 2147483647 ||
    (float) $reorderText > 2147483646
) {
    addMedicineFailure("Stock and reorder level must be whole numbers of 0 or greater.");
}
if (!preg_match('/^(19\d{2}|[2-9]\d{3})-(0[1-9]|1[0-2])$/', $expirationMonth)) {
    addMedicineFailure("Choose a valid expiration month.");
}

$categoryId = (int) $categoryId;
$quantity = (int) $quantityText;
$reorderLevel = (int) $reorderText;
$expirationDate = $expirationMonth . "-01";
$manualExpired = (int) (($_POST['status_source'] ?? '') === 'manual' && $status === 'Expired');
$stockChanged = ($_POST['stock_changed'] ?? '0') === '1';
if (($_POST['status_source'] ?? '') === 'manual') {
    $quantity = medicineStockForManualStatus($status, $quantity, $reorderLevel, $stockChanged);
}
$status = medicineStockStatus($quantity, $reorderLevel, $expirationDate, $status, (bool) $manualExpired);

try {
    $connection = (new Database())->getConnection();
    $connection->set_charset("utf8mb4");
    $categoryCheck = $connection->prepare(
        "SELECT category_id FROM medicine_categories WHERE category_id = ? LIMIT 1",
    );
    $categoryCheck->bind_param("i", $categoryId);
    $categoryCheck->execute();
    $validCategory = $categoryCheck->get_result()->num_rows === 1;
    $categoryCheck->close();
    if (!$validCategory) {
        addMedicineFailure("The selected category no longer exists. Refresh and try again.");
    }

    $connection->begin_transaction();
    $statement = $connection->prepare(
        'INSERT INTO medicines (medicine_name, generic_name, category_id, status, dosage, unit, stock_units, reorder_level, expiration_date, manual_expired)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    );
    $statement->bind_param(
        "ssisssiisi",
        $medicineName,
        $genericName,
        $categoryId,
        $status,
        $dosage,
        $unit,
        $quantity,
        $reorderLevel,
        $expirationDate,
        $manualExpired,
    );
    $statement->execute();
    $medicineId = (int) $connection->insert_id;
    $statement->close();
    recordActivityNotification($connection, 'medicine', $medicineId, $medicineName, 'added');
    $connection->commit();

    $_SESSION["flash_toast"] = ["message" => "Medicine added successfully.", "type" => "success"];
    header("Location: ../pages/inventory.php?page=1");
    exit();
} catch (Throwable $error) {
    if (isset($connection)) $connection->rollback();
    error_log("Add medicine: " . $error->getMessage());
    addMedicineFailure("Unable to add the medicine. Check the details and try again.");
}
