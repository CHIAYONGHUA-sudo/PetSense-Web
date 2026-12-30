<?php
session_start();

// admin only
if (($_SESSION['role'] ?? '') != "Admin") {
    header("Location: ../registration/index.php");
    exit();
}
if ($_SERVER["REQUEST_METHOD"] != "POST" || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    header("Location: manage-users.php");
    exit();
}

require '../db_connect.php';

$type = $_POST['type'] ?? '';
$id   = (int) ($_POST['id'] ?? 0);
// back to whichever tab the delete came from
$back = ($_POST['return'] ?? '') == 'users' ? "manage-users.php?view=users" : "manage-users.php";

// each type keeps its own WHERE check, so e.g. a customer delete can never remove an admin
$types = [
    'customer' => [
        'sql'      => "DELETE FROM Users WHERE user_id = ? AND user_role = 'Customer'", // profile, pets and appointments cascade
        'done'     => 'Customer account deleted.',
        'missing'  => 'That customer account was not found.',
        'inUse'    => 'This customer has payment records, so they cannot be deleted.',
    ],
    'staff' => [
        'sql'      => "DELETE FROM Users WHERE user_id = ?
                       AND (user_id IN (SELECT user_id FROM Doctors) OR user_id IN (SELECT user_id FROM Staffs))", // Doctors/Staffs row cascades
        'done'     => 'Staff account deleted.',
        'missing'  => 'That staff account was not found.',
        'inUse'    => 'This staff member still has appointments, so they cannot be deleted.',
    ],
    'draft' => [
        'sql'      => "DELETE FROM StaffDrafts WHERE draft_id = ?", // drafts have no account
        'done'     => 'Draft deleted.',
        'missing'  => 'That draft was not found.',
        'inUse'    => '',
    ],
];

if (!isset($types[$type])) {
    header("Location: $back");
    exit();
}
$t = $types[$type];

try {
    $stmt = $conn->prepare($t['sql']);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();

    $_SESSION['popup'] = $deleted
        ? ['type' => 'success', 'message' => $t['done']]
        : ['type' => 'error', 'message' => $t['missing']];
} catch (mysqli_sql_exception $e) {
    // 1451: other records still point at it
    $_SESSION['popup'] = ['type' => 'error', 'message' => $e->getCode() == 1451 && $t['inUse'] ? $t['inUse'] : 'Delete failed, please try again.'];
}

header("Location: $back");
exit();
?>
