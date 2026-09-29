<?php
require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["SUPERADMIN", "ADMIN", "NURSE", "BHW", "BARANGAYCAPTAIN"]);
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

function passwordError(int $status, string $message): void
{
    http_response_code($status);
    echo json_encode(["error" => $message]);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    passwordError(405, "Method not allowed.");
}
if (empty($_SESSION["user_id"])) {
    passwordError(401, "Please log in to change your password.");
}

$input = json_decode(file_get_contents("php://input"), true);
$currentPassword = $input["currentPassword"] ?? "";
$newPassword = $input["newPassword"] ?? "";

if (!is_string($currentPassword) || !is_string($newPassword) || $currentPassword === "") {
    passwordError(422, "Enter your current and new passwords.");
}
if (strlen($newPassword) < 8 || strlen($newPassword) > 255) {
    passwordError(422, "New Password must be at least 8 characters. ");
}

require_once __DIR__ . "/../config/db.php";

// get current password
try {
    $connection = (new Database())->getConnection();
    $userId = (int) $_SESSION["user_id"];
    $statement = $connection->prepare("SELECT password_hash FROM users WHERE user_id = ? LIMIT 1");
    $statement->bind_param("i", $userId);
    $statement->execute();
    $user = $statement->get_result()->fetch_assoc();

    if (!$user) {
        passwordError(404, "Profile not found.");
    }

    //compare with new password
    $oldHash = $user["password_hash"];
    $valid =
        password_verify($currentPassword, $oldHash) ||
        (strlen($oldHash) === 32 && hash_equals($oldHash, md5($currentPassword)));
    if (!$valid) {
        passwordError(422, "Current password is incorrect.");
    }
    if (
        password_verify($newPassword, $oldHash) ||
        (strlen($oldHash) === 32 && hash_equals($oldHash, md5($newPassword)))
    ) {
        passwordError(422, "Enter a new password.");
    }

    //update password
    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $update = $connection->prepare(
        "UPDATE users SET password_hash = ? WHERE user_id = ? AND password_hash = ?",
    );
    $update->bind_param("sis", $newHash, $userId, $oldHash);
    $update->execute();
    if ($update->affected_rows !== 1) {
        passwordError(409, "Password changed elsewhere. Refresh and try again.");
    }
    session_regenerate_id(true);
    echo json_encode(["message" => "Password changed."]);
} catch (Throwable $error) {
    error_log($error);
    passwordError(500, "Unable to change password.");
}
