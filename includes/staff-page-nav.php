<?php
// staff-side pages opened by an admin show the admin nav bar (the shared one) instead of the staff one
//
//   at the top:      require '<root>/includes/staff-page-nav.php';
//   in <head>, after the page's own <style>:   adminNavHead('<root>');
//   the body tag:    <body class="..."> with bodyClass() added, so CSS can tell the admin view apart
//   where the staff nav bar is:
//       if (isAdminView()): adminNav('<root>', 'pets/dashboard.php'); else: (the page's own staff nav bar) endif;
//
// only css/nav.css is loaded (not style.css), so the page's own layout is untouched

function isAdminView(): bool {
    return ($_SESSION['user_role'] ?? '') === 'Admin';
}

// 'admin-view' for admins, '' for staff
function bodyClass(): string {
    return isAdminView() ? 'admin-view' : '';
}

// nav bar styles and dropdowns; nothing for staff
function adminNavHead(string $root): void {
    if (!isAdminView()) return;
    $v = fn($file) => filemtime(__DIR__ . "/../$file");
    echo '<link rel="stylesheet" href="' . $root . '/css/nav.css?v=' . $v('css/nav.css') . '">' . "\n";
    echo '<script src="' . $root . '/js/dropdown.js?v=' . $v('js/dropdown.js') . '" defer></script>' . "\n";
}

// $navCurrent: the nav link to highlight, e.g. 'pets/dashboard.php'
function adminNav(string $root, string $navCurrent = ''): void {
    $isGuest = false;
    include __DIR__ . '/customer-nav.php'; // uses $root, $isGuest, $navCurrent
}
