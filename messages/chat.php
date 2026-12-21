
<?php
session_start();

if (
    !isset($_SESSION["user_id"]) ||
    !in_array($_SESSION["role"], ["client", "freelancer"])
) {
    header("Location: ../auth/login.php");
    exit();
}

require_once __DIR__ . "/../config/db.php";

$userId = (int) $_SESSION["user_id"];
$role = $_SESSION["role"];
$userName = $_SESSION["full_name"] ?? "User";

$conversationId = (int) ($_GET["id"] ?? 0);

if ($conversationId <= 0) {
    die("Invalid conversation.");
}

// Verify that the logged-in user belongs to this conversation
$stmt = $conn->prepare(
    "SELECT
        c.id,
        c.project_id,
        p.title AS project_title,
        c.client_id,
        c.freelancer_id,
        client.full_name AS client_name,
        freelancer.full_name AS freelancer_name
     FROM conversations c
     INNER JOIN projects p ON c.project_id = p.id
     INNER JOIN users client ON c.client_id = client.id
     INNER JOIN users freelancer ON c.freelancer_id = freelancer.id
     WHERE c.id = ?
     AND (c.client_id = ? OR c.freelancer_id = ?)"
);

$stmt->bind_param("iii", $conversationId, $userId, $userId);
$stmt->execute();

$conversation = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$conversation) {
    http_response_code(403);
    die("You are not allowed to access this conversation.");
}

$otherUser = ($role === "client")
    ? $conversation["freelancer_name"]
    : $conversation["client_name"];

$error = "";

// Handle sending a message
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $message = trim($_POST["message"] ?? "");

    if ($message === "") {
        $error = "Please enter a message.";
    } elseif (strlen($message) > 5000) {
        $error = "Message cannot exceed 5000 characters.";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO messages
                (conversation_id, sender_id, message)
             VALUES (?, ?, ?)"
        );

        $stmt->bind_param(
            "iis",
            $conversationId,
            $userId,
            $message
        );

        if ($stmt->execute()) {
            $stmt->close();

            header("Location: chat.php?id=" . $conversationId);
            exit();
        } else {
            $error = "Unable to send message. Please try again.";
            $stmt->close();
        }
    }
}

// Mark messages from the other participant as read
$stmt = $conn->prepare(
    "UPDATE messages
     SET is_read = 1
     WHERE conversation_id = ?
     AND sender_id != ?"
);

$stmt->bind_param("ii", $conversationId, $userId);
$stmt->execute();
$stmt->close();

// Fetch conversation messages
$stmt = $conn->prepare(
    "SELECT
        m.id,
        m.sender_id,
        m.message,
        m.created_at,
        u.full_name AS sender_name
     FROM messages m
     INNER JOIN users u ON m.sender_id = u.id
     WHERE m.conversation_id = ?
     ORDER BY m.created_at ASC, m.id ASC"
);

$stmt->bind_param("i", $conversationId);
$stmt->execute();

$messages = $stmt->get_result();

