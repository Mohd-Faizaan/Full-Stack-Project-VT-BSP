<?php
require_once __DIR__ . '/functions.php';

// If coming back, clear the selected date from session
if (isset($_GET['clear_session'])) {
    unset($_SESSION['quota_selected_date']);
}

// Handle success message from URL
$success_message = '';
if (isset($_GET['success']) && isset($_GET['app_id'])) {
    $app_id = htmlspecialchars($_GET['app_id']);
    $success_message = "Admin quota student successfully added! Application ID: $app_id";
}

// Generate 12 upcoming Mondays for date selection
$available_dates = [];
$start_date = new DateTime('next Monday');

for ($i = 0; $i < 12; $i++) {
    $monday_date = clone $start_date;
    $monday_date->modify('+' . ($i * 7) . ' days');
    $date_string = $monday_date->format('Y-m-d');
    $quota_count = getQuotaCountForDateAdmin($date_string);
    $is_full = ($quota_count >= 20);
    
    $available_dates[] = [
        'date' => $date_string,
        'formatted' => $monday_date->format('M j, Y'),
        'day_name' => $monday_date->format('l'),
        'count' => $quota_count,
        'is_full' => $is_full,
        'available_seats' => (20 - $quota_count)
    ];
}

$all_applications = getQuotaApplicationsByDateAdmin();

