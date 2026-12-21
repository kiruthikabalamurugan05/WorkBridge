
<?php
require_once __DIR__ . "/../config/db.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullname = trim($_POST["fullname"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $role = $_POST["role"] ?? "";
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    // Validate account type
    if (!in_array($role, ["client", "freelancer"], true)) {
        $message = "Please select a valid account type.";
        $messageType = "error";

    } elseif ($fullname === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid name and email address.";
        $messageType = "error";

    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
        $messageType = "error";

    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $messageType = "error";

    } else {

        // Check whether email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message = "This email is already registered. Please login.";
            $messageType = "error";

        } else {

            // Securely hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user
            $stmt = $conn->prepare(
                "INSERT INTO users (full_name, email, password, role)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $fullname,
                $email,
                $hashed_password,
                $role
            );

            if ($stmt->execute()) {
                $message = "Registration successful! You can now login.";
                $messageType = "success";
            } else {
                $message = "Registration failed. Please try again.";
                $messageType = "error";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - WorkBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="register-page">

    <div class="register-card">

        <div class="signup-brand">
            <div class="brand-icon">W</div>
            <span>WorkBridge</span>
        </div>

        <h2>Create Your Account</h2>
        <p>Join our freelance marketplace</p>

        <?php if ($message !== ""): ?>
            <div class="register-message <?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">

            <label>Account Type</label>
            <select name="role" required>
                <option value="">Select Account Type</option>
                <option value="client">Client</option>
                <option value="freelancer">Freelancer</option>
            </select>

            <label>Full Name</label>
            <input type="text" name="fullname"
                   placeholder="Enter your name" required>

            <label>Email Address</label>
            <input type="email" name="email"
                   placeholder="Enter your email" required>

            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Create password"
                   minlength="8" required>

            <label>Confirm Password</label>
            <input type="password" name="confirm_password"
                   placeholder="Confirm password"
                   minlength="8" required>

            <div class="register-terms">
                <input type="checkbox" required>
                <span>I agree to Terms & Conditions</span>
            </div>

            <button type="submit">Sign Up</button>

        </form>

        <div class="register-login">
            Already have an account?
            <a href="login.php">Login</a>
        </div>

        <a href="../index.php" class="back-home">← Back to Home</a>

    </div>

</body>
</html>
