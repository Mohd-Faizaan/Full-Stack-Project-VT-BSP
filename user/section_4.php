<?php
// TEMPORARY DEBUGGING - REMOVE AFTER FIXING
//error_reporting(E_ALL);
//ini_set('display_errors', 1);

//echo "<pre style='background:#f0f0f0;padding:20px;'>";
//echo "SESSION: "; print_r($_SESSION);
//echo "POST: "; print_r($_POST);
//echo "FILES: "; print_r($_FILES);
//echo "</pre>";

// Ensure session is started at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Initialize variables
$error_message = '';
$success_message = '';
$show_success = false;

// Handle AJAX request for section navigation - ADD THIS HANDLER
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && (isset($_POST['save_section_4']) || isset($_POST['parents_working_bsp']))) {
    $upload_success = true;
    $upload_errors = [];
    
    // Basic validation
    if (empty($_FILES['bonafide_certificate']['tmp_name'])) {
        $upload_errors[] = "Bonafide certificate is required.";
        $upload_success = false;
    }
    
    if (empty($_POST['parents_working_bsp'])) {
        $upload_errors[] = "Please specify if parents work in BSP.";
        $upload_success = false;
    } elseif ($_POST['parents_working_bsp'] == 'yes' && empty($_FILES['opd_front_page']['tmp_name'])) {
        $upload_errors[] = "OPD front page is required when parents work in BSP.";
        $upload_success = false;
    }

    // Check if already submitted
    $stmt = $pdo->prepare("SELECT id, completed FROM form_sections WHERE application_id = ? AND section_number = 4");
    $stmt->execute([$user_application['id']]);
    $existing_section = $stmt->fetch();

    if ($existing_section && $existing_section['completed'] == 1) {
        $error_message = "Documents have already been submitted. You cannot submit again.";
        $upload_success = false;
    }

    // Proceed if validation passes
    if ($upload_success) {
        try {
            $pdo->beginTransaction();
            
            $form_data = [
                'parents_working_bsp' => $_POST['parents_working_bsp'],
                'documents_uploaded' => [],
                'submission_time' => date('Y-m-d H:i:s'),
                'ip_address' => $_SERVER['REMOTE_ADDR']
            ];

            $upload_dir = 'uploads/' . $user_application['application_id'] . '/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            // Process file uploads
            $uploads = [
                'bonafide_certificate' => ['required' => true],
                'opd_front_page' => ['required' => ($_POST['parents_working_bsp'] == 'yes')]
            ];

            foreach ($uploads as $field => $config) {
                if ($config['required'] && empty($_FILES[$field]['tmp_name'])) {
                    throw new Exception("$field is required");
                }

                if (!empty($_FILES[$field]['tmp_name'])) {
                    $file = $_FILES[$field];
                    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    
                    if (!in_array($file_ext, ['pdf', 'jpg', 'jpeg', 'png'])) {
                        throw new Exception("$field must be PDF, JPG, or PNG");
                    }
                    
                    if ($file['size'] > 5 * 1024 * 1024) {
                        throw new Exception("$field must be less than 5MB");
                    }
                    
                    $filename = $field . '_' . time() . '.' . $file_ext;
                    if (!move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                        throw new Exception("Failed to upload $field");
                    }
                    
                    $form_data['documents_uploaded'][$field] = $filename;
                }
            }

            // Save to form_sections table
            if ($existing_section) {
                $stmt = $pdo->prepare("UPDATE form_sections SET section_data = ?, completed = 1, completed_at = NOW() WHERE id = ?");
                $stmt->execute([json_encode($form_data), $existing_section['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO form_sections (application_id, section_number, section_data, completed, completed_at) VALUES (?, 4, ?, 1, NOW())");
                $stmt->execute([$user_application['id'], json_encode($form_data)]);
            }

            // Update user application status to submitted
            $stmt = $pdo->prepare("UPDATE user_applications SET status = 'submitted', current_section = 5 WHERE id = ?");
            $stmt->execute([$user_application['id']]);

            // *** NEW: Insert data into user_info table ***
            // Get all section data for this application
            $stmt = $pdo->prepare("SELECT section_number, section_data FROM form_sections WHERE application_id = ? ORDER BY section_number");
            $stmt->execute([$user_application['id']]);
            $all_sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $sections_data = [];
            foreach ($all_sections as $section) {
                $sections_data[$section['section_number']] = $section;
            }
            
            // Insert into user_info table
            if (insertUserInfoData($user_application['application_id'], $sections_data, $_SESSION['user_id'])) {
                error_log("User info data inserted successfully for application: " . $user_application['application_id']);
            } else {
                error_log("Failed to insert user info data for application: " . $user_application['application_id']);
            }

            $pdo->commit();

            // Set success session
            $_SESSION['section_4_success'] = true;
            $_SESSION['section_4_message'] = "✅ Documents uploaded successfully! Application submitted.";
            session_write_close();

            // Redirect
            $redirect_url = (isset($_SERVER['HTTPS']) ? "https://" : "http://") . 
                          $_SERVER['HTTP_HOST'] . 
                          strtok($_SERVER['REQUEST_URI'], '?') . 
                          '?tab=4';
            header("Location: $redirect_url");
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = "Error: " . $e->getMessage();
        }
    } else {
        $error_message = "❌ " . implode('<br>', $upload_errors);
    }
}

// Success message handling
// Check for success in session first
if (!empty($_SESSION['section_4_success'])) {
    $show_success = true;
    $success_message = isset($_SESSION['section_4_message']) ? $_SESSION['section_4_message'] : 'Documents uploaded successfully!';
    // Clear immediately
    unset($_SESSION['section_4_success']);
    unset($_SESSION['section_4_message']);
} 
// Fallback to GET parameter
elseif (!empty($_GET['success'])) {
    $show_success = true;
    $success_message = 'Documents uploaded successfully!';
}

// Get section data
$is_section_completed = false;
$section_data = [];

$stmt = $pdo->prepare("SELECT section_data, completed FROM form_sections WHERE application_id = ? AND section_number = 4");
$stmt->execute([$user_application['id']]);
$section_row = $stmt->fetch();

if ($section_row) {
    $is_section_completed = ($section_row['completed'] == 1);
    $section_data = json_decode($section_row['section_data'], true) ?: [];
}

// Override if we just completed
if ($show_success) {
    $is_section_completed = true;
}
?>

<div class="form-container">
    <h2>Section 4: Document Upload</h2>
    
    <!-- Success Message (Green) -->
    <?php if ($show_success && !empty($success_message)): ?>
        <div class="alert alert-success-green success-animation fade-in">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="font-size: 1.5em;">✅</div>
                <div>
                    <strong><?php echo htmlspecialchars($success_message); ?></strong>
                    <p style="margin: 5px 0 0 0; font-size: 0.9em;">
                        We wish you Good Luck.
                    </p>
                </div>
            </div>
        </div>
        
        <script>
            // Refresh the page after showing success message to ensure state is updated
            setTimeout(function() {
                window.location.href = window.location.href.split('?')[0] + '?tab=4';
            }, 3000);
        </script>
    <?php endif; ?>
    
    <!-- Already Submitted Message -->
    <?php if ($is_section_completed && !$show_success): ?>
        <div class="application-complete-banner">
            <div class="banner-content">
                <div class="banner-icon">🎉</div>
                <div class="banner-text">
                    <h3>Application Successfully Submitted!</h3>
                    <p>Your industrial training application is complete. We Wish You Luck.</p>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Warning Message -->
    <div class="upload-warning">
        <h3 style="margin-bottom: 15px; color: #856404;">⚠️ Important Document Guidelines</h3>
        <p>Please ensure uploading the desired documents in prescribed format only, failing which your application may be treated as <span class="cancelled-text">CANCELLED</span>.</p>
        <ul style="margin: 15px 0; padding-left: 20px;">
            <li>Upload clear, legible copies of documents</li>
            <li>Accepted formats: PDF, JPG, PNG</li>
            <li>Maximum file size: 5MB per document</li>
            <li>Ensure all text is readable and complete</li>
            <li><strong>Note:</strong> Once submitted, documents cannot be changed</li>
        </ul>
    </div>
    
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>
    
    <!-- Show uploaded documents if completed -->
    <?php if ($is_section_completed && !$show_success && !empty($section_data['documents_uploaded'])): ?>
        <div class="submitted-documents">
            <h3 style="color: #27ae60; margin-bottom: 15px;">📋 Submitted Documents</h3>
            <div class="document-list">
                <?php if (isset($section_data['documents_uploaded']['bonafide_certificate'])): ?>
                    <div class="document-item">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div style="color: #27ae60; font-size: 2rem;">📄</div>
                            <div>
                                <strong>Bonafide Certificate</strong>
                                <p style="margin: 5px 0 0 0; color: #7f8c8d; font-size: 0.9em;">
                                    <?php echo htmlspecialchars($section_data['documents_uploaded']['bonafide_certificate']); ?>
                                </p>
                            </div>
                            <div style="color: #27ae60; font-size: 1.5rem;">✓</div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($section_data['documents_uploaded']['opd_front_page'])): ?>
                    <div class="document-item">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div style="color: #27ae60; font-size: 2rem;">🖼️</div>
                            <div>
                                <strong>OPD Front Page</strong>
                                <p style="margin: 5px 0 0 0; color: #7f8c8d; font-size: 0.9em;">
                                    <?php echo htmlspecialchars($section_data['documents_uploaded']['opd_front_page']); ?>
                                </p>
                            </div>
                            <div style="color: #27ae60; font-size: 1.5rem;">✓</div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="submission-info">
                    <p style="margin: 15px 0 0 0; color: #7f8c8d; font-size: 0.9em;">
                        <strong>Submitted on:</strong> 
                        <?php 
                        if (isset($section_data['submission_time'])) {
                            echo date('F j, Y \a\t g:i A', strtotime($section_data['submission_time']));
                        } elseif (isset($section_row)) {
                            // Query for completed_at if not in section_data
                            $stmt = $pdo->prepare("SELECT completed_at FROM form_sections WHERE application_id = ? AND section_number = 4");
                            $stmt->execute([$user_application['id']]);
                            $completed_data = $stmt->fetch();
                            if ($completed_data && $completed_data['completed_at']) {
                                echo date('F j, Y \a\t g:i A', strtotime($completed_data['completed_at']));
                            }
                        }
                        ?>
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Form (only show if not completed) -->
    <?php if (!$is_section_completed): ?>
        <form method="POST" enctype="multipart/form-data" id="document-upload-form">
            <!-- Bonafide Certificate Section -->
            <div class="form-group">
                <label for="bonafide_certificate">Bonafide Certificate: <span class="required">*</span></label>
                <p style="color: #7f8c8d; font-size: 0.9rem; margin-bottom: 10px;">
                    Upload your current bonafide certificate from your college/institution
                </p>
                
                <a href="templates/bonafide_certificate_template.pdf" class="template-download" download>
                    📄 Download Bonafide Certificate Template
                </a>
                
                <div class="file-upload">
                    <input type="file" id="bonafide_certificate" name="bonafide_certificate" 
                           accept=".pdf,.jpg,.jpeg,.png" required 
                           onchange="handleFileUpload(this, 'bonafide-preview')">
                    <label for="bonafide_certificate" class="file-upload-label">
                        Choose Bonafide Certificate
                    </label>
                    <p style="margin-top: 10px; color: #7f8c8d; font-size: 0.8rem;">
                        Accepted formats: PDF, JPG, PNG (Max 5MB)
                    </p>
                </div>
                <div id="bonafide-preview" class="file-preview"></div>
            </div>
            
            <!-- Parents Working in BSP Question -->
            <div class="form-group">
                <label>Are your parents working in BSP? <span class="required">*</span></label>
                <div class="radio-group" style="margin-top: 15px;">
                    <div class="radio-item">
                        <input type="radio" id="parents_bsp_yes" name="parents_working_bsp" value="yes" 
                               <?php echo (isset($section_data['parents_working_bsp']) && $section_data['parents_working_bsp'] == 'yes') ? 'checked' : ''; ?> 
                               required onchange="toggleOPDUpload()">
                        <label for="parents_bsp_yes">Yes, my parents work in BSP</label>
                    </div>
                    
                    <div class="radio-item">
                        <input type="radio" id="parents_bsp_no" name="parents_working_bsp" value="no" 
                               <?php echo (isset($section_data['parents_working_bsp']) && $section_data['parents_working_bsp'] == 'no') ? 'checked' : ''; ?> 
                               required onchange="toggleOPDUpload()">
                        <label for="parents_bsp_no">No, my parents do not work in BSP</label>
                    </div>
                </div>
            </div>
            
            <!-- OPD Front Page Upload (conditional) -->
            <div class="form-group" id="opd-upload-section" style="display: none;">
                <label for="opd_front_page">OPD Front Page Photo: <span class="required">*</span></label>
                <p style="color: #7f8c8d; font-size: 0.9rem; margin-bottom: 15px;">
                    Upload a clear photo of the OPD front page showing parent's employee details
                </p>
                
                <div class="file-upload">
                    <input type="file" id="opd_front_page" name="opd_front_page" 
                           accept=".pdf,.jpg,.jpeg,.png" 
                           onchange="handleFileUpload(this, 'opd-preview')">
                    <label for="opd_front_page" class="file-upload-label">
                        Choose OPD Front Page Photo
                    </label>
                    <p style="margin-top: 10px; color: #7f8c8d; font-size: 0.8rem;">
                        Accepted formats: PDF, JPG, PNG (Max 5MB)
                    </p>
                </div>
                <div id="opd-preview" class="file-preview"></div>
            </div>
            
            <!-- Document Verification Notice -->
            <div class="alert alert-warning">
                <h4 style="margin-bottom: 10px;">📋 Document Verification Process</h4>
                <ul style="margin: 0; padding-left: 20px;">
                    <li>All uploaded documents will be verified during the selection process</li>
                    <li>Original documents must be produced during reporting for training</li>
                    <li>Any discrepancy found may lead to cancellation of training</li>
                    <li>Keep backup copies of all uploaded documents</li>
                    <li><strong>Important:</strong> Once submitted, documents cannot be modified</li>
                </ul>
            </div>
            
            <div style="margin-top: 30px; display: flex; gap: 10px; justify-content: space-between;">
                <button type="button" onclick="goToPreviousSection()" class="btn btn-secondary">
                    ← Previous Section
                </button>
                <button type="submit" name="save_section_4" class="btn btn-primary" id="upload-btn">
                    Upload Documents & Submit Application
                </button>
            </div>
        </form>
    <?php else: ?>
        <!-- Navigation for completed section - NO PREVIOUS BUTTON -->
        <div style="margin-top: 30px; display: flex; justify-content: center;">
            <div class="btn btn-success application-submitted-btn" style="cursor: default;">
                Application Successfully Submitted ✓
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Confirmation Message -->
    <div class="alert alert-info">
        <h4 style="margin-bottom: 10px;">✉️ Important Notice</h4>
        <p style="margin: 0; line-height: 1.6;">
         Good luck and good wishes for your application!
        </p>
    </div>
</div>

<script>
// Toggle OPD upload section based on parents working in BSP
function toggleOPDUpload() {
    const yesRadio = document.getElementById('parents_bsp_yes');
    const noRadio = document.getElementById('parents_bsp_no');
    const opdSection = document.getElementById('opd-upload-section');
    const opdInput = document.getElementById('opd_front_page');
    
    if (yesRadio && yesRadio.checked) {
        opdSection.style.display = 'block';
        opdInput.required = true;
    } else if (noRadio && noRadio.checked) {
        opdSection.style.display = 'none';
        opdInput.required = false;
        opdInput.value = '';
        document.getElementById('opd-preview').innerHTML = '';
    }
}

// Handle file upload preview
function handleFileUpload(input, previewId) {
    const file = input.files[0];
    const preview = document.getElementById(previewId);
    const maxSize = 5 * 1024 * 1024; // 5MB
    
    if (file) {
        // Check file size
        if (file.size > maxSize) {
            alert('File size must be less than 5MB. Please choose a smaller file.');
            input.value = '';
            preview.innerHTML = '';
            return;
        }
        
        // Check file type
        const allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
        if (!allowedTypes.includes(file.type)) {
            alert('Please upload only PDF, JPG, or PNG files.');
            input.value = '';
            preview.innerHTML = '';
            return;
        }
        
        // Show file info
        const fileSize = (file.size / 1024).toFixed(2);
        const fileType = file.type.split('/')[1].toUpperCase();
        
        let previewHTML = `
            <div style="display: flex; align-items: center; gap: 15px; padding: 15px; background: #f8f9fa; border-radius: 8px; border: 2px solid #27ae60;">
                <div style="color: #27ae60; font-size: 2rem;">
                    ${file.type.includes('pdf') ? '📄' : '🖼️'}
                </div>
                <div style="flex: 1;">
                    <p style="margin: 0; font-weight: 600; color: #2c3e50;">${file.name}</p>
                    <p style="margin: 5px 0 0 0; color: #7f8c8d; font-size: 0.9rem;">
                        ${fileType} • ${fileSize} KB
                    </p>
                </div>
                <div style="color: #27ae60; font-size: 1.5rem;">✓</div>
            </div>
        `;
        
        preview.innerHTML = previewHTML;
        
        // If it's an image, show thumbnail
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const thumbnail = document.createElement('img');
                thumbnail.src = e.target.result;
                thumbnail.style.cssText = 'width: 100px; height: 100px; object-fit: cover; border-radius: 8px; margin-top: 10px; border: 2px solid #ecf0f1;';
                preview.appendChild(thumbnail);
            };
            reader.readAsDataURL(file);
        }
        
        // Update label
        const label = input.nextElementSibling;
        label.style.background = '#27ae60';
        label.textContent = '✓ File Selected';
    } else {
        preview.innerHTML = '';
        // Reset label
        const label = input.nextElementSibling;
        label.style.background = '#3498db';
        label.textContent = input.id === 'bonafide_certificate' ? 'Choose Bonafide Certificate' : 'Choose OPD Front Page Photo';
    }
}

