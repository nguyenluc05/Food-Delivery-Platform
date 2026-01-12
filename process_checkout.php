<?php
session_start();
require_once "includes/db_connect.php";

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $full_name = $_POST['full_name'];
    $phone_number = $_POST['phone_number'];
    $delivery_address = $_POST['delivery_address'];
    $notes = $_POST['notes'];
    $total_amount = $_POST['total_amount'];
    $payment_method = $_POST['payment_method'];
    $order_details = $_POST['order_details'];
    $order_status = "pending";

    // Lưu vào bảng orders
    $sql = "INSERT INTO orders (user_id, full_name, phone_number, delivery_address, notes, total_amount, payment_method, order_details, order_status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssdsss", $user_id, $full_name, $phone_number, $delivery_address, $notes, $total_amount, $payment_method, $order_details, $order_status);

    if ($stmt->execute()) {
        // Xóa giỏ hàng sau khi đặt hàng thành công
        unset($_SESSION['cart']);
        header("Location: profile.php?success=1");
        exit();
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
