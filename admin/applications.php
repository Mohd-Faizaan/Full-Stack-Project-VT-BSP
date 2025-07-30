<?php
// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $application_id = intval($_POST['application_id']);
    $new_status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE user_applications SET status = ? WHERE id = ?");
    if ($stmt->execute([$new_status, $application_id])) {
        $success_message = "Application status updated successfully!";
    } else {
        $error_message = "Error updating application status!";
    }
}

// Get all applications with user details
$stmt = $pdo->query("
    SELECT ua.*, u.username, u.email
    FROM user_applications ua 
    JOIN users u ON ua.user_id = u.id 
    ORDER BY ua.created_at DESC
");
$applications = $stmt->fetchAll();

// Get application details for viewing
$view_application = null;
if (isset($_GET['view'])) {
    $view_id = intval($_GET['view']);
    $stmt = $pdo->prepare("
        SELECT ua.*, u.username, u.email
        FROM user_applications ua 
        JOIN users u ON ua.user_id = u.id 
        WHERE ua.id = ?
    ");
    $stmt->execute([$view_id]);
    $view_application = $stmt->fetch();
    
    if ($view_application) {
        // Get all form sections
        $stmt = $pdo->prepare("SELECT * FROM form_sections WHERE application_id = ? ORDER BY section_number");
        $stmt->execute([$view_application['id']]);
        $application_sections = $stmt->fetchAll();
    }
}
?>

<?php if ($view_application): ?>
<div class="form-container">
    <h2>Application Details - <?php echo htmlspecialchars($view_application['application_id']); ?></h2>
    
    <div style="margin-bottom: 20px;">
        <a href="?page=applications" class="btn btn-secondary">← Back to Applications</a>
    </div>
    
    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
        <div class="form-row">
            <div class="form-col">
                <p><strong>Application ID:</strong> <?php echo htmlspecialchars($view_application['application_id']); ?></p>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($view_application['username']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($view_application['email']); ?></p>
            </div>
            <div class="form-col">
                <p><strong>Status:</strong> 
                    <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; 
                        background: <?php echo $view_application['status'] == 'submitted' ? '#28a745' : '#6c757d'; ?>; 
                        color: white;">
                        <?php echo ucfirst($view_application['status']); ?>
                    </span>
                </p>
                <p><strong>Progress:</strong> <?php echo $view_application['current_section']; ?>/<?php echo $view_application['total_sections']; ?></p>
                <p><strong>Submitted:</strong> <?php echo date('M j, Y g:i A', strtotime($view_application['created_at'])); ?></p>
            </div>
        </div>
    </div>
    
    <?php foreach ($application_sections as $section): 
        $section_data = json_decode($section['section_data'], true);
    ?>
        <div class="form-container" style="margin-bottom: 30px;">
            <h3>Section <?php echo $section['section_number']; ?>: 
                <?php 
                switch($section['section_number']) {
                    case 1: echo 'Personal Information'; break;
                    case 2: echo 'Educational & Professional Background'; break;
                    case 3: echo 'Course Selection & Preferences'; break;
                    case 4: echo 'Declaration & Submission'; break;
                }
                ?>
            </h3>
            
            <?php if ($section['section_number'] == 1): ?>
                <div class="form-row">
                    <div class="form-col">
                        <p><strong>Full Name:</strong> <?php echo htmlspecialchars($section_data['full_name']); ?></p>
                        <p><strong>Father's Name:</strong> <?php echo htmlspecialchars($section_data['father_name']); ?></p>
                        <p><strong>Mother's Name:</strong> <?php echo htmlspecialchars($section_data['mother_name']); ?></p>
                        <p><strong>Date of Birth:</strong> <?php echo date('M j, Y', strtotime($section_data['date_of_birth'])); ?></p>
                    </div>
                    <div class="form-col">
                        <p><strong>Gender:</strong> <?php echo ucfirst($section_data['gender']); ?></p>
                        <p><strong>Category:</strong> <?php echo strtoupper($section_data['category']); ?></p>
                        <p><strong>Mobile:</strong> <?php echo htmlspecialchars($section_data['mobile']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($section_data['email']); ?></p>
                    </div>
                </div>
                <p><strong>Address:</strong> <?php echo htmlspecialchars($section_data['address']); ?></p>
                <p><strong>City:</strong> <?php echo htmlspecialchars($section_data['city']); ?>, 
                   <strong>State:</strong> <?php echo htmlspecialchars($section_data['state']); ?>, 
                   <strong>PIN:</strong> <?php echo htmlspecialchars($section_data['pincode']); ?></p>
            
            <?php elseif ($section['section_number'] == 2): ?>
                <div class="form-row">
                    <div class="form-col">
                        <p><strong>Qualification:</strong> <?php echo htmlspecialchars($section_data['qualification']); ?></p>
                        <p><strong>Board/University:</strong> <?php echo htmlspecialchars($section_data['board_university']); ?></p>
                        <p><strong>Passing Year:</strong> <?php echo $section_data['passing_year']; ?></p>
                        <p><strong>Percentage:</strong> <?php echo $section_data['percentage']; ?>%</p>
                    </div>
                    <div class="form-col">
                        <p><strong>Computer Knowledge:</strong> <?php echo ucfirst($section_data['computer_knowledge']); ?></p>
                        <p><strong>Previous Training:</strong> <?php echo ucfirst($section_data['previous_training']); ?></p>
                        <p><strong>Employment Status:</strong> <?php echo ucfirst(str_replace('_', ' ', $section_data['employment_status'])); ?></p>
                        <?php if (!empty($section_data['current_occupation'])): ?>
                            <p><strong>Current Occupation:</strong> <?php echo htmlspecialchars($section_data['current_occupation']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($section_data['previous_training'] == 'yes' && !empty($section_data['previous_training_details'])): ?>
                    <p><strong>Previous Training Details:</strong> <?php echo htmlspecialchars($section_data['previous_training_details']); ?></p>
                <?php endif; ?>
            
            <?php elseif ($section['section_number'] == 3): ?>
                <?php 
                // Get course name
                $stmt = $pdo->prepare("SELECT course_name FROM courses WHERE id = ?");
                $stmt->execute([$section_data['preferred_course']]);
                $course_name = $stmt->fetchColumn();
                ?>
                <div class="form-row">
                    <div class="form-col">
                        <p><strong>Preferred Course:</strong> <?php echo htmlspecialchars($course_name); ?></p>
                        <p><strong>Duration Preference:</strong> <?php echo ucfirst(str_replace('_', ' ', $section_data['training_duration_preference'])); ?></p>
                        <p><strong>Preferred Timings:</strong> <?php echo ucfirst($section_data['preferred_timings']); ?></p>
                        <p><strong>Transportation:</strong> <?php echo ucfirst(str_replace('_', ' ', $section_data['transportation'])); ?></p>
                    </div>
                    <div class="form-col">
                        <p><strong>Physical Disabilities:</strong> <?php echo ucfirst($section_data['physical_disabilities']); ?></p>
                        <p><strong>Emergency Contact:</strong> <?php echo htmlspecialchars($section_data['emergency_contact_name']); ?></p>
                        <p><strong>Relation:</strong> <?php echo ucfirst($section_data['emergency_contact_relation']); ?></p>
                        <p><strong>Emergency Mobile:</strong> <?php echo htmlspecialchars($section_data['emergency_contact_mobile']); ?></p>
                    </div>
                </div>
                <p><strong>Course Interest Reason:</strong> <?php echo htmlspecialchars($section_data['course_preference_reason']); ?></p>
                <?php if ($section_data['physical_disabilities'] == 'yes' && !empty($section_data['disability_details'])): ?>
                    <p><strong>Disability Details:</strong> <?php echo htmlspecialchars($section_data['disability_details']); ?></p>
                <?php endif; ?>
            
            <?php elseif ($section['section_number'] == 4): ?>
                <p><strong>Declaration Accepted:</strong> <?php echo $section_data['declaration'] ? 'Yes' : 'No'; ?></p>
                <p><strong>Terms & Conditions Accepted:</strong> <?php echo $section_data['terms_conditions'] ? 'Yes' : 'No'; ?></p>
                <p><strong>Submission Date:</strong> <?php echo date('M j, Y g:i A', strtotime($section_data['submission_date'])); ?></p>
                <?php if (!empty($section_data['additional_comments'])): ?>
                    <p><strong>Additional Comments:</strong> <?php echo htmlspecialchars($section_data['additional_comments']); ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    
    <!-- Status Update Form -->
    <div class="form-container">
        <h3>Update Application Status</h3>
        <form method="POST">
            <input type="hidden" name="application_id" value="<?php echo $view_application['id']; ?>">
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="status">Status:</label>
                        <select id="status" name="status" style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                            <option value="draft" <?php echo $view_application['status'] == 'draft' ? 'selected' : ''; ?>>Draft</option>
                            <option value="submitted" <?php echo $view_application['status'] == 'submitted' ? 'selected' : ''; ?>>Submitted</option>
                            <option value="approved" <?php echo $view_application['status'] == 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo $view_application['status'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                </div>
                <div class="form-col">
                    <button type="submit" name="update_status" class="btn" style="margin-top: 32px;">Update Status</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php else: ?>

<div class="form-container">
    <h2>User Applications</h2>
    
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>
</div>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Application ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Status</th>
                <th>Progress</th>
                <th>Submitted</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($applications as $application): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($application['application_id']); ?></strong></td>
                    <td><?php echo htmlspecialchars($application['username']); ?></td>
                    <td><?php echo htmlspecialchars($application['email']); ?></td>
                    <td>
                        <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; 
                            background: <?php 
                                switch($application['status']) {
                                    case 'submitted': echo '#17a2b8'; break;
                                    case 'approved': echo '#28a745'; break;
                                    case 'rejected': echo '#dc3545'; break;
                                    default: echo '#6c757d'; break;
                                }
                            ?>; 
                            color: white;">
                            <?php echo ucfirst($application['status']); ?>
                        </span>
                    </td>
                    <td><?php echo $application['current_section']; ?>/<?php echo $application['total_sections']; ?></td>
                    <td><?php echo date('M j, Y', strtotime($application['created_at'])); ?></td>
                    <td>
                        <a href="?page=applications&view=<?php echo $application['id']; ?>" class="btn" 
                           style="padding: 5px 10px; font-size: 12px;">View Details</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if (empty($applications)): ?>
    <div class="alert alert-info" style="margin-top: 20px;">
        No applications found.
    </div>
<?php endif; ?>

<?php endif; ?>