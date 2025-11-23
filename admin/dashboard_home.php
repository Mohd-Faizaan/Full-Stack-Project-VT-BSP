<?php
// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'");
$total_users = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM user_applications");
$total_applications = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM courses WHERE status = 'active'");
$active_courses = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM user_applications WHERE status = 'submitted'");
$pending_applications = $stmt->fetchColumn();

// Function to get training date for display
function getTrainingDateForDashboard($application) {
    global $pdo;
    
    // Priority: Admin assigned > User selected
    if (!empty($application['assigned_vt_date'])) {
        return array(
            'date' => $application['assigned_vt_date'],
            'source' => 'Admin Override',
            'class' => 'vt-date-assigned'
        );
    }
    
    // Check user-selected date from section 3
    $stmt = $pdo->prepare("
        SELECT fs.section_data 
        FROM form_sections fs 
        WHERE fs.application_id = ? AND fs.section_number = 3 
        LIMIT 1
    ");
    $stmt->execute(array($application['id']));
    $section3_data = $stmt->fetchColumn();
    
    if ($section3_data) {
        $section_data = json_decode($section3_data, true);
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
?>

<style>
    .dashboard-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
        background: #f8fafc;
        min-height: 100vh;
    }
    
    .dashboard-header {
        background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
        color: white;
        padding: 30px;
        border-radius: 16px;
        margin-bottom: 30px;
        text-align: center;
    }
    
    .dashboard-title {
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 10px;
    }
    
    .dashboard-subtitle {
        font-size: 1.1rem;
        opacity: 0.9;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }
    
    .stat-card {
        background: white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        border-left: 4px solid #3b82f6;
        transition: all 0.3s ease;
    }
    
    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.12);
    }
    
    .stat-number {
        font-size: 2.5rem;
        font-weight: 800;
        color: #1e40af;
        margin-bottom: 8px;
    }
    
    .stat-label {
        font-size: 1rem;
        color: #64748b;
        font-weight: 600;
    }
    
    .quick-actions {
        background: white;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        margin-bottom: 30px;
    }
    
    .section-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .actions-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }
    
    .action-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 15px 20px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .action-btn-success {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
    }
    
    .action-btn-info {
        background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
        color: white;
    }
    
    .action-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        text-decoration: none;
        color: white;
    }
    
    .status-section {
        background: white;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        margin-bottom: 30px;
    }
    
    .status-distribution {
        display: flex;
        justify-content: center;
        margin-top: 20px;
    }
    
    .status-item {
        background: linear-gradient(135deg, #f1f5f9 0%, #ffffff 100%);
        padding: 30px;
        border-radius: 12px;
        text-align: center;
        border: 2px solid #e2e8f0;
        transition: all 0.3s ease;
        min-width: 200px;
    }
    
    .status-item:hover {
        transform: translateY(-2px);
        border-color: #3b82f6;
        box-shadow: 0 8px 20px rgba(59, 130, 246, 0.15);
    }
    
    .status-icon {
        font-size: 3rem;
        margin-bottom: 15px;
    }
    
    .status-count {
        font-size: 3rem;
        font-weight: 800;
        color: #1e40af;
        margin-bottom: 10px;
    }
    
    .status-label {
        font-size: 1.2rem;
        font-weight: 600;
        color: #374151;
        margin-bottom: 5px;
    }
    
    .status-percentage {
        font-size: 0.9rem;
        color: #64748b;
        background: #f1f5f9;
        padding: 4px 12px;
        border-radius: 20px;
        display: inline-block;
    }
    
    .recent-applications {
        background: white;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    }
    
    .applications-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }
    
    .applications-table th,
    .applications-table td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .applications-table th {
        background: #f8fafc;
        font-weight: 600;
        color: #374151;
    }
    
    .applications-table tr:hover {
        background: #f8fafc;
    }
    
    .status-badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        background: #dbeafe;
        color: #1e40af;
    }
    
    .view-btn {
        padding: 6px 12px;
        background: #3b82f6;
        color: white;
        text-decoration: none;
        border-radius: 6px;
        font-size: 0.8rem;
        transition: all 0.3s ease;
    }
    
    .view-btn:hover {
        background: #2563eb;
        text-decoration: none;
        color: white;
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
    
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .actions-grid {
            grid-template-columns: 1fr;
        }
        
        .dashboard-title {
            font-size: 2rem;
        }
    }
