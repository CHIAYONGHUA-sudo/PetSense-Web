<?php
require '../includes/auth.php';
requireRole(['Customer', 'Guest', 'Staff', 'Doctor', 'Admin'], '..');
require '../config.php'; // $supportContact
/** @var array $supportContact */

$root = '..';
$navCurrent = 'support/faq.php';

// question => answer (HTML allowed in answers)
$faqs = [
    "What services does PetSense offer?" =>
        "We offer vaccinations, general check-ups and grooming. You can see each one when you book through PetForm.",
    "How do I book an appointment?" =>
        "Register your pet under <strong>My Pets → Register a Pet</strong>, then go to <strong>PetForm → Submit a Form</strong> and choose the service and date.",
    "Can I bring more than one pet?" =>
        "Yes. Register each pet separately, then book an appointment for each one.",
    "How do I pay?" =>
        "You pay at the clinic after the appointment. Your payment status shows as Pending until it is fully paid, then Complete.",
    "Can I pay part of the fee first?" =>
        "Yes. Any amount you pay is recorded, and the rest stays as Pending until it is paid.",
    "I didn't get the verification email. What now?" =>
        "Check your spam folder first. If it isn't there, use <strong>Resend verification</strong> on the login page to get a new link. Links last 24 hours.",
    "Why can't I make changes as a guest?" =>
        "Guests can look around but not save anything. Sign up for a free account to register pets and book appointments.",
    "How do I change my details or password?" =>
        "Open the profile menu at the top right and choose <strong>Settings</strong>.",
    "How do I cancel or move an appointment?" =>
        "Contact the clinic by phone or email and our front desk will update it for you.",
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ</title>
    <link rel="stylesheet" href="../css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body class="full-height<?= $isGuest ? ' guest-view' : '' ?>">
    <?php include '../includes/customer-nav.php'; ?>

    <main class="center-body">
        <!-- one box; grows with the content, scrolls inside once it reaches the window height -->
        <section class="info-box faq-box">
            <h1>Frequently Asked Questions</h1>
            <?php foreach ($faqs as $question => $answer): ?>
                <details class="faq-item">
                    <summary><?= htmlspecialchars($question) ?></summary>
                    <p><?= $answer ?></p>
                </details>
            <?php endforeach; ?>
            <p class="faq-more">
                Still need help? <a href="contact.php">Contact us</a> or email
                <a href="mailto:<?= htmlspecialchars($supportContact['email']) ?>"><?= htmlspecialchars($supportContact['email']) ?></a>.
            </p>
        </section>
    </main>

    <?php include '../includes/popup.php'; ?>
    <script src="../js/dropdown.js?v=<?= filemtime(__DIR__ . '/../js/dropdown.js') ?>"></script>
    <script src="../js/details-animate.js?v=<?= filemtime(__DIR__ . '/../js/details-animate.js') ?>"></script>
</body>
</html>
