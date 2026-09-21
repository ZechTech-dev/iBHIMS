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
    <link
        href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap"
        rel="stylesheet">
</head>

<body>

    <?php

    require_once("../components/mainHeader.php");
    require_once("../classes/inventory-information.php");
    require_once __DIR__ . '/../process/access-control.php';

    //db objects
    $db = new Database();
    $connection = $db->getConnection();
    $medicalInformation = new Medical_Information($connection);

    //inventory data
    $ex_result = $medicalInformation->getExpiringMedicine();
    $stat_result = $medicalInformation->getStatistics();
    $RecentStock = $medicalInformation->Recent_Counts();

    //inventory counts
    $total_medicine = $medicalInformation->Total_Medicines();
    $total_stock = $medicalInformation->Total_Stock();
    $low_stock = $medicalInformation->Low_Stock();
    $expired = $medicalInformation->Expired();

    //page and filter setup
    
    $categoryId = $_GET['category'] ?? '';
    $search = $_GET['search'] ?? '';

    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;

    $limit = 10;

    $offset = ($page - 1) * $limit;

    $result = $medicalInformation->getAllMedicine(
        $limit,
        $offset,
        $categoryId,
        $search
    );
    ?>

    <main class="page">

        <!-- Top statistics -->
        <section class="top-row">

            <!-- Recent stock -->
            <div class="card recent-stock">

                <h3 class="card-title">Recent Stock Count</h3>

                <ul class="stock-count-list">

                    <?php while ($row = $RecentStock->fetch_assoc()) { ?>

                        <li>

                            <div class="stock-count-icon">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"
                                    stroke-width="2">
                                    <rect x="3" y="4" width="18" height="18" rx="2" />
                                    <path d="M16 2v4M8 2v4M3 10h18" />
                                </svg>
                            </div>

                            <div class="stock-count-info">
                                <p class="stock-count-title">
                                    <?php echo $row['count_date']; ?>
                                </p>

                                <p class="stock-count-sub">
                                    Counted by: <?php echo $row['counted_by']; ?>
                                </p>

                                <p class="stock-count-sub">
                                    Notes: <?php echo $row['notes']; ?>
                                </p>
                            </div>

                            <span class="pill pill-green">
                                <?php echo $row['status']; ?>
                            </span>

                        </li>

                    <?php } ?>

                </ul>

            </div>


            <!-- Expiring soon -->
            <div class="card expiring-soon">

                <div class="card-header-row">

                    <h3 class="card-title">

                        <svg class="title-icon" viewBox="0 0 24 24" width="16" height="16" fill="none"
                            stroke="currentColor" stroke-width="2">

                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <path d="M16 2v4M8 2v4M3 10h18" />

                        </svg>

                        Expiring Soon

                    </h3>

                    <a href="#" class="view-all">View All</a>

                </div>

                <ul class="expiring-list">

                    <?php while ($row = $ex_result->fetch_assoc()) { ?>

                        <li>

                            <div class="expiring-info">

                                <p class="expiring-name">
                                    <?php echo $row['medicine_name']; ?>
                                </p>

                                <p class="expiring-date">
                                    <?php echo $row['expiration_date']; ?>
                                </p>

                            </div>

                            <span class="pill pill-yellow">
                                <?php echo $row['days_left']; ?> day(s) left
                            </span>

                        </li>

                    <?php } ?>

                </ul>

            </div>


            <!-- Donut graph -->
            <div class="card stock-overview">

                <h3 class="card-title">Stock Overview</h3>

                <?php while ($statrow = $stat_result->fetch_assoc()) {

                    $total = (int) $statrow['total'];

                    $inStockCount = (int) $statrow['in_stock'];
                    $lowStockCount = (int) $statrow['low_stock'];
                    $outOfStockCount = (int) $statrow['out_of_stock'];
                    $expiredCount = (int) $statrow['expired'];

                    //calculate percent
                    if ($total > 0) {

                        $in_stock = ($inStockCount / $total) * 100;
                        $low_stock_percentage = ($lowStockCount / $total) * 100;
                        $out_of_stock = ($outOfStockCount / $total) * 100;
                        $expired_percentage = ($expiredCount / $total) * 100;

                    } else {

                        $in_stock = 0;
                        $low_stock_percentage = 0;
                        $out_of_stock = 0;
                        $expired_percentage = 0;

                    }

                    $circumference = 100;

                    $inStock_line    = $in_stock;
                    $lowStock_line = $low_stock_percentage;
                    $outOfStock_line = $out_of_stock;
                    $expired_line = $expired_percentage;

                    //Donut segments
                    $inStock_graph = 0;
                    $lowStock_graph = -$in_stock;
                    $outOfStock_graph= -($in_stock + $low_stock_percentage);
                    $expired_graph = -($in_stock + $low_stock_percentage + $out_of_stock);
                    ?>

                    <div class="donut-wrap">

                        <svg class="donut" viewBox="0 0 42 42">

                            <circle class="donut-ring" cx="21" cy="21" r="15.9" fill="transparent" stroke="#f2f2f2"
                                stroke-width="6">
                            </circle>

                            <!-- In stock -->
                            <circle class="donut-seg" cx="21" cy="21" r="15.9" fill="transparent" stroke="#2f9e5f"
                                stroke-width="6"
                                stroke-dasharray="<?php echo $inStock_line; ?> <?php echo $circumference - $inStock_line; ?>"
                                stroke-dashoffset="<?php echo $inStock_graph; ?>" pathLength="100"
                                transform="rotate(-90 21 21)">
                            </circle>

                            <!-- Low stock -->
                            <circle class="donut-seg" cx="21" cy="21" r="15.9" fill="transparent" stroke="#f2b134"
                                stroke-width="6"
                                stroke-dasharray="<?php echo $lowStock_line; ?> <?php echo $circumference - $lowStock_line; ?>"
                                stroke-dashoffset="<?php echo $lowStock_graph; ?>" pathLength="100"
                                transform="rotate(-90 21 21)">
                            </circle>

                            <!-- Out of stock -->
                            <circle class="donut-seg" cx="21" cy="21" r="15.9" fill="transparent" stroke="#e85d5d"
                                stroke-width="6"
                                stroke-dasharray="<?php echo $outOfStock_line; ?> <?php echo $circumference - $outOfStock_line; ?>"
                                stroke-dashoffset="<?php echo $outOfStock_graph; ?>" pathLength="100"
                                transform="rotate(-90 21 21)">
                            </circle>

                            <!-- Expired -->
                            <circle class="donut-seg" cx="21" cy="21" r="15.9" fill="transparent" stroke="#8a1f1f"
                                stroke-width="6"
                                stroke-dasharray="<?php echo $expired_line ?> <?php echo $circumference - $expired_line; ?>"
                                stroke-dashoffset="<?php echo $expired_graph; ?>" pathLength="100"
                                transform="rotate(-90 21 21)">
                            </circle>

                        </svg>


                        <!-- Legend -->
                        <div class="legend">

                            <div class="legend-row">
                                <span class="dot dot-green"></span>
                                In Stock
                                <span class="legend-val">
                                    <?php echo $inStockCount; ?>
                                    (<?php echo round($in_stock); ?>%)
                                </span>
                            </div>

                            <div class="legend-row">
                                <span class="dot dot-yellow"></span>
                                Low Stock
                                <span class="legend-val">
                                    <?php echo $lowStockCount; ?>
                                    (<?php echo round($low_stock_percentage); ?>%)
                                </span>
                            </div>

                            <div class="legend-row">
                                <span class="dot dot-red"></span>
                                Out of Stock
                                <span class="legend-val">
                                    <?php echo $outOfStockCount; ?>
                                    (<?php echo round($out_of_stock); ?>%)
                                </span>
                            </div>

                            <div class="legend-row">
                                <span class="dot dot-darkred"></span>
                                Expired
                                <span class="legend-val">
                                    <?php echo $expiredCount; ?>
                                    (<?php echo round($expired_percentage); ?>%)
                                </span>
                            </div>

                            <div class="legend-row legend-total">
                                <span></span>
                                Total Items
                                <span class="legend-val">
                                    <?php echo $total; ?>
                                </span>
                            </div>

                        </div>

                    </div>

                <?php } ?>

            </div>

        </section>


        <!-- Inventory section -->
        <section class="card inventory-panel">

            <div class="inventory-toolbar">

                <h2 class="inventory-title">Medical Inventory</h2>

                <div class="toolbar-controls">

                    <div class="search-box">

                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"
                            stroke-width="2">

                            <circle cx="11" cy="11" r="8" />
                            <path d="M21 21l-4.35-4.35" />

                        </svg>

                        <form action="" method="GET">
                            <input type="text" name="search" placeholder="Search medicine"
                                value="<?php echo htmlspecialchars($search); ?>">

                    </div>


                    <select class="category-select" name="category" onchange="this.form.submit()">

                        <option value="" <?php echo $categoryId == '' ? 'selected' : ''; ?>>
                            All categories
                        </option>

                        <option value="1" <?php echo $categoryId == 1 ? 'selected' : ''; ?>>
                            Analgesics
                        </option>

                        <option value="2" <?php echo $categoryId == 2 ? 'selected' : ''; ?>>
                            Antibiotic
                        </option>

                        <option value="3" <?php echo $categoryId == 3 ? 'selected' : ''; ?>>
                            Antihypertensives
                        </option>

                        <option value="4" <?php echo $categoryId == 4 ? 'selected' : ''; ?>>
                            Antidiabetics
                        </option>

                        <option value="5" <?php echo $categoryId == 5 ? 'selected' : ''; ?>>
                            Antihistamines
                        </option>

                        <option value="6" <?php echo $categoryId == 6 ? 'selected' : ''; ?>>
                            Gastrointestinal
                        </option>

                        <option value="7" <?php echo $categoryId == 7 ? 'selected' : ''; ?>>
                            Vitamins & Supplements
                        </option>

                        <option value="8" <?php echo $categoryId == 8 ? 'selected' : ''; ?>>
                            Respiratory
                        </option>

                        <option value="9" <?php echo $categoryId == 9 ? 'selected' : ''; ?>>
                            Other
                        </option>

                    </select>
                    </form>


                    <!-- Restored Add Medicine button. -->
                    <button class="btn btn-outline" id="add-medicine-btn">

                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor"
                            stroke-width="2.2">

                            <path d="M12 5v14M5 12h14" />

                        </svg>

                        Add Medicine

                    </button>


                    <!-- <button class="btn btn-solid">

                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor"
                            stroke-width="2.2">

                            <path d="M3 3v18h18M7 15l4-4 3 3 5-6" />

                        </svg>

                        View Stock Count

                    </button> -->

                </div>

            </div>


            <!-- Stat cards -->
            <div class="stat-grid">

                <!-- Total medicines -->
                <div class="stat-card stat-green">

                    <div class="stat-icon">

                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"
                            stroke-width="2">

                            <path
                                d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z" />

                            <polyline points="3.27 6.96 12 12.01 20.73 6.96" />

                            <line x1="12" y1="22.08" x2="12" y2="12" />

                        </svg>

                    </div>

                    <div class="stat-info">

                        <p class="stat-value">
                            <?php echo $total_medicine; ?>
                        </p>

                        <p class="stat-label">Total Medicine</p>

                        <p class="stat-sub">
                            All medicines in inventory
                        </p>

                    </div>

                </div>


                <!-- Total stock -->
                <div class="stat-card stat-blue">

                    <div class="stat-icon">

                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"
                            stroke-width="2">

                            <path d="M12 2L2 7l10 5 10-5-10-5z" />
                            <path d="M2 17l10 5 10-5" />
                            <path d="M2 12l10 5 10-5" />

                        </svg>

                    </div>

                    <div class="stat-info">

                        <p class="stat-value">
                            <?php echo $total_stock; ?>
                        </p>

                        <p class="stat-label">
                            Total Stock (Units)
                        </p>

                        <p class="stat-sub">
                            All medicines in stock
                        </p>

                    </div>

                </div>


                <!-- Low stock -->
                <div class="stat-card stat-orange">

                    <div class="stat-icon">

                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"
                            stroke-width="2">

                            <path
                                d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />

                            <line x1="12" y1="9" x2="12" y2="13" />

                            <line x1="12" y1="17" x2="12.01" y2="17" />

                        </svg>

                    </div>

                    <div class="stat-info">

                        <p class="stat-value">
                            <?php echo $low_stock; ?>
                        </p>

                        <p class="stat-label">
                            Low Stock Items
                        </p>

                        <p class="stat-sub">
                            Requires restocking
                        </p>

                    </div>

                </div>


                <!-- Expired -->
                <div class="stat-card stat-red">

                    <div class="stat-icon">

                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"
                            stroke-width="2">

                            <rect x="3" y="4" width="18" height="18" rx="2" />

                            <path d="M16 2v4M8 2v4M3 10h18" />

                        </svg>

                    </div>

                    <div class="stat-info">

                        <p class="stat-value">
                            <?php echo $expired; ?>
                        </p>

                        <p class="stat-label">
                            Expired Items
                        </p>

                        <p class="stat-sub">
                            Remove from inventory
                        </p>

                    </div>

                </div>

            </div>


            <!-- Inventory table -->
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

                        <?php while ($row = $result->fetch_assoc()) { ?>

                            <tr>

                                <td>
                                    <?php echo $row['medicine_name']; ?>
                                </td>

                                <td>
                                    <?php echo $row['category']; ?>
                                </td>

                                <td>
                                    <?php echo $row['status']; ?>
                                </td>

                                <td>
                                    <?php echo $row['stock_units']; ?>
                                </td>

                                <td>
                                    <?php echo $row['expiration_date']; ?>
                                </td>

                                <td>--</td>

                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>


            <!-- Table footer -->
            <div class="table-footer">

                <p class="showing-text">
                    Showing <?php echo ($offset + 1); ?> to
                    <?php echo min($offset + $limit, $total_medicine); ?>
                    of <?php echo $total_medicine; ?> items
                </p>

                <div class="pagination">

                    <!-- Previous button -->
                    <button class="page-btn" aria-label="Previous" <?php echo ($page <= 1) ? 'disabled' : ''; ?>
                        onclick="window.location.href='?page=<?php echo max(1, $page - 1); ?>'">
                        ‹
                    </button>

                    <!-- Page numbers -->
                    <?php for ($i = 1; $i <= $page_limit; $i++) { ?>
                        <a href="?page=<?php echo $i; ?>" class="page-btn <?php echo ($i == $page) ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php } ?>

                    <!-- Next button -->
                    <button class="page-btn" aria-label="Next" <?php echo ($page >= $page_limit) ? 'disabled' : ''; ?>
                        onclick="window.location.href='?page=<?php echo min($page_limit, $page + 1); ?>'">
                        ›
                    </button>

                </div>


            </div>

        </section>


        <!-- Add Medicine modal -->
        <div class="modal-overlay" id="add-medicine-overlay">


            <div class="modal-box">

                <div class="modal-header">

                    <h3>Add Medicine</h3>

                    <button class="modal-close" id="add-medicine-close" aria-label="Close">

                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"
                            stroke-width="2">

                            <path d="M18 6L6 18M6 6l12 12" />

                        </svg>

                    </button>

                </div>


                <form class="modal-form" id="add-medicine-form" action="/iBHIMS/process/add-medicine.php" method="POST">

                    <label class="field">

                        <span class="field-label">
                            Medicine Name:
                        </span>

                        <input type="text" name="medicineName" placeholder="e.g. Amlodipine 5mg" required>

                    </label>
                    <label class="field">

                        <span class="field-label">
                            Generic Name
                        </span>

                        <input type="text" name="genericName" placeholder="e.g. Amoxicilin" required>

                    </label>




                    <label class="field">

                        <span class="field-label">
                            Category:
                        </span>

                        <select name="category" required>

                            <option value="" disabled selected>
                                Select category
                            </option>

                            <option value="1">Analgesics</option>
                            <option value="2">Antibiotic</option>
                            <option value="3">Antihypertensives</option>
                            <option value="4">Antidiabetics</option>
                            <option value="5">Antihistamines</option>
                            <option value="6">Gastrointestinal</option>
                            <option value="7">Vitamins & Supplements</option>
                            <option value="8">Respiratory</option>
                            <option value="9">Other</option>

                        </select>

                    </label>
                    <label class="field">

                        <span class="field-label">
                            Status:
                        </span>

                        <select name="status" required>

                            <option value="" disabled selected>
                                Set Status
                            </option>

                            <option value="In Stock">In Stock</option>
                            <option value="Low Stock">Low Stock</option>
                            <option value="Out of Stock">Out of Stock</option>
                            <option value="Expired">Expired</option>

                        </select>

                    </label>

                    <label class="field">

                        <span class="field-label">
                            Dosage:
                        </span>

                        <input type="text" name="dosage" placeholder="e.g. 500mg" required>

                    </label>

                    <label class="field">

                        <span class="field-label">
                            Unit:
                        </span>

                        <input type="text" name="unit" placeholder="e.g. tablet/capsule" required>

                    </label>



                    <div class="field-row">

                        <label class="field">

                            <span class="field-label">
                                Quantity:
                            </span>

                            <input type="number" name="quantity" min="0" placeholder="0" required>

                        </label>

                        <label class="field">

                            <span class="field-label">
                                Reorder Level:
                            </span>

                            <input type="text" name="reorderLevel" placeholder="" required>

                        </label>

                        <label class="field">

                            <span class="field-label">
                                Expiration Date:
                            </span>

                            <input type="date" name="expirationDate" required>

                        </label>


                        <label class="field">

                            <span class="field-label">
                                Supplier:
                            </span>

                            <input type="text" name="supplier" placeholder="" required>

                        </label>



                    </div>


                    <button type="submit" class="btn btn-solid modal-submit">

                        Enter

                    </button>

                </form>

            </div>

        </div>

    </main>


    <?php
    // Load footer.
    require_once("../components/mainfooter.php");
    ?>

    <script src="../Assets/js/inventory.js"></script>

</body>

</html>