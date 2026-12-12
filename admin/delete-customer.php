<?php
session_start();

// only a logged-in Admin may delete, and only from the Manage Staff page
if (($_SESSION['role'] ?? '') != "Admin") {
    header("Location: ../registration/index.php");
    exit();
}
if ($_SERVER["REQUEST_METHOD"] != "POST" || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    header("Location: manage-users.php?view=users");
    exit();
}

require '../db_connect.php';

$userId = (int) ($_POST['userId'] ?? 0);

try {
    // only delete customer accounts, never staff or admins
    $stmt = $conn->prepare("DELETE FROM Users WHERE user_id = ? AND user_role = 'Customer'");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();

    // their profile, pets and appointments are removed with them (ON DELETE CASCADE)
    $_SESSION['popup'] = $deleted
        ? ['type' => 'success', 'message' => 'Customer account deleted.']
        : ['type' => 'error', 'message' => 'That customer account was not found.'];
} catch (mysqli_sql_exception $e) {
    // 1451: payments are kept for the records, so a customer with payments can't be removed
    $_SESSION['popup'] = $e->getCode() == 1451
        ? ['type' => 'error', 'message' => 'This customer has payment records, so they cannot be deleted.']
        : ['type' => 'error', 'message' => 'Delete failed, please try again.'];
}

header("Location: manage-users.php?view=users");
exit();
?>
