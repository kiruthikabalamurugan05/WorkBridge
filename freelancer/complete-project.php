
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

// Check freelancer login
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "freelancer"
) {
    header("Location: ../auth/login.php");
    exit();
}

$freelancerId = (int) $_SESSION["user_id"];
$projectId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$projectId || $projectId <= 0) {
    die("Invalid project ID.");
}

$message = "";
$error = "";

// Check whether this freelancer has an accepted bid
$stmt = $conn->prepare("
    SELECT p.id, p.title, p.status, p.completion_status
    FROM projects p
    INNER JOIN bids b ON b.project_id = p.id
    WHERE p.id = ?
      AND b.freelancer_id = ?
      AND b.status = 'accepted'
    LIMIT 1
");

$stmt->bind_param("ii", $projectId, $freelancerId);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$project) {
    die("You do not have an accepted bid for this project.");
}

// Handle completion request
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if ($project["status"] !== "in_progress") {
        $error = "This project is not currently in progress.";

    } elseif ($project["completion_status"] === "approved") {
        $error = "This project has already been approved as completed.";

    } elseif ($project["completion_status"] === "requested") {
        $error = "You have already requested project completion.";

    } else {

        $update = $conn->prepare("
            UPDATE projects
            SET completion_status = 'requested'
            WHERE id = ?
              AND status = 'in_progress'
              AND completion_status = 'not_requested'
        ");

        $update->bind_param("i", $projectId);

        if ($update->execute() && $update->affected_rows === 1) {
            $message = "Completion request sent successfully!";
            $project["completion_status"] = "requested";
        } else {
            $error = "Unable to send your request. Please refresh and try again.";
        }

        $update->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Project | WorkBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=15">
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <?php include __DIR__ . "/sidebar.php"; ?>

    <main class="dashboard-main">

        <header class="dashboard-header">
            <div>
                <h2>Project Completion</h2>
                <p>Submit your completed work for client approval.</p>
            </div>
        </header>

        <section class="settings-container">
            <div class="settings-card">

                <h3>
                    <?= htmlspecialchars($project["title"]) ?>
                </h3>

                <?php if ($message): ?>
                    <p class="register-message success">
                        <?= htmlspecialchars($message) ?>
                    </p>
                <?php endif; ?>

                <?php if ($error): ?>
                    <p class="register-message error">
                        <?= htmlspecialchars($error) ?>
                    </p>
                <?php endif; ?>

                <p>
                    Project status:
                    <strong>
                        <?= htmlspecialchars(ucwords(str_replace("_", " ", $project["status"]))) ?>
                    </strong>
                </p>

                <p>
                    Completion status:
                    <strong>
                        <?= htmlspecialchars(ucwords(str_replace("_", " ", $project["completion_status"]))) ?>
                    </strong>
                </p>

                <?php if ($project["completion_status"] === "not_requested" && $project["status"] === "in_progress"): ?>

                    <p>
                        Have you finished the work? Submit a completion request
                        so your client can review it.
                    </p>

                    <form method="POST"
                          onsubmit="return confirm('Are you sure you want to submit this project for completion approval?');">

                        <button type="submit" class="settings-save-button">
                            Submit for Completion
                        </button>

                    </form>

                <?php elseif ($project["completion_status"] === "requested"): ?>

                    <p>Your completion request is waiting for client approval.</p>

                <?php elseif ($project["completion_status"] === "approved"): ?>

                    <p>This project has been approved as completed. Great work!</p>

                <?php else: ?>

                    <p>This project is not currently available for completion submission.</p>

                <?php endif; ?>

                <br>

                <a href="../shared/my-projects.php">
                    Back to My Projects
                </a>

            </div>
        </section>

    </main>

</div>

</body>
</html>
