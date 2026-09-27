<?php
// Manage forgot password.
session_start();

$error = $_SESSION["forgot_error"] ?? "";
unset($_SESSION["forgot_error"]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | iBHIMS</title>

    <link rel="stylesheet" href="../Assets/css/login.css">
    <link rel="stylesheet" href="../Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="../Assets/css/forgotPassword.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap" rel="stylesheet">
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

                <button type="button" class="back-btn" onclick="window.location.href='../auth/login.php'">
                    <svg height="16" width="16" viewBox="0 0 1024 1024" xmlns="http://www.w3.org/2000/svg">
                        <path fill="#000000" d="M224 480h640a32 32 0 1 1 0 64H224a32 32 0 0 1 0-64z"></path>
                        <path fill="#000000" d="m237.248 512 265.408 265.344a32 32 0 0 1-45.312 45.312l-288-288a32 32 0 0 1 0-45.312l288-288a32 32 0 1 1 45.312 45.312L237.248 512z"></path>
                    </svg>
                    <span>Back to Login Page</span>
                </button>

                <div class="forgot-content">
                    <h2 class="forgot-title">Forgot Password?</h2>

                    <p class="forgot-description">
                        Enter your username or email to verify your account and continue to the security question.
                    </p>

                    <?php if ($error): ?>
                        <p class="form-error"><?php echo htmlspecialchars($error); ?></p>
                    <?php endif; ?>

                    <form class="forgot-form" method="POST" action="../process/forgotPassword.php">

                        <label for="login">Username or Email</label>
                        
                        <div class="input-wrapper forgot-input-wrapper">
                            <!-- <svg height="20" width="20" viewBox="0 0 16 16" aria-hidden="true">
                                <path d="M8 7C9.65685 7 11 5.65685 11 4C11 2.34315 9.65685 1 8 1C6.34315 1 5 2.34315 5 4C5 5.65685 6.34315 7 8 7Z" fill="#000000"></path>
                                <path d="M14 12C14 10.3431 12.6569 9 11 9H5C3.34315 9 2 10.3431 2 12V15H14V12Z" fill="#000000"></path>
                            </svg> -->

                            <input
                                type="text"
                                id="login"
                                name="login"
                                placeholder="Enter your username or email"
                                autocomplete="username"
                                required>
                        </div>
                        
                        <button type="submit" class="send-btn">
                            Continue
                        </button>
                    </form>

                    <p class="forgot-note">
                        You will be asked to answer all four registered security questions before creating a new password.
                    </p>
                </div>
            </div>
        </div>
    </main>
</body>

</html>
