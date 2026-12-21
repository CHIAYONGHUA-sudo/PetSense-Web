<?php
// clinic contact details (static: replace the sample values below with the real ones)
require '../includes/customer-common.php';
requireRole(['Customer', 'Guest'], '..');
$root = '..';
$title = 'Contact Us';
$contact = [
    'Phone'   => '+60 3-0000 0000',
    'Email'   => 'hello@petsense.test',
    'Address' => 'Sample address, Cyberjaya, Selangor',
    'Hours'   => 'Monday to Saturday, 9:00 AM to 6:00 PM',
];
include '../includes/customer-head.php';
?>
    <main class="container">
        <div class="cust-card">
            <h1>Contact Us</h1>
            <table class="dash-table">
                <?php foreach ($contact as $label => $value): ?>
                    <tr><th><?= h($label) ?></th><td><?= h($value) ?></td></tr>
                <?php endforeach; ?>
            </table>
            <p>Questions about a form? Check the <a href="faq.php">FAQ</a> first.</p>
        </div>
    </main>
<?php include '../includes/customer-foot.php'; ?>
