-- =====================================================
-- USER INFO TABLE FOR VT_TRAINING_SYSTEM DATABASE
-- =====================================================
-- This script adds the user_info table to your existing
-- vt_training_system database
-- =====================================================

USE vt_training_system;

-- Create user_info table
CREATE TABLE IF NOT EXISTS user_info (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id VARCHAR(50) UNIQUE NOT NULL,
    user_email VARCHAR(255) NOT NULL,
    
    -- Personal Information (Section 1)
    full_name VARCHAR(255) NOT NULL,
    father_guardian_name VARCHAR(255) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('male', 'female', 'other') NOT NULL,
    mobile VARCHAR(15) NOT NULL,
    whatsapp_number VARCHAR(15),
    email VARCHAR(255) NOT NULL,
    aadhaar_number VARCHAR(12) NOT NULL,
    address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    pincode VARCHAR(6) NOT NULL,
    
    -- Course Information (Section 2)
    course_name VARCHAR(255) NOT NULL,
    branch VARCHAR(255),
    college_name VARCHAR(255) NOT NULL,
    city_name VARCHAR(100) NOT NULL,
    
    -- Training Details (Section 3)
    training_start_date DATE NOT NULL,
    training_duration VARCHAR(50) NOT NULL,
    
    -- Document Upload & Additional Info (Section 4)
    parents_working_bsp ENUM('yes', 'no') DEFAULT 'no',
    bonafide_certificate VARCHAR(255),
    opd_front_page VARCHAR(255),
    
    -- System Fields
    submission_ip VARCHAR(45),
    submission_time DATETIME,
    status ENUM('pending', 'approved', 'rejected', 'under_review') DEFAULT 'pending',
    admin_notes TEXT,
    approval_date DATETIME NULL,
    approved_by VARCHAR(255) NULL,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes for Performance
    INDEX idx_application_id (application_id),
    INDEX idx_email (email),
    INDEX idx_mobile (mobile),
    INDEX idx_aadhaar (aadhaar_number),
    INDEX idx_status (status),
    INDEX idx_training_date (training_start_date),
    INDEX idx_course_name (course_name),
    INDEX idx_submission_date (created_at),
    INDEX idx_full_name (full_name),
    
    -- Composite Indexes for better query performance
    INDEX idx_status_course (status, course_name),
    INDEX idx_training_date_status (training_start_date, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Optional: Create a view for quick access to essential user info
CREATE OR REPLACE VIEW user_info_summary AS
SELECT 
    id,
    application_id,
    full_name,
    email,
    mobile,
    course_name,
    college_name,
    training_start_date,
    status,
    created_at
FROM user_info
ORDER BY created_at DESC;

-- Optional: Add some sample data (remove if not needed)
-- INSERT INTO user_info (
--     application_id, user_email, full_name, father_guardian_name, 
--     date_of_birth, gender, mobile, email, aadhaar_number, 
--     address, city, state, pincode, course_name, college_name, 
--     city_name, training_start_date, training_duration
-- ) VALUES (
--     'USR20250101001', 'test@example.com', 'Test User', 'Test Father',
--     '2000-01-01', 'male', '9876543210', 'test@example.com', '123456789012',
--     'Test Address', 'Test City', 'Test State', '123456', 
--     'Computer Science', 'Test College', 'Test City', 
--     '2025-02-01', '6 months'
-- );

SELECT 'user_info table created successfully in vt_training_system database!' as message;