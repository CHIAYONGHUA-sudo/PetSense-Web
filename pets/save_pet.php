<?php
// saves a new pet for the logged-in customer
require '../includes/customer-common.php';
blockGuests('../pets/overview.php');
requireRole(['Customer'], '..');
requirePost('register-pet.php');

[, $custId] = currentIds($conn);
$name  = trim($_POST['pet_name'] ?? '');
$type  = $_POST['pet_type'] ?? '';
$breed = trim($_POST['pet_breed'] ?? '');
$notes = trim($_POST['pet_medicalNotes'] ?? '');

if ($name === '' || !in_array($type, ['Cat', 'Dog', 'Rabbit', 'Bird', 'Other'], true)) {
    flash('error', 'Enter your pet\'s name and choose its type.');
    header('Location: register-pet.php');
    exit();
}
$stmt = $conn->prepare("INSERT INTO Pets (customer_id, pet_name, pet_type, pet_breed, pet_medicalNotes) VALUES (?, ?, ?, NULLIF(?, ''), NULLIF(?, ''))");
$stmt->bind_param("issss", $custId, $name, $type, $breed, $notes);
$stmt->execute();
flash('success', "$name has been registered.");
header('Location: overview.php');
exit();
