<?php
session_start();
require_once 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success_message = '';

// --- Xử lý cập nhật thông tin ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_username = trim($_POST['username']);
    $new_email    = trim($_POST['email']);
    $new_phone    = trim($_POST['phone']);
    $new_address  = trim($_POST['address']);

    $check_sql = "SELECT id FROM users WHERE username = ? AND id != ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("si", $new_username, $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        $error = "Username '$new_username' is already taken by another user.";
    } else {
        $sql_update = "UPDATE users SET username=?, email=?, phone=?, address=? WHERE id=?";
        $stmt_update = $conn->prepare($sql_update);
        if ($stmt_update === false) {
            $error = "Prepare failed: " . $conn->error;
        } else {
            $stmt_update->bind_param("ssssi", $new_username, $new_email, $new_phone, $new_address, $user_id);
            if ($stmt_update->execute()) {
                $_SESSION['username'] = $new_username;
                header("Location: profile.php");
                exit();
            } else {
                $error = "Update failed: " . $stmt_update->error;
            }
            $stmt_update->close();
        }
    }
    $check_stmt->close();
}

// --- Xử lý upload ảnh đại diện ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_avatar'])) {
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
        $target_dir = "uploads/profile_pictures/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_info = pathinfo($_FILES['profile_picture']['name']);
        $file_extension = strtolower($file_info['extension']);
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($file_extension, $allowed_extensions)) {
            $error = "Invalid file type. Only JPG, JPEG, PNG, and GIF are allowed.";
        } else {
            $new_file_name = uniqid() . "." . $file_extension;
            $target_file = $target_dir . $new_file_name;

            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_file)) {
                $sql_old_pic = "SELECT profile_picture FROM users WHERE id = ?";
                $stmt_old_pic = $conn->prepare($sql_old_pic);
                $stmt_old_pic->bind_param("i", $user_id);
                $stmt_old_pic->execute();
                $old_pic_result = $stmt_old_pic->get_result();
                $old_pic_row = $old_pic_result->fetch_assoc();
                $old_pic_name = $old_pic_row['profile_picture'];

                if ($old_pic_name && $old_pic_name !== 'default_profile.png' && file_exists($target_dir . $old_pic_name)) {
                    unlink($target_dir . $old_pic_name);
                }

                $sql_update_pic = "UPDATE users SET profile_picture = ? WHERE id = ?";
                $stmt_update_pic = $conn->prepare($sql_update_pic);
                $stmt_update_pic->bind_param("si", $new_file_name, $user_id);
                if ($stmt_update_pic->execute()) {
                    $success_message = "Profile picture updated successfully!";
                } else {
                    $error = "Failed to update profile picture in database.";
                }
                $stmt_update_pic->close();
            } else {
                $error = "Failed to upload file.";
            }
        }
    } else {
        $error = "Please select a file to upload.";
    }
}

// --- Xử lý đổi mật khẩu ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Lấy mật khẩu hiện tại từ DB
    $sql_check_pass = "SELECT password FROM users WHERE id = ?";
    $stmt_check_pass = $conn->prepare($sql_check_pass);
    $stmt_check_pass->bind_param("i", $user_id);
    $stmt_check_pass->execute();
    $result_pass = $stmt_check_pass->get_result();
    $user_pass = $result_pass->fetch_assoc();

    if (!password_verify($current_password, $user_pass['password'])) {
        $error = "Current password is not correct.";
    } elseif ($new_password !== $confirm_password) {
        $error = "New password and confirm password do not match.";
    } else {
        // Cập nhật mật khẩu mới
        $new_password_hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $sql_update_pass = "UPDATE users SET password = ? WHERE id = ?";
        $stmt_update_pass = $conn->prepare($sql_update_pass);
        $stmt_update_pass->bind_param("si", $new_password_hashed, $user_id);
        if ($stmt_update_pass->execute()) {
            $success_message = "Password updated successfully!";
        } else {
            $error = "Failed to update password.";
        }
        $stmt_update_pass->close();
    }
    $stmt_check_pass->close();
}

// --- Xử lý gửi đánh giá ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_rating'])) {
    $order_id_to_rate = $_POST['order_id'];
    $rating = $_POST['rating'];
    $comment = $_POST['comment'];

    // Kiểm tra và insert đánh giá
    $sql_insert_review = "INSERT INTO reviews (order_id, user_id, rating, comment) VALUES (?, ?, ?, ?)";
    $stmt_insert_review = $conn->prepare($sql_insert_review);
    if ($stmt_insert_review === false) {
        $error = "Prepare failed: " . $conn->error;
    } else {
        $stmt_insert_review->bind_param("iiis", $order_id_to_rate, $user_id, $rating, $comment);
        if ($stmt_insert_review->execute()) {
            // Cập nhật trạng thái đơn hàng đã được đánh giá
            $sql_update_order = "UPDATE orders SET is_rated = TRUE WHERE order_id = ? AND user_id = ?";
            $stmt_update_order = $conn->prepare($sql_update_order);
            $stmt_update_order->bind_param("ii", $order_id_to_rate, $user_id);
            $stmt_update_order->execute();
            $stmt_update_order->close();
            $success_message = "Thank you for your review!";
        } else {
            $error = "Failed to submit review.";
        }
        $stmt_insert_review->close();
    }
    // Gửi phản hồi JSON
    header('Content-Type: application/json');
    echo json_encode(['success' => !empty($success_message), 'message' => $success_message, 'error' => $error]);
    exit();
}

