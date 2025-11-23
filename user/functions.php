<?php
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
function getDatabaseConnection() {
    static $mysqli = null;
    if ($mysqli === null) {
        $host = "localhost";
        $username = "root";
        $password = "";
        $database = "vt_training_system";

        $mysqli = new mysqli($host, $username, $password, $database);
        if ($mysqli->connect_errno) {
            error_log("Failed to connect to MySQL: " . $mysqli->connect_error);
            throw new Exception("Database connection failed. Please check server configuration.");
        }
        $mysqli->set_charset("utf8");
    }
    return $mysqli;
}

/**
 * Gets the count of approved students for a specific date in the admin_quota table.
 * @param string $date The date to check in 'Y-m-d' format.
 * @return int The number of students.
 */
function getQuotaCountForDateAdmin($date) {
    try {
        $mysqli = getDatabaseConnection();
        $stmt = $mysqli->prepare("SELECT COUNT(*) FROM admin_quota WHERE training_start_date = ? AND status = 'approved'");
        $stmt->bind_param("s", $date);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
        return (int)$count;
    } catch (Exception $e) {
        error_log("Error in getQuotaCountForDateAdmin: " . $e->getMessage());
        return 0;
    }
}

/**
 * Fetches active courses from the database.
 * @return array An array of course names.
 */
function getCourses() {
    try {
        $mysqli = getDatabaseConnection();
        $courses = [];
        $result = $mysqli->query("SELECT course_name FROM courses WHERE status = 'active' ORDER BY course_name ASC");
        while ($row = $result->fetch_assoc()) {
            $courses[] = $row['course_name'];
        }
        return $courses;
    } catch (Exception $e) {
        error_log("Error fetching courses: " . $e->getMessage());
        // Fallback courses if DB fails
        return ['B.Tech', 'M.Tech', 'Diploma', 'B.Sc', 'M.Sc', 'BCA', 'MCA', 'MBA'];
    }
}

/**
 * Generates a unique application ID for the admin quota.
 * @return string The unique application ID.
 */
function generateApplicationIdAdmin() {
    // Format: AQ<Year><Month><Day><4-digit-random-number>
    return 'AQ' . date('Ymd') . sprintf('%04d', rand(1000, 9999));
}

/**
 * Handles the secure upload of a file.
 * @param array $file The $_FILES['input_name'] array.
 * @param string $upload_dir The destination directory.
 * @param string $field_name A descriptive name for the file type (e.g., 'bonafide_certificate').
 * @return string The new, unique filename.
 * @throws Exception If upload fails or validation fails.
 */
function handleFileUpload($file, $upload_dir, $field_name) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("File upload error for $field_name. Please try again.");
    }

    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            throw new Exception("Failed to create required upload directory.");
        }
    }
    
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_types = ['pdf', 'jpg', 'jpeg', 'png'];
    
    if (!in_array($file_ext, $allowed_types)) {
        throw new Exception("$field_name must be a PDF, JPG, or PNG file.");
    }
    
    if ($file['size'] > 5 * 1024 * 1024) { // 5MB limit
        throw new Exception("$field_name file size must be less than 5MB.");
    }
    
    $filename = $field_name . '_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
    $filepath = $upload_dir . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        throw new Exception("Failed to save the uploaded file: $field_name.");
    }
    
    return $filename;
}

/**
 * Gets all approved admin quota applications, grouped by date.
 * @return array Applications grouped by date.
 */
function getQuotaApplicationsByDateAdmin() {
    $applications = [];
    try {
        $mysqli = getDatabaseConnection();
        $query = "SELECT application_id, full_name, course_name, branch, created_at, training_start_date 
                  FROM admin_quota 
                  WHERE status = 'approved' 
                  ORDER BY training_start_date DESC, created_at DESC";
        $result = $mysqli->query($query);

        while ($row = $result->fetch_assoc()) {
            $date = $row['training_start_date'];
            if (!isset($applications[$date])) {
                $applications[$date] = [];
            }
            $applications[$date][] = $row;
        }
    } catch (Exception $e) {
        error_log("Error in getQuotaApplicationsByDateAdmin: " . $e->getMessage());
    }
    return $applications;
}


// --- Unique Functions from functions1.php (Management Quota & Utilities) ---

