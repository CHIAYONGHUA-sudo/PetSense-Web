<?php
// sends a fresh verification link to an account that hasn't verified its email yet
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require '../db_connect.php';
    include '../config.php';
    include '../includes/mailer.php';

    $email = trim($_POST['email'] ?? '');
    $stmt = $conn->prepare("SELECT user_id, username FROM Users WHERE user_email = ? AND user_emailVerified = 0");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // the same answer either way, so this page can't be used to find out who has an account
    $popup = ['type' => 'success', 'message' => "If $email belongs to an account that still needs verifying, a new link is on its way. Older links stop working."];
    if ($user) {
        $sent = sendVerification($conn, $user['user_id'], $email, $user['username']);
        if (!empty($sent['link'])) { // email not set up yet: show the link (test mode only)
            $popup = ['type' => 'success', 'message' => $sent['message'], 'link' => $sent['link'], 'linkText' => 'Verify my email'];
        } elseif (!$sent['ok']) {
            $popup = ['type' => 'error', 'message' => "The email couldn't be sent, please try again later."];
        }
    }
    $_SESSION['popup'] = $popup;
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resend Verification</title>
    <link rel="stylesheet" href="../css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body class="center-page">
    <div class="card">
        <h1>PetSense</h1>
        <p>Enter the email you signed up with, and we'll send a new verification link.</p>
        <form method="POST">
            <input type="email" name="email" placeholder="Your email" autocomplete="email" maxlength="100" required>
            <button type="submit">Resend Link</button>
        </form>
        <div class="signup-link">
            <a href="index.php">Back to login</a>
        </div>
    </div>
    <?php include '../includes/popup.php'; ?>
</body>
</html>
