<?php
session_start();
include '../includes/db_connect.php';

$token = $_GET['token'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'];
    $new_pass = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("SELECT email, expires_at FROM password_resets WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if (strtotime($row['expires_at']) > time()) {
            $email = $row['email'];

            // Update user password
            $update = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
            $update->bind_param("ss", $new_pass, $email);
            $update->execute();

            // Delete used token
            $conn->prepare("DELETE FROM password_resets WHERE email = ?")->bind_param("s", $email)->execute();

            $_SESSION['msg'] = "Password reset successful! You can now log in.";
            header("Location: login.php");
            exit();
        } else {
            $_SESSION['msg'] = "Reset link has expired.";
        }
    } else {
        $_SESSION['msg'] = "Invalid reset link.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password</title>
<style>
body {
  font-family: 'Poppins', sans-serif;
  background: linear-gradient(135deg, #2563eb, #60a5fa);
  height: 100vh; display:flex; justify-content:center; align-items:center;
}
.container {
  background: rgba(255,255,255,0.15);
  backdrop-filter: blur(12px);
  padding: 2rem; border-radius: 12px; color: white;
  width: 350px; text-align:center;
}
input {
  width:100%; padding:10px; border:none; border-radius:8px; margin:10px 0;
}
button {
  width:100%; padding:10px; background:#4f46e5; border:none; color:white; border-radius:8px;
  cursor:pointer;
}
button:hover { background:#4338ca; }
</style>
</head>
<body>
<div class="container">
  <h2>Reset Password</h2>

  <?php if (isset($_SESSION['msg'])): ?>
    <p><?php echo $_SESSION['msg']; unset($_SESSION['msg']); ?></p>
  <?php endif; ?>

  <form method="POST">
    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
    <input type="password" name="password" placeholder="Enter new password" required>
    <button type="submit">Reset Password</button>
  </form>
</div>
</body>
</html>
