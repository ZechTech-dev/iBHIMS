<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inventory</title>

  <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">
  <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/mainHeader.css">
  <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/footer.css">
  <link rel="stylesheet" href="/iBHIMS/Assets/css/inventory.css">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <link href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap" rel="stylesheet">
</head>

<body>
  <?php include("../components/mainHeader.php") ?>
  <main class="page">

    <!-- stats -->
    <section class="top-row">

      <div class="card recent-stock">
        <h3 class="card-title">Recent Stock Count</h3>
        <ul class="stock-count-list">
          <li>
            <div class="stock-count-icon">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" />
                <path d="M16 2v4M8 2v4M3 10h18" />
              </svg>
            </div>
            <div class="stock-count-info">
              <p class="stock-count-title">August 15, 2026 · 12:59 PM</p>
              <p class="stock-count-sub">Counted by: Brent Stanley</p>
            </div>
            <span class="pill pill-green">Completed</span>
          </li>
          <li>
            <div class="stock-count-icon">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" />
                <path d="M16 2v4M8 2v4M3 10h18" />
              </svg>
            </div>
            <div class="stock-count-info">
              <p class="stock-count-title">August 15, 2026 · 12:59 PM</p>
              <p class="stock-count-sub">Counted by: Brent Stanley</p>
            </div>
            <span class="pill pill-green">Completed</span>
          </li>
        </ul>
      </div>

      <div class="card expiring-soon">
        <div class="card-header-row">
          <h3 class="card-title">
            <svg class="title-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="3" y="4" width="18" height="18" rx="2" />
              <path d="M16 2v4M8 2v4M3 10h18" />
            </svg>
            Expiring Soon
          </h3>
          <a href="#" class="view-all">View All</a>
        </div>
        <ul class="expiring-list">
          <li>
            <div class="expiring-info">
              <p class="expiring-name">AMLODIPINE 5mg</p>
              <p class="expiring-date">Expires on 08/21/2026</p>
            </div>
            <span class="pill pill-yellow">30 days left</span>
          </li>
          <li>
            <div class="expiring-info">
              <p class="expiring-name">AMLODIPINE 5mg</p>
              <p class="expiring-date">Expires on 08/21/2026</p>
            </div>
            <span class="pill pill-yellow">30 days left</span>
          </li>
          <li>
            <div class="expiring-info">
              <p class="expiring-name">AMLODIPINE 5mg</p>
              <p class="expiring-date">Expires on 08/21/2026</p>
            </div>
            <span class="pill pill-red">3 days left</span>
          </li>
          <!-- template for js -->
          <!-- <li>
            <div class="expiring-info">
              <p class="expiring-name">AMLODIPINE 5mg</p>
              <p class="expiring-date">Expires on 08/21/2026</p>
            </div>
            <span class="pill pill-red">3 days left</span>
          </li> -->
        </ul>
      </div>
      <!-- piechart -->
      <div class="card stock-overview">
        <h3 class="card-title">Stock Overview</h3>
        <div class="donut-wrap">
          <svg class="donut" viewBox="0 0 42 42">
            <circle class="donut-ring" cx="21" cy="21" r="15.9" fill="transparent" stroke="#f2f2f2" stroke-width="6"></circle>
            <circle class="donut-seg" cx="21" cy="21" r="15.9" fill="transparent" stroke="#2f9e5f" stroke-width="6"
              stroke-dasharray="50 50" stroke-dashoffset="25" transform="rotate(-90 21 21)"></circle>
            <circle class="donut-seg" cx="21" cy="21" r="15.9" fill="transparent" stroke="#f2b134" stroke-width="6"
              stroke-dasharray="25 75" stroke-dashoffset="-25" transform="rotate(-90 21 21)"></circle>
            <circle class="donut-seg" cx="21" cy="21" r="15.9" fill="transparent" stroke="#e85d5d" stroke-width="6"
              stroke-dasharray="12 88" stroke-dashoffset="-50" transform="rotate(-90 21 21)"></circle>
            <circle class="donut-seg" cx="21" cy="21" r="15.9" fill="transparent" stroke="#8a1f1f" stroke-width="6"
              stroke-dasharray="13 87" stroke-dashoffset="-62" transform="rotate(-90 21 21)"></circle>
          </svg>
          <div class="legend">
            <div class="legend-row"><span class="dot dot-green"></span> In Stock <span class="legend-val">79 (50%)</span></div>
            <div class="legend-row"><span class="dot dot-yellow"></span> Low Stock <span class="legend-val">40 (25%)</span></div>
            <div class="legend-row"><span class="dot dot-red"></span> Out of Stock <span class="legend-val">40 (12%)</span></div>
            <div class="legend-row"><span class="dot dot-darkred"></span> Expired <span class="legend-val">10 (13%)</span></div>
            <div class="legend-row legend-total"><span></span> Total Items <span class="legend-val">160</span></div>
          </div>
        </div>
      </div>
    </section>

    <!-- invetory section -->
    <section class="card inventory-panel">
      <div class="inventory-toolbar">
        <h2 class="inventory-title">Medical Inventory</h2>
        <div class="toolbar-controls">
          <div class="search-box">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
            <input type="text" placeholder="Search medicine...">
          </div>
          <select class="category-select">
            <option>All categories</option>
            <option>High Blood Pressure</option>
            <option>Antibiotic</option>
            <option>Paracetamol</option>
          </select>
          <button class="btn btn-outline">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 5v14M5 12h14"/></svg>
            Add Medicine
          </button>
          <button class="btn btn-solid">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 3v18h18M7 15l4-4 3 3 5-6"/></svg>
            View Stock Count
          </button>
        </div>
      </div>
 
      <!-- Stat cards -->
      <div class="stat-grid">
        <div class="stat-card stat-green">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
          </div>
          <div class="stat-info">
            <p class="stat-value">37</p>
            <p class="stat-label">Total Medicine</p>
            <p class="stat-sub">All medicines in inventory</p>
          </div>
        </div>
        <div class="stat-card stat-blue">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
          </div>
          <div class="stat-info">
            <p class="stat-value">2,467</p>
            <p class="stat-label">Total Stock (Units)</p>
            <p class="stat-sub">All medicines in stock</p>
          </div>
        </div>
        <div class="stat-card stat-orange">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          </div>
          <div class="stat-info">
            <p class="stat-value">10</p>
            <p class="stat-label">Low Stock Items</p>
            <p class="stat-sub">Requires restocking</p>
          </div>
        </div>
        <div class="stat-card stat-red">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
          </div>
          <div class="stat-info">
            <p class="stat-value">03</p>
            <p class="stat-label">Expired Items</p>
            <p class="stat-sub">Remove from inventory</p>
          </div>
        </div>
      </div>
 

      <div class="table-wrap">
        <table class="inventory-table">
          <thead>
            <tr>
              <th>Medicine Name</th>
              <th>Category</th>
              <th>Status</th>
              <th>Stock (Units)</th>
              <th>Expiration Date</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody id="inventory-body">
            <!-- rows injected by script -->
          </tbody>
        </table>
      </div>
 
      <div class="table-footer">
        <p class="showing-text">Showing 1 to 10 of 37 items</p>
        <div class="pagination">
          <button class="page-btn" aria-label="Previous">‹</button>
          <button class="page-btn active">1</button>
          <button class="page-btn">2</button>
          <button class="page-btn">3</button>
          <button class="page-btn">4</button>
          <button class="page-btn" aria-label="Next">›</button>
        </div>
      </div>
    </section>

    <div class="modal-overlay">
        <div class="add-medicine-modal">

            <h2 class="modal-title">Add Medicine</h2>

            <form id="medicineForm">

                <!-- medicine name -->
                <div class="form-group">
                    <label class="form-label" for="medicineName">
                        Medicine Name:
                    </label>

                    <input
                        type="text"
                        id="medicineName"
                        class="form-input"
                    >
                </div>

                <!-- Category -->
                <div class="form-group category-group">
                    <label class="form-label" for="category">
                        Category:
                    </label>

                    <select id="category" class="form-select">
                        <option value="" selected disabled></option>
                        <option value="tablet">Tablet</option>
                        <option value="capsule">Capsule</option>
                        <option value="syrup">Syrup</option>
                        <option value="injection">Injection</option>
                        <option value="cream">Cream</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <!-- Quantity + Expiration -->
                <div class="form-row">

                    <div class="form-group">
                        <label class="form-label" for="quantity">
                            Quantity:
                        </label>

                        <input
                            type="number"
                            id="quantity"
                            class="form-input"
                            min="1"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="expiration">
                            Expiration Date:
                        </label>

                        <div class="date-wrapper">
                            <input
                                type="date"
                                id="expiration"
                                class="form-input date-input"
                            >
                        </div>
                    </div>

                </div>

                <!-- Enter Button -->
                <div class="button-container">
                    <button type="submit" class="enter-button">
                        Enter
                    </button>
                </div>

            </form>
        </div>
    </div>
      
    </div>
  </main>
    <?php include("../components/footer.php") ?>
</body>

</html>