<?php
// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_section_2'])) {
    $form_data = [
        'qualification' => sanitize($_POST['qualification']),
        'board_university' => sanitize($_POST['board_university']),
        'passing_year' => intval($_POST['passing_year']),
        'percentage' => floatval($_POST['percentage']),
        'computer_knowledge' => $_POST['computer_knowledge'],
        'previous_training' => $_POST['previous_training'],
        'previous_training_details' => sanitize($_POST['previous_training_details']),
        'employment_status' => $_POST['employment_status'],
        'current_occupation' => sanitize($_POST['current_occupation'])
    ];
    
    // Check if section 2 already exists
    $stmt = $pdo->prepare("SELECT id FROM form_sections WHERE application_id = ? AND section_number = 2");
    $stmt->execute([$user_application['id']]);
    $existing_section = $stmt->fetch();
    
    if ($existing_section) {
        // Update existing section
        $stmt = $pdo->prepare("UPDATE form_sections SET section_data = ?, completed = 1, completed_at = NOW() WHERE id = ?");
        $stmt->execute([json_encode($form_data), $existing_section['id']]);
    } else {
        // Insert new section
        $stmt = $pdo->prepare("INSERT INTO form_sections (application_id, section_number, section_data, completed, completed_at) VALUES (?, 2, ?, 1, NOW())");
        $stmt->execute([$user_application['id'], json_encode($form_data)]);
    }
    
    // Update current section to 3
    $stmt = $pdo->prepare("UPDATE user_applications SET current_section = 3 WHERE id = ?");
    $stmt->execute([$user_application['id']]);
    
    // Redirect to refresh the page
    redirectTo('dashboard.php');
}

// Get existing data if available
$section_data = isset($sections_data[2]) ? json_decode($sections_data[2]['section_data'], true) : [];
?>

