<?php
// staff form for admin/add-staff.php and view/admin/view-staff.php
// set by the including page:
//   $formAction  path to save-staff.php
//   $returnTo    'add-staff' or 'view-staff'
//   $values      field values, or []
//   $userId      0 when adding
//   $positions   suggestions for Position, from staffPositions() in includes/staff-codes.php
//   $draftId     optional, the draft being continued
//   $backLink    where Back/Cancel (and saving) go, from backUrl() in includes/back-link.php

/** @var string $formAction */
/** @var string $returnTo */
/** @var string $backLink */
/** @var array  $values */
/** @var int    $userId */
/** @var array  $positions */
$draftId = $draftId ?? 0;
$isEdit = $userId > 0;
$val = fn($key) => htmlspecialchars($values[$key] ?? '');

// staff can't be turned into doctors by an edit, so Doctor is only suggested when adding
$suggestions = $isEdit ? array_filter($positions, fn($p) => !isDoctorPosition($p)) : $positions;
$isDoctor    = !$isEdit && isDoctorPosition($values['position'] ?? '');
?>
<form action="<?= $formAction ?>" method="POST" class="staff-form">
    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
    <input type="hidden" name="userId" value="<?= $userId ?>">
    <input type="hidden" name="draftId" value="<?= $draftId ?>">
    <input type="hidden" name="returnTo" value="<?= $returnTo ?>">
    <input type="hidden" name="back" value="<?= htmlspecialchars($backLink) ?>">

    <div class="form-grid">
        <!-- Full Name | (Company) Position -->
        <label class="field">
            <span>Staff Name</span>
            <input type="text" name="fullName" maxlength="100" autocomplete="off" value="<?= $val('fullName') ?>" required>
        </label>
        <label class="field">
            <span>Position</span>
            <!-- pick from the list or type any other position -->
            <input type="text" name="position" id="position" list="position-options" maxlength="100" placeholder="e.g. Receptionist" autocomplete="off" value="<?= $val('position') ?>" required>
            <datalist id="position-options">
                <?php foreach ($suggestions as $suggestion): ?>
                    <option value="<?= htmlspecialchars($suggestion) ?>">
                <?php endforeach; ?>
            </datalist>
        </label>

        <!-- staff: Phone Number | doctors: Specialization, Licence No. (what the Doctors table keeps); swapped by the script below -->
        <label class="field" data-for="staff" <?= $isDoctor ? 'hidden' : '' ?>>
            <span>Phone Number</span>
            <input type="tel" name="phoneNumber" inputmode="tel" pattern="\+?[0-9 \-]{7,19}" maxlength="20"
                title="Digits only, optionally starting with + (spaces and dashes allowed)" autocomplete="off" value="<?= $val('phoneNumber') ?>" required <?= $isDoctor ? 'disabled' : '' ?>>
        </label>
        <?php if (!$isEdit): ?>
            <label class="field" data-for="doctor" <?= $isDoctor ? '' : 'hidden' ?>>
                <span>Specialization</span>
                <input type="text" name="specialization" maxlength="100" placeholder="e.g. General Practice" autocomplete="off" value="<?= $val('specialization') ?>" required <?= $isDoctor ? '' : 'disabled' ?>>
            </label>
            <label class="field" data-for="doctor" <?= $isDoctor ? '' : 'hidden' ?>>
                <span>Licence No.</span>
                <input type="text" name="licenseNo" maxlength="50" placeholder="e.g. VET-0001" autocomplete="off" value="<?= $val('licenseNo') ?>" required <?= $isDoctor ? '' : 'disabled' ?>>
            </label>
        <?php endif; ?>

        <!-- (Company) Email -->
        <label class="field">
            <span>Work Email</span>
            <input type="email" name="email" maxlength="100" autocomplete="off" value="<?= $val('email') ?>" required>
        </label>

        <!-- (Company) Username | (Company) Password -->
        <label class="field">
            <span>Username</span>
            <input type="text" name="username" maxlength="50" autocomplete="off" value="<?= $val('username') ?>" required>
        </label>
        <label class="field">
            <span>Password</span>
            <!-- stops autofilling the admin's own password -->
            <input type="password" name="password" minlength="8" autocomplete="new-password"
                placeholder="<?= $isEdit ? 'Leave blank to keep the current one' : 'At least 8 characters' ?>" <?= $isEdit ? '' : 'required' ?>>
        </label>
    </div>

    <div class="form-actions">
        <!-- Back/Cancel: the page the user came from (same Manage Users tab), see includes/back-link.php -->
        <a href="<?= htmlspecialchars($backLink) ?>" class="btn btn-secondary form-back">Back</a>
        <?php if ($isEdit): ?>
            <a href="<?= htmlspecialchars($backLink) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn">Save Changes</button>
        <?php else: ?>
            <!-- formnovalidate: drafts can have empty fields -->
            <button type="submit" name="action" value="draft" formnovalidate class="btn btn-secondary">Draft Staff Profile</button>
            <button type="submit" name="action" value="create" class="btn">Create Staff Profile</button>
        <?php endif; ?>
    </div>
</form>
<?php if (!$isEdit): ?>
<script>
    // picking or typing Doctor swaps the phone number for specialization and licence no.
    (() => {
        const position = document.getElementById('position');
        const update = () => {
            const isDoctor = position.value.trim().toLowerCase() === 'doctor';
            document.querySelectorAll('.staff-form [data-for]').forEach(field => {
                const show = (field.dataset.for === 'doctor') === isDoctor;
                field.hidden = !show;
                field.querySelector('input').disabled = !show; // disabled: not required, not sent
            });
        };
        position.addEventListener('input', update);
        window.addEventListener('pageshow', update); // the browser may refill the form on Back
    })();
</script>
<?php endif; ?>
