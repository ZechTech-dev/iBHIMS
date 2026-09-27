# Latest update: interactive report previews
- Enabled Show reports with immediate empty forms and changing BHW/BNS, Barangay/Muñoz, month, and purok filters.
- Added photographed report templates, six named purok rows, scoped read-only retrieval, optional data tables, and section navigation.
- Preserved separate BNS pregnancy observations and BHW maternal service/count reporting.
- Connected the retained Required Action table to its existing endpoint.
- Widened only Inventory’s Expiring Soon dialog with an ID-scoped CSS override.
- See REPORT_PREVIEW_SETUP.md for the exact file list, data mapping, setup, and current limitations.

# Reports page cleanup and reference review

Removed the Consultation Reports and Inventory Reports sections, their four tables, summary cards, and dashboard-period filters. Kept only Required Action in the Reports page body. Inventory files are unchanged. The BHW/BNS modal remains pending the two official-form decisions in REPORT_REFERENCE_REVIEW.md; this delivery does not claim the new modal is functional.

Files changed: pages/reports.php and CHANGES.md. File added: REPORT_REFERENCE_REVIEW.md. No schema changes.

---

# Dashboard reference structure

Restored the supplied three-column top layout, inventory-left/service-and-employees-right layout, live service donut, and three-column clinic information section. See DASHBOARD_CHANGES.md.

---

# Functional dashboard using Inventory CSS

The dashboard now directly reuses Inventory CSS components and loads real account, patient, consultation, medicine, and administrator employee data. See DASHBOARD_CHANGES.md for file changes, definitions, access rules, installation, and verification limits.

---

# Dashboard design alignment

Aligned the dashboard with Inventory and Reports and restored the shared header/footer appearance. See DASHBOARD_CHANGES.md for the exact changed files, behavior, and installation steps.

---

# Reports page set to a static design preview

Reports now keeps its existing page layout while showing placeholder dashes and a clear preview notice. Month selection, filters, Show Reports, editors, report dialogs, and report data loading are disconnected. The existing role gate remains. The report APIs, classes, and migrations stay in the package as inactive groundwork for a later decision.

Files changed in this update:
- Reworked: `pages/reports.php` (static, authorized preview with inactive controls).
- Updated: `Assets/css/reports.css` (preview notice and disabled control styling).
- Updated: `REPORTS_SETUP.md` (clarifies that the preview requires no report migration).
- Updated: `CHANGES.md`.

---

# Confirmed purok names update

Pre-loaded Centro, Sineguelas, Ramirez, Maligaya West, Maligaya East, and Hilltop using the names confirmed by the user and cabinet labels in other-datas. The supplied photographs are references; client records and BHW account assignments are not inferred from them.

Files changed in this update:
- Updated: `config/migrations/20260926_monthly_reports.sql` (initial setup now includes the six names).
- Added: `config/migrations/20260927_seed_puroks.sql` (adds names to an already-installed reporting module).
- Updated: `REPORTS_SETUP.md` (new and existing installation steps).
- Updated: `CHANGES.md`.

Both seed paths preserve existing IDs, assignments, and reports. Existing additional puroks are not removed automatically.

---

# Monthly reports update

Added Show Reports, the Barangay/purok chooser, the numerical Muñoz summary, monthly encoding, supporting lists, administrator purok assignments, and shared inventory/report modal CSS. The previous inventory fixes remain included.

Read REPORTS_SETUP.md before installing. Import only config/migrations/20260926_monthly_reports.sql into your existing database. Read REVIEW_SUGGESTIONS.md for the requested recommendations about inventory, reports, login, access control, and password recovery.

## Files changed in this reporting update

- Added: `Api/monthly-reports.php`
- Added: `Assets/css/componentsCSS/modals.css`
- Updated: `Assets/css/reports.css`
- Added: `Assets/js/monthly-reports.js`
- Updated: `Assets/js/reports.js`
- Added: `REPORTS_SETUP.md`
- Added: `REVIEW_SUGGESTIONS.md`
- Added: `classes/MonthlyReport.php`
- Added: `components/report-modals.php`
- Added: `config/migrations/20260926_monthly_reports.sql`
- Added: `config/report-definitions.php`
- Updated: `pages/inventory.php`
- Updated: `pages/reports.php`
- Updated: `CHANGES.md`

