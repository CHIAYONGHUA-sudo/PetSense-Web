<?php
session_start();

// only a logged-in Admin may delete, and only from the Manage Staff page
if (($_SESSION['role'] ?? '') != "Admin") {
    header("Location: ../registration/index.php");
    exit();
}
if ($_SERVER["REQUEST_METHOD"] != "POST" || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    header("Location: manage-users.php");
    exit();
}

require '../db_connect.php';

$userId = (int) ($_POST['userId'] ?? 0);

try {
    // only delete accounts that are doctors or staff, never customers or admins
    $stmt = $conn->prepare("
        DELETE FROM Users WHERE user_id = ?
        AND (user_id IN (SELECT user_id FROM Doctors) OR user_id IN (SELECT user_id FROM Staffs))
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();

    // their Doctors/Staffs row is removed with them (ON DELETE CASCADE)
    $_SESSION['popup'] = $deleted
        ? ['type' => 'success', 'message' => 'Staff account deleted.']
        : ['type' => 'error', 'message' => 'That staff account was not found.'];
} catch (mysqli_sql_exception $e) {
    // 1451: a doctor with appointments can't be removed, the appointments still point at them
    $_SESSION['popup'] = $e->getCode() == 1451
        ? ['type' => 'error', 'message' => 'This staff member still has appointments, so they cannot be deleted.']
        : ['type' => 'error', 'message' => 'Delete failed, please try again.'];
}

header("Location: manage-users.php");
exit();
?>
