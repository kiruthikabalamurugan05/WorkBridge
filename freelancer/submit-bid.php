
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

// Check freelancer login
if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "freelancer"
) {
    header("Location: ../auth/login.php");
    exit();
}

$freelancerId = (int) $_SESSION["user_id"];

$projectId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$projectId || $projectId <= 0) {
    die("Invalid project ID.");
}

// Fetch project
$stmt = $conn->prepare(
    "SELECT p.*, u.full_name AS client_name
     FROM projects p
     JOIN users u ON p.client_id = u.id
     WHERE p.id = ?"
);

$stmt->bind_param("i", $projectId);
$stmt->execute();

$project = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$project) {
    die("Project not found.");
}

if ((int)$project["client_id"] === $freelancerId) {
    die("You cannot bid on your own project.");
}

if ($project["status"] !== "open") {
    die("This project is not accepting bids.");
}

// Check existing bid
$check = $conn->prepare(
    "SELECT id FROM bids WHERE project_id = ? AND freelancer_id = ?"
);
$check->bind_param("ii", $projectId, $freelancerId);
$check->execute();
$alreadyBid = $check->get_result()->num_rows > 0;
$check->close();

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$alreadyBid) {

    $amount = filter_input(INPUT_POST, "bid_amount", FILTER_VALIDATE_FLOAT);
    $delivery = trim($_POST["delivery_time"] ?? "");
    $proposal = trim($_POST["proposal"] ?? "");
    $experience = trim($_POST["experience"] ?? "");

    if (!$amount || $amount <= 0 || $delivery === "" || $proposal === "") {
        $message = "Please enter all required details correctly.";
        $messageType = "error";
    } else {

        $insert = $conn->prepare(
            "INSERT INTO bids
            (project_id, freelancer_id, bid_amount, delivery_time, proposal, experience)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        $insert->bind_param(
            "iidsss",
            $projectId,
            $freelancerId,
            $amount,
            $delivery,
            $proposal,
            $experience
        );

        if ($insert->execute()) {
            $insert->close();

            header("Location: ../project-details.php?id=" . $projectId . "&bid=success");
            exit();
        } else {
            $message = "Unable to submit your bid. Please try again.";
            $messageType = "error";
            $insert->close();
        }
    }
}

$skills = array_filter(
    array_map("trim", explode(",", $project["required_skills"] ?? ""))
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit a Bid | WorkBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <?php include __DIR__ . "/sidebar.php"; ?>

    <main class="dashboard-main">

        <a href="../project-details.php?id=<?= (int)$projectId ?>"
           class="back-project-link">
            ← Back to Project
        </a>

        <header class="dashboard-header">
            <div>
                <h2>Submit Your Bid</h2>
                <p>Send your proposal to the client.</p>
            </div>
        </header>

        <?php if ($message !== ""): ?>
            <p class="register-message <?= htmlspecialchars($messageType) ?>">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <?php if ($alreadyBid): ?>

            <section class="bid-form-card">
                <h3>Bid Already Submitted</h3>
                <p>You have already submitted a proposal for this project.</p>
                <a href="my-bids.php">View My Bids</a>
            </section>

        <?php else: ?>

        <div class="bid-page-layout">

            <section class="bid-form-card">

                <h3>Your Proposal</h3>

                <p class="bid-project-name">
                    Project: <?= htmlspecialchars($project["title"]) ?>
                </p>

                <form method="POST"
                      action="submit-bid.php?id=<?= (int)$projectId ?>">

                    <div class="bid-form-row">

                        <div class="bid-form-group">
                            <label>Your Bid Amount (₹)</label>
                            <input type="number"
                                   name="bid_amount"
                                   placeholder="Enter your proposed amount"
                                   min="1"
                                   step="0.01"
                                   required>
                        </div>

                        <div class="bid-form-group">
                            <label>Delivery Time</label>
                            <select name="delivery_time" required>
                                <option value="">Select delivery time</option>
                                <option value="3 Days">3 Days</option>
                                <option value="5 Days">5 Days</option>
                                <option value="7 Days">7 Days</option>
                                <option value="10 Days">10 Days</option>
                                <option value="15 Days">15 Days</option>
                            </select>
                        </div>

                    </div>

                    <div class="bid-form-group">
                        <label>Proposal / Cover Letter</label>
                        <textarea name="proposal"
                                  rows="7"
                                  placeholder="Explain how you will complete this project..."
                                  required></textarea>
                    </div>

                    <div class="bid-form-group">
                        <label>Relevant Experience (Optional)</label>
                        <textarea name="experience"
                                  rows="3"
                                  placeholder="Describe your relevant experience..."></textarea>
                    </div>

                    <button type="submit" class="submit-bid-button">
                        Submit Bid
                    </button>

                </form>

            </section>

            <aside class="bid-summary-card">

                <h3>Project Summary</h3>

                <h4><?= htmlspecialchars($project["title"]) ?></h4>

                <div class="summary-item">
                    <span>Category</span>
                    <strong><?= htmlspecialchars($project["category"]) ?></strong>
                </div>

                <div class="summary-item">
                    <span>Client Budget</span>
                    <strong>₹<?= number_format((float)$project["budget"], 2) ?></strong>
                </div>

                <div class="summary-item">
                    <span>Deadline</span>
                    <strong><?= htmlspecialchars($project["deadline"]) ?></strong>
                </div>

                <div class="summary-item">
                    <span>Client</span>
                    <strong><?= htmlspecialchars($project["client_name"]) ?></strong>
                </div>

                <div class="bid-note">
                    Make sure your bid amount and delivery time are realistic.
                </div>

            </aside>

        </div>

        <?php endif; ?>

    </main>
</div>

</body>
</html>
