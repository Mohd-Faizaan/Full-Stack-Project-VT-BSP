<?php

// Function to get next available Monday
function getNextAvailableMonday($date, $pdo) {
    $date_obj = new DateTime($date);
    $current_date = new DateTime();
    
    // Ensure we start from a future Monday
    if ($date_obj <= $current_date) {
        $date_obj = new DateTime('next Monday');
    } elseif ($date_obj->format('N') != 1) {
        // If not Monday, move to next Monday
        $date_obj->modify('next Monday');
    }
    
    // Keep checking until we find an available Monday
    $max_attempts = 52; // Don't check more than a year ahead
    $attempts = 0;
    
    while ($attempts < $max_attempts) {
        $check_date = $date_obj->format('Y-m-d');
        
        // Check if this Monday is closed in date_master
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM date_master WHERE date_from <= ? AND date_to >= ? AND is_closed = 1");
        $stmt->execute(array($check_date, $check_date));
        $is_closed = $stmt->fetchColumn() > 0;
        
        // Check if it's a festival
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM festivals WHERE festival_date = ?");
        $stmt->execute(array($check_date));
        $is_festival = $stmt->fetchColumn() > 0;
        
        // Check capacity (50 applicants max)
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM form_sections fs 
            JOIN user_applications ua ON fs.application_id = ua.id 
            WHERE fs.section_number = 3 
            AND fs.section_data LIKE CONCAT('%\"training_start_date\":\"', ?, '\"%')
            AND ua.status != 'cancelled'
        ");
        $stmt->execute(array($check_date));
        $current_count = $stmt->fetchColumn();
        
        // If this Monday is available, return it
        if (!$is_closed && !$is_festival && $current_count < 50) {
            return $check_date;
        }
        
        // Move to next Monday
        $date_obj->modify('+1 week');
        $attempts++;
    }
    
    // If no available Monday found, return null
    return null;
}

