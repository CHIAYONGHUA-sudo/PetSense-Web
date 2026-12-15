<?php
// "Submit a Form": book a visit for one of the customer's pets; saved by save-form.php
require '../includes/customer-common.php';
requireRole(['Customer', 'Guest'], '..');
$root = '..';
$title = 'Submit a Form';
[, $custId] = currentIds($conn);
$pets    = rows($conn, "SELECT pet_id, pet_name FROM Pets WHERE customer_id = ? ORDER BY pet_name", $custId);
$doctors = $conn->query("SELECT doctor_id, doctor_fullName, doctor_specialization FROM Doctors ORDER BY doctor_fullName")->fetch_all(MYSQLI_ASSOC);
$preset  = (int)($_GET['pet'] ?? 0); // from the "Book a visit" button on My Pets
include '../includes/customer-head.php';
?>
    <main class="container">
        <div class="cust-card">
            <h1>Submit a Form</h1>
            <?php if ($isGuest): ?>
                <p class="empty-note">Sign up or log in to book a visit.</p>
            <?php elseif (!$pets): ?>
                <p class="empty-note">Register a pet first, then come back to book. <a href="../pets/register-pet.php">Register a Pet</a></p>
            <?php elseif (!$doctors): ?>
                <p class="empty-note">No doctors are available to book yet. Please contact the clinic.</p>
            <?php else: ?>
            <form action="save-form.php" method="POST">
                <?= csrfField() ?>
                <label class="field"><span>Pet</span>
                    <select name="pet_id" required>
                        <?php foreach ($pets as $p): ?><option value="<?= (int)$p['pet_id'] ?>" <?= $p['pet_id'] == $preset ? 'selected' : '' ?>><?= h($p['pet_name']) ?></option><?php endforeach; ?>
                    </select></label>
                <label class="field"><span>Service</span>
                    <select name="service" required>
                        <?php foreach (['Vaccination', 'Check-Up', 'Grooming'] as $s): ?><option><?= $s ?></option><?php endforeach; ?>
                    </select></label>
                <label class="field"><span>Doctor</span>
                    <select name="doctor_id" required>
                        <?php foreach ($doctors as $d): ?><option value="<?= (int)$d['doctor_id'] ?>"><?= h($d['doctor_fullName']) ?> (<?= h($d['doctor_specialization']) ?>)</option><?php endforeach; ?>
                    </select></label>
                <label class="field"><span>Date and time</span><input type="datetime-local" name="appt_date" min="<?= date('Y-m-d\TH:i') ?>" required></label>
                <div class="form-actions">
                    <a href="overview.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn">Send Form</button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </main>
<?php include '../includes/customer-foot.php'; ?>
