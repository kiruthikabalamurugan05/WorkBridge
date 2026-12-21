
<?php
require_once __DIR__ . "/../auth/client-auth.php";
require_once __DIR__ . "/../config/db.php";

$clientId = (int) $_SESSION["user_id"];
$clientName = $_SESSION["full_name"] ?? "Client";

// Total projects posted by this client
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total FROM projects WHERE client_id = ?"
);
$stmt->bind_param("i", $clientId);
$stmt->execute();
$totalProjects = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// Total bids received on this client's projects
$stmt = $conn->prepare(
    "SELECT COUNT(b.id) AS total
     FROM bids b
     INNER JOIN projects p ON b.project_id = p.id
     WHERE p.client_id = ?"
);
$stmt->bind_param("i", $clientId);
$stmt->execute();
$totalBids = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// Projects in progress
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM projects
     WHERE client_id = ? AND status = 'in_progress'"
);
$stmt->bind_param("i", $clientId);
$stmt->execute();
$inProgress = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// Completed projects
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM projects
     WHERE client_id = ? AND status = 'completed'"
);
$stmt->bind_param("i", $clientId);
$stmt->execute();
$completed = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// Get recent projects and their bid counts
$stmt = $conn->prepare(
    "SELECT
        p.id,
        p.title,
        p.status,
        COUNT(b.id) AS bid_count
     FROM projects p
     LEFT JOIN bids b ON p.id = b.project_id
     WHERE p.client_id = ?
     GROUP BY p.id, p.title, p.status, p.created_at
     ORDER BY p.created_at DESC
     LIMIT 5"
);
$stmt->bind_param("i", $clientId);
$stmt->execute();
$recentProjects = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Dashboard - WorkBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=5">
</head>

<body class="dashboard-page client-dashboard">

<div class="dashboard-layout">

    <!-- SIDEBAR -->
    <?php include __DIR__ . "/sidebar.php"; ?>

    <!-- MAIN CONTENT -->
    <main class="dashboard-main">

        <header class="dashboard-header">

            <div>
                <h2>Client Dashboard</h2>
                <p>Manage your projects and hire the right talent.</p>
            </div>

            <div class="dashboard-user">
                <span>🔔</span>

                <div class="user-profile">
                    <span class="user-avatar">
                        <?= strtoupper(substr($clientName, 0, 1)) ?>
                    </span>

                    <div>
                        <strong><?= htmlspecialchars($clientName) ?></strong>
                        <small>Client</small>
                    </div>
                </div>
            </div>

        </header>

        <!-- REAL STATISTICS -->
        <section class="dashboard-stats">

            <div class="dashboard-card">
                <div class="card-icon blue-icon">▣</div>
                <div>
                    <h2><?= $totalProjects ?></h2>
                    <span>Projects Posted</span>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-icon purple-icon">▤</div>
                <div>
                    <h2><?= $totalBids ?></h2>
                    <span>Total Bids</span>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-icon orange-icon">◷</div>
                <div>
                    <h2><?= $inProgress ?></h2>
                    <span>In Progress</span>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-icon green-icon">✓</div>
                <div>
                    <h2><?= $completed ?></h2>
                    <span>Completed</span>
                </div>
            </div>

        </section>

        <!-- RECENT PROJECTS -->
        <section class="recent-projects">

            <div class="projects-heading">
                <h3>Recent Projects</h3>
                <a href="../shared/my-projects.php">View All</a>
            </div>

            <table>

                <thead>
                    <tr>
                        <th>Project Title</th>
                        <th>Bids</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($recentProjects->num_rows > 0): ?>

                    <?php while ($project = $recentProjects->fetch_assoc()): ?>

                        <?php
                        $statusClasses = [
                            "open" => "open",
                            "in_progress" => "progress",
                            "completed" => "completed",
                            "closed" => "closed"
                        ];

                        $statusLabels = [
                            "open" => "Open",
                            "in_progress" => "In Progress",
                            "completed" => "Completed",
                            "closed" => "Closed"
                        ];

                        $status = $project["status"];
                        $statusClass = $statusClasses[$status] ?? "closed";
                        $statusLabel = $statusLabels[$status] ?? ucfirst($status);
                        ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars($project["title"]) ?>
                            </td>

                            <td>
                                <?= $project["bid_count"] ?>
                            </td>

                            <td>
                                <span class="status <?= $statusClass ?>">
                                    <?= htmlspecialchars($statusLabel) ?>
                                </span>
                            </td>

                            <td>
                                <a href="../project-details.php?id=<?= (int)$project["id"] ?>">
                                    View
                                </a>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4">
                            You haven't posted any projects yet.
                            <a href="post-project.php">Post your first project</a>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

</div>

</body>
</html>
