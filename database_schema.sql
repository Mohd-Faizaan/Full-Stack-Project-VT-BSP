-- Create Database
CREATE DATABASE vt_training_system;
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

-- Date master table
CREATE TABLE date_master (
    id INT PRIMARY KEY AUTO_INCREMENT,
    date_from DATE NOT NULL,
    date_to DATE NOT NULL,
    weeks_count INT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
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

-- Main form table (user applications)
CREATE TABLE user_applications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    application_id VARCHAR(50) UNIQUE NOT NULL,
    current_section INT DEFAULT 1,
    total_sections INT DEFAULT 4,
    status ENUM('draft', 'submitted', 'approved', 'rejected') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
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

-- Insert some sample festivals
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