
<?php
require_once __DIR__ . "/admin-auth.php";
require_once __DIR__ . "/../config/db.php";

// Block or unblock a user
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["user_id"], $_POST["action"])) {

    $userId = (int) $_POST["user_id"];
    $action = $_POST["action"];

    if ($userId > 0 && in_array($action, ["block", "unblock"], true)) {

        $newStatus = ($action === "block") ? "blocked" : "active";

        // Admin accounts cannot be blocked from this page
        $stmt = $conn->prepare(
            "UPDATE users SET status = ? WHERE id = ? AND role IN ('client', 'freelancer')"
        );

        $stmt->bind_param("si", $newStatus, $userId);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $message = "User status updated successfully.";
        } else {
            $message = "No user was updated. Please check the account.";
        }

        $stmt->close();
    }

    // Refresh page to prevent duplicate form submission
    header("Location: manage-users.php?message=" . urlencode($message));
    exit();
}

// Display message
$message = $_GET["message"] ?? "";

// Get real statistics
$totalUsers = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role IN ('client', 'freelancer')"
)->fetch_assoc()["total"];

$totalClients = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'client'"
)->fetch_assoc()["total"];

$totalFreelancers = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'freelancer'"
)->fetch_assoc()["total"];

// Get real users, excluding Admin
$users = $conn->query(
    "SELECT id, full_name, email, role, status, created_at
     FROM users
     WHERE role IN ('client', 'freelancer')
     ORDER BY created_at DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | WorkBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <!-- Sidebar -->
    <aside class="sidebar">

        <div class="dashboard-logo">
            <span>W</span> WorkBridge
        </div>

        <nav class="sidebar-menu">
            <a href="dashboard.php">⌂ Dashboard</a>
            <a href="manage-users.php" class="active">♙ Manage Users</a>
            <a href="manage-projects.php">▣ Manage Projects</a>
            <a href="../shared/profile.php">♙ Profile</a>
            <a href="../shared/settings.php">⚙ Settings</a>
            <a href="../auth/logout.php">↪ Logout</a>
        </nav>

    </aside>

    <!-- Main Content -->
    <main class="dashboard-main">

        <div class="dashboard-header">
            <div>
                <h2>Manage Users</h2>
                <p>View and manage WorkBridge accounts.</p>
            </div>
        </div>

        <?php if ($message !== ""): ?>
            <p class="register-message success">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <!-- Real Statistics -->
        <section class="users-summary">

            <div class="user-summary-card">
                <h3><?= $totalUsers ?></h3>
                <p>Total Users</p>
            </div>

            <div class="user-summary-card">
                <h3><?= $totalClients ?></h3>
                <p>Clients</p>
            </div>

            <div class="user-summary-card">
                <h3><?= $totalFreelancers ?></h3>
                <p>Freelancers</p>
            </div>

        </section>

        <!-- Users Table -->
        <section class="users-content">

            <div class="users-heading">
                <h3>All Users</h3>

                <input
                    type="text"
                    id="userSearch"
                    placeholder="Search by name or email..."
                >
            </div>

            <div class="admin-table-wrapper">

                <table class="admin-table" id="usersTable">

                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Joined Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($users->num_rows > 0): ?>

                        <?php while ($user = $users->fetch_assoc()): ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars($user["full_name"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user["email"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(ucfirst($user["role"])) ?>
                                </td>

                                <td>
                                    <?= date("d M Y", strtotime($user["created_at"])) ?>
                                </td>

                                <td>
                                    <?php if ($user["status"] === "active"): ?>
                                        <span class="admin-status active-status">
                                            Active
                                        </span>
                                    <?php else: ?>
                                        <span class="admin-status blocked-status">
                                            Blocked
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to change this user status?');">

                                        <input type="hidden"
                                               name="user_id"
                                               value="<?= (int) $user["id"] ?>">

                                        <?php if ($user["status"] === "active"): ?>

                                            <button type="submit"
                                                    name="action"
                                                    value="block"
                                                    class="user-action-btn">
                                                Block
                                            </button>

                                        <?php else: ?>

                                            <button type="submit"
                                                    name="action"
                                                    value="unblock"
                                                    class="user-action-btn">
                                                Unblock
                                            </button>

                                        <?php endif; ?>

                                    </form>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6">No registered users yet.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <p id="noUsers" style="display:none;">
                No users found.
            </p>

        </section>

    </main>

</div>

<script>
// Search users by name or email
document.getElementById("userSearch").addEventListener("input", function () {

    let search = this.value.toLowerCase();

    let rows = document.querySelectorAll("#usersTable tbody tr");

    let visibleCount = 0;

    rows.forEach(function (row) {

        let text = row.innerText.toLowerCase();

        let match = text.includes(search);

        row.style.display = match ? "" : "none";

        if (match) visibleCount++;

    });

    document.getElementById("noUsers").style.display =
        visibleCount === 0 ? "block" : "none";

});
</script>

</body>
</html>
