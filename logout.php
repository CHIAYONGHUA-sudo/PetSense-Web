<?php
session_start();
$_SESSION = [];
session_destroy();

// new session just for the pop-up
session_start();
$_SESSION['popup'] = ['type' => 'success', 'message' => 'You have been logged out.'];
header("Location: registration/index.php");
exit();
?>
