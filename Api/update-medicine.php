<?php
// Validate and save medicine changes.
require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["NURSE", "BHW", "ADMIN", "SUPERADMIN"]);
?>
<?php
require_once "../config/db.php";
require_once __DIR__ . "/../process/medicine-status.php";
require_once __DIR__ . "/../classes/Notifications.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header("Content-Type: application/json");
$db = new Database();
$connection = $db->getConnection();
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Only POST requests are allowed."]);
    exit();
}
try {
    $connection->set_charset("utf8mb4");
    $connection->begin_transaction();
    $medicine_id = $_POST["medicine_id"] ?? "";
    $medicine_name = trim($_POST["medicineName"] ?? "");
    $generic_name = trim($_POST["genericName"] ?? "");
    $category_id = $_POST["category"] ?? "";
    $status = trim($_POST["status"] ?? "");
    $dosage = trim($_POST["dosage"] ?? "");
    $unit = trim($_POST["unit"] ?? "");
    $quantity = $_POST["quantity"] ?? "";
    $reorder_level = $_POST["reorderLevel"] ?? "";
    $expiration_month = trim($_POST["expirationDate"] ?? ""); // Validation
    if (!ctype_digit((string) $medicine_id) || (int) $medicine_id <= 0) {
        echo json_encode(["success" => false, "message" => "Invalid medicine ID."]);
        exit();
    }
    $medicine_id = (int) $medicine_id; // BHW users can update stock count only. Other medicine details remain protected.
    if (isRole("BHW")) {
        $stockUnits = $_POST["quantity"] ?? "";
        if (
            $stockUnits === "" ||
            !ctype_digit((string) $stockUnits) ||
            (float) $stockUnits > 2147483647
        ) {
            echo json_encode([
                "success" => false,
                "message" => "Stock count must be a whole number of 0 or greater.",
            ]);
            exit();
        }
        $stockUnits = (int) $stockUnits;
        $currentQuery = $connection->prepare(
            "SELECT medicine_name, stock_units, reorder_level, status, manual_expired, expiration_date FROM medicines WHERE medicine_id = ? LIMIT 1 FOR UPDATE",
        );
        if (!$currentQuery) {
            echo json_encode([
                "success" => false,
                "message" => "Unable to update stock level.",
            ]);
            exit();
        }
        $currentQuery->bind_param("i", $medicine_id);
        $currentQuery->execute();
        $currentResult = $currentQuery->get_result();
        $currentMedicine = $currentResult->fetch_assoc();
        $currentQuery->close();
        if (!$currentMedicine) {
            echo json_encode([
                "success" => false,
                "message" => "Medicine not found.",
            ]);
            exit();
        }
        $newStatus = medicineStockStatus(
            $stockUnits,
            (int) $currentMedicine["reorder_level"],
            $currentMedicine["expiration_date"],
            $currentMedicine["status"],
        );
        $stockUpdate = $connection->prepare(
            "UPDATE medicines SET stock_units = ?, status = ?, manual_expired = 0 WHERE medicine_id = ?",
        );
        if (!$stockUpdate) {
            echo json_encode([
                "success" => false,
                "message" => "Unable to update stock level.",
            ]);
            exit();
        }
        $stockUpdate->bind_param("isi", $stockUnits, $newStatus, $medicine_id);
        if (!$stockUpdate->execute()) {
            echo json_encode([
                "success" => false,
                "message" => "Unable to update stock level.",
            ]);
            exit();
        }
        $stockUpdate->close();
        if ($stockUnits !== (int) $currentMedicine['stock_units'] || $newStatus !== $currentMedicine['status']) {
            recordActivityNotification($connection, 'medicine', $medicine_id, $currentMedicine['medicine_name'], 'edited');
        }
        $connection->commit();
        echo json_encode(["success" => true, "message" => "Stock level updated successfully."]);
        exit();
    }
    if ($medicine_name === "" || strlen($medicine_name) > 150) {
        echo json_encode(["success" => false, "message" => "Medicine name is required."]);
        exit();
    }
    if ($generic_name === "" || strlen($generic_name) > 150) {
        echo json_encode(["success" => false, "message" => "Generic name is required."]);
        exit();
    }
    if (!ctype_digit((string) $category_id) || (int) $category_id <= 0) {
        echo json_encode(["success" => false, "message" => "Please select a valid category."]);
        exit();
    }
    $category_id = (int) $category_id;
    $allowed_statuses = ["In Stock", "Low Stock", "Out of Stock", "Expired", "Inactive"];
    if (!in_array($status, $allowed_statuses, true)) {
        echo json_encode(["success" => false, "message" => "Please select a valid medicine status."]);
        exit();
    }
    if ($dosage === "" || strlen($dosage) > 100) {
        echo json_encode(["success" => false, "message" => "Dosage is required."]);
        exit();
    }
    if ($unit === "" || strlen($unit) > 50) {
        echo json_encode(["success" => false, "message" => "Unit is required."]);
        exit();
    }
    if (!ctype_digit((string) $quantity) || (float) $quantity > 2147483647) {
        echo json_encode(["success" => false, "message" => "Quantity must be 0 or greater."]);
        exit();
    }
    $quantity = (int) $quantity;
    if (!ctype_digit((string) $reorder_level) || (float) $reorder_level > 2147483646) {
        echo json_encode(["success" => false, "message" => "Reorder level must be 0 or greater."]);
        exit();
    }
    $reorder_level = (int) $reorder_level;
    if (!preg_match('/^(19\d{2}|[2-9]\d{3})-(0[1-9]|1[0-2])$/', $expiration_month)) {
        echo json_encode(["success" => false, "message" => "Choose a valid expiration month."]);
        exit();
    }
    $expiration_date = $expiration_month . "-01";
    $check_medicine = $connection->prepare(
        "SELECT * FROM medicines WHERE medicine_id = ? LIMIT 1 FOR UPDATE",
    );
    if (!$check_medicine) {
        echo json_encode(["success" => false, "message" => "Unable to prepare medicine check."]);
        exit();
    }
    $check_medicine->bind_param("i", $medicine_id);
    $check_medicine->execute();
    $medicine_result = $check_medicine->get_result();
    $medicine_exists = $medicine_result->fetch_assoc();
    $check_medicine->close();
    if (!$medicine_exists) {
        echo json_encode(["success" => false, "message" => "Medicine record not found."]);
        exit();
    }
    $check_category = $connection->prepare(
        "SELECT category_id FROM medicine_categories WHERE category_id = ? LIMIT 1",
    );
    if (!$check_category) {
        echo json_encode(["success" => false, "message" => "Unable to prepare category check."]);
        exit();
    }
    $check_category->bind_param("i", $category_id);
    $check_category->execute();
    $category_result = $check_category->get_result();
    $category_exists = $category_result->fetch_assoc();
    $check_category->close();
    if (!$category_exists) {
        echo json_encode([
            "success" => false,
            "message" => "Selected medicine category does not exist.",
        ]);
        exit();
    } // Update medicine
    // The last edited control decides whether quantity or the dropdown drives the update.
    $source = $_POST['status_source'] ?? ($status !== $medicine_exists['status'] ? 'manual' : 'unchanged');
    $stockChanged = ($_POST['stock_changed'] ?? '0') === '1';
    if (!in_array($source, ['manual', 'attributes', 'unchanged'], true)) {
        throw new InvalidArgumentException('Invalid status update source.');
    }

    // Edit Medicine: Expired always stores the current month and year.
    if ($source === 'manual' && $status === 'Expired') {
        $currentMonth = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
        $expiration_month = $currentMonth->format('Y-m');
        $expiration_date = $expiration_month . '-01';
    }

    $attributesChanged = $quantity !== (int) $medicine_exists['stock_units']
        || $reorder_level !== (int) $medicine_exists['reorder_level']
        || $expiration_month !== medicineExpirationMonth($medicine_exists['expiration_date']);
    $manualExpired = $source === 'manual' ? $status === 'Expired'
        : (!$attributesChanged && $source !== 'attributes' && (bool) $medicine_exists['manual_expired']);
    if ($source === 'manual') {
        $quantity = medicineStockForManualStatus($status, $quantity, $reorder_level, $stockChanged);
    }
    // Expiration date debugged
    $status = medicineStockStatus($quantity, $reorder_level, $expiration_date, $status, $manualExpired);
    $manualExpired = (int) $manualExpired;
    $query = '
        UPDATE medicines
        SET
            medicine_name = ?,
            generic_name = ?,
            category_id = ?,
            status = ?,
            dosage = ?,
            unit = ?,
            stock_units = ?,
            reorder_level = ?,
            expiration_date = ?,
            manual_expired = ?,
            updated_at = CURRENT_TIMESTAMP
        WHERE medicine_id = ?
    ';
    $stmt = $connection->prepare($query);
    if (!$stmt) {
        echo json_encode(["success" => false, "message" => "Unable to prepare the medicine update."]);
        exit();
    }
    $stmt->bind_param(
        "ssisssiisii",
        $medicine_name,
        $generic_name,
        $category_id,
        $status,
        $dosage,
        $unit,
        $quantity,
        $reorder_level,
        $expiration_date,
        $manualExpired,
        $medicine_id,
    );
    if (!$stmt->execute()) {
        echo json_encode([
            "success" => false,
            "message" => "Unable to update the medicine. Please retry.",
        ]);
        $stmt->close();
        exit();
    }
    $affected_rows = $stmt->affected_rows;
    $stmt->close();
    $savedFields = [
        'medicine_name' => $medicine_name, 'generic_name' => $generic_name,
        'category_id' => $category_id, 'status' => $status, 'dosage' => $dosage,
        'unit' => $unit, 'stock_units' => $quantity, 'reorder_level' => $reorder_level,
        'expiration_date' => $expiration_date, 'manual_expired' => $manualExpired,
    ];
    if (array_intersect_key($medicine_exists, $savedFields) != $savedFields) {
        recordActivityNotification($connection, 'medicine', $medicine_id, $medicine_name, 'edited');
    }
    $connection->commit();
    echo json_encode([
        "success" => true,
        "message" =>
            $affected_rows > 0
                ? "Medicine updated successfully."
                : "Medicine information is already up to date.",
    ]);
    exit();
} catch (Throwable $error) {
    $connection->rollback();
    error_log('Update medicine: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to update the medicine. Please retry.']);
}

