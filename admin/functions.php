<?php

require_once '../user/functions.php';
/**
 * =================================================================
 * CONSOLIDATED FUNCTIONS FILE
 * =================================================================
 * This file contains all necessary functions for both Admin Quota
 * and Management Quota operations, as well as general utilities.
 *
 * It combines the contents of functions.php and functions1.php,
 * removing duplicates and clarifying function names.
 * =================================================================
 */

// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Core Functions (from original functions.php) ---

/**
 * Establishes and returns a single database connection (Singleton pattern).
 * This is the primary connection function for the entire application.
 * @return mysqli The database connection object.
 * @throws Exception If connection fails.
 */


/**
 * Gets the count of approved students for a specific date in the admin_quota table.
 * @param string $date The date to check in 'Y-m-d' format.
 * @return int The number of students.
 */


/**
 * Fetches active courses from the database.
 * @return array An array of course names.
 */


/**
 * Generates a unique application ID for the admin quota.
 * @return string The unique application ID.
 */

/**
 * Handles the secure upload of a file.
 * @param array $file The $_FILES['input_name'] array.
 * @param string $upload_dir The destination directory.
 * @param string $field_name A descriptive name for the file type (e.g., 'bonafide_certificate').
 * @return string The new, unique filename.
 * @throws Exception If upload fails or validation fails.
 */


/**
 * Gets all approved admin quota applications, grouped by date.
 * @return array Applications grouped by date.
 */



// --- Unique Functions from functions1.php (Management Quota & Utilities) ---

/**
 * Gets the count of approved students for a specific date in the management_quota table.
 * @param string $date The date to check in 'Y-m-d' format.
 * @return int The number of students.
 */


/**
 * Generates a unique application ID for the management quota.
 * @return string The unique application ID.
 */

/**
 * Saves a management quota application to the database.
 * @param array $data The application data.
 * @return bool True on success, false on failure.
 */


/**
 * Validates a 10-digit Indian mobile number.
 * @param string $mobile
 * @return bool
 */


/**
 * Validates an email address.
 * @param string $email
 * @return bool
 */

/**
 * Validates a 12-digit Aadhaar number.
 * @param string $aadhaar
 * @return bool
 */


/**
 * Validates a 6-digit PIN code.
 * @param string $pincode
 * @return bool
 */


/**
 * Calculates age from a date of birth.
 * @param string $dob Date of birth in 'Y-m-d' format.
 * @return int Age in years.
 */


/**
 * Formats a date string for display.
 * @param string $date The date string.
 * @param string $format The desired output format.
 * @return string The formatted date.
 */


/**
 * Logs a message to the server's error log.
 * @param string $message The message to log.
 * @param string $type The log level (e.g., INFO, ERROR).
 */

/**
 * Sanitizes user input to prevent XSS.
 * @param mixed $data The data to sanitize.
 * @return mixed The sanitized data.
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Initializes the system by creating necessary tables if they don't exist.
 */


// Automatically initialize the system when this file is included
initializeSystem();
?>
