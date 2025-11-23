<?php
session_start();

// Include database connection - FIXED PATH
require_once '../config.php'; // Changed from '../config/database.php' to '../config.php'

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die('Access denied - Please log in');
}

// Get user role from database
try {
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user || $user['role'] !== 'admin') {
        die('Access denied - Admin privileges required');
    }
} catch (PDOException $e) {
    die('Database error: ' . $e->getMessage());
}

// Function to get quota applications from session
function getQuotaApplications() {
    if (!isset($_SESSION['quota_applications']) || empty($_SESSION['quota_applications'])) {
        return array();
    }
    return $_SESSION['quota_applications'];
}

// Set headers for Excel download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="BSP_Training_Applications_' . date('Y-m-d_H-i-s') . '.xls"');
header('Cache-Control: max-age=0');

// Get selected date filter if provided
$selected_date = isset($_GET['date']) ? $_GET['date'] : '';

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>BSP Training Applications Export</title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th, td {
            border: 1px solid #000;
            padding: 8px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background-color: #f0f0f0;
            font-weight: bold;
        }
        .header {
            background-color: #4CAF50;
            color: white;
            text-align: center;
            font-weight: bold;
        }
        .quota-row {
            background-color: #ffe6e6;
        }
        .regular-row {
            background-color: #e6f3ff;
        }
        .section-header {
            background-color: #cccccc;
            font-weight: bold;
            text-align: center;
        }
    </style>
</head>
<body>

<h1>BSP Industrial Training - Applications Export</h1>
<p>Generated on: <?php echo date('Y-m-d H:i:s'); ?></p>
<?php if (!empty($selected_date)): ?>
    <p>Training Date Filter: <?php echo date('F j, Y (l)', strtotime($selected_date)); ?></p>
<?php endif; ?>

