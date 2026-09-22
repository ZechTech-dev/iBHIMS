<?php

// Role check
// get username
function getUsername(): ?string
{
    return $_SESSION["username"] ?? null;
}

// get role
function getRole()
{
    return $_SESSION["role"] ?? null;
}

// is role
function isRole($role)
{
    return isset($_SESSION["role"])
        && $_SESSION["role"] === $role;
}


// require admin
function requireAdmin()
{

    if (!isRole("admin") &&
        !isRole("superadmin")) {

        header("Location: ../pages/dashboard.php");
        exit();
    }
}


// require management
function requireManagement()
{

    if (
        !isRole("superAdmin") &&
        !isRole("admin") &&
        !isRole("nurse") &&
        !isRole("baranggayCaptain") &&
        !isRole("BHW")
    ) {

        header("Location: ../pages/dashboard.php");
        exit();
    }
}

?>