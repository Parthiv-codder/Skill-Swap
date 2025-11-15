<?php
session_start();
include 'includes/db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

// Fetch user details
$stmt = $conn->prepare("SELECT username, email, password FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$success = "";
$error = "";

// When form submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $old_password = $_POST["old_password"];
    $new_password = $_POST["new_password"];
    $confirm_password = $_POST["confirm_password"];

    // Update username and email
    // ✅ Only update username for the current user
if (!empty($username)) {
    $update = $conn->prepare("UPDATE users SET username=? WHERE id=?");
    $update->bind_param("si", $username, $user_id);
    $update->execute();
    $_SESSION["username"] = $username;
    $success = "Username updated successfully!";
}


    // Password update
    if (!empty($old_password) && !empty($new_password)) {
        if (password_verify($old_password, $user["password"])) {
            if ($new_password === $confirm_password) {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $updatePass = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                $updatePass->bind_param("si", $hashed, $user_id);
                $updatePass->execute();
                $success = "Password changed successfully!";
            } else {
                $error = "New passwords do not match!";
            }
        } else {
            $error = "Incorrect old password!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Profile - Skill Swap</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

  <style>
    /* ---------- Reset ---------- */
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }

    /* ---------- Animated Background ---------- */
    body {
      height: 100vh;
      background: linear-gradient(135deg, #1e3a8a, #2563eb, #60a5fa);
      background-size: 400% 400%;
      animation: gradientMove 10s ease infinite;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 20px;
      overflow: hidden;
    }
    @keyframes gradientMove {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }

    /* ---------- Floating Shapes ---------- */
    .shape {
      position: absolute;
      border-radius: 50%;
      filter: blur(90px);
      opacity: 0.6;
      animation: float 8s ease-in-out infinite;
      z-index: 0;
    }
    .shape1 { background: #60a5fa; width: 300px; height: 300px; top: -60px; left: -60px; }
    .shape2 { background: #1d4ed8; width: 250px; height: 250px; bottom: -60px; right: -60px; }
    @keyframes float {
      0%, 100% { transform: translateY(0); }
      50% { transform: translateY(-25px); }
    }

    /* ---------- Profile Card ---------- */
    .profile-card {
      background: rgba(255, 255, 255, 0.15);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, 0.25);
      border-radius: 16px;
      padding: 2.5rem 2rem;
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);
      width: 100%;
      max-width: 420px;
      z-index: 2;
      animation: fadeIn 1s ease-in-out;
      color: white;
    }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }

    h2 {
      text-align: center;
      color: white;
      font-size: 1.8rem;
      margin-bottom: 1.5rem;
      letter-spacing: 0.5px;
    }

    form { display: flex; flex-direction: column; gap: 1rem; }

    label {
      font-size: 0.9rem;
      color: #e5e5e5;
      font-weight: 500;
    }

    input[type="text"],
    input[type="email"],
    input[type="password"] {
      padding: 10px 14px;
      border: none;
      border-radius: 10px;
      font-size: 1rem;
      background: rgba(255, 255, 255, 0.85);
      transition: 0.3s ease;
      color: #333;
    }

    input:focus {
      outline: none;
      box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.3);
    }

    button {
      background: linear-gradient(135deg, #4f46e5, #9333ea);
      color: white;
      border: none;
      padding: 12px;
      border-radius: 10px;
      font-size: 1rem;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    button:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(79, 70, 229, 0.5);
      background: linear-gradient(135deg, #4338ca, #7e22ce);
    }

    .success, .error {
      text-align: center;
      padding: 10px;
      border-radius: 8px;
      font-weight: 500;
      margin-bottom: 10px;
      font-size: 0.95rem;
      backdrop-filter: blur(5px);
    }

    .success {
      background: rgba(34,197,94,0.2);
      border: 1px solid rgba(34,197,94,0.3);
      color: #d1fae5;
    }

    .error {
      background: rgba(239,68,68,0.2);
      border: 1px solid rgba(239,68,68,0.3);
      color: #fee2e2;
    }

    hr {
      border: none;
      border-top: 1px solid rgba(255,255,255,0.2);
      margin: 10px 0;
    }

    a.back-link {
      display: block;
      text-align: center;
      color: #f3f4f6;
      margin-top: 15px;
      text-decoration: underline;
      font-size: 0.95rem;
    }
    a.back-link:hover { color: #c084fc; }
  </style>
</head>

<body>
  <div class="shape shape1"></div>
  <div class="shape shape2"></div>

  <div class="profile-card">
    <h2>Edit Profile</h2>

    <?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>

    <form method="POST">
      <label>Username</label>
      <input type="text" name="username" value="<?= htmlspecialchars($user['username']); ?>" required>

      <label>Email</label>
      <input type="email" name="email" value="<?= htmlspecialchars($user['email']); ?>" required>

      <hr>

      <label>Old Password</label>
      <input type="password" name="old_password" placeholder="Enter old password">

      <label>New Password</label>
      <input type="password" name="new_password" placeholder="Enter new password">

      <label>Confirm Password</label>
      <input type="password" name="confirm_password" placeholder="Re-enter new password">

      <button type="submit">Save Changes</button>
    </form>

    <a href="index.php" class="back-link">← Back to Dashboard</a>
  </div>
</body>
</html>