// Function to go to previous section - SECTION 4 goes to SECTION 3
function goToPreviousSection() {
    // Show loading state
    var btn = event.target;
    var originalText = btn.innerHTML;
    btn.innerHTML = '<span style="display: inline-block; width: 12px; height: 12px; border: 2px solid #ffffff; border-top: 2px solid transparent; border-radius: 50%; animation: spin 1s linear infinite; margin-right: 5px;"></span>Loading...';
    btn.disabled = true;
    
    // Create FormData and send AJAX request
    var formData = new FormData();
    formData.append('update_current_section', '3'); // Go back to section 3
    
    var xhr = new XMLHttpRequest();
    xhr.open('POST', window.location.href.split('?')[0], true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.status === 'success') {
                        // Redirect to section 3
                        setTimeout(function() {
                            var baseUrl = window.location.href.split('?')[0];
                            window.location.href = baseUrl + '?tab=3';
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
                        window.location.href = baseUrl + '?tab=3';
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
                    window.location.href = baseUrl + '?tab=3';
                }, 500);
            }
        }
    };
    
    xhr.send(formData);
}

// Form validation and submission handling
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('document-upload-form');
    
    if (form) {
        const uploadBtn = document.getElementById('upload-btn');
        let isSubmitting = false;
        
        form.addEventListener('submit', function(e) {
            if (isSubmitting) {
                e.preventDefault();
                return;
            }
            
            const bonafideFile = document.getElementById('bonafide_certificate').files[0];
            const parentsWorking = document.querySelector('input[name="parents_working_bsp"]:checked');
            const opdFile = document.getElementById('opd_front_page').files[0];
            
            let errors = [];
            
            // Check bonafide certificate
            if (!bonafideFile) {
                errors.push('Please upload bonafide certificate');
            }
            
            // Check parents working selection
            if (!parentsWorking) {
                errors.push('Please select whether your parents work in BSP');
            }
            
            // Check OPD file if parents work in BSP
            if (parentsWorking && parentsWorking.value === 'yes' && !opdFile) {
                errors.push('Please upload OPD front page photo');
            }
            
            if (errors.length > 0) {
                e.preventDefault();
                alert('Please fix the following errors:\n\n• ' + errors.join('\n• '));
                return;
            }
            
            // Show loading state
            isSubmitting = true;
            uploadBtn.disabled = true;
            uploadBtn.innerHTML = '<span class="loading-spinner"></span> Uploading Documents...';
            uploadBtn.style.cursor = 'not-allowed';
            
            // Final confirmation
            const confirmMessage = `⚠️ FINAL CONFIRMATION\n\nYou are about to submit your documents:\n\n• Bonafide Certificate: ${bonafideFile.name}\n${parentsWorking.value === 'yes' ? '• OPD Front Page: ' + (opdFile ? opdFile.name : 'Not selected') : '• Parents do not work in BSP'}\n\n⚠️ IMPORTANT: Once submitted, you CANNOT change or resubmit documents.\n\nProceed with final submission?`;
            
            if (!confirm(confirmMessage)) {
                e.preventDefault();
                isSubmitting = false;
                uploadBtn.disabled = false;
                uploadBtn.innerHTML = 'Upload Documents & Submit Application';
                uploadBtn.style.cursor = 'pointer';
            }
        });
    }
    
    // Initialize OPD section visibility on page load
    const existingSelection = document.querySelector('input[name="parents_working_bsp"]:checked');
    if (existingSelection) {
        toggleOPDUpload();
    }
    
    // Add event listeners to radio buttons
    const radioButtons = document.querySelectorAll('input[name="parents_working_bsp"]');
    radioButtons.forEach(radio => {
        radio.addEventListener('change', toggleOPDUpload);
    });
    
    // Drag and drop functionality
    const fileUploads = document.querySelectorAll('.file-upload');
    
    fileUploads.forEach(upload => {
        const input = upload.querySelector('input[type="file"]');
        
        upload.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.style.borderColor = '#3498db';
            this.style.background = '#f8f9fa';
        });
        
        upload.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.style.borderColor = '#bdc3c7';
            this.style.background = 'white';
        });
        
        upload.addEventListener('drop', function(e) {
            e.preventDefault();
            this.style.borderColor = '#bdc3c7';
            this.style.background = 'white';
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                input.files = files;
                input.dispatchEvent(new Event('change'));
            }
        });
    });
});
</script>

