
<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
require_once __DIR__ . "/config/db.php";

// Check login and account role
if (
    !isset($_SESSION["user_id"], $_SESSION["role"]) ||
    !in_array($_SESSION["role"], ["client", "freelancer"], true)
) {
    header("Location: /workbridge/auth/login.php");
    exit();
}

$userId = (int) $_SESSION["user_id"];
$role = $_SESSION["role"];
$userName = $_SESSION["full_name"] ?? "User";

// Get project ID
$projectId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$projectId || $projectId <= 0) {
    http_response_code(400);
    die("Invalid project ID.");
}

// Fetch project, client and bid count
$stmt = $conn->prepare(
    "SELECT
        p.id,
        p.client_id,
        p.title,
        p.category,
        p.description,
        p.budget,
        p.deadline,
        p.required_skills,
        p.status,
        p.created_at,
        u.full_name AS client_name,
        u.created_at AS client_joined,
        COUNT(b.id) AS total_bids
     FROM projects p
     INNER JOIN users u ON p.client_id = u.id
     LEFT JOIN bids b ON p.id = b.project_id
     WHERE p.id = ?
     GROUP BY
        p.id, p.client_id, p.title, p.category,
        p.description, p.budget, p.deadline,
        p.required_skills, p.status, p.created_at,
        u.full_name, u.created_at"
);

$stmt->bind_param("i", $projectId);
$stmt->execute();

$project = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Check project exists
if (!$project) {
    http_response_code(404);
    die("Project not found.");
}

// Check whether logged-in client owns this project
$isOwnProject = (
    $role === "client" &&
    (int)$project["client_id"] === $userId
);

// Check whether freelancer already submitted a bid
$alreadyBid = false;

if ($role === "freelancer") {

    $bidStmt = $conn->prepare(
        "SELECT id FROM bids
         WHERE project_id = ? AND freelancer_id = ?"
    );

    $bidStmt->bind_param("ii", $projectId, $userId);
    $bidStmt->execute();

    $alreadyBid = $bidStmt->get_result()->num_rows > 0;

    $bidStmt->close();
}

// Project status labels
$statusLabels = [
    "open" => "Open",
    "in_progress" => "In Progress",
    "completed" => "Completed",
    "closed" => "Closed"
];

$statusClasses = [
    "open" => "project-open-status",
    "in_progress" => "progress",
    "completed" => "completed",
    "closed" => "blocked-status"
];

$status = $project["status"];
$statusLabel = $statusLabels[$status] ?? ucfirst($status);
$statusClass = $statusClasses[$status] ?? "";

// Required skills
$skills = array_filter(
    array_map(
        "trim",
        explode(",", $project["required_skills"] ?? "")
    )
);

// Client initial
$clientInitial = strtoupper(
    substr($project["client_name"], 0, 1)
);

// Back navigation according to role
$backLink = $role === "client"
    ? "shared/my-projects.php"
    : "freelancer/explore-projects.php";

