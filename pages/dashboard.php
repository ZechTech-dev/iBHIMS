<?php
require_once __DIR__ . "/../process/access-control.php";
requireLogin();
require_once __DIR__ . "/../config/db.php";

$db = new Database();
$connection = $db->getConnection();

$user = [
    'first_name' => 'User',
    'last_name' => '',
    'role_name' => getRole() ?? 'Staff'
];

if (isset($_SESSION['user_id'])) {
    $stmt = $connection->prepare(
        "SELECT u.first_name, u.last_name, r.role_name
         FROM users u
         INNER JOIN roles r ON r.role_id = u.role_id
         WHERE u.user_id = ?
         LIMIT 1"
    );

    if ($stmt) {
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
        }
        $stmt->close();
    }
}

$roleLabels = [
    'SUPERADMIN' => 'Super Administrator',
    'ADMIN' => 'Administrator',
    'NURSE' => 'Nurse',
    'BHW' => 'Barangay Health Worker',
    'BARANGAYCAPTAIN' => 'Barangay Captain'
];

$roleKey = strtoupper(str_replace([' ', '-'], '', (string)$user['role_name']));
$roleLabel = $roleLabels[$roleKey] ?? $user['role_name'];
$fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
if ($fullName === '') {
    $fullName = 'User';
}

function dashboardCount(mysqli $connection, string $sql): int
{
    $result = $connection->query($sql);
    if (!$result) {
        return 0;
    }
    $row = $result->fetch_assoc();
    return (int)($row['total'] ?? 0);
}

$patientsToday = dashboardCount(
    $connection,
    "SELECT COUNT(DISTINCT patient_id) AS total
     FROM consultations
     WHERE consultation_date >= CURDATE()
       AND consultation_date < DATE_ADD(CURDATE(), INTERVAL 1 DAY)"
);

$patientsThisWeek = dashboardCount(
    $connection,
    "SELECT COUNT(DISTINCT patient_id) AS total
     FROM consultations
     WHERE consultation_date >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
       AND consultation_date < DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 7 DAY)"
);

$inventory = [];
$inventoryResult = $connection->query(
    "SELECT medicine_name, status
     FROM medicines
     ORDER BY medicine_name ASC
     LIMIT 8"
);
if ($inventoryResult) {
    while ($row = $inventoryResult->fetch_assoc()) {
        $inventory[] = $row;
    }
}

$upcomingConsultations = [];
$consultationResult = $connection->query(
    "SELECT c.consultation_date, c.diagnosis,
            CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) AS patient_name
     FROM consultations c
     INNER JOIN patients p ON p.patient_id = c.patient_id
     LEFT JOIN users u ON u.user_id = p.user_id
     WHERE c.consultation_date > NOW()
     ORDER BY c.consultation_date ASC
     LIMIT 4"
);
if ($consultationResult) {
    while ($row = $consultationResult->fetch_assoc()) {
        $upcomingConsultations[] = $row;
    }
}

$employees = [];
$employeeResult = $connection->query(
    "SELECT u.first_name, u.last_name, u.status, r.role_name
     FROM users u
     INNER JOIN roles r ON r.role_id = u.role_id
     ORDER BY u.first_name ASC, u.last_name ASC
     LIMIT 6"
);
if ($employeeResult) {
    while ($row = $employeeResult->fetch_assoc()) {
        $employees[] = $row;
    }
}

