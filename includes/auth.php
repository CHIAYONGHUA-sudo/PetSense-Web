<?php
// page access + read-only guests
//
// usage, top of the page:
//     require '../includes/auth.php';
//     requireRole(['Customer', 'Guest'], '..');
//
// guests: hide edit controls with  if (!$isGuest):  or class="no-guest",
// and call blockGuests('../pets/overview.php') first in every save handler
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isGuest = ($_SESSION['role'] ?? '') === 'Guest';

// anyone else goes to login
function requireRole(array $roles, string $root) {
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        $_SESSION['popup'] = ['type' => 'error', 'message' => 'Please log in to view that page.'];
        header("Location: $root/registration/index.php");
        exit();
    }
}

// for save handlers
function blockGuests(string $backTo) {
    global $isGuest;
    if ($isGuest) {
        $_SESSION['popup'] = ['type' => 'error', 'message' => 'Guests can only look around. Sign up or log in to make changes.'];
        header("Location: $backTo");
        exit();
    }
}
?>
