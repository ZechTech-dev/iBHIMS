<?php
// session_start();
// require_once __DIR__ . '/../process/access-control.php';
// requireManagement();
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
    <link rel="stylesheet" href="/iBHIMS/Assets/css/profile.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap"
        rel="stylesheet">
</head>

<body>
    <?php include("../components/mainHeader.php") ?>

    <main class="layout">
        <!-- LEFT: Profile card -->
        <section class="card profile-card">
            <div class="avatar-wrap">
                <div class="avatar" id="avatarDisplay">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 12c2.7 0 4.9-2.2 4.9-4.9S14.7 2.2 12 2.2 7.1 4.4 7.1 7.1 9.3 12 12 12zm0 2.4c-3.3 0-9.8 1.6-9.8 4.9v2.5h19.6v-2.5c0-3.3-6.5-4.9-9.8-4.9z" />
                    </svg>
                </div>
                <button class="avatar-badge" id="avatarBadge" title="Change photo">+</button>
            </div>
            <input type="file" id="avatarInput" accept="image/*" hidden>
            <h2 id="displayFullShortName"></h2>
            <div class="role-pill" id="displayRole"></div>
            <div class="id-tag" id="displayId"></div>

            <div class="section-label" style="width:100%">Account Information</div>
            <div class="acct-row">
                <div>
                    <div class="label">Username</div>
                    <div class="value" id="acctUsername"></div>
                </div>
                <div>
                    <div class="label">Password</div>
                    <div class="pw-wrap">
                        <span class="value">••••••••</span>
                        <button class="change-pw-btn">Change</button>
                    </div>
                </div>
            </div>
            <div class="meta-row">
                <div>
                    <div class="label">Account Created</div>
                    <div class="value" id="acctCreated"></div>
                </div>
                <div>
                    <div class="label">Last Login</div>
                    <div class="value" id="acctLastLogin"></div>
                </div>
            </div>

            <button class="logout-btn" id="logoutBtn">Logout</button>
        </section>

        <!--  Personal info and quick actions -->
        <section class="right-col">
            <div class="card">
                <div class="panel-head">
                    <h3><span class="dot"></span> Personal Information</h3>
                    <button class="edit-link" id="openEdit"> Edit Information</button>
                </div>
                <div class="info-grid">
                    <div class="field span2">
                        <div class="label">Full Name</div>
                        <div class="value" id="infoFullName"></div>
                    </div>
                    <div class="field">
                        <div class="label">Age</div>
                        <div class="value" id="infoAge"></div>
                    </div>
                    <div class="field">
                        <div class="label">Sex</div>
                        <div class="value" id="infoSex"></div>
                    </div>
                    <div class="field span2">
                        <div class="label">Username</div>
                        <div class="value" id="infoUsername"></div>
                    </div>
                    <div class="field span2">
                        <div class="label">Date of Birth</div>
                        <div class="value" id="infoDob"></div>
                    </div>
                    <div class="field span2" style="grid-column:1/-1">
                        <div class="label">Address</div>
                        <div class="value" id="infoAddress"></div>
                    </div>
                </div>

                <div class="contact-box">
                    <div class="contact-title">Contact Information</div>
                    <div class="contact-grid">
                        <div>
                            <div class="label">Contact Number</div>
                            <div class="value" id="infoContact"></div>
                        </div>
                        <div>
                            <div class="label">Email Address</div>
                            <div class="value" id="infoEmail"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card quick-actions">
                <h3>Quick Actions</h3>
                <div class="actions-grid">
                    <div class="action-tile">
                        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M6 3h9l5 5v13H6z" />
                                <path d="M14 3v5h5" />
                                <path d="M9 13h6M9 17h6" />
                            </svg></div>
                        <div class="label">View<br>Patients</div>
                    </div>
                    <div class="action-tile">
                        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="7" width="18" height="13" rx="2" />
                                <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                            </svg></div>
                        <div class="label">View<br>Inventory</div>
                    </div>
                    <div class="action-tile">
                        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="8" r="4" />
                                <path d="M4 21c0-4 4-6 8-6s8 2 8 6" />
                            </svg></div>
                        <div class="label">View<br>Reports</div>
                    </div>
                    <div class="action-tile">
                        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M6 3h9l5 5v13H6z" />
                                <path d="M14 3v5h5" />
                                <path d="M9 12l2 2 4-4" />
                            </svg></div>
                        <div class="label">View Document<br>Requests</div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Edit Information Modal -->
    <div class="modal-overlay" id="editOverlay">
        <div class="modal">
            <button class="modal-close" id="closeEdit">✕</button>
            <h2>Edit Information</h2>
            <p class="sub">Fill in the details below to edit your information</p>
            <div class="modal-body">
                <div class="upload-box" id="uploadBox">
                    <img class="upload-preview" id="uploadPreview" alt="Profile preview" hidden>
                    <div class="upload-placeholder" id="uploadPlaceholder">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 16V4M12 4l-4 4M12 4l4 4" />
                            <path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3" />
                        </svg>
                        Profile Picture *
                        <small>Drag or click to upload photo</small>
                    </div>
                </div>
                <form class="form-grid" id="editForm">
                    <div class="form-field full">
                        <label for="fullName">Full Name</label>
                        <input type="text" id="fullName" placeholder="Enter full name">
                    </div>
                    <div class="form-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" disabled>
                    </div>
                    <div class="form-field">
                        <label for="dob">Date of Birth</label>
                        <input type="date" id="dob">
                    </div>
                    <div class="form-field full">
                        <label for="address">Address *</label>
                        <input type="text" id="address" placeholder="Enter address">
                    </div>
                    <div class="form-field">
                        <label for="email">Email *</label>
                        <input type="email" id="email" placeholder="Enter email address">
                    </div>
                    <div class="form-field">
                        <label for="contact">Contact Number *</label>
                        <input type="tel" id="contact" placeholder="Enter number">
                    </div>
                </form>
            </div>
            <div class="modal-actions">
                <button class="btn btn-outline" id="cancelEdit">Cancel</button>
                <button class="btn btn-solid" id="saveEdit">Save Edit</button>
            </div>
        </div>
    </div>

    <div class="toast" id="toast"></div>
    <?php require_once("../components/mainfooter.php") ?>
    <script src="/iBHIMS/Assets/js/profile.js"></script>
</body>

</html>