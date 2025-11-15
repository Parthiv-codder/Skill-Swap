<?php
session_start();
include 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$query = "
    SELECT 
        r.id,
        u.username AS requester_name,
        s.skill_name,
        r.offered_price,
        r.status,
        r.created_at,
        r.request_date
    FROM requests r
    JOIN users u ON r.requester_id = u.id
    JOIN skills s ON r.skill_id = s.id
    WHERE r.provider_id = ?
    ORDER BY r.created_at DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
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
<title>Requests Received - Skill Swap</title>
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
    background: rgba(255, 255, 255, 0.95);
    border-radius: 16px;
    padding: 30px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
  }

  h2 { text-align: center; margin-bottom: 24px; font-weight: 600; color: #1e3a8a; }

  table {
    width: 100%;
    border-collapse: collapse;
    background: #ffffff;
    border-radius: 10px;
    overflow: hidden;
  }

  th, td {
    padding: 12px 16px;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
    font-size: 0.95rem;
  }

  th { background: #dbeafe; color: #1e3a8a; text-transform: uppercase; font-weight: 500; }

  tr:hover { background: #f1f5f9; }

  .badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    color: #fff;
  }
  .badge.pending { background: #facc15; color: #1e3a8a; }
  .badge.accepted { background: #16a34a; }
  .badge.rejected { background: #dc2626; }

  button {
    border: none;
    padding: 6px 12px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
    font-size: 0.9rem;
    transition: 0.2s ease;
    color: #fff;
  }

  .accept { background: #16a34a; }
  .reject { background: #dc2626; }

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
      margin-left: 8px;
      transition: color 0.2s ease, transform 0.2s ease;
  }
  .close-chat:hover { color: #b91c1c; transform: scale(1.05); }

  p.no-data {
    text-align: center;
    padding: 20px;
    font-size: 1rem;
    color: #334155;
    background: #ffffff;
    border-radius: 10px;
  }

  .message-box {
    text-align: center;
    font-weight: 500;
    border-radius: 8px;
    padding: 10px;
    margin-bottom: 15px;
    display: none;
  }
  .message-box.success {
    background-color: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
  }
  .message-box.error {
    background-color: #fee2e2;
    color: #b91c1c;
    border: 1px solid #fca5a5;
  }

  @media (max-width: 640px) {
    table, thead, tbody, th, td, tr { display: block; }
    thead { display: none; }
    tr {
      background: #fff;
      margin-bottom: 12px;
      border-radius: 10px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.05);
      padding: 12px;
    }
    td { border: none; display: flex; justify-content: space-between; padding: 8px 0; }
    td::before { content: attr(data-label); font-weight: 500; color: #6b7280; }
  }
</style>
</head>
<body>

<div class="container">
  <h2>📬 Requests Received</h2>

  <div id="messageBox" class="message-box"></div>

  <?php if (empty($requests)): ?>
    <p class="no-data">No one has requested your skills yet.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Requester</th>
          <th>Skill</th>
          <th>Price</th>
          <th>Status</th>
          <th>Date</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="requestsTable">
        <?php foreach ($requests as $req): ?>
          <tr id="row-<?php echo $req['id']; ?>">
            <td data-label="Requester"><?php echo htmlspecialchars($req['requester_name']); ?></td>
            <td data-label="Skill"><?php echo htmlspecialchars($req['skill_name']); ?></td>
            <td data-label="Price">
              <?php 
                echo $req['offered_price'] !== null 
                  ? '₹' . htmlspecialchars(number_format((float)$req['offered_price'], 2)) 
                  : '<span style="color:#9ca3af;">—</span>'; 
              ?>
            </td>
            <td data-label="Status">
              <?php 
                $status = strtolower($req['status']);
                echo "<span class='badge $status'>" . ucfirst($status) . "</span>";
              ?>
            </td>
            <td data-label="Date"><?php echo htmlspecialchars($req['request_date'] ?? $req['created_at']); ?></td>
            <td data-label="Actions">
              <?php if ($req['status'] == 'pending'): ?>
                <form method="POST" action="update_request.php">
                  <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                  <button type="submit" name="action" value="accept" class="accept">Accept</button>
                  <button type="submit" name="action" value="reject" class="reject">Reject</button>
                </form>
              <?php elseif ($req['status'] == 'accepted'): ?>
                <div style="display:flex; gap:8px; align-items:center;">
                  <a href="chat.php?request_id=<?php echo $req['id']; ?>" class="chat">💬 Chat</a>
                  <button class="close-chat" data-id="<?php echo $req['id']; ?>">✖</button>
                </div>
              <?php else: ?>
                <span style="color:#6b7280;"><?php echo ucfirst($req['status']); ?></span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<script>
function showMessage(type, text) {
  const box = document.getElementById('messageBox');
  box.className = 'message-box ' + type;
  box.textContent = text;
  box.style.display = 'block';
  setTimeout(() => { box.style.display = 'none'; }, 3000);
}

document.querySelectorAll('.close-chat').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.dataset.id;

    try {
      const response = await fetch('delete_chat.php', {
        method: 'POST',
        headers: { 
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'request_id=' + encodeURIComponent(id)
      });
      const result = (await response.text()).trim();

      if (response.ok && result === 'success') {
        const row = document.getElementById('row-' + id);
        if (row) {
          row.style.transition = 'opacity 0.4s ease';
          row.style.opacity = '0';
          setTimeout(() => row.remove(), 400);
        }
        showMessage('success', 'Chat deleted successfully!');
      } else {
        showMessage('error', 'Failed to delete chat.');
      }
    } catch (error) {
      showMessage('error', 'Error deleting chat.');
    }
  });
});
</script>

</body>
</html>