// Function to get all closed Mondays for JavaScript
function getClosedMondays($pdo) {
    $closed_mondays = array();
    
    // Get closed dates from date_master
    $stmt = $pdo->query("
        SELECT DISTINCT DATE(date_from) as closed_date 
        FROM date_master 
        WHERE is_closed = 1 
        AND DAYOFWEEK(date_from) = 2 
        AND date_from >= CURDATE()
        ORDER BY date_from
    ");
    while ($row = $stmt->fetch()) {
        $closed_mondays[] = $row['closed_date'];
    }
    
    // Get festival dates that fall on Monday
    $stmt = $pdo->query("
        SELECT festival_date 
        FROM festivals 
        WHERE DAYOFWEEK(festival_date) = 2 
        AND festival_date >= CURDATE()
        ORDER BY festival_date
    ");
    while ($row = $stmt->fetch()) {
        $closed_mondays[] = $row['festival_date'];
    }
    
    // Get Mondays that are full (50 applicants)
    $stmt = $pdo->query("
        SELECT fs.section_data
        FROM form_sections fs 
        JOIN user_applications ua ON fs.application_id = ua.id 
        WHERE fs.section_number = 3 
        AND ua.status != 'cancelled'
        AND fs.section_data IS NOT NULL
    ");
    
    $date_counts = array();
    while ($row = $stmt->fetch()) {
        $data = json_decode($row['section_data'], true);
        if (isset($data['training_start_date'])) {
            $date = $data['training_start_date'];
            if (!isset($date_counts[$date])) {
                $date_counts[$date] = 0;
            }
            $date_counts[$date]++;
        }
    }
    
    // Add full dates to closed list
    foreach ($date_counts as $date => $count) {
        if ($count >= 50 && !in_array($date, $closed_mondays)) {
            $closed_mondays[] = $date;
        }
    }
    
    return array_unique($closed_mondays);
}

// Handle form submission for section 3
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_section_3'])) {
    $selected_date = $_POST['training_start_date'];
    $training_duration = $_POST['training_duration'];
   

    // Validate and potentially adjust the selected date
    $validated_date = getNextAvailableMonday($selected_date, $pdo);
    
    if ($validated_date === null) {
        $error_message = "No available training dates found. Please contact administration.";
    } elseif ($validated_date !== $selected_date) {
        // Date was adjusted
        $adjusted_date_formatted = date('M j, Y', strtotime($validated_date));
        $selected_date_formatted = date('M j, Y', strtotime($selected_date));
        $warning_message = "Your selected date ($selected_date_formatted) was not available. We've moved you to the next available Monday: $adjusted_date_formatted";
        $selected_date = $validated_date; // Use the adjusted date
    }
    
    if (!isset($error_message)) {
        $form_data = array(
            'training_start_date' => $selected_date,
            'training_duration' => $training_duration
        );
        
        // Check if section 3 already exists
        $stmt = $pdo->prepare("SELECT id FROM form_sections WHERE application_id = ? AND section_number = 3");
        $stmt->execute(array($user_application['id']));
        $existing_section = $stmt->fetch();
        
        if ($existing_section) {
            // Update existing section
            $stmt = $pdo->prepare("UPDATE form_sections SET section_data = ?, completed = 1, completed_at = NOW() WHERE id = ?");
            $stmt->execute(array(json_encode($form_data), $existing_section['id']));
        } else {
            // Insert new section
            $stmt = $pdo->prepare("INSERT INTO form_sections (application_id, section_number, section_data, completed, completed_at) VALUES (?, 3, ?, 1, NOW())");
            $stmt->execute(array($user_application['id'], json_encode($form_data)));
        }
        
        // Update current section to 4
        $stmt = $pdo->prepare("UPDATE user_applications SET current_section = GREATEST(current_section, 4) WHERE id = ?");
        $stmt->execute(array($user_application['id']));
        
        $success_message = "Training details saved successfully!";
        
        // Refresh to update progress
        echo "<script>setTimeout(function() { location.reload(); }, 2000);</script>";
    }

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
$section_data = isset($sections_data[3]) ? json_decode($sections_data[3]['section_data'], true) : array();

// Get closed Mondays for JavaScript
$closed_mondays = getClosedMondays($pdo);

// Generate available Mondays for the next 15 weeks (for display)
$available_mondays = array();
$start_date = new DateTime('next Monday');

for ($i = 0; $i < 15; $i++) {
    $monday_date = clone $start_date;
    $monday_date->add(new DateInterval('P' . ($i * 7) . 'D'));
    $date_string = $monday_date->format('Y-m-d');
    
    $is_available = !in_array($date_string, $closed_mondays);
    
    // Get reason if not available
    $reason = 'Available';
    if (!$is_available) {
        // Check why it's not available
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM date_master WHERE date_from <= ? AND date_to >= ? AND is_closed = 1");
        $stmt->execute(array($date_string, $date_string));
        if ($stmt->fetchColumn() > 0) {
            $reason = 'Closed';
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM festivals WHERE festival_date = ?");
            $stmt->execute(array($date_string));
            if ($stmt->fetchColumn() > 0) {
                $reason = 'Festival';
            } else {
                $reason = 'Full';
            }
        }
    }
    
    $available_mondays[] = array(
        'date' => $date_string,
        'formatted' => $monday_date->format('M j, Y'),
        'available' => $is_available,
        'reason' => $reason
    );
}
?>

<div class="form-container">
    <h2>Section 3: Training Details</h2>
    
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($warning_message)): ?>
        <div class="alert alert-warning"><?php echo $warning_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>
    
    <form method="POST" id="training-form" autocomplete="off">
        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="training_start_date">Proposed Training Start Date: <span class="required">*</span></label>
                    <p style="color: #7f8c8d; font-size: 0.9rem; margin-bottom: 15px;">
                        Select a Monday for training start. Closed dates are automatically disabled.
                    </p>
                    
                    <!-- Date input with Monday restriction -->
                    <input type="date" id="training_start_date" name="training_start_date" 
                           value="<?php echo isset($section_data['training_start_date']) ? $section_data['training_start_date'] : ''; ?>" 
                           min="<?php echo date('Y-m-d', strtotime('next Monday')); ?>"
                           required>
                    
                    <div id="date-validation-message" style="margin-top: 10px;"></div>
                </div>
            </div>
            <div class="form-col">
                <!-- Empty column for spacing like section_1 -->
            </div>
        </div>
        
        <!-- Alternative: Visual calendar for better UX -->
        <div class="form-group">
            <label>Available Training Start Dates (Next 15 Weeks):</label>
            <div class="calendar-grid">
                <?php foreach ($available_mondays as $monday): ?>
                    <div class="calendar-item <?php echo !$monday['available'] ? 'disabled' : ''; ?> 
                         <?php echo (isset($section_data['training_start_date']) && $section_data['training_start_date'] == $monday['date']) ? 'selected' : ''; ?>"
                         <?php if ($monday['available']): ?>
                             onclick="selectTrainingDate('<?php echo $monday['date']; ?>', this)"
                         <?php endif; ?>>
                        <div class="calendar-date"><?php echo $monday['formatted']; ?></div>
                        <div class="calendar-status">
                            <?php if ($monday['available']): ?>
                                Available
                            <?php else: ?>
                                <?php echo $monday['reason']; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="form-group">
            <label for="training_duration">Training Duration: <span class="required">*</span></label>
            <div class="radio-group">
                <div class="radio-item">
                    <input type="radio" id="duration_2_orientation" name="training_duration" value="2_weeks_orientation" 
                           <?php echo (isset($section_data['training_duration']) && $section_data['training_duration'] == '2_weeks_orientation') ? 'checked' : ''; ?> required>
                    <label for="duration_2_orientation">2 Weeks Orientation</label>
                </div>
                
                <div class="radio-item">
                    <input type="radio" id="duration_3_orientation" name="training_duration" value="3_weeks_orientation" 
                           <?php echo (isset($section_data['training_duration']) && $section_data['training_duration'] == '3_weeks_orientation') ? 'checked' : ''; ?> required>
                    <label for="duration_3_orientation">3 Weeks Orientation</label>
                </div>
                
                <div class="radio-item">
                    <input type="radio" id="duration_4_project" name="training_duration" value="4_weeks_project" 
                           <?php echo (isset($section_data['training_duration']) && $section_data['training_duration'] == '4_weeks_project') ? 'checked' : ''; ?> required>
                    <label for="duration_4_project">4 Weeks (Project-based)</label>
                </div>
                
                <div class="radio-item">
                    <input type="radio" id="duration_8_project" name="training_duration" value="8_weeks_project" 
                           <?php echo (isset($section_data['training_duration']) && $section_data['training_duration'] == '8_weeks_project') ? 'checked' : ''; ?> required>
                    <label for="duration_8_project">8 Weeks (Project-based)</label>
                </div>
                
                <div class="radio-item">
                    <input type="radio" id="duration_12_project" name="training_duration" value="12_weeks_project" 
                           <?php echo (isset($section_data['training_duration']) && $section_data['training_duration'] == '12_weeks_project') ? 'checked' : ''; ?> required>
                    <label for="duration_12_project">12 Weeks (Project-based)</label>
                </div>
                
                <div class="radio-item">
                    <input type="radio" id="duration_16_project" name="training_duration" value="16_weeks_project" 
                           <?php echo (isset($section_data['training_duration']) && $section_data['training_duration'] == '16_weeks_project') ? 'checked' : ''; ?> required>
                    <label for="duration_16_project">16 Weeks (Project-based)</label>
                </div>
                
                <div class="radio-item">
                    <input type="radio" id="duration_20_project" name="training_duration" value="20_weeks_project" 
                           <?php echo (isset($section_data['training_duration']) && $section_data['training_duration'] == '20_weeks_project') ? 'checked' : ''; ?> required>
                    <label for="duration_20_project">20 Weeks (Project-based)</label>
                </div>
                
                <div class="radio-item">
                    <input type="radio" id="duration_24_project" name="training_duration" value="24_weeks_project" 
                           <?php echo (isset($section_data['training_duration']) && $section_data['training_duration'] == '24_weeks_project') ? 'checked' : ''; ?> required>
                    <label for="duration_24_project">24 Weeks (Project-based)</label>
                </div>
            </div>
        </div>
        
        <div class="alert alert-info">
            <strong>Important Notes:</strong>
            <ul style="margin: 10px 0; padding-left: 20px;">
                <li>Training starts every Monday at 9:00 AM</li>
                <li>Only Mondays are available for training start dates</li>
                <li>Closed dates and festivals are automatically excluded</li>
                <li>Maximum 50 trainees per batch</li>
                <li>If your selected date becomes unavailable, we'll move you to the next available Monday</li>
            </ul>
        </div>
        
        <div style="margin-top: 30px; display: flex; gap: 10px; justify-content: space-between;">
            <button type="button" onclick="goToPreviousSection()" class="btn btn-secondary">
                ← Previous Section
            </button>
            <button type="submit" name="save_section_3" class="btn btn-primary">
                Save & Continue to Section 4
            </button>
        </div>
    </form>
</div>

<style>
.calendar-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-top: 15px;
}

.calendar-item {
    padding: 15px;
    border: 2px solid #ecf0f1;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
    text-align: center;
    background: white;
}

.calendar-item:hover:not(.disabled) {
    border-color: #3498db;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.calendar-item.selected {
    border-color: #27ae60;
    background: #d4edda;
    color: #155724;
}

.calendar-item.disabled {
    background: #f8f9fa;
    color: #6c757d;
    cursor: not-allowed;
    opacity: 0.6;
}

.calendar-item.disabled:hover {
    transform: none;
    border-color: #ecf0f1;
    box-shadow: none;
}

.calendar-date {
    font-weight: 600;
    font-size: 1.1rem;
    margin-bottom: 5px;
}

.calendar-count {
    font-size: 0.9rem;
    color: #7f8c8d;
}

.radio-group {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 10px;
    margin-top: 10px;
}

.radio-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px;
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
    transform: scale(1.2);
}

