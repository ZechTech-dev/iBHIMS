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
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/modals.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/toast.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/dashboard.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap" rel="stylesheet">
    <script src="/iBHIMS/Assets/js/text-size.js"></script>
</head>

<body>

    <?php require_once __DIR__ . "/../components/mainHeader.php"; ?>

    <main class="dashboard-page">

        <div class="dashboard-header">
            <div class="dashboard-heading-copy">
                <h1>Dashboard</h1>
                <p>Centralized Health overview for Barangay Magtanggol</p>
            </div>

            <?php if (hasAnyRole(["ADMIN", "SUPERADMIN", "BARANGAYCAPTAIN"])): ?>
                <button type="button" class="landing-photo-button" id="manage-landing-photos-button">
                    Manage Landing Page Photos
                </button>
            <?php endif; ?>
        </div>

        <div id="dashboard-message" role="status" aria-live="polite" hidden>
            <span id="dashboard-message-text"></span>

        </div>

        <section class="dashboard-grid<?= hasAnyRole(["ADMIN", "SUPERADMIN", "BARANGAYCAPTAIN", "NURSE"]) ? "" : " dashboard-grid--no-employees" ?>" id="dashboard-content" aria-busy="true">

            <!-- WELCOME CARD -->

            <article class="dashboard-card welcome-card">

                <div class="profile-circle" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <circle cx="12" cy="8" r="3.2"></circle>
                        <path d="M5.5 20c.7-3.5 3-5.2 6.5-5.2s5.8 1.7 6.5 5.2"></path>
                    </svg>
                </div>

                <div class="welcome-copy">

                    <h2>
                        Welcome,
                        <span id="dashboard-user-name">...</span>!
                    </h2>

                    <p id="dashboard-user-role">
                        Loading profile...
                    </p>

                    <div class="welcome-actions">
                        <a class="see-more" href="../pages/profile.php">
                            View Profile
                        </a>

                    </div>
                </div>

            </article>

            <!-- PATIENT STATISTICS -->


            <section class="stats-stack" aria-label="Patient statistics">

                <article class="dashboard-card stat-card stat-card--today">

                    <div>

                        <span class="card-label">
                            Patients Today
                        </span>

                        <strong id="patients-today">
                            —
                        </strong>

                    </div>

                </article>


                <article class="dashboard-card stat-card stat-card--week">

                    <div>

                        <span class="card-label">
                            Patients This Week
                        </span>

                        <strong id="patients-this-week">
                            —
                        </strong>

                    </div>

                </article>

            </section>

            <!-- DATE AND TIME -->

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

            <!-- RECENT CONSULTATIONS -->


            <article class="dashboard-card consultations-card">

                <div class="card-heading">

                    <h2 class="pill-green">
                        Recent Consultations
                    </h2>

                    <?php if (!hasAnyRole(["BARANGAYCAPTAIN"])): ?>
                        <a class="dashboard-view-all" href="../pages/patients.php">
                            View Patients <span aria-hidden="true">&rarr;</span>
                        </a>
                    <?php endif; ?>
                </div>

                <div
                    class="consultation-list"
                    id="consultations-list">

                    <div class="empty-state compact">
                        Loading consultations...
                    </div>

                </div>

            </article>

            <!-- MEDICAL INVENTORY -->

            <article class="dashboard-card inventory-card">

                <div class="card-heading inventory-heading">

                    <div>
                        <span class="inventory-eyebrow">Inventory snapshot</span>
                        <h2>Recent Medicines</h2>
                        <p>Latest additions to the medical inventory</p>
                    </div>

                    <?php if (!hasAnyRole(["BARANGAYCAPTAIN"])): ?>
                        <a class="dashboard-view-all" href="../pages/inventory.php">
                            View all inventory <span aria-hidden="true">&rarr;</span>
                        </a>
                    <?php endif; ?>

                </div>

                <div class="table-wrap">

                    <table class="dashboard-table inventory-table" aria-label="Recent medicines">

                        <thead>

                            <tr>
                                <th>Medicine</th>
                                <th>Added</th>
                                <th>Stock</th>
                                <th>Status</th>
                            </tr>

                        </thead>

                        <tbody id="inventory-body">

                            <tr>
                                <td colspan="4" class="table-empty">
                                    Loading inventory...
                                </td>
                            </tr>

                        </tbody>

                    </table>

                </div>

            </article>

            <!-- SERVICE OVERVIEW -->

            <article class="dashboard-card service-card">

                <div class="card-heading">

                    <h2>
                        Service Overview
                    </h2>

                </div>

                <p class="service-subtitle">Consultations this month</p>

                <div class="service-overview-body" id="service-overview-body">

                    <div class="donut-wrap">
                        <div class="donut-chart" id="service-donut" role="img" aria-label="0 consultations by service">
                            <div class="donut-center" aria-hidden="true">
                                <strong id="service-total">0</strong>
                                <span>Total</span>
                            </div>
                        </div>
                    </div>

                    <ul class="donut-legend" id="service-legend">
                        <li class="legend-row"><span class="legend-label"><span class="legend-dot blood-sugar"></span>Blood Sugar</span><span class="legend-value" id="service-blood-sugar">0 (0%)</span></li>
                        <li class="legend-row"><span class="legend-label"><span class="legend-dot prescription"></span>Prescription</span><span class="legend-value" id="service-prescription">0 (0%)</span></li>
                        <li class="legend-row"><span class="legend-label"><span class="legend-dot prenatal"></span>Pre-Natal</span><span class="legend-value" id="service-prenatal">0 (0%)</span></li>
                        <li class="legend-row"><span class="legend-label"><span class="legend-dot family-planning"></span>Family Planning</span><span class="legend-value" id="service-family-planning">0 (0%)</span></li>
                        <li class="legend-row"><span class="legend-label"><span class="legend-dot child-immunization"></span>Child Immunization</span><span class="legend-value" id="service-child-immunization">0 (0%)</span></li>
                    </ul>

                </div>

            </article>

            <!-- EMPLOYEES -->

            <?php if (hasAnyRole(["ADMIN", "SUPERADMIN", "BARANGAYCAPTAIN","NURSE"])): ?>
                <article class="dashboard-card employees-card">

                    <div class="card-heading">

                        <h2>
                            Employees
                        </h2>

                        <?php if (!hasAnyRole(["BARANGAYCAPTAIN", "NURSE"])): ?>
                            <a class="dashboard-view-all" href="../pages/employees.php">
                                View all employees <span aria-hidden="true">&rarr;</span>
                            </a>
                        <?php endif; ?>

                    </div>

                    <div class="table-wrap">

                        <table class="dashboard-table employee-table">

                            <thead>

                                <tr>
                                    <th>Employee Name</th>
                                    <th>Position</th>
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

            <?php endif; ?>

        </section>

    </main>


    <?php if (hasAnyRole(["ADMIN", "SUPERADMIN"])): ?>
        <div class="modal-overlay" id="landing-photos-overlay" aria-hidden="true">
            <div class="modal-box landing-photos-modal" role="dialog" aria-modal="true" aria-labelledby="landing-photos-title">
                <div class="modal-header">
                    <div>
                        <h3 id="landing-photos-title">Manage Landing Page Photos</h3>
                        <p class="landing-photo-modal-subtitle">Replace current landing page images or add photos to the project gallery.</p>
                    </div>
                    <button type="button" class="modal-close" id="landing-photos-close" aria-label="Close">&times;</button>
                </div>

                <form class="landing-photo-form" id="landing-photos-form" enctype="multipart/form-data">
                    <p class="landing-photo-status" id="landing-photo-status" role="status" hidden></p>

                    <section class="landing-photo-section" aria-labelledby="main-landing-photo-heading">
                        <div class="landing-photo-section-heading">
                            <div>
                                <h4 id="main-landing-photo-heading">Main Landing Page Images</h4>
                                <p>Choose a new image only when you want to replace the current one.</p>
                            </div>
                        </div>
                        <div class="landing-fixed-photo-grid" id="landing-fixed-photo-grid"></div>
                    </section>

                    <section class="landing-photo-section" aria-labelledby="gallery-photo-heading">
                        <div class="landing-photo-section-heading">
                            <div>
                                <h4 id="gallery-photo-heading">Past Health Projects Gallery</h4>
                                <p>Replace or remove existing photos, then add new photos if needed.</p>
                            </div>
                        </div>
                        <div class="landing-gallery-list" id="landing-gallery-list"></div>

                        <label class="landing-add-photo">
                            <span>Add New Gallery Photos</span>
                            <input class="input-btn" type="file" id="new-gallery-photos" name="new_gallery[]" accept="image/jpeg,image/png,image/webp" multiple>
                            <small>JPG, PNG, or WebP. Maximum 5 MB per image. Up to 12 gallery photos total.</small>
                        </label>
                        <div class="landing-new-preview" id="landing-new-preview"></div>
                    </section>

                    <div class="landing-photo-actions">
                        <button type="button" class="landing-cancel-button" id="landing-photos-cancel">Cancel</button>
                        <button type="submit" class="landing-save-button" id="landing-photos-save">Save</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <?php require_once __DIR__ . "/../components/mainFooter.php"; ?>
    <?php require_once __DIR__ . "/../components/toast.php"; ?>

    <script
        src="/iBHIMS/Assets/js/dashboard.js"
        defer></script>

</body>

</html>