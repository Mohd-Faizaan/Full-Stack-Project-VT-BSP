<?php
// Function to get database connection (PHP 5.6 compatible)
function getDBConnection() {
    static $connection = null;
    
    if ($connection === null) {
        // Database configuration
        $host = 'localhost';
        $username = 'root';
        $password = '';
        $database = 'vt_training_system';
        
        $connection = new mysqli($host, $username, $password, $database);
        
        if ($connection->connect_error) {
            error_log("Database connection failed: " . $connection->connect_error);
            die("Database connection failed");
        }
        
        // Set charset for better compatibility with PHP 5.6
        $connection->set_charset("utf8");
    }
    
    return $connection;
}

// Function to safely escape strings (PHP 5.6 compatible)
function escapeString($input) {
    // Check if the input is empty or null
    if ($input === null || $input === '') {
        return '';
    }
    
    // Convert to string if it's not already a string
    $string = (string)$input;
    
    // Get database connection
    $conn = getDBConnection();
    if ($conn && !$conn->connect_error) {
        return $conn->real_escape_string($string);
    }
    
    // Fallback for PHP 5.6 compatibility
    return addslashes($string);
}

// Function to count admin quota applications for a specific date
function getQuotaCountForDateAdmin($mysqli_conn, $date) {
    // Use the passed connection or get a new one
    $conn = $mysqli_conn ? $mysqli_conn : getDBConnection();
    
    try {
        $escaped_date = $conn->real_escape_string($date);
        
        $query = "SELECT COUNT(*) as count FROM admin_quota WHERE training_start_date = '$escaped_date' AND status = 'approved'";
        $result = $conn->query($query);
        
        if ($result && $row = $result->fetch_assoc()) {
            return intval($row['count']);
        }
    } catch (Exception $e) {
        error_log("Database error in getQuotaCountForDateAdmin: " . $e->getMessage());
    }
    
    // Fallback to session data if database is not available
    if (isset($_SESSION['admin_quota_applications']) && is_array($_SESSION['admin_quota_applications'])) {
        $count = 0;
        foreach ($_SESSION['admin_quota_applications'] as $app) {
            if ($app['training_start_date'] == $date && $app['status'] == 'approved') {
                $count++;
            }
        }
        return $count;
    }
    
    return 0;
}

// Function to count management quota applications for a specific date (backward compatibility)
function getQuotaCountForDate($mysqli_conn, $date) {
    // Use the passed connection or get a new one
    $conn = $mysqli_conn ? $mysqli_conn : getDBConnection();
    
    try {
        $escaped_date = $conn->real_escape_string($date);
        
        $query = "SELECT COUNT(*) as count FROM management_quota WHERE training_start_date = '$escaped_date' AND status = 'approved'";
        $result = $conn->query($query);
        
        if ($result && $row = $result->fetch_assoc()) {
            return intval($row['count']);
        }
    } catch (Exception $e) {
        error_log("Database error in getQuotaCountForDate: " . $e->getMessage());
    }
    
    return 0;
}

// Function to get all active courses from database
function getCourses() {
    // First try to get from database
    try {
        $conn = getDBConnection();
        $courses = array();
        
        $query = "SELECT course_code, course_name FROM courses WHERE status = 'active' ORDER BY course_name";
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $courses[$row['course_code']] = $row['course_name'];
            }
            return $courses;
        }
    } catch (Exception $e) {
        error_log("Database error in getCourses: " . $e->getMessage());
    }
    
    // Fallback to default courses if database is empty or not available
    return array(
        'BTECH' => 'B.TECH',
        'BE' => 'B.E',
        'DIPLOMA' => 'DIPLOMA',
        'MTECH' => 'M.TECH',
        'MBA' => 'MBA',
        'BCA' => 'BCA',
        'MCA' => 'MCA',
        'BSC' => 'BSC',
        'MSC' => 'MSC',
        'Other' => 'Other'
    );
}

