<?php

require_once __DIR__ . "/../process/access-control.php";
requireRole(["NURSE", "BHW", "ADMIN", "SUPERADMIN"]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reports</title>
  <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">
  <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/mainHeader.css">
  <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/footer.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="/iBHIMS/Assets/css/reports.css?v=database-2">
</head>

<body>
  <?php require_once __DIR__ . "/../components/mainHeader.php"; ?>

  <main class="reports-page">
    <header class="reports-heading">
      <div>
        <p class="reports-eyebrow">BARANGAY MAGTANGGOL</p>
        <h1>Reports</h1>
        <p>Choose the reports you need. Read and verify accuracy of the data</p>
      </div>
      <button class="report-button primary" id="show-reports" type="button"><span aria-hidden="true">＋</span> Show
        reports</button>
    </header>
    <section class="reports-start" id="reports-start">
      <div class="start-copy"><span class="reports-tag">YOUR MONTHLY REPORTS</span>
        <h2>Your reports shows here.</h2>
        <p>Select your reporting group, period, and purok. The tables you choose will appear here, ready to read
          alongside your paper forms.</p>
        <ol>
          <li><span>01</span> Choose BHW or BNS</li>
          <li><span>02</span> Set the month, purok, and report sections</li>
          <li><span>03</span> View your tables on this page</li>
        </ol><button class="report-button secondary" id="start-reports" type="button">Choose a report <span
            aria-hidden="true">→</span></button>
      </div>
      <div class="paper-illustration" aria-hidden="true">
        <div class="paper-mark"></div>
        <div class="paper-line long"></div>
        <div class="paper-line"></div>
        <div class="paper-grid"></div>
        <div class="paper-sign"></div><span>Clear tables. Complete.</span>
      </div>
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
          <h2 id="report-dialog-title">What would you like to view?</h2>
          <p>Choose your report group to get started.</p>
        </div><button type="button" id="close-report-dialog" class="dialog-close"
          aria-label="Close report selection">×</button>
      </header>
      <div class="dialog-body">
        <fieldset class="report-group">
          <legend>Report group <span>Required</span></legend>
          <div class="group-options"><label><input type="radio" name="group" value="BHW"
                required><span><strong>BHW</strong><small>Health services &amp;
                  accomplishments</small></span></label><label><input type="radio" name="group" value="BNS"
                required><span><strong>BNS</strong><small>Pregnancy &amp; nutrition activities</small></span></label>
          </div>
        </fieldset>
        <div id="group-prompt" class="group-prompt">Select BHW or BNS to see the report options.</div>
        <fieldset id="report-options" class="report-options" hidden disabled>
          <legend class="sr-only">Report options</legend>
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
              </select></label></div>
          <p id="destination-help" class="destination-help"></p>
          <section id="category-section">
            <div class="category-heading">
              <h3>Report sections</h3><button type="button" id="select-all-sections" class="text-button">Select
                all</button>
            </div>
            <p class="field-help">The summary is always included. Choose the detail tables you need.</p>
            <div id="category-options" class="category-options"></div>
          </section>
        </fieldset>
      </div>
      <footer class="dialog-footer"><button type="button" id="cancel-report-dialog"
          class="report-button secondary">Cancel</button><button type="submit" id="display-reports"
          class="report-button primary" disabled>Display reports <span aria-hidden="true"></span></button></footer>
    </form>
  </dialog>





  <script src="/iBHIMS/Assets/js/reports.js?v=database-2"></script>

  <?php

  require_once("../components/mainFooter.php");

  ?>

</body>

</html>