<?php
// the customer's pets (guests see an empty list)
require '../includes/customer-common.php';
requireRole(['Customer', 'Guest'], '..');
$root = '..';
$title = 'My Pets';
[, $custId] = currentIds($conn);
$pets = rows($conn, "SELECT pet_id, pet_name, pet_type, pet_breed, pet_medicalNotes FROM Pets WHERE customer_id = ? ORDER BY pet_name", $custId);
include '../includes/customer-head.php';
?>
    <main class="container cust-wrap">
        <div class="page-header">
            <h1>My Pets</h1>
            <a href="register-pet.php" class="btn no-guest">Register a Pet</a>
        </div>
        <?php if (!$pets): ?>
            <p class="empty-note">You have not registered a pet yet.</p>
        <?php else: ?>
            <div class="cust-scroll"><table class="dash-table">
                <thead><tr><th>Name</th><th>Type</th><th>Breed</th><th>Medical notes</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($pets as $p): ?>
                    <tr><td><?= h($p['pet_name']) ?></td><td><?= h($p['pet_type']) ?></td><td><?= h($p['pet_breed'] ?: '-') ?></td>
                        <td><?= h($p['pet_medicalNotes'] ?: '-') ?></td>
                        <td><a href="../form/submit.php?pet=<?= (int)$p['pet_id'] ?>" class="btn btn-small no-guest">Book a visit</a></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </main>
<?php include '../includes/customer-foot.php'; ?>