<div class="form-container">
    <h2>Section 2: Educational & Professional Background</h2>
    
    <form method="POST">
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="qualification">Highest Qualification: <span style="color: red;">*</span></label>
                    <select id="qualification" name="qualification" required style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                        <option value="">Select Qualification</option>
                        <option value="10th" <?php echo (isset($section_data['qualification']) && $section_data['qualification'] == '10th') ? 'selected' : ''; ?>>10th Pass</option>
                        <option value="12th" <?php echo (isset($section_data['qualification']) && $section_data['qualification'] == '12th') ? 'selected' : ''; ?>>12th Pass</option>
                        <option value="diploma" <?php echo (isset($section_data['qualification']) && $section_data['qualification'] == 'diploma') ? 'selected' : ''; ?>>Diploma</option>
                        <option value="graduation" <?php echo (isset($section_data['qualification']) && $section_data['qualification'] == 'graduation') ? 'selected' : ''; ?>>Graduation</option>
                        <option value="post_graduation" <?php echo (isset($section_data['qualification']) && $section_data['qualification'] == 'post_graduation') ? 'selected' : ''; ?>>Post Graduation</option>
                    </select>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="board_university">Board/University: <span style="color: red;">*</span></label>
                    <input type="text" id="board_university" name="board_university" 
                           value="<?php echo isset($section_data['board_university']) ? htmlspecialchars($section_data['board_university']) : ''; ?>" required>
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="passing_year">Passing Year: <span style="color: red;">*</span></label>
                    <select id="passing_year" name="passing_year" required style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                        <option value="">Select Year</option>
                        <?php 
                        $current_year = date('Y');
                        for ($year = $current_year; $year >= ($current_year - 30); $year--): ?>
                            <option value="<?php echo $year; ?>" <?php echo (isset($section_data['passing_year']) && $section_data['passing_year'] == $year) ? 'selected' : ''; ?>>
                                <?php echo $year; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="percentage">Percentage/CGPA: <span style="color: red;">*</span></label>
                    <input type="number" id="percentage" name="percentage" step="0.01" min="0" max="100" 
                           value="<?php echo isset($section_data['percentage']) ? $section_data['percentage'] : ''; ?>" required>
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="computer_knowledge">Computer Knowledge: <span style="color: red;">*</span></label>
                    <select id="computer_knowledge" name="computer_knowledge" required style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                        <option value="">Select Level</option>
                        <option value="basic" <?php echo (isset($section_data['computer_knowledge']) && $section_data['computer_knowledge'] == 'basic') ? 'selected' : ''; ?>>Basic</option>
                        <option value="intermediate" <?php echo (isset($section_data['computer_knowledge']) && $section_data['computer_knowledge'] == 'intermediate') ? 'selected' : ''; ?>>Intermediate</option>
                        <option value="advanced" <?php echo (isset($section_data['computer_knowledge']) && $section_data['computer_knowledge'] == 'advanced') ? 'selected' : ''; ?>>Advanced</option>
                        <option value="none" <?php echo (isset($section_data['computer_knowledge']) && $section_data['computer_knowledge'] == 'none') ? 'selected' : ''; ?>>No Knowledge</option>
                    </select>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="previous_training">Any Previous Vocational Training: <span style="color: red;">*</span></label>
                    <select id="previous_training" name="previous_training" required style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                        <option value="">Select Option</option>
                        <option value="yes" <?php echo (isset($section_data['previous_training']) && $section_data['previous_training'] == 'yes') ? 'selected' : ''; ?>>Yes</option>
                        <option value="no" <?php echo (isset($section_data['previous_training']) && $section_data['previous_training'] == 'no') ? 'selected' : ''; ?>>No</option>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="form-group" id="training_details_group" <?php echo (!isset($section_data['previous_training']) || $section_data['previous_training'] != 'yes') ? 'style="display: none;"' : ''; ?>>
            <label for="previous_training_details">Previous Training Details:</label>
            <textarea id="previous_training_details" name="previous_training_details" rows="3" 
                      placeholder="Please provide details about your previous vocational training..."
                      style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;"><?php echo isset($section_data['previous_training_details']) ? htmlspecialchars($section_data['previous_training_details']) : ''; ?></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="employment_status">Current Employment Status: <span style="color: red;">*</span></label>
                    <select id="employment_status" name="employment_status" required style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                        <option value="">Select Status</option>
                        <option value="unemployed" <?php echo (isset($section_data['employment_status']) && $section_data['employment_status'] == 'unemployed') ? 'selected' : ''; ?>>Unemployed</option>
                        <option value="employed" <?php echo (isset($section_data['employment_status']) && $section_data['employment_status'] == 'employed') ? 'selected' : ''; ?>>Employed</option>
                        <option value="self_employed" <?php echo (isset($section_data['employment_status']) && $section_data['employment_status'] == 'self_employed') ? 'selected' : ''; ?>>Self Employed</option>
                        <option value="student" <?php echo (isset($section_data['employment_status']) && $section_data['employment_status'] == 'student') ? 'selected' : ''; ?>>Student</option>
                    </select>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group" id="occupation_group" <?php echo (!isset($section_data['employment_status']) || $section_data['employment_status'] == 'unemployed') ? 'style="display: none;"' : ''; ?>>
                    <label for="current_occupation">Current Occupation:</label>
                    <input type="text" id="current_occupation" name="current_occupation" 
                           value="<?php echo isset($section_data['current_occupation']) ? htmlspecialchars($section_data['current_occupation']) : ''; ?>">
                </div>
            </div>
        </div>
        
        <div style="margin-top: 30px; display: flex; gap: 10px;">
            <a href="javascript:history.back()" class="btn btn-secondary">Previous Section</a>
            <button type="submit" name="save_section_2" class="btn">Save & Continue to Section 3</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show/hide previous training details
    const previousTraining = document.getElementById('previous_training');
    const trainingDetailsGroup = document.getElementById('training_details_group');
    
    previousTraining.addEventListener('change', function() {
        if (this.value === 'yes') {
            trainingDetailsGroup.style.display = 'block';
        } else {
            trainingDetailsGroup.style.display = 'none';
        }
    });
    
    // Show/hide current occupation
    const employmentStatus = document.getElementById('employment_status');
    const occupationGroup = document.getElementById('occupation_group');
    
    employmentStatus.addEventListener('change', function() {
        if (this.value === 'unemployed') {
            occupationGroup.style.display = 'none';
        } else {
            occupationGroup.style.display = 'block';
        }
    });
});
</script>