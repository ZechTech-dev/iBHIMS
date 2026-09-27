<?php
// Manage email.

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

// Send OTP email
function sendOtpEmail($email, $otp)
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'your-email@gmail.com';
        $mail->Password = 'your-app-password';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('your-email@gmail.com', 'iBHIMS');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'iBHIMS Password Reset OTP';
        $mail->Body = '
            <h2>iBHIMS Password Reset</h2>
            <p>Your OTP is:</p>
            <h1>' . $otp . '</h1>
            <p>This code will expire in 5 minutes.</p>
        ';
        $mail->AltBody = 'Your iBHIMS OTP is ' . $otp . '. It will expire in 5 minutes.';

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
