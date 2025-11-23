<?php
/**
 * FORM SUBMISSION HANDLER EXAMPLE
 * ================================
 * This shows how to use the functions.php to save form data
 * to the user_info table when the form is completed
 */

require_once 'functions.php';

// Start session
session_start();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    try {
        // Get PDO connection
        $pdo = getPDOConnection();
        
        // Example 1: Save form data directly to user_info table
        // (Use this if you're not using the multi-section approach)
        if (isset($_POST['direct_submit'])) {
            saveFormDataDirectly($pdo, $_POST);
        }
        
        // Example 2: Save via sections (if using the section-based approach)
        if (isset($_POST['section_submit']) && isset($_POST['application_id'])) {
            $application_id = intval($_POST['application_id']);
            $success = saveToUserInfoTable($pdo, $application_id);
            
            if ($success) {
                echo json_encode(['success' => true, 'message' => 'Application submitted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to submit application']);
            }
        }
        
    } catch (Exception $e) {
        logActivity("Form submission error: " . $e->getMessage(), 'ERROR');
        echo json_encode(['success' => false, 'message' => 'System error occurred']);
    }
    
    exit;
}

/**
 * Save form data directly to user_info table
 * Use this function if you're submitting all form data at once
 */
function saveFormDataDirectly($pdo, $formData) {
    try {
        // Generate unique application ID
        $application_id = 'USR' . date('Ymd') . sprintf('%04d', rand(1000, 9999));
        
        // Sanitize input data
        $data = [
            'application_id' => $application_id,
            'user_email' => sanitizeInput($formData['email']),
            'full_name' => sanitizeInput($formData['full_name']),
            'father_guardian_name' => sanitizeInput($formData['father_guardian_name']),
            'date_of_birth' => sanitizeInput($formData['date_of_birth']),
            'gender' => sanitizeInput($formData['gender']),
            'mobile' => sanitizeInput($formData['mobile']),
            'whatsapp_number' => sanitizeInput($formData['whatsapp_number'] ?? ''),
            'email' => sanitizeInput($formData['email']),
            'aadhaar_number' => sanitizeInput($formData['aadhaar_number']),
            'address' => sanitizeInput($formData['address']),
            'city' => sanitizeInput($formData['city']),
            'state' => sanitizeInput($formData['state']),
            'pincode' => sanitizeInput($formData['pincode']),
            'course_name' => sanitizeInput($formData['course_name']),
            'branch' => sanitizeInput($formData['branch'] ?? ''),
            'college_name' => sanitizeInput($formData['college_name']),
            'city_name' => sanitizeInput($formData['city_name']),
            'training_start_date' => sanitizeInput($formData['training_start_date']),
            'training_duration' => sanitizeInput($formData['training_duration']),
            'parents_working_bsp' => sanitizeInput($formData['parents_working_bsp'] ?? 'no'),
            'submission_ip' => $_SERVER['REMOTE_ADDR'],
            'submission_time' => date('Y-m-d H:i:s')
        ];
        
        // Validate required fields
        $required_fields = [
            'full_name', 'father_guardian_name', 'date_of_birth', 'gender',
            'mobile', 'email', 'aadhaar_number', 'address', 'city', 'state',
            'pincode', 'course_name', 'college_name', 'city_name',
            'training_start_date', 'training_duration'
        ];
        
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                throw new Exception("Required field '$field' is missing");
            }
        }
        
        // Validate specific formats
        if (!validateMobile($data['mobile'])) {
            throw new Exception("Invalid mobile number format");
        }
        
        if (!validateEmail($data['email'])) {
            throw new Exception("Invalid email format");
        }
        
        if (!validateAadhaar($data['aadhaar_number'])) {
            throw new Exception("Invalid Aadhaar number format");
        }
        
        if (!validatePincode($data['pincode'])) {
            throw new Exception("Invalid pincode format");
        }
        
        // Handle file uploads if present
        if (isset($_FILES['bonafide_certificate']) && $_FILES['bonafide_certificate']['error'] === UPLOAD_ERR_OK) {
            $data['bonafide_certificate'] = handleFileUpload(
                $_FILES['bonafide_certificate'], 
                'uploads/certificates', 
                'bonafide_certificate'
            );
        }
        
        if (isset($_FILES['opd_front_page']) && $_FILES['opd_front_page']['error'] === UPLOAD_ERR_OK) {
            $data['opd_front_page'] = handleFileUpload(
                $_FILES['opd_front_page'], 
                'uploads/opd', 
                'opd_front_page'
            );
        }
        
        // Insert into database
        $sql = "INSERT INTO user_info (
            application_id, user_email, full_name, father_guardian_name, date_of_birth, gender,
            mobile, whatsapp_number, email, aadhaar_number, address, city, state, pincode,
            course_name, branch, college_name, city_name, training_start_date, training_duration,
            parents_working_bsp, bonafide_certificate, opd_front_page, submission_ip, 
            submission_time, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $data['application_id'],
            $data['user_email'],
            $data['full_name'],
            $data['father_guardian_name'],
            $data['date_of_birth'],
            $data['gender'],
            $data['mobile'],
            $data['whatsapp_number'],
            $data['email'],
            $data['aadhaar_number'],
            $data['address'],
            $data['city'],
            $data['state'],
            $data['pincode'],
            $data['course_name'],
            $data['branch'],
            $data['college_name'],
            $data['city_name'],
            $data['training_start_date'],
            $data['training_duration'],
            $data['parents_working_bsp'],
            $data['bonafide_certificate'] ?? null,
            $data['opd_front_page'] ?? null,
            $data['submission_ip'],
            $data['submission_time']
        ]);
        
        if ($result) {
            logActivity("User application saved successfully: " . $application_id, 'SUCCESS');
            
            // You can redirect or show success message
            $_SESSION['success_message'] = "Application submitted successfully! Your Application ID is: " . $application_id;
            
            // Optional: Send email notification
            // sendApplicationConfirmationEmail($data['email'], $application_id);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Application submitted successfully',
                'application_id' => $application_id
            ]);
        } else {
            throw new Exception("Failed to save application data");
        }
        
    } catch (Exception $e) {
        logActivity("Error saving form data: " . $e->getMessage(), 'ERROR');
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Get user application data for display/editing
 */
function getUserApplication($application_id) {
    try {
        $pdo = getPDOConnection();
        $stmt = $pdo->prepare("SELECT * FROM user_info WHERE application_id = ?");
        $stmt->execute([$application_id]);
        return $stmt->fetch();
    } catch (Exception $e) {
        logActivity("Error fetching user application: " . $e->getMessage(), 'ERROR');
        return null;
    }
}

/**
 * Update application status
 */
function updateApplicationStatus($application_id, $status, $admin_notes = '', $approved_by = '') {
    try {
        $pdo = getPDOConnection();
        
        $sql = "UPDATE user_info SET 
                status = ?, 
                admin_notes = ?, 
                approved_by = ?,
                approval_date = CASE WHEN ? = 'approved' THEN NOW() ELSE NULL END,
                updated_at = NOW() 
                WHERE application_id = ?";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([$status, $admin_notes, $approved_by, $status, $application_id]);
        
        if ($result) {
            logActivity("Application status updated: $application_id -> $status", 'SUCCESS');
            return true;
        }
        
        return false;
        
    } catch (Exception $e) {
        logActivity("Error updating application status: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Training Application Form</title>
    <style>
        .form-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            font-family: Arial, sans-serif;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .form-row {
            display: flex;
            gap: 15px;
        }
        .form-row .form-group {
            flex: 1;
        }
        .submit-btn {
            background: #007bff;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        .submit-btn:hover {
            background: #0056b3;
        }
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h1>Training Application Form</h1>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="success-message">
                <?php 
                echo $_SESSION['success_message'];
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>
        
        <form id="applicationForm" method="POST" enctype="multipart/form-data">
            <!-- Personal Information -->
            <h2>Personal Information</h2>
            <div class="form-row">
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" required>
                </div>
                <div class="form-group">
                    <label for="father_guardian_name">Father/Guardian Name *</label>
                    <input type="text" id="father_guardian_name" name="father_guardian_name" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="date_of_birth">Date of Birth *</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" required>
                </div>
                <div class="form-group">
                    <label for="gender">Gender *</label>
                    <select id="gender" name="gender" required>
                        <option value="">Select Gender</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="mobile">Mobile Number *</label>
                    <input type="tel" id="mobile" name="mobile" pattern="[6-9][0-9]{9}" required>
                </div>
                <div class="form-group">
                    <label for="whatsapp_number">WhatsApp Number</label>
                    <input type="tel" id="whatsapp_number" name="whatsapp_number" pattern="[6-9][0-9]{9}">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="aadhaar_number">Aadhaar Number *</label>
                    <input type="text" id="aadhaar_number" name="aadhaar_number" pattern="[0-9]{12}" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="address">Address *</label>
                <textarea id="address" name="address" rows="3" required></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="city">City *</label>
                    <input type="text" id="city" name="city" required>
                </div>
                <div class="form-group">
                    <label for="state">State *</label>
                    <input type="text" id="state" name="state" required>
                </div>
                <div class="form-group">
                    <label for="pincode">Pincode *</label>
                    <input type="text" id="pincode" name="pincode" pattern="[0-9]{6}" required>
                </div>
            </div>
            
            <!-- Course Information -->
            <h2>Course Information</h2>
            <div class="form-row">
                <div class="form-group">
                    <label for="course_name">Course Name *</label>
                    <input type="text" id="course_name" name="course_name" required>
                </div>
                <div class="form-group">
                    <label for="branch">Branch</label>
                    <input type="text" id="branch" name="branch">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="college_name">College Name *</label>
                    <input type="text" id="college_name" name="college_name" required>
                </div>
                <div class="form-group">
                    <label for="city_name">College City *</label>
                    <input type="text" id="city_name" name="city_name" required>
                </div>
            </div>
            
            <!-- Training Details -->
            <h2>Training Details</h2>
            <div class="form-row">
                <div class="form-group">
                    <label for="training_start_date">Training Start Date *</label>
                    <input type="date" id="training_start_date" name="training_start_date" required>
                </div>
                <div class="form-group">
                    <label for="training_duration">Training Duration *</label>
                    <select id="training_duration" name="training_duration" required>
                        <option value="">Select Duration</option>
                        <option value="1 month">1 Month</option>
                        <option value="2 months">2 Months</option>
                        <option value="3 months">3 Months</option>
                        <option value="6 months">6 Months</option>
                    </select>
                </div>
            </div>
            
            <!-- Additional Information -->
            <h2>Additional Information</h2>
            <div class="form-group">
                <label>Do any of your parents work at BSP?</label>
                <input type="radio" id="parents_bsp_yes" name="parents_working_bsp" value="yes">
                <label for="parents_bsp_yes">Yes</label>
                <input type="radio" id="parents_bsp_no" name="parents_working_bsp" value="no" checked>
                <label for="parents_bsp_no">No</label>
            </div>
            
            <!-- Document Upload -->
            <h2>Document Upload</h2>
            <div class="form-row">
                <div class="form-group">
                    <label for="bonafide_certificate">Bonafide Certificate</label>
                    <input type="file" id="bonafide_certificate" name="bonafide_certificate" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <div class="form-group">
                    <label for="opd_front_page">OPD Front Page</label>
                    <input type="file" id="opd_front_page" name="opd_front_page" accept=".pdf,.jpg,.jpeg,.png">
                </div>
            </div>
            
            <input type="hidden" name="direct_submit" value="1">
            <button type="submit" class="submit-btn">Submit Application</button>
        </form>
    </div>
    
    <script>
        document.getElementById('applicationForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Application submitted successfully! Your Application ID is: ' + data.application_id);
                    this.reset();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while submitting the form.');
            });
        });
    </script>
</body>
</html>