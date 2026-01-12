<?php
session_start();
require_once '../../includes/db_connect.php';

// Only admin can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $price = trim($_POST['price']);
    $restaurant_id = intval($_POST['restaurant_id']);

    if (!empty($name) && !empty($price) && $restaurant_id > 0) {
        // Get country (location) from restaurants table
        $stmt_rest = $conn->prepare("SELECT location FROM restaurants WHERE id = ?");
        $stmt_rest->bind_param("i", $restaurant_id);
        $stmt_rest->execute();
        $result_rest = $stmt_rest->get_result();
        $restaurant = $result_rest->fetch_assoc();
        $country = $restaurant['location'] ?? 'Uncategorized';
        $stmt_rest->close();

        // Insert new menu item with country
        $stmt = $conn->prepare("INSERT INTO menu_items (restaurant_id, name, price, country) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isds", $restaurant_id, $name, $price, $country);

        if ($stmt->execute()) {
            $message = "✅ New menu item added successfully!";
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $message = "⚠️ Please fill in all fields.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Menu Item</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; }
        .container { max-width: 600px; margin: 50px auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 3px 6px rgba(0,0,0,0.1); }
        h2 { color: #ff7043; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 5px; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        .btn { padding: 10px 15px; background: #ff7043; color: #fff; border: none; border-radius: 5px; cursor: pointer; }
        .btn:hover { background: #e65c2e; }
        .back-btn { display: inline-block; margin-top: 15px; padding: 10px 15px; background: #ff7043; color: #fff; text-decoration: none; border-radius: 5px; }
        .back-btn:hover { background: #e65c2e; }
        .message { margin-bottom: 15px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Add New Menu Item</h2>
        
        <?php if (!empty($message)): ?>
            <p class="message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="restaurant_id">Select Restaurant:</label>
                <select name="restaurant_id" id="restaurant_id" required>
                    <option value="">-- Choose Restaurant --</option>
                    <?php
                    $result = $conn->query("SELECT id, name FROM restaurants");
                    while ($row = $result->fetch_assoc()) {
                        echo "<option value='{$row['id']}'>{$row['name']}</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="name">Item Name:</label>
                <input type="text" name="name" id="name" required>
            </div>

            <div class="form-group">
                <label for="price">Price ($):</label>
                <input type="number" name="price" id="price" step="0.01" required>
            </div>

            <button type="submit" class="btn">Add Item</button>
        </form>

        <a href="menu_manage.php" class="back-btn">⬅ Back to Menu Management</a>
    </div>
</body>
</html>
