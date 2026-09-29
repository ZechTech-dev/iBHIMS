<?php
// Manage notifications.
require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["NURSE", "BHW", "ADMIN", "SUPERADMIN"]);
?>
<?php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/../config/db.php";
$database = new Database();
$connection = $database->getConnection();
$notifications = [];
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
        "type" => "low-stock",
        "title" => "Low stock: " . $medicine["medicine_name"],
        "message" =>
            $medicine["stock_units"] .
            " units remaining (reorder at " .
            $medicine["reorder_level"] .
            ").",
        "href" => "/iBHIMS/pages/inventory.php",
    ];
}
$expiringSql = "SELECT medicine_name, expiration_date, DATEDIFF(LAST_DAY(expiration_date), CURDATE()) AS days_left
                FROM medicines
                WHERE status NOT IN ('Inactive', 'Expired')
                  AND LAST_DAY(expiration_date) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                ORDER BY expiration_date ASC, medicine_name ASC";
$expiringResult = $connection->query($expiringSql);
if (!$expiringResult) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Unable to load expiry notifications."]);
    exit();
}
while ($medicine = $expiringResult->fetch_assoc()) {
    $days = (int) $medicine["days_left"];
    $notifications[] = [
        "type" => "expiring",
        "title" => "Medicine expiring soon: " . $medicine["medicine_name"],
        "message" =>
            $days === 0
                ? "Expires today."
                : "Expires in " . $days . " day" . ($days === 1 ? "" : "s") . ".",
        "href" => "/iBHIMS/pages/inventory.php",
    ];
}
echo json_encode(["success" => true, "notifications" => $notifications]);
 ?>
