<?php
// who may open a page, and read-only guests
//
// at the very top of a page (from a folder one level down, so the project root is '..'):
//     require '../includes/auth.php';
//     requireRole(['Customer', 'Guest'], '..');   // customers, and guests who may only look
//
// guests see the same pages as customers, but can't change anything:
//   - in the page, hide anything that saves or changes data: wrap it in  if (!$isGuest):  ...  endif;
//     or give it class="no-guest" (hidden by style.css when the page's <body> has class "guest-view")
//     (a PHP closing tag can't be written in this comment, it would end the PHP code here)
//   - in every handler that saves data, before anything else:
//         blockGuests('../pets/overview.php');   // where to send the guest back to
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isGuest = ($_SESSION['role'] ?? '') === 'Guest';

// only these roles may open the page; everyone else goes to the login page
function requireRole(array $roles, string $root) {
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        $_SESSION['popup'] = ['type' => 'error', 'message' => 'Please log in to view that page.'];
        header("Location: $root/registration/index.php");
        exit();
    }
}

// stops a guest from saving anything, even by sending the form some other way
function blockGuests(string $backTo) {
    global $isGuest;
    if ($isGuest) {
        $_SESSION['popup'] = ['type' => 'error', 'message' => 'Guests can only look around. Sign up or log in to make changes.'];
        header("Location: $backTo");
        exit();
    }
}
?>
