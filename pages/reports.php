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
    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap" rel="stylesheet">
</head>
<body>
    <?php require_once __DIR__ . "/../components/mainHeader.php"; ?>

    <main class="reports-page">
        <h1>Reports</h1>
    </main>


    

    <script src="/iBHIMS/Assets/js/reports.js"></script>

    <?php

    require_once("../components/mainFooter.php");

    ?>

</body>
</html>