<table>
    <thead>
        <tr class="header">
            <th>Application Type</th>
            <th>Application ID</th>
            <th>Full Name</th>
            <th>Email</th>
            <th>Mobile</th>
            <th>WhatsApp</th>
            <th>Father/Guardian Name</th>
            <th>Date of Birth</th>
            <th>Age</th>
            <th>Gender</th>
            <th>Aadhaar Number</th>
            <th>Address</th>
            <th>City</th>
            <th>State</th>
            <th>PIN Code</th>
            <th>Course Name</th>
            <th>Branch</th>
            <th>College/Institution</th>
            <th>College City</th>
            <th>Training Duration</th>
            <th>Selected Training Date</th>
            <th>Final Training Date</th>
            <th>Parents Working BSP</th>
            <th>Application Status</th>
            <th>Progress</th>
            <th>Created Date</th>
            <th>Username</th>
        </tr>
    </thead>
    <tbody>
        <?php
        // Get quota applications first
        $quota_applications = getQuotaApplications();
        $quota_count = 0;
        
        if (!empty($quota_applications)) {
            foreach ($quota_applications as $app) {
                // Apply date filter if specified
                if (!empty($selected_date) && isset($app['training_start_date']) && $app['training_start_date'] != $selected_date) {
                    continue;
                }
                
                $quota_count++;
                
                // Calculate age from date of birth
                $age = '';
                if (isset($app['date_of_birth']) && !empty($app['date_of_birth'])) {
                    $dob = new DateTime($app['date_of_birth']);
                    $now = new DateTime();
                    $age = $now->diff($dob)->y;
                }
                
                echo "<tr class='quota-row'>";
                echo "<td>Management Quota</td>";
                echo "<td>" . htmlspecialchars($app['application_id']) . "</td>";
                echo "<td>" . htmlspecialchars($app['full_name']) . "</td>";
                echo "<td>" . htmlspecialchars($app['email']) . "</td>";
                echo "<td>" . htmlspecialchars(isset($app['mobile']) ? $app['mobile'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($app['whatsapp_number']) ? $app['whatsapp_number'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($app['father_guardian_name']) ? $app['father_guardian_name'] : 'N/A') . "</td>";
                echo "<td>" . (isset($app['date_of_birth']) ? date('Y-m-d', strtotime($app['date_of_birth'])) : 'N/A') . "</td>";
                echo "<td>" . $age . "</td>";
                echo "<td>" . htmlspecialchars(isset($app['gender']) ? $app['gender'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($app['aadhaar_number']) ? $app['aadhaar_number'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($app['address']) ? $app['address'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($app['city']) ? $app['city'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($app['state']) ? $app['state'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($app['pincode']) ? $app['pincode'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($app['course_name']) ? $app['course_name'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($app['branch']) ? $app['branch'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($app['college_name']) ? $app['college_name'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($app['city_name']) ? $app['city_name'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($app['training_duration']) ? $app['training_duration'] : 'N/A') . "</td>";
                echo "<td>" . (isset($app['training_start_date']) ? date('Y-m-d', strtotime($app['training_start_date'])) : 'N/A') . "</td>";
                echo "<td>" . (isset($app['training_start_date']) ? date('Y-m-d', strtotime($app['training_start_date'])) : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($app['parents_working_bsp']) ? $app['parents_working_bsp'] : 'N/A') . "</td>";
                echo "<td>Auto-Approved (Quota)</td>";
                echo "<td>4/4 (Complete)</td>";
                echo "<td>" . date('Y-m-d H:i:s', strtotime($app['created_at'])) . "</td>";
                echo "<td>Management Quota</td>";
                echo "</tr>";
            }
        }
        
        // Get regular applications
        try {
            $sql = "
                SELECT ua.*, u.username, u.email,
                       (SELECT COUNT(*) FROM form_sections fs WHERE fs.application_id = ua.id) as current_section,
                       4 as total_sections
                FROM user_applications ua 
                JOIN users u ON ua.user_id = u.id 
                ORDER BY ua.created_at DESC
            ";
            
            $stmt = $pdo->query($sql);
            $regular_applications = $stmt->fetchAll();
            $regular_count = 0;
            
            foreach ($regular_applications as $application) {
                // Get all form sections for this application
                $stmt = $pdo->prepare("SELECT * FROM form_sections WHERE application_id = ? ORDER BY section_number");
                $stmt->execute(array($application['id']));
                $application_sections = $stmt->fetchAll();
                
                // Parse section data
                $personal_info = array();
                $course_info = array();
                $training_info = array();
                $document_info = array();
                
                foreach ($application_sections as $section) {
                    $section_data = json_decode($section['section_data'], true);
                    if ($section_data) {
                        switch ($section['section_number']) {
                            case 1:
                                $personal_info = $section_data;
                                break;
                            case 2:
                                $course_info = $section_data;
                                break;
                            case 3:
                                $training_info = $section_data;
                                break;
                            case 4:
                                $document_info = $section_data;
                                break;
                        }
                    }
                }
                
                // Apply date filter if specified
                $user_selected_date = isset($training_info['training_start_date']) ? $training_info['training_start_date'] : '';
                $admin_assigned_date = $application['assigned_vt_date'];
                $final_training_date = !empty($admin_assigned_date) ? $admin_assigned_date : $user_selected_date;
                
                if (!empty($selected_date) && $final_training_date != $selected_date) {
                    continue;
                }
                
                $regular_count++;
                
                // Calculate age
                $age = '';
                if (isset($personal_info['date_of_birth']) && !empty($personal_info['date_of_birth'])) {
                    $dob = new DateTime($personal_info['date_of_birth']);
                    $now = new DateTime();
                    $age = $now->diff($dob)->y;
                }
                
                echo "<tr class='regular-row'>";
                echo "<td>Regular Application</td>";
                echo "<td>" . htmlspecialchars($application['application_id']) . "</td>";
                echo "<td>" . htmlspecialchars(isset($personal_info['full_name']) ? $personal_info['full_name'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars($application['email']) . "</td>";
                echo "<td>" . htmlspecialchars(isset($personal_info['mobile']) ? $personal_info['mobile'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($personal_info['whatsapp_number']) ? $personal_info['whatsapp_number'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($personal_info['father_guardian_name']) ? $personal_info['father_guardian_name'] : 'N/A') . "</td>";
                echo "<td>" . (isset($personal_info['date_of_birth']) ? date('Y-m-d', strtotime($personal_info['date_of_birth'])) : 'N/A') . "</td>";
                echo "<td>" . $age . "</td>";
                echo "<td>" . htmlspecialchars(isset($personal_info['gender']) ? ucfirst($personal_info['gender']) : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($personal_info['aadhaar_number']) ? $personal_info['aadhaar_number'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($personal_info['address']) ? $personal_info['address'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($personal_info['city']) ? $personal_info['city'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($personal_info['state']) ? $personal_info['state'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($personal_info['pincode']) ? $personal_info['pincode'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($course_info['course_name']) ? $course_info['course_name'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($course_info['branch']) ? $course_info['branch'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($course_info['college_name']) ? $course_info['college_name'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($course_info['city_name']) ? $course_info['city_name'] : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($training_info['training_duration']) ? str_replace('_', ' ', ucwords(str_replace('_', ' ', $training_info['training_duration']))) : 'N/A') . "</td>";
                echo "<td>" . ($user_selected_date ? date('Y-m-d', strtotime($user_selected_date)) : 'N/A') . "</td>";
                echo "<td>" . ($final_training_date ? date('Y-m-d', strtotime($final_training_date)) : 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(isset($document_info['parents_working_bsp']) ? ucfirst($document_info['parents_working_bsp']) : 'N/A') . "</td>";
                echo "<td>" . ucfirst($application['status']) . "</td>";
                echo "<td>" . $application['current_section'] . "/" . $application['total_sections'] . "</td>";
                echo "<td>" . date('Y-m-d H:i:s', strtotime($application['created_at'])) . "</td>";
                echo "<td>" . htmlspecialchars($application['username']) . "</td>";
                echo "</tr>";
            }
            
        } catch (PDOException $e) {
            echo "<tr><td colspan='27'>Error loading applications: " . htmlspecialchars($e->getMessage()) . "</td></tr>";
        }
        ?>
    </tbody>
</table>

<div style="margin-top: 20px;">
    <h3>Export Summary</h3>
    <p><strong>Management Quota Applications:</strong> <?php echo $quota_count; ?></p>
    <p><strong>Regular Applications:</strong> <?php echo isset($regular_count) ? $regular_count : 0; ?></p>
    <p><strong>Total Applications Exported:</strong> <?php echo ($quota_count + (isset($regular_count) ? $regular_count : 0)); ?></p>
    <?php if (!empty($selected_date)): ?>
        <p><strong>Filtered by Training Date:</strong> <?php echo date('F j, Y (l)', strtotime($selected_date)); ?></p>
    <?php endif; ?>
</div>

</body>
</html>