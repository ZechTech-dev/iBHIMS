<?php
session_start();

    include("../classes/inventory-information.php");

$db = new Database();

$connection = $db->getConnection();

// Get user input
$login = trim($_POST["username"] ?? "");
$password = trim($_POST["password"] ?? "");

// Check empty fields 
if (empty($login) || empty($password)) {
    $_SESSION["error"] = "Please enter your username and password.";
    header("Location: ../auth/login.php");
    exit();
}

// Find the account
$sql = "SELECT * FROM patients WHERE username = ? OR email = ? LIMIT 1";

$stmt = $connection->prepare($sql);

if (!$stmt) {
    die("Prepare failed: " . $connection->error);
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

// Check password
if ($password !== $user["password"]) {
    $_SESSION["error"] = "Invalid username or password.";
    header("Location: ../auth/login.php");
    exit();
}

// Login successful
session_regenerate_id(true);

$_SESSION["patient_id"] = $user["patient_id"];
$_SESSION["username"]   = $user["username"];
$_SESSION["email"]      = $user["email"];

// Redirect to dashboard
header("Location: ../pages/dashboard.php");
exit();
