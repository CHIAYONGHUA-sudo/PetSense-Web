<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetSense Login</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .signup-link {
            text-align: left;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1>PetSense</h1>
        <p>Welcome back! Please login.</p>
        <!-- 表单提交到后面的 PHP 处理文件 -->
        <form action="../login_process.php" method="POST">
            <input type="text" name="username" placeholder="Username" autocomplete="username" required>
            <input type="password" name="password" placeholder="Password" autocomplete="current-password" required>

            <button type="submit">Login</button>
        </form>
        <div class="signup-link">
            Does not have an account? <a href="signup.php">Sign Up</a>
        </div>
    </div>
    <?php include '../includes/popup.php'; ?>
</body>
</html>
