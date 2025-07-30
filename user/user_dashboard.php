<?php
require_once '../config.php';

// Check if user is logged in and not admin
if (!isLoggedIn() || isAdmin()) {
    redirectTo('../index.php');
}

// Check if user has an active application
$stmt = $pdo->prepare("SELECT * FROM user_applications WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$_SESSION['user_id']]);
$user_application = $stmt->fetch();

// If no application exists, create one
if (!$user_application) {
    $application_id = generateApplicationId();
    $stmt = $pdo->prepare("INSERT INTO user_applications (user_id, application_id) VALUES (?, ?)");
    $stmt->execute([$_SESSION['user_id'], $application_id]);
    
    // Reload application data
    $stmt = $pdo->prepare("SELECT * FROM user_applications WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $user_application = $stmt->fetch();
}

// Get form sections data
$stmt = $pdo->prepare("SELECT * FROM form_sections WHERE application_id = ? ORDER BY section_number");
$stmt->execute([$user_application['id']]);
$form_sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Create sections array for easy access
$sections_data = [];
foreach ($form_sections as $section) {
    $sections_data[$section['section_number']] = $section;
}

$current_section = $user_application['current_section'];
$total_sections = $user_application['total_sections'];
?>

<!DOCTYPE html>
<html lang="en">