$todayLabel = date('F j, Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | iBHIMS</title>
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/mainHeader.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/footer.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/dashboard.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap" rel="stylesheet">
</head>
<body>
    <?php require_once __DIR__ . "/../components/mainHeader.php"; ?>

    <main class="dashboard-page">
        <div class="dashboard-breadcrumb">Dashboard / Homepage</div>

        <section class="dashboard-grid">
            <article class="dashboard-card welcome-card">
                <div class="profile-circle" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <circle cx="12" cy="8" r="3.2"></circle>
                        <path d="M5.5 20c.7-3.5 3-5.2 6.5-5.2s5.8 1.7 6.5 5.2"></path>
                    </svg>
                </div>
                <div class="welcome-copy">
                    <span class="welcome-small">Welcome back!</span>
                    <h1>Welcome, <?php echo htmlspecialchars($fullName); ?>!</h1>
                    <p><?php echo htmlspecialchars($roleLabel); ?></p>
                </div>
                <a class="see-more" href="../pages/patients.php">See More</a>
            </article>

            <section class="stats-stack" aria-label="Patient statistics">
                <article class="dashboard-card stat-card">
                    <div>
                        <span class="card-label">Patients Today</span>
                        <strong><?php echo str_pad((string)$patientsToday, 2, '0', STR_PAD_LEFT); ?></strong>
                    </div>
                    <span class="stat-icon">Today</span>
                </article>
                <article class="dashboard-card stat-card">
                    <div>
                        <span class="card-label">Patients This Week</span>
                        <strong><?php echo str_pad((string)$patientsThisWeek, 2, '0', STR_PAD_LEFT); ?></strong>
                    </div>
                    <span class="stat-icon">Week</span>
                </article>
            </section>

            <article class="dashboard-card date-card">
                <div class="date-main">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="17" rx="2"></rect>
                        <path d="M8 2v4M16 2v4M3 9h18"></path>
                    </svg>
                    <strong><?php echo strtoupper($todayLabel); ?></strong>
                </div>
                <strong class="live-time" id="dashboard-time">00:00:00</strong>
            </article>

            <article class="dashboard-card consultations-card">
                <div class="card-heading">
                    <h2>Upcoming Consultations</h2>
                    <a href="../pages/patients.php">View Patients</a>
                </div>
                <?php if ($upcomingConsultations): ?>
                    <div class="consultation-list">
                        <?php foreach ($upcomingConsultations as $consultation): ?>
                            <div class="consultation-row">
                                <span class="calendar-mini" aria-hidden="true">|</span>
                                <div class="consultation-info">
                                    <strong><?php echo htmlspecialchars(date('F j, Y · g:i A', strtotime($consultation['consultation_date']))); ?></strong>
                                    <span><?php echo htmlspecialchars(trim($consultation['patient_name']) ?: 'Patient record'); ?></span>
                                </div>
                                <span class="today-badge">Upcoming</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state compact">No upcoming consultations</div>
                <?php endif; ?>
            </article>

            <article class="dashboard-card inventory-card">
                <div class="card-heading inventory-heading">
                    <h2>Medical Inventory</h2>
                    <a href="../pages/inventory.php">View Inventory</a>
                </div>
                <div class="table-wrap">
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>Medicine Name</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($inventory): ?>
                                <?php foreach ($inventory as $medicine): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($medicine['medicine_name']); ?></td>
                                        <td><span class="status-pill <?php echo strtolower(str_replace(' ', '-', $medicine['status'])); ?>"><?php echo htmlspecialchars($medicine['status']); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="2" class="table-empty">No inventory data available</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="dashboard-card service-card">
                <div class="card-heading">
                    <h2>Service Overview</h2>
                </div>
                <div class="service-empty">
                    <div class="empty-ring" aria-hidden="true"></div>
                    <p>No service data available</p>
                    <span>Service Statistics</span>
                </div>
            </article>

            <article class="dashboard-card employees-card">
                <div class="card-heading">
                    <h2>Employees</h2>
                    <?php if (hasAnyRole(['ADMIN', 'SUPERADMIN'])): ?>
                        <a href="../pages/employees.php">View All Employees</a>
                    <?php endif; ?>
                </div>
                <div class="table-wrap">
                    <table class="dashboard-table employee-table">
                        <thead>
                            <tr>
                                <th>Employee Name</th>
                                <th>Assigned Purok</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($employees): ?>
                                <?php foreach ($employees as $employee): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars(trim($employee['first_name'] . ' ' . $employee['last_name'])); ?></td>
                                        <td>—</td>
                                        <td><span class="status-pill <?php echo strtolower($employee['status']) === 'active' ? 'active' : 'inactive'; ?>"><?php echo htmlspecialchars($employee['status']); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="3" class="table-empty">No employee data available</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </article>
        </section>
    </main>

    <?php require_once __DIR__ . "/../components/footer.php"; ?>
    <script src="/iBHIMS/Assets/js/dashboard.js" defer></script>
</body>
</html>
