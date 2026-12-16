<?php
session_start();
$conn = new mysqli("localhost", "root", "", "petsense_db");
$appt_id = isset($_GET['appt_id']) ? (int)$_GET['appt_id'] : 0;

if ($appt_id > 0) {
    $stmt = $conn->prepare("UPDATE Appointments SET status = 'Ready' WHERE appt_id = ?");
    $stmt->bind_param("i", $appt_id);
    $stmt->execute();
}
header("Location: pickup_requests.php");
exit();
?>