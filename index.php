<?php
require_once 'config.php';

// Handle login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        
        if ($user['role'] === 'admin') {
            redirectTo('admin/dashboard.php');
        } else {
            redirectTo('user/dashboard.php');
        }
    } else {
        $login_error = "Invalid username or password!";
    }
}

// Handle registration
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $username = sanitize($_POST['reg_username']);
    $email = sanitize($_POST['reg_email']);
    $password = password_hash($_POST['reg_password'], PASSWORD_DEFAULT);
    
    // Check if username or email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    
    if ($stmt->fetch()) {
        $register_error = "Username or email already exists!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        if ($stmt->execute([$username, $email, $password])) {
            $register_success = "Registration successful! Please login.";
        } else {
            $register_error = "Registration failed! Please try again.";
        }
    }
}

// Check if user is already logged in
$user_role = null;
if (isLoggedIn()) {
    $user_role = isAdmin() ? 'admin' : 'user';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vocational Training - SAIL -Bhilai Steel Plant</title>
    <link rel="stylesheet" href="styles.css">

     <style>
/* ===== Section Background ===== */
/* ===== Background Section ===== */
/* ===== Banner Section Animation ===== */
/* ===== Banner Section Animation (Background Only) ===== */
.banner {
    position: relative;
    background: #001f3f; /* dark blue */
    overflow: hidden;
    z-index: 0; /* Lines stay behind everything */
}

/* Glowing animated lines */
.banner .glow-line {
    position: absolute;
    width: 2px;
    height: 250%;
    background: linear-gradient(180deg, rgba(0, 255, 255, 0.9), transparent);
    box-shadow: 0 0 20px rgba(0, 255, 255, 0.9);
    filter: blur(1px);
    animation: moveLines 4s linear infinite;
    z-index: 0; /* stays at the back */
}

/* Position two lines: one left, one right */
.banner .glow-line.left {
    left: 10%;
    bottom: -50%;
    transform: rotate(-45deg);
}

.banner .glow-line.right {
    right: 10%;
    bottom: -50%;
    transform: rotate(45deg);
}

/* Line animation upward */
@keyframes moveLines {
    0% { transform: translateY(0) rotate(-45deg); opacity: 0.6; }
    100% { transform: translateY(-100%) rotate(-45deg); opacity: 1; }
}

/* Keep content above lines */
.banner .banner-placeholder {
    position: relative;
    z-index: 2;
}

/* ===== Hover Effect for Info Cards ===== */
.info-card {
    position: relative;
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
    transition: border 0.3s ease, box-shadow 0.3s ease;
    border: 2px solid transparent; /* Invisible border initially */
    z-index: 1;
}

/* Hover effect with glowing animated border */
.info-card:hover {
    border: 2px solid rgba(255, 123, 0, 0.7);
    box-shadow: 0 0 15px rgba(255, 123, 0, 0.7);
    animation: glowPulse 1.5s infinite alternate;
}

@keyframes glowPulse {
    from {
        box-shadow: 0 0 10px  rgba(255, 123, 0, 0.7);
    }
    to {
        box-shadow: 0 0 25px rgba(26, 255, 0, 1);
    }
}
/*   button */
/* ===== Base Button Styles ===== */
.btn-login, .btn-register {
    padding: 10px 20px;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
    transition: border 0.3s ease, box-shadow 0.3s ease, transform 0.2s ease;
}

/* Login Button - Cyan Glow */
.btn-login:hover {
    border: 2px solid #00ffff;
    box-shadow: 0 0 15px rgba(0, 255, 255, 0.7);
    transform: scale(1.05);
}

/* Register Button - Orange Glow */
.btn-register:hover {
    border: 2px solid #ff9800;
    box-shadow: 0 0 15px rgba(255, 152, 0, 0.7);
    transform: scale(1.05);
}
.btn-login:hover, 
.btn-register:hover {
    animation: glowPulse 1.5s infinite alternate;
}

@keyframes glowPulse {
    from {
        box-shadow: 0 0 10px rgba(22, 246, 2, 1);
    }
    to {
        box-shadow: 0 0 25px rgba(255, 208, 0, 1);
    }
}

/* ===== Marquee Slider for Training Moments ===== */

/* Center the Training Moments Title */
.gallery-title {
    text-align: center;
    font-size: 28px;
    font-weight: bold;
    color: #222;
    margin-bottom: 20px;
    position: relative;
    z-index: 1;
}

.gallery-title span {
    color: #ff9800;
    font-size: 30px;
    margin: 0 5px;
}

.marquee {
    overflow: hidden;
    position: relative;
    width: 100%;
    background: #f9f9f9;
    padding: 20px 0;
    border-radius: 15px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

.marquee-content {
    display: flex;
    width: calc(200% + 20px);
    animation: scroll 20s linear infinite;
}

.marquee-content img {
    width: 220px;
    height: 150px;
    margin: 0 10px;
    object-fit: cover;
    border-radius: 12px;
    transition: transform 0.3s ease;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.marquee-content img:hover {
    transform: scale(1.05);
}

@keyframes scroll {
    0% { transform: translateX(0); }
    100% { transform: translateX(-50%); }
}

.apply-btn {
    display: inline-block;
    background: #007bff;
    color: #fff;
    padding: 12px 25px;
    font-size: 18px;
    font-weight: bold;
    border: 2px solid transparent;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.3s ease;
}

.apply-btn:hover {
    border: 2px solid #00ffff;
    box-shadow: 0 0 20px rgba(0, 255, 255, 0.8);
    animation: glowPulse 1.5s infinite alternate;
}

@keyframes glowPulse {
    from {
        box-shadow: 0 0 10px rgba(0, 255, 255, 0.5);
    }
    to {
        box-shadow: 0 0 25px rgba(0, 255, 255, 1);
    }
}

.footer-flex {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    flex-wrap: wrap;
}

.contact-info {
    flex: 1;
    min-width: 250px;
}

.map-container {
    flex: 1;
    min-width: 300px;
    max-width: 400px;
    cursor: pointer;
}

.map-container iframe {
    width: 100%;
    height: 200px;
    border: none;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    transition: transform 0.3s ease;
}

.map-container iframe:hover {
    transform: scale(1.02);
}




    </style>
</head>
<body>
    <!-- Header with BSP Logo and Login -->
    <header class="site-header">
        <div class="container">
            <div class="header-content">
                <div class="logo-section">
                    <img src="images/left logo.jpg" alt="BSP Logo" class="bsp-logo">
                    <div class="site-title">
                        <h1>STEEL AUTHORITY OF INDIA LIMITED</h1>
                        <p style="font-size: 25px;">BHILAI STEEL PLANT</p>
                    </div>
                </div>
                <div class="auth-buttons">
                    <?php if (!isLoggedIn()): ?>
                        <button onclick="showLoginModal()" class="btn btn-login">Login</button>
                        <button onclick="showRegisterModal()" class="btn btn-register">Register</button>
                    <?php else: ?>
                        <span class="welcome-text">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        <a href="logout.php" class="btn btn-logout">Logout</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Banner Section -->
    <section class="banner">
        <div class="glow-line left"></div>
<div class="glow-line right"></div>

        <div class="container">
            <div class="banner-placeholder">
                <img src="images/banner.jpg" >
                <!-- Placeholder for BSP Banner -->
                <div class="banner-content">
                    <h2>Industrial Training Program</h2>
                    <p>Building Technical Excellence Through Practical Experience</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Announcements Section -->
    <section class="announcements">
        <div class="container">
            <h2>ABOUT INDUSTRIAL TRAINING FORM</h2>
            <div class="announcement-placeholder">
               <div class="announcement-placeholder">
                <div class="announcement-placeholder">
    <p style="color:Black;"><strong>PRE-REQUISITES FOR APPLICATION PROCESS</strong></p>

    <p style="color: Black;">Before filling the online application, students should carefully note the following:</p>

    <p style="text-align: left; color:Black">• A Gmail login ID will be required.<br>
    • Wherever asked in the application, mention the <strong>complete Gmail ID</strong>.<br>
    • All information in the application must be filled in <strong>CAPITAL LETTERS</strong>.<br>
    • The application process requires uploading a <strong>"Request Letter"</strong> from your college/institute in the specified format.<br>
    • For wards of BSP employees: Upload a <strong>scanned copy of the applicant’s Medical OPD Book (cover page only, in PDF format)</strong>.<br>
    • Please note that no accommodation will be provided to trainees.</p>

    <p style="color:Black;"><strong>Important Notes:</strong><br>
    <p style="text-align: left; color:Black;" >->Applications without the required "Request Letter" will not be considered.<br></p>
    <p style="text-align: left; color:Black;">->BSP wards who do not upload the cover page of their OPD book will not be considered in the BSP ward category.</p>

    <p style="text-align: left; color:Black;">->Please read the <strong>Instructions for Industrial Training at Bhilai Steel Plant</strong> carefully before proceeding. Moving forward implies that you have read and agreed to all terms and conditions mentioned in the instructions.</p>

    <p style="text-align: left; color:Black;">->Ensure that the required documents are uploaded in the <strong>prescribed formats only</strong>. Failure to comply may result in your application being <strong>cancelled</strong>.</p>

    <p style="text-align: left; color:Black;">->Industrial Training will be allotted based on the availability of slots. Confirmation emails will be sent to applicants whose applications are accepted.<br></p>
    <p style="text-align: left; color:Black;">->The decision of the <strong>Management of Bhilai Steel Plant</strong> shall be final and binding.</p>
</div>

</div>

                
            </div>
        </div>
    </section>

    <!-- VT Information Section -->
    <section class="vt-info">
        <div class="container">
            <h2>About Industrial Training at BHILAI STEEL PLANT</h2>
            
            <div class="info-grid">
                <div class="info-card">
                    <h3>Industry Exposure</h3>
                    <p>Get hands-on experience with world-class steel manufacturing processes and modern industrial equipment.</p>
                </div>
                
                <div class="info-card">
                    <h3>Expert Mentorship</h3>
                    <p>Learn from experienced professionals and technical experts in the steel industry.</p>
                </div>
                
                <div class="info-card">
                    <h3>Practical Learning</h3>
                    <p>Apply theoretical knowledge in real industrial environments with state-of-the-art technology.</p>
                </div>
                
               
            </div>

            <div class="apply-section">
                <button onclick="handleApplyNow()" class="apply-btn" id="applyBtn">
                    Apply for Industrial Training
                </button>
                <?php if (!isLoggedIn()): ?>
                    <p class="apply-note">Please register and login to submit your application</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

<section class="image-gallery">
  <div class="container">
    <h2 class="gallery-title">
      <span>⚡</span> Training Moments <span>⚡</span>
    </h2>
    <div class="marquee">
      <div class="marquee-content">
        <img src="images/gallery1.jpg" alt="Training Image 1">
        <img src="images/gallery2.jpg" alt="Training Image 2">
        <img src="images/gallery3.jpg" alt="Training Image 3">
        <img src="images/gallery4.jpg" alt="Training Image 4">
        <img src="images/gallery5.jpg" alt="Training Image 5">
        <!-- Duplicate for smooth infinite scrolling -->
        <img src="images/gallery1.jpg" alt="Training Image 1">
        <img src="images/gallery2.jpg" alt="Training Image 2">
        <img src="images/gallery3.jpg" alt="Training Image 3">
        <img src="images/gallery4.jpg" alt="Training Image 4">
        <img src="images/gallery5.jpg" alt="Training Image 5">
      </div>
    </div>
  </div>
</section>



    <!-- Footer -->
<footer class="site-footer">
    <div class="container footer-flex">
        <!-- Left Side - Contact Info -->
        <div class="contact-info">
            <h3>Industrial Training Section</h3>
            <p>Room No. 03, Ground Floor<br>
            Human Resources Development Department<br>
            HRD Centre, Bhilai Steel Plant</p>
            <p><strong>URL:</strong> 
                <a href="https://vtbhilaisteelplant.business.site" target="_blank">
                    https://vtbhilaisteelplant.business.site
                </a>
            </p>
            <p><strong>E-Mail:</strong> 
                <a href="mailto:vtbhilaisteelplant@gmail.com">vtbhilaisteelplant@gmail.com</a>
            </p>
            <p><strong>Phone:</strong> 0788-2860513<br>
            <small>(Time for Phone Calls: 03:00 to 04:30 PM Only)</small></p>
        </div>

        <!-- Right Side - Google Map -->
        <div class="map-container" onclick="openGoogleMaps()">
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d59529.16629355216!2d81.3529881996885!3d21.16938905242738!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3a2923859d252d0d%3A0xdb884ec68e8b85f9!2sBhilai%20Steel%20Plant%2C%20Bhilai%2C%20Chhattisgarh!5e0!3m2!1sen!2sin!4v1755757932541!5m2!1sen!2sin" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
         
        </div>
    </div>
</footer>


    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('loginModal')">&times;</span>
            <h3>Login</h3>
            <?php if (isset($login_error)): ?>
                <div class="alert alert-error"><?php echo $login_error; ?></div>
            <?php endif; ?>
            
            <form method="POST" id="loginForm">
                <div class="form-group">
                    <label for="username">Username/Email:</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" name="login" class="btn btn-primary">Login</button>
            </form>
            <p class="modal-switch">New user? <a href="#" onclick="switchToRegister()">Register first</a></p>
        </div>
    </div>

    <!-- Register Modal -->
    <div id="registerModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('registerModal')">&times;</span>
            <h3>Register</h3>
            <?php if (isset($register_error)): ?>
                <div class="alert alert-error"><?php echo $register_error; ?></div>
            <?php endif; ?>
            <?php if (isset($register_success)): ?>
                <div class="alert alert-success"><?php echo $register_success; ?></div>
            <?php endif; ?>
            
            <form method="POST" id="registerForm">
                <div class="form-group">
                    <label for="reg_username">Username:</label>
                    <input type="text" id="reg_username" name="reg_username" required>
                </div>
                <div class="form-group">
                    <label for="reg_email">Email:</label>
                    <input type="email" id="reg_email" name="reg_email" required>
                </div>
                <div class="form-group">
                    <label for="reg_password">Password:</label>
                    <input type="password" id="reg_password" name="reg_password" required>
                </div>
                <button type="submit" name="register" class="btn btn-primary">Register</button>
            </form>
            <p class="modal-switch">Already have an account? <a href="#" onclick="switchToLogin()">Login here</a></p>
        </div>
    </div>

    <script>
        // Modal functionality
        function showLoginModal() {
            document.getElementById('loginModal').style.display = 'block';
        }

        function showRegisterModal() {
            document.getElementById('registerModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function switchToRegister() {
            closeModal('loginModal');
            showRegisterModal();
        }

        function switchToLogin() {
            closeModal('registerModal');
            showLoginModal();
        }

        // Apply Now button functionality - FIXED
        function handleApplyNow() {
            <?php if (!isLoggedIn()): ?>
                alert('Please register and login first to apply for industrial training.');
                showRegisterModal();
            <?php elseif ($user_role === 'admin'): ?>
                window.location.href = 'admin/dashboard.php';
            <?php else: ?>
                window.location.href = 'user/dashboard.php';
            <?php endif; ?>
        }

        // Google Maps function - FIXED
        function openGoogleMaps() {
            window.open('https://maps.app.goo.gl/PS2UqsTE1zck9nkK6', '_blank');
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            var loginModal = document.getElementById('loginModal');
            var registerModal = document.getElementById('registerModal');
            if (event.target == loginModal) {
                loginModal.style.display = 'none';
            }
            if (event.target == registerModal) {
                registerModal.style.display = 'none';
            }
        }

        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const inputs = form.querySelectorAll('input[required]');
                    let valid = true;
                    
                    inputs.forEach(input => {
                        if (!input.value.trim()) {
                            valid = false;
                            input.style.borderColor = '#dc3545';
                        } else {
                            input.style.borderColor = '#ddd';
                        }
                    });
                    
                    if (!valid) {
                        e.preventDefault();
                        alert('Please fill in all required fields.');
                    }
                });
            });

            // Show modals if there are errors or success messages
            <?php if (isset($login_error)): ?>
                showLoginModal();
            <?php endif; ?>

            <?php if (isset($register_error) || isset($register_success)): ?>
                showRegisterModal();
            <?php endif; ?>
        });

        // Slideshow functionality (if slides exist)
        const slides = document.querySelectorAll('.slide');
        if (slides.length > 0) {
            let index = 0;

            function showSlide() {
                slides.forEach((slide, i) => {
                    slide.classList.remove('active');
                    if (i === index) slide.classList.add('active');
                });
                index = (index + 1) % slides.length;
            }

            // Show first slide immediately
            showSlide();

            // Change slide every 1.5 seconds
            setInterval(showSlide, 1500);
        }
    </script>
</body>
</html>