<?php
session_start();
// 连接数据库
$conn = new mysqli("localhost", "root", "", "petsense_db");

// 获取从 dashboard.php 传过来的 appt_id
$appt_id = isset($_GET['appt_id']) ? $_GET['appt_id'] : 0;

// 先查一下这个预约现在是什么状态
$sql = "SELECT a.appt_id, p.pet_name, a.status 
        FROM Appointments a 
        JOIN Pets p ON a.pet_id = p.pet_id 
        WHERE a.appt_id = $appt_id";
$result = $conn->query($sql);
$pet = $result->fetch_assoc();

// 如果数据库没数据（为了演示），就给个假名字
$pet_name = $pet ? $pet['pet_name'] : "Comot (Demo)";
$current_status = $pet ? $pet['status'] : "In Treatment";
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Pet Status</title>
    <style>
        body { background-color: #f4f6f8; font-family: Arial; padding: 50px; }
        .form-card { background: white; padding: 30px; border-radius: 10px; max-width: 400px; margin: auto; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h2 { color: #2E7D32; }
        label { display: block; margin-top: 15px; font-weight: bold; }
        select { width: 100%; padding: 10px; margin-top: 5px; border-radius: 5px; border: 1px solid #ccc; }
        button { background-color: #8BC34A; color: white; padding: 10px 15px; border: none; border-radius: 5px; margin-top: 20px; width: 100%; cursor: pointer; font-size: 16px; }
        .back-link { display: block; text-align: center; margin-top: 15px; color: #666; text-decoration: none; }
    </style>
</head>
<body>

    <div class="form-card">
        <h2>Update Status</h2>
        <p><strong>Pet Name:</strong> <?php echo $pet_name; ?></p>
        
        <!-- 表单提交给后端处理 -->
        <form action="update_process.php" method="POST">
            <!-- 隐藏字段，用来告诉后端我们要更新哪个 appt_id -->
            <input type="hidden" name="appt_id" value="<?php echo $appt_id; ?>">
            
            <label>New Status:</label>
            <select name="new_status">
                <option value="In Treatment" <?php if($current_status == 'In Treatment') echo 'selected'; ?>>In Treatment</option>
                <option value="Recovering" <?php if($current_status == 'Recovering') echo 'selected'; ?>>Recovering</option>
                <option value="Ready" <?php if($current_status == 'Ready') echo 'selected'; ?>>Ready for Pick-up</option>
                <option value="Completed" <?php if($current_status == 'Completed') echo 'selected'; ?>>Completed / Picked Up</option>
            </select>

            <button type="submit">Save Changes</button>
        </form>
        
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

</body>
</html>