<?php

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_section_2'])) {
    $form_data = array(
        'course_name' => $_POST['course_name'],
        'branch' => strtoupper(sanitize($_POST['branch'])),
        'college_name' => strtoupper(sanitize($_POST['college_name'])),
        'city_name' => strtoupper(sanitize($_POST['city_name']))

    );
    
    // Check if section 2 already exists
    $stmt = $pdo->prepare("SELECT id FROM form_sections WHERE application_id = ? AND section_number = 2");
    $stmt->execute(array($user_application['id']));
    $existing_section = $stmt->fetch();
    
    if ($existing_section) {
        // Update existing section
        $stmt = $pdo->prepare("UPDATE form_sections SET section_data = ?, completed = 1, completed_at = NOW() WHERE id = ?");
        $stmt->execute(array(json_encode($form_data), $existing_section['id']));
    } else {
        // Insert new section
        $stmt = $pdo->prepare("INSERT INTO form_sections (application_id, section_number, section_data, completed, completed_at) VALUES (?, 2, ?, 1, NOW())");
        $stmt->execute(array($user_application['id'], json_encode($form_data)));
    }
    
    // Update current section to 3
    $stmt = $pdo->prepare("UPDATE user_applications SET current_section = GREATEST(current_section, 3) WHERE id = ?");
    $stmt->execute(array($user_application['id']));
    
    $success_message = "Course information saved successfully!";
    
    // Refresh to update progress
    echo "<script>setTimeout(function() { location.reload(); }, 1500);</script>";
}

// Handle AJAX request for section navigation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_current_section'])) {
    $target_section = (int)$_POST['update_current_section'];
    
    try {
        // Update current section in database
        $stmt = $pdo->prepare("UPDATE user_applications SET current_section = ? WHERE id = ?");
        $stmt->execute(array($target_section, $user_application['id']));
        
        // Return JSON response
        header('Content-Type: application/json');
        echo json_encode(array('status' => 'success', 'message' => 'Section updated successfully'));
        exit;
    } catch (Exception $e) {
        header('Content-Type: application/json');
        header('HTTP/1.1 500 Internal Server Error');
        echo json_encode(array('status' => 'error', 'message' => 'Failed to update section'));
        exit;
    }
}

// Get existing data if available
$section_data = isset($sections_data[2]) ? json_decode($sections_data[2]['section_data'], true) : array();

// Fetch active courses from database (only course names)
$stmt = $pdo->query("SELECT id, course_name FROM courses WHERE status = 'active' ORDER BY course_name ASC");
$available_courses = $stmt->fetchAll();
?>

