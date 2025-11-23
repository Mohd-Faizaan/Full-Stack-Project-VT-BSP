<?php
session_start();
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(403);
    exit('Access denied');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['export_date'])) {
    $export_date = $_POST['export_date'];
    
    try {
        // Get all students for the selected date
        $stmt = $pdo->prepare("
            SELECT ua.*, u.username, u.email, u.phone,
                   (SELECT fs.section_data 
                    FROM form_sections fs 
                    WHERE fs.application_id = ua.id AND fs.section_number = 1 
                    LIMIT 1) as section1_data,
                   (SELECT fs.section_data 
                    FROM form_sections fs 
                    WHERE fs.application_id = ua.id AND fs.section_number = 2 
                    LIMIT 1) as section2_data,
                   (SELECT fs.section_data 
                    FROM form_sections fs 
                    WHERE fs.application_id = ua.id AND fs.section_number = 3 
                    LIMIT 1) as section3_data
            FROM user_applications ua 
            JOIN users u ON ua.user_id = u.id 
            WHERE ua.assigned_vt_date = ? OR ua.admin_assigned_vt_date = ?
            ORDER BY ua.created_at DESC
        ");
        $stmt->execute(array($export_date, $export_date));
        $students = $stmt->fetchAll();
        
        // Also get quota applications for the same date
        $quota_applications = array();
        if (isset($_SESSION['quota_applications'])) {
            foreach ($_SESSION['quota_applications'] as $app) {
                if ($app['training_start_date'] == $export_date) {
                    $quota_applications[] = $app;
                }
            }
        }
        
        // Set headers for Excel download
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="students_' . $export_date . '.xls"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // Start Excel output
        echo '<table border="1">';
        echo '<tr>';
        echo '<th>Application ID</th>';
        echo '<th>Student Name</th>';
        echo '<th>Email</th>';
        echo '<th>Phone</th>';
        echo '<th>Type</th>';
        echo '<th>Status</th>';
        echo '<th>Training Date</th>';
        echo '<th>Created Date</th>';
        echo '<th>Personal Details</th>';
        echo '<th>Academic Details</th>';
        echo '<th>Training Preferences</th>';
        echo '</tr>';
        
        // Add regular applications
        foreach ($students as $student) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($student['application_id']) . '</td>';
            echo '<td>' . htmlspecialchars($student['username']) . '</td>';
            echo '<td>' . htmlspecialchars($student['email']) . '</td>';
            echo '<td>' . htmlspecialchars($student['phone'] ?? 'N/A') . '</td>';
            echo '<td>Regular Application</td>';
            echo '<td>' . htmlspecialchars(ucfirst($student['status'])) . '</td>';
            echo '<td>' . htmlspecialchars($export_date) . '</td>';
            echo '<td>' . htmlspecialchars(date('Y-m-d', strtotime($student['created_at']))) . '</td>';
            
            // Parse section data
            $section1 = $student['section1_data'] ? json_decode($student['section1_data'], true) : array();
            $section2 = $student['section2_data'] ? json_decode($student['section2_data'], true) : array();
            $section3 = $student['section3_data'] ? json_decode($student['section3_data'], true) : array();
            
            echo '<td>' . htmlspecialchars(json_encode($section1)) . '</td>';
            echo '<td>' . htmlspecialchars(json_encode($section2)) . '</td>';
            echo '<td>' . htmlspecialchars(json_encode($section3)) . '</td>';
            echo '</tr>';
        }
        
        // Add quota applications
        foreach ($quota_applications as $app) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($app['application_id']) . '</td>';
            echo '<td>' . htmlspecialchars($app['full_name']) . '</td>';
            echo '<td>' . htmlspecialchars($app['email']) . '</td>';
            echo '<td>' . htmlspecialchars($app['phone'] ?? 'N/A') . '</td>';
            echo '<td>Management Quota</td>';
            echo '<td>Auto-Approved</td>';
            echo '<td>' . htmlspecialchars($export_date) . '</td>';
            echo '<td>' . htmlspecialchars(date('Y-m-d', strtotime($app['created_at']))) . '</td>';
            echo '<td>' . htmlspecialchars($app['father_name'] . ' | ' . $app['address']) . '</td>';
            echo '<td>' . htmlspecialchars($app['qualification'] . ' | ' . $app['college']) . '</td>';
            echo '<td>' . htmlspecialchars($app['training_duration'] . ' | ' . $app['department']) . '</td>';
            echo '</tr>';
        }
        
        echo '</table>';
        exit;
        
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Database error: ' . $e->getMessage());
    }
}

// If GET request, return available dates with student counts
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    try {
        // Get all dates that have at least one student assigned
        $stmt = $pdo->query("
            SELECT 
                COALESCE(assigned_vt_date, admin_assigned_vt_date) as training_date,
                COUNT(*) as student_count
            FROM user_applications 
            WHERE (assigned_vt_date IS NOT NULL OR admin_assigned_vt_date IS NOT NULL)
            GROUP BY COALESCE(assigned_vt_date, admin_assigned_vt_date)
            ORDER BY training_date DESC
        ");
        $regular_dates = $stmt->fetchAll();
        
        // Get quota application dates
        $quota_dates = array();
        if (isset($_SESSION['quota_applications'])) {
            $quota_by_date = array();
            foreach ($_SESSION['quota_applications'] as $app) {
                $date = $app['training_start_date'];
                if (!isset($quota_by_date[$date])) {
                    $quota_by_date[$date] = 0;
                }
                $quota_by_date[$date]++;
            }
            
            foreach ($quota_by_date as $date => $count) {
                $quota_dates[] = array('training_date' => $date, 'student_count' => $count);
            }
        }
        
        // Merge and sort all dates
        $all_dates = array();
        
        // Add regular dates
        foreach ($regular_dates as $date_info) {
            $date = $date_info['training_date'];
            if (!isset($all_dates[$date])) {
                $all_dates[$date] = 0;
            }
            $all_dates[$date] += $date_info['student_count'];
        }
        
        // Add quota dates
        foreach ($quota_dates as $date_info) {
            $date = $date_info['training_date'];
            if (!isset($all_dates[$date])) {
                $all_dates[$date] = 0;
            }
            $all_dates[$date] += $date_info['student_count'];
        }
        
        // Sort by date descending
        krsort($all_dates);
        
        header('Content-Type: application/json');
        echo json_encode($all_dates);
        exit;
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(array('error' => 'Database error: ' . $e->getMessage()));
        exit;
    }
}
?>
