<?php

require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["SUPERADMIN", "ADMIN", "NURSE", "BHW", "BARANGAYCAPTAIN"]);
require_once __DIR__ . "/../config/db.php";

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "GET") {
    header("Allow: GET");
    http_response_code(405);
    exit();
}
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
$side = (string) ($_GET["side"] ?? "");
if (!$id || !in_array($side, ["front", "back"], true)) {
    http_response_code(400);
    exit("Invalid file request.");
}
$column = $side === "front" ? "id_front_path" : "id_back_path";
try {
    $connection = (new Database())->getConnection();
    $statement = $connection->prepare(
        "SELECT {$column} AS path FROM document_requests WHERE request_id = ? LIMIT 1",
    );
    $statement->bind_param("i", $id);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    $statement->close();
    $directory = realpath(__DIR__ . "/../uploads/request-ids");
    $path = $row && is_string($row["path"]) ? realpath(__DIR__ . "/../" . $row["path"]) : false;
    if (
        !$directory ||
        !$path ||
        !str_starts_with($path, $directory . DIRECTORY_SEPARATOR) ||
        !is_file($path)
    ) {
        http_response_code(404);
        exit("Verification image not found.");
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (!in_array($mime, ["image/jpeg", "image/png"], true)) {
        http_response_code(415);
        exit("Unsupported verification image.");
    }
    header("Content-Type: " . $mime);
    header("Content-Length: " . filesize($path));
    header(
        'Content-Disposition: inline; filename="verification-' .
            $side .
            "." .
            ($mime === "image/png" ? "png" : "jpg") .
            '"',
    );
    header("Cache-Control: private, no-store, max-age=0");
    header("X-Content-Type-Options: nosniff");
    readfile($path);
} catch (Throwable $error) {
    error_log("Request file: " . $error->getMessage());
    http_response_code(500);
    exit("Unable to retrieve this verification image.");
}
