
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION["user_id"], $_SESSION["role"])) {
    header("Location: /workbridge/auth/login.php");
exit();
}

$userId = (int) $_SESSION["user_id"];
$role = $_SESSION["role"];

if ($role === "client") {

    // Projects posted by this client
    $stmt = $conn->prepare(
    "SELECT
        p.id,
        p.title,
        p.category,
        p.budget,
        p.status,
        p.completion_status
     FROM projects p
     WHERE p.client_id = ?
     ORDER BY p.created_at DESC"
);

} elseif ($role === "freelancer") {

    // Projects assigned to this freelancer through accepted bids
    $stmt = $conn->prepare(
    "SELECT
        p.id,
        p.title,
        p.category,
        p.budget,
        p.status,
        p.completion_status
     FROM projects p
     INNER JOIN bids b ON b.project_id = p.id
     WHERE b.freelancer_id = ?
     AND b.status = 'accepted'
     ORDER BY b.created_at DESC"
);

} else {
    die("You are not authorized to view this page.");
}

$stmt->bind_param("i", $userId);
$stmt->execute();
$projects = $stmt->get_result();

$projectList = [];
$counts = [
    "all" => 0,
    "progress" => 0,
    "completed" => 0
];

while ($project = $projects->fetch_assoc()) {

    $projectList[] = $project;
    $counts["all"]++;

    if ($project["status"] === "in_progress") {
        $counts["progress"]++;
    }

    if ($project["status"] === "completed") {
        $counts["completed"]++;
    }
}

$stmt->close();

$userName = $_SESSION["full_name"] ?? "User";

$statusLabels = [
    "open" => "Open",
    "in_progress" => "In Progress",
    "completed" => "Completed",
    "closed" => "Closed"
];

$statusClasses = [
    "open" => "open",
    "in_progress" => "progress",
    "completed" => "completed",
    "closed" => "rejected"
];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Projects - WorkBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=12">
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

   <!-- SIDEBAR -->
<?php
if ($role === "client") {
    include __DIR__ . "/../client/sidebar.php";
} elseif ($role === "freelancer") {
    include __DIR__ . "/../freelancer/sidebar.php";
}
?>

    <!-- MAIN CONTENT -->
    <main class="dashboard-main">

        <header class="dashboard-header">

            <div>
                <h2>My Projects</h2>
                <p>
                    <?php if ($role === "client"): ?>
                        Track the projects you have posted.
                    <?php else: ?>
                        Track the projects assigned to you.
                    <?php endif; ?>
                </p>
            </div>

            <div class="dashboard-user">
                <span>🔔</span>
                <span>👤 <?= htmlspecialchars($userName) ?></span>
            </div>

        </header>

        <!-- PROJECT FILTERS -->
        <div class="my-project-filters">

            <button class="project-filter active" data-filter="all">
                All (<?= $counts["all"] ?>)
            </button>

            <button class="project-filter" data-filter="progress">
                In Progress (<?= $counts["progress"] ?>)
            </button>

            <button class="project-filter" data-filter="completed">
                Completed (<?= $counts["completed"] ?>)
            </button>

        </div>

        <!-- PROJECT LIST -->
        <section class="my-project-list">

            <?php foreach ($projectList as $project): ?>

                <?php
                $status = $project["status"];

                $filterStatus = match ($status) {
                    "in_progress" => "progress",
                    "completed" => "completed",
                    default => $status
                };

                $statusLabel = $statusLabels[$status] ?? ucfirst($status);
                $statusClass = $statusClasses[$status] ?? "open";
                ?>

                <div class="my-project-card"
                     data-status="<?= htmlspecialchars($filterStatus) ?>">

                    <div class="my-project-info">

                        <h3>
                            <?= htmlspecialchars($project["title"]) ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars($project["category"]) ?>
                        </p>

                    </div>

                    <strong class="my-project-budget">
                        ₹<?= number_format((float)$project["budget"], 2) ?>
                    </strong>

                    <span class="status <?= $statusClass ?>">
                        <?= htmlspecialchars($statusLabel) ?>
                    </span>

                    <a href="../project-details.php?id=<?= (int)$project["id"] ?>"
   class="my-project-view">
    View
</a>

<?php if (
    $role === "freelancer" &&
    $project["status"] === "in_progress"
): ?>

    <?php if ($project["completion_status"] === "not_requested"): ?>

        <a href="../freelancer/complete-project.php?id=<?= (int)$project["id"] ?>"
           class="my-project-view">
            Mark as Completed
        </a>

    <?php elseif ($project["completion_status"] === "requested"): ?>

        <span class="status progress">
            Waiting for Client Approval
        </span>

    <?php elseif ($project["completion_status"] === "approved"): ?>

        <span class="status completed">
            Project Completed
        </span>

    <?php endif; ?>

<?php endif; ?>

                </div>

            <?php endforeach; ?>

        </section>

        <p id="emptyProjects"
           <?= count($projectList) > 0 ? "hidden" : "" ?>>
            No projects found in this category.
        </p>

    </main>

</div>

<script>
const filters = document.querySelectorAll(".project-filter");
const projectCards = document.querySelectorAll(".my-project-card");
const emptyMessage = document.getElementById("emptyProjects");

filters.forEach(function(button) {

    button.addEventListener("click", function() {

        filters.forEach(function(item) {
            item.classList.remove("active");
        });

        button.classList.add("active");

        const selectedFilter = button.dataset.filter;
        let visibleCount = 0;

        projectCards.forEach(function(card) {

            const matches =
                selectedFilter === "all" ||
                card.dataset.status === selectedFilter;

            card.style.display = matches ? "flex" : "none";

            if (matches) {
                visibleCount++;
            }

        });

        emptyMessage.hidden = visibleCount !== 0;

    });

});
</script>

</body>
</html>
