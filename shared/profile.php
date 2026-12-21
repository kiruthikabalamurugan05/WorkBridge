
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION["user_id"], $_SESSION["role"])) {
    header("Location: /workbridge/auth/login.php");
    exit();
}

$userId = (int) $_SESSION["user_id"];
$role = $_SESSION["role"];

if (!in_array($role, ["client", "freelancer"], true)) {
    die("Unauthorized access.");
}

$success = "";
$error = "";

// Update profile
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullName = trim($_POST["fullname"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $title = trim($_POST["title"] ?? "");
    $about = trim($_POST["about"] ?? "");
    $skills = trim($_POST["skills"] ?? "");

    if ($fullName === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid name and email address.";

    } else {

        $stmt = $conn->prepare(
            "UPDATE users
             SET full_name = ?, email = ?, phone = ?,
                 professional_title = ?, about_me = ?, skills = ?
             WHERE id = ?"
        );

        $stmt->bind_param(
            "ssssssi",
            $fullName,
            $email,
            $phone,
            $title,
            $about,
            $skills,
            $userId
        );

        if ($stmt->execute()) {
            $_SESSION["full_name"] = $fullName;
            $success = "Profile updated successfully!";
        } else {
            if ($stmt->errno === 1062) {
                $error = "This email address is already registered.";
            } else {
                $error = "Unable to update profile. Please try again.";
            }
        }

        $stmt->close();
    }
}

// Fetch current user details
$stmt = $conn->prepare(
    "SELECT full_name, email, role, phone,
            professional_title, about_me, skills
     FROM users
     WHERE id = ?"
);

$stmt->bind_param("i", $userId);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("User account not found.");
}

$initial = strtoupper(substr($user["full_name"], 0, 1));

// Freelancer rating and reviews
$averageRating = 0;
$totalReviews = 0;
$reviews = null;

