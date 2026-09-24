<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reports</title>

    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">

    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/mainHeader.css">

    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/footer.css">

    <link rel="stylesheet" href="/iBHIMS/Assets/css/reports.css">

    

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    

    <script src="https://cdn.jsdelivr.net/npm/chartjs-chart-matrix@3.0.0/dist/chartjs-chart-matrix.min.js"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com">

    <link
        href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap"
        rel="stylesheet">

</head>

<body>

    <?php

    require_once("../components/mainHeader.php");
    require_once("../classes/reports.php");
    require_once __DIR__ . '/../process/access-control.php';
    
    
    $db = new Database();
    $connection = $db->getConnection();
  

    
    if(!isset($_SESSION['user_id'])){
        header("Location: ../auth/login.php");
    }

    
    $reports = new Reports($connection);

$selected_category = $_GET['category_id'] ?? '';

$category_options = [];

$sql_categories = "
    SELECT category_id, category_name
    FROM medicine_categories
    ORDER BY category_name ASC
";

$result_categories = $connection->query($sql_categories);

if ($result_categories) {
    while ($category_row = $result_categories->fetch_assoc()) {
        $category_options[] = $category_row;
    }
}
    $low_stock = $reports->Low_Stock();
    $pending = $reports->Pending();

    $total_consultations = $reports->TotalConsultations(
        $where,
        $start_date,
        $end_date
    );

    $total_patients = $reports->TotalPatients($where, $start_date, $end_date);

    ?>

    <main class="reports-page">

        <section class="reports-header">

            <div>

                <h1>
                    Reports and Analytics
                </h1>

                <p>
                    Monitor consultations, medicine inventory,
                    document requests, and system activity.
                </p>

            </div>


        </section>

        <section class="report-toolbar">

            

            <div class="filter-group">

                <label for="report-period">
                    Report Period:
                </label>
                <form name="filter" method="GET" action="reports.php">

                    <select id="report-period" name="filter">

                        <option value="Week" <?php if ($filter == 'Week')
                            echo 'selected'; ?>>
                            Week
                        </option>

                        <option value="Month" <?php if ($filter == 'Month')
                            echo 'selected'; ?>>
                            Month
                        </option>

                        <option value="Year" <?php if ($filter == 'Year')
                            echo 'selected'; ?>>
                            Year
                        </option>

                        <option value="All Time" <?php if ($filter == 'All Time')
                            echo 'selected'; ?>>
                            All Time
                        </option>

                        <option value="Custom" <?php if ($filter == 'Custom')
                            echo 'selected'; ?>>
                            Custom Range
                        </option>

                    </select>

            </div>

            

           <div class="filter-group" id="custom-date-range">

    <label for="start-date">
        From:
    </label>

    <input
        type="date"
        id="start-date"
        name="start_date"
        value="<?php echo htmlspecialchars($_GET['start_date'] ?? ''); ?>"
    >

    <label for="end-date">
        To:
    </label>

    <input
        type="date"
        id="end-date"
        name="end_date"
        value="<?php echo htmlspecialchars($_GET['end_date'] ?? ''); ?>"
    >

    <button class="btn btn-primary" type="submit">
        Apply Filter
    </button>

