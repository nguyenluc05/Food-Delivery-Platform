<?php
session_start();
require_once '../../includes/db_connect.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// Lấy danh sách món ăn
$sql = "SELECT * FROM menu_items ORDER BY id DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Menu - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 90%;
            max-width: 1000px;
            margin: 30px auto;
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #ff7043;
            margin-bottom: 20px;
        }
        .btn-add {
            display: inline-block;
            padding: 10px 20px;
            margin-bottom: 15px;
            background-color: #ff7043;
            color: #fff;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
        }
        .btn-add:hover {
            background-color: #e65c2e;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        table th, table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: center;
        }
        table th {
            background-color: #ff7043;
            color: white;
        }
        a.action-link {
            color: #ff7043;
            text-decoration: none;
            margin: 0 5px;
            font-weight: 600;
        }
        a.action-link:hover {
            text-decoration: underline;
        }
        
    </style>
</head>
<body>
    <div class="container">
        <h2>Menu Management</h2>
        <p>
  
        <a href="add_menu.php" class="btn-add">+ Add New Item</a>  
        <table>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Price ($)</th>
                <th>Actions</th>
            </tr>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td>$<?php echo number_format($row['price'], 2); ?></td>

                        <td>
                            <a class="action-link" href="edit_menu.php?id=<?= $row['id'] ?>">Edit</a> | 
                            <a class="action-link" href="delete_menu.php?id=<?= $row['id'] ?>" onclick="return confirm('Are you sure you want to delete this item?');">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="4">No menu items found.</td></tr>
            <?php endif; ?>
        </table>
    </div>
    <p>
        <p>
    <a href="admin_dashboard.php" class="btn-back">⬅ Back to Dashboard</a>
</p>
<style>
.btn-back {
    display: inline-block;
    padding: 10px 18px;
    background: #ff7043;
    color: #fff;
    text-decoration: none;
    font-weight: 600;
    border-radius: 6px;
    transition: 0.3s;
}
.btn-back:hover {
    background: #e65c2e;
}
</style>  
        
</p>

<style>

</style>

</body>
</html>
