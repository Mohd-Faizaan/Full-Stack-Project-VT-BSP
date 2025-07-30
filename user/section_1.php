<?php
// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_section_1'])) {
    $form_data = [
        'full_name' => sanitize($_POST['full_name']),
        'father_name' => sanitize($_POST['father_name']),
        'mother_name' => sanitize($_POST['mother_name']),
        'date_of_birth' => $_POST['date_of_birth'],
        'gender' => $_POST['gender'],
        'category' => $_POST['category'],
        'mobile' => sanitize($_POST['mobile']),
        'email' => sanitize($_POST['email']),
        'address' => sanitize($_POST['address']),
        'city' => sanitize($_POST['city']),
        'state' => sanitize($_POST['state']),
        'pincode' => sanitize($_POST['pincode'])
    ];
    
    // Check if section 1 already exists
    $stmt = $pdo->prepare("SELECT id FROM form_sections WHERE application_id = ? AND section_number = 1");
    $stmt->execute([$user_application['id']]);
    $existing_section = $stmt->fetch();
    
    if ($existing_section) {
        // Update existing section
        $stmt = $pdo->prepare("UPDATE form_sections SET section_data = ?, completed = 1, completed_at = NOW() WHERE id = ?");
        $stmt->execute([json_encode($form_data), $existing_section['id']]);
    } else {
        // Insert new section
        $stmt = $pdo->prepare("INSERT INTO form_sections (application_id, section_number, section_data, completed, completed_at) VALUES (?, 1, ?, 1, NOW())");
        $stmt->execute([$user_application['id'], json_encode($form_data)]);
    }
    
    // Update current section to 2
    $stmt = $pdo->prepare("UPDATE user_applications SET current_section = 2 WHERE id = ?");
    $stmt->execute([$user_application['id']]);
    
    // Redirect to refresh the page
    redirectTo('dashboard.php');
}

// Get existing data if available
$section_data = isset($sections_data[1]) ? json_decode($sections_data[1]['section_data'], true) : [];
?>

<div class="form-container">
    <h2>Section 1: Personal Information</h2>
    
    <form method="POST">
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="full_name">Full Name: <span style="color: red;">*</span></label>
                    <input type="text" id="full_name" name="full_name" 
                           value="<?php echo isset($section_data['full_name']) ? htmlspecialchars($section_data['full_name']) : ''; ?>" required>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="father_name">Father's Name: <span style="color: red;">*</span></label>
                    <input type="text" id="father_name" name="father_name" 
                           value="<?php echo isset($section_data['father_name']) ? htmlspecialchars($section_data['father_name']) : ''; ?>" required>
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="mother_name">Mother's Name: <span style="color: red;">*</span></label>
                    <input type="text" id="mother_name" name="mother_name" 
                           value="<?php echo isset($section_data['mother_name']) ? htmlspecialchars($section_data['mother_name']) : ''; ?>" required>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="date_of_birth">Date of Birth: <span style="color: red;">*</span></label>
                    <input type="date" id="date_of_birth" name="date_of_birth" 
                           value="<?php echo isset($section_data['date_of_birth']) ? $section_data['date_of_birth'] : ''; ?>" required>
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="gender">Gender: <span style="color: red;">*</span></label>
                    <select id="gender" name="gender" required style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                        <option value="">Select Gender</option>
                        <option value="male" <?php echo (isset($section_data['gender']) && $section_data['gender'] == 'male') ? 'selected' : ''; ?>>Male</option>
                        <option value="female" <?php echo (isset($section_data['gender']) && $section_data['gender'] == 'female') ? 'selected' : ''; ?>>Female</option>
                        <option value="other" <?php echo (isset($section_data['gender']) && $section_data['gender'] == 'other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="category">Category: <span style="color: red;">*</span></label>
                    <select id="category" name="category" required style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;">
                        <option value="">Select Category</option>
                        <option value="general" <?php echo (isset($section_data['category']) && $section_data['category'] == 'general') ? 'selected' : ''; ?>>General</option>
                        <option value="obc" <?php echo (isset($section_data['category']) && $section_data['category'] == 'obc') ? 'selected' : ''; ?>>OBC</option>
                        <option value="sc" <?php echo (isset($section_data['category']) && $section_data['category'] == 'sc') ? 'selected' : ''; ?>>SC</option>
                        <option value="st" <?php echo (isset($section_data['category']) && $section_data['category'] == 'st') ? 'selected' : ''; ?>>ST</option>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="mobile">Mobile Number: <span style="color: red;">*</span></label>
                    <input type="tel" id="mobile" name="mobile" pattern="[0-9]{10}" 
                           value="<?php echo isset($section_data['mobile']) ? htmlspecialchars($section_data['mobile']) : ''; ?>" required>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="email">Email Address: <span style="color: red;">*</span></label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo isset($section_data['email']) ? htmlspecialchars($section_data['email']) : ''; ?>" required>
                </div>
            </div>
        </div>
        
        <div class="form-group">
            <label for="address">Complete Address: <span style="color: red;">*</span></label>
            <textarea id="address" name="address" rows="3" required 
                      style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px;"><?php echo isset($section_data['address']) ? htmlspecialchars($section_data['address']) : ''; ?></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="city">City: <span style="color: red;">*</span></label>
                    <input type="text" id="city" name="city" 
                           value="<?php echo isset($section_data['city']) ? htmlspecialchars($section_data['city']) : ''; ?>" required>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="state">State: <span style="color: red;">*</span></label>
                    <input type="text" id="state" name="state" 
                           value="<?php echo isset($section_data['state']) ? htmlspecialchars($section_data['state']) : ''; ?>" required>
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="pincode">PIN Code: <span style="color: red;">*</span></label>
                    <input type="text" id="pincode" name="pincode" pattern="[0-9]{6}" 
                           value="<?php echo isset($section_data['pincode']) ? htmlspecialchars($section_data['pincode']) : ''; ?>" required>
                </div>
            </div>
            <div class="form-col">
                <!-- Empty column for spacing -->
            </div>
        </div>
        
        <div style="margin-top: 30px;">
            <button type="submit" name="save_section_1" class="btn">Save & Continue to Section 2</button>
        </div>
    </form>
</div>