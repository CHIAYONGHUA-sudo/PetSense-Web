<?php
session_start();
require_once __DIR__ . '/../../includes/staff-page-nav.php'; // admins see the admin nav bar
// staff and admins only; Back goes to the user's own dashboard
$role = $_SESSION['user_role'] ?? '';
if (!in_array($role, ['Staff', 'Admin'], true)) {
    header("Location: ../../index.php");
    exit();
}
$dashboardLink = $role == 'Admin' ? '../../admin/dashboard.php' : '../../staff/dashboard.php';
// 引入数据库连接 (退回上一级找 db_connect)
require_once '../../db_connect.php';

// 核心 SQL：把 Appointments(预约表)、Pets(宠物表)、Users(用户表) 连起来
// 这样我们就能看到：宠物叫什么名字，是哪个客户带过来的，状态是什么
$sql = "SELECT 
            a.appt_id,
            a.appt_date,
            a.appt_serviceType AS service_type,
            a.appt_status AS status,
            p.pet_name,
            u.username AS customer_name
        FROM Appointments a
        JOIN Pets p ON a.pet_id = p.pet_id
        JOIN Customers c ON p.customer_id = c.customer_id
        JOIN Users u ON c.user_id = u.user_id
        ORDER BY a.appt_date DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Submitted Forms - Staff View</title>
    <style>
        body { background-color: #f4f6f8; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; }
        .navbar { background-color: #9ACD32; padding: 15px 30px; color: white; display: flex; justify-content: space-between; align-items: center; font-weight: bold; }
        .container { padding: 40px 20px; max-width: 1000px; margin: auto; }
        .card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        h2 { color: #2E7D32; margin-bottom: 20px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background-color: #8BC34A; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        tr:hover { background-color: #f1f8e9; }
        
        .back-link { display: inline-block; margin-bottom: 20px; color: #666; text-decoration: none; font-weight: bold; }
        .btn-view { background-color: #2196F3; color: white; padding: 6px 12px; text-decoration: none; border-radius: 5px; font-size: 14px; }
        .btn-view:hover { background-color: #1976D2; }
    </style>
    <?php adminNavHead('../..'); // admin nav bar styles, see includes/staff-page-nav.php ?>
</head>
<body class="<?= bodyClass() ?>">

<?php if (isAdminView()): adminNav('../..', 'form/staff/Staff_submitted_forms.php'); else: // staff nav bar ?>
    <div class="navbar">
        <div>PetSense - Staff View</div>
        <div>Welcome, Staff!</div>
    </div>
<?php endif; ?>

    <div class="container">
        <a href="<?= $dashboardLink ?>" class="back-link">← Back to Dashboard</a>
        
        <div class="card">
            <h2>All Submitted Forms (Appointments)</h2>
            
            <table>
                <tr>
                    <th>Form ID</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Pet Name</th>
                    <th>Service</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                
                <?php
                // 如果数据库查到了数据
                if ($result && $result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>#F-" . $row['appt_id'] . "</td>";
                        // 格式化时间
                        echo "<td>" . date('d M Y', strtotime($row['appt_date'])) . "</td>";
                        echo "<td>" . htmlspecialchars($row['customer_name']) . "</td>";
                        echo "<td><strong>" . htmlspecialchars($row['pet_name']) . "</strong></td>";
                        echo "<td>" . $row['service_type'] . "</td>";
                        echo "<td>" . $row['status'] . "</td>";
                        // 点击 View，跳转到你之前做的 update_status 或者详情页
                        echo "<td><a href='../../staff/edit_status.php?appt_id=" . $row['appt_id'] . "' class='btn-view'>Update</a></td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='7' style='text-align:center;'>No forms submitted yet.</td></tr>";
                }
                ?>
            </table>
        </div>
    </div>

</body>
</html>