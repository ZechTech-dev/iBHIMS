<?php
require_once __DIR__ . "/../process/access-control.php";
requireRole(["NURSE", "BHW", "ADMIN", "SUPERADMIN"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | iBHIMS</title>
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/mainHeader.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/footer.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/reports.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap" rel="stylesheet">
</head>
<body>
    <?php require_once __DIR__ . "/../components/mainHeader.php"; ?>

    <main class="reports-page reports-placeholder-page">
        <div class="reports-breadcrumb"><strong>Reports</strong></div>
       
    </main>

    <?php require_once __DIR__ . "/../components/footer.php"; ?>
</body>
</html>
