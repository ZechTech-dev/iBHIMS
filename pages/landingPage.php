<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay Magtanggol</title>

    
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/header.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/footer.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/landingPage.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap" rel="stylesheet">
</head>

<body>

    <?php
// Manage landing page.
 include '../components/header.php'; 
    
    require_once __DIR__ . '/../process/access-control.php';
    
    include '../config/db.php';
    $db = new Database();
    $connection = $db->getConnection();
    session_start();
    

    
    if(!isset($_SESSION['user_id'])){
        header("Location: ../auth/login.php");
    }?>

    <main class="content">

        <section class="front" id="home">
            <div class="welcome">
                <img src="/iBHIMS/Assets/src/bg.jpg" alt="">
            </div>

            <div class="home">
                <div class="home-left">
                    <h1>WELCOME TO</h1>
                    <h4>Brgy. Magtanggol<br>Health Center Management<br>Information System</h4>
                    <a href="/iBHIMS/auth/login.php" class="login-left">Login</a>
                </div>

                <div class="home-right">
                    <img src="/iBHIMS/Assets/src/magtanggol.jpg" alt="">
                </div>
            </div>

        </section>

        <section class="services" id="services">
            <div class="services-title">
                <h1 class="serv">SERVICES</h1>
                <p>HEALTH DOCUMENTS OFFERED</p>
            </div>

            <div class="services-document">
                <div class="services-card">

                    <div class="pictured">
                        <img src="/iBHIMS/Assets/src/document1.png" alt="">
                    </div>

                    <h2>Document Request</h2>
                    <p>Easily request official medical certificates, records, and health documents online without the long wait times.</p>
                    <a href="/iBHIMS/pages/documentRequest.php" class="kuya">Request Document</a>

                </div>

                <div class="services-card">

                    <div class="pictured">
                        <img src="/iBHIMS/Assets/src/document1.png" alt="">
                    </div>

                    <h2>Document Request</h2>
                    <p>Easily request official medical certificates, records, and health documents online without the long wait times.</p>
                    <a href="/iBHIMS/pages/documentRequest.php" class="kuya">Request Document</a>

                </div>

                <div class="services-card">

                    <div class="pictured">
                        <img src="/iBHIMS/Assets/src/document1.png" alt="">
                    </div>

                    <h2>Document Request</h2>
                    <p>Easily request official medical certificates, records, and health documents online without the long wait times.</p>
                    <a href="/iBHIMS/pages/documentRequest.php" class="kuya">Request Document</a>

                </div>

                <div class="services-card">

                    <div class="pictured">
                        <img src="/iBHIMS/Assets/src/document1.png" alt="">
                    </div>

                    <h2>Document Request</h2>
                    <p>Easily request official medical certificates, records, and health documents online without the long wait times.</p>
                    <a href="/iBHIMS/pages/documentRequest.php" class="kuya">Request Document</a>

                </div>

                <div class="services-card">

                    <div class="pictured">
                        <img src="/iBHIMS/Assets/src/document1.png" alt="">
                    </div>

                    <h2>Document Request</h2>
                    <p>Easily request official medical certificates, records, and health documents online without the long wait times.</p>
                    <a href="/iBHIMS/pages/documentRequest.php" class="kuya">Request Document</a>

                </div>

                <div class="services-card">

                    <div class="pictured">
                        <img src="/iBHIMS/Assets/src/document1.png" alt="">
                    </div>

                    <h2>Document Request</h2>
                    <p>Easily request official medical certificates, records, and health documents online without the long wait times.</p>
                    <a href="/iBHIMS/pages/documentRequest.php" class="kuya">Request Document</a>

                </div>

            </div>
        </section>

        <section class="projects" id="projects">
            <div class="project">
                <img src="/iBHIMS/Assets/src/background.png" alt="">
                <div class="title">
                    <h1>PAST HEALTH PROJECTS</h1>
                </div>
            </div>

            <div class="image-document">
                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project1.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project2.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project3.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project4.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project1.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project2.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project3.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project4.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project1.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project2.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project3.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project4.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project1.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project2.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project3.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project4.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project1.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project2.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project3.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project4.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project1.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project2.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project3.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project4.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project1.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project2.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project3.jpg" alt="">
                </div>

                <div class="image-proof">
                    <img src="/iBHIMS/Assets/src/project4.jpg" alt="">
                </div>
            </div>
        </section>

        <section id="contact-us">
            <?php include '../components/footer.php'; ?>
        </section>
    </main>

</body>

</html>
