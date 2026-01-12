<?php
session_start();
require_once 'includes/db_connect.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    if ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        // Kiểm tra username/email đã tồn tại chưa
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Username or Email already exists!";
        } else {
            // Mã hóa mật khẩu
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Tạo tài khoản mới (mặc định role = user)
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'user')");
            $stmt->bind_param("sss", $username, $email, $hashed_password);

            if ($stmt->execute()) {
                $success = "Registration successful! <a href='login.php'></a>";
            } else {
                $error = "Error: " . $stmt->error;
            }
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
    <title>Register - Food Delivery</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #ff8a65;
            --secondary-color: #4a4a4a;
            --text-color: #6c6c6c;
            --bg-light: #f5f5f5;
            --bg-white: #ffffff;
            --shadow-light: 4px 4px 10px rgba(0, 0, 0, 0.1);
        }

        * {margin: 0; padding: 0; box-sizing: border-box;}
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-light);
            display: flex; justify-content: center; align-items: center;
            min-height: 100vh;
        }
        .register-container {
            background: var(--bg-white);
            padding: 40px;
            border-radius: 12px;
            box-shadow: var(--shadow-light);
            text-align: center;
            max-width: 400px;
            width: 100%;
        }
        h1 { color: var(--primary-color); margin-bottom: 20px; }
        .message { margin-bottom: 15px; font-weight: 500; }
        .error-message { color: #dc3545; }
        .success-message { color: #28a745; }
        .form-group { margin-bottom: 20px; text-align: left; }
        .form-group label { font-weight: 600; margin-bottom: 8px; display: block; }
        .form-group input {
            width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 8px;
        }
        .form-group input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(255,138,101,0.2);
            outline: none;
        }
        .btn-register {
            width: 100%; padding: 15px;
            background: var(--primary-color); color: white;
            border: none; border-radius: 8px;
            font-weight: 600; cursor: pointer;
        }
        .btn-register:hover { background: #e57352; }
        .login-link { margin-top: 20px; }
        .login-link a { color: var(--primary-color); font-weight: 600; text-decoration: none; }
        .login-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="register-container">
        <h1>Register</h1>

        <?php if (!empty($error)): ?>
            <p class="message error-message"><?= $error ?></p>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <p class="message success-message"><?= $success ?></p>
        <?php endif; ?>

        <form action="register.php" method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" 
                       value="<?= htmlspecialchars($username ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" 
                       value="<?= htmlspecialchars($email ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn-register">Register</button>
        </form>

        <div class="login-link">
            Already have an account? <a href="login.php">Login here.</a>
        </div>
    </div>
</body>
</html>