/**
 * Gets the count of approved students for a specific date in the management_quota table.
 * @param string $date The date to check in 'Y-m-d' format.
 * @return int The number of students.
 */
function getQuotaCountForDateManagement($date) {
    try {
        $mysqli = getDatabaseConnection();
        $stmt = $mysqli->prepare("SELECT COUNT(*) FROM management_quota WHERE training_start_date = ? AND status = 'approved'");
        $stmt->bind_param("s", $date);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
        return (int)$count;
    } catch (Exception $e) {
        error_log("Error in getQuotaCountForDateManagement: " . $e->getMessage());
        return 0;
    }
}

/**
 * Generates a unique application ID for the management quota.
 * @return string The unique application ID.
 */
function generateApplicationId() {
    return 'MQ' . date('Ymd') . sprintf('%04d', rand(1000, 9999));
}

/**
 * Saves a management quota application to the database.
 * @param array $data The application data.
 * @return bool True on success, false on failure.
 */
function saveManagementQuotaApplication($data) {
    try {
        $mysqli = getDatabaseConnection();
        
        $sql = "INSERT INTO management_quota (
            application_id, full_name, father_guardian_name, date_of_birth, gender,
            mobile, whatsapp_number, email, aadhaar_number, address, city, state, pincode,
            course_name, branch, college_name, city_name, training_start_date, training_duration,
            parents_working_bsp, bonafide_certificate, opd_front_page, status, created_by, admin_ip, notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $mysqli->prepare($sql);
        
        $stmt->bind_param(
            "ssssssssssssssssssssssssss",
            $data['application_id'], $data['full_name'], $data['father_guardian_name'], 
            $data['date_of_birth'], $data['gender'], $data['mobile'], $data['whatsapp_number'],
            $data['email'], $data['aadhaar_number'], $data['address'], $data['city'], 
            $data['state'], $data['pincode'], $data['course_name'], $data['branch'],
            $data['college_name'], $data['city_name'], $data['training_start_date'],
            $data['training_duration'], $data['parents_working_bsp'], 
            $data['documents']['bonafide_certificate'] ?? null,
            $data['documents']['opd_front_page'] ?? null,
            $data['status'] ?? 'approved',
            $data['created_by'] ?? 'admin',
            $data['admin_ip'] ?? $_SERVER['REMOTE_ADDR'],
            $data['notes'] ?? 'Management quota student'
        );
        
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    } catch (Exception $e) {
        error_log("Database save error for Management Quota: " . $e->getMessage());
        return false;
    }
}

/**
 * Validates a 10-digit Indian mobile number.
 * @param string $mobile
 * @return bool
 */
function validateMobile($mobile) {
    return preg_match('/^[6-9][0-9]{9}$/', $mobile);
}

/**
 * Validates an email address.
 * @param string $email
 * @return bool
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validates a 12-digit Aadhaar number.
 * @param string $aadhaar
 * @return bool
 */
function validateAadhaar($aadhaar) {
    $aadhaar = preg_replace('/\s/', '', $aadhaar);
    return preg_match('/^[0-9]{12}$/', $aadhaar);
}

/**
 * Validates a 6-digit PIN code.
 * @param string $pincode
 * @return bool
 */
function validatePincode($pincode) {
    return preg_match('/^[0-9]{6}$/', $pincode);
}

/**
 * Calculates age from a date of birth.
 * @param string $dob Date of birth in 'Y-m-d' format.
 * @return int Age in years.
 */