// Function to get courses as array for form dropdown
function getCoursesArray() {
    try {
        $conn = getDBConnection();
        $courses = array();
        
        $query = "SELECT course_code, course_name FROM courses WHERE status = 'active' ORDER BY course_name";
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $courses[] = array(
                    'code' => $row['course_code'],
                    'name' => $row['course_name']
                );
            }
            return $courses;
        }
    } catch (Exception $e) {
        error_log("Database error in getCoursesArray: " . $e->getMessage());
    }
    
    // Fallback to default courses
    return array(
        array('code' => 'BTECH', 'name' => 'B.TECH'),
        array('code' => 'BE', 'name' => 'B.E'),
        array('code' => 'DIPLOMA', 'name' => 'DIPLOMA'),
        array('code' => 'MTECH', 'name' => 'M.TECH'),
        array('code' => 'MBA', 'name' => 'MBA'),
        array('code' => 'BCA', 'name' => 'BCA'),
        array('code' => 'MCA', 'name' => 'MCA'),
        array('code' => 'BSC', 'name' => 'BSC'),
        array('code' => 'MSC', 'name' => 'MSC')
    );
}

// Function to generate unique application ID for admin quota
function generateApplicationIdAdmin() {
    try {
        $conn = getDBConnection();
        
        // Get current count for this year
        $currentYear = date('y');
        $query = "SELECT COUNT(*) as count FROM admin_quota WHERE application_id LIKE 'AQ{$currentYear}%'";
        $result = $conn->query($query);
        $count = 1;
        
        if ($result && $row = $result->fetch_assoc()) {
            $count = intval($row['count']) + 1;
        }
        
        return 'AQ' . $currentYear . str_pad($count, 4, '0', STR_PAD_LEFT);
    } catch (Exception $e) {
        error_log("Database error in generateApplicationIdAdmin: " . $e->getMessage());
        
        // Fallback: use session data
        $sessionCount = 0;
        if (isset($_SESSION['admin_quota_applications']) && is_array($_SESSION['admin_quota_applications'])) {
            $currentYear = date('y');
            foreach ($_SESSION['admin_quota_applications'] as $app) {
                if (strpos($app['application_id'], 'AQ' . $currentYear) === 0) {
                    $sessionCount++;
                }
            }
        }
        
        return 'AQ' . date('y') . str_pad($sessionCount + 1, 4, '0', STR_PAD_LEFT);
    }
}

// Function to generate unique application ID for management quota (backward compatibility)
function generateApplicationId() {
    try {
        $conn = getDBConnection();
        
        // Get current count for this year
        $currentYear = date('y');
        $query = "SELECT COUNT(*) as count FROM management_quota WHERE application_id LIKE 'MQ{$currentYear}%'";
        $result = $conn->query($query);
        $count = 1;
        
        if ($result && $row = $result->fetch_assoc()) {
            $count = intval($row['count']) + 1;
        }
        
        return 'MQ' . $currentYear . str_pad($count, 4, '0', STR_PAD_LEFT);
    } catch (Exception $e) {
        error_log("Database error in generateApplicationId: " . $e->getMessage());
        return 'MQ' . date('y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }
}

// Function to get admin quota applications grouped by date
function getQuotaApplicationsByDateAdmin($mysqli_conn = null) {
    $applications = array();
    
    // Use the passed connection or get a new one
    $conn = $mysqli_conn ? $mysqli_conn : getDBConnection();
    
    // First try database
    try {
        $query = "SELECT * FROM admin_quota WHERE status = 'approved' ORDER BY training_start_date DESC, created_at DESC";
        $result = $conn->query($query);
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $date = $row['training_start_date'];
                if (!isset($applications[$date])) {
                    $applications[$date] = array();
                }
                $applications[$date][] = $row;
            }
            return $applications;
        }
    } catch (Exception $e) {
        error_log("Database error in getQuotaApplicationsByDateAdmin: " . $e->getMessage());
    }
    
    // Fallback to session data
    if (isset($_SESSION['admin_quota_applications']) && is_array($_SESSION['admin_quota_applications'])) {
        foreach ($_SESSION['admin_quota_applications'] as $app) {
            if (isset($app['status']) && $app['status'] == 'approved') {
                $date = $app['training_start_date'];
                if (!isset($applications[$date])) {
                    $applications[$date] = array();
                }
                $applications[$date][] = $app;
            }
        }
        
        // Sort by date descending
        krsort($applications);
        
        // Sort each date's applications by creation time
        foreach ($applications as $date => $apps) {
            usort($applications[$date], function($a, $b) {
                $timeA = isset($a['created_at']) ? strtotime($a['created_at']) : 0;
                $timeB = isset($b['created_at']) ? strtotime($b['created_at']) : 0;
                return $timeB - $timeA;
            });
        }
    }
    
    return $applications;
}

