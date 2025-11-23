<?php
// ajax_get_courses.php - Returns active academic courses as JSON
// This file should be placed in your root directory or wherever your main PHP files are

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');

// Include your database connection file
// Adjust this path based on your project structure
require_once 'config.php'; // or include 'db_connection.php'; or whatever your db file is

try {
    // Get only active academic courses for Section 2
    $stmt = $pdo->prepare("
        SELECT 
            course_name, 
            course_code,
            created_at,
            CASE 
                WHEN created_at > DATE_SUB(NOW(), INTERVAL 1 DAY) THEN 1 
                ELSE 0 
            END as is_new
        FROM academic_courses 
        WHERE status = 'active' 
        ORDER BY course_name ASC
    ");
    $stmt->execute();
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Return courses with metadata
    $response = array(
        'success' => true,
        'count' => count($courses),
        'courses' => $courses,
        'last_updated' => date('Y-m-d H:i:s')
    );
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    // Return error response
    $error_response = array(
        'success' => false,
        'error' => 'Database error',
        'count' => 0,
        'courses' => array(),
        'last_updated' => date('Y-m-d H:i:s')
    );
    
    echo json_encode($error_response);
    
    // Log the error (optional)
    error_log("Course fetch error: " . $e->getMessage());
    
} catch (Exception $e) {
    // Return general error response
    $error_response = array(
        'success' => false,
        'error' => 'General error',
        'count' => 0,
        'courses' => array(),
        'last_updated' => date('Y-m-d H:i:s')
    );
    
    echo json_encode($error_response);
    error_log("General course fetch error: " . $e->getMessage());
}
?>