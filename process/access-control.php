<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// Get username
function getUsername(): ?string
{
    return $_SESSION["username"] ?? null;
}


// Get role
function getRole(): ?string
{
    return $_SESSION["role"] ?? null;
}


// Check if user has a specific role


function isRole($role)
{
    if (!isset($_SESSION["role"])) {
        return false;
    }

    return strtoupper($_SESSION["role"]) == strtoupper($role);
}



// Require Admin or Super Admin
function requireAdmin(): void
{
    if (
        !isRole("ADMIN") &&
        !isRole("SUPER ADMIN")
    ) {
        header("Location: ../pages/dashboard.php");
        exit();
    }
}


// Require Management access
function requireManagement(): void
{
    $allowedRoles = [
        "SUPER ADMIN",
        "ADMIN",
        "NURSE",
        "BHW",
        "BARANGAY CAPTAIN"
    ];

    if (
        !isset($_SESSION["role"]) ||
        !in_array($_SESSION["role"], $allowedRoles, true)
    ) {
        header("Location: ../pages/dashboard.php");
        exit();
    }
}

?>