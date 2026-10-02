<?php
// Manage requests.
require_once __DIR__ . "/../process/access-control.php";
requireLogin();
?>
<?php
/*session_start();
require_once __DIR__ . '/../process/access-control.php';
requireManagement(); */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Requests</title>

    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/mainHeader.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/footer.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/requests.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap" rel="stylesheet">
</head>

<body>
    <?php
    require_once "../components/mainHeader.php";
    include "../config/db.php";
    require_once __DIR__ . "/../config/schema-bootstrap.php";
    $db = new Database();
    $connection = $db->getConnection();
    ensureMergedFeatureTables($connection);
    if (!isset($_SESSION["user_id"])) {
        header("Location: ../auth/login.php");
    }
    ?>
    <main class="page">
        <div id="toast" class="toast" role="status" aria-live="polite"></div>

        <!-- Summary row -->
        <section class="stats" aria-label="Request summary">
            <article class="stat stat-blue">
                <div class="stat-icon" aria-hidden="true">
                    <svg  viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" transform="matrix(-1, 0, 0, 1, 0, 0)">
                        <g id="SVGRepo_bgCarrier" stroke-width="0"></g>
                        <g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g>
                        <g id="SVGRepo_iconCarrier">
                            <path fill-rule="evenodd" clip-rule="evenodd" d="M12 3.66333L20.25 7.7398V17.01L12 21.0865L3.75 17.01V7.7398L12 3.66333ZM5.25 9.41292V16.078L11.25 19.0427V12.3776L5.25 9.41292ZM12.75 12.3776V19.0427L18.75 16.078V9.41292L16.5 10.5247V13.4999L15 14.2499V11.2659L12.75 12.3776ZM17.807 8.20577L15.8527 9.17139C15.8099 9.13606 15.7624 9.10498 15.7106 9.07908L10.1015 6.27454L12 5.33645L17.807 8.20577ZM8.41452 7.1081L14.1871 9.9944L12 11.0751L6.19304 8.20577L8.41452 7.1081Z" fill="#28b853"></path>
                        </g>
                    </svg>
                </div>
                <div>
                    <h2>Total Personal Requests</h2>
                    <div class="count" id="personal-count">0</div>
                    <small>This month</small>
                </div>
            </article>

            <article class="stat stat-green">
                <div class="stat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" transform="matrix(-1, 0, 0, 1, 0, 0)">
                        <g id="SVGRepo_bgCarrier" stroke-width="0"></g>
                        <g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g>
                        <g id="SVGRepo_iconCarrier">
                            <path fill-rule="evenodd" clip-rule="evenodd" d="M12 3.66333L20.25 7.7398V17.01L12 21.0865L3.75 17.01V7.7398L12 3.66333ZM5.25 9.41292V16.078L11.25 19.0427V12.3776L5.25 9.41292ZM12.75 12.3776V19.0427L18.75 16.078V9.41292L16.5 10.5247V13.4999L15 14.2499V11.2659L12.75 12.3776ZM17.807 8.20577L15.8527 9.17139C15.8099 9.13606 15.7624 9.10498 15.7106 9.07908L10.1015 6.27454L12 5.33645L17.807 8.20577ZM8.41452 7.1081L14.1871 9.9944L12 11.0751L6.19304 8.20577L8.41452 7.1081Z" fill="#28b853"></path>
                        </g>
                    </svg>
                </div>
                <div>
                    <h2>Total Immediate Family Requests</h2>
                    <div class="count" id="family-count">0</div>
                    <small>This month</small>
                </div>
            </article>

            <article class="overview">
                <h2>Request Overview</h2>
                <div class="overview-body">
                    <svg id="donut" class="donut" viewBox="0 0 100 100" role="img" aria-label="Request overview chart"></svg>
                    <div class="legend" id="legend"></div>
                </div>
            </article>
        </section>

        <!-- Tables -->
        <section class="panels">

            <!-- Personal requests -->
            <article class="panel">
                <div class="panel-head">
                    <h2  class="pill">Personal</h2>
                    <label class="panel-search">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="6.5" />
                            <path d="M16 16l4.5 4.5" />
                        </svg>
                        <input type="search" id="personal-search" data-search="personal" placeholder="Search request" aria-label="Search personal requests by requester">
                    </label>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Name of Requester</th>
                                <th>Request Date<span class="sub">(MM-DD-YYYY)</span></th>
                                <th>Verification</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="personal-body"></tbody>
                    </table>
                </div>
                <div class="table-footer">
                    <span id="personal-info"></span>
                    <nav class="pagination" id="personal-pager" aria-label="Personal requests pages"></nav>
                </div>
            </article>

            <!-- Immediate family requests -->
            <article class="panel">
                <div class="panel-head">
                    <h2 class="pill">Immediate Family Requests</h2>
                    <label class="panel-search">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="6.5" />
                            <path d="M16 16l4.5 4.5" />
                        </svg>
                        <input type="search" id="family-search" data-search="family" placeholder="Search request" aria-label="Search immediate family requests by requester">
                    </label>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Name of Proxy</th>
                                <th>Name of Requester</th>
                                <th>Request Date<span class="sub">(MM-DD-YYYY)</span></th>
                                <th>Verification</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="family-body"></tbody>
                    </table>
                </div>
                <div class="table-footer">
                    <span id="family-info"></span>
                    <nav class="pagination" id="family-pager" aria-label="Immediate family requests pages"></nav>
                </div>
            </article>

        </section>

        <section class="modal" id="request-modal" aria-hidden="true" role="dialog" aria-labelledby="request-modal-title">
            <div class="modal-content">
                <button class="modal-close" id="add-medicine-close" aria-label="Close">

                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"
                            stroke-width="2">

                            <path d="M18 6L6 18M6 6l12 12" />

                        </svg>

                    </button>
                <h2 id="request-modal-title">Request Details</h2>
                <div class="modal-body" id="request-modal-body">

                </div>
            </div>

        </section>

        <!-- MODALS -->
        <!-- Approve / reject confirmation  -->
        <div class="confirm-modal is-reject" id="confirm-modal" aria-hidden="true">
            <div class="confirm-backdrop" data-confirm-close></div>

            <div class="confirm-dialog" role="alertdialog" aria-modal="true"
                aria-labelledby="confirm-title" aria-describedby="confirm-desc" tabindex="-1">

                <button type="button" class="confirm-x" data-confirm-close aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <path d="M3.5 3.5l17 17M20.5 3.5l-17 17" />
                    </svg>
                </button>

                <div class="confirm-icon" aria-hidden="true">
                    <!-- reject: warning -->
                    <svg class="only-reject" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21.2 9.6a3.2 3.2 0 0 1 5.6 0L42.4 36.6a3.2 3.2 0 0 1-2.8 4.8H8.4a3.2 3.2 0 0 1-2.8-4.8Z" />
                        <path d="M24 19.5v9" stroke-width="4.6" />
                        <circle cx="24" cy="35" r="2.2" fill="currentColor" stroke="none" />
                    </svg>
                    <!-- approve: circled check -->
                    <svg class="only-approve" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="24" cy="24" r="17" />
                        <path d="M15.5 24.5l6 6 11-12.5" />
                    </svg>
                </div>

                <h2 class="confirm-title" id="confirm-title">Reject Request?</h2>
                <p class="confirm-desc" id="confirm-desc">You are about to permanently delete the following request. This action cannot be undone.</p>

                <div class="confirm-info">
                    <div class="confirm-name" id="confirm-name"></div>
                    <div class="confirm-meta" id="confirm-date"></div>
                    <div class="confirm-meta" id="confirm-proxy" hidden></div>
                </div>

                <div class="confirm-notice">
                    <svg class="only-reject" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21.2 9.6a3.2 3.2 0 0 1 5.6 0L42.4 36.6a3.2 3.2 0 0 1-2.8 4.8H8.4a3.2 3.2 0 0 1-2.8-4.8Z" />
                        <path d="M24 19.5v9" stroke-width="4.8" />
                        <circle cx="24" cy="35" r="2.3" fill="currentColor" stroke="none" />
                    </svg>
                    <svg class="only-approve" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="24" cy="24" r="17" />
                        <path d="M15.5 24.5l6 6 11-12.5" />
                    </svg>
                    <div>
                        <strong id="confirm-notice-title">Warning!</strong>
                        <p id="confirm-notice-text">Request will be rejected and will be permanently removed from the system.</p>
                    </div>
                </div>

                <div class="confirm-actions">
                    <button type="button" class="confirm-btn confirm-cancel" id="confirm-cancel" data-confirm-close>Cancel</button>
                    <button type="button" class="confirm-btn confirm-ok" id="confirm-ok">Delete Permanently</button>
                </div>
            </div>
        </div>
    </main>

    <?php require_once "../components/mainFooter.php"; ?>
    <script src="/iBHIMS/Assets/js/requests.js"></script>
</body>

</html>