.radio-item input[type="radio"]:checked + label {
    font-weight: 600;
    color: #2c3e50;
}

.radio-item.radio-selected {
    border-color: #27ae60;
    background: #d4edda;
}

@media (max-width: 768px) {
    .radio-group {
        grid-template-columns: 1fr;
    }
    
    .calendar-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
// Closed Mondays data from PHP
var closedMondays = <?php echo json_encode($closed_mondays); ?>;

// Function to go to previous section - SECTION 3 goes to SECTION 2
function goToPreviousSection() {
    // Show loading state
    var btn = event.target;
    var originalText = btn.innerHTML;
    btn.innerHTML = '<span style="display: inline-block; width: 12px; height: 12px; border: 2px solid #ffffff; border-top: 2px solid transparent; border-radius: 50%; animation: spin 1s linear infinite; margin-right: 5px;"></span>Loading...';
    btn.disabled = true;
    
    // Create FormData and send AJAX request
    var formData = new FormData();
    formData.append('update_current_section', '2');
    
    var xhr = new XMLHttpRequest();
    xhr.open('POST', window.location.href.split('?')[0], true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.status === 'success') {
                        // Redirect to section 2
                        setTimeout(function() {
                            var baseUrl = window.location.href.split('?')[0];
                            window.location.href = baseUrl + '?tab=2';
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
                        window.location.href = baseUrl + '?tab=2';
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
                    window.location.href = baseUrl + '?tab=2';
                }, 500);
            }
        }
    };
    
    xhr.send(formData);
}

