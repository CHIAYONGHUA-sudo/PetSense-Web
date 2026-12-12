<?php
session_start();
// 如果之后要限制登录，可以把这段注释解开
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
        /* 基础样式重置 */
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f8; color: #333; }
        
        /* 顶部导航栏 */
        .navbar { background-color: #9ACD32; padding: 15px 30px; color: #2c3e50; display: flex; justify-content: space-between; align-items: center; font-weight: bold; font-size: 18px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        
        /* 主体布局 */
        .container { display: flex; gap: 20px; padding: 30px; max-width: 1200px; margin: 0 auto; }
        
        /* 左侧区域 */
        .left-section { flex: 2; display: flex; flex-direction: column; gap: 20px; }
        
        /* 右侧区域 */
        .right-section { flex: 1; }
        
        /* 卡片通用样式 */
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .card h2 { color: #2E7D32; margin-bottom: 15px; font-size: 20px; }
        
        /* 顶部按钮区 */
        .action-buttons { display: flex; gap: 15px; }
        .action-btn { flex: 1; background-color: #66BB6A; color: white; padding: 20px; border: none; border-radius: 10px; font-size: 18px; font-weight: bold; cursor: pointer; transition: 0.3s; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .action-btn:hover { background-color: #43A047; }
        
        /* 数据统计区 */
        .stats-container { display: flex; gap: 15px; }
        .stat-box { flex: 1; background: #f9fbe7; padding: 15px; border-radius: 8px; text-align: center; border: 1px solid #e0e0e0; }
        .stat-box h3 { color: #558B2F; font-size: 24px; margin-bottom: 5px; }
        .stat-box p { font-size: 14px; color: #666; }
        
        /* 列表样式 */
        .list-group { list-style: none; }
        .list-group li { padding: 12px 0; border-bottom: 1px solid #eee; font-size: 15px; color: #444; }
        .list-group li:last-child { border-bottom: none; }
        
        /* 表格样式 */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background-color: #8BC34A; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        tr:hover { background-color: #f1f8e9; }
        
        /* 状态文字颜色 */
        .status-treat { color: #F57C00; font-weight: bold; }
        .status-ready { color: #388E3C; font-weight: bold; }
    </style>
</head>
<body>

    <!-- 顶部导航 -->
    <div class="navbar">
        <div>PetSense - Staff View</div>
        <div>
            <span>Welcome, Staff!</span> 
        </div>
    </div>

    <div class="container">
        <!-- 左边主要区域 -->
        <div class="left-section">
            <!-- 大按钮 -->
            <div class="action-buttons">
                <button class="action-btn">New Form</button>
                <button class="action-btn">Submitted Forms</button>
                <button class="action-btn">Staff Form</button>
            </div>

            <!-- 统计数字 -->
            <div class="stats-container">
                <div class="stat-box">
                    <h3>8</h3>
                    <p>Visits Today</p>
                </div>
                <div class="stat-box">
                    <h3>5</h3>
                    <p>Pets Admitted</p>
                </div>
                <div class="stat-box">
                    <h3>3</h3>
                    <p>Pick-ups Today</p>
                </div>
            </div>

            <!-- 预约列表 -->
            <div class="card">
                <h2>Today's Appointments</h2>
                <ul class="list-group">
                    <li><strong>0930:</strong> Comot, vaccination</li>
                    <li><strong>1100:</strong> Pandan, check-up</li>
                    <li><strong>1430:</strong> Pondan, grooming follow-up</li>
                    <li><strong>1600:</strong> walk-in slot open</li>
                </ul>
            </div>
        </div>

        <!-- 右边表格区域 -->
        <div class="right-section">
            <div class="card">
                <h2>Pet Status</h2>
                <table>
                    <tr>
                        <th>Pet Name</th>
                        <th>Status</th>
                        <th>Est. Pick-up</th>
                        <th>Record</th>
                    </tr>
                    <tr>
                        <td>Comot</td>
                        <td class="status-treat">In Treatment</td>
                        <td>Today, 1325</td>
                        <td><a href="#">Edit</a></td>
                    </tr>
                    <tr>
                        <td>Pandan</td>
                        <td>Recovering</td>
                        <td>26 Nov, 0900</td>
                        <td><a href="#">Edit</a></td>
                    </tr>
                    <tr>
                        <td>Pondan</td>
                        <td class="status-ready">Ready</td>
                        <td>Today, 1650</td>
                        <td><a href="#">Edit</a></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

</body>
</html>