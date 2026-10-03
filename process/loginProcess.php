<?php
// Check login details using the shared secure session configuration.
require_once __DIR__ . "/access-control.php";
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isSameOriginMutation()) {
    http_response_code(403);
    exit("This request could not be verified. Reload the page and try again.");
}

require_once __DIR__ . "/../config/db.php";

if (isset($_SESSION["user_id"])) {
    header("Location: ../pages/dashboard.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$connection = $db->getConnection();

$login = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";
$_SESSION["old_username"] = $login;

if ($login === "" || $password === "") {
    $_SESSION["error"] = "Please enter your username and password.";
    header("Location: ../auth/login.php");
    exit();
}

$sql = "SELECT
            u.user_id,
            u.role_id,
            r.role_name,
            u.username,
            u.password_hash,
            u.first_name,
            u.last_name,
            u.status
        FROM users u
        INNER JOIN roles r ON r.role_id = u.role_id
        WHERE u.username = ?
        LIMIT 1";

$stmt = $connection->prepare($sql);

if (!$stmt) {
    $_SESSION["error"] = "Unable to process login.";
    header("Location: ../auth/login.php");
    exit();
}

$stmt->bind_param("s", $login);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $_SESSION["error"] = "Invalid username or password.";
    header("Location: ../auth/login.php");
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

if (strtoupper($user["status"]) !== "ACTIVE") {
    $_SESSION["error"] = "Your account is inactive.";
    header("Location: ../auth/login.php");
    exit();
}

// Passwords are stored using PHP password_hash().
// password_verify() makes sure the password entered here matches
// the current password_hash stored in the database.
if (!password_verify($password, $user["password_hash"])) {
    $_SESSION["error"] = "Invalid username or password.";
    header("Location: ../auth/login.php");
    exit();
}

// Re-hash automatically when PHP recommends a stronger password hash.
if (password_needs_rehash($user["password_hash"], PASSWORD_DEFAULT)) {
    $newPasswordHash = password_hash($password, PASSWORD_DEFAULT);
    $updatePassword = $connection->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");

    if ($updatePassword) {
        $updatePassword->bind_param("si", $newPasswordHash, $user["user_id"]);
        $updatePassword->execute();
        $updatePassword->close();
    }
}

// Convert the database role name to one consistent value used by the header,
// pages, and APIs. The role itself still comes from the roles table.
$roleName = strtoupper(trim($user["role_name"]));
$roleName = str_replace([" ", "-"], "", $roleName);

$roleAliases = [
    "SUPERADMINISTRATOR" => "SUPERADMIN",
    "ADMINISTRATOR" => "ADMIN",
    "BARANGAYCAPTAIN" => "BARANGAYCAPTAIN",
];

$role = $roleAliases[$roleName] ?? $roleName;

$allowedRoles = ["SUPERADMIN", "ADMIN", "NURSE", "BHW", "BARANGAYCAPTAIN"];

if (!in_array($role, $allowedRoles, true)) {
    $_SESSION["error"] = "Invalid user role.";
    header("Location: ../auth/login.php");
    exit();
}

session_regenerate_id(true);
$_SESSION["last_activity"] = time();

$_SESSION["user"] = $user["username"];
$_SESSION["user_id"] = $user["user_id"];
$_SESSION["username"] = $user["username"];
$_SESSION["role_id"] = (int) $user["role_id"];
$_SESSION["role"] = $role;
unset($_SESSION["old_username"]);

header("Location: ../pages/dashboard.php");
exit();
