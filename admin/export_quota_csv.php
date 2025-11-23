<?php
require_once __DIR__ . '/functions.php';  // include your consolidated functions

// Get database connection
$mysqli = getDatabaseConnection();

// Query all rows from admin_quota (change table if needed)
$query = "SELECT * FROM admin_quota";
$result = $mysqli->query($query);

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=admin_quota_applications.csv');

// Open output buffer
$output = fopen('php://output', 'w');

// Write column headers
if ($result && $result->num_rows > 0) {
    $firstRow = $result->fetch_assoc();
    fputcsv($output, array_keys($firstRow));  // headers
    fputcsv($output, $firstRow);              // first row
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }
}

fclose($output);
exit;
