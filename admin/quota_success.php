<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if success data exists
if (!isset($_SESSION['quota_success']) || !$_SESSION['quota_success']) {
    header('Location: quota_form.php');
    exit();
}

// Get success data
$application_id = isset($_SESSION['quota_application_id']) ? $_SESSION['quota_application_id'] : '';
$student_name = isset($_SESSION['quota_student_name']) ? $_SESSION['quota_student_name'] : '';
$training_date = isset($_SESSION['quota_training_date']) ? $_SESSION['quota_training_date'] : '';
$formatted_date = !empty($training_date) ? date('M j, Y', strtotime($training_date)) : '';

// Clear success session data
unset($_SESSION['quota_success']);
unset($_SESSION['quota_application_id']);
unset($_SESSION['quota_student_name']);
unset($_SESSION['quota_training_date']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Submitted Successfully - Admin Quota</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .success-container {
            background: white;
            border-radius: 25px;
            padding: 60px;
            max-width: 600px;
            width: 100%;
            text-align: center;
            box-shadow: 0 30px 60px rgba(0,0,0,0.3);
            animation: slideInUp 0.8s ease-out;
        }
        
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .success-icon {
            font-size: 5rem;
            color: #28a745;
            margin-bottom: 30px;
            animation: bounce 1s ease-out;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-20px);
            }
            60% {
                transform: translateY(-10px);
            }
        }
        
        .success-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: #2c3e50;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #28a745, #20c997);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .success-message {
            font-size: 1.2rem;
            color: #6c757d;
            margin-bottom: 40px;
            line-height: 1.6;
        }
        
        .application-details {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 35px;
            border-radius: 20px;
            margin-bottom: 40px;
            text-align: left;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            font-weight: 700;
            color: #495057;
            font-size: 1.1rem;
        }
        
        .detail-value {
            font-weight: 600;
            color: #2c3e50;
            font-size: 1.1rem;
        }
        
        .application-id {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 8px 15px;
            border-radius: 15px;
            font-family: monospace;
            font-size: 1rem;
            letter-spacing: 1px;
        }
        
        .actions {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 15px 30px;
            border: none;
            border-radius: 15px;
            cursor: pointer;
            font-weight: 700;
            font-size: 1rem;
            text-decoration: none;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #5a6268);
            color: white;
            box-shadow: 0 8px 25px rgba(108, 117, 125, 0.3);
        }
        
        .btn-secondary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(108, 117, 125, 0.4);
        }
        
        .note {
            background: linear-gradient(135deg, #d1ecf1, #bee5eb);
            border: 1px solid #17a2b8;
            color: #0c5460;
            padding: 20px;
            border-radius: 15px;
            margin-top: 30px;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        
        .note-title {
            font-weight: 700;
            margin-bottom: 10px;
            font-size: 1.1rem;
        }
        
        @media (max-width: 768px) {
            .success-container {
                padding: 40px 30px;
            }
            
            .success-title {
                font-size: 2rem;
            }
            
            .detail-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
            
            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">&#9989;</div>
        
        <h1 class="success-title">Application Submitted Successfully!</h1>
        
        <p class="success-message">
            Your admin quota student registration has been successfully submitted and approved. 
            The student has been registered for the training program.
        </p>
        
        <div class="application-details">
            <div class="detail-row">
                <span class="detail-label">Application ID:</span>
                <span class="detail-value application-id"><?php echo htmlspecialchars($application_id); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Student Name:</span>
                <span class="detail-value"><?php echo htmlspecialchars($student_name); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Training Date:</span>
                <span class="detail-value"><?php echo htmlspecialchars($formatted_date); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Quota Type:</span>
                <span class="detail-value" style="color: #e74c3c; font-weight: 800;">ADMIN QUOTA</span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Status:</span>
                <span class="detail-value" style="color: #28a745; font-weight: 800;">APPROVED</span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Submission Time:</span>
                <span class="detail-value"><?php echo date('M j, Y - g:i A'); ?></span>
            </div>
        </div>
        
        <div class="actions">
            <a href="dashboard.php?page=admin_quota" class="btn btn-primary">
                <span>&#128196;</span>
                View All Applications
            </a>
            
            <a href="quota_form.php" class="btn btn-secondary">
                <span>&#10133;</span>
                Add Another Student
            </a>
        </div>
        
        <div class="note">
            <div class="note-title">&#128712; Important Notes:</div>
            <ul style="margin: 10px 0; padding-left: 20px;">
                <li>The student has been automatically approved under admin quota</li>
                <li>Please keep the Application ID for future reference</li>
                <li>All uploaded documents have been securely stored</li>
                <li>Training confirmation will be sent to the registered email address</li>
            </ul>
        </div>
    </div>

    <script>
        // Auto-redirect after 30 seconds
        setTimeout(function() {
            if (confirm('Would you like to return to the admin dashboard?')) {
                window.location.href = 'dashboard.php?page=admin_quota';
            }
        }, 30000);
        
        // Add some animation effects
        document.addEventListener('DOMContentLoaded', function() {
            var details = document.querySelectorAll('.detail-row');
            details.forEach(function(detail, index) {
                detail.style.opacity = '0';
                detail.style.transform = 'translateX(-20px)';
                setTimeout(function() {
                    detail.style.transition = 'all 0.5s ease';
                    detail.style.opacity = '1';
                    detail.style.transform = 'translateX(0)';
                }, 200 * (index + 1));
            });
        });
    </script>
</body>
</html>