<?php
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'Staff') {
    header("Location: ../index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "petsense_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$sql = "SELECT 
            a.appt_id, a.appt_date, a.appt_serviceType, a.appt_status,
            p.pet_name, p.pet_type, p.pet_medicalNotes,
            d.doctor_fullName, d.doctor_specialization
        FROM Appointments a
        JOIN Pets p ON a.pet_id = p.pet_id
        JOIN Doctors d ON a.doctor_id = d.doctor_id
        ORDER BY a.appt_date DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Doctor & Pet Details</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f8; color: #333; }
        .navbar { background-color: #9ACD32; padding: 15px 30px; color: #2c3e50; display: flex; justify-content: space-between; align-items: center; font-weight: bold; font-size: 18px; }
        .container { padding: 30px; max-width: 1200px; margin: 0 auto; }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        h2 { color: #2E7D32; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th { background-color: #8BC34A; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        tr:hover { background-color: #f1f8e9; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #666; text-decoration: none; font-weight: bold; }
        .tag-yes { background-color: #FFEBEE; color: #D32F2F; padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 12px; }
        .tag-no { background-color: #E8F5E9; color: #388E3C; padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 12px; }
        .btn-edit { background-color: #2196F3; color: white; padding: 5px 10px; text-decoration: none; border-radius: 5px; font-size: 12px; }
    </style>
</head>
<body>
<div class="navbar">
    <div>PetSense - Staff View</div>
    <div>Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Staff'); ?>!</div>
</div>
<div class="container">
    <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    <div class="card">
        <h2>🩺 Doctor & Pet Relationship Details</h2>
        <table>
            <tr>
                <th>Date</th>
                <th>Pet Name</th>
                <th>Pet Type</th>
                <th>Doctor</th>
                <th>Specialization</th>
                <th>Service</th>
                <th>Status</th>
                <th>Important Medical Notes?</th>
                <th>Action</th>
            </tr>
            <?php
            if ($result && $result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $has_notes = !empty(trim($row['pet_medicalNotes'] ?? ''));
                    $note_tag = $has_notes ? "<span class='tag-yes'>Yes</span>" : "<span class='tag-no'>No</span>";

                    echo "<tr>";
                    echo "<td>" . date('d M Y, h:i A', strtotime($row['appt_date'])) . "</td>";
                    echo "<td><strong>" . htmlspecialchars($row['pet_name']) . "</strong></td>";
                    echo "<td>" . htmlspecialchars($row['pet_type']) . "</td>";
                    echo "<td>Dr. " . htmlspecialchars($row['doctor_fullName']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['doctor_specialization']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['appt_serviceType']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['appt_status']) . "</td>";
                    echo "<td>$note_tag</td>";
                    echo "<td><a href='edit_status.php?appt_id=" . $row['appt_id'] . "' class='btn-edit'>Edit Status</a></td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='9' style='text-align:center;'>No appointments found.</td></tr>";
            }
            ?>
        </table>
    </div>
</div>
</body>
</html>