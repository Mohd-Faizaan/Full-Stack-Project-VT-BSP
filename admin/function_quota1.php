<?php
// Function to get database connection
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
            // For development, you might want to show error. In production, hide it.
            die("Database connection failed");
        }
        
        // Set charset for better compatibility with PHP 5.6
        $connection->set_charset("utf8");
    }
    
    return $connection;
}

// Function to safely escape strings
function escapeString($input) {
    // Debug: Check what type of input we're getting
    if (is_object($input)) {
        error_log("escapeString received object: " . get_class($input));
        return '';
    }
    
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

// Function to count quota applications for a specific date
function getQuotaCountForDate($date) {
    // First try to get from database
    try {
        $conn = getDBConnection();
        $escaped_date = escapeString($date);
        
        $query = "SELECT COUNT(*) as count FROM management_quota WHERE training_start_date = '$escaped_date'";
        $result = $conn->query($query);
        
        if ($result && $row = $result->fetch_assoc()) {
            return intval($row['count']);
        }
    } catch (Exception $e) {
        error_log("Database error in getQuotaCountForDate: " . $e->getMessage());
    }
    
    // Fallback to session data if database is not available
    if (isset($_SESSION['quota_applications']) && is_array($_SESSION['quota_applications'])) {
        $count = 0;
        foreach ($_SESSION['quota_applications'] as $app) {
            if ($app['training_start_date'] == $date) {
                $count++;
            }
        }
        return $count;
    }
    
    return 0;
}

// Function to get all active courses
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
        'BE' => 'BE (Bachelor of Engineering)',
        'BTech' => 'B.Tech (Bachelor of Technology)',
        'Diploma' => 'Diploma in Engineering',
        'MTech' => 'M.Tech (Master of Technology)',
        'MCA' => 'MCA (Master of Computer Applications)',
        'BCA' => 'BCA (Bachelor of Computer Applications)',
        'BSc' => 'BSc (Bachelor of Science)',
        'MSc' => 'MSc (Master of Science)',
        'MBA' => 'MBA (Master of Business Administration)',
        'Other' => 'Other'
    );
}

// Function to generate unique application ID
function generateApplicationId() {
    try {
        $conn = getDBConnection();
        
        // Get current count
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
        
        // Fallback: use session data
        $sessionCount = 0;
        if (isset($_SESSION['quota_applications']) && is_array($_SESSION['quota_applications'])) {
            $currentYear = date('y');
            foreach ($_SESSION['quota_applications'] as $app) {
                if (strpos($app['application_id'], 'MQ' . $currentYear) === 0) {
                    $sessionCount++;
                }
            }
        }
        
        return 'MQ' . date('y') . str_pad($sessionCount + 1, 4, '0', STR_PAD_LEFT);
    }
}

