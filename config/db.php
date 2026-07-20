<?php
$host = "localhost";
$user = "root";
$password = "Zech12345@";
$dbname = "iBHIMS";

$connection = mysqli_connect($host, $user, $password, $dbname);

    if (!$connection) {
        die("Database Connection Failed: " . mysqli_connect_error());
    } 

    else {
        printf("Connected na cuh");
    }
