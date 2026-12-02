<?php
// Manage reset password.
require_once __DIR__ . "/../process/access-control.php";

if (
    !isset($_SESSION["reset_user_id"], $_SESSION["reset_verified"]) ||
    $_SESSION["reset_verified"] !== true
) {
    $_SESSION["forgot_error"] = "Please verify your security questions first.";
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
    <title>Reset Password | iBHIMS</title>
    <link rel="stylesheet" href="/iBHIMS/Assets/css/login.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/forgotPassword.css?v=login-match-1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap" rel="stylesheet">
    <script src="/iBHIMS/Assets/js/text-size.js"></script>
    <link rel="stylesheet" href="/iBHIMS/Assets/css/password-toggle.css">
    <script src="/iBHIMS/Assets/js/password-toggle.js" defer></script>
</head>

<body>
    <main class="main-cont">
        <div class="card">
            <div class="left-panel">
                <img class="logo" src="/iBHIMS/Assets/src/brgyLogo.jpg" alt="Barangay Magtanggol logo">
                <h1 class="title">Brgy. Magtanggol's Health Center Management System</h1>
                <p class="address">
                    3119 Brgy. Magtanggol,<br>
                    Science City of Muñoz,<br>
                    Nueva Ecija, Philippines
                </p>
            </div>

            <section class="login-cont forgot-cont" aria-labelledby="resetTitle">
                <a class="back-btn" href="/iBHIMS/auth/securityQuestion.php">
                    <svg height="16" width="16" viewBox="0 0 1024 1024" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                        <path d="M224 480h640a32 32 0 1 1 0 64H224a32 32 0 0 1 0-64z"></path>
                        <path d="m237.248 512 265.408 265.344a32 32 0 0 1-45.312 45.312l-288-288a32 32 0 0 1 0-45.312l288-288a32 32 0 1 1 45.312 45.312L237.248 512z"></path>
                    </svg>
                    <span>Back to Security Questions</span>
                </a>

                <h2 class="welcome-msg" id="resetTitle">Create a new password</h2>
                <p class="forgot-description">Use at least 8 characters (maximum 72 bytes), including uppercase and lowercase letters, a number and a symbol. No spaces. It must differ from your current password.</p>

                <?php if ($error): ?>
                    <p class="form-error" role="alert" aria-live="assertive"><?php echo htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        "UTF-8",
                    ); ?></p>
                <?php endif; ?>

                <form class="input-cont forgot-form" method="POST" action="/iBHIMS/process/resetPassword.php">
                    <label for="new_password">New Password</label>
                    <div class="input-wrapper">
                        <svg height="20" width="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M7 10V7a5 5 0 0 1 10 0v3M6 10h12v11H6zM12 14v3"></path>
                        </svg>
                        <input type="password" id="new_password" name="new_password" placeholder="Enter a new password" minlength="8" autocomplete="new-password" required>
                    </div>

                    <label for="confirm_password">Confirm Password</label>
                    <div class="input-wrapper">
                        <svg height="20" width="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M7 10V7a5 5 0 0 1 10 0v3M6 10h12v11H6zM12 14v3"></path>
                        </svg>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your new password" minlength="8" autocomplete="new-password" required>
                    </div>

                    <button type="submit" class="login-btn">Reset Password</button>
                </form>
            </section>
        </div>
    </main>
</body>

</html>