// --- Xử lý xóa đơn hàng ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    $order_id_to_delete = $_POST['order_id'];
    $conn->begin_transaction();
    try {
        // Xóa đánh giá liên quan trước
        $sql_delete_reviews = "DELETE FROM reviews WHERE order_id = ? AND user_id = ?";
        $stmt_delete_reviews = $conn->prepare($sql_delete_reviews);
        if ($stmt_delete_reviews === false) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        $stmt_delete_reviews->bind_param("ii", $order_id_to_delete, $user_id);
        $stmt_delete_reviews->execute();
        $stmt_delete_reviews->close();

        // Sau đó xóa đơn hàng từ bảng `orders`
        $sql_delete_order = "DELETE FROM orders WHERE order_id = ? AND user_id = ? AND order_status IN ('delivered', 'canceled', 'rated')";
        $stmt_delete_order = $conn->prepare($sql_delete_order);
        if ($stmt_delete_order === false) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        $stmt_delete_order->bind_param("ii", $order_id_to_delete, $user_id);
        if ($stmt_delete_order->execute()) {
            if ($conn->affected_rows > 0) {
                $conn->commit();
                $success_message = "Order deleted successfully!";
            } else {
                $conn->rollback();
                $error = "No orders found to delete or orders are not eligible.";
            }
        } else {
            throw new Exception("Delete failed: " . $stmt_delete_order->error);
        }
        $stmt_delete_order->close();
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Delete failed order: " . $e->getMessage();
    }
}


// --- Lấy thông tin user (bao gồm ảnh) ---
$sql_user = "SELECT username, email, phone, address, profile_picture FROM users WHERE id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$user = $stmt_user->get_result()->fetch_assoc();
$profile_picture = $user['profile_picture'] ?? 'default_profile.png';


// --- Lấy các đơn hàng đang chờ xử lý của user ---
$sql_pending = "SELECT * FROM orders WHERE user_id = ? AND order_status IN ('pending', 'confirmed') ORDER BY created_at DESC";
$stmt_pending = $conn->prepare($sql_pending);
$stmt_pending->bind_param("i", $user_id);
$stmt_pending->execute();
$pending_orders = $stmt_pending->get_result();

