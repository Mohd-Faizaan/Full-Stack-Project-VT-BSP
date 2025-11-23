<?php
// admin_date_management.php
// Simple admin interface for managing VT closed dates
// Compatible with PHP 5.6.17

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_closed_date'])) {
        $date_from = $_POST['date_from'];
        $date_to = $_POST['date_to'];
        $reason = trim($_POST['reason']);
        
        // Validate dates
        if (strtotime($date_from) && strtotime($date_to) && strtotime($date_from) <= strtotime($date_to)) {
            $stmt = $pdo->prepare("INSERT INTO date_master (date_from, date_to, is_closed, reason) VALUES (?, ?, 1, ?)");
            if ($stmt->execute([$date_from, $date_to, $reason])) {
                $success_message = "Closed date(s) added successfully!";
            } else {
                $error_message = "Error adding closed date(s).";
            }
        } else {
            $error_message = "Invalid date range. Please check your dates.";
        }
    }
    
    if (isset($_POST['remove_closed_date'])) {
        $date_id = intval($_POST['date_id']);
        $stmt = $pdo->prepare("DELETE FROM date_master WHERE id = ? AND is_closed = 1");
        if ($stmt->execute([$date_id])) {
            $success_message = "Closed date removed successfully!";
        } else {
            $error_message = "Error removing closed date.";
        }
    }
    
    if (isset($_POST['toggle_date_status'])) {
        $date_id = intval($_POST['date_id']);
        $new_status = intval($_POST['new_status']);
        $stmt = $pdo->prepare("UPDATE date_master SET is_closed = ? WHERE id = ?");
        if ($stmt->execute([$new_status, $date_id])) {
            $success_message = "Date status updated successfully!";
        } else {
            $error_message = "Error updating date status.";
        }
    }
}

// Get all closed dates
$stmt = $pdo->query("SELECT * FROM date_master WHERE is_closed = 1 ORDER BY date_from");
$closed_dates = $stmt->fetchAll();

