<?php

//get username
function getUsername(): ?string
{
    return $_SESSION["username"] ?? null;
}

//get user_role
function getRole()
{
    return $_SESSION["role"] ?? null;
}

//check role
function isRole($role)
{
    return isset($_SESSION["role"])
        && $_SESSION["role"] === $role;
}


//admin access

function requireAdmin()
{

    if (!isRole("admin") &&
        !isRole("superadmin")) {

        header("Location: ../pages/dashboard.php");
        exit();
    }
}


//admin and manager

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