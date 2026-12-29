<?php
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'Staff') {
    header("Location: ../index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "petsense_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$visits_today  = $conn->query("SELECT COUNT(*) AS c FROM Appointments WHERE DATE(appt_date) = CURDATE()")->fetch_assoc()['c'];
$pets_admitted = $conn->query("SELECT COUNT(*) AS c FROM Pets")->fetch_assoc()['c'];
$pickups_today = $conn->query("SELECT COUNT(*) AS c FROM Appointments WHERE appt_status = 'Completed'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>PetSense - Staff Dashboard</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f8; color: #333; }
        .navbar { background-color: #9ACD32; padding: 15px 30px; color: #2c3e50; display: flex; justify-content: space-between; align-items: center; font-weight: bold; font-size: 18px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .container { display: flex; gap: 20px; padding: 30px; max-width: 1200px; margin: 0 auto; }
        .left-section { flex: 2; display: flex; flex-direction: column; gap: 20px; }
        .right-section { flex: 1; }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .card h2 { color: #2E7D32; margin-bottom: 15px; font-size: 20px; }
        .action-buttons { display: flex; gap: 15px; flex-wrap: wrap; }
        .action-btn { flex: 1; background-color: #66BB6A; color: white; padding: 18px; border: none; border-radius: 10px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.3s; box-shadow: 0 4px 6px rgba(0,0,0,0.1); text-align: center; text-decoration: none; display: block; }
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
        .btn-edit { background-color: #2196F3; color: white; padding: 5px 10px; text-decoration: none; border-radius: 5px; font-size: 12px; }
        .btn-edit:hover { background-color: #1976D2; }
    </style>
</head>
<body>

<div class="navbar">
    <div>PetSense - Staff View</div>
    <div>Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Staff'); ?>!</div>
</div>

<div class="container">
    <div class="left-section">
        <div class="action-buttons">
            <a href="../form/pet/pet_register.php" class="action-btn">New Form</a>
            <a href="../form/staff/Staff_submitted_forms.php" class="action-btn">Submitted Forms</a>
            <a href="../pets/dashboard.php" class="action-btn">Pet Management</a>
        </div>

        <div class="action-buttons">
            <a href="doctor_pet_details.php" class="action-btn" style="background-color:#43A047;">Doctor & Pet Details</a>
            <a href="pickup_requests.php" class="action-btn" style="background-color:#FFA726;">Pick-up Requests</a>
            <a href="export_csv.php" class="action-btn" style="background-color:#29B6F6;">Export CSV</a>
        </div>

        <div class="stats-container">
            <div class="stat-box"><h3><?php echo $visits_today; ?></h3><p>Visits Today</p></div>
            <div class="stat-box"><h3><?php echo $pets_admitted; ?></h3><p>Pets Registered</p></div>
            <div class="stat-box"><h3><?php echo $pickups_today; ?></h3><p>Completed Pick-ups</p></div>
        </div>

        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                <h2 style="margin:0;">Today's Appointments</h2>
                <a href="../view/appointment/view_appointments.php" style="color:#2E7D32; font-weight:bold; text-decoration:none;">View All →</a>
            </div>
            <ul class="list-group">
                <?php
                $today = date('Y-m-d');
                $stmt = $conn->prepare("
                    SELECT a.appt_date, p.pet_name, a.appt_serviceType
                    FROM Appointments a
                    JOIN Pets p ON a.pet_id = p.pet_id
                    WHERE DATE(a.appt_date) = ?
                    ORDER BY a.appt_date ASC
                    LIMIT 5
                ");
                $stmt->bind_param("s", $today);
                $stmt->execute();
                $today_result = $stmt->get_result();
                if ($today_result && $today_result->num_rows > 0) {
                    while($row = $today_result->fetch_assoc()) {
                        echo "<li><strong>" . date('H:i', strtotime($row['appt_date'])) . ":</strong> "
                             . htmlspecialchars($row['pet_name']) . ", "
                             . htmlspecialchars($row['appt_serviceType']) . "</li>";
                    }
                } else {
                    echo "<li>No appointments scheduled for today.</li>";
                }
                ?>
            </ul>
        </div>
    </div>

    <div class="right-section">
        <div class="card">
            <h2>Pet Status</h2>
            <table>
                <tr>
                    <th>Pet Name</th>
                    <th>Status</th>
                    <th>Pick-up</th>
                    <th>Medicine</th>
                    <th>Doctor</th>
                    <th>Action</th>
                </tr>
                <?php
                $sql = "SELECT a.appt_id, p.pet_name, a.appt_status, a.appt_pickUpTime,
                               a.appt_medicineNotes, d.doctor_fullName
                        FROM Appointments a
                        JOIN Pets p ON a.pet_id = p.pet_id
                        LEFT JOIN Doctors d ON a.doctor_id = d.doctor_id
                        LIMIT 3";
                $result = $conn->query($sql);
                if ($result && $result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        $statusClass = ($row['appt_status'] == 'Completed') ? 'status-ready' : 'status-treat';
                        $pickup = $row['appt_pickUpTime'] ? date('d M H:i', strtotime($row['appt_pickUpTime'])) : '-';
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['pet_name']) . "</td>";
                        echo "<td class='$statusClass'>" . htmlspecialchars($row['appt_status']) . "</td>";
                        echo "<td>$pickup</td>";
                        echo "<td>" . htmlspecialchars($row['appt_medicineNotes'] ?? '-') . "</td>";
                        echo "<td>" . htmlspecialchars($row['doctor_fullName'] ?? '-') . "</td>";
                        echo "<td><a href='edit_status.php?appt_id=" . $row['appt_id'] . "' class='btn-edit'>Edit</a></td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='6' style='text-align:center;'>No records.</td></tr>";
                }
                ?>
            </table>
        </div>
    </div>
</div>

<script src="../js/staff/dashboard.js"></script>
</body>
</html>