document.addEventListener('DOMContentLoaded', function() {
    var dateInput = document.getElementById('training_start_date');
    var validationMessage = document.getElementById('date-validation-message');
    
    // Function to check if a date is Monday
    function isMonday(dateString) {
        var date = new Date(dateString);
        return date.getDay() === 1;
    }
    
    // Function to get next Monday from a given date
    function getNextMonday(dateString) {
        var date = new Date(dateString);
        var day = date.getDay();
        var daysUntilMonday = (1 + 7 - day) % 7;
        if (daysUntilMonday === 0 && day !== 1) {
            daysUntilMonday = 7;
        }
        date.setDate(date.getDate() + daysUntilMonday);
        return date.toISOString().split('T')[0];
    }
    
    // Format date for display
    function formatDate(dateString) {
        var date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    }
    
    // Function to validate and adjust date
    function validateDate(selectedDate) {
        if (!selectedDate) return '';
        
        var today = new Date();
        var selected = new Date(selectedDate);
        
        // Check if date is in the past
        if (selected <= today) {
            validationMessage.innerHTML = '<div class="alert alert-warning">Past dates are not allowed. Please select a future Monday.</div>';
            return '';
        }
        
        // Check if it's a Monday
        if (!isMonday(selectedDate)) {
            var nextMonday = getNextMonday(selectedDate);
            dateInput.value = nextMonday;
            validationMessage.innerHTML = '<div class="alert alert-warning">Only Mondays are allowed. Date adjusted to next Monday: ' + formatDate(nextMonday) + '</div>';
            selectedDate = nextMonday;
        }
        
        // Check if Monday is closed
        if (closedMondays.indexOf(selectedDate) !== -1) {
            // Find next available Monday
            var testDate = new Date(selectedDate);
            var foundAvailable = false;
            var attempts = 0;
            
            while (!foundAvailable && attempts < 52) { // Don't check more than a year
                testDate.setDate(testDate.getDate() + 7); // Next Monday
                var testDateString = testDate.toISOString().split('T')[0];
                
                if (closedMondays.indexOf(testDateString) === -1) {
                    dateInput.value = testDateString;
                    validationMessage.innerHTML = '<div class="alert alert-warning">Selected Monday is not available. Date adjusted to next available Monday: ' + formatDate(testDateString) + '</div>';
                    foundAvailable = true;
                    selectedDate = testDateString;
                } else {
                    attempts++;
                }
            }
            
            if (!foundAvailable) {
                validationMessage.innerHTML = '<div class="alert alert-error">No available training dates found in the next year. Please contact administration.</div>';
                return '';
            }
        } else {
            validationMessage.innerHTML = '<div class="alert alert-success">Selected date is available: ' + formatDate(selectedDate) + '</div>';
        }
        
        return selectedDate;
    }
    
    // Date input change handler
    dateInput.addEventListener('change', function() {
        validateDate(this.value);
    });
    
    // Calendar item selection
    window.selectTrainingDate = function(date, element) {
        // Remove selection from all calendar items
        document.querySelectorAll('.calendar-item').forEach(function(item) {
            item.classList.remove('selected');
        });
        
        // Add selection to clicked item
        element.classList.add('selected');
        
        // Set date input value
        dateInput.value = date;
        
        // Validate the selected date
        validateDate(date);
    };
    
    // Form submission validation
    document.getElementById('training-form').addEventListener('submit', function(e) {
        var selectedDate = dateInput.value;
        
        if (!selectedDate) {
            e.preventDefault();
            alert('Please select a training start date.');
            return;
        }
        
        // Final validation
        var validatedDate = validateDate(selectedDate);
        if (!validatedDate) {
            e.preventDefault();
            alert('Selected date is not valid. Please choose an available Monday.');
            return;
        }
        
        // Check training duration
        var selectedDuration = document.querySelector('input[name="training_duration"]:checked');
        if (!selectedDuration) {
            e.preventDefault();
            alert('Please select a training duration.');
            return;
        }
        
        // Confirm if date was adjusted
        if (validatedDate !== selectedDate) {
            if (!confirm('Your selected date has been adjusted to the next available Monday (' + formatDate(validatedDate) + '). Do you want to continue?')) {
                e.preventDefault();
                return;
            }
        }
    });
    
    // Initialize validation if there's already a selected date
    if (dateInput.value) {
        validateDate(dateInput.value);
    }
    
    // Duration selection styling
    var durationRadios = document.querySelectorAll('input[name="training_duration"]');
    durationRadios.forEach(function(radio) {
        radio.addEventListener('change', function() {
            document.querySelectorAll('.radio-item').forEach(function(item) {
                item.classList.remove('radio-selected');
            });
            this.closest('.radio-item').classList.add('radio-selected');
        });
    });
    
    // Initialize radio button styling
    var checkedRadio = document.querySelector('input[name="training_duration"]:checked');
    if (checkedRadio) {
        checkedRadio.closest('.radio-item').classList.add('radio-selected');
    }
});
</script>