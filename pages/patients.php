<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients & Consultations</title>
    <link rel="icon" type="image/logo" href="/iBHIMS/Assets/src/logoHead.png">


    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/mainHeader.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/footer.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/patients.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/toast.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/action-confirm.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

</head>

<body>
    <?php require_once __DIR__ . "/../components/mainHeader.php"; ?>

    <main>
        <div class="page patients-page">

            <div class="page-head">
                <h1>Patients &amp; Consultations</h1>
                <p>Consultation records, patient masterlist and this month's summary</p>
            </div>

            <div class="dashboard-row">
                <div class="stat-grid two-col">
                    <div class="stat-head">
                        <span>Monthly Summary</span>
                        <span id="statMonth"></span>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Total Consultations</p>
                        <p class="stat-value" id="totalConsultations">0</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Follow-up Consultations</p>
                        <p class="stat-value" id="followUpConsultations">0</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">New Patients</p>
                        <p class="stat-value" id="newPatients">0</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Completed Consultations</p>
                        <p class="stat-value" id="completedConsultations">0</p>
                    </div>
                    <div class="stat-progress">
                        <div>
                            <span>Completion rate</span>
                            <strong id="completionRate">0%</strong>
                        </div>
                        <div class="progress-track"><i id="completionBar"></i></div>
                    </div>
                </div>

                <div class="card overview-card">
                    <div class="overview-header">
                        <p class="card-title">Consultation Type Overview</p>
                    </div>
                    <div class="consultation-overview-content">
                        <div class="consultation-donut" id="consultationDonut">
                            <div class="donut-center">
                                <strong id="consultationTotal">0</strong>
                                <span>Total</span>
                            </div>
                        </div>
                        <div class="consultation-legend">
                            <div class="legend-row">
                                <span class="legend-label"><span class="legend-dot blood-sugar"></span>Blood Sugar</span>
                                <span class="legend-value" id="bloodSugarCount">0 (0%)</span>
                            </div>
                            <div class="legend-row">
                                <span class="legend-label"><span class="legend-dot prescription"></span>Prescription</span>
                                <span class="legend-value" id="prescriptionCount">0 (0%)</span>
                            </div>
                            <div class="legend-row">
                                <span class="legend-label"><span class="legend-dot prenatal"></span>Pre-Natal</span>
                                <span class="legend-value" id="prenatalCount">0 (0%)</span>
                            </div>
                            <div class="legend-row">
                                <span class="legend-label"><span class="legend-dot family-planning"></span>Family Planning</span>
                                <span class="legend-value" id="familyPlanningCount">0 (0%)</span>
                            </div>
                            <div class="legend-row">
                                <span class="legend-label"><span class="legend-dot child-immunization"></span>Child Immunization</span>
                                <span class="legend-value" id="childImmunizationCount">0 (0%)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card inventory-panel">
                <div class="inventory-toolbar">
                    <div class="toolbar-left">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="patientSearch" placeholder="Search patient..." autocomplete="off">
                        </div>
                        <select id="purokFilter" class="filter-select" aria-label="Filter by purok">
                            <option value="">All Puroks</option>
                        </select>
                        <!-- Options are filled by patients.js; hidden in masterlist view -->
                        <select id="typeFilter" class="filter-select" aria-label="Filter by consultation type">
                            <option value="">All Consultation Types</option>
                        </select>
                        <span class="table-view-label" id="tableViewLabel">Showing: All consultations</span>
                    </div>
                    <div class="toolbar-controls">
                        <button type="button" id="newConsultationBtn" class="btn btn-outline">
                            <i class="bi bi-plus-circle"></i> New Consultation
                        </button>
                        <button type="button" id="viewMasterlistBtn" class="btn btn-solid">
                            <i class="bi bi-people-fill"></i> View Masterlist
                        </button>
                        <button type="button" id="showConsultationsBtn" class="btn btn-solid hidden">
                            <i class="bi bi-clipboard2-pulse"></i> View Consultations
                        </button>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="inventory-table">
                        <thead id="patientsTableHead"></thead>
                        <tbody id="patientsBody">
                            <tr class="table-empty">
                                <td colspan="9">Loading...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <p class="showing-text" id="showing-text">Showing 0 to 0 of 0 items</p>
                    <div class="pagination" id="pagination" aria-label="Pagination"></div>
                </div>
            </div>

        </div>
    </main>

    <?php require_once __DIR__ . "/../components/mainFooter.php"; ?>

    <div class="modal-overlay" id="consultation-overlay" aria-hidden="true">
        <div class="wizard-box" role="dialog" aria-modal="true" aria-labelledby="consultation-modal-title">
            <div class="wizard-header">
                <div>
                    <h2 id="consultation-modal-title">New Consultation</h2>
                    <p>Create a patient consultation record</p>
                </div>
                <button type="button" class="modal-close" id="consultation-modal-close" aria-label="Close">&times;</button>
            </div>

            <div class="wizard-steps" id="wizardSteps">
                <div class="wizard-step active" data-step="1"><span>1</span><small>Type</small></div>
                <div class="wizard-line"></div>
                <div class="wizard-step" data-step="2"><span>2</span><small>Patient</small></div>
                <div class="wizard-line"></div>
                <div class="wizard-step" data-step="3"><span>3</span><small>Information</small></div>
                <div class="wizard-line"></div>
                <div class="wizard-step" data-step="4"><span>4</span><small>Details</small></div>
            </div>

            <form id="consultation-form" autocomplete="off">
                <div class="wizard-body" id="wizardBody"></div>
                <p class="form-error hidden" id="consultation-form-error"></p>
                <div class="wizard-actions">
                    <button type="button" class="btn btn-cancel" id="wizardCancelBtn">Cancel</button>
                    <div class="wizard-action-right">
                        <button type="button" class="btn btn-back hidden" id="wizardBackBtn"><i class="bi bi-arrow-left"></i> Back</button>
                        <button type="button" class="btn btn-solid hidden" id="wizardNextBtn">Next</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="patient-overlay" aria-hidden="true">
        <div class="detail-box patient-box" role="dialog" aria-modal="true" aria-labelledby="patient-title">
            <div class="modal-header">
                <h3 id="patient-title">Patient Details</h3>
                <button type="button" class="modal-close" id="patient-close" aria-label="Close">&times;</button>
            </div>
            <dl class="detail-list" id="patientInfo"></dl>
            <p class="form-section-label">Consultation History</p>
            <div class="table-wrap history-wrap">
                <table class="inventory-table history-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Consultation Type</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="patientHistory"></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="manage-overlay" aria-hidden="true">
        <div class="detail-box" role="dialog" aria-modal="true" aria-labelledby="manageTitle">
            <div class="modal-header">
                <h3 id="manageTitle">Edit</h3>
                <button type="button" class="modal-close" id="manage-close" aria-label="Close">&times;</button>
            </div>
            <form id="manage-form" autocomplete="off">
                <div id="manageBody"></div>
                <p class="form-error hidden" id="manage-error"></p>
                <div class="manage-actions">
                    <button type="button" class="btn btn-danger" id="manageArchiveBtn"><i class="bi bi-archive"></i> Archive</button>
                    <div class="wizard-action-right">
                        <button type="button" class="btn btn-cancel" id="manageCancelBtn">Cancel</button>
                        <button type="button" class="btn btn-solid" id="manageSaveBtn">Save Changes</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="detail-overlay" aria-hidden="true">
        <div class="detail-box" role="dialog" aria-modal="true" aria-labelledby="detail-title">
            <div class="modal-header">
                <h3 id="detail-title">Consultation Details</h3>
                <button type="button" class="modal-close" id="detail-close" aria-label="Close">&times;</button>
            </div>
            <dl class="detail-list" id="detailBody"></dl>
            <div class="detail-followup hidden" id="detailFollowUp">
                <button type="button" class="btn btn-solid" id="detailFollowUpBtn">
                    <i class="bi bi-plus-circle"></i> Add Follow-up Consultation
                </button>
            </div>
        </div>
    </div>

    <?php require_once __DIR__ . "/../components/toast.php"; ?>
    <?php require_once __DIR__ . "/../components/action-confirm.php"; ?>
    <script src="/iBHIMS/Assets/js/pagination.js"></script>
    <script src="/iBHIMS/Assets/js/patients.js"></script>
    <script src="/iBHIMS/Assets/js/text-size.js"></script>
</body>

</html>