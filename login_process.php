<?php
session_start();
// Example authentication (replace with database logic)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];
    // Dummy check (replace with actual database validation)
    if ($username === "test" && $password === "pass") {
        $_SESSION['username'] = $username;
        header("Location: index.php");
        exit();
    } else {
        echo "Invalid credentials";
    }
}
?>