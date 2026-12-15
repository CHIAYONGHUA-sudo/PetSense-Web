<?php
session_start();
$conn = new mysqli("localhost", "root", "", "petsense_db");

$pet_id = isset($_GET['pet_id']) ? (int)$_GET['pet_id'] : 0;

if ($pet_id > 0) {
    $stmt = $conn->prepare("DELETE FROM Pets WHERE pet_id = ?");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
}

header("Location: dashboard.php");
exit();
?>