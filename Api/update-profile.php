<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function failProfileUpdate(int $status, string $message): void
{
    http_response_code($status);
    echo json_encode(['error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    failProfileUpdate(405, 'Method not allowed.');
}
if (empty($_SESSION['user_id'])) {
    failProfileUpdate(401, 'Please log in to update your profile.');
}

$fullName = trim((string) ($_POST['fullName'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$contact = trim((string) ($_POST['contactNumber'] ?? ''));
$dob = trim((string) ($_POST['dob'] ?? ''));
$sex = trim((string) ($_POST['sex'] ?? ''));

if ($fullName === '' || $email === '') {
    failProfileUpdate(422, 'Enter a full name and email address.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    failProfileUpdate(422, 'Enter a valid email address.');
}
if (strlen($contact) > 30 || strlen($fullName) > 300 || strlen($address) > 65535) {
    failProfileUpdate(422, 'One or more fields are too long.');
}
if ($dob !== '') {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dob);
    if (!$date || $date->format('Y-m-d') !== $dob || $date > new DateTimeImmutable('today')) {
        failProfileUpdate(422, 'Enter a valid date of birth.');
    }
}
$sex = $sex === '' ? null : $sex;
if ($sex !== null && !in_array($sex, ['Male', 'Female', 'Other'], true)) {
    failProfileUpdate(422, 'Select a valid sex.');
}
$dob = $dob === '' ? null : $dob;
$address = $address === '' ? null : $address;
$contact = $contact === '' ? null : $contact;

$photo = $_FILES['avatar'] ?? null;
$extension = null;
if (($_POST['avatarExpected'] ?? '') === '1' && $photo === null) {
    failProfileUpdate(422, 'Photo was not received. Please select it again.');
}
if ($photo !== null) {
    if ($photo['error'] !== UPLOAD_ERR_OK) {
        failProfileUpdate(422, 'Unable to upload photo. Check the file size and try again.');
    }
    if ($photo['size'] <= 0 || $photo['size'] >= 5 * 1024 * 1024 || !is_uploaded_file($photo['tmp_name'])) {
        failProfileUpdate(422, 'Choose an image under 5 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($photo['tmp_name']);
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    if (!isset($types[$mime]) || getimagesize($photo['tmp_name']) === false) {
        failProfileUpdate(422, 'Choose a valid JPG, PNG, GIF, or WebP image.');
    }
    $extension = $types[$mime];
}

require_once __DIR__ . '/../config/db.php';

try {
    $connection = (new Database())->getConnection();
    $userId = (int) $_SESSION['user_id'];
    $current = $connection->prepare('SELECT first_name, middle_name, last_name, profile_picture FROM users WHERE user_id = ? LIMIT 1');
    $current->bind_param('i', $userId);
    $current->execute();
    $user = $current->get_result()->fetch_assoc();
    if (!$user) {
        failProfileUpdate(404, 'Profile not found.');
    }

    $existingName = trim(implode(' ', array_filter([$user['first_name'], $user['middle_name'], $user['last_name']])));
    $first = $user['first_name'];
    $middle = $user['middle_name'];
    $last = $user['last_name'];
    if ($fullName !== $existingName) {
        $parts = preg_split('/\s+/u', $fullName);
        if (count($parts) < 2) {
            failProfileUpdate(422, 'Enter at least a first and last name.');
        }
        $first = array_shift($parts);
        $last = array_pop($parts);
        $middle = $parts ? implode(' ', $parts) : null;
        if (strlen($first) > 100 || strlen($last) > 100 || strlen((string) $middle) > 100) {
            failProfileUpdate(422, 'Name is too long.');
        }
    }

    $newPicture = $user['profile_picture'];
    $newFile = null;
    if ($photo !== null) {
        $directory = __DIR__ . '/../uploads/profile-pictures';
        if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
            throw new RuntimeException('Unable to create photo directory.');
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $newFile = $directory . '/' . $filename;
        if (!move_uploaded_file($photo['tmp_name'], $newFile)) {
            throw new RuntimeException('Unable to save uploaded photo.');
        }
        $newPicture = 'uploads/profile-pictures/' . $filename;
    }

    try {
        $statement = $connection->prepare(
            'UPDATE users SET first_name = ?, middle_name = ?, last_name = ?, birth_date = ?, sex = ?,
                    address = ?, email = ?, contact_no = ?, profile_picture = ? WHERE user_id = ?'
        );
        $statement->bind_param('sssssssssi', $first, $middle, $last, $dob, $sex, $address, $email, $contact, $newPicture, $userId);
        $statement->execute();
    } catch (Throwable $error) {
        if ($newFile !== null) {
            unlink($newFile);
        }
        throw $error;
    }

    // Remove the replaced photo only after the new path is saved in the database.
    $oldPicture = $user['profile_picture'];
    if ($newFile !== null && is_string($oldPicture)
        && preg_match('#^uploads/profile-pictures/[a-f0-9]{32}\.(?:jpg|png|gif|webp)$#i', $oldPicture)
        && $oldPicture !== $newPicture) {
        $oldFile = __DIR__ . '/../' . $oldPicture;
        if (is_file($oldFile) && !unlink($oldFile)) {
            error_log('Unable to remove replaced profile photo: ' . $oldFile);
        }
    }

    $_SESSION['email'] = $email;
    echo json_encode(['message' => 'Profile updated.']);
} catch (mysqli_sql_exception $error) {
    if ($error->getCode() === 1062) {
        failProfileUpdate(409, 'That email address is already in use.');
    }
    error_log($error);
    failProfileUpdate(500, 'Unable to update profile.');
} catch (Throwable $error) {
    error_log($error);
    failProfileUpdate(500, 'Unable to update profile.');
}