// Get upcoming Mondays that are affected
$stmt = $pdo->query("
    SELECT dm.*, 
           CASE WHEN DAYOFWEEK(dm.date_from) = 2 THEN 'Monday' ELSE 'Date Range' END as impact_type
    FROM date_master dm 
    WHERE dm.is_closed = 1 
      AND dm.date_from >= CURDATE() 
    ORDER BY dm.date_from
");
$upcoming_closed = $stmt->fetchAll();

// Get festival Mondays
$stmt = $pdo->query("
    SELECT f.*, 'Festival Monday' as impact_type
    FROM festivals f 
    WHERE DAYOFWEEK(f.festival_date) = 2 
      AND f.festival_date >= CURDATE()
    ORDER BY f.festival_date
");
$festival_mondays = $stmt->fetchAll();

// Get next 10 available Mondays for quick reference
$available_mondays = array();
$check_date = new DateTime('next Monday');
$count = 0;

while ($count < 10) {
    $date_string = $check_date->format('Y-m-d');
    
    // Check if this Monday is closed
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM date_master WHERE date_from <= ? AND date_to >= ? AND is_closed = 1");
    $stmt->execute([$date_string, $date_string]);
    $is_closed = $stmt->fetchColumn() > 0;
    
    // Check if it's a festival
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM festivals WHERE festival_date = ?");
    $stmt->execute([$date_string]);
    $is_festival = $stmt->fetchColumn() > 0;
    
    if (!$is_closed && !$is_festival) {
        $available_mondays[] = array(
            'date' => $date_string,
            'formatted' => $check_date->format('M j, Y')
        );
        $count++;
    }
    
    $check_date->modify('+1 week');
    
    // Prevent infinite loop
    if ($check_date->format('Y') > date('Y') + 2) break;
}
?>

<style>
    /* Updated styles to work within dashboard container instead of standalone page */
    .date-master-container { 
        max-width: 100%; 
        margin: 0; 
        background: transparent;
        padding: 0;
        border-radius: 0;
        box-shadow: none;
    }
    
    .date-master-header {
        background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
        color: white;
        padding: 30px;
        border-radius: 12px;
        margin-bottom: 30px;
        text-align: center;
    }
    
    .date-master-title {
        font-size: 2.2rem;
        font-weight: 700;
        margin-bottom: 10px;
    }
    
    .alert { 
        padding: 16px 20px; 
        margin: 16px 0; 
        border-radius: 10px; 
        font-weight: 600;
    }
    
    .alert-success { 
        background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%); 
        color: #155724; 
        border: 1px solid #c3e6cb; 
    }
    
    .alert-error { 
        background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%); 
        color: #721c24; 
        border: 1px solid #f5c6cb; 
    }
    
    .form-group { 
        margin: 20px 0; 
    }
    
    .form-group label { 
        display: block; 
        margin-bottom: 8px; 
        font-weight: 700; 
        color: #374151;
    }
    
    .form-group input, .form-group textarea { 
        width: 100%; 
        padding: 12px 16px; 
        border: 2px solid #e5e7eb; 
        border-radius: 8px; 
        box-sizing: border-box;
        font-size: 1rem;
        transition: all 0.3s ease;
    }
    
    .form-group input:focus, .form-group textarea:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }
    
    .btn { 
        padding: 12px 24px; 
        border: none; 
        border-radius: 8px; 
        cursor: pointer; 
        margin: 8px; 
        font-weight: 600;
        font-size: 1rem;
        transition: all 0.3s ease;
    }
    
    .btn-primary { 
        background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); 
        color: white; 
    }
    
    .btn-danger { 
        background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); 
        color: white; 
    }
    
    .btn-success { 
        background: linear-gradient(135deg, #10b981 0%, #059669 100%); 
        color: white; 
    }
    
    .btn-warning { 
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); 
        color: #1f2937; 
    }
    
    .btn:hover { 
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    
    table { 
        width: 100%; 
        border-collapse: collapse; 
        margin: 24px 0; 
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    }
    
    table th, table td { 
        padding: 16px; 
        text-align: left; 
        border-bottom: 1px solid #e5e7eb; 
    }
    
    table th { 
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); 
        font-weight: 700; 
        color: #374151;
    }
    
    table tr:nth-child(even) { 
        background: #f9fafb; 
    }
    
    table tr:hover {
        background: #f3f4f6;
    }
    
    .status-closed { 
        color: #dc2626; 
        font-weight: 700; 
    }
    
    .status-festival { 
        color: #f59e0b; 
        font-weight: 700; 
    }
    
    .status-available { 
        color: #10b981; 
        font-weight: 700; 
    }
    
    .grid { 
        display: grid; 
        grid-template-columns: 1fr 1fr; 
        gap: 24px; 
        margin: 24px 0; 
    }
    
    .card { 
        background: white; 
        padding: 24px; 
        border-radius: 12px; 
        border: 1px solid #e5e7eb;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        transition: all 0.3s ease;
    }
    
    .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.12);
    }
    
    .card h3 { 
        margin-top: 0; 
        color: #1f2937; 
        font-size: 1.3rem;
        font-weight: 700;
        margin-bottom: 16px;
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
        margin-bottom: 24px;
    }
    
    .dashboard-return-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(30, 41, 59, 0.4);
        text-decoration: none;
        color: white;
        border-color: rgba(255, 255, 255, 0.2);
    }
    
    @media (max-width: 768px) { 
        .grid { 
            grid-template-columns: 1fr; 
        }
        
        .date-master-header {
            padding: 20px;
        }
        
        .date-master-title {
            font-size: 1.8rem;
        }
        
        table th, table td {
            padding: 12px 8px;
            font-size: 0.9rem;
        }
    }
</style>

