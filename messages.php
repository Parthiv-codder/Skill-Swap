<?php
session_start();
include 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch all accepted requests where user is requester or provider
$query = "
    SELECT 
        r.id AS request_id,
        CASE 
            WHEN r.requester_id = ? THEN u2.id
            WHEN r.provider_id = ? THEN u1.id
        END AS chat_partner_id,
        CASE 
            WHEN r.requester_id = ? THEN u2.username
            WHEN r.provider_id = ? THEN u1.username
        END AS chat_partner_name,
        MAX(m.created_at) AS last_message_time
    FROM requests r
    JOIN users u1 ON r.requester_id = u1.id
    JOIN users u2 ON r.provider_id = u2.id
    LEFT JOIN chat_messages m ON m.request_id = r.id
    WHERE (r.requester_id = ? OR r.provider_id = ?)
      AND r.status = 'accepted'
    GROUP BY r.id, chat_partner_id, chat_partner_name
    ORDER BY last_message_time DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("iiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
$stmt->execute();

$result = $stmt->get_result();
$chats = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Messages - Skill Swap</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            font-family: "Poppins", sans-serif;
            background: linear-gradient(135deg, #1e3a8a, #2563eb, #60a5fa);
            padding: 20px;
            min-height: 100vh;
        }
        h2 {
            text-align: center;
            color: #1e3a8a;
            margin-bottom: 25px;
            font-weight: 600;
        }
        .chat-list {
            max-width: 650px;
            margin: auto;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 16px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.1);
            overflow: hidden;
            backdrop-filter: blur(8px);
        }
        .chat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            border-bottom: 1px solid #e5e7eb;
            transition: background 0.25s ease;
        }
        .chat-item:hover {
            background: #f3f4f6;
        }
        .chat-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .chat-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(145deg, #3b82f6, #60a5fa);
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: 600;
            font-size: 18px;
            color: white;
        }
        .chat-name {
            font-weight: 600;
            color: #111827;
            margin-bottom: 4px;
        }
        .chat-time {
            font-size: 13px;
            color: #6b7280;
        }
        a {
            text-decoration: none;
            color: inherit;
            display: block;
        }
    </style>
</head>
<body>

<h2>💬 Messages</h2>

<div class="chat-list">
    <?php if (empty($chats)): ?>
        <p style="text-align:center; padding:25px; color:#374151;">No active chats yet.</p>
    <?php else: ?>
        <?php foreach ($chats as $chat): ?>
            <a href="chat.php?request_id=<?php echo $chat['request_id']; ?>">
                <div class="chat-item">
                    <div class="chat-info">
                        <div class="chat-avatar">
                            <?php echo strtoupper(substr($chat['chat_partner_name'], 0, 1)); ?>
                        </div>
                        <div>
                            <div class="chat-name"><?php echo htmlspecialchars($chat['chat_partner_name']); ?></div>
                            <div class="chat-time">
                                <?php echo $chat['last_message_time'] ? date("M d, h:i A", strtotime($chat['last_message_time'])) : "No messages yet"; ?>
                            </div>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right" style="color:#6b7280;"></i>
                </div>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>