</div>

            </form>

        </section>

        <section class="summary-grid">

            <article class="summary-card">

                <span class="summary-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M8 3v4M16 3v4M5 7h14M6 5h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z"/>
                        <path d="M8 11h2M14 11h2M8 15h2M14 15h2"/>
                    </svg>
                </span>

                <div class="summary-content">
                <p class="summary-label">

                    Consultations This

                    <?php

                    if ($filter != 'Custom') {

                        echo htmlspecialchars($filter);

                    } else {

                        echo 'Time';

                    }

                    ?>

                </p>

                <h2 class="summary-value">

                    <?php

                    echo $total_consultations;

                    ?>

                </h2>

                <p class="summary-context">
                    Total recorded consultations
                </p>

                </div>
            </article>

            <article class="summary-card info">

                <span class="summary-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="9" cy="8" r="3"/>
                        <path d="M3 20a6 6 0 0 1 12 0"/>
                        <circle cx="17" cy="9" r="2.5"/>
                        <path d="M15 20a5 5 0 0 1 6 0"/>
                    </svg>
                </span>

                <div class="summary-content">
                <p class="summary-label">

                    Patients This

                    <?php

                    if ($filter != 'Custom') {

                        echo htmlspecialchars($filter);

                    } else {

                        echo 'Time';

                    }

                    ?>

                </p>

                <h2 class="summary-value">
                    <?php echo $total_patients; ?>
                </h2>

                <p class="summary-context">
                    Patients served
                </p>

                </div>
            </article>

            <article class="summary-card warning">

                <span class="summary-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M7 4h10v16H7z"/>
                        <path d="M9 7h6M9 11h6M9 15h4"/>
                    </svg>
                </span>

                <div class="summary-content">
                <p class="summary-label">
                    Low-Stock Medicines
                </p>

                <h2 class="summary-value">
                    <?php echo $low_stock; ?>
                </h2>

                <p class="summary-context">
                    Requires replenishment
                </p>

                </div>
            </article>

            <article class="summary-card danger">

                <span class="summary-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 5h16v14H4z"/>
                        <path d="M7 8h10M7 12h7M7 16h5"/>
                    </svg>
                </span>

                <div class="summary-content">
                <p class="summary-label">
                    Pending Requests
                </p>

                <h2 class="summary-value">
                    <?php echo $pending; ?>
                </h2>

                <p class="summary-context">
                    Awaiting processing
                </p>

                </div>
            </article>

        </section>

        <section class="report-section">

            <div class="section-heading">
                <h2>
                    Consultation Reports
                </h2>
            </div>

            <div class="chart-grid">

                <article class="chart-card">

                    <h3>
                        Consultations
                    </h3>

                    <div class="chart-container">
                        <canvas id="weekly_consultations_chart"></canvas>
                    </div>

                </article>

                <article class="chart-card">

                    <h3>
                        Most Common Diagnoses
                    </h3>

                    <div class="chart-container">
                        <canvas id="diagnosis_chart"></canvas>
                    </div>

                </article>

            </div>

        </section>

        <section class="report-section">

            <div class="section-heading">

                <h2>
                    Inventory Reports
                </h2>

            </div>

            <div class="chart-grid">

                <article class="chart-card inventory-category-card">

                    <h3>
                        Inventory by Category
                    </h3>

                    <div class="chart-container">
                        <canvas id="inventory_category_chart"></canvas>
                    </div>

                </article>

                <article class="chart-card stock-status-card">

                    <h3>
                        Medicine Stock Status
                    </h3>

                    <div class="chart-container stock-status-chart-container">
                        <canvas id="medicine_stock_status_chart"></canvas>
                    </div>

                </article>

            </div>

        </section>

        <section class="report-section">

            <div class="section-heading">

                <h2>
                    Required Action
                </h2>

                <a href="inventory.php" class="view-all">
                    View Inventory
                </a>

            </div>

            <article class="table-card">

                <table class="report-table">

                    <thead>

                        <tr>

                            <th>
                                Medicine
                            </th>

                            <th>
                                Category
                            </th>

                            <th>
                                Stock
                            </th>

                            <th>
                                Reorder Level
                            </th>

                            <th>
                                Expiration Date
                            </th>

                            <th>
                                Status
                            </th>

                        </tr>

                    </thead>

                    <tbody id="medicineTable">

                        

                    </tbody>

                </table>

            </article>

            <div class="report-table-footer">

                <p
                    class="report-showing-text"
                    id="report-showing-text"
                >
                    Showing 0 to 0 of 0 medicines
                </p>

                <div
                    class="report-pagination"
                    id="report-pagination"
                ></div>

            </div>

        </section>

        

    </main>

    

    <script src="/iBHIMS/Assets/js/reports.js"></script>

    <?php

    require_once("../components/footer.php");

    ?>

</body>

</html>