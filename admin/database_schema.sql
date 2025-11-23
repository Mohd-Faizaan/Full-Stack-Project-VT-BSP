-- Create Database
CREATE DATABASE IF NOT EXISTS vt_training_system;
USE vt_training_system;

-- Users table for authentication
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Admin users table
CREATE TABLE admin_users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    full_name VARCHAR(100) NOT NULL,
    department VARCHAR(100),
    permissions TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- VT Closed Dates table (replaces date_master functionality)
CREATE TABLE vt_closed_dates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    closed_date DATE NOT NULL,
    reason VARCHAR(255) NOT NULL,
    year YEAR NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_date (closed_date)
);

-- VT Available Dates with capacity
CREATE TABLE vt_available_dates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    vt_date DATE NOT NULL,
    max_capacity INT DEFAULT 50,
    current_count INT DEFAULT 0,
    status ENUM('open', 'full', 'closed') DEFAULT 'open',
    year YEAR NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_vt_date (vt_date)
);

-- Festival dates table
CREATE TABLE festivals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    festival_name VARCHAR(100) NOT NULL,
    festival_date DATE NOT NULL,
    year YEAR NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Course master table
CREATE TABLE courses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    course_name VARCHAR(100) NOT NULL,
    course_code VARCHAR(20) UNIQUE NOT NULL,
    description TEXT,
    duration_weeks INT NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Main form table (user applications) - FIXED COLUMN DEFINITION
CREATE TABLE user_applications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    application_id VARCHAR(50) UNIQUE NOT NULL,
    current_section INT DEFAULT 1,
    total_sections INT DEFAULT 4,
    status ENUM('submitted', 'approved', 'rejected') DEFAULT 'submitted',
    assigned_vt_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_assigned_vt_date (assigned_vt_date)
);

-- Form sections data
CREATE TABLE form_sections (
    id INT PRIMARY KEY AUTO_INCREMENT,
    application_id INT NOT NULL,
    section_number INT NOT NULL,
    section_data TEXT, 
    completed TINYINT(1) DEFAULT 0, 
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (application_id) REFERENCES user_applications(id) ON DELETE CASCADE
);

-- Insert default admin user
INSERT INTO users (username, email, password, role) 
VALUES ('admin', 'admin@vt.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert default admin user details (password is 'password')
INSERT INTO admin_users (user_id, full_name, department, permissions, status)
VALUES (1, 'System Administrator', 'IT Department', 'all', 'active');

-- Insert some sample festivals for current year
INSERT INTO festivals (festival_name, festival_date, year) VALUES
('New Year', '2025-01-01', 2025),
('Republic Day', '2025-01-26', 2025),
('Holi', '2025-03-14', 2025),
('Independence Day', '2025-08-15', 2025),
('Gandhi Jayanti', '2025-10-02', 2025),
('Diwali', '2025-10-20', 2025),
('Christmas', '2025-12-25', 2025);

-- Insert sample courses
INSERT INTO courses (course_name, course_code, description, duration_weeks) VALUES
('Web Development', 'WD001', 'Complete web development course covering HTML, CSS, JavaScript, and PHP', 12),
('Digital Marketing', 'DM001', 'Digital marketing fundamentals including SEO, SEM, and social media marketing', 8),
('Data Entry Operations', 'DE001', 'Basic computer skills and data entry operations', 6),
('Graphic Design', 'GD001', 'Adobe Photoshop, Illustrator, and basic design principles', 10);

-- Function to automatically generate VT available dates for a year
DELIMITER //
CREATE PROCEDURE GenerateVTDates(IN target_year YEAR)
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE current_monday DATE;
    DECLARE monday_cursor CURSOR FOR 
        SELECT DATE_ADD(MAKEDATE(target_year, 1), INTERVAL (7 - DAYOFWEEK(MAKEDATE(target_year, 1)) + 2) DAY) + INTERVAL (seq.seq * 7) DAY as monday_date
        FROM (
            SELECT 0 as seq UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 
            UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11 
            UNION SELECT 12 UNION SELECT 13 UNION SELECT 14 UNION SELECT 15 UNION SELECT 16 UNION SELECT 17 
            UNION SELECT 18 UNION SELECT 19 UNION SELECT 20 UNION SELECT 21 UNION SELECT 22 UNION SELECT 23 
            UNION SELECT 24 UNION SELECT 25 UNION SELECT 26 UNION SELECT 27 UNION SELECT 28 UNION SELECT 29 
            UNION SELECT 30 UNION SELECT 31 UNION SELECT 32 UNION SELECT 33 UNION SELECT 34 UNION SELECT 35 
            UNION SELECT 36 UNION SELECT 37 UNION SELECT 38 UNION SELECT 39 UNION SELECT 40 UNION SELECT 41 
            UNION SELECT 42 UNION SELECT 43 UNION SELECT 44 UNION SELECT 45 UNION SELECT 46 UNION SELECT 47 
            UNION SELECT 48 UNION SELECT 49 UNION SELECT 50 UNION SELECT 51
        ) seq
        WHERE YEAR(DATE_ADD(MAKEDATE(target_year, 1), INTERVAL (7 - DAYOFWEEK(MAKEDATE(target_year, 1)) + 2) DAY) + INTERVAL (seq.seq * 7) DAY) = target_year;
    
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    
    OPEN monday_cursor;
    
    read_loop: LOOP
        FETCH monday_cursor INTO current_monday;
        IF done THEN
            LEAVE read_loop;
        END IF;
        
        -- Check if this Monday is not a closed date
        IF NOT EXISTS (SELECT 1 FROM vt_closed_dates WHERE closed_date = current_monday) THEN
            -- Insert as available VT date if not already exists
            INSERT IGNORE INTO vt_available_dates (vt_date, year) 
            VALUES (current_monday, target_year);
        ELSE
            -- Insert as closed date
            INSERT IGNORE INTO vt_available_dates (vt_date, max_capacity, status, year) 
            VALUES (current_monday, 0, 'closed', target_year);
        END IF;
    END LOOP;
    
    CLOSE monday_cursor;
END//
DELIMITER ;

-- Generate VT dates for 2025
CALL GenerateVTDates(2025);

-- If the table already exists and you need to add the column, run this instead:
-- ALTER TABLE user_applications ADD COLUMN assigned_vt_date DATE NULL AFTER status;
-- ALTER TABLE user_applications ADD INDEX idx_assigned_vt_date (assigned_vt_date);