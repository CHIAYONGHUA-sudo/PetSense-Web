<?php
// saves pets/edit_pet.php
session_start();
// staff and admins only
$role = $_SESSION['user_role'] ?? '';
if (!in_array($role, ['Staff', 'Admin'], true)) {
    header("Location: ../index.php");
    exit();
}
// must come from the edit form (with its token), not another site
if ($_SERVER["REQUEST_METHOD"] != "POST" || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    header("Location: dashboard.php");
    exit();
}

require '../db_connect.php';

$pet_id           = (int) ($_POST['pet_id'] ?? 0);
$pet_name         = trim($_POST['pet_name'] ?? '');
$pet_type         = trim($_POST['pet_type'] ?? '');
$pet_breed        = trim($_POST['pet_breed'] ?? '');
$pet_medicalNotes = trim($_POST['pet_medicalNotes'] ?? '');

if ($pet_name == '' || $pet_type == '') {
    $_SESSION['popup'] = ['type' => 'error', 'message' => "Please enter the pet's name and type."];
    header("Location: edit_pet.php?pet_id=$pet_id");
    exit();
}

$stmt = $conn->prepare("UPDATE Pets SET pet_name = ?, pet_type = ?, pet_breed = NULLIF(?, ''), pet_medicalNotes = NULLIF(?, '') WHERE pet_id = ?");
$stmt->bind_param("ssssi", $pet_name, $pet_type, $pet_breed, $pet_medicalNotes, $pet_id);
$stmt->execute();
$stmt->close();

$_SESSION['popup'] = ['type' => 'success', 'message' => "Changes to $pet_name saved."];
header("Location: dashboard.php");
exit();
?>
