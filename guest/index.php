<?php
// "Continue as Guest" on the login page: starts a read-only guest visit and shows the customer pages
// guests can't save anything, see includes/auth.php
session_start();
session_regenerate_id(true);

// a fresh session, so nothing from an earlier login carries over
$_SESSION = [
    'role'     => 'Guest',
    'username' => 'Guest',
];

header("Location: ../customer/dashboard.php");
exit();
?>
