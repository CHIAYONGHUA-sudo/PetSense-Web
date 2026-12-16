<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'Staff') {
    header("Location: ../index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "petsense_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$sql = "SELECT 
            a.appt_id, a.appt_date, a.service_type, a.status,
            p.pet_name, p.animal_type, p.medical_notes,
            d.full_name AS doctor_name, d.specialization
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
    </style>
</head>
<body>

<div class="navbar">
    <div>PetSense - Staff View</div>
    <div>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</div>
</div>

<div class="container">
    <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    <div class="card">
        <h2>🩺 Doctor & Pet Relationship Details</h2>
        <table>
            <tr>
                <th>Date</th>
                <th>Pet (Type)</th>
                <th>Doctor</th>
                <th>Specialization</th>
                <th>Service</th>
                <th>Status</th>
                <th>Important Medical Notes?</th>
            </tr>
            <?php
            if ($result && $result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    // 判断有没有重要的医疗笔记
                    $has_notes = !empty(trim($row['medical_notes']));
                    $note_tag = $has_notes 
                        ? "<span class='tag-yes'>Yes</span>" 
                        : "<span class='tag-no'>No</span>";

                    echo "<tr>";
                    echo "<td>" . date('d M Y, h:i A', strtotime($row['appt_date'])) . "</td>";
                    //link to pet folder
                    echo "<td><strong>" . htmlspecialchars($row['pet_name']) . "</strong> (" . htmlspecialchars($row['animal_type']) . ")</td>";
                    //link to doctor folder
                    echo "<td>Dr. " . htmlspecialchars($row['doctor_name']) . "</td>";
                    //link to doctor foler
                    echo "<td>" . htmlspecialchars($row['specialization']) . "</td>";

                    echo "<td>" . htmlspecialchars($row['service_type']) . "</td>";
                    //link to edit_status
                    echo "<td>" . htmlspecialchars($row['status']) . "</td>";
                    //medical notes ,havent link to doctor page!!!!
                    echo "<td>" . $note_tag . "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='7' style='text-align:center;'>No appointments found.</td></tr>";
            }
            ?>
        </table>
    </div>
</div>
</body>
</html>