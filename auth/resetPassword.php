<?php
// Manage reset password.
session_start();

if (
    !isset($_SESSION["reset_user_id"]) ||
    !isset($_SESSION["reset_verified"]) ||
    $_SESSION["reset_verified"] !== true
) {
    $_SESSION["forgot_error"] = "Please verify your security question first.";
    header("Location: ../auth/forgotPassword.php");
    exit();
}

$error = $_SESSION["reset_error"] ?? "";
unset($_SESSION["reset_error"]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>

    <link rel="stylesheet" href="../Assets/css/login.css">
    <link rel="stylesheet" href="../Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="../Assets/css/forgotPassword.css">
</head>

<body>
    <main class="main-cont">
        <div class="card">

            <div class="left-panel">
                <img class="logo" src="../Assets/src/brgyLogo.jpg" alt="Barangay Logo">

                <h1 class="title">
                    Brgy. Magtanggol's Health Center Management System
                </h1>

                <p class="address">
                    3119 Brgy. Magtanggol,
                    Science City of Muñoz,
                    Nueva Ecija, Philippines
                </p>
            </div>

            <div class="forgot-cont">

                <div class="forgot-content">

                    <h2 class="forgot-title">Create New Password</h2>

                    <p class="forgot-description">
                        Enter a new password for your account. Your password must be at least 8 characters.
                    </p>

                    <?php if ($error): ?>
                        <p class="form-error"><?php echo htmlspecialchars($error); ?></p>
                    <?php endif; ?>

                    <form class="forgot-form" method="POST" action="../process/resetPassword.php">

                        <label for="new_password">New Password</label>
                        <input
                            type="password"
                            id="new_password"
                            name="new_password"
                            minlength="8"
                            required>

                        <label for="confirm_password">Confirm Password</label>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            minlength="8"
                            required>

                        <button type="submit" class="send-btn">
                            Reset Password
                        </button>

                    </form>

                </div>
            </div>
        </div>
    </main>
</body>

</html>
