<?php
//for view the appointment only
//any edit in staff folder

session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'Staff') {
    header("Location: ../index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "petsense_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

$stmt = $conn->prepare("
    SELECT a.appt_id, a.appt_date, a.service_type, a.status,
           p.pet_name, p.animal_type,
           d.full_name AS doctor_name
    FROM Appointments a
    JOIN Pets p ON a.pet_id = p.pet_id
    LEFT JOIN Doctors d ON a.doctor_id = d.doctor_id
    WHERE DATE(a.appt_date) = ?
    ORDER BY a.appt_date ASC
");
$stmt->bind_param("s", $selected_date);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Appointments - Staff</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f8; color: #333; }
        .navbar { background-color: #9ACD32; padding: 15px 30px; color: #2c3e50; display: flex; justify-content: space-between; align-items: center; font-weight: bold; font-size: 18px; }
        .container { padding: 30px; max-width: 1100px; margin: 0 auto; }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        h2 { color: #2E7D32; margin-bottom: 20px; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .date-picker { display: flex; gap: 10px; align-items: center; }
        .date-picker input { padding: 8px; border: 1px solid #ccc; border-radius: 8px; }
        .date-picker button { background-color: #8BC34A; color: white; padding: 8px 15px; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; }
        .quick-nav { margin-bottom: 15px; }
        .quick-nav a { margin-right: 12px; color: #2E7D32; font-weight: bold; text-decoration: none; }
        table { width: 100%; border-collapse: collapse; }
        th { background-color: #8BC34A; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        tr:hover { background-color: #f1f8e9; }
        .status-pending { color: #F57C00; font-weight: bold; }
        .status-ready { color: #388E3C; font-weight: bold; }
        .status-completed { color: #2E7D32; font-weight: bold; }
        .btn-edit { background-color: #2196F3; color: white; padding: 5px 10px; text-decoration: none; border-radius: 5px; font-size: 12px; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #666; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

<div class="navbar">
    <div>PetSense - Staff View</div>
    <div>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</div>
</div>

<div class="container">
    <a href="../../staff/dashboard.php" class="back-link">← Back to Dashboard</a>

    <div class="card">
        <div class="top-bar">
            <h2>📅 Appointments for <?php echo date('d M Y', strtotime($selected_date)); ?></h2>
            <form method="GET" class="date-picker">
                <input type="date" name="date" value="<?php echo htmlspecialchars($selected_date); ?>">
                <button type="submit">View</button>
            </form>
        </div>

        <div class="quick-nav">
            <a href="?date=<?php echo date('Y-m-d', strtotime('-1 day')); ?>">⬅ Yesterday</a>
            <a href="?date=<?php echo date('Y-m-d'); ?>">Today</a>
            <a href="?date=<?php echo date('Y-m-d', strtotime('+1 day')); ?>">Tomorrow ➡</a>
        </div>

        <table>
            <tr>
                <th>Time</th>
                <th>Pet</th>
                <th>Type</th>
                <th>Doctor</th>
                <th>Service</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            <?php
            if ($result && $result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $status = $row['status'];
                    $class = ($status == 'Ready') ? 'status-ready' : (($status == 'Completed') ? 'status-completed' : 'status-pending');
                    echo "<tr>";
                    echo "<td>" . date('h:i A', strtotime($row['appt_date'])) . "</td>";
                    echo "<td><strong>" . htmlspecialchars($row['pet_name']) . "</strong></td>";
                    echo "<td>" . htmlspecialchars($row['animal_type']) . "</td>";
                    echo "<td>" . ($row['doctor_name'] ? 'Dr. ' . htmlspecialchars($row['doctor_name']) : '-') . "</td>";
                    echo "<td>" . htmlspecialchars($row['service_type']) . "</td>";
                    echo "<td class='$class'>" . htmlspecialchars($status) . "</td>";
                    echo "<td><a href='../staff/edit_status.php?appt_id=" . $row['appt_id'] . "' class='btn-edit'>Edit</a></td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='7' style='text-align:center;'>No appointments for this date.</td></tr>";
            }
            ?>
        </table>
    </div>
</div>
</body>
</html>