<?php
// top nav for customers and guests, also used by the shared pages (support/) for every role
// needs $root (path to project root) and includes/auth.php
// optional $navCurrent, e.g. 'support/faq.php', highlights that link and its menu
/** @var string $root */
/** @var bool   $isGuest */
require_once __DIR__ . '/avatar.php';
$navRole    = $_SESSION['role'] ?? '';
$navCurrent = $navCurrent ?? '';

// PetSense goes back to each role's own dashboard
$navHome = [
    'Admin' => 'admin/dashboard.php',
    'Staff' => 'staff/dashboard.php',
][$navRole] ?? 'customer/dashboard.php';

// one dropdown; $items = [path => label], or [path => [label, extra class]]
$navMenu = function ($label, $items) use ($root, $navCurrent) {
    $open = isset($items[$navCurrent]);
    ?>
    <div class="dropbox">
        <button type="button" class="dropbox-toggle<?= $open ? ' nav-bar-highlight' : '' ?>" aria-expanded="false"><?= $label ?></button>
        <div class="dropbox-menu">
            <?php foreach ($items as $path => $item):
                [$text, $class] = is_array($item) ? $item : [$item, ''];
                $isHere = $path == $navCurrent;
                $class = trim($class . ($isHere ? ' drop-box-highlighted' : '')); ?>
                <a href="<?= $root ?>/<?= $path ?>"<?= $class ? " class=\"$class\"" : '' ?><?= $isHere ? ' aria-current="page"' : '' ?>><?= $text ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
};
?>
<nav class="nav-bar">
    <a href="<?= $root ?>/<?= $navHome ?>" class="nav-brand">PetSense</a>
    <?php
    if (in_array($navRole, ['Staff', 'Admin'], true)) {
        // staff side: every customer's forms and pets (pages under form/staff, form/pet and pets/dashboard.php)
        $navMenu('PetForm', [
            'form/staff/Staff_submitted_forms.php' => 'Submitted Forms',
        ] + ($navRole == 'Staff' ? ['view/appoinment/view_appoinments.php' => 'Appointments'] : [])); // admins have it under Admin
        $navMenu('Pets', [
            'form/pet/pet_register.php' => 'Register a Pet',
            'pets/dashboard.php'        => 'Pet Management',
        ]);
    } else {
        // customer side (guests see the same, minus anything that saves)
        $navMenu('PetForm', [
            'form/overview.php' => 'Overview',
            'form/submit.php'   => ['Submit a Form', 'no-guest'],
        ]);
        $navMenu('My Pets', [
            'pets/register-pet.php' => ['Register a Pet', 'no-guest'],
            'pets/overview.php'     => 'Overview',
        ]);
    }
    $navMenu('Support', [
        'support/contact.php' => 'Contact Us',
        'support/faq.php'     => 'FAQ',
    ]);
    if ($navRole == 'Admin') {
        $navMenu('Admin', [
            'admin/manage-users.php'           => 'Manage Users',
            'view/appoinment/view_appoinments.php' => 'Appointments',
            'admin/payments/payment-sheet.php' => 'Payments',
        ]);
    }
    ?>

    <?php if ($isGuest): ?>
        <div class="nav-actions">
            <a href="<?= $root ?>/registration/index.php" class="nav-link">Log In</a>
            <a href="<?= $root ?>/registration/signup.php" class="btn btn-small btn-light">Sign Up</a>
        </div>
    <?php else: ?>
        <div class="dropbox profile">
            <button type="button" class="dropbox-toggle" aria-expanded="false" aria-label="Profile">
                <?php if (!empty($_SESSION['avatar'])): // picture from user/settings.php ?>
                    <?= avatarHtml($root, $_SESSION['avatar'], $_SESSION['username'] ?? '') ?>
                <?php else: ?>
                <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 4a3.5 3.5 0 1 1 0 7 3.5 3.5 0 0 1 0-7zm0 14a8 8 0 0 1-6.2-2.95C7.2 15.3 9.5 14.5 12 14.5s4.8.8 6.2 2.55A8 8 0 0 1 12 20z"/>
                </svg>
                <?php endif; ?>
            </button>
            <div class="dropbox-menu">
                <a href="<?= $root ?>/user/settings.php">Settings</a>
                <a href="<?= $root ?>/logout.php">Log Out</a>
            </div>
        </div>
    <?php endif; ?>
</nav>

<?php if ($isGuest): ?>
    <div class="guest-banner" role="note">
        You're viewing as a guest, so you can look around but not make changes.
        <a href="<?= $root ?>/registration/signup.php">Sign up</a> or <a href="<?= $root ?>/registration/index.php">log in</a> to use PetSense fully.
    </div>
<?php endif; ?>
