<?php
session_start();

// Reset login attempts tracking
$_SESSION["login_attempts"] = 0;
$_SESSION["show_forgot_password"] = false;

// Clear all session data
session_unset();
session_destroy();

// Redirect to login page (recommended) or home
header("Location: /skill_swap/auth/login.php");
exit();
?>
