# Report preview update

## What works now
Show reports opens the shared system-style modal. No report group is preselected. Selecting BHW or BNS immediately displays its forms, and changing destination, period, or purok replaces the preview. Empty forms remain visible while data loads, when nothing has been recorded, and when the reporting database is unavailable. An explicit notice distinguishes a blank template from loaded data.

Barangay shows the summary first, then every applicable category for each selected purok. Section navigation scrolls to a page without removing other required pages. BHW has six detail categories. BNS has the annual nutrition table, e-OPT PLUS, and an explicitly labeled pregnancy source register. Muñoz shows only the group's front summary. Single-purok Muñoz previews are labeled partial outside the form. All-purok data is available only to accounts authorized for all six named puroks.

BHW household, toilet, and water subrows use Centro, Sineguelas, Ramirez, Maligaya West, Maligaya East, and Hilltop. Pregnancy observations belong to BNS; the BHW summary retains maternal counts and the photographed BHW maternal-service detail sheet. No pregnancy record is automatically copied or counted as a BHW service.

Inventory's only change is a scoped CSS override for the Expiring Soon modal: up to 1100px wide, with three desktop columns, two tablet columns, and one mobile column. Inventory PHP, JavaScript, APIs, and shared modal CSS were not changed.

## Installation
1. Back up the existing application and database. Replace application files from this ZIP, retaining any local database connection settings.
2. Empty-template previews need no migration. To load existing BHW monthly records, the original optional reporting tables must exist.
3. In the existing iBHIMS database, run `config/migrations/20260926_monthly_reports.sql` if not already installed. It creates the optional tables and seeds the six puroks without replacing existing IDs or assignments.
4. Run `config/migrations/20260927_report_preview.sql`. It only creates four optional tables; it does not drop databases, change Inventory, or import photographed patient data. Do not use `config/database.sql` to upgrade an existing installation because that original setup script drops the database.
5. Assign staff using the existing `report_puroks.bhw_user_id` for BHW access, or add explicit `(user_id, report_group, purok_id)` entries to `report_group_assignments`. Use existing IDs from users/report_puroks. No BNS account role is added: BNS is a reporting assignment for an existing staff account. ADMIN, SUPERADMIN, and NURSE can read both groups across all six puroks.
6. Refresh Reports after installation. Choose a group and verify the permitted puroks. A user without assignments can inspect blank templates, but cannot load patient records.

The new endpoint is GET-only; viewing does not save, submit, approve, print, or export a report.

## Recording workflow and current limitation
This update implements the read-only preview and data retrieval, not a new clinical data-entry module. Existing BHW monthly reports are read directly. The new BNS/extended BHW fields can be populated by an administrator using a reviewed SQL import or the database administration tool; there is no new in-app BNS encoder in this delivery. They remain blank until that occurs. The complete clinical reporting workflow is therefore not yet fully implemented.

For a reviewed monthly return, choose the real purok ID and the first day of its reporting month, then store one `report_verified_metrics` row per metric code with the verified total and verifier's existing user ID. `REPORT_METRIC_CODES.csv` lists the permitted template keys and their displayed labels. Store NULL or omit a row for unknown values; only enter zero when verified. Correct the existing primary-key row when revising a metric, rather than inserting duplicates. New verified metrics override the older BHW value for the same cell, including an explicit NULL. Do not copy an unverified legacy combined total into a new unique-client metric.

Nutrition observations require a unique source reference, assigned purok, measurement date, child name, and recorder user ID. Enter optional measurements and classifications exactly as verified by trained staff. The preview calculates age at measurement date; it does not classify nutrition. Pregnancy observations similarly require a unique source reference, purok, observation date, name, and recorder. Birth date and remarks can be NULL. Reference photos are not patient imports. The handwritten pregnancy sheet is presented as a source register, not invented as an official monthly form.

Use one authoritative source reference per observation to avoid importing the same event twice. A person may legitimately have multiple measurements or visits: these remain individual dated observations and are not counted automatically as unique patients. Numerical returns need independently verified coverage and units.

