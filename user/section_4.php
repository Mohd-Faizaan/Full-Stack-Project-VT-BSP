<?php
// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_application'])) {
    $form_data = [
        'declaration' => isset($_POST['declaration']) ? 1 : 0,
        'terms_conditions' => isset($_POST['terms_conditions']) ? 1 : 0,
        'additional_comments' => sanitize($_POST['additional_comments']),
        'submission_date' => date('Y-m-d H:i:s')
    ];
    
    // Check if section 4 already exists
    $stmt = $pdo->prepare("SELECT id FROM form_sections WHERE application_id = ? AND section_number = 4");
    $stmt->execute([$user_application['id']]);
    $existing_section = $stmt->fetch();
    
    if ($existing_section) {
        // Update existing section
        $stmt = $pdo->prepare("UPDATE form_sections SET section_data = ?, completed = 1, completed_at = NOW() WHERE id = ?");
        $stmt->execute([json_encode($form_data), $existing_section['id']]);
    } else {
        // Insert new section
        $stmt = $pdo->prepare("INSERT INTO form_sections (application_id, section_number, section_data, completed, completed_at) VALUES (?, 4, ?, 1, NOW())");
        $stmt->execute([$user_application['id'], json_encode($form_data)]);
    }
    
    // Update application status to submitted
    $stmt = $pdo->prepare("UPDATE user_applications SET status = 'submitted', current_section = 4, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$user_application['id']]);
    
    // Redirect to refresh the page
    redirectTo('dashboard.php');
}

// Get existing data if available
$section_data = isset($sections_data[4]) ? json_decode($sections_data[4]['section_data'], true) : [];

// Check if all previous sections are completed
$all_sections_completed = true;
for ($i = 1; $i <= 3; $i++) {
    if (!isset($sections_data[$i]) || !$sections_data[$i]['completed']) {
        $all_sections_completed = false;
        break;
    }
}
?>

<div class="form-container">
    <h2>Section 4: Declaration & Submission</h2>
    
    <?php if (!$all_sections_completed): ?>
        <div class="alert alert-error">
            <strong>Warning:</strong> Please complete all previous sections before submitting your application.
        </div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label for="additional_comments">Additional Comments (Optional):</label>
            <textarea id="additional_comments" name="additional_comments" rows="4" 
                      placeholder="Any additional information you would like to share..."
                      style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;"><?php echo isset($section_data['additional_comments']) ? htmlspecialchars($section_data['additional_comments']) : ''; ?></textarea>
        </div>
        
        <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 30px 0;">
            <h3 style="margin-bottom: 15px; color: #333;">Application Summary</h3>
            
            <?php if (isset($sections_data[1]) && $sections_data[1]['completed']): 
                $personal_data = json_decode($sections_data[1]['section_data'], true); ?>
                <p><strong>Applicant Name:</strong> <?php echo htmlspecialchars($personal_data['full_name']); ?></p>
                <p><strong>Mobile:</strong> <?php echo htmlspecialchars($personal_data['mobile']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($personal_data['email']); ?></p>
            <?php endif; ?>
            
            <?php if (isset($sections_data[2]) && $sections_data[2]['completed']): 
                $education_data = json_decode($sections_data[2]['section_data'], true); ?>
                <p><strong>Qualification:</strong> <?php echo htmlspecialchars($education_data['qualification']); ?></p>
            <?php endif; ?>
            
            <?php if (isset($sections_data[3]) && $sections_data[3]['completed']): 
                $course_data = json_decode($sections_data[3]['section_data'], true);
                // Get course name
                $stmt = $pdo->prepare("SELECT course_name FROM courses WHERE id = ?");
                $stmt->execute([$course_data['preferred_course']]);
                $course_name = $stmt->fetchColumn();
            ?>
                <p><strong>Preferred Course:</strong> <?php echo htmlspecialchars($course_name); ?></p>
                <p><strong>Training Preference:</strong> <?php echo ucfirst(str_replace('_', ' ', $course_data['training_duration_preference'])); ?></p>
            <?php endif; ?>
        </div>
        
        <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 20px; border-radius: 8px; margin: 30px 0;">
            <h3 style="margin-bottom: 15px; color: #856404;">Declaration</h3>
            
            <div style="margin-bottom: 15px;">
                <label style="display: flex; align-items: flex-start; cursor: pointer;">
                    <input type="checkbox" name="declaration" value="1" required 
                           style="margin-right: 10px; margin-top: 5px;" 
                           <?php echo (isset($section_data['declaration']) && $section_data['declaration']) ? 'checked' : ''; ?>>
                    <span style="font-size: 14px; line-height: 1.5;">
                        I hereby declare that all the information provided by me in this application form is true and correct to the best of my knowledge. 
                        I understand that any false information may lead to the rejection of my application or cancellation of admission.
                    </span>
                </label>
            </div>
            
            <div style="margin-bottom: 15px;">
                <label style="display: flex; align-items: flex-start; cursor: pointer;">
                    <input type="checkbox" name="terms_conditions" value="1" required 
                           style="margin-right: 10px; margin-top: 5px;" 
                           <?php echo (isset($section_data['terms_conditions']) && $section_data['terms_conditions']) ? 'checked' : ''; ?>>
                    <span style="font-size: 14px; line-height: 1.5;">
                        I agree to abide by all the terms and conditions of the vocational training program. I understand that 
                        the training schedule, fees, and other conditions are subject to the institute's policies.
                    </span>
                </label>
            </div>
        </div>
        
        <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 8px; margin: 20px 0;">
            <p style="margin: 0; color: #155724; font-weight: 500;">
                <strong>Note:</strong> Once submitted, you will not be able to modify your application. 
                Please review all sections carefully before final submission.
            </p>
        </div>
        
        <div style="margin-top: 30px; display: flex; gap: 10px;">
            <a href="javascript:history.back()" class="btn btn-secondary">Previous Section</a>
            <button type="submit" name="submit_application" class="btn" 
                    <?php echo !$all_sections_completed ? 'disabled' : ''; ?>
                    onclick="return confirm('Are you sure you want to submit your application? You will not be able to modify it after submission.')">
                Submit Application
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Validate checkboxes before submission
    const form = document.querySelector('form');
    const declarationCheckbox = document.querySelector('input[name="declaration"]');
    const termsCheckbox = document.querySelector('input[name="terms_conditions"]');
    
    form.addEventListener('submit', function(e) {
        if (!declarationCheckbox.checked || !termsCheckbox.checked) {
            e.preventDefault();
            alert('Please accept both the declaration and terms & conditions to proceed.');
        }
    });
});
</script>