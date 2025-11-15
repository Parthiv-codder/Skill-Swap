<?php
session_start();
if (!isset($_SESSION["user_id"])) {
  header("Location: auth/login.php");
  exit();
}

include 'includes/db_connect.php';

$user_id = $_SESSION["user_id"];

// Fetch notifications for this user
$query = "SELECT id, message, type, created_at, is_read FROM notifications WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Notifications - Skill Swap</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background-color: #f5f7fa;
      margin: 0;
      padding: 0;
      color: #333;
    }

    header {
      background: linear-gradient(90deg, #1e40af, #60a5fa);
      color: white;
      padding: 15px 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    header a {color: white; text-decoration: none; font-weight: 600;}

    .container {
      max-width: 900px;
      margin: 40px auto;
      background: white;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
      padding: 30px;
    }

    h2 {
      color: #1e3a8a;
      margin-bottom: 20px;
      text-align: center;
    }

    .notification {
      display: flex;
      align-items: flex-start;
      gap: 15px;
      border-bottom: 1px solid #e2e8f0;
      padding: 15px 0;
      transition: background 0.3s;
    }
    .notification:last-child {border-bottom: none;}
    .notification:hover {background: #f1f5f9;}
    .notification i {
      font-size: 20px;
      color: #2563eb;
      margin-top: 5px;
    }

    .notification-content {
      flex: 1;
    }
    .notification-content p {
      margin: 0;
      font-size: 15px;
    }
    .notification-content small {
      color: #6b7280;
      font-size: 13px;
    }

    .no-notifications {
      text-align: center;
      color: #6b7280;
      padding: 30px 0;
      font-size: 16px;
    }

    footer {
      background: #1e3a8a;
      color: white;
      text-align: center;
      padding: 20px;
      margin-top: 60px;
    }
  </style>
</head>
<body>

<header>
  <div><a href="index.php">←</a></div>
  <div><strong>Skill Swap</strong></div>
</header>

<div class="container">
  <h2><i class="fa fa-bell"></i> Notifications</h2>

  <?php if (empty($notifications)): ?>
    <div class="no-notifications">
      <i class="fa fa-inbox" style="font-size: 30px; margin-bottom: 10px;"></i><br>
      No notifications yet. <br> You’ll see updates here when someone interacts with your skills!
    </div>
  <?php else: ?>
    <?php foreach ($notifications as $note): ?>
      <div class="notification" style="<?php echo $note['is_read'] ? '' : 'background:#eef2ff;'; ?>">
        <i class="<?php echo $note['type'] === 'swap' ? 'fa fa-handshake' : 'fa fa-info-circle'; ?>"></i>
        <div class="notification-content">
          <p><?php echo htmlspecialchars($note['message']); ?></p>
          <small><?php echo date('M d, Y h:i A', strtotime($note['created_at'])); ?></small>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<footer>
  &copy; <?php echo date("Y"); ?> Skill Swap. All Rights Reserved.
</footer>

</body>
</html>
