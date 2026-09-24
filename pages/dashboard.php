<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>

    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/mainHeader.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/footer.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap"
        rel="stylesheet">
</head>

<body>
    <?php 
    session_start();
    
    include("../components/mainHeader.php") ;
    include '../config/db.php';
    $db = new Database();
    $connection = $db->getConnection();
    
    
    if(!isset($_SESSION['user_id'])){
        header("Location: ../auth/login.php");
    }
    
    ?>

    <h1>Dashboard contents</h1>
<a href="../process/logout.php" class="logout-btn">Logout</a>


    </main>
    <?php require_once("../components/mainfooter.php") ?>
</body>

</html>