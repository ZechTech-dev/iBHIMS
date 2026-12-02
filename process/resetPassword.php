<?php
// Manage reset password.
require_once __DIR__ . "/../process/access-control.php";
if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST" || !isSameOriginMutation()) {
    http_response_code(403);
    exit("Please submit the password reset form again.");
}

if (
    !isset($_SESSION["reset_user_id"]) ||
    !isset($_SESSION["reset_verified"]) ||
    $_SESSION["reset_verified"] !== true
) {
    $_SESSION["forgot_error"] = "Please verify your security question first.";
    header("Location: ../auth/forgotPassword.php");
    exit();
}

require_once __DIR__ . "/../classes/password-policy.php";
$new_password = is_string($_POST["new_password"] ?? null) ? $_POST["new_password"] : "";
$confirm_password = $_POST["confirm_password"] ?? "";

if ($passwordError = passwordValidationError($new_password)) {
    $_SESSION["reset_error"] = $passwordError;
    header("Location: ../auth/resetPassword.php");
    exit();
}

if ($new_password !== $confirm_password) {
    $_SESSION["reset_error"] = "Passwords do not match.";
    header("Location: ../auth/resetPassword.php");
    exit();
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

$user_id = (int) $_SESSION["reset_user_id"];

try {
    $updated = $passwordReset->updatePassword($user_id, $new_password);
} catch (InvalidArgumentException $error) {
    $_SESSION['reset_error'] = $error->getMessage();
    header('Location: ../auth/resetPassword.php');
    exit();
} catch (Throwable $error) {
    error_log('Password reset failed: ' . $error->getMessage());
    $updated = false;
}
if (!$updated) {
    $_SESSION["reset_error"] = "Unable to update the password. Please try again.";
    header("Location: ../auth/resetPassword.php");
    exit();
}

unset(
    $_SESSION["reset_user_id"],
    $_SESSION["reset_attempts"],
    $_SESSION["reset_verified"],
    $_SESSION["security_error"],
    $_SESSION["reset_error"],
);

$_SESSION["reset_success"] = "Password successfully updated.";

header("Location: ../auth/resetSuccess.php");
exit();
