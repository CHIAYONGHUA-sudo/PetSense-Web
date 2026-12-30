<?php
session_start();

// staff and admins only; this is what actually saves the change
$role = $_SESSION['user_role'] ?? '';
if (!in_array($role, ['Staff', 'Admin'], true)) {
    header("Location: ../index.php");
    exit();
}

require '../includes/back-link.php';
// back to where the edit started, e.g. the appointments list for that date
$backTo = backUrl($role == 'Admin' ? '../admin/dashboard.php' : 'dashboard.php');

// must come from the edit form (with its token), not another site
if ($_SERVER["REQUEST_METHOD"] != "POST" || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    header("Location: $backTo");
    exit();
}

$conn = new mysqli("localhost", "root", "", "petsense_db");

$appt_id = (int) ($_POST['appt_id'] ?? 0);
$new_status = $_POST['new_status'] ?? '';
$medicine_notes = $_POST['medicine_notes'] ?? null;

// only the statuses the table allows (anything else would make MySQL throw an error)
if (in_array($new_status, ['Pending', 'Confirmed', 'Completed', 'Cancelled'], true)) {
    $stmt = $conn->prepare("UPDATE Appointments SET appt_status = ?, appt_medicineNotes = ? WHERE appt_id = ?");
    $stmt->bind_param("ssi", $new_status, $medicine_notes, $appt_id);
    $stmt->execute();
}

header("Location: $backTo");
exit();
?>
