<?php
// Manage delete-expired-medicines.
require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["ADMIN", "SUPERADMIN"]);
?>
<?php

require_once '../config/db.php';

header('Content-Type: application/json');

$db = new Database();
$connection = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Only POST requests are allowed.'
    ]);

    exit;
}

$query = "
    UPDATE medicines
    SET status = 'Inactive'
    WHERE status = 'Expired'
       OR (
            expiration_date IS NOT NULL
            AND LAST_DAY(expiration_date) < CURDATE()
            AND status != 'Inactive'
       )
";

if (!$connection->query($query)) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' =>
            'Unable to mark expired medicines as Inactive: ' .
            $connection->error
    ]);

    exit;
}

$affected = $connection->affected_rows;

if ($affected === 0) {

    echo json_encode([
        'success' => true,
        'affected_rows' => 0,
        'message' => 'There are no expired medicines to mark as Inactive.'
    ]);

    exit;
}

echo json_encode([
    'success' => true,
    'affected_rows' => $affected,
    'message' =>
        $affected .
        ' expired medicine(s) have been marked as Inactive.'
]);

?>
