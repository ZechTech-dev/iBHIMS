<?php
// Manage delete-expired-medicines.
require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["ADMIN", "SUPERADMIN"]);
?>
<?php
require_once '../config/db.php';
require_once __DIR__ . '/../classes/Notifications.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

header('Content-Type: application/json');

$db = new Database();
$connection = $db->getConnection();
$connection->set_charset('utf8mb4');
$connection->query("SET time_zone = '+08:00'");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Only POST requests are allowed.'
    ]);
    exit;
}

try {
    $connection->begin_transaction();
    $medicines = $connection->query("SELECT medicine_id, medicine_name FROM medicines
        WHERE status <> 'Inactive'
          AND (status = 'Expired'
            OR (expiration_date IS NOT NULL
                AND LEFT(CAST(expiration_date AS CHAR), 7) < DATE_FORMAT(CURDATE(), '%Y-%m')))
        FOR UPDATE");
    $query = "
        UPDATE medicines
        SET status = 'Inactive'
        WHERE status = 'Expired'
           OR (
                expiration_date IS NOT NULL
                AND LEFT(CAST(expiration_date AS CHAR), 7) < DATE_FORMAT(CURDATE(), '%Y-%m')
                AND status != 'Inactive'
           )
    ";

    if (!$connection->query($query)) {
        throw new RuntimeException('Unable to mark expired medicines as Inactive.');
    }

    $affected = $connection->affected_rows;
    while ($medicine = $medicines->fetch_assoc()) {
        recordActivityNotification($connection, 'medicine', (int) $medicine['medicine_id'], $medicine['medicine_name'], 'archived');
    }
    $connection->commit();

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
        'message' => $affected . ' expired medicine(s) have been marked as Inactive.'
    ]);
} catch (Throwable $error) {
    if ($connection->in_transaction) {
        $connection->rollback();
    }
    error_log('Archive expired medicines: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to archive expired medicines. Please try again.']);
}
