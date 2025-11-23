<?php
require_once '../config.php';
require_once 'functions.php';


/**
 * =================================================================
 * CONSOLIDATED FUNCTIONS FILE
 * =================================================================
 * This file contains all necessary functions for both Admin Quota
 * and Management Quota operations, as well as general utilities.
 *
 * It combines the contents of functions.php and functions1.php,
 * removing duplicates and clarifying function names.
 * =================================================================
 */

// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Core Functions (from original functions.php) ---

/**
 * Establishes and returns a single database connection (Singleton pattern).
 * This is the primary connection function for the entire application.
 * @return mysqli The database connection object.
 * @throws Exception If connection fails.
 */


/**
 * Gets the count of approved students for a specific date in the admin_quota table.
 * @param string $date The date to check in 'Y-m-d' format.
 * @return int The number of students.
 */


/**
 * Fetches active courses from the database.
 * @return array An array of course names.
 */


/**
 * Generates a unique application ID for the admin quota.
 * @return string The unique application ID.
 */


/**
 * Handles the secure upload of a file.
 * @param array $file The $_FILES['input_name'] array.
 * @param string $upload_dir The destination directory.
 * @param string $field_name A descriptive name for the file type (e.g., 'bonafide_certificate').
 * @return string The new, unique filename.
 * @throws Exception If upload fails or validation fails.
 */

/**
 * Gets all approved admin quota applications, grouped by date.
 * @return array Applications grouped by date.
 */



// --- Unique Functions from functions1.php (Management Quota & Utilities) ---

/**
 * Gets the count of approved students for a specific date in the management_quota table.
 * @param string $date The date to check in 'Y-m-d' format.
 * @return int The number of students.
 */

/**
 * Generates a unique application ID for the management quota.
 * @return string The unique application ID.
 */
//
/**
 * Saves a management quota application to the database.
 * @param array $data The application data.
 * @return bool True on success, false on failure.
 */


/**
 * Validates a 10-digit Indian mobile number.
 * @param string $mobile
 * @return bool
 */


/**
 * Validates an email address.
 * @param string $email
 * @return bool
 */

/**
 * Validates a 12-digit Aadhaar number.
 * @param string $aadhaar
 * @return bool
 */


/**
 * Validates a 6-digit PIN code.
 * @param string $pincode
 * @return bool
 */


/**
 * Calculates age from a date of birth.
 * @param string $dob Date of birth in 'Y-m-d' format.
 * @return int Age in years.
 */


/**
 * Formats a date string for display.
 * @param string $date The date string.
 * @param string $format The desired output format.
 * @return string The formatted date.
 */

/**
 * Logs a message to the server's error log.
 * @param string $message The message to log.
 * @param string $type The log level (e.g., INFO, ERROR).
 */


/**
 * Sanitizes user input to prevent XSS.
 * @param mixed $data The data to sanitize.
 * @return mixed The sanitized data.
 */


/**
 * Initializes the system by creating necessary tables if they don't exist.
 */


// Automatically initialize the system when this file is included
initializeSystem();





// Check if user is logged in and not admin
if (!isLoggedIn() || isAdmin()) {
    redirectTo('../index.php');
}

// Check if user has an active application
$stmt = $pdo->prepare("SELECT * FROM user_applications WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$_SESSION['user_id']]);
$user_application = $stmt->fetch();

// If no application exists, create one
if (!$user_application) {
    $application_id = generateApplicationId();
    $stmt = $pdo->prepare("INSERT INTO user_applications (user_id, application_id) VALUES (?, ?)");
    $stmt->execute([$_SESSION['user_id'], $application_id]);
    
    // Reload application data
    $stmt = $pdo->prepare("SELECT * FROM user_applications WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $user_application = $stmt->fetch();
}

// Get form sections data
$stmt = $pdo->prepare("SELECT * FROM form_sections WHERE application_id = ? ORDER BY section_number");
$stmt->execute([$user_application['id']]);
$form_sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Create sections array for easy access
$sections_data = [];
foreach ($form_sections as $section) {
    $sections_data[$section['section_number']] = $section;
}

$current_section = $user_application['current_section'];
$total_sections = $user_application['total_sections'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - VT Training System</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>
    <section class="dashboard">
        <div class="container">
            <div class="dashboard-header">
                <h1>User Dashboard</h1>
                <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
                <p><strong>Application ID:</strong> <?php echo htmlspecialchars($user_application['application_id']); ?></p>
                <a href="../logout.php" class="logout-btn">Logout</a>
                <div style="clear: both;"></div>
            </div>

            <!-- Progress Tracker -->
            <div class="progress-tracker">
                <?php for ($i = 1; $i <= $total_sections; $i++): ?>
                    <div class="progress-step">
                        <div class="step-number <?php 
                            if ($i < $current_section) echo 'completed';
                            elseif ($i == $current_section) echo 'current';
                        ?>">
                            <?php echo $i; ?>
                        </div>
                        <span>Section <?php echo $i; ?></span>
                    </div>
                    <?php if ($i < $total_sections): ?>
                        <div style="width: 50px; height: 2px; background: #ddd; margin: 0 10px;"></div>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>

            <!-- Form Content -->
            <div class="content">
                <?php
                // Only show submitted message if ALL sections are completed
if ($current_section > $total_sections) {
    echo '<div class="alert alert-success">
        <h3>Application Submitted Successfully!</h3>
        <p>Your application has been submitted and is under review.</p>
    </div>';
} else {
    // Show current section
    echo '<div class="tab-content active" id="section-' . $current_section . '">';
    
    $section_file = "section_" . $current_section . ".php";
    if (file_exists($section_file)) {
        include $section_file;
    } else {
        echo '<div class="alert alert-error">Section file not found!</div>';
    }
    
    echo '</div>';
}
                ?>
            </div>
        </div>
    </section>

    <script>
        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const requiredInputs = form.querySelectorAll('input[required], select[required]');
                    let valid = true;
                    
                    requiredInputs.forEach(input => {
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
            }
        });
        function switchTab(sectionNumber) {
    // Update URL with the new tab parameter
    const url = new URL(window.location.href);
    url.searchParams.set('tab', sectionNumber);
    
    // Hide all tab contents
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    
    // Remove active class from all tab buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Show selected tab content and mark button as active
    document.getElementById('section-' + sectionNumber).classList.add('active');
    document.getElementById('tab-' + sectionNumber).classList.add('active');
    
    // Update URL without full page reload
    history.pushState({}, '', url.toString());
    
    // Scroll to top of the form
    window.scrollTo(0, 0);
}
    </script>
</body>
</html>