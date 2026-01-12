<?php
session_start();
require_once '../../includes/db_connect.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Lấy thông tin món ăn
    $stmt = $conn->prepare("SELECT * FROM menu_items WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $name = $_POST['name'];
        $price = $_POST['price'];
        
        // Cập nhật món ăn
        $update = $conn->prepare("UPDATE menu_items SET name=?, price=? WHERE id=?");
        $update->bind_param("sdi", $name, $price, $id);
        if ($update->execute()) {
            header("Location: menu_manage.php");
            exit();
        } else {
            echo "Error updating record: " . $conn->error;
        }
    }
} else {
    header("Location: menu_manage.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Menu Item - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #ff8a65;
            --secondary-color: #2c3e50;
            --accent-color: #e74c3c;
            --text-color: #7f8c8d;
            --bg-light: #f9f9f9;
            --card-bg: #ffffff;
            --shadow: 0 4px 15px rgba(0,0,0,0.1);
            --gradient: linear-gradient(135deg, #ff8a65, #e74c3c);
        }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-light);
            color: var(--secondary-color);
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            max-width: 500px;
            width: 90%;
            padding: 20px;
        }
        .card {
            background: var(--card-bg);
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 30px;
            margin-bottom: 20px;
            text-align: center;
        }
        h2 {
            color: var(--primary-color);
            font-size: 28px;
            margin-bottom: 20px;
            font-weight: 700;
        }
        form label {
            display: block;
            text-align: left;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--secondary-color);
        }
        form input {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }
        form input:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        .button-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }
        .btn {
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: transform 0.2s ease, background 0.3s ease;
            text-align: center;
            border: none;
            display: inline-block;
        }
        .btn-primary {
            background: var(--primary-color);
            color: white;
        }
        .btn-primary:hover {
            background: #e65c2e;
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: #bdc3c7;
            color: var(--secondary-color);
        }
        .btn-secondary:hover {
            background: #95a5a6;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h2>Edit Menu Item</h2>
            <form method="POST">
                <label for="name">Name:</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($item['name']) ?>" required>
                <label for="price">Price:</label>
                <input type="number" id="price" name="price" value="<?= htmlspecialchars($item['price']) ?>" required>
                <div class="button-group">
                    <button type="submit" class="btn btn-primary">Update</button>
                    <a href="menu_manage.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>