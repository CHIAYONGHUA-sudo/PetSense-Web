<?php
// form to register a pet; saved by save-pet.php
require '../includes/customer-common.php';
requireRole(['Customer', 'Guest'], '..');
$root = '..';
$title = 'Register a Pet';
include '../includes/customer-head.php';
?>
    <main class="container">
        <div class="cust-card">
            <h1>Register a Pet</h1>
            <?php if ($isGuest): ?>
                <p class="empty-note">Sign up or log in to register a pet.</p>
            <?php else: ?>
            <form action="save-pet.php" method="POST">
                <?= csrfField() ?>
                <label class="field"><span>Pet name</span><input type="text" name="pet_name" maxlength="100" required></label>
                <label class="field"><span>Type</span>
                    <select name="pet_type" required>
                        <option value="">-- Select --</option>
                        <?php foreach (['Cat', 'Dog', 'Rabbit', 'Bird', 'Other'] as $t): ?><option><?= $t ?></option><?php endforeach; ?>
                    </select></label>
                <label class="field"><span>Breed (optional)</span><input type="text" name="pet_breed" maxlength="100"></label>
                <label class="field"><span>Medical notes (optional)</span><textarea name="pet_medicalNotes" placeholder="Allergies, past illnesses, medicines"></textarea></label>
                <div class="form-actions">
                    <a href="overview.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn">Save Pet</button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </main>
<?php include '../includes/customer-foot.php'; ?>
