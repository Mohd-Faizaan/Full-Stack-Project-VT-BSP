<?php
session_start();
include '../config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

header('Content-Type: application/json');

$dates = [];

// Get dates from regular applications
$query = "SELECT training_date, COUNT(*) as count FROM applications WHERE training_date IS NOT NULL AND training_date != '' GROUP BY training_date ORDER BY training_date DESC";
$result = $conn->query($query);

while ($row = $result->fetch_assoc()) {
    $dates[$row['training_date']] = ($dates[$row['training_date']] ?? 0) + $row['count'];
}

// Get dates from quota applications
$query_quota = "SELECT training_date, COUNT(*) as count FROM quota_applications WHERE training_date IS NOT NULL AND training_date != '' GROUP BY training_date ORDER BY training_date DESC";
$result_quota = $conn->query($query_quota);

while ($row = $result_quota->fetch_assoc()) {
    $dates[$row['training_date']] = ($dates[$row['training_date']] ?? 0) + $row['count'];
}

// Convert to array format
$datesList = [];
foreach ($dates as $date => $count) {
    $datesList[] = [
        'date' => $date,
        'count' => $count
    ];
}

// Sort by date descending
usort($datesList, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});

echo json_encode($datesList);
?>
