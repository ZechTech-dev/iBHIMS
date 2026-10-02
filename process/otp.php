<?php
// Legacy OTP endpoint retained for compatibility with older links.
require_once __DIR__ . "/access-control.php";

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/schema-bootstrap.php";

header("Content-Type: application/json; charset=utf-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Only POST requests are allowed."]);
    exit();
}

try {
    $connection = (new Database())->getConnection();
    ensureMergedFeatureTables($connection);
    $email = trim((string) ($_POST["email"] ?? ""));
    $submittedOtp = trim((string) ($_POST["otp"] ?? ""));

    if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(["success" => false, "message" => "Enter a valid email address."]);
        exit();
    }

    if ($submittedOtp !== "") {
        if (!preg_match('/^\d{6}$/', $submittedOtp)) {
            http_response_code(422);
            echo json_encode(["success" => false, "message" => "Enter the 6-digit verification code."]);
            exit();
        }
        $statement = $connection->prepare(
            "SELECT otp_id FROM otp WHERE email = ? AND otp = ? AND expires_at > NOW() ORDER BY otp_id DESC LIMIT 1",
        );
        $statement->bind_param("ss", $email, $submittedOtp);
        $statement->execute();
        $valid = (bool) $statement->get_result()->fetch_assoc();
        $statement->close();
        if (!$valid) {
            http_response_code(422);
            echo json_encode(["success" => false, "message" => "The verification code is invalid or expired."]);
            exit();
        }
        echo json_encode(["success" => true, "verified" => true, "message" => "Verification code accepted."]);
        exit();
    }

    $otp = str_pad((string) random_int(0, 999999), 6, "0", STR_PAD_LEFT);
    $statement = $connection->prepare(
        "INSERT INTO otp (otp, expires_at, email) VALUES (?, DATE_ADD(NOW(), INTERVAL 5 MINUTE), ?)",
    );
    $statement->bind_param("ss", $otp, $email);
    $statement->execute();
    $statement->close();

    // This legacy endpoint has no configured mail transport. Do not expose the OTP in production.
    echo json_encode([
        "success" => true,
        "message" => "A verification code was created. Configure an email transport before using this legacy endpoint for delivery.",
    ]);
} catch (Throwable $error) {
    error_log("Legacy OTP: " . $error->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Unable to create the verification code."]);
}
