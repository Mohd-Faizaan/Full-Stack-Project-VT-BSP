<?php
// Handle VT date assignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_vt_date'])) {
    $application_id = intval($_POST['application_id']);
    $vt_date = $_POST['vt_date'];
    
    if (empty($vt_date)) {
        $error_message = "Please select a VT date!";
    } else {
        // Check if the date has capacity (max 50 per Monday)
        $stmt = $pdo->prepare("SELECT COUNT(*) as current_count FROM user_applications WHERE assigned_vt_date = ?");
        $stmt->execute(array($vt_date));
        $date_info = $stmt->fetch();
        $current_count = $date_info['current_count'];
        
        if ($current_count < 50) {
            $pdo->beginTransaction();
            try {
                // Update application with new VT date
                $stmt = $pdo->prepare("UPDATE user_applications SET assigned_vt_date = ? WHERE id = ?");
                $stmt->execute(array($vt_date, $application_id));
                
                $pdo->commit();
                $success_message = "Training date updated successfully!";
            } catch (Exception $e) {
                $pdo->rollback();
                $error_message = "Error updating training date: " . $e->getMessage();
            }
        } else {
            $error_message = "Selected training date is full! Maximum 50 applicants per Monday.";
        }
    }
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $application_id = intval($_POST['application_id']);
    $new_status = $_POST['status'];
    
    // Validate status
    $valid_statuses = ['submitted'];
    if (!in_array($new_status, $valid_statuses)) {
        $error_message = "Invalid status selected!";
    } else {
        $stmt = $pdo->prepare("UPDATE user_applications SET status = ? WHERE id = ?");
        if ($stmt->execute(array($new_status, $application_id))) {
            $success_message = "Application status updated successfully!";
        } else {
            $error_message = "Error updating application status!";
        }
    }
}

// Function to get quota applications from session
function getQuotaApplications() {
    if (!isset($_SESSION['quota_applications']) || empty($_SESSION['quota_applications'])) {
        return array();
    }
    return $_SESSION['quota_applications'];
}

// Function to check if application is quota
function isQuotaApplication($application_id) {
    $quota_apps = getQuotaApplications();
    foreach ($quota_apps as $app) {
        if ($app['application_id'] == $application_id) {
            return true;
        }
    }
    return false;
}

// Get view mode
$view_mode = isset($_GET['view']) ? $_GET['view'] : 'list';

// Function to get all Mondays for the current year
function getAllMondays($year) {
    $mondays = array();
    $date = new DateTime("first monday of january $year");
    $end_date = new DateTime("last monday of december $year");
    
    while ($date <= $end_date) {
        $mondays[] = $date->format('Y-m-d');
        $date->modify('+1 week');
    }
    
    return $mondays;
}

// Function to display document with download/view link
function displayDocument($filename, $application_id, $doc_type) {
    if (empty($filename)) return 'Not uploaded';
    
    $file_path = "uploads/{$application_id}/{$filename}";
    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    $icon = '📄';
    if (in_array($file_ext, array('jpg', 'jpeg', 'png', 'gif'))) {
        $icon = '🖼️';
    } elseif ($file_ext === 'pdf') {
        $icon = '📄';
    }
    
    if (file_exists($file_path)) {
        return "<div class='document-item'>
                    {$icon} <a href='{$file_path}' target='_blank' class='document-link'>{$filename}</a>
                    <small class='document-size'>(" . formatBytes(filesize($file_path)) . ")</small>
                </div>";
    } else {
        return "<span class='text-danger'>{$icon} {$filename} (File not found)</span>";
    }
}

// Function to format file size
function formatBytes($size, $precision = 2) {
    $base = log($size, 1024);
    $suffixes = array('B', 'KB', 'MB', 'GB', 'TB');
    return round(pow(1024, $base - floor($base)), $precision) . ' ' . $suffixes[floor($base)];
}

// Function to get training date for display
function getTrainingDateForDisplay($application) {
    // Priority: Admin assigned > User selected
    if (!empty($application['assigned_vt_date'])) {
        return array(
            'date' => $application['assigned_vt_date'],
            'source' => 'Admin Assigned',
            'class' => 'vt-date-assigned'
        );
    }
    
    // Check user-selected date from section 3
    if (!empty($application['section3_data'])) {
        $section_data = json_decode($application['section3_data'], true);
        if (isset($section_data['training_start_date']) && !empty($section_data['training_start_date'])) {
            return array(
                'date' => $section_data['training_start_date'],
                'source' => 'User Selected',
                'class' => 'vt-date-user-selected'
            );
        }
    }
    
    return null;
}

