<?php
// customer form for view/view-customer.php, laid out like includes/staff-form.php
// set by the including page:
//   $formAction  path to save-customer.php
//   $values      field values, or []
//   $userId      0 when adding
<<<<<<< Updated upstream
//   $backLink    where Back/Cancel (and saving) go, from backUrl() in includes/back-link.php
=======
//   $cancelLink  where Cancel goes
>>>>>>> Stashed changes

/** @var string $formAction */
/** @var array  $values */
/** @var int    $userId */
<<<<<<< Updated upstream
/** @var string $backLink */
=======
/** @var string $cancelLink */
>>>>>>> Stashed changes
$isEdit = $userId > 0;
$val = fn($key) => htmlspecialchars($values[$key] ?? '');
?>
<form action="<?= $formAction ?>" method="POST" class="customer-form">
    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
    <input type="hidden" name="userId" value="<?= $userId ?>">
<<<<<<< Updated upstream
    <input type="hidden" name="back" value="<?= htmlspecialchars($backLink) ?>">
=======
>>>>>>> Stashed changes

    <div class="form-grid">
        <!-- Full Name | Phone Number -->
        <label class="field">
            <span>Customer Name</span>
            <input type="text" name="fullName" maxlength="100" autocomplete="off" value="<?= $val('fullName') ?>" required>
        </label>
        <label class="field">
            <span>Phone Number</span>
            <input type="tel" name="phoneNumber" inputmode="tel" pattern="\+?[0-9 \-]{7,19}" maxlength="20"
                title="Digits only, optionally starting with + (spaces and dashes allowed)" autocomplete="off" value="<?= $val('phoneNumber') ?>" required>
        </label>

        <!-- Address | Email -->
        <label class="field">
            <span>Address</span>
            <input type="text" name="address" maxlength="200" autocomplete="off" value="<?= $val('address') ?>" required>
        </label>
        <label class="field">
            <span>Email</span>
            <input type="email" name="email" maxlength="100" autocomplete="off" value="<?= $val('email') ?>" required>
        </label>

        <!-- Username | Password -->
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
<<<<<<< Updated upstream
        <!-- Back/Cancel: the page the user came from (same Manage Users tab) -->
        <a href="<?= htmlspecialchars($backLink) ?>" class="btn btn-secondary form-back">Back</a>
        <?php if ($isEdit): ?>
            <a href="<?= htmlspecialchars($backLink) ?>" class="btn btn-secondary">Cancel</a>
        <?php endif; ?>
=======
        <a href="<?= $cancelLink ?>" class="btn btn-secondary">Cancel</a>
>>>>>>> Stashed changes
        <button type="submit" class="btn"><?= $isEdit ? 'Save Changes' : 'Create Customer Profile' ?></button>
    </div>
</form>
