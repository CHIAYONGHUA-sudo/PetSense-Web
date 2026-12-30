<?php
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'Staff') {
    header("Location: ../index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "petsense_db");
$sql = "SELECT a.appt_id, p.pet_name, a.appt_serviceType, a.appt_status
        FROM Appointments a
        JOIN Pets p ON a.pet_id = p.pet_id
        WHERE a.appt_status = 'Pending'
        ORDER BY a.appt_date ASC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Pick-up Requests</title>
    <style>
        body { background-color: #f4f6f8; font-family: Arial; padding: 30px; }
        .navbar { background-color: #9ACD32; padding: 15px 30px; color: #2c3e50; font-weight: bold; }
        .card { background: white; padding: 25px; border-radius: 12px; max-width: 900px; margin: 30px auto; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        h2 { color: #2E7D32; }
        table { width: 100%; border-collapse: collapse; }
        th { background-color: #8BC34A; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        .btn-approve { background-color: #66BB6A; color: