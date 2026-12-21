
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

// Only logged-in clients can view public freelancer profiles
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "client"
) {
    header("Location: ../auth/login.php");
    exit();
}

$freelancerId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$freelancerId || $freelancerId <= 0) {
    die("Invalid freelancer profile.");
}

// Fetch freelancer details
$stmt = $conn->prepare("
    SELECT
        id,
        full_name,
        email,
        phone,
        professional_title,
        about_me,
        skills,
        created_at
    FROM users
    WHERE id = ?
      AND role = 'freelancer'
      AND status = 'active'
");

$stmt->bind_param("i", $freelancerId);
$stmt->execute();

$freelancer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$freelancer) {
    die("Freelancer profile not found.");
}

// Calculate average rating
$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_reviews,
        COALESCE(AVG(rating), 0) AS average_rating
    FROM reviews
    WHERE freelancer_id = ?
");

$stmt->bind_param("i", $freelancerId);
$stmt->execute();

$ratingData = $stmt->get_result()->fetch_assoc();
$stmt->close();

$totalReviews = (int) $ratingData["total_reviews"];
$averageRating = (float) $ratingData["average_rating"];

// Fetch client reviews
$stmt = $conn->prepare("
    SELECT
        r.rating,
        r.review,
        r.created_at,
        u.full_name AS client_name,
        p.title AS project_title
    FROM reviews r
    INNER JOIN users u ON u.id = r.client_id
    INNER JOIN projects p ON p.id = r.project_id
    WHERE r.freelancer_id = ?
    ORDER BY r.created_at DESC
");

$stmt->bind_param("i", $freelancerId);
$stmt->execute();

$reviews = $stmt->get_result();

$initial = strtoupper(substr($freelancer["full_name"], 0, 1));
$roundedRating = (int) round($averageRating);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($freelancer["full_name"]) ?> | WorkBridge
    </title>

    <link rel="stylesheet" href="../assets/css/style.css?v=15">

    <style>
        .public-profile-container {
            max-width: 1000px;
        }

        .public-profile-card,
        .public-review-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            margin-bottom: 22px;
        }

        .public-profile-top {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
        }

        .public-avatar {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            background: #e8f0ff;
            color: #12376b;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 30px;
            font-weight: 700;
        }

        .public-profile-card h2 {
            color: #102f5e;
            margin-bottom: 5px;
        }

        .public-rating {
            color: #e5a000;
            font-size: 21px;
            letter-spacing: 2px;
        }

        .public-rating-number {
            font-size: 28px;
            font-weight: 700;
            color: #102f5e;
        }

        .public-section-title {
            color: #102f5e;
            margin-bottom: 15px;
        }

        .public-info {
            color: #475569;
            line-height: 1.7;
            margin-bottom: 15px;
        }

        .public-review-card {
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            padding: 18px;
            border-radius: 10px;
            margin-top: 15px;
        }

        .public-review-card h4 {
            color: #102f5e;
            margin-bottom: 6px;
        }

        .public-review-date {
            color: #94a3b8;
            font-size: 12px;
            display: block;
            margin-top: 12px;
        }

        .public-back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #12376b;
            font-weight: 600;
            text-decoration: none;
        }

        .public-back-link:hover {
            text-decoration: underline;
        }

        .skill-tag {
            display: inline-block;
            background: #e8f0ff;
            color: #12376b;
            padding: 7px 12px;
            border-radius: 6px;
            margin: 4px;
            font-size: 13px;
        }
    </style>
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <?php include __DIR__ . "/../client/sidebar.php"; ?>

    <main class="dashboard-main">

        <header class="dashboard-header">
            <div>
                <h2>Freelancer Profile</h2>
                <p>View professional details, skills and client feedback.</p>
            </div>
        </header>

        <div class="public-profile-container">

            <a href="javascript:history.back()" class="public-back-link">
                ← Back
            </a>

            <!-- PROFILE DETAILS -->
            <section class="public-profile-card">

                <div class="public-profile-top">

                    <div class="public-avatar">
                        <?= htmlspecialchars($initial) ?>
                    </div>

                    <div>

                        <h2>
                            <?= htmlspecialchars($freelancer["full_name"]) ?>
                        </h2>

                        <p>
                            <?= htmlspecialchars(
                                $freelancer["professional_title"] ?: "Freelancer"
                            ) ?>
                        </p>

                        <p class="public-rating">
                            <?= str_repeat("★", $roundedRating) ?>
                            <?= str_repeat("☆", 5 - $roundedRating) ?>
                        </p>

                        <small>
                            <?= number_format($averageRating, 1) ?>/5
                            · <?= $totalReviews ?>
                            <?= $totalReviews === 1 ? "Review" : "Reviews" ?>
                        </small>

                    </div>

                </div>

                <hr>

                <h3 class="public-section-title">About Me</h3>

                <p class="public-info">
                    <?= nl2br(htmlspecialchars(
                        $freelancer["about_me"] ?: "No introduction added yet."
                    )) ?>
                </p>

                <h3 class="public-section-title">Professional Skills</h3>

                <div>

                    <?php if (!empty($freelancer["skills"])): ?>

                        <?php
                        $skillList = explode(",", $freelancer["skills"]);
                        ?>

                        <?php foreach ($skillList as $skill): ?>

                            <?php if (trim($skill) !== ""): ?>

                                <span class="skill-tag">
                                    <?= htmlspecialchars(trim($skill)) ?>
                                </span>

                            <?php endif; ?>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p class="public-info">No skills added yet.</p>

                    <?php endif; ?>

                </div>

                <p class="public-info" style="margin-top: 20px;">
                    Member since
                    <?= date(
                        "F Y",
                        strtotime($freelancer["created_at"])
                    ) ?>
                </p>

            </section>

            <!-- CLIENT REVIEWS -->
            <section class="public-review-section">

                <h3 class="public-section-title">
                    ⭐ Ratings & Client Reviews
                </h3>

                <p class="public-info">
                    Average Rating:
                    <strong>
                        <?= number_format($averageRating, 1) ?>/5
                    </strong>
                    · <?= $totalReviews ?> reviews
                </p>

                <?php if ($totalReviews > 0): ?>

                    <?php while ($review = $reviews->fetch_assoc()): ?>

                        <div class="public-review-card">

                            <h4>
                                <?= htmlspecialchars($review["client_name"]) ?>
                            </h4>

                            <div class="public-rating">
                                <?= str_repeat("★", (int)$review["rating"]) ?>
                                <?= str_repeat("☆", 5 - (int)$review["rating"]) ?>
                            </div>

                            <p class="public-info">
                                Project:
                                <?= htmlspecialchars($review["project_title"]) ?>
                            </p>

                            <p>
                                <?= nl2br(htmlspecialchars($review["review"])) ?>
                            </p>

                            <small class="public-review-date">
                                <?= date(
                                    "d M Y",
                                    strtotime($review["created_at"])
                                ) ?>
                            </small>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p class="public-info">
                        This freelancer has not received any reviews yet.
                    </p>

                <?php endif; ?>

            </section>

        </div>

    </main>

</div>

</body>
</html>
