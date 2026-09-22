<?php
session_start();

require_once "../config/db.php";
require_once "../classes/PasswordReset.php";

$login = trim($_POST["login"] ?? "");

if ($login === "") {
    $_SESSION["forgot_error"] = "Please enter your username or email.";
    header("Location: ../auth/forgotPassword.php");
    exit();
}

$db = new Database();
$connection = $db->getConnection();
$passwordReset = new PasswordReset($connection);

if (!$passwordReset->isReady()) {
    $_SESSION["forgot_error"] = "Password reset is not available for the current database structure.";
    header("Location: ../auth/forgotPassword.php");
    exit();
}

$user = $passwordReset->findUser($login); 

if($user !== "@gmail.com"){
    $_SESSION["forgot_error"] = "Invalid Characters";
    header("Location: ../auth/forgitPassword.php");
}

else if (!$user) {
    $_SESSION["forgot_error"] = "Account not found.";
    header("Location: ../auth/forgotPassword.php");
    exit();
}

$user_id = (int)$user["user_id"];
$questions = $passwordReset->getSecurityQuestions($user_id);

// if (count($questions) !== 4) {
//     $_SESSION["forgot_error"] = "Four security questions must be registered for this account.";
//     header("Location: ../auth/forgotPassword.php");
//     exit();
// }

$_SESSION["reset_user_id"] = $user_id;
$_SESSION["reset_attempts"] = 0;
unset($_SESSION["reset_verified"]);

header("Location: ../auth/securityQuestion.php");
exit();