// Function to get quota applications grouped by date (backward compatibility)
function getQuotaApplicationsByDate($mysqli_conn = null) {
    $applications = array();
    
    // Use the passed connection or get a new one
    $conn = $mysqli_conn ? $mysqli_conn : getDBConnection();
    
    // First try database
    try {
        $query = "SELECT * FROM management_quota WHERE status = 'approved' ORDER BY training_start_date DESC, created_at DESC";
        $result = $conn->query($query);
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $date = $row['training_start_date'];
                if (!isset($applications[$date])) {
                    $applications[$date] = array();
                }
                $applications[$date][] = $row;
            }
            return $applications;
        }
    } catch (Exception $e) {
        error_log("Database error in getQuotaApplicationsByDate: " . $e->getMessage());
    }
    
    return $applications;
}

// Function to handle file upload (PHP 5.6 compatible)
function handleFileUpload($file, $upload_dir, $prefix) {
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return false;
    }
    
    // Validate file
    $allowed_types = array('application/pdf', 'image/jpeg', 'image/jpg', 'image/png');
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($file['type'], $allowed_types)) {
        throw new Exception('Invalid file type. Only PDF, JPG, and PNG files are allowed.');
    }
    
    if ($file['size'] > $max_size) {
        throw new Exception('File size exceeds 5MB limit.');
    }
    
    // Create upload directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        if (!mkdir($upload_dir, 0777, true)) {
            throw new Exception('Failed to create upload directory.');
        }
    }
    
    // Generate unique filename
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = $prefix . '_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
    $filepath = $upload_dir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return $filename;
    } else {
        throw new Exception('Failed to upload file.');
    }
}

