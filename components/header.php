<!-- Manage header. -->
<header>
    <div class="navigation">

        <div class="logo">
            <img src="/iBHIMS/Assets/src/brgyLogo.jpg" width="100%" alt="Barangay Logo">

            <div class="logoText">
                <h2>Barangay Magtanggol</h2>
                <p>Science City of Muñoz, Nueva Ecija</p>
            </div>

        </div>

        <nav>
            <a href="#home">Home</a>
            <a href="#services">Services</a>
            <a href="#projects">About</a>
            <a href="#contact-us">Contact Us</a>
            <a href="/iBHIMS/auth/login.php" class="login-btn">Login</a>
        </nav>


    </div>
</header> 

<?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
<script src="/iBHIMS/Assets/js/session-timeout.js" defer></script>
<?php endif; ?>
