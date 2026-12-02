<?php
require_once __DIR__ . "/../process/access-control.php";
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
            "SELECT c.consultation_date, CONCAT_WS(' ', p.first_name, NULLIF(p.middle_name, 'Not Stated'), p.last_name) AS patient_name, ct.type_name AS service_name
        FROM consultations c JOIN patients p ON p.patient_id = c.patient_id JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
        WHERE c.consultation_date <= NOW() AND c.is_archived = 0 AND p.is_archived = 0 ORDER BY c.consultation_date DESC, c.consultation_id DESC LIMIT 4",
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
    if (hasAnyRole(["ADMIN", "SUPERADMIN", "BHW", "BARANGAYCAPTAIN", "NURSE"])) {
        $employees = $connection
            ->query(
                "SELECT CONCAT_WS(' ', u.first_name, NULLIF(u.middle_name, 'Not Stated'), u.last_name) AS name, u.status, r.role_name AS position
            FROM users u JOIN roles r ON r.role_id = u.role_id
            ORDER BY u.created_at DESC, u.user_id DESC LIMIT 5",
            )
            ->fetch_all(MYSQLI_ASSOC);
    }

    echo json_encode(
        [
            "success" => true,
            "user" => $user,
            "patients" => ["today" => $today, "this_week" => $week],
            "recent_consultations" => $consultations,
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
