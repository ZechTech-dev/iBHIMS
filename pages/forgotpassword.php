<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title> 

    <link rel="stylesheet" href="../Assets/css/login.css">
    <link rel="stylesheet" href="../Assets/css/componentsCSS/styles.css"> 
    <link rel="stylesheet" href="../Assets/css/forgotPass.css"> 

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap" rel="stylesheet">
</head>
<body>
    <main class="main-cont">

        <div class="card">

            <!-- Left Panel -->
            <div class="left-panel">
                
                <img class="logo" src="../Assets/src/brgyLogo.jpg" alt="Barangay Logo">

                <h1 class="title">
                    Brgy. Magtanggol's Health Center Management System
                </h1>

                <p class="address">
                    3119 Brgy. Magtanggol,
                    Science City of Muñoz,
                    Nueva Ecija, Philippines
                </p>

            </div>

            <!-- forgot-pasword -->
           
             <div class="forgot-cont">

                 <a class="back-btn">
                    <svg height= "16" width= "16" viewBox="0 0 1024 1024" xmlns="http://www.w3.org/2000/svg" fill="#000000"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"><path fill="#000000" d="M224 480h640a32 32 0 1 1 0 64H224a32 32 0 0 1 0-64z"></path><path fill="#000000" d="m237.248 512 265.408 265.344a32 32 0 0 1-45.312 45.312l-288-288a32 32 0 0 1 0-45.312l288-288a32 32 0 1 1 45.312 45.312L237.248 512z"></path></g></svg>
                    <span> Back to Homepage </span>
                 </a>

                <div class="forgot-content">

                    <h2 class="forgot-title">
                        Forgot Password?
                    </h2>

                    <p class="forgot-description">
                        Enter your registered mobile number and we'll send you
                        a one-time password (OTP) to reset your password.
                    </p>

                    <form class="forgot-form">

                        <label for="phone">
                             Mobile Number:
                        </label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        maxlength="11"
                        placeholder="Enter your mobile number"
                        required
                        inputmode="numeric"
                        >

                    <button type="submit" class="send-btn">
                        Send OTP
                    </button>

                    </form>

                </div>

            </div>

        </div>
    </main>
</body>
</html>