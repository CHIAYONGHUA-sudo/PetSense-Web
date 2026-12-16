<?php
//just for the pending status ,given approve button and status will changing in ready and completed

session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'Staff') {
    header("Location: ../index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "petsense_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// 查询所有待处理的接走请求（假设状态是 Pending）
$sql = "SELECT a.appt_id, p.pet_name, a.service_type, a.status
        FROM Appointments a
        JOIN Pets p ON a.pet_id = p.pet_id
        WHERE a.status = 'Pending'
        ORDER BY a.appt_date ASC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pick-up Requests</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f8; color: #333; }
        .navbar { background-color: #9ACD32; padding: 15px 30px; color: #2c3e50; display: flex; justify-content: space-between; align-items: center; font-weight: bold; font-size: 18px; }
        .container { padding: 30px; max-width: 900px; margin: 0 auto; }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        h2 { color: #2E7D32; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th { background-color: #8BC34A; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        tr:hover { background-color: #f1f8e9; }
        .btn-approve { background-color: #66BB6A; color: white; padding: 6px 12px; text-decoration: none; border-radius: 6px; font-weight: bold; }
        .btn-reschedule { background-color: #FFA726; color: white; padding: 6px 12px; text-decoration: none; border-radius: 6px; font-weight: bold; margin-left: 5px; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #666; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

<div class="navbar">
    <div>PetSense - Staff View</div>
    <div>Welcome, <?php echo $_SESSION['username']; ?>!</div>
</div>

<div class="container">
    <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    <div class="card">
        <h2>📦 Pick-up Requests</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>Pet Name</th>
                <th>Service</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            <?php
            if ($result && $result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>#F-" . $row['appt_id'] . "</td>";
                    echo "<td>" . htmlspecialchars($row['pet_name']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['service_type']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['status']) . "</td>";
                    echo "<td>
                            <a href='approve_pickup.php?appt_id=" . $row['appt_id'] . "' class='btn-approve'>Approve</a>
                            <a href='edit_status.php?appt_id=" . $row['appt_id'] . "' class='btn-reschedule'>Reschedule</a>
                          </td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='5' style='text-align:center;'>No pending pick-up requests.</td></tr>";
            }
            ?>
        </table>
    </div>
</div>
</body>
</html>