$sidebarPath = $role === "client"
    ? __DIR__ . "/../client/sidebar.php"
    : __DIR__ . "/../freelancer/sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Chat - WorkBridge</title>

    <link rel="stylesheet" href="../assets/css/style.css?v=15">

    <style>
        .chat-container {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            margin-top: 25px;
            overflow: hidden;
        }

        .chat-header {
            padding: 20px 25px;
            border-bottom: 1px solid #e5e7eb;
        }

        .chat-header h3 {
            margin: 0 0 6px;
            color: #17365f;
        }

        .chat-header p {
            margin: 0;
            color: #64748b;
        }

        .chat-messages {
            padding: 25px;
            min-height: 350px;
            max-height: 480px;
            overflow-y: auto;
            background: #f8fafc;
        }

        .message-row {
            display: flex;
            margin-bottom: 18px;
        }

        .message-row.mine {
            justify-content: flex-end;
        }

        .message-row.theirs {
            justify-content: flex-start;
        }

        .message-bubble {
            max-width: 70%;
            padding: 12px 16px;
            border-radius: 12px;
            overflow-wrap: anywhere;
        }

        .mine .message-bubble {
            background: #173e73;
            color: #fff;
            border-bottom-right-radius: 3px;
        }

        .theirs .message-bubble {
            background: #e8edf5;
            color: #17365f;
            border-bottom-left-radius: 3px;
        }

        .message-sender {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 6px;
        }

        .message-text {
            white-space: pre-wrap;
            line-height: 1.5;
        }

        .message-time {
            font-size: 11px;
            margin-top: 7px;
            text-align: right;
            opacity: 0.75;
        }

        .empty-chat {
            text-align: center;
            padding: 100px 15px;
            color: #64748b;
        }

        .chat-form {
            display: flex;
            gap: 12px;
            padding: 20px;
            border-top: 1px solid #e5e7eb;
        }

        .chat-form textarea {
            flex: 1;
            resize: vertical;
            min-height: 48px;
            max-height: 120px;
            padding: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
        }

        .chat-form button {
            background: #173e73;
            color: white;
            border: none;
            padding: 0 25px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        .chat-form button:hover {
            background: #24558e;
        }

        .chat-error {
            color: #dc2626;
            padding: 0 20px;
        }

        .back-link {
            display: inline-block;
            margin-top: 15px;
            color: #24558e;
            text-decoration: none;
            font-weight: bold;
        }

        @media (max-width: 600px) {
            .message-bubble {
                max-width: 90%;
            }

            .chat-form {
                flex-direction: column;
            }

            .chat-form button {
                padding: 13px;
            }
        }
    </style>
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <?php include $sidebarPath; ?>

    <main class="dashboard-main">

        <header class="dashboard-header">

            <div>
                <h2>Messages</h2>
                <p>Chat with <?= htmlspecialchars($otherUser) ?></p>
            </div>

            <div class="dashboard-user">
                👤 <?= htmlspecialchars($userName) ?>
            </div>

        </header>

        <a href="inbox.php" class="back-link">
            ← Back to Messages
        </a>

        <section class="chat-container">

            <div class="chat-header">
                <h3><?= htmlspecialchars($otherUser) ?></h3>

                <p>
                    Project:
                    <?= htmlspecialchars($conversation["project_title"]) ?>
                </p>
            </div>

            <div class="chat-messages" id="chatMessages">

                <?php if ($messages->num_rows > 0): ?>

                    <?php while ($msg = $messages->fetch_assoc()): ?>

                        <?php
                        $isMine = ((int)$msg["sender_id"] === $userId);
                        ?>

                        <div class="message-row <?= $isMine ? 'mine' : 'theirs' ?>">

                            <div class="message-bubble">

                                <div class="message-sender">
                                    <?= $isMine ? "You" : htmlspecialchars($msg["sender_name"]) ?>
                                </div>

                                <div class="message-text"><?=
                                    htmlspecialchars($msg["message"])
                                ?></div>

                                <div class="message-time">
                                    <?= date("d M Y, h:i A", strtotime($msg["created_at"])) ?>
                                </div>

                            </div>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="empty-chat">
                        <h3>Start your conversation 💬</h3>
                        <p>Send your first message to your project partner.</p>
                    </div>

                <?php endif; ?>

            </div>

            <?php if ($error !== ""): ?>
                <p class="chat-error">
                    <?= htmlspecialchars($error) ?>
                </p>
            <?php endif; ?>

            <form method="POST" class="chat-form">

                <textarea
                    name="message"
                    placeholder="Type your message here..."
                    maxlength="5000"
                    required></textarea>

                <button type="submit">Send Message ➤</button>

            </form>

        </section>

    </main>

</div>

<script>
    const chatMessages = document.getElementById("chatMessages");

    chatMessages.scrollTop = chatMessages.scrollHeight;
</script>

</body>
</html>

<?php
$stmt->close();
?>
