<?php
// Manage reset success.
session_start();

$message = $_SESSION["reset_success"] ?? "Password successfully updated.";
unset($_SESSION["reset_success"]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset Successful</title>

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
                    <h2 class="forgot-title">Password Successfully Updated</h2>

                    <p class="forgot-description">
                        <?php echo htmlspecialchars($message); ?>
                    </p>

                    <a class="send-btn" href="/iBHIMS/auth/login.php"
                       style="display:flex; align-items:center; justify-content:center; text-decoration:none;">
                        Return to Login
                    </a>
                </div>
            </div>

        </div>
    </main>
</body>

</html>
