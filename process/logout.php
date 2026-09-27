<?php
// Manage logout.
session_start();  

session_unset();  
session_destroy(); 


header("Location: ../auth/login.php");
exit();
?>
