<?php
// Remove medicines while keeping linked records safe.
require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["ADMIN", "SUPERADMIN"]);
?>
<?php
require_once "../config/db.php";
require_once __DIR__ . "/../classes/Notifications.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header("Content-Type: application/json");
$db = new Database();
$connection = $db->getConnection();
$connection->set_charset("utf8mb4");
$connection->query("SET time_zone = '+08:00'");
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Only POST requests are allowed."]);
    exit();
} // Medicine related records
function medicineRelatedRecords($connection, $medicine_id)
{
    // These are the only tables in database.sql that retain medicine IDs.
    $related_tables = ["inventory_transactions", "stock_count_items"];
    foreach ($related_tables as $table) {
        $query = "SELECT COUNT(*) AS total FROM {$table} WHERE medicine_id = ?";
        $stmt = $connection->prepare($query);
        if (!$stmt) {
            throw new Exception("Unable to check related medicine records.");
        }
        $stmt->bind_param("i", $medicine_id);
        $stmt->execute();
        $data_row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ((int) ($data_row["total"] ?? 0) > 0) {
            return true;
        }
    }
    return false;
} // Delete expired medicines
try {
    $connection->set_charset('utf8mb4');
    $connection->begin_transaction();
    if (isset($_POST["delete_all_expired"]) && $_POST["delete_all_expired"] === "1") {
        try {
            $connection->query(
                "UPDATE medicines SET status = 'Expired' WHERE status <> 'Inactive' AND (manual_expired = 1 OR (expiration_date IS NOT NULL AND LEFT(CAST(expiration_date AS CHAR), 7) <= DATE_FORMAT(CURDATE(), '%Y-%m'))) AND status <> 'Expired'",
            );
            $result = $connection->query(
                "SELECT medicine_id, medicine_name, status FROM medicines WHERE status <> 'Inactive' AND (manual_expired = 1 OR (expiration_date IS NOT NULL AND LEFT(CAST(expiration_date AS CHAR), 7) <= DATE_FORMAT(CURDATE(), '%Y-%m'))) FOR UPDATE",
            );
            if (!$result) {
                throw new Exception("Unable to retrieve expired medicines.");
            }
            $deleted = 0;
            $archived = 0;
            while ($medicine = $result->fetch_assoc()) {
                $medicine_id = (int) $medicine["medicine_id"];
                if (medicineRelatedRecords($connection, $medicine_id)) {
                    $sql =
                        "UPDATE medicines SET status='Inactive', updated_at=CURRENT_TIMESTAMP WHERE medicine_id = ?";
                    $stmt = $connection->prepare($sql);
                    if (!$stmt) {
                        throw new Exception("Unable to archive an expired medicine.");
                    }
                    $stmt->bind_param("i", $medicine_id);
                    if (!$stmt->execute()) {
                        throw new Exception("Unable to archive an expired medicine.");
                    }
                    $stmt->close();
                    $archived++;
                    recordActivityNotification($connection, 'medicine', $medicine_id, $medicine['medicine_name'], 'archived');
                } else {
                    $stmt = $connection->prepare("DELETE FROM medicines WHERE medicine_id = ?");
                    if (!$stmt) {
                        throw new Exception("Unable to delete an expired medicine.");
                    }
                    $stmt->bind_param("i", $medicine_id);
                    if (!$stmt->execute()) {
                        throw new Exception("Unable to delete an expired medicine.");
                    }
                    $deleted += $stmt->affected_rows;
                    if ($stmt->affected_rows === 1) {
                        recordActivityNotification($connection, 'medicine', $medicine_id, $medicine['medicine_name'], 'deleted');
                    }
                    $stmt->close();
                }
            }
            $connection->commit();
            echo json_encode([
                "success" => true,
                "action" => "expired_bulk",
                "deleted" => $deleted,
                "archived" => $archived,
                "message" => "Expired medicines removed. {$deleted} permanently deleted and {$archived} marked Inactive because they have existing records.",
            ]);
            exit();
        } catch (Throwable $exception) {
            $connection->rollback();
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Unable to remove expired medicines. Please try again.",
            ]);
            exit();
        }
    } // Delete medicine
    $medicine_id = $_POST["medicine_id"] ?? "";
    if (!ctype_digit((string) $medicine_id) || (int) $medicine_id <= 0) {
        echo json_encode(["success" => false, "message" => "Invalid medicine ID."]);
        exit();
    }
    $medicine_id = (int) $medicine_id;
    $stmt = $connection->prepare(
        "SELECT medicine_id, medicine_name, status FROM medicines WHERE medicine_id = ? LIMIT 1 FOR UPDATE",
    );
    if (!$stmt) {
        echo json_encode(["success" => false, "message" => "Unable to prepare medicine check."]);
        exit();
    }
    $stmt->bind_param("i", $medicine_id);
    $stmt->execute();
    $medicine = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$medicine) {
        echo json_encode(["success" => false, "message" => "Medicine record not found."]);
        exit();
    } // Delete inactive medicine
    if ($medicine["status"] === "Inactive") {
        try {
            if (medicineRelatedRecords($connection, $medicine_id)) {
                http_response_code(409);
                echo json_encode([
                    "success" => false,
                    "message" =>
                        "This medicine is still referenced by stock history and cannot be permanently deleted.",
                ]);
                exit();
            }
        } catch (Throwable $exception) {
            error_log("Medicine delete check: " . $exception->getMessage());
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Unable to check medicine history. Please try again.",
            ]);
            exit();
        }
        $stmt = $connection->prepare("DELETE FROM medicines WHERE medicine_id = ?");
        if (!$stmt) {
            echo json_encode([
                "success" => false,
                "message" => "Unable to prepare permanent deletion.",
            ]);
            exit();
        }
        $stmt->bind_param("i", $medicine_id);
        if (!$stmt->execute()) {
            $error_message = $stmt->error;
            $stmt->close();
            echo json_encode([
                "success" => false,
                "message" =>
                    "This medicine is still referenced by stock history and cannot be permanently deleted.",
            ]);
            exit();
        }
        $deleted = $stmt->affected_rows;
        $stmt->close();
        if ($deleted === 1) {
            recordActivityNotification($connection, 'medicine', $medicine_id, $medicine['medicine_name'], 'deleted');
        }
        $connection->commit();
        echo json_encode([
            "success" => $deleted === 1,
            "action" => "deleted",
            "message" =>
                $deleted === 1
                    ? "Inactive medicine permanently deleted."
                    : "Medicine could not be deleted.",
        ]);
        exit();
    }
    try {
        $has_related_records = medicineRelatedRecords($connection, $medicine_id);
    } catch (Throwable $exception) {
        echo json_encode([
            "success" => false,
            "message" => "Unable to remove expired medicines. Please try again.",
        ]);
        exit();
    }
    if ($has_related_records) {
        $stmt = $connection->prepare("UPDATE medicines
             SET status = 'Inactive', updated_at = CURRENT_TIMESTAMP
             WHERE medicine_id = ?");
        if (!$stmt) {
            echo json_encode([
                "success" => false,
                "message" => "Unable to prepare medicine archive.",
            ]);
            exit();
        }
        $stmt->bind_param("i", $medicine_id);
        if (!$stmt->execute()) {
            $error_message = $stmt->error;
            $stmt->close();
            echo json_encode([
                "success" => false,
                "message" => "Unable to archive this medicine. Please try again.",
            ]);
            exit();
        }
        $stmt->close();
        recordActivityNotification($connection, 'medicine', $medicine_id, $medicine['medicine_name'], 'archived');
        $connection->commit();
        echo json_encode([
            "success" => true,
            "action" => "inactive",
            "message" =>
                "This medicine has existing records, so it was marked as Inactive instead of being permanently deleted.",
        ]);
        exit();
    }
    $stmt = $connection->prepare("DELETE FROM medicines WHERE medicine_id = ?");
    if (!$stmt) {
        echo json_encode(["success" => false, "message" => "Unable to prepare medicine deletion."]);
        exit();
    }
    $stmt->bind_param("i", $medicine_id);
    if (!$stmt->execute()) {
        $error_message = $stmt->error;
        $stmt->close();
        echo json_encode([
            "success" => false,
            "message" =>
                "Unable to delete this medicine. It may still be referenced by system history.",
        ]);
        exit();
    }
    $deleted = $stmt->affected_rows;
    $stmt->close();
    if ($deleted === 1) {
        recordActivityNotification($connection, 'medicine', $medicine_id, $medicine['medicine_name'], 'deleted');
    }
    $connection->commit();
    echo json_encode([
        "success" => $deleted === 1,
        "action" => "deleted",
        "message" =>
            $deleted === 1 ? "Medicine deleted successfully." : "Medicine could not be deleted.",
    ]);
    exit();
} catch (Throwable $error) {
    $connection->rollback();
    error_log('Delete medicine: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to remove the medicine. Please try again.']);
}

