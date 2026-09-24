<link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/mainHeader.css">
<header class="topnav">
    <div class="navigation">
        <div class="logo">
            <img src="/iBHIMS/Assets/src/brgyLogo.jpg" width="100%" alt=" Barangay Logo">

            <div class="logoText">
                <h2>Barangay Magtanggol</h2>
                <p>Science City of Muñoz, Nueva Ecija</p>
            </div>

        </div>
        <?php include "../process/access-control.php"; ?>
        <nav>
            <a href="../pages/dashboard.php">Home</a>
            <?php if (isRole("NURSE") || isRole("BHW") || isRole("ADMIN") || isRole("SUPERADMIN")): ?>
                <a href="../pages/patients.php">Patients</a>
            <?php endif; ?>
            <?php if (isRole("ADMIN") || isRole("SUPERADMIN")): ?>
                <a href="../pages/employees.php">Employees</a>
            <?php endif; ?>
            <?php if (isRole("NURSE") || isRole("BHW") || isRole("ADMIN") || isRole("SUPERADMIN")): ?>
                <a href="../pages/inventory.php">Inventory</a>
            <?php endif; ?>
            <?php if (isRole("NURSE") || isRole("BHW") || isRole("ADMIN") || isRole("SUPERADMIN")): ?>
                <a href="../pages/reports.php">Reports</a>
            <?php endif; ?>
            <a href="../pages/requests.php">Requests</a>
        </nav>
        <div class="nav-actions">
            <!-- notif bell -->
            <div class="icon-btn" aria-label="Notifications">
                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="currentColor" viewBox="0 0 24 24">
                    <path
                        d="M19 12.59V10c0-3.22-2.18-5.93-5.14-6.74C13.57 2.52 12.85 2 12 2s-1.56.52-1.86 1.26C7.18 4.08 5 6.79 5 10v2.59L3.29 14.3a1 1 0 0 0-.29.71v2c0 .55.45 1 1 1h16c.55 0 1-.45 1-1v-2c0-.27-.11-.52-.29-.71zM19 16H5v-.59l1.71-1.71a1 1 0 0 0 .29-.71v-3c0-2.76 2.24-5 5-5s5 2.24 5 5v3c0 .27.11.52.29.71L19 15.41zm-4.18 4H9.18c.41 1.17 1.51 2 2.82 2s2.41-.83 2.82-2">
                    </path>
                </svg>
                <span class="badge">2</span>
            </div>
            <!-- account icon -->
            <div class="icon-btn avatar" aria-label="Account">
                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="currentColor" viewBox="0 0 24 24">
                    <path
                        d="M8.5 10.5c0 2 1.5 3.5 3.5 3.5s3.5-1.5 3.5-3.5S14 7 12 7s-3.5 1.5-3.5 3.5m5 0c0 .88-.62 1.5-1.5 1.5s-1.5-.62-1.5-1.5S11.12 9 12 9s1.5.62 1.5 1.5">
                    </path>
                    <path
                        d="m20.53 7.15-8-5c-.32-.2-.74-.2-1.06 0l-8 5c-.29.18-.47.5-.47.85v8c0 .34.18.67.47.85l8 5a1.01 1.01 0 0 0 1.06 0l8-5c.29-.18.47-.5.47-.85V8c0-.34-.18-.67-.47-.85M12 19.82l-3.1-1.94c.55-.56 1.29-.88 2.1-.88h2c.8 0 1.55.32 2.1.88zm7-4.38-2.19 1.37A4.97 4.97 0 0 0 13 15h-2c-1.48 0-2.87.68-3.81 1.81L5 15.44V8.55l7-4.38 7 4.38z">
                    </path>
                </svg>
            </div>
        </div>
    </div>
</header>