<?php
// "Continue as Guest": read-only session, see includes/auth.php
session_start();
session_regenerate_id(true);

// start clean
$_SESSION = [
    'role'     => 'Guest',
    'username' => 'Guest',
];

header("Location: ../customer/dashboard.php");
exit();
?>
