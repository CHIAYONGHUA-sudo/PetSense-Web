<!DOCTYPE html>
<html>
<head>
    <title>PetSense Login</title>
    <style>
        body { background-color: #e6ee9c; font-family: Arial; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); text-align: center; }
        input, select { display: block; width: 100%; margin: 10px 0; padding: 10px; box-sizing: border-box; }
        button { background-color: #8bc34a; color: white; padding: 10px; width: 100%; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
        h1 { color: #558b2f; margin-top: 0; }
    </style>
</head>
<body>
    <div class="login-box">
        <h1>PetSense</h1>
        <p>Welcome back! Please login.</p>
        <!-- 表单提交到后面的 PHP 处理文件 -->
        <form action="login_process.php" method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            
            <select name="role" required>
                <option value="">-- Select Your Role --</option>
                <option value="Customer">Customer</option>
                <option value="Staff">Staff</option>
                <option value="Admin">Admin</option>
            </select>
            
            <button type="submit">Login</button>
        </form>
    </div>
</body>
</html>