// Function to save admin quota application to database (PHP 5.6 compatible)
function saveAdminQuotaApplication($applicationData) {
    try {
        $conn = getDBConnection();
        
        // Prepare insert query manually for PHP 5.6 compatibility
        $fields = array(
            'application_id', 'full_name', 'father_guardian_name', 'date_of_birth', 'gender',
            'mobile', 'whatsapp_number', 'email', 'aadhaar_number', 'address', 'city', 'state', 'pincode',
            'course_name', 'branch', 'college_name', 'city_name', 'training_start_date', 'training_duration',
            'parents_working_bsp', 'bonafide_certificate', 'opd_front_page', 'status', 'created_at', 'created_by', 'admin_ip', 'notes'
        );
        
        // Escape all values
        $values = array();
        $values[] = "'" . $conn->real_escape_string($applicationData['application_id']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['full_name']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['father_guardian_name']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['date_of_birth']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['gender']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['mobile']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['whatsapp_number']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['email']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['aadhaar_number']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['address']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['city']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['state']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['pincode']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['course_name']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['branch']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['college_name']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['city_name']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['training_start_date']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['training_duration']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['parents_working_bsp']) . "'";
        
        $bonafide_cert = isset($applicationData['documents']['bonafide_certificate']) ? $applicationData['documents']['bonafide_certificate'] : null;
        $opd_front = isset($applicationData['documents']['opd_front_page']) ? $applicationData['documents']['opd_front_page'] : null;
        
        $values[] = $bonafide_cert ? "'" . $conn->real_escape_string($bonafide_cert) . "'" : 'NULL';
        $values[] = $opd_front ? "'" . $conn->real_escape_string($opd_front) . "'" : 'NULL';
        $values[] = "'" . $conn->real_escape_string($applicationData['status']) . "'";
        $values[] = "'" . $conn->real_escape_string($applicationData['created_at']) . "'";
        $values[] = isset($applicationData['created_by']) ? "'" . $conn->real_escape_string($applicationData['created_by']) . "'" : "'admin'";
        $values[] = isset($applicationData['admin_ip']) ? "'" . $conn->real_escape_string($applicationData['admin_ip']) . "'" : 'NULL';
        $values[] = isset($applicationData['notes']) ? "'" . $conn->real_escape_string($applicationData['notes']) . "'" : 'NULL';
        
        $sql = "INSERT INTO admin_quota (" . implode(',', $fields) . ") VALUES (" . implode(',', $values) . ")";
        
        $result = $conn->query($sql);
        
        if (!$result) {
            error_log("SQL Error: " . $conn->error);
            error_log("SQL Query: " . $sql);
        }
        
        return $result;
    } catch (Exception $e) {
        error_log("Database error in saveAdminQuotaApplication: " . $e->getMessage());
        return false;
    }
}

// Function to save quota application to database (backward compatibility)
function saveQuotaApplication($applicationData) {
    return saveAdminQuotaApplication($applicationData);
}

// Function to create admin quota applications table if it doesn't exist
function createAdminQuotaTable() {
    try {
        $conn = getDBConnection();
        
        $sql = "CREATE TABLE IF NOT EXISTS admin_quota (
            id INT AUTO_INCREMENT PRIMARY KEY,
            application_id VARCHAR(20) UNIQUE NOT NULL,
            full_name VARCHAR(255) NOT NULL,
            father_guardian_name VARCHAR(255) NOT NULL,
            date_of_birth DATE NOT NULL,
            gender ENUM('male', 'female', 'other') NOT NULL,
            mobile VARCHAR(10) NOT NULL,
            whatsapp_number VARCHAR(10) NOT NULL,
            email VARCHAR(255) NOT NULL,
            aadhaar_number VARCHAR(12) NOT NULL,
            address TEXT NOT NULL,
            city VARCHAR(100) NOT NULL,
            state VARCHAR(100) NOT NULL,
            pincode VARCHAR(6) NOT NULL,
            course_name VARCHAR(100) NOT NULL,
            branch VARCHAR(255) NOT NULL,
            college_name VARCHAR(255) NOT NULL,
            city_name VARCHAR(100) NOT NULL,
            training_start_date DATE NOT NULL,
            training_duration VARCHAR(50) NOT NULL,
            parents_working_bsp ENUM('yes', 'no') NOT NULL,
            bonafide_certificate VARCHAR(255),
            opd_front_page VARCHAR(255),
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_by VARCHAR(100) DEFAULT 'admin',
            admin_ip VARCHAR(45),
            notes TEXT,
            INDEX idx_training_date (training_start_date),
            INDEX idx_application_id (application_id),
            INDEX idx_status (status)
        )";
        
        return $conn->query($sql);
    } catch (Exception $e) {
        error_log("Error creating admin quota table: " . $e->getMessage());
        return false;
    }
}

// Function to create quota applications table if it doesn't exist (backward compatibility)
function createQuotaTable() {
    return createAdminQuotaTable();
}

// Initialize database tables
function initializeDatabase() {
    createAdminQuotaTable();
    // Don't create courses table here - it's handled in main admin file
}

// Session fallback functions for when database is not available
function saveToSessionAdmin($applicationData) {
    if (!isset($_SESSION['admin_quota_applications'])) {
        $_SESSION['admin_quota_applications'] = array();
    }
    
    $_SESSION['admin_quota_applications'][] = $applicationData;
    return true;
}

