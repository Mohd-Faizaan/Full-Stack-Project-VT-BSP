<?php


// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_section_1'])) {
    $form_data = [
        'full_name' => strtoupper(sanitize($_POST['full_name'])),
        'father_guardian_name' => strtoupper(sanitize($_POST['father_guardian_name'])),
        'date_of_birth' => $_POST['date_of_birth'],
        'gender' => $_POST['gender'],
        'mobile' => sanitize($_POST['mobile']), // Fixed: Added mobile field
        'whatsapp_number' => sanitize($_POST['whatsapp_number']),
        'email' => sanitize($_POST['email']),
        'aadhaar_number' => sanitize($_POST['aadhaar_number']),
        'address' => strtoupper(sanitize($_POST['address'])),
        'city' => strtoupper(sanitize($_POST['city'])),
        'state' => strtoupper(sanitize($_POST['state'])),
        'pincode' => sanitize($_POST['pincode'])
    ];
    
    // Validate Aadhaar number
    $aadhaar_clean = preg_replace('/\s/', '', $form_data['aadhaar_number']);
    if (!preg_match('/^\d{12}$/', $aadhaar_clean)) {
        $error_message = "Please enter a valid 12-digit Aadhaar number.";
    } else {
        $form_data['aadhaar_number'] = $aadhaar_clean;
        
        // Fixed: Validate mobile numbers - check if they exist first
        if (empty($form_data['mobile']) || !preg_match('/^[6-9]\d{9}$/', $form_data['mobile'])) {
            $error_message = "Please enter a valid Indian mobile number (10 digits starting with 6-9).";
        } elseif (empty($form_data['whatsapp_number']) || !preg_match('/^[6-9]\d{9}$/', $form_data['whatsapp_number'])) {
            $error_message = "Please enter a valid WhatsApp number (10 digits starting with 6-9).";
        } else {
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
            $stmt = $pdo->prepare("UPDATE user_applications SET current_section = GREATEST(current_section, 2) WHERE id = ?");
            $stmt->execute([$user_application['id']]);
            
            $success_message = "Personal information saved successfully!";
            
            // Refresh the page to update progress
            echo "<script>setTimeout(() => { location.reload(); }, 1500);</script>";
        }
    }
}

// Get existing data if available
$section_data = isset($sections_data[1]) ? json_decode($sections_data[1]['section_data'], true) : [];
?>

