<?php
// 开启 Session（用来验证员工是否登录）
session_start();

// 如果没登录，或者角色不是 Staff，就踢回首页
// (测试阶段你可以先把这几行注释掉，免得进不去)
/*
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'Staff') {
    header("Location: ../index.php");
    exit();
}
*/
?>

<!DOCTYPE html>
<html>
<head>
    <title>PetSense - Staff Dashboard</title>
    <style>
        body { background-color: #e6ee9c; font-family: Arial, sans-serif; margin: 0; }
        .navbar { background-color: #8bc34a; padding: 15px 20px; color: white; display: flex; justify-content: space-between; align-items: center; }
        .container { padding: 20px; max-width: 1200px; margin: auto; }
        .grid { display: flex; gap: 20px; margin-bottom: 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; flex: 1; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1, h2 { color: #33691e; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #8bc34a; color: white; }
        .btn { background-color: #558b2f; color: white; padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; }
        .btn:hover { background-color: #33691e; }
        .status-ready { color: green; font-weight: bold; }
        .status-treat { color: orange; font-weight: bold; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>PetSense - Staff Portal</h2>
        <div>
            <span>Welcome, Staff!</span> | 
            <a href="../logout.php" style="color: white;">Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>Staff Dashboard</h1>
        
        <!-- 顶部统计数据 -->
        <div class="grid">
            <div class="card">
                <h3>Visits Today</h3>
                <h2>8</h2>
            </div>
            <div class="card">
                <h3>Pets Admitted</h3>
                <h2>5</h2>
            </div>
            <div class="card">
                <h3>Pick-ups Today</h3>
                <h2>3</h2>
            </div>
        </div>

        <!-- 预约列表 -->
        <div class="card">
            <h2>Today's Appointments</h2>
            <table>
                <tr>
                    <th>Time</th>
                    <th>Pet Name</th>
                    <th>Service Type</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                <tr>
                    <td>0930</td>
                    <td>Comot</td>
                    <td>Vaccination</td>
                    <td class="status-treat">In Treatment</td>
                    <td><a href="#" class="btn">Update Status</a></td>
                </tr>
                <tr>
                    <td>1100</td>
                    <td>Pandan</td>
                    <td>Check-up</td>
                    <td class="status-ready">Ready for Pick-up</td>
                    <td><a href="#" class="btn">Update Status</a></td>
                </tr>
                <tr>
                    <td>1430</td>
                    <td>Pondan</td>
                    <td>Grooming</td>
                    <td class="status-treat">In Treatment</td>
                    <td><a href="#" class="btn">Update Status</a></td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>