<?php
/**
 * =================================================================
 * INTEGRATION HOOKS FOR AUTO-EXPORT SYSTEM
 * =================================================================
 * Add these code snippets to your existing section files to enable
 * automatic export when each section is completed
 * =================================================================
 */

/**
 * STEP 1: Add this to the top of each section file (after session_start)
 * Include the export system
 */
require_once 'user_export_system.php';

/**
 * STEP 2: Integration for section_1.php
 * Add this code after successful form submission in section_1.php
 */

// In section_1.php - ADD THIS AFTER SUCCESSFUL DATABASE SAVE
if (isset($success_message)) {
    // Auto-export user data after section 1 completion
    if (isset($user_application['id']) && isset($user_application['application_id'])) {
        autoExportUserData($user_application['id'], $user_application['application_id']);
        logActivity("Auto-exported data for application {$user_application['application_id']} after Section 1 completion");
    }
}

/**
 * STEP 3: Integration for section_2.php
 * Add this code after successful form submission in section_2.php
 */

// In section_2.php - ADD THIS AFTER SUCCESSFUL DATABASE SAVE
if (isset($success_message)) {
    // Auto-export user data after section 2 completion
    if (isset($user_application['id']) && isset($user_application['application_id'])) {
        autoExportUserData($user_application['id'], $user_application['application_id']);
        logActivity("Auto-exported data for application {$user_application['application_id']} after Section 2 completion");
    }
}

/**
 * STEP 4: Integration for section_3.php
 * Add this code after successful form submission in section_3.php
 */

// In section_3.php - ADD THIS AFTER SUCCESSFUL DATABASE SAVE
if (isset($success_message)) {
    // Auto-export user data after section 3 completion
    if (isset($user_application['id']) && isset($user_application['application_id'])) {
        autoExportUserData($user_application['id'], $user_application['application_id']);
        logActivity("Auto-exported data for application {$user_application['application_id']} after Section 3 completion");
    }
}

/**
 * STEP 5: Integration for section_4.php
 * Add this code after successful document upload and final submission
 */

// In section_4.php - ADD THIS AFTER SUCCESSFUL DOCUMENT UPLOAD
if ($show_success || isset($success_message)) {
    // Final auto-export after all sections completed
    if (isset($user_application['id']) && isset($user_application['application_id'])) {
        autoExportUserData($user_application['id'], $user_application['application_id']);
        logActivity("Final auto-export for application {$user_application['application_id']} - All sections completed");
        
        // Optional: Send confirmation email with export data
        sendApplicationCompleteEmail($user_application['application_id']);
    }
}

/**
 * UPDATED section_1.php with integrated export
 * Replace your existing section_1.php form processing with this:
 */
?>

<!-- UPDATED SECTION_1.PHP CODE -->
<?php
// Include export system
require_once 'user_export_system.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_section_1'])) {
    $form_data = [
        'full_name' => strtoupper(sanitize($_POST['full_name'])),
        'father_guardian_name' => strtoupper(sanitize($_POST['father_guardian_name'])),
        'date_of_birth' => $_POST['date_of_birth'],
        'gender' => $_POST['gender'],
        'mobile' => sanitize($_POST['mobile']),
        'whatsapp_number' => sanitize($_POST['whatsapp_number']),
        'email' => sanitize($_POST['email']),
        'aadhaar_number' => sanitize($_POST['aadhaar_number']),
        'address' => strtoupper(sanitize($_POST['address'])),
        'city' => strtoupper(sanitize($_POST['city'])),
        'state' => strtoupper(sanitize($_POST['state'])),
        'pincode' => sanitize($_POST['pincode'])
    ];
    
    // Validate Aadhaar number
    $aadhaar_clean = preg_replace('/\s/', '', $form_data['aadhaar_number']);
    if (!preg_match('/^\d{12}$/', $aadhaar_clean)) {
        $error_message = "Please enter a valid 12-digit Aadhaar number.";
    } else {
        $form_data['aadhaar_number'] = $aadhaar_clean;
        
        // Validate mobile numbers
        if (empty($form_data['mobile']) || !preg_match('/^[6-9]\d{9}$/', $form_data['mobile'])) {
            $error_message = "Please enter a valid Indian mobile number (10 digits starting with 6-9).";
        } elseif (empty($form_data['whatsapp_number']) || !preg_match('/^[6-9]\d{9}$/', $form_data['whatsapp_number'])) {
            $error_message = "Please enter a valid WhatsApp number (10 digits starting with 6-9).";
        } else {
            try {
                $pdo->beginTransaction();
                
                // Check if section 1 already exists
                $stmt = $pdo->prepare("SELECT id FROM form_sections WHERE application_id = ? AND section_number = 1");
                $stmt->execute([$user_application['id']]);
                $existing_section = $stmt->fetch();
                
                if ($existing_section) {
                    // Update existing section
                    $stmt = $pdo->prepare("UPDATE form_sections SET section_data = ?, completed = 1, completed_at = NOW() WHERE id = ?");
                    $stmt->execute([json_encode($form_data), $existing_section['id']]);
                } else {
                    // Insert new section
                    $stmt = $pdo->prepare("INSERT INTO form_sections (application_id, section_number, section_data, completed, completed_at) VALUES (?, 1, ?, 1, NOW())");
                    $stmt->execute([$user_application['id'], json_encode($form_data)]);
                }
                
                // Update current section to 2
                $stmt = $pdo->prepare("UPDATE user_applications SET current_section = GREATEST(current_section, 2) WHERE id = ?");
                $stmt->execute([$user_application['id']]);
                
                $pdo->commit();
                
                $success_message = "Personal information saved successfully!";
                
                // 🚀 AUTO-EXPORT INTEGRATION
                autoExportUserData($user_application['id'], $user_application['application_id']);
                logActivity("Auto-exported data for application {$user_application['application_id']} after Section 1 completion");
                
                // Refresh the page to update progress
                echo "<script>setTimeout(() => { location.reload(); }, 1500);</script>";
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error_message = "Database error: " . $e->getMessage();
                logActivity("Section 1 save error for application {$user_application['application_id']}: " . $e->getMessage(), 'ERROR');
            }
        }
    }
}
?>