// --- Lấy các đơn hàng đã hoàn thành của user ---
$sql_completed = "SELECT * FROM orders WHERE user_id = ? AND order_status IN ('delivered', 'canceled') ORDER BY created_at DESC";
$stmt_completed = $conn->prepare($sql_completed);
$stmt_completed->bind_param("i", $user_id);
$stmt_completed->execute();
$completed_orders = $stmt_completed->get_result();

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profile - Food Delivery</title>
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
    }
    .container {
        max-width: 1200px;
        margin: 40px auto;
        padding: 0 20px;
    }
    .profile-header {
        background: var(--gradient);
        color: white;
        padding: 30px;
        border-radius: 15px;
        margin-bottom: 30px;
        box-shadow: var(--shadow);
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    @media (min-width: 768px) {
        .profile-header {
            flex-direction: row;
            text-align: left;
            justify-content: space-between;
        }
    }
    .profile-info-container {
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    .profile-content {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 100%;
    }
    @media (min-width: 768px) {
        .profile-content {
            flex-direction: row;
            align-items: center;
            gap: 40px;
        }
    }
    .profile-picture {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid white;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.2);
        margin-bottom: 20px;
    }
    @media (min-width: 768px) {
        .profile-picture {
            margin-bottom: 0;
        }
    }
    .profile-details {
        flex-grow: 1;
    }
    .profile-details h1 {
        margin: 0 0 10px;
        font-size: 28px;
        font-weight: 700;
    }
    .profile-details p {
        margin: 5px 0;
        font-size: 16px;
    }
    .home-button {
        display: inline-block;
        padding: 12px 25px;
        background: var(--primary-color);
        color: white;
        text-decoration: none;
        border-radius: 10px;
        font-weight: 600;
        transition: background-color 0.3s ease, transform 0.2s ease;
        margin-top: 20px;
        display: block;
        text-align: center;
    }
    .home-button:hover {
        background: #e65c2e;
        transform: translateY(-2px);
    }
    .orders-section, .update-section, .password-section {
        background: var(--card-bg);
        border-radius: 15px;
        box-shadow: var(--shadow);
        padding: 20px;
        margin-bottom: 30px;
    }
    h2 {
        color: var(--primary-color);
        font-size: 24px;
        margin-bottom: 20px;
        font-weight: 600;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        background: var(--card-bg);
    }
    th, td {
        padding: 15px;
        border-bottom: 1px solid #eee;
        text-align: left;
        font-size: 14px;
    }
    th {
        background: var(--primary-color);
        color: white;
        font-weight: 600;
    }
    tr:hover {
        background-color: #f8f8f8;
    }
    .order-details ul {
        margin: 0;
        padding-left: 20px;
        color: var(--text-color);
    }
    .order-details ul li {
        list-style-type: disc;
        margin-bottom: 5px;
    }
    .no-orders {
        text-align: center;
        padding: 40px;
        color: var(--text-color);
        font-size: 16px;
    }
    form input[type="text"], form input[type="email"], form textarea, form input[type="password"] {
        width: 100%;
        padding: 10px;
        margin-bottom: 15px;
        border: 1px solid #ccc;
        border-radius: 8px;
        box-sizing: border-box;
    }
    form button, .upload-button, .btn-rate {
        padding: 8px 16px;
        background: var(--primary-color);
        color: white;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s;
    }
    form button:hover, .upload-button:hover, .btn-rate:hover {
        background: #f07f5aff;
    }
    .upload-button-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
    }
    @media (min-width: 768px) {
        .upload-button-container {
            flex-direction: row;
        }
    }
    .error-message, .success-message {
        margin-bottom: 15px;
        text-align: center;
        padding: 10px;
        border-radius: 8px;
    }
    .error-message {
        color: var(--accent-color);
        background: #fdd;
    }
    .success-message {
        color: #27ae60;
        background: #e8f9e8;
    }
    .btn-delete {
        background-color: var(--accent-color);
        padding: 8px 12px;
        color: white;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 500;
        transition: background-color 0.3s;
    }
    .btn-delete:hover {
        background-color: #c0392b;
    }
    
    /* Modal styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 1;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0,0,0,0.4);
        padding-top: 60px;
    }
    .modal-content {
        background-color: #fefefe;
        margin: 5% auto;
        padding: 20px;
        border: 1px solid #888;
        width: 80%;
        max-width: 500px;
        border-radius: 15px;
        position: relative;
    }
    .close-button {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
    }
    .close-button:hover,
    .close-button:focus {
        color: black;
        text-decoration: none;
        cursor: pointer;
    }
    .rating-stars {
        display: flex;
        justify-content: center;
        margin-bottom: 15px;
    }
    .rating-stars input[type="radio"] {
        display: none;
    }
    .rating-stars label {
        font-size: 30px;
        color: #ccc;
        cursor: pointer;
        transition: color 0.2s;
        margin: 0 5px;
    }
    .rating-stars label:hover,
    .rating-stars label:hover ~ label,
    .rating-stars input[type="radio"]:checked ~ label {
        color: #ffc107;
    }
</style>
</head>
<body>
<div class="container">
    <div class="profile-header">
        <div class="profile-content">
            <div class="profile-info-container">
                <img class="profile-picture" src="uploads/profile_pictures/<?php echo htmlspecialchars($profile_picture); ?>" alt="Profile Picture">
                <form action="" method="post" enctype="multipart/form-data">
                    <input type="file" name="profile_picture" id="profile_picture" style="display: none;" onchange="document.getElementById('file-name').innerHTML = this.files[0].name;">
                    <div class="upload-button-container">
                        <label for="profile_picture" class="upload-button" style="background-color: #2c3e50; cursor: pointer;">Choose File</label>
                        <span id="file-name" style="color: white;">No file chosen</span>
                        <button type="submit" name="upload_avatar" class="upload-button">Upload</button>
                    </div>
                </form>
            </div>
            <div class="profile-details">
                <h1>Profile</h1>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                <p><strong>Phone:</strong> <?php echo htmlspecialchars($user['phone']); ?></p>
                <p><strong>Address:</strong> <?php echo htmlspecialchars($user['address']); ?></p>
            </div>
        </div>
    </div>
    
    <div class="update-section">
        <h2>Update Profile</h2>
        <?php if (isset($error) && !empty($error)): ?>
            <p class="error-message"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <?php if (isset($success_message) && !empty($success_message)): ?>
            <p class="success-message"><?= htmlspecialchars($success_message) ?></p>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="update_profile" value="1">
            <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
            <textarea name="address" rows="3" required><?php echo htmlspecialchars($user['address']); ?></textarea>
            <button type="submit" name="update_profile">Update</button>
        </form>
    </div>

    <div class="password-section">
        <h2>Change Password</h2>
        <form method="post">
            <input type="hidden" name="change_password" value="1">
            <input type="password" name="current_password" placeholder="Current Password" required>
            <input type="password" name="new_password" placeholder="New Password" required>
            <input type="password" name="confirm_password" placeholder="Confirm New Password" required>
            <button type="submit">Change Password</button>
        </form>
    </div>

    <div class="orders-section">
        <h2>Pending Orders</h2>
        <?php if ($pending_orders->num_rows > 0): ?>
        <table>
            <tr>
                <th>Full Name</th>
                <th>Phone Number</th>
                <th>Delivery Address</th>
                <th>Notes</th>
                <th>Order Details</th>
                <th>Total Amount</th>
                <th>Payment Method</th>
                <th>Status</th>
                <th>Created At</th>
            </tr>
            <?php while ($row = $pending_orders->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                <td><?php echo htmlspecialchars($row['phone_number']); ?></td>
                <td><?php echo htmlspecialchars($row['delivery_address']); ?></td>
                <td><?php echo htmlspecialchars($row['notes']); ?></td>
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
                <td><?php echo number_format($row['total_amount'], 2); ?> VND</td>
                <td><?php echo htmlspecialchars($row['payment_method']); ?></td>
                <td><?php echo htmlspecialchars($row['order_status']); ?></td>
                <td><?php echo htmlspecialchars($row['created_at']); ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
        <?php else: ?>
        <div class="no-orders">You have no pending orders.</div>
        <?php endif; ?>
    </div>

    <div class="orders-section">
        <h2>Order History</h2>
        <?php if ($completed_orders->num_rows > 0): ?>
        <table>
            <tr>
                <th>Full Name</th>
                <th>Delivery Address</th>
                <th>Order Details</th>
                <th>Total Amount</th>
                <th>Status</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
            <?php while ($row = $completed_orders->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                <td><?php echo htmlspecialchars($row['delivery_address']); ?></td>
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
                <td><?php echo number_format($row['total_amount'], 2); ?> VND</td>
                <td><?php echo htmlspecialchars($row['order_status']); ?></td>
                <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                <td>
                    <?php if ($row['order_status'] === 'delivered' && !$row['is_rated']): ?>
                        <button class="btn-rate" onclick="openRatingModal(<?php echo $row['order_id']; ?>)">Rate</button>
                    <?php endif; ?>
                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this order history?');">
                        <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($row['order_id']); ?>">
                        <button type="submit" name="delete_order" class="btn-delete">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
        <?php else: ?>
        <div class="no-orders">You have no completed orders yet.</div>
        <?php endif; ?>
    </div>

    <a href="index.php" class="home-button">Go Back to Home</a>
</div>

<div id="ratingModal" class="modal">
    <div class="modal-content">
        <span class="close-button">&times;</span>
        <h2>Rate Your Order</h2>
        <form id="rateForm" method="post">
            <input type="hidden" name="submit_rating" value="1">
            <input type="hidden" name="order_id" id="modal_order_id">
            <div class="rating-stars">
                <input type="radio" id="star5" name="rating" value="5" required><label for="star5" title="5 stars">&#9733;</label>
                <input type="radio" id="star4" name="rating" value="4"><label for="star4" title="4 stars">&#9733;</label>
                <input type="radio" id="star3" name="rating" value="3"><label for="star3" title="3 stars">&#9733;</label>
                <input type="radio" id="star2" name="rating" value="2"><label for="star2" title="2 stars">&#9733;</label>
                <input type="radio" id="star1" name="rating" value="1"><label for="star1" title="1 star">&#9733;</label>
            </div>
            <textarea name="comment" rows="4" placeholder="Your review..." style="width: 100%; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 8px;"></textarea>
            <button type="submit">Submit Review</button>
        </form>
    </div>
</div>

<script>
    // Get the modal
    const modal = document.getElementById('ratingModal');
    const closeBtn = document.querySelector('.close-button');

    // Function to open the modal
    function openRatingModal(orderId) {
        document.getElementById('modal_order_id').value = orderId;
        modal.style.display = 'block';
    }

    // When the user clicks on <span> (x), close the modal
    closeBtn.onclick = function() {
        modal.style.display = 'none';
    }

    // When the user clicks anywhere outside of the modal, close it
    window.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }

    // Handle form submission for rating
    document.getElementById('rateForm').onsubmit = function(event) {
        event.preventDefault();
        const form = event.target;
        const formData = new FormData(form);

        fetch('profile.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                // Reload the page to show the updated data
                window.location.reload();
            } else {
                alert(data.error || data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while submitting your review.');
        });
    };
</script>

</body>
</html>
<?php
$stmt_pending->close();
$stmt_completed->close();
$stmt_user->close();
$conn->close();
?>