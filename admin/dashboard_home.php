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
?>

<div class="form-container">
    <h2>Dashboard Overview</h2>
    
    <div class="info-grid" style="margin-top: 30px;">
        <div class="info-card">
            <h3><?php echo $total_users; ?></h3>
            <p>Total Users</p>
        </div>
        
        <div class="info-card">
            <h3><?php echo $total_applications; ?></h3>
            <p>Total Applications</p>
        </div>
        
        <div class="info-card">
            <h3><?php echo $active_courses; ?></h3>
            <p>Active Courses</p>
        </div>
        
        <div class="info-card">
            <h3><?php echo $pending_applications; ?></h3>
            <p>Pending Applications</p>
        </div>
    </div>

    <div style="margin-top: 40px;">
        <h3>Recent Applications</h3>
        <div class="table-container" style="margin-top: 20px;">
            <table>
                <thead>
                    <tr>
                        <th>Application ID</th>
                        <th>User</th>
                        <th>Status</th>
                        <th>Progress</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $pdo->query("
                        SELECT ua.application_id, ua.status, ua.current_section, ua.total_sections, ua.created_at, u.username 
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
                                <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; 
                                    background: <?php echo $row['status'] == 'submitted' ? '#28a745' : '#6c757d'; ?>; 
                                    color: white;">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </td>
                            <td><?php echo $row['current_section']; ?>/<?php echo $row['total_sections']; ?></td>
                            <td><?php echo date('M j, Y', strtotime($row['created_at'])); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>