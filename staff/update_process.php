<?php
session_start();
$conn = new mysqli("localhost", "root", "", "petsense_db");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $appt_id = (int)$_POST['appt_id'];
    $new_status = $_POST['new_status'];

    $stmt = $conn->prepare("UPDATE Appointments SET appt_status = ? WHERE appt_id = ?");
    $stmt->bind_param("si", $new_status, $appt_id);
    $stmt->execute();

    header("Location: dashboard.php");
    exit();
}
?>