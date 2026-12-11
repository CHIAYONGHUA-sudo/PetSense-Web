<?php
// nav bar for customer pages, also shown to guests (who get Log In / Sign Up instead of the profile menu,
// and a banner saying they can only look)
// the including page sets $root, the path to the project root ('..' from customer/, pets/, form/, ...),
// and includes includes/auth.php first (for $isGuest)
/** @var string $root */
/** @var bool   $isGuest */
?>
<nav class="nav-bar">
    <a href="<?= $root ?>/customer/dashboard.php" class="nav-brand">PetSense</a>
    <div class="dropbox">
        <button type="button" class="dropbox-toggle" aria-expanded="false">PetForm</button>
        <div class="dropbox-menu">
            <a href="<?= $root ?>/form/overview.php">Overview</a>
            <a href="<?= $root ?>/form/submit.php" class="no-guest">Submit a Form</a>
        </div>
    </div>
    <div class="dropbox">
        <button type="button" class="dropbox-toggle" aria-expanded="false">My Pets</button>
        <div class="dropbox-menu">
            <a href="<?= $root ?>/pets/register-pet.php" class="no-guest">Register a Pet</a>
            <a href="<?= $root ?>/pets/overview.php">Overview</a>
        </div>
    </div>
    <div class="dropbox">
        <button type="button" class="dropbox-toggle" aria-expanded="false">Support</button>
        <div class="dropbox-menu">
            <a href="<?= $root ?>/support/contact.php">Contact Us</a>
            <a href="<?= $root ?>/support/faq.php">FAQ</a>
        </div>
    </div>

    <?php if ($isGuest): ?>
        <div class="nav-actions">
            <a href="<?= $root ?>/registration/index.php" class="nav-link">Log In</a>
            <a href="<?= $root ?>/registration/signup.php" class="btn btn-small btn-light">Sign Up</a>
        </div>
    <?php else: ?>
        <div class="dropbox profile">
            <button type="button" class="dropbox-toggle" aria-expanded="false" aria-label="Profile">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 4a3.5 3.5 0 1 1 0 7 3.5 3.5 0 0 1 0-7zm0 14a8 8 0 0 1-6.2-2.95C7.2 15.3 9.5 14.5 12 14.5s4.8.8 6.2 2.55A8 8 0 0 1 12 20z"/>
                </svg>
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
