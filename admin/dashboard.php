<?php
session_start();
require_once '../config.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

// Get current admin user details
$stmt = $pdo->prepare("SELECT au.*, u.username, u.email FROM admin_users au JOIN users u ON au.user_id = u.id WHERE au.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$admin_user = $stmt->fetch();

// Get current page
$current_page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$valid_pages = ['dashboard', 'applications', 'admin_users', 'courses', 'date_master','admin_quota'];

if (!in_array($current_page, $valid_pages)) {
    $current_page = 'dashboard';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - VT Training System</title>
    <link rel="stylesheet" href="../styles.css">
    <style>
        .admin-layout {
            display: flex;
            min-height: 100vh;
            background: #f8fafc; /* Changed from #f4f4f4 to remove purple tint */
        }
        
        .admin-sidebar {
            width: 280px;
            background: #1e293b; /* Changed from #2c3e50 to darker slate for better contrast */
            color: white;
            padding: 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000; /* Added z-index to fix alignment issues */
        }
        
        .admin-content {
            flex: 1;
            margin-left: 280px;
            padding: 20px;
            background: #ffffff; /* Added white background to prevent color bleeding */
            min-height: 100vh; /* Added min-height for consistent layout */
        }
        
        .admin-header {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%); /* Updated gradient to match sidebar */
            color: white; /* Changed to white text for better contrast */
            padding: 20px 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1); /* Enhanced shadow */
            margin-bottom: 30px;
            border-radius: 12px; /* Slightly larger border radius */
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .sidebar-header {
            padding: 30px 20px;
            background: #0f172a; /* Darker header background */
            border-bottom: 1px solid #334155; /* Updated border color */
        }
        
        .sidebar-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .sidebar-subtitle {
            font-size: 0.9rem;
            opacity: 0.8;
        }
        
        .sidebar-nav {
            list-style: none;
            padding: 20px 0;
        }
        
        .sidebar-nav li {
            margin-bottom: 5px;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: #ecf0f1;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .sidebar-nav a:hover {
            background: #334155; /* Updated hover color */
            border-left-color: #3b82f6; /* Changed to blue accent */
            transform: translateX(4px); /* Added subtle slide effect */
        }
        
        .sidebar-nav a.active {
            background: #3b82f6; /* Changed active color to blue */
            border-left-color: #2563eb; /* Darker blue for active border */
        }
        
        .nav-icon {
            margin-right: 12px;
            font-size: 1.1rem;
        }
        
        .user-info {
            padding: 20px;
            background: #0f172a; /* Updated to match header */
            border-top: 1px solid #334155; /* Updated border color */
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
        }
        
        .user-name {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .user-role {
            font-size: 0.8rem;
            opacity: 0.8;
            margin-bottom: 15px;
        }
        
        .logout-btn {
            display: block;
            width: 100%;
            padding: 10px;
            background: #e74c3c;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 5px;
            font-size: 0.9rem;
            transition: background 0.3s;
        }
        
        .logout-btn:hover {
            background: #c0392b;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .info-card {
            background: white;
            padding: 25px;
            border-radius: 12px; /* Consistent border radius */
            box-shadow: 0 4px 20px rgba(0,0,0,0.08); /* Softer shadow */
            text-align: center;
            border-left: 4px solid #3b82f6; /* Blue accent border */
            transition: transform 0.2s ease, box-shadow 0.2s ease; /* Added smooth transitions */
        }
        
        .info-card:hover {
            transform: translateY(-2px); /* Added hover effect */
            box-shadow: 0 8px 30px rgba(0,0,0,0.12); /* Enhanced hover shadow */
        }
        
        .table-container {
            background: white;
            border-radius: 12px; /* Consistent border radius */
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08); /* Softer shadow */
            border: 1px solid #e2e8f0; /* Added subtle border */
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #ecf0f1;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .btn {
            padding: 10px 20px; /* Increased padding for better touch targets */
            background: #3b82f6; /* Updated to blue theme */
            color: white;
            text-decoration: none;
            border-radius: 8px; /* Consistent border radius */
            font-size: 14px;
            font-weight: 600; /* Increased font weight */
            border: none;
            cursor: pointer;
            transition: all 0.2s ease; /* Smooth transitions */
            display: inline-flex; /* Better alignment */
            align-items: center;
            gap: 8px; /* Space for icons */
        }
        
        .btn:hover {
            background: #2563eb; /* Darker blue on hover */
            transform: translateY(-1px); /* Subtle lift effect */
        }
        
        .btn-secondary {
            background: #95a5a6;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-col {
            flex: 1;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        @media (max-width: 768px) {
            .admin-sidebar {
                width: 100%;
                position: relative;
                height: auto;
                z-index: auto; /* Reset z-index for mobile */
            }
            
            .admin-content {
                margin-left: 0;
                padding: 15px; /* Reduced padding for mobile */
            }
            
            .admin-layout {
                flex-direction: column;
            }
            
            .admin-header {
                margin: 0 0 20px 0; /* Adjusted margins for mobile */
                border-radius: 8px; /* Smaller radius on mobile */
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <div class="sidebar-header">
                <div class="sidebar-title">VT Admin Panel</div>
                <div class="sidebar-subtitle">Training Management System</div>
            </div>
            
            <ul class="sidebar-nav">
                <li>
                    <a href="?page=dashboard" class="<?php echo $current_page == 'dashboard' ? 'active' : ''; ?>">
                        <span class="nav-icon">📊</span>
                        Dashboard 
                    </a>
                </li>
                <li>
                    <a href="?page=applications" class="<?php echo $current_page == 'applications' ? 'active' : ''; ?>">
                        <span class="nav-icon">📝</span>
                        Applications
                    </a>
                </li>
                <li>
                    <a href="?page=admin_users" class="<?php echo $current_page == 'admin_users' ? 'active' : ''; ?>">
                        <span class="nav-icon">👥</span>
                        Admin Users
                    </a>
                </li>
                <li>
                    <a href="?page=courses" class="<?php echo $current_page == 'courses' ? 'active' : ''; ?>">
                        <span class="nav-icon">📚</span>
                        Course Master
                    </a>
                </li>
                <li>
                    <a href="?page=date_master" class="<?php echo $current_page == 'date_master' ? 'active' : ''; ?>">
                        <span class="nav-icon">📅</span>
                        Date Master
                    </a>
                </li>
                
                <li>
                <a href="?page=admin_quota" class="<?php echo $current_page == 'admin_quota' ? 'active' : ''; ?>">
                    <span class="nav-icon">🎯</span>
                    Admin Quota
                </a>
                </li>
            </ul>
            <div class="user-info">
                <div class="user-name">
                    <?php 
                    // Safely get the username
                    $username = $_SESSION['username'] ?? 'Guest';
                    
                    // Check if $admin_user exists and has full_name
                    if (isset($admin_user['full_name']) && !empty($admin_user['full_name'])) {
                        echo htmlspecialchars($admin_user['full_name']);
                    } else {
                        echo htmlspecialchars($username);
                    }
                    ?>
                </div>
                <div class="user-role">
                    <?php
                    // Safely check permissions
                    if (isset($admin_user['permissions']) && $admin_user['permissions'] == 'all') {
                        echo 'System Administrator';
                    } else {
                        echo 'Administrator';
                    }
                    ?>
                </div>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-header">
                <h1>
                    <?php 
                    switch($current_page) {
                        case 'applications':
                            echo 'Applications Management';
                            break;
                        case 'admin_users':
                            echo 'Admin Users Management';
                            break;
                        case 'courses':
                            echo 'Courses Management';
                            break;
                        case 'date_master':
                            echo 'Date Master Management';
                            break;
                        case 'admin_quota':
                            include 'admin_quota.php';
                            break;
                        default:
                            echo 'Dashboard Overview';
                            break;
                    }
                    ?>
                </h1>
                <div>
                    <span style="color: #7f8c8d;">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
            </div>
            
            <!-- Dynamic Content -->
            <div class="content-area">
                <?php
                // Include the appropriate content file
                switch($current_page) {
                    case 'applications':
                        include 'applications.php';
                        break;
                    case 'admin_users':
                        include 'admin_users.php';
                        break;
                    case 'courses':
                        include 'courses.php';
                        break;
                    case 'date_master':
                        include 'date_master.php';
                        break;
                    default:
                        include 'dashboard_home.php';
                        break;
                }
                ?>
            </div>
        </div>
    </div>
</body>
</html>
