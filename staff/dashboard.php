<?php
session_start();
// if need to restrict here can use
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
        /* basic change */
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f8; color: #333; }
    
        .navbar { background-color: #9ACD32; padding: 15px 30px; color: #2c3e50; display: flex; justify-content: space-between; align-items: center; font-weight: bold; font-size: 18px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        
        .container { display: flex; gap: 20px; padding: 30px; max-width: 1200px; margin: 0 auto; }
        
        .left-section { flex: 2; display: flex; flex-direction: column; gap: 20px; }
        
        .right-section { flex: 1; }
        
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .card h2 { color: #2E7D32; margin-bottom: 15px; font-size: 20px; }
        
        .action-buttons { display: flex; gap: 15px; }
        .action-btn { flex: 1; background-color: #66BB6A; color: white; padding: 20px; border: none; border-radius: 10px; font-size: 18px; font-weight: bold; cursor: pointer; transition: 0.3s; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .action-btn:hover { background-color: #43A047; }
       
        .stats-container { display: flex; gap: 15px; }
        .stat-box { flex: 1; background: #f9fbe7; padding: 15px; border-radius: 8px; text-align: center; border: 1px solid #e0e0e0; }
        .stat-box h3 { color: #558B2F; font-size: 24px; margin-bottom: 5px; }
        .stat-box p { font-size: 14px; color: #666; }
        
        .list-group { list-style: none; }
        .list-group li { padding: 12px 0; border-bottom: 1px solid #eee; font-size: 15px; color: #444; }
        .list-group li:last-child { border-bottom: none; }
      
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background-color: #8BC34A; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        tr:hover { background-color: #f1f8e9; }
        
        .status-treat { color: #F57C00; font-weight: bold; }
        .status-ready { color: #388E3C; font-weight: bold; }
        
        .navbar-right { display: flex; align-items: center; gap: 12px; }
        .dropbox { position: relative; }
        .dropbox-toggle { background: none; border: none; color: inherit; cursor: pointer; padding: 4px; border-radius: 50%; display: flex; align-items: center; }
        .dropbox-toggle:hover, .dropbox.open .dropbox-toggle { background-color: rgba(0,0,0,0.1); }
        .dropbox-menu { position: absolute; top: calc(100% + 6px); right: 0; min-width: 160px; padding: 6px; background: white; border: 1px solid #e0e0e0; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.18); z-index: 10; display: none; }
        .dropbox.open .dropbox-menu { display: block; }
        .dropbox-menu a { display: block; padding: 9px 12px; border-radius: 6px; color: #2c3e50; text-decoration: none; font-size: 15px; font-weight: normal; }
        .dropbox-menu a:hover { background-color: #f1f8e9; color: #2E7D32; }
    </style>
    <script src="../js/dropdown.js?v=<?= filemtime(__DIR__ . '/../js/dropdown.js') ?>" defer></script>
</head>
<body>

   
    <div class="navbar">
        <div>PetSense - Staff View</div>
        <div class="navbar-right">
            <span>Welcome, Staff!</span>
            <div class="dropbox profile">
            <button type="button" class="dropbox-toggle" aria-expanded="false" aria-label="Profile">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 4a3.5 3.5 0 1 1 0 7 3.5 3.5 0 0 1 0-7zm0 14a8 8 0 0 1-6.2-2.95C7.2 15.3 9.5 14.5 12 14.5s4.8.8 6.2 2.55A8 8 0 0 1 12 20z"/>
                </svg>
            </button>
            <div class="dropbox-menu">
                <a href="../user/settings.php">Settings</a>
                <a href="../logout.php">Log Out</a>
            </div>
        </div>
        </div>
    </div>

    <div class="container">
      
        <div class="left-section">
            
            <div class="action-buttons">
                <a class="action-btn" href="../form/submit.php">New Form</a>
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
        <div class="right-section">
            <div class="card">
                <h2>Pet Status</h2>
                <div class="card">
    <h2>Pet Status</h2>
    <table>
        <tr>
            <th>Pet Name</th>
            <th>Status</th>
            <th>Est. Pick-up</th>
            <th>Action</th>
        </tr>
        
        <?php
        // 连接数据库 (请确保顶部的 db_connect.php 已经被 require)
        // 为了方便，这里重新连一次（如果你顶部已经连了，删掉这三行即可）
        $conn = new mysqli("localhost", "root", "", "petsense_db");
        
        // 这里我们先查 Appointments 表（假设数据库里有这些数据）
        // 如果查不到，就用假数据兜底
        $sql = "SELECT a.appt_id, p.pet_name, a.status 
                FROM Appointments a 
                JOIN Pets p ON a.pet_id = p.pet_id 
                LIMIT 3";
        $result = $conn->query($sql);

        if ($result && $result->num_rows > 0) {
            // 如果有数据，循环输出
            while($row = $result->fetch_assoc()) {
                $statusClass = ($row['status'] == 'Ready') ? 'status-ready' : 'status-treat';
                echo "<tr>";
                echo "<td>" . $row['pet_name'] . "</td>";
                echo "<td class='" . $statusClass . "'>" . $row['status'] . "</td>";
                echo "<td>Today</td>";
                // 这是关键！我们把 appt_id 传给 edit_status.php，让它知道要改哪条记录
                echo "<td><a href='edit_status.php?appt_id=" . $row['appt_id'] . "' class='btn' style='padding:5px 10px; font-size:12px;'>Edit</a></td>";
                echo "</tr>";
            }
        } else {
            // 如果数据库里没数据，为了演示，我们写死两行（并带上测试用的 appt_id）
            echo "<tr><td>Comot</td><td class='status-treat'>In Treatment</td><td>Today</td><td><a href='edit_status.php?appt_id=1' class='btn' style='padding:5px 10px; font-size:12px;'>Edit</a></td></tr>";
            echo "<tr><td>Pandan</td><td class='status-ready'>Ready</td><td>Today</td><td><a href='edit_status.php?appt_id=2' class='btn' style='padding:5px 10px; font-size:12px;'>Edit</a></td></tr>";
        }
        ?>
        
    </table>
</div>
            </div>
        </div>
    </div>

</body>
</html>