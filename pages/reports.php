<?php

require_once __DIR__ . "/../process/access-control.php";
requireRole(["NURSE", "BHW", "ADMIN", "SUPERADMIN"]);
$canBhw = hasAnyRole(["SUPERADMIN", "ADMIN", "BHW"]);
$canNurse = hasAnyRole(["SUPERADMIN", "ADMIN", "NURSE"]);
$_SESSION["report_csrf_token"] ??= bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reports</title>
  <link rel="icon" type="image/logo" href="/iBHIMS/Assets/src/logoHead.png">

  <meta name="report-csrf-token" content="<?= htmlspecialchars(
                                            $_SESSION["report_csrf_token"],
                                            ENT_QUOTES,
                                            "UTF-8",
                                          ) ?>">
  <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">
  <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/mainHeader.css">
  <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/footer.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="/iBHIMS/Assets/css/reports.css?v=reports-profile-design-1">

</head>

<body>
  <?php require_once __DIR__ . "/../components/mainHeader.php"; ?>

  <main class="reports-page">
    <header class="reports-heading">
      <div class="reports-heading-copy">
        <p class="reports-eyebrow">BARANGAY MAGTANGGOL <span>·</span> MONTHLY RECORDS</p>
        <h1>Reports</h1>
        <p>Review recorded services and prepare the tables needed for monthly reporting.</p>
      </div>
      <button class="report-button primary" id="show-reports" type="button"><span aria-hidden="true">＋</span> Choose a report</button>
    </header>

    <section class="reports-start" id="reports-start">
      <div class="start-copy">
        <div class="reports-section-title"><span class="section-dot" aria-hidden="true"></span>Monthly reporting</div>
        <h2>Prepare a report from the records already encoded.</h2>
        <p>Select the month, worker group, and area you need. iBHIMS will arrange the matching records so you can review them before copying or exporting anything.</p>
        <button class="report-button primary" id="start-reports" type="button">Prepare a report</button>
      </div>

      <aside class="reports-note" aria-label="Reporting reminder">
        <div class="reports-note-head">
          <span class="note-icon" aria-hidden="true">i</span>
          <div>
            <h3>Before you submit</h3>
            <p>Give the names and dates one careful check.</p>
          </div>
        </div>
        <div class="reports-note-detail">
          <span>What you see here</span>
          <p>Tables are built from records already saved in iBHIMS. Blank information stays blank instead of being guessed or filled automatically.</p>
        </div>
      </aside>
    </section>
    <section id="reports-results" hidden aria-labelledby="selected-report-title">
      <div class="report-selection">
        <div>
          <p class="reports-eyebrow">CURRENT SELECTION</p>
          <h2 id="selected-report-title"></h2>
          <p id="selected-report-description"></p>
        </div><button type="button" class="report-button secondary" id="change-selection">Change selection</button>
      </div>
      <p id="report-guidance" class="report-guidance"></p>
      <div id="report-stats" class="report-stats" hidden aria-label="Report overview"></div>
      <?php if ($canNurse): ?>
        <section id="nurse-controls" class="nurse-controls" hidden aria-label="Nurse masterlist filters">
          <form id="nurse-filter-form" class="report-fields">
            <label>Month<select id="nurse-month" required></select></label>
            <label>Year<select id="nurse-year" required></select></label>
            <label>Purok<select id="nurse-purok" required></select></label>
            <label>Consultation Category<select id="nurse-category" required></select></label>
            <button type="submit" class="report-button secondary">Filter</button>
          </form>
          <button id="nurse-export" class="report-button primary" type="button" disabled>EXPORT REPORT</button>
          <p id="nurse-export-status" class="field-help" role="status" aria-live="polite"></p>
        </section>
      <?php endif; ?>
      <div class="report-workspace">
        <nav id="report-nav" class="report-nav" aria-label="Report sections"></nav>
        <div id="report-tables" class="report-tables"></div>
      </div>
    </section>
    <p class="report-live sr-only" id="report-live" aria-live="polite"></p>
  </main>
  <dialog id="report-dialog" class="report-dialog" aria-labelledby="report-dialog-title">
    <form id="report-form">
      <header class="dialog-heading">
        <div>
          <p class="reports-eyebrow">REPORT SELECTION</p>
          <h2 id="report-dialog-title">Choose the report you need</h2>
          <p>Select the report group, month, and scope. You can change these later.</p>
        </div><button type="button" id="close-report-dialog" class="dialog-close"
          aria-label="Close report selection">×</button>
      </header>
      <div class="dialog-body">
        <fieldset class="report-group">
          <legend>Report Group <span>Required</span></legend>
          <div class="group-options">
            <?php if ($canBhw): ?>
              <label><input type="radio" name="group" value="BHW" required checked><span><strong>BHW</strong><small>Health services &amp; accomplishments</small></span></label>
            <?php endif; ?>
            <?php if ($canNurse): ?>
              <label><input type="radio" name="group" value="NURSE" required <?= !$canBhw
                                                                                ? "checked"
                                                                                : "" ?>><span><strong>NURSE</strong><small>Masterlist &amp; consultation records</small></span></label>
            <?php endif; ?>
          </div>
        </fieldset>
        <fieldset id="report-options" class="report-options" hidden disabled>
          <legend class="sr-only">Report options</legend>
          <div id="bhw-options">
            <div class="report-fields"><label>Report destination<select id="report-destination" required>
                  <option value="Barangay">Barangay</option>
                  <option value="Muñoz">Muñoz</option>
                </select></label><label>Reporting month<input type="month" id="report-month" required></label><label
                class="full-field">Purok<select id="report-purok" required>
                  <option value="All puroks">All puroks</option>
                  <option>Centro</option>
                  <option>Sineguelas</option>
                  <option>Ramirez</option>
                  <option>Maligaya West</option>
                  <option>Maligaya East</option>
                  <option>Hilltop</option>
                  <option>Doctors Group and Diaz</option>
                </select></label></div>
            <p id="destination-help" class="destination-help"></p>
            <section id="category-section">
              <div class="category-heading">
                <h3>Report sections</h3><button type="button" id="select-all-sections" class="text-button">Select
                  all</button>
              </div>
              <p class="field-help">The BHW Accomplishment Report is always included. Choose the detail tables you need.</p>
              <div id="category-options" class="category-options"></div>
            </section>
          </div>
          <div id="nurse-options" hidden>
            <p class="field-help">Use the filters to preview records. Export Report downloads the complete masterlist for the selected month and year across all puroks and consultation categories.</p>
            <div class="report-fields">
              <label>Month<select id="nurse-modal-month" required disabled></select></label>
              <label>Year<select id="nurse-modal-year" required disabled></select></label>
              <label>Purok<select id="nurse-modal-purok" required disabled></select></label>
              <label>Consultation Category<select id="nurse-modal-category" required disabled></select></label>
            </div>
          </div>
          <p id="report-options-error" class="field-help" role="status" hidden></p>
        </fieldset>
      </div>
      <footer class="dialog-footer"><button type="button" id="cancel-report-dialog"
          class="report-button secondary">Cancel</button><button type="submit" id="display-reports"
          class="report-button primary" disabled>Display reports <span aria-hidden="true"></span></button></footer>
    </form>
  </dialog>





  <script src="/iBHIMS/Assets/js/reports.js?v=reports-bhw-nurse-13"></script>
  <script src="/iBHIMS/Assets/js/text-size.js"></script>

  <?php require_once "../components/mainFooter.php"; ?>

</body>

</html>