<div class="form-container">
    <h2>Section 1: Personal Information</h2>
    
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>
    
    <form method="POST" autocomplete="off">
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="full_name">Full Name: <span class="required">*</span></label>
                    <input type="text" id="full_name" name="full_name" 
                           value="<?php echo isset($section_data['full_name']) ? htmlspecialchars($section_data['full_name']) : ''; ?>" 
                           placeholder="Enter your full name as per official documents"
                           required>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="father_guardian_name">Father/Mother/Guardian Name: <span class="required">*</span></label>
                    <input type="text" id="father_guardian_name" name="father_guardian_name" 
                           value="<?php echo isset($section_data['father_guardian_name']) ? htmlspecialchars($section_data['father_guardian_name']) : ''; ?>" 
                           placeholder="Enter father/mother/guardian name"
                           required>
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="date_of_birth">Date of Birth: <span class="required">*</span></label>
                    <input type="date" id="date_of_birth" name="date_of_birth" 
                           value="<?php echo isset($section_data['date_of_birth']) ? $section_data['date_of_birth'] : ''; ?>" 
                           max="<?php echo date('Y-m-d', strtotime('-0 year')); ?>"
                           required>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="gender">Gender: <span class="required">*</span></label>
                    <div class="custom-select">
                        <select id="gender" name="gender" required>
                            <option value="">Select Gender</option>
                            <option value="male" <?php echo (isset($section_data['gender']) && $section_data['gender'] == 'male') ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo (isset($section_data['gender']) && $section_data['gender'] == 'female') ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo (isset($section_data['gender']) && $section_data['gender'] == 'other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Fixed: Mobile Number Field -->
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="mobile">Mobile Number: <span class="required">*</span></label>
                    <input 
                        type="tel" 
                        id="mobile" 
                        name="mobile" 
                        value="<?php echo isset($section_data['mobile']) ? htmlspecialchars($section_data['mobile']) : ''; ?>" 
                        placeholder="Enter 10-digit mobile number"
                        pattern="^[6-9][0-9]{9}$" 
                        maxlength="10"
                        inputmode="numeric"
                        class="no-uppercase"
                        required
                        oninvalid="this.setCustomValidity('Please enter a valid 10-digit Indian mobile number starting with 6, 7, 8, or 9')"
                        oninput="this.setCustomValidity('')"
                    >
                    <small class="error-message" id="mobile-error" style="display: none;">
                        Please enter a valid Indian mobile number (10 digits starting with 6-9)
                    </small>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="whatsapp_number">WhatsApp Number: <span class="required">*</span></label>
                    <input 
                        type="tel" 
                        id="whatsapp_number" 
                        name="whatsapp_number" 
                        value="<?php echo isset($section_data['whatsapp_number']) ? htmlspecialchars($section_data['whatsapp_number']) : ''; ?>" 
                        placeholder="Enter WhatsApp number"
                        pattern="^[6-9][0-9]{9}$" 
                        maxlength="10"
                        inputmode="numeric"
                        class="no-uppercase"
                        required
                        oninvalid="this.setCustomValidity('Please enter a valid 10-digit WhatsApp number starting with 6, 7, 8, or 9')"
                        oninput="this.setCustomValidity('')"
                    >
                    <small class="error-message" id="whatsapp-error" style="display: none;">
                        Please enter a valid WhatsApp number (10 digits starting with 6-9)
                    </small>
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="email">Email Address: <span class="required">*</span></label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo isset($section_data['email']) ? htmlspecialchars($section_data['email']) : ''; ?>" 
                           placeholder="Enter your email address"
                           class="no-uppercase"
                           required>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="aadhaar_number">Aadhaar Number: <span class="required">*</span></label>
                    <input type="text" id="aadhaar_number" name="aadhaar_number" 
                           value="<?php echo isset($section_data['aadhaar_number']) ? htmlspecialchars($section_data['aadhaar_number']) : ''; ?>" 
                           placeholder="Enter 12-digit Aadhaar number"
                           maxlength="14"
                           class="no-uppercase"
                           required>
                    <small class="error-message" id="aadhaar-error" style="display: none;">Please enter a valid 12-digit Aadhaar number</small>
                </div>
            </div>
        </div>
        
        <div class="form-group">
            <label for="address">Complete Address: <span class="required">*</span></label>
            <textarea id="address" name="address" rows="3" required 
                      placeholder="Enter your complete postal address"><?php echo isset($section_data['address']) ? htmlspecialchars($section_data['address']) : ''; ?></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="city">City: <span class="required">*</span></label>
                    <input type="text" id="city" name="city" 
                           value="<?php echo isset($section_data['city']) ? htmlspecialchars($section_data['city']) : ''; ?>" 
                           placeholder="Enter city name"
                           required>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="state">State: <span class="required">*</span></label>
                    <input type="text" id="state" name="state" 
                           value="<?php echo isset($section_data['state']) ? htmlspecialchars($section_data['state']) : ''; ?>" 
                           placeholder="Enter state name"
                           required>
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="pincode">PIN Code: <span class="required">*</span></label>
                    <input type="text" id="pincode" name="pincode" 
                           value="<?php echo isset($section_data['pincode']) ? htmlspecialchars($section_data['pincode']) : ''; ?>" 
                           placeholder="Enter 6-digit PIN code"
                           pattern="[0-9]{6}" 
                           maxlength="6"
                           class="no-uppercase"
                           required>
                </div>
            </div>
            <div class="form-col">
                <!-- Empty column for spacing -->
            </div>
        </div>
        
        <div style="margin-top: 30px; display: flex; gap: 10px; justify-content: flex-end;">
            <button type="submit" name="save_section_1" class="btn btn-primary">
                Save & Continue to Section 2
            </button>
            
        </div>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mobile number validation
    const mobileInput = document.getElementById('mobile');
    const mobileError = document.getElementById('mobile-error');
    
    if (mobileInput) {
        mobileInput.addEventListener('input', function() {
            // Remove non-digits and limit to 10 digits
            this.value = this.value.replace(/\D/g, '').substring(0, 10);
            const isValid = /^[6-9]\d{9}$/.test(this.value);
            
            if (this.value.length > 0) {
                if (isValid) {
                    this.classList.remove('input-error');
                    this.classList.add('input-success');
                    mobileError.style.display = 'none';
                } else {
                    this.classList.add('input-error');
                    this.classList.remove('input-success');
                    mobileError.style.display = 'block';
                }
            } else {
                this.classList.remove('input-error', 'input-success');
                mobileError.style.display = 'none';
            }
        });
    }
    
    // WhatsApp number validation
    const whatsappInput = document.getElementById('whatsapp_number');
    const whatsappError = document.getElementById('whatsapp-error');
    
    if (whatsappInput) {
        whatsappInput.addEventListener('input', function() {
            // Remove non-digits and limit to 10 digits
            this.value = this.value.replace(/\D/g, '').substring(0, 10);
            const isValid = /^[6-9]\d{9}$/.test(this.value);
            
            if (this.value.length > 0) {
                if (isValid) {
                    this.classList.remove('input-error');
                    this.classList.add('input-success');
                    whatsappError.style.display = 'none';
                } else {
                    this.classList.add('input-error');
                    this.classList.remove('input-success');
                    whatsappError.style.display = 'block';
                }
            } else {
                this.classList.remove('input-error', 'input-success');
                whatsappError.style.display = 'none';
            }
        });
    }
    
    // Aadhaar number formatting and validation
    const aadhaarInput = document.getElementById('aadhaar_number');
    const aadhaarError = document.getElementById('aadhaar-error');
    
    if (aadhaarInput) {
        aadhaarInput.addEventListener('input', function() {
            // Remove all non-digits
            let value = this.value.replace(/\D/g, '');
            
            // Limit to 12 digits
            value = value.substring(0, 12);
            
            // Format as XXXX XXXX XXXX
            if (value.length > 8) {
                value = value.replace(/(\d{4})(\d{4})(\d{4})/, '$1 $2 $3');
            } else if (value.length > 4) {
                value = value.replace(/(\d{4})(\d{4})/, '$1 $2');
            }
            
            this.value = value;
            
            // Validate
            const cleanValue = value.replace(/\s/g, '');
            const isValid = /^\d{12}$/.test(cleanValue);
            
            if (cleanValue.length > 0) {
                if (isValid) {
                    this.classList.remove('input-error');
                    this.classList.add('input-success');
                    aadhaarError.style.display = 'none';
                } else {
                    this.classList.add('input-error');
                    this.classList.remove('input-success');
                    aadhaarError.style.display = 'block';
                }
            } else {
                this.classList.remove('input-error', 'input-success');
                aadhaarError.style.display = 'none';
            }
        });
    }
    
    // PIN code validation
    const pincodeInput = document.getElementById('pincode');
    
    if (pincodeInput) {
        pincodeInput.addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '').substring(0, 6);
        });
    }
    
    // Copy mobile to WhatsApp functionality
    if (mobileInput && whatsappInput) {
        const sameAsWhatsapp = document.createElement('label');
        sameAsWhatsapp.innerHTML = '<input type="checkbox" id="same_whatsapp"> Same as mobile number';
        sameAsWhatsapp.style.fontSize = '0.9rem';
        sameAsWhatsapp.style.color = '#7f8c8d';
        sameAsWhatsapp.style.marginTop = '5px';
        sameAsWhatsapp.style.display = 'flex';
        sameAsWhatsapp.style.alignItems = 'center';
        sameAsWhatsapp.style.gap = '5px';
        
        whatsappInput.parentNode.appendChild(sameAsWhatsapp);
        
        document.getElementById('same_whatsapp').addEventListener('change', function() {
            if (this.checked && mobileInput.value) {
                whatsappInput.value = mobileInput.value;
                whatsappInput.dispatchEvent(new Event('input'));
            }
        });
        
        // Auto-sync when mobile number changes and checkbox is checked
        mobileInput.addEventListener('input', function() {
            const sameCheckbox = document.getElementById('same_whatsapp');
            if (sameCheckbox && sameCheckbox.checked) {
                whatsappInput.value = this.value;
                whatsappInput.dispatchEvent(new Event('input'));
            }
        });
    }
});
</script>