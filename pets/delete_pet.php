<?php
session_start();
// staff and admins only
$role = $_SESSION['user_role'] ?? '';
if (!in_array($role, ['Staff', 'Admin'], true)) {
    header("Location: ../index.php");
    exit();
}
// must come from the Delete button (with its token), not a link or another site
if ($_SERVER["REQUEST_METHOD"] != "POST" || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    header("Location: dashboard.php");
    exit();
}

require '../db_connect.php';

$pet_id = (int) ($_POST['pet_id'] ?? 0);

try {
    $stmt = $conn->prepare("DELETE FROM Pets WHERE pet_id = ?"); // its appointments cascade
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
    $_SESSION['popup'] = $stmt->affected_rows
        ? ['type' => 'success', 'message' => 'Pet deleted.']
        : ['type' => 'error', 'message' => 'That pet was not found.'];
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    // 1451: a payment still points at one of its appointments
    $_SESSION['popup'] = ['type' => 'error', 'message' => $e->getCode() == 1451
        ? 'This pet has payment records, so it cannot be deleted.'
        : 'Delete failed, please try again.'];
}

header("Location: dashboard.php");
exit();
?>
