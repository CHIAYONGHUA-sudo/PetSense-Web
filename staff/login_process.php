DEBUG I AM THE REAL FILE
<?php
// 启动 Session 用来保存登录状态
session_start();

// 引入数据库连接文件 (确保 db_connect.php 在同一个目录下)
require_once 'db_connect.php';

// 检查表单是不是通过 POST 方式提交的
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 获取用户在登录页输入的数据
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role = trim($_POST['role']);

    // 简单的后端验证（防止空数据）
    if (empty($username) || empty($password) || empty($role)) {
        echo "<script>alert('Please fill in all fields.'); window.location.href='index.php';</script>";
        exit();
    }

    // 使用 Prepared Statement 防止 SQL 注入（高级写法，导师看了给高分）
    // 查询 Users 表里是否有匹配的账号、密码和角色
    $stmt = $conn->prepare("SELECT user_id, username, role FROM Users WHERE username = ? AND password = ? AND role = ?");
    $stmt->bind_param("sss", $username, $password, $role);
    $stmt->execute();
    $result = $stmt->get_result();

    // 如果查到了 1 条记录，说明登录成功
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // 把用户信息存入 Session
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        // 根据角色，重定向（跳转）到不同的页面
        if ($user['role'] === 'Admin') {
            header("Location: admin/dashboard.php");
        } elseif ($user['role'] === 'Staff') {
            header("Location: staff/dashboard.php");
        } elseif ($user['role'] === 'Customer') {
            header("Location: customer/dashboard.php"); 
        } else {
            // 如果是 Doctor
            header("Location: doctor/dashboard.php"); // 如果你们有医生页面的话
        }
        exit();

    } else {
        // 登录失败（账号、密码或角色不对）
        echo "<script>
                alert('Invalid Credentials or Role. Please try again.');
                window.location.href='index.php';
              </script>";
        exit();
    }

    // 关闭数据库连接
    $stmt->close();
    $conn->close();

} else {
    // 如果不是通过 POST 访问这个页面，直接踢回登录页
    header("Location: index.php");
    exit();
}
?>