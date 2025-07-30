<?php
// Get available courses
$stmt = $pdo->query("SELECT * FROM courses WHERE status = 'active' ORDER BY course_name");
$courses = $stmt->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_section_3'])) {
    $form_data = [
        'preferred_course' => intval($_POST['preferred_course']),
        'course_preference_reason' => sanitize($_POST['course_preference_reason']),
        'training_duration_preference' => $_POST['training_duration_preference'],
        'preferred_timings' => $_POST['preferred_timings'],
        'transportation' => $_POST['transportation'],
        'physical_disabilities' => $_POST['physical_disabilities'],
        'disability_details' => sanitize($_POST['disability_details']),
        'emergency_contact_name' => sanitize($_POST['emergency_contact_name']),
        'emergency_contact_relation' => sanitize($_POST['emergency_contact_relation']),
        'emergency_contact_mobile' => sanitize($_POST['emergency_contact_mobile'])
    ];
    
    // Check if section 3 already exists
    $stmt = $pdo->prepare("SELECT id FROM form_sections WHERE application_id = ? AND section_number = 3");
    $stmt->execute([$user_application['id']]);
    $existing_section = $stmt->fetch();
    
    if ($existing_section) {
        // Update existing section
        $stmt = $pdo->prepare("UPDATE form_sections SET section_data = ?, completed = 1, completed_at = NOW() WHERE id = ?");
        $stmt->execute([json_encode($form_data), $existing_section['id']]);
    } else {
        // Insert new section
        $stmt = $pdo->prepare("INSERT INTO form_sections (application_id, section_number, section_data, completed, completed_at) VALUES (?, 3, ?, 1, NOW())");
        $stmt->execute([$user_application['id'], json_encode($form_data)]);
    }
    
    // Update current section to 4
    $stmt = $pdo->prepare("UPDATE user_applications SET current_section = 4 WHERE id = ?");
    $stmt->execute([$user_application['id']]);
    
    // Redirect to refresh the page
    redirectTo('dashboard.php');
}

// Get existing data if available
$section_data = isset($sections_data[3]) ? json_decode($sections_data[3]['section_data'], true) : [];
?>

<div class="form-container">
    <h2>Section 3: Course Selection & Preferences</h2>
    
    <form method="POST">
        <div class="form-group">
            <label for="preferred_course">Preferred Course: <span style="color: red;">*</span></label>
            <select id="preferred_course" name="preferred_course" required style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                <option value="">Select Course</option>
                <?php foreach ($courses as $course): ?>
                    <option value="<?php echo $course['id']; ?>" 
                            <?php echo (isset($section_data['preferred_course']) && $section_data['preferred_course'] == $course['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($course['course_name']); ?> (<?php echo $course['duration_weeks']; ?> weeks)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="course_preference_reason">Why do you want to pursue this course: <span style="color: red;">*</span></label>
            <textarea id="course_preference_reason" name="course_preference_reason" rows="4" required 
                      placeholder="Please explain your interest in this course and how it aligns with your career goals..."
                      style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;"><?php echo isset($section_data['course_preference_reason']) ? htmlspecialchars($section_data['course_preference_reason']) : ''; ?></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="training_duration_preference">Training Duration