<?php
// Manage employee accounts.
require_once __DIR__ . "/../process/access-control.php";
requireAdmin();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees</title>

    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/mainHeader.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/footer.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/employees.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body>
    <?php require_once __DIR__ . '/../components/mainHeader.php'; ?>

    <main>
        <div class="page employees-page">

            <div class="page-head">
                <h1>Employees</h1>
                <p>Barangay staff accounts and positions</p>
            </div>

            <!-- Stat tiles + employees by position -->
            <div class="emp-top">
                <div class="tile-grid">
                    <div class="card tile">
                        <span class="tile-icon tile-blue"><i class="bi bi-people-fill"></i></span>
                        <div>
                            <p class="tile-label">Total Employees</p>
                            <p class="tile-value" id="totalEmployees">0</p>
                        </div>
                    </div>
                    <div class="card tile">
                        <span class="tile-icon tile-orange"><i class="bi bi-briefcase-fill"></i></span>
                        <div>
                            <p class="tile-label">Total Roles</p>
                            <p class="tile-value" id="totalRoles">0</p>
                        </div>
                    </div>
                    <div class="card tile">
                        <span class="tile-icon tile-green"><i class="bi bi-person-check-fill"></i></span>
                        <div>
                            <p class="tile-label">Active Employees</p>
                            <p class="tile-value" id="activeEmployees">0</p>
                        </div>
                    </div>
                    <div class="card tile">
                        <span class="tile-icon tile-red"><i class="bi bi-person-x-fill"></i></span>
                        <div>
                            <p class="tile-label">Inactive Employees</p>
                            <p class="tile-value" id="inactiveEmployees">0</p>
                        </div>
                    </div>
                </div>

                <div class="card position-card">
                    <div class="position-head">
                        <p class="card-title">Employees by Position</p>
                        <span class="position-total" id="positionTotal"></span>
                    </div>
                    <div class="bar-list" id="positionBars"></div>
                </div>
            </div>

            <!-- Table -->
            <div class="card emp-panel">
                <div class="emp-toolbar">
                    <div class="toolbar-left">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="empSearch" placeholder="Search employee..." autocomplete="off">
                        </div>
                        <select id="positionFilter" class="filter-select" aria-label="Filter by position">
                            <option value="">All Positions</option>
                        </select>
                    </div>
                    <button type="button" id="addEmployeeBtn" class="btn btn-solid">
                        <i class="bi bi-plus-circle"></i> Add Employee
                    </button>
                </div>

                <div class="table-wrap">
                    <table class="emp-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Position</th>
                                <th>ID</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="empBody">
                            <tr class="table-empty">
                                <td colspan="5">Loading...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <p class="showing-text" id="showingText">Showing 0 to 0 of 0 items</p>
                    <div class="pagination" id="pagination"></div>
                </div>
            </div>

        </div>
    </main>

    <?php require_once __DIR__ . '/../components/mainFooter.php'; ?>

    <!-- View (ID card) -->
    <div class="modal-overlay" id="view-overlay">
        <div class="id-card" role="dialog" aria-modal="true" aria-label="Employee ID">
            <div class="id-card-head">
                <div class="id-brand">
                    <span class="seal">BM</span>
                    <div>
                        <strong>Barangay Magtanggol</strong>
                        <small>Science City of Muñoz, Nueva Ecija</small>
                    </div>
                </div>
                <button type="button" class="close-btn" id="view-close" aria-label="Close">&times;</button>
            </div>
            <div class="id-card-body">
                <div class="id-photo" id="viewPhoto"></div>
                <dl class="id-details">
                    <dt>Employee Name:</dt>
                    <dd class="id-name" id="viewName"></dd>
                    <dt>ID No.</dt>
                    <dd id="viewUser"></dd>
                    <dt>Birthday:</dt>
                    <dd id="viewBirth"></dd>
                    <dt>Position:</dt>
                    <dd id="viewPosition"></dd>
                    <dt>Email:</dt>
                    <dd class="id-plain" id="viewEmail"></dd>
                    <dt>Date created (MM/DD/YY):</dt>
                    <dd id="viewCreated"></dd>
                </dl>
            </div>
            <p class="id-foot">This is not an official ID and should only be used for this system</p>
        </div>
    </div>

    <!-- Add / edit -->
    <div class="modal-overlay" id="form-overlay">
        <div class="emp-modal" role="dialog" aria-modal="true" aria-labelledby="formTitle">
            <div class="emp-modal-head">
                <div>
                    <h2 id="formTitle">Add Employee</h2>
                    <p id="formSub">Fill in the information below to add new employee</p>
                </div>
                <button type="button" class="close-btn" id="form-close" aria-label="Close">&times;</button>
            </div>

            <form id="empForm" autocomplete="off">
                <div class="top-grid">
                    <div class="photo-col">
                        <span class="field-label">Profile Picture</span>
                        <label class="dropzone" id="dropzone" for="empPhoto">
                            <img id="photoPreview" class="hidden" alt="">
                            <span id="dropHint">
                                <i class="bi bi-person-circle"></i>
                                <strong>Drag or click to upload</strong>
                                <small>JPG or PNG, up to 2 MB</small>
                            </span>
                        </label>
                        <input type="file" id="empPhoto" name="profile_picture" accept="image/jpeg,image/png" hidden>
                    </div>

                    <div class="info-col">
                        <div class="field">
                            <span class="field-label">Full Name <small>(FN/MI/LN)</small> <b>*</b></span>
                            <div class="name-row">
                                <input type="text" id="first_name" name="first_name" placeholder="First name" required>
                                <input type="text" id="middle_name" name="middle_name" placeholder="M.I.">
                                <input type="text" id="last_name" name="last_name" placeholder="Last name" required>
                            </div>
                        </div>

                        <div class="field-row">
                            <div class="field">
                                <label class="field-label" for="role_id">Position <b>*</b></label>
                                <select id="role_id" name="role_id" required>
                                    <option value="">Select position</option>
                                </select>
                            </div>
                            <div class="field hidden" id="statusRow">
                                <label class="field-label" for="status">Status</label>
                                <select id="status" name="status">
                                    <option value="Active">Active</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                            </div>
                        </div>

                        <div class="field">
                            <span class="field-label">ID <b>*</b></span>
                            <div class="id-modes" id="idModes">
                                <label><input type="radio" name="id_mode" value="auto" checked> Generate automatically <em>Recommended</em></label>
                                <label><input type="radio" name="id_mode" value="manual"> Input manually</label>
                            </div>
                            <div class="id-input">
                                <input type="text" id="username" name="username" placeholder="Employee ID" readonly>
                                <button type="button" class="btn btn-outline" id="genBtn"><i class="bi bi-magic"></i> Generate</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label class="field-label" for="birth_date">Birth Date <b>*</b></label>
                        <input type="date" id="birth_date" name="birth_date" required>
                    </div>
                    <div class="field">
                        <label class="field-label" for="sex">Sex <b>*</b></label>
                        <select id="sex" name="sex" required>
                            <option value="">Select sex</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label class="field-label" for="email">Email <small>(optional)</small></label>
                        <input type="email" id="email" name="email" placeholder="Enter email address">
                    </div>
                    <div class="field">
                        <label class="field-label" for="contact_no">Contact Number <small>(optional)</small></label>
                        <input type="text" id="contact_no" name="contact_no" placeholder="Enter number">
                    </div>
                </div>

                <div class="field">
                    <label class="field-label" for="address">Address <small>(optional)</small></label>
                    <input type="text" id="address" name="address" placeholder="Enter address">
                </div>

                <div class="field-row">
                    <div class="field">
                        <label class="field-label" for="password" id="pwLabel">Password <b>*</b></label>
                        <div class="pw-wrap">
                            <input type="password" id="password" name="password" placeholder="At least 8 characters" autocomplete="new-password">
                            <button type="button" class="pw-toggle" data-target="password" aria-label="Show or hide password"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="confirm_password" id="pw2Label">Confirm Password <b>*</b></label>
                        <div class="pw-wrap">
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter password" autocomplete="new-password">
                            <button type="button" class="pw-toggle" data-target="confirm_password" aria-label="Show or hide password"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                </div>

                <p class="form-error hidden" id="empFormError"></p>

                <div class="emp-actions">
                    <button type="button" class="btn btn-cancel" id="formCancelBtn">Cancel</button>
                    <button type="button" class="btn btn-solid" id="saveBtn">Add Employee</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete confirmation -->
    <div class="modal-overlay" id="delete-overlay">
        <div class="confirm-box" role="dialog" aria-modal="true" aria-labelledby="deleteTitle">
            <button type="button" class="close-btn" id="delete-close" aria-label="Close">&times;</button>
            <span class="warn-icon"><i class="bi bi-exclamation-triangle"></i></span>
            <h3 id="deleteTitle">Delete Employee?</h3>
            <p>You are about to permanently delete this employee.<br>This action cannot be undone.</p>

            <div class="confirm-person">
                <span class="avatar avatar-lg" id="delAvatar"></span>
                <div>
                    <strong id="delName"></strong>
                    <small id="delMeta"></small>
                </div>
            </div>

            <div class="warn-box">
                <strong>Warning!</strong>
                <span>All data and records associated with this employee will be permanently removed from the system.</span>
            </div>

            <p class="form-error hidden" id="deleteError"></p>

            <div class="confirm-actions">
                <button type="button" class="btn btn-cancel" id="deleteCancelBtn">Cancel</button>
                <button type="button" class="btn btn-danger" id="deleteConfirmBtn">Delete Permanently</button>
            </div>
        </div>
    </div>

    <script src="/iBHIMS/Assets/js/employee.js"></script>
</body>

</html>