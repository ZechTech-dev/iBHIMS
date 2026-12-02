<?php
// Manage register-process. 

include '../config/db.php';

$db = new Database;
$connection = $db->getConnection();

if($_SERVER["REQUEST_METHOD"] == "POST"){

 $firstname = $_POST['firstname'];
 $lastname = $_POST['lastname'];
 $contact_info = $_POST['contact_information'];
 $security_questions = $_POST['security_question'];

}

?>
