<?php
/**
 * =================================================================
 * USER DATA EXPORT SYSTEM
 * =================================================================
 * This file handles exporting user data from all form sections
 * to a consolidated export_user table for professional reporting
 * =================================================================
 */

// Include the functions file
require_once 'functions.php';

/**
 * Creates the export_user table with all necessary fields
 */
function createExportUserTable() {
    try {
        $mysqli = getDatabaseConnection();
        
        $create_table_sql = "
        CREATE TABLE IF NOT EXISTS export_user (
            id INT AUTO_INCREMENT PRIMARY KEY,
            
            -- Application Info
            application_id VARCHAR(50) UNIQUE NOT NULL,
            export_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            user_application_id INT,
            
            -- Section 1: Personal Information
            full_name VARCHAR(255),
            father_guardian_name VARCHAR(255),
            date_of_birth DATE,
            age INT,
            gender ENUM('male', 'female', 'other'),
            mobile VARCHAR(15),
            whatsapp_number VARCHAR(15),
            email VARCHAR(255),
            aadhaar_number VARCHAR(12),
            address TEXT,
            city VARCHAR(100),
            state VARCHAR(100),
            pincode VARCHAR(6),
            
            -- Section 2: Course Information
            course_name VARCHAR(100),
            branch VARCHAR(100),
            college_name VARCHAR(255),
            college_city VARCHAR(100),
            
            -- Section 3: Training Details
            training_start_date DATE,
            training_duration VARCHAR(50),
            training_end_date DATE,
            
            -- Section 4: Document Information
            parents_working_bsp ENUM('yes', 'no'),
            bonafide_certificate VARCHAR(255),
            opd_front_page VARCHAR(255),
            documents_submission_date TIMESTAMP NULL,
            
            -- Status and Metadata
            application_status ENUM('pending', 'approved', 'rejected', 'completed', 'cancelled') DEFAULT 'completed',
            section_1_completed BOOLEAN DEFAULT FALSE,
            section_2_completed BOOLEAN DEFAULT FALSE,
            section_3_completed BOOLEAN DEFAULT FALSE,
            section_4_completed BOOLEAN DEFAULT FALSE,
            all_sections_completed BOOLEAN DEFAULT FALSE,
            
            -- Admin Information
            created_by VARCHAR(100) DEFAULT 'system',
            admin_ip VARCHAR(45),
            notes TEXT,
            last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            -- Indexes for better performance
            INDEX idx_application_id (application_id),
            INDEX idx_training_date (training_start_date),
            INDEX idx_course (course_name),
            INDEX idx_export_date (export_date),
            INDEX idx_status (application_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        if (!$mysqli->query($create_table_sql)) {
            throw new Exception("Failed to create export_user table: " . $mysqli->error);
        }
        
        logActivity("Export user table created/verified successfully");
        return true;
        
    } catch (Exception $e) {
        logActivity("Error creating export_user table: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Calculates training end date based on start date and duration
 */
function calculateTrainingEndDate($startDate, $duration) {
    if (!$startDate || !$duration) return null;
    
    $start = new DateTime($startDate);
    
    // Extract weeks from duration string
    if (strpos($duration, '2_weeks') !== false) {
        $weeks = 2;
    } elseif (strpos($duration, '3_weeks') !== false) {
        $weeks = 3;
    } elseif (strpos($duration, '4_weeks') !== false) {
        $weeks = 4;
    } elseif (strpos($duration, '8_weeks') !== false) {
        $weeks = 8;
    } elseif (strpos($duration, '12_weeks') !== false) {
        $weeks = 12;
    } elseif (strpos($duration, '16_weeks') !== false) {
        $weeks = 16;
    } elseif (strpos($duration, '20_weeks') !== false) {
        $weeks = 20;
    } elseif (strpos($duration, '24_weeks') !== false) {
        $weeks = 24;
    } else {
        $weeks = 4; // Default fallback
    }
    
    $start->add(new DateInterval('P' . ($weeks * 7) . 'D'));
    return $start->format('Y-m-d');
}

/**
 * Exports user data from all sections to export_user table
 */
function exportUserData($user_application_id, $application_id) {
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=vt_training_system", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Initialize data array with defaults
        $exportData = [
            'application_id' => $application_id,
            'user_application_id' => $user_application_id,
            'created_by' => 'export_system',
            'admin_ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        ];
        
        // Get all sections data
        $stmt = $pdo->prepare("
            SELECT section_number, section_data, completed, completed_at 
            FROM form_sections 
            WHERE application_id = ? 
            ORDER BY section_number ASC
        ");
        $stmt->execute([$user_application_id]);
        $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Process each section
        foreach ($sections as $section) {
            $sectionNum = $section['section_number'];
            $sectionData = json_decode($section['section_data'], true);
            $isCompleted = ($section['completed'] == 1);
            
            $exportData["section_{$sectionNum}_completed"] = $isCompleted;
            
            if (!$sectionData) continue;
            
            switch ($sectionNum) {
                case 1: // Personal Information
                    $exportData = array_merge($exportData, [
                        'full_name' => $sectionData['full_name'] ?? null,
                        'father_guardian_name' => $sectionData['father_guardian_name'] ?? null,
                        'date_of_birth' => $sectionData['date_of_birth'] ?? null,
                        'age' => isset($sectionData['date_of_birth']) ? calculateAge($sectionData['date_of_birth']) : null,
                        'gender' => $sectionData['gender'] ?? null,
                        'mobile' => $sectionData['mobile'] ?? null,
                        'whatsapp_number' => $sectionData['whatsapp_number'] ?? null,
                        'email' => $sectionData['email'] ?? null,
                        'aadhaar_number' => $sectionData['aadhaar_number'] ?? null,
                        'address' => $sectionData['address'] ?? null,
                        'city' => $sectionData['city'] ?? null,
                        'state' => $sectionData['state'] ?? null,
                        'pincode' => $sectionData['pincode'] ?? null
                    ]);
                    break;
                    
                case 2: // Course Information
                    $exportData = array_merge($exportData, [
                        'course_name' => $sectionData['course_name'] ?? null,
                        'branch' => $sectionData['branch'] ?? null,
                        'college_name' => $sectionData['college_name'] ?? null,
                        'college_city' => $sectionData['city_name'] ?? null
                    ]);
                    break;
                    
                case 3: // Training Details
                    $startDate = $sectionData['training_start_date'] ?? null;
                    $duration = $sectionData['training_duration'] ?? null;
                    $endDate = calculateTrainingEndDate($startDate, $duration);
                    
                    $exportData = array_merge($exportData, [
                        'training_start_date' => $startDate,
                        'training_duration' => $duration,
                        'training_end_date' => $endDate
                    ]);
                    break;
                    
                case 4: // Document Information
                    $documents = $sectionData['documents_uploaded'] ?? [];
                    $submissionTime = $sectionData['submission_time'] ?? $section['completed_at'];
                    
                    $exportData = array_merge($exportData, [
                        'parents_working_bsp' => $sectionData['parents_working_bsp'] ?? null,
                        'bonafide_certificate' => $documents['bonafide_certificate'] ?? null,
                        'opd_front_page' => $documents['opd_front_page'] ?? null,
                        'documents_submission_date' => $submissionTime
                    ]);
                    break;
            }
        }
        
        // Determine if all sections are completed
        $allCompleted = ($exportData['section_1_completed'] ?? false) && 
                       ($exportData['section_2_completed'] ?? false) && 
                       ($exportData['section_3_completed'] ?? false) && 
                       ($exportData['section_4_completed'] ?? false);
        
        $exportData['all_sections_completed'] = $allCompleted;
        $exportData['application_status'] = $allCompleted ? 'completed' : 'pending';
        
        // Check if record already exists
        $stmt = $pdo->prepare("SELECT id FROM export_user WHERE application_id = ?");
        $stmt->execute([$application_id]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // Update existing record
            $updateFields = [];
            $updateValues = [];
            
            foreach ($exportData as $field => $value) {
                if ($field !== 'application_id') {
                    $updateFields[] = "$field = ?";
                    $updateValues[] = $value;
                }
            }
            $updateValues[] = $application_id; // For WHERE clause
            
            $updateSql = "UPDATE export_user SET " . implode(', ', $updateFields) . " WHERE application_id = ?";
            $stmt = $pdo->prepare($updateSql);
            $result = $stmt->execute($updateValues);
            
            logActivity("Updated export data for application: $application_id");
        } else {
            // Insert new record
            $fields = array_keys($exportData);
            $placeholders = array_fill(0, count($fields), '?');
            
            $insertSql = "INSERT INTO export_user (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $pdo->prepare($insertSql);
            $result = $stmt->execute(array_values($exportData));
            
            logActivity("Created new export data for application: $application_id");
        }
        
        return $result;
        
    } catch (Exception $e) {
        logActivity("Error exporting user data for application $application_id: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Exports data for a single user application
 */
function exportSingleUser($user_application_id) {
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=vt_training_system", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Get application details
        $stmt = $pdo->prepare("SELECT application_id, created_at FROM user_applications WHERE id = ?");
        $stmt->execute([$user_application_id]);
        $application = $stmt->fetch();
        
        if (!$application) {
            throw new Exception("Application not found");
        }
        
        return exportUserData($user_application_id, $application['application_id']);
        
    } catch (Exception $e) {
        logActivity("Error in exportSingleUser: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Exports all completed applications to export_user table
 */
function exportAllUsers() {
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=vt_training_system", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Get all user applications
        $stmt = $pdo->query("
            SELECT ua.id, ua.application_id 
            FROM user_applications ua 
            WHERE ua.status != 'cancelled'
            ORDER BY ua.created_at DESC
        ");
        $applications = $stmt->fetchAll();
        
        $exported = 0;
        $errors = 0;
        
        foreach ($applications as $app) {
            if (exportUserData($app['id'], $app['application_id'])) {
                $exported++;
            } else {
                $errors++;
            }
        }
        
        logActivity("Bulk export completed: $exported exported, $errors errors");
        return ['exported' => $exported, 'errors' => $errors];
        
    } catch (Exception $e) {
        logActivity("Error in exportAllUsers: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Gets export statistics
 */
function getExportStatistics() {
    try {
        $mysqli = getDatabaseConnection();
        
        $stats = [];
        
        // Total exported records
        $result = $mysqli->query("SELECT COUNT(*) as total FROM export_user");
        $stats['total_exported'] = $result->fetch_assoc()['total'];
        
        // Completed applications
        $result = $mysqli->query("SELECT COUNT(*) as completed FROM export_user WHERE all_sections_completed = 1");
        $stats['completed_applications'] = $result->fetch_assoc()['completed'];
        
        // Pending applications
        $result = $mysqli->query("SELECT COUNT(*) as pending FROM export_user WHERE all_sections_completed = 0");
        $stats['pending_applications'] = $result->fetch_assoc()['pending'];
        
        // By course
        $result = $mysqli->query("
            SELECT course_name, COUNT(*) as count 
            FROM export_user 
            WHERE course_name IS NOT NULL 
            GROUP BY course_name 
            ORDER BY count DESC
        ");
        $stats['by_course'] = [];
        while ($row = $result->fetch_assoc()) {
            $stats['by_course'][] = $row;
        }
        
        // By training duration
        $result = $mysqli->query("
            SELECT training_duration, COUNT(*) as count 
            FROM export_user 
            WHERE training_duration IS NOT NULL 
            GROUP BY training_duration 
            ORDER BY count DESC
        ");
        $stats['by_duration'] = [];
        while ($row = $result->fetch_assoc()) {
            $stats['by_duration'][] = $row;
        }
        
        // Recent exports
        $result = $mysqli->query("
            SELECT application_id, full_name, course_name, export_date 
            FROM export_user 
            ORDER BY export_date DESC 
            LIMIT 10
        ");
        $stats['recent_exports'] = [];
        while ($row = $result->fetch_assoc()) {
            $stats['recent_exports'][] = $row;
        }
        
        return $stats;
        
    } catch (Exception $e) {
        logActivity("Error getting export statistics: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Generates CSV export of all user data
 */
function generateCSVExport($filename = null) {
    try {
        if (!$filename) {
            $filename = 'user_export_' . date('Y-m-d_H-i-s') . '.csv';
        }
        
        $mysqli = getDatabaseConnection();
        
        // Define CSV headers
        $headers = [
            'Application ID', 'Full Name', 'Father/Guardian Name', 'Date of Birth', 'Age', 'Gender',
            'Mobile', 'WhatsApp', 'Email', 'Aadhaar Number', 'Address', 'City', 'State', 'PIN Code',
            'Course Name', 'Branch', 'College Name', 'College City',
            'Training Start Date', 'Training Duration', 'Training End Date',
            'Parents Working BSP', 'Bonafide Certificate', 'OPD Front Page',
            'Application Status', 'All Sections Completed', 'Export Date'
        ];
        
        // Set headers for download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, $headers);
        
        // Get all export data
        $result = $mysqli->query("
            SELECT 
                application_id, full_name, father_guardian_name, date_of_birth, age, gender,
                mobile, whatsapp_number, email, aadhaar_number, address, city, state, pincode,
                course_name, branch, college_name, college_city,
                training_start_date, training_duration, training_end_date,
                parents_working_bsp, bonafide_certificate, opd_front_page,
                application_status, all_sections_completed, export_date
            FROM export_user 
            ORDER BY export_date DESC
        ");
        
        while ($row = $result->fetch_assoc()) {
            // Format data for CSV
            $csvRow = [
                $row['application_id'],
                $row['full_name'],
                $row['father_guardian_name'],
                $row['date_of_birth'],
                $row['age'],
                ucfirst($row['gender']),
                $row['mobile'],
                $row['whatsapp_number'],
                $row['email'],
                $row['aadhaar_number'],
                $row['address'],
                $row['city'],
                $row['state'],
                $row['pincode'],
                $row['course_name'],
                $row['branch'],
                $row['college_name'],
                $row['college_city'],
                $row['training_start_date'],
                str_replace('_', ' ', ucwords($row['training_duration'], '_')),
                $row['training_end_date'],
                ucfirst($row['parents_working_bsp']),
                $row['bonafide_certificate'],
                $row['opd_front_page'],
                ucfirst($row['application_status']),
                $row['all_sections_completed'] ? 'Yes' : 'No',
                $row['export_date']
            ];
            
            fputcsv($output, $csvRow);
        }
        
        fclose($output);
        logActivity("CSV export generated: $filename");
        return true;
        
    } catch (Exception $e) {
        logActivity("Error generating CSV export: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

// Initialize the export system
createExportUserTable();

// Auto-export function that can be called after each section completion
function autoExportUserData($user_application_id, $application_id) {
    return exportUserData($user_application_id, $application_id);
}

/**
 * Clean up old export data (optional - for maintenance)
 */
function cleanupOldExports($days = 365) {
    try {
        $mysqli = getDatabaseConnection();
        
        $stmt = $mysqli->prepare("DELETE FROM export_user WHERE export_date < DATE_SUB(NOW(), INTERVAL ? DAY)");
        $stmt->bind_param("i", $days);
        $result = $stmt->execute();
        
        $deleted = $mysqli->affected_rows;
        $stmt->close();
        
        logActivity("Cleanup completed: $deleted old export records deleted");
        return $deleted;
        
    } catch (Exception $e) {
        logActivity("Error in cleanup: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

// Example usage functions:

/**
 * Example: Export current user's data
 */
function exportCurrentUser() {
    if (isset($_SESSION['user_application'])) {
        $user_app = $_SESSION['user_application'];
        return exportSingleUser($user_app['id']);
    }
    return false;
}

/**
 * Example: Get user's exported data
 */
function getUserExportData($application_id) {
    try {
        $mysqli = getDatabaseConnection();
        
        $stmt = $mysqli->prepare("SELECT * FROM export_user WHERE application_id = ?");
        $stmt->bind_param("s", $application_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
        
        return $data;
        
    } catch (Exception $e) {
        logActivity("Error getting user export data: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

?>

<!-- Example HTML Interface for Export Management -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Data Export System</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f8f9fa;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            padding: 30px;
        }
        
        h1 {
            color: #2c3e50;
            border-bottom: 3px solid #3498db;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .actions {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 24px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.4);
        }
        
        .btn-success {
            background: #27ae60;
        }
        
        .btn-success:hover {
            background: #2ecc71;
        }
        
        .btn-warning {
            background: #f39c12;
        }
        
        .btn-warning:hover {
            background: #e67e22;
        }
        
        .table-container {
            overflow-x: auto;
            margin-top: 30px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ecf0f1;
        }
        
        th {
            background: #34495e;
            color: white;
            font-weight: 600;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .status-completed {
            color: #27ae60;
            font-weight: bold;
        }
        
        .status-pending {
            color: #f39c12;
            font-weight: bold;
        }
        
        .chart-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-top: 30px;
        }
        
        .chart-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            border: 1px solid #ecf0f1;
        }
        
        .chart-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: #2c3e50;
        }
        
        .progress-bar {
            background: #ecf0f1;
            height: 8px;
            border-radius: 4px;
            margin: 10px 0;
            overflow: hidden;
        }
        
        .progress-fill {
            background: linear-gradient(90deg, #3498db, #2ecc71);
            height: 100%;
            transition: width 0.5s ease;
        }
        
        @media (max-width: 768px) {
            .actions {
                flex-direction: column;
            }
            
            .chart-container {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        
        .alert-info {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 User Data Export System</h1>
        
        <?php
        // Get export statistics
        $stats = getExportStatistics();
        if ($stats): ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_exported']; ?></div>
                    <div class="stat-label">Total Exported</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);">
                    <div class="stat-number"><?php echo $stats['completed_applications']; ?></div>
                    <div class="stat-label">Completed Applications</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);">
                    <div class="stat-number"><?php echo $stats['pending_applications']; ?></div>
                    <div class="stat-label">Pending Applications</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);">
                    <div class="stat-number"><?php echo count($stats['by_course']); ?></div>
                    <div class="stat-label">Different Courses</div>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="actions">
            <form method="post" style="display: inline;">
                <button type="submit" name="export_all" class="btn btn-success">
                    📊 Export All Users
                </button>
            </form>
            
            <form method="post" style="display: inline;">
                <button type="submit" name="download_csv" class="btn">
                    📥 Download CSV Report
                </button>
            </form>
            
            <form method="post" style="display: inline;">
                <button type="submit" name="refresh_stats" class="btn btn-warning">
                    🔄 Refresh Statistics
                </button>
            </form>
        </div>
        
        <?php
        // Handle form submissions
        if ($_POST['export_all'] ?? false) {
            $result = exportAllUsers();
            if ($result) {
                echo "<div class='alert alert-success'>✅ Successfully exported {$result['exported']} users with {$result['errors']} errors.</div>";
            } else {
                echo "<div class='alert alert-error'>❌ Export failed. Please check logs.</div>";
            }
        }
        
        if ($_POST['download_csv'] ?? false) {
            generateCSVExport();
            exit; // This will download the file
        }
        
        if ($_POST['refresh_stats'] ?? false) {
            $stats = getExportStatistics(); // Refresh stats
            echo "<div class='alert alert-success'>✅ Statistics refreshed successfully!</div>";
        }
        ?>
        
        <?php if ($stats && !empty($stats['recent_exports'])): ?>
            <div class="table-container">
                <h2>Recent Exports</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Application ID</th>
                            <th>Full Name</th>
                            <th>Course</th>
                            <th>Export Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['recent_exports'] as $export): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($export['application_id']); ?></td>
                                <td><?php echo htmlspecialchars($export['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($export['course_name']); ?></td>
                                <td><?php echo date('M j, Y g:i A', strtotime($export['export_date'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        
        <?php if ($stats && (!empty($stats['by_course']) || !empty($stats['by_duration']))): ?>
            <div class="chart-container">
                <?php if (!empty($stats['by_course'])): ?>
                    <div class="chart-card">
                        <div class="chart-title">📚 Applications by Course</div>
                        <?php 
                        $maxCourseCount = max(array_column($stats['by_course'], 'count'));
                        foreach ($stats['by_course'] as $course): 
                            $percentage = ($course['count'] / $maxCourseCount) * 100;
                        ?>
                            <div style="margin-bottom: 15px;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                    <span><?php echo htmlspecialchars($course['course_name']); ?></span>
                                    <strong><?php echo $course['count']; ?></strong>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $percentage; ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($stats['by_duration'])): ?>
                    <div class="chart-card">
                        <div class="chart-title">⏱️ Applications by Training Duration</div>
                        <?php 
                        $maxDurationCount = max(array_column($stats['by_duration'], 'count'));
                        foreach ($stats['by_duration'] as $duration): 
                            $percentage = ($duration['count'] / $maxDurationCount) * 100;
                            $durationLabel = str_replace('_', ' ', ucwords($duration['training_duration'], '_'));
                        ?>
                            <div style="margin-bottom: 15px;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                    <span><?php echo htmlspecialchars($durationLabel); ?></span>
                                    <strong><?php echo $duration['count']; ?></strong>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $percentage; ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <div class="alert alert-info">
            <h4>🔧 System Information</h4>
            <ul style="margin: 10px 0; padding-left: 20px;">
                <li><strong>Auto Export:</strong> User data is automatically exported when each section is completed</li>
                <li><strong>Data Integrity:</strong> All form data from sections 1-4 is consolidated into the export_user table</li>
                <li><strong>CSV Export:</strong> Download complete reports in Excel-compatible format</li>
                <li><strong>Real-time Updates:</strong> Export data updates automatically when users modify their applications</li>
                <li><strong>Data Retention:</strong> Export records are maintained for audit and reporting purposes</li>
            </ul>
        </div>
    </div>
    
    <script>
        // Auto-refresh statistics every 30 seconds
        setInterval(function() {
            // You can implement AJAX refresh here if needed
            console.log('Auto-refresh available - implement AJAX if needed');
        }, 30000);
        
        // Add loading states to buttons
        document.querySelectorAll('.btn').forEach(button => {
            button.addEventListener('click', function() {
                if (this.type === 'submit') {
                    this.style.opacity = '0.7';
                    this.style.cursor = 'wait';
                    this.innerHTML = '⏳ Processing...';
                }
            });
        });
    </script>
</body>
</html>