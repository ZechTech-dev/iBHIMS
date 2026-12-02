<?php
require_once __DIR__ . "/access-control.php";
if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST" || !isSameOriginMutation()) {
    http_response_code(403);
    exit("Please submit the request form again.");
}
// Validate and save a public document request using the secured same-origin session.
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/schema-bootstrap.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../pages/documentRequest.php");
    exit();
}

$connection = (new Database())->getConnection();
ensureMergedFeatureTables($connection);
$firstName = trim($_POST["first_name"] ?? "");
$lastName = trim($_POST["last_name"] ?? "");
$middleName = trim($_POST["middle_name"] ?? "");
$address = trim($_POST["address"] ?? "");
$contact = trim($_POST["contact"] ?? "");
$proxyFirstName = trim($_POST["proxy_first_name"] ?? "");
$proxyLastName = trim($_POST["proxy_last_name"] ?? "");
$documentTypeId = (int) ($_POST["document_type_id"] ?? 0);
$natureId = (int) ($_POST["nature_id"] ?? 0);
$copiesInput = trim((string) ($_POST["copies"] ?? ""));
$copies = ctype_digit($copiesInput) ? (int) $copiesInput : 0;

if (
    $firstName === "" ||
    $lastName === "" ||
    $address === "" ||
    !$documentTypeId ||
    !in_array($natureId, [1, 2], true) ||
    $copies < 1 ||
    $copies > 20 ||
    strlen($firstName) > 100 ||
    strlen($lastName) > 100 ||
    strlen($middleName) > 100 ||
    strlen($address) > 500 ||
    strlen($contact) > 30
) {
    $_SESSION["request_error"] = "Please complete all required fields.";
    header("Location: ../pages/documentRequest.php");
    exit();
}

if ($natureId === 2 && ($proxyFirstName === "" || $proxyLastName === "")) {
    $_SESSION["request_error"] = "Please provide the proxy name for an immediate family request.";
    header("Location: ../pages/documentRequest.php");
    exit();
}

$uploadDirectory = __DIR__ . "/../uploads/request-ids";
if (!is_dir($uploadDirectory)) {
    mkdir($uploadDirectory, 0755, true);
}

// Validate and save the uploaded ID image.
function uploadId($field, $directory)
{
    if (empty($_FILES[$field]) || $_FILES[$field]["error"] !== UPLOAD_ERR_OK) {
        return null;
    }

    $upload = $_FILES[$field];
    if (
        $upload["size"] <= 0 ||
        $upload["size"] > 5 * 1024 * 1024 ||
        !is_uploaded_file($upload["tmp_name"])
    ) {
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload["tmp_name"]);
    $allowed = ["image/jpeg" => "jpg", "image/png" => "png"];
    if (!isset($allowed[$mime]) || getimagesize($upload["tmp_name"]) === false) {
        return null;
    }

    $fileName = bin2hex(random_bytes(16)) . "." . $allowed[$mime];
    if (!move_uploaded_file($_FILES[$field]["tmp_name"], $directory . "/" . $fileName)) {
        return null;
    }

    return "uploads/request-ids/" . $fileName;
}

$documentCheck = $connection->prepare(
    "SELECT document_type_id FROM document_types WHERE document_type_id = ? AND is_active = 1",
);
$documentCheck->bind_param("i", $documentTypeId);
$documentCheck->execute();
$typeExists = $documentCheck->get_result()->num_rows === 1;
$documentCheck->close();
$natureCheck = $connection->prepare("SELECT nature_id FROM request_natures WHERE nature_id = ?");
$natureCheck->bind_param("i", $natureId);
$natureCheck->execute();
$natureExists = $natureCheck->get_result()->num_rows === 1;
$natureCheck->close();
if (!$typeExists || !$natureExists) {
    $_SESSION["request_error"] = "Choose a valid document and request type.";
    header("Location: ../pages/documentRequest.php");
    exit();
}

$frontPath = uploadId($natureId === 2 ? "family_id_front" : "personal_id_front", $uploadDirectory);
$backPath = uploadId($natureId === 2 ? "family_id_back" : "personal_id_back", $uploadDirectory);

if (!$frontPath || !$backPath) {
    foreach ([$frontPath, $backPath] as $savedPath) {
        if ($savedPath && is_file(__DIR__ . "/../" . $savedPath)) {
            unlink(__DIR__ . "/../" . $savedPath);
        }
    }
    $_SESSION["request_error"] = "Please upload both sides of a valid ID in JPG or PNG format.";
    header("Location: ../pages/documentRequest.php");
    exit();
}

$patientId = isset($_SESSION["patient_id"]) ? (int) $_SESSION["patient_id"] : null;
if ($patientId !== null) {
    $patientCheck = $connection->prepare(
        "SELECT patient_id FROM patients WHERE patient_id = ? AND is_archived = 0 LIMIT 1",
    );
    $patientCheck->bind_param("i", $patientId);
    $patientCheck->execute();
    $patientExists = $patientCheck->get_result()->num_rows === 1;
    $patientCheck->close();
    if (!$patientExists) {
        $patientId = null;
    }
}
$columns = 'document_type_id, nature_id, requester_first_name, requester_last_name,
    requester_middle_name, requester_address, requester_contact,
    proxy_first_name, proxy_last_name, copies, id_front_path, id_back_path';
$values = "?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?";
$types = "iisssssssiss";
$parameters = [
    $documentTypeId,
    $natureId,
    $firstName,
    $lastName,
    $middleName,
    $address,
    $contact,
    $proxyFirstName,
    $proxyLastName,
    $copies,
    $frontPath,
    $backPath,
];

if ($patientId !== null) {
    $columns = "patient_id, " . $columns;
    $values = "?, " . $values;
    $types = "i" . $types;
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
    );
}

if (!$statement->execute()) {
    $_SESSION["request_error"] = "Unable to save your request. Please try again.";
} else {
    $_SESSION["request_success"] = "Your document request was submitted for review.";
}

header("Location: ../pages/documentRequest.php");
exit();
