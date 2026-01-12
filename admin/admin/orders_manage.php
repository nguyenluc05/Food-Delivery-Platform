<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php");
    exit();
}

// Update trạng thái
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $status = $_POST['status'];
    $sql = "UPDATE orders SET order_status=? WHERE order_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $status, $order_id);
    $stmt->execute();
}

// Lấy danh sách đơn hàng
$sql = "SELECT * FROM orders ORDER BY created_at DESC";
$orders = $conn->query($sql);

// Lấy danh sách đánh giá
$sql_reviews = "SELECT r.*, u.username FROM reviews r JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC";
$reviews = $conn->query($sql_reviews);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Orders - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f5f5;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        h1, h2 {
            color: #ff8a65;
            font-weight: 700;
        }
        .section-title {
            margin-top: 40px;
            margin-bottom: 20px;
            text-align: center;
        }
        .card {
            background: #fff;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #ff8a65;
            color: #fff;
            font-weight: 600;
            text-transform: uppercase;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        tr:hover {
            background-color: #f1f1f1;
        }
        .btn-update {
            padding: 8px 15px;
            background: #ff7043;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn-update:hover {
            background: #e65c2e;
        }
        select {
            padding: 7px;
            border-radius: 8px;
            border: 1px solid #ccc;
        }
        .btn-back {
            display: inline-block;
            padding: 10px 18px;
            background: #ff8a65;
            color: #fff;
            text-decoration: none;
            font-weight: 600;
            border-radius: 8px;
            margin-top: 20px;
            transition: background 0.3s;
        }
        .btn-back:hover {
            background: #ca9013ff;
        }
        .rating-stars {
            color: #ffc107;
        }
        .order-details ul {
            margin: 0;
            padding-left: 20px;
        }
        .order-details ul li {
            list-style-type: disc;
            margin-bottom: 5px;
        }
        .no-records {
            text-align: center;
            padding: 20px;
            color: #7f8c8d;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <h1 class="section-title">Manage Orders</h1>
        <?php if ($orders->num_rows > 0): ?>
            <table>
                <tr>
                    <th>Order ID</th>
                    <th>Full Name</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th>Notes</th>
                    <th>Order Details</th>
                    <th>Total Amount</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                <?php while ($row = $orders->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['order_id']) ?></td>
                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                        <td><?= htmlspecialchars($row['phone_number']) ?></td>
                        <td><?= htmlspecialchars($row['delivery_address']) ?></td>
                        <td><?= htmlspecialchars($row['notes']) ?></td>
                        <td class="order-details">
                            <?php
                            $details = json_decode($row['order_details'], true);
                            if (is_array($details)) {
                                echo "<ul>";
                                foreach ($details as $item) {
                                    $name = isset($item['name']) ? $item['name'] : 'Unknown Item';
                                    $qty = isset($item['quantity']) ? $item['quantity'] : 1;
                                    echo "<li>" . htmlspecialchars($name) . " x " . intval($qty) . "</li>";
                                }
                                echo "</ul>";
                            } else {
                                echo htmlspecialchars($row['order_details']);
                            }
                            ?>
                        </td>
                        <td><?= number_format($row['total_amount'], 2) ?> VND</td>
                        <td><?= ucfirst($row['order_status']) ?></td>
                        <td>
                            <form method="POST">
                                <input type="hidden" name="order_id" value="<?= $row['order_id'] ?>">
                                <select name="status">
                                    <option value="pending" <?= $row['order_status']=='pending'?'selected':'' ?>>Pending</option>
                                    <option value="confirmed" <?= $row['order_status']=='confirmed'?'selected':'' ?>>Confirmed</option>
                                    <option value="delivered" <?= $row['order_status']=='delivered'?'selected':'' ?>>Delivered</option>
                                    <option value="canceled" <?= $row['order_status']=='canceled'?'selected':'' ?>>Canceled</option>
                                </select>
                                <button type="submit" name="update_status" class="btn-update">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <div class="no-records">No orders found.</div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2 class="section-title">Customer Reviews</h2>
        <?php if ($reviews->num_rows > 0): ?>
            <table>
                <tr>
                    <th>Order ID</th>
                    <th>User</th>
                    <th>Rating</th>
                    <th>Comment</th>
                    <th>Date</th>
                </tr>
                <?php while ($review_row = $reviews->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($review_row['order_id']) ?></td>
                        <td><?= htmlspecialchars($review_row['username']) ?></td>
                        <td>
                            <span class="rating-stars">
                                <?php for ($i = 0; $i < $review_row['rating']; $i++): ?>
                                    &#9733;
                                <?php endfor; ?>
                            </span>
                        </td>
                        <td><?= nl2br(htmlspecialchars($review_row['comment'])) ?></td>
                        <td><?= htmlspecialchars($review_row['created_at']) ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <div class="no-records">No reviews have been submitted yet.</div>
        <?php endif; ?>
    </div>

    <p style="text-align: center;">
        <a href="admin_dashboard.php" class="btn-back">⬅ Back to Dashboard</a>
    </p>
</div>
</body>
</html>
<?php
$orders->close();
$reviews->close();
$conn->close();
?>