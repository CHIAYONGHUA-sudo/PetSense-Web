<?php
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'Staff') {
    header("Location: ../index.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "petsense_db");
$sql = "SELECT a.appt_id, a.appt_date, a.appt_serviceType, a.appt_status,
               p.pet_name, p.pet_type
        FROM Appointments a
        JOIN Pets p ON a.pet_id = p.pet_id
        ORDER BY a.appt_date DESC";
$