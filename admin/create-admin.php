
<?php
require_once __DIR__ . "/../config/db.php";

// Check whether an Admin already exists
$result = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'admin'"
);

$row = $result->fetch_assoc();

if ($row["total"] > 0) {
    die("An Admin account already exists. No additional Admin can be created.");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid name and email.";

    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";

    } else {

        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message = "This email is already registered.";
        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO users (full_name, email, password, role)
                 VALUES (?, ?, ?, 'admin')"
            );

            $stmt->bind_param("sss", $name, $email, $hashedPassword);

            if ($stmt->execute()) {
                $message = "Admin account created successfully! You can now login.";
            } else {
                $message = "Unable to create Admin account.";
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
    <title>Create WorkBridge Admin</title>
</head>
<body>

<h2>Create WorkBridge Admin Account</h2>

<p><?= htmlspecialchars($message) ?></p>

<form method="POST">
    <label>Admin Name</label><br>
    <input type="text" name="name" required><br><br>

    <label>Admin Email</label><br>
    <input type="email" name="email" required><br><br>

    <label>Admin Password</label><br>
    <input type="password" name="password" minlength="8" required><br><br>

    <button type="submit">Create Admin</button>
</form>

</body>
</html>
