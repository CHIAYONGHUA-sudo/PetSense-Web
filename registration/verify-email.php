<?php
// opened from the link in the verification email: marks the email as verified
session_start();
require '../db_connect.php';

$token = $_GET['token'] ?? '';

// the database stores the token's SHA-256, so look it up by that
$stmt = $conn->prepare("
    SELECT user_id, user_approved, user_verifyExpires < NOW() AS expired
    FROM Users WHERE user_verifyToken = ? AND user_emailVerified = 0
");
$tokenHash = hash('sha256', $token);
$stmt->bind_param("s", $tokenHash);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    $_SESSION['popup'] = ['type' => 'error', 'message' => "That verification link isn't valid, or the email is already verified. Try logging in."];
} elseif ($user['expired']) {
    $_SESSION['popup'] = ['type' => 'error', 'message' => "That verification link has expired. Use 'Resend verification email' on the login page to get a new one."];
} else {
    // verified: the token is used up
    $stmt = $conn->prepare("UPDATE Users SET user_emailVerified = 1, user_verifyToken = NULL, user_verifyExpires = NULL WHERE user_id = ?");
    $stmt->bind_param("i", $user['user_id']);
    $stmt->execute();
    $stmt->close();

    $_SESSION['popup'] = $user['user_approved']
        ? ['type' => 'success', 'message' => 'Email verified! You can log in now.']
        : ['type' => 'success', 'message' => 'Email verified! An admin still needs to approve your account before you can log in.'];
}

header("Location: index.php");
exit();
?>
