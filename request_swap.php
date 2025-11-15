<?php
session_start();
include 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get GET parameters
$provider_id = isset($_GET['provider_id']) ? (int)$_GET['provider_id'] : 0;
$provider_skill_id = isset($_GET['provider_skill_id']) ? (int)$_GET['provider_skill_id'] : 0;

if ($provider_id && $provider_skill_id) {
    // ✅ Check if an active (non-cancelled) request already exists
    $stmt = $conn->prepare("
        SELECT id 
        FROM requests 
        WHERE requester_id = ? 
          AND provider_id = ? 
          AND skill_id = ? 
          AND status != 'Cancelled'
    ");
    $stmt->bind_param("iii", $user_id, $provider_id, $provider_skill_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        // Already an active request
        $stmt->close();
        $_SESSION['message'] = "You already have an active request for this skill.";
    } else {
        $stmt->close();

        // ✅ Optional: delete any previously cancelled request (to keep clean)
        $delete = $conn->prepare("
            DELETE FROM requests 
            WHERE requester_id = ? 
              AND provider_id = ? 
              AND skill_id = ? 
              AND status = 'Cancelled'
        ");
        $delete->bind_param("iii", $user_id, $provider_id, $provider_skill_id);
        $delete->execute();
        $delete->close();

        // Check if a similar request already exists (not cancelled)
$check = $conn->prepare("
    SELECT id FROM requests
    WHERE requester_id = ? 
      AND provider_id = ? 
      AND skill_id = ? 
      AND status != 'Cancelled'
");
$check->bind_param("iii", $requester_id, $provider_id, $skill_id);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    // Request already exists and is not cancelled
    echo "<script>alert('You have already sent a request for this skill.'); window.location.href='requests_sent.php';</script>";
    exit();
}

        // ✅ Insert new request
        $insert = $conn->prepare("
    INSERT INTO requests (requester_id, provider_id, skill_id, status, created_at, request_type)
    VALUES (?, ?, ?, 'pending', NOW(), 'swap')
");

        $insert->bind_param("iii", $user_id, $provider_id, $provider_skill_id);

        if ($insert->execute()) {
            $_SESSION['message'] = "Request sent successfully!";
        } else {
            $_SESSION['message'] = "Failed to send request. Try again.";
        }
        $insert->close();
    }
}

// ✅ Redirect back to dashboard
header("Location: index.php");
exit();
?>
