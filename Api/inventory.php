<?php

require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["NURSE", "BHW", "ADMIN", "SUPERADMIN"]);
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../components/pagination.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, max-age=0");

function inventoryJson(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

function inventoryRows(
    mysqli $connection,
    string $sql,
    string $types = "",
    array $params = [],
): array {
    $statement = $connection->prepare($sql);
    if (!$statement) {
        throw new RuntimeException("Unable to prepare an inventory query.");
    }
    if ($types !== "") {
        $statement->bind_param($types, ...$params);
    }
    $statement->execute();
    $result = $statement->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $statement->close();
    return $rows;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    header("Allow: GET");
    inventoryJson(["success" => false, "message" => "GET is required."], 405);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $connection = (new Database())->getConnection();
    $connection->set_charset("utf8mb4");

    $requestedPage = filter_input(INPUT_GET, "page", FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 1],
    ]);
    if ($requestedPage === false || $requestedPage === null) {
        $requestedPage = 1;
    }
    $category = trim((string) ($_GET["category"] ?? ""));
    $search = trim((string) ($_GET["search"] ?? ""));
    $status = trim((string) ($_GET["status"] ?? ""));
    $allowedStatuses = ["In Stock", "Low Stock", "Out of Stock", "Expired", "Inactive"];

    if ($category !== "" && !ctype_digit($category)) {
        inventoryJson(["success" => false, "message" => "Choose a valid category."], 400);
    }
    if ($status !== "" && !in_array($status, $allowedStatuses, true)) {
        inventoryJson(["success" => false, "message" => "Choose a valid stock status."], 400);
    }
    if (strlen($search) > 100) {
        inventoryJson(["success" => false, "message" => "Search text is too long."], 400);
    }

    $statusExpression = "CASE
        WHEN m.status = 'Inactive' THEN 'Inactive'
        WHEN m.status = 'Expired' THEN 'Expired'
        WHEN m.expiration_date IS NOT NULL AND LAST_DAY(m.expiration_date) < CURDATE() THEN 'Expired'
        WHEN m.stock_units <= 0 THEN 'Out of Stock'
        WHEN m.stock_units <= m.reorder_level THEN 'Low Stock'
        ELSE 'In Stock'
    END";

    if (isset($_GET["medicine_id"])) {
        $medicineId = trim((string) $_GET["medicine_id"]);
        if (!ctype_digit($medicineId) || (int) $medicineId < 1) {
            inventoryJson(["success" => false, "message" => "Invalid medicine ID."], 400);
        }
        $detail = inventoryRows(
            $connection,
            "SELECT m.medicine_id, m.medicine_name, m.generic_name, m.category_id,
                    c.category_name, {$statusExpression} AS status, m.dosage, m.unit,
                    m.stock_units, m.reorder_level, m.expiration_date
             FROM medicines m LEFT JOIN medicine_categories c ON c.category_id = m.category_id
             WHERE m.medicine_id = ? LIMIT 1",
            "i",
            [(int) $medicineId],
        );
        if (!$detail) {
            inventoryJson(["success" => false, "message" => "Medicine record not found."], 404);
        }
        inventoryJson(["success" => true, "medicine" => $detail[0]]);
    }

    $totalRows = inventoryRows(
        $connection,
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(m.stock_units), 0) AS total_stock,
                SUM(CASE WHEN {$statusExpression} = 'Low Stock' THEN 1 ELSE 0 END) AS low_stock,
                SUM(CASE WHEN {$statusExpression} = 'Expired' THEN 1 ELSE 0 END) AS expired,
                SUM(CASE WHEN {$statusExpression} = 'In Stock' THEN 1 ELSE 0 END) AS in_stock,
                SUM(CASE WHEN {$statusExpression} = 'Out of Stock' THEN 1 ELSE 0 END) AS out_of_stock
         FROM medicines m WHERE m.status <> 'Inactive'",
    );
    $totals = $totalRows[0];

    $expiringMedicines = inventoryRows(
        $connection,
        "SELECT medicine_name, expiration_date,
                DATEDIFF(LAST_DAY(expiration_date), CURDATE()) AS days_left
         FROM medicines
         WHERE status <> 'Inactive'
           AND status <> 'Expired'
           AND expiration_date IS NOT NULL
           AND LAST_DAY(expiration_date) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
         ORDER BY LAST_DAY(expiration_date), medicine_name",
    );

    $recentStock = inventoryRows(
        $connection,
        "SELECT count_date, counted_by, status, notes FROM stock_counts
         ORDER BY count_date DESC, stock_count_id DESC LIMIT 10",
    );

    $conditions = [];
    $types = "";
    $params = [];
    if ($category !== "") {
        $conditions[] = "m.category_id = ?";
        $types .= "i";
        $params[] = (int) $category;
    }
    if ($search !== "") {
        $conditions[] = "(m.medicine_name LIKE ? OR m.generic_name LIKE ?)";
        $types .= "ss";
        $needle = "%" . $search . "%";
        $params[] = $needle;
        $params[] = $needle;
    }
    if ($status !== "") {
        $conditions[] = "{$statusExpression} = ?";
        $types .= "s";
        $params[] = $status;
    }
    if ($status !== "Inactive") {
        $conditions[] = "m.status <> 'Inactive'";
    }
    $where = $conditions ? "WHERE " . implode(" AND ", $conditions) : "";

    $countRows = inventoryRows(
        $connection,
        "SELECT COUNT(*) AS total FROM medicines m {$where}",
        $types,
        $params,
    );
    $filteredTotal = (int) ($countRows[0]["total"] ?? 0);
    $pagination = new Pagination($filteredTotal, (int) $requestedPage, 10);
    $listTypes = $types . "ii";
    $listParams = [...$params, $pagination->getLimit(), $pagination->getOffset()];
    $medicines = inventoryRows(
        $connection,
        "SELECT m.medicine_id, m.medicine_name, c.category_name AS category,
                {$statusExpression} AS status, m.stock_units, m.expiration_date
         FROM medicines m INNER JOIN medicine_categories c ON c.category_id = m.category_id
         {$where}
         ORDER BY m.medicine_name ASC, m.medicine_id ASC
         LIMIT ? OFFSET ?",
        $listTypes,
        $listParams,
    );

    inventoryJson([
        "success" => true,
        "statistics" => [
            "total_medicines" => (int) $totals["total"],
            "total_stock" => (int) $totals["total_stock"],
            "low_stock" => (int) $totals["low_stock"],
            "expired" => (int) $totals["expired"],
        ],
        "stock_overview" => [
            "total" => (int) $totals["total"],
            "in_stock" => (int) $totals["in_stock"],
            "low_stock" => (int) $totals["low_stock"],
            "out_of_stock" => (int) $totals["out_of_stock"],
            "expired" => (int) $totals["expired"],
        ],
        "recent_stock" => $recentStock,
        "expiring_medicines" => $expiringMedicines,
        "medicines" => $medicines,
        "pagination" => [
            "page" => $pagination->getCurrentPage(),
            "limit" => $pagination->getLimit(),
            "total_items" => $pagination->getTotalRecords(),
            "total_pages" => $pagination->getTotalPages(),
        ],
    ]);
} catch (Throwable $error) {
    error_log("Inventory API: " . $error->getMessage());
    inventoryJson(
        ["success" => false, "message" => "Inventory could not load. Please retry."],
        500,
    );
}
