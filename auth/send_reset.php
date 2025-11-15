<?php
session_start();
include '../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    // Check if email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        // Create token and expiry
        $token = bin2hex(random_bytes(32));
        $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

        // Remove old tokens for this email
        $conn->query("DELETE FROM password_resets WHERE email = '$email'");

        // Insert new reset token
        $insert = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        $insert->bind_param("sss", $email, $token, $expires);
        $insert->execute();

        // Build reset link
        $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/skill_swap/auth/reset_password.php?token=$token";

        // Send email (using PHP mail)
        $subject = "Skill Swap Password Reset";
        $message = "Hi,\n\nClick the link below to reset your password:\n$reset_link\n\nThis link will expire in 1 hour.";
        $headers = "From: no-reply@skillswap.com";

        if (mail($email, $subject, $message, $headers)) {
            $_SESSION['msg'] = "Reset link sent to your email.";
        } else {
            $_SESSION['msg'] = "Failed to send email. Try again later.";
        }
    } else {
        $_SESSION['msg'] = "No account found with that email.";
    }

    header("Location: forgot_password.php");
    exit();
}
?>
