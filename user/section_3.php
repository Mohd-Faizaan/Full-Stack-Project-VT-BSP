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
                    <label for="training_duration_preference">Training Duration Preference: <span style="color: red;">*</span></label>
                    <select id="training_duration_preference" name="training_duration_preference" required style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                        <option value="">Select Preference</option>
                        <option value="full_time" <?php echo (isset($section_data['training_duration_preference']) && $section_data['training_duration_preference'] == 'full_time') ? 'selected' : ''; ?>>Full Time</option>
                        <option value="part_time" <?php echo (isset($section_data['training_duration_preference']) && $section_data['training_duration_preference'] == 'part_time') ? 'selected' : ''; ?>>Part Time</option>
                        <option value="weekend" <?php echo (isset($section_data['training_duration_preference']) && $section_data['training_duration_preference'] == 'weekend') ? 'selected' : ''; ?>>Weekend Only</option>
                    </select>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="preferred_timings">Preferred Timings: <span style="color: red;">*</span></label>
                    <select id="preferred_timings" name="preferred_timings" required style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                        <option value="">Select Timing</option>
                        <option value="morning" <?php echo (isset($section_data['preferred_timings']) && $section_data['preferred_timings'] == 'morning') ? 'selected' : ''; ?>>Morning (9 AM - 12 PM)</option>
                        <option value="afternoon" <?php echo (isset($section_data['preferred_timings']) && $section_data['preferred_timings'] == 'afternoon') ? 'selected' : ''; ?>>Afternoon (1 PM - 4 PM)</option>
                        <option value="evening" <?php echo (isset($section_data['preferred_timings']) && $section_data['preferred_timings'] == 'evening') ? 'selected' : ''; ?>>Evening (5 PM - 8 PM)</option>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="transportation">Mode of Transportation: <span style="color: red;">*</span></label>
                    <select id="transportation" name="transportation" required style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                        <option value="">Select Transportation</option>
                        <option value="own_vehicle" <?php echo (isset($section_data['transportation']) && $section_data['transportation'] == 'own_vehicle') ? 'selected' : ''; ?>>Own Vehicle</option>
                        <option value="public_transport" <?php echo (isset($section_data['transportation']) && $section_data['transportation'] == 'public_transport') ? 'selected' : ''; ?>>Public Transport</option>
                        <option value="walking" <?php echo (isset($section_data['transportation']) && $section_data['transportation'] == 'walking') ? 'selected' : ''; ?>>Walking</option>
                        <option value="family_vehicle" <?php echo (isset($section_data['transportation']) && $section_data['transportation'] == 'family_vehicle') ? 'selected' : ''; ?>>Family Vehicle</option>
                    </select>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="physical_disabilities">Any Physical Disabilities: <span style="color: red;">*</span></label>
                    <select id="physical_disabilities" name="physical_disabilities" required style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                        <option value="">Select Option</option>
                        <option value="yes" <?php echo (isset($section_data['physical_disabilities']) && $section_data['physical_disabilities'] == 'yes') ? 'selected' : ''; ?>>Yes</option>
                        <option value="no" <?php echo (isset($section_data['physical_disabilities']) && $section_data['physical_disabilities'] == 'no') ? 'selected' : ''; ?>>No</option>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="form-group" id="disability_details_group" <?php echo (!isset($section_data['physical_disabilities']) || $section_data['physical_disabilities'] != 'yes') ? 'style="display: none;"' : ''; ?>>
            <label for="disability_details">Disability Details:</label>
            <textarea id="disability_details" name="disability_details" rows="3" 
                      placeholder="Please provide details about your physical disability and any special accommodations needed..."
                      style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;"><?php echo isset($section_data['disability_details']) ? htmlspecialchars($section_data['disability_details']) : ''; ?></textarea>
        </div>
        
        <h3 style="margin-top: 30px; margin-bottom: 20px; color: #333;">Emergency Contact Information</h3>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="emergency_contact_name">Emergency Contact Name: <span style="color: red;">*</span></label>
                    <input type="text" id="emergency_contact_name" name="emergency_contact_name" 
                           value="<?php echo isset($section_data['emergency_contact_name']) ? htmlspecialchars($section_data['emergency_contact_name']) : ''; ?>" required>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="emergency_contact_relation">Relation: <span style="color: red;">*</span></label>
                    <select id="emergency_contact_relation" name="emergency_contact_relation" required style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                        <option value="">Select Relation</option>
                        <option value="father" <?php echo (isset($section_data['emergency_contact_relation']) && $section_data['emergency_contact_relation'] == 'father') ? 'selected' : ''; ?>>Father</option>
                        <option value="mother" <?php echo (isset($section_data['emergency_contact_relation']) && $section_data['emergency_contact_relation'] == 'mother') ? 'selected' : ''; ?>>Mother</option>
                        <option value="spouse" <?php echo (isset($section_data['emergency_contact_relation']) && $section_data['emergency_contact_relation'] == 'spouse') ? 'selected' : ''; ?>>Spouse</option>
                        <option value="brother" <?php echo (isset($section_data['emergency_contact_relation']) && $section_data['emergency_contact_relation'] == 'brother') ? 'selected' : ''; ?>>Brother</option>
                        <option value="sister" <?php echo (isset($section_data['emergency_contact_relation']) && $section_data['emergency_contact_relation'] == 'sister') ? 'selected' : ''; ?>>Sister</option>
                        <option value="friend" <?php echo (isset($section_data['emergency_contact_relation']) && $section_data['emergency_contact_relation'] == 'friend') ? 'selected' : ''; ?>>Friend</option>
                        <option value="other" <?php echo (isset($section_data['emergency_contact_relation']) && $section_data['emergency_contact_relation'] == 'other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="emergency_contact_mobile">Emergency Contact Mobile: <span style="color: red;">*</span></label>
                    <input type="tel" id="emergency_contact_mobile" name="emergency_contact_mobile" pattern="[0-9]{10}" 
                           value="<?php echo isset($section_data['emergency_contact_mobile']) ? htmlspecialchars($section_data['emergency_contact_mobile']) : ''; ?>" required>
                </div>
            </div>
            <div class="form-col">
                <!-- Empty column for spacing -->
            </div>
        </div>
        
        <div style="margin-top: 30px; display: flex; gap: 10px;">
            <a href="javascript:history.back()" class="btn btn-secondary">Previous Section</a>
            <button type="submit" name="save_section_3" class="btn">Save & Continue to Final Section</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show/hide disability details
    const physicalDisabilities = document.getElementById('physical_disabilities');
    const disabilityDetailsGroup = document.getElementById('disability_details_group');
    
    physicalDisabilities.addEventListener('change', function() {
        if (this.value === 'yes') {
            disabilityDetailsGroup.style.display = 'block';
        } else {
            disabilityDetailsGroup.style.display = 'none';
        }
    </script>
});