<?php
/**
 * UPDATED section_4.php with integrated export
 * Add this to your section_4.php after successful document upload:
 */

// After successful document upload in section_4.php
if ($upload_success && !$error_message) {
    try {
        $pdo->beginTransaction();
        
        // ... existing document upload code ...
        
        $pdo->commit();
        
        // Set success session
        $_SESSION['section_4_success'] = true;
        $_SESSION['section_4_message'] = "✅ Documents uploaded successfully!";
        
        // 🚀 FINAL AUTO-EXPORT INTEGRATION
        autoExportUserData($user_application['id'], $user_application['application_id']);
        logActivity("Final auto-export for application {$user_application['application_id']} - All sections completed");
        
        // Optional: Send completion notification email
        sendApplicationCompleteEmail($user_application['application_id']);
        
        session_write_close();
        
        // Redirect
        $redirect_url = (isset($_SERVER['HTTPS']) ? "https://" : "http://") . 
                      $_SERVER['HTTP_HOST'] . 
                      strtok($_SERVER['REQUEST_URI'], '?') . 
                      '?tab=4&success=1';
        header("Location: $redirect_url");
        exit();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = "Error: " . $e->getMessage();
        logActivity("Section 4 final submission error for application {$user_application['application_id']}: " . $e->getMessage(), 'ERROR');
    }
}

/**
 * Optional: Email notification function
 */
