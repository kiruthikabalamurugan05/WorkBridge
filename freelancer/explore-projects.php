
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

// Only logged-in Freelancers can explore projects
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "freelancer") {
    header("Location: ../auth/login.php");
    exit();
}

// Fetch all open projects and their bid counts
$sql = "
    SELECT
        p.id,
        p.title,
        p.category,
        p.description,
        p.budget,
        p.deadline,
        p.required_skills,
        p.created_at,
        u.full_name AS client_name,
        COUNT(b.id) AS total_bids
    FROM projects p
    JOIN users u ON p.client_id = u.id
    LEFT JOIN bids b ON p.id = b.project_id
    WHERE p.status = 'open'
    GROUP BY
        p.id, p.title, p.category, p.description,
        p.budget, p.deadline, p.required_skills,
        p.created_at, u.full_name
    ORDER BY p.created_at DESC
";

$result = $conn->query($sql);
$totalProjects = $result->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explore Projects - WorkBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=7">
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <!-- SIDEBAR -->
    <!-- SHARED FREELANCER SIDEBAR -->
<?php include __DIR__ . "/sidebar.php"; ?>

    <!-- MAIN CONTENT -->
    <main class="dashboard-main">

        <header class="dashboard-header">

            <div>
                <h2>Explore Projects</h2>
                <p>Find and bid on projects that match your skills.</p>
            </div>

            <div class="dashboard-user">
                <span>🔔</span>

                <div class="user-profile">
                    <span class="user-avatar">
                        <?= htmlspecialchars(strtoupper(substr($_SESSION["full_name"], 0, 1))) ?>
                    </span>

                    <div>
                        <strong>
                            <?= htmlspecialchars($_SESSION["full_name"]) ?>
                        </strong>
                        <small>Freelancer</small>
                    </div>
                </div>
            </div>

        </header>

        <!-- SEARCH AND FILTER -->
        <section class="project-search">

            <input
                type="text"
                id="projectSearch"
                placeholder="Search projects..."
            >

            <select id="categoryFilter">
                <option value="all">All Categories</option>
                <option value="web development">Web Development</option>
                <option value="app development">App Development</option>
                <option value="graphic design">Graphic Design</option>
                <option value="ui/ux design">UI/UX Design</option>
                <option value="content writing">Content Writing</option>
                <option value="video editing">Video Editing</option>
                <option value="digital marketing">Digital Marketing</option>
                <option value="other">Other</option>
            </select>

        </section>

        <!-- PROJECT LIST -->
        <section class="explore-project-list">

            <div class="projects-heading">
                <h3>Available Projects</h3>

                <span id="projectCount">
                    <?= $totalProjects ?> Projects Found
                </span>
            </div>

            <?php if ($totalProjects > 0): ?>

                <?php while ($project = $result->fetch_assoc()): ?>

                    <div class="explore-project-card"
                         data-category="<?= htmlspecialchars(strtolower($project["category"])) ?>">

                        <h3>
                            <?= htmlspecialchars($project["title"]) ?>
                        </h3>

                        <span class="project-category">
                            <?= htmlspecialchars($project["category"]) ?>
                        </span>

                        <p>
                            <?= nl2br(htmlspecialchars($project["description"])) ?>
                        </p>

                        <div class="explore-project-meta">

                            <span>
                                Budget: ₹<?= number_format((float)$project["budget"], 2) ?>
                            </span>

                            <span>
                                Deadline: <?= htmlspecialchars($project["deadline"]) ?>
                            </span>

                            <span>
                                <?= (int)$project["total_bids"] ?> Bids
                            </span>

                        </div>

                        <p class="project-client-name">
                            Posted by: <?= htmlspecialchars($project["client_name"]) ?>
                        </p>

                        <a href="../project-details.php?id=<?= (int)$project["id"] ?>"
                           class="view-project-btn">
                            View Details
                        </a>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="no-projects-message">
                    No projects are currently available.
                    Please check again later.
                </p>

            <?php endif; ?>

            <p id="noProjects" hidden>
                No matching projects found.
            </p>

        </section>

    </main>

</div>

<script src="../assets/js/script.js"></script>

</body>
</html>
