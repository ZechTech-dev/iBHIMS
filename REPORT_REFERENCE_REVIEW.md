# Report reference review and unresolved decisions

## Current delivery
The requested read-only modal and empty forms are now implemented. See REPORT_PREVIEW_SETUP.md for data sources, installation, and remaining encoding gaps. Inventory has only the explicitly requested Expiring Soon width override. Reports still contains only the Required Action table outside the modal.

## Photographs inspected
All 17 HEIC files in report(1).zip were decoded and inspected, including upright views for the landscape sheets. There are 16 unique photographs: IMG_2786 (1) is byte-identical to IMG_2786. IMG_2795 was decoded again after the first PNG conversion was truncated. The separate BHW front-page JPG was also inspected.

- IMG_2791 and IMG_2792: BHW ACCOMPLISHMENT REPORT. Three columns: PROGRAM/ACTIVITIES; TARGET; ACCOMPLISHMENT/NUMBER. Full structure includes OPT age rows, vitamin A, deworming, immunization total and vaccine rows, risk assessment age rows, VIA, family planning, maternal health, two TB referral rows, referrals, population, household/toilet/water totals and four purok subrows each, and others. Prepared, checked, and approved areas are distinct.
- IMG_2793: MONTHLY ACCOMPLISH REPORT / ASSIST IN THE EXPANDED PROGRAM ON IMMUNIZATION. Name of Infant; Type of Immunization; Remarks.
- IMG_2794: MONTHLY ACCOMPLISH REPORT / BANTAY PRESYON. Name of Client; Blood Pressure; Remarks.
- IMG_2795: MONTHLY ACCOMPLISH REPORT / FAMILY PLANNING. Name of Client; Method Used; Remarks.
- IMG_2796: MONTHLY ACCOMPLISH REPORT / MATERNAL HEALTH CARE. Name of Pregnant/Lactating Mother; Service Offered; Remarks. Prepared-by role is BHW in this reference.
- IMG_2797: MONTHLY ACCOMPLISH REPORT / CHILD HEALTH CARE. Name of Client; Date Visited; Services Offered; Remarks.
- IMG_2798: MONTHLY ACCOMPLISH REPORT / REFERRALS TO RHU OR HOSPITAL. Name of Patient; Case; Referred To; Remarks.
- IMG_2799: BUWANANG NG MGA NAISAGAWA. Six columns for activity, BNS target, returning clients, new clients, prior-month total, and current-month total. Includes referral/activity subrows, the lower 0–23 / 24–59 month result table, and five signature areas. It includes child nutrition, pregnancy, and breastfeeding fields. Handwritten entries and received stamps must not be hardcoded.
- IMG_2800: REGION III annual table. Month; Normal; SEV; UW; OW; Total; New Case; Transfer; Over Age; Not Available; Died. Includes BNS, area, date, total weighed, and total population fields. January–December rows. Excluded from Muñoz summary-only output.
- IMG_2782, IMG_2783, IMG_2785, IMG_2786, IMG_2787: Community Level e-OPT PLUS Tool and continuation sheets, not five distinct form designs. Includes sequence, residence, caregiver, child name, IP-group membership, sex, birth date, measurement date, weight, height, age in months/days, WFA/HFA/WL-H status, bilateral pitting edema, disability, MUAC and MUAC status. Status colors reflect recorded classifications; no classification formula should be inferred from these photographs.
- IMG_2788: handwritten Pregnant 2025 list. Visible headings are Name; B-DAY; Age; Remark. No service or observation date is provided. An official monthly pregnancy form cannot be inferred from this annual list alone.

## Confirmed form decisions
1. The user requested all six named puroks. Household, toilet, and water rows now contain six subrows.
2. BNS handles pregnancy observations; BHW also reports maternal numbers. BHW maternal fields and the photographed service form are retained. BNS source records are not automatically copied or double-counted as BHW services.

## Existing schema and proposed field sources
This table records the original source gaps found during inspection. The new optional migration and current field mapping are documented in REPORT_PREVIEW_SETUP.md.

| Form fields | Existing source | Gap / required decision |
| --- | --- | --- |
| Logged-in preparer name and role | users joined to roles | Do not copy names or signatures from photos. Checked/approved names require an actual review source. |
| Purok name and BHW assignee | optional report_puroks table | BNS assignments and report-group permissions do not exist; BNS is not a role in the supplied schema. An explicit group/purok assignment is needed without treating a dropdown as authority. |
| BHW summary numbers | optional monthly_report_values with report/month/purok links | Existing codes do not preserve all photographed rows: BCG at birth versus BCG, program totals, and the four purok subrows are incomplete. Counts require defined units and verified source coverage. |
| BHW detail name/service/remarks | optional monthly_report_details client_name, service, remarks | Manual report rows exist but no patient FK or unique service key. Do not derive unique-client totals from list-row counts. |
| BHW detail date | monthly_report_details.visit_date, where recorded | Dates can be NULL. Monthly filtering cannot safely infer an unknown visit date. |
| Referrals case/destination | monthly_report_details.service, referred_to | These are free text, not structured clinical referral events. |
| Birth date and sex | patients.birth_date, sex | patients has no full_name in the supplied schema; user-linked names are in users. Unlinked patients need a proper name source. |
| Population/household/toilet/water counts | optional manually encoded summary values | No household registry or coverage snapshot exists. Must be recorded per purok/month, not derived from patient counts. |
| BNS six-column activity metrics | none | Needs verified target, returning/new and monthly-total sources per activity; missing must remain NULL. |
| BNS lower result rows | none | Requires age-band and pregnancy/breastfeeding count definitions; no inference from patient sex. |
| Annual nutrition columns | none | Requires month-specific nutrition counts and case/transfer/age/unavailable/death events. Do not sum monthly population snapshots across months. |
| e-OPT caregiver/residence/IP/disability/edema | none suitable | Requires new structured measurement-related fields. Residence text is not a confirmed named-purok assignment. |
| e-OPT measurements/classifications | none | Requires date, weight, length/height, MUAC, and verified classifications. Age can be computed from birth date at measurement date; classifications cannot be guessed. |
| Pregnancy list | none | Needs a confirmed record of pregnancy and observation/service date for monthly reporting. Annual handwriting is a reference, not imported clinical data. |

## Additional issues to preserve explicitly
The e-OPT photos include Doctors Diaz and a combined Maligaya East West label. Do not silently map Doctors Diaz to one of the six puroks or split combined records without a verified assignment. No photographed patient data was imported.

Muñoz should receive only the selected group's front page. Barangay should receive summary plus required per-purok/category pages, including structurally complete empty forms. Blank and verified zero must remain different. These destination and empty-form behaviors are implemented by the preview. Clinical encoding workflows remain limited as documented in REPORT_PREVIEW_SETUP.md.
