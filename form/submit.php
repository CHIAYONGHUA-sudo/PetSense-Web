<?php
// "Submit a Form": pick a pet, service, doctor, date and a free time slot; saved by save-form.php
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
            <form action="save-form.php" method="POST" id="book">
                <?= csrfField() ?>
                <label class="field"><span>Pet</span>
                    <select name="pet_id" required>
                        <?php foreach ($pets as $p): ?><option value="<?= (int)$p['pet_id'] ?>" <?= $p['pet_id'] == $preset ? 'selected' : '' ?>><?= h($p['pet_name']) ?></option><?php endforeach; ?>
                    </select></label>
                <label class="field"><span>Service</span>
                    <select name="service" required>
                        <?php foreach ($CLINIC['services'] as $s => $price): ?><option data-price="<?= (int)$price ?>"><?= h($s) ?></option><?php endforeach; ?>
                    </select></label>
                <p id="est"></p>
                <label class="field"><span>Doctor</span>
                    <select name="doctor_id" required>
                        <?php foreach ($doctors as $d): ?><option value="<?= (int)$d['doctor_id'] ?>"><?= h($d['doctor_fullName']) ?> (<?= h($d['doctor_specialization']) ?>)</option><?php endforeach; ?>
                    </select></label>
                <label class="field"><span>Date</span><input type="date" name="appt_date" min="<?= date('Y-m-d') ?>" required></label>
                <fieldset class="slot-field"><legend>Free times</legend>
                    <div id="slots" class="slot-grid" aria-live="polite">Choose a doctor and a date to see the free times.</div></fieldset>
                <div class="form-actions">
                    <a href="overview.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn">Send Form</button>
                </div>
            </form>
            <script>
            (() => {
                const f = document.getElementById('book'), box = document.getElementById('slots'), est = document.getElementById('est');
                const price = () => { est.textContent = 'Estimated fee: RM ' + f.service.selectedOptions[0].dataset.price; };
                const t12 = t => { const [h, m] = t.split(':'); return ((h % 12) || 12) + ':' + m + (h < 12 ? ' AM' : ' PM'); };
                function slots() { // ask slots.php which times this doctor still has free on that date
                    if (!f.appt_date.value) return;
                    fetch('slots.php?doctor=' + f.doctor_id.value + '&date=' + f.appt_date.value, {credentials: 'same-origin'})
                        .then(r => r.json()).then(list => {
                            box.innerHTML = list.length
                                ? list.map(t => '<label class="slot"><input type="radio" name="slot" value="' + t + '" required><span>' + t12(t) + '</span></label>').join('')
                                : 'No free times that day. Try another date or doctor.';
                        });
                }
                f.service.onchange = price; f.doctor_id.onchange = slots; f.appt_date.onchange = slots; price();
            })();
            </script>
            <?php endif; ?>
        </div>
    </main>
<?php include '../includes/customer-foot.php'; ?>
