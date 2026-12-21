
<?php
require_once __DIR__ . "/../auth/client-auth.php";
require_once __DIR__ . "/../config/db.php";

$clientId = (int) $_SESSION["user_id"];
$message = "";
$messageType = "success";

// Handle review submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $projectId = (int) ($_POST["project_id"] ?? 0);
    $rating = (int) ($_POST["rating"] ?? 0);
    $reviewText = trim($_POST["review"] ?? "");

    if ($projectId <= 0 || $rating < 1 || $rating > 5 || $reviewText === "") {

        $message = "Please provide a valid rating and review.";
        $messageType = "error";

    } else {

        // Verify project belongs to this client and is completed
        $stmt = $conn->prepare("
            SELECT p.id, b.freelancer_id
            FROM projects p
            INNER JOIN bids b ON b.project_id = p.id
            WHERE p.id = ?
              AND p.client_id = ?
              AND p.status = 'completed'
              AND p.completion_status = 'approved'
              AND b.status = 'accepted'
            LIMIT 1
        ");

        $stmt->bind_param("ii", $projectId, $clientId);
        $stmt->execute();
        $project = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$project) {

            $message = "Project not found or not eligible for review.";
            $messageType = "error";

        } else {

            // Insert review
            $stmt = $conn->prepare("
                INSERT INTO reviews
                (project_id, client_id, freelancer_id, rating, review)
                VALUES (?, ?, ?, ?, ?)
            ");

            $freelancerId = (int) $project["freelancer_id"];

            $stmt->bind_param(
                "iiiis",
                $projectId,
                $clientId,
                $freelancerId,
                $rating,
                $reviewText
            );

            if ($stmt->execute()) {

                $message = "Review submitted successfully! Thank you.";
                
            } elseif ($stmt->errno === 1062) {

                $message = "You have already reviewed this project.";
                $messageType = "error";

            } else {

                $message = "Unable to submit review. Please try again.";
                $messageType = "error";
            }

            $stmt->close();
        }
    }
}

// Get completed projects that have not been reviewed
$stmt = $conn->prepare("
    SELECT
        p.id,
        p.title,
        u.full_name AS freelancer_name
    FROM projects p
    INNER JOIN bids b ON b.project_id = p.id
    INNER JOIN users u ON u.id = b.freelancer_id
    LEFT JOIN reviews r ON r.project_id = p.id
    WHERE p.client_id = ?
      AND p.status = 'completed'
      AND p.completion_status = 'approved'
      AND b.status = 'accepted'
      AND r.id IS NULL
    ORDER BY p.created_at DESC
");

$stmt->bind_param("i", $clientId);
$stmt->execute();
$projects = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Give Reviews | WorkBridge</title>

    <link rel="stylesheet" href="../assets/css/style.css?v=15">

    <style>
        .review-container {
            background: white;
            padding: 25px;
            border-radius: 12px;
            max-width: 650px;
            border: 1px solid #e5e7eb;
        }

        .review-container h3 {
            color: #102f5e;
            margin-bottom: 12px;
        }

        .review-field {
            margin-top: 18px;
        }

        .review-field label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .review-field select,
        .review-field textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 7px;
            font-size: 15px;
        }

        .review-field textarea {
            min-height: 120px;
            resize: vertical;
        }

        .review-submit {
            margin-top: 20px;
            padding: 12px 22px;
            border: none;
            border-radius: 7px;
            background: #12376b;
            color: white;
            font-weight: 600;
            cursor: pointer;
        }

        .review-submit:hover {
            background: #1d4d8c;
        }

        .review-message {
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 18px;
        }

        .review-success {
            background: #dcfce7;
            color: #166534;
        }

        .review-error {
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
                <h2>Give a Review</h2>
                <p>Share your experience with the freelancer.</p>
            </div>
        </header>

        <section class="settings-container">

            <?php if ($message !== ""): ?>
                <div class="review-message <?= $messageType === "success" ? "review-success" : "review-error" ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <div class="review-container">

                <h3>Review Completed Projects</h3>

                <?php if ($projects->num_rows > 0): ?>

                    <form method="POST">

                        <div class="review-field">
                            <label>Select Project</label>

                            <select name="project_id" required>
                                <option value="">Choose a project</option>

                                <?php while ($project = $projects->fetch_assoc()): ?>

                                    <option value="<?= (int)$project["id"] ?>">
                                        <?= htmlspecialchars($project["title"]) ?>
                                        — <?= htmlspecialchars($project["freelancer_name"]) ?>
                                    </option>

                                <?php endwhile; ?>

                            </select>
                        </div>

                        <div class="review-field">
                            <label>Rating</label>

                            <select name="rating" required>
                                <option value="">Select rating</option>
                                <option value="5">★★★★★ - Excellent</option>
                                <option value="4">★★★★☆ - Very Good</option>
                                <option value="3">★★★☆☆ - Good</option>
                                <option value="2">★★☆☆☆ - Fair</option>
                                <option value="1">★☆☆☆☆ - Poor</option>
                            </select>
                        </div>

                        <div class="review-field">
                            <label>Write Your Review</label>

                            <textarea
                                name="review"
                                placeholder="Share your experience with this freelancer..."
                                required></textarea>
                        </div>

                        <button type="submit" class="review-submit">
                            Submit Review
                        </button>

                    </form>

                <?php else: ?>

                    <p>No completed projects are waiting for a review.</p>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>

</body>
</html>
