
<?php
require_once __DIR__ . "/../auth/freelancer-auth.php";
require_once __DIR__ . "/../config/db.php";

$freelancerId = (int) $_SESSION["user_id"];

// Get bid statistics
$statsStmt = $conn->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'pending') AS pending,
        SUM(status = 'accepted') AS accepted,
        SUM(status = 'rejected') AS rejected
     FROM bids
     WHERE freelancer_id = ?"
);

$statsStmt->bind_param("i", $freelancerId);
$statsStmt->execute();

$stats = $statsStmt->get_result()->fetch_assoc();
$statsStmt->close();

// Get actual submitted bids
$bidsStmt = $conn->prepare(
    "SELECT
        b.id AS bid_id,
        b.project_id,
        b.bid_amount,
        b.delivery_time,
        b.status AS bid_status,
        b.created_at,
        p.title AS project_title,
        p.category AS project_category,
        p.status AS project_status
     FROM bids b
     INNER JOIN projects p ON b.project_id = p.id
     WHERE b.freelancer_id = ?
     ORDER BY b.created_at DESC"
);

$bidsStmt->bind_param("i", $freelancerId);
$bidsStmt->execute();
$bids = $bidsStmt->get_result();

$statusClasses = [
    "pending" => "pending",
    "accepted" => "accepted",
    "rejected" => "rejected"
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bids | WorkBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=12">
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <!-- SIDEBAR -->
    <?php include __DIR__ . "/sidebar.php"; ?>

    <!-- MAIN CONTENT -->
    <main class="dashboard-main">

        <div class="dashboard-header">
            <div>
                <h2>My Bids</h2>
                <p>Track the proposals you have submitted.</p>
            </div>
        </div>

        <section class="my-bids-container">

            <!-- DYNAMIC SUMMARY -->
            <div class="my-bids-summary">

                <div class="my-bid-stat">
                    <h3><?= (int)$stats["total"] ?></h3>
                    <p>Total Bids</p>
                </div>

                <div class="my-bid-stat">
                    <h3><?= (int)$stats["pending"] ?></h3>
                    <p>Pending</p>
                </div>

                <div class="my-bid-stat">
                    <h3><?= (int)$stats["accepted"] ?></h3>
                    <p>Accepted</p>
                </div>

                <div class="my-bid-stat">
                    <h3><?= (int)$stats["rejected"] ?></h3>
                    <p>Rejected</p>
                </div>

            </div>

            <!-- DYNAMIC BID LIST -->
            <div class="my-bids-card">

                <h3>Submitted Proposals</h3>

                <?php if ($bids->num_rows > 0): ?>

                    <?php while ($bid = $bids->fetch_assoc()): ?>

                        <?php
                        $status = $bid["bid_status"];
                        $statusClass = $statusClasses[$status] ?? "pending";
                        ?>

                        <div class="my-bid-row">

                            <div>

                                <h4>
                                    <?= htmlspecialchars($bid["project_title"]) ?>
                                </h4>

                                <p>
                                    <?= htmlspecialchars($bid["project_category"]) ?>
                                    · Your Bid:
                                    ₹<?= number_format((float)$bid["bid_amount"], 2) ?>
                                </p>

                                <p>
                                    Delivery:
                                    <?= htmlspecialchars($bid["delivery_time"]) ?>
                                </p>

                                <p>
                                    Submitted:
                                    <?= date("d M Y", strtotime($bid["created_at"])) ?>
                                </p>

                                <a href="../project-details.php?id=<?= (int)$bid["project_id"] ?>">
                                    View Project
                                </a>

                            </div>

                            <span class="bid-status <?= $statusClass ?>">
                                <?= htmlspecialchars(ucfirst($status)) ?>
                            </span>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="my-bid-row">
                        <div>
                            <h4>No bids submitted yet!</h4>
                            <p>
                                Explore available projects and submit your first proposal.
                            </p>
                            <a href="explore-projects.php">
                                Explore Projects
                            </a>
                        </div>
                    </div>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>

</body>
</html>
