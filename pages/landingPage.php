<?php
require_once __DIR__ . "/../classes/LandingPagePhotos.php";
$landingPhotoManager = new LandingPagePhotos();
$landingPhotos = $landingPhotoManager->getPhotos();
?>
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
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,0"
        rel="stylesheet" />


    <link
        href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap"
        rel="stylesheet">
</head>

<body>

    <?php
    // Manage landing page.
    include "../components/header.php";

    require_once __DIR__ . "/../process/access-control.php";

    include "../config/db.php";
    $db = new Database();
    $connection = $db->getConnection();
    ?>

    <main class="content">

        <section class="front" id="home">
            <div class="welcome">
                <img src="<?= htmlspecialchars(
                    $landingPhotos["hero_background"],
                    ENT_QUOTES,
                    "UTF-8",
                ) ?>"
                    alt="Barangay Magtanggol">
            </div>

            <div class="home">
                <div class="home-left">
                    <h1>WELCOME TO</h1>
                    <h4>Brgy. Magtanggol<br>Health Center Management<br>Information System</h4>
                    <a href="/iBHIMS/auth/login.php" class="login-left">Login</a>
                </div>

                <div class="home-right">
                    <img src="<?= htmlspecialchars(
                        $landingPhotos["health_center_photo"],
                        ENT_QUOTES,
                        "UTF-8",
                    ) ?>"
                        alt="Barangay Magtanggol Health Center">
                </div>
            </div>

        </section>

        <section class="services" id="services">
            <div class="services-title">
                <h1 class="serv">SERVICES</h1>
                <p>HEALTH SERVICES OFFERED</p>
            </div>

            <div class="services-document">
                <div class="services-card">

                    <span class="material-symbols-outlined text-red-600" style="font-size: 75px;">glucose</span>

                    <h2>Blood Sugar</h2>
                    <p>Quickly assess your blood sugar level.</p>


                </div>

                <div class="services-card">

                    <span class="material-symbols-outlined text-red-600" style="font-size: 75px;">prescriptions</span>

                    <h2>Prescription</h2>
                    <p>Quickly request and receive your medical prescriptions directly from the health center.</p>


                </div>

                <div class="services-card">

                    <span class="material-symbols-outlined text-red-600" style="font-size: 75px;">stethoscope</span>

                    <h2>Pre-Natal Check up</h2>
                    <p>Ensure a healthy pregnancy with timely pre-natal consultations.</p>


                </div>

                <div class="services-card">

                    <span class="material-symbols-outlined text-red-600" style="font-size: 75px;">pill</span>

                    <h2>Family Planning</h2>
                    <p>Confidential guidance and services to help you make informed choices for your reproductive
                        health.</p>


                </div>

                <div class="services-card">

                    <span class="material-symbols-outlined text-red-600" style="font-size: 75px;">child_care</span>

                    <h2>Child Immunization</h2>
                    <p>Protect your child’s health with timely immunization services</p>


                </div>


            </div>
        </section>

        <section class="projects" id="projects">
            <div class="project">
                <img src="<?= htmlspecialchars(
                    $landingPhotos["projects_banner"],
                    ENT_QUOTES,
                    "UTF-8",
                ) ?>"
                    alt="Past health projects">
                <div class="title">
                    <h1>PAST HEALTH PROJECTS</h1>
                </div>
            </div>

            <div class="image-document">
                <?php for ($copy = 0; $copy < 2; $copy++): ?>
                    <?php foreach ($landingPhotos["project_gallery"] as $photo): ?>
                        <div class="image-proof">
                            <img src="<?= htmlspecialchars($photo["path"], ENT_QUOTES, "UTF-8") ?>"
                                alt="Barangay health project photo">
                        </div>
                    <?php endforeach; ?>
                <?php endfor; ?>
            </div>
        </section>

        <section id="contact-us">
            <?php include "../components/footer.php"; ?>
        </section>
    </main>

</body>

</html>