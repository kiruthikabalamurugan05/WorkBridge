
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

// Only logged-in Clients can post projects
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "client") {
    header("Location: ../auth/login.php");
    exit();
}

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $client_id = $_SESSION["user_id"];
    $title = trim($_POST["title"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $budget = $_POST["budget"] ?? "";
    $deadline = trim($_POST["deadline"] ?? "");
    $skills = trim($_POST["skills"] ?? "");

    if (
        $title === "" ||
        $category === "" ||
        $description === "" ||
        !is_numeric($budget) ||
        (float)$budget <= 0 ||
        $deadline === ""
    ) {
        $message = "Please fill in all required fields correctly.";
        $messageType = "error";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO projects
            (client_id, title, category, description, budget, deadline, required_skills)
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "isssdss",
            $client_id,
            $title,
            $category,
            $description,
            $budget,
            $deadline,
            $skills
        );

        if ($stmt->execute()) {
            $message = "Project posted successfully!";
            $messageType = "success";
        } else {
            $message = "Unable to post project. Please try again.";
            $messageType = "error";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post a Project | WorkBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <?php include __DIR__ . "/sidebar.php"; ?>

    <main class="dashboard-main">

        <div class="dashboard-header">
            <div>
                <h2>Post a Project</h2>
                <p>Find the right freelancer for your project.</p>
            </div>
        </div>

        <section class="post-project-container">

            <div class="post-project-card">

                <h3>Project Details</h3>
                <p class="post-project-description">
                    Provide the details of the work you want to get done.
                </p>

                <?php if ($message !== ""): ?>
                    <div class="register-message <?= $messageType ?>">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form id="postProjectForm" method="POST" action="">

                    <div class="post-form-group">
                        <label for="projectTitle">Project Title</label>
                        <input type="text" id="projectTitle" name="title"
                               placeholder="Example: Build a College Website"
                               value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                               required>
                    </div>

                    <div class="post-form-group">
                        <label for="projectCategory">Project Category</label>
                        <select id="projectCategory" name="category" required>
                            <option value="">Select Category</option>
                            <?php
                            $categories = [
                                "Web Development", "App Development",
                                "Graphic Design", "UI/UX Design",
                                "Content Writing", "Video Editing",
                                "Digital Marketing", "Other"
                            ];

                            foreach ($categories as $cat):
                            ?>
                                <option value="<?= htmlspecialchars($cat) ?>"
                                    <?= (($_POST['category'] ?? '') === $cat) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="post-form-group">
                        <label for="projectDescription">Project Description</label>
                        <textarea id="projectDescription" name="description"
                                  rows="5"
                                  placeholder="Explain your project requirements..."
                                  required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <div class="post-form-row">

                        <div class="post-form-group">
                            <label for="projectBudget">Budget (₹)</label>
                            <input type="number" id="projectBudget"
                                   name="budget" min="1" step="0.01"
                                   placeholder="Example: 5000"
                                   value="<?= htmlspecialchars($_POST['budget'] ?? '') ?>"
                                   required>
                        </div>

                        <div class="post-form-group">
                            <label for="projectDeadline">Deadline</label>
                            <select id="projectDeadline" name="deadline" required>
                                <option value="">Select Deadline</option>
                                <?php foreach (["3 Days", "5 Days", "7 Days", "10 Days", "15 Days", "30 Days"] as $day): ?>
                                    <option value="<?= $day ?>"
                                        <?= (($_POST['deadline'] ?? '') === $day) ? 'selected' : '' ?>>
                                        <?= $day ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                    </div>

                    <div class="post-form-group">
                        <label for="projectSkills">Required Skills</label>
                        <input type="text" id="projectSkills" name="skills"
                               placeholder="Example: HTML, CSS, JavaScript"
                               value="<?= htmlspecialchars($_POST['skills'] ?? '') ?>">
                    </div>

                    <button type="submit" class="post-project-button">
                        Post Project
                    </button>

                </form>

            </div>

        </section>

    </main>

</div>

</body>
</html>
