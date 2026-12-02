<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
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
        <?php require_once "../process/access-control.php"; ?>
        <nav id="main-navigation">
            <a href="../pages/dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>" <?= $current_page === 'dashboard.php' ? 'aria-current="page"' : '' ?>>Home</a>
            <?php if (hasAnyRole(["NURSE", "BHW", "ADMIN", "SUPERADMIN"])): ?>
                <a href="../pages/patients.php" class="<?= $current_page === 'patients.php' ? 'active' : '' ?>" <?= $current_page === 'patients.php' ? 'aria-current="page"' : '' ?>>Patients</a>
            <?php endif; ?>
            <?php if (hasAnyRole(["ADMIN", "SUPERADMIN"])): ?>
                <a href="../pages/employees.php" class="<?= $current_page === 'employees.php' ? 'active' : '' ?>" <?= $current_page === 'employees.php' ? 'aria-current="page"' : '' ?>>Employees</a>
            <?php endif; ?>
            <?php if (hasAnyRole(["NURSE", "BHW", "ADMIN", "SUPERADMIN"])): ?>
                <a href="../pages/inventory.php" class="<?= $current_page === 'inventory.php' ? 'active' : '' ?>" <?= $current_page === 'inventory.php' ? 'aria-current="page"' : '' ?>>Inventory</a>
            <?php endif; ?>
            <?php if (hasAnyRole(["NURSE", "BHW", "ADMIN", "SUPERADMIN"])): ?>
                <a href="../pages/reports.php" class="<?= $current_page === 'reports.php' ? 'active' : '' ?>" <?= $current_page === 'reports.php' ? 'aria-current="page"' : '' ?>>Reports</a>
            <?php endif; ?>
        </nav>
        <div class="nav-actions">
            <button class="icon-btn text-size-toggle" id="text-size-toggle" type="button" aria-label="Text size" aria-expanded="false" aria-controls="text-size-panel" title="Text size">Aa</button>
            <!-- notif bell -->
            <button class="icon-btn notification-toggle" id="notification-toggle" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notifs">
                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="currentColor" viewBox="0 0 24 24">
                    <path
                        d="M19 12.59V10c0-3.22-2.18-5.93-5.14-6.74C13.57 2.52 12.85 2 12 2s-1.56.52-1.86 1.26C7.18 4.08 5 6.79 5 10v2.59L3.29 14.3a1 1 0 0 0-.29.71v2c0 .55.45 1 1 1h16c.55 0 1-.45 1-1v-2c0-.27-.11-.52-.29-.71zM19 16H5v-.59l1.71-1.71a1 1 0 0 0 .29-.71v-3c0-2.76 2.24-5 5-5s5 2.24 5 5v3c0 .27.11.52.29.71L19 15.41zm-4.18 4H9.18c.41 1.17 1.51 2 2.82 2s2.41-.83 2.82-2">
                    </path>
                </svg>
                <span class="badge" id="notification-badge" hidden>0</span>
            </button>
            <!-- account icon -->
            <button class="icon-btn avatar account-toggle<?= $current_page === 'profile.php' ? ' active' : '' ?>" id="account-toggle" type="button" aria-label="Account menu" aria-expanded="false" aria-controls="account-panel">
                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="currentColor" viewBox="0 0 24 24">
                    <path
                        d="M8.5 10.5c0 2 1.5 3.5 3.5 3.5s3.5-1.5 3.5-3.5S14 7 12 7s-3.5 1.5-3.5 3.5m5 0c0 .88-.62 1.5-1.5 1.5s-1.5-.62-1.5-1.5S11.12 9 12 9s1.5.62 1.5 1.5">
                    </path>
                    <path
                        d="m20.53 7.15-8-5c-.32-.2-.74-.2-1.06 0l-8 5c-.29.18-.47.5-.47.85v8c0 .34.18.67.47.85l8 5a1.01 1.01 0 0 0 1.06 0l8-5c.29-.18.47-.5.47-.85V8c0-.34-.18-.67-.47-.85M12 19.82l-3.1-1.94c.55-.56 1.29-.88 2.1-.88h2c.8 0 1.55.32 2.1.88zm7-4.38-2.19 1.37A4.97 4.97 0 0 0 13 15h-2c-1.48 0-2.87.68-3.81 1.81L5 15.44V8.55l7-4.38 7 4.38z">
                    </path>
                </svg>
            </button>
            <div>
                <button class="navbar-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="main-navigation">
                    <span class="bar"></span>
                    <span class="bar"></span>
                    <span class="bar"></span>
                </button>
            </div>
        </div>
    </div>
