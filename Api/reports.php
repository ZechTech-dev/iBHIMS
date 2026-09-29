<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../process/access-control.php';
requireRole(['NURSE', 'BHW', 'ADMIN', 'SUPERADMIN']);
require_once __DIR__ . '/../config/db.php';

function sendJson($data, $status = 200)
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$group = strtoupper(trim($_GET['group'] ?? ''));
$month = trim($_GET['month'] ?? '');
$purok = trim($_GET['purok'] ?? 'All puroks');

$allowedGroups = ['BHW', 'BNS'];
$allowedPuroks = ['All puroks', 'Centro', 'Sineguelas', 'Ramirez', 'Maligaya West', 'Maligaya East', 'Hilltop'];

if (!in_array($group, $allowedGroups, true)) {
    sendJson(['success' => false, 'message' => 'Invalid report group.'], 400);
}
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
    sendJson(['success' => false, 'message' => 'Invalid reporting month.'], 400);
}
if (!in_array($purok, $allowedPuroks, true)) {
    sendJson(['success' => false, 'message' => 'Invalid purok.'], 400);
}

$database = new Database();
$connection = $database->getConnection();
$start = $month . '-01';
$end = date('Y-m-d', strtotime($start . ' +1 month'));

$tableCheck = $connection->query("SHOW TABLES LIKE 'health_service_records'");
if (!$tableCheck || $tableCheck->num_rows === 0) {
    sendJson([
        'success' => false,
        'message' => 'Report data table is not installed yet. Run config/report-sample-data.sql first.'
    ], 500);
}

function getRecords($connection, $group, $start, $end, $purok)
{
    $sql = "SELECT record_id, patient_id, section, purok, service_date,
                   COALESCE(NULLIF(client_name, ''), CONCAT('Patient #', patient_id)) AS client_name,
                   service_name, result_value, secondary_value, status_value, remarks
            FROM health_service_records
            WHERE report_group = ? AND service_date >= ? AND service_date < ?";
    $types = 'sss';
    $values = [$group, $start, $end];

    if ($purok !== 'All puroks') {
        $sql .= ' AND purok = ?';
        $types .= 's';
        $values[] = $purok;
    }
    $sql .= ' ORDER BY service_date ASC, client_name ASC, record_id ASC';

    $statement = $connection->prepare($sql);
    if (!$statement) {
        sendJson(['success' => false, 'message' => 'Unable to prepare report query.'], 500);
    }
    $statement->bind_param($types, ...$values);
    $statement->execute();
    $result = $statement->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

$records = getRecords($connection, $group, $start, $end, $purok);
$bySection = [];
foreach ($records as $record) {
    $bySection[$record['section']][] = $record;
}

if ($group === 'BHW') {
    $summaryMap = [
        'nutrition' => 'OPT',
        'vitamin_a' => 'Vitamin A supplementation',
        'deworming' => 'Deworming',
        'immunization' => 'Immunization',
        'pressure' => 'Non-communicable diseases',
        'family' => 'Family Planning',
        'maternal' => 'Maternal Health Care',
        'tb' => 'TB Program',
        'referral' => 'Referrals',
        'sanitation' => 'Sanitation / Environment',
        'other' => 'Others'
    ];
} else {
    $summaryMap = [
        'pregnancy' => 'Pregnancy-related activities',
        'nutrition' => 'Child nutrition activities',
        'annual' => 'Nutrition monitoring',
        'other' => 'Other activities'
    ];
}

$summary = [];
foreach ($summaryMap as $key => $label) {
    $count = count($bySection[$key] ?? []);
    if ($group === 'BNS' && $key === 'annual') {
        $count = count($bySection['nutrition'] ?? []);
    }
    $summary[] = ['activity' => $label, 'target' => null, 'accomplishment' => $count];
}

$annual = [];
if ($group === 'BNS') {
    $statuses = ['Normal' => 0, 'SEV' => 0, 'UW' => 0, 'OW' => 0];
    foreach ($bySection['nutrition'] ?? [] as $record) {
        $status = strtoupper(trim($record['status_value'] ?? ''));
        foreach (array_keys($statuses) as $name) {
            if ($status === strtoupper($name))
                $statuses[$name]++;
        }
    }
    $annual[] = [
        'month' => date('F', strtotime($start)),
        'normal' => $statuses['Normal'],
        'sev' => $statuses['SEV'],
        'uw' => $statuses['UW'],
        'ow' => $statuses['OW'],
        'total' => count($bySection['nutrition'] ?? []),
        'new_case' => 0,
        'transfer' => 0,
        'over_age' => 0,
        'not_available' => 0,
        'died' => 0
    ];
}

sendJson([
    'success' => true,
    'filters' => ['group' => $group, 'month' => $month, 'purok' => $purok],
    'summary' => $summary,
    'sections' => $bySection,
    'annual' => $annual,
    'record_count' => count($records)
]);
