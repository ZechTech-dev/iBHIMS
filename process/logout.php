<?php

require_once __DIR__ . "/access-control.php";
requireLogin();

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST" || !isSameOriginMutation()) {
    http_response_code(403);
    exit("Please submit the logout form again.");
}

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), "", [
        "expires" => time() - 42000,
        "path" => $params["path"] ?: "/",
        "domain" => $params["domain"],
        "secure" => $params["secure"],
        "httponly" => $params["httponly"],
        "samesite" => $params["samesite"] ?? "Lax",
    ]);
}
session_destroy();
header("Location: ../auth/login.php");
exit();
