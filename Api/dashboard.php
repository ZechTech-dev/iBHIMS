<?php
require_once __DIR__ . "/../process/access-control.php";
require_once __DIR__ . "/../components/pagination.php";
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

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

date_default_timezone_set("Asia/Manila");

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__ . "/../config/db.php";
    $connection = (new Database())->getConnection();
    $connection->set_charset("utf8mb4");
    $connection->query("SET time_zone = '+08:00'");

    $requestedPage =
        filter_input(INPUT_GET, "inventory_page", FILTER_VALIDATE_INT, [
            "options" => ["min_range" => 1],
        ]) ?:
        1;
    $total = (int) $connection
        ->query("SELECT COUNT(*) AS total FROM medicines WHERE status <> 'Inactive'")
        ->fetch_assoc()["total"];
    $pagination = new Pagination($total, $requestedPage, 5, "inventory_page");
    $page = $pagination->getCurrentPage();
    $perPage = $pagination->getLimit();
    $pages = $pagination->getTotalPages();
    $offset = $pagination->getOffset();

    // Derive the displayed status from today's stock, even before the one-time SQL correction is run.
    $inventory = $connection
        ->query(
            "SELECT medicine_id, medicine_name,
        CASE WHEN status = 'Expired' OR (expiration_date IS NOT NULL AND LAST_DAY(expiration_date) < CURDATE()) THEN 'Expired'
             WHEN stock_units <= 0 THEN 'Out of Stock'
             WHEN stock_units <= reorder_level THEN 'Low Stock'
             ELSE 'In Stock' END AS status
        FROM medicines WHERE status <> 'Inactive'
        ORDER BY medicine_name, medicine_id LIMIT $perPage OFFSET $offset",
        )
        ->fetch_all(MYSQLI_ASSOC);

    $userQuery = $connection->prepare(
        "SELECT u.first_name, u.last_name, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id WHERE u.user_id = ?",
    );
    $userId = (int) $_SESSION["user_id"];
    $userQuery->bind_param("i", $userId);
    $userQuery->execute();
    $user = $userQuery->get_result()->fetch_assoc() ?: [
        "first_name" => "Staff",
        "last_name" => "",
        "role_name" => getRole() ?: "Staff",
    ];
    $userQuery->close();

    $today = (int) $connection
        ->query(
            "SELECT COUNT(DISTINCT c.patient_id) AS total FROM consultations c JOIN patients p ON p.patient_id = c.patient_id WHERE c.is_archived = 0 AND p.is_archived = 0 AND c.consultation_date >= CURDATE() AND c.consultation_date < CURDATE() + INTERVAL 1 DAY",
        )
        ->fetch_assoc()["total"];
    $week = (int) $connection
        ->query(
            "SELECT COUNT(DISTINCT c.patient_id) AS total FROM consultations c JOIN patients p ON p.patient_id = c.patient_id WHERE c.is_archived = 0 AND p.is_archived = 0 AND c.consultation_date >= CURDATE() - INTERVAL WEEKDAY(CURDATE()) DAY AND c.consultation_date < CURDATE() - INTERVAL WEEKDAY(CURDATE()) DAY + INTERVAL 7 DAY",
        )
        ->fetch_assoc()["total"];

    $consultations = $connection
        ->query(
            "SELECT c.consultation_date, CONCAT_WS(' ', p.first_name, p.middle_name, p.last_name) AS patient_name, ct.type_name AS service_name
        FROM consultations c JOIN patients p ON p.patient_id = c.patient_id JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
        WHERE c.consultation_date > NOW() AND c.is_archived = 0 AND p.is_archived = 0 ORDER BY c.consultation_date LIMIT 4",
        )
        ->fetch_all(MYSQLI_ASSOC);

    $services = $connection
        ->query(
            "SELECT ct.type_name AS name, COUNT(*) AS total FROM consultations c
        JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
        JOIN patients p ON p.patient_id = c.patient_id
        WHERE c.consultation_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND c.consultation_date <= NOW() AND c.is_archived = 0 AND p.is_archived = 0
        GROUP BY ct.consultation_type_id, ct.type_name ORDER BY total DESC, name LIMIT 6",
        )
        ->fetch_all(MYSQLI_ASSOC);

    $employees = [];
    if (hasAnyRole(["ADMIN", "SUPERADMIN"])) {
        $employees = $connection
            ->query(
                "SELECT CONCAT_WS(' ', u.first_name, u.last_name) AS name, u.status, 'Not configured' AS purok
            FROM users u JOIN roles r ON r.role_id = u.role_id
            WHERE UPPER(r.role_name) IN ('ADMIN', 'SUPERADMIN', 'NURSE', 'BHW') ORDER BY u.first_name, u.last_name LIMIT 5",
            )
            ->fetch_all(MYSQLI_ASSOC);
    }

    echo json_encode(
        [
            "success" => true,
            "user" => $user,
            "patients" => ["today" => $today, "this_week" => $week],
            "inventory" => $inventory,
            "inventory_pagination" => [
                "page" => $page,
                "per_page" => $perPage,
                "total" => $total,
                "total_pages" => $pages,
            ],
            "upcoming_consultations" => $consultations,
            "services" => $services,
            "employees" => $employees,
            "today" => date("F j, Y"),
        ],
        JSON_THROW_ON_ERROR,
    );
} catch (Throwable $error) {
    error_log("Dashboard API: " . $error->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Unable to load dashboard data."]);
}
