
<?php
session_start();

if (!isset($_SESSION["user_id"]) || !in_array($_SESSION["role"], ["client", "freelancer"])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once __DIR__ . "/../config/db.php";

$userId = (int) $_SESSION["user_id"];
$role = $_SESSION["role"];
$userName = $_SESSION["full_name"] ?? "User";

// Get conversations belonging to this user
if ($role === "client") {
    $stmt = $conn->prepare(
        "SELECT
            c.id AS conversation_id,
            p.id AS project_id,
            p.title AS project_title,
            u.full_name AS other_user,
            u.id AS other_user_id,
            (SELECT message FROM messages
             WHERE conversation_id = c.id
             ORDER BY created_at DESC, id DESC LIMIT 1) AS last_message,
            (SELECT created_at FROM messages
             WHERE conversation_id = c.id
             ORDER BY created_at DESC, id DESC LIMIT 1) AS last_message_time
         FROM conversations c
         INNER JOIN projects p ON c.project_id = p.id
         INNER JOIN users u ON u.id = c.freelancer_id
         WHERE c.client_id = ?
         ORDER BY c.created_at DESC"
    );
} else {
    $stmt = $conn->prepare(
        "SELECT
            c.id AS conversation_id,
            p.id AS project_id,
            p.title AS project_title,
            u.full_name AS other_user,
            u.id AS other_user_id,
            (SELECT message FROM messages
             WHERE conversation_id = c.id
             ORDER BY created_at DESC, id DESC LIMIT 1) AS last_message,
            (SELECT created_at FROM messages
             WHERE conversation_id = c.id
             ORDER BY created_at DESC, id DESC LIMIT 1) AS last_message_time
         FROM conversations c
         INNER JOIN projects p ON c.project_id = p.id
         INNER JOIN users u ON u.id = c.client_id
         WHERE c.freelancer_id = ?
         ORDER BY c.created_at DESC"
    );
}

$stmt->bind_param("i", $userId);
$stmt->execute();
$conversations = $stmt->get_result();
$totalConversations = $conversations->num_rows;

$sidebarPath = $role === "client"
    ? __DIR__ . "/../client/sidebar.php"
    : __DIR__ . "/../freelancer/sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - WorkBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=15">

    <style>
        .messages-container {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            margin-top: 25px;
            border: 1px solid #e5e7eb;
        }

        .conversation-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 20px;
            border-bottom: 1px solid #e5e7eb;
            text-decoration: none;
            color: #17365f;
        }

        .conversation-item:hover {
            background: #f5f8fc;
        }

        .conversation-item:last-child {
            border-bottom: none;
        }

        .conversation-info h4 {
            margin: 0 0 7px;
            font-size: 16px;
        }

        .conversation-info p {
            margin: 5px 0;
            color: #64748b;
        }

        .conversation-time {
            color: #64748b;
            font-size: 12px;
            white-space: nowrap;
        }

        .empty-messages {
            text-align: center;
            padding: 50px 15px;
            color: #64748b;
        }

        .open-chat {
            background: #173e73;
            color: white;
            padding: 9px 15px;
            border-radius: 6px;
            font-size: 13px;
            white-space: nowrap;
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
                <p>Communicate with your project partner.</p>
            </div>

            <div class="dashboard-user">
                <span>👤 <?= htmlspecialchars($userName) ?></span>
            </div>
        </header>

        <section class="messages-container">

            <div class="projects-heading">
                <h3>Your Conversations</h3>
                <span><?= $totalConversations ?> Conversations</span>
            </div>

            <?php if ($totalConversations > 0): ?>

                <?php while ($conversation = $conversations->fetch_assoc()): ?>

                    <a class="conversation-item"
                       href="chat.php?id=<?= (int)$conversation["conversation_id"] ?>">

                        <div class="conversation-info">

                            <h4>
                                <?= htmlspecialchars($conversation["other_user"]) ?>
                            </h4>

                            <p>
                                Project:
                                <?= htmlspecialchars($conversation["project_title"]) ?>
                            </p>

                            <p>
                                <?= htmlspecialchars(
                                    $conversation["last_message"] ?? "Start your conversation..."
                                ) ?>
                            </p>

                        </div>

                        <span class="open-chat">Open Chat →</span>

                    </a>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="empty-messages">
                    <h3>No conversations yet</h3>
                    <p>
                        Your conversations will appear here after a client
                        accepts a freelancer's bid.
                    </p>
                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>

<?php
$stmt->close();
?>
