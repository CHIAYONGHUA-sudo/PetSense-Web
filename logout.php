<?php
// end the session and go back to the login page
session_start();
$_SESSION = [];
session_destroy();

// a fresh session, only to carry the pop-up message
session_start();
$_SESSION['popup'] = ['type' => 'success', 'message' => 'You have been logged out.'];
header("Location: registration/index.php");
exit();
?>