function calculateAge($dob) {
    try {
        $birthDate = new DateTime($dob);
        $today = new DateTime();
        return $today->diff($birthDate)->y;
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Formats a date string for display.
 * @param string $date The date string.
 * @param string $format The desired output format.
 * @return string The formatted date.
 */
function formatDate($date, $format = 'M j, Y') {
    return date($format, strtotime($date));
}

/**
 * Logs a message to the server's error log.
 * @param string $message The message to log.
 * @param string $type The log level (e.g., INFO, ERROR).
 */
function logActivity($message, $type = 'INFO') {
    error_log("[$type] " . $message);
}

/**
 * Sanitizes user input to prevent XSS.
 * @param mixed $data The data to sanitize.
 * @return mixed The sanitized data.
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Initializes the system by creating necessary tables if they don't exist.
 */
function initializeSystem() {
    try {
        $mysqli = getDatabaseConnection();
        
        // SQL to create the management_quota table
        $create_management_table_sql = "
        CREATE TABLE IF NOT EXISTS management_quota (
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
            branch VARCHAR(100) NOT NULL,
            college_name VARCHAR(255) NOT NULL,
            city_name VARCHAR(100) NOT NULL,
            training_start_date DATE NOT NULL,
            training_duration VARCHAR(50) NOT NULL,
            parents_working_bsp ENUM('yes', 'no') NOT NULL,
            bonafide_certificate VARCHAR(255),
            opd_front_page VARCHAR(255),
            status ENUM('approved', 'pending', 'rejected') DEFAULT 'approved',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_by VARCHAR(100) DEFAULT 'admin',
            admin_ip VARCHAR(45),
            notes TEXT
        )";
        
        if (!$mysqli->query($create_management_table_sql)) {
            throw new Exception("Failed to create management_quota table: " . $mysqli->error);
        }

        logActivity("System initialized successfully: Checked for management_quota table.");

    } catch (Exception $e) {
        logActivity("System initialization error: " . $e->getMessage(), 'ERROR');
    }
}

// Add these functions to your functions.php file

/**
 * Get PDO connection - add this if not already exists
 */
function getPDOConnection() {
    static $pdo = null;
    if ($pdo === null) {
        $host = "localhost";
        $username = "root";
        $password = "";
        $database = "vt_training_system";
        
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8", $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    return $pdo;
}

/**
 * Insert user form data into user_info table
 * @param string $application_id The application ID
 * @param array $sections_data Array of section data
 * @param int $user_id The user ID from session
 * @return bool True on success, false on failure
 */
function insertUserInfoData($application_id, $sections_data, $user_id) {
    try {
        $pdo = getPDOConnection();
        
        // Check if record already exists
        $check_stmt = $pdo->prepare("SELECT id FROM user_info WHERE application_id = ?");
        $check_stmt->execute([$application_id]);
        if ($check_stmt->fetch()) {
            // Record already exists, skip insertion
            return true;
        }
        
        // Extract data from different sections
        $section1 = isset($sections_data[1]) ? json_decode($sections_data[1]['section_data'], true) : [];
        $section2 = isset($sections_data[2]) ? json_decode($sections_data[2]['section_data'], true) : [];
        $section3 = isset($sections_data[3]) ? json_decode($sections_data[3]['section_data'], true) : [];
        $section4 = isset($sections_data[4]) ? json_decode($sections_data[4]['section_data'], true) : [];
        
        // Prepare the insert query based on your table structure
        $sql = "INSERT INTO user_info (
            application_id, user_email, full_name, father_guardian_name, 
            date_of_birth, gender, mobile, whatsapp_number, email, 
            aadhaar_number, address, city, state, pincode, course_name, 
            branch, college_name, city_name, training_start_date, 
            training_duration, parents_working_bsp, bonafide_certificate, 
            opd_front_page, submission_ip, submission_time, status
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'pending'
        )";
        
        $stmt = $pdo->prepare($sql);
        
        // Execute with data from sections
        $result = $stmt->execute([
            $application_id,
            $section1['user_email'] ?? '',
            $section1['full_name'] ?? '',
            $section1['father_guardian_name'] ?? '',
            $section1['date_of_birth'] ?? '',
            $section1['gender'] ?? '',
            $section1['mobile'] ?? '',
            $section1['whatsapp_number'] ?? '',
            $section1['email'] ?? '',
            $section1['aadhaar_number'] ?? '',
            $section1['address'] ?? '',
            $section1['city'] ?? '',
            $section1['state'] ?? '',
            $section1['pincode'] ?? '',
            $section2['course_name'] ?? '',
            $section2['branch'] ?? '',
            $section2['college_name'] ?? '',
            $section2['city_name'] ?? '',
            $section3['training_start_date'] ?? '',
            $section3['training_duration'] ?? '',
            $section4['parents_working_bsp'] ?? 'no',
            $section4['documents_uploaded']['bonafide_certificate'] ?? null,
            $section4['documents_uploaded']['opd_front_page'] ?? null,
            $_SERVER['REMOTE_ADDR']
        ]);
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Error inserting user info: " . $e->getMessage());
        return false;
    }
}

// Automatically initialize the system when this file is included
initializeSystem();
?>
