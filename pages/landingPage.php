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
    <title>Barangay Magtanggol Health Center</title>
    <link rel="icon" type="image/logo" href="/iBHIMS/Assets/src/logoHead.png">

    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/header.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/footer.css">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/landingPage.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,0" rel="stylesheet">
</head>

<body class="landing-page">
    <?php include "../components/header.php"; ?>

    <main class="content">
        <section class="front" id="home">
            <div class="welcome">
                <img src="<?= htmlspecialchars($landingPhotos["hero_background"], ENT_QUOTES, "UTF-8") ?>" alt="Barangay Magtanggol">
            </div>

            <div class="home">
                <div class="home-left">
                    <p class="home-kicker">Barangay Magtanggol Health Center</p>
                    <h1>Health care that stays close to home.</h1>
                    <p class="home-sub">A simple, organized way to connect residents with local health services and records.</p>
                    <div class="home-actions">
                        <a href="/iBHIMS/auth/login.php" class="login-left">Access the system</a>
                        <a href="#services" class="home-link">Explore services <span aria-hidden="true">→</span></a>
                    </div>
                </div>

                <aside class="home-panel" aria-label="Clinic information">
                    <div class="home-panel-mark">
                        <img src="/iBHIMS/Assets/src/brgyLogo.jpg" alt="Barangay Magtanggol logo">
                    </div>
                    <div class="home-panel-copy">
                        <span>Clinic schedule</span>
                        <strong>Wednesday &amp; Friday</strong>
                        <p>8:00 AM – 4:00 PM</p>
                    </div>
                    <div class="home-panel-rule"></div>
                    <div class="home-panel-meta">
                        <span><b>01</b> Local health records</span>
                        <span><b>02</b> Barangay services</span>
                        <span><b>03</b> Community care</span>
                    </div>
                </aside>
            </div>

            <a class="hero-scroll" href="#services" aria-label="Scroll to services">
                <span>Scroll to explore</span>
                <i class="material-symbols-outlined" aria-hidden="true">south</i>
            </a>
        </section>

        <section class="services" id="services">
            <div class="services-title">
                <p class="section-eyebrow">What we provide</p>
                <h2>Health services for the community.</h2>
                <p>Focused services available through Barangay Magtanggol Health Center.</p>
            </div>

            <div class="services-document">
                <?php
                $services = [
                    ["glucose", "Blood Sugar", "Blood glucose monitoring for routine community health checks.", "01"],
                    ["prescriptions", "Prescription", "Prescription recording and medicine information for registered patients.", "02"],
                    ["stethoscope", "Pre-Natal Check-up", "Regular maternal monitoring and prenatal visit records.", "03"],
                    ["pill", "Family Planning", "Family planning guidance and commodity dispensing records.", "04"],
                    ["child_care", "Child Immunization", "Growth monitoring and vaccination records for children.", "05"],
                ];
                foreach ($services as [$icon, $title, $text, $number]): ?>
                    <article class="services-card">
                        <div class="services-card-top">
                            <span class="service-number"><?= $number ?></span>
                            <span class="material-symbols-outlined" aria-hidden="true"><?= $icon ?></span>
                        </div>
                        <h3><?= $title ?></h3>
                        <p><?= $text ?></p>
                        <span class="service-line" aria-hidden="true"></span>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="projects" id="projects">
            <div class="project-heading">
                <div>
                    <p class="section-eyebrow">Community work</p>
                    <h2>Past Health Projects</h2>
                </div>
                <p>Snapshots from health activities and community programs in Barangay Magtanggol.</p>
            </div>

            <div class="gallery" id="gallery">
                <button type="button" class="gallery-arrow gallery-prev" id="galleryPrev" aria-label="Previous project photo">
                    <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
                </button>
                <div class="gallery-view" id="galleryView">
                    <div class="gallery-track" id="galleryTrack">
                        <?php foreach ($landingPhotos["project_gallery"] as $photo): ?>
                            <figure class="image-proof">
                                <img src="<?= htmlspecialchars($photo["path"], ENT_QUOTES, "UTF-8") ?>" alt="Barangay health project photo" loading="lazy">
                            </figure>
                        <?php endforeach; ?>
                    </div>
                </div>
                <button type="button" class="gallery-arrow gallery-next" id="galleryNext" aria-label="Next project photo">
                    <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                </button>
            </div>

            <div class="project-caption">
                <span>Barangay Magtanggol</span>
                <p>Working together for healthier families and a stronger community.</p>
            </div>
        </section>

        <section class="closing-photo" aria-label="Barangay Magtanggol community">
            <img src="<?= htmlspecialchars($landingPhotos["health_center_photo"], ENT_QUOTES, "UTF-8") ?>" alt="Barangay Magtanggol community">
            <div class="closing-photo-overlay">
                <p class="section-eyebrow">Our community</p>
                <h2>Care begins with a community that shows up.</h2>
            </div>
        </section>

        <section id="contact-us">
            <?php include "../components/footer.php"; ?>
        </section>
    </main>

    <script src="/iBHIMS/Assets/js/landingPage.js"></script>
</body>

</html>