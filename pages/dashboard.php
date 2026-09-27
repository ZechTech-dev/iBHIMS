<?php
require_once __DIR__ . "/../process/access-control.php";
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard</title>

    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/mainHeader.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/footer.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/dashboard.css?v=inventory-status-2">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap" rel="stylesheet">
</head>

<body>

    <?php require_once __DIR__ . "/../components/mainHeader.php"; ?>

    <main class="dashboard-page">

        <div class="dashboard-header">
           <h1>Dashboard</h1>
           <p>Centralized Barangay Magtanggol health overview</p> 
        </div>

        <div id="dashboard-message" role="status" aria-live="polite" hidden>
            <span id="dashboard-message-text"></span>

        </div>

        <section class="dashboard-grid" id="dashboard-content" aria-busy="true">

        <!-- Welcome -->

            <article class="dashboard-card welcome-card">

                <div class="profile-circle" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <circle cx="12" cy="8" r="3.2"></circle>
                        <path d="M5.5 20c.7-3.5 3-5.2 6.5-5.2s5.8 1.7 6.5 5.2"></path>
                    </svg>
                </div>

                <div class="welcome-copy">

                    <span class="welcome-small">
                        Welcome back!
                    </span>

                    <h1>
                        Welcome,
                        <span id="dashboard-user-name">User</span>!
                    </h1>

                    <p id="dashboard-user-role">
                        Staff
                    </p>

                </div>

                <a class="see-more" href="../pages/profile.php">
                    See More
                </a>

            

            </article>

<!-- Patients statitics -->

            <section class="stats-stack" aria-label="Patient statistics">

                <article class="dashboard-card stat-card">

                    <div>

                        <span class="card-label">
                            Patients Today
                        </span>

                        <strong id="patients-today">
                            —
                        </strong>

                    </div>

                    <span class="stat-icon">
                        Today
                    </span>

                </article>


                <article class="dashboard-card stat-card">

                    <div>

                        <span class="card-label">
                            Patients This Week
                        </span>

                        <strong id="patients-this-week">
                            —
                        </strong>

                    </div>

                    <span class="stat-icon">
                        Week
                    </span>

                </article>

            </section>

<!-- date and time -->

            <article class="dashboard-card date-card">

                <div class="date-main">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true">
                        <rect x="3" y="4" width="18" height="17" rx="2"></rect>
                        <path d="M8 2v4M16 2v4M3 9h18"></path>
                    </svg>

                    <strong id="dashboard-date">
                        LOADING...
                    </strong>

                </div>

                <strong
                    class="live-time"
                    id="dashboard-time">
                    00:00:00
                </strong>

            </article>


           <!-- Upcoming consultations -->
            <article class="dashboard-card consultations-card">

                <div class="card-heading">

                    <h2 class="pill-green">
                        Upcoming Consultations
                    </h2>

                    <a href="../pages/patients.php">
                        View Patients
                    </a>

                </div>

                <div
                    class="consultation-list"
                    id="consultations-list">

                    <div class="empty-state compact">
                        Loading consultations...
                    </div>

                </div>

            </article>

<!-- medical inventory -->

            <article class="dashboard-card inventory-card">

                <div class="card-heading inventory-heading">

                    <h2>
                        Medical Inventory
                    </h2>

                    <a href="../pages/inventory.php">
                        View Inventory
                    </a>

                </div>

                <div class="table-wrap">

                    <table class="dashboard-table">

                        <thead>

                            <tr>
                                <th>Medicine Name</th>
                                <th>Status</th>
                            </tr>

                        </thead>

                        <tbody id="inventory-body">

                            <tr>
                                <td colspan="2" class="table-empty">
                                    Loading inventory...
                                </td>
                            </tr>

                        </tbody>

                    </table>

                </div>

                <p id="inventory-message" role="status" hidden></p>
                <!-- Pagination controls are populated by dashboard.js using the API page data. -->
                <nav id="inventory-pagination" class="inventory-pagination" aria-label="Medical inventory pages"></nav>

            </article>  
            

<!-- Service overview -->

            <article class="dashboard-card service-card">

                <div class="card-heading">

                    <h2>
                        Service Overview
                    </h2>

                </div>

                <p class="empty-state">Consultations this month</p>

                <div class="service-overview-body" id="service-overview-body">

                    <div class="donut-wrap">
                        <div class="donut-chart" id="service-donut" role="img" aria-label="Consultations by service"></div>
                    </div>

                    <ul class="donut-legend" id="service-legend">
                        <li class="empty-state compact">Loading services...</li>
                    </ul>

                </div>

            </article>


           <!-- Employees -->
            <article class="dashboard-card employees-card">

                <div class="card-heading">

                    <h2>
                        Employees
                    </h2>

                    <?php if (hasAnyRole(['ADMIN', 'SUPERADMIN'])): ?>

                        <a href="../pages/employees.php">
                            View All Employees
                        </a>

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

                        <tbody id="employees-body">

                            <tr>
                                <td colspan="3" class="table-empty">
                                    Loading employee data...
                                </td>
                            </tr>

                        </tbody>

                    </table>

                </div>

            </article>

        </section>

    </main>


    <?php require_once __DIR__ . "/../components/mainFooter.php"; ?>


    <!-- Dashboard JavaScript -->
    <script
        src="/iBHIMS/Assets/js/dashboard.js?v=inventory-status-2"
        defer></script>

</body>

</html>
