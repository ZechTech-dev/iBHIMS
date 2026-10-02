<?php
// Run with: php tests/notifications.php
// Uses a disposable database with empty copies of the application's tables.
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../classes/Notifications.php';

$db = (new Database(true))->getConnection();
$source = $db->query('SELECT DATABASE()')->fetch_row()[0];
$testDatabase = 'ibhims_notifications_test_' . bin2hex(random_bytes(6));
$originalDatabaseEnv = getenv('IBHIMS_DB_NAME');
$checks = 0;

function check(bool $ok, string $description): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($description);
    $checks++;
}

function scalar(string $sql): mixed
{
    global $db;
    return $db->query($sql)->fetch_row()[0];
}

function eventCount(): int
{
    return (int) scalar('SELECT COUNT(*) FROM activity_notifications');
}

function endpoint(string $path, array $post = [], array $query = [], string $role = 'SUPERADMIN', int $actor = 1): array
{
    $root = dirname(__DIR__);
    $bootstrap = 'session_save_path(sys_get_temp_dir()); session_start();' .
        'register_shutdown_function(function () { session_destroy(); });' .
        '$_SESSION = ' . var_export(['user_id' => $actor, 'role' => $role, 'role_id' => 1], true) . ';' .
        '$_SERVER["REQUEST_METHOD"] = ' . var_export($post ? 'POST' : 'GET', true) . ';' .
        '$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["HTTP_ORIGIN"] = "http://localhost";' .
        '$_POST = ' . var_export($post, true) . '; $_GET = ' . var_export($query, true) . ';' .
        'chdir(' . var_export(dirname($root . '/' . $path), true) . ');' .
        'require ' . var_export($root . '/' . $path, true) . ';';
    $process = proc_open([PHP_BINARY, '-r', $bootstrap], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $output = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($process);
    if ($exit !== 0) throw new RuntimeException("$path failed: $errors");
    if ($path === 'process/add-medicine.php') return [];
    $result = json_decode($output, true);
    if (!is_array($result)) throw new RuntimeException("Invalid response from $path: $output $errors");
    return $result;
}

try {
    $db->query("CREATE DATABASE `$testDatabase`");
    $tables = $db->query('SHOW TABLES')->fetch_all(MYSQLI_NUM);
    foreach ($tables as [$table]) {
        $sourceId = str_replace('`', '``', $source);
        $tableId = str_replace('`', '``', $table);
        $db->query("CREATE TABLE `$testDatabase`.`$tableId` LIKE `$sourceId`.`$tableId`");
    }
    $db->select_db($testDatabase);
    putenv('IBHIMS_DB_NAME=' . $testDatabase);
    $db->query(file_get_contents(__DIR__ . '/../config/migrations/20260930_activity_notifications.sql'));
    $db->query("INSERT INTO users (user_id, username, password_hash, first_name, last_name, birth_date)
        VALUES (1, 'notification_test', 'unused', 'Test', 'Staff', '1990-01-01')");
    $db->query("INSERT INTO medicine_categories (category_id, category_name) VALUES (1, 'Test category')");
    $db->query("INSERT INTO puroks (purok_id, purok_name) VALUES (1, 'Test purok')");
    $db->query("INSERT INTO consultation_statuses (status_id, status_name)
        VALUES (1, 'Done'), (2, 'For follow up'), (3, 'For Follow-up')");
    $db->query("INSERT INTO consultation_types (consultation_type_id, type_name)
        VALUES (1, 'Blood Sugar'), (5, 'Child Immunization')");

    $medicine = ['medicineName' => 'Test Medicine', 'genericName' => 'Test Generic', 'category' => '1',
        'status' => 'In Stock', 'dosage' => '10mg', 'unit' => 'tablet', 'quantity' => '50',
        'reorderLevel' => '20', 'expirationDate' => '2099-12'];
    endpoint('process/add-medicine.php', $medicine);
    $medicineId = (int) scalar('SELECT medicine_id FROM medicines LIMIT 1');
    check(eventCount() === 1 && scalar('SELECT action FROM activity_notifications LIMIT 1') === 'added', 'Medicine creation records an event');
    check(scalar('SELECT actor_name FROM activity_notifications LIMIT 1') === 'Test Staff', 'Events identify the acting user');
    $medicine['medicine_id'] = (string) $medicineId;
    $medicine['genericName'] = 'Updated Generic';
    check(endpoint('Api/update-medicine.php', $medicine)['success'], 'Medicine edit succeeds');
    check(eventCount() === 2, 'Medicine edit records an event');
    endpoint('Api/update-medicine.php', $medicine);
    check(eventCount() === 2, 'Unchanged medicine does not generate another event');
    endpoint('Api/update-medicine.php', ['medicine_id' => $medicineId, 'quantity' => '4'], [], 'BHW');
    check(eventCount() === 3, 'BHW stock edits record an event');
    endpoint('Api/update-medicine.php', ['medicine_id' => $medicineId, 'quantity' => '4'], [], 'BHW');
    check(eventCount() === 3, 'Unchanged stock generates no event');
    check(!endpoint('Api/delete-medicine.php', ['medicine_id' => $medicineId], [], 'BHW')['success'], 'Unauthorized deletion is rejected');
    check(eventCount() === 3, 'Rejected action generates no event');
    check(!endpoint('Api/update-medicine.php', $medicine, [], 'SUPERADMIN', 999999)['success'], 'Notification failure fails the write');
    check((int) scalar("SELECT stock_units FROM medicines WHERE medicine_id = $medicineId") === 4 && eventCount() === 3, 'Failed event rolls back the medicine change');
    check(endpoint('Api/delete-medicine.php', ['medicine_id' => $medicineId])['success'], 'Medicine deletion succeeds');
    check(eventCount() === 4 && (int) scalar('SELECT COUNT(*) FROM medicines') === 0, 'Deletion preserves its activity notification');

    $db->query("INSERT INTO medicines (medicine_id, medicine_name, category_id, status, expiration_date)
        VALUES (10001, 'Expired Free', 1, 'Expired', '2020-01-01'),
               (10002, 'Expired Linked', 1, 'Expired', '2020-01-01')");
    $db->query("INSERT INTO inventory_transactions (medicine_id, user_id, transaction_type, quantity_changed)
        VALUES (10002, 1, 'Adjustment', 1)");
    $bulk = endpoint('Api/delete-medicine.php', ['delete_all_expired' => '1']);
    check($bulk['success'] && $bulk['deleted'] === 1 && $bulk['archived'] === 1, 'Bulk removal deletes or archives according to linked records');
    check(eventCount() === 6, 'Bulk removal records an event for each medicine');
    endpoint('Api/delete-medicine.php', ['delete_all_expired' => '1']);
    check(eventCount() === 6, 'Repeating an empty bulk deletion generates no event');
    $db->query("INSERT INTO medicines (medicine_id, medicine_name, category_id, status, expiration_date)
        VALUES (10003, 'Archive Expired', 1, 'Expired', '2020-01-01')");
    check(endpoint('Api/delete-expired-medicines.php', ['run' => '1'])['success'], 'Alternate expiry endpoint succeeds');
    check(eventCount() === 7 && scalar('SELECT status FROM medicines WHERE medicine_id = 10003') === 'Inactive', 'Alternate expiry endpoint records its archive');

    for ($id = 1; $id <= 8; $id++) {
        $db->query("INSERT INTO patients (patient_id, first_name, last_name, birth_date, sex, purok_id)
            VALUES ($id, 'Patient', 'Test$id', '2000-01-01', 'Female', 1)");
    }
    $patient = ['first_name' => 'Edited', 'last_name' => 'Test1', 'birth_date' => '2000-01-01', 'sex' => 'Female', 'purok_id' => 1];
    check(endpoint('Api/patients.php', ['patient_id' => 1, 'patient' => $patient], ['action' => 'update_patient'])['success'], 'Patient edit succeeds');
    check(eventCount() === 8, 'Patient edit creates an event');
    endpoint('Api/patients.php', ['patient_id' => 1, 'patient' => $patient], ['action' => 'update_patient']);
    check(eventCount() === 8, 'Unchanged patient creates no event');

    $today = (new DateTimeImmutable('today', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
    $db->query("INSERT INTO consultations (consultation_id, patient_id, consultation_type_id, status_id, consultation_date)
        VALUES (1, 1, 1, 2, '$today'), (2, 2, 1, 3, '$today'),
               (3, 3, 1, 2, '$today'), (4, 3, 1, 1, '$today'),
               (5, 4, 5, 1, '$today'), (6, 5, 5, 1, '$today'),
               (7, 6, 5, 3, '$today'), (8, 7, 1, 2, '$today'),
               (9, 8, 1, 2, '$today')");
    $db->query("INSERT INTO immunization_visits (consultation_id, next_visit_date)
        VALUES (5, DATE_SUB('$today', INTERVAL 1 DAY)),
               (6, DATE_ADD('$today', INTERVAL 7 DAY)),
               (7, DATE_ADD('$today', INTERVAL 8 DAY))");
    $db->query('UPDATE patients SET is_archived = 1 WHERE patient_id = 7');
    $db->query('UPDATE consultations SET is_archived = 1 WHERE consultation_id = 9');
    $followups = followUpNotifications($db);
    $followIds = array_column($followups, 'id');
    sort($followIds);
    check($followIds === ['follow-up-1', 'follow-up-2', 'follow-up-5', 'follow-up-6'], 'Follow-ups cover both status spellings and the seven-day window, excluding archived and superseded records');
    check($followups[0]['type'] === 'follow-up-overdue', 'Overdue return visits are identified');
    check(str_contains($followups[0]['href'], 'consultation_id=5'), 'Reminder opens the relevant consultation');
    $db->query("INSERT INTO blood_sugar_records (consultation_id, blood_sugar_value, unit) VALUES (1, 100, 'mg/dL')");
    check(endpoint('Api/patients.php', ['consultation_id' => 1, 'consultation' => ['consultation_date' => $today, 'blood_sugar_value' => 110, 'unit' => 'mg/dL']], ['action' => 'update_consultation'])['success'], 'Consultation edit succeeds');
    check(eventCount() === 9, 'Consultation edit records patient activity');
    check(endpoint('Api/patients.php', ['consultation_id' => 2], ['action' => 'archive_consultation'])['success'], 'Consultation archive succeeds');
    check(eventCount() === 10 && count(followUpNotifications($db)) === 3, 'Consultation archive removes its reminder and records activity');
    check(endpoint('Api/patients.php', ['patient_id' => 1], ['action' => 'archive_patient'])['success'], 'Patient archive succeeds');
    check(eventCount() === 11 && count(followUpNotifications($db)) === 2, 'Patient archive removes its reminder and records activity');
    check(!endpoint('Api/patients.php', ['patient_id' => 1], ['action' => 'archive_patient'])['success'] && eventCount() === 11, 'Repeated archive generates no duplicate event');
    $feed = endpoint('Api/notifications.php');
    check($feed['success'] && count($feed['notifications']) === 13, 'Notification API combines reminders and saved activity');
    $activities = recentActivityNotifications($db);
    check($activities[0]['title'] === 'Patient information archived', 'Newest activity is first');
    check(!str_contains($activities[3]['href'], '?patient_id=1'), 'Archived patients are not linked from earlier edits');
    echo "Passed $checks notification integration checks.\n";
} finally {
    putenv($originalDatabaseEnv === false ? 'IBHIMS_DB_NAME' : 'IBHIMS_DB_NAME=' . $originalDatabaseEnv);
    // Only the randomly named database created above may be removed.
    if (preg_match('/\Aibhims_notifications_test_[a-f0-9]{12}\z/', $testDatabase)) {
        $db->query("DROP DATABASE IF EXISTS `$testDatabase`");
    }
}