</header>

<div class="text-size-wrap" id="text-size-panel" hidden>
    <div class="text-size-panel">
        <h4>Text size</h4>
    </div>
</div>

<div class="account-wrap" id="account-panel" hidden>
    <div class="account-panel">
        <h4>Account</h4>
        <a href="/iBHIMS/pages/profile.php" <?= $current_page === 'profile.php' ? 'aria-current="page"' : '' ?>>View Profile</a>
        <form action="/iBHIMS/process/logout.php" method="post">
            <button type="submit">Logout</button>
        </form>
    </div>
</div>

<section class="notif-wrap" id="notifs" aria-hidden="true" aria-labelledby="notif-title" data-user-id="<?= (int) ($_SESSION['user_id'] ?? 0) ?>">
    <div class="notifs">
        <div class="notif-panel-header">
            <div>
                <h4 id="notif-title">Notifications <span id="notif-total" class="notif-total" hidden>0</span></h4>
                <p>Activity and reminders</p>
            </div>
            <div class="notif-tools">
                <button class="notif-tool notif-refresh" id="notif-refresh" type="button" aria-label="Refresh notifications" title="Refresh notifications">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5M6.1 6.1a8 8 0 0 1 13.4 4M4.5 13.9a8 8 0 0 0 13.4 4"/></svg>
                </button>
                <button class="notif-tool" id="notif-close" type="button" aria-label="Close notifications" title="Close notifications">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                </button>
            </div>
        </div>
        <div class="notif-filters" role="group" aria-label="Filter notifications">
            <button type="button" data-notif-filter="all" aria-pressed="true">All <span data-notif-count="all">0</span></button>
            <button type="button" data-notif-filter="reminders" aria-pressed="false">Reminders <span data-notif-count="reminders">0</span></button>
            <button type="button" data-notif-filter="activity" aria-pressed="false">Activity <span data-notif-count="activity">0</span></button>
        </div>
        <div class="notif-list" id="notif-list" aria-busy="false"></div>
        <div class="notif-footer">
            <span class="notif-auto"><span aria-hidden="true"></span>Updates automatically</span>
            <span id="notif-status" role="status" aria-live="polite">Loading…</span>
        </div>
    </div>
</section>

<script>
    (() => {
        const navbarToggle = document.querySelector('.navbar-toggle');
        const nav = document.querySelector('#main-navigation');

        if (navbarToggle && nav) navbarToggle.addEventListener('click', () => {
            const isOpen = navbarToggle.getAttribute('aria-expanded') !== 'true';
            navbarToggle.setAttribute('aria-expanded', String(isOpen));
            navbarToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
            navbarToggle.classList.toggle('active', isOpen);
            nav.classList.toggle('active', isOpen);
        });

        nav?.addEventListener('click', (event) => {
            if (event.target.closest('a')) {
                navbarToggle?.setAttribute('aria-expanded', 'false');
                navbarToggle?.setAttribute('aria-label', 'Open navigation');
                navbarToggle?.classList.remove('active');
                nav.classList.remove('active');
            }
        });

        const accountToggle = document.querySelector('#account-toggle');
        const accountPanel = document.querySelector('#account-panel');
        const closeAccount = () => {
            accountPanel.hidden = true;
            accountToggle.setAttribute('aria-expanded', 'false');
        };

        accountToggle.addEventListener('click', () => {
            accountPanel.hidden = !accountPanel.hidden;
            accountToggle.setAttribute('aria-expanded', String(!accountPanel.hidden));
        });

        document.addEventListener('click', (event) => {
            if (!accountPanel.contains(event.target) && !accountToggle.contains(event.target)) closeAccount();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !accountPanel.hidden) {
                closeAccount();
                accountToggle.focus();
            }
        });
    })();
</script>    
<script src="/iBHIMS/Assets/js/notifications.js" defer></script>

<script src="/iBHIMS/Assets/js/session-timeout.js" defer></script>
