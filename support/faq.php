<?php
// frequently asked questions (static text: edit the answers to match the clinic)
require '../includes/customer-common.php';
requireRole(['Customer', 'Guest'], '..');
$root = '..';
$title = 'FAQ';
$faqs = [
    'How do I book a visit?' => 'Register your pet under My Pets, then open PetForm and choose Submit a Form. Pick the service, a doctor and a date and time.',
    'How do I know the clinic accepted my form?' => 'A new form starts as Pending. When the clinic confirms it, the status changes to Confirmed and you get a notification on your dashboard.',
    'Can I cancel a form?' => 'Yes, while it is still Pending. Open PetForm, then Overview, and press Cancel. To change a Confirmed visit, contact the clinic.',
    'When can I pick up my pet?' => 'The clinic fills in the pick-up time once it is known. You can see it on your dashboard and on PetForm Overview.',
    'How do I pay?' => 'Fees are recorded by the clinic and shown on PetForm Overview as Paid or Unpaid. Payment is made at the clinic.',
    'What services do you offer?' => 'Vaccination, Check-Up and Grooming.',
];
include '../includes/customer-head.php';
?>
    <main class="container cust-wrap faq">
        <h1>Frequently Asked Questions</h1>
        <?php foreach ($faqs as $q => $a): ?>
            <details><summary><?= h($q) ?></summary><p><?= h($a) ?></p></details>
        <?php endforeach; ?>
    </main>
<?php include '../includes/customer-foot.php'; ?>
