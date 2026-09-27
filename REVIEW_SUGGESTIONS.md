# Recommendations from the iBHIMS code and supplied report samples

The Reports page is currently a static design preview; monthly report APIs and data structures remain disconnected groundwork. The items below are recommendations for a future work cycle, not claims that the existing login, password recovery, or inventory backend has been rewritten.

## Inventory

1. Record stock changes as transactions. `Api/update-medicine.php` currently updates the stock number directly. Save the old quantity, new quantity, difference, reason, user, and date in `inventory_transactions` and update the balance in the same database transaction.
2. Use stock-in, dispensing, adjustment, and disposal actions. This makes the stock history explainable during your presentation and allows discrepancies to be traced.
3. Keep separate batches when the same medicine has different expiration dates. Suggest the earliest-expiring usable batch when dispensing.
4. Record expired disposal instead of treating it only as deletion. Keep any medicine referenced by clinical or stock records.
5. Standardize status calculations. The `Expired()` method in `classes/inventory-information.php` does not exclude Inactive records, although the inventory API does. If that method runs, an archived expired medicine can be marked Expired again.
6. Load the Add Medicine category choices from the category table, just as the edited record can retain a category outside the default list.

## Reports

1. Add a review process: Draft → For Review → Approved. Allow the nurse to return a report with corrections and lock the approved version.
2. Add a completeness list per month, showing each purok, assigned BHW, missing indicators, last editor, and review status.
3. Keep Barangay supporting records and Muñoz totals as views of the same monthly report data. Avoid manually retyping a second municipal report.
4. Agree on a counting rule for each indicator. A vaccine dose, a distinct patient, a repeat BP measurement, and a household are different measures. Do not add them into one grand total.
5. Once the service modules have reliable structured data, calculate suitable indicators automatically and keep manual counts only for services recorded outside the system. Continue to show missing data separately from zero.
6. Add patient IDs and household IDs to supporting records in a later integration. The new monthly encoder stores names and service descriptions as report snapshots; it is not yet a full clinical record module.
7. Add printing or PDF generation only after the two report layouts and counting rules are approved by the client.

## Login

The supplied `loginProcess.php` already uses `password_verify()`, automatically rehashes when needed, and regenerates the session ID after login. Keep those features.

Add account-based failed-login tracking and a short timed retry delay. Log failed attempts without saving passwords. Check account status and current permissions during protected requests, so deactivating a user also stops an already-open session. [OWASP Authentication guidance](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)

## Access control

Apply two checks: what the role may do and which purok the BHW may access. Check those rules on every server endpoint, including downloads and record updates; hiding a button is only a UI convenience. The new monthly report API performs these checks for its own operations. Review the older endpoints separately, since their access-control helper primarily trusts the stored session role. [OWASP Authorization guidance](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html)

Use one documented role matrix for both the header and the server. Nurses and administrators can review all puroks; BHWs handle assigned puroks. Decide explicitly whether the Barangay Captain needs aggregate-only report access before adding that role.

## Forgot password

The current flow resets `reset_attempts` to zero in `process/forgotPassword.php` whenever recovery starts. The five-answer limit in `process/verifySecurity.php` can therefore be restarted. The verified reset session also has no explicit expiration timestamp in the inspected flow.

Prioritize a database-backed retry limit, an expiring reset authorization, and invalidating old sessions after a successful reset. Prefer a single-use expiring reset link/code sent to a verified channel, or administrator-assisted identity checking when email is unavailable. Do not rely on security questions alone. Return a consistent recovery response instead of revealing whether an account exists. [OWASP Forgot Password guidance](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html)

`config/email.php` still contains placeholder SMTP settings and references a vendor autoloader. Email recovery needs those dependencies and verified configuration before it can be treated as a working option.

## Database installation

The supplied `config/database.sql` has a malformed `document_requests` sample INSERT and starts with `DROP DATABASE`. Do not re-import it into the working database for this update. Use the separate monthly reporting migration; repair and verify the full installation script before using it for a fresh deployment.
