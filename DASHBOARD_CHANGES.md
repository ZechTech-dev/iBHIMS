# Reference structure update

The dashboard now follows the supplied layout: welcome/profile card at top left, Today/This Week counters stacked in the middle, and clock/recent consultations on the right. Inventory sits below on the left; Service Overview and administrator Employees sit in the right column. Three health-center information columns sit above the shared footer.

The service donut uses live monthly consultation totals, with up to five named service groups and remaining groups combined as Other services. Zero records display an empty ring. The legend and ring use the same totals.

Changed in this revision: `pages/dashboard.php`, `Assets/css/dashboard.css`, `DASHBOARD_CHANGES.md`, and `CHANGES.md`. Database queries, role restrictions, server search, and Inventory CSS reuse remain intact. Recent Consultations is retained because the current schema has no appointments table. Employee details remain Admin/Super Admin only.

Validation: PHP and CSS syntax parsing passed. A static structural preview was checked in Chromium at 1440px and 390px with no horizontal page overflow. This preview used placeholder output, not a live PHP/MySQL session. Live database integration still needs local XAMPP verification.

---

# Dashboard using Inventory CSS and real records

## Files changed in this revision
- `pages/dashboard.php`: loads `inventory.css` directly and reuses its page header, card, stat, button, search-box, table, and status-pill classes. Loads real data with per-section error handling and role checks.
- `Assets/css/dashboard.css`: reduced to dashboard layout, clock, errors, and responsive adjustments. No second palette, badge system, table theme, or shared-header overrides.
- `Assets/js/dashboard.js`: live Philippine clock only; search now submits a real database query.
- `DASHBOARD_CHANGES.md`: current behavior and setup notes.
- `CHANGES.md`: revision summary.

## File added
- `classes/Dashboard.php`: simple read-only dashboard class with prepared queries for the signed-in account, patient counts, services, recent consultations, medicines, and administrator employee lists.

## Inventory CSS reused
`page`, `inventory-header`, `card`, `card-title`, `card-header-row`, `stat-grid`, `stat-card`, `stat-green`, `stat-blue`, `stat-orange`, `stat-value`, `stat-label`, `stat-sub`, `btn`, `btn-outline`, `btn-solid`, `search-box`, `inventory-panel`, `table-wrap`, `inventory-table`, `med-name`, `status-pill`, `status-instock`, `status-lowstock`, `pill-red`, `stock-count-list`, and `view-all`.

Inventory CSS itself and the shared header/footer are unchanged in this revision.

## Connected features
- Welcome: current account name and role from `users` and `roles`; inactive or missing accounts are logged out.
- Patients today / this week: distinct patients with recorded consultations in the period. Week starts Monday. New means their earliest recorded consultation falls in the period; remaining patients are returning. Multiple visits do not count a patient twice in the same period.
- Consultations this month and service table: records grouped by `consultations.type`, with blank types labeled Unspecified service. These are consultation rows, not distinct patients.
- Recent consultations: four latest recorded consultations, showing record ID, type, and date. Upcoming appointments were removed because the current database has no appointment table.
- Inventory: up to 20 matching non-Inactive medicine rows, stock values, and stored status. Expiration dates before today show Expired, matching the Inventory endpoint's expiration rule without writing changes.
- Employees: Admin/Super Admin only. Up to 20 matching staff accounts. Existing `report_puroks` assignments are displayed if that table exists; otherwise the column says Not configured. This does not require enabling Reports or importing its migrations.
- Search: prepared database queries for medicine/generic names and administrator employee names. Clear removes the filter. Refresh reloads current records. Counts and service totals are independent of table search.
- Clock: Asia/Manila. Consultation DATETIME values are interpreted as Philippine local time, consistent with the application.
- Access: only staff roles receive clinical and inventory summaries. Employee records require an administrator role. Current database and session roles must both permit access. Other signed-in users receive their account welcome and Requests link.
- Failures: failed sections display unavailable instead of misleading zeros. Details are logged server-side; database errors are not printed to the page.

## Install
Back up your current iBHIMS folder. Extract the complete iBHIMS folder into XAMPP htdocs, retaining your local `config/db.php` connection settings. Refresh with Ctrl+F5. No new database import is needed. Do not import `config/database.sql` into an existing installation: it drops the database.

Requires the existing tables and mysqli/mysqlnd used by the system. The full package includes earlier inventory fixes and leaves Reports as a static design preview.

## Verification
Changed PHP files passed PHP 8 syntax parsing. Dashboard JavaScript and CSS passed syntax checks. The patient counting query passed isolated SQLite checks for duplicate visits, new/returning classification, weekly range, exclusion of future records, and empty periods. These checks do not replace a MySQL integration run. PHP/MySQL runtime and browser layout verification were not available here; verify locally with the actual database before use.
