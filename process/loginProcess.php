<?php
session_start();

require_once "../config/db.php";

$db = new Database();
$connection = $db->getConnection();

$login = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";

if (empty($login) || empty($password)) {
    $_SESSION["error"] = "Please enter your username and password.";
    header("Location: ../auth/login.php");
    exit();
}

$query = "SELECT user_id, username, email, password_hash
          FROM users
          WHERE username = ? OR email = ?
          LIMIT 1";

$stmt = $connection->prepare($query);

if (!$stmt) {
    $_SESSION["error"] = "Unable to process login.";
    header("Location: ../auth/login.php");
    exit();
}

$stmt->bind_param("ss", $login, $login);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION["error"] = "Invalid username or password.";
    header("Location: ../auth/login.php");
    exit();
}

$user = $result->fetch_assoc();

if (!password_verify($password, $user['password_hash']) &&
    !(strlen($user['password_hash']) === 32 && hash_equals($user['password_hash'], md5($password)))) {
    $_SESSION["error"] = "Invalid username or password.";
    header("Location: ../auth/login.php");
    exit();
}

session_regenerate_id(true);

$_SESSION["user_id"] = $user["user_id"];
$_SESSION["username"] = $user["username"];
$_SESSION["email"] = $user["email"];

$patient = $connection->prepare("SELECT patient_id FROM patients WHERE user_id = ? LIMIT 1");
if ($patient) {
    $patient->bind_param("i", $user["user_id"]);
    $patient->execute();
    $patient_result = $patient->get_result();

    if ($patient_result->num_rows > 0) {
        $patient_row = $patient_result->fetch_assoc();
        $_SESSION["patient_id"] = $patient_row["patient_id"];
    }
}

header("Location: ../pages/dashboard.php");
exit();
