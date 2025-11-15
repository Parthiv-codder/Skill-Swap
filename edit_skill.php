<?php
session_start();
include("includes/db_connect.php");

if (!isset($_SESSION["user_id"])) {
    header("Location: auth/login.html");
    exit();
}

$user_skills = [];
$stmt = $conn->prepare("SELECT id, skill_name, description, price FROM skills WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION["user_id"]);
$stmt->execute();
$result = $stmt->get_result();
$user_skills = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$skill_to_edit = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['delete'])) {
        if (isset($_POST['skill_ids']) && is_array($_POST['skill_ids'])) {
            $skill_ids = array_map('intval', $_POST['skill_ids']);
            $placeholders = implode(',', array_fill(0, count($skill_ids), '?'));
            $delete_stmt = $conn->prepare("DELETE FROM skills WHERE id IN ($placeholders) AND user_id = ?");
            $types = str_repeat('i', count($skill_ids)) . 'i';
            $params = array_merge($skill_ids, [$_SESSION["user_id"]]);
            $delete_stmt->bind_param($types, ...$params);
            if ($delete_stmt->execute()) {
                header("Location: edit_skill.php?success=Selected skills deleted successfully!");
            } else {
                header("Location: edit_skill.php?error=Failed to delete skills.");
            }
            $delete_stmt->close();
        }
        $conn->close();
        exit();
    } elseif (isset($_POST['edit'])) {
        $skill_ids = isset($_POST['skill_ids']) && is_array($_POST['skill_ids']) ? array_map('intval', $_POST['skill_ids']) : [];
        if (count($skill_ids) === 1) {
            $skill_id = $skill_ids[0];
            $stmt = $conn->prepare("SELECT title, description, price FROM skills WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $skill_id, $_SESSION["user_id"]);
            $stmt->execute();
            $result = $stmt->get_result();
            $skill_to_edit = $result->fetch_assoc();
            $stmt->close();
        } else {
            header("Location: edit_skill.php?error=Please select exactly one skill to edit.");
            exit();
        }
    } elseif (isset($_POST['update'])) {
        $skill_id = intval($_POST['skill_id']);
        $title = $_POST['title'];
        $description = $_POST['description'];
        $price = $_POST['price'] ? floatval($_POST['price']) : NULL;

        $update_stmt = $conn->prepare("UPDATE skills SET title = ?, description = ?, price = ? WHERE id = ? AND user_id = ?");
        $update_stmt->bind_param("sssii", $title, $description, $price, $skill_id, $_SESSION["user_id"]);
        if ($update_stmt->execute()) {
            header("Location: edit_skill.php?success=Skill updated successfully!");
        } else {
            header("Location: edit_skill.php?error=Failed to update skill.");
        }
        $update_stmt->close();
        $conn->close();
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Your Skill</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <style>
    /* Reset default styles */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      line-height: 1.6;
      height: 100vh;
      background: linear-gradient(135deg, #1e3a8a, #2563eb, #60a5fa);
      background-size: 400% 400%;
      animation: gradientMove 10s ease infinite;
      padding: 20px;
      display: flex;
      justify-content: center;
      align-items: flex-start;
    }

    @keyframes gradientMove {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }

    /* ===== Dashboard Card Style ===== */
    .card {
      background: #ffffff;
      border-radius: 20px;
      padding: 30px;
      box-shadow: 0 8px 24px rgba(125, 214, 226, 0.25);
      border: 1px solid rgba(125, 214, 226, 0.2);
      backdrop-filter: blur(4px);
      transition: box-shadow 0.3s ease;
      width: 100%;
      max-width: 700px;
    }

    .card:hover {
      box-shadow: 0 10px 30px rgba(100, 190, 230, 0.45);
    }

    h2 {
      text-align: center;
      margin-bottom: 25px;
      font-size: 2rem;
      color: #1e3a8a;
      font-weight: 700;
      text-shadow: 0 1px 6px rgba(125, 214, 226, 0.25);
    }

    h3 {
      font-size: 1.2rem;
      font-weight: 600;
      color: #1e3a8a;
      margin-bottom: 1rem;
      text-shadow: 0 1px 3px rgba(125, 214, 226, 0.2);
    }

    /* ===== Messages ===== */
    p[style*="color:green"] {
      background-color: #e8f5e9;
      color: #388e3c;
      padding: 8px;
      border-radius: 6px;
      margin-bottom: 1rem;
      font-size: 0.9rem;
      text-align: center;
      border: 1px solid #c8e6c9;
    }

    p[style*="color:red"] {
      background-color: #ffebee;
      color: #c02d2dff;
      padding: 8px;
      border-radius: 6px;
      margin-bottom: 1rem;
      font-size: 0.9rem;
      text-align: center;
      border: 1px solid #ef9a9a;
    }

    /* ===== Table Styling (Dashboard Style) ===== */
    .table {
      width: 100%;
      border-collapse: collapse;
      border-radius: 10px;
      overflow: hidden;
      margin-bottom: 1.5rem;
    }

    .table th, .table td {
      padding: 12px 15px;
      text-align: left;
      border-bottom: 1px solid #dbeafe;
    }

    .table th {
      background: linear-gradient(135deg, #dbeafe, #bfdbfe);
      color: #1e3a8a;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      font-size: 0.85rem;
    }

    .table td {
      background: #ffffff;
      color: #1e293b;
      transition: background 0.3s ease;
    }

    .table tr:hover td {
      background: #f0faff;
    }

    .table input[type="checkbox"] {
      cursor: pointer;
      accent-color: #42a5f5;
    }

    /* ===== Buttons ===== */
    button, .btn {
      padding: 10px 20px;
      font-size: 0.9rem;
      font-weight: 500;
      border-radius: 6px;
      border: none;
      cursor: pointer;
      background-color: #42a5f5;
      color: #fff;
      width: 100%;
      margin-top: 10px;
      transition: background-color 0.2s ease;
    }

    button:hover, .btn:hover {
      background-color: #2196f3;
    }

    .btn-danger {
      background-color: #ef5350;
    }

    .btn-danger:hover {
      background-color: #e53935;
    }

    /* ===== Form ===== */
    .form-group {
      margin-bottom: 1rem;
    }

    label {
      display: block;
      font-weight: 500;
      color: #1e3a8a;
      margin-bottom: 0.5rem;
      font-size: 0.9rem;
    }

    input[type="text"],
    input[type="number"],
    textarea,
    select {
      width: 100%;
      padding: 10px;
      border: 1px solid #dbeafe;
      border-radius: 8px;
      font-size: 0.9rem;
      color: #1e293b;
      background-color: #f9fdff;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    input[type="text"]:focus,
    input[type="number"]:focus,
    textarea:focus,
    select:focus {
      outline: none;
      border-color: #42a5f5;
      box-shadow: 0 0 5px rgba(100, 180, 230, 0.4);
    }

    textarea {
      min-height: 80px;
      resize: vertical;
    }

    /* ===== Edit Form ===== */
    .edit-form {
      margin-top: 1.5rem;
    }

    /* Responsive Design */
    @media (max-width: 600px) {
      .card {
        padding: 20px;
      }
      .table th, .table td {
        font-size: 0.85rem;
        padding: 10px;
      }
      button, .btn {
        padding: 8px 16px;
      }
    }
  </style>
</head>
<body>
  <div class="card">
    <h2>Manage Your Skill</h2>
    <?php
    $success = $_GET['success'] ?? '';
    $error = $_GET['error'] ?? '';
    if ($success) echo "<p style='color:green;'>$success</p>";
    if ($error) echo "<p style='color:red;'>$error</p>";
    ?>
    <?php if (empty($user_skills)): ?>
      <p>No skills available to edit or delete. <a href="skills.php">Add a skill first</a>.</p>
    <?php else: ?>
      <h3>Your Skills</h3>
      <form method="POST" action="" id="manage-form">
        <table class="table">
          <thead>
            <tr>
              <th>Title</th>
              <th>Description</th>
              <th>Select</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($user_skills as $s): ?>
              <tr>
                <td><?php echo htmlspecialchars($s['skill_name']); ?></td>
                <td><?php echo htmlspecialchars($s['description']); ?></td>
                <td><input type="checkbox" name="skill_ids[]" value="<?php echo $s['id']; ?>"></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <div>
          <button type="submit" name="delete" class="btn btn-danger">Delete Selected</button>
          <button type="submit" name="edit" class="btn">Edit Selected</button>
        </div>
      </form>

      <div class="edit-form">
        <?php if ($skill_to_edit): ?>
          <form method="POST" action="">
            <input type="hidden" name="skill_id" value="<?php echo $skill_to_edit['id']; ?>">
            <div class="form-group">
              <label for="title">Title:</label>
              <input type="text" name="title" id="title" value="<?php echo htmlspecialchars($skill_to_edit['title']); ?>" required>
            </div>
            <div class="form-group">
              <label for="description">Description:</label>
              <textarea name="description" id="description" required><?php echo htmlspecialchars($skill_to_edit['description']); ?></textarea>
            </div>
            <button type="submit" name="update" class="btn">Update Skill</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
