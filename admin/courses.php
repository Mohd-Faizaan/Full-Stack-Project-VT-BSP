<?php
// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_course'])) {
        $course_name = sanitize($_POST['course_name']);
        
        $stmt = $pdo->prepare("INSERT INTO courses (course_name) VALUES (?)");
        if ($stmt->execute([$course_name])) {
            $success_message = "Course added successfully!";
        } else {
            $error_message = "Error adding course!";
        }
    }
    
    if (isset($_POST['update_course'])) {
        $id = intval($_POST['course_id']);
        $course_name = sanitize($_POST['course_name']);
        $status = $_POST['status'];
        
        $stmt = $pdo->prepare("UPDATE courses SET course_name = ?, status = ? WHERE id = ?");
        if ($stmt->execute([$course_name, $status, $id])) {
            $success_message = "Course updated successfully!";
        } else {
            $error_message = "Error updating course!";
        }
    }
    
    if (isset($_POST['delete_course'])) {
        $id = intval($_POST['course_id']);
        $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
        if ($stmt->execute([$id])) {
            $success_message = "Course deleted successfully!";
        }
    }
}

// Get course for editing
$edit_course = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_course = $stmt->fetch();
}

// Get all courses
$stmt = $pdo->query("SELECT * FROM courses ORDER BY created_at DESC");
$courses = $stmt->fetchAll();
?>

<div class="form-container">
    <h2><?php echo $edit_course ? 'Edit Course' : 'Add New Course'; ?></h2>
    
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <?php if ($edit_course): ?>
            <input type="hidden" name="course_id" value="<?php echo $edit_course['id']; ?>">
        <?php endif; ?>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="course_name">Course Name:</label>
                    <input type="text" id="course_name" name="course_name" 
                           value="<?php echo $edit_course ? htmlspecialchars($edit_course['course_name']) : ''; ?>" required>
                </div>
            </div>
            <?php if ($edit_course): ?>
            <div class="form-col">
                <div class="form-group">
                    <label for="status">Status:</label>
                    <select id="status" name="status" style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                        <option value="active" <?php echo $edit_course['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $edit_course['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <div style="display: flex; gap: 10px;">
            <button type="submit" name="<?php echo $edit_course ? 'update_course' : 'add_course'; ?>" class="btn">
                <?php echo $edit_course ? 'Update Course' : 'Add Course'; ?>
            </button>
            <?php if ($edit_course): ?>
                <a href="?page=courses" class="btn btn-secondary">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="table-container" style="margin-top: 30px;">
    <table>
        <thead>
            <tr>
                <th>Course Name</th>
                <th>Status</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($courses as $course): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($course['course_name']); ?></strong></td>
                    <td>
                        <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; 
                            background: <?php echo $course['status'] == 'active' ? '#28a745' : '#6c757d'; ?>; 
                            color: white;">
                            <?php echo ucfirst($course['status']); ?>
                        </span>
                    </td>
                    <td><?php echo date('M j, Y', strtotime($course['created_at'])); ?></td>
                    <td>
                        <a href="?page=courses&edit=<?php echo $course['id']; ?>" class="btn" 
                           style="padding: 5px 10px; font-size: 12px; margin-right: 5px;">Edit</a>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                            <button type="submit" name="delete_course" class="btn btn-secondary" 
                                onclick="return confirm('Are you sure you want to delete this course?')" 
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

<?php if (empty($courses)): ?>
    <div class="alert alert-info" style="margin-top: 20px;">
        No courses found. Add your first course using the form above.
    </div>
<?php endif; ?>