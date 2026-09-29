<?php
// Manage verify security.
require_once __DIR__ . "/../process/access-control.php";
if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST" || !isSameOriginMutation()) {
    http_response_code(403);
    exit("Please submit the security answers again.");
}

if (!isset($_SESSION["reset_user_id"]) || !isset($_SESSION["reset_attempts"])) {
    $_SESSION["forgot_error"] = "Please start the password reset process again.";
    header("Location: ../auth/forgotPassword.php");
    exit();
}

if ($_SESSION["reset_attempts"] >= 5) {
    $_SESSION["forgot_error"] = "Too many incorrect attempts. Please try again later.";
    unset($_SESSION["reset_user_id"], $_SESSION["reset_attempts"], $_SESSION["reset_verified"]);
    header("Location: ../auth/forgotPassword.php");
    exit();
}

$answers = $_POST["answers"] ?? [];

if (!is_array($answers)) {
    $answers = [];
}

require_once "../config/db.php";
require_once "../classes/PasswordReset.php";

$db = new Database();
$connection = $db->getConnection();
$passwordReset = new PasswordReset($connection);

if (!$passwordReset->isReady()) {
    $_SESSION["forgot_error"] = "Password reset is not available.";
    unset($_SESSION["reset_user_id"], $_SESSION["reset_attempts"], $_SESSION["reset_verified"]);
    header("Location: ../auth/forgotPassword.php");
    exit();
}

foreach ($answers as $key => $answer) {
    $answers[$key] = trim((string) $answer);
}

if (!$passwordReset->verifyAnswers((int) $_SESSION["reset_user_id"], $answers)) {
    $_SESSION["reset_attempts"]++;

    if ($_SESSION["reset_attempts"] >= 5) {
        $_SESSION["forgot_error"] = "Too many incorrect attempts. Please try again later.";
        unset($_SESSION["reset_user_id"], $_SESSION["reset_attempts"], $_SESSION["reset_verified"]);
        header("Location: ../auth/forgotPassword.php");
        exit();
    }

    $_SESSION["security_error"] = "One or more security answers are incorrect.";
    header("Location: ../auth/securityQuestion.php");
    exit();
}

$_SESSION["reset_verified"] = true;
$_SESSION["reset_attempts"] = 0;

header("Location: ../auth/resetPassword.php");
exit();