?>
<!-- Removed standalone HTML structure and converted to content fragment -->
<style>
    /* Updated styles to work within dashboard container instead of standalone page */
    .admin-container { 
        max-width: 100%; 
        margin: 0; 
        background: transparent; 
        backdrop-filter: none;
        border-radius: 0; 
        box-shadow: none;
        overflow: visible;
        border: none;
        padding: 0;
    }
    
    .admin-header { 
        background: linear-gradient(135deg, #1e293b 0%, #334155 100%); 
        color: white; 
        padding: 30px; 
        text-align: center;
        position: relative;
        overflow: hidden;
        border-radius: 12px;
        margin-bottom: 30px;
    }
    
    .admin-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.05)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
        opacity: 0.3;
    }
    
    .admin-header h1 { 
        font-size: 2.2rem; 
        font-weight: 700; 
        margin-bottom: 12px;
        position: relative;
        z-index: 1;
        text-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .admin-header p {
        font-size: 1.1rem;
        opacity: 0.9;
        position: relative;
        z-index: 1;
    }
    
    .admin-content { 
        padding: 0; 
    }
    
    .alert { 
        padding: 20px 24px; 
        margin-bottom: 24px; 
        border-radius: 12px; 
        font-weight: 600;
        border: 1px solid transparent;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .alert::before {
        content: '✓';
        font-size: 1.2rem;
    }
    
    .alert-success { 
        background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%); 
        color: #155724;
        border-color: rgba(21, 87, 36, 0.1);
    }
    
    .alert-info { 
        background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%); 
        color: #0c5460;
        border-color: rgba(12, 84, 96, 0.1);
    }
    
    .alert-info::before {
        content: 'ℹ';
    }
    
    .section-title { 
        font-size: 1.8rem; 
        font-weight: 700; 
        color: #1a202c; 
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .quota-calendar-grid { 
        display: grid; 
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); 
        gap: 20px; 
        margin-bottom: 40px;
    }
    
    .quota-calendar-item { 
        border: 2px solid #e2e8f0; 
        padding: 24px; 
        border-radius: 16px; 
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); 
        cursor: pointer;
        position: relative;
        overflow: hidden;
    }
    
    .quota-calendar-item::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #3b82f6, #2563eb);
        transform: scaleX(0);
        transition: transform 0.3s ease;
    }
    
    .quota-calendar-item:hover { 
        border-color: #3b82f6; 
        transform: translateY(-2px); 
        box-shadow: 0 8px 20px rgba(59, 130, 246, 0.15); 
    }
    
    .quota-calendar-item:hover::before {
        transform: scaleX(1);
    }
    
    .quota-calendar-item.quota-full { 
        opacity: 0.6; 
        background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
        cursor: not-allowed; 
        border-color: #cbd5e0;
    }
    
    .quota-calendar-item.quota-full:hover {
        transform: none;
        box-shadow: none;
    }
    
    .date-display { 
        font-weight: 700; 
        font-size: 1.3rem; 
        color: #1a202c;
        margin-bottom: 4px;
    }
    
    .day-name { 
        font-size: 0.9rem; 
        color: #64748b; 
        text-transform: uppercase;
        font-weight: 600;
        letter-spacing: 0.5px;
    }
    
    .seats-info { 
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        padding: 14px; 
        border-radius: 10px; 
        text-align: center; 
        margin-top: 16px;
        border: 1px solid #e2e8f0;
    }
    
    .quota-available-text { 
        color: #059669; 
        font-weight: 700;
        font-size: 0.9rem;
    }
    
    .quota-full-text { 
        color: #dc2626; 
        font-weight: 700;
        font-size: 0.9rem;
    }
    
    .current-quota-section { 
        margin-top: 48px; 
    }
    
    .quota-date-group { 
        margin-bottom: 32px; 
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px; 
        padding: 28px; 
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        border: 1px solid #e2e8f0;
    }
    
    .quota-date-header { 
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
        margin-bottom: 20px; 
        padding-bottom: 16px; 
        border-bottom: 2px solid #e2e8f0;
    }
    
    .quota-date-title { 
        font-size: 1.3rem; 
        font-weight: 700; 
        color: #1a202c;
    }
    
    .quota-count-badge { 
        background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); 
        color: white; 
        padding: 10px 18px; 
        border-radius: 50px; 
        font-weight: 700;
        font-size: 0.9rem;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3); 
    }
    
    .student-list { 
        display: grid; 
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); 
        gap: 16px; 
    }
    
    .student-item { 
        background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%);
        padding: 20px; 
        border-radius: 12px; 
        border-left: 4px solid #10b981;
        border: 1px solid #e2e8f0;
        transition: all 0.2s ease;
    }
    
    .student-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.08);
    }
    
    .student-name { 
        font-weight: 700; 
        color: #1a202c;
        font-size: 1.1rem;
        margin-bottom: 8px;
    }
    
    .student-course {
        color: #4a5568;
        margin-bottom: 12px;
        font-weight: 500;
    }
    
    .student-id { 
        background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e0 100%);
        padding: 6px 12px; 
        border-radius: 8px; 
        font-family: 'SF Mono', 'Monaco', 'Inconsolata', 'Roboto Mono', monospace;
        display: inline-block; 
        font-size: 0.85rem;
        font-weight: 600;
        color: #2d3748;
    }
    
    .no-students { 
        text-align: center; 
        color: #64748b; 
        font-style: italic; 
        padding: 48px 24px; 
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        border-radius: 16px; 
        border: 2px dashed #cbd5e0;
    }
    
    .no-students h3 {
        font-size: 1.2rem;
        margin-bottom: 8px;
        color: #4a5568;
    }

    .redirect-section {
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        border: 2px solid #f59e0b;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 24px;
        text-align: center;
    }
    
    .redirect-button {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: white;
        padding: 12px 24px;
        border-radius: 10px;
        text-decoration: none;
        font-weight: 700;
        font-size: 1rem;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
    }
    
    .redirect-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(245, 158, 11, 0.4);
        text-decoration: none;
        color: white;
    }
    
    .redirect-message {
        font-size: 1rem;
        color: #92400e;
        margin-bottom: 16px;
        font-weight: 600;
    }

    .dashboard-return-button {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: linear-gradient(135deg, #1e293b 0%, #334155 100%); 
        color: white;
        padding: 12px 24px;
        border-radius: 10px;
        text-decoration: none;
        font-weight: 700;
        font-size: 1rem;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(30, 41, 59, 0.3); 
        border: 2px solid transparent;
    }
    
    .dashboard-return-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(30, 41, 59, 0.4); 
        text-decoration: none;
        color: white;
        border-color: rgba(255, 255, 255, 0.2);
    }
    
    @media (max-width: 768px) {
        .admin-header {
            padding: 20px; 
        }
        
        .admin-header h1 {
            font-size: 1.8rem; 
        }
        
        .quota-calendar-grid {
            grid-template-columns: 1fr;
            gap: 16px; 
        }
        
        .quota-date-header {
            flex-direction: column;
            gap: 12px; 
            align-items: flex-start;
        }
        
        .student-list {
            grid-template-columns: 1fr;
        }
    }
    
    @media (min-width: 769px) and (max-width: 1024px) {
        .quota-calendar-grid {
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        }
        
        .student-list {
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        }
    }
