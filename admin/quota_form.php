<?php
require_once 'functions.php';

// Get date from URL. If not present, redirect back to date selection.
if (!isset($_GET['date']) || empty($_GET['date'])) {
    header('Location: admin_quota.php');
    exit();
}

$selected_date = htmlspecialchars($_GET['date']);
$formatted_date = date('M j, Y', strtotime($selected_date));

// Check if the selected date is full
$quota_count = getQuotaCountForDateAdmin($selected_date);
if ($quota_count >= 20) {
    // Redirect back with an error message (optional)
    header('Location: admin_quota.php?error=date_full');
    exit();
}

// Get courses for the dropdown
$courses = getCourses();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Quota Student Registration</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg, #f5f7fa, #c3cfe2); min-height: 100vh; padding: 20px; }
        .quota-form-container { max-width: 1200px; margin: 0 auto; background: white; border-radius: 25px; box-shadow: 0 30px 60px rgba(0,0,0,0.15); }
        .form-header { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 45px; display: flex; justify-content: space-between; align-items: center; }
        .form-title { font-size: 3rem; font-weight: 800; }
        .selected-date-info { background: rgba(255,255,255,0.15); padding: 30px; border-radius: 25px; text-align: center; }
        .date-value { font-size: 1.6rem; font-weight: 700; }
        .quota-used { background: rgba(255,255,255,0.25); padding: 8px 15px; border-radius: 18px; font-weight: 600; }
        .section-container { padding: 55px; border-bottom: 1px solid #f1f3f4; }
        .section-title { font-size: 2.2rem; font-weight: 800; color: #2c3e50; margin-bottom: 10px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 35px; }
        .form-group-full { grid-column: 1 / -1; }
        .form-label { display: block; margin-bottom: 15px; font-weight: 700; }
        .required { color: #e74c3c; }
        .form-control { width: 100%; padding: 20px 22px; border: 2px solid #e9ecef; border-radius: 18px; font-size: 1.1rem; }
        .duration-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 25px; }
        .duration-option input[type="radio"] { display: none; }
        .duration-label { display: block; padding: 30px; border: 3px solid #e9ecef; border-radius: 20px; cursor: pointer; text-align: center; }
        .duration-option input[type="radio"]:checked + .duration-label { border-color: #28a745; background: #d4edda; }
        .radio-options { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; }
        .radio-option input[type="radio"] { display: none; }
        .radio-label { display: flex; align-items: center; gap: 25px; padding: 30px; border: 3px solid #e9ecef; border-radius: 18px; cursor: pointer; }
        .radio-option input[type="radio"]:checked + .radio-label { border-color: #28a745; background: #d4edda; }
        .file-input { display: none; }
        .file-upload-area { display: block; padding: 45px; border: 4px dashed #dee2e6; border-radius: 25px; cursor: pointer; text-align: center; }
        .file-upload-area.file-selected { border-color: #28a745; background: #d4edda; }
        .file-status { margin-top: 18px; padding: 15px 25px; border-radius: 15px; font-size: 1rem; font-weight: 700; display: none; }
        .file-status.success { background: #d4edda; color: #155724; display: block; }
        .file-status.error { background: #f8d7da; color: #721c24; display: block; }
        .form-actions { background: #f8f9fa; padding: 55px; }
        .action-buttons { display: flex; justify-content: space-between; }
        .btn { padding: 20px 40px; border: none; border-radius: 18px; cursor: pointer; font-weight: 700; font-size: 1.15rem; text-decoration: none; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-primary { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .btn-primary:disabled { opacity: 0.7; cursor: not-allowed; }
    </style>
</head>
<body>
    <div class="quota-form-container">
        <div class="form-header">
            <div>
                <h1 class="form-title">Admin Quota Student Registration</h1>
                <div class="form-subtitle">Complete all sections to register a student</div>
            </div>
            <div class="selected-date-info">
                <div class="date-label">Selected Training Date</div>
                <div class="date-value"><?php echo $formatted_date; ?></div>
                <div class="quota-used"><?php echo $quota_count; ?>/20 seats used</div>
            </div>
        </div>

        <form id="admin-quota-form">
            <input type="hidden" name="training_start_date" value="<?php echo $selected_date; ?>">
            
            <div class="section-container">
                <h2 class="section-title">1. Personal Information</h2>
                <div class="form-grid">
                    <div class="form-group"><label for="full_name" class="form-label">Full Name <span class="required">*</span></label><input type="text" id="full_name" name="full_name" required class="form-control"></div>
                    <div class="form-group"><label for="father_guardian_name" class="form-label">Father/Guardian Name <span class="required">*</span></label><input type="text" id="father_guardian_name" name="father_guardian_name" required class="form-control"></div>
                    <div class="form-group"><label for="date_of_birth" class="form-label">Date of Birth <span class="required">*</span></label><input type="date" id="date_of_birth" name="date_of_birth" required class="form-control" max="<?php echo date('Y-m-d', strtotime('-16 years')); ?>"></div>
                    <div class="form-group"><label for="gender" class="form-label">Gender <span class="required">*</span></label><select id="gender" name="gender" required class="form-control"><option value="">Select</option><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select></div>
                    <div class="form-group"><label for="mobile" class="form-label">Mobile Number <span class="required">*</span></label><input type="tel" id="mobile" name="mobile" required class="form-control" pattern="^[6-9][0-9]{9}$" maxlength="10"></div>
                    <div class="form-group"><label for="whatsapp_number" class="form-label">WhatsApp Number <span class="required">*</span></label><input type="tel" id="whatsapp_number" name="whatsapp_number" required class="form-control" pattern="^[6-9][0-9]{9}$" maxlength="10"></div>
                    <div class="form-group form-group-full"><label for="email" class="form-label">Email Address <span class="required">*</span></label><input type="email" id="email" name="email" required class="form-control"></div>
                    <div class="form-group"><label for="aadhaar_number" class="form-label">Aadhaar Number <span class="required">*</span></label><input type="text" id="aadhaar_number" name="aadhaar_number" required class="form-control" maxlength="14" placeholder="XXXX XXXX XXXX"></div>
                    <div class="form-group form-group-full"><label for="address" class="form-label">Address <span class="required">*</span></label><textarea id="address" name="address" rows="3" required class="form-control"></textarea></div>
                    <div class="form-group"><label for="city" class="form-label">City <span class="required">*</span></label><input type="text" id="city" name="city" required class="form-control"></div>
                    <div class="form-group"><label for="state" class="form-label">State <span class="required">*</span></label><input type="text" id="state" name="state" required class="form-control"></div>
                    <div class="form-group"><label for="pincode" class="form-label">PIN Code <span class="required">*</span></label><input type="text" id="pincode" name="pincode" required class="form-control" pattern="[0-9]{6}" maxlength="6"></div>
                </div>
            </div>

            <div class="section-container">
                <h2 class="section-title">2. Course Information</h2>
                <div class="form-grid">
                    <div class="form-group"><label for="course_name" class="form-label">Course Name <span class="required">*</span></label><select id="course_name" name="course_name" required class="form-control"><option value="">Select Course</option><?php foreach ($courses as $course): ?><option value="<?php echo htmlspecialchars($course); ?>"><?php echo htmlspecialchars($course); ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label for="branch" class="form-label">Branch <span class="required">*</span></label><input type="text" id="branch" name="branch" required class="form-control"></div>
                    <div class="form-group form-group-full"><label for="college_name" class="form-label">College Name <span class="required">*</span></label><input type="text" id="college_name" name="college_name" required class="form-control"></div>
                    <div class="form-group"><label for="city_name" class="form-label">College City <span class="required">*</span></label><input type="text" id="city_name" name="city_name" required class="form-control"></div>
                </div>
            </div>

            <div class="section-container">
                <h2 class="section-title">3. Training Details</h2>
                <div class="form-group">
                    <label class="form-label">Training Duration <span class="required">*</span></label>
                    <div class="duration-grid">
                        <div class="duration-option"><input type="radio" id="d2" name="training_duration" value="2_weeks_orientation" required><label for="d2" class="duration-label">2 Weeks</label></div>
                        <div class="duration-option"><input type="radio" id="d4" name="training_duration" value="4_weeks_project" required><label for="d4" class="duration-label">4 Weeks</label></div>
                        <div class="duration-option"><input type="radio" id="d8" name="training_duration" value="8_weeks_project" required><label for="d8" class="duration-label">8 Weeks</label></div>
                        <div class="duration-option"><input type="radio" id="d12" name="training_duration" value="12_weeks_project" required><label for="d12" class="duration-label">12 Weeks</label></div>
                        <div class="duration-option"><input type="radio" id="d16" name="training_duration" value="16_weeks_project" required><label for="d16" class="duration-label">16 Weeks</label></div>
                        <div class="duration-option"><input type="radio" id="d20" name="training_duration" value="20_weeks_project" required><label for="d20" class="duration-label">20 Weeks</label></div>
                    </div>
                </div>
                
                <!-- Added training start date field to show user-selected date -->
                <div class="form-group form-group-full">
                    <label for="display_training_date" class="form-label">Training Start Date <span class="required">*</span></label>
                    <input type="date" id="display_training_date" name="display_training_date" required class="form-control" value="<?php echo $selected_date; ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                    <small style="color: #6c757d; margin-top: 8px; display: block;">This is the training date you selected. It cannot be changed from this form.</small>
                </div>
            </div>

            <div class="section-container">
                <h2 class="section-title">4. Document Upload</h2>
                <div class="form-group form-group-full">
                    <label for="bonafide_certificate" class="form-label">Bonafide Certificate <span class="required">*</span></label>
                    <input type="file" id="bonafide_certificate" name="bonafide_certificate" required accept=".pdf,.jpg,.jpeg,.png" class="file-input" onchange="handleFileSelect(this, 'bonafide-upload-area', 'bonafide-status')">
                    <label for="bonafide_certificate" id="bonafide-upload-area" class="file-upload-area">Click to upload (PDF, JPG, PNG - Max 5MB)</label>
                    <div id="bonafide-status" class="file-status"></div>
                </div>
                <div class="form-group form-group-full">
                    <label class="form-label">Are student's parents working in BSP? <span class="required">*</span></label>
                    <div class="radio-options">
                        <div class="radio-option"><input type="radio" id="bsp_yes" name="parents_working_bsp" value="yes" required onchange="toggleOPDUpload()"><label for="bsp_yes" class="radio-label">✅ Yes</label></div>
                        <div class="radio-option"><input type="radio" id="bsp_no" name="parents_working_bsp" value="no" required onchange="toggleOPDUpload()"><label for="bsp_no" class="radio-label">❌ No</label></div>
                    </div>
                </div>
                <div class="form-group form-group-full" id="opd-upload-section" style="display: none;">
                    <label for="opd_front_page" class="form-label">OPD Front Page Photo <span class="required">*</span></label>
                    <input type="file" id="opd_front_page" name="opd_front_page" accept=".pdf,.jpg,.jpeg,.png" class="file-input" onchange="handleFileSelect(this, 'opd-upload-area', 'opd-status')">
                    <label for="opd_front_page" id="opd-upload-area" class="file-upload-area">Click to upload (PDF, JPG, PNG - Max 5MB)</label>
                    <div id="opd-status" class="file-status"></div>
                </div>
            </div>

            <div class="form-actions">
                <div class="action-buttons">
                    <a href="admin_quota.php?clear_session=1" class="btn btn-secondary">← Back to Date Selection</a>
                    <button type="submit" class="btn btn-primary" id="submit-btn">✓ Submit Application</button>
                </div>
            </div>
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('admin-quota-form');
        const submitBtn = document.getElementById('submit-btn');

        form.addEventListener('submit', function(e) {
            e.preventDefault();

            if (submitBtn.disabled) return;

            // Simple client-side validation
            if (!form.checkValidity()) {
                alert('Please fill out all required fields marked with *');
                form.reportValidity(); // Shows native browser validation popups
                return;
            }

            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Submitting...';

            const formData = new FormData(form);

            // FIXED: Add the submit button's action to the form data
            // This is the key fix for your "Invalid request" error.
            formData.append('submit_admin_quota_application', 'true');

            fetch('quota_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    // If we get a server error status (like 500), handle it
                    throw new Error(`Server responded with status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    alert('Application Submitted Successfully!\nApplication ID: ' + data.application_id);
                    // Redirect to the date selection page with a success message
                    window.location.href = 'admin_quota.php?success=1&app_id=' + encodeURIComponent(data.application_id);
                } else {
                    // Show specific error from server
                    alert('Error: ' + data.message);
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '✓ Submit Application';
                }
            })
            .catch(error => {
                console.error('Submission Fetch Error:', error);
                alert('A critical error occurred. Please check the console and contact support.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '✓ Submit Application';
            });
        });
    });

    function toggleOPDUpload() {
        const opdSection = document.getElementById('opd-upload-section');
        const opdInput = document.getElementById('opd_front_page');
        const isBspYes = document.getElementById('bsp_yes').checked;
        
        opdSection.style.display = isBspYes ? 'block' : 'none';
        opdInput.required = isBspYes;
        if (!isBspYes) {
            opdInput.value = ''; // Clear file input if not required
        }
    }

    function handleFileSelect(input, areaId, statusId) {
        const file = input.files[0];
        const area = document.getElementById(areaId);
        const status = document.getElementById(statusId);

        if (file) {
            const fileSizeMB = (file.size / 1024 / 1024).toFixed(2);
            area.textContent = `${file.name} (${fileSizeMB} MB)`;

            if (file.size > 5 * 1024 * 1024) {
                status.textContent = 'File size exceeds 5MB limit!';
                status.className = 'file-status error';
                area.classList.remove('file-selected');
                input.value = ''; // Clear invalid file
            } else {
                status.textContent = 'File selected successfully.';
                status.className = 'file-status success';
                area.classList.add('file-selected');
            }
        }
    }
    
    // Aadhaar auto-formatting
    document.getElementById('aadhaar_number').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, ''); // Remove non-digits
        let formatted = value.replace(/(\d{4})(?=\d)/g, '$1 '); // Add space after every 4 digits
        e.target.value = formatted.slice(0, 14); // Limit to 12 digits + 2 spaces
    });
    </script>
</body>
</html>
