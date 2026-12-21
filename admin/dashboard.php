
<?php
require_once __DIR__ . "/admin-auth.php";
require_once __DIR__ . "/../config/db.php";

// Get real dashboard statistics
$totalUsers = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role IN ('client', 'freelancer')"
)->fetch_assoc()['total'];

$totalClients = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'client'"
)->fetch_assoc()['total'];

$totalFreelancers = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'freelancer'"
)->fetch_assoc()['total'];

$totalProjects = $conn->query(
    "SELECT COUNT(*) AS total FROM projects"
)->fetch_assoc()['total'];

$adminName = $_SESSION['full_name'] ?? 'Admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | WorkBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <!-- Admin Sidebar -->
    <aside class="sidebar">

        <div class="dashboard-logo">
            <span>W</span> WorkBridge
        </div>

        <nav class="sidebar-menu">
            <a href="dashboard.php" class="active">⌂ Dashboard</a>
            <a href="manage-users.php">♙ Manage Users</a>
            <a href="manage-projects.php">▣ Manage Projects</a>
            <a href="../shared/profile.php">♙ Profile</a>
            <a href="../shared/settings.php">⚙ Settings</a>
            <a href="../auth/logout.php">↪ Logout</a>
        </nav>

    </aside>

    <!-- Main Content -->
    <main class="dashboard-main">

        <div class="dashboard-header">

            <div>
                <h2>Admin Dashboard</h2>
                <p>Welcome back! Here's your platform overview.</p>
            </div>

            <div class="dashboard-user">
                <div class="user-avatar">A</div>

                <div>
                    <h4><?= htmlspecialchars($adminName) ?></h4>
                    <span>Administrator</span>
                </div>
            </div>

        </div>

        <!-- Real Statistics -->
        <section class="admin-stats">

            <div class="admin-stat-card">
                <div class="admin-stat-icon users-icon">♙</div>
                <div>
                    <h3><?= $totalUsers ?></h3>
                    <p>Total Users</p>
                </div>
            </div>

            <div class="admin-stat-card">
                <div class="admin-stat-icon clients-icon">♧</div>
                <div>
                    <h3><?= $totalClients ?></h3>
                    <p>Clients</p>
                </div>
            </div>

            <div class="admin-stat-card">
                <div class="admin-stat-icon freelancers-icon">♙</div>
                <div>
                    <h3><?= $totalFreelancers ?></h3>
                    <p>Freelancers</p>
                </div>
            </div>

            <div class="admin-stat-card">
                <div class="admin-stat-icon projects-icon">▣</div>
                <div>
                    <h3><?= $totalProjects ?></h3>
                    <p>Total Projects</p>
                </div>
            </div>

        </section>

    </main>

</div>

</body>
</html>