<div class="date-master-container">
    <div class="date-master-header">
        <h1 class="date-master-title">VT Training Date Management</h1>
        <p>Manage closed dates and training availability</p>
    </div>
    
    <div style="text-align: center;">
        <a href="dashboard.php?page=dashboard" class="dashboard-return-button">
            🏠 Return to Main Dashboard
        </a>
    </div>
    
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>
    
    <!-- Add New Closed Date -->
    <div class="card">
        <h3>Add Closed Date(s)</h3>
        <form method="POST">
            <div class="grid">
                <div class="form-group">
                    <label for="date_from">From Date:</label>
                    <input type="date" id="date_from" name="date_from" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label for="date_to">To Date:</label>
                    <input type="date" id="date_to" name="date_to" required min="<?php echo date('Y-m-d'); ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="reason">Reason for Closure:</label>
                <input type="text" id="reason" name="reason" placeholder="e.g., Maintenance, Safety Inspection, Equipment Upgrade" required>
            </div>
            <button type="submit" name="add_closed_date" class="btn btn-primary">Add Closed Date(s)</button>
        </form>
    </div>
    
    <!-- Quick Reference -->
    <div class="grid">
        <div class="card">
            <h3>Next 10 Available Mondays</h3>
            <?php if (!empty($available_mondays)): ?>
                <ul style="list-style-type: none; padding: 0;">
                    <?php foreach ($available_mondays as $monday): ?>
                        <li style="padding: 8px 0; border-bottom: 1px solid #e5e7eb;">
                            <span class="status-available">✓</span> <?php echo $monday['formatted']; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p style="color: #dc2626;">No available Mondays found in the next 10 weeks!</p>
            <?php endif; ?>
        </div>
        
        <div class="card">
            <h3>Upcoming Issues</h3>
            <?php if (!empty($upcoming_closed) || !empty($festival_mondays)): ?>
                <ul style="list-style-type: none; padding: 0;">
                    <?php foreach ($upcoming_closed as $closed): ?>
                        <li style="padding: 8px 0; border-bottom: 1px solid #e5e7eb;">
                            <span class="status-closed">✗</span> 
                            <?php echo date('M j, Y', strtotime($closed['date_from'])); ?>
                            <?php if ($closed['date_from'] != $closed['date_to']): ?>
                                - <?php echo date('M j, Y', strtotime($closed['date_to'])); ?>
                            <?php endif; ?>
                            <br><small><?php echo htmlspecialchars($closed['reason']); ?></small>
                        </li>
                    <?php endforeach; ?>
                    <?php foreach ($festival_mondays as $festival): ?>
                        <li style="padding: 8px 0; border-bottom: 1px solid #e5e7eb;">
                            <span class="status-festival">!</span> 
                            <?php echo date('M j, Y', strtotime($festival['festival_date'])); ?>
                            <br><small><?php echo htmlspecialchars($festival['festival_name']); ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p style="color: #10b981;">No upcoming issues found!</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Current Closed Dates -->
    <h3>All Closed Dates</h3>
    <?php if (!empty($closed_dates)): ?>
        <table>
            <thead>
                <tr>
                    <th>From Date</th>
                    <th>To Date</th>
                    <th>Days</th>
                    <th>Reason</th>
                    <th>Impact</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($closed_dates as $date): 
                    $from = new DateTime($date['date_from']);
                    $to = new DateTime($date['date_to']);
                    $days = $from->diff($to)->days + 1;
                    
                    // Check if any Monday is affected
                    $monday_affected = false;
                    $temp_date = clone $from;
                    while ($temp_date <= $to) {
                        if ($temp_date->format('N') == 1) {
                            $monday_affected = true;
                            break;
                        }
                        $temp_date->modify('+1 day');
                    }
                ?>
                    <tr style="<?php echo $monday_affected ? 'background-color: #fef3c7;' : ''; ?>">
                        <td><?php echo $from->format('M j, Y'); ?></td>
                        <td><?php echo $to->format('M j, Y'); ?></td>
                        <td><?php echo $days; ?> day<?php echo $days > 1 ? 's' : ''; ?></td>
                        <td><?php echo htmlspecialchars($date['reason']); ?></td>
                        <td>
                            <?php if ($monday_affected): ?>
                                <span class="status-closed">Monday Affected</span>
                            <?php else: ?>
                                <span style="color: #6b7280;">No Monday Impact</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="date_id" value="<?php echo $date['id']; ?>">
                                <button type="submit" name="remove_closed_date" class="btn btn-danger"
                                        onclick="return confirm('Are you sure you want to remove this closed date?')">
                                    Remove
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-success">No closed dates currently set.</div>
    <?php endif; ?>
    
    <!-- Instructions -->
    <div class="card" style="margin-top: 30px;">
        <h3>Instructions</h3>
        <ul style="line-height: 1.6;">
            <li><strong>Closed Dates:</strong> Use this to mark days when VT training cannot start (maintenance, holidays, etc.)</li>
            <li><strong>Monday Impact:</strong> Only Mondays matter for training start dates. Other days in a range won't affect training.</li>
            <li><strong>Automatic Adjustment:</strong> If a user selects a closed Monday, the system will automatically move them to the next available Monday.</li>
            <li><strong>Festival Dates:</strong> Festival dates that fall on Monday are automatically handled by the system.</li>
            <li><strong>Capacity:</strong> Each Monday can accommodate maximum 50 trainees.</li>
        </ul>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-set end date when start date is selected (for single day closures)
    var dateFromInput = document.getElementById('date_from');
    var dateToInput = document.getElementById('date_to');
    
    dateFromInput.addEventListener('change', function() {
        if (!dateToInput.value) {
            dateToInput.value = this.value;
        }
        dateToInput.min = this.value;
    });
    
    // Validate date range
    dateToInput.addEventListener('change', function() {
        if (this.value < dateFromInput.value) {
            alert('End date cannot be before start date.');
            this.value = dateFromInput.value;
        }
    });
});
</script>
