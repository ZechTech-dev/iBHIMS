<?php
// Manage reset success.
require_once __DIR__ . "/../process/access-control.php";

$message = $_SESSION["reset_success"] ?? "Your password has been updated successfully.";
unset($_SESSION["reset_success"]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset Successful | iBHIMS</title>
    <link rel="stylesheet" href="/iBHIMS/Assets/css/login.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/forgotPassword.css?v=login-match-1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap" rel="stylesheet">
    <script src="/iBHIMS/Assets/js/text-size.js"></script>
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

            <section class="login-cont forgot-cont success-page" aria-labelledby="successTitle">
                <div class="success-mark" aria-hidden="true">✓</div>
                <h2 class="welcome-msg" id="successTitle">Password updated successfully</h2>
                <p class="forgot-description success-description"><?php echo htmlspecialchars(
                    $message,
                    ENT_QUOTES,
                    "UTF-8",
                ); ?></p>
                <a class="login-btn return-login-btn" href="/iBHIMS/auth/login.php">Return to Login</a>
            </section>
        </div>
    </main>
</body>

</html>
