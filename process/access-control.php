<?php
// Check login status and role permissions.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get the current username.
function getUsername(): ?string
{
    return $_SESSION["username"] ?? null;
}

// Get the current role.
function getRole(): ?string
{
    return $_SESSION["role"] ?? null;
}

// Check whether the user is logged in.
function isLoggedIn(): bool
{
    return isset($_SESSION["user_id"]);
}

// Check one role.
function isRole(string $role): bool
{
    if (!isset($_SESSION["role"])) {
        return false;
    }

    return strtoupper(trim($_SESSION["role"])) === strtoupper(trim($role));
}

// Check whether the current role is included in the allowed roles.
function hasAnyRole(array $roles): bool
{
    foreach ($roles as $role) {
        if (isRole($role)) {
            return true;
        }
    }

    return false;
}

// Require a logged-in user for a normal page.
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header("Location: ../auth/login.php");
        exit();
    }
}

// Require one of the supplied roles for a normal page.
function requireRole(array $allowedRoles): void
{
    requireLogin();

    if (!hasAnyRole($allowedRoles)) {
        header("Location: ../pages/dashboard.php");
        exit();
    }
}

// Require one of the supplied roles for an API endpoint.
function requireApiRole(array $allowedRoles): void
{
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode([
            "success" => false,
            "message" => "Please log in first."
        ]);
        exit();
    }

    if (!hasAnyRole($allowedRoles)) {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "message" => "You do not have permission to perform this action."
        ]);
        exit();
    }
}

// Admin-level pages and actions.
function requireAdmin(): void
{
    requireRole(["ADMIN", "SUPERADMIN"]);
}

// Pages that are available to all staff roles shown in the main header.
function requireManagement(): void
{
    requireRole([
        "SUPERADMIN",
        "ADMIN",
        "NURSE",
        "BHW"
    ]);
}

?>