</style>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1 class="dashboard-title">VT Admin Dashboard</h1>
        <p class="dashboard-subtitle">Training Management System Overview</p>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_users; ?></div>
            <div class="stat-label">Total Users</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_applications; ?></div>
            <div class="stat-label">Total Applications</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $active_courses; ?></div>
            <div class="stat-label">Active Courses</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $pending_applications; ?></div>
            <div class="stat-label">Under Review</div>
        </div>
    </div>

    <div class="quick-actions">
        <h2 class="section-title">
            <span>⚡</span>
            Quick Actions
        </h2>
        <div class="actions-grid">
            <a href="?page=applications" class="action-btn action-btn-success">
                <span>📝</span>
                Manage Applications
            </a>
            <a href="?page=courses" class="action-btn action-btn-info">
                <span>📚</span>
                Manage Courses
            </a>
        </div>
    </div>

    <div class="status-section">
        <h2 class="section-title">
            <span>📊</span>
            Application Status Distribution
        </h2>
        <div class="status-distribution">
            <div class="status-item">
                <div class="status-icon">📋</div>
                <div class="status-count"><?php echo $pending_applications; ?></div>
                <div class="status-label">Under Review</div>
                <div class="status-percentage">
                    (<?php echo $total_applications > 0 ? round(($pending_applications / $total_applications) * 100) : 0; ?>%)
                </div>
            </div>
        </div>
    </div>

    <div class="recent-applications">
        <h2 class="section-title">
            <span>🕒</span>
            Recent Applications
        </h2>
        
        <table class="applications-table">
            <thead>
                <tr>
                    <th>Application ID</th>
                    <th>User</th>
                    <th>Status</th>
                    <th>Progress</th>
                    <th>Training Date</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $stmt = $pdo->query("
                    SELECT ua.id, ua.application_id, ua.status, 
                           (SELECT COUNT(*) FROM form_sections fs WHERE fs.application_id = ua.id) as current_section, 
                           4 as total_sections, 
                           ua.created_at, ua.assigned_vt_date, u.username
                    FROM user_applications ua 
                    JOIN users u ON ua.user_id = u.id 
                    ORDER BY ua.created_at DESC 
                    LIMIT 10
                ");
                
                
                
                while ($row = $stmt->fetch()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['application_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td>
                            <span class="status-badge">
                                📤 <?php echo ucfirst($row['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span><?php echo $row['current_section']; ?>/<?php echo $row['total_sections']; ?></span>
                                <div style="width: 60px; height: 6px; background: #e9ecef; border-radius: 3px;">
                                    <div style="width: <?php echo ($row['current_section'] / $row['total_sections']) * 100; ?>%; 
                                        height: 100%; background: #10b981; border-radius: 3px;"></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php 
                            $training_date_info = getTrainingDateForDashboard($row);
                            
                            if ($training_date_info): ?>
                                <small class="<?php echo $training_date_info['class']; ?>">
                                    📅 <?php echo date('M j, Y', strtotime($training_date_info['date'])); ?>
                                    <br><span style="font-size: 10px; color: #6c757d;"><?php echo $training_date_info['source']; ?></span>
                                </small>
                            <?php else: ?>
                                <small class="vt-date-pending">Not Selected</small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($row['created_at'])); ?></td>
                        <td>
                            <a href="?page=applications&view_app=<?php echo $row['id']; ?>" class="view-btn">
                                View
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>