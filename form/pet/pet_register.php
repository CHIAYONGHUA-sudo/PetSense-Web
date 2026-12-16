<?php
//just staff can help pet register 

session_start();
// 引入数据库连接 (退回上一级目录找 db_connect.php)
require_once '../../db_connect.php';

// 如果表单提交了，处理数据
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $pet_name = $_POST['pet_name'];
    $animal_type = $_POST['animal_type'];
    $service_type = $_POST['service_type'];
    
    $statusClass = ($row['appt_status'] == 'Completed') ? 'status-ready' : 'status-treat';
    
    // 演示用：直接弹窗并跳回上一级的 dashboard
    echo "<script>
            alert('Pet Record Submitted Successfully!');
            window.location.href='../staff/dashboard.php';
          </script>";
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Staff Form - Register Pet</title>
    <style>
        body { background-color: #f4f6f8; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; }
        .navbar { background-color: #9ACD32; padding: 15px 30px; color: white; display: flex; justify-content: space-between; align-items: center; font-weight: bold; }
        .container { padding: 40px 20px; max-width: 800px; margin: auto; }
        .form-card { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        h2 { color: #2E7D32; margin-bottom: 25px; border-bottom: 2px solid #9ACD32; padding-bottom: 10px; }
        
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: bold; margin-bottom: 8px; color: #333; }
        input, select, textarea { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 8px; box-sizing: border-box; font-family: inherit; }
        input:focus, select:focus { outline: none; border-color: #8BC34A; box-shadow: 0 0 5px rgba(139, 195, 74, 0.5); }
        
        .row { display: flex; gap: 20px; }
        .col { flex: 1; }
        
        button { background-color: #8BC34A; color: white; padding: 15px 20px; border: none; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: bold; width: 100%; margin-top: 20px; transition: 0.3s; }
        button:hover { background-color: #689F38; }
        
        .back-link { display: inline-block; margin-bottom: 20px; color: #666; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

    <div class="navbar">
        <div>PetSense - Staff View</div>
        <div>Welcome, Staff!</div>
    </div>

    <div class="container">
        <!-- 注意这里的返回链接要退回上一级，再进 staff 文件夹 -->
        <a href="../../staff/dashboard.php" class="back-link">← Back to Dashboard</a>
        <!--register for new pet-->
        <div class="form-card">
            <h2>Register New Pet Visit</h2>
            
            <!--form will upload to form/staff_form.php -->
            <form action="staff_form.php" method="POST">
                <div class="row">
                    <div class="col form-group">
                        <!--Enter pet name-->
                        <label>Pet Name</label>
                        <input type="text" name="pet_name" placeholder="e.g. Comot" required>
                    </div>
                    <div class="col form-group">
                        <!--Select pet type-->
                        <label>Animal Type</label>
                        <select name="animal_type" required>
                            <option value="">-- Select --</option>
                            <option value="Dog">Dog</option>
                            <option value="Cat">Cat</option>
                            <option value="Bird">Bird</option>
                            <option value="Rabbit">Rabbit</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col form-group">
                        <!--Breed-->
                        <label>Breed (Optional)</label>
                        <input type="text" name="breed" placeholder="e.g. Persian">
                    </div>
                    <div class="col form-group">
                        <!--Enter the weight-->
                        <label>Weight (kg)</label>
                        <input type="number" step="0.1" name="weight" placeholder="e.g. 4.5">
                    </div>
                </div>

                <div class="form-group">
                    <!--select service-->
                    <label>Service Required</label>
                    <select name="service_type" required>
                        <option value="">-- Select Service --</option>
                        <option value="Vaccination">Vaccination</option>
                        <option value="Check-up">General Check-up</option>
                        <option value="Grooming">Grooming</option>
                        <option value="Surgery">Surgery</option>
                    </select>
                </div>

                <div class="form-group">
                    <!--note about the pet-->
                    <label>Symptoms / Notes</label>
                    <textarea name="notes" rows="4" placeholder="Describe the pet's condition..."></textarea>
                </div>

                <button type="submit">Submit Record</button>
            </form>
        </div>
    </div>

</body>
</html>