---

# iBHIMS (20) inventory fixes

## Changes
- The Edit form now loads every existing medicine value, including the hidden medicine ID, before opening.
- Saving without changes works; users can change one field without retyping the others.
- The edit form uses the single-medicine endpoint and retains categories outside the default list.
- Zero stock and zero reorder levels stay as zero.
- BHW users see and submit stock count only; the existing server role check remains in place.
- Delete All opens a matching inventory modal asking: "Do you want to delete all expired medicines?"
- Cancel, close, outside click, and Escape dismiss the confirmation without deleting anything.
- The delete request runs only after confirmation. Progress, success, and errors appear inside the modal instead of browser alert/confirm boxes.
- The modal prevents duplicate delete requests and keeps keyboard focus inside it.
- Simple single-line comments describe the main functions and file features across PHP, JavaScript, CSS, and SQL source files.

## Install
1. Back up your current iBHIMS folder.
2. Copy the included iBHIMS folder over C:\xampp\htdocs\iBHIMS.
3. Keep the database connection settings appropriate for your local XAMPP setup.
4. Refresh Inventory with Ctrl+F5 to load the updated JavaScript and CSS.

No database import or schema change is needed for these fixes.
The existing delete handler still marks medicines with linked records Inactive and permanently deletes medicines without linked records.

## Verification
- All 5 JavaScript files passed Node syntax checks.
- All 44 PHP files passed PHP syntax parsing.
- The 42 PHP files changed only for comments retain the original code structure.
- Simulated DOM/API checks passed for ADMIN, SUPERADMIN, NURSE, and BHW: all edit fields load, no-change saves work, a stock-only change retains the ID and other values, custom categories remain selected, and zero values remain zero.
- Modal tests passed for cancellation, Escape, error display, retry, successful confirmation, and duplicate-click prevention.
- A live PHP/MySQL XAMPP run and visual browser review were not available here. The behavior tests used simulated API responses, not your database.

## Files with functional changes
- `Assets/js/inventory.js`
- `Assets/css/inventory.css`
- `pages/inventory.php`
- `Api/get-medicine.php`

## Other files updated for comments
- `Api/delete-expired-medicines.php`
- `Api/delete-medicine.php`
- `Api/inventory.php`
- `Api/notifications.php`
- `Api/report-summary.php`
- `Api/reports-table.php`
- `Api/request-api.php`
- `Api/update-medicine.php`
- `Assets/css/componentsCSS/footer.css`
- `Assets/css/componentsCSS/header.css`
- `Assets/css/componentsCSS/mainFooter.css`
- `Assets/css/componentsCSS/mainHeader.css`
- `Assets/css/componentsCSS/styles.css`
- `Assets/css/documentRequest.css`
- `Assets/css/forgotPassword.css`
- `Assets/css/landingPage.css`
- `Assets/css/login.css`
- `Assets/css/otpPassword.css`
- `Assets/css/reports.css`
- `Assets/css/requests.css`
- `Assets/js/documentReq.js`
- `Assets/js/notifications.js`
- `Assets/js/reports.js`
- `Assets/js/requests.js`
- `auth/forgotPassword.php`
- `auth/login.php`
- `auth/resetPassword.php`
- `auth/resetSuccess.php`
- `auth/securityQuestion.php`
- `classes/PasswordReset.php`
- `classes/inventory-information.php`
- `classes/reports.php`
- `components/footer.php`
- `components/header.php`
- `components/mainFooter.php`
- `components/mainHeader.php`
- `config/database.sql`
- `config/db.php`
- `config/email.php`
- `config/temp.php`
- `pages/dashboard.php`
- `pages/documentRequest.php`
- `pages/employees.php`
- `pages/landingPage.php`
- `pages/patients.php`
- `pages/reports.php`
- `pages/requests.php`
- `process/access-control.php`
- `process/add-medicine.php`
- `process/document-request.php`
- `process/forgotPassword.php`
- `process/loginProcess.php`
- `process/logout.php`
- `process/otp.php`
- `process/register-process.php`
- `process/resetPassword.php`
- `process/verifySecurity.php`
