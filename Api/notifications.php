<?php
// Manage notifications.
require_once __DIR__ . "/../process/medicine-status.php";
require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["NURSE", "BHW", "ADMIN", "SUPERADMIN"]);
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../classes/Notifications.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $database = new Database();
    $connection = $database->getConnection();
    $connection->set_charset("utf8mb4");
    syncMedicineStatuses($connection);
    $notifications = followUpNotifications($connection);
    $lowStockSql = "SELECT medicine_id, medicine_name, stock_units, reorder_level
                    FROM medicines
                    WHERE status <> 'Inactive'
                      AND status <> 'Expired'
                      AND (expiration_date IS NULL OR LAST_DAY(expiration_date) >= CURDATE())
                      AND stock_units > 0 AND stock_units <= reorder_level
                    ORDER BY stock_units ASC, medicine_name ASC";
    $lowStockResult = $connection->query($lowStockSql);
    if (!$lowStockResult) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Unable to load inventory notifications."]);
        exit();
    }
    while ($medicine = $lowStockResult->fetch_assoc()) {
        $notifications[] = [
            "id" => "low-stock-" . (int) $medicine["medicine_id"],
            "medicine_id" => (int) $medicine["medicine_id"],
            "type" => "low-stock",
            "title" => "Low stock: " . $medicine["medicine_name"],
            "message" =>
                $medicine["stock_units"] .
                " units remaining (reorder at " .
                $medicine["reorder_level"] .
                ").",
            "href" => "/iBHIMS/pages/inventory.php?medicine_id=" . (int) $medicine["medicine_id"],
        ];
    }
    $expiringSql = medicineExpiringSoonSql();
    $expiringResult = $connection->query($expiringSql);
    if (!$expiringResult) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Unable to load expiry notifications."]);
        exit();
    }
    while ($medicine = $expiringResult->fetch_assoc()) {
        $months = (int) $medicine["months_left"];
        $notifications[] = [
            "id" => "expiring-" . (int) $medicine["medicine_id"],
            "medicine_id" => (int) $medicine["medicine_id"],
            "type" => "expiring",
            "title" => "Medicine expiring soon: " . $medicine["medicine_name"],
            "message" => $months === 0 ? "Expires this month." : "Expires next month.",
            "href" => "/iBHIMS/pages/inventory.php?medicine_id=" . (int) $medicine["medicine_id"],
        ];
    }
    $notifications = array_merge($notifications, recentActivityNotifications($connection));
    echo json_encode(["success" => true, "notifications" => $notifications], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $error) {
    error_log("Notifications: " . $error->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Unable to load notifications. Please try again."]);
}