// Session fallback functions (backward compatibility)
function saveToSession($applicationData) {
    return saveToSessionAdmin($applicationData);
}

// Function to check if date is available (has less than 20 students) for admin quota
function isDateAvailableAdmin($date) {
    $count = getQuotaCountForDateAdmin(null, $date);
    return $count < 20;
}

// Function to check if date is available (backward compatibility)
function isDateAvailable($date) {
    return isDateAvailableAdmin($date);
}

// Function to format date for display
function formatDateForDisplay($date) {
    return date('M j, Y', strtotime($date));
}

// Function to validate mobile number (Indian format)
function validateMobileNumber($mobile) {
    return preg_match('/^[6-9][0-9]{9}$/', $mobile);
}

// Function to validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Function to validate Aadhaar number
function validateAadhaar($aadhaar) {
    $clean_aadhaar = preg_replace('/\s/', '', $aadhaar);
    return preg_match('/^[0-9]{12}$/', $clean_aadhaar);
}

// Function to validate PIN code
function validatePincode($pincode) {
    return preg_match('/^[0-9]{6}$/', $pincode);
}

// Function to calculate age from date of birth
function calculateAge($dob) {
    $birthDate = new DateTime($dob);
    $today = new DateTime();
    $age = $today->diff($birthDate)->y;
    return $age;
}

// Function to validate form data
function validateAdminQuotaForm($data) {
    $errors = array();
    
    // Required field validation
    $required_fields = array(
        'full_name' => 'Full Name',
        'father_guardian_name' => 'Father/Guardian Name',
        'date_of_birth' => 'Date of Birth',
        'gender' => 'Gender',
        'mobile' => 'Mobile Number',
        'whatsapp_number' => 'WhatsApp Number',
        'email' => 'Email Address',
        'aadhaar_number' => 'Aadhaar Number',
        'address' => 'Address',
        'city' => 'City',
        'state' => 'State',
        'pincode' => 'PIN Code',
        'course_name' => 'Course Name',
        'branch' => 'Branch',
        'college_name' => 'College Name',
        'city_name' => 'College City',
        'training_start_date' => 'Training Start Date',
        'training_duration' => 'Training Duration',
        'parents_working_bsp' => 'BSP Working Status'
    );
    
    foreach ($required_fields as $field => $label) {
        if (empty($data[$field])) {
            $errors[] = $label . ' is required.';
        }
    }
    
    // Email validation
    if (!empty($data['email']) && !validateEmail($data['email'])) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    // Mobile number validation
    if (!empty($data['mobile']) && !validateMobileNumber($data['mobile'])) {
        $errors[] = 'Mobile number must be 10 digits starting with 6, 7, 8, or 9.';
    }
    
    if (!empty($data['whatsapp_number']) && !validateMobileNumber($data['whatsapp_number'])) {
        $errors[] = 'WhatsApp number must be 10 digits starting with 6, 7, 8, or 9.';
    }
    
    // Aadhaar validation
    if (!empty($data['aadhaar_number']) && !validateAadhaar($data['aadhaar_number'])) {
        $errors[] = 'Aadhaar number must be exactly 12 digits.';
    }
    
    // PIN code validation
    if (!empty($data['pincode']) && !validatePincode($data['pincode'])) {
        $errors[] = 'PIN code must be exactly 6 digits.';
    }
    
    // Age validation (minimum 16 years)
    if (!empty($data['date_of_birth'])) {
        $age = calculateAge($data['date_of_birth']);
        if ($age < 16) {
            $errors[] = 'Student must be at least 16 years old.';
        }
    }
    
    // Date availability validation
    if (!empty($data['training_start_date'])) {
        if (!isDateAvailableAdmin($data['training_start_date'])) {
            $errors[] = 'Selected training date is full. Please choose another date.';
        }
    }
    
    return $errors;
}

