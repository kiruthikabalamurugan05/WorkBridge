
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$userId = (int) $_SESSION["user_id"];

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $currentPassword = $_POST["current_password"] ?? "";
    $newPassword = $_POST["new_password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if ($currentPassword === "" || $newPassword === "" || $confirmPassword === "") {

        $error = "Please fill in all fields.";

    } elseif (strlen($newPassword) < 8) {

        $error = "New password must contain at least 8 characters.";

    } elseif ($newPassword !== $confirmPassword) {

        $error = "New password and confirmation do not match.";

    } elseif ($currentPassword === $newPassword) {

        $error = "Your new password must be different from your current password.";

    } else {

        // Get existing password
        $stmt = $conn->prepare(
            "SELECT password FROM users WHERE id = ?"
        );

        $stmt->bind_param("i", $userId);
        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($currentPassword, $user["password"])) {

            $error = "Your current password is incorrect.";

        } else {

            // Hash new password
            $hashedPassword = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );

            // Update database
            $update = $conn->prepare(
                "UPDATE users SET password = ? WHERE id = ?"
            );

            $update->bind_param("si", $hashedPassword, $userId);

            if ($update->execute()) {
                $success = "Password changed successfully!";
            } else {
                $error = "Unable to change password. Please try again.";
            }

            $update->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Change Password | WorkBridge</title>

    <link rel="stylesheet" href="../assets/css/style.css?v=15">
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <!-- ROLE-BASED SIDEBAR -->
    <?php
    $role = $_SESSION["role"] ?? "";

    if ($role === "client") {
        include __DIR__ . "/../client/sidebar.php";
    } elseif ($role === "freelancer") {
        include __DIR__ . "/../freelancer/sidebar.php";
    } elseif ($role === "admin") {
        include __DIR__ . "/../admin/sidebar.php";
    }
    ?>

    <main class="dashboard-main">

        <header class="dashboard-header">
            <div>
                <h2>Change Password</h2>
                <p>Update your WorkBridge account password securely.</p>
            </div>
        </header>

        <section class="settings-container">

            <div class="settings-card">

                <h3>Update Password</h3>

                <p>Enter your current password and choose a new password.</p>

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

                <form method="POST">

                    <div class="profile-form-group">
                        <label>Current Password</label>

                        <input
                            type="password"
                            name="current_password"
                            placeholder="Enter current password"
                            required>
                    </div>

                    <div class="profile-form-group">
                        <label>New Password</label>

                        <input
                            type="password"
                            name="new_password"
                            placeholder="Enter new password"
                            minlength="8"
                            required>
                    </div>

                    <div class="profile-form-group">
                        <label>Confirm New Password</label>

                        <input
                            type="password"
                            name="confirm_password"
                            placeholder="Confirm new password"
                            minlength="8"
                            required>
                    </div>

                    <button type="submit" class="settings-save-button">
                        Update Password
                    </button>

                </form>

            </div>

        </section>

    </main>

</div>

</body>
</html>
