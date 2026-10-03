<?php
require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["SUPERADMIN", "ADMIN", "NURSE", "BHW", "BARANGAYCAPTAIN"]);
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    header("Allow: GET");
    echo json_encode(["error" => "Method not allowed."]);
    exit();
}

if (empty($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(["error" => "Please log in to view your profile."]);
    exit();
}

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../classes/ProfilePictureUrl.php";

try {
    $connection = (new Database())->getConnection();
    $createdAtColumn = $connection->query("SHOW COLUMNS FROM users LIKE 'created_at'")->num_rows
        ? "u.created_at"
        : "NULL";
    $statement = $connection->prepare(
        'SELECT u.user_id, u.username, u.first_name, u.middle_name, u.last_name,
                u.birth_date, u.sex, u.contact_no, u.address, u.purok_id, pu.purok_name,
                u.profile_picture, ' .
            $createdAtColumn .
            ' AS created_at, r.role_name
         FROM users u JOIN roles r ON r.role_id = u.role_id
         LEFT JOIN puroks pu ON pu.purok_id = u.purok_id
         WHERE u.user_id = ? LIMIT 1',
    );
    $userId = (int) $_SESSION["user_id"];
    $statement->bind_param("i", $userId);
    $statement->execute();
    $profile = $statement->get_result()->fetch_assoc();

    if (!$profile) {
        http_response_code(404);
        echo json_encode(["error" => "Profile not found."]);
        exit();
    }

    $profile["purok_id"] = $profile["purok_id"] === null ? null : (int) $profile["purok_id"];
    $profile["puroks"] = $connection->query("SELECT purok_id, purok_name FROM puroks ORDER BY purok_name")
        ->fetch_all(MYSQLI_ASSOC);
    $profile["avatar_url"] = profilePictureUrl($profile["profile_picture"]);
    unset($profile["profile_picture"]);
    echo json_encode($profile);
} catch (Throwable $error) {
    error_log($error);
    http_response_code(500);
    echo json_encode(["error" => "Unable to load profile."]);
}
