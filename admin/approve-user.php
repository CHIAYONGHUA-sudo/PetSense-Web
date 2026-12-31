<?php
session_start();

// admin only, from Manage Users
if (($_SESSION['role'] ?? '') != "Admin") {
    header("Location: ../registration/index.php");
    exit();
}
if ($_SERVER["REQUEST_METHOD"] != "POST" || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    header("Location: manage-users.php?view=users");
    exit();
}

require '../db_connect.php';

$userId = (int) ($_POST['userId'] ?? 0);
$action = $_POST['action'] ?? '';

// pending accounts only
if ($action == "approve") {
    $stmt = $conn->prepare("UPDATE Users SET user_approved = 1 WHERE user_id = ? AND user_approved = 0");
    $done = "Account approved. They can log in once their email is verified.";
} elseif ($action == "reject") {
    // profile is removed by ON DELETE CASCADE
    $stmt = $conn->prepare("DELETE FROM Users WHERE user_id = ? AND user_approved = 0");
    $done = "Sign-up rejected and removed.";
} else {
    header("Location: manage-users.php?view=users");
    exit();
}
$stmt->bind_param("i", $userId);
$stmt->execute();
$changed = $stmt->affected_rows;
$stmt->close();

$_SESSION['popup'] = $changed
    ? ['type' => 'success', 'message' => $done]
    : ['type' => 'error', 'message' => 'That sign-up was not found, or was already handled.'];

header("Location: manage-users.php?view=users");
exit();
?>