if ($role === "freelancer") {

    $stmt = $conn->prepare(
        "SELECT
            COUNT(*) AS total_reviews,
            COALESCE(AVG(rating), 0) AS average_rating
         FROM reviews
         WHERE freelancer_id = ?"
    );

    $stmt->bind_param("i", $userId);
    $stmt->execute();

    $ratingData = $stmt->get_result()->fetch_assoc();

    $totalReviews = (int) $ratingData["total_reviews"];
    $averageRating = (float) $ratingData["average_rating"];

    $stmt->close();

    // Fetch individual client reviews
    $stmt = $conn->prepare(
        "SELECT
            r.rating,
            r.review,
            r.created_at,
            u.full_name AS client_name,
            p.title AS project_title
         FROM reviews r
         INNER JOIN users u ON r.client_id = u.id
         INNER JOIN projects p ON r.project_id = p.id
         WHERE r.freelancer_id = ?
         ORDER BY r.created_at DESC"
    );

    $stmt->bind_param("i", $userId);
    $stmt->execute();

    $reviews = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile - WorkBridge</title>

    <link rel="stylesheet" href="../assets/css/style.css?v=14">

    <style>
        .freelancer-rating-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            margin-top: 25px;
        }

        .rating-summary {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-top: 15px;
        }

        .rating-number {
            font-size: 38px;
            font-weight: 700;
            color: #102f5e;
        }

        .rating-stars {
            color: #e5a000;
            font-size: 21px;
            letter-spacing: 2px;
        }

        .review-count {
            color: #64748b;
            font-size: 14px;
            margin-top: 4px;
        }

        .client-review-card {
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 18px;
            margin-top: 15px;
        }

        .client-review-card h4 {
            color: #102f5e;
            margin-bottom: 6px;
        }

        .review-project {
            color: #64748b;
            font-size: 13px;
            margin-top: 5px;
        }

        .review-text {
            color: #334155;
            line-height: 1.6;
            margin-top: 12px;
        }

        .review-date {
            display: block;
            color: #94a3b8;
            font-size: 12px;
            margin-top: 12px;
        }

        .no-reviews {
            color: #64748b;
            padding: 18px 0;
        }
    </style>
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <!-- ROLE-BASED SIDEBAR -->
    <?php
    if ($role === "client") {
        include __DIR__ . "/../client/sidebar.php";
    } else {
        include __DIR__ . "/../freelancer/sidebar.php";
    }
    ?>

    <main class="dashboard-main">

        <header class="dashboard-header">
            <div>
                <h2>My Profile</h2>
                <p>Manage your personal information and professional details.</p>
            </div>
        </header>

        <section class="profile-layout">

            <!-- PROFILE CARD -->
            <div class="profile-card">

                <div class="profile-avatar">
                    <?= htmlspecialchars($initial) ?>
                </div>

                <h3><?= htmlspecialchars($user["full_name"]) ?></h3>

                <p><?= htmlspecialchars(ucfirst($user["role"])) ?></p>

                <span class="profile-badge">WorkBridge Member</span>

                <?php if ($role === "freelancer"): ?>

                    <div class="rating-summary">

                        <div class="rating-number">
                            <?= number_format($averageRating, 1) ?>
                        </div>

                        <div>
                            <div class="rating-stars">
                                <?php
                                $roundedRating = (int) round($averageRating);
                                echo str_repeat("★", $roundedRating);
                                echo str_repeat("☆", 5 - $roundedRating);
                                ?>
                            </div>

                            <div class="review-count">
                                <?= $totalReviews ?>
                                <?= $totalReviews === 1 ? "Review" : "Reviews" ?>
                            </div>
                        </div>

                    </div>

                <?php endif; ?>

            </div>

            <!-- PROFILE FORM -->
            <div class="profile-form-card">

                <h3>Personal Information</h3>

                <?php if ($success): ?>
                    <p class="register-message success">
                        <?= htmlspecialchars($success) ?>
                    </p>
                <?php endif; ?>

                <?php if ($error): ?>
                    <p class="register-message error">
                        <?= htmlspecialchars($error) ?>
                    </p>
                <?php endif; ?>

                <form action="" method="POST">

                    <div class="profile-form-row">

                        <div class="profile-form-group">
                            <label>Full Name</label>

                            <input
                                type="text"
                                name="fullname"
                                value="<?= htmlspecialchars($user["full_name"]) ?>"
                                required>
                        </div>

                        <div class="profile-form-group">
                            <label>Email Address</label>

                            <input
                                type="email"
                                name="email"
                                value="<?= htmlspecialchars($user["email"]) ?>"
                                required>
                        </div>

                    </div>

                    <div class="profile-form-row">

                        <div class="profile-form-group">
                            <label>Account Type</label>

                            <input
                                type="text"
                                value="<?= htmlspecialchars(ucfirst($user["role"])) ?>"
                                readonly>
                        </div>

                        <div class="profile-form-group">
                            <label>Phone Number</label>

                            <input
                                type="tel"
                                name="phone"
                                value="<?= htmlspecialchars($user["phone"] ?? "") ?>"
                                placeholder="Enter phone number">
                        </div>

                    </div>

                    <div class="profile-form-group">
                        <label>Professional Title</label>

                        <input
                            type="text"
                            name="title"
                            value="<?= htmlspecialchars($user["professional_title"] ?? "") ?>"
                            placeholder="Example: Web Developer">
                    </div>

                    <div class="profile-form-group">
                        <label>About Me</label>

                        <textarea
                            name="about"
                            rows="4"
                            placeholder="Write something about yourself..."><?= htmlspecialchars($user["about_me"] ?? "") ?></textarea>
                    </div>

                    <div class="profile-form-group">
                        <label>Skills</label>

                        <input
                            type="text"
                            name="skills"
                            value="<?= htmlspecialchars($user["skills"] ?? "") ?>"
                            placeholder="HTML, CSS, JavaScript, PHP">
                    </div>

                    <button type="submit" class="profile-save-button">
                        Save Changes
                    </button>

                </form>

            </div>

        </section>

        <!-- FREELANCER REVIEWS -->
        <?php if ($role === "freelancer"): ?>

            <section class="freelancer-rating-card">

                <h3>⭐ Client Ratings & Reviews</h3>

                <p class="review-count">
                    Average rating:
                    <?= number_format($averageRating, 1) ?>/5
                    | <?= $totalReviews ?> total reviews
                </p>

                <?php if ($totalReviews > 0): ?>

                    <?php while ($review = $reviews->fetch_assoc()): ?>

                        <div class="client-review-card">

                            <h4>
                                <?= htmlspecialchars($review["client_name"]) ?>
                            </h4>

                            <div class="rating-stars">
                                <?php
                                $stars = (int) $review["rating"];
                                echo str_repeat("★", $stars);
                                echo str_repeat("☆", 5 - $stars);
                                ?>
                            </div>

                            <p class="review-project">
                                Project:
                                <?= htmlspecialchars($review["project_title"]) ?>
                            </p>

                            <p class="review-text">
                                <?= nl2br(htmlspecialchars($review["review"])) ?>
                            </p>

                            <small class="review-date">
                                Reviewed on
                                <?= date(
                                    "d M Y",
                                    strtotime($review["created_at"])
                                ) ?>
                            </small>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p class="no-reviews">
                        You haven't received any client reviews yet.
                        Reviews from completed projects will appear here.
                    </p>

                <?php endif; ?>

            </section>

        <?php endif; ?>

    </main>

</div>

</body>
</html>
