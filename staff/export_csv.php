<?php
//use PHP fputcsv()
//After clicked,browser will auto download CSV,Excel can open it

session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'Staff') {
    header("Location: ../index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "petsense_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$sql = "SELECT a.appt_id, a.appt_date, a.service_type, a.status,
               p.pet_name, p.animal_type
        FROM Appointments a
        JOIN Pets p ON a.pet_id = p.pet_id
        ORDER BY a.appt_date DESC";
$result = $conn->query($sql);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="petsense_appointments.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['ID', 'Date', 'Pet Name', 'Animal Type', 'Service', 'Status']);

if ($result) {
    while($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['appt_id'],
            $row['appt_date'],
            $row['pet_name'],
            $row['animal_type'],
            $row['service_type'],
            $row['status']
        ]);
    }
}
fclose($output);
exit();
?>