</style>

<div class="admin-container">
    <div class="admin-header">
        <h1>Admin Quota Administration</h1>
        <p>Manage and track admin quota students for industrial training</p>
    </div>
    
    <div class="admin-content">
        <?php if ($success_message): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['clear_session'])): ?>
            <div class="redirect-section">
                <div class="redirect-message">
                    🔄 Session cleared successfully! Ready to select a new training date.
                </div>
                <a href="admin_quota.php" class="redirect-button">
                    📅 Go to Date Selection
                </a>
            </div>
        <?php endif; ?>

        <div style="margin-bottom: 24px; text-align: center;">
            <a href="dashboard.php?page=dashboard" class="dashboard-return-button">
                🏠 Return to Main Dashboard
            </a>
        </div>

        <div class="date-selection-section">
            <h2 class="section-title">📅 Select Training Date</h2>
            <div class="alert alert-info">
                Select an available Monday to register an admin quota student. The selected date will be set as the default training date for the student. Each date has a maximum of 20 seats.
            </div>
            
            <div class="quota-calendar-grid">
                <?php foreach ($available_dates as $date_info): ?>
                    <div class="quota-calendar-item <?php echo $date_info['is_full'] ? 'quota-full' : ''; ?>" 
                         onclick="<?php echo !$date_info['is_full'] ? "selectTrainingDate('" . $date_info['date'] . "')" : ''; ?>">
                        <div class="date-display"><?php echo $date_info['formatted']; ?></div>
                        <div class="day-name"><?php echo $date_info['day_name']; ?></div>
                        <div class="seats-info">
                            <?php if ($date_info['is_full']): ?>
                                <span class="quota-full-text">🚫 FULL (20/20)</span>
                            <?php else: ?>
                                <span class="quota-available-text">✅ <?php echo $date_info['available_seats']; ?> seats available</span>
                                <div style="font-size: 0.8rem; color: #64748b; margin-top: 6px;">
                                    <?php echo $date_info['count']; ?>/20 occupied
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div style="margin: 20px 0; text-align: right;">
    <a href="export_quota_csv.php" class="dashboard-return-button">
        📤 Export All Applications to CSV
    </a>
</div>
          
        <div class="current-quota-section">
            <h2 class="section-title">📋 Current Admin Quota Students</h2>
            <?php if (!empty($all_applications)): ?>
                <?php foreach ($all_applications as $date => $apps): ?>
                    <div class="quota-date-group">
                        <div class="quota-date-header">
                            <div class="quota-date-title"><?php echo date('l, F j, Y', strtotime($date)); ?></div>
                            <div class="quota-count-badge"><?php echo count($apps); ?>/20 Students</div>
                        </div>
                        <div class="student-list">
                            <?php foreach ($apps as $app): ?>
                                <div class="student-item">
                                    <div class="student-name"><?php echo htmlspecialchars($app['full_name']); ?></div>
                                    <div class="student-course"><strong>Course:</strong> <?php echo htmlspecialchars($app['course_name'] . ' - ' . $app['branch']); ?></div>
                                    <div class="student-id">ID: <?php echo htmlspecialchars($app['application_id']); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-students">
                    <h3>No admin quota students have been added yet.</h3>
                    <p>Select a date above to start adding students to the system.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    function selectTrainingDate(selectedDate) {
        // Redirect to the form page with the selected date
        window.location.href = 'quota_form.php?date=' + encodeURIComponent(selectedDate);
    }
</script>