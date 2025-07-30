<?php
// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_date'])) {
        $date_from = $_POST['date_from'];
        $weeks_count = intval($_POST['weeks_count']);
        
        // Ensure date_from is a Monday
        $date_obj = new DateTime($date_from);
        if ($date_obj->format('N') != 1) { // If not Monday
            // Move to next Monday
            $date_obj->modify('next monday');
            $date_from = $date_obj->format('Y-m-d');
        }
        
        // Calculate date_to based on weeks, skipping festival weeks
        $current_date = clone $date_obj;
        $weeks_added = 0;
        
        while ($weeks_added < $weeks_count) {
            $week_start = clone $current_date;
            $week_end = clone $current_date;
            $week_end->modify('+6 days');
            
            // Check if any festival falls in this week
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM festivals 
                WHERE festival_date BETWEEN ? AND ?
            ");
            $stmt->execute([$week_start->format('Y-m-d'), $week_end->format('Y-m-d')]);
            $festival_count = $stmt->fetchColumn();
            
            if ($festival_count == 0) {
                $weeks_added++;
                if ($weeks_added < $weeks_count) {
                    $current_date->modify('+7 days');
                }
            } else {
                // Skip this week, move to next Monday
                $current_date->modify('next monday');
            }
        }
        
        $date_to = $week_end->format('Y-m-d');
        
        $stmt = $pdo->prepare("INSERT INTO date_master (date_from, date_to, weeks_count) VALUES (?, ?, ?)");
        if ($stmt->execute([$date_from, $date_to, $weeks_count])) {
            $success_message = "Date range added successfully!";
        } else {
            $error_message = "Error adding date range!";
        }
    }
    
    if (isset($_POST['delete_date'])) {
        $id = intval($_POST['date_id']);
        $stmt = $pdo->prepare("DELETE FROM date_master WHERE id = ?");
        if ($stmt->execute([$id])) {
            $success_message = "Date range deleted successfully!";
        }
    }
}

// Get all date ranges
$stmt = $pdo->query("SELECT * FROM date_master ORDER BY date_from DESC");
$date_ranges = $stmt->fetchAll();
?>

<div class="form-container">
    <h2>Date Master Management</h2>
    
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>
    
    <form method="POST" style="margin-bottom: 40px;">
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="date_from">Date From (will be adjusted to Monday):</label>
                    <input type="date" id="date_from" name="date_from" required>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="weeks_count">Number of Weeks:</label>
                    <input type="number" id="weeks_count" name="weeks_count" min="1" max="52" required>
                </div>
            </div>
        </div>
        <button type="submit" name="add_date" class="btn">Add Date Range</button>
    </form>
    
    <div class="alert alert-info">
        <strong>Note:</strong> The system will automatically:
        <ul style="margin: 10px 0; padding-left: 20px;">
            <li>Adjust the start date to the nearest Monday</li>
            <li>Skip weeks that contain festivals</li>
            <li>Calculate the end date based on actual training weeks</li>
        </ul>
    </div>
</div>

<div class="table-container" style="margin-top: 30px;">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Date From</th>
                <th>Date To</th>
                <th>Weeks Count</th>
                <th>Status</th>
                <th>Created</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($date_ranges as $range): ?>
                <tr>
                    <td><?php echo $range['id']; ?></td>
                    <td><?php echo date('M j, Y (D)', strtotime($range['date_from'])); ?></td>
                    <td><?php echo date('M j, Y (D)', strtotime($range['date_to'])); ?></td>
                    <td><?php echo $range['weeks_count']; ?> weeks</td>
                    <td>
                        <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; 
                            background: <?php echo $range['status'] == 'active' ? '#28a745' : '#6c757d'; ?>; 
                            color: white;">
                            <?php echo ucfirst($range['status']); ?>
                        </span>
                    </td>
                    <td><?php echo date('M j, Y', strtotime($range['created_at'])); ?></td>
                    <td>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="date_id" value="<?php echo $range['id']; ?>">
                            <button type="submit" name="delete_date" class="btn btn-secondary" 
                                onclick="return confirm('Are you sure you want to delete this date range?')" 
                                style="padding: 5px 10px; font-size: 12px;">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="form-container" style="margin-top: 30px;">
    <h3>Current Year Festivals</h3>
    <div class="table-container" style="margin-top: 15px;">
        <table>
            <thead>
                <tr>
                    <th>Festival Name</th>
                    <th>Date</th>
                    <th>Day</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $current_year = date('Y');
                $stmt = $pdo->prepare("SELECT * FROM festivals WHERE year = ? ORDER BY festival_date");
                $stmt->execute([$current_year]);
                
                while ($festival = $stmt->fetch()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($festival['festival_name']); ?></td>
                        <td><?php echo date('M j, Y', strtotime($festival['festival_date'])); ?></td>
                        <td><?php echo date('l', strtotime($festival['festival_date'])); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>