<?php
require_once __DIR__ . "/../process/access-control.php";
if (empty($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <link rel="icon" type="image/logo" href="/iBHIMS/Assets/src/logoHead.png">

    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/mainHeader.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/footer.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/profile.css?v=security-questions-modal-1">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/toast.css?v=1">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap"
        rel="stylesheet">
</head>

<body>
    <?php include "../components/mainHeader.php"; ?>

    <main class="layout">
        <!-- LEFT: Profile card -->
        <section class="card profile-card">
            <div class="avatar-wrap">
                <div class="avatar" id="avatarDisplay">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 12c2.7 0 4.9-2.2 4.9-4.9S14.7 2.2 12 2.2 7.1 4.4 7.1 7.1 9.3 12 12 12zm0 2.4c-3.3 0-9.8 1.6-9.8 4.9v2.5h19.6v-2.5c0-3.3-6.5-4.9-9.8-4.9z" />
                    </svg>
                </div>
                <button class="avatar-badge" id="avatarBadge" type="button" title="Change photo" aria-label="Change profile photo">+</button>
            </div>
            <input type="file" id="avatarInput" accept="image/jpeg,image/png,image/gif,image/webp" hidden>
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
                        <button class="change-pw-btn" id="changePasswordBtn" type="button">Change</button>
                    </div>
                </div>
            </div>
            <div class="meta-row">
                <div>
                    <div class="label">Account Created</div>
                    <div class="value" id="acctCreated"></div>
                </div>
            </div>

            <form class="logout-form" action="../process/logout.php" method="post">
                <button class="logout-btn" type="submit">Logout</button>
            </form>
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
                    <div class="field span2">
                        <div class="label">Address</div>
                        <div class="value" id="infoAddress"></div>
                    </div>
                    <div class="field span2">
                        <div class="label">Purok</div>
                        <div class="value" id="infoPurok"></div>
                    </div>
                </div>

                <div class="contact-box">
                    <div class="contact-title">Contact Information</div>
                    <div class="contact-grid">
                        <div>
                            <div class="label">Contact Number</div>
                            <div class="value" id="infoContact"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card quick-actions">
                <h3>Account Recovery Questions</h3>
                <p class="security-note">Add or update your recovery answers so you can verify your account if you forget your password.</p>
                <button class="btn btn-solid security-open-btn" id="changeSecurityQuestionsBtn" type="button" aria-haspopup="dialog" aria-controls="securityQuestionsOverlay">Change Security Questions</button>
            </div>

            <div class="card quick-actions">
                <h3>Quick Actions</h3>
                <div class="actions-grid">
                    <a class="action-tile" href="patients.php">
                        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M6 3h9l5 5v13H6z" />
                                <path d="M14 3v5h5" />
                                <path d="M9 13h6M9 17h6" />
                            </svg></div>
                        <div class="label">View<br>Patients</div>
                    </a>
                    <a class="action-tile" href="inventory.php">
                        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="7" width="18" height="13" rx="2" />
                                <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                            </svg></div>
                        <div class="label">View<br>Inventory</div>
                    </a>
                    <a class="action-tile" href="reports.php">
                        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="8" r="4" />
                                <path d="M4 21c0-4 4-6 8-6s8 2 8 6" />
                            </svg></div>
                        <div class="label">View<br>Reports</div>
                    </a>
                    <a class="action-tile" href="dashboard.php">
                        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M6 3h9l5 5v13H6z" />
                                <path d="M14 3v5h5" />
                                <path d="M9 12l2 2 4-4" />
                            </svg></div>
                        <div class="label">View<br>Dashboard</div>
                    </a>
                </div>
            </div>
        </section>
    </main>

    <div class="modal-overlay security-questions-overlay" id="securityQuestionsOverlay" aria-hidden="true">
        <section class="modal security-questions-modal" role="dialog" aria-modal="true" aria-labelledby="securityQuestionsTitle" aria-describedby="securityQuestionsDescription" tabindex="-1">
            <button class="modal-close" id="closeSecurityQuestions" type="button" aria-label="Close security questions dialog">&times;</button>
            <h2 id="securityQuestionsTitle">Change Security Questions</h2>
            <p class="sub" id="securityQuestionsDescription">Enter all four recovery answers. Saving requires your current password. Answers are stored securely.</p>
            <form id="securityQuestionsForm" class="form-grid security-questions-form">
                <div class="form-field">
                    <label for="securityFavoriteColor">What is your favorite color?</label>
                    <input id="securityFavoriteColor" name="favorite_color" type="password" autocomplete="off" minlength="2" maxlength="100" required>
                </div>
                <div class="form-field">
                    <label for="securityPetName">What was the name of your first pet?</label>
                    <input id="securityPetName" name="pet_name" type="password" autocomplete="off" minlength="2" maxlength="100" required>
                </div>
                <div class="form-field">
                    <label for="securityBirthCity">In what city were you born?</label>
                    <input id="securityBirthCity" name="birth_city" type="password" autocomplete="off" minlength="2" maxlength="100" required>
                </div>
                <div class="form-field">
                    <label for="securityMotherMaiden">What is your mother's maiden name?</label>
                    <input id="securityMotherMaiden" name="mother_maiden" type="password" autocomplete="off" minlength="2" maxlength="100" required>
                </div>
                <div class="form-field full">
                    <label for="securityCurrentPassword">Current password</label>
                    <input id="securityCurrentPassword" name="current_password" type="password" autocomplete="current-password" required>
                </div>
                <div class="modal-actions security-actions form-field full">
                    <button class="btn btn-outline" id="cancelSecurityQuestions" type="button">Cancel</button>
                    <button class="btn btn-solid" id="saveSecurityQuestions" type="submit">Save Answers</button>
                </div>
            </form>
        </section>
    </div>

    <!-- Edit Information Modal -->
    <div class="modal-overlay" id="editOverlay">
        <div class="modal edit-profile-modal" role="dialog" aria-modal="true" aria-labelledby="editTitle" aria-describedby="editDescription">
            <div class="profile-edit-header">
                <span class="profile-edit-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m15 5 4 4M4 20l4-1L20 7a2.8 2.8 0 0 0-4-4L4 15v5Z" />
                    </svg>
                </span>
                <div>
                    <h2 id="editTitle">Edit Information</h2>
                    <p class="sub" id="editDescription">Update your photo and personal details.</p>
                </div>
                <button class="modal-close" id="closeEdit" type="button" aria-label="Close edit information">&times;</button>
            </div>
            <div class="modal-body">
                <div class="photo-field" id="photoField">
                    <button class="upload-box" id="uploadBox" type="button" aria-label="Choose profile photo" aria-describedby="photoHint">
                        <img class="upload-preview" id="uploadPreview" alt="Profile photo preview" hidden>
                        <span class="upload-placeholder" id="uploadPlaceholder">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M12 16V4M12 4l-4 4M12 4l4 4" />
                                <path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3" />
                            </svg>
                            Add photo
                        </span>
                    </button>
                    <div class="photo-details">
                        <h3>Profile picture</h3>
                        <p class="photo-status" id="photoStatus" aria-live="polite">No profile photo yet.</p>
                        <p class="photo-hint" id="photoHint">JPG, PNG, GIF, or WebP under 5 MB. Choose a photo or drag one here.</p>
                        <div class="photo-actions">
                            <button class="photo-choose" id="choosePhoto" type="button">Choose photo</button>
                            <button class="photo-remove" id="removePhoto" type="button" hidden>Remove photo</button>
                            <button class="photo-discard" id="discardPhoto" type="button" hidden>Discard selection</button>
                        </div>
                    </div>
                </div>
                <form class="form-grid" id="editForm">
                    <div class="profile-form-heading">
                        <h3>Personal details</h3>
                        <p>Keep your contact information up to date.</p>
                    </div>
                    <div class="form-field full">
                        <label for="fullName">Full Name</label>
                        <input type="text" id="fullName" placeholder="Enter full name" autocomplete="name">
                    </div>
                    <div class="form-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" disabled>
                    </div>
                    <div class="form-field">
                        <label for="contact">Contact Number</label>
                        <input type="tel" id="contact" placeholder="Enter number" autocomplete="tel">
                    </div>
                    <div class="form-field">
                        <label for="dob">Date of Birth</label>
                        <input type="date" id="dob">
                    </div>
                    <div class="form-field">
                        <label for="sex">Sex</label>
                        <select id="sex">
                            <option value="">Select sex</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-field full">
                        <label for="address">Address</label>
                        <input type="text" id="address" placeholder="Enter address" autocomplete="street-address">
                    </div>
                    <div class="form-field full">
                        <label for="purok">Purok</label>
                        <select id="purok" name="purok_id" aria-describedby="purokHelp" disabled>
                            <option value="">Not assigned</option>
                        </select>
                        <small class="purok-help" id="purokHelp">Only BHW accounts can change this field.</small>
                    </div>
                </form>
            </div>
            <div class="modal-actions">
                <button class="btn btn-outline" id="cancelEdit" type="button">Cancel</button>
                <button class="btn btn-solid" id="saveEdit" type="button">Save Changes</button>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="passwordOverlay">
        <div class="modal password-modal" role="dialog" aria-modal="true" aria-labelledby="passwordTitle">
            <button class="modal-close" id="closePassword" type="button" aria-label="Close">&times;</button>
            <h2 id="passwordTitle">Change Password</h2>
            <form id="passwordForm" class="password-form">
                <div class="form-field">
                    <label for="currentPassword">Current Password</label>
                    <input id="currentPassword" type="password" autocomplete="current-password" required>
                </div>
                <div class="form-field">
                    <label for="newPassword">New Password</label>
                    <input id="newPassword" type="password" autocomplete="new-password" minlength="8" required>
                </div>
                <div class="form-field">
                    <label for="confirmPassword">Confirm New Password</label>
                    <input id="confirmPassword" type="password" autocomplete="new-password" minlength="8" required>
                </div>
                <div class="modal-actions">
                    <button class="btn btn-outline" id="cancelPassword" type="button">Cancel</button>
                    <button class="btn btn-solid" id="savePassword" type="submit">Change Password</button>
                </div>
            </form>
        </div>
    </div>

    <?php require __DIR__ . "/../components/toast.php"; ?>
    <?php require_once "../components/mainFooter.php"; ?>
    <script src="/iBHIMS/Assets/js/profile.js?v=security-questions-modal-1"></script>
    <script src="/iBHIMS/Assets/js/text-size.js"></script>
</body>

</html>