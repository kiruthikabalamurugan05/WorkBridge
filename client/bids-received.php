
<?php
require_once __DIR__ . "/../auth/client-auth.php";
require_once __DIR__ . "/../config/db.php";
$clientId = (int) $_SESSION["user_id"];
$message = "";
$messageType = "success";

// Handle Accept / Reject actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $bidId = (int) ($_POST["bid_id"] ?? 0);
    $action = $_POST["action"] ?? "";

    if ($bidId > 0 && $action === "accept") {

        $conn->begin_transaction();

        try {

            // Lock the project row
            $stmt = $conn->prepare(
                "SELECT p.id, p.status, b.freelancer_id
 FROM bids b
 INNER JOIN projects p ON b.project_id = p.id
 WHERE b.id = ? AND p.client_id = ?
 FOR UPDATE"
            );

            $stmt->bind_param("ii", $bidId, $clientId);
            $stmt->execute();
            $project = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$project || $project["status"] !== "open") {
                throw new Exception(
                    "This project is no longer available for acceptance."
                );
            }

            // Check bid status
            $stmt = $conn->prepare(
                "SELECT status FROM bids
                 WHERE id = ? AND project_id = ?"
            );

            $stmt->bind_param("ii", $bidId, $project["id"]);
            $stmt->execute();
            $bid = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$bid || $bid["status"] !== "pending") {
                throw new Exception("This bid is no longer pending.");
            }

            // Accept selected bid
            $stmt = $conn->prepare(
                "UPDATE bids SET status = 'accepted'
                 WHERE id = ? AND status = 'pending'"
            );

            $stmt->bind_param("i", $bidId);
            $stmt->execute();

            if ($stmt->affected_rows !== 1) {
                throw new Exception("Unable to accept this bid.");
            }

            $stmt->close();

            // Reject other pending bids
            $stmt = $conn->prepare(
                "UPDATE bids
                 SET status = 'rejected'
                 WHERE project_id = ?
                 AND id != ?
                 AND status = 'pending'"
            );

            $stmt->bind_param("ii", $project["id"], $bidId);
            $stmt->execute();
            $stmt->close();

            // Update project status
            $stmt = $conn->prepare(
                "UPDATE projects SET status = 'in_progress'
                 WHERE id = ? AND status = 'open'"
            );

            $stmt->bind_param("i", $project["id"]);
            $stmt->execute();

            if ($stmt->affected_rows !== 1) {
                throw new Exception("Unable to update project status.");
            }

            $stmt->close();

            // Create a private conversation for this project
$stmt = $conn->prepare(
    "INSERT INTO conversations (project_id, client_id, freelancer_id)
     VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE
     client_id = VALUES(client_id),
     freelancer_id = VALUES(freelancer_id)"
);

$stmt->bind_param(
    "iii",
    $project["id"],
    $clientId,
    $project["freelancer_id"]
);

if (!$stmt->execute()) {
    throw new Exception("Unable to create project conversation.");
}

$stmt->close();

            $conn->commit();

            header("Location: bids-received.php?message=accepted");
            exit();

        } catch (Throwable $e) {

            $conn->rollback();

            $message = $e->getMessage();
            $messageType = "error";
        }

    } elseif ($bidId > 0 && $action === "reject") {

        $stmt = $conn->prepare(
            "UPDATE bids b
             INNER JOIN projects p ON b.project_id = p.id
             SET b.status = 'rejected'
             WHERE b.id = ?
             AND p.client_id = ?
             AND b.status = 'pending'
             AND p.status = 'open'"
        );

        $stmt->bind_param("ii", $bidId, $clientId);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            $message = "Bid rejected successfully.";
        } else {
            $message = "Unable to reject this bid. It may no longer be pending.";
            $messageType = "error";
        }

        $stmt->close();

        header(
            "Location: bids-received.php?message=" .
            ($messageType === "success" ? "rejected" : "error")
        );
        exit();
    }
}
// Display action messages
if (isset($_GET["message"])) {

    if ($_GET["message"] === "accepted") {
        $message = "Bid accepted successfully! The project is now in progress.";

    } elseif ($_GET["message"] === "rejected") {
        $message = "Bid rejected successfully.";

    } elseif ($_GET["message"] === "error") {
        $message = "Unable to update the bid. Please try again.";
        $messageType = "error";
    }
}
// Get all bids received for this client's projects
$stmt = $conn->prepare(
    "SELECT
        b.id AS bid_id,
        b.freelancer_id,

        b.bid_amount,
        b.delivery_time,
        b.proposal,
        b.experience,
        b.status AS bid_status,
        b.created_at AS bid_date,
        p.id AS project_id,
        p.title AS project_title,
        p.status AS project_status,
        u.full_name AS freelancer_name,
        u.email AS freelancer_email,
        u.professional_title
     FROM bids b
     INNER JOIN projects p ON b.project_id = p.id
     INNER JOIN users u ON b.freelancer_id = u.id
     WHERE p.client_id = ?
     ORDER BY b.created_at DESC"
);

$stmt->bind_param("i", $clientId);
$stmt->execute();

