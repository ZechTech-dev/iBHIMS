<?php

session_start();



require_once "../config/db.php";
if(isset($_SESSION['user_id'])){

header("Location: ../pages/dashboard.php");
}

$db = new Database();
$connection = $db->getConnection();

$login = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";



// Check if fields are empty
if (empty($login) || empty($password)) {
    $_SESSION["error"] = "Please enter your username and password.";
    header("Location: ../auth/login.php");
    exit();
}

// Get the user
$sql = "SELECT user_id, role_id, username, email, password_hash, first_name, last_name, status
        FROM  users
        WHERE username = ? OR email = ?
        
       LIMIT 1";

$stmt = $connection->prepare($sql);

if (!$stmt) {
    $_SESSION["error"] = "Unable to process login.";
    header("Location: ../auth/login.php");
    exit();
}

$stmt->bind_param("ss", $login, $login);
$stmt->execute();

$result = $stmt->get_result();

// Check if user exists
if ($result->num_rows == 0) {
    $_SESSION["error"] = "Invalid username or password.";
    header("Location: ../auth/login.php");
    exit();
}

$user = $result->fetch_assoc();

// Check account status
if (strtoupper($user["status"]) != "ACTIVE") {
    $_SESSION["error"] = "Your account is inactive.";
    header("Location: ../auth/login.php");
    exit();
}

// Check password
if (md5($password) != $user["password_hash"]) {
    $_SESSION["error"] = "Invalid username or password.";
    header("Location: ../auth/login.php");
    exit();
}

// Get the user's role
$roles = [
    1 => "SUPERADMIN",
    2 => "ADMIN",
    3 => "NURSE",
    4 => "BHW"
];

$roleId = (int)$user["role_id"];

if (!isset($roles[$roleId])) {
    $_SESSION["error"] = "Invalid user role.";
    header("Location: ../auth/login.php");
    exit();
}

$role = strtoupper($roles[$roleId]);

// Start a new session
session_regenerate_id(true);

// Save user information
$_SESSION["user"] = $user["username"];
$_SESSION["user_id"] = $user["user_id"];
$_SESSION["username"] = $user["username"];
$_SESSION["email"] = $user["email"];
$_SESSION["role_id"] = $roleId;
$_SESSION["role"] = $role;

// Find patient record
$patient = $connection->prepare(
    "SELECT patient_id FROM patients WHERE user_id = ? LIMIT 1"
);

if ($patient) {
    $patient->bind_param("i", $user["user_id"]);
    $patient->execute();

    $patientResult = $patient->get_result();

    if ($patientResult->num_rows > 0) {
        $patientRow = $patientResult->fetch_assoc();
        $_SESSION["patient_id"] = $patientRow["patient_id"];
    }
}

// Go to dashboard
header("Location: ../pages/dashboard.php");
exit();

?>