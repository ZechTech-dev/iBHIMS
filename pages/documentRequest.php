<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Request</title>

    <link rel="stylesheet" href="../Assets/css/componentsCSS/styles.css">
    <link rel="stylesheet" href="../Assets/css/componentsCSS/mainHeader.css">

    <link rel="stylesheet" href="../Assets/css/documentRequest.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap" rel="stylesheet">
</head>

<body>

    <?php session_start(); include '../components/header.php'; 
    
    require_once __DIR__ . '/../process/access-control.php';
    ?>


    <section class="title-cont">
        <div class="logoSm-cont">
            <img class="logoSm" src="../Assets/src/ibhims-logo-docreq.png" alt="">
        </div>
        <div class="title-info">
            <h2>Brgy. Magtanggol Health Document Request</h2>
            <p>Request your Health Documents in Baranggay Magtanggol online. Anytime, anywhere!</p>
        </div>


        <!-- tab pill     -->
        <div class="pill">

            <button type="button" id="personal-btn" class="personal-btn active"> Personal</button>
            <button type="button" id="immediate-family-btn" class="immediateFam-btn"> For Immediate Family</button>

        </div>

    </section>

    <!-- main content -->
    <main class="docreq-Main">

        <?php
        $requestToast = $_SESSION['request_success'] ?? $_SESSION['request_error'] ?? '';
        unset($_SESSION['request_success'], $_SESSION['request_error']);
        ?>
        <div id="toast" class="toast" role="status" aria-live="polite"
            <?php echo $requestToast !== '' ? 'data-message="' . htmlspecialchars($requestToast, ENT_QUOTES, 'UTF-8') . '"' : ''; ?>></div>

        <form action="../process/document-request.php" method="POST" enctype="multipart/form-data">

            <div class="form-card">
                <!-- icon -->
                <div class="form-title-cont">
                    <div>
                        <svg height="36" width="36" fill="#000000" viewBox="0 0 36 36" version="1.1" preserveAspectRatio="xMidYMid meet"
                            xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">
                            <g id="SVGRepo_bgCarrier" stroke-width="0"></g>
                            <g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g>
                            <g id="SVGRepo_iconCarrier">
                                <title>form-line</title>
                                <path d="M21,12H7a1,1,0,0,1-1-1V7A1,1,0,0,1,7,6H21a1,1,0,0,1,1,1v4A1,1,0,0,1,21,12ZM8,10H20V7.94H8Z"
                                    class="clr-i-outline clr-i-outline-path-1"></path>
                                <path d="M21,14.08H7a1,1,0,0,0-1,1V19a1,1,0,0,0,1,1H18.36L22,16.3V15.08A1,1,0,0,0,21,14.08ZM20,18H8V16H20Z"
                                    class="clr-i-outline clr-i-outline-path-2"></path>
                                <path
                                    d="M11.06,31.51v-.06l.32-1.39H4V4h20V14.25L26,12.36V3a1,1,0,0,0-1-1H3A1,1,0,0,0,2,3V31a1,1,0,0,0,1,1h8A3.44,3.44,0,0,1,11.06,31.51Z"
                                    class="clr-i-outline clr-i-outline-path-3"></path>
                                <path d="M22,19.17l-.78.79A1,1,0,0,0,22,19.17Z" class="clr-i-outline clr-i-outline-path-4"></path>
                                <path d="M6,26.94a1,1,0,0,0,1,1h4.84l.3-1.3.13-.55,0-.05H8V24h6.34l2-2H7a1,1,0,0,0-1,1Z"
                                    class="clr-i-outline clr-i-outline-path-5"></path>
                                <path
                                    d="M33.49,16.67,30.12,13.3a1.61,1.61,0,0,0-2.28,0h0L14.13,27.09,13,31.9a1.61,1.61,0,0,0,1.26,1.9,1.55,1.55,0,0,0,.31,0,1.15,1.15,0,0,0,.37,0l4.85-1.07L33.49,19a1.6,1.6,0,0,0,0-2.27ZM18.77,30.91l-3.66.81L16,28.09,26.28,17.7l2.82,2.82ZM30.23,19.39l-2.82-2.82L29,15l2.84,2.84Z"
                                    class="clr-i-outline clr-i-outline-path-6"></path>
                                <rect x="0" y="0" width="36" height="36" fill-opacity="0"></rect>
                            </g>
                        </svg>
                    </div>
                    <div>
                        <h3>Brgy. Magtanggol Health Request</h3>
                        <p>Please fill out the form below with the required
                            information to proceed with your health document request.</p>
                    </div>
                </div>
                <section class="form-section">
                    <h4>Personal Information</h4>
                    <div class="form-row">
                        <div class="input-group">
                            <label for="last_name">Last Name</label>
                            <input type="text"
                                required
                                placeholder="Enter your name"
                                id="last_name"
                                name="last_name">
                        </div>

                        <div class="input-group">
                            <label for="first_name">First Name</label>
                            <input type="text"
                                required
                                placeholder="Enter your address"
                                id="first_name"
                                name="first_name">
                        </div>

                        <div class="input-group">
                            <label>Middle Name</label>
                            <input type="text"
                                id="middle_name"
                                name="middle_name">
                        </div>
                    </div>

                    <div id="family-proxy-fields" class="form-row hidden">
                        <div class="input-group">
                            <label for="proxy_first_name">Proxy First Name</label>
                            <input type="text" id="proxy_first_name" name="proxy_first_name">
                        </div>
                        <div class="input-group">
                            <label for="proxy_last_name">Proxy Last Name</label>
                            <input type="text" id="proxy_last_name" name="proxy_last_name">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="input-group full-width">
                            <label>Complete Address <span>*</span></label>
                            <input type="text"
                                required
                                id="address"
                                name="address">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="input-group">
                            <label>Contact No.</label>
                            <input type="text" placeholder="+63"
                                id="contact"
                                name="contact">
                        </div>

                        <div class="input-group">
                            <label>Email Address (Optional)</label>
                            <input type="email"
                                placeholder="example@gmail.com"
                                id="email"
                                name="email">
                        </div>
                    </div>
                </section>
                <section class="form-section">
                    <h4>Request Details</h4>

                    <div class="form-row">

                        <div class="input-group">
                            <label>Document to be Requested <span>*</span></label>
                            <!-- insert options -->
                            <select name="document_type_id" required>
                                <option value="">Select</option>
                                <option value="1">Medical Certificate</option>
                                <option value="2">Health Clearance</option>

                            </select>
                        </div>

                        <div class="input-group">
                            <label>Nature of Request <span>*</span></label>
                            <select name="nature_id" required>
                                <option value="">Select</option>
                                <option value="1">Personal</option>
                                <option value="2">Immediate Family</option>
                            </select>
                        </div>

                    </div>


                    <div class="form-row">

                        <div class="input-group copies-input">
                            <label>No. of Copies <span>*</span></label>
                            <input type="number" name="copies" min="1" value="1" required>
                        </div>
                    </div>
                </section>

                <section class="form-section">

                    <h4>Verification</h4>
                    <h5>Please upload a clear photo or scanned copy of a valid government-issued ID. Ensure that all information is legible and matches the
                        details you provided in this form.</h5>

                    <div class="verification-row">

                        <!-- front id -->
                        <div class="verification-item">
                            <p>Valid ID (Front)<span>*</span></p>

                            <label class="verification-box" for="personal-id-front">
                                <img src="../Assets/src/front-id-icon.png" alt="ID front">

                                <strong>Drag or click to upload file</strong>

                                <small>JPG or PNG Format</small>
                            </label>

                            <input required
                                type="file"
                                id="personal-id-front"
                                name="personal_id_front"
                                accept=".jpg,.jpeg,.png">
                        </div>

                        <!-- back id -->
                        <div class="verification-item">
                            <p>Valid ID (Front)<span>*</span></p>

                            <label class="verification-box" for="personal-id-back">
                                <img src="../Assets/src/back-id-icon.png" alt="ID front">

                                <strong>Drag or click to upload file</strong>

                                <small>JPG or PNG Format</small>
                            </label>

                            <input required
                                type="file"
                                id="personal-id-back"
                                name="personal_id_back"
                                accept=".jpg,.jpeg,.png">
                        </div>
                    </div>

                    <div id="immediate-family-row" class="verification-row hidden">

                        <!-- front id -->
                        <div class="verification-item">
                            <p>Valid ID (Front)<span>*</span></p>

                            <label class="verification-box" for="family-id-front">
                                <img src="../Assets/src/front-id-icon.png" alt="ID front">

                                <strong>Drag or click to upload file</strong>

                                <small>JPG or PNG Format</small>
                            </label>

                            <input required
                                type="file"
                                id="family-id-front"
                                name="family_id_front"
                                accept=".jpg,.jpeg,.png">
                        </div>

                        <!-- back id -->
                        <div class="verification-item">
                            <p>Valid ID (Front)<span>*</span></p>

                            <label class="verification-box" for="family-id-back">
                                <img src="../Assets/src/back-id-icon.png" alt="ID front">

                                <strong>Drag or click to upload file</strong>

                                <small>JPG or PNG Format</small>
                            </label>

                            <input required
                                type="file"
                                id="family-id-back"
                                name="family_id_back"
                                accept=".jpg,.jpeg,.png">
                        </div>
                    </div>
                    
                </section>

                <div class="form-submit">
                    <button type="submit" class="submit-btn" name="submit">Submit Request</button>
                </div>
            </div>
        </form>
    </main>
</body>
<script src="../Assets/js/documentReq.js"></script>
</html>