## Field-to-database mapping
| Report fields | Source and behavior |
| --- | --- |
| Month/year | Validated selected `YYYY-MM`; monthly SQL uses first day inclusive and next month exclusive. Annual tables use selected year. |
| Purok labels and access | `report_puroks`; BHW assignment or `report_group_assignments`; six-name allowlist. Static template names never authorize database access. |
| BHW OPT, vitamin A, deworming, vaccine counts, risk assessments, VIA, family planning, TB/referrals, population/household/toilet/water/other counts | `monthly_reports` joined to `monthly_report_values` by report ID, filtered by purok and report month. Codes are listed in CSV. Optional `report_verified_metrics` overrides matching codes. |
| BHW immunization total, A.2 BCG, non-communicable-disease total, combined maternal total | New verified metrics `immunization_total`, `bcg_other`, `noncom_total`, `maternal_total`. Existing schema has no exact counterpart; no total is inferred from list length. |
| BHW OPV/IPV and AP/PP | Separate legacy metric values displayed as pairs, preserving individual units. `maternal_total`, when explicitly verified, takes precedence over the AP/PP pair. |
| Six household/toilet/water subrows | Individual purok's `households`, `toilets`, `water` cells. Out-of-scope puroks remain blank. Header totals use the exact selected scope. |
| BHW names, service/method/BP/immunization, remarks | `monthly_report_details.client_name`, `.service`, `.remarks`, filtered by parent report's month/purok and `.program`. Clinical meaning is that of the manually encoded category, not inferred from consultations. |
| Child date / referral destination and case | `visit_date`; `referred_to`; `service` for referral case. NULL visit dates remain blank and are retained under the explicitly encoded parent report month. Inconsistent non-NULL visit dates are excluded. |
| BNS activity target, returning, new, previous | `report_verified_metrics`, group BNS, codes `bns_{activity}_{target/returning/new/previous}` from CSV. These are verified returns, not joins of visit records. |
| BNS current activity total | Returning plus new, only when both are recorded in every selected purok. A missing source stays blank. |
| BNS lower result section | `bns_result_{row}_{0_23/24_59}` verified cells. The printed age-column placement is retained; no pregnancy age classification is inferred from that layout. |
| Annual BNS columns | `annual_{normal/sev/uw/ow/total/new_case/transfer/over_age/not_available/died}` for each first-of-month date in the selected year. No annual population snapshot is inferred by summing months. |
| e-OPT residence/caregiver/name/IP/sex/DOB/date/weight/height/edema/disability/MUAC/statuses | Matching named fields in `report_nutrition_measurements`. `measured_on` selects the month. Sequence is display order. `source_reference` and internal IDs are never displayed. |
| e-OPT age | Completed calendar months and elapsed days at `measured_on`, calculated from `birth_date`; invalid/future birth dates remain blank. Does not apply a diagnostic growth standard. |
| Pregnancy Name/B-DAY/AGE/Remark | `report_pregnancy_observations.client_name/birth_date/remarks`; age at `observed_on`; filter by observation month. Records are BNS-only. |
| Signatures, BNS preparer, approvals | Blank: there is no authoritative signoff source. The logged-in viewer is not assumed to be the preparer or approver. |
| Required Action | Existing `Api/reports-table.php` medicine status source; no consultation, category, or stock-summary reports restored. |

All-purok summaries sum one verified cell per selected purok only when every selected purok has a known value. They never turn partial coverage into a complete total. Verified purok totals must use non-overlapping residency assignments for unique-client indicators; the application does not deduplicate names across independently certified totals. Barangay and Muñoz use the same aggregation functions. Individual nutrition observations, visits, referrals, doses, households, and pregnancy records are not combined by a join.

## Verification
- Node syntax checks passed for both new JavaScript files; PHP files parsed with php-parser (not PHP runtime execution).
- Template checks passed for all six puroks, 37 BHW / 19 BNS all-purok Barangay sections, 7 BHW / 4 BNS single-purok sections, and one summary for either Muñoz group.
- Template checks verified blank versus zero, complete versus partial sums, date-specific ages, and escaping of untrusted names.
- Browser checks and remaining environment limits are recorded in `REPORT_PREVIEW_VERIFICATION.md`.
- No live PHP/MySQL service is available in this workspace. Migration execution, real SQL results, and authentication against your database require local verification. Database scope checks were reviewed in source; browser fixtures are not a substitute for server integration tests.

## Files changed or added in this update
Changed: `pages/reports.php` (active button, modal, Required Action), `Assets/css/reports.css` (report dialog and paper forms), `Assets/css/inventory.css` (Expiring Soon override only), `CHANGES.md`, `REPORT_REFERENCE_REVIEW.md`.

Added: `components/report-preview-modal.php`, `Assets/js/report-preview.js`, `Assets/js/report-templates.js`, `Api/report-preview.php`, `classes/ReportPreview.php`, `config/migrations/20260927_report_preview.sql`, `REPORT_PREVIEW_SETUP.md`, `REPORT_METRIC_CODES.csv`, `REPORT_PREVIEW_VERIFICATION.md`.
