
<?php
require_once __DIR__ . "/../auth/freelancer-auth.php";
require_once __DIR__ . "/../config/db.php";

$freelancerId = (int) $_SESSION["user_id"];
$freelancerName = $_SESSION["full_name"] ?? "Freelancer";

// 1. Available projects
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM projects p
     WHERE p.status = 'open'
     AND p.client_id != ?
     AND NOT EXISTS (
         SELECT 1 FROM bids b
         WHERE b.project_id = p.id
         AND b.freelancer_id = ?
     )"
);
$stmt->bind_param("ii", $freelancerId, $freelancerId);
$stmt->execute();
$availableProjects = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// 2. Total bids submitted
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM bids
     WHERE freelancer_id = ?"
);
$stmt->bind_param("i", $freelancerId);
$stmt->execute();
$myBids = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// 3. Accepted projects in progress
$stmt = $conn->prepare(
    "SELECT COUNT(DISTINCT p.id) AS total
     FROM projects p
     INNER JOIN bids b ON p.id = b.project_id
     WHERE b.freelancer_id = ?
     AND b.status = 'accepted'
     AND p.status = 'in_progress'"
);
$stmt->bind_param("i", $freelancerId);
$stmt->execute();
$inProgress = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// 4. Accepted projects completed
$stmt = $conn->prepare(
    "SELECT COUNT(DISTINCT p.id) AS total
     FROM projects p
     INNER JOIN bids b ON p.id = b.project_id
     WHERE b.freelancer_id = ?
     AND b.status = 'accepted'
     AND p.status = 'completed'"
);
$stmt->bind_param("i", $freelancerId);
$stmt->execute();
$completed = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// 5. Get recommended projects
$stmt = $conn->prepare(
    "SELECT
        p.id,
        p.title,
        p.category,
        p.budget,
        p.deadline
     FROM projects p
     WHERE p.status = 'open'
     AND p.client_id != ?
     AND NOT EXISTS (
         SELECT 1 FROM bids b
         WHERE b.project_id = p.id
         AND b.freelancer_id = ?
     )
     ORDER BY p.created_at DESC
     LIMIT 5"
);
$stmt->bind_param("ii", $freelancerId, $freelancerId);
$stmt->execute();
$recommendedProjects = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Freelancer Dashboard - WorkBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>

<body class="dashboard-page freelancer-dashboard">

<div class="dashboard-layout">

    <!-- SIDEBAR -->
    <?php include __DIR__ . "/sidebar.php"; ?>

    <!-- MAIN CONTENT -->
    <main class="dashboard-main">

        <!-- HEADER -->
        <header class="dashboard-header">

            <div>
                <h2>Freelancer Dashboard</h2>
                <p>Find projects, submit bids and track your work.</p>
            </div>

            <div class="dashboard-user">

                <span>🔔</span>

                <div class="user-profile">

                    <span class="user-avatar">
                        <?= strtoupper(substr($freelancerName, 0, 1)) ?>
                    </span>

                    <div>
                        <strong>
                            <?= htmlspecialchars($freelancerName) ?>
                        </strong>
                        <small>Freelancer</small>
                    </div>

                </div>

            </div>

        </header>

        <!-- REAL SUMMARY CARDS -->
        <section class="dashboard-stats">

            <div class="dashboard-card">
                <div class="card-icon blue-icon">▣</div>
                <div>
                    <h2><?= $availableProjects ?></h2>
                    <span>Available Projects</span>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-icon purple-icon">▤</div>
                <div>
                    <h2><?= $myBids ?></h2>
                    <span>My Bids</span>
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

        <!-- RECOMMENDED PROJECTS -->
        <section class="recommended-projects">

            <div class="projects-heading">
                <h3>Recommended Projects</h3>
                <a href="explore-projects.php">View All</a>
            </div>

            <div class="freelancer-project-list">

                <?php if ($recommendedProjects->num_rows > 0): ?>

                    <?php while ($project = $recommendedProjects->fetch_assoc()): ?>

                        <div class="freelancer-project-row">

                            <div class="freelancer-project-content">

                                <h4>
                                    <?= htmlspecialchars($project["title"]) ?>
                                </h4>

                                <div class="freelancer-project-info">

                                    <span>
                                        <?= htmlspecialchars($project["category"]) ?>
                                    </span>

                                    <span>
                                        Budget: ₹<?= number_format((float)$project["budget"], 2) ?>
                                    </span>

                                    <span>
                                        Deadline: <?= htmlspecialchars($project["deadline"]) ?>
                                    </span>

                                </div>

                            </div>

                            <a
                                href="../project-details.php?id=<?= (int)$project["id"] ?>"
                                class="freelancer-project-button"
                            >
                                View Project
                            </a>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p>No new projects are available right now.</p>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>

</body>
</html>
