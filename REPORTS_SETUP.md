# Monthly reporting setup

## Current status: tentative design preview

The Reports page is currently a static visual preview. It does not query or change report data, and its controls are inactive. The existing report API, classes, and database migrations remain in the package as future implementation groundwork, but the page does not load or call them. No report migration is needed to use this preview.

The remaining sections below document the paused implementation only. Do not follow the install or usage steps until report functionality is intentionally re-enabled and reviewed.

This update keeps the previous inventory fixes and adds monthly encoding for Barangay and Muñoz reports.

## Install on your existing XAMPP database

1. Back up your current iBHIMS folder and database.
2. Copy this iBHIMS folder over `C:\xampp\htdocs\iBHIMS`, keeping the connection settings appropriate for your local database in `config/db.php`.
3. Open phpMyAdmin, select your existing iBHIMS database, and import **only** `config/migrations/20260926_monthly_reports.sql`.
4. Refresh Reports using Ctrl+F5.
5. Sign in as Admin or Super Admin. Open **Purok Assignments**, select each pre-loaded purok, and assign its responsible BHW. The six names are Centro, Sineguelas, Ramirez, Maligaya West, Maligaya East, and Hilltop. BHW assignments and report figures are not prefilled.
6. Click **Show Reports**, select the month, choose **Barangay**, and choose a purok.
7. Click **Encode / Edit Report**. Enter the numerical totals and supporting records, then save.
8. Choose **Show Reports → Muñoz** to display the consolidated numerical report.

The migration creates four new tables with `CREATE TABLE IF NOT EXISTS`. It does not drop your database, change existing patient records, or replace inventory data. It requires the existing `users` table. The report module also uses the existing `roles` and `audit_logs` tables.

**Do not import `config/database.sql` to install this update.** That original file contains a database reset and a malformed sample `document_requests` INSERT. Use the migration above on the working database.

Requirements: PHP 8 or newer, mysqli with mysqlnd, mbstring, and MySQL/MariaDB with InnoDB. These are commonly available in XAMPP; check your local PHP configuration.

## If you already installed the previous reports update

Import only `config/migrations/20260927_seed_puroks.sql`. It adds missing names and preserves existing purok IDs, BHW assignments, and saved reports. Re-running either migration does not duplicate these names.

If you created placeholder puroks such as Purok 1, rename those records to their actual names in Purok Assignments before importing the seed file. This preserves the reports linked to their IDs and avoids adding placeholder areas to the Muñoz totals. Do not assume a placeholder-to-name mapping.

## What each choice shows

| Choice | What appears on the Reports page |
| --- | --- |
| Barangay | The selected purok's BHW accomplishment summary beside its supporting tables |
| Muñoz | Numerical totals combined across all configured puroks; no individual client names |

The tables appear outside the chooser modal. They sit side by side on wide screens and stack on small screens. Both the inventory and report dialogs load `Assets/css/componentsCSS/modals.css`, copied from the existing inventory modal rules.

Supporting tables follow the supplied examples: immunization, Bantay Presyon, family planning, maternal health care, child health care, referrals, and other activities. They retain the named service fields from the samples and add an optional visit date for monthly validation.

The summary preserves the form's program groups. OPV and IPV, and AP and PP, are separate numerical rows so each can be summed correctly. Sanitation counts are entered once for the selected purok; the Muñoz view adds those counts across puroks.

## Monthly encoding rules

- Blank means not encoded. Zero means the count has been checked and is zero.
- Numerical totals are entered manually from verified source records. Supporting lists do not automatically increase the totals: a list row can represent a dose, a visit, a measurement, or multiple services.
- Confirm the counting rules with the nurse before use, especially unique clients versus visits, vaccine doses, VIA referral versus completed screening, and repeated services across puroks.
- Use the patient's assigned/resident purok consistently, so the same service is not counted by multiple BHWs.
- Household, population, toilet, and water figures describe the selected month's coverage. They are not added across months.
- A partial Muñoz sum is labeled with the number of puroks that encoded that item. Missing purok data never silently becomes zero.
- Household counts with water or toilets cannot exceed the encoded number of households.
- Visit dates, when entered, must fall within the selected report month.
- Supporting records allow up to 1,000 rows per report. Totals accept whole numbers from 0 to 1,000,000.
- The editor retains existing values. Failed saves keep the entered data on screen. A revision check rejects an outdated edit if another user has already saved the same report.
- Saving replaces that purok/month's current values and supporting list in one transaction; it also records the editor in `audit_logs`.

## Access rules

| Role | Barangay detail reports | Muñoz numbers | Purok assignments |
| --- | --- | --- | --- |
| BHW | View and encode assigned puroks only | View consolidated totals | No |
| Nurse | View and encode all puroks | View consolidated totals | No |
| Admin / Super Admin | View and encode all puroks | View consolidated totals | Add and update |

A purok has one responsible BHW; one BHW can handle multiple puroks. An unassigned BHW cannot open another purok by changing the URL. The new endpoint checks the active account and role in the database, verifies purok access, and requires a session token for writes.

Purok access follows the current assignment. Changes retain existing reports. Historical assignment periods, report approval, and locked approved versions are possible next improvements.

Prepared-by text is the user who last saved the report. Checked-by and approved-by spaces remain blank; they do not imply that a reviewer has approved it. Showing a report does not submit it to an outside office. Export/printing and electronic submission are not part of this update.

## Verification performed

- PHP syntax parsing: all 48 PHP files passed.
- JavaScript syntax checks: all 6 script files passed.
- DOM tests with simulated API responses: chooser flow, report layout, editor prefill, blank versus zero, escaped client text, retained data after errors, unsaved-change confirmation, duplicate-save prevention, numerical-only Muñoz output, and partial-total labels passed.
- Headless Chromium checks with simulated API responses: selecting Barangay, opening and saving the editor, selecting Muñoz, and desktop/mobile modal rendering passed. Screenshots were inspected and table headings were adjusted to wrap correctly.
- A live PHP/MySQL XAMPP execution was not available here. Before using real reports, test the migration and save/reload flow locally, and confirm that a BHW cannot access another purok through a direct request.

## Quick local checks

1. Assign two test puroks to different BHW accounts.
2. Encode a count of 3 in one purok and 5 in the other for the same indicator and month. Muñoz should show 8.
3. Leave one purok blank: the consolidated item should show a partial result. Enter 0: it should count as an encoded zero.
4. As BHW 1, try to open BHW 2's purok by changing `purok_id` in a request. The new API must return 403.
5. Open one report in two tabs. Save the first and then try saving the second; the second should receive the changed-report message.
6. Save a supporting list, reopen it, and confirm its names, dates, service details, and remarks remain intact.
