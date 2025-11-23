<?php
// Get current admin user details to check permissions
$stmt = $pdo->prepare("SELECT permissions FROM admin_users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$current_admin = $stmt->fetch();
$is_system_admin = $current_admin && $current_admin['permissions'] === 'all';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_admin'])) {
        $username = sanitize($_POST['username']);
        $email = sanitize($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $full_name = sanitize($_POST['full_name']);
        $department = sanitize($_POST['department']);
        
        // Check if username or email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if ($stmt->fetch()) {
            $error_message = "Username or email already exists!";
        } else {
            $pdo->beginTransaction();
            try {
                // Insert into users table
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')");
                $stmt->execute([$username, $email, $password]);
                $user_id = $pdo->lastInsertId();
                
                // Insert into admin_users table with 'admin' permissions (not 'all')
                $stmt = $pdo->prepare("INSERT INTO admin_users (user_id, full_name, department, permissions) VALUES (?, ?, ?, 'admin')");
                $stmt->execute([$user_id, $full_name, $department]);
                
                $pdo->commit();
                $success_message = "Admin user added successfully!";
            } catch (Exception $e) {
                $pdo->rollback();
                $error_message = "Error adding admin user!";
            }
        }
    }
    
    if (isset($_POST['update_admin'])) {
        $admin_id = intval($_POST['admin_id']);
        $full_name = sanitize($_POST['full_name']);
        $department = sanitize($_POST['department']);
        $status = $_POST['status'];
        
        $stmt = $pdo->prepare("UPDATE admin_users SET full_name = ?, department = ?, status = ? WHERE id = ?");
        if ($stmt->execute([$full_name, $department, $status, $admin_id])) {
            $success_message = "Admin user updated successfully!";
        } else {
            $error_message = "Error updating admin user!";
        }
    }
    
    if (isset($_POST['delete_admin']) && $is_system_admin) {
        $admin_id = intval($_POST['admin_id']);
        
        // Get user_id first
        $stmt = $pdo->prepare("SELECT user_id FROM admin_users WHERE id = ?");
        $stmt->execute([$admin_id]);
        $user_id = $stmt->fetchColumn();
        
        if ($user_id && $user_id != $_SESSION['user_id']) { // Prevent self-deletion
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$user_id])) {
                $success_message = "Admin user deleted successfully!";
            }
        } else {
            $error_message = "Cannot delete your own account or invalid user!";
        }
    }
}

// Get admin for editing
$edit_admin = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("
        SELECT au.*, u.username, u.email 
        FROM admin_users au 
        JOIN users u ON au.user_id = u.id 
        WHERE au.id = ?
    ");
    $stmt->execute([$edit_id]);
    $edit_admin = $stmt->fetch();
}

// Get all admin users
$stmt = $pdo->query("
    SELECT au.*, u.username, u.email 
    FROM admin_users au 
    JOIN users u ON au.user_id = u.id 
    ORDER BY au.created_at DESC
");
$admin_users = $stmt->fetchAll();
?>

<div class="form-container">
    <h2><?php echo $edit_admin ? 'Edit Admin User' : 'Add New Admin User'; ?></h2>
    
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <?php if ($edit_admin): ?>
            <input type="hidden" name="admin_id" value="<?php echo $edit_admin['id']; ?>">
        <?php endif; ?>
        
        <?php if (!$edit_admin): ?>
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" required>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required>
                </div>
            </div>
        </div>
        
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
        </div>
        <?php else: ?>
        <div class="alert alert-info">
            <strong>Username:</strong> <?php echo htmlspecialchars($edit_admin['username']); ?><br>
            <strong>Email:</strong> <?php echo htmlspecialchars($edit_admin['email']); ?>
        </div>
        <?php endif; ?>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="full_name">Full Name:</label>
                    <input type="text" id="full_name" name="full_name" 
                           value="<?php echo $edit_admin ? htmlspecialchars($edit_admin['full_name']) : ''; ?>" required>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="department">Department:</label>
                    <input type="text" id="department" name="department" 
                           value="<?php echo $edit_admin ? htmlspecialchars($edit_admin['department']) : ''; ?>">
                </div>
            </div>
        </div>
        
        <?php if ($edit_admin): ?>
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="status">Status:</label>
                    <select id="status" name="status" style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                        <option value="active" <?php echo $edit_admin['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $edit_admin['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <div style="display: flex; gap: 10px;">
            <button type="submit" name="<?php echo $edit_admin ? 'update_admin' : 'add_admin'; ?>" class="btn">
                <?php echo $edit_admin ? 'Update Admin' : 'Add Admin'; ?>
            </button>
            <?php if ($edit_admin): ?>
                <a href="?page=admin_users" class="btn btn-secondary">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="table-container" style="margin-top: 30px;">
    <table>
        <thead>
            <tr>
                <th>Username</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Department</th>
                <th>Type</th>
                <th>Status</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($admin_users as $admin): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($admin['username']); ?></strong></td>
                    <td><?php echo htmlspecialchars($admin['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($admin['email']); ?></td>
                    <td><?php echo htmlspecialchars($admin['department']); ?></td>
                    <td>
                        <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; 
                            background: <?php echo $admin['permissions'] == 'all' ? '#dc3545' : '#17a2b8'; ?>; 
                            color: white;">
                            <?php echo $admin['permissions'] == 'all' ? 'System Admin' : 'Admin'; ?>
                        </span>
                    </td>
                    <td>
                        <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; 
                            background: <?php echo $admin['status'] == 'active' ? '#28a745' : '#6c757d'; ?>; 
                            color: white;">
                            <?php echo ucfirst($admin['status']); ?>
                        </span>
                    </td>
                    <td><?php echo date('M j, Y', strtotime($admin['created_at'])); ?></td>
                    <td>
                        <a href="?page=admin_users&edit=<?php echo $admin['id']; ?>" class="btn" 
                           style="padding: 5px 10px; font-size: 12px; margin-right: 5px;">Edit</a>
                        <?php if ($is_system_admin && $admin['user_id'] != $_SESSION['user_id']): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="admin_id" value="<?php echo $admin['id']; ?>">
                            <button type="submit" name="delete_admin" class="btn btn-secondary" 
                                onclick="return confirm('Are you sure you want to delete this admin user?')" 
                                style="padding: 5px 10px; font-size: 12px;">
                                Delete
                            </button>
                        </form>
                        <?php elseif (!$is_system_admin): ?>
                        <span style="color: #6c757d; font-size: 12px; font-style: italic;">No Delete Access</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if (!$is_system_admin): ?>
<div class="alert alert-info" style="margin-top: 20px;">
    <strong>Note:</strong> Only System Administrators can delete admin accounts. You have standard admin privileges.
</div>
<?php endif; ?>