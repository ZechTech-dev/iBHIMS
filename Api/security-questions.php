<?php
require_once __DIR__ . "/../process/access-control.php";
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
requireApiRole(["SUPERADMIN", "ADMIN", "NURSE", "BHW", "BARANGAYCAPTAIN"]);

function securityQuestionError(int $status, string $message): void
{
    http_response_code($status);
    echo json_encode(["error" => $message]);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    securityQuestionError(405, "Method not allowed.");
}

$payload = json_decode(file_get_contents("php://input"), true);
if (!is_array($payload)) {
    securityQuestionError(400, "Invalid request.");
}

$questionText = [
    "favorite_color" => "What is your favorite color?",
    "pet_name" => "What was the name of your first pet?",
    "birth_city" => "In what city were you born?",
    "mother_maiden" => "What is your mother's maiden name?",
];
$answers = [];
foreach ($questionText as $type => $_question) {
    $answer = trim((string) ($payload["answers"][$type] ?? ""));
    if (strlen($answer) < 2 || strlen($answer) > 100) {
        securityQuestionError(
            422,
            "Enter an answer between 2 and 100 characters for every question.",
        );
    }
    $answers[$type] = password_hash(strtolower($answer), PASSWORD_DEFAULT);
}
$currentPassword = (string) ($payload["currentPassword"] ?? "");
if ($currentPassword === "" || strlen($currentPassword) > 255) {
    securityQuestionError(422, "Enter your current password to save recovery answers.");
}

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/schema-bootstrap.php";
try {
    $connection = (new Database())->getConnection();
    ensureMergedFeatureTables($connection);
    $transactionStarted = false;
    $userId = (int) $_SESSION["user_id"];
    $lookup = $connection->prepare("SELECT password_hash FROM users WHERE user_id = ? LIMIT 1");
    if (!$lookup) {
        throw new RuntimeException("Unable to prepare account lookup.");
    }
    $lookup->bind_param("i", $userId);
    $lookup->execute();
    $user = $lookup->get_result()->fetch_assoc();
    $lookup->close();
    if (!$user || !password_verify($currentPassword, $user["password_hash"])) {
        securityQuestionError(403, "Current password is incorrect.");
    }

    $connection->begin_transaction();
    $transactionStarted = true;
    $delete = $connection->prepare("DELETE FROM security_questions WHERE user_id = ?");
    if (!$delete) {
        throw new RuntimeException("Unable to prepare recovery-question update.");
    }
    $delete->bind_param("i", $userId);
    $delete->execute();
    $delete->close();

    $insert = $connection->prepare(
        "INSERT INTO security_questions (user_id, question_type, question, answer_hash) VALUES (?, ?, ?, ?)",
    );
    if (!$insert) {
        throw new RuntimeException("Unable to prepare recovery-question save.");
    }
    foreach ($questionText as $type => $question) {
        $answerHash = $answers[$type];
        $insert->bind_param("isss", $userId, $type, $question, $answerHash);
        $insert->execute();
    }
    $insert->close();
    $connection->commit();
    $transactionStarted = false;
    echo json_encode(["message" => "All four password recovery answers are saved."]);
} catch (Throwable $error) {
    if (isset($transactionStarted) && $transactionStarted) {
        $connection->rollback();
    }
    error_log($error);
    securityQuestionError(500, "Unable to save recovery answers. Please try again.");
}
