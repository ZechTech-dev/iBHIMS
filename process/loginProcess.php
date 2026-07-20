<?php
include 'config/db.php';
session_start();


// Get user input
$login = trim($_POST["username"] ?? "");
$password = trim($_POST["password"] ?? "");

// Check empty fields
if (empty($login) || empty($password)) {
    $_SESSION["error"] = "Please enter your username and password.";
    header("Location: ../patient/login.php");
    exit();
}

// Find the account
$sql = "SELECT * FROM patients WHERE username = ? OR email = ? LIMIT 1";

$stmt = $connection->prepare($sql);
$stmt->bind_param("ss", $login, $login);
$stmt->execute();

$result = $stmt->get_result();

// Check if account exists
if ($result->num_rows == 0) {
    $_SESSION["error"] = "Invalid username or password.";
    header("Location: ../patient/login.php");
    exit();
}

$user = $result->fetch_assoc();

// Check password
if ($password != $user["password"]) {
    $_SESSION["error"] = "Invalid username or password.";
    header("Location: ../patient/login.php");
    exit();
}

// Login successful
session_regenerate_id(true);

$_SESSION["patient_id"] = $user["patient_id"];
$_SESSION["username"] = $user["username"];
$_SESSION["email"] = $user["email"];

// Go to dashboard
header("Location: ../patient/dashboard.php");
exit();
