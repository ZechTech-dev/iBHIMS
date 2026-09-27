# Verification for this update

## Passed
- JavaScript syntax: `report-templates.js` and `report-preview.js`.
- PHP syntax parsed with php-parser: Reports page, modal component, ReportPreview class, report-preview endpoint. This is parser validation, not PHP execution.
- Pure template assertions: 37 BHW and 19 BNS sections for all six puroks in Barangay; 7 BHW and 4 BNS for one purok; exactly one section for either group in Muñoz.
- All six named puroks appear in each BHW sanitation subcategory.
- Aggregation preserves recorded zero, leaves unknown or partial coverage blank, and sums complete coverage without detail-table joins.
- Age uses observation/measurement dates; future birth dates stay blank. Source HTML characters are escaped.
- Chromium with mocked API responses: no preselected group; live group/destination/month/purok changes; automatic forms; no-data and denied-request fallback; old BHW responses cannot replace BNS; Muñoz does not retain e-OPT/detail sheets; invalid month clears old pages.
- Chromium: 1440px desktop and 390px mobile viewport; no page-level horizontal overflow; wide paper forms scroll horizontally; Escape closes and restores focus; no JavaScript page errors.
- Visual inspection of desktop BHW/BNS, mobile controls, and Expiring Soon modal screenshots. Corrected a wrapping issue in the BHW accomplishment heading and kept the close control sticky for long report packages.
- Inventory CSS with the real stylesheet load order: Expiring Soon dialog 1100px on desktop, one card column on mobile, unrelated modal maximum width still 380px.
- File hash comparison: Inventory PHP/JavaScript/backend and all unrelated existing files are unchanged. The only inventory stylesheet change is the appended modal-specific block.
- Complete ZIP integrity checked after packaging.

## Not tested in this environment
There is no live PHP interpreter/MySQL server. The migration was not run against a real database; actual SQL retrieval, real account assignments, and server rejection of forged requests were reviewed in source but not exercised end-to-end. Browser API fixtures test the interface, not backend authorization. Validate staff versus administrator access, migrated data, and actual saved reports on your local installation before relying on numerical reports.

The forms reproduce the reference structure in HTML with approximate paper proportions; this is a scrolling preview, not an export/printing implementation. Unknown signatories and source data remain blank. The new BNS source tables have a documented administrator import workflow, but no new in-app clinical data-entry screen.
