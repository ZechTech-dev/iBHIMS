<?php
require_once __DIR__ . "/../process/access-control.php";
require_once __DIR__ . "/../process/medicine-status.php";
require_once __DIR__ . "/../components/pagination.php";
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

    $requestedPage =
        filter_input(INPUT_GET, "page", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]) ?:
        1;
    $total = (int) $connection
        ->query("SELECT COUNT(*) AS total FROM medicines WHERE status <> 'Inactive'")
        ->fetch_assoc()["total"];

    $pagination = new Pagination($total, $requestedPage, 5);
    $page = $pagination->getCurrentPage();
    $limit = $pagination->getLimit();
    $pages = $pagination->getTotalPages();
    $offset = $pagination->getOffset();

    $rows = $connection
        ->query(
            "SELECT medicine_id, medicine_name, stock_units, reorder_level, expiration_date, status
        FROM medicines WHERE status <> 'Inactive' ORDER BY medicine_name, medicine_id LIMIT $limit OFFSET $offset",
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
        );
    }
    unset($medicine);
    echo json_encode(
        [
            "success" => true,
            "inventory" => $rows,
            "inventory_pagination" => [
                "page" => $page,
                "per_page" => $limit,
                "total" => $total,
                "total_pages" => $pages,
            ],
        ],
        JSON_THROW_ON_ERROR,
    );
} catch (Throwable $error) {
    error_log("Dashboard inventory: " . $error->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Inventory could not load. Please retry."]);
}
