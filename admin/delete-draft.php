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

$draftId = (int) ($_POST['draftId'] ?? 0);

// a draft has no account behind it, so only its StaffDrafts row is removed
$stmt = $conn->prepare("DELETE FROM StaffDrafts WHERE draft_id = ?");
$stmt->bind_param("i", $draftId);
$stmt->execute();
$deleted = $stmt->affected_rows;
$stmt->close();

$_SESSION['popup'] = $deleted
    ? ['type' => 'success', 'message' => 'Draft deleted.']
    : ['type' => 'error', 'message' => 'That draft was not found.'];

header("Location: manage-users.php");
exit();
?>