// Function to get quota applications grouped by date
function getQuotaApplicationsByDate() {
    $applications = array();
    
    // First try database
    try {
        $conn = getDBConnection();
        
        $query = "SELECT * FROM management_quota ORDER BY training_start_date DESC, created_at DESC";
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
    
    // Fallback to session data
    if (isset($_SESSION['quota_applications']) && is_array($_SESSION['quota_applications'])) {
        foreach ($_SESSION['quota_applications'] as $app) {
            $date = $app['training_start_date'];
            if (!isset($applications[$date])) {
                $applications[$date] = array();
            }
            $applications[$date][] = $app;
        }
        
        // Sort by date descending
        krsort($applications);
        
        // Sort each date's applications by creation time
        foreach ($applications as $date => $apps) {
            usort($applications[$date], function($a, $b) {
                return strtotime($b['created_at']) - strtotime($a['created_at']);
            });
        }
    }
    
    return $applications;
}

// Function to handle file upload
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

// Function to save quota application to database
function saveQuotaApplication($applicationData) {
    try {
        $conn = getDBConnection();
        
        // Prepare insert query
        $fields = array(
            'application_id', 'full_name', 'father_guardian_name', 'date_of_birth', 'gender',
            'mobile', 'whatsapp_number', 'email', 'aadhaar_number', 'address', 'city', 'state', 'pincode',
            'course_name', 'branch', 'college_name', 'city_name', 'training_start_date', 'training_duration',
            'parents_working_bsp', 'bonafide_certificate', 'opd_front_page', 'status', 'created_at'
        );
        
        $placeholders = str_repeat('?,', count($fields) - 1) . '?';
        $sql = "INSERT INTO management_quota (" . implode(',', $fields) . ") VALUES ($placeholders)";
        
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $bonafide_cert = isset($applicationData['documents']['bonafide_certificate']) ? $applicationData['documents']['bonafide_certificate'] : null;
            $opd_front = isset($applicationData['documents']['opd_front_page']) ? $applicationData['documents']['opd_front_page'] : null;
            
            $stmt->bind_param(
                'sssssssssssssssssssssssss',
                $applicationData['application_id'],
                $applicationData['full_name'],
                $applicationData['father_guardian_name'],
                $applicationData['date_of_birth'],
                $applicationData['gender'],
                $applicationData['mobile'],
                $applicationData['whatsapp_number'],
                $applicationData['email'],
                $applicationData['aadhaar_number'],
                $applicationData['address'],
                $applicationData['city'],
                $applicationData['state'],
                $applicationData['pincode'],
                $applicationData['course_name'],
                $applicationData['branch'],
                $applicationData['college_name'],
                $applicationData['city_name'],
                $applicationData['training_start_date'],
                $applicationData['training_duration'],
                $applicationData['parents_working_bsp'],
                $bonafide_cert,
                $opd_front,
                $applicationData['status'],
                $applicationData['created_at']
            );
            
            $result = $stmt->execute();
            $stmt->close();
            
            return $result;
        }
        
        return false;
    } catch (Exception $e) {
        error_log("Database error in saveQuotaApplication: " . $e->getMessage());
        return false;
    }
}

// Function to create quota applications table if it doesn't exist
function createQuotaTable() {
    try {
        $conn = getDBConnection();
        
        $sql = "CREATE TABLE IF NOT EXISTS management_quota (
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
            INDEX idx_training_date (training_start_date),
            INDEX idx_application_id (application_id),
            INDEX idx_status (status)
        )";
        
        return $conn->query($sql);
    } catch (Exception $e) {
        error_log("Error creating quota table: " . $e->getMessage());
        return false;
    }
}

// Function to create courses table if it doesn't exist
function createCoursesTable() {
    try {
        $conn = getDBConnection();
        
        $sql = "CREATE TABLE IF NOT EXISTS courses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_code VARCHAR(20) UNIQUE NOT NULL,
            course_name VARCHAR(255) NOT NULL,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        if ($conn->query($sql)) {
            // Insert default courses if table is empty
            $checkSql = "SELECT COUNT(*) as count FROM courses";
            $result = $conn->query($checkSql);
            if ($result && $row = $result->fetch_assoc() && $row['count'] == 0) {
                $defaultCourses = array(
                    array('BE', 'BE (Bachelor of Engineering)'),
                    array('BTech', 'B.Tech (Bachelor of Technology)'),
                    array('Diploma', 'Diploma in Engineering'),
                    array('MTech', 'M.Tech (Master of Technology)'),
                    array('MCA', 'MCA (Master of Computer Applications)'),
                    array('BCA', 'BCA (Bachelor of Computer Applications)'),
                    array('BSc', 'BSc (Bachelor of Science)'),
                    array('MSc', 'MSc (Master of Science)'),
                    array('MBA', 'MBA (Master of Business Administration)'),
                    array('Other', 'Other')
                );
                
                $insertSql = "INSERT INTO courses (course_code, course_name) VALUES (?, ?)";
                $stmt = $conn->prepare($insertSql);
                
                if ($stmt) {
                    foreach ($defaultCourses as $course) {
                        $stmt->bind_param('ss', $course[0], $course[1]);
                        $stmt->execute();
                    }
                    $stmt->close();
                }
            }
            return true;
        }
        
        return false;
    } catch (Exception $e) {
        error_log("Error creating courses table: " . $e->getMessage());
        return false;
    }
}

// Initialize database tables
function initializeDatabase() {
    createQuotaTable();
    createCoursesTable();
}

// Call initialization (you might want to call this from your main config)
// initializeDatabase();
?>