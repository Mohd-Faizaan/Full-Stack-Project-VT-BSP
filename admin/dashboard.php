<?php
require_once '../config.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    redirectTo('../index.php');
}

// Get current page
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - VT Training System</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>
    <section class="dashboard">
        <div class="container">
            <div class="dashboard-header">
                <h1>Admin Dashboard</h1>
                <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
                <a href="../logout.php" class="logout-btn">Logout</a>
                <div style="clear: both;"></div>
            </div>

            <nav class="dashboard-nav">
                <a href="?page=dashboard" class="nav-btn <?php echo $page == 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
                <a href="?page=admin_users" class="nav-btn <?php echo $page == 'admin_users' ? 'active' : ''; ?>">Admin Users</a>
                <a href="?page=date_master" class="nav-btn <?php echo $page == 'date_master' ? 'active' : ''; ?>">Date Master</a>
                <a href="?page=courses" class="nav-btn <?php echo $page == 'courses' ? 'active' : ''; ?>">Course Master</a>
                <a href="?page=applications" class="nav-btn <?php echo $page == 'applications' ? 'active' : ''; ?>">Applications</a>
            </nav>

            <div class="content">
                <?php
                switch($page) {
                    case 'admin_users':
                        include 'admin_users.php';
                        break;
                    case 'date_master':
                        include 'date_master.php';
                        break;
                    case 'courses':
                        include 'courses.php';
                        break;
                    case 'applications':
                        include 'applications.php';
                        break;
                    default:
                        include 'dashboard_home.php';
                        break;
                }
                ?>
            </div>
        </div>
    </section>
</body>
</html>