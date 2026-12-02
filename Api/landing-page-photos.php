<?php
require_once __DIR__ . "/../process/access-control.php";
require_once __DIR__ . "/../classes/LandingPagePhotos.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

requireApiRole(["ADMIN", "SUPERADMIN"]);

function landingPhotoError(int $status, string $message): void
{
    http_response_code($status);
    echo json_encode(["success" => false, "message" => $message]);
    exit();
}

function landingPhotoUpload(array $file, string $prefix): string
{
    if (($file["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        landingPhotoError(422, "One of the selected images could not be uploaded.");
    }

    $size = (int) ($file["size"] ?? 0);
    if ($size <= 0 || $size > 5 * 1024 * 1024 || !is_uploaded_file($file["tmp_name"])) {
        landingPhotoError(422, "Each image must be 5 MB or smaller.");
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);
    $allowed = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp",
    ];

    if (!isset($allowed[$mime]) || getimagesize($file["tmp_name"]) === false) {
        landingPhotoError(422, "Only valid JPG, PNG, and WebP images are allowed.");
    }

    $directory = __DIR__ . "/../uploads/landing-page";
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
        throw new RuntimeException("Unable to create the landing page upload folder.");
    }

    $safePrefix = preg_replace("/[^a-zA-Z0-9_-]/", "-", $prefix);
    $filename = $safePrefix . "-" . bin2hex(random_bytes(8)) . "." . $allowed[$mime];
    $target = $directory . "/" . $filename;

    if (!move_uploaded_file($file["tmp_name"], $target)) {
        throw new RuntimeException("Unable to save an uploaded landing page image.");
    }

    return "/iBHIMS/uploads/landing-page/" . $filename;
}

function landingPhotoFiles(string $field): array
{
    if (!isset($_FILES[$field])) {
        return [];
    }

    $files = $_FILES[$field];
    if (!is_array($files["name"])) {
        return [$files];
    }

    $result = [];
    foreach ($files["name"] as $index => $name) {
        if (($files["error"][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        $result[] = [
            "name" => $name,
            "type" => $files["type"][$index] ?? "",
            "tmp_name" => $files["tmp_name"][$index] ?? "",
            "error" => $files["error"][$index] ?? UPLOAD_ERR_NO_FILE,
            "size" => $files["size"][$index] ?? 0,
        ];
    }

    return $result;
}

function deleteManagedLandingPhoto(string $path): void
{
    $prefix = "/iBHIMS/uploads/landing-page/";
    if (strpos($path, $prefix) !== 0) {
        return;
    }

    $filename = basename($path);
    $fullPath = __DIR__ . "/../uploads/landing-page/" . $filename;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

$manager = new LandingPagePhotos();

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    echo json_encode(["success" => true, "photos" => $manager->getPhotos()]);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: GET, POST");
    landingPhotoError(405, "Method not allowed.");
}

try {
    $photos = $manager->getPhotos();
    $oldFilesToDelete = [];

    $fixed = [
        "hero_background" => "hero",
        "health_center_photo" => "health-center",
        "projects_banner" => "projects-banner",
    ];

    foreach ($fixed as $field => $prefix) {
        if (
            !isset($_FILES[$field]) ||
            ($_FILES[$field]["error"] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE
        ) {
            continue;
        }

        $oldFilesToDelete[] = $photos[$field];
        $photos[$field] = landingPhotoUpload($_FILES[$field], $prefix);
    }

    $removeIds = array_filter(
        array_map("trim", explode(",", (string) ($_POST["remove_gallery"] ?? ""))),
    );
    $removeLookup = array_fill_keys($removeIds, true);
    $updatedGallery = [];

    foreach ($photos["project_gallery"] as $photo) {
        $id = preg_replace("/[^a-zA-Z0-9_-]/", "", (string) $photo["id"]);
        $path = (string) $photo["path"];

        if (isset($removeLookup[$id])) {
            $oldFilesToDelete[] = $path;
            continue;
        }

        $field = "gallery_replace_" . $id;
        if (
            isset($_FILES[$field]) &&
            ($_FILES[$field]["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ) {
            $oldFilesToDelete[] = $path;
            $path = landingPhotoUpload($_FILES[$field], "gallery");
        }

        $updatedGallery[] = ["id" => $id, "path" => $path];
    }

    $newGalleryFiles = landingPhotoFiles("new_gallery");
    if (count($updatedGallery) + count($newGalleryFiles) > 12) {
        landingPhotoError(422, "The project gallery can contain up to 12 photos.");
    }

    foreach ($newGalleryFiles as $file) {
        $updatedGallery[] = [
            "id" => "gallery_" . bin2hex(random_bytes(6)),
            "path" => landingPhotoUpload($file, "gallery"),
        ];
    }

    if (!$updatedGallery) {
        landingPhotoError(422, "Keep at least one photo in the project gallery.");
    }

    $photos["project_gallery"] = array_values($updatedGallery);
    $manager->savePhotos($photos);

    foreach (array_unique($oldFilesToDelete) as $oldPath) {
        if (
            !in_array(
                $oldPath,
                [
                    $photos["hero_background"],
                    $photos["health_center_photo"],
                    $photos["projects_banner"],
                ],
                true,
            )
        ) {
            $stillUsed = false;
            foreach ($photos["project_gallery"] as $photo) {
                if ($photo["path"] === $oldPath) {
                    $stillUsed = true;
                    break;
                }
            }
            if (!$stillUsed) {
                deleteManagedLandingPhoto($oldPath);
            }
        }
    }

    echo json_encode([
        "success" => true,
        "message" => "Landing page photos updated.",
        "photos" => $photos,
    ]);
} catch (Throwable $error) {
    error_log("Landing page photos: " . $error->getMessage());
    landingPhotoError(500, "Unable to update landing page photos.");
}
