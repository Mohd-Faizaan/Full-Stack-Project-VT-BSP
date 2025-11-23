<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Turn off for production, on for dev
ini_set('log_errors', 1);
error_log("--- New request to quota_handler.php ---");

require_once 'functions.php';

// Set JSON response header for all responses from this file
header('Content-Type: application/json');

// The main logic should only handle POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'message' => 'Invalid request method. Only POST is accepted.']);
    exit();
}

try {
    // Check for empty POST and FILES, which indicates a file size limit error
    if (empty($_POST) && empty($_FILES) && $_SERVER['CONTENT_LENGTH'] > 0) {
        throw new Exception('The uploaded file likely exceeds the server\'s post_max_size limit. Please upload a smaller file.');
    }

    // --- Data Validation ---
    $errors = [];
    $required_fields = ['full_name', 'father_guardian_name', 'date_of_birth', 'gender', 'mobile', 'whatsapp_number', 'email', 'aadhaar_number', 'address', 'city', 'state', 'pincode', 'course_name', 'branch', 'college_name', 'city_name', 'training_start_date', 'training_duration', 'parents_working_bsp'];

    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
        }
    }

    if (empty($_FILES['bonafide_certificate']['tmp_name'])) {
        $errors[] = 'Bonafide certificate is required.';
    }

    if (isset($_POST['parents_working_bsp']) && $_POST['parents_working_bsp'] === 'yes' && empty($_FILES['opd_front_page']['tmp_name'])) {
        $errors[] = 'OPD front page is required when parents work in BSP.';
    }

    if (!empty($errors)) {
        throw new Exception(implode("\n", $errors));
    }
    
    // --- Data Sanitization and Processing ---
    $application_id = generateApplicationIdAdmin();
    $upload_base_dir = __DIR__ . '/uploads/admin_quota/';
    $upload_dir = $upload_base_dir . $application_id . '/';

    $bonafide_filename = handleFileUpload($_FILES['bonafide_certificate'], $upload_dir, 'bonafide_certificate');
    $opd_filename = null;
    if ($_POST['parents_working_bsp'] === 'yes') {
        $opd_filename = handleFileUpload($_FILES['opd_front_page'], $upload_dir, 'opd_front_page');
    }

    $aadhaar_clean = preg_replace('/\s/', '', $_POST['aadhaar_number']);

    // --- Database Insertion ---
    $mysqli = getDatabaseConnection();
    $sql = "INSERT INTO admin_quota (
                application_id, full_name, father_guardian_name, date_of_birth, gender,
                mobile, whatsapp_number, email, aadhaar_number, address, city, state, pincode,
                course_name, branch, college_name, city_name, training_start_date, training_duration,
                parents_working_bsp, bonafide_certificate, opd_front_page, status, created_by, admin_ip, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved', 'admin', ?, ?)";

    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        throw new Exception('Database statement preparation failed: ' . $mysqli->error);
    }
    
    $notes = 'Admin quota student - auto-approved.';
    $admin_ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';

    $stmt->bind_param(
        "ssssssssssssssssssssssss",
        $application_id,
        $_POST['full_name'], $_POST['father_guardian_name'], $_POST['date_of_birth'], $_POST['gender'],
        $_POST['mobile'], $_POST['whatsapp_number'], $_POST['email'], $aadhaar_clean,
        $_POST['address'], $_POST['city'], $_POST['state'], $_POST['pincode'],
        $_POST['course_name'], $_POST['branch'], $_POST['college_name'], $_POST['city_name'],
        $_POST['training_start_date'], $_POST['training_duration'], $_POST['parents_working_bsp'],
        $bonafide_filename, $opd_filename,
        $admin_ip, $notes
    );

    if (!$stmt->execute()) {
        throw new Exception('Database insert failed: ' . $stmt->error);
    }
    $stmt->close();

    // --- Success Response ---
    echo json_encode([
        'success' => true,
        'message' => 'Application Successfully Submitted!',
        'application_id' => $application_id
    ]);

} catch (Exception $e) {
    // --- Error Response ---
    error_log("Handler Error: " . $e->getMessage());
    http_response_code(400); // Send a "Bad Request" status code for client-side errors
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

?>
