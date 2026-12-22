<?php
require '../includes/auth.php';
requireRole(['Customer', 'Guest', 'Staff', 'Doctor', 'Admin'], '..');
require '../config.php'; // $supportContact
/** @var array $supportContact */

$root = '..';
$navCurrent = 'support/contact.php';
$c = $supportContact;
// tel: links need digits only, e.g. +60312345678
$telLink = preg_replace('/[^0-9+]/', '', $c['phone']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us</title>
    <link rel="stylesheet" href="../css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body class="full-height<?= $isGuest ? ' guest-view' : '' ?>">
    <?php include '../includes/customer-nav.php'; ?>

    <main class="center-body">
        <div class="contact-grid">
            <!-- each detail in its own box with a title -->
            <section class="info-box contact-map">
                <h2>Find Us</h2>
                <p><?= htmlspecialchars($c['address']) ?></p>
                <iframe src="https://maps.google.com/maps?q=<?= urlencode($c['address']) ?>&amp;z=13&amp;output=embed"
                        title="Map showing <?= htmlspecialchars($c['address']) ?>" loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"></iframe>
            </section>

            <section class="info-box">
                <h2>Call Us</h2>
                <p>Speak to our front desk during opening hours.</p>
                <a href="tel:<?= $telLink ?>" class="contact-link"><?= htmlspecialchars($c['phone']) ?></a>
            </section>

            <section class="info-box">
                <h2>Email Us</h2>
                <p>We usually reply within one working day.</p>
                <a href="mailto:<?= htmlspecialchars($c['email']) ?>" class="contact-link"><?= htmlspecialchars($c['email']) ?></a>
            </section>

            <section class="info-box">
                <h2>Opening Hours</h2>
                <dl class="hours">
                    <?php foreach ($c['hours'] as $days => $time): ?>
                        <dt><?= htmlspecialchars($days) ?></dt>
                        <dd><?= htmlspecialchars($time) ?></dd>
                    <?php endforeach; ?>
                </dl>
            </section>
        </div>
    </main>

    <?php include '../includes/popup.php'; ?>
    <script src="../js/dropdown.js?v=<?= filemtime(__DIR__ . '/../js/dropdown.js') ?>"></script>
</body>
</html>
