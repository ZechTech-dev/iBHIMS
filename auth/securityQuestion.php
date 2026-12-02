<?php
// Manage security question verification.
require_once __DIR__ . "/../process/access-control.php";

if (!isset($_SESSION["reset_user_id"], $_SESSION["reset_attempts"])) {
    $_SESSION["forgot_error"] = "Please start the password reset process again.";
    header("Location: ../auth/forgotPassword.php");
    exit();
}

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../classes/PasswordReset.php";

$connection = (new Database())->getConnection();
$passwordReset = new PasswordReset($connection);
$questions = $passwordReset->getSecurityQuestions((int) $_SESSION["reset_user_id"]);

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

            <section class="login-cont forgot-cont security-page" aria-labelledby="securityTitle">
                <a class="back-btn" href="/iBHIMS/auth/forgotPassword.php">
                    <svg height="16" width="16" viewBox="0 0 1024 1024" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                        <path d="M224 480h640a32 32 0 1 1 0 64H224a32 32 0 0 1 0-64z"></path>
                        <path d="m237.248 512 265.408 265.344a32 32 0 0 1-45.312 45.312l-288-288a32 32 0 0 1 0-45.312l288-288a32 32 0 1 1 45.312 45.312L237.248 512z"></path>
                    </svg>
                    <span>Back</span>
                </a>

                <h2 class="welcome-msg" id="securityTitle">Security Questions</h2>
                <p class="forgot-description">Answer all four questions correctly to verify your account and continue resetting your password.</p>

                <?php if ($error): ?>
                    <p class="form-error" role="alert" aria-live="assertive"><?php echo htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        "UTF-8",
                    ); ?></p>
                <?php endif; ?>

                <form class="input-cont forgot-form security-question-form" method="POST" action="/iBHIMS/process/verifySecurity.php">
                    <?php foreach ($questions as $index => $question): ?>
                        <?php
                        $questionType = (string) $question["question_type"];
                        $fieldId = "securityAnswer" . $index;
                        ?>
                        <label for="<?php echo htmlspecialchars($fieldId, ENT_QUOTES, "UTF-8"); ?>">
                            <?php echo htmlspecialchars(
                                $question["question"],
                                ENT_QUOTES,
                                "UTF-8",
                            ); ?>
                        </label>
                        <div class="input-wrapper">
                            <svg height="20" width="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <path d="M7 10V7a5 5 0 0 1 10 0v3M6 10h12v11H6zM12 14v3"></path>
                            </svg>
                            <input
                                type="password"
                                id="<?php echo htmlspecialchars($fieldId, ENT_QUOTES, "UTF-8"); ?>"
                                name="answers[<?php echo htmlspecialchars(
                                    $questionType,
                                    ENT_QUOTES,
                                    "UTF-8",
                                ); ?>]"
                                placeholder="Enter your answer"
                                autocomplete="off"
                                required>
                        </div>
                    <?php endforeach; ?>

                    <button type="submit" class="login-btn">Verify Answers</button>
                </form>
            </section>
        </div>
    </main>
</body>

</html>
