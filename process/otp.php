<?php
// Create and send a verification code.

include '../config/db.php';

$db = new Database();
$connection = $db->getConnection();

// OTP
$otp = rand(100000, 999999);
$expires_at = time() + (5 * 60);
$email = isset($_POST['email']) ? $_POST['email'] : null;

if($_SERVER["REQUEST_METHOD"] == "POST" && $email){

$query = "INSERT INTO otp(otp, expires_at, email) values($otp, $expires_at, $email)";
$stmt = $connection->prepare($query);
$stmt->bind_param("iss", $otp, $expires_at, $email);
$stmt->execute();
}

if(isset($_POST['expires_at']) && $_POST['expires_at'] < time()){

$query = "UPDATE otp where user_id = ? AND expires_at = < NOW()";
$stmt = $this->connection->prepare($query);
$stmt->execute();

    echo "ERROR: Code expires, please try again";
    
}


if($_POST['otp'] === $otp){

header("Location: ../auth/new-password.php");
}

?>
