<?php
session_start();
include 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$request_id = intval($_GET['request_id'] ?? 0);

$stmt = $conn->prepare("
    SELECT r.*, 
           ru.username AS requester_name, 
           pu.username AS provider_name 
    FROM requests r
    JOIN users ru ON r.requester_id = ru.id
    JOIN users pu ON r.provider_id = pu.id
    WHERE r.id = ?
      AND (r.requester_id = ? OR r.provider_id = ?)
");
$stmt->bind_param("iii", $request_id, $user_id, $user_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$request || $request['status'] !== 'accepted') {
    die("❌ Invalid or inactive chat request.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $message = trim($_POST["message"] ?? '');
    $image_path = null;

    if (!empty($_FILES["image"]["name"])) {
        $upload_dir = "uploads/chat_images/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_name = time() . "_" . basename($_FILES["image"]["name"]);
        $target_file = $upload_dir . $file_name;
        $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowed = ["jpg", "jpeg", "png", "gif"];

        if (in_array($file_type, $allowed)) {
            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                $image_path = $file_name;
            }
        }
    }

    if (!empty($message) || $image_path) {
        $stmt = $conn->prepare("INSERT INTO chat_messages (request_id, sender_id, message, image_path, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("iiss", $request_id, $user_id, $message, $image_path);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: chat.php?request_id=" . $request_id);
    exit();
}

$stmt = $conn->prepare("
    SELECT m.*, u.username 
    FROM chat_messages m 
    JOIN users u ON m.sender_id = u.id
    WHERE m.request_id = ?
    ORDER BY m.created_at ASC
");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Chat - Skill Swap</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
body {
  height: 100vh;
  background: linear-gradient(135deg, #1e3a8a, #2563eb, #60a5fa);
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 20px;
}
.chat-box {
  background: #ffffff;
  border-radius: 16px;
  padding: 2rem;
  width: 100%;
  max-width: 600px;
  box-shadow: 0 8px 30px rgba(0,0,0,0.25);
}
h2 {
  text-align: center;
  margin-bottom: 1.5rem;
  color: #1e293b;
}
.chat-messages {
  max-height: 400px;
  overflow-y: auto;
  margin-bottom: 1rem;
}
.message {
  position: relative;
  margin-bottom: 12px;
  padding: 10px 14px;
  border-radius: 10px;
  max-width: 80%;
  word-wrap: break-word;
}
.me { background: #dbeafe; margin-left: auto; text-align: right; }
.them { background: #f3f4f6; text-align: left; }
.message-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.menu-container { position: relative; display: inline-block; }
.menu-btn {
  background: none; border: none; font-size: 1.2rem;
  cursor: pointer; color: #6b7280;
}
.menu-btn:hover { color: #1e40af; }
.dropdown-menu {
  display: none; position: absolute; right: 0; top: 20px;
  background: #fff; border: 1px solid #e5e7eb;
  border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.15);
  z-index: 10; min-width: 100px;
}
.dropdown-menu button {
  width: 100%; background: none; border: none; text-align: left;
  padding: 8px 12px; font-size: 0.9rem; cursor: pointer; color: #1e293b;
}
.dropdown-menu button:hover { background: #f3f4f6; }
.chat-image { max-width: 180px; border-radius: 8px; margin-top: 6px; }

.message-time {
  font-size: 9px;         /* smaller text */
  color: #888;             /* light gray for subtle look */
  display: block;          /* new line under message */
  margin-top: 4px;         /* small space above */
  text-align: right;       /* align to right corner */
}
.time {
  font-size: 9px;
  color: #888;
  display: block;
  margin-top: 4px;
  text-align: right;
}
.sender {
  font-size: 11px;
  color: #666;
  font-weight: 500;
  margin-bottom: 4px;
  text-transform: capitalize; /* 👈 add this line */
}
.chat-input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
  background: #f8fafc;
  border: 1px solid #cbd5e1;
  border-radius: 10px;
  padding: 6px 10px;
}

#chatInput {
  flex: 1;
  border: none;
  outline: none;
  background: transparent;
  font-size: 14px;
  padding: 8px 200px 8px 80px;
  color: #1e293b;
}

.camera-icon {
  position: absolute;
  right: 50px;
  top: 60%;
  transform: translateY(-50%);
  font-size: 1.3rem;
  color: #4f46e5;
  cursor: pointer;
  transition: 0.2s ease;
}

.camera-icon:hover {
  color: #9333ea;
  transform: scale(1.1) translateY(-50%);
}

.send-btn {
  background: #4f46e5;
  color: white;
  border: none;
  border-radius: 50%;
  width: 32px;
  height: 32px;
  font-size: 1rem;
  cursor: pointer;
  margin-left: 6px;
  display: flex;
  justify-content: center;
  align-items: center;
  transition: 0.2s;
}

.send-btn:hover {
  background: #4338ca;
  transform: scale(1.05);
}

form {
  display: flex;
  align-items: center;
  margin-top: 10px;
}


</style>
</head>
<body>

<div class="chat-box">
  <h2>💬 Chat - <?= htmlspecialchars($request['requester_name']); ?> & <?= htmlspecialchars($request['provider_name']); ?></h2>

  <div class="chat-messages">
  <?php foreach ($messages as $msg): ?>
    <div class="message <?= $msg['sender_id'] == $user_id ? 'me' : 'them'; ?>" id="msg-<?= $msg['id']; ?>">
      <div class="message-header">
        <?php if ($msg['sender_id'] != $user_id): ?>
  <div class="sender"><?= htmlspecialchars($msg['username']); ?></div>
<?php endif; ?>

        <?php if ($msg['sender_id'] == $user_id): ?>
        <div class="menu-container">
          <button class="menu-btn" onclick="toggleMenu(<?= $msg['id']; ?>)">⋮</button>
          <div class="dropdown-menu" id="menu-<?= $msg['id']; ?>">
            <button onclick="editMessageInline(<?= $msg['id']; ?>)">✏️ Edit</button>
            <button onclick="deleteMessage(<?= $msg['id']; ?>)">🗑️ Delete</button>
          </div>
        </div>
        <?php endif; ?>
      </div>
      <div class="content"><?= htmlspecialchars($msg['message']); ?></div>
      <?php if (!empty($msg['image_path'])): ?>
        <img src="uploads/chat_images/<?= htmlspecialchars($msg['image_path']); ?>" class="chat-image">
      <?php endif; ?>
      <div class="message-time"><?= htmlspecialchars($msg['created_at']); ?></div>

    </div>
  <?php endforeach; ?>
  </div>
<form method="POST" enctype="multipart/form-data" id="chatForm" class="chat-input-wrapper">
  <input type="text" name="message" id="chatInput" placeholder="Type your message...">

  <!-- Hidden file input -->
  <input type="file" name="image" id="fileInput" accept="image/*" style="display: none;">

  <!-- Camera icon triggers file input -->
  <label for="fileInput" class="camera-icon">
    <img src="assets/icons/camera.png" alt="Upload" width="22">
  </label>

  <!-- Send button -->
  <button type="submit" class="send-btn">➤</button>
</form>




</div>

<script>
let openMenu = null;

function toggleMenu(id) {
  const menu = document.getElementById('menu-' + id);
  if (!menu) return;
  if (openMenu && openMenu !== menu) openMenu.style.display = 'none';
  menu.style.display = (menu.style.display === 'block') ? 'none' : 'block';
  openMenu = menu;
}

document.addEventListener('click', (e) => {
  if (!e.target.closest('.menu-container')) {
    if (openMenu) openMenu.style.display = 'none';
  }
});

function deleteMessage(id) {
  fetch('delete_message.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'message_id=' + id
  })
  .then(res => res.text())
  .then(data => {
    if (data.trim() === 'success') document.getElementById('msg-' + id).remove();
  });
}

// ✅ Inline edit (no popup)
function editMessageInline(id) {
  const msgDiv = document.querySelector(`#msg-${id} .content`);
  const oldMessage = msgDiv.textContent;
  msgDiv.innerHTML = `
    <input type="text" id="edit-${id}" value="${oldMessage}" style="width:90%;padding:6px;border-radius:6px;border:1px solid #ccc;">
    <button onclick="saveEdit(${id})" style="margin-left:4px;padding:6px 10px;border:none;border-radius:6px;background:#4f46e5;color:white;">Save</button>
  `;
  document.getElementById('edit-' + id).focus();
}

function saveEdit(id) {
  const newMessage = document.getElementById('edit-' + id).value.trim();
  if (newMessage === '') return;

  fetch('edit_message.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'message_id=' + id + '&new_message=' + encodeURIComponent(newMessage)
  })
  .then(res => res.text())
  .then(data => {
    if (data === 'success') {
      const msgDiv = document.querySelector(`#msg-${id} .content`);
      msgDiv.textContent = newMessage;
    }
  });
}
</script>

</body>
</html>
