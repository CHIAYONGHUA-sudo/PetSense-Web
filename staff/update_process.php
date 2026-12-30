<?php
session_start();
$conn = new mysqli("localhost", "root", "", "petsense_db");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $appt_id = (int)$_POST['appt_id'];
    $new_status = $_POST['new_status'];
    $medicine_notes = $_POST['medicine_notes'] ?? null;

    $stmt = $conn->prepare("UPDATE Appointments SET appt_status = ?, appt_medicineNotes = ? WHERE appt_id = ?");
    $stmt->bind_param("ssi", $new_status, $medicine_notes, $appt_id);
    $stmt->execute();

    header("Location: dashboard.php");
    exit();
}
?>