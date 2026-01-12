<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php");
    exit();
}

// Xử lý xóa tin nhắn
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_message'])) {
    $message_id_to_delete = $_POST['message_id'];
    $sql_delete = "DELETE FROM contact_messages WHERE id = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    $stmt_delete->bind_param("i", $message_id_to_delete);
    $stmt_delete->execute();
    $stmt_delete->close();
    header("Location: contact_messages_manage.php");
    exit();
}

// Lấy danh sách tin nhắn từ cơ sở dữ liệu
$sql = "SELECT * FROM contact_messages ORDER BY created_at DESC";
$messages = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Message Management - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f5f5f5; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: auto; }
        h1 { color: #ff8a65; text-align: center; }
        table { width: 100%; border-collapse: collapse; background: #fff; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: left; vertical-align: top; }
        th { background: #ff7043; color: #fff; font-weight: 600; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        .btn-delete {
            background: #e74c3c;
            color: #fff;
            border: none;
            padding: 8px 12px;
            cursor: pointer;
            border-radius: 5px;
            font-size: 14px;
            transition: background 0.3s;
        }
        .btn-delete:hover { background: #c0392b; }
        .btn-back {
            display: inline-block;
            padding: 10px 18px;
            background: #ff7043;
            color: #fff;
            text-decoration: none;
            font-weight: 600;
            border-radius: 5px;
            margin-top: 20px;
        }
        .btn-back:hover { background: #e65c2e; }
    </style>
</head>
<body>

<div class="container">
    <h1>Manage Contact Messages</h1>
    
    <?php if ($messages->num_rows > 0): ?>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Sender</th>
                <th>Email</th>
                <th>Message content</th>
                <th>Time</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $messages->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['id']) ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td><?= nl2br(htmlspecialchars($row['message'])) ?></td>
                <td><?= htmlspecialchars($row['created_at']) ?></td>
                <td>
                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this message?');">
                        <input type="hidden" name="message_id" value="<?= htmlspecialchars($row['id']) ?>">
                        <button type="submit" name="delete_message" class="btn-delete">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p>There are no messages at the moment.</p>
    <?php endif; ?>

    <p>
        <a href="admin_dashboard.php" class="btn-back">⬅ Back to admin page</a>
    </p>
</div>

</body>
</html>