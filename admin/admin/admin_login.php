<?php
session_start();
$db_connect_path = __DIR__ . '/../../includes/db_connect.php';
if (!file_exists($db_connect_path)) {
    die("Database connection file not found at: $db_connect_path");
}
require_once $db_connect_path;

// Kiểm tra quyền admin
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'admin') {
    header("Location: admin_dashboard.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Lấy thông tin user từ DB
    $sql = "SELECT id, username, password, email, role FROM users WHERE email = ? AND role = 'admin'";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        $error = "Prepare failed: " . $conn->error;
    } else {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $admin = $result->fetch_assoc();

            // Kiểm tra mật khẩu
            if (password_verify($password, $admin['password'])) {
                $_SESSION['user_id'] = $admin['id'];
                $_SESSION['username'] = $admin['username'];
                $_SESSION['email'] = $admin['email'];
                $_SESSION['role'] = $admin['role'];
                error_log("Admin login successful for user_id: " . $admin['id'] . " at " . date('Y-m-d H:i:s'));
                header("Location: admin_dashboard.php");
                exit();
            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "No Admin Access";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #ff8a65;
            --secondary-color: #4a4a4a;
            --text-color: #6c6c6c;
            --bg-light: #f5f5f5;
            --bg-white: #ffffff;
            --shadow-light: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-light);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .login-container {
            background: var(--bg-white);
            padding: 40px;
            border-radius: 16px;
            box-shadow: var(--shadow-light);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        h2 {
            color: var(--primary-color);
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
            text-align: left; /* Changed to center align the form group */
        }
        .form-group label {
            font-weight: 500;
            color: #333;
            display: block;
            margin-bottom: 8px;
        }
        .form-group input {
            width: 80%; /* Reduced width to shorten the field */
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 16px;
            margin: 0 auto; /* Centered the input field */
            display: block; /* Ensures proper centering */
        }
        .login-button {
            width: 50%;
            padding: 14px;
            background: var(--primary-color);
            color: var(--bg-white);
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 15px;
            transition: background 0.3s;
        }
        .login-button:hover {
            background: #e57352; /* Slightly darker orange on hover */
        }
        .error-message {
            color: var(--primary-color); /* Changed to match the orange theme */
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Admin Login</h2>
        <?php if (!empty($error)): ?>
            <p class="error-message"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form method="POST" action="">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="Admin email" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Password" required>
            </div>
            <button type="submit" class="login-button">Login</button>
        </form>
    </div>
</body>
</html>
<?php
$conn->close();
?>