<?php
// Manage security question.
session_start();

if (!isset($_SESSION["reset_user_id"]) || !isset($_SESSION["reset_attempts"])) {
    $_SESSION["forgot_error"] = "Please start the password reset process again.";
    header("Location: ../auth/forgotPassword.php");
    exit();
}

require_once "../config/db.php";
require_once "../classes/PasswordReset.php";

$db = new Database();
$connection = $db->getConnection();
$passwordReset = new PasswordReset($connection);
$questions = $passwordReset->getSecurityQuestions((int)$_SESSION["reset_user_id"]);

if (!$passwordReset->isReady() || count($questions) !== 4) {
    $_SESSION["forgot_error"] = "Password reset is not available for this account.";
    unset($_SESSION["reset_user_id"], $_SESSION["reset_attempts"], $_SESSION["reset_verified"]);
    header("Location: ../auth/forgotPassword.php");
    exit();
}

$error = $_SESSION["security_error"] ?? "";
unset($_SESSION["security_error"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Questions | iBHIMS</title>
    <link rel="stylesheet" href="../Assets/css/login.css">
    <link rel="stylesheet" href="../Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="../Assets/css/forgotPassword.css">
</head>
<body>
    <main class="main-cont">
        <div class="card">
            <div class="left-panel">
                <img class="logo" src="../Assets/src/brgyLogo.jpg" alt="Barangay Logo">
                <h1 class="title">Brgy. Magtanggol's Health Center Management System</h1>
                <p class="address">
                    3119 Brgy. Magtanggol,
                    Science City of Muñoz,
                    Nueva Ecija, Philippines
                </p>
            </div>

            <div class="forgot-cont">
                <button type="button" class="back-btn" onclick="window.location.href='../auth/forgotPassword.php'">
                    <svg height="16" width="16" viewBox="0 0 1024 1024" xmlns="http://www.w3.org/2000/svg">
                        <path fill="#000000" d="M224 480h640a32 32 0 1 1 0 64H224a32 32 0 0 1 0-64z"></path>
                        <path fill="#000000" d="m237.248 512 265.408 265.344a32 32 0 0 1-45.312 45.312l-288-288a32 32 0 0 1 0-45.312l288-288a32 32 0 1 1 45.312 45.312L237.248 512z"></path>
                    </svg>
                    <span>Back</span>
                </button>

                <div class="forgot-content">
                    <h2 class="forgot-title">Security Questions</h2>
                    <p class="forgot-description">
                        Answer all four security questions correctly to continue resetting your password.
                    </p>

                    <?php if ($error): ?>
                        <p class="form-error"><?php echo htmlspecialchars($error); ?></p>
                    <?php endif; ?>

                    <form class="forgot-form" method="POST" action="../process/verifySecurity.php">
                        <?php foreach ($questions as $question): ?>
                            <label for="<?php echo htmlspecialchars($question["question_type"]); ?>">
                                <?php echo htmlspecialchars($question["question"]); ?>
                            </label>
                            <input
                                type="text"
                                id="<?php echo htmlspecialchars($question["question_type"]); ?>"
                                name="answers[<?php echo htmlspecialchars($question["question_type"]); ?>]"
                                placeholder="Enter your answer"
                                autocomplete="off"
                                required>
                        <?php endforeach; ?>

                        <button type="submit" class="send-btn">Verify Answers</button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