<div class="form-container">
    <h2>Section 2: Course Information</h2>
    
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <form method="POST" autocomplete="off">
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="course_name">Course Name: <span class="required">*</span></label>
                    <div class="custom-select">
                        <select id="course_name" name="course_name" required>
                            <option value="">Select Course</option>
                            <?php if (empty($available_courses)): ?>
                                <!-- Fallback options if no courses are added by admin -->
                                <option value="BE" <?php echo (isset($section_data['course_name']) && $section_data['course_name'] == 'BE') ? 'selected' : ''; ?>>BE (Bachelor of Engineering)</option>
                                <option value="BTech" <?php echo (isset($section_data['course_name']) && $section_data['course_name'] == 'BTech') ? 'selected' : ''; ?>>B.Tech (Bachelor of Technology)</option>
                                <option value="Diploma" <?php echo (isset($section_data['course_name']) && $section_data['course_name'] == 'Diploma') ? 'selected' : ''; ?>>Diploma in Engineering</option>
                                <option value="MTech" <?php echo (isset($section_data['course_name']) && $section_data['course_name'] == 'MTech') ? 'selected' : ''; ?>>M.Tech (Master of Technology)</option>
                                <option value="ME" <?php echo (isset($section_data['course_name']) && $section_data['course_name'] == 'ME') ? 'selected' : ''; ?>>ME (Master of Engineering)</option>
                                <option value="BSc" <?php echo (isset($section_data['course_name']) && $section_data['course_name'] == 'BSc') ? 'selected' : ''; ?>>B.Sc (Bachelor of Science)</option>
                                <option value="MSc" <?php echo (isset($section_data['course_name']) && $section_data['course_name'] == 'MSc') ? 'selected' : ''; ?>>M.Sc (Master of Science)</option>
                                <option value="BCA" <?php echo (isset($section_data['course_name']) && $section_data['course_name'] == 'BCA') ? 'selected' : ''; ?>>BCA (Bachelor of Computer Applications)</option>
                                <option value="MCA" <?php echo (isset($section_data['course_name']) && $section_data['course_name'] == 'MCA') ? 'selected' : ''; ?>>MCA (Master of Computer Applications)</option>
                                <option value="BBA" <?php echo (isset($section_data['course_name']) && $section_data['course_name'] == 'BBA') ? 'selected' : ''; ?>>BBA (Bachelor of Business Administration)</option>
                                <option value="MBA" <?php echo (isset($section_data['course_name']) && $section_data['course_name'] == 'MBA') ? 'selected' : ''; ?>>MBA (Master of Business Administration)</option>
                                <option value="Other" <?php echo (isset($section_data['course_name']) && $section_data['course_name'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                            <?php else: ?>
                                <!-- Dynamic options from admin-added courses -->
                                <?php foreach ($available_courses as $course): ?>
                                    <option value="<?php echo htmlspecialchars($course['course_name']); ?>"
                                        <?php echo (isset($section_data['course_name']) && $section_data['course_name'] == $course['course_name']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($course['course_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                                <!-- Always keep "Other" option -->
                                <option value="Other" <?php echo (isset($section_data['course_name']) && $section_data['course_name'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="branch">Branch/Specialization: <span class="required">*</span></label>
                    <input type="text" id="branch" name="branch" 
                           value="<?php echo isset($section_data['branch']) ? htmlspecialchars($section_data['branch']) : ''; ?>" 
                           placeholder="Enter your branch/specialization (e.g., MECHANICAL, COMPUTER SCIENCE, etc.)"
                           required>
                    <small style="color: #7f8c8d; font-size: 0.8rem;">Examples: Mechanical, Computer Science, Electronics, Civil, etc.</small>
                </div>
            </div>
        </div>
        
        <div class="form-group">
            <label for="college_name">College/Institution Name: <span class="required">*</span></label>
            <input type="text" id="college_name" name="college_name" 
                   value="<?php echo isset($section_data['college_name']) ? htmlspecialchars($section_data['college_name']) : ''; ?>" 
                   placeholder="Enter full name of your college/institution"
                   required>
            <small style="color: #7f8c8d; font-size: 0.8rem;">Enter the complete official name of your educational institution</small>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="city_name">City: <span class="required">*</span></label>
                    <input type="text" id="city_name" name="city_name" 
                           value="<?php echo isset($section_data['city_name']) ? htmlspecialchars($section_data['city_name']) : ''; ?>" 
                           placeholder="Enter city where your college is located"
                           required>
                </div>
            </div>
            <div class="form-col">
                <!-- Empty column for spacing -->
            </div>
        </div>
        
        <div class="alert alert-info">
            <strong>Note:</strong> Please ensure all information matches exactly with your educational certificates and documents. 
            This information will be verified during the document submission process.
        </div>
        
        <div style="margin-top: 30px; display: flex; gap: 10px; justify-content: space-between;">
            <button type="button" onclick="goToPreviousSection()" class="btn btn-secondary">
                ← Previous Section
            </button>
            <button type="submit" name="save_section_2" class="btn btn-primary">
                Save & Continue to Section 3
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Course name change handler
    var courseSelect = document.getElementById('course_name');
    var branchInput = document.getElementById('branch');
    
    // Dynamic branch suggestions based on selected course
    var branchSuggestions = {
        'BE': ['Mechanical Engineering', 'Civil Engineering', 'Electrical Engineering'],
        'BTech': ['Computer Science', 'Information Technology', 'Electronics'],
        'Diploma': ['Mechanical Engineering', 'Civil Engineering', 'Electrical Engineering'],
        'MTech': ['Computer Science', 'Structural Engineering', 'Thermal Engineering'],
        'ME': ['Mechanical Engineering', 'Civil Engineering', 'Electrical Engineering'],
        'BSc': ['Physics', 'Chemistry', 'Mathematics', 'Computer Science'],
        'MSc': ['Physics', 'Chemistry', 'Mathematics', 'Computer Science'],
        'BCA': ['Computer Applications'],
        'MCA': ['Computer Applications'],
        'BBA': ['General Management', 'Marketing', 'Finance'],
        'MBA': ['General Management', 'Marketing', 'Finance']
    };
    
    courseSelect.addEventListener('change', function() {
        var selectedCourse = this.value;
        
        // Set branch suggestions if available
        if (branchSuggestions[selectedCourse]) {
            branchInput.placeholder = 'e.g., ' + branchSuggestions[selectedCourse].slice(0, 2).join(', ');
        } else {
            branchInput.placeholder = 'Enter your branch/specialization';
        }
        
        // Clear existing value when course changes
        if (branchInput.value && selectedCourse !== branchInput.getAttribute('data-last-course')) {
            branchInput.value = '';
        }
        branchInput.setAttribute('data-last-course', selectedCourse);
    });
    
    // Trigger change event if a course is pre-selected
    if (courseSelect.value) {
        courseSelect.dispatchEvent(new Event('change'));
    }
});

// Function to go to previous section - SECTION 2 goes to SECTION 1
function goToPreviousSection() {
    // Show loading state
    var btn = event.target;
    var originalText = btn.innerHTML;
    btn.innerHTML = '<span style="display: inline-block; width: 12px; height: 12px; border: 2px solid #ffffff; border-top: 2px solid transparent; border-radius: 50%; animation: spin 1s linear infinite; margin-right: 5px;"></span>Loading...';
    btn.disabled = true;
    
    // Create FormData and send AJAX request
    var formData = new FormData();
    formData.append('update_current_section', '1');
    
    var xhr = new XMLHttpRequest();
    xhr.open('POST', window.location.href.split('?')[0], true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.status === 'success') {
                        // Redirect to section 1
                        setTimeout(function() {
                            var baseUrl = window.location.href.split('?')[0];
                            window.location.href = baseUrl + '?tab=1';
                        }, 300);
                    } else {
                        throw new Error('Server returned error status');
                    }
                } catch (e) {
                    console.error('AJAX Error:', e);
                    // Restore button
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                    
                    // Fallback: direct navigation
                    setTimeout(function() {
                        var baseUrl = window.location.href.split('?')[0];
                        window.location.href = baseUrl + '?tab=1';
                    }, 500);
                }
            } else {
                console.error('AJAX Error: HTTP ' + xhr.status);
                // Restore button
                btn.innerHTML = originalText;
                btn.disabled = false;
                
                // Fallback: direct navigation
                setTimeout(function() {
                    var baseUrl = window.location.href.split('?')[0];
                    window.location.href = baseUrl + '?tab=1';
                }, 500);
            }
        }
    };
    
    xhr.send(formData);
}
</script>

<style>
/* Form styling consistency */
.form-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 30px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.form-col {
    flex: 1;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 500;
    color: #333;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
    transition: border-color 0.3s ease;
    box-sizing: border-box;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #007bff;
    box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
}

.required {
    color: #dc3545;
}

.alert {
    padding: 12px;
    border-radius: 5px;
    margin-bottom: 20px;
}

.alert-success {
    background-color: #d4edda;
    border: 1px solid #c3e6cb;
    color: #155724;
}

.alert-info {
    background-color: #d1ecf1;
    border: 1px solid #bee5eb;
    color: #0c5460;
}

.custom-select select {
    background-color: white;
    background-image: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><path fill="none" stroke="%23333" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2 5l6 6 6-6"/></svg>');
    background-repeat: no-repeat;
    background-position: right 8px center;
    background-size: 16px;
    padding-right: 40px;
}

/* Button styles */
.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    min-width: 120px;
}

.btn-primary {
    background-color: #007bff;
    color: white;
}

.btn-primary:hover:not(:disabled) {
    background-color: #0056b3;
    transform: translateY(-1px);
}

.btn-secondary {
    background-color: #6c757d;
    color: white;
}

.btn-secondary:hover:not(:disabled) {
    background-color: #545b62;
    transform: translateY(-1px);
}

.btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none !important;
}

/* Loading spinner animation */
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>