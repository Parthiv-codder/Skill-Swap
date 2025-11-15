<?php
$host = 'YOUR_HOST';
$user = 'YOUR_DB_USER';
$password = 'YOUR_PASSWORD';
$database = 'YOUR_DATABASE';


$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
