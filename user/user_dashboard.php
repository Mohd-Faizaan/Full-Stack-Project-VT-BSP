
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
    $stmt = $pdo->prepare("INSERT INTO user_applications (user_id, application_id, total_sections) VALUES (?, ?, 5)");
    $stmt->execute([$_SESSION['user_id'], $application_id]);
    
    // Reload application data
    $stmt = $pdo->prepare("SELECT * FROM user_applications WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $user_application = $stmt->fetch();
}
// At the top of the file, after getting $user_application
$current_section = isset($_GET['tab']) ? (int)$_GET['tab'] : $user_application['current_section'];
if ($current_section < 1 || $current_section > $total_sections) {
    $current_section = 1;
}

// Update the current section in the database if needed
if ($current_section != $user_application['current_section']) {
    $stmt = $pdo->prepare("UPDATE user_applications SET current_section = ? WHERE id = ?");
    $stmt->execute([$current_section, $user_application['id']]);
    $user_application['current_section'] = $current_section;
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

// Get available Mondays for training (next 15 Mondays excluding festivals and full slots)
function getAvailableMondays($pdo) {
    $mondays = [];
    $current_date = new DateTime();
    
    // Find next Monday
    if ($current_date->format('N') != 1) {
        $current_date->modify('next monday');
    }
    
    $count = 0;
    while ($count < 15) {
        $monday_str = $current_date->format('Y-m-d');
        
        // Check if this Monday is a festival
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM festivals WHERE festival_date = ?");
        $stmt->execute([$monday_str]);
        $is_festival = $stmt->fetchColumn() > 0;
        
        // Check if this Monday is marked as VT closed
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM date_master WHERE date_from <= ? AND date_to >= ? AND status = 'closed'");
        $stmt->execute([$monday_str, $monday_str]);
        $is_closed = $stmt->fetchColumn() > 0;
        
        // Check current applicant count for this date
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM form_sections fs 
            JOIN user_applications ua ON fs.application_id = ua.id 
            WHERE fs.section_number = 3 
            AND JSON_EXTRACT(fs.section_data, '$.training_start_date') = ?
            AND ua.status != 'cancelled'
        ");
        $stmt->execute([$monday_str]);
        $applicant_count = $stmt->fetchColumn();
        
        if (!$is_festival && !$is_closed) {
            $mondays[] = [
                'date' => $monday_str,
                'formatted' => $current_date->format('M j, Y'),
                'count' => $applicant_count,
                'available' => $applicant_count < 50
            ];
            $count++;
        }
        
        $current_date->modify('+7 days');
    }
    
    return $mondays;
}

$available_mondays = getAvailableMondays($pdo);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Industrial Training Application - BSP</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>
    <section class="dashboard">
        <div class="container">
            <div class="dashboard-header">
                <div class="header-content">
                    <div class="logo-section">
                        <img src="../images/bsp-logo.png" alt="BSP Logo" class="bsp-logo">
                        <div class="site-title">
                            <h1>Industrial Training Application</h1>
                            <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
                        </div>
                    </div>
                    <div class="auth-buttons">
                        <span class="welcome-text"><strong>Application ID:</strong> <?php echo htmlspecialchars($user_application['application_id']); ?></span>
                        <a href="../logout.php" class="btn-logout">Logout</a>
                    </div>
                </div>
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
                        <span><?php 
                            switch($i) {
                                case 1: echo 'Personal Info'; break;
                                case 2: echo 'Course Info'; break;
                                case 3: echo 'Training Details'; break;
                                case 4: echo 'Documents'; break;
                                case 5: echo 'Declaration'; break;
                            }
                        ?></span>
                    </div>
                    <?php if ($i < $total_sections): ?>
                        <div style="width: 50px; height: 2px; background: #ddd; margin: 0 10px;"></div>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>

            <!-- Tab Navigation -->
            <div class="tab-navigation">
                <?php for ($i = 1; $i <= $total_sections; $i++): ?>
                    <button class="tab-btn <?php echo $i == $current_section ? 'active' : ''; ?>" 
                            onclick="switchTab(<?php echo $i; ?>)" 
                            id="tab-<?php echo $i; ?>"
                            <?php echo $i > $current_section ? 'disabled' : ''; ?>>
                        Section <?php echo $i; ?>
                    </button>
                <?php endfor; ?>
            </div>

            <!-- Form Content -->
            <div class="content">
                <?php
                if ($user_application['status'] == 'submitted') {
                    echo '<div class="alert alert-success">
                        <h3>Application Submitted Successfully!</h3>
                        <p>Your application has been submitted Successfully. We Wish You Luck.</p>
                        <p><strong>Important:</strong> Good luck and good wishes.</p>
                    </div>';
                } else {
                    // Show all sections as tabs
                    for ($i = 1; $i <= $total_sections; $i++) {
                        echo '<div class="tab-content ' . ($i == $current_section ? 'active' : '') . '" id="section-' . $i . '">';
                        
                        $section_file = "section_{$i}_updated.php";
                        if (file_exists($section_file)) {
                            include $section_file;
                        } else {
                            echo '<div class="alert alert-error">Section file not found!</div>';
                        }
                        
                        echo '</div>';
                    }
                }
                ?>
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
        // Tab switching functionality
       function switchTab(sectionNumber) {
    // Update URL with the new tab parameter
    const url = new URL(window.location.href);
    url.searchParams.set('tab', sectionNumber);
    window.location.href = url.toString();
}
       
            // Remove active class from all tab buttons
            const tabButtons = document.querySelectorAll('.tab-btn');
            tabButtons.forEach(btn => btn.classList.remove('active'));
            
            // Show selected tab content
            document.getElementById('section-' + sectionNumber).classList.add('active');
            document.getElementById('tab-' + sectionNumber).classList.add('active');
        

        // Form validation functions
        function validateAadhaar(aadhaar) {
            // Remove spaces and check if exactly 12 digits
            const cleanAadhaar = aadhaar.replace(/\s/g, '');
            return /^\d{12}$/.test(cleanAadhaar);
        }

        function validateIndianMobile(mobile) {
            // Indian mobile number format: 10 digits starting with 6-9
            return /^[6-9]\d{10}$/.test(mobile);
        }

        function formatAadhaar(input) {
            let value = input.value.replace(/\s/g, '').replace(/\D/g, '');
            value = value.substring(0, 12);
            value = value.replace(/(\d{4})(\d{4})(\d{4})/, '$1 $2 $3');
            input.value = value;
        }

        // Auto uppercase for text inputs
        document.addEventListener('DOMContentLoaded', function() {
            const textInputs = document.querySelectorAll('input[type="text"]:not(.no-uppercase)');
            textInputs.forEach(input => {
                input.addEventListener('input', function() {
                    this.value = this.value.toUpperCase();
                });
            });

            // Real-time validation
            const aadhaarInput = document.getElementById('aadhaar_number');
            if (aadhaarInput) {
                aadhaarInput.addEventListener('input', function() {
                    formatAadhaar(this);
                    const isValid = validateAadhaar(this.value);
                    this.classList.toggle('input-error', !isValid && this.value.length > 0);
                    this.classList.toggle('input-success', isValid);
                });
            }

            const mobileInputs = document.querySelectorAll('input[name="mobile"], input[name="whatsapp_number"]');
            mobileInputs.forEach(input => {
                input.addEventListener('input', function() {
                    const isValid = validateIndianMobile(this.value);
                    this.classList.toggle('input-error', !isValid && this.value.length > 0);
                    this.classList.toggle('input-success', isValid);
                });
            });

            // Form submission validation
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const requiredInputs = form.querySelectorAll('input[required], select[required]');
                    let valid = true;
                    
                    requiredInputs.forEach(input => {
                        if (!input.value.trim()) {
                            valid = false;
                            input.classList.add('input-error');
                        } else {
                            input.classList.remove('input-error');
                            
                            // Additional validation for specific fields
                            if (input.name === 'aadhaar_number' && !validateAadhaar(input.value)) {
                                valid = false;
                                input.classList.add('input-error');
                            }
                            
                            if ((input.name === 'mobile' || input.name === 'whatsapp_number') && !validateIndianMobile(input.value)) {
                                valid = false;
                                input.classList.add('input-error');
                            }
                        }
                    });
                    
                    if (!valid) {
                        e.preventDefault();
                        alert('Please fill in all required fields correctly.');
                    }
                });
            });
        });

        // File upload handling
        function handleFileUpload(input, previewId) {
            const file = input.files[0];
            const preview = document.getElementById(previewId);
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `
                        <p><strong>Selected:</strong> ${file.name}</p>
                        <p><strong>Size:</strong> ${(file.size / 1024).toFixed(2)} KB</p>
                    `;
                };
                reader.readAsDataURL(file);
            }
        }

        // Training date selection handling
        function selectTrainingDate(date, element) {
            // Remove selection from all calendar items
            document.querySelectorAll('.calendar-item').forEach(item => {
                item.classList.remove('selected');
            });
            
            // Add selection to clicked item
            element.classList.add('selected');
            
            // Set hidden input value
            document.getElementById('selected_training_date').value = date;
        }
    </script>

    <style>
        .calendar-item.selected {
            border-color: #27ae60;
            background: #d4edda;
        }
        
        .calendar-item.disabled {
            background: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
        }
        
        .file-preview {
            margin-top: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
            font-size: 0.9rem;
        }
        
        .tab-btn:disabled {
            background: #e9ecef;
            color: #6c757d;
            cursor: not-allowed;
        }
    </style>
</body>
</html>