// Function to clean and format input data
function cleanAdminQuotaData($data) {
    $cleaned = array();
    
    // String fields that should be uppercase
    $uppercase_fields = array('full_name', 'father_guardian_name', 'address', 'city', 'state', 'branch', 'college_name', 'city_name');
    
    foreach ($data as $key => $value) {
        if (is_string($value)) {
            $value = trim($value);
            
            if (in_array($key, $uppercase_fields)) {
                $value = strtoupper($value);
            }
            
            if ($key === 'email') {
                $value = strtolower($value);
            }
            
            if ($key === 'aadhaar_number') {
                $value = preg_replace('/\s/', '', $value);
            }
        }
        
        $cleaned[$key] = $value;
    }
    
    return $cleaned;
}

// Function to create upload directory structure
function createUploadDirectory($application_id) {
    $base_dir = 'uploads/admin_quota/';
    $app_dir = $base_dir . $application_id . '/';
    
    if (!is_dir($base_dir)) {
        mkdir($base_dir, 0777, true);
    }
    
    if (!is_dir($app_dir)) {
        mkdir($app_dir, 0777, true);
    }
    
    return $app_dir;
}

// Function to log admin quota activities
function logAdminQuotaActivity($action, $application_id = '', $details = '') {
    $log_entry = date('Y-m-d H:i:s') . " - Admin Quota: $action";
    
    if (!empty($application_id)) {
        $log_entry .= " - ID: $application_id";
    }
    
    if (!empty($details)) {
        $log_entry .= " - $details";
    }
    
    $log_entry .= " - IP: " . $_SERVER['REMOTE_ADDR'];
    
    error_log($log_entry);
}

// Function to get admin quota statistics
function getAdminQuotaStats() {
    try {
        $conn = getDBConnection();
        
        $stats = array(
            'total_applications' => 0,
            'approved_applications' => 0,
            'pending_applications' => 0,
            'rejected_applications' => 0,
            'this_month' => 0,
            'this_week' => 0
        );
        
        // Total applications
        $result = $conn->query("SELECT COUNT(*) as count FROM admin_quota");
        if ($result && $row = $result->fetch_assoc()) {
            $stats['total_applications'] = intval($row['count']);
        }
        
        // Approved applications
        $result = $conn->query("SELECT COUNT(*) as count FROM admin_quota WHERE status = 'approved'");
        if ($result && $row = $result->fetch_assoc()) {
            $stats['approved_applications'] = intval($row['count']);
        }
        
        // Pending applications
        $result = $conn->query("SELECT COUNT(*) as count FROM admin_quota WHERE status = 'pending'");
        if ($result && $row = $result->fetch_assoc()) {
            $stats['pending_applications'] = intval($row['count']);
        }
        
        // Rejected applications
        $result = $conn->query("SELECT COUNT(*) as count FROM admin_quota WHERE status = 'rejected'");
        if ($result && $row = $result->fetch_assoc()) {
            $stats['rejected_applications'] = intval($row['count']);
        }
        
        // This month
        $result = $conn->query("SELECT COUNT(*) as count FROM admin_quota WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())");
        if ($result && $row = $result->fetch_assoc()) {
            $stats['this_month'] = intval($row['count']);
        }
        
        // This week
        $result = $conn->query("SELECT COUNT(*) as count FROM admin_quota WHERE YEARWEEK(created_at) = YEARWEEK(NOW())");
        if ($result && $row = $result->fetch_assoc()) {
            $stats['this_week'] = intval($row['count']);
        }
        
        return $stats;
        
    } catch (Exception $e) {
        error_log("Error getting admin quota stats: " . $e->getMessage());
        return array(
            'total_applications' => 0,
            'approved_applications' => 0,
            'pending_applications' => 0,
            'rejected_applications' => 0,
            'this_month' => 0,
            'this_week' => 0
        );
    }
}

// Auto-initialize database when this file is included
initializeDatabase();
?>