function sendApplicationCompleteEmail($application_id) {
    try {
        // Get user's export data
        $exportData = getUserExportData($application_id);
        
        if (!$exportData || !$exportData['email']) {
            return false;
        }
        
        $to = $exportData['email'];
        $name = $exportData['full_name'];
        $subject = "Application Submitted Successfully - " . $application_id;
        
        $message = "
        <html>
        <head>
            <title>Application Confirmation</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #3498db; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f9f9f9; padding: 20px; border-radius: 0 0 8px 8px; }
                .success-badge { background: #27ae60; color: white; padding: 10px 20px; border-radius: 20px; display: inline-block; margin: 10px 0; }
                .info-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                .info-table th, .info-table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
                .info-table th { background: #34495e; color: white; }
                .footer { text-align: center; margin-top: 20px; color: #7f8c8d; font-size: 0.9rem; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🎉 Application Successfully Submitted!</h1>
                </div>
                <div class='content'>
                    <p>Dear <strong>{$name}</strong>,</p>
                    <p>Congratulations! Your industrial training application has been successfully submitted and processed.</p>
                    
                    <div class='success-badge'>
                        ✅ Application ID: {$application_id}
                    </div>
                    
                    <table class='info-table'>
                        <tr><th>Field</th><th>Details</th></tr>
                        <tr><td>Full Name</td><td>{$exportData['full_name']}</td></tr>
                        <tr><td>Course</td><td>{$exportData['course_name']}</td></tr>
                        <tr><td>Branch</td><td>{$exportData['branch']}</td></tr>
                        <tr><td>Training Start Date</td><td>" . date('F j, Y', strtotime($exportData['training_start_date'])) . "</td></tr>
                        <tr><td>Training Duration</td><td>" . str_replace('_', ' ', ucwords($exportData['training_duration'], '_')) . "</td></tr>
                        <tr><td>College</td><td>{$exportData['college_name']}</td></tr>
                        <tr><td>Mobile</td><td>{$exportData['mobile']}</td></tr>
                        <tr><td>Email</td><td>{$exportData['email']}</td></tr>
                    </table>
                    
                    <h3>📋 What's Next?</h3>
                    <ul>
                        <li>Keep this email for your records</li>
                        <li>You will receive further communication regarding training schedule</li>
                        <li>Prepare original documents for verification during reporting</li>
                        <li>Contact us if you have any questions: [Your Contact Info]</li>
                    </ul>
                    
                    <div class='footer'>
                        <p>This is an automated email. Please do not reply to this message.</p>
                        <p><strong>Industrial Training System</strong> | Generated on " . date('F j, Y \a\t g:i A') . "</p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: Industrial Training System <noreply@yourcompany.com>" . "\r\n";
        
        $emailSent = mail($to, $subject, $message, $headers);
        
        if ($emailSent) {
            logActivity("Application completion email sent to {$to} for application {$application_id}");
        } else {
            logActivity("Failed to send application completion email to {$to} for application {$application_id}", 'ERROR');
        }
        
        return $emailSent;
        
    } catch (Exception $e) {
        logActivity("Error sending application completion email for {$application_id}: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * ADMIN DASHBOARD INTEGRATION
 * Add this to your admin dashboard to view export statistics
 */
function renderExportDashboard() {
    $stats = getExportStatistics();
    
    if (!$stats) {
        echo "<div class='alert alert-error'>Unable to load export statistics.</div>";
        return;
    }
    
    echo "
    <div class='export-dashboard'>
        <h2>📊 Export System Dashboard</h2>
        
        <div class='stats-cards'>
            <div class='stat-card'>
                <div class='stat-number'>{$stats['total_exported']}</div>
                <div class='stat-label'>Total Exported</div>
            </div>
            <div class='stat-card completed'>
                <div class='stat-number'>{$stats['completed_applications']}</div>
                <div class='stat-label'>Completed</div>
            </div>
            <div class='stat-card pending'>
                <div class='stat-number'>{$stats['pending_applications']}</div>
                <div class='stat-label'>Pending</div>
            </div>
        </div>
        
        <div class='export-actions'>
            <a href='?export_csv=1' class='btn btn-primary'>📥 Download CSV Report</a>
            <a href='?export_all=1' class='btn btn-success'>🔄 Refresh All Exports</a>
            <a href='user_export_system.php' class='btn btn-info'>📈 Detailed Analytics</a>
        </div>
    </div>
    
    <style>
        .export-dashboard { margin: 20px 0; }
        .stats-cards { display: flex; gap: 20px; margin: 20px 0; }
        .stat-card { background: #3498db; color: white; padding: 20px; border-radius: 8px; text-align: center; flex: 1; }
        .stat-card.completed { background: #27ae60; }
        .stat-card.pending { background: #f39c12; }
        .stat-number { font-size: 2rem; font-weight: bold; }
        .stat-label { font-size: 0.9rem; opacity: 0.9; }
        .export-actions { display: flex; gap: 15px; margin: 20px 0; }
        .btn { padding: 10px 20px; background: #3498db; color: white; text-decoration: none; border-radius: 5px; font-weight: 600; }
        .btn-success { background: #27ae60; }
        .btn-info { background: #17a2b8; }
    </style>
    ";
}

/**
 * CRON JOB SETUP (Optional)
 * Add this to a cron job to regularly export and backup user data
 */
function cronExportJob() {
    try {
        // Export all users
        $result = exportAllUsers();
        
        if ($result) {
            logActivity("Cron export completed: {$result['exported']} exported, {$result['errors']} errors");
            
            // Optional: Generate daily CSV backup
            $filename = 'daily_backup_' . date('Y-m-d') . '.csv';
            generateCSVExport($filename);
            
            return true;
        } else {
            logActivity("Cron export failed", 'ERROR');
            return false;
        }
        
    } catch (Exception $e) {
        logActivity("Cron export error: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * DATABASE BACKUP INTEGRATION
 * Add this function to create periodic backups of export data
 */
function backupExportData($backupDir = 'backups/') {
    try {
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }
        
        $filename = $backupDir . 'export_backup_' . date('Y-m-d_H-i-s') . '.sql';
        $mysqli = getDatabaseConnection();
        
        // Get table structure
        $result = $mysqli->query("SHOW CREATE TABLE export_user");
        $createTable = $result->fetch_assoc();
        
        $backup = "-- Export User Data Backup\n";
        $backup .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n\n";
        $backup .= $createTable['Create Table'] . ";\n\n";
        
        // Get all data
        $result = $mysqli->query("SELECT * FROM export_user ORDER BY export_date DESC");
        
        while ($row = $result->fetch_assoc()) {
            $values = array_map(function($value) use ($mysqli) {
                return $value === null ? 'NULL' : "'" . $mysqli->real_escape_string($value) . "'";
            }, array_values($row));
            
            $backup .= "INSERT INTO export_user VALUES (" . implode(', ', $values) . ");\n";
        }
        
        file_put_contents($filename, $backup);
        
        logActivity("Export data backup created: $filename");
        return $filename;
        
    } catch (Exception $e) {
        logActivity("Backup error: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * USAGE EXAMPLES:
 * 
 * 1. In your admin panel:
 *    renderExportDashboard();
 * 
 * 2. To manually export a single user:
 *    exportSingleUser($user_application_id);
 * 
 * 3. To get export statistics:
 *    $stats = getExportStatistics();
 * 
 * 4. To download CSV:
 *    generateCSVExport();
 * 
 * 5. To backup data:
 *    backupExportData();
 */

?>