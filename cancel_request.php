<?php
session_start();
include 'includes/db_connect.php';
if (isset($_POST['request_id']) && isset($_SESSION['user_id'])) {
  $stmt = $conn->prepare("DELETE FROM requests WHERE id = ? AND requester_id = ?");


  $stmt->bind_param("ii", $_POST['request_id'], $_SESSION['user_id']);
  if ($stmt->execute()) {
    $_SESSION['message'] = 'Request cancelled successfully!';
  }
  $stmt->close();
}
header("Location: requests_sent.php");
exit();
?>