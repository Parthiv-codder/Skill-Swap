<?php
session_start();
include '../includes/db_connect.php'; // adjust path if needed

$message = '';
$message_type = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        // Email already registered
        $message = "Email already registered!";
        $message_type = "error";
    } else {
        // Insert new user
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $email, $hashed_password);

        if ($stmt->execute()) {
            $message = "Registration successful! Redirecting to login...";
            $message_type = "success";

            // Auto redirect after 2 seconds
            echo "<meta http-equiv='refresh' content='2;url=login.php'>";
        } else {
            $message = "Error: Something went wrong. Please try again.";
            $message_type = "error";
        }
    }

    $stmt->close();
    $conn->close();
}

// Include HTML page
include 'register.html';
?>