// Function to get available training dates with student counts
function getTrainingDatesWithCounts($pdo) {
    $stmt = $pdo->query("
        SELECT fs.section_data, COUNT(*) as student_count
        FROM form_sections fs 
        JOIN user_applications ua ON fs.application_id = ua.id 
        WHERE fs.section_number = 3 
        AND ua.status != 'cancelled'
        AND fs.section_data IS NOT NULL
        GROUP BY fs.section_data
        ORDER BY fs.section_data
    ");
    
    $training_dates = array();
    while ($row = $stmt->fetch()) {
        $data = json_decode($row['section_data'], true);
        if (isset($data['training_start_date'])) {
            $date = $data['training_start_date'];
            if (!isset($training_dates[$date])) {
                $training_dates[$date] = 0;
            }
            $training_dates[$date] += $row['student_count'];
        }
    }
    
    return $training_dates;
}

// Calendar view handler
if ($view_mode == 'calendar') {
    $current_year = date('Y');
    $mondays = getAllMondays($current_year);
    
    // Get applicant counts for each Monday
    $monday_counts = array();
    foreach ($mondays as $monday) {
        // Count admin-assigned dates
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM user_applications WHERE assigned_vt_date = ?");
        $stmt->execute(array($monday));
        $admin_assigned = $stmt->fetchColumn();
        
        // Count user-selected dates (where admin hasn't assigned a date yet)
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count
            FROM form_sections fs
            JOIN user_applications ua ON fs.application_id = ua.id
            WHERE fs.section_number = 3 
            AND fs.section_data LIKE CONCAT('%\"training_start_date\":\"', ?, '\"%')
            AND ua.assigned_vt_date IS NULL
        ");
        $stmt->execute(array($monday));
        $user_selected = $stmt->fetchColumn();
        
        // Count quota applications for this date
        $quota_count = 0;
        $quota_apps = getQuotaApplications();
        foreach ($quota_apps as $app) {
            if (isset($app['training_start_date']) && $app['training_start_date'] == $monday) {
                $quota_count++;
            }
        }
        
        $monday_counts[$monday] = array(
            'admin_assigned' => $admin_assigned,
            'user_selected' => $user_selected,
            'quota_count' => $quota_count,
            'total' => $admin_assigned + $user_selected + $quota_count
        );
    }
    
    // Get specific date details if requested
    $selected_date = null;
    $date_applicants = array();
    if (isset($_GET['date'])) {
        $selected_date = $_GET['date'];
        
        // Get admin-assigned applicants
        $stmt = $pdo->prepare("
            SELECT ua.*, u.username, u.email, fs.section_data, 'admin_assigned' as date_type
            FROM user_applications ua
            JOIN users u ON ua.user_id = u.id
            LEFT JOIN form_sections fs ON ua.id = fs.application_id AND fs.section_number = 1
            WHERE ua.assigned_vt_date = ?
            ORDER BY ua.created_at
        ");
        $stmt->execute(array($selected_date));
        $admin_assigned_applicants = $stmt->fetchAll();
        
        // Get user-selected applicants (not yet admin-assigned)
        $stmt = $pdo->prepare("
            SELECT ua.*, u.username, u.email, fs1.section_data, 'user_selected' as date_type
            FROM user_applications ua
            JOIN users u ON ua.user_id = u.id
            LEFT JOIN form_sections fs1 ON ua.id = fs1.application_id AND fs1.section_number = 1
            JOIN form_sections fs3 ON ua.id = fs3.application_id AND fs3.section_number = 3
            WHERE fs3.section_data LIKE CONCAT('%\"training_start_date\":\"', ?, '\"%')
            AND ua.assigned_vt_date IS NULL
            ORDER BY ua.created_at
        ");
        $stmt->execute(array($selected_date));
        $user_selected_applicants = $stmt->fetchAll();
        
        // Get quota applicants
        $quota_applicants = array();
        $quota_apps = getQuotaApplications();
        foreach ($quota_apps as $app) {
            if (isset($app['training_start_date']) && $app['training_start_date'] == $selected_date) {
                $quota_app = array(
                    'id' => $app['application_id'],
                    'application_id' => $app['application_id'],
                    'username' => $app['full_name'],
                    'email' => $app['email'],
                    'status' => isset($app['status']) ? $app['status'] : 'approved',
                    'created_at' => $app['created_at'],
                    'date_type' => 'quota',
                    'section_data' => json_encode(array(
                        'full_name' => $app['full_name'],
                        'mobile' => isset($app['mobile']) ? $app['mobile'] : 'N/A'
                    ))
                );
                $quota_applicants[] = $quota_app;
            }
        }
        
        $date_applicants = array_merge($admin_assigned_applicants, $user_selected_applicants, $quota_applicants);
    }
    
    // Include calendar view template
    include 'calendar_view.php';
    return;
}

// Main applications list view
try {
    // Get all regular applications with user details and section 3 data
    $stmt = $pdo->query("
        SELECT ua.*, u.username, u.email,
               (SELECT COUNT(*) FROM form_sections fs WHERE fs.application_id = ua.id) as current_section,
               4 as total_sections,
               (SELECT fs.section_data 
                FROM form_sections fs 
                WHERE fs.application_id = ua.id AND fs.section_number = 3 
                LIMIT 1) as section3_data
        FROM user_applications ua 
        JOIN users u ON ua.user_id = u.id 
        ORDER BY ua.created_at DESC
    ");
    $regular_applications = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $regular_applications = array();
}

// Get quota applications from session
$quota_applications = getQuotaApplications();

// Handle quota application viewing
if (isset($_GET['view_quota']) && !empty($_GET['view_quota'])) {
    $quota_app_id = $_GET['view_quota'];
    $quota_app = null;
    
    foreach ($quota_applications as $app) {
        if ($app['application_id'] == $quota_app_id) {
            $quota_app = $app;
            break;
        }
    }
    
    if ($quota_app) {
        ?>
        <style>
        /* Enhanced Application Management Styles */

        /* Quota Application Row Styling */
        .quota-application-row {
            background: linear-gradient(135deg, #fff5f5, #ffeaea) !important;
            border-left: 4px solid #e74c3c !important;
            transition: all 0.3s ease;
        }

        .quota-application-row:hover {
            background: linear-gradient(135deg, #fff0f0, #ffe0e0) !important;
            box-shadow: 0 2px 4px rgba(231, 76, 60, 0.3);
        }

        .regular-type {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            box-shadow: 0 2px 4px rgba(0, 123, 255, 0.3);
        }

        /* Status Badges */
        .status-quota-approved {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);
        }

        /* Form Container Enhancements */
        .form-container {
            background: #ffffff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 25px;
            border: 1px solid #f1f3f4;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }

        .info-group {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
            border-left: 4px solid #17a2b8;
            transition: all 0.3s ease;
        }

        .info-group h4 {
            margin: 0 0 20px 0;
            color: #2c3e50;
            font-size: 1.1rem;
            font-weight: 700;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
        }

        .info-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .info-row label {
            font-weight: 600;
            color: #495057;
            min-width: 150px;
            font-size: 0.95rem;
        }

        .info-value {
            flex: 1;
            text-align: right;
            color: #6c757d;
            font-size: 0.95rem;
            word-break: break-word;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            margin-bottom: 0;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.42857143;
            text-align: center;
            white-space: nowrap;
            vertical-align: middle;
            cursor: pointer;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #545b62);
            color: white;
            box-shadow: 0 3px 10px rgba(108, 117, 125, 0.3);
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, #545b62, #4e555b);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
            text-decoration: none;
            color: white;
        }

        .quota-summary-card {
            background: #f8f9fa;
            border-left: 4px solid #e74c3c;
            margin: 20px 0;
            padding: 25px;
            border-radius: 8px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .summary-item {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .summary-item label {
            font-weight: bold;
            color: #495057;
            font-size: 14px;
        }

        .vt-date-assigned {
            color: #28a745 !important;
            font-weight: bold;
        }

        .status-approved {
            background: #28a745;
            color: white;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
        }
        </style>
        
        <div class="form-container">
            <div class="application-header">
                <h2>🚩 Management Quota Application Details</h2>
                <div class="application-id-badge" style="background: linear-gradient(135deg, #e74c3c, #c0392b); color: white; padding: 10px 20px; border-radius: 25px; font-weight: bold;">
                    <?php echo htmlspecialchars($quota_app['application_id']); ?>
                </div>
            </div>
            
            <!-- Application Summary -->
            <div class="quota-summary-card">
                <h3>📊 Application Overview</h3>
                <div class="summary-grid">
                    <div class="summary-item">
                        <label>👤 Student Name</label>
                        <span><?php echo htmlspecialchars($quota_app['full_name']); ?></span>
                    </div>
                    <div class="summary-item">
                        <label>📧 Email</label>
                        <span><?php echo htmlspecialchars($quota_app['email']); ?></span>
                    </div>
                    <div class="summary-item">
                        <label>📱 Mobile</label>
                        <span><?php echo htmlspecialchars(isset($quota_app['mobile']) ? $quota_app['mobile'] : 'N/A'); ?></span>
                    </div>
                    <div class="summary-item">
                        <label>📅 Created Date</label>
                        <span><?php echo date('M j, Y g:i A', strtotime($quota_app['created_at'])); ?></span>
                    </div>
                    <div class="summary-item">
                        <label>⚡ Status</label>
                        <span class="status-approved">✅ Auto-Approved</span>
                    </div>
                    <div class="summary-item">
                        <label>📆 Training Date</label>
                        <span class="vt-date-assigned">
                            <?php echo date('M j, Y (l)', strtotime($quota_app['training_start_date'])); ?>
                            <small style="display: block; color: #e74c3c; font-size: 11px;">
                                Management Quota - Confirmed
                            </small>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Detailed Information -->
            <div class="info-grid">
                <div class="info-group">
                    <h4>👤 Personal Information</h4>
                    <div class="info-row">
                        <label>Full Name:</label>
                        <span class="info-value"><?php echo htmlspecialchars($quota_app['full_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Father/Guardian Name:</label>
                        <span class="info-value"><?php echo htmlspecialchars(isset($quota_app['father_guardian_name']) ? $quota_app['father_guardian_name'] : 'N/A'); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Date of Birth:</label>
                        <span class="info-value">
                            <?php echo isset($quota_app['date_of_birth']) ? date('M j, Y', strtotime($quota_app['date_of_birth'])) : 'N/A'; ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <label>Email:</label>
                        <span class="info-value"><?php echo htmlspecialchars($quota_app['email']); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Mobile:</label>
                        <span class="info-value"><?php echo htmlspecialchars(isset($quota_app['mobile']) ? $quota_app['mobile'] : 'N/A'); ?></span>
                    </div>
                </div>
                
                <div class="info-group">
                    <h4>🎓 Course Information</h4>
                    <div class="info-row">
                        <label>Course Name:</label>
                        <span class="info-value"><?php echo htmlspecialchars(isset($quota_app['course_name']) ? $quota_app['course_name'] : 'N/A'); ?></span>
                    </div>
                    <div class="info-row">
                        <label>College Name:</label>
                        <span class="info-value"><?php echo htmlspecialchars(isset($quota_app['college_name']) ? $quota_app['college_name'] : 'N/A'); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Training Duration:</label>
                        <span class="info-value"><?php echo htmlspecialchars(isset($quota_app['training_duration']) ? $quota_app['training_duration'] : 'N/A'); ?></span>
                    </div>
                </div>
                
                <div class="info-group">
                    <h4>📅 Training Details</h4>
                    <div class="info-row">
                        <label>Training Start Date:</label>
                        <span class="info-value vt-date-assigned">
                            📅 <?php echo date('M j, Y (l)', strtotime($quota_app['training_start_date'])); ?>
                            <small style="color: #e74c3c; display: block; margin-top: 3px;">🚩 Management Quota - Pre-confirmed</small>
                        </span>
                    </div>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="?page=applications" class="btn btn-secondary">← Back to Applications List</a>
            </div>
        </div>
        <?php
        return;
    } else {
        $error_message = "Quota application not found.";
    }
}

// Handle regular application viewing
$view_application = null;
$application_sections = array();
if (isset($_GET['view_app'])) {
    $view_id = intval($_GET['view_app']);
    try {
        $stmt = $pdo->prepare("
            SELECT ua.*, u.username, u.email
            FROM user_applications ua 
            JOIN users u ON ua.user_id = u.id 
            WHERE ua.id = ?
        ");
        $stmt->execute(array($view_id));
        $view_application = $stmt->fetch();
        
        if ($view_application) {
            // Get all form sections
            $stmt = $pdo->prepare("SELECT * FROM form_sections WHERE application_id = ? ORDER BY section_number");
            $stmt->execute(array($view_application['id']));
            $application_sections = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
        $error_message = "Error loading application details: " . $e->getMessage();
    }
}

if ($view_application): ?>
    <style>
    /* Application Detail Styles */
    .form-container {
        background: #ffffff;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        margin-bottom: 25px;
        border: 1px solid #f1f3f4;
    }

    .section-details {
        margin-bottom: 25px;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #e9ecef;
    }

    .personal-info { border-left: 4px solid #667eea; }
    .course-info { border-left: 4px solid #28a745; }
    .training-details { border-left: 4px solid #ffc107; }
    .document-upload { border-left: 4px solid #17a2b8; }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid #f1f3f4;
    }

    .section-header h3 {
        color: #2c3e50;
        margin: 0;
        font-size: 1.4rem;
        font-weight: 700;
    }

    .completion-badge {
        background: linear-gradient(135deg, #28a745, #20c997);
        color: white;
        padding: 6px 15px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        box-shadow: 0 2px 6px rgba(40, 167, 69, 0.3);
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
        gap: 25px;
        margin-top: 20px;
    }

    .info-group {
        background: #f8f9fa;
        padding: 25px;
        border-radius: 12px;
        border-left: 4px solid #17a2b8;
        transition: all 0.3s ease;
    }

    .info-group h4 {
        margin: 0 0 20px 0;
        color: #2c3e50;
        font-size: 1.1rem;
        font-weight: 700;
    }

    .info-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 15px;
        padding: 10px 0;
        border-bottom: 1px solid #e9ecef;
    }

    .info-row:last-child {
        border-bottom: none;
        margin-bottom: 0;
    }

    .info-row label {
        font-weight: 600;
        color: #495057;
        min-width: 150px;
        font-size: 0.95rem;
    }

    .info-value {
        flex: 1;
        text-align: right;
        color: #6c757d;
        font-size: 0.95rem;
        word-break: break-word;
    }

    .contact-info {
        color: #007bff !important;
        font-weight: 600;
    }

    .course-name, .institution-name {
        color: #28a745 !important;
        font-weight: bold;
    }

    .training-date {
        color: #007bff !important;
        font-weight: bold;
    }

    .address-text, .reason-text, .comments-text {
        text-align: left !important;
        line-height: 1.5;
        font-style: italic;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 20px;
        font-size: 14px;
        font-weight: 600;
        text-align: center;
        white-space: nowrap;
        cursor: pointer;
        border: none;
        border-radius: 8px;
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .btn-secondary {
        background: linear-gradient(135deg, #6c757d, #545b62);
        color: white;
        box-shadow: 0 3px 10px rgba(108, 117, 125, 0.3);
    }

    .btn-primary {
        background: linear-gradient(135deg, #007bff, #0056b3);
        color: white;
        box-shadow: 0 3px 10px rgba(0, 123, 255, 0.3);
    }

    .btn-warning {
        background: linear-gradient(135deg, #ffc107, #e0a800);
        color: #212529;
        box-shadow: 0 3px 10px rgba(255, 193, 7, 0.3);
    }

    .btn:hover {
        transform: translateY(-2px);
        text-decoration: none;
    }

    .alert {
        padding: 15px 20px;
        margin-bottom: 20px;
        border: 1px solid transparent;
        border-radius: 8px;
    }

    .alert-success {
        color: #155724;
        background: linear-gradient(135deg, #d4edda, #c3e6cb);
        border-color: #c3e6cb;
    }

    .alert-error {
        color: #721c24;
        background: linear-gradient(135deg, #f8d7da, #f5c6cb);
        border-color: #f5c6cb;
    }

    .form-row {
        display: flex;
        gap: 20px;
        align-items: end;
    }

    .form-col {
        flex: 1;
    }

    .form-group {
        margin-bottom: 15px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: bold;
        color: #495057;
    }

    .form-control {
        width: 100%;
        padding: 12px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.3s ease;
        box-sizing: border-box;
    }

    .form-control:focus {
        outline: none;
        border-color: #007bff;
        box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
    }

    .status-badge {
        padding: 6px 12px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: bold;
        text-align: center;
        display: inline-block;
        min-width: 80px;
    }

    .status-submitted {
        background: linear-gradient(135deg, #17a2b8, #138496);
        color: white;
    }

    .assignment-form-wrapper, .status-form-wrapper {
        background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        padding: 25px;
        border-radius: 12px;
        border-left: 4px solid #28a745;
    }

    .application-summary-card {
        background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        border-left: 4px solid #007bff;
        border-radius: 12px;
    }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .summary-item {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .summary-item label {
        font-weight: bold;
        color: #495057;
        font-size: 14px;
    }

    .vt-date-assigned {
        color: #28a745 !important;
        font-weight: bold;
    }

    .vt-date-user-selected {
        color: #17a2b8 !important;
        font-weight: bold;
    }

    .vt-date-pending {
        color: #6c757d !important;
        font-style: italic;
    }

    .documents-group {
        border-left-color: #ffc107;
    }

    .documents-list {
        display: grid;
        gap: 15px;
    }

    .document-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px;
        background: white;
        border-radius: 8px;
        border: 1px solid #e9ecef;
        transition: all 0.3s ease;
    }

    .document-item {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .document-link {
        color: #007bff;
        text-decoration: none;
        font-weight: 600;
    }

    .document-size {
        color: #6c757d;
        font-size: 11px;
    }
    </style>

    <div class="form-container">
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <a href="?page=applications" class="btn btn-secondary">← Back to Applications</a>
            <div>
                <button onclick="window.print()" class="btn btn-warning" style="margin-left: 10px;">🖨️ Print Application</button>
            </div>
        </div>
    </div>

    <!-- Application Summary Card -->
    <div class="form-container application-summary-card">
        <h3>📊 Application Overview</h3>
        <div class="summary-grid">
            <div class="summary-item">
                <label>👤 Username</label>
                <span><?php echo htmlspecialchars($view_application['username']); ?></span>
            </div>
            <div class="summary-item">
                <label>📧 Email</label>
                <span><?php echo htmlspecialchars($view_application['email']); ?></span>
            </div>
            <div class="summary-item">
                <label>📅 Application Date</label>
                <span><?php echo date('M j, Y g:i A', strtotime($view_application['created_at'])); ?></span>
            </div>
            <div class="summary-item">
                <label>📈 Progress</label>
                <span><?php echo count($application_sections); ?>/4 sections completed</span>
            </div>
            <div class="summary-item">
                <label>⚡ Status</label>
                <span class="status-badge status-<?php echo $view_application['status']; ?>">
                    <?php echo ucfirst($view_application['status']); ?>
                </span>
            </div>
            <div class="summary-item">
                <label>📆 Training Date</label>
                <span>
                    <?php 
                    $training_date_info = getTrainingDateForDisplay($view_application);
                    
                    if ($training_date_info): ?>
                        <span class="<?php echo $training_date_info['class']; ?>">
                            📅 <?php echo date('M j, Y (l)', strtotime($training_date_info['date'])); ?>
                            <small style="display: block; color: #6c757d; font-size: 11px;">
                                <?php echo $training_date_info['source']; ?>
                            </small>
                        </span>
                    <?php else: ?>
                        <span class="vt-date-pending">⏳ Not Selected</span>
                    <?php endif; ?>
                </span>
            </div>
        </div>
    </div>
        
    <!-- VT Date Assignment Form -->
    <div class="form-container">
        <h3>📅 Training Date Management</h3>
        
        <?php
        // Get user-selected date from section 3 for display
        $user_selected_date = null;
        $user_selected_course = null;
        foreach ($application_sections as $section) {
            if ($section['section_number'] == 3) {
                $section_data = json_decode($section['section_data'], true);
                if (isset($section_data['training_start_date']) && !empty($section_data['training_start_date'])) {
                    $user_selected_date = $section_data['training_start_date'];
                }
                if (isset($section_data['training_duration']) && !empty($section_data['training_duration'])) {
                    $user_selected_course = $section_data['training_duration'];
                }
                break;
            }
        }
        ?>
        
        <div class="assignment-form-wrapper">
            <form method="POST" class="assignment-form">
                <input type="hidden" name="application_id" value="<?php echo $view_application['id']; ?>">
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="vt_date">Select Training Monday:</label>
                            <select id="vt_date" name="vt_date" class="form-control">
                                <option value="">-- Select Training Date --</option>
                                <?php
                                // Get next 12 Mondays
                                $current_date = new DateTime();
                                // Find next Monday
                                if ($current_date->format('N') != 1) {
                                    $current_date->modify('next monday');
                                }
                                
                                for ($i = 0; $i < 12; $i++) {
                                    $monday = $current_date->format('Y-m-d');
                                    
                                    // Check current count for this Monday
                                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM user_applications WHERE assigned_vt_date = ?");
                                    $stmt->execute(array($monday));
                                    $count_result = $stmt->fetch();
                                    $current_count = $count_result['count'];
                                    
                                    $is_full = $current_count >= 50;
                                    $display_text = $current_date->format('M j, Y') . " ({$current_count}/50)";
                                    
                                    if ($is_full) {
                                        $display_text .= " - FULL";
                                    }
                                    
                                    // Determine which date to select by default
                                    $selected = '';
                                    if (!empty($view_application['assigned_vt_date']) && $view_application['assigned_vt_date'] == $monday) {
                                        // Admin has assigned this date
                                        $selected = 'selected';
                                        $display_text .= " ✅ ADMIN ASSIGNED";
                                    } elseif (empty($view_application['assigned_vt_date']) && $user_selected_date == $monday) {
                                        // No admin assignment, show user's selection as default
                                        $selected = 'selected';
                                        $display_text .= " 👤 USER SELECTED (DEFAULT)";
                                    }
                                    
                                    echo "<option value='{$monday}' {$selected}" . ($is_full ? ' disabled' : '') . ">{$display_text}</option>";
                                    
                                    $current_date->modify('+1 week');
                                }
                                ?>
                            </select>
                        </div>
                        <?php if ($user_selected_date): ?>
                            <div style="margin-top: 10px; padding: 15px; background: #e3f2fd; border-radius: 8px; border-left: 4px solid #2196f3;">
                                <strong>👤 User's Default Selection:</strong><br>
                                📅 <strong><?php echo date('M j, Y (l)', strtotime($user_selected_date)); ?></strong>
                                <?php if ($user_selected_course): ?>
                                    <br>📚 <strong>Course:</strong> <?php echo htmlspecialchars($user_selected_course); ?>
                                <?php endif; ?>
                                <br><small style="color: #1976d2;">This is the default training date. You can change it using the dropdown above.</small>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="form-col">
                        <button type="submit" name="assign_vt_date" class="btn btn-primary assignment-btn">
                            📅 Update Training Date
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Application Sections Details -->
    <?php foreach ($application_sections as $section): 
        $section_data = json_decode($section['section_data'], true);
        if (!$section_data) continue;
        
        // Determine section title and icon
        $section_titles = array(
            1 => array('👤 Personal Information', 'personal-info'),
            2 => array('🎓 Course Information', 'course-info'),
            3 => array('📅 Training Details', 'training-details'),
            4 => array('📎 Document Upload', 'document-upload')
        );
        
        $section_title = isset($section_titles[$section['section_number']]) ? 
                        $section_titles[$section['section_number']][0] : 
                        'Section ' . $section['section_number'];
        $section_class = isset($section_titles[$section['section_number']]) ? 
                        $section_titles[$section['section_number']][1] : 
                        'general-section';
    ?>
        <div class="form-container section-details <?php echo $section_class; ?>">
            <div class="section-header">
                <h3><?php echo $section_title; ?></h3>
                <div class="section-status">
                    <span class="completion-badge">
                        ✅ Completed on <?php echo date('M j, Y g:i A', strtotime($section['completed_at'])); ?>
                    </span>
                </div>
            </div>
            
            <?php if ($section['section_number'] == 3): // Training Details - Show user's original selection ?>
                <?php if (isset($section_data['training_start_date'])): ?>
                    <div class="info-grid">
                        <div class="info-group">
                            <h4>📅 Training Schedule (User Selection)</h4>
                            <div class="info-row">
                                <label>Selected Training Start Date:</label>
                                <span class="info-value training-date">
                                    📅 <?php echo !empty($section_data['training_start_date']) ? date('M j, Y (l)', strtotime($section_data['training_start_date'])) : 'N/A'; ?>
                                    <?php 
                                    // Show current status
                                    if (!empty($section_data['training_start_date'])) {
                                        if (!empty($view_application['assigned_vt_date'])) {
                                            if ($section_data['training_start_date'] == $view_application['assigned_vt_date']) {
                                                echo '<small style="color: #28a745; display: block; margin-top: 3px;">✅ Currently Active Training Date</small>';
                                            } else {
                                                echo '<small style="color: #ffc107; display: block; margin-top: 3px;">⚠️ Admin Changed to: ' . date('M j, Y', strtotime($view_application['assigned_vt_date'])) . '</small>';
                                            }
                                        } else {
                                            echo '<small style="color: #17a2b8; display: block; margin-top: 3px;">👤 This is the current default training date</small>';
                                        }
                                    }
                                    ?>
                                </span>
                            </div>
                            <div class="info-row">
                                <label>Training Duration:</label>
                                <span class="info-value duration">
                                    ⏱️ <?php 
                                    if (isset($section_data['training_duration'])) {
                                        echo htmlspecialchars(str_replace('_', ' ', ucwords(str_replace('_', ' ', $section_data['training_duration'])))); 
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
            <?php elseif ($section['section_number'] == 1): // Personal Information ?>
                <div class="info-grid">
                    <div class="info-group">
                        <h4>👤 Basic Information</h4>
                        <div class="info-row">
                            <label>Full Name:</label>
                            <span class="info-value"><?php echo htmlspecialchars(isset($section_data['full_name']) ? $section_data['full_name'] : 'N/A'); ?></span>
                        </div>
                        <div class="info-row">
                            <label>Father/Guardian Name:</label>
                            <span class="info-value"><?php echo htmlspecialchars(isset($section_data['father_guardian_name']) ? $section_data['father_guardian_name'] : 'N/A'); ?></span>
                        </div>
                        <div class="info-row">
                            <label>Date of Birth:</label>
                            <span class="info-value">
                                <?php echo !empty($section_data['date_of_birth']) ? date('M j, Y', strtotime($section_data['date_of_birth'])) : 'N/A'; ?>
                                <?php if (!empty($section_data['date_of_birth'])): ?>
                                    <small>(Age: <?php echo date_diff(date_create($section_data['date_of_birth']), date_create('today'))->y; ?> years)</small>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="info-row">
                            <label>Gender:</label>
                            <span class="info-value"><?php echo ucfirst(isset($section_data['gender']) ? $section_data['gender'] : 'N/A'); ?></span>
                        </div>
                    </div>
                    
                    <div class="info-group">
                        <h4>📞 Contact Information</h4>
                        <div class="info-row">
                            <label>Mobile Number:</label>
                            <span class="info-value contact-info">
                                📱 <?php echo htmlspecialchars(isset($section_data['mobile']) ? $section_data['mobile'] : 'N/A'); ?></span>
                        </div>
                        <div class="info-row">
                            <label>WhatsApp Number:</label>
                            <span class="info-value contact-info">
                                💬 <?php echo htmlspecialchars(isset($section_data['whatsapp_number']) ? $section_data['whatsapp_number'] : 'N/A'); ?></span>
                        </div>
                        <div class="info-row">
                            <label>Email Address:</label>
                            <span class="info-value contact-info">
                                📧 <?php echo htmlspecialchars(isset($section_data['email']) ? $section_data['email'] : 'N/A'); ?></span>
                        </div>
                        <div class="info-row">
                            <label>Aadhaar Number:</label>
                            <span class="info-value">
                                🆔 <?php echo htmlspecialchars(isset($section_data['aadhaar_number']) ? $section_data['aadhaar_number'] : 'N/A'); ?></span>
                        </div>
                    </div>
                    
                    <div class="info-group address-group">
                        <h4>🏠 Address Information</h4>
                        <div class="info-row">
                            <label>Complete Address:</label>
                            <span class="info-value address-text"><?php echo htmlspecialchars(isset($section_data['address']) ? $section_data['address'] : 'N/A'); ?></span>
                        </div>
                        <div class="address-details">
                            <div class="info-row">
                                <label>City:</label>
                                <span class="info-value"><?php echo htmlspecialchars(isset($section_data['city']) ? $section_data['city'] : 'N/A'); ?></span>
                            </div>
                            <div class="info-row">
                                <label>State:</label>
                                <span class="info-value"><?php echo htmlspecialchars(isset($section_data['state']) ? $section_data['state'] : 'N/A'); ?></span>
                            </div>
                            <div class="info-row">
                                <label>PIN Code:</label>
                                <span class="info-value"><?php echo htmlspecialchars(isset($section_data['pincode']) ? $section_data['pincode'] : 'N/A'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
            <?php elseif ($section['section_number'] == 2): // Course Information ?>
                <div class="info-grid">
                    <div class="info-group">
                        <h4>🎓 Academic Details</h4>
                        <div class="info-row">
                            <label>Course Name:</label>
                            <span class="info-value course-name"><?php echo htmlspecialchars(isset($section_data['course_name']) ? $section_data['course_name'] : 'N/A'); ?></span>
                        </div>
                        <div class="info-row">
                            <label>Branch/Specialization:</label>
                            <span class="info-value"><?php echo htmlspecialchars(isset($section_data['branch']) ? $section_data['branch'] : 'N/A'); ?></span>
                        </div>
                    </div>
                    
                    <div class="info-group">
                        <h4>🏫 Institution Details</h4>
                        <div class="info-row">
                            <label>College/Institution Name:</label>
                            <span class="info-value institution-name"><?php echo htmlspecialchars(isset($section_data['college_name']) ? $section_data['college_name'] : 'N/A'); ?></span>
                        </div>
                        <div class="info-row">
                            <label>City:</label>
                            <span class="info-value"><?php echo htmlspecialchars(isset($section_data['city_name']) ? $section_data['city_name'] : 'N/A'); ?></span>
                        </div>
                    </div>
                </div>
                
            <?php elseif ($section['section_number'] == 4): // Document Upload ?>
                <?php if (isset($section_data['parents_working_bsp'])): ?>
                    <div class="info-grid">
                        <div class="info-group">
                            <h4>👨‍👩‍👧‍👦 Family Information</h4>
                            <div class="info-row">
                                <label>Parents Working in BSP:</label>
                                <span class="info-value <?php echo (isset($section_data['parents_working_bsp']) ? $section_data['parents_working_bsp'] : '') == 'yes' ? 'text-success' : 'text-info'; ?>">
                                    <?php echo ucfirst(isset($section_data['parents_working_bsp']) ? $section_data['parents_working_bsp'] : 'N/A'); ?>
                                    <?php if ((isset($section_data['parents_working_bsp']) ? $section_data['parents_working_bsp'] : '') == 'yes'): ?>
                                        ✅
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="info-group documents-group">
                            <h4>📎 Uploaded Documents</h4>
                            <?php if (isset($section_data['documents_uploaded']) && is_array($section_data['documents_uploaded'])): ?>
                                <div class="documents-list">
                                    <?php foreach ($section_data['documents_uploaded'] as $doc_type => $filename): ?>
                                        <div class="document-row">
                                            <label><?php echo ucwords(str_replace('_', ' ', $doc_type)); ?>:</label>
                                            <div class="document-info">
                                                <?php echo displayDocument($filename, $view_application['application_id'], $doc_type); ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
        
    <!-- Status Update Form -->
    <div class="form-container status-update-section">
        <h3>⚡ Application Status Management</h3>
        <div class="status-form-wrapper">
            <form method="POST" class="status-form">
                <input type="hidden" name="application_id" value="<?php echo $view_application['id']; ?>">
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="status">Current Status:</label>
                            <select id="status" name="status" class="form-control status-select">
                                <option value="submitted" <?php echo $view_application['status'] == 'submitted' ? 'selected' : ''; ?>>📤 Submitted (Under Review)</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <button type="submit" name="update_status" class="btn btn-warning status-btn">
                            ⚡ Update Status
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>

    <!-- Main Applications List View -->
    <style>
    /* Enhanced Application Management Styles */

    /* Quota Application Row Styling */
    .quota-application-row {
        background: linear-gradient(135deg, #fff5f5, #ffeaea) !important;
        border-left: 4px solid #e74c3c !important;
        transition: all 0.3s ease;
    }

    .quota-application-row:hover {
        background: linear-gradient(135deg, #fff0f0, #ffe0e0) !important;
        box-shadow: 0 2px 4px rgba(231, 76, 60, 0.3);
    }

    .regular-type {
        background: linear-gradient(135deg, #007bff, #0056b3);
        color: white;
        box-shadow: 0 2px 4px rgba(0, 123, 255, 0.3);
    }

    /* Status Badges */
    .status-quota-approved {
        background: linear-gradient(135deg, #28a745, #1e7e34);
        color: white;
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
        box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);
    }

    /* VT Date Styling */
    .vt-date-quota {
        color: #e74c3c !important;
        font-weight: bold;
        text-align: center;
    }

    .vt-date-assigned {
        color: #28a745 !important;
        font-weight: bold;
    }

    .vt-date-user-selected {
        color: #17a2b8 !important;
        font-weight: bold;
    }

    .vt-date-pending {
        color: #6c757d !important;
        font-style: italic;
    }

    /* Rest of existing styles remain the same */
    .management-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        flex-wrap: wrap;
        gap: 20px;
    }

    .action-buttons-left {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
    }

    .stats-summary {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
        align-items: center;
    }

    .stat-item {
        font-size: 14px;
        padding: 8px 15px;
        background: #f8f9fa;
        border-radius: 20px;
        border: 2px solid #e9ecef;
        transition: all 0.3s ease;
    }

    .quota-stat {
        background: linear-gradient(135deg, #fff5f5, #ffeaea);
        border-color: #e74c3c;
        color: #e74c3c;
        font-weight: 600;
    }

    .stat-item.status-submitted {
        background: #e7f3ff;
        color: #17a2b8;
        border-color: #b8daff;
    }

    .applications-table {
        font-size: 14px;
        width: 100%;
        border-collapse: collapse;
    }

    .applications-table th {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 15px 12px;
        font-weight: 600;
        text-align: left;
        border: none;
    }

    .applications-table td {
        padding: 15px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #e9ecef;
    }

    .application-row {
        transition: all 0.3s ease;
    }

    .application-row:hover {
        background: #f8f9ff;
    }

    .app-id {
        font-weight: bold;
        color: #2c3e50;
    }

    .progress-info {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .progress-text {
        font-size: 12px;
        color: #6c757d;
        font-weight: 600;
    }

    .progress-bar {
        width: 80px;
        height: 6px;
        background: #e9ecef;
        border-radius: 3px;
        overflow: hidden;
    }

    .progress-fill {
        height: 100%;
        background: linear-gradient(135deg, #28a745, #20c997);
        transition: width 0.3s ease;
        border-radius: 3px;
    }

    .status-badge {
        padding: 6px 12px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: bold;
        text-align: center;
        display: inline-block;
        min-width: 80px;
    }

    .status-submitted {
        background: linear-gradient(135deg, #17a2b8, #138496);
        color: white;
    }

    .btn-sm {
        padding: 8px 16px;
        font-size: 12px;
        border-radius: 6px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .btn-view {
        background: linear-gradient(135deg, #007bff, #0056b3);
        color: white;
        text-decoration: none;
        border: none;
    }

    .btn-view:hover {
        background: linear-gradient(135deg, #0056b3, #004085);
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0, 123, 255, 0.3);
        text-decoration: none;
        color: white;
    }

    .quota-view-btn {
        background: linear-gradient(135deg, #e74c3c, #c0392b);
        color: white;
        text-decoration: none;
        border-radius: 6px;
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 600;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }

    .quota-view-btn:hover {
        background: linear-gradient(135deg, #c0392b, #a93226);
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(231, 76, 60, 0.3);
        text-decoration: none;
        color: white;
    }

    .form-container {
        background: #ffffff;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        margin-bottom: 25px;
        border: 1px solid #f1f3f4;
    }

    .table-container {
        background: #ffffff;
        border-radius: 15px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        overflow: hidden;
        margin-bottom: 25px;
        border: 1px solid #f1f3f4;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 20px;
        margin-bottom: 0;
        font-size: 14px;
        font-weight: 600;
        line-height: 1.42857143;
        text-align: center;
        white-space: nowrap;
        vertical-align: middle;
        cursor: pointer;
        border: none;
        border-radius: 8px;
        text-decoration: none;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .btn-primary {
        background: linear-gradient(135deg, #007bff, #0056b3);
        color: white;
        box-shadow: 0 3px 10px rgba(0, 123, 255, 0.3);
    }

    .btn-primary:hover {
        background: linear-gradient(135deg, #0056b3, #004085);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
        text-decoration: none;
        color: white;
    }

    .btn-secondary {
        background: linear-gradient(135deg, #6c757d, #545b62);
        color: white;
        box-shadow: 0 3px 10px rgba(108, 117, 125, 0.3);
    }

    .btn-danger {
        background: linear-gradient(135deg, #e74c3c, #c0392b);
        color: white;
        box-shadow: 0 3px 10px rgba(231, 76, 60, 0.3);
    }

    .alert {
        padding: 15px 20px;
        margin-bottom: 20px;
        border: 1px solid transparent;
        border-radius: 8px;
        position: relative;
        overflow: hidden;
    }

    .alert-success {
        color: #155724;
        background: linear-gradient(135deg, #d4edda, #c3e6cb);
        border-color: #c3e6cb;
    }

    .alert-error {
        color: #721c24;
        background: linear-gradient(135deg, #f8d7da, #f5c6cb);
        border-color: #f5c6cb;
    }

    .quota-flag {
        color: #e74c3c;
        font-weight: bold;
        margin-right: 8px;
        font-size: 1.1rem;
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0% { opacity: 1; }
        50% { opacity: 0.7; }
        100% { opacity: 1; }
    }

    .student-info {
        display: flex;
        flex-direction: column;
        gap: 3px;
    }

    .quota-student-name {
        color: #e74c3c !important;
        font-weight: 700;
    }

    .student-email {
        color: #6c757d;
        font-size: 0.85rem;
    }

    .quota-badge {
        background: linear-gradient(135deg, #e74c3c, #c0392b);
        color: white;
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 10px;
        font-weight: 700;
        align-self: flex-start;
        margin-top: 2px;
    }

    .type-badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        text-align: center;
        display: inline-block;
    }

    .quota-type {
        background: linear-gradient(135deg, #e74c3c, #c0392b);
        color: white;
        box-shadow: 0 2px 8px rgba(231, 76, 60, 0.2);
    }

    .no-data {
        text-align: center;
        padding: 40px;
    }

    .no-applications {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
    }

    .no-applications h4 {
        color: #6c757d;
        margin: 0;
        font-size: 1.3rem;
    }

    .no-applications p {
        color: #6c757d;
        font-size: 14px;
        margin: 0;
    }
    </style>

    <div class="form-container">
        <h2>📋 User Applications Management</h2>
        
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        
        <div class="management-actions">
            <div class="action-buttons-left">
                <a href="?page=admin_quota" class="btn btn-danger">🚩 Manage Quota Students</a>
                <!-- Modified Export Excel button to use separate export script -->
                <button onclick="openExportModal()" class="btn btn-success">📊 Export Excel</button>
            </div>
            <div class="stats-summary">
                <span class="stat-item">
                    <strong>Total Applications:</strong> <?php echo (count($regular_applications) + count($quota_applications)); ?>
                </span>
            </div>
        </div>
    </div>

    <div class="table-container">
        <table class="applications-table">
            <thead>
                <tr>
                    <th>📋 Application ID</th>
                    <th>👤 Student Name</th>
                    <th>📧 Type</th>
                    <th>⚡ Status</th>
                    <th>📈 Progress</th>
                    <th>📅 Training Date</th>
                    <th>📅 Created</th>
                    <th>🔧 Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($quota_applications)): ?>
                    <?php foreach ($quota_applications as $app): ?>
                        <tr class="quota-application-row">
                            <td>
                                <span class="quota-flag">🚩</span>
                                <strong><?php echo htmlspecialchars($app['application_id']); ?></strong>
                            </td>
                            <td>
                                <div class="student-info">
                                    <strong class="quota-student-name">
                                        <?php echo htmlspecialchars($app['full_name']); ?>
                                    </strong>
                                    <span class="quota-badge">QUOTA</span>
                                </div>
                                <small class="student-email"><?php echo htmlspecialchars($app['email']); ?></small>
                            </td>
                            <td>
                                <div class="type-badge quota-type">
                                    🚩 Management Quota
                                </div>
                            </td>
                            <td>
                                <span class="status-badge status-quota-approved">
                                    ✅ Auto-Approved
                                </span>
                            </td>
                            <td>
                                <div class="progress-info">
                                    <span class="progress-text">4/4</span>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: 100%; background: #28a745;"></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="vt-date-quota">
                                    📅 <?php echo date('M j, Y', strtotime($app['training_start_date'])); ?>
                                    <small style="color: #e74c3c; font-weight: bold; display: block;">🚩 Quota Confirmed</small>
                                </div>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($app['created_at'])); ?></td>
                            <td>
                                <a href="?page=applications&view_quota=<?php echo urlencode($app['application_id']); ?>" 
                                   class="btn btn-sm quota-view-btn">
                                    👁️ View Details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <?php if (!empty($regular_applications)): ?>
                    <?php foreach ($regular_applications as $application): ?>
                        <tr class="application-row">
                            <td class="app-id">
                                <strong><?php echo htmlspecialchars($application['application_id']); ?></strong>
                            </td>
                            <td>
                                <div class="student-info">
                                    <?php echo htmlspecialchars($application['username']); ?>
                                </div>
                                <small class="student-email"><?php echo htmlspecialchars($application['email']); ?></small>
                            </td>
                            <td>
                                <div class="type-badge regular-type">
                                    📝 Regular Application
                                </div>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $application['status']; ?>">
                                    <?php 
                                    $status_icons = array(
                                        'submitted' => '📤'
                                    );
                                    echo (isset($status_icons[$application['status']]) ? $status_icons[$application['status']] : '') . ' ' . ucfirst($application['status']); 
                                    ?>
                                </span>
                            </td>
                            <td class="progress-cell">
                                <div class="progress-info">
                                    <span class="progress-text"><?php echo $application['current_section']; ?>/<?php echo $application['total_sections']; ?></span>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo ($application['current_section'] / $application['total_sections']) * 100; ?>%"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="vt-date-cell">
                                <?php 
                                $training_date_info = getTrainingDateForDisplay($application);
                                
                                if ($training_date_info): ?>
                                    <span class="<?php echo $training_date_info['class']; ?>">
                                        📅 <?php echo date('M j, Y', strtotime($training_date_info['date'])); ?>
                                        <small style="display: block; font-size: 10px; color: #6c757d;">
                                            <?php echo date('(l)', strtotime($training_date_info['date'])); ?> - <?php echo $training_date_info['source']; ?>
                                        </small>
                                    </span>
                                <?php else: ?>
                                    <span class="vt-date-pending">⏳ Not Selected</span>
                                <?php endif; ?>
                            </td>
                            <td class="date-cell"><?php echo date('M j, Y', strtotime($application['created_at'])); ?></td>
                            <td class="actions-cell">
                                <a href="?page=applications&view_app=<?php echo $application['id']; ?>" class="btn btn-sm btn-view">
                                    👁️ View Details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php if (empty($quota_applications)): ?>
                        <tr>
                            <td colspan="8" class="no-data">
                                <div class="no-applications">
                                    <h4>🔭 No Applications Found</h4>
                                    <p>No user applications have been submitted yet.</p>
                                    <a href="?page=admin_quota" class="btn btn-primary" style="margin-top: 15px;">
                                        🚩 Add Management Quota Students
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>

<script>
function viewQuotaApplication(applicationId) {
    window.location.href = '?page=applications&view_quota=' + encodeURIComponent(applicationId);
}
</script>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Management - BSP Industrial Training</title>
    <style>
        /* ... existing styles ... */
        
        /* Added styles for export modal */
        .export-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .export-modal-content {
            background-color: #fefefe;
            margin: 5% auto;
            padding: 30px;
            border-radius: 10px;
            width: 80%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .export-close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            line-height: 1;
        }
        
        .export-close:hover {
            color: #000;
        }
        
        .date-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .date-item {
            padding: 15px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            background: white;
        }
        
        .date-item:hover {
            border-color: #3498db;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .date-item.selected {
            border-color: #27ae60;
            background: #d4edda;
            color: #155724;
        }
        
        .date-item.no-students {
            background: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
            opacity: 0.6;
        }
        
        .date-item.no-students:hover {
            transform: none;
            border-color: #ecf0f1;
            box-shadow: none;
        }
        
        .date-text {
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 5px;
        }
        
        .student-count {
            font-size: 0.9rem;
            color: #7f8c8d;
        }
        
        .export-btn-primary {
            background: #27ae60;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 20px;
        }
        
        .export-btn-primary:hover {
            background: #219a52;
        }
        
        .export-btn-primary:disabled {
            background: #95a5a6;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <h1>📋 Application Management System</h1>
            <div class="admin-nav">
                <a href="?page=dashboard" class="nav-link">🏠 Dashboard</a>
                <a href="?page=applications" class="nav-link active">📋 Applications</a>
                <a href="?page=admin_quota" class="nav-link">🚩 Quota Management</a>
                <a href="?page=logout" class="nav-link">🚪 Logout</a>
            </div>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        
        <div class="management-actions">
            <div class="action-buttons-left">
                <a href="?page=admin_quota" class="btn btn-danger">🚩 Manage Quota Students</a>
                <!-- Added Export Excel button -->
                <button onclick="openExportModal()" class="btn btn-success">📊 Export Excel</button>
            </div>
        </div>
    </div>


    <!-- Added Export Modal -->
    <div id="exportModal" class="export-modal">
        <div class="export-modal-content">
            <span class="export-close" onclick="closeExportModal()">&times;</span>
            <h2>📊 Export Students to Excel</h2>
            <p>Select a training date to export student data for that particular date:</p>
            
            <div class="date-grid" id="dateGrid">
                <!-- Dates will be populated by JavaScript -->
            </div>
            
            <div style="margin-top: 20px; text-align: center;">
                <button type="button" class="export-btn-primary" id="exportButton" onclick="exportSelectedDate()" disabled>
                    📊 Export Selected Date
                </button>
            </div>
        </div>
    </div>

    <script>
        var trainingDates = <?php echo json_encode(getTrainingDatesWithCounts($pdo)); ?>;
        var selectedDate = '';
        
        function openExportModal() {
            document.getElementById('exportModal').style.display = 'block';
            populateDateGrid();
        }
        
        function closeExportModal() {
            document.getElementById('exportModal').style.display = 'none';
            selectedDate = '';
            document.getElementById('exportButton').disabled = true;
        }
        
        function populateDateGrid() {
            var dateGrid = document.getElementById('dateGrid');
            dateGrid.innerHTML = '';
            
            if (Object.keys(trainingDates).length === 0) {
                dateGrid.innerHTML = '<p style="text-align: center; color: #666;">No training dates with student applications found.</p>';
                return;
            }
            
            for (var date in trainingDates) {
                var count = trainingDates[date];
                var dateButton = document.createElement('div');
                dateButton.className = 'date-option';
                dateButton.onclick = function(d) { return function() { selectDate(d); }; }(date);
                dateButton.innerHTML = '<strong>' + formatDate(date) + '</strong><br><small>' + count + ' students</small>';
                dateGrid.appendChild(dateButton);
            }
        }
        
        function selectDate(date) {
            // Remove previous selection
            var options = document.querySelectorAll('.date-option');
            options.forEach(function(option) {
                option.classList.remove('selected');
            });
            
            // Add selection to clicked option
            event.target.classList.add('selected');
            selectedDate = date;
            document.getElementById('exportButton').disabled = false;
        }
        
        function exportSelectedDate() {
            if (selectedDate) {
                window.open('export_excel.php?date=' + encodeURIComponent(selectedDate), '_blank');
                closeExportModal();
            }
        }
        
        function formatDate(dateStr) {
            var date = new Date(dateStr);
            return date.toLocaleDateString('en-US', { 
                weekday: 'short', 
                year: 'numeric', 
                month: 'short', 
                day: 'numeric' 
            });
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            var modal = document.getElementById('exportModal');
            if (event.target == modal) {
                closeExportModal();
            }
        }
    </script>

    <style>
    /* Export Modal Styles */
    .export-modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
    }
    
    .export-modal-content {
        background-color: #fefefe;
        margin: 5% auto;
        padding: 30px;
        border: none;
        border-radius: 10px;
        width: 80%;
        max-width: 600px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.3);
    }
    
    .export-close {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        line-height: 1;
    }
    
    .export-close:hover {
        color: #000;
    }
    
    .date-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 15px;
        margin: 20px 0;
        max-height: 400px;
        overflow-y: auto;
    }
    
    .date-option {
        padding: 15px;
        border: 2px solid #ddd;
        border-radius: 8px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        background: #f9f9f9;
    }
    
    .date-option:hover {
        border-color: #007bff;
        background: #e3f2fd;
        transform: translateY(-2px);
    }
    
    .date-option.selected {
        border-color: #28a745;
        background: #d4edda;
        color: #155724;
    }
    
    .export-btn-primary {
        background: #28a745;
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 5px;
        cursor: pointer;
        font-size: 16px;
        transition: background 0.3s ease;
    }
    
    .export-btn-primary:hover:not(:disabled) {
        background: #218838;
    }
    
    .export-btn-primary:disabled {
        background: #6c757d;
        cursor: not-allowed;
    }
    </style>
