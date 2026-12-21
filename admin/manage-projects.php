
<?php
require_once __DIR__ . "/admin-auth.php";
require_once __DIR__ . "/../config/db.php";

// Close or reopen a project
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $projectId = (int) ($_POST["project_id"] ?? 0);
    $action = $_POST["action"] ?? "";

    if ($projectId > 0 && in_array($action, ["close", "reopen"], true)) {

        $newStatus = ($action === "close") ? "closed" : "open";

        // Only Open projects can be closed.
        // Only Closed projects can be reopened.
        if ($action === "close") {
            $stmt = $conn->prepare(
                "UPDATE projects SET status = 'closed'
                 WHERE id = ? AND status = 'open'"
            );
        } else {
            $stmt = $conn->prepare(
                "UPDATE projects SET status = 'open'
                 WHERE id = ? AND status = 'closed'"
            );
        }

        $stmt->bind_param("i", $projectId);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: manage-projects.php");
    exit();
}

// Get real project statistics
$totalProjects = $conn->query(
    "SELECT COUNT(*) AS total FROM projects"
)->fetch_assoc()["total"];

$openProjects = $conn->query(
    "SELECT COUNT(*) AS total FROM projects WHERE status = 'open'"
)->fetch_assoc()["total"];

$progressProjects = $conn->query(
    "SELECT COUNT(*) AS total FROM projects WHERE status = 'in_progress'"
)->fetch_assoc()["total"];

$completedProjects = $conn->query(
    "SELECT COUNT(*) AS total FROM projects WHERE status = 'completed'"
)->fetch_assoc()["total"];

// Get real project details and client names
$projects = $conn->query(
    "SELECT
        p.id,
        p.title,
        p.category,
        p.budget,
        p.status,
        p.created_at,
        u.full_name AS client_name
     FROM projects p
     INNER JOIN users u ON p.client_id = u.id
     ORDER BY p.created_at DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Projects | WorkBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <!-- Sidebar -->
    <aside class="sidebar">

        <div class="dashboard-logo">
            <span>W</span> WorkBridge
        </div>

        <nav class="sidebar-menu">
            <a href="dashboard.php">⌂ Dashboard</a>
            <a href="manage-users.php">♙ Manage Users</a>
            <a href="manage-projects.php" class="active">▣ Manage Projects</a>
            <a href="../shared/profile.php">♙ Profile</a>
            <a href="../shared/settings.php">⚙ Settings</a>
            <a href="../auth/logout.php">↪ Logout</a>
        </nav>

    </aside>

    <!-- Main Content -->
    <main class="dashboard-main">

        <div class="dashboard-header">
            <div>
                <h2>Manage Projects</h2>
                <p>Monitor and manage projects posted on WorkBridge.</p>
            </div>
        </div>

        <!-- Real Statistics -->
        <section class="project-admin-summary">

            <div class="project-admin-card">
                <h3><?= $totalProjects ?></h3>
                <p>Total Projects</p>
            </div>

            <div class="project-admin-card">
                <h3><?= $openProjects ?></h3>
                <p>Open Projects</p>
            </div>

            <div class="project-admin-card">
                <h3><?= $progressProjects ?></h3>
                <p>In Progress</p>
            </div>

            <div class="project-admin-card">
                <h3><?= $completedProjects ?></h3>
                <p>Completed</p>
            </div>

        </section>

        <!-- Projects Table -->
        <section class="manage-projects-content">

            <div class="manage-projects-heading">
                <h3>All Projects</h3>

                <input
                    type="text"
                    id="projectAdminSearch"
                    placeholder="Search projects..."
                >
            </div>

            <div class="admin-table-wrapper">

                <table class="admin-table" id="adminProjectsTable">

                    <thead>
                        <tr>
                            <th>Project Name</th>
                            <th>Client</th>
                            <th>Category</th>
                            <th>Budget</th>
                            <th>Posted Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($projects->num_rows > 0): ?>

                        <?php while ($project = $projects->fetch_assoc()): ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars($project["title"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($project["client_name"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($project["category"]) ?>
                                </td>

                                <td>
                                    ₹<?= number_format((float)$project["budget"], 2) ?>
                                </td>

                                <td>
                                    <?= date("d M Y", strtotime($project["created_at"])) ?>
                                </td>

                                <td>
                                    <?php
                                    $status = $project["status"];

                                    $statusClass = [
                                        "open" => "active-status",
                                        "in_progress" => "progress-status",
                                        "completed" => "completed-status",
                                        "closed" => "blocked-status"
                                    ][$status] ?? "blocked-status";

                                    $statusLabel = [
                                        "open" => "Open",
                                        "in_progress" => "In Progress",
                                        "completed" => "Completed",
                                        "closed" => "Closed"
                                    ][$status] ?? ucfirst($status);
                                    ?>

                                    <span class="admin-status <?= $statusClass ?>">
                                        <?= htmlspecialchars($statusLabel) ?>
                                    </span>
                                </td>

                                <td>

                                    <?php if ($status === "open"): ?>

                                        <form method="POST"
                                              onsubmit="return confirm('Are you sure you want to close this project?');">

                                            <input type="hidden"
                                                   name="project_id"
                                                   value="<?= (int)$project["id"] ?>">

                                            <button type="submit"
                                                    name="action"
                                                    value="close"
                                                    class="project-action-btn">
                                                Close
                                            </button>

                                        </form>

                                    <?php elseif ($status === "closed"): ?>

                                        <form method="POST"
                                              onsubmit="return confirm('Are you sure you want to reopen this project?');">

                                            <input type="hidden"
                                                   name="project_id"
                                                   value="<?= (int)$project["id"] ?>">

                                            <button type="submit"
                                                    name="action"
                                                    value="reopen"
                                                    class="project-action-btn">
                                                Reopen
                                            </button>

                                        </form>

                                    <?php elseif ($status === "in_progress"): ?>

                                        <button class="project-action-btn" disabled>
                                            Ongoing
                                        </button>

                                    <?php else: ?>

                                        <button class="project-action-btn" disabled>
                                            Completed
                                        </button>

                                    <?php endif; ?>

                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7">No projects have been posted yet.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <p id="noAdminProjects" style="display:none;">
                No projects found.
            </p>

        </section>

    </main>

</div>

<script>
// Search projects
document.getElementById("projectAdminSearch").addEventListener("input", function () {

    let search = this.value.toLowerCase();

    let rows = document.querySelectorAll("#adminProjectsTable tbody tr");

    let visibleCount = 0;

    rows.forEach(function (row) {

        let match = row.innerText.toLowerCase().includes(search);

        row.style.display = match ? "" : "none";

        if (match) visibleCount++;

    });

    document.getElementById("noAdminProjects").style.display =
        visibleCount === 0 ? "block" : "none";

});
</script>

</body>
</html>