<style>
/* All the existing CSS styles remain the same */
.cancelled-text {
    color: #e74c3c;
    font-weight: bold;
    font-size: 1.1em;
}

.alert {
    padding: 15px;
    margin: 20px 0;
    border-radius: 8px;
    border: 1px solid transparent;
}

.alert-success-green {
    background-color: #d4edda;
    border-color: #c3e6cb;
    color: #155724;
}

.alert-error {
    background-color: #f8d7da;
    border-color: #f5c6cb;
    color: #721c24;
}

.alert-warning {
    background-color: #fff3cd;
    border-color: #ffeaa7;
    color: #856404;
}

.alert-info {
    background-color: #d1ecf1;
    border-color: #bee5eb;
    color: #0c5460;
}

.upload-warning {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    border-radius: 8px;
    padding: 20px;
    margin: 20px 0;
}

.file-upload {
    border: 2px dashed #bdc3c7;
    border-radius: 10px;
    padding: 30px;
    text-align: center;
    transition: all 0.3s;
    background: white;
    margin: 15px 0;
}

.file-upload:hover {
    border-color: #3498db;
    background: #f8f9fa;
}

.file-upload input[type="file"] {
    display: none;
}

.file-upload-label {
    display: inline-block;
    padding: 12px 24px;
    background: #3498db;
    color: white;
    border-radius: 8px;
    cursor: pointer;
    transition: background 0.3s;
    font-weight: 500;
    border: none;
}

