
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

// Check client login
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "client"
) {
    header("Location: ../auth/login.php");
    exit();
}

$clientId = (int) $_SESSION["user_id"];

$success = "";
$error = "";

// Handle approval
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $projectId = filter_input(INPUT_POST, "project_id", FILTER_VALIDATE_INT);

    if (!$projectId || $projectId <= 0) {
        $error = "Invalid project selected.";

    } else {

        // Approve only this client's project with a pending request
        $stmt = $conn->prepare("
            UPDATE projects
            SET status = 'completed',
                completion_status = 'approved'
            WHERE id = ?
              AND client_id = ?
              AND status = 'in_progress'
              AND completion_status = 'requested'
        ");

        $stmt->bind_param("ii", $projectId, $clientId);

        if ($stmt->execute()) {

            if ($stmt->affected_rows === 1) {
                $success = "Project completion approved successfully!";
            } else {
                $error = "This request is no longer available for approval.";
            }

        } else {
            $error = "Unable to approve the project. Please try again.";
        }

        $stmt->close();
    }
}

// Get pending completion requests
$stmt = $conn->prepare("
    SELECT
        p.id,
        p.title,
        p.category,
        p.budget,
        p.completion_status,
        u.full_name AS freelancer_name,
        u.email AS freelancer_email
    FROM projects p
    INNER JOIN bids b ON b.project_id = p.id
    INNER JOIN users u ON u.id = b.freelancer_id
    WHERE p.client_id = ?
      AND b.status = 'accepted'
      AND p.status = 'in_progress'
      AND p.completion_status = 'requested'
    ORDER BY p.created_at DESC
");

$stmt->bind_param("i", $clientId);
$stmt->execute();

$result = $stmt->get_result();

$requests = [];

while ($row = $result->fetch_assoc()) {
    $requests[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Completion Requests | WorkBridge</title>

    <link rel="stylesheet" href="../assets/css/style.css?v=15">

    <style>
        .completion-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 18px;
            border: 1px solid #e5e7eb;
        }

        .completion-card h3 {
            margin-bottom: 12px;
            color: #102f5e;
        }

        .completion-card p {
            margin: 9px 0;
            color: #64748b;
        }

        .approve-button {
            background: #12376b;
            color: white;
            border: none;
            padding: 11px 20px;
            border-radius: 7px;
            cursor: pointer;
            font-weight: 600;
            margin-top: 12px;
        }

        .approve-button:hover {
            background: #1d4d8c;
        }

        .empty-message {
            background: white;
            padding: 25px;
            border-radius: 10px;
            color: #64748b;
        }

        .completion-message {
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 18px;
        }

        .success-message {
            background: #dcfce7;
            color: #166534;
        }

        .error-message {
            background: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <?php include __DIR__ . "/sidebar.php"; ?>

    <main class="dashboard-main">

        <header class="dashboard-header">
            <div>
                <h2>Completion Requests</h2>
                <p>Review completed work submitted by freelancers.</p>
            </div>
        </header>

        <section class="settings-container">

            <?php if ($success): ?>
                <div class="completion-message success-message">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="completion-message error-message">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <h3>Pending Approval (<?= count($requests) ?>)</h3>

            <?php if (count($requests) > 0): ?>

                <?php foreach ($requests as $request): ?>

                    <div class="completion-card">

                        <h3>
                            <?= htmlspecialchars($request["title"]) ?>
                        </h3>

                        <p>
                            Category:
                            <strong>
                                <?= htmlspecialchars($request["category"]) ?>
                            </strong>
                        </p>

                        <p>
                            Budget:
                            <strong>
                                ₹<?= number_format((float)$request["budget"], 2) ?>
                            </strong>
                        </p>

                        <p>
                            Freelancer:
                            <strong>
                                <?= htmlspecialchars($request["freelancer_name"]) ?>
                            </strong>
                        </p>

                        <p>
                            Freelancer Email:
                            <?= htmlspecialchars($request["freelancer_email"]) ?>
                        </p>

                        <p>
                            Status:
                            <strong>Waiting for your approval</strong>
                        </p>

                        <form method="POST"
                              onsubmit="return confirm('Are you sure you want to approve this project completion?');">

                            <input
                                type="hidden"
                                name="project_id"
                                value="<?= (int)$request["id"] ?>">

                            <button type="submit" class="approve-button">
                                Approve Completion
                            </button>

                        </form>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-message">
                    <h3>No Pending Completion Requests</h3>
                    <p>Completion requests from your freelancers will appear here.</p>
                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
