<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

include '../includes/db_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 1) {
        $stmt->bind_result($id, $username, $hashed_password);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            // ✅ Successful login
            $_SESSION["user_id"] = $id;
            $_SESSION["username"] = $username;
            $_SESSION["login_attempts"] = 0;
            $_SESSION["show_forgot_password"] = false;
            header("Location: /skill_swap/index.php");
            exit();
        } else {
            // ❌ Wrong password
            $_SESSION["login_attempts"] = ($_SESSION["login_attempts"] ?? 0) + 1;
            if ($_SESSION["login_attempts"] >= 3) {
                $_SESSION["show_forgot_password"] = true;
            }
            $_SESSION['error'] = "Invalid password.";
            header("Location: /skill_swap/auth/login.php");
            exit();
        }
    } else {
        // ❌ Email not found
        $_SESSION['error'] = "No account found with that email.";
        $_SESSION["login_attempts"] = ($_SESSION["login_attempts"] ?? 0) + 1;
        if ($_SESSION["login_attempts"] >= 3) {
            $_SESSION["show_forgot_password"] = true;
        }
        header("Location: /skill_swap/auth/login.php");
        exit();
    }

    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login - Skill Swap</title>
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

    .shape { position: absolute; border-radius: 50%; filter: blur(90px); opacity: 0.6; animation: float 8s ease-in-out infinite; z-index: 0; }
    .shape1 { background: #60a5fa; width: 300px; height: 300px; top: -60px; left: -60px; }
    .shape2 { background: #1d4ed8; width: 250px; height: 250px; bottom: -60px; right: -60px; }
    @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-25px); } }

    .container {
      background: rgba(255, 255, 255, 0.15);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, 0.25);
      border-radius: 16px;
      padding: 2.5rem 2rem;
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);
      width: 100%;
      max-width: 400px;
      z-index: 2;
      animation: fadeIn 1s ease-in-out;
    }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }

    h2 { text-align: center; color: white; font-size: 1.8rem; margin-bottom: 1.5rem; letter-spacing: 0.5px; }
    form { display: flex; flex-direction: column; gap: 1rem; }
    label { font-size: 0.9rem; color: #e5e5e5; font-weight: 500; }
    input {
      padding: 10px 14px;
      border: none;
      border-radius: 10px;
      font-size: 1rem;
      background: rgba(255, 255, 255, 0.85);
      transition: 0.3s ease;
    }
    input:focus { outline: none; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.3); }
    button {
      background: linear-gradient(135deg, #4f46e5, #9333ea);
      color: white; border: none; padding: 12px; border-radius: 10px; font-size: 1rem;
      cursor: pointer; transition: all 0.3s ease;
    }
    button:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(79, 70, 229, 0.5);
      background: linear-gradient(135deg, #4338ca, #7e22ce);
    }
    p { text-align: center; margin-top: 1.2rem; color: #f3f4f6; }
    a { color: #fff; font-weight: 600; text-decoration: underline; transition: color 0.3s; }
    a:hover { color: #c084fc; }
    .error-message {
      text-align: center;
      background: rgba(255, 0, 0, 0.2);
      border: 1px solid rgba(255, 0, 0, 0.3);
      padding: 10px; border-radius: 8px; color: #fee2e2;
      margin-bottom: 1rem; font-size: 0.95rem;
      backdrop-filter: blur(5px);
    }
    @media (max-width: 480px) { .container { padding: 2rem 1.5rem; } }
  </style>
</head>

<body>
  <div class="shape shape1"></div>
  <div class="shape shape2"></div>

  <div class="container">
    <h2>Login</h2>

    <?php if (isset($_SESSION['error'])): ?>
      <div class="error-message"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <form action="login.php" method="POST">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" placeholder="Enter your email" required>

      <label for="password">Password</label>
      <input type="password" id="password" name="password" placeholder="Enter your password" required>

      <button type="submit">Login</button>

      <!-- 👇 Forgot Password appears after 3 failed attempts -->
      <?php if (!empty($_SESSION["show_forgot_password"])): ?>
        <div style="margin-top: 12px; text-align:center;">
          <a href="forgot_password.php" style="color: #c084fc;">Forgot your password?</a>
        </div>
      <?php endif; ?>
    </form>

    <p>Don't have an account? <a href="/skill_swap/auth/register.html">Sign Up</a></p>
  </div>
</body>
</html>