.file-upload-label:hover {
    background: #2980b9;
}

.file-preview {
    margin-top: 15px;
}

.template-download {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #17a2b8;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
    margin-bottom: 15px;
    transition: background 0.3s;
}

.template-download:hover {
    background: #138496;
    color: white;
}

.radio-group {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.radio-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px;
    border: 2px solid #ecf0f1;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
}

.radio-item:hover {
    border-color: #3498db;
    background: #f8f9fa;
}

.radio-item input[type="radio"] {
    width: auto;
    margin: 0;
    transform: scale(1.3);
}

.radio-item input[type="radio"]:checked + label {
    font-weight: 600;
    color: #2c3e50;
}

.radio-item:has(input[type="radio"]:checked) {
    border-color: #27ae60;
    background: #d4edda;
}

.submitted-documents {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 20px;
    margin: 20px 0;
}

.document-item {
    background: white;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 10px;
    border: 1px solid #ecf0f1;
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #2c3e50;
}

.required {
    color: #e74c3c;
    margin-left: 3px;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s ease;
    font-size: 14px;
}

.btn-primary {
    background: #3498db;
    color: white;
}

.btn-primary:hover:not(:disabled) {
    background: #2980b9;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(52, 152, 219, 0.3);
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background: #5a6268;
}

.btn-success {
    background: #27ae60;
    color: white;
}

