<?php
session_start();
include 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch all requests sent by this user except cancelled ones
$query = "
    SELECT 
        r.id,
        u.username AS provider_name,
        s.skill_name AS skill_title,
        r.offered_price,
        r.status,
        r.created_at,
        COALESCE(r.request_type, 'normal') AS request_type
    FROM requests r
    JOIN users u ON r.provider_id = u.id
    LEFT JOIN skills s ON r.skill_id = s.id
    WHERE r.requester_id = ?
    AND r.status != 'Cancelled'
    ORDER BY r.created_at DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$requests = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Requests Sent - Skill Swap</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: "Poppins", sans-serif; }

        body {
            background: linear-gradient(135deg, #1e3a8a, #2563eb, #60a5fa);
            color: #1e3a8a;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 40px 20px;
        }

        .container {
            width: 100%;
            max-width: 900px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            backdrop-filter: blur(8px);
        }

        h2 {
            text-align: center;
            margin-bottom: 24px;
            font-weight: 600;
            color: #1e3a8a;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
            border-radius: 10px;
            overflow: hidden;
            table-layout: fixed;
        }

        th, td {
            padding: 12px 16px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
            font-size: 0.95rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        th {
            background: #dbeafe;
            color: #1e3a8a;
            text-transform: uppercase;
            font-weight: 500;
        }

        tr:hover {
            background: #f1f5f9;
        }

        /* Chat link styled like a button (no nested <button>) */
        .chat {
            background: #2563eb;
            color: #fff;
            border-radius: 6px;
            padding: 6px 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
            font-size: 0.9rem;
            transition: background 0.15s ease;
        }
        .chat:hover { background: #1e40af; }

        /* Safer Close button (avoid all: unset) */
        .close-chat {
            appearance: none;
            background: transparent;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            color: #ef4444;
            font-family: Arial, sans-serif;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            line-height: 2.3;
            margin-left: 2px;
            transition: color 0.2s ease, transform 0.2s ease;
        }

        .close-chat:hover {
            color: #b91c1c;
            transform: scale(1.2);
        }

        .pending { color: #f59e0b; font-weight: 600; }
        .accepted { color: #16a34a; font-weight: 600; }
        .rejected { color: #dc2626; font-weight: 600; }

        p.no-data {
            text-align: center;
            padding: 20px;
            font-size: 1rem;
            color: #334155;
            background: #ffffff;
            border-radius: 10px;
        }

        th:nth-child(1), td:nth-child(1) { width: 14%; }
        th:nth-child(2), td:nth-child(2) { width: 22%; }
        th:nth-child(3), td:nth-child(3) { width: 16%; }
        th:nth-child(4), td:nth-child(4) { width: 14%; }
        th:nth-child(5), td:nth-child(5) { width: 18%; }
        th:nth-child(6), td:nth-child(6) { width: 16%; }
        td { vertical-align: middle; }
    </style>
</head>
<body>

<div class="container">
    <h2>📤 Requests Sent</h2>

    <?php if (isset($_SESSION['message'])): ?>
        <p style="color: green; text-align:center; font-weight:600;">
            <?php 
                echo $_SESSION['message']; 
                unset($_SESSION['message']); 
            ?>
        </p>
    <?php endif; ?>

    <?php if (empty($requests)): ?>
        <p class="no-data">You haven’t sent any requests yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Provider</th>
                    <th>Skill</th>
                    <th>Offered Price</th>
                    <th>Status</th>
                    <th>Requested On</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($requests as $req): ?>
                <tr>
                    <td><?php echo htmlspecialchars($req['provider_name'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($req['skill_title'] ?? '-'); ?></td>

                    <td>
                        <?php
                            if (isset($req['request_type']) && $req['request_type'] === 'swap') {
                                echo '—';
                            } elseif (!empty($req['offered_price']) && is_numeric($req['offered_price'])) {
                                echo '₹' . number_format((float)$req['offered_price'], 2);
                            } elseif (!empty($req['offered_price'])) {
                                echo htmlspecialchars($req['offered_price']);
                            } else {
                                echo '—';
                            }
                        ?>
                    </td>

                    <td class="<?php echo htmlspecialchars(strtolower($req['status'] ?? 'pending')); ?>">
                        <?php echo ucfirst($req['status'] ?? 'Pending'); ?>
                    </td>

                    <td>
                        <?php
                            $dt = $req['created_at'] ?? null;
                            if ($dt) {
                                $time = strtotime($dt);
                                echo $time ? date('Y-m-d H:i:s', $time) : htmlspecialchars($dt);
                            } else {
                                echo '—';
                            }
                        ?>
                    </td>

                    <td>
                        <?php if (strtolower($req['status']) === 'accepted'): ?>
                            <div style="display: flex; gap: 8px; align-items:center;">
                                <!-- Chat as link (no nested button) -->
                                <a href="chat.php?request_id=<?php echo $req['id']; ?>" class="chat">💬 Chat</a>

                                <form action="delete_chat.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this chat?');" style="display:inline;">
                                    <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                    <!-- explicit submit type added -->
                                    <button type="submit" class="close-chat" aria-label="Close chat">✖ Close</button>
                                </form>
                            </div>
                        <?php elseif (strtolower($req['status']) === 'pending'): ?>
                            <form action="cancel_request.php" method="POST" style="display:inline;">
                                <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                <button type="submit" class="close-chat" style="color:#fff; background:#f59e0b;">Cancel</button>
                            </form>
                        <?php else: ?>
                            <span>-</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

</body>
</html>
