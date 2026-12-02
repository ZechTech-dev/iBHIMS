<?php
require_once __DIR__ . "/../process/access-control.php";
require_once __DIR__ . "/../process/medicine-status.php";
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, max-age=0");
if (!hasAnyRole(["SUPERADMIN", "ADMIN", "NURSE", "BHW", "BARANGAYCAPTAIN"])) {
    http_response_code(403);
    echo json_encode([
        "success" => false,
        "message" => "You do not have permission to view this data.",
    ]);
    exit();
}
if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "GET is required."]);
    exit();
}
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__ . "/../config/db.php";
    $connection = (new Database())->getConnection();
    $connection->set_charset("utf8mb4");

    $rows = $connection
        ->query(
            "SELECT medicine_id, medicine_name, generic_name, unit, stock_units, reorder_level, expiration_date, status, manual_expired, created_at
        FROM medicines WHERE status <> 'Inactive' ORDER BY created_at DESC, medicine_id DESC LIMIT 8",
        )
        ->fetch_all(MYSQLI_ASSOC);

    foreach ($rows as &$medicine) {
        $medicine["stock_units"] = (int) $medicine["stock_units"];
        $medicine["reorder_level"] = (int) $medicine["reorder_level"];
        $medicine["status"] = medicineStockStatus(
            $medicine["stock_units"],
            $medicine["reorder_level"],
            $medicine["expiration_date"],
            $medicine["status"],
            (bool) $medicine["manual_expired"],
        );
    }
    unset($medicine);
    echo json_encode(
        [
            "success" => true,
            "inventory" => $rows,
        ],
        JSON_THROW_ON_ERROR,
    );
} catch (Throwable $error) {
    error_log("Dashboard inventory: " . $error->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Inventory could not load. Please retry."]);
}
