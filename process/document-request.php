<?php
// Validate and save a document request.
require_once __DIR__ . "/access-control.php";
requireLogin();
?>
<?php

session_start();
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/documentRequest.php');
    exit;
}

$connection = (new Database())->getConnection();
$firstName = trim($_POST['first_name'] ?? '');
$lastName = trim($_POST['last_name'] ?? '');
$middleName = trim($_POST['middle_name'] ?? '');
$address = trim($_POST['address'] ?? '');
$contact = trim($_POST['contact'] ?? '');
$email = trim($_POST['email'] ?? '');
$proxyFirstName = trim($_POST['proxy_first_name'] ?? '');
$proxyLastName = trim($_POST['proxy_last_name'] ?? '');
$documentTypeId = (int) ($_POST['document_type_id'] ?? 0);
$natureId = (int) ($_POST['nature_id'] ?? 0);
$copies = max(1, (int) ($_POST['copies'] ?? 1));

if ($firstName === '' || $lastName === '' || $address === '' || !$documentTypeId || !$natureId) {
    $_SESSION['request_error'] = 'Please complete all required fields.';
    header('Location: ../pages/documentRequest.php');
    exit;
}

if ($natureId === 2 && ($proxyFirstName === '' || $proxyLastName === '')) {
    $_SESSION['request_error'] = 'Please provide the proxy name for an immediate family request.';
    header('Location: ../pages/documentRequest.php');
    exit;
}

$uploadDirectory = __DIR__ . '/../uploads/request-ids';
if (!is_dir($uploadDirectory)) {
    mkdir($uploadDirectory, 0755, true);
}

// Validate and save the uploaded ID image.
function uploadId($field, $directory)
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $extension = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ['jpg', 'jpeg', 'png'], true) || $_FILES[$field]['size'] > 5 * 1024 * 1024) {
        return null;
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $directory . '/' . $fileName)) {
        return null;
    }

    return 'uploads/request-ids/' . $fileName;
}

$frontPath = uploadId('personal_id_front', $uploadDirectory) ?: uploadId('family_id_front', $uploadDirectory);
$backPath = uploadId('personal_id_back', $uploadDirectory) ?: uploadId('family_id_back', $uploadDirectory);

if (!$frontPath || !$backPath) {
    $_SESSION['request_error'] = 'Please upload both sides of a valid ID in JPG or PNG format.';
    header('Location: ../pages/documentRequest.php');
    exit;
}

$patientId = isset($_SESSION['patient_id']) ? (int) $_SESSION['patient_id'] : null;
$columns = 'document_type_id, nature_id, requester_first_name, requester_last_name,
    requester_middle_name, requester_address, requester_contact, requester_email,
    proxy_first_name, proxy_last_name, copies, id_front_path, id_back_path';
$values = '?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?';
$types = 'iissssssssiss';
$parameters = [
    $documentTypeId, $natureId, $firstName, $lastName, $middleName, $address,
    $contact, $email, $proxyFirstName, $proxyLastName, $copies, $frontPath, $backPath
];

if ($patientId !== null) {
    $columns = 'patient_id, ' . $columns;
    $values = '?, ' . $values;
    $types = 'i' . $types;
    array_unshift($parameters, $patientId);
}

$statement = $connection->prepare("INSERT INTO document_requests ($columns) VALUES ($values)");
if ($patientId !== null) {
    $statement->bind_param(
        $types,
        $parameters[0],
        $parameters[1],
        $parameters[2],
        $parameters[3],
        $parameters[4],
        $parameters[5],
        $parameters[6],
        $parameters[7],
        $parameters[8],
        $parameters[9],
        $parameters[10],
        $parameters[11],
        $parameters[12],
        $parameters[13]
    );
} else {
    $statement->bind_param(
        $types,
        $parameters[0],
        $parameters[1],
        $parameters[2],
        $parameters[3],
        $parameters[4],
        $parameters[5],
        $parameters[6],
        $parameters[7],
        $parameters[8],
        $parameters[9],
        $parameters[10],
        $parameters[11],
        $parameters[12]
    );
}

if (!$statement->execute()) {
    $_SESSION['request_error'] = 'Unable to save your request. Please try again.';
} else {
    $_SESSION['request_success'] = 'Your document request was submitted for review.';
}

header('Location: ../pages/documentRequest.php');
exit;
