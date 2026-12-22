<?php
session_start();
$conn = new mysqli("localhost", "root", "", "petsense_db");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $pet_id = (int)$_POST['pet_id'];
    $pet_name = $_POST['pet_name'];
    $pet_type = $_POST['pet_type'];
    $pet_breed = $_POST['pet_breed'] ?? null;
    $pet_medicalNotes = $_POST['pet_medicalNotes'] ?? null;

    $stmt = $conn->prepare("UPDATE Pets SET pet_name=?, pet_type=?, pet_breed=?, pet_medicalNotes=? WHERE pet_id=?");
    $stmt->bind_param("ssssi", $pet_name, $pet_type, $pet_breed, $pet_medicalNotes, $pet_id);
    $stmt->execute();

    header("Location: dashboard.php");
    exit();
}
?>