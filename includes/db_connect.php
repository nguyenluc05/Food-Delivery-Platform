<?php
// Tắt báo cáo lỗi session_start để tránh lỗi khi session đã active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$servername = "localhost";
$username = "root"; // Thay bằng username của bạn
$password = "";     // Thay bằng password của bạn
$dbname = "food_delivery"; // Thay bằng tên database của bạn

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>