/* Special styling for the application submitted button */
.application-submitted-btn {
    background: linear-gradient(135deg, #27ae60, #2ecc71) !important;
    color: white !important;
    padding: 15px 30px !important;
    font-size: 16px !important;
    font-weight: 700 !important;
    border-radius: 12px !important;
    box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3) !important;
    border: none !important;
    text-transform: uppercase !important;
    letter-spacing: 1px !important;
    animation: pulse-success 2s infinite !important;
}

@keyframes pulse-success {
    0% {
        transform: scale(1);
        box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
    }
    50% {
        transform: scale(1.05);
        box-shadow: 0 6px 20px rgba(39, 174, 96, 0.4);
    }
    100% {
        transform: scale(1);
        box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
    }
}

.btn:disabled {
    background: #95a5a6 !important;
    cursor: not-allowed;
    transform: none !important;
    box-shadow: none !important;
}

.loading-spinner {
    border: 2px solid #f3f3f3;
    border-top: 2px solid #3498db;
    border-radius: 50%;
    width: 16px;
    height: 16px;
    animation: spin 1s linear infinite;
    display: inline-block;
    margin-right: 8px;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.application-complete-banner {
    background: linear-gradient(135deg, #27ae60, #2ecc71);
    color: white;
    padding: 25px;
    border-radius: 12px;
    margin: 20px 0;
    box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
}

.banner-content {
    display: flex;
    align-items: center;
    gap: 20px;
}

.banner-icon {
    font-size: 3rem;
    animation: bounce 2s infinite;
}

.banner-text h3 {
    margin: 0 0 10px 0;
    font-size: 1.5rem;
}

.banner-text p {
    margin: 0;
    opacity: 0.9;
}

@keyframes bounce {
    0%, 20%, 50%, 80%, 100% {
        transform: translateY(0);
    }
    40% {
        transform: translateY(-10px);
    }
    60% {
        transform: translateY(-5px);
    }
}

/* Responsive Design */
@media (max-width: 768px) {
    .file-upload {
        padding: 20px 10px;
    }
    
    .radio-group {
        gap: 8px;
    }
    
    .radio-item {
        padding: 12px;
    }
    
    .banner-content {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .banner-icon {
        font-size: 2rem;
    }
    
    .btn {
        padding: 10px 20px;
        font-size: 13px;
    }
    
    .application-submitted-btn {
        padding: 12px 24px !important;
        font-size: 14px !important;
    }
    
    .document-item {
        padding: 12px;
    }
}

/* Animation for smooth transitions */
.fade-in {
    animation: fadeIn 0.5s ease-in;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Success message animation */
.alert-success-green {
    animation: slideDown 0.5s ease-out;
}

@keyframes slideDown {
    from { 
        opacity: 0; 
        transform: translateY(-20px); 
    }
    to { 
        opacity: 1; 
        transform: translateY(0); 
    }
}

/* Hover effects for better UX */
.template-download:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(23, 162, 184, 0.3);
}

.radio-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

/* File upload drag and drop styling */
.file-upload.dragover {
    border-color: #27ae60 !important;
    background: #d5f4e6 !important;
    transform: scale(1.02);
}

/* Focus states for accessibility */
.btn:focus,
input[type="radio"]:focus,
input[type="file"]:focus + .file-upload-label {
    outline: 2px solid #3498db;
    outline-offset: 2px;
}

/* Progress indicator for file uploads */
.upload-progress {
    width: 100%;
    height: 6px;
    background: #ecf0f1;
    border-radius: 3px;
    margin-top: 10px;
    overflow: hidden;
}

.upload-progress-bar {
    height: 100%;
    background: linear-gradient(90deg, #3498db, #2ecc71);
    border-radius: 3px;
    transition: width 0.3s ease;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.7; }
    100% { opacity: 1; }
}
</style>