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
if (isLoggedIn()) {
    if (isAdmin()) {
        redirectTo('admin/dashboard.php');
    } else {
        redirectTo('user/dashboard.php');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VT Training System - BSP</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <!-- Header with BSP Logo and Login -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <img src="assets/bsp-logo.png" alt="BSP Logo" class="bsp-logo">
                    <span class="system-title">VT Training System</span>
                </div>
                <div class="auth-buttons">
                    <a href="#login-section" class="btn-header">Login</a>
                    <a href="#register-section" class="btn-header btn-outline">Register</a>
                </div>
            </div>
        </div>
    </header>

    <!-- BSP Banner Placeholder -->
    <section class="bsp-banner">
        <div class="container">
            <div class="banner-placeholder">
                <p>BSP Banner Placeholder - To be updated with official BSP banner content</p>
            </div>
        </div>
    </section>

    <!-- Banner Section -->
    <section class="banner">
        <div class="container">
            <h1>Vocational Training System</h1>
            <p>Empowering skills for a better tomorrow</p>
        </div>
    </section>

    <!-- Announcements Section -->
    <section class="announcements">
        <div class="container">
            <h2>Latest Announcements</h2>
            <div class="announcement-placeholder">
                <p>Announcement space reserved for future updates and notifications</p>
            </div>
        </div>
    </section>

    <!-- VT Information Section -->
    <section class="vt-info">
        <div class="container">
            <h2>About Vocational Training</h2>
            
            <div class="info-grid">
                <div class="info-card">
                    <h3>Skill Development</h3>
                    <p>Learn industry-relevant skills that enhance your employability and career prospects in various sectors.</p>
                </div>
                
                <div class="info-card">
                    <h3>Practical Training</h3>
                    <p>Hands-on experience with real-world projects and modern tools used in the industry.</p>
                </div>
                
                <div class="info-card">
                    <h3>Certification</h3>
                    <p>Receive recognized certificates upon successful completion of your chosen vocational training program.</p>
                </div>
                
                <div class="info-card">
                    <h3>Career Support</h3>
                    <p>Get guidance and support for job placement and career advancement opportunities.</p>
                </div>
            </div>

            <div class="apply-section">
                <a href="#" class="apply-btn disabled" onclick="alert('Please login or register to apply for vocational training.')">
                    Apply Now
                </a>
                <p style="margin-top: 15px; color: #666;">
                    <small>Please login or register to submit your application</small>
                </p>
            </div>
        </div>
    </section>

    <!-- Authentication Section -->
    <section class="auth-section">
        <div class="container">
            <div class="auth-container">
                <!-- Login Form -->
                <div class="auth-form">
                    <h3>Login</h3>
                    <?php if (isset($login_error)): ?>
                        <div class="alert alert-error"><?php echo $login_error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label for="username">Username/Email:</label>
                            <input type="text" id="username" name="username" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Password:</label>
                            <input type="password" id="password" name="password" required>
                        </div>
                        <button type="submit" name="login" class="btn">Login</button>
                    </form>
                </div>

                <!-- Registration Form -->
                <div class="auth-form">
                    <h3>Register</h3>
                    <?php if (isset($register_error)): ?>
                        <div class="alert alert-error"><?php echo $register_error; ?></div>
                    <?php endif; ?>
                    <?php if (isset($register_success)): ?>
                        <div class="alert alert-success"><?php echo $register_success; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST">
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
                        <button type="submit" name="register" class="btn">Register</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <script>
        // Simple form validation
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
        });
    </script>
</body>
</html>