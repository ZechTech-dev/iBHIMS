<?php
// Manage login.
require_once __DIR__ . "/../process/access-control.php";

if (isset($_SESSION["user_id"])) {
    header("Location: ../pages/dashboard.php");
    exit();
}

$loginError = isset($_GET["expired"]) ? "Session expired due to inactivity." : ($_SESSION["error"] ?? "");
$oldUsername = $_SESSION["old_username"] ?? "";
unset($_SESSION["error"], $_SESSION["old_username"]);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>iBHIMS Login</title>

    <link rel="stylesheet" href="/iBHIMS/Assets/css/login.css">
    <link rel="stylesheet" href="../Assets/css/componentsCSS/styles.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap" rel="stylesheet">

    <script src="/iBHIMS/Assets/js/login.js" defer></script>

</head>

<body>


    <main class="main-cont">

        <div class="card">

            <!-- Left Panel -->
            <div class="left-panel">

                <img class="logo" src="/iBHIMS/Assets/src/brgyLogo.jpg" alt="Barangay Logo">



                <h1 class="title">
                    Brgy. Magtanggol's Health Center Management System
                </h1>

                <p class="address">
                    3119 Brgy. Magtanggol,
                    Science City of Muñoz,
                    Nueva Ecija, Philippines
                </p>

            </div>

            <!-- login -->
            <form class="login-cont" action="../process/loginProcess.php" method="POST">

                <!-- Back Button -->
                <button type="button" class="back-btn" onclick="window.location.href='/iBHIMS/pages/landingPage.php'">
                    <svg height="16" width="16" viewBox="0 0 1024 1024" xmlns="http://www.w3.org/2000/svg">
                        <path fill="#000000" d="M224 480h640a32 32 0 1 1 0 64H224a32 32 0 0 1 0-64z"></path>
                        <path fill="#000000" d="m237.248 512 265.408 265.344a32 32 0 0 1-45.312 45.312l-288-288a32 32 0 0 1 0-45.312l288-288a32 32 0 1 1 45.312 45.312L237.248 512z"></path>
                    </svg>
                    <span>Back to Homepage</span>
                </button>

                <h2 class="welcome-msg">
                    Welcome! Enter your credentials to log in
                </h2>

                <div class="input-cont">

                    <!-- Username -->
                    <label for="username">Username</label>

                    <div class="input-wrapper">

                        <svg height="20" width="20" viewBox="0 0 16 16">
                            <path d="M8 7C9.65685 7 11 5.65685 11 4C11 2.34315 9.65685 1 8 1C6.34315 1 5 2.34315 5 4C5 5.65685 6.34315 7 8 7Z" fill="#000000"></path>
                            <path d="M14 12C14 10.3431 12.6569 9 11 9H5C3.34315 9 2 10.3431 2 12V15H14V12Z" fill="#000000"></path>
                        </svg>

                        <input
                            type="text"
                            id="username"
                            name="username"
                            placeholder="Enter your username"
                            value="<?php echo htmlspecialchars($oldUsername, ENT_QUOTES, "UTF-8"); ?>"
                            required>

                    </div>

                    <!-- Password -->
                    <label for="password">Password</label>

                    <div class="input-wrapper">
                        <svg height="20" width="20" viewBox="0 0 15 15">
                            <path d="M11 11H10V10H11V11Z" fill="#000000"></path>
                            <path d="M8 11H9V10H8V11Z" fill="#000000"></path>
                            <path d="M13 11H12V10H13V11Z" fill="#000000"></path>
                            <path fill-rule="evenodd" clip-rule="evenodd" d="M3 6V3.5C3 1.567 4.567 0 6.5 0C8.433 0 10 1.567 10 3.5V6H11.5C12.3284 6 13 6.67157 13 7.5V8.05001C14.1411 8.28164 15 9.29052 15 10.5C15 11.7095 14.1411 12.7184 13 12.95V13.5C13 14.3284 12.3284 15 11.5 15H1.5C0.671573 15 0 14.3284 0 13.5V7.5C0 6.67157 0.671573 6 1.5 6H3ZM4 3.5C4 2.11929 5.11929 1 6.5 1C7.88071 1 9 2.11929 9 3.5V6H4V3.5ZM8.5 9C7.67157 9 7 9.67157 7 10.5C7 11.3284 7.67157 12 8.5 12H12.5C13.3284 12 14 11.3284 14 10.5C14 9.67157 13.3284 9 12.5 9H8.5Z" fill="#000000"></path>
                        </svg>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="password-input"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required>

                        <button type="button" class="password-toggle" id="password-toggle" aria-label="Show password" aria-controls="password" title="Show password">
                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                                <path class="eye-slash" d="M3 3l18 18"></path>
                            </svg>
                        </button>

                    </div>

                    <!-- Open the password reset page. -->
                    <a href="/iBHIMS/auth/forgotPassword.php">Forgot Password?</a>

                    <?php if ($loginError !== ""): ?>
                        <div class="login-alert" role="alert" aria-live="assertive">
                            <span class="login-alert-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="18" height="18">
                                    <circle cx="12" cy="12" r="9"></circle>
                                    <path d="M12 7.5v5"></path>
                                    <circle cx="12" cy="16.5" r=".8" class="alert-dot"></circle>
                                </svg>
                            </span>
                            <div class="login-alert-copy">
                                <strong>Unable to log in</strong>
                                <span><?php echo htmlspecialchars($loginError, ENT_QUOTES, "UTF-8"); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Login -->
                    <button type="submit" class="login-btn">
                        Login
                    </button>

                </div>

            </form>

        </div>

    </main>

</body>

</html>