$bids = $stmt->get_result();
$totalBids = $bids->num_rows;

$clientName = $_SESSION["full_name"] ?? "Client";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Bids Received - WorkBridge</title>

    <link rel="stylesheet" href="../assets/css/style.css?v=15">
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <!-- SHARED CLIENT SIDEBAR -->
    <?php include __DIR__ . "/sidebar.php"; ?>

    <!-- MAIN CONTENT -->
    <main class="dashboard-main">

        <header class="dashboard-header">

            <div>
                <h2>Bids Received</h2>
                <p>Review freelancer proposals and choose the right talent.</p>
            </div>

            <div class="dashboard-user">
                <span>🔔</span>
                <span>👤 <?= htmlspecialchars($clientName) ?></span>
            </div>

        </header>

        <?php if ($message !== ""): ?>

            <p class="register-message <?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </p>

        <?php endif; ?>

        <section class="bids-container">

            <div class="projects-heading">

                <h3>Freelancer Proposals</h3>

                <span><?= $totalBids ?> Bids Received</span>

            </div>

            <?php if ($totalBids > 0): ?>

                <?php while ($bid = $bids->fetch_assoc()): ?>

                    <?php
                    $initial = strtoupper(
                        substr($bid["freelancer_name"], 0, 1)
                    );

                    $bidStatus = $bid["bid_status"];

                    $statusClasses = [
                        "pending" => "pending-status",
                        "accepted" => "active-status",
                        "rejected" => "blocked-status"
                    ];

                    $statusClass =
                        $statusClasses[$bidStatus] ?? "pending-status";
                    ?>

                    <div class="received-bid-card">

                        <div class="bid-freelancer-info">

                            <div class="bid-avatar">
                                <?= htmlspecialchars($initial) ?>
                            </div>

                            <div>

                                <h4>
                                    <?= htmlspecialchars($bid["freelancer_name"]) ?>
                                </h4>

                                <a href="../freelancer/public-profile.php?id=<?= (int)$bid["freelancer_id"] ?>">
    View Freelancer Profile
</a>

                                <p>
                                    <?= htmlspecialchars(
                                        $bid["professional_title"] ?: "Freelancer"
                                    ) ?>
                                </p>

                                <small>
                                    <?= htmlspecialchars($bid["freelancer_email"]) ?>
                                </small>

                            </div>

                        </div>

                        <div class="received-bid-project">

                            <span>Project</span>

                            <strong>
                                <?= htmlspecialchars($bid["project_title"]) ?>
                            </strong>

                        </div>

                        <div class="received-bid-amount">

                            <span>Bid Amount</span>

                            <strong>
                                ₹<?= number_format(
                                    (float)$bid["bid_amount"],
                                    2
                                ) ?>
                            </strong>

                        </div>

                        <div class="received-bid-time">

                            <span>Delivery Time</span>

                            <strong>
                                <?= htmlspecialchars($bid["delivery_time"]) ?>
                            </strong>

                        </div>

                        <div style="margin-top: 15px;">

                            <strong>Proposal</strong>

                            <p>
                                <?= nl2br(htmlspecialchars($bid["proposal"])) ?>
                            </p>

                        </div>

                        <?php if (!empty($bid["experience"])): ?>

                            <div style="margin-top: 10px;">

                                <strong>Experience</strong>

                                <p>
                                    <?= nl2br(htmlspecialchars($bid["experience"])) ?>
                                </p>

                            </div>

                        <?php endif; ?>

                        <div style="margin-top: 12px;">

                            <span class="admin-status <?= $statusClass ?>">
                                <?= htmlspecialchars(ucfirst($bidStatus)) ?>
                            </span>

                        </div>

                        <div class="received-bid-actions">

                            <?php if (
                                $bidStatus === "pending" &&
                                $bid["project_status"] === "open"
                            ): ?>

                                <form method="POST"
                                      onsubmit="return confirm('Accept this freelancer bid?');">

                                    <input
                                        type="hidden"
                                        name="bid_id"
                                        value="<?= (int)$bid["bid_id"] ?>">

                                    <button
                                        type="submit"
                                        name="action"
                                        value="accept"
                                        class="accept-bid">

                                        Accept

                                    </button>

                                </form>

                                <form method="POST"
                                      onsubmit="return confirm('Reject this freelancer bid?');">

                                    <input
                                        type="hidden"
                                        name="bid_id"
                                        value="<?= (int)$bid["bid_id"] ?>">

                                    <button
                                        type="submit"
                                        name="action"
                                        value="reject"
                                        class="user-action-btn">

                                        Reject

                                    </button>

                                </form>

                            <?php else: ?>

                                <span>

                                    <?php if ($bidStatus === "accepted"): ?>

                                        Freelancer Selected

                                    <?php elseif ($bidStatus === "rejected"): ?>

                                        Bid Rejected

                                    <?php else: ?>

                                        Project No Longer Available

                                    <?php endif; ?>

                                </span>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="received-bid-card">

                    <h3>No bids received yet.</h3>

                    <p>
                        When freelancers submit proposals for your projects,
                        they will appear here.
                    </p>

                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
