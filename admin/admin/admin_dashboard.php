<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
        }
        .dashboard {
            width: 90%;
            max-width: 1000px;
            margin: 50px auto;
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        h1 {
            color: #ff7043;
            margin-bottom: 30px;
        }
        .btn {
            display: inline-block;
            padding: 15px 25px;
            margin: 10px;
            background: #ff7043;
            color: white;
            text-decoration: none;
            font-weight: 600;
            border-radius: 8px;
            transition: 0.3s;
        }
        .btn:hover {
            background: #e65c2e;
        }
        .logout {
            display: inline-block;
            margin-top: 25px;
            background: #ff7043;
        }
        .logout:hover {
            background: #e65c2e;
        }
        .btn-dashboard {
    display: inline-block;
    padding: 15px 25px;
    background: #ff7043; 
    color: #fff;
    text-decoration: none;
    font-weight: 600;
    border-radius: 8px;
    transition: background 0.3s ease;
    margin: 10px; 
}
.btn-dashboard:hover {
    background: #e65c2e; 
}
    </style>
</head>
<body>
    <div class="dashboard">
        <h1>Admin Dashboard</h1>
        <a href="menu_manage.php" class="btn">📋 Manage Products</a>
        <a href="orders_manage.php" class="btn">📦 Manage Orders</a>
        <a href="contact_messages_manage.php" class="btn-dashboard">📋 Manage Contact Messages</a>
   <a href="admin_logout.php" class="btn logout">🚪 Logout</a>
    </div>
</body>
</html>