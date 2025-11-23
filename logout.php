<?php
require_once 'config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirectTo('index.php');
}

// Store user details for goodbye message
$username = $_SESSION['username'];
$user_role = $_SESSION['role'];

// Destroy session
session_destroy();

// Clear session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logout - Bhilai Steel Plant VT System</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <!-- Header with BSP Logo -->
    <header class="site-header">
        <div class="container">
            <div class="header-content">
                <div class="logo-section">
                    <img src="images/left logo.jpg" alt="BSP Logo" class="bsp-logo">
                    <div class="site-title">
                        <h1>Bhilai Steel Plant</h1>
                        <p>Vocational Training Portal</p>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Logout Section -->
    <section class="logout-section">
        <div class="container">
            <div class="logout-container">
                <div class="logout-card">
                    <div class="logout-icon">
                        <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16,17 21,12 16,7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                    </div>
                    
                    <h2>Successfully Logged Out</h2>
                    
                    <div class="goodbye-message">
                        <p>Thank you, <strong><?php echo htmlspecialchars($username); ?></strong>!</p>
                        <?php if ($user_role === 'admin'): ?>
                            <p>You have been safely logged out from the Admin Panel.</p>
                        <?php else: ?>
                            <p>You have been safely logged out from your training application.</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="logout-actions">
                        <a href="index.php" class="btn btn-primary">
                            Return to Home Page
                        </a>
                        
                        <?php if ($user_role === 'admin'): ?>
                            <a href="admin/dashboard.php" class="btn btn-secondary">
                                Login Again (Admin)
                            </a>
                        <?php else: ?>
                            <a href="user/dashboard.php" class="btn btn-secondary">
                                Login Again
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <div class="security-note">
                        <p><small>
                            <strong>Security Tip:</strong> For your safety, please close all browser windows if you're using a shared computer.
                        </small></p>
                    </div>
                </div>
                
                <!-- Additional Information -->
                <div class="logout-info">
                    <div class="info-card">
                        <h3>Application Status</h3>
                        <p>Your application data is safely stored. You can login anytime to continue or review your application.</p>
                    </div>
                    
                    <div class="info-card">
                        <h3>Need Help?</h3>
                        <p>If you face any issues with your application, contact us during office hours.For any details see the information which is in the bottom on the main page.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-content">
                <div class="contact-info">
                    <h3>Industrial Training Section</h3>
                    <p>Room No. 03, Ground Floor<br>
                    Human Resources Development Department<br>
                    HRD Centre, Bhilai Steel Plant</p>
                    <p><strong>URL:</strong> <a href="https://vtbhilaisteelplant.business.site" target="_blank">https://vtbhilaisteelplant.business.site</a></p>
                    <p><strong>E-Mail:</strong> <a href="mailto:vtbhilaisteelplant@gmail.com">vtbhilaisteelplant@gmail.com</a></p>
                    <p><strong>Phone:</strong> 0788-2860513<br>
                    <small>(Time for Phone Calls: 03:00 to 04:30 PM Only)</small></p>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Auto-redirect to home page after 30 seconds
        let countdown = 30;
        const countdownElement = document.createElement('p');
        countdownElement.style.color = '#7f8c8d';
        countdownElement.style.fontSize = '0.9rem';
        countdownElement.style.marginTop = '20px';
        document.querySelector('.logout-actions').appendChild(countdownElement);
        
        function updateCountdown() {
            countdownElement.textContent = `Redirecting to home page in ${countdown} seconds...`;
            countdown--;
            
            if (countdown < 0) {
                window.location.href = 'index.php';
            }
        }
        
        updateCountdown();
        const countdownInterval = setInterval(updateCountdown, 1000);
        
        // Clear countdown if user interacts with the page
        document.addEventListener('click', function() {
            clearInterval(countdownInterval);
            countdownElement.textContent = 'Auto-redirect cancelled.';
        });
        
        // Clear browser history for security
        if (window.history && window.history.pushState) {
            window.history.replaceState(null, null, 'logout.php');
        }
        
        // Prevent back button after logout
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
        
        // Clear any stored form data
        if (typeof(Storage) !== "undefined") {
            sessionStorage.clear();
            // Only clear application-specific localStorage items
            const keysToRemove = [];
            for (let i = 0; i < localStorage.length; i++) {
                const key = localStorage.key(i);
                if (key && (key.startsWith('bsp_') || key.startsWith('vt_'))) {
                    keysToRemove.push(key);
                }
            }
            keysToRemove.forEach(key => localStorage.removeItem(key));
        }
    </script>

    <style>
        .logout-section {
            min-height: 70vh;
            display: flex;
            align-items: center;
            padding: 40px 0;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }
        
        .logout-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .logout-card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logout-icon {
            margin-bottom: 20px;
        }
        
        .logout-card h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 2rem;
        }
        
        .goodbye-message {
            margin-bottom: 30px;
            color: #7f8c8d;
        }
        
        .goodbye-message p {
            margin-bottom: 10px;
            font-size: 1.1rem;
        }
        
        .logout-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        
        .logout-actions .btn {
            min-width: 180px;
        }
        
        .security-note {
            padding: 15px;
            background: #fff3cd;
            border-left: 4px solid #f39c12;
            border-radius: 5px;
            margin-top: 20px;
        }
        
        .logout-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .logout-info .info-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .logout-info .info-card h3 {
            color: #2c3e50;
            margin-bottom: 15px;
        }
        
        .logout-info .info-card p {
            color: #7f8c8d;
            line-height: 1.6;
        }
        
        @media (max-width: 768px) {
            .logout-card {
                padding: 30px 20px;
            }
            
            .logout-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .logout-actions .btn {
                width: 100%;
                max-width: 300px;
            }
            
            .logout-info {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>