$backText = $role === "client"
    ? "← Back to My Projects"
    : "← Back to Projects";

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($project["title"]) ?> | WorkBridge
    </title>

    <link rel="stylesheet" href="assets/css/style.css?v=13">
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="dashboard-logo">
            <span>W</span> WorkBridge
        </div>

        <nav class="sidebar-menu">

            <?php if ($role === "client"): ?>

                <a href="client/dashboard.php">⌂ Dashboard</a>

                <a href="client/post-project.php">＋ Post a Project</a>

                <a href="shared/my-projects.php" class="active">
                    ▣ My Projects
                </a>

                <a href="client/bids-received.php">
                    ♧ Bids Received
                </a>

            <?php else: ?>

                <a href="freelancer/dashboard.php">⌂ Dashboard</a>

                <a href="freelancer/explore-projects.php" class="active">
                    ⌕ Explore Projects
                </a>

                <a href="freelancer/my-bids.php">▤ My Bids</a>

                <a href="shared/my-projects.php">▣ My Projects</a>

            <?php endif; ?>

            <a href="shared/profile.php">♙ Profile</a>

            <a href="shared/settings.php">⚙ Settings</a>

            <a href="auth/logout.php">↪ Logout</a>

        </nav>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="dashboard-main">

        <a href="<?= htmlspecialchars($backLink) ?>"
           class="back-project-link">
            <?= htmlspecialchars($backText) ?>
        </a>

        <!-- PROJECT HEADER -->
        <header class="dashboard-header project-detail-header">

            <div>

                <h2>
                    <?= htmlspecialchars($project["title"]) ?>
                </h2>

                <p>
                    Posted in
                    <?= htmlspecialchars($project["category"]) ?>
                </p>

            </div>

            <span class="<?= htmlspecialchars($statusClass) ?>">
                <?= htmlspecialchars($statusLabel) ?>
            </span>

        </header>

        <div class="project-detail-layout">

            <!-- PROJECT INFORMATION -->
            <section class="project-detail-content">

                <div class="detail-section">

                    <h3>Project Description</h3>

                    <p>
                        <?= nl2br(
                            htmlspecialchars($project["description"])
                        ) ?>
                    </p>

                </div>

                <div class="detail-section">

                    <h3>Required Skills</h3>

                    <div class="skill-list">

                        <?php if (!empty($skills)): ?>

                            <?php foreach ($skills as $skill): ?>

                                <span>
                                    <?= htmlspecialchars($skill) ?>
                                </span>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <p>No specific skills listed.</p>

                        <?php endif; ?>

                    </div>

                </div>

            </section>

            <!-- PROJECT SUMMARY -->
            <aside class="project-detail-sidebar">

                <div class="detail-section">

                    <h3>Project Summary</h3>

                    <div class="summary-item">
                        <span>Budget</span>

                        <strong>
                            ₹<?= number_format(
                                (float)$project["budget"],
                                2
                            ) ?>
                        </strong>
                    </div>

                    <div class="summary-item">
                        <span>Deadline</span>

                        <strong>
                            <?= htmlspecialchars($project["deadline"]) ?>
                        </strong>
                    </div>

                    <div class="summary-item">
                        <span>Total Bids</span>

                        <strong>
                            <?= (int)$project["total_bids"] ?>
                        </strong>
                    </div>

                    <div class="summary-item">
                        <span>Status</span>

                        <strong>
                            <?= htmlspecialchars($statusLabel) ?>
                        </strong>
                    </div>

                    <!-- BID BUTTON FOR FREELANCER -->
                    <?php if ($role === "freelancer"): ?>

                        <?php if ($alreadyBid): ?>

                            <p>
                                You have already submitted a bid for this project.
                            </p>

                            <a href="freelancer/my-bids.php">
                                View My Bids
                            </a>

                        <?php elseif ($status === "open"): ?>

                            <a
                                href="freelancer/submit-bid.php?id=<?= (int)$project["id"] ?>"
                                class="detail-bid-button"
                            >
                                Submit a Bid
                            </a>

                        <?php else: ?>

                            <p>
                                This project is not accepting new bids.
                            </p>

                        <?php endif; ?>

                    <!-- CLIENT MESSAGE -->
                    <?php elseif ($role === "client" && $isOwnProject): ?>

                        <p>
                            This is your project. You can review freelancer
                            proposals from Bids Received.
                        </p>

                        <a href="client/bids-received.php">
                            View Received Bids
                        </a>

                    <?php else: ?>

                        <p>
                            Only freelancers can submit bids on this project.
                        </p>

                    <?php endif; ?>

                </div>

                <!-- CLIENT INFORMATION -->
                <div class="detail-section client-information">

                    <h3>About the Client</h3>

                    <div class="client-profile">

                        <div class="client-avatar">
                            <?= htmlspecialchars($clientInitial) ?>
                        </div>

                        <div>

                            <strong>
                                <?= htmlspecialchars($project["client_name"]) ?>
                            </strong>

                            <p>Client</p>

                        </div>

                    </div>

                    <p>
                        Member since
                        <?= date(
                            "F Y",
                            strtotime($project["client_joined"])
                        ) ?>
                    </p>

                </div>

            </aside>

        </div>

    </main>

</div>

</body>
</html>
