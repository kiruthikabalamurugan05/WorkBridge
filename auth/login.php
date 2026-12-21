
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {

        $message = "Please enter a valid email and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT id, full_name, email, password, role, status
             FROM users
             WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            if (password_verify($password, $user["password"])) {

                if ($user["status"] !== "active") {

                    $message = "Your account is blocked. Please contact the administrator.";

                } else {

                    session_regenerate_id(true);

                    $_SESSION["user_id"] = $user["id"];
                    $_SESSION["full_name"] = $user["full_name"];
                    $_SESSION["email"] = $user["email"];
                    $_SESSION["role"] = $user["role"];

                    // Redirect according to account type
                    if ($user["role"] === "client") {
                        header("Location: ../client/dashboard.php");

                    } elseif ($user["role"] === "freelancer") {
                        header("Location: ../freelancer/dashboard.php");

                    } elseif ($user["role"] === "admin") {
                        header("Location: ../admin/dashboard.php");

                    } else {
                        $message = "Invalid account role.";
                    }

                    if ($message === "") {
                        exit();
                    }
                }

            } else {
                $message = "Incorrect email or password.";
            }

        } else {
            $message = "Incorrect email or password.";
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
    <title>Login - WorkBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=2">
</head>

<body class="login-page">

    <div class="login-container">

        <!-- Left Side -->
        <div class="login-left">

            <div class="login-logo">
                <span class="logo-icon">W</span>
                <span>WorkBridge</span>
            </div>

            <div class="login-welcome">
                <h1>Welcome Back!</h1>
                <p>
                    Login to access your projects,
                    bids and dashboard.
                </p>
            </div>

            <div class="login-illustration">
                <img src="https://placehold.co/400x280/0b326d/ffffff?text=WorkBridge"
                     alt="WorkBridge illustration">
            </div>

        </div>

        <!-- Right Side -->
        <div class="login-right">

            <h2>Login to WorkBridge</h2>

            <?php if ($message !== ""): ?>
                <div class="login-message">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">

                <label>Email Address</label>
                <input type="email" name="email"
                       placeholder="Enter your email" required>

                <label>Password</label>
                <input type="password" name="password"
                       placeholder="Enter your password" required>

                <div class="forgot-password">
                    <a href="#">Forgot Password?</a>
                </div>

                <button type="submit">Login</button>

            </form>

            <div class="login-footer">
                Don't have an account?
                <a href="register.php">Sign Up</a>
            </div>

            <a href="../index.php" class="login-home">
                ← Back to Home
            </a>

        </div>

    </div>

</body>
</html>
