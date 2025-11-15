<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password - Skill Swap</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
body {
  font-family: 'Poppins', sans-serif;
  background: linear-gradient(135deg, #1e3a8a, #2563eb, #60a5fa);
  height: 100vh; display:flex; justify-content:center; align-items:center;
}
.container {
  background: rgba(255,255,255,0.15);
  backdrop-filter: blur(12px);
  padding: 2rem;
  border-radius: 12px;
  color: white;
  width: 350px;
  text-align:center;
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
  <h2>Forgot Password</h2>
  <p>Enter your registered email to receive a reset link.</p>

  <?php if (isset($_SESSION['msg'])): ?>
    <p style="color: #a7f3d0;"><?php echo $_SESSION['msg']; unset($_SESSION['msg']); ?></p>
  <?php endif; ?>

  <form method="POST" action="send_reset.php">
    <input type="email" name="email" placeholder="Enter your email" required>
    <button type="submit">Send Reset Link</button>
  </form>

  <p style="margin-top:10px;"><a href="login.php" style="color:#c084fc;">Back to Login</a></p>
</div>
</body>
</html>
