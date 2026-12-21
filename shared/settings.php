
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

// Default settings for a new user
$settings = [
    "email_notifications" => 1,
    "project_notifications" => 1,
    "public_profile" => 1
];

// Save settings
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $emailNotifications = isset($_POST["email_notifications"]) ? 1 : 0;
    $projectNotifications = isset($_POST["project_notifications"]) ? 1 : 0;
    $publicProfile = isset($_POST["public_profile"]) ? 1 : 0;

    $stmt = $conn->prepare(
        "INSERT INTO user_settings
            (user_id, email_notifications, project_notifications, public_profile)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            email_notifications = VALUES(email_notifications),
            project_notifications = VALUES(project_notifications),
            public_profile = VALUES(public_profile)"
    );

    $stmt->bind_param(
        "iiii",
        $userId,
        $emailNotifications,
        $projectNotifications,
        $publicProfile
    );

    if ($stmt->execute()) {

        $success = "Settings saved successfully!";

        $settings = [
            "email_notifications" => $emailNotifications,
            "project_notifications" => $projectNotifications,
            "public_profile" => $publicProfile
        ];

    } else {
        $error = "Unable to save settings. Please try again.";
    }

    $stmt->close();
}

// Load saved settings
$stmt = $conn->prepare(
    "SELECT email_notifications, project_notifications, public_profile
     FROM user_settings
     WHERE user_id = ?"
);

$stmt->bind_param("i", $userId);
$stmt->execute();

$savedSettings = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($savedSettings) {
    $settings = $savedSettings;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | WorkBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=14">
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
                <h2>Settings</h2>
                <p>Manage your account preferences</p>
            </div>
        </header>

        <section class="settings-container">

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

            <form method="POST" action="">

                <!-- ACCOUNT SETTINGS -->
                <div class="settings-card">

                    <h3>Account Settings</h3>
                    <p>Manage your basic account information.</p>

                    <div class="settings-item">
                        <div>
                            <h4>Email Notifications</h4>
                            <p>Receive updates about projects and bids.</p>
                        </div>

                        <input
                            type="checkbox"
                            name="email_notifications"
                            value="1"
                            <?= $settings["email_notifications"] ? "checked" : "" ?>>
                    </div>

                    <div class="settings-item">
                        <div>
                            <h4>Project Notifications</h4>
                            <p>Get notified about new project activity.</p>
                        </div>

                        <input
                            type="checkbox"
                            name="project_notifications"
                            value="1"
                            <?= $settings["project_notifications"] ? "checked" : "" ?>>
                    </div>

                </div>

                <!-- PRIVACY SETTINGS -->
                <div class="settings-card">

                    <h3>Privacy Settings</h3>
                    <p>Control how your profile is displayed.</p>

                    <div class="settings-item">
                        <div>
                            <h4>Public Profile</h4>
                            <p>Allow other users to view your profile.</p>
                        </div>

                        <input
                            type="checkbox"
                            name="public_profile"
                            value="1"
                            <?= $settings["public_profile"] ? "checked" : "" ?>>
                    </div>

                </div>

                <!-- SECURITY -->
                <div class="settings-card">

                    <h3>Security</h3>
                    <p>Keep your WorkBridge account secure.</p>

                    <div class="settings-item">
                        <div>
                            <h4>Change Password</h4>
                            <p>Update your account password.</p>
                        </div>

                        <a href="../auth/change-password.php"
                           class="settings-button">
                            Change
                        </a>
                    </div>

                </div>

                <button type="submit" class="settings-save-button">
                    Save Settings
                </button>

            </form>

        </section>

    </main>

</div>

</body>
</html>
