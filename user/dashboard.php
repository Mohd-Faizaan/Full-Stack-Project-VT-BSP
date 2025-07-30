<?php
require_once '../config.php';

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
                if ($user_application['status'] == 'submitted') {
                    echo '<div class="alert alert-success">
                        <h3>Application Submitted Successfully!</h3>
                        <p>Your application has been submitted and is under review. You will be notified of the status update.</p>
                    </div>';
                } else {
                    // Include the current section form
                    $section_file = "section_{$current_section}.php";
                    if (file_exists($section_file)) {
                        include $section_file;
                    } else {
                        echo '<div class="alert alert-error">Section file not found!</div>';
                    }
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
    </script>
</body>
</html>