<?php
// Manage forgot password.
require_once __DIR__ . "/../process/access-control.php";
if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST" || !isSameOriginMutation()) {
    http_response_code(403);
    exit("Please submit the password reset form again.");
}

require_once "../config/db.php";
require_once "../classes/PasswordReset.php";

$login = trim($_POST["login"] ?? "");

if ($login === "") {
    $_SESSION["forgot_error"] = "Please enter your username.";
    header("Location: ../auth/forgotPassword.php");
    exit();
}

$db = new Database();
$connection = $db->getConnection();
$passwordReset = new PasswordReset($connection);

if (!$passwordReset->isReady()) {
    $_SESSION["forgot_error"] =
        "Password reset is not available for the current database structure.";
    header("Location: ../auth/forgotPassword.php");
    exit();
}

$user = $passwordReset->findUser($login);

if (!$user) {
    $_SESSION["forgot_error"] = "Account not found.";
    header("Location: ../auth/forgotPassword.php");
    exit();
}

$user_id = (int) $user["user_id"];
$questions = $passwordReset->getSecurityQuestions($user_id);

if (count($questions) !== 4) {
    $_SESSION["forgot_error"] =
        "This account has not set up all four recovery answers. Sign in and add them under Profile > Account Recovery Questions, or contact an administrator if you cannot sign in.";
    header("Location: ../auth/forgotPassword.php");
    exit();
}

$_SESSION["reset_user_id"] = $user_id;
$_SESSION["reset_attempts"] = 0;
unset($_SESSION["reset_verified"], $_SESSION["security_error"], $_SESSION["reset_error"]);

header("Location: ../auth/securityQuestion